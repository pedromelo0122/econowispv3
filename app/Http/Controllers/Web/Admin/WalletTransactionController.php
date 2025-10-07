<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Web\Admin\Panel\PanelController;
use App\Http\Requests\Admin\Request as AdminRequest;
use App\Http\Requests\Admin\WalletTransactionRequest;
use App\Models\WalletTransaction;
use App\Services\Wallet\WalletService;
use Illuminate\Http\RedirectResponse;

class WalletTransactionController extends PanelController
{
    public function setup()
    {
        $this->xPanel->setModel(WalletTransaction::class);
        $this->xPanel->with(['walletAccount', 'user', 'currency', 'escrowTransaction']);
        $this->xPanel->setRoute(urlGen()->adminUri('wallet-transactions'));
        $this->xPanel->setEntityNameStrings(trans('admin.wallet_transaction'), trans('admin.wallet_transactions'));
        $this->xPanel->denyAccess(['create', 'delete']);
        $this->xPanel->allowAccess(['list', 'update', 'show']);

        if (!request()->input('order')) {
            $this->xPanel->orderByDesc('created_at');
        }

        if ($this->onIndexPage) {
            $this->xPanel->addColumn([
                'name' => 'reference',
                'label' => trans('admin.reference'),
                'type' => 'text',
            ]);

            $this->xPanel->addColumn([
                'name' => 'user_id',
                'label' => trans('admin.user_singular'),
                'type' => 'model_function',
                'function_name' => 'crudUserColumn',
            ]);

            $this->xPanel->addColumn([
                'name' => 'amount',
                'label' => trans('admin.amount'),
                'type' => 'model_function',
                'function_name' => 'crudAmountColumn',
            ]);

            $this->xPanel->addColumn([
                'name' => 'status',
                'label' => trans('admin.Status'),
                'type' => 'model_function',
                'function_name' => 'crudStatusColumn',
            ]);

            $this->xPanel->addColumn([
                'name' => 'payment_method',
                'label' => trans('admin.Payment Method'),
                'type' => 'text',
            ]);

            $this->xPanel->addColumn([
                'name' => 'created_at',
                'label' => trans('admin.Date'),
                'type' => 'datetime',
            ]);

            $this->addFilters();
        }

        if ($this->onEditPage) {
            $this->xPanel->addField([
                'name' => 'status',
                'label' => trans('admin.Status'),
                'type' => 'select_from_array',
                'options' => $this->statusOptions(),
                'allows_null' => false,
            ]);

            $this->xPanel->addField([
                'name' => 'notes',
                'label' => trans('admin.Notes'),
                'type' => 'textarea',
                'allows_null' => true,
            ]);
        }
    }

    protected function statusOptions(): array
    {
        return [
            WalletTransaction::STATUS_PENDING => trans('global.wallet_status_pending'),
            WalletTransaction::STATUS_PROCESSING => trans('global.wallet_status_processing'),
            WalletTransaction::STATUS_COMPLETED => trans('global.wallet_status_completed'),
            WalletTransaction::STATUS_FAILED => trans('global.wallet_status_failed'),
            WalletTransaction::STATUS_CANCELLED => trans('global.wallet_status_cancelled'),
        ];
    }

    protected function addFilters(): void
    {
        $this->xPanel->addFilter([
            'name' => 'status',
            'type' => 'dropdown',
            'label' => trans('admin.Status'),
        ], $this->statusOptions(), function ($value) {
            $this->xPanel->addClause('where', 'status', $value);
        });

        $this->xPanel->addFilter([
            'name' => 'payment_method',
            'type' => 'dropdown',
            'label' => trans('admin.Payment Method'),
        ], [
            WalletTransaction::METHOD_STRIPE => 'Stripe',
            WalletTransaction::METHOD_PAYPAL => 'PayPal',
            WalletTransaction::METHOD_CRYPTO => 'Crypto',
            WalletTransaction::METHOD_MANUAL => trans('global.wallet_manual_method'),
        ], function ($value) {
            $this->xPanel->addClause('where', 'payment_method', $value);
        });
    }

    public function updateCrud(?AdminRequest $request = null): RedirectResponse
    {
        if ($request) {
            $request->validate((new WalletTransactionRequest())->rules());
        }

        $response = parent::updateCrud($request);

        $transaction = $this->xPanel->entry->fresh();
        if ($transaction) {
            $walletService = app(WalletService::class);

            if ($transaction->payment_method === WalletTransaction::METHOD_MANUAL) {
                if ($transaction->status === WalletTransaction::STATUS_COMPLETED) {
                    $walletService->completeDeposit($transaction);
                } elseif (in_array($transaction->status, [WalletTransaction::STATUS_FAILED, WalletTransaction::STATUS_CANCELLED], true)) {
                    $walletService->failTransaction($transaction, $transaction->status);
                }
            }
        }

        return $response;
    }
}