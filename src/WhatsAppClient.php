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
        array $parameters = [],
    ): array {
        $url = "https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}/messages";

        $template = [
            'name' => $templateName,
            'language' => [
                'code' => $languageCode,
            ],
        ];

        if ($parameters !== []) {
            $template['components'] = [
                [
                    'type' => 'body',
                    'parameters' => array_map(
                        fn(string $parameter) => [
                            'type' => 'text',
                            'text' => $parameter,
                        ],
                        $parameters
                    ),
                ],
            ];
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
