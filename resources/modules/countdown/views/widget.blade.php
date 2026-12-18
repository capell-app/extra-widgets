@php /** @var \Capell\WidgetCountdown\Data\CountdownRenderData $renderData */ @endphp
@php
    $target = \Carbon\CarbonImmutable::parse($renderData->targetUtc, 'UTC');
    $remainingSeconds = (int) floor(max(0, \Carbon\CarbonImmutable::now('UTC')->diffInSeconds($target, false)));
    $days = intdiv($remainingSeconds, 86400);
    $hours = intdiv($remainingSeconds % 86400, 3600);
    $minutes = intdiv($remainingSeconds % 3600, 60);
    $seconds = $remainingSeconds % 60;
@endphp
<section
    class="capell-countdown"
    data-capell-widget-countdown
    data-remaining-label="{{ __('capell-extra-widgets::countdown.remaining') }}"
    data-target="{{ $renderData->targetUtc }}"
    data-locale="{{ str_replace('_', '-', app()->getLocale()) }}"
    data-unit-labels="{{ json_encode($renderData->unitLabels(), JSON_THROW_ON_ERROR) }}"
    data-expired-label="{{ $renderData->expiredLabel }}"
>
    <h2>{{ $renderData->title }}</h2>
    <p>
        {{ __('capell-extra-widgets::countdown.event_time') }}:
        <time
            datetime="{{ $renderData->targetUtc }}"
            >{{ \Carbon\CarbonImmutable::parse($renderData->targetUtc)->timezone($renderData->timezone)->isoFormat('LLLL z') }}</time
        >
    </p>
    <div
        class="capell-countdown__values"
        aria-hidden="true"
    >
        <span
            ><b data-days>{{ $days }}</b
            >{{ __('capell-extra-widgets::countdown.days') }}</span
        ><span
            ><b data-hours>{{ $hours }}</b
            >{{ __('capell-extra-widgets::countdown.hours') }}</span
        ><span
            ><b data-minutes>{{ $minutes }}</b
            >{{ __('capell-extra-widgets::countdown.minutes') }}</span
        ><span
            ><b data-seconds>{{ $seconds }}</b
            >{{ __('capell-extra-widgets::countdown.seconds') }}</span
        >
    </div>
    <p role="status" aria-live="polite" data-countdown-status></p>
    @if ($renderData->ctaLabel && $renderData->ctaUrl)
        <a href="{{ $renderData->ctaUrl }}">{{ $renderData->ctaLabel }}</a>
    @endif
</section>
