<?php

namespace kiran99\LaraWhatsApp;

use Illuminate\Support\Facades\Http;
use kiran99\LaraWhatsApp\Exceptions\WhatsAppException;

class WhatsAppClient
{
    public function __construct(
        protected string $accessToken,
        protected string $phoneNumberId,
        protected string $apiVersion,
    ) {}

    public function sendText(string $to, string $message): array
    {
        $url = "https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}/messages";

        $response = Http::withToken($this->accessToken)
            ->post($url, [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'text',
                'text' => [
                    'body' => $message,
                ],
            ]);

        if ($response->failed()) {
            throw new WhatsAppException(
                $response->json('error.message', 'WhatsApp API request failed.')
            );
        }

        return $response->json();
    }


    public function sendTemplate(
        string $to,
        string $templateName,
        string $languageCode = 'en_US',
        array $header = [],
        array $body = [],
        array $buttons = [],
    ): array {
        $url = "https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}/messages";

        $template = [
            'name' => $templateName,
            'language' => [
                'code' => $languageCode,
            ],
        ];

        $components = [];

        // Header parameters
        if ($header !== []) {
            $components[] = [
                'type' => 'header',
                'parameters' => array_map(
                    fn(string $value) => [
                        'type' => 'text',
                        'text' => $value,
                    ],
                    $header
                ),
            ];
        }

        // Body parameters
        if ($body !== []) {
            $components[] = [
                'type' => 'body',
                'parameters' => array_map(
                    fn(string $value) => [
                        'type' => 'text',
                        'text' => $value,
                    ],
                    $body
                ),
            ];
        }

        // Button parameters
        foreach ($buttons as $button) {
            $type = $button['type'] ?? null;
            $index = $button['index'] ?? null;
            $buttonParameters = $button['parameters'] ?? [];

            if (! in_array($type, ['url', 'quick_reply'], true)) {
                throw new WhatsAppException(
                    'Unsupported WhatsApp button type.'
                );
            }

            if (
                ! is_int($index) &&
                !(is_string($index) && ctype_digit($index))
            ) {
                throw new WhatsAppException(
                    'WhatsApp button index must be a non-negative integer.'
                );
            }

            if (! is_array($buttonParameters) || $buttonParameters === []) {
                throw new WhatsAppException(
                    'WhatsApp button parameters cannot be empty.'
                );
            }

            $components[] = [
                'type' => 'button',
                'sub_type' => $type,
                'index' => (string) $index,
                'parameters' => array_map(
                    function (string $parameter) use ($type) {
                        return match ($type) {
                            'url' => [
                                'type' => 'text',
                                'text' => $parameter,
                            ],
                            'quick_reply' => [
                                'type' => 'payload',
                                'payload' => $parameter,
                            ],
                        };
                    },
                    $buttonParameters
                ),
            ];
        }

        if ($components !== []) {
            $template['components'] = $components;
        }

        $response = Http::withToken($this->accessToken)
            ->post($url, [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'template',
                'template' => $template,
            ]);

        if ($response->failed()) {
            throw new WhatsAppException(
                $response->json('error.message', 'WhatsApp API request failed.')
            );
        }

        return $response->json();
    }
}
