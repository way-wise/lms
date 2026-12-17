@props(['lastActivityAt' => null, 'completed' => false])

@php
    $lastActivityAt = $lastActivityAt ? \Illuminate\Support\Carbon::parse($lastActivityAt) : null;
@endphp

@if ($completed)
    <x-badge tone="emerald">{{ __('Completed') }}</x-badge>
@elseif (! $lastActivityAt)
    <x-badge tone="slate">{{ __('Not started') }}</x-badge>
@elseif ($lastActivityAt->gt(now()->subDays(3)))
    <x-badge tone="indigo">{{ __('Active') }}</x-badge>
@else
    <x-badge tone="amber">{{ __('Inactive') }}</x-badge>
@endif
