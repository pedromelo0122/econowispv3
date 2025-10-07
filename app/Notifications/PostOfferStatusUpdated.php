<?php

namespace App\Notifications;

use App\Models\PostOffer;
use Illuminate\Notifications\Messages\MailMessage;

class PostOfferStatusUpdated extends BaseNotification
{
        protected PostOffer $offer;

        public function __construct(PostOffer $offer)
        {
                $this->offer = $offer;
        }

        protected function shouldSendNotificationWhen($notifiable): bool
        {
                return !empty($notifiable) && !empty($notifiable->email);
        }

        protected function determineViaChannels($notifiable): array
        {
                return !empty($notifiable->email) ? ['mail'] : [];
        }

        public function toMail($notifiable): MailMessage
        {
                $statusLabel = trans('global.offer_status_' . $this->offer->status);
                $title = optional($this->offer->post)->title ?? trans('global.offer_notification_default_title');

                return (new MailMessage)
                        ->subject(trans('global.offer_notification_subject', ['status' => $statusLabel]))
                        ->line(trans('global.offer_notification_body', [
                                'status' => $statusLabel,
                                'title'  => $title,
                        ]))
                        ->action(trans('global.view_offer'), route('account.offers.index'))
                        ->salutation(trans('mail.footer_salutation', ['appName' => config('app.name')]));
        }
}