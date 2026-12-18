<?php

declare(strict_types=1);

use Capell\Core\Facades\CapellCore;
use Capell\ExtraWidgets\Tests\Support\ExtraWidgetProviders;
use Capell\LayoutBuilder\Support\WidgetExtensions\WidgetExtensionRegistry;
use Capell\WidgetContentReveal\Data\ContentRevealInputData;
use Capell\WidgetContentReveal\Health\WidgetContentRevealHealthCheck;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    CapellCore::forcePackageInstalled('capell-app/extra-widgets');
    ExtraWidgetProviders::register($this->app);
});
it('registers all supported reveal behaviors', function (): void {
    expect(resolve(WidgetExtensionRegistry::class)->definition('capell-app.content-reveal')?->capabilities->supportedInteractionBehaviors)->toHaveCount(4)->and(WidgetContentRevealHealthCheck::passed())->toBeTrue();
});
it('requires stable target identities and bounded cards', function (): void {
    expect(fn () => ContentRevealInputData::validateAndCreate(['heading' => 'More', 'cards' => [['title' => 'Card', 'teaser' => 'Text', 'buttonLabel' => 'Open', 'targetInstanceId' => 'unsafe']]]))->toThrow(ValidationException::class);
});
