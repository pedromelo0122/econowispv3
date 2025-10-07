{{--
 * LaraClassifier - Classified Ads Web Application
 * Copyright (c) BeDigit. All Rights Reserved
 *
 * Website: https://laraclassifier.com
 * Author: Mayeul Akpovi (BeDigit - https://bedigit.com)
 *
 * LICENSE
 * -------
 * This software is provided under a license agreement and may only be used or copied
 * in accordance with its terms, including the inclusion of the above copyright notice.
 * As this software is sold exclusively on CodeCanyon,
 * please review the full license details here: https://codecanyon.net/licenses/standard
 --}}
@extends('front.layouts.master')

@php
    $authUser ??= auth()->user();
@endphp

@section('content')
    @include('front.common.spacer')
    <div class="main-container">
        <div class="container">
            <div class="row">
                <div class="col-md-3">
                    @include('front.account.partials.sidebar')
                </div>

                <div class="col-md-9">
                    @include('flash::message')

                    @include('front.account.partials.header', [
                        'headerTitle' => '<i class="bi bi-wallet"></i> ' . t('wallet_title'),
                    ])

                    <div class="container border rounded bg-body-tertiary p-4 p-lg-3 p-md-2 mb-4">
                        <div class="row g-3">
                            <div class="col-12 col-lg-4">
                                <div class="card shadow-sm h-100">
                                    <div class="card-body">
                                        <p class="text-secondary mb-1">{{ t('wallet_available_balance') }}</p>
                                        <h4 class="fw-bold">{{ \App\Helpers\Common\Num::money($account->available_balance, $currency?->toArray()) }}</h4>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-lg-4">
                                <div class="card shadow-sm h-100">
                                    <div class="card-body">
                                        <p class="text-secondary mb-1">{{ t('wallet_locked_balance') }}</p>
                                        <h4 class="fw-bold">{{ \App\Helpers\Common\Num::money($account->locked_balance, $currency?->toArray()) }}</h4>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-lg-4">
                                <div class="card shadow-sm h-100">
                                    <div class="card-body">
                                        <p class="text-secondary mb-1">{{ t('wallet_currency') }}</p>
                                        <form method="get" action="{{ route('account.wallet.index') }}">
                                            <select name="currency" class="form-select" onchange="this.form.submit()">
                                                @foreach ($currencies as $item)
                                                    <option value="{{ $item->code }}" @selected($item->code === $currency->code)>
                                                        {{ $item->code }} - {{ $item->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="container border rounded bg-body-tertiary p-4 p-lg-3 p-md-2 mb-4">
                        <h5 class="mb-3">{{ t('wallet_deposit_title') }}</h5>
                        <form method="post" action="{{ route('account.wallet.deposit') }}">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="wallet-amount" class="form-label">{{ t('wallet_deposit_amount') }}</label>
                                    <input type="number" min="1" step="0.01" name="amount" id="wallet-amount" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="wallet-currency" class="form-label">{{ t('wallet_currency') }}</label>
                                    <select name="currency_code" id="wallet-currency" class="form-select">
                                        @foreach ($currencies as $item)
                                            <option value="{{ $item->code }}" @selected($item->code === $currency->code)>{{ $item->code }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ t('wallet_payment_method') }}</label>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach ($paymentMethods as $value => $label)
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" name="method" id="wallet-method-{{ $value }}" value="{{ $value }}" @checked($loop->first)>
                                                <label class="form-check-label" for="wallet-method-{{ $value }}">{{ $label }}</label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">{{ t('wallet_deposit_submit') }}</button>
                                </div>
                            </div>
                        </form>

                        @if (!empty($callbackUrl))
                            <div class="alert alert-info mt-3">
                                <strong>{{ t('wallet_callback_label') }}</strong>
                                <div class="small text-break">{{ $callbackUrl }}</div>
                            </div>
                        @endif

                        <p class="text-muted mt-3 small">{{ t('wallet_deposit_help') }}</p>
                    </div>

                    <div class="container border rounded bg-body-tertiary p-4 p-lg-3 p-md-2">
                        <h5 class="mb-3">{{ t('wallet_history_title') }}</h5>

                        @if ($transactions->isEmpty())
                            <p class="text-muted">{{ t('wallet_no_transactions') }}</p>
                        @else
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr>
                                            <th>{{ t('wallet_table_reference') }}</th>
                                            <th>{{ t('wallet_table_type') }}</th>
                                            <th>{{ t('wallet_table_amount') }}</th>
                                            <th>{{ t('wallet_table_status') }}</th>
                                            <th>{{ t('wallet_table_method') }}</th>
                                            <th>{{ t('wallet_table_created_at') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($transactions as $transaction)
                                            <tr>
                                                <td class="text-monospace">{{ $transaction->reference }}</td>
                                                <td>{{ \Illuminate\Support\Str::headline($transaction->type) }}</td>
                                                <td>{{ $transaction->amount_formatted }}</td>
                                                <td>{!! $transaction->statusBadge() !!}</td>
                                                <td>{{ ucfirst($transaction->payment_method ?? '-') }}</td>
                                                <td>{{ $transaction->created_at?->format('Y-m-d H:i') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            {{ $transactions->withQueryString()->links() }}
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection