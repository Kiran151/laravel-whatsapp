
<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use kiran99\LaraWhatsApp\Exceptions\WhatsAppConfigurationException;
use kiran99\LaraWhatsApp\Exceptions\WhatsAppException;
use kiran99\LaraWhatsApp\Facades\WhatsApp;
use kiran99\LaraWhatsApp\WhatsAppClient;
use kiran99\LaraWhatsApp\WhatsAppService;

beforeEach(function () {
    config()->set('whatsapp.access_token', 'test-access-token');
    config()->set('whatsapp.phone_number_id', '123456789');
    config()->set('whatsapp.api_version', 'v23.0');
});

/*
|--------------------------------------------------------------------------
| 1. TEXT MESSAGING
|--------------------------------------------------------------------------
*/

it('sends a text message successfully', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'messaging_product' => 'whatsapp',
            'messages' => [
                ['id' => 'wamid.test123'],
            ],
        ], 200),
    ]);

    $response = WhatsApp::sendText(
        '919876543210',
        'Hello from Laravel!'
    );

    expect($response)
        ->toHaveKey('messages')
        ->and($response['messages'][0]['id'])
        ->toBe('wamid.test123');

    Http::assertSent(function (Request $request) {
        return $request->url() ===
            'https://graph.facebook.com/v23.0/123456789/messages'
            && $request->method() === 'POST'
            && $request->hasHeader(
                'Authorization',
                'Bearer test-access-token'
            )
            && $request['messaging_product'] === 'whatsapp'
            && $request['to'] === '919876543210'
            && $request['type'] === 'text'
            && $request['text']['body'] === 'Hello from Laravel!';
    });
});

it('rejects an empty recipient number', function () {
    expect(
        fn() => WhatsApp::sendText('', 'Hello')
    )->toThrow(WhatsAppException::class);
});

it('rejects an invalid recipient number', function () {
    expect(
        fn() => WhatsApp::sendText('abc123', 'Hello')
    )->toThrow(WhatsAppException::class);
});

it('rejects an empty text message', function () {
    expect(
        fn() => WhatsApp::sendText('919876543210', '')
    )->toThrow(WhatsAppException::class);
});


/*
|--------------------------------------------------------------------------
| 2. TEMPLATE MESSAGING
|--------------------------------------------------------------------------
*/

it('sends a template message with parameters', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'messaging_product' => 'whatsapp',
            'messages' => [
                ['id' => 'wamid.template123'],
            ],
        ], 200),
    ]);

    $response = WhatsApp::sendTemplate(
        to: '919876543210',
        templateName: 'order_ready',
        languageCode: 'en_US',
        header: ['Order Confirmation'],
        body: ['Kiran', 'ORD-1001'],
        buttons: [
            [
                'type' => 'url',
                'index' => 0,
                'parameters' => ['ORD-1001'],
            ],
        ]
    );

    expect($response)
        ->toHaveKey('messages')
        ->and($response['messages'][0]['id'])
        ->toBe('wamid.template123');

    // Check the WhatsApp API request
    Http::assertSent(function (Request $request) {
        $components = $request['template']['components'];

        return $request->url() ===
            'https://graph.facebook.com/v23.0/123456789/messages'

            && $request['messaging_product'] === 'whatsapp'
            && $request['to'] === '919876543210'
            && $request['type'] === 'template'

            && $request['template']['name'] === 'order_ready'
            && $request['template']['language']['code'] === 'en_US'

            // Header component
            && $components[0]['type'] === 'header'
            && $components[0]['parameters'][0]['type'] === 'text'
            && $components[0]['parameters'][0]['text'] === 'Order Confirmation'

            // Body component
            && $components[1]['type'] === 'body'
            && $components[1]['parameters'][0]['type'] === 'text'
            && $components[1]['parameters'][0]['text'] === 'Kiran'
            && $components[1]['parameters'][1]['type'] === 'text'
            && $components[1]['parameters'][1]['text'] === 'ORD-1001'

            // URL button component
            && $components[2]['type'] === 'button'
            && $components[2]['sub_type'] === 'url'
            && $components[2]['index'] === '0'
            && $components[2]['parameters'][0]['type'] === 'text'
            && $components[2]['parameters'][0]['text'] === 'ORD-1001';
    });
});

it('sends a template message without parameters', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'messaging_product' => 'whatsapp',
            'messages' => [
                ['id' => 'wamid.template456'],
            ],
        ], 200),
    ]);

    WhatsApp::sendTemplate(
        '919876543210',
        'welcome_message',
        'en_US'
    );

    Http::assertSent(function (Request $request) {
        return $request['type'] === 'template'
            && $request['template']['name'] === 'welcome_message'
            && $request['template']['language']['code'] === 'en_US'
            && ! isset($request['template']['components']);
    });
});

/*
 * These two tests require sendTemplate() in WhatsAppService
 * to validate its template name and language code.
 */

