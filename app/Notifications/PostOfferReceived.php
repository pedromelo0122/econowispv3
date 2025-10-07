<?php

namespace App\Notifications;

use App\Models\PostOffer;
use Illuminate\Notifications\Messages\MailMessage;

class PostOfferReceived extends BaseNotification
{
        public function __construct(private readonly PostOffer $offer)
        {
                $this->offer->loadMissing(['post', 'buyer', 'currency']);
        }

        protected function shouldSendNotificationWhen($notifiable): bool
        {
                return !empty($this->offer->post) && !empty($this->offer->buyer);
        }

        protected function determineViaChannels($notifiable): array
        {
                if (!empty($notifiable?->email) && !isDemoDomain()) {
                        return ['mail'];
                }

                return [];
        }

        public function toMail($notifiable): MailMessage
        {
                $post = $this->offer->post;
                $buyer = $this->offer->buyer;

                $postTitle = $post->title ?? trans('global.Listing');
                $buyerName = $buyer->name ?? $buyer->email ?? trans('global.user');
                $amount = $this->offer->amount_formatted;
                $postUrl = $post ? urlGen()->post($post) : url('/');

                $mailMessage = (new MailMessage)
                        ->subject(trans('mail.post_offer_received_title', [
                                'title'   => $postTitle,
                                'appName' => config('app.name'),
                        ]))
                        ->greeting(trans('mail.Hello!') . ' ' . ($notifiable->name ?? trans('global.user')))
                        ->line(trans('mail.post_offer_received_line_1', [
                                'buyer'  => $buyerName,
                                'amount' => $amount,
                        ]))
                        ->action(trans('mail.post_offer_received_cta'), $postUrl)
                        ->line(trans('mail.post_offer_received_line_3', ['appName' => config('app.name')]))
                        ->salutation(trans('mail.footer_salutation', ['appName' => config('app.name')]));

                if (!empty($this->offer->message)) {
                        $mailMessage->line(trans('mail.post_offer_received_line_2'))
                                ->line($this->offer->message);
                }

                return $mailMessage;
        }
}