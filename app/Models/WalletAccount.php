<?php

namespace App\Models;

use App\Exceptions\Wallet\InsufficientFundsException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WalletAccount extends BaseModel
{
    protected $table = 'wallet_accounts';

    protected $fillable = [
        'user_id',
        'currency_code',
        'available_balance',
        'locked_balance',
    ];

    protected $casts = [
        'available_balance' => 'decimal:8',
        'locked_balance' => 'decimal:8',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public static function forUserAndCurrency(int $userId, string $currencyCode): self
    {
        return static::query()->firstOrCreate(
            [
                'user_id' => $userId,
                'currency_code' => $currencyCode,
            ],
            [
                'available_balance' => 0,
                'locked_balance' => 0,
            ]
        );
    }

    public function refreshLock(): self
    {
        return self::query()->lockForUpdate()->findOrFail($this->getKey());
    }

    public function credit(float|int|string $amount, array $attributes = []): WalletTransaction
    {
        $normalizedAmount = $this->normalizeAmount($amount);

        return DB::transaction(function () use ($normalizedAmount, $attributes) {
            $account = $this->refreshLock();
            $account->available_balance = bcadd((string) $account->available_balance, $normalizedAmount, 8);
            $account->save();

            return $account->recordTransaction(
                $normalizedAmount,
                $attributes['type'] ?? WalletTransaction::TYPE_DEPOSIT,
                $attributes['direction'] ?? WalletTransaction::DIRECTION_CREDIT,
                array_merge($attributes, [
                    'status' => $attributes['status'] ?? WalletTransaction::STATUS_COMPLETED,
                ])
            );
        });
    }

    public function debit(float|int|string $amount, array $attributes = []): WalletTransaction
    {
        $normalizedAmount = $this->normalizeAmount($amount);

        return DB::transaction(function () use ($normalizedAmount, $attributes) {
            $account = $this->refreshLock();
            if (bccomp((string) $account->available_balance, $normalizedAmount, 8) < 0) {
                throw new InsufficientFundsException();
            }

            $account->available_balance = bcsub((string) $account->available_balance, $normalizedAmount, 8);
            $account->save();

            return $account->recordTransaction(
                $normalizedAmount,
                $attributes['type'] ?? WalletTransaction::TYPE_WITHDRAWAL,
                $attributes['direction'] ?? WalletTransaction::DIRECTION_DEBIT,
                array_merge($attributes, [
                    'status' => $attributes['status'] ?? WalletTransaction::STATUS_COMPLETED,
                ])
            );
        });
    }

    public function lockFunds(float|int|string $amount, ?EscrowTransaction $escrowTransaction = null, array $attributes = []): WalletTransaction
    {
        $normalizedAmount = $this->normalizeAmount($amount);

        return DB::transaction(function () use ($normalizedAmount, $escrowTransaction, $attributes) {
            $account = $this->refreshLock();
            if (bccomp((string) $account->available_balance, $normalizedAmount, 8) < 0) {
                throw new InsufficientFundsException();
            }

            $account->available_balance = bcsub((string) $account->available_balance, $normalizedAmount, 8);
            $account->locked_balance = bcadd((string) $account->locked_balance, $normalizedAmount, 8);
            $account->save();

            return $account->recordTransaction(
                $normalizedAmount,
                WalletTransaction::TYPE_ESCROW_HOLD,
                WalletTransaction::DIRECTION_DEBIT,
                array_merge($attributes, [
                    'escrow_transaction_id' => $escrowTransaction?->getKey(),
                    'status' => $attributes['status'] ?? WalletTransaction::STATUS_COMPLETED,
                ])
            );
        });
    }

    public function releaseLockedFunds(float|int|string $amount, ?EscrowTransaction $escrowTransaction = null, array $attributes = []): WalletTransaction
    {
        $normalizedAmount = $this->normalizeAmount($amount);

        return DB::transaction(function () use ($normalizedAmount, $escrowTransaction, $attributes) {
            $account = $this->refreshLock();
            if (bccomp((string) $account->locked_balance, $normalizedAmount, 8) < 0) {
                throw new InsufficientFundsException();
            }

            $account->locked_balance = bcsub((string) $account->locked_balance, $normalizedAmount, 8);
            $account->available_balance = bcadd((string) $account->available_balance, $normalizedAmount, 8);
            $account->save();

            return $account->recordTransaction(
                $normalizedAmount,
                WalletTransaction::TYPE_ESCROW_RELEASE,
                WalletTransaction::DIRECTION_CREDIT,
                array_merge($attributes, [
                    'escrow_transaction_id' => $escrowTransaction?->getKey(),
                    'status' => $attributes['status'] ?? WalletTransaction::STATUS_COMPLETED,
                ])
            );
        });
    }

    public function captureLockedFunds(float|int|string $amount, ?EscrowTransaction $escrowTransaction = null, array $attributes = []): WalletTransaction
    {
        $normalizedAmount = $this->normalizeAmount($amount);

        return DB::transaction(function () use ($normalizedAmount, $escrowTransaction, $attributes) {
            $account = $this->refreshLock();
            if (bccomp((string) $account->locked_balance, $normalizedAmount, 8) < 0) {
                throw new InsufficientFundsException();
            }

            $account->locked_balance = bcsub((string) $account->locked_balance, $normalizedAmount, 8);
            $account->save();

            return $account->recordTransaction(
                $normalizedAmount,
                WalletTransaction::TYPE_ESCROW_CAPTURE,
                WalletTransaction::DIRECTION_DEBIT,
                array_merge($attributes, [
                    'escrow_transaction_id' => $escrowTransaction?->getKey(),
                    'status' => $attributes['status'] ?? WalletTransaction::STATUS_COMPLETED,
                ])
            );
        });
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

    protected function recordTransaction(string $amount, string $type, string $direction, array $attributes = []): WalletTransaction
    {
        $finalType = $attributes['type'] ?? $type;
        $finalDirection = $attributes['direction'] ?? $direction;

        unset($attributes['type'], $attributes['direction']);

        $data = array_merge([
            'user_id' => $this->user_id,
            'currency_code' => $this->currency_code,
            'type' => $finalType,
            'direction' => $finalDirection,
            'amount' => $amount,
            'status' => WalletTransaction::STATUS_COMPLETED,
            'processed_at' => now(),
        ], $attributes);

        if (!isset($data['status'])) {
            $data['status'] = WalletTransaction::STATUS_COMPLETED;
        }

        if (!isset($data['processed_at']) && $data['status'] === WalletTransaction::STATUS_COMPLETED) {
            $data['processed_at'] = now();
        }

        return $this->transactions()->create($data);
    }
}