<?php

declare(strict_types=1);

namespace Capell\WidgetDataChart\Filament;

use Capell\Admin\Contracts\Widgets\FilamentWidget;
use Capell\WidgetDataChart\Enums\ChartType;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Override;

final class DataChartWidget implements FilamentWidget
{
    #[Override]
    public static function getWidgetName(): string
    {
        return 'capell-app.data-chart';
    }

    #[Override]
    public static function make(): Block
    {
        return Block::make(self::getWidgetName())->label(__('capell-extra-widgets::data-chart.label'))->schema([
            TextInput::make('title')->label(__('capell-extra-widgets::data-chart.title'))->required()->maxLength(120),
            Select::make('type')->label(__('capell-extra-widgets::data-chart.type'))->options(ChartType::class)->default(ChartType::Bar->value)->live()->helperText(__('capell-extra-widgets::data-chart.donut_help'))->required(),
            Repeater::make('series')->label(__('capell-extra-widgets::data-chart.series_list'))->minItems(1)->maxItems(8)->schema([
                TextInput::make('label')->label(__('capell-extra-widgets::data-chart.series_label'))->required()->maxLength(80),
                Repeater::make('points')->label(__('capell-extra-widgets::data-chart.points'))->minItems(1)->maxItems(50)->schema([
                    TextInput::make('label')->label(__('capell-extra-widgets::data-chart.point_label'))->required()->maxLength(80),
                    TextInput::make('value')->label(__('capell-extra-widgets::data-chart.value'))->numeric()->minValue(fn (Get $get): int => in_array(
                        $get('../../../../type'),
                        [
                            ChartType::Donut,
                            ChartType::Donut->value,
                        ],
                        true,
                    ) ? 0 : -1000000)->maxValue(1000000)->required(),
                ]),
            ]),
        ]);
    }
}
