@php
	$selectedPackage ??= null;
	$paymentMethods ??= collect();
	
	$packageId = request()->query('packageId');
	$noPackageOrPremiumOneSelected ??= true;
	
	$tableHover = isSingleStepFormEnabled() ? '' : ' table-hover';
        $tdPadding = isSingleStepFormEnabled() ? ' py-3 px-0' : ' p-3';

        $formatMoney = function ($amount, $currency) {
                $formatted = \App\Helpers\Common\Num::format($amount);

                return ($currency->in_left == 1)
                        ? $currency->symbol . ' ' . $formatted
                        : $formatted . ' ' . $currency->symbol;
        };
@endphp
@if (!empty($selectedPackage) && $paymentMethods->count() > 0 && $noPackageOrPremiumOneSelected)
	
	<div class="col-12 pb-0">
		<div class="w-100 mb-0">
			<table id="packagesTable" class="table{{ $tableHover }} checkboxtable mb-0">
				<tr class="hide">
					<td class="text-start align-middle{{ $tdPadding }}">
						@php
                                                        $packageCheckedAttr = (old('package_id', $packageId) == $selectedPackage->id)
                                                                                                       ? ' checked'
                                                                                                       : (($selectedPackage->price == 0) ? ' checked' : '');
                                                        $packageIdError = (isset($errors) && $errors->has('package_id')) ? ' is-invalid' : '';

                                                        $pricing = \App\Services\Payment\CommissionCalculator::breakdown($selectedPackage->price);
                                                        $commissionLabel = ($pricing['amount'] > 0)
                                                                ? t('includes_platform_fee', ['fee' => $formatMoney($pricing['amount'], $selectedPackage->currency)])
                                                                : null;
                                                @endphp
						<div class="form-check">
							<input class="form-check-input package-selection"
								   type="radio"
								   name="package_id"
								   id="packageId-{{ $selectedPackage->id }}"
								   value="{{ $selectedPackage->id }}"
								   data-name="{{ $selectedPackage->name }}"
								   data-currency-symbol="{{ $selectedPackage->currency->symbol }}"
								   data-currency-in-left="{{ $selectedPackage->currency->in_left }}"
									{{ $packageCheckedAttr }}
							>
							<label class="form-check-label mb-0{{ $packageIdError }}">
								<strong class=""
								        data-bs-placement="right"
								        data-bs-toggle="tooltip"
								        title="{!! $selectedPackage->description_string !!}"
								>{!! $selectedPackage->name !!} </strong>
							</label>
						</div>
					</td>
					<td class="text-end align-middle{{ $tdPadding }}">
						<p id="price-{{ $selectedPackage->id }}"
                                                   data-base-price="{{ $pricing['base'] }}"
                                                   data-total-price="{{ $pricing['total'] }}"
                                                   data-commission="{{ $pricing['amount'] }}">
                                                        <span class="price-int d-none">{{ $pricing['total'] }}</span>
                                                        <span class="price-display">{{ $formatMoney($pricing['total'], $selectedPackage->currency) }}</span>
                                                </p>
                                                @if (!empty($commissionLabel))
                                                        <small class="text-muted">{{ $commissionLabel }}</small>
                                                @endif
                                        </td>
                                </tr>
				<tr>
					<td class="w-50 text-start align-middle{{ $tdPadding }} border-top-0">
						@include('front.payment.payment-methods')
					</td>
					<td class="w-50 text-end align-middle{{ $tdPadding }} border-top-0">
						<p class="mb-0 fw-bold">
							{{ t('Payable Amount') }}:
							<span class="price-currency amount-currency currency-in-left" style="display: none;"></span>
							<span class="payable-amount">0</span>
							<span class="price-currency amount-currency currency-in-right" style="display: none;"></span>
						</p>
					</td>
				</tr>
			</table>
		</div>
	</div>
	
	@include('front.payment.payment-methods.plugins')
	
@endif
