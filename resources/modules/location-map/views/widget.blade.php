@php /** @var \Capell\WidgetLocationMap\Data\LocationMapRenderData $renderData */ $bounds = $renderData->bounds(); $centre = $renderData->centre(); $single = $renderData->singleMarker(); $heading = $renderData->headingTag(); @endphp
<section
    class="capell-location-map"
    data-capell-widget-location-map
    data-frame-title="{{ __('capell-extra-widgets::location-map.frame_title') }}"
    data-latitude="{{ $centre['latitude'] }}"
    data-bbox="{{ $bounds['west'] }},{{ $bounds['south'] }},{{ $bounds['east'] }},{{ $bounds['north'] }}"
    @if ($single) data-marker="{{ $single->latitude }},{{ $single->longitude }}" @endif
    data-denied-label="{{ __('capell-extra-widgets::location-map.denied') }}"
    data-longitude="{{ $centre['longitude'] }}"
>
    <{{ $heading }}>{{ $renderData->title }}</{{ $heading }}>
    <div class="capell-location-map__fallback">
        <ol>
            @foreach ($renderData->markers as $marker)
                <li>
                    <strong>{{ $marker->label }}</strong>
                    @if ($marker->address)
                        <address>{{ $marker->address }}</address>
                    @endif
                    <a
                        href="{{ $marker->mapUrl() }}"
                        rel="noopener noreferrer"
                        >{{ __('capell-extra-widgets::location-map.view_on_openstreetmap') }}</a
                    >
                </li>
            @endforeach
        </ol>
        <button
            class="capell-button capell-button--default capell-button--md"
            type="button"
            data-map-activate
        >
            {{ __('capell-extra-widgets::location-map.activate') }}
        </button>
        <p role="status" aria-live="polite" data-map-status></p>
    </div>
    <div data-map-frame></div>
    <small>{{ __('capell-extra-widgets::location-map.attribution') }}</small>
</section>
