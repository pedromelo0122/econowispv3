<?php

namespace App\Services\Payment;

use App\Helpers\Common\Num;

class CommissionCalculator
{
        /**
         * Build a pricing breakdown including platform commission.
         *
         * @param float|int|string|null $basePrice
         * @return array{base: float, percent: float, flat: float, amount: float, total: float}
         */
        public static function breakdown(float|int|string|null $basePrice): array
        {
                $base = Num::toFloat($basePrice ?? 0);
                $percent = (float) config('payments.commission.percent', 0);
                $flat = (float) config('payments.commission.flat', 0);

                $commission = 0.0;
                if ($percent > 0) {
                        $commission += ($base * $percent) / 100;
                }
                if ($flat > 0) {
                        $commission += $flat;
                }

                $commission = Num::toFloat($commission);

                return [
                        'base'    => $base,
                        'percent' => $percent,
                        'flat'    => $flat,
                        'amount'  => $commission,
                        'total'   => Num::toFloat($base + $commission),
                ];
        }
}