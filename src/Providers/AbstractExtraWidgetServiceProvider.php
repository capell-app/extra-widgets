<?php

declare(strict_types=1);

namespace Capell\ExtraWidgets\Providers;

use Capell\Core\Data\Rendering\Assets\FrontendResourceData;
use Capell\Core\Enums\PresentationLoadingStrategy;
use Capell\Frontend\Data\Assets\FrontendResourceGroupData;
use Capell\Frontend\Data\Assets\PublicResourceSourceData;
use Capell\Frontend\Support\Assets\FrontendResourceRegistry;
use Capell\LayoutBuilder\Providers\AbstractFoundationWidgetServiceProvider;
use Override;

abstract class AbstractExtraWidgetServiceProvider extends AbstractFoundationWidgetServiceProvider
{
    use ProvidesExtraWidget;

    #[Override]
    protected function registerResources(): void
    {
        $handle = 'capell-app/widget-' . static::module();

        resolve(FrontendResourceRegistry::class)->register(new FrontendResourceGroupData(
            key: static::resourceGroup(),
            label: static::$name,
            package: static::$packageName,
            resources: [
                FrontendResourceData::style(
                    handle: $handle . ':widget-style',
                    package: static::$packageName,
                    source: new PublicResourceSourceData('/vendor/' . static::$name . '/widget.css'),
                    loadingStrategy: PresentationLoadingStrategy::Visible,
                ),
                FrontendResourceData::classicScript(
                    handle: $handle . ':widget-script',
                    package: static::$packageName,
                    source: new PublicResourceSourceData('/vendor/' . static::$name . '/widget.js'),
                    loadingStrategy: static::scriptLoadingStrategy(),
                ),
            ],
        ));
    }
}
