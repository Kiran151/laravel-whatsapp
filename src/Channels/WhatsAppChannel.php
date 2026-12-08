<?php

namespace kiran99\LaraWhatsApp\Channels;

use Illuminate\Notifications\Notification;
use InvalidArgumentException;
use kiran99\LaraWhatsApp\Messages\WhatsAppMessage;
use kiran99\LaraWhatsApp\WhatsAppService;

class WhatsAppChannel
{
    public function __construct(
        protected WhatsAppService $whatsApp
    ) {}

    public function send($notifiable, Notification $notification): void
    {
        // Get the WhatsApp message from the notification
        $message = $notification->toWhatsApp($notifiable);

        // Get the recipient's WhatsApp number
        $phoneNumber = $notifiable->routeNotificationFor('WhatsApp');

        if (!$phoneNumber) {
            throw new InvalidArgumentException(
                'No WhatsApp phone number was provided.'
            );
        }

        if (!$message instanceof WhatsAppMessage) {
            throw new InvalidArgumentException(
                'The toWhatsApp() method must return a WhatsAppMessage instance.'
            );
        }

        // Send the appropriate message
        match ($message->type) {
            'text' => $this->whatsApp->sendText(
                $phoneNumber,
                $message->content
            ),

            'template' => $this->whatsApp->sendTemplate(
                $phoneNumber,
                $message->name,
                $message->language,
                $message->header,
                $message->body,
                $message->buttons
            ),

            default => throw new InvalidArgumentException(
                "Unsupported WhatsApp message type: {$message->type}"
            ),
        };
    }
}
