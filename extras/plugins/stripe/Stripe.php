<?php

namespace extras\plugins\stripe;

use App\Helpers\Services\Payment as PaymentHelper;
use App\Models\Package;
use App\Models\Post;
use App\Models\User;
use App\Services\Payment\GatewayRedirectService;
use Illuminate\Http\Request;

class Stripe extends PaymentHelper
{
        /**
         * Determine if the plugin is installed and ready for use.
         */
        public static function installed(): bool
        {
                $config = config('payments.gateways.stripe', []);

                return (bool) data_get($config, 'active') && !empty(data_get($config, 'checkout_url'));
        }

        /**
         * Handle the payment redirection flow.
         */
        public static function sendPayment(Request $request, Post|User $payable, array $resData)
        {
                self::setRightUrls($resData);

                $package = Package::query()->where('id', $request->integer('package_id'))->first();
                if (empty($package) || !self::isPayableCompatibleWithPackage($payable, $package)) {
                        return self::paymentFailureActions($payable, t('package_not_found'));
                }

                $params = self::getLocalParameters($request, $payable, $package);
                $params['paymentMethod']['name'] = 'stripe';

                $reference = data_get($params, 'transaction.reference');
                if (!empty($reference)) {
                        $returnUrl = data_get($params, 'returnUrl');
                        $cancelUrl = data_get($params, 'cancelUrl');

                        if (!empty($returnUrl)) {
                                $params['returnUrl'] = (string) urlQuery($returnUrl)->setParameters(['reference' => $reference]);
                        }

                        if (!empty($cancelUrl)) {
                                $params['cancelUrl'] = (string) urlQuery($cancelUrl)->setParameters(['reference' => $reference]);
                        }
                }

                session()->put('params', $params);

                try {
                        $redirectUrl = GatewayRedirectService::buildRedirectUrl('stripe', $params);
                } catch (\Throwable $e) {
                        return self::paymentApiErrorActions($payable, $e, $e->getMessage());
                }

                return GatewayRedirectService::redirectResponse('stripe', $resData, $redirectUrl);
        }

        /**
         * Confirm the payment and store the transaction locally.
         */
        public static function paymentConfirmation(Post|User $payable, array $params)
        {
                return self::paymentConfirmationActions($payable, $params);
        }
}