<?php

declare(strict_types=1);

use Capell\Core\Actions\InstallPackageAction;
use Capell\Core\Data\PackageData;
use Capell\Core\Data\UpgradeContext;
use Capell\Core\Enums\ExtensionStatusEnum;
use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\CapellExtension;
use Capell\ExtraWidgets\Providers\ExtraWidgetsServiceProvider;
use Capell\ExtraWidgets\Upgrade\EnableExtraWidgetsUpgradeTask;
use Capell\LayoutBuilder\Support\WidgetExtensions\WidgetExtensionRegistry;
use Capell\Tests\Support\Concerns\WritesIntoItsOwnSkeleton;

uses(WritesIntoItsOwnSkeleton::class);

beforeEach(function (): void {
    $this->app->register(ExtraWidgetsServiceProvider::class);
});

function recordExtraWidgetsExtension(string $name, ExtensionStatusEnum $status): void
{
    CapellExtension::query()->create(['composer_name' => $name, 'name' => $name, 'status' => $status, 'installed_at' => now()]);
}

function runExtraWidgetsTask(): bool
{
    return resolve(EnableExtraWidgetsUpgradeTask::class)->run(new UpgradeContext(composerVersions: [], ledgerVersions: [], appliedStepIds: []));
}

it('is run by capell:upgrade even before Extra widgets is installed', function (): void {
    $tasks = array_map(static fn (object $task): string => $task::class, iterator_to_array(app()->tagged('capell.upgrade-tasks')));

    expect($tasks)->toContain(EnableExtraWidgetsUpgradeTask::class)
        ->and(resolve(EnableExtraWidgetsUpgradeTask::class)->label())->not->toContain('::');
});

it('turns Extra widgets on for a site that had one of the old widget packages, then clears the old records', function (string $former): void {
    recordExtraWidgetsExtension($former, ExtensionStatusEnum::Enabled);
    recordExtraWidgetsExtension('capell-app/unrelated', ExtensionStatusEnum::Enabled);
    InstallPackageAction::shouldRun()->once()->withArgs(static fn (PackageData $package): bool => $package->name === 'capell-app/extra-widgets');

    expect(runExtraWidgetsTask())->toBeTrue()
        ->and(CapellExtension::query()->where('composer_name', $former)->exists())->toBeFalse()
        ->and(CapellExtension::query()->where('composer_name', 'capell-app/unrelated')->exists())->toBeTrue();
})->with(['capell-app/widget-showcase', 'capell-app/widget-youtube', 'capell-app/widget-live-poll']);

it('leaves the widgets working after the real install', function (): void {
    recordExtraWidgetsExtension('capell-app/widget-youtube', ExtensionStatusEnum::Enabled);
    $shared = $this->sharedSkeletonFiles();

    expect(runExtraWidgetsTask())->toBeTrue()
        ->and(CapellExtension::query()->where('composer_name', 'capell-app/extra-widgets')->value('status'))->toBe(ExtensionStatusEnum::Enabled)
        ->and(CapellCore::isPackageEnabled('capell-app/extra-widgets'))->toBeTrue()
        ->and(resolve(WidgetExtensionRegistry::class)->definition('capell-app.youtube'))->not->toBeNull()
        ->and(CapellExtension::query()->where('composer_name', 'capell-app/widget-youtube')->exists())->toBeFalse()
        // A real install copies migrations into the application, and the shared one is read by every later test.
        ->and($this->sharedSkeletonFiles())->toBe($shared);
});

it('tries again after an earlier attempt failed', function (): void {
    recordExtraWidgetsExtension('capell-app/widget-countdown', ExtensionStatusEnum::Enabled);
    recordExtraWidgetsExtension('capell-app/extra-widgets', ExtensionStatusEnum::Failed);
    InstallPackageAction::shouldRun()->once();

    expect(runExtraWidgetsTask())->toBeTrue();
});

it('keeps the old record when the install fails, so the next upgrade can retry', function (): void {
    recordExtraWidgetsExtension('capell-app/widget-countdown', ExtensionStatusEnum::Enabled);
    InstallPackageAction::shouldRun()->once()->andThrow(new RuntimeException('Migration failed.'));

    expect(runExtraWidgetsTask(...))->toThrow(RuntimeException::class, 'Migration failed.')
        ->and(CapellExtension::query()->where('composer_name', 'capell-app/widget-countdown')->exists())->toBeTrue();
});

it('leaves Extra widgets alone when nobody was using the old packages or it was turned off on purpose', function (?ExtensionStatusEnum $former, ?ExtensionStatusEnum $current): void {
    if ($former instanceof ExtensionStatusEnum) {
        recordExtraWidgetsExtension('capell-app/widget-slideshow', $former);
    }

    if ($current instanceof ExtensionStatusEnum) {
        recordExtraWidgetsExtension('capell-app/extra-widgets', $current);
    }

    InstallPackageAction::shouldNotRun();

    expect(runExtraWidgetsTask())->toBeTrue()
        ->and(CapellExtension::query()->where('composer_name', 'capell-app/widget-slideshow')->exists())->toBeFalse()
        ->and(CapellExtension::query()->where('composer_name', 'capell-app/extra-widgets')->value('status'))->toBe($current);
})->with([
    'never installed' => [null, null],
    'old widget disabled' => [ExtensionStatusEnum::Disabled, null],
    'new package disabled' => [ExtensionStatusEnum::Enabled, ExtensionStatusEnum::Disabled],
    'new package already on' => [ExtensionStatusEnum::Enabled, ExtensionStatusEnum::Enabled],
]);

it('covers every package that Composer replaces', function (): void {
    $composer = capell_json_file_array(dirname(__DIR__, 2) . '/composer.json');
    $replaced = data_get($composer, 'replace');
    assert(is_array($replaced));

    expect(EnableExtraWidgetsUpgradeTask::FORMER_PACKAGES)->toEqualCanonicalizing(array_keys($replaced));
});
