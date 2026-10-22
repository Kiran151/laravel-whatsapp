<?php

namespace kiran99\LaraWhatsApp;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class WhatsAppServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('laravel-whatsapp')
            ->hasConfigFile('whatsapp');
    }

    public function register(): void
    {
        parent::register();

        $this->app->singleton(WhatsAppService::class, function () {
            return new WhatsAppService();
        });
    }
}
