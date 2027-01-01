@php /** @var \Capell\WidgetSlideshow\Data\SlideshowRenderData $renderData */ @endphp
<section
    class="capell-slideshow"
    aria-roledescription="carousel"
    aria-label="{{ $renderData->label }}"
    data-capell-widget-slideshow
    data-auto-advance="{{ $renderData->autoAdvance ? 'true' : 'false' }}"
>
    <div
        class="capell-slideshow__track"
        aria-live="{{ $renderData->autoAdvance ? 'off' : 'polite' }}"
    >
        @foreach ($renderData->slides as $slide)
            <article
                class="capell-slideshow__slide"
                aria-roledescription="slide"
                aria-label="{{ __('capell-extra-widgets::slideshow.slide_position', ['position' => $loop->iteration, 'total' => $loop->count]) }}"
                @if (! $loop->first) hidden @endif
            >
                <x-capell-block-library::picture-link
                    :url="$slide->ctaLabel ? $slide->ctaUrl : null"
                >
                    <img
                        src="{{ asset('storage/' . ltrim($slide->image, '/')) }}"
                        alt="{{ $slide->alt }}"
                        @if ($slide->srcset) srcset="{{ $slide->srcset }}" sizes="100vw" @endif
                        @if ($slide->width && $slide->height) width="{{ $slide->width }}" height="{{ $slide->height }}" @endif
                        decoding="async"
                        @if ($loop->first) loading="eager" fetchpriority="high" @else loading="lazy" @endif
                    />
                </x-capell-block-library::picture-link>
                @if ($slide->caption || ($slide->ctaLabel && $slide->ctaUrl))
                    <div class="capell-slideshow__caption">
                        @if ($slide->caption)
                            <p>{{ $slide->caption }}</p>
                        @endif
                        @if ($slide->ctaLabel && $slide->ctaUrl)
                            <a
                                href="{{ $slide->ctaUrl }}"
                                >{{ $slide->ctaLabel }}</a
                            >
                        @endif
                    </div>
                @endif
            </article>
        @endforeach
    </div>
    @if ($renderData->slides->count() > 1)
        <div class="capell-slideshow__controls">
            <button
                type="button"
                data-slideshow-previous
                aria-label="{{ __('capell-extra-widgets::slideshow.previous_slide') }}"
            >
                ‹
            </button>
            @if ($renderData->autoAdvance)
                <button
                    type="button"
                    data-slideshow-toggle
                    aria-label="{{ __('capell-extra-widgets::slideshow.pause_slideshow') }}"
                    data-label-pause="{{ __('capell-extra-widgets::slideshow.pause') }}"
                    data-label-resume="{{ __('capell-extra-widgets::slideshow.resume') }}"
                    data-label-pause-slideshow="{{ __('capell-extra-widgets::slideshow.pause_slideshow') }}"
                    data-label-resume-slideshow="{{ __('capell-extra-widgets::slideshow.resume_slideshow') }}"
                >
                    {{ __('capell-extra-widgets::slideshow.pause') }}
                </button>
            @endif
            <button
                type="button"
                data-slideshow-next
                aria-label="{{ __('capell-extra-widgets::slideshow.next_slide') }}"
            >
                ›
            </button>
        </div>
    @endif
</section>
