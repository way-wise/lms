@props(['tone' => 'slate'])

@php
$tones = [
    'slate' => 'bg-slate-100 text-slate-600',
    'indigo' => 'bg-indigo-50 text-indigo-700',
    'emerald' => 'bg-emerald-50 text-emerald-700',
    'amber' => 'bg-amber-50 text-amber-700',
    'rose' => 'bg-rose-50 text-rose-700',
];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium '.($tones[$tone] ?? $tones['slate'])]) }}>
    {{ $slot }}
</span>
