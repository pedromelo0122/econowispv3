<div id="paypalPayment" class="payment-gateway-box border rounded-3 p-3 mb-3 d-none flex-column gap-2">
        <div class="d-flex align-items-center gap-3">
                <i class="bi bi-paypal fs-2 text-primary"></i>
                <div>
                        <h6 class="mb-1 fw-semibold">{{ t('pay_with_gateway', ['gateway' => 'PayPal']) }}</h6>
                        <p class="mb-0 text-muted small">{{ t('redirect_gateway_notice', ['gateway' => 'PayPal']) }}</p>
                </div>
        </div>
</div>

@push('after_scripts_stack')
        <script>
                onDocumentReady(() => {
                        loadPaymentGateway('paypal', {hasForm: false, hasLocalAction: false});
                });
        </script>
@endpush