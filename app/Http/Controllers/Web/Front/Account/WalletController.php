<?php

namespace App\Http\Controllers\Web\Front\Account;

use App\Http\Controllers\Web\Front\Account\AccountBaseController;
use App\Models\Currency;
use App\Models\PaymentMethod;
use App\Models\WalletAccount;
use App\Models\WalletTransaction;
use App\Services\Wallet\WalletService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Support\Collection;
use Larapen\LaravelMetaTags\Facades\MetaTag;

class WalletController extends AccountBaseController
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $currencyCode = $request->input('currency', $request->session()->get('wallet.currency'));

        $currencies = Currency::query()->orderBy('code')->get();
        if (!$currencies->count()) {
            abort(404, t('currency_not_found'));
        }

        if (!$currencyCode || !$currencies->where('code', $currencyCode)->first()) {
            $currencyCode = $currencies->first()->code;
        }

        $request->session()->put('wallet.currency', $currencyCode);

        $account = WalletAccount::forUserAndCurrency($user->getAuthIdentifier(), $currencyCode);
        $transactions = $account->transactions()->with('currency')->latest()->paginate(15);

        $paymentMethods = $this->availablePaymentMethods();

        MetaTag::set('title', t('wallet_title'));
        MetaTag::set('description', t('wallet_description'));

        return view('front.account.wallet.index', [
            'account' => $account,
            'currency' => $currencies->where('code', $currencyCode)->first(),
            'currencies' => $currencies,
            'transactions' => $transactions,
            'paymentMethods' => $paymentMethods,
        ]);
    }

    public function deposit(Request $request, WalletService $walletService): RedirectResponse
    {
        $paymentMethods = $this->availablePaymentMethods();

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'currency_code' => ['required', 'string', 'size:3', 'exists:currencies,code'],
            'method' => ['required', 'string', Rule::in($paymentMethods->keys()->all())],
        ]);

        $user = $request->user();
        $selectedMethod = $paymentMethods->get($data['method']);

        if (!$selectedMethod) {
            flash(t('wallet_deposit_error'))->error();

            return redirect()->back();
        }

        $meta = [
            'initiated_from' => 'account',
        ];

        if (!is_null($selectedMethod['payment_method_id'])) {
            $meta['payment_method_id'] = $selectedMethod['payment_method_id'];
        }

        try {
            $transaction = $walletService->initiateDeposit(
                $user,
                strtoupper($data['currency_code']),
                $data['amount'],
                $data['method'],
                $meta
            );
        } catch (\Throwable $e) {
            Log::error('Failed to initiate wallet deposit', [
                'user_id' => $user->getAuthIdentifier(),
                'currency_code' => $data['currency_code'],
                'method' => $data['method'],
                'message' => $e->getMessage(),
            ]);

            flash(t('wallet_deposit_error'))->error();

            return redirect()->back();
        }

        if ($transaction->payment_method === WalletTransaction::METHOD_MANUAL) {
            flash(t('wallet_manual_deposit_pending'))->info();
        } else {
            flash(t('wallet_deposit_processing', ['method' => ucfirst($transaction->payment_method)]))->success();
        }

        return redirect()->route('account.wallet.index', ['currency' => $transaction->currency_code]);
    }

    protected function availablePaymentMethods(): Collection
    {
        $installedGateways = PaymentMethod::query()
            ->orderBy('lft')
            ->get()
            ->filter(function (PaymentMethod $method) {
                $name = strtolower((string) $method->name);

                return in_array($name, [
                    WalletTransaction::METHOD_STRIPE,
                    WalletTransaction::METHOD_PAYPAL,
                    WalletTransaction::METHOD_CRYPTO,
                ], true) && load_installed_plugin($name);
            })
            ->mapWithKeys(function (PaymentMethod $method) {
                $name = strtolower((string) $method->name);

                return [
                    $name => [
                        'label' => $method->display_name ?? ucfirst($name),
                        'payment_method_id' => $method->id,
                    ],
                ];
            });

        return $installedGateways->put(WalletTransaction::METHOD_MANUAL, [
            'label' => t('wallet_manual_method'),
            'payment_method_id' => null,
        ]);
    }

    public function handleCallback(Request $request, string $method, WalletService $walletService): RedirectResponse
    {
        abort_unless(in_array($method, [
            WalletTransaction::METHOD_STRIPE,
            WalletTransaction::METHOD_PAYPAL,
            WalletTransaction::METHOD_CRYPTO,
        ], true), 404);

        $data = $request->validate([
            'reference' => ['required', 'string'],
            'status' => ['required', Rule::in([
                WalletTransaction::STATUS_PENDING,
                WalletTransaction::STATUS_PROCESSING,
                WalletTransaction::STATUS_COMPLETED,
                WalletTransaction::STATUS_FAILED,
                WalletTransaction::STATUS_CANCELLED,
            ])],
            'token' => ['required', 'string'],
        ]);

        $transaction = WalletTransaction::query()
            ->where('reference', $data['reference'])
            ->firstOrFail();

        if ($transaction->payment_method !== $method) {
            abort(400, 'Invalid payment method');
        }

        if (!$transaction->validateCallbackToken($data['token'])) {
            abort(403, 'Invalid callback token');
        }

        $walletService->handleGatewayCallback($transaction->reference, $data['status'], $request->except(['_token']));

        flash(t('wallet_callback_processed'))->success();

        return redirect()->route('account.wallet.index', ['currency' => $transaction->currency_code]);
    }
}