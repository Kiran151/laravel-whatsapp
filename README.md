# Laravel WhatsApp

A simple Laravel package for sending WhatsApp messages using the official WhatsApp Cloud API.

## Features

- Send text messages
- Send template messages
- Laravel Notification channel integration
- Easy environment-based configuration
- Dedicated exceptions for API and configuration errors

## Requirements

- PHP 8.3+
- Laravel 11, 12, or 13, according to the package's Composer constraints
- A Meta developer app configured with WhatsApp Cloud API access

## Installation

Install the package via Composer:

```bash
composer require kiran99/laravel-whatsapp
```

Publish the configuration file:

```bash
php artisan vendor:publish --tag=whatsapp-config
```

## Configuration

Add your credentials to the `.env` file:

```dotenv
WHATSAPP_ACCESS_TOKEN=your_access_token
WHATSAPP_PHONE_NUMBER_ID=your_phone_number_id
WHATSAPP_API_VERSION=v22.0
```

Replace the example values with your actual Meta credentials and a supported Graph API version.

## Usage

Import the facade:

```php
use kiran99\LaraWhatsApp\Facades\WhatsApp;
```

### Send a text message

```php
$response = WhatsApp::sendText(
    '919876543210',
    'Hello from Laravel!'
);
```

### Send a template message

```php
$response = WhatsApp::sendTemplate(
    '919876543210',
    'order_ready',
    'en_US',
    ['Kiran', 'ORD-1001']
);
```

Use an approved template name, its configured language code, and parameters matching the template body.

Phone numbers should use international format with digits only, without spaces or a leading `+`.

## Laravel Notifications

You can also send WhatsApp messages using Laravel's built-in Notification system.

### 1. Configure the WhatsApp phone number

Add the `routeNotificationForWhatsApp()` method to your User model:

```php
public function routeNotificationForWhatsApp(): ?string
{
    return $this->phone;
}
```

Replace `phone` with the appropriate attribute in your model.

### 2. Create a notification

```bash
php artisan make:notification OrderReadyNotification
```

### 3. Send a text notification

Inside `OrderReadyNotification.php`:

```php
use Illuminate\Notifications\Notification;
use kiran99\LaraWhatsApp\Channels\WhatsAppChannel;
use kiran99\LaraWhatsApp\Messages\WhatsAppMessage;

class OrderReadyNotification extends Notification
{
    public function via($notifiable): array
    {
        return [WhatsAppChannel::class];
    }

    public function toWhatsApp($notifiable): WhatsAppMessage
    {
        return WhatsAppMessage::text('Your order is ready!');
    }
}
```

Send the notification:

```php
$user->notify(new OrderReadyNotification());
```

### 4. Send a template notification

You can also use approved WhatsApp templates:

```php
public function toWhatsApp($notifiable): WhatsAppMessage
{
    return WhatsAppMessage::template(
        'order_ready',
        'en_US',
        ['Kiran', 'ORD-1001']
    );
}
```

The parameters should match the variables configured in your WhatsApp template.

## Error Handling

The package provides two exceptions:

- `WhatsAppConfigurationException` — missing or invalid configuration.
- `WhatsAppException` — WhatsApp API or request errors.

```php
use kiran99\LaraWhatsApp\Facades\WhatsApp;
use kiran99\LaraWhatsApp\Exceptions\WhatsAppException;
use kiran99\LaraWhatsApp\Exceptions\WhatsAppConfigurationException;

try {
    $response = WhatsApp::sendText(
        '919876543210',
        'Hello from Laravel!'
    );
} catch (WhatsAppConfigurationException | WhatsAppException $e) {
    report($e);
}
```

## Security

Keep your access token private. Never commit your `.env` file or API credentials to version control.

## License

This package is open-sourced software licensed under the MIT license.