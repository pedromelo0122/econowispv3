<?php

namespace App\Services\Wallet;

use App\Models\Currency;
use App\Models\EscrowTransaction;
use App\Models\User;
use App\Models\WalletAccount;
use App\Models\WalletTransaction;
use App\Services\BaseService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WalletService extends BaseService
{
    public function getAccount(User $user, string $currencyCode): WalletAccount
    {
        if (empty($currencyCode)) {
            throw new InvalidArgumentException('A currency code must be provided.');
        }

        $exists = Currency::query()->where('code', $currencyCode)->exists();

        if (!$exists) {
            throw new InvalidArgumentException('Unsupported currency.');
        }

        return WalletAccount::forUserAndCurrency($user->getAuthIdentifier(), $currencyCode);
    }

    public function initiateDeposit(User $user, string $currencyCode, float|int|string $amount, string $method, array $meta = []): WalletTransaction
    {
        $normalizedAmount = $this->normalizeAmount($amount);
        $currencyCode = strtoupper($currencyCode);
        $account = $this->getAccount($user, $currencyCode);

        $status = $method === WalletTransaction::METHOD_MANUAL
            ? WalletTransaction::STATUS_PENDING
            : WalletTransaction::STATUS_PROCESSING;

        $meta = array_merge([
            'initiated_at' => now()->toIso8601String(),
        ], $meta);

        $transaction = $account->transactions()->create([
            'user_id' => $user->getAuthIdentifier(),
            'currency_code' => $currencyCode,
            'type' => WalletTransaction::TYPE_DEPOSIT,
            'direction' => WalletTransaction::DIRECTION_CREDIT,
            'amount' => $normalizedAmount,
            'status' => $status,
            'payment_method' => $method,
            'meta' => $meta,
        ]);

        if ($method !== WalletTransaction::METHOD_MANUAL) {
            $transaction->generateCallbackToken();
        }

        return $transaction->fresh();
    }

    public function completeDeposit(WalletTransaction $transaction, array $meta = []): WalletTransaction
    {
        if ($transaction->status === WalletTransaction::STATUS_COMPLETED) {
            return $transaction;
        }

        return DB::transaction(function () use ($transaction, $meta) {
            $account = WalletAccount::query()->lockForUpdate()->findOrFail($transaction->wallet_account_id);
            $account->available_balance = bcadd((string) $account->available_balance, (string) $transaction->amount, 8);
            $account->save();

            $transaction->status = WalletTransaction::STATUS_COMPLETED;
            $transaction->processed_at = now();
            $transaction->meta = array_merge($transaction->meta ?? [], $meta);
            $transaction->save();

            return $transaction->fresh();
        });
    }

    public function failTransaction(WalletTransaction $transaction, string $status = WalletTransaction::STATUS_FAILED, array $meta = []): WalletTransaction
    {
        if (!in_array($status, [WalletTransaction::STATUS_FAILED, WalletTransaction::STATUS_CANCELLED], true)) {
            throw new InvalidArgumentException('Invalid failure status.');
        }

        return DB::transaction(function () use ($transaction, $status, $meta) {
            $transaction->status = $status;
            $transaction->meta = array_merge($transaction->meta ?? [], $meta);
            $transaction->processed_at = now();
            $transaction->save();

            return $transaction->fresh();
        });
    }

    public function approveManualDeposit(WalletTransaction $transaction, array $meta = []): WalletTransaction
    {
        return $this->completeDeposit($transaction, $meta);
    }

    public function rejectManualDeposit(WalletTransaction $transaction, array $meta = []): WalletTransaction
    {
        return $this->failTransaction($transaction, WalletTransaction::STATUS_CANCELLED, $meta);
    }

    public function lockFunds(EscrowTransaction $escrowTransaction): WalletTransaction
    {
        $buyer = $escrowTransaction->buyer;
        if (empty($buyer)) {
            throw new InvalidArgumentException('Escrow transaction is missing buyer information.');
        }

        $account = $this->getAccount($buyer, $escrowTransaction->currency_code);

        return $account->lockFunds($escrowTransaction->amount, $escrowTransaction, [
            'payment_method' => 'escrow',
            'meta' => ['action' => 'funded'],
        ]);
    }

    public function releaseFunds(EscrowTransaction $escrowTransaction): WalletTransaction
    {
        $buyer = $escrowTransaction->buyer;
        if (empty($buyer)) {
            throw new InvalidArgumentException('Escrow transaction is missing buyer information.');
        }

        $account = $this->getAccount($buyer, $escrowTransaction->currency_code);

        return $account->captureLockedFunds($escrowTransaction->amount, $escrowTransaction, [
            'payment_method' => 'escrow',
            'meta' => ['action' => 'released'],
        ]);
    }

    public function refundFunds(EscrowTransaction $escrowTransaction): WalletTransaction
    {
        $buyer = $escrowTransaction->buyer;
        if (empty($buyer)) {
            throw new InvalidArgumentException('Escrow transaction is missing buyer information.');
        }

        $account = $this->getAccount($buyer, $escrowTransaction->currency_code);

        return $account->releaseLockedFunds($escrowTransaction->amount, $escrowTransaction, [
            'payment_method' => 'escrow',
            'meta' => ['action' => 'cancelled'],
        ]);
    }

    public function handleGatewayCallback(string $reference, string $status, array $payload = []): WalletTransaction
    {
        $transaction = WalletTransaction::query()->where('reference', $reference)->firstOrFail();

        return match ($status) {
            WalletTransaction::STATUS_COMPLETED => $this->completeDeposit($transaction, $payload),
            WalletTransaction::STATUS_FAILED, WalletTransaction::STATUS_CANCELLED => $this->failTransaction($transaction, $status, $payload),
            default => tap($transaction)->update([
                'status' => $status,
                'meta' => array_merge($transaction->meta ?? [], ['callback' => Arr::except($payload, ['signature'])]),
            ]),
        };
    }

    protected function normalizeAmount(float|int|string $amount): string
    {
        if (!is_numeric($amount)) {
            throw new InvalidArgumentException('Amount must be numeric.');
        }

        $normalized = number_format((float) $amount, 8, '.', '');
        if (bccomp($normalized, '0', 8) <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        return $normalized;
    }
}