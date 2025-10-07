<?php

namespace App\Models;

use App\Enums\BootstrapColor;
use App\Helpers\Common\Num;
use App\Http\Controllers\Web\Admin\Panel\Library\Traits\Models\Crud;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class WalletTransaction extends BaseModel
{
    use Crud;

    public const TYPE_DEPOSIT = 'deposit';
    public const TYPE_WITHDRAWAL = 'withdrawal';
    public const TYPE_ESCROW_HOLD = 'escrow_hold';
    public const TYPE_ESCROW_RELEASE = 'escrow_release';
    public const TYPE_ESCROW_CAPTURE = 'escrow_capture';
    public const TYPE_MANUAL_ADJUSTMENT = 'manual_adjustment';

    public const METHOD_STRIPE = 'stripe';
    public const METHOD_PAYPAL = 'paypal';
    public const METHOD_CRYPTO = 'crypto';
    public const METHOD_MANUAL = 'manual';

    public const DIRECTION_CREDIT = 'credit';
    public const DIRECTION_DEBIT = 'debit';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'wallet_transactions';

    protected $fillable = [
        'wallet_account_id',
        'user_id',
        'currency_code',
        'escrow_transaction_id',
        'reference',
        'type',
        'direction',
        'amount',
        'status',
        'payment_method',
        'provider_reference',
        'meta',
        'notes',
        'processed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:8',
        'meta' => 'array',
        'notes' => 'string',
        'processed_at' => 'datetime',
    ];

    protected $appends = [
        'status_label',
        'status_badge_class',
        'amount_formatted',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $transaction): void {
            if (empty($transaction->reference)) {
                $transaction->reference = self::generateReference();
            }
        });
    }

    public function walletAccount(): BelongsTo
    {
        return $this->belongsTo(WalletAccount::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function escrowTransaction(): BelongsTo
    {
        return $this->belongsTo(EscrowTransaction::class);
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::make(
            get: fn (): string => trans('global.wallet_status_' . $this->status) !== 'global.wallet_status_' . $this->status
                ? trans('global.wallet_status_' . $this->status)
                : Str::headline($this->status)
        );
    }

    protected function statusBadgeClass(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $color = match ($this->status) {
                    self::STATUS_COMPLETED => 'success',
                    self::STATUS_PROCESSING => 'info',
                    self::STATUS_PENDING => 'warning',
                    self::STATUS_CANCELLED => 'secondary',
                    self::STATUS_FAILED => 'danger',
                    default => 'secondary',
                };

                return BootstrapColor::Badge->getColorClass($color);
            }
        );
    }

    protected function amountFormatted(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $currency = $this->currency?->toArray();

                return Num::money($this->amount, $currency);
            }
        );
    }

    public function statusBadge(): string
    {
        $class = $this->status_badge_class;
        $label = e($this->status_label);

        return '<span class="badge ' . $class . '">' . $label . '</span>';
    }

    public function generateCallbackToken(): string
    {
        $token = Str::random(64);
        $meta = $this->meta ?? [];
        $meta['callback_token'] = hash('sha256', $token);
        $meta['callback_token_created_at'] = now()->toIso8601String();

        $this->meta = $meta;
        $this->save();

        return $token;
    }

    public function validateCallbackToken(?string $token): bool
    {
        $storedHash = data_get($this->meta, 'callback_token');

        if (empty($storedHash) || empty($token)) {
            return false;
        }

        return hash_equals($storedHash, hash('sha256', $token));
    }

    public function crudUserColumn(): string
    {
        $user = $this->user;

        if (!$user) {
            return '--';
        }

        $name = e($user->name ?? $user->email);
        $adminUrl = urlGen()->adminUrl('users/' . $user->getAuthIdentifier() . '/edit');

        return '<a href="' . $adminUrl . '" class="text-decoration-none">' . $name . '</a>';
    }

    public function crudAmountColumn(): string
    {
        return $this->amount_formatted;
    }

    public function crudStatusColumn(): string
    {
        return $this->statusBadge();
    }

    public static function generateReference(): string
    {
        do {
            $reference = Str::upper(Str::random(16));
        } while (self::query()->where('reference', $reference)->exists());

        return $reference;
    }
}