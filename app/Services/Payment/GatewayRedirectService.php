<?php

namespace App\Services\Payment;

use App\Helpers\Common\Num;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;

class GatewayRedirectService
{
        /**
         * Prepare a redirect response for the requested payment gateway.
         *
         * @param string $gateway
         * @param array $resData
         * @param string $redirectUrl
         * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
         */
        public static function redirectResponse(string $gateway, array $resData, string $redirectUrl): JsonResponse|RedirectResponse
        {
                $message = t('redirecting_to_gateway', ['gateway' => ucfirst($gateway)]);

                $resData['extra']['payment']['success'] = true;
                $resData['extra']['payment']['message'] = $message;
                $resData['extra']['payment']['result'] = [
                        'redirectUrl' => $redirectUrl,
                ];

                if (isFromApi()) {
                        return apiResponse()->json($resData);
                }

                return redirect()->away($redirectUrl);
        }

        /**
         * Generate a third-party checkout URL with the common parameters.
         *
         * @param string $gateway
         * @param array $params
         * @return string
         */
        public static function buildRedirectUrl(string $gateway, array $params): string
        {
                $gateway = strtolower($gateway);
                $config = config("payments.gateways.{$gateway}", []);
                $baseUrl = $config['checkout_url'] ?? null;

                if (empty($baseUrl)) {
                        throw new \RuntimeException("Missing checkout URL for the {$gateway} gateway.");
                }

                $query = array_filter([
                        'amount'      => number_format(Num::toFloat(Arr::get($params, 'package.price', 0)), 2, '.', ''),
                        'currency'    => Arr::get($params, 'package.currency_code'),
                        'description' => Arr::get($params, 'package.description', Arr::get($params, 'package.name')),
                        'return_url'  => Arr::get($params, 'returnUrl'),
                        'cancel_url'  => Arr::get($params, 'cancelUrl'),
                ]);

                $separator = str_contains($baseUrl, '?') ? '&' : '?';

                return $baseUrl . $separator . http_build_query($query);
        }
}