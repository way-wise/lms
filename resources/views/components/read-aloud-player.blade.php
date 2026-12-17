{{-- Controls and "now reading" line shown while reading aloud. Must sit inside an x-data="readAloud" element. --}}
<div x-show="isActive" x-cloak x-transition.opacity
     class="sticky top-16 z-20 border-b border-indigo-100 bg-indigo-50/95 px-4 py-3 backdrop-blur sm:px-6"
     role="region" aria-label="{{ __('Read aloud') }}">
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" @click="previous()" class="rounded-lg p-1.5 text-indigo-700 hover:bg-indigo-100" title="{{ __('Previous sentence') }}">
            <span class="sr-only">{{ __('Previous sentence') }}</span>
            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M9.195 18.44c1.25.714 2.805-.189 2.805-1.629v-2.34l6.945 3.968c1.25.715 2.805-.188 2.805-1.628V8.69c0-1.44-1.555-2.343-2.805-1.628L12 11.029v-2.34c0-1.44-1.555-2.343-2.805-1.628l-7.108 4.061c-1.26.72-1.26 2.536 0 3.256l7.108 4.061Z" /></svg>
        </button>
        <button type="button" @click="toggle()" class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-600 text-white shadow-sm hover:bg-indigo-500"
                :title="status === 'playing' ? @js(__('Pause')) : @js(__('Resume'))">
            <span class="sr-only" x-text="status === 'playing' ? @js(__('Pause')) : @js(__('Resume'))"></span>
            <svg x-show="status === 'playing'" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path fill-rule="evenodd" d="M6.75 5.25a.75.75 0 0 1 .75-.75H9a.75.75 0 0 1 .75.75v13.5a.75.75 0 0 1-.75.75H7.5a.75.75 0 0 1-.75-.75V5.25Zm7.5 0A.75.75 0 0 1 15 4.5h1.5a.75.75 0 0 1 .75.75v13.5a.75.75 0 0 1-.75.75H15a.75.75 0 0 1-.75-.75V5.25Z" clip-rule="evenodd" /></svg>
            <svg x-show="status !== 'playing'" class="h-4 w-4 translate-x-px" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path fill-rule="evenodd" d="M4.5 5.653c0-1.427 1.529-2.33 2.779-1.643l11.54 6.347c1.295.712 1.295 2.573 0 3.286L7.28 19.99c-1.25.687-2.779-.217-2.779-1.643V5.653Z" clip-rule="evenodd" /></svg>
        </button>
        <button type="button" @click="next()" class="rounded-lg p-1.5 text-indigo-700 hover:bg-indigo-100" title="{{ __('Next sentence') }}">
            <span class="sr-only">{{ __('Next sentence') }}</span>
            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M5.055 7.06C3.805 6.347 2.25 7.25 2.25 8.69v8.122c0 1.44 1.555 2.343 2.805 1.628L12 14.471v2.34c0 1.44 1.555 2.343 2.805 1.628l7.108-4.061c1.26-.72 1.26-2.536 0-3.256l-7.108-4.061C13.555 6.346 12 7.249 12 8.689v2.34L5.055 7.061Z" /></svg>
        </button>
        <button type="button" @click="stop()" class="rounded-lg p-1.5 text-indigo-700 hover:bg-indigo-100" title="{{ __('Stop') }}">
            <span class="sr-only">{{ __('Stop') }}</span>
            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path fill-rule="evenodd" d="M4.5 7.5a3 3 0 0 1 3-3h9a3 3 0 0 1 3 3v9a3 3 0 0 1-3 3h-9a3 3 0 0 1-3-3v-9Z" clip-rule="evenodd" /></svg>
        </button>

        <label class="ml-1 flex items-center gap-1.5 text-xs font-medium text-indigo-800">
            <span>{{ __('Speed') }}</span>
            <select @change="setRate($event.target.value)" class="rounded-lg border-indigo-200 bg-white py-1 pl-2 pr-7 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                <option value="0.75">0.75×</option>
                <option value="1" selected>1×</option>
                <option value="1.25">1.25×</option>
                <option value="1.5">1.5×</option>
                <option value="2">2×</option>
            </select>
        </label>

        <span class="ml-auto text-xs font-medium text-indigo-700" x-text="@js(__('Sentence')) + ' ' + (index + 1) + ' / ' + chunks.length"></span>
    </div>

    <div class="mt-2 h-1 overflow-hidden rounded-full bg-indigo-100">
        <div class="h-full rounded-full bg-indigo-500 transition-all duration-300" :style="`width: ${chunks.length ? ((index + 1) / chunks.length) * 100 : 0}%`"></div>
    </div>

    <p class="mt-2 line-clamp-2 text-sm text-slate-700" aria-live="polite">
        <span class="font-semibold text-indigo-700">{{ __('Now reading:') }}</span>
        <span x-text="currentText"></span>
    </p>
</div>

<p x-show="message" x-cloak x-text="message" class="border-b border-amber-100 bg-amber-50 px-6 py-3 text-sm text-amber-800"></p>
