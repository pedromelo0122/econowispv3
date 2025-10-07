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
@php use App\Models\PostOffer; @endphp
@extends('front.layouts.master')

@section('content')
        @include('front.common.spacer')
        <div class="main-container">
                <div class="container">
                        <div class="row">

                                @include('flash::message')

                                <div class="col-md-3">
                                        @include('front.account.partials.sidebar')
                                </div>

                                <div class="col-md-9">
                                        <div class="container border rounded bg-body-tertiary p-4 p-lg-3 p-md-2">
                                                <h3 class="fw-bold border-bottom pb-3 mb-3">
                                                        <i class="fa-solid fa-handshake-simple"></i> {{ t('offers') }}
                                                </h3>

                                                <p class="text-muted">{{ t('offers_actions_help') }}</p>

                                                @php
                                                        $statusColors = [
                                                                PostOffer::STATUS_PENDING   => 'warning',
                                                                PostOffer::STATUS_ACCEPTED  => 'success',
                                                                PostOffer::STATUS_REJECTED  => 'danger',
                                                                PostOffer::STATUS_CANCELLED => 'secondary',
                                                        ];
                                                         $openCounterOfferId = old('counter_offer_id');
                                                @endphp
                                                @if ($offers->isEmpty())
                                                        <p class="mb-0 text-muted">{{ t('no_offers_found') }}</p>
                                                @else
                                                        <div class="table-responsive">
                                                                <table class="table table-striped align-middle">
                                                                        <thead>
                                                                                <tr>
                                                                                        <th scope="col">{{ t('Listing') }}</th>
                                                                                        <th scope="col">{{ t('party') }}</th>
                                                                                        <th scope="col">{{ t('offer_amount_label') }}</th>
                                                                                        <th scope="col">{{ t('status') }}</th>
                                                                                        <th scope="col">{{ t('Date') }}</th>
                                                                                        <th scope="col" class="text-end">{{ t('action') }}</th>
                                                                                </tr>
                                                                        </thead>
                                                                        <tbody>
                                                                                @foreach ($offers as $offer)
                                                                                        @php
                                                                                                $post = $offer->post;
                                                                                                $seller = optional($post)->user;
                                                                                                $buyer = $offer->buyer;
                                                                                                $isSeller = optional($post)->user_id === optional($authUser)->getAuthIdentifier();
                                                                                                $statusColor = $statusColors[$offer->status] ?? 'secondary';
                                                                                                $statusLabel = t('offer_status_' . $offer->status);
                                                                                                $postTitle = optional($post)->title ?? t('post_not_found');
                                                                                                $postUrl = optional($offer->post)->exists ? urlGen()->post($offer->post) : null;
                                                                                                $party = $isSeller ? $buyer : $seller;
                                                                                                $partyName = optional($party)->name ?? t('user_not_found');
                                                                                                $partyEmail = optional($party)->email;
                                                                                                
                                                                                                $offerDate = optional($offer->created_at)->format('Y-m-d H:i');
                                                                                                $counterDate = optional($offer->counter_sent_at)->format('Y-m-d H:i');
                                                                                                $shouldOpenCounter = ($openCounterOfferId && (string)$openCounterOfferId === (string)$offer->getKey());
                                                                                                $amountError = $shouldOpenCounter ? $errors->first('amount') : null;
                                                                                                $messageError = $shouldOpenCounter ? $errors->first('message') : null;
                                                                                                $collapseId = 'counterOfferCollapse-' . $offer->getKey();
                                                                                                $hasCounter = !empty($offer->counter_amount) || !empty($offer->counter_message);
                                                                                                $offerDate = optional($offer->created_at)->format('Y-m-d H:i');
                                                                                        @endphp
                                                                                        <tr>
                                                                                                 <td class="fw-semibold">
                                                                                                        @if ($postUrl)
                                                                                                                <a href="{{ $postUrl }}">{{ $postTitle }}</a>
                                                                                                        @else
                                                                                                                {{ $postTitle }}
                                                                                                        @endif
                                                                                                </td>
                                                                                                <td>
                                                                                           <div class="text-muted small">{{ $partyEmail }}</div>     <div class="text-muted small">{{ $partyEmail }}</div>
                                                                                                        @if (!empty($buyerEmail))
                                                                                                                <div class="small text-muted">{{ $buyerEmail }}</div>
                                                                                                        @endif
                                                                                                </td>
                                                                                                <td>
                                                                                                        <div class="fw-semibold">{!! $offer->amount_formatted ?? '&mdash;' !!}</div>
                                                                                                        @if ($offer->counter_amount_formatted)
                                                                                                                <div class="small text-muted">{{ t('offer_counter_last_amount', ['amount' => $offer->counter_amount_formatted, 'date' => $counterDate ?? t('Date')]) }}</div>
                                                                                                        @endif
                                                                                                </td>
                                                                                                <td>
                                                                                                        <span class="badge text-bg-{{ $statusColor }}">{{ $statusLabel }}</span>
                                                                                    </td>
                                                                                                <td>{{ $offerDate }}</td>
                                                                                    <td class="text-end">
                                                                                            @if ($isSeller && $offer->isPending())
                                                                                 <div class="d-flex flex-wrap gap-2 justify-content-end">
                                                                                                                        <form action="{{ route('account.offers.accept', $offer) }}" method="POST">
                                                                                                                                @csrf
                                                                                                                                @method('PATCH')
                                                                                                                                <input type="hidden" name="status" value="{{ PostOffer::STATUS_ACCEPTED }}">
                                                                                                                                <button type="submit"
                                                                                                                                        class="btn btn-sm btn-success"
                                                                                                                                        data-bs-toggle="tooltip"
                                                                             title="{{ t('offer_accept_tooltip') }}">
                                                                                                                                        <i class="fa-solid fa-check"></i> {{ t('offer_accept_action') }}
                                                                                                                                </button>
                                                                                                                        </form>
                                                                                                                        <form action="{{ route('account.offers.reject', $offer) }}" method="POST" onsubmit="return confirm('{{ t('are_you_sure') }}');">
                                                                                                                                @csrf
                                                                                                                                @method('DELETE')
                                                                                                                                <input type="hidden" name="status" value="{{ PostOffer::STATUS_REJECTED }}">
                                                                                                                                <button type="submit"
                                                                                                                                        class="btn btn-sm btn-outline-danger"
                                                                                                                                        data-bs-toggle="tooltip"
                                                                                                                                        ttitle="{{ t('offer_reject_tooltip') }}">
                                                                                                                                        <i class="fa-solid fa-xmark"></i> {{ t('offer_reject_action') }}
                                                                                                                                </button>
                                                                                                                        </form>
                                                                                                                        <button type="button"
                                                                                                                                class="btn btn-sm btn-outline-primary"
                                                                                                                                data-bs-toggle="collapse"
                                                                                                                                data-bs-target="#{{ $collapseId }}"
                                                                                                                                aria-expanded="{{ $shouldOpenCounter ? 'true' : 'false' }}"
                                                                                                                                aria-controls="{{ $collapseId }}"
                                                                                                                                title="{{ t('offer_counter_tooltip') }}">
                                                                                                                                <i class="fa-solid fa-repeat"></i> {{ t('offer_counter_action') }}
                                                                                                                        </button>
                                                                                                                </div>
                                                                                                        @else
                                                                                                                <span class="text-muted">&mdash;</span>
                                                                                                        @endif
                                                                                                </td>
                                                                                        </tr> @if (!empty($offer->message) || $hasCounter)
                                                                                                <tr class="bg-body-tertiary">
                                                                                                        <td colspan="6">
                                                                                                                <div class="small">
                                                                                                                        @if (!empty($offer->message))
                                                                                                                                <div class="mb-2">
                                                                                                                                        <div class="fw-semibold text-uppercase text-muted">{{ t('offer_message_from_buyer') }}</div>
                                                                                                                                        <p class="mb-0">{{ $offer->message }}</p>
                                                                                                                                </div>
                                                                                                                        @endif
                                                                                                                        @if ($hasCounter)
                                                                                                                                <div>
                                                                                                                                        <div class="fw-semibold text-uppercase text-muted">{{ t('offer_counter_details_title') }}</div>
                                                                                                                                        @if ($offer->counter_amount_formatted)
                                                                                                                                                <p class="mb-1">
                                                                                                                                                        <span class="fw-semibold">{!! $offer->counter_amount_formatted !!}</span>
                                                                                                                                                        @if ($counterDate)
                                                                                                                                                                <span class="text-muted">({{ $counterDate }})</span>
                                                                                                                                                        @endif
                                                                                                                                                </p>
                                                                                                                                        @endif
                                                                                                                                        @if (!empty($offer->counter_message))
                                                                                                                                                <p class="mb-0">{{ $offer->counter_message }}</p>
                                                                                                                                        @endif
                                                                                                                                </div>
                                                                                                                        @endif
                                                                                                                </div>
                                                                                                        </td>
                                                                                                </tr>
                                                                                        @endif
                                                                                        <tr class="collapse {{ $shouldOpenCounter ? 'show' : '' }}" id="{{ $collapseId }}">
                                                                                                <td colspan="6" class="bg-body-secondary">
                                                                                                        <form action="{{ route('account.offers.counter', $offer) }}" method="POST" class="p-3 border rounded bg-body">
                                                                                                                @csrf
                                                                                                                @method('PATCH')
                                                                                                                <input type="hidden" name="counter_offer_id" value="{{ $offer->getKey() }}">
                                                                                                                <div class="row g-3">
                                                                                                                        <div class="col-md-4">
                                                                                                                                <label for="counter-amount-{{ $offer->getKey() }}" class="form-label">{{ t('offer_counter_amount') }}</label>
                                                                                                                                <div class="input-group">
                                                                                                                                        <span class="input-group-text">{{ $offer->currency_code ?? config('currency.code') }}</span>
                                                                                                                                        <input type="number"
                                                                                                                                               step="0.01"
                                                                                                                                               min="0.01"
                                                                                                                                               name="amount"
                                                                                                                                               id="counter-amount-{{ $offer->getKey() }}"
                                                                                                                                               class="form-control {{ $amountError ? 'is-invalid' : '' }}"
                                                                                                                                               value="{{ old('amount', $offer->counter_amount ?? $offer->amount) }}"
                                                                                                                                               required>
                                                                                                                                </div>
                                                                                                                                @if ($amountError)
                                                                                                                                        <div class="invalid-feedback d-block">{{ $amountError }}</div>
                                                                                                                                @endif
                                                                                                                        </div>
                                                                                                                        <div class="col-md-8">
                                                                                                                                <label for="counter-message-{{ $offer->getKey() }}" class="form-label">{{ t('offer_counter_message') }}</label>
                                                                                                                                <textarea name="message"
                                                                                                                                          id="counter-message-{{ $offer->getKey() }}"
                                                                                                                                          class="form-control {{ $messageError ? 'is-invalid' : '' }}"
                                                                                                                                          rows="3"
                                                                                                                                          maxlength="2000"
                                                                                                                                          placeholder="{{ t('offer_counter_message_placeholder') }}">{{ old('message', $offer->counter_message) }}</textarea>
                                                                                                                                @if ($messageError)
                                                                                                                                        <div class="invalid-feedback d-block">{{ $messageError }}</div>
                                                                                                                                @endif
                                                                                                                        </div>
                                                                                                                        <div class="col-12 d-flex justify-content-end gap-2">
                                                                                                                                <button type="submit" class="btn btn-primary btn-sm">{{ t('offer_counter_submit') }}</button>
                                                                                                                                <button type="button"
                                                                                                                                        class="btn btn-outline-secondary btn-sm"
                                                                                                                                        data-bs-toggle="collapse"
                                                                                                                                        data-bs-target="#{{ $collapseId }}"
                                                                                                                                        aria-controls="{{ $collapseId }}">
                                                                                                                                        {{ t('Cancel') }}
                                                                                                                                </button>
                                                                                                                        </div>
                                                                                                                </div>
                                                                                                        </form>
                                                                                                </td>
                                                                                        </tr>
                                                                                @endforeach
                                                                        </tbody>
                                                                </table>
                                                        </div>
                                                @endif
                                        </div>
                                </div>
                        </div>
                </div>
        </div>
@endsection
