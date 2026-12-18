<?php

declare(strict_types=1);

namespace Capell\WidgetSlideshow\Filament;

use Capell\Admin\Contracts\Widgets\FilamentWidget;
use Capell\LayoutBuilder\Filament\Components\Forms\WidgetFileUpload;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Override;

final class SlideshowWidget implements FilamentWidget
{
    #[Override]
    public static function getWidgetName(): string
    {
        return 'capell-app.slideshow';
    }

    #[Override]
    public static function make(): Block
    {
        return Block::make(self::getWidgetName())
            ->label(__('capell-extra-widgets::slideshow.label'))
            ->schema([
                TextInput::make('label')->label(__('capell-extra-widgets::slideshow.accessible_label'))->required()->maxLength(100),
                Repeater::make('slides')->label(__('capell-extra-widgets::slideshow.slides'))->minItems(1)->maxItems(20)->schema([
                    WidgetFileUpload::make('image')->label(__('capell-extra-widgets::slideshow.image'))->image()->required(),
                    TextInput::make('alt')->label(__('capell-extra-widgets::slideshow.alt'))->required()->maxLength(180),
                    TextInput::make('caption')->label(__('capell-extra-widgets::slideshow.caption'))->maxLength(300),
                    TextInput::make('ctaLabel')->label(__('capell-extra-widgets::slideshow.cta_label'))->maxLength(80)
                        ->requiredWith('ctaUrl')
                        ->validationMessages(['required_with' => __('capell-extra-widgets::slideshow.cta_label_required')]),
                    TextInput::make('ctaUrl')->label(__('capell-extra-widgets::slideshow.cta_url'))->maxLength(2048)
                        ->requiredWith('ctaLabel')
                        ->regex('/^(?:\/(?!\/)|https?:\/\/)/i')
                        ->validationMessages([
                            'required_with' => __('capell-extra-widgets::slideshow.cta_url_required'),
                            'regex' => __('capell-extra-widgets::slideshow.cta_url_invalid'),
                        ]),
                ]),
                Toggle::make('autoAdvance')->label(__('capell-extra-widgets::slideshow.auto_advance'))->helperText(__('capell-extra-widgets::slideshow.auto_advance_helper'))->default(false),
            ]);
    }
}
