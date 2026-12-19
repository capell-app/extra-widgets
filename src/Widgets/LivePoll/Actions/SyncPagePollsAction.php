<?php

declare(strict_types=1);

namespace Capell\WidgetLivePoll\Actions;

use Capell\Core\Models\Translation;
use Capell\LayoutBuilder\Support\WidgetExtensions\WidgetExtensionInputFactory;
use Capell\LayoutBuilder\Support\WidgetExtensions\WidgetExtensionStateWalker;
use Capell\WidgetLivePoll\Data\LivePollInputData;
use Capell\WidgetLivePoll\Data\PollPublicationData;
use Capell\WidgetLivePoll\Models\Poll;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * Makes a page's polls match its stored live content. A staged copy of a page
 * is left alone, so visitors keep the published poll until the copy is published.
 */
final class SyncPagePollsAction
{
    use AsFake;
    use AsObject;

    public const string WIDGET_KEY = 'capell-app.live-poll';

    public function __construct(
        private readonly WidgetExtensionStateWalker $walker,
        private readonly WidgetExtensionInputFactory $inputs,
    ) {}

    public static function isStagedCopy(Model $record): bool
    {
        // Only Publishing Studio adds this column; without it every row is live.
        $workspaceId = $record->getAttributes()['workspace_id'] ?? 0;

        return is_numeric($workspaceId) && (int) $workspaceId !== 0;
    }

    public function handle(Model $page): void
    {
        $siteId = $page->getAttributes()['site_id'] ?? null;
        $pageId = $page->getKey();
        if (self::isStagedCopy($page) || ! is_numeric($siteId) || ! is_int($pageId)) {
            return;
        }

        DB::transaction(function () use ($page, $siteId, $pageId): void {
            $this->adoptReplacedPagePolls($page, $pageId);

            $current = [];
            foreach ($this->liveTranslations($page) as $translation) {
                $content = $translation->getAttribute('content');
                foreach ($this->walker->walk([is_array($content) ? $content : null]) as $widget) {
                    if ($widget->definition->key !== self::WIDGET_KEY) {
                        continue;
                    }

                    $input = $this->inputs->make($widget);
                    if (! $input instanceof LivePollInputData) {
                        continue;
                    }

                    $current[] = SyncPublishedPollAction::run(new PollPublicationData(
                        siteId: (int) $siteId,
                        pageableType: $page->getMorphClass(),
                        pageableId: $pageId,
                        languageId: $translation->language_id,
                        widgetInstanceId: $widget->instanceId,
                        question: $input->question,
                        options: $input->options,
                        opensAt: $input->opensAt,
                        closesAt: $input->closesAt,
                        resultsVisibility: $input->resultsVisibility,
                    ))->getKey();
                }
            }

            Poll::query()
                ->where('pageable_type', $page->getMorphClass())
                ->where('pageable_id', $pageId)
                ->whereKeyNot($current)
                ->update(['is_active' => false]);
        });
    }

    /** @return list<Translation> */
    private function liveTranslations(Model $page): array
    {
        $translations = Translation::query()
            ->withoutGlobalScopes()
            ->where('translatable_type', $page->getMorphClass())
            ->where('translatable_id', $page->getKey())
            ->whereNull('deleted_at')
            ->get();

        $live = [];
        foreach ($translations as $translation) {
            if (! self::isStagedCopy($translation)) {
                $live[] = $translation->setRelation('translatable', $page);
            }
        }

        return $live;
    }

    /**
     * Publishing a staged copy replaces the live page with a row that has a new
     * id. Its polls move with it, so the votes already cast are kept.
     */
    private function adoptReplacedPagePolls(Model $page, int $pageId): void
    {
        $uuid = $page->getAttributes()['uuid'] ?? null;
        if (! is_string($uuid) || $uuid === '') {
            return;
        }

        $replacedIds = $page->newQueryWithoutScopes()
            ->where('uuid', $uuid)
            ->whereKeyNot($pageId)
            ->get()
            ->reject(self::isStagedCopy(...))
            ->modelKeys();
        if ($replacedIds === []) {
            return;
        }

        $replacedPolls = Poll::query()
            ->where('pageable_type', $page->getMorphClass())
            ->whereIn('pageable_id', $replacedIds)
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();

        foreach ($replacedPolls as $poll) {
            $alreadyHeld = Poll::query()
                ->where('site_id', $poll->site_id)
                ->where('pageable_type', $page->getMorphClass())
                ->where('pageable_id', $pageId)
                ->where('language_id', $poll->language_id)
                ->where('widget_instance_id', $poll->widget_instance_id)
                ->exists();

            $poll->update($alreadyHeld ? ['is_active' => false] : ['pageable_id' => $pageId]);
        }
    }
}
