<?php

declare(strict_types=1);

use Capell\Admin\Filament\Resources\Pages\Pages\EditPage;
use Capell\Admin\Support\Widgets\WidgetDiscovery;
use Capell\Core\Actions\PageSavedAction;
use Capell\Core\Enums\ContentStructure;
use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Language;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\Core\Models\Translation;
use Capell\ExtraWidgets\Tests\Support\ExtraWidgetProviders;
use Capell\Frontend\Data\FrontendRenderContextData;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionPayloadBatchData;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionPayloadInputData;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionRenderContextData;
use Capell\PublishingStudio\Actions\CopyOnWriteAction;
use Capell\PublishingStudio\Models\Workspace;
use Capell\PublishingStudio\Publisher;
use Capell\PublishingStudio\WorkspaceContext;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Capell\WidgetLivePoll\Actions\CastPollVoteAction;
use Capell\WidgetLivePoll\Actions\ResolveLivePollPayloadsAction;
use Capell\WidgetLivePoll\Actions\SyncPagePollsAction;
use Capell\WidgetLivePoll\Data\LivePollInputData;
use Capell\WidgetLivePoll\Data\LivePollRenderData;
use Capell\WidgetLivePoll\Filament\LivePollWidget;
use Capell\WidgetLivePoll\Models\Poll;
use Livewire\Livewire;

uses(CreatesAdminUser::class);

const LIVE_POLL_INSTANCE = '0b9f2f1e-6f0c-4d0e-9a57-0d8f5f0d1c11';
const LIVE_POLL_YES = '5d0f3f54-5f0a-4f0e-8d57-2f3f6a0d1c22';
const LIVE_POLL_NO = '7a1c9b3e-1b2c-4e3f-9c48-3e4f7b1e2d33';

beforeEach(function (): void {
    CapellCore::forcePackageInstalled('capell-app/extra-widgets');
    ExtraWidgetProviders::register($this->app);
    resolve(WidgetDiscovery::class)->registerAuthoritative(LivePollWidget::class);

    foreach (glob(__DIR__ . '/../../../database/migrations/*.php') ?: [] as $migrationPath) {
        $migration = require $migrationPath;
        $migration->up();
    }
});

/** @return list<array<string, mixed>> */
function livePollContent(string $question): array
{
    return [[
        'type' => 'capell-app.live-poll',
        'data' => [
            ...livePollState($question),
            '__capell' => ['instance_id' => LIVE_POLL_INSTANCE, 'state_version' => 1],
        ],
    ]];
}

/** @return array<string, mixed> */
function livePollState(string $question): array
{
    return [
        'question' => $question,
        'options' => [['id' => LIVE_POLL_YES, 'label' => 'Yes'], ['id' => LIVE_POLL_NO, 'label' => 'No']],
        'resultsVisibility' => 'after_vote',
    ];
}

function livePollPage(): Page
{
    $language = Language::factory()->english()->create();
    $site = Site::factory()->withTranslations($language)->language($language)->create();

    return Page::factory()
        ->site($site)
        ->state(['content_structure_override' => ContentStructure::Blocks->value])
        ->withTranslations($language, ['content' => livePollContent('Is the shop open?')], contentStructure: ContentStructure::Blocks)
        ->create();
}

function livePollTranslation(Page $page): Translation
{
    return Translation::query()->withoutGlobalScopes()
        ->where('translatable_type', $page->getMorphClass())
        ->where('translatable_id', $page->getKey())
        ->sole();
}

/** @param list<array<string, mixed>> $content */
function saveLivePollPage(Page $page, array $content): void
{
    PageSavedAction::run($page, ['language_id' => livePollTranslation($page)->language_id, 'content' => $content]);
}

/**
 * Stages new content for a page and saves the staged copy, as the editor does.
 *
 * @param  list<array<string, mixed>>  $content
 */
function stageLivePollPage(Page $page, Workspace $workspace, array $content): Page
{
    $translation = livePollTranslation($page);
    $copy = resolve(CopyOnWriteAction::class)->cloneForEdit($page->refresh(), $workspace);
    throw_unless($copy instanceof Page, RuntimeException::class, 'The staged copy is not a page.');

    $translation->content = $content;
    $translation->translatable_id = $copy->id;

    resolve(CopyOnWriteAction::class)->cloneForEdit($translation, $workspace);

    WorkspaceContext::runWith($workspace, static function () use ($copy, $content): void {
        saveLivePollPage($copy, $content);
    });

    return $copy;
}

function livePollForVisitors(): LivePollRenderData
{
    $input = LivePollInputData::validateAndCreate(livePollState('Unsynced'));
    $batch = new WidgetExtensionPayloadBatchData(items: [new WidgetExtensionPayloadInputData(LIVE_POLL_INSTANCE, $input)], context: new WidgetExtensionRenderContextData(null));

    return resolve(ResolveLivePollPayloadsAction::class)->handle($batch)[LIVE_POLL_INSTANCE];
}

