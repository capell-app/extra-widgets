@php /** @var \Capell\WidgetLivePoll\Data\LivePollRenderData $renderData */ $liveOrigin = config('capell-widget-live-poll.live_origin'); @endphp
<section
    class="capell-live-poll"
    data-capell-widget-live-poll
    data-message-duplicate="{{ __('capell-extra-widgets::live-poll.duplicate') }}"
    data-message-error="{{ __('capell-extra-widgets::live-poll.error') }}"
    data-message-counted="{{ __('capell-extra-widgets::live-poll.counted') }}"
    data-message-prepare-error="{{ __('capell-extra-widgets::live-poll.prepare_error') }}"
    data-message-closed="{{ __('capell-extra-widgets::live-poll.closed') }}"
    data-message-not-open="{{ __('capell-extra-widgets::live-poll.not_open') }}"
    data-message-load-error="{{ __('capell-extra-widgets::live-poll.load_error') }}"
    @if ($renderData->available) data-bootstrap-url="{{ $renderData->bootstrapUrl }}" data-vote-url="{{ $renderData->voteUrl }}" data-results-url="{{ $renderData->resultsUrl }}" @endif
>
    <h2>{{ $renderData->question }}</h2>
    {{-- Cached for every visitor: the form and results stay hidden until the script reads the live state. --}}
    @if ($renderData->available)
        <p data-poll-placeholder>
            {{ __('capell-extra-widgets::live-poll.loading') }}
        </p>
        <form
            data-poll-form
            hidden
        >
            <fieldset>
                <legend class="capell-live-poll__legend">
                    {{ __('capell-extra-widgets::live-poll.choose') }}
                </legend>
                @foreach ($renderData->options as $option)
                    <label
                        ><input
                            type="radio"
                            name="option_id"
                            value="{{ $option->id }}"
                            required
                        /><span>{{ $option->label }}</span></label
                    >
                @endforeach
            </fieldset>
            <button type="submit">
                {{ __('capell-extra-widgets::live-poll.vote') }}
            </button>
        </form>
    @else
        <p>{{ __('capell-extra-widgets::live-poll.unavailable') }}</p>
    @endif
    <div
        class="capell-live-poll__results"
        data-poll-results
        hidden
    >
        <h3>{{ __('capell-extra-widgets::live-poll.results') }}</h3>
        <ol>
            @foreach ($renderData->options as $option)
                <li data-option-result="{{ $option->id }}">
                    <span>{{ $option->label }}</span><strong></strong>
                </li>
            @endforeach
        </ol>
    </div>
    <p role="status" aria-live="polite" data-poll-status></p>
    <noscript>
        @if (is_string($liveOrigin) && $liveOrigin !== '')
            <a
                href="{{ $liveOrigin }}"
                >{{ __('capell-extra-widgets::live-poll.live_site') }}</a
            >
        @else
            {{ __('capell-extra-widgets::live-poll.unavailable') }}
        @endif
    </noscript>
</section>
