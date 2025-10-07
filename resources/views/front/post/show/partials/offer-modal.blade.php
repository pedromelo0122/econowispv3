@php
        $post ??= [];
        $currencyCode = data_get($post, 'currency_code', config('currency.code'));
        $actionUrl = route('post.offer.store', data_get($post, 'id'));
@endphp
<form action="{{ $actionUrl }}" method="POST" role="form">
        @csrf
        @honeypot
        <input type="hidden" name="offerForm" value="1">
        <div class="modal fade" id="makeOffer" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                        <div class="modal-content">
                                <div class="modal-header">
                                        <h4 class="modal-title fs-5 fw-bold">
                                                <i class="bi bi-cash-coin"></i> {{ t('make_offer') }}
                                        </h4>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ t('Close') }}"></button>
                                </div>
                                <div class="modal-body">
                                        @if ($errors->any() && old('offerForm') == '1')
                                                <div class="alert alert-danger alert-dismissible">
                                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ t('Close') }}"></button>
                                                        <ul class="mb-0 list-unstyled">
                                                                @foreach($errors->all() as $error)
                                                                        <li class="lh-lg"><i class="bi bi-check-lg me-1"></i>{{ $error }}</li>
                                                                @endforeach
                                                        </ul>
                                                </div>
                                        @endif
                                        <div class="mb-3">
                                                <label for="offerAmount" class="form-label">{{ t('offer_amount') }}</label>
                                                <div class="input-group">
                                                        <span class="input-group-text">{{ $currencyCode }}</span>
                                                        <input type="number"
                                                               step="0.01"
                                                               min="0.01"
                                                               name="amount"
                                                               id="offerAmount"
                                                               class="form-control"
                                                               value="{{ old('amount') }}"
                                                               required>
                                                </div>
                                        </div>
                                        <div class="mb-3">
                                                <label for="offerMessage" class="form-label">{{ t('offer_message') }}</label>
                                                <textarea name="message"
                                                          id="offerMessage"
                                                          class="form-control"
                                                          rows="4"
                                                          maxlength="2000"
                                                          placeholder="{{ t('offer_message_placeholder') }}">{{ old('message') }}</textarea>
                                        </div>
                                </div>
                                <div class="modal-footer">
                                        <button type="submit" class="btn btn-primary">{{ t('send_offer') }}</button>
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ t('Cancel') }}</button>
                                </div>
                        </div>
                </div>
        </div>
</form>

@section('after_scripts')
        @parent
        <script>
                onDocumentReady((event) => {
                        const shouldReopen = {{ ($errors->any() && old('offerForm') == '1') || session('openOfferModal') ? 'true' : 'false' }};
                        if (shouldReopen) {
                                const offerModalEl = document.getElementById('makeOffer');
                                if (offerModalEl) {
                                        const offerModal = new bootstrap.Modal(offerModalEl, {});
                                        offerModal.show();
                                }
                        }
                });
        </script>
@endsection