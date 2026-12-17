{{--
    Single-series column chart in plain HTML.
    $items: list of ['label' => ?string (x-axis label, null to skip), 'value' => int, 'tooltip' => string]
--}}
@props(['items', 'height' => 200, 'caption', 'labelHeading' => 'Label', 'valueHeading' => 'Value'])

@php
    $items = collect($items)->values();
    $maxValue = max(1, (int) $items->max('value'));
    $rawStep = $maxValue / 4;
    $magnitude = 10 ** floor(log10($rawStep));
    $normalized = $rawStep / $magnitude;
    $step = max(1, (int) (($normalized <= 1 ? 1 : ($normalized <= 2 ? 2 : ($normalized <= 5 ? 5 : 10))) * $magnitude));
    $axisMax = (int) (ceil($maxValue / $step) * $step);
    $ticks = range(0, $axisMax, $step);
@endphp

<figure {{ $attributes }}>
    <div class="flex gap-2">
        <div class="relative w-8 shrink-0" style="height: {{ $height }}px" aria-hidden="true">
            @foreach ($ticks as $tick)
                <span class="absolute right-0 translate-y-1/2 text-[11px] tabular-nums text-slate-500" style="bottom: {{ $tick / $axisMax * 100 }}%">{{ number_format($tick) }}</span>
            @endforeach
        </div>

        <div class="relative flex-1" style="height: {{ $height }}px">
            @foreach ($ticks as $tick)
                <div class="absolute inset-x-0 border-t {{ $tick === 0 ? 'border-slate-300' : 'border-slate-100' }}" style="bottom: {{ $tick / $axisMax * 100 }}%" aria-hidden="true"></div>
            @endforeach

            <div class="absolute inset-0 flex items-end">
                @foreach ($items as $item)
                    <div tabindex="0" aria-label="{{ $item['tooltip'] }}"
                         class="group relative flex h-full flex-1 items-end justify-center px-px focus:outline-none">
                        <div class="relative w-full max-w-6 rounded-t-[4px] bg-indigo-500 transition-colors group-hover:bg-indigo-400 group-focus:bg-indigo-400"
                             style="height: {{ $item['value'] / $axisMax * 100 }}%">
                            <div class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs text-slate-300 shadow-lg group-hover:block group-focus:block">
                                <span class="block text-sm font-semibold tabular-nums text-white">{{ number_format($item['value']) }}</span>
                                {{ $item['tooltip'] }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="mt-2 flex gap-2" aria-hidden="true">
        <div class="w-8 shrink-0"></div>
        <div class="flex flex-1">
            @foreach ($items as $item)
                <div class="relative flex-1">
                    @if ($item['label'] !== null)
                        <span class="absolute left-1/2 -translate-x-1/2 whitespace-nowrap text-[11px] text-slate-500">{{ $item['label'] }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <details class="mt-6 text-sm">
        <summary class="cursor-pointer select-none text-xs font-medium text-slate-500 hover:text-slate-700">{{ __('View as table') }}</summary>
        <div class="mt-2 max-h-64 overflow-y-auto rounded-xl border border-slate-100">
            <table class="min-w-full text-xs">
                <caption class="sr-only">{{ $caption }}</caption>
                <thead class="sticky top-0 bg-slate-50 text-left text-slate-500">
                    <tr><th class="px-3 py-2 font-medium">{{ $labelHeading }}</th><th class="px-3 py-2 text-right font-medium">{{ $valueHeading }}</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @foreach ($items as $item)
                        <tr><td class="px-3 py-1.5">{{ $item['tooltip'] }}</td><td class="px-3 py-1.5 text-right tabular-nums">{{ number_format($item['value']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</figure>
