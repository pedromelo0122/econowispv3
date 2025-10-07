<?php

namespace App\Http\Requests\Front\Post;

use App\Models\PostOffer;
use Illuminate\Foundation\Http\FormRequest;

class CounterOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $offer = $this->route('offer');

        if (!$user || !$offer instanceof PostOffer) {
            return false;
        }

        return $offer->isPending() && $offer->sellerIs($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'message' => ['nullable', 'string', 'max:2000'],
            'counter_offer_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => trans('validation.required', ['attribute' => trans('global.offer_counter_amount')]),
            'amount.numeric' => trans('validation.numeric', ['attribute' => trans('global.offer_counter_amount')]),
            'amount.min' => trans('validation.min.numeric', ['attribute' => trans('global.offer_counter_amount'), 'min' => 0.01]),
            'message.max' => trans('validation.max.string', ['attribute' => trans('global.offer_counter_message'), 'max' => 2000]),
        ];
    }
}