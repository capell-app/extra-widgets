<?php

declare(strict_types=1);

namespace Capell\WidgetLocationMap\Filament;

use Capell\Admin\Contracts\Widgets\FilamentWidget;
use Capell\WidgetLocationMap\Data\LocationMapRenderData;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

final class LocationMapWidget implements FilamentWidget
{
    public static function getWidgetName(): string
    {
        return 'capell-app.location-map';
    }

    public static function make(): Block
    {
        return Block::make(self::getWidgetName())->label(__('capell-extra-widgets::location-map.label'))->schema([TextInput::make('title')->label(__('capell-extra-widgets::location-map.title'))->required()->maxLength(120), Select::make('headingLevel')->label(__('capell-extra-widgets::location-map.heading_level'))->helperText(__('capell-extra-widgets::location-map.heading_level_helper'))->options(array_combine(LocationMapRenderData::HEADING_LEVELS, array_map(static fn (string $level): string => __('capell-extra-widgets::location-map.heading_level_option', ['level' => substr($level, 1)]), LocationMapRenderData::HEADING_LEVELS)))->default('h2')->required(), Repeater::make('markers')->label(__('capell-extra-widgets::location-map.markers'))->minItems(1)->maxItems(20)->reorderable()->schema([TextInput::make('label')->label(__('capell-extra-widgets::location-map.marker_label'))->required()->maxLength(100), TextInput::make('latitude')->label(__('capell-extra-widgets::location-map.latitude'))->numeric()->minValue(-90)->maxValue(90)->required(), TextInput::make('longitude')->label(__('capell-extra-widgets::location-map.longitude'))->numeric()->minValue(-180)->maxValue(180)->required(), TextInput::make('address')->label(__('capell-extra-widgets::location-map.address'))->maxLength(300)])]);
    }
}
