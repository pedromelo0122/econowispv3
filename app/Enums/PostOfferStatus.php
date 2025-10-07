<?php

namespace App\Enums;

enum PostOfferStatus: string
{
        case Pending = 'pending';
        case Accepted = 'accepted';
        case Rejected = 'rejected';
        case Cancelled = 'cancelled';

        public function label(): string
        {
                return trans('global.offer_status_' . $this->value);
        }

        public function color(): string
        {
                return match ($this) {
                        self::Pending   => 'warning',
                        self::Accepted  => 'success',
                        self::Rejected  => 'danger',
                        self::Cancelled => 'secondary',
                };
        }

        /**
         * @return array<string, string>
         */
        public static function labels(): array
        {
                return collect(self::cases())
                        ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
                        ->toArray();
        }

        /**
         * @return array<int, string>
         */
        public static function values(): array
        {
                return collect(self::cases())->map(fn (self $case) => $case->value)->toArray();
        }
}