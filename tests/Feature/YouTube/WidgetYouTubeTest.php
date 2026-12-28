<?php

declare(strict_types=1);

use Capell\Core\Contracts\Privacy\ConsentDecisionProvider;
use Capell\Core\Data\Rendering\Assets\FrontendResourceData;
use Capell\Core\Enums\ConsentCategory;
use Capell\Core\Enums\ConsentDecision;
use Capell\Core\Enums\PresentationLoadingStrategy;
use Capell\Core\Facades\CapellCore;
use Capell\Core\Support\Privacy\ConsentSettings;
use Capell\ExtraWidgets\Tests\Support\ExtraWidgetProviders;
use Capell\Frontend\Actions\AssertPublicHtmlContainsNoAuthoringSurfaceAction;
use Capell\Frontend\Support\Assets\FrontendResourceRegistry;
use Capell\Frontend\Support\Security\PublicHtmlSafetyInspector;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionPayloadBatchData;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionPayloadInputData;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionRenderContextData;
use Capell\LayoutBuilder\Support\WidgetExtensions\WidgetExtensionRegistry;
use Capell\WidgetYouTube\Actions\ResolveYouTubePayloadsAction;
use Capell\WidgetYouTube\Data\YouTubeInputData;
use Capell\WidgetYouTube\Data\YouTubeRenderData;
use Capell\WidgetYouTube\Filament\YouTubeVideoIdField;
use Capell\WidgetYouTube\Health\WidgetYouTubeHealthCheck;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function (): void {
    CapellCore::forcePackageInstalled('capell-app/extra-widgets');
    ExtraWidgetProviders::register($this->app);
});

it('normalizes supported urls through the core parser', function (): void {
    expect(YouTubeVideoIdField::normalise('https://youtu.be/dQw4w9WgXcQ'))->toBe('dQw4w9WgXcQ')
        ->and(YouTubeVideoIdField::normalise('dQw4w9WgXcQ'))->toBe('dQw4w9WgXcQ')
        ->and(YouTubeVideoIdField::normalise('javascript:alert(1)'))->toBeNull()
        ->and(YouTubeVideoIdField::normalise('broken'))->toBeNull();
});

it('registers a healthy typed widget definition', function (): void {
    $definition = resolve(WidgetExtensionRegistry::class)->definition('capell-app.youtube');
    expect($definition?->inputData)->toBe(YouTubeInputData::class)
        ->and($definition?->renderData)->toBe(YouTubeRenderData::class)
        ->and(WidgetYouTubeHealthCheck::passed())->toBeTrue();
});

it('ships no provider request in initial html', function (): void {
    $renderData = YouTubeRenderData::from(['videoId' => 'dQw4w9WgXcQ', 'poster' => 'posters/video.jpg', 'title' => 'Product tour', 'caption' => '<b>Tour</b>']);
    $html = view('capell-widget-youtube::widget', ['renderData' => $renderData])->render();

    expect($html)->toContain('data-capell-widget-youtube')
        ->not->toContain('data-capell-youtube');

    AssertPublicHtmlContainsNoAuthoringSurfaceAction::run(new Response(
        '<!doctype html><html><body>' . $html . '</body></html>',
        Response::HTTP_OK,
        ['Content-Type' => 'text/html'],
    ));

    expect(resolve(PublicHtmlSafetyInspector::class)->containsAuthoringSurface(
        '<section data-capell-youtube>Widget</section>',
    ))->toBeTrue();
    expect($html)->not->toContain('youtube-nocookie.com')
        ->not->toContain('img.youtube.com')
        ->toContain('&lt;b&gt;Tour&lt;/b&gt;')
        ->toContain('referrerpolicy="strict-origin-when-cross-origin"')
        ->toContain('sandbox="allow-scripts allow-same-origin allow-presentation"')
        ->toContain('data-privacy-denied="Video playback is disabled by your privacy choices."');
});

it('validates the normalized id and local poster', function (): void {
    expect(fn (): YouTubeInputData => YouTubeInputData::validateAndCreate(['videoId' => 'invalid', 'poster' => 'https://remote.test/poster.jpg', 'title' => 'Bad']))->toThrow(ValidationException::class);
});

it('renders the transcript as escaped paragraphs and the caption settings as data attributes', function (): void {
    $renderData = YouTubeRenderData::from([
        'videoId' => 'dQw4w9WgXcQ', 'poster' => 'posters/video.jpg', 'title' => 'Product tour',
        'transcript' => "First <b>line</b>\n\nSecond paragraph", 'captionsOn' => true, 'captionLanguage' => 'fr-CA',
        'posterWidth' => 1280, 'posterHeight' => 720,
    ]);
    $html = view('capell-widget-youtube::widget', ['renderData' => $renderData])->render();

    expect($html)->toContain('<details class="capell-youtube__transcript">')
        ->toContain('<p>First &lt;b&gt;line&lt;/b&gt;</p>')
        ->toContain('<p>Second paragraph</p>')
        ->toContain('data-captions="true"')
        ->toContain('data-caption-language="fr-CA"')
        ->toContain('width="1280"')
        ->toContain('height="720"');

    $plain = view('capell-widget-youtube::widget', ['renderData' => YouTubeRenderData::from(['videoId' => 'dQw4w9WgXcQ', 'poster' => 'p.jpg', 'title' => 'T'])])->render();

    expect($plain)->not->toContain('capell-youtube__transcript')->not->toContain('data-captions')->not->toContain('width=');
});