it('rejects an empty template name', function () {
    expect(
        fn() => WhatsApp::sendTemplate(
            '919876543210',
            '',
            'en_US'
        )
    )->toThrow(WhatsAppException::class);
});

it('rejects an empty template language code', function () {
    expect(
        fn() => WhatsApp::sendTemplate(
            '919876543210',
            'order_ready',
            ''
        )
    )->toThrow(WhatsAppException::class);
});


/*
|--------------------------------------------------------------------------
| 3. CONFIGURATION
|--------------------------------------------------------------------------
*/

it('throws an exception when the access token is missing', function () {
    config()->set('whatsapp.access_token', null);

    expect(
        fn() => app(WhatsAppService::class)
    )->toThrow(WhatsAppConfigurationException::class);
});

it('throws an exception when the phone number ID is missing', function () {
    config()->set('whatsapp.phone_number_id', null);

    expect(
        fn() => app(WhatsAppService::class)
    )->toThrow(WhatsAppConfigurationException::class);
});


/*
|--------------------------------------------------------------------------
| 4. WHATSAPP API ERROR HANDLING
|--------------------------------------------------------------------------
*/

it('throws an exception when the API returns 401', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'error' => [
                'message' => 'Invalid access token.',
            ],
        ], 401),
    ]);

    expect(
        fn() => WhatsApp::sendText(
            '919876543210',
            'Hello'
        )
    )
        ->toThrow(WhatsAppException::class, 'Invalid access token.');
});

it('throws an exception when the API returns 400', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'error' => [
                'message' => 'Invalid parameter.',
            ],
        ], 400),
    ]);

    expect(
        fn() => WhatsApp::sendText(
            '919876543210',
            'Hello'
        )
    )
        ->toThrow(WhatsAppException::class, 'Invalid parameter.');
});

it('throws an exception when the API returns 500', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'error' => [
                'message' => 'Internal server error.',
            ],
        ], 500),
    ]);

    expect(
        fn() => WhatsApp::sendText(
            '919876543210',
            'Hello'
        )
    )
        ->toThrow(WhatsAppException::class, 'Internal server error.');
});

it('throws an exception when template sending fails', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'error' => [
                'message' => 'Template does not exist.',
            ],
        ], 400),
    ]);

    expect(
        fn() => WhatsApp::sendTemplate(
            '919876543210',
            'unknown_template',
            'en_US'
        )
    )
        ->toThrow(WhatsAppException::class, 'Template does not exist.');
});


/*
|--------------------------------------------------------------------------
| 5. SERVICE AND FACADE
|--------------------------------------------------------------------------
*/

it('can resolve the WhatsApp service from the container', function () {
    expect(app(WhatsAppService::class))
        ->toBeInstanceOf(WhatsAppService::class);
});

it('can send a message through the facade', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'messaging_product' => 'whatsapp',
            'messages' => [
                ['id' => 'wamid.facade123'],
            ],
        ], 200),
    ]);

    $response = WhatsApp::sendText(
        '919876543210',
        'Sent through the facade'
    );

    expect($response['messages'][0]['id'])
        ->toBe('wamid.facade123');
});

it('sends a template with URL and quick reply buttons', function () {
    Http::fake([
        '*' => Http::response([
            'messages' => [
                ['id' => 'wamid.test123'],
            ],
        ], 200),
    ]);

    $client = new WhatsAppClient(
        accessToken: 'test-token',
        phoneNumberId: '123456789',
        apiVersion: 'v22.0',
    );

    $client->sendTemplate(
        to: '911234567890',
        templateName: 'order_ready',
        languageCode: 'en_US',
        header: ['Order Confirmation'],
        body: ['Kiran'],
        buttons: [
            [
                'type' => 'url',
                'index' => 0,
                'parameters' => ['ORD-1001'],
            ],
            [
                'type' => 'quick_reply',
                'index' => 1,
                'parameters' => ['CONFIRM_ORDER'],
            ],
        ],
    );

    Http::assertSent(function ($request) {
        $components = $request['template']['components'];

        return $request['type'] === 'template'
            && $request['template']['name'] === 'order_ready'

            //header parameter
            && $components[0]['type'] === 'header'
            && $components[0]['parameters'][0]['text'] === 'Order Confirmation'

            // Body parameter
            && $components[1]['type'] === 'body'
            && $components[1]['parameters'][0]['text'] === 'Kiran'

            // Dynamic URL button
            && $components[2]['type'] === 'button'
            && $components[2]['sub_type'] === 'url'
            && $components[2]['index'] === '0'
            && $components[2]['parameters'][0]['text'] === 'ORD-1001'

            // Quick Reply button
            && $components[3]['type'] === 'button'
            && $components[3]['sub_type'] === 'quick_reply'
            && $components[3]['index'] === '1'
            && $components[3]['parameters'][0]['payload'] === 'CONFIRM_ORDER';
    });
});
