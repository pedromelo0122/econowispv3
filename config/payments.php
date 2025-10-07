<?php

return [
        'commission' => [
                'percent' => (float) env('PAYMENT_COMMISSION_PERCENT', 0),
                'flat'    => (float) env('PAYMENT_COMMISSION_FLAT', 0),
        ],

        'gateways' => [
                'paypal' => [
                        'active'       => (bool) env('PAYPAL_ACTIVE', true),
                        'checkout_url' => env('PAYPAL_CHECKOUT_URL', 'https://www.paypal.com/checkoutnow'),
                ],
                'stripe' => [
                        'active'       => (bool) env('STRIPE_ACTIVE', true),
                        'checkout_url' => env('STRIPE_CHECKOUT_URL', 'https://checkout.stripe.com/pay'),
                ],
        ],
];