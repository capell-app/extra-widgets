@php /** @var \Capell\WidgetDataChart\Data\DataChartRenderData $renderData */ @endphp
<figure class="capell-data-chart">
    <h2>{{ $renderData->title }}</h2>
    @php $graphic = $renderData->svg(); @endphp
    @if ($graphic !== '')
        <div class="capell-data-chart__graphic">{!! $graphic !!}</div>
    @else
        <p>{{ __('capell-extra-widgets::data-chart.invalid_donut') }}</p>
    @endif
    <details>
        <summary>{{ __('capell-extra-widgets::data-chart.table') }}</summary>
        <div class="capell-data-chart__table">
            <table>
                <caption>
                    {{ $renderData->title }}
                </caption>
                <thead>
                    <tr>
                        <th scope="col">
                            {{ __('capell-extra-widgets::data-chart.series') }}
                        </th>
                        <th scope="col">
                            {{ __('capell-extra-widgets::data-chart.point_label') }}
                        </th>
                        <th scope="col">
                            {{ __('capell-extra-widgets::data-chart.value') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($renderData->series as $series)
                        @foreach ($series->points as $point)
                            <tr>
                                <th scope="row">{{ $series->label }}</th>
                                <td>{{ $point->label }}</td>
                                <td>{{ $point->value }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</figure>
