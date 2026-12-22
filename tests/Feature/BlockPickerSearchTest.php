<?php

declare(strict_types=1);

use Capell\Admin\Actions\Widgets\ResolveBlockPickerMetadataAction;
use Capell\Admin\Data\Widgets\BlockPickerItemViewData;
use Capell\Admin\Support\Widgets\BlockPickerItemPresenter;
use Capell\Admin\Support\Widgets\WidgetDiscovery;
use Capell\Core\Facades\CapellCore;
use Capell\ExtraWidgets\Tests\Support\ExtraWidgetProviders;
use Capell\LayoutBuilder\Support\WidgetExtensions\WidgetExtensionRegistry;
use Illuminate\Contracts\Support\Htmlable;

// Catches: the ten widgets reaching the editor's block picker with no description, filed under
// "Other blocks", and found only by the exact words of their label, so a search for "carousel",
// "survey" or "extra widgets" came back empty.

beforeEach(function (): void {
    CapellCore::forcePackageInstalled('capell-app/extra-widgets');
    ExtraWidgetProviders::register($this->app);
});

/**
 * The picker items ContentBuilder builds for the ten widgets, keyed by widget key.
 *
 * @return array<string, BlockPickerItemViewData>
 */
function extraWidgetPickerItems(): array
{
    $metadata = ResolveBlockPickerMetadataAction::run();
    $discovered = resolve(WidgetDiscovery::class)->registeredWidgets();
    $registry = resolve(WidgetExtensionRegistry::class);
    $presenter = new BlockPickerItemPresenter;
    $items = [];

    foreach (['audio-playlist', 'before-after', 'content-reveal', 'countdown', 'data-chart', 'hotspots', 'live-poll', 'location-map', 'slideshow', 'youtube'] as $widget) {
        $definition = $registry->definition('capell-app.' . $widget);
        assert($definition !== null, $widget);

        $block = $definition->filamentWidget::make();

        expect($discovered)->toHaveKey($block->getName());

        $label = $block->getLabel();

        $items[$widget] = $presenter->present(
            blockName: $block->getName(),
            filamentLabel: $label instanceof Htmlable ? $label->toHtml() : $label,
            filamentIcon: null,
            metadata: $metadata[$block->getName()] ?? null,
            wireClickAction: '',
            fallbackCategory: __('capell-admin::form.block_picker_uncategorized'),
            fallbackIcon: 'heroicon-o-squares-2x2',
        );
    }

    return $items;
}

/**
 * The widgets the picker shows for a search, matched the way its search box matches.
 *
 * @return list<string>
 */
function extraWidgetsFoundBy(string $search): array
{
    $needle = mb_strtolower(trim($search));

    return array_keys(array_filter(
        extraWidgetPickerItems(),
        static fn (BlockPickerItemViewData $item): bool => str_contains($item->searchHaystack, $needle),
    ));
}

it('lists all ten widgets together under Extra widgets, each with a description', function (): void {
    foreach (extraWidgetPickerItems() as $widget => $item) {
        expect($item->category)->toBe('Extra widgets', $widget)
            ->and($item->description)->not->toBe('', $widget)
            ->and($item->description)->not->toContain('::')
            ->and($item->icon)->not->toBe('heroicon-o-squares-2x2', $widget);
    }

    expect(extraWidgetsFoundBy('Extra widgets'))->toHaveCount(10);
});

it('finds each widget by the word an editor would type', function (string $search, string $widget): void {
    expect(extraWidgetsFoundBy($search))->toContain($widget);
})->with([
    'audio playlist by its label' => ['audio playlist', 'audio-playlist'],
    'audio playlist' => ['podcast', 'audio-playlist'],
    'before and after' => ['compare', 'before-after'],
    'content reveal' => ['pop-up', 'content-reveal'],
    'countdown' => ['timer', 'countdown'],
    'data chart' => ['graph', 'data-chart'],
    'hotspots' => ['annotate', 'hotspots'],
    'live poll' => ['survey', 'live-poll'],
    'location map' => ['address', 'location-map'],
    'slideshow' => ['carousel', 'slideshow'],
    'YouTube by its label' => ['YouTube', 'youtube'],
    'YouTube' => ['embed', 'youtube'],
]);

it('keeps unrelated searches from matching every widget', function (): void {
    expect(extraWidgetsFoundBy('carousel'))->toBe(['slideshow'])
        ->and(extraWidgetsFoundBy('survey'))->toBe(['live-poll']);
});
