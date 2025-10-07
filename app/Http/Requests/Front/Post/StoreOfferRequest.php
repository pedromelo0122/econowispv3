<?php

namespace App\Http\Requests\Front\Post;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOfferRequest extends FormRequest
{
        public function authorize(): bool
        {
                return auth()->check();
        }

        /**
         * @return array<string, mixed>
         */
        public function rules(): array
        {
                return [
                        'amount'  => ['required', 'numeric', 'min:0.01'],
                        'message' => ['nullable', 'string', 'max:2000'],
                        'offerForm' => ['nullable', Rule::in(['1'])],
                ];
        }

        /**
         * @return array<string, string>
         */
        public function messages(): array
        {
                return [
                        'amount.required' => trans('validation.required', ['attribute' => trans('global.offer_amount')]),
                        'amount.numeric'  => trans('validation.numeric', ['attribute' => trans('global.offer_amount')]),
                        'amount.min'      => trans('validation.min.numeric', ['attribute' => trans('global.offer_amount'), 'min' => 0.01]),
                        'message.max'     => trans('validation.max.string', ['attribute' => trans('global.offer_message'), 'max' => 2000]),
                ];
        }
}