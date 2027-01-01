<?php

declare(strict_types=1);

namespace Capell\WidgetLivePoll\Actions;

use Capell\Core\Models\Translation;
use Capell\LayoutBuilder\Contracts\WidgetExtensions\WidgetExtensionBatchPayloadResolver;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionPayloadBatchData;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionPayloadInputData;
use Capell\WidgetLivePoll\Data\LivePollInputData;
use Capell\WidgetLivePoll\Data\LivePollRenderData;
use Capell\WidgetLivePoll\Data\LivePollRenderOptionData;
use Capell\WidgetLivePoll\Models\Poll;
use Capell\WidgetLivePoll\Support\PollReferenceCodec;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\DataCollection;

final readonly class ResolveLivePollPayloadsAction implements WidgetExtensionBatchPayloadResolver
{
    public function __construct(private PollReferenceCodec $references) {}

    public function resolve(WidgetExtensionPayloadBatchData $batch): array
    {
        return $this->handle($batch);
    }

    /** @return array<string, LivePollRenderData> */
    public function handle(WidgetExtensionPayloadBatchData $batch): array
    {
        $instanceIds = array_map(static fn (WidgetExtensionPayloadInputData $item): string => $item->instanceId, $batch->items);
        $polls = $this->activePolls($batch, $instanceIds);
        $resolved = [];
        foreach ($batch->items as $item) {
            $input = $item->input;
            if (! $input instanceof LivePollInputData) {
                continue;
            }

            $poll = $polls->get($item->instanceId);
            if (! $poll instanceof Poll) {
                $options = [];
                foreach ($input->options as $option) {
                    $options[] = new LivePollRenderOptionData($option->id, $option->label);
                }

                $resolved[$item->instanceId] = new LivePollRenderData($input->question, new DataCollection(LivePollRenderOptionData::class, $options));

                continue;
            }

            $reference = $this->references->encode($poll);
            $options = [];
            foreach ($poll->options as $option) {
                $options[] = new LivePollRenderOptionData($option->stable_id, $option->label);
            }

            $base = url('/_capell/widget-polls/' . $reference);
            $resolved[$item->instanceId] = new LivePollRenderData(question: $poll->question, options: new DataCollection(LivePollRenderOptionData::class, $options), available: true, bootstrapUrl: $base . '/bootstrap', voteUrl: $base . '/vote', resultsUrl: $base . '/results');
        }

        return $resolved;
    }

    /**
     * A copied page, site or translation keeps the identities of its widgets, so several polls can have the same one.
     * The poll belongs to the page being shown, in the language of the words being shown.
     *
     * @param  list<string>  $instanceIds
     * @return Collection<array-key, Poll>
     */
    private function activePolls(WidgetExtensionPayloadBatchData $batch, array $instanceIds): Collection
    {
        $page = $batch->frontendContext?->page;
        $translation = $page instanceof Model && $page->relationLoaded('translation') ? $page->getRelation('translation') : null;
        $languageId = $translation instanceof Translation ? $translation->language_id : $batch->frontendContext?->language?->id;

        $polls = Poll::query()
            ->with(['options' => static fn ($query) => $query->whereNull('archived_at')->orderBy('position')])
            ->whereIn('widget_instance_id', $instanceIds)
            ->where('is_active', true);

        if ($page instanceof Model) {
            $polls->where('pageable_type', $page->getMorphClass())->where('pageable_id', $page->getKey());
        }

        if ($languageId !== null) {
            $polls->where('language_id', $languageId);
        }

        return $polls->get()->keyBy('widget_instance_id');
    }
}
