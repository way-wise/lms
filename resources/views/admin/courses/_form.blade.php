<div class="space-y-6">
    <div>
        <x-input-label for="title" :value="__('Course title')" />
        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title', $course->title)" required autofocus
                      placeholder="{{ __('e.g. AaaS 101 - Fundamentals of Agent as a Service') }}" />
        <x-input-error class="mt-2" :messages="$errors->get('title')" />
    </div>

    <div>
        <x-input-label for="description" :value="__('Description')" />
        <textarea id="description" name="description" rows="4" class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                  placeholder="{{ __('What will learners achieve in this program?') }}">{{ old('description', $course->description) }}</textarea>
        <x-input-error class="mt-2" :messages="$errors->get('description')" />
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <x-input-label for="duration_days" :value="__('Duration (days)')" />
            <x-text-input id="duration_days" name="duration_days" type="number" min="1" max="{{ \App\Models\Course::MAX_DURATION_DAYS }}" class="mt-1 block w-full"
                          :value="old('duration_days', $course->duration_days)" required />
            <p class="mt-1 text-xs text-slate-500">{{ __('Day 1 … Day N are created automatically.') }}@if ($course->exists) {{ __('Lowering this removes the last days and their content.') }}@endif</p>
            <x-input-error class="mt-2" :messages="$errors->get('duration_days')" />
        </div>

        <div class="flex items-start pt-7">
            <label for="is_published" class="inline-flex items-center gap-3">
                <input type="hidden" name="is_published" value="0">
                <input id="is_published" type="checkbox" name="is_published" value="1" @checked(old('is_published', $course->is_published))
                       class="h-5 w-5 rounded-md border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span>
                    <span class="block text-sm font-medium text-slate-700">{{ __('Published') }}</span>
                    <span class="block text-xs text-slate-500">{{ __('Learners can see and enroll in published courses.') }}</span>
                </span>
            </label>
        </div>
    </div>
</div>
