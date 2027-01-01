<?php

declare(strict_types=1);

namespace Capell\WidgetAudioPlaylist\Filament;

use Capell\Admin\Contracts\Widgets\FilamentWidget;
use Capell\LayoutBuilder\Filament\Components\Forms\WidgetFileUpload;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

final class AudioPlaylistWidget implements FilamentWidget
{
    public static function getWidgetName(): string
    {
        return 'capell-app.audio-playlist';
    }

    public static function make(): Block
    {
        return Block::make(self::getWidgetName())->label(__('capell-extra-widgets::audio-playlist.label'))->schema([TextInput::make('title')->label(__('capell-extra-widgets::audio-playlist.title'))->required()->maxLength(120), Repeater::make('tracks')->label(__('capell-extra-widgets::audio-playlist.tracks'))->minItems(1)->maxItems(20)->reorderable()->schema([TextInput::make('title')->label(__('capell-extra-widgets::audio-playlist.track_title'))->required()->maxLength(120), TextInput::make('artist')->label(__('capell-extra-widgets::audio-playlist.artist'))->required()->maxLength(120), WidgetFileUpload::make('audio')->label(__('capell-extra-widgets::audio-playlist.audio'))->acceptedFileTypes(['audio/mpeg', 'audio/mp4', 'audio/ogg', 'audio/wav'])->required(), WidgetFileUpload::make('artwork')->label(__('capell-extra-widgets::audio-playlist.artwork'))->image(), Textarea::make('transcript')->label(__('capell-extra-widgets::audio-playlist.transcript'))->maxLength(20000), Repeater::make('chapters')->label(__('capell-extra-widgets::audio-playlist.chapters'))->maxItems(50)->schema([TextInput::make('label')->label(__('capell-extra-widgets::audio-playlist.chapter_label'))->required()->maxLength(100), TextInput::make('startSeconds')->label(__('capell-extra-widgets::audio-playlist.start_seconds'))->integer()->minValue(0)->maxValue(86400)->required()])])]);
    }
}
