<?php

declare(strict_types=1);

namespace Capell\WidgetCountdown\Filament;

use Capell\Admin\Contracts\Widgets\FilamentWidget;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;

final class CountdownWidget implements FilamentWidget
{
    public static function getWidgetName(): string
    {
        return 'capell-app.countdown';
    }

    public static function make(): Block
    {
        return Block::make(self::getWidgetName())->label(__('capell-extra-widgets::countdown.label'))->schema([
            TextInput::make('title')->label(__('capell-extra-widgets::countdown.title'))->required()->maxLength(120),
            TextInput::make('timezone')->label(__('capell-extra-widgets::countdown.timezone'))->required()->rule('timezone')->default('UTC')->live(onBlur: true),
            // The picker works in the event's own timezone, so the editor types the event's local time and the
            // stored value stays a UTC instant. Filament converts the stored instant into that timezone on load
            // and emits the datetime-local value format the browser input needs.
            DateTimePicker::make('targetUtc')
                ->label(__('capell-extra-widgets::countdown.target_label'))
                ->helperText(__('capell-extra-widgets::countdown.target_helper'))
                ->timezone(static fn (Get $get): string => self::timezone($get))
                ->format(DATE_ATOM)
                ->seconds(false)
                ->required()
                ->dehydrateStateUsing(static fn (mixed $state): ?string => is_string($state) && $state !== ''
                    ? CarbonImmutable::parse($state)->utc()->format(DATE_ATOM)
                    : null),
            TextInput::make('expiredLabel')->label(__('capell-extra-widgets::countdown.expired_label'))->required()->maxLength(120),
            TextInput::make('ctaLabel')->label(__('capell-extra-widgets::countdown.cta_label'))->maxLength(80),
            // The public page leaves the whole countdown out when its stored link is not one of these.
            TextInput::make('ctaUrl')->label(__('capell-extra-widgets::countdown.cta_url'))->maxLength(2048)
                ->regex('/^(?:\/(?!\/)|https?:\/\/)/i')
                ->validationMessages(['regex' => __('capell-extra-widgets::countdown.cta_url_invalid')]),
        ]);
    }

    private static function timezone(Get $get): string
    {
        $timezone = $get('timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'UTC';
    }
}
