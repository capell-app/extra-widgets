<?php

declare(strict_types=1);

use Capell\Admin\Contracts\Widgets\FilamentWidget;
use Capell\Core\Facades\CapellCore;
use Capell\ExtraWidgets\Tests\Support\ExtraWidgetProviders;
use Capell\Tests\Support\SchemaStateHarness;
use Capell\WidgetAudioPlaylist\Filament\AudioPlaylistWidget;
use Capell\WidgetBeforeAfter\Filament\BeforeAfterWidget;
use Capell\WidgetContentReveal\Filament\ContentRevealWidget;
use Capell\WidgetCountdown\Filament\CountdownWidget;
use Capell\WidgetDataChart\Filament\DataChartWidget;
use Capell\WidgetHotspots\Filament\HotspotsWidget;
use Capell\WidgetLivePoll\Filament\LivePollWidget;
use Capell\WidgetLocationMap\Filament\LocationMapWidget;
use Capell\WidgetSlideshow\Filament\SlideshowWidget;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Hidden;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

beforeEach(function (): void {
    CapellCore::forcePackageInstalled('capell-app/extra-widgets');
    ExtraWidgetProviders::register($this->app);
});

/**
 * @param  class-string<FilamentWidget>  $widget
 * @param  array<string, mixed>  $data
 * @return list<string>
 */
function extraWidgetFieldNames(string $widget, array $data, string $locale): array
{
    app()->setLocale($locale);
    $schema = Schema::make(new SchemaStateHarness)
        ->components([Builder::make('content')->blocks([$widget::make()])])
        ->statePath('data');
    $schema->fill(['content' => [['type' => $widget::getWidgetName(), 'data' => $data]]]);

    $names = [];
    foreach ($schema->getFlatFields(withAbsoluteKeys: true) as $field) {
        if (! $field instanceof Hidden && ! $field instanceof Builder) {
            $label = $field->getLabel();
            $names[] = $label instanceof Htmlable ? $label->toHtml() : (string) $label;
        }
    }

    return $names;
}

// Catches: a field without a name of its own shows the English of its key, such as "Opens at", to a German editor.
it('names every field of a widget in the language of the editor', function (string $widget, array $data): void {
    /** @var class-string<FilamentWidget> $widget */
    $german = extraWidgetFieldNames($widget, $data, 'de');
    $english = extraWidgetFieldNames($widget, $data, 'en');

    expect($german)->not->toBeEmpty()
        ->and(array_values(array_intersect_assoc($german, $english)))->toBe([]);
})->with([
    'audio playlist' => [AudioPlaylistWidget::class, ['tracks' => [['chapters' => [[]]]]]],
    'before and after' => [BeforeAfterWidget::class, []],
    'content reveal' => [ContentRevealWidget::class, ['cards' => [[]]]],
    'countdown' => [CountdownWidget::class, []],
    'data chart' => [DataChartWidget::class, ['series' => [['points' => [[]]]]]],
    'hotspots' => [HotspotsWidget::class, ['hotspots' => [[]]]],
    'live poll' => [LivePollWidget::class, ['options' => [[]]]],
    'location map' => [LocationMapWidget::class, ['markers' => [[]]]],
    'slideshow' => [SlideshowWidget::class, ['slides' => [[]]]],
]);
