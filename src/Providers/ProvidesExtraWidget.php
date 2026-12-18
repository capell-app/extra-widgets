<?php

declare(strict_types=1);

namespace Capell\ExtraWidgets\Providers;

use Override;
use Spatie\LaravelPackageTools\Package;

/**
 * Shared wiring for the widgets this package ships. Each keeps the view namespace,
 * published asset path and resource handles it had as a package of its own.
 */
trait ProvidesExtraWidget
{
    /** The widget's directory under resources/modules and its translation group. */
    abstract protected static function module(): string;

    #[Override]
    public function configurePackage(Package $package): void
    {
        $package->name(static::$name);
    }

    #[Override]
    public function bootingPackage(): void
    {
        $resources = dirname(__DIR__, 2) . '/resources';
        $module = $resources . '/modules/' . static::module();

        $this->loadViewsFrom($module . '/views', static::$name);
        $this->loadTranslationsFrom($resources . '/lang', 'capell-extra-widgets');

        if ($this->app->runningInConsole()) {
            $this->publishes([$module . '/views' => resource_path('views/vendor/' . static::$name)], static::$name . '-views');
            $this->publishes([$module . '/dist' => public_path('vendor/' . static::$name)], static::$name . '-assets');
        }
    }

    #[Override]
    protected function getPackageBaseDir(): string
    {
        return dirname(__DIR__);
    }

    /** The package provider registers the metadata once for all ten widgets. */
    #[Override]
    protected function registerPackageMetadata(): static
    {
        return $this;
    }
}
