@if (session('status') && ! in_array(session('status'), ['profile-updated', 'password-updated', 'verification-link-sent'], true))
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div x-data="{ show: true }" x-show="show" x-transition
         class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        <svg class="h-5 w-5 shrink-0 text-emerald-500" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" /></svg>
        <p class="flex-1">{{ session('status') }}</p>
        <button type="button" @click="show = false" class="text-emerald-500 hover:text-emerald-700" aria-label="{{ __('Dismiss') }}">&times;</button>
    </div>
    </div>
@endif

@if (session('warning'))
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
        <div x-data="{ show: true }" x-show="show" x-transition
             class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <svg class="h-5 w-5 shrink-0 text-amber-500" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" /></svg>
            <p class="flex-1">{{ session('warning') }}</p>
            <button type="button" @click="show = false" class="text-amber-500 hover:text-amber-700" aria-label="{{ __('Dismiss') }}">&times;</button>
        </div>
    </div>
@endif
