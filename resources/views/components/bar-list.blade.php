{{--
    Horizontal single-series bars, every value labelled at the bar tip.
    $items: array<string label, int value>
--}}
@props(['items'])

@php
    $maxValue = max(1, max($items ?: [0]));
@endphp

<dl {{ $attributes->merge(['class' => 'space-y-3']) }}>
    @foreach ($items as $label => $value)
        <div class="grid grid-cols-[8.5rem_1fr] items-center gap-3">
            <dt class="truncate text-sm text-slate-600">{{ $label }}</dt>
            <dd class="flex items-center gap-2">
                @if ($value > 0)
                    <span class="h-4 rounded-r-[4px] bg-indigo-500" style="width: calc({{ $value / $maxValue }} * (100% - 3rem))"></span>
                @endif
                <span class="text-sm font-semibold tabular-nums text-slate-900">{{ number_format($value) }}</span>
            </dd>
        </div>
    @endforeach
</dl>
