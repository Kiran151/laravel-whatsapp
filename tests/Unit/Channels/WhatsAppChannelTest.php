<?php

use Illuminate\Notifications\Notification;
use kiran99\LaraWhatsApp\Channels\WhatsAppChannel;
use kiran99\LaraWhatsApp\Messages\WhatsAppMessage;
use kiran99\LaraWhatsApp\WhatsAppService;
use Mockery\MockInterface;

it('sends a text WhatsApp notification', function () {
    $whatsApp = Mockery::mock(WhatsAppService::class);

    $whatsApp->shouldReceive('sendText')
        ->once()
        ->with('919207610962', 'Hello Kiran!');

    $channel = new WhatsAppChannel($whatsApp);

    $notifiable = new class {
        public function routeNotificationFor($driver): string
        {
            return '919207610962';
        }
    };

    $notification = new class extends Notification {
        public function toWhatsApp($notifiable): WhatsAppMessage
        {
            return WhatsAppMessage::text('Hello Kiran!');
        }
    };

    $channel->send($notifiable, $notification);
});

it('sends a template WhatsApp notification', function () {
    $whatsApp = Mockery::mock(WhatsAppService::class);

    $whatsApp->shouldReceive('sendTemplate')
        ->once()
        ->with(
            '919207610962',
            'order_ready',
            'en_US',
            [],
            ['Kiran', 'ORD-1001'],
            []
        );

    $channel = new WhatsAppChannel($whatsApp);

    $notifiable = new class {
        public function routeNotificationFor($driver): string
        {
            return '919207610962';
        }
    };

    $notification = new class extends Notification {
        public function toWhatsApp($notifiable): WhatsAppMessage
        {
            return WhatsAppMessage::template(
                'order_ready',
                'en_US',
                [],
                ['Kiran', 'ORD-1001']
            );
        }
    };

    $channel->send($notifiable, $notification);
});

it('throws an exception when the recipient has no WhatsApp number', function () {
    $whatsApp = Mockery::mock(WhatsAppService::class);

    $channel = new WhatsAppChannel($whatsApp);

    $notifiable = new class {
        public function routeNotificationFor($driver): ?string
        {
            return null;
        }
    };

    $notification = new class extends Notification {
        public function toWhatsApp($notifiable): WhatsAppMessage
        {
            return WhatsAppMessage::text('Hello!');
        }
    };

    $channel->send($notifiable, $notification);
})->throws(InvalidArgumentException::class, 'No WhatsApp phone number was provided.');

it('throws an exception when the notification returns an invalid message', function () {
    $whatsApp = Mockery::mock(WhatsAppService::class);

    $channel = new WhatsAppChannel($whatsApp);

    $notifiable = new class {
        public function routeNotificationFor($driver): string
        {
            return '919207610962';
        }
    };

    $notification = new class extends Notification {
        public function toWhatsApp($notifiable): string
        {
            return 'Hello!';
        }
    };

    $channel->send($notifiable, $notification);
})->throws(
    InvalidArgumentException::class,
    'The toWhatsApp() method must return a WhatsAppMessage instance.'
);
