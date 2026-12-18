<?php

declare(strict_types=1);

namespace Capell\ExtraWidgets\Upgrade;

use Capell\Core\Actions\InstallPackageAction;
use Capell\Core\Contracts\UpgradeTaskContract;
use Capell\Core\Data\UpgradeContext;
use Capell\Core\Enums\ExtensionStatusEnum;
use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\CapellExtension;
use Capell\ExtraWidgets\Providers\ExtraWidgetsServiceProvider;
use Override;

/**
 * Composer swaps the old widget packages for Extra widgets, but a site's installed record still names the old ones,
 * so its widgets would stop showing. This turns Extra widgets on for those sites and clears the old records.
 *
 * A task rather than an upgrade step, because steps run in a transaction and installing a package runs migrations.
 * Once the old records are gone there is nothing left for it to do.
 */
final class EnableExtraWidgetsUpgradeTask implements UpgradeTaskContract
{
    public const string TAG = 'capell.upgrade-tasks';

    /** @var list<string> */
    public const array FORMER_PACKAGES = [
        'capell-app/widget-showcase',
        'capell-app/widget-audio-playlist',
        'capell-app/widget-before-after',
        'capell-app/widget-content-reveal',
        'capell-app/widget-countdown',
        'capell-app/widget-data-chart',
        'capell-app/widget-hotspots',
        'capell-app/widget-live-poll',
        'capell-app/widget-location-map',
        'capell-app/widget-slideshow',
        'capell-app/widget-youtube',
    ];

    #[Override]
    public function label(): string
    {
        return (string) __('capell-extra-widgets::package.upgrade_enable');
    }

    #[Override]
    public function run(UpgradeContext $context): bool
    {
        $former = CapellExtension::query()->whereIn('composer_name', self::FORMER_PACKAGES)->get();

        if ($former->contains('status', ExtensionStatusEnum::Enabled) && $this->neverSettled()) {
            InstallPackageAction::run(
                CapellCore::getPackage(ExtraWidgetsServiceProvider::$packageName),
                arguments: ['--no-interaction' => true],
            );
        }

        $former->each(static fn (CapellExtension $extension): ?bool => $extension->delete());

        return true;
    }

    /** Someone who already turned Extra widgets on or off keeps that choice; a failed attempt is tried again. */
    private function neverSettled(): bool
    {
        $status = CapellExtension::query()
            ->where('composer_name', ExtraWidgetsServiceProvider::$packageName)
            ->first()
            ?->status;

        return ! in_array($status, [ExtensionStatusEnum::Enabled, ExtensionStatusEnum::Disabled], true);
    }
}
