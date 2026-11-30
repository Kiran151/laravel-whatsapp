<?php

namespace kiran99\LaraWhatsApp\Messages;

class WhatsAppMessage
{
    public function __construct(
        public readonly string $type,
        public readonly ?string $content = null,
        public readonly ?string $name = null,
        public readonly ?string $language = null,
        public readonly array $parameters = [],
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
        array $parameters = [],
    ): self {
        return new self(
            type: 'template',
            name: $name,
            language: $language,
            parameters: $parameters,
        );
    }
}
