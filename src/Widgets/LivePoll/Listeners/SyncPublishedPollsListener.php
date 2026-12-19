<?php

declare(strict_types=1);

namespace Capell\WidgetLivePoll\Listeners;

use Capell\Core\Events\Capabilities\PublishingWorkspaceTransitioned;
use Capell\Core\Events\PageDeleted;
use Capell\Core\Events\PageSaved;
use Capell\Core\Models\Translation;
use Capell\WidgetLivePoll\Actions\SyncPagePollsAction;
use Capell\WidgetLivePoll\Models\Poll;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Throwable;

final class SyncPublishedPollsListener
{
    public function handleSaved(PageSaved $event): void
    {
        if ($event->page instanceof Model) {
            $this->sync($event->page);
        }
    }

    /**
     * Publishing a workspace makes its staged pages live without saving them,
     * and the event names no pages, so every page that has a poll is checked.
     */
    public function handlePublished(PublishingWorkspaceTransitioned $event): void
    {
        if ($event->transition->newState !== 'published') {
            return;
        }

        try {
            $pageIds = [];
            foreach (Poll::query()->where('is_active', true)->toBase()->distinct()->get(['pageable_type', 'pageable_id']) as $row) {
                $pageIds[$row->pageable_type][] = $row->pageable_id;
            }

            $translations = Translation::query()->withoutGlobalScopes()->whereNull('deleted_at')->where('content', 'like', '%' . SyncPagePollsAction::WIDGET_KEY . '%');
            foreach ($translations->toBase()->distinct()->get(['translatable_type', 'translatable_id']) as $row) {
                $pageIds[$row->translatable_type][] = $row->translatable_id;
            }
        } catch (Throwable $throwable) {
            report($throwable);

            return;
        }

        foreach ($pageIds as $type => $ids) {
            $model = Relation::getMorphedModel($type) ?? $type;
            if (! is_a($model, Model::class, true)) {
                continue;
            }

            (new $model)->newQueryWithoutScopes()->whereKey(array_unique($ids))->eachById(function (Model $page): void {
                if (SyncPagePollsAction::isStagedCopy($page)) {
                    return;
                }

                if (($page->getAttributes()['deleted_at'] ?? null) === null) {
                    $this->sync($page);

                    return;
                }

                $this->syncReplacement($page);
            });
        }
    }

    public function handleDeleted(PageDeleted $event): void
    {
        if ($event->page instanceof Model) {
            $this->deactivate($event->page);
        }
    }

    private function syncReplacement(Model $replaced): void
    {
        $uuid = $replaced->getAttributes()['uuid'] ?? null;
        $live = is_string($uuid) && $uuid !== ''
            ? $replaced->newQueryWithoutScopes()->where('uuid', $uuid)->whereNull('deleted_at')->get()->reject(SyncPagePollsAction::isStagedCopy(...))->first()
            : null;

        $live instanceof Model ? $this->sync($live) : $this->deactivate($replaced);
    }

    private function sync(Model $page): void
    {
        try {
            SyncPagePollsAction::run($page);
        } catch (Throwable $throwable) {
            // Saving or publishing the page must not fail because of a poll.
            report($throwable);
        }
    }

    private function deactivate(Model $page): void
    {
        Poll::query()->where('pageable_type', $page->getMorphClass())->where('pageable_id', $page->getKey())->update(['is_active' => false]);
    }
}
