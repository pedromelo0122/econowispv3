<?php

namespace App\Http\Requests\Admin;

use App\Enums\PostOfferStatus;
use Illuminate\Validation\Rule;

class PostOfferRequest extends Request
{
        public function rules()
        {
                return [
                        'status'  => ['required', Rule::in(PostOfferStatus::values())],
                        'message' => ['nullable', 'string'],
                ];
        }
}