<?php

declare(strict_types=1);

use Capell\Core\Facades\CapellCore;
use Capell\ExtraWidgets\Tests\Support\ExtraWidgetProviders;
use Capell\WidgetYouTube\Filament\YouTubeWidget;
use Filament\Forms\Components\TextInput;

/*
 * Bug caught: the editor labelled the title field "Iframe title", developer
 * jargon, and never said the video code on its own is accepted.
 */
beforeEach(function (): void {
    CapellCore::forcePackageInstalled('capell-app/extra-widgets');
    ExtraWidgetProviders::register($this->app);
});

it('labels the video fields in plain words', function (): void {
    $labels = [];

    $children = YouTubeWidget::make()->getDefaultChildComponents();
    assert(is_array($children));

    foreach ($children as $component) {
        if ($component instanceof TextInput) {
            $labels[$component->getName()] = $component->getLabel();
        }
    }

    expect($labels['title'] ?? null)->toBe('Video title')
        ->and($labels['videoId'] ?? null)->toBe('YouTube URL')
        ->and(__('capell-extra-widgets::youtube.title_helper'))->toContain('Screen readers')
        ->and(__('capell-extra-widgets::youtube.url_helper'))->toContain('video code on its own');
});
