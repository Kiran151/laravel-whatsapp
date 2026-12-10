<?php

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use kiran99\LaraWhatsApp\Channels\WhatsAppChannel;
use kiran99\LaraWhatsApp\Messages\WhatsAppMessage;
use kiran99\LaraWhatsApp\WhatsAppService;
use Illuminate\Notifications\Notifiable;

it('sends a WhatsApp text notification through Laravel notification system', function () {
    $whatsApp = Mockery::mock(WhatsAppService::class);

    $whatsApp->shouldReceive('sendText')
        ->once()
        ->with('919207610962', 'Hello from Laravel!');

    $this->app->instance(WhatsAppService::class, $whatsApp);

    $notifiable = new class {
        use Notifiable;
        public function routeNotificationForWhatsApp(): string
        {
            return '919207610962';
        }

        public function routeNotificationFor($driver): ?string
        {
            if ($driver === 'WhatsApp') {
                return $this->routeNotificationForWhatsApp();
            }

            return null;
        }
    };

    $notification = new class extends Notification {
        public function via($notifiable): array
        {
            return [WhatsAppChannel::class];
        }

        public function toWhatsApp($notifiable): WhatsAppMessage
        {
            return WhatsAppMessage::text('Hello from Laravel!');
        }
    };

    $notifiable->notify($notification);
});


it('sends a WhatsApp template notification through Laravel notification system', function () {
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

    $this->app->instance(WhatsAppService::class, $whatsApp);

    $notifiable = new class {
        use \Illuminate\Notifications\Notifiable;

        public function routeNotificationForWhatsApp(): string
        {
            return '919207610962';
        }
    };

    $notification = new class extends Notification {
        public function via($notifiable): array
        {
            return [WhatsAppChannel::class];
        }

        public function toWhatsApp($notifiable): WhatsAppMessage
        {
            return WhatsAppMessage::template(
                'order_ready',
                'en_US',
                [],
                ['Kiran', 'ORD-1001'],
                []
            );
        }
    };

    $notifiable->notify($notification);
});
