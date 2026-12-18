<?php

declare(strict_types=1);

namespace Capell\ExtraWidgets\Tests\Support;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class ExtraWidgetProviders
{
    /**
     * Core activates a package's installed runtime only once every provider its
     * manifest declares is loaded, so tests register them all, as Composer does.
     */
    public static function register(Application $app): void
    {
        /** @var array{extra: array{laravel: array{providers: list<class-string<ServiceProvider>>}}} $composer */
        $composer = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);

        foreach ($composer['extra']['laravel']['providers'] as $provider) {
            $app->register($provider);
        }
    }
}
