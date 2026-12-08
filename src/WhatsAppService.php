<?php

namespace kiran99\LaraWhatsApp;

use kiran99\LaraWhatsApp\Exceptions\WhatsAppConfigurationException;
use kiran99\LaraWhatsApp\Exceptions\WhatsAppException;

class WhatsAppService
{
    protected WhatsAppClient $client;

    public function __construct()
    {
        $accessToken = config('whatsapp.access_token');
        $phoneNumberId = config('whatsapp.phone_number_id');
        $apiVersion = config('whatsapp.api_version');

        if (empty($accessToken)) {
            throw new WhatsAppConfigurationException(
                'WhatsApp access token is not configured. Please set WHATSAPP_ACCESS_TOKEN in your .env file.'
            );
        }

        if (empty($phoneNumberId)) {
            throw new WhatsAppConfigurationException(
                'WhatsApp phone number ID is not configured. Please set WHATSAPP_PHONE_NUMBER_ID in your .env file.'
            );
        }

        $this->client = new WhatsAppClient(
            $accessToken,
            $phoneNumberId,
            $apiVersion,
        );
    }

    public function sendText(string $to, string $message): array
    {
        if (trim($to) === '') {
            throw new WhatsAppException(
                'WhatsApp recipient phone number cannot be empty.'
            );
        }

        if (!preg_match('/^[0-9]+$/', $to)) {
            throw new WhatsAppException(
                'WhatsApp recipient phone number must contain only digits.'
            );
        }

        if (trim($message) === '') {
            throw new WhatsAppException(
                'WhatsApp message cannot be empty.'
            );
        }

        return $this->client->sendText($to, $message);
    }

    public function sendTemplate(
        string $to,
        string $templateName,
        string $languageCode = 'en_US',
        array $header = [],
        array $body = [],
        array $buttons = []
    ): array {
        if (trim($to) === '') {
            throw new WhatsAppException(
                'WhatsApp recipient phone number cannot be empty.'
            );
        }

        if (!preg_match('/^[0-9]+$/', $to)) {
            throw new WhatsAppException(
                'WhatsApp recipient phone number must contain only digits.'
            );
        }

        if (trim($templateName) === '') {
            throw new WhatsAppException(
                'WhatsApp template name cannot be empty.'
            );
        }

        if (trim($languageCode) === '') {
            throw new WhatsAppException(
                'WhatsApp template language code cannot be empty.'
            );
        }

        return $this->client->sendTemplate($to, $templateName, $languageCode, $header, $body, $buttons);
    }
}
