<?php

namespace kiran99\LaraWhatsApp\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \kiran99\LaraWhatsApp\WhatsAppService
 */
class WhatsApp extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \kiran99\LaraWhatsApp\WhatsAppService::class;
    }
}
