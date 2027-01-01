<?php

declare(strict_types=1);

use Capell\Core\Facades\CapellCore;
use Capell\ExtraWidgets\Tests\Support\ExtraWidgetProviders;
use Capell\WidgetBeforeAfter\Data\BeforeAfterRenderData;
use Dom\HTMLDocument;

/*
 * Bug caught: with scripts blocked the slider still showed but did nothing.
 * The range control must stay hidden until the script marks the widget ready.
 */
// Outcome: a visitor without scripts sees no slider that does nothing
it('hides the range control until the script marks the widget ready', function (): void {
    CapellCore::forcePackageInstalled('capell-app/extra-widgets');
    ExtraWidgetProviders::register($this->app);
    $css = (string) file_get_contents(dirname(__DIR__, 3) . '/resources/modules/before-after/dist/widget.css');
    $page = HTMLDocument::createFromString(view('capell-widget-before-after::widget', ['renderData' => BeforeAfterRenderData::from([
        'beforeImage' => 'before.jpg', 'beforeAlt' => 'Before', 'beforeLabel' => 'Before', 'afterImage' => 'after.jpg', 'afterAlt' => 'After', 'afterLabel' => 'After',
    ])])->render(), LIBXML_NOERROR);

    expect($css)->toMatch('/\.capell-before-after:not\(\.is-ready\)\s+label\s*\{\s*display:\s*none;/')
        ->and($page->querySelector('.capell-before-after:not(.is-ready) label input[type="range"]'))->not->toBeNull();
});
