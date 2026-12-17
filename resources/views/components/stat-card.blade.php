@props(['label', 'value', 'tone' => 'indigo'])

@php
$tones = [
    'indigo' => 'bg-indigo-50 text-indigo-600',
    'emerald' => 'bg-emerald-50 text-emerald-600',
    'amber' => 'bg-amber-50 text-amber-600',
    'sky' => 'bg-sky-50 text-sky-600',
];
@endphp

<x-card class="p-5 flex items-center gap-4">
    <div class="h-12 w-12 shrink-0 rounded-xl flex items-center justify-center {{ $tones[$tone] ?? $tones['indigo'] }}">
        {{ $icon }}
    </div>
    <div>
        <p class="text-sm text-slate-500">{{ $label }}</p>
        <p class="text-2xl font-semibold text-slate-900">{{ $value }}</p>
    </div>
</x-card>
