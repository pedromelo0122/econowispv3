<div id="stripePayment" class="payment-gateway-box border rounded-3 p-3 mb-3 d-none flex-column gap-2">
        <div class="d-flex align-items-center gap-3">
                <i class="bi bi-credit-card fs-2 text-primary"></i>
                <div>
                        <h6 class="mb-1 fw-semibold">{{ t('pay_with_gateway', ['gateway' => 'Stripe']) }}</h6>
                        <p class="mb-0 text-muted small">{{ t('redirect_gateway_notice', ['gateway' => 'Stripe']) }}</p>
                </div>
        </div>
</div>

@push('after_scripts_stack')
        <script>
                onDocumentReady(() => {
                        loadPaymentGateway('stripe', {hasForm: false, hasLocalAction: false});
                });
        </script>
@endpush