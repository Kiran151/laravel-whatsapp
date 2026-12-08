<?php

namespace kiran99\LaraWhatsApp\Messages;

class WhatsAppMessage
{
    public function __construct(
        public readonly string $type,
        public readonly ?string $content = null,
        public readonly ?string $name = null,
        public readonly ?string $language = null,
        public readonly array $header = [],
        public readonly array $body = [],
        public readonly array $buttons = [],
    ) {}

    public static function text(string $content): self
    {
        return new self(
            type: 'text',
            content: $content,
        );
    }

    public static function template(
        string $name,
        string $language = 'en_US',
        array $header = [],
        array $body = [],
        array $buttons = [],
    ): self {
        return new self(
            type: 'template',
            name: $name,
            language: $language,
            header: $header,
            body: $body,
            buttons: $buttons,
        );
    }
}