/** The poll as a visitor of this page gets it, in the language of these words. */
function livePollOnPage(Page $page, Translation $translation): LivePollRenderData
{
    $page = $page->fresh() ?? $page;
    $page->setRelation('translation', $translation);

    $batch = new WidgetExtensionPayloadBatchData(
        items: [new WidgetExtensionPayloadInputData(LIVE_POLL_INSTANCE, LivePollInputData::validateAndCreate(livePollState('Unsynced')))],
        context: new WidgetExtensionRenderContextData(null),
        frontendContext: new FrontendRenderContextData(page: $page, site: $page->site, language: $translation->language, layout: null, theme: null),
    );

    return resolve(ResolveLivePollPayloadsAction::class)->handle($batch)[LIVE_POLL_INSTANCE];
}

it('opens the poll when a live page is saved in the editor', function (): void {
    $this->actingAsAdmin();
    $page = livePollPage();

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])->call('save')->assertHasNoErrors();

    $poll = livePollForVisitors();
    expect($poll->question)->toBe('Is the shop open?');
    expect($poll->available)->toBeTrue();
    expect(Poll::query()->sole()->pageable_id)->toBe($page->id);
});

it('keeps the published poll for visitors while an edit is staged, then publishes the edit with the votes', function (): void {
    $page = livePollPage();
    saveLivePollPage($page, livePollContent('Is the shop open?'));
    CastPollVoteAction::run(Poll::query()->sole(), LIVE_POLL_YES, 'first-visitor');
    $workspace = Workspace::factory()->approved()->create();

    $copy = stageLivePollPage($page, $workspace, livePollContent('Is the new shop open?'));

    expect(livePollForVisitors()->question)->toBe('Is the shop open?');
    expect(Poll::query()->sole()->pageable_id)->toBe($page->id);

    resolve(Publisher::class)->publish($workspace, bypassWindow: true, bypassChecks: true);

    $poll = Poll::query()->sole();
    expect(livePollForVisitors()->question)->toBe('Is the new shop open?');
    expect($poll->pageable_id)->toBe($copy->id);
    expect(CastPollVoteAction::make()->results($poll))->toBe([LIVE_POLL_YES => 1, LIVE_POLL_NO => 0]);
    expect(CastPollVoteAction::make()->voterHasVoted($poll, 'first-visitor'))->toBeTrue();
});

it('closes a poll removed in a staged edit only when the edit is published', function (): void {
    $page = livePollPage();
    saveLivePollPage($page, livePollContent('Is the shop open?'));
    $workspace = Workspace::factory()->approved()->create();

    stageLivePollPage($page, $workspace, []);

    expect(livePollForVisitors()->available)->toBeTrue();

    resolve(Publisher::class)->publish($workspace, bypassWindow: true, bypassChecks: true);

    expect(livePollForVisitors()->available)->toBeFalse()
        ->and(Poll::query()->where('is_active', true)->exists())->toBeFalse();
});

it('opens a poll that is first added in a staged edit when the edit is published', function (): void {
    $page = livePollPage();
    $translation = livePollTranslation($page);
    $translation->content = [];
    $translation->save();

    $workspace = Workspace::factory()->approved()->create();

    stageLivePollPage($page, $workspace, livePollContent('Is the shop open?'));

    expect(Poll::query()->exists())->toBeFalse();

    resolve(Publisher::class)->publish($workspace, bypassWindow: true, bypassChecks: true);

    $poll = livePollForVisitors();
    expect($poll->question)->toBe('Is the shop open?');
    expect($poll->available)->toBeTrue();
});

it('keeps the poll of a page when somebody copies the page and changes the question of the copy', function (): void {
    $page = livePollPage();
    saveLivePollPage($page, livePollContent('Is the shop open?'));

    // A copy has the same words, and with them the same widget identities.
    $words = livePollTranslation($page);
    $copy = Page::factory()
        ->site($page->site)
        ->state(['content_structure_override' => ContentStructure::Blocks->value])
        ->withTranslations($words->language, ['content' => $words->content], contentStructure: ContentStructure::Blocks)
        ->create();
    $words = livePollTranslation($copy);
    $words->content = livePollContent('Is the bakery open?');
    $words->saveQuietly();
    saveLivePollPage($copy, livePollContent('Is the bakery open?'));

    $poll = livePollOnPage($page, livePollTranslation($page));
    expect($poll->question)->toBe('Is the shop open?');
    expect($poll->available)->toBeTrue();
    expect(livePollOnPage($copy, livePollTranslation($copy))->question)->toBe('Is the bakery open?');
});

it('asks the question in the language of the page when a translation was made from a copy', function (): void {
    $page = livePollPage();
    $english = livePollTranslation($page);
    $german = $english->replicate();
    $german->language()->associate(Language::factory()->create());
    $german->content = livePollContent('Ist der Laden offen?');
    $german->saveQuietly();

    SyncPagePollsAction::run($page);

    expect(livePollOnPage($page, $english)->question)->toBe('Is the shop open?');
    expect(livePollOnPage($page, $german)->question)->toBe('Ist der Laden offen?');
});
