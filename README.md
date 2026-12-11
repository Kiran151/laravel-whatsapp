# Laravel WhatsApp

A simple Laravel package for sending WhatsApp messages using the official WhatsApp Cloud API.

## Features

- Send WhatsApp text messages
- Send WhatsApp template messages
- Support dynamic text headers and body parameters
- Support dynamic URL buttons
- Support Quick Reply buttons
- Laravel Notification channel integration
- Configuration through environment variables
- Custom exceptions for configuration and API errors

## Requirements

- PHP 8.3+
- Laravel 11, 12, or 13
- A Meta WhatsApp Business account
- WhatsApp Cloud API access token and phone number ID

## Installation

Install the package using Composer:

```bash
composer require kiran99/laravel-whatsapp
```

Publish the configuration file:

```bash
php artisan vendor:publish --tag=whatsapp-config
```

## Configuration

Add the following variables to your `.env` file:

```env
WHATSAPP_ACCESS_TOKEN=your_access_token
WHATSAPP_PHONE_NUMBER_ID=your_phone_number_id
WHATSAPP_API_VERSION=v22.0
```

You can find your access token and phone number ID in your Meta Developer App.

## Usage

### Send a text message

```php
use kiran99\LaraWhatsApp\Facades\WhatsApp;

$response = WhatsApp::sendText(
    to: '911234567890',
    message: 'Hello! Welcome to our service.'
);
```

The phone number must include the country code without `+` or spaces.

### Send a template message

```php
use kiran99\LaraWhatsApp\Facades\WhatsApp;

$response = WhatsApp::sendTemplate(
    to: '911234567890',
    templateName: 'order_confirmation',
    languageCode: 'en_US',
    body: [
        'Kiran',
        'ORD-1001',
    ],
);
```

The `body` array contains the dynamic text values used in your approved WhatsApp template's body component.

### Dynamic text header

You can pass dynamic text values to a template header using the `header` argument.

```php
$response = WhatsApp::sendTemplate(
    to: '911234567890',
    templateName: 'welcome',
    languageCode: 'en_US',
    header: ['Kiran'],
    body: ['Welcome to our service!'],
);
```

### Dynamic URL button

For templates containing a dynamic URL button, pass the button details using the `buttons` argument.

```php
$response = WhatsApp::sendTemplate(
    to: '911234567890',
    templateName: 'order_confirmation',
    languageCode: 'en_US',
    body: ['Your order is ready!'],
    buttons: [
        [
            'type' => 'url',
            'index' => 0,
            'parameters' => ['ORD-1001'],
        ],
    ],
);
```

The `index` represents the button's position in your approved template, starting from `0`. The parameter is the dynamic URL suffix.

### Quick Reply button

For templates containing a Quick Reply button:

```php
$response = WhatsApp::sendTemplate(
    to: '911234567890',
    templateName: 'order_status',
    languageCode: 'en_US',
    body: ['Your order has been shipped.'],
    buttons: [
        [
            'type' => 'quick_reply',
            'index' => 0,
            'parameters' => ['ORDER_SHIPPED'],
        ],
    ],
);
```

### Combine header, body, and buttons

You can use all supported components in one template message:

```php
$response = WhatsApp::sendTemplate(
    to: '911234567890',
    templateName: 'order_confirmation',
    languageCode: 'en_US',
    header: ['Kiran'],
    body: ['Your order is ready!'],
    buttons: [
        [
            'type' => 'url',
            'index' => 0,
            'parameters' => ['ORD-1001'],
        ],
    ],
);
```

All three arguments are optional. Pass an empty array or omit them when your template does not require those components.

**Note:** Dynamic text headers are supported. Image, video, and document headers are not currently supported.

**Button parameters**

| Field | Description |
|---|---|
| `type` | Button type: `url` or `quick_reply` |
| `index` | Zero-based button position in the approved template |
| `parameters` | Dynamic URL suffix or Quick Reply payload |

Important:
- The button index must match the button's position in your approved WhatsApp template.
- URL button parameters contain the dynamic URL suffix, not the complete URL.
- Quick Reply parameters contain the payload associated with the button.
- Only dynamic URL and Quick Reply button parameters are supported by this interface.
- Use the correct language code configured for your approved template.

Phone numbers should use international format with digits only, without spaces or a leading `+`.

## Laravel Notification Integration

You can also send WhatsApp messages using Laravel's Notification system.

### 1. Add a WhatsApp phone number route

Your notifiable model must provide a phone number through `routeNotificationForWhatsApp()`.

```php
public function routeNotificationForWhatsApp(): ?string
{
    return $this->phone;
}
```

### 2. Create a notification

```bash
php artisan make:notification OrderConfirmation
```

### 3. Configure the notification

```php
use Illuminate\Notifications\Notification;
use kiran99\LaraWhatsApp\Channels\WhatsAppChannel;
use kiran99\LaraWhatsApp\Messages\WhatsAppMessage;

class OrderConfirmation extends Notification
{
    public function via(object $notifiable): array
    {
        return [WhatsAppChannel::class];
    }

    public function toWhatsApp(object $notifiable): WhatsAppMessage
    {
        return WhatsAppMessage::template(
            name: 'order_confirmation',
            language: 'en_US',
            header: [$notifiable->name],
            body: ['Your order is ready!'],
            buttons: [
                [
                    'type' => 'url',
                    'index' => 0,
                    'parameters' => ['ORD-1001'],
                ],
            ],
        );
    }
}
```

### 4. Send the notification

```php
$user->notify(new OrderConfirmation());
```

### Send a text notification

You can also send a normal text message through the notification channel.

```php
public function toWhatsApp(object $notifiable): WhatsAppMessage
{
    return WhatsAppMessage::text(
        'Hello! Welcome to our service.'
    );
}
```

## Exception Handling

The package provides two exceptions:

- `WhatsAppConfigurationException` – thrown when required configuration is missing or invalid.
- `WhatsAppException` – thrown when a WhatsApp API request fails.

Example:

```php
use kiran99\LaraWhatsApp\Exceptions\WhatsAppConfigurationException;
use kiran99\LaraWhatsApp\Exceptions\WhatsAppException;

try {
    WhatsApp::sendText(
        to: '911234567890',
        message: 'Hello!'
    );
} catch (WhatsAppConfigurationException $e) {
    // Handle configuration errors
} catch (WhatsAppException $e) {
    // Handle WhatsApp API errors
}
```

## Security

Keep your WhatsApp access token private. Never commit your `.env` file or expose your access token in public repositories.

## License

This package is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).