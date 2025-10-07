<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Helpers\Common\Num;
use Illuminate\Database\Eloquent\Casts\Attribute;

class PostOffer extends BaseModel
{
        public const STATUS_PENDING = 'pending';
        public const STATUS_ACCEPTED = 'accepted';
        public const STATUS_REJECTED = 'rejected';
        public const STATUS_CANCELLED = 'cancelled';

        /**
         * The table associated with the model.
         */
        protected $table = 'post_offers';

        /**
         * The attributes that aren't mass assignable.
         *
         * @var array<int, string>
         */
        protected $guarded = ['id'];

        /**
         * The attributes that should be cast.
         *
         * @var array<string, string>
         */
        protected $casts = [
                'amount'             => 'decimal:2',
                'counter_amount'     => 'decimal:2',
                'created_at'         => 'datetime',
                'updated_at'         => 'datetime',
                'counter_sent_at'    => 'datetime',
        ];

        /**
         * @var array<int, string>
         */
        protected $appends = [
                'amount_formatted',
                'counter_amount_formatted',
        ];

        /**
         * @var array<string, mixed>
         */
        protected $attributes = [
                'status' => self::STATUS_PENDING,
        ];

        /**
         * Get the listing associated with the offer.
         */
        public function post(): BelongsTo
        {
                return $this->belongsTo(Post::class);
        }

        /**
         * Get the buyer that submitted the offer.
         */
        public function buyer(): BelongsTo
        {
                return $this->belongsTo(User::class, 'buyer_id');
        }
/**
         * Get the seller that owns the offer.
         */
        public function seller(): BelongsTo
        {
                return $this->belongsTo(User::class, 'seller_id');
        }

        /**
         * Get the user that resolved the offer.
         */
        public function statusChanger(): BelongsTo
        {
                return $this->belongsTo(User::class, 'status_changed_by');
        }
/**
         * Get the currency associated with the offer.
         */
        public function currency(): BelongsTo
        {
                return $this->belongsTo(Currency::class, 'currency_code', 'code');
        }

        /**
         * Determine if the offer is still pending.
         */
        public function isPending(): bool
        {
                return $this->status === self::STATUS_PENDING;
        }

        /**
         * Determine if the authenticated user is the seller of the offer.
         */
        public function sellerIs(User $user): bool
        {
                $post = $this->relationLoaded('post') ? $this->post : $this->post()->first();

                return !empty($post) && $post->user_id === $user->getAuthIdentifier();
        }
        protected function amountFormatted(): Attribute
        {
                return Attribute::make(
                        get: function () {
                                if (!is_numeric($this->amount)) {
                                        return null;
                                }

                                $currency = [];

                                if ($this->relationLoaded('currency') && $this->currency) {
                                        $currency = $this->currency->toArray();
                                }

                                return Num::money($this->amount, $currency);
                        },
                );
        }

        protected function counterAmountFormatted(): Attribute
        {
                return Attribute::make(
                        get: function () {
                                if (!is_numeric($this->counter_amount)) {
                                        return null;
                                }

                                $currency = [];

                                if ($this->relationLoaded('currency') && $this->currency) {
                                        $currency = $this->currency->toArray();
                                }

                                return Num::money($this->counter_amount, $currency);
                        },
                );
        }
}