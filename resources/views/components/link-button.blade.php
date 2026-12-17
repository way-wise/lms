@props(['variant' => 'primary'])

@php
$classes = match ($variant) {
    'secondary' => 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50',
    'soft' => 'bg-indigo-50 border-transparent text-indigo-700 hover:bg-indigo-100 shadow-none',
    default => 'bg-indigo-600 border-transparent text-white hover:bg-indigo-500',
};
@endphp

<a {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 px-4 py-2.5 border rounded-xl font-semibold text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150 {$classes}"]) }}>
    {{ $slot }}
</a>
