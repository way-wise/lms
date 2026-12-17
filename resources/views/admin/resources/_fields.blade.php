@php
    $resourceErrors = $errors->getBag('resource');
    $useOld = $resourceErrors->any();
    $field = fn (string $key, mixed $default) => $useOld ? old($key, $default) : $default;
    $selectedType = $field('type', $resource->type?->value ?? \App\ResourceType::RichText->value);
@endphp

<div x-data="{ type: @js($selectedType) }" class="space-y-5">
    <div>
        <x-input-label :value="__('Resource type')" />
        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
            @foreach ($resourceTypes as $type)
                <label class="flex cursor-pointer items-center gap-2 rounded-xl border px-3 py-2.5 text-sm transition"
                       :class="type === @js($type->value) ? 'border-indigo-500 bg-indigo-50 text-indigo-700 ring-1 ring-indigo-500' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                    <input type="radio" name="type" value="{{ $type->value }}" x-model="type" class="sr-only">
                    <x-resource-icon :type="$type" class="!h-7 !w-7" />
                    <span class="font-medium">{{ $type->label() }}</span>
                </label>
            @endforeach
        </div>
        <x-input-error class="mt-2" :messages="$resourceErrors->get('type')" />
    </div>

    <div>
        <x-input-label for="resource_title" :value="__('Title')" />
        <x-text-input id="resource_title" name="title" type="text" class="mt-1 block w-full" :value="$field('title', $resource->title)" required
                      placeholder="{{ __('e.g. What is AaaS?') }}" />
        <x-input-error class="mt-2" :messages="$resourceErrors->get('title')" />
    </div>

    <div x-show="type === 'rich_text'" x-cloak>
        <x-input-label :value="__('Content')" />
        <div class="mt-1">
            <x-rich-text-editor name="body" :value="$field('body', $resource->body)" />
        </div>
        <x-input-error class="mt-2" :messages="$resourceErrors->get('body')" />
    </div>

    <div x-show="type === 'youtube' || type === 'link'" x-cloak>
        <label for="resource_url" class="block font-medium text-sm text-gray-700">
            <span x-show="type === 'youtube'">{{ __('YouTube link') }}</span>
            <span x-show="type === 'link'">{{ __('Link URL') }}</span>
        </label>
        <x-text-input id="resource_url" name="url" type="url" class="mt-1 block w-full" :value="$field('url', $resource->url)"
                      x-bind:placeholder="type === 'youtube' ? 'https://www.youtube.com/watch?v=…' : 'https://…'" />
        <x-input-error class="mt-2" :messages="$resourceErrors->get('url')" />
    </div>

    <div x-show="type === 'pdf'" x-cloak>
        <x-input-label for="resource_file" :value="__('PDF file')" />
        @if ($resource->file_path)
            <p class="mt-1 text-sm text-slate-500">{{ __('Current file:') }}
                <a href="{{ route('resources.file', $resource) }}" target="_blank" class="font-medium text-indigo-600 hover:text-indigo-500">{{ $resource->file_name }}</a>
                · {{ __('upload a new file to replace it.') }}
            </p>
        @endif
        <input id="resource_file" name="file" type="file" accept="application/pdf,.pdf"
               class="mt-2 block w-full text-sm text-slate-600 file:mr-4 file:rounded-xl file:border-0 file:bg-indigo-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100">
        <p class="mt-1 text-xs text-slate-500">{{ __('PDF only, up to :size MB.', ['size' => \App\Http\Requests\Admin\DayResourceRequest::MAX_PDF_KILOBYTES / 1024]) }}</p>
        <x-input-error class="mt-2" :messages="$resourceErrors->get('file')" />
    </div>
</div>
