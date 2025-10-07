<?php

namespace App\Notifications;

use App\Models\PostOffer;
use Illuminate\Notifications\Messages\MailMessage;

class PostOfferCountered extends BaseNotification
{
    public function __construct(private readonly PostOffer $offer)
    {
        $this->offer->loadMissing(['post', 'seller', 'currency']);
    }

    protected function shouldSendNotificationWhen($notifiable): bool
    {
        return !empty($this->offer->post) && !empty($this->offer->seller);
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
        $seller = $this->offer->seller;

        $postTitle = $post->title ?? trans('global.Listing');
        $sellerName = $seller->name ?? $seller->email ?? trans('global.Seller');
        $amount = $this->offer->counter_amount_formatted ?? $this->offer->amount_formatted;
        $postUrl = $post ? urlGen()->post($post) : url('/');

        $mailMessage = (new MailMessage)
            ->subject(trans('mail.post_offer_countered_title', [
                'title'   => $postTitle,
                'appName' => config('app.name'),
            ]))
            ->greeting(trans('mail.Hello!') . ' ' . ($notifiable->name ?? trans('global.user')))
            ->line(trans('mail.post_offer_countered_line_1', [
                'seller' => $sellerName,
                'amount' => $amount,
            ]))
            ->action(trans('mail.post_offer_countered_cta'), $postUrl)
            ->line(trans('mail.post_offer_countered_line_3', ['appName' => config('app.name')]))
            ->salutation(trans('mail.footer_salutation', ['appName' => config('app.name')]));

        if (!empty($this->offer->counter_message)) {
            $mailMessage->line(trans('mail.post_offer_countered_line_2'))
                ->line($this->offer->counter_message);
        }

        return $mailMessage;
    }
}