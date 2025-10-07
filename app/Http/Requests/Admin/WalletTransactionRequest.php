<?php

namespace App\Http\Requests\Admin;

use App\Models\WalletTransaction;
use Illuminate\Validation\Rule;

class WalletTransactionRequest extends Request
{
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([
                WalletTransaction::STATUS_PENDING,
                WalletTransaction::STATUS_PROCESSING,
                WalletTransaction::STATUS_COMPLETED,
                WalletTransaction::STATUS_FAILED,
                WalletTransaction::STATUS_CANCELLED,
            ])],
            'notes' => ['nullable', 'string'],
        ];
    }
}