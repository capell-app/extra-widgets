<?php

declare(strict_types=1);

namespace Capell\ExtraWidgets\Providers;

use Capell\Admin\Contracts\Widgets\BlockPickerMetadataProvider;
use Capell\Core\Enums\PackageTypeEnum;
use Capell\Core\Support\Packages\AbstractPackageServiceProvider;
use Capell\ExtraWidgets\Support\ExtraWidgetsBlockPickerMetadata;
use Capell\ExtraWidgets\Upgrade\EnableExtraWidgetsUpgradeTask;
use Override;
use Spatie\LaravelPackageTools\Package;

/** Owns the package's metadata. Each widget registers itself from its own provider. */
final class ExtraWidgetsServiceProvider extends AbstractPackageServiceProvider
{
    public static string $name = 'capell-extra-widgets';

    public static string $packageName = 'capell-app/extra-widgets';

    public static PackageTypeEnum $type = PackageTypeEnum::Package;

    #[Override]
    public function configurePackage(Package $package): void
    {
        $package->name(self::$name)->hasTranslations();
    }

    /** Registered before the package is installed, because the sites that need it only have the old packages recorded. */
    #[Override]
    public function registeringPackage(): void
    {
        parent::registeringPackage();

        $this->app->tag([EnableExtraWidgetsUpgradeTask::class], EnableExtraWidgetsUpgradeTask::TAG);
    }

    /** Gives the editor's block picker a description, an icon and search words for each widget. */
    #[Override]
    protected function bootInstalledRuntime(): void
    {
        $this->app->tag([ExtraWidgetsBlockPickerMetadata::class], BlockPickerMetadataProvider::TAG);
    }
}
