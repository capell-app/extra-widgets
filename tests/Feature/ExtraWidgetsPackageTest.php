<?php

declare(strict_types=1);

use Capell\Core\Facades\CapellCore;
use Capell\ExtraWidgets\Providers\ExtraWidgetsServiceProvider;
use Capell\LayoutBuilder\Actions\ResolveWidgetPickerPreviewAction;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\WidgetExtensions\WidgetExtensionRegistry;
use Capell\Tests\AbstractTestCase;
use Capell\WidgetLivePoll\Models\Poll;
use Capell\WidgetLivePoll\Models\PollOption;
use Capell\WidgetLivePoll\Models\PollVote;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function (): void {
    CapellCore::forcePackageInstalled('capell-app/extra-widgets');

    // The providers Composer discovers are the whole registration path for an application.
    $composer = capell_json_file_array(dirname(__DIR__, 2) . '/composer.json');
    $providers = data_get($composer, 'extra.laravel.providers', []);
    assert(is_array($providers));

    foreach ($providers as $provider) {
        assert(is_string($provider));
        $this->app->register($provider);
    }
});

it('registers all ten widgets from the one package, with a picker label and preview', function (): void {
    $keys = [
        'audio-playlist', 'before-after', 'content-reveal', 'countdown', 'data-chart',
        'hotspots', 'live-poll', 'location-map', 'slideshow', 'youtube',
    ];
    $registry = resolve(WidgetExtensionRegistry::class);
    $manifest = capell_json_file_array(dirname(__DIR__, 2) . '/capell.json');

    expect(data_get($manifest, 'providers.runtime'))->toHaveCount(11)
        ->and(CapellCore::getPackage('capell-app/extra-widgets')->serviceProviderClass)->toBe(ExtraWidgetsServiceProvider::class);

    foreach ($keys as $key) {
        $definition = $registry->definition('capell-app.' . $key);

        expect($definition?->packageName)->toBe('capell-app/extra-widgets', $key);
        assert($definition !== null);

        $label = $definition->filamentWidget::make()->getLabel();
        expect($label)->toBeString()
            ->and($label)->not->toBeEmpty()
            ->and($label)->not->toContain('::');

        $widget = new Widget;
        $widget->forceFill(['key' => 'capell-app.' . $key, 'name' => $key]);
        $widget->setRelation('blueprint', null);

        expect(ResolveWidgetPickerPreviewAction::run($widget)->imageUrl)->toStartWith('data:image/webp;base64,', $key);
    }
});

// Outcome: a site that already holds polls and votes keeps every one of them after the update.
it('keeps the polls and votes of an install that ran the Live Poll migrations', function (): void {
    $path = dirname(__DIR__, 2) . '/database/migrations';
    $ran = [
        '2026_07_09_000001_create_capell_polls_table',
        '2026_07_09_000002_create_capell_poll_options_table',
        '2026_07_09_000003_create_capell_poll_votes_table',
        '2026_10_04_000001_remove_implicit_timestamp_updates_from_widget_live_poll',
        '2026_12_30_000010_index_the_columns_extra_widgets_looks_up',
    ];
    $files = array_map(static fn (string $migration): string => $path . '/' . $migration . '.php', $ran);

    Closure::bind(fn () => $this->allowWorkspaceMigrationRepeat(...$ran), $this, AbstractTestCase::class)();

    foreach ($files as $file) {
        (require $file)->up();
    }

    foreach ($ran as $migration) {
        DB::table('migrations')->updateOrInsert(['migration' => $migration], ['batch' => 1]);
    }

    $poll = Poll::query()->forceCreate([
        'site_id' => 1, 'pageable_type' => 'page', 'pageable_id' => 10, 'language_id' => 1,
        'widget_instance_id' => (string) Str::uuid(), 'question' => 'Which day suits you?',
    ]);
    $option = PollOption::query()->forceCreate(['poll_id' => $poll->getKey(), 'stable_id' => (string) Str::uuid(), 'label' => 'Friday', 'votes_count' => 1]);
    PollVote::query()->forceCreate(['poll_id' => $poll->getKey(), 'poll_option_id' => $option->getKey(), 'voter_hash' => hash('sha256', 'existing-browser')]);

    expect(Artisan::call('migrate', ['--path' => $files, '--realpath' => true, '--force' => true]))->toBe(0)
        ->and(Poll::query()->whereKey($poll->getKey())->value('question'))->toBe('Which day suits you?')
        ->and(PollOption::query()->whereKey($option->getKey())->value('votes_count'))->toBe(1)
        ->and(PollVote::query()->where('poll_id', $poll->getKey())->count())->toBe(1)
        ->and(DB::table('migrations')->whereIn('migration', $ran)->where('batch', 1)->count())->toBe(count($ran));
});

it('declares a cache-safe public footprint so pages with these widgets enter the HTML cache', function (): void {
    $manifest = capell_json_file_array(dirname(__DIR__, 2) . '/capell.json');

    expect(data_get($manifest, 'performance.cacheSafety.cacheable'))->toBeTrue()
        ->and(data_get($manifest, 'performance.cacheSafety.sensitiveOutput'))->toBeFalse()
        ->and(data_get($manifest, 'performance.cacheSafety.invalidationSources'))->not->toBeEmpty();
});
