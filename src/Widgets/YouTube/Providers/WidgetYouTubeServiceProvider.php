<?php

declare(strict_types=1);

namespace Capell\WidgetYouTube\Providers;

use Capell\Core\Data\Rendering\Assets\FrontendResourceData;
use Capell\Core\Enums\PackageTypeEnum;
use Capell\Core\Enums\PresentationLoadingStrategy;
use Capell\Core\Facades\CapellCore;
use Capell\Core\Support\Packages\AbstractPackageServiceProvider;
use Capell\ExtraWidgets\Providers\ProvidesExtraWidget;
use Capell\Frontend\Data\Assets\FrontendResourceGroupData;
use Capell\Frontend\Data\Assets\PublicResourceSourceData;
use Capell\Frontend\Support\Assets\FrontendResourceRegistry;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionCapabilitiesData;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionDefinitionData;
use Capell\LayoutBuilder\Enums\WidgetPresentationCapability;
use Capell\LayoutBuilder\Support\WidgetExtensions\WidgetExtensionRegistrar;
use Capell\WidgetYouTube\Actions\ResolveYouTubePayloadsAction;
use Capell\WidgetYouTube\Data\YouTubeInputData;
use Capell\WidgetYouTube\Data\YouTubeRenderData;
use Capell\WidgetYouTube\Filament\YouTubeWidget;
use Override;

final class WidgetYouTubeServiceProvider extends AbstractPackageServiceProvider
{
    use ProvidesExtraWidget;

    public static string $name = 'capell-widget-youtube';

    public static string $packageName = 'capell-app/extra-widgets';

    public static PackageTypeEnum $type = PackageTypeEnum::Package;

    protected static function module(): string
    {
        return 'youtube';
    }

    #[Override]
    protected function bootInstalledRuntime(): void
    {
        resolve(WidgetExtensionRegistrar::class)->register(new WidgetExtensionDefinitionData(
            key: 'capell-app.youtube',
            packageName: self::$packageName,
            stateVersion: 1,
            filamentWidget: YouTubeWidget::class,
            inputData: YouTubeInputData::class,
            renderData: YouTubeRenderData::class,
            batchPayloadResolver: ResolveYouTubePayloadsAction::class,
            fallbackView: 'capell-widget-youtube::widget',
            components: ['blade' => 'capell::widgets.capell-app.youtube'],
            resourceGroups: ['capell-app.widget-youtube'],
            defaultResourceLoadingStrategy: PresentationLoadingStrategy::Interaction,
            capabilities: new WidgetExtensionCapabilitiesData(requiresInstanceIdentity: true, presentationCapabilities: [WidgetPresentationCapability::Width, WidgetPresentationCapability::Alignment, WidgetPresentationCapability::LoadingStrategy]),
        ));

        resolve(FrontendResourceRegistry::class)->register(new FrontendResourceGroupData(
            key: 'capell-app.widget-youtube',
            label: 'YouTube widget',
            package: self::$packageName,
            resources: [
                FrontendResourceData::style(
                    handle: 'capell-app/widget-youtube:widget-style',
                    package: self::$packageName,
                    source: new PublicResourceSourceData('/vendor/capell-widget-youtube/widget.css'),
                    loadingStrategy: PresentationLoadingStrategy::Visible,
                ),
                FrontendResourceData::classicScript(
                    handle: 'capell-app/widget-youtube:widget-script',
                    package: self::$packageName,
                    source: new PublicResourceSourceData('/vendor/capell-widget-youtube/widget.js'),
                    loadingStrategy: PresentationLoadingStrategy::Interaction,
                ),
            ],
        ));
    }

    #[Override]
    protected function isPackageInstalled(): bool
    {
        return CapellCore::isPackageInstalled(self::$packageName);
    }
}