it('keeps every letter of a transcript whole', function (): void {
    $renderData = YouTubeRenderData::from([
        'videoId' => 'dQw4w9WgXcQ', 'poster' => 'p.jpg', 'title' => 'T',
        'transcript' => "Åsa Öberg\r\nsings\r\n\r\nВ горах\nхорошо\n\n🎉",
    ]);

    expect(view('capell-widget-youtube::widget', ['renderData' => $renderData])->render())
        ->toContain("<p>Åsa Öberg\r\nsings</p>")->toContain("<p>В горах\nхорошо</p>")->toContain('<p>🎉</p>');
});

it('validates the transcript and caption language and resolves the poster size into render data', function (): void {
    expect(fn (): YouTubeInputData => YouTubeInputData::validateAndCreate(['videoId' => 'dQw4w9WgXcQ', 'poster' => 'p.jpg', 'title' => 'T', 'captionLanguage' => 'en&evil=1']))->toThrow(ValidationException::class);

    Storage::fake('public');
    ob_start();
    imagepng(imagecreatetruecolor(640, 360));
    Storage::disk('public')->put('posters/video.png', (string) ob_get_clean());
    $input = YouTubeInputData::validateAndCreate(['videoId' => 'dQw4w9WgXcQ', 'poster' => 'posters/video.png', 'title' => 'T', 'transcript' => 'Words', 'captionsOn' => true]);
    $payload = resolve(ResolveYouTubePayloadsAction::class)->resolve(new WidgetExtensionPayloadBatchData([new WidgetExtensionPayloadInputData('instance', $input)], new WidgetExtensionRenderContextData(null)))['instance'];

    expect($payload->posterWidth)->toBe(640)
        ->and($payload->posterHeight)->toBe(360)
        ->and($payload->transcript)->toBe('Words')
        ->and($payload->captionsOn)->toBeTrue();
});

it('serves a srcset for a wide poster and keeps a missing poster plain, with no authoring state', function (): void {
    Storage::fake('public');
    ob_start();
    imagejpeg(imagecreatetruecolor(1800, 1012));
    Storage::disk('public')->put('posters/wide.jpg', (string) ob_get_clean());
    $resolve = fn (string $poster): YouTubeRenderData => resolve(ResolveYouTubePayloadsAction::class)->resolve(new WidgetExtensionPayloadBatchData([new WidgetExtensionPayloadInputData('instance', YouTubeInputData::validateAndCreate(['videoId' => 'dQw4w9WgXcQ', 'poster' => $poster, 'title' => 'T']))], new WidgetExtensionRenderContextData(null)))['instance'];

    $wide = view('capell-widget-youtube::widget', ['renderData' => $resolve('posters/wide.jpg')])->render();
    $missing = view('capell-widget-youtube::widget', ['renderData' => $resolve('posters/missing.jpg')])->render();

    expect($wide)->toContain('srcset="')->toContain(' 480w')->toContain('posters/wide.jpg 1800w')->toContain('sizes="100vw"')
        ->and($wide)->not->toContain('instance')->not->toContain(Storage::disk('public')->path(''))
        ->and($missing)->not->toContain('srcset=');
});

it('refuses the youtube purpose on a Global Privacy Control request without a consent manager or site config', function (): void {
    config()->set('capell.privacy.consent.purposes', []);
    $provider = resolve(ConsentDecisionProvider::class);
    $optedOut = Request::create('/', server: ['HTTP_SEC_GPC' => '1']);

    expect($provider->purposes())->toHaveKey('youtube', 'marketing')
        ->and($provider->decide('youtube', $optedOut))->toBe(ConsentDecision::Denied)
        ->and($provider->decide('youtube', Request::create('/')))->toBe(resolve(ConsentSettings::class)->defaultDecision(ConsentCategory::Marketing));
});

it('has the script of a play or map button ready before a visitor presses it', function (string $group, string $widget): void {
    $scripts = array_filter(
        resolve(FrontendResourceRegistry::class)->get($group)->resources ?? [],
        static fn (FrontendResourceData $resource): bool => str_contains($resource->handle, 'script'),
    );

    // The first press would only fetch a script that waits for one.
    expect($scripts)->toHaveCount(1)
        ->and(array_first($scripts)?->loadingStrategy)->toBe(PresentationLoadingStrategy::Visible)
        ->and(resolve(WidgetExtensionRegistry::class)->definition($widget)?->defaultResourceLoadingStrategy)->toBe(PresentationLoadingStrategy::Visible);
})->with([
    'film' => ['capell-app.widget-youtube', 'capell-app.youtube'],
    'map' => ['capell-app.widget-location-map', 'capell-app.location-map'],
]);
