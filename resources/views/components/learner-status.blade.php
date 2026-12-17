@props(['lastActivityAt' => null, 'completed' => false, 'pending' => false])

@php
    $lastActivityAt = $lastActivityAt ? \Illuminate\Support\Carbon::parse($lastActivityAt) : null;
@endphp

@if ($pending)
    <x-badge tone="rose">{{ __('Invitation pending') }}</x-badge>
@elseif ($completed)
    <x-badge tone="emerald">{{ __('Completed') }}</x-badge>
@elseif (! $lastActivityAt)
    <x-badge tone="slate">{{ __('Not started') }}</x-badge>
@elseif ($lastActivityAt->gt(now()->subDays(\App\Models\User::ACTIVE_WITHIN_DAYS)))
    <x-badge tone="indigo">{{ __('Active') }}</x-badge>
@else
    <x-badge tone="amber">{{ __('Inactive') }}</x-badge>
@endif
