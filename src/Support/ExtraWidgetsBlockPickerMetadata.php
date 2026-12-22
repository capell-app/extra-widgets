<?php

declare(strict_types=1);

namespace Capell\ExtraWidgets\Support;

use Capell\Admin\Contracts\Widgets\BlockPickerMetadataProvider;
use Capell\Admin\Data\Widgets\BlockPickerItemMetadataData;
use Filament\Support\Icons\Heroicon;
use Override;

/**
 * Gives the ten widgets a description, an icon and the words editors search for in the block
 * picker, and groups them under the package's name, so each one is found by what it does.
 */
final class ExtraWidgetsBlockPickerMetadata implements BlockPickerMetadataProvider
{
    /**
     * @return array<string, BlockPickerItemMetadataData>
     */
    #[Override]
    public function blockPickerMetadata(): array
    {
        $category = (string) __('capell-extra-widgets::picker.category');

        $widgets = [
            'audio-playlist' => [__('capell-extra-widgets::audio-playlist.label'), __('capell-extra-widgets::picker.audio-playlist.description'), __('capell-extra-widgets::picker.audio-playlist.search_terms'), Heroicon::OutlinedMusicalNote],
            'before-after' => [__('capell-extra-widgets::before-after.label'), __('capell-extra-widgets::picker.before-after.description'), __('capell-extra-widgets::picker.before-after.search_terms'), Heroicon::OutlinedArrowsRightLeft],
            'content-reveal' => [__('capell-extra-widgets::content-reveal.label'), __('capell-extra-widgets::picker.content-reveal.description'), __('capell-extra-widgets::picker.content-reveal.search_terms'), Heroicon::OutlinedWindow],
            'countdown' => [__('capell-extra-widgets::countdown.label'), __('capell-extra-widgets::picker.countdown.description'), __('capell-extra-widgets::picker.countdown.search_terms'), Heroicon::OutlinedClock],
            'data-chart' => [__('capell-extra-widgets::data-chart.label'), __('capell-extra-widgets::picker.data-chart.description'), __('capell-extra-widgets::picker.data-chart.search_terms'), Heroicon::OutlinedChartBar],
            'hotspots' => [__('capell-extra-widgets::hotspots.label'), __('capell-extra-widgets::picker.hotspots.description'), __('capell-extra-widgets::picker.hotspots.search_terms'), Heroicon::OutlinedMapPin],
            'live-poll' => [__('capell-extra-widgets::live-poll.label'), __('capell-extra-widgets::picker.live-poll.description'), __('capell-extra-widgets::picker.live-poll.search_terms'), Heroicon::OutlinedHandRaised],
            'location-map' => [__('capell-extra-widgets::location-map.label'), __('capell-extra-widgets::picker.location-map.description'), __('capell-extra-widgets::picker.location-map.search_terms'), Heroicon::OutlinedMap],
            'slideshow' => [__('capell-extra-widgets::slideshow.label'), __('capell-extra-widgets::picker.slideshow.description'), __('capell-extra-widgets::picker.slideshow.search_terms'), Heroicon::OutlinedPhoto],
            'youtube' => [__('capell-extra-widgets::youtube.label'), __('capell-extra-widgets::picker.youtube.description'), __('capell-extra-widgets::picker.youtube.search_terms'), Heroicon::OutlinedPlayCircle],
        ];

        $metadata = [];

        foreach ($widgets as $widget => [$label, $description, $terms, $icon]) {
            $metadata['capell-app.' . $widget] = new BlockPickerItemMetadataData(
                label: (string) $label,
                description: (string) $description,
                category: $category,
                icon: 'heroicon-' . $icon->value,
                searchTerms: [$widget, str_replace('-', ' ', $widget), ...(is_array($terms) ? array_values(array_filter($terms, is_string(...))) : [])],
            );
        }

        return $metadata;
    }
}
