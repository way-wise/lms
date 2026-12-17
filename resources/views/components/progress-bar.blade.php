@props(['percent' => 0, 'size' => 'md'])

<div {{ $attributes->merge(['class' => 'w-full rounded-full bg-slate-100 overflow-hidden '.($size === 'sm' ? 'h-1.5' : 'h-2.5')]) }}
     role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
    <div class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-sky-400 transition-all" style="width: {{ max(0, min(100, $percent)) }}%"></div>
</div>
