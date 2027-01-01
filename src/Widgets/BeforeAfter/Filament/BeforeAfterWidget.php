<?php

declare(strict_types=1);

namespace Capell\WidgetBeforeAfter\Filament;

use Capell\Admin\Contracts\Widgets\FilamentWidget;
use Capell\LayoutBuilder\Filament\Components\Forms\WidgetFileUpload;
use Capell\WidgetBeforeAfter\Enums\ComparisonOrientation;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Slider;
use Filament\Forms\Components\TextInput;

final class BeforeAfterWidget implements FilamentWidget
{
    public static function getWidgetName(): string
    {
        return 'capell-app.before-after';
    }

    public static function make(): Block
    {
        return Block::make(self::getWidgetName())->label(__('capell-extra-widgets::before-after.label'))->schema([WidgetFileUpload::make('beforeImage')->label(__('capell-extra-widgets::before-after.before_image'))->image()->required(), TextInput::make('beforeAlt')->label(__('capell-extra-widgets::before-after.before_alt'))->required()->maxLength(180), TextInput::make('beforeLabel')->label(__('capell-extra-widgets::before-after.before_label'))->required()->maxLength(60), WidgetFileUpload::make('afterImage')->label(__('capell-extra-widgets::before-after.after_image'))->image()->required(), TextInput::make('afterAlt')->label(__('capell-extra-widgets::before-after.after_alt'))->required()->maxLength(180), TextInput::make('afterLabel')->label(__('capell-extra-widgets::before-after.after_label'))->required()->maxLength(60), Select::make('orientation')->label(__('capell-extra-widgets::before-after.orientation'))->options(ComparisonOrientation::class)->default(ComparisonOrientation::Horizontal->value)->required(), Slider::make('startingPosition')->label(__('capell-extra-widgets::before-after.starting_position'))->range(minValue: 0, maxValue: 100)->default(50)]);
    }
}
