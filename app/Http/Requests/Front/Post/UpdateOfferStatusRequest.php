<?php

namespace App\Http\Requests\Front\Post;

use App\Models\PostOffer;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOfferStatusRequest extends FormRequest
{
        /**
         * Determine if the user is authorized to make this request.
         */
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
         * Get the validation rules that apply to the request.
         *
         * @return array<string, mixed>
         */
        public function rules(): array
        {
                return [
                        'status' => 'required|in:accepted,rejected,cancelled',
                ];
        }
}