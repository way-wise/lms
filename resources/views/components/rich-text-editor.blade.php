@props(['name', 'value' => ''])

<div x-data="richTextEditor(@js($value))" class="rounded-xl border border-slate-300 bg-white shadow-sm focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500">
    <div class="flex flex-wrap items-center gap-1 border-b border-slate-200 px-2 py-1.5">
        @foreach ([
            ['bold', 'B', 'font-bold'],
            ['italic', 'I', 'italic'],
            ['underline', 'U', 'underline'],
        ] as [$command, $label, $style])
            <button type="button" @mousedown.prevent @click="exec('{{ $command }}')" class="h-8 min-w-8 rounded-lg px-2 text-sm text-slate-600 hover:bg-slate-100 {{ $style }}" title="{{ ucfirst($command) }}">{{ $label }}</button>
        @endforeach
        <span class="mx-1 h-5 w-px bg-slate-200"></span>
        <button type="button" @mousedown.prevent @click="block('h2')" class="h-8 rounded-lg px-2 text-sm font-semibold text-slate-600 hover:bg-slate-100" title="Heading">H2</button>
        <button type="button" @mousedown.prevent @click="block('h3')" class="h-8 rounded-lg px-2 text-sm font-semibold text-slate-600 hover:bg-slate-100" title="Subheading">H3</button>
        <button type="button" @mousedown.prevent @click="block('p')" class="h-8 rounded-lg px-2 text-sm text-slate-600 hover:bg-slate-100" title="Paragraph">¶</button>
        <span class="mx-1 h-5 w-px bg-slate-200"></span>
        <button type="button" @mousedown.prevent @click="exec('insertUnorderedList')" class="h-8 rounded-lg px-2 text-sm text-slate-600 hover:bg-slate-100" title="Bulleted list">• List</button>
        <button type="button" @mousedown.prevent @click="exec('insertOrderedList')" class="h-8 rounded-lg px-2 text-sm text-slate-600 hover:bg-slate-100" title="Numbered list">1. List</button>
        <button type="button" @mousedown.prevent @click="block('blockquote')" class="h-8 rounded-lg px-2 text-sm text-slate-600 hover:bg-slate-100" title="Quote">“ ”</button>
        <button type="button" @mousedown.prevent @click="link()" class="h-8 rounded-lg px-2 text-sm text-slate-600 hover:bg-slate-100" title="Link">Link</button>
        <button type="button" @mousedown.prevent @click="exec('removeFormat')" class="h-8 rounded-lg px-2 text-sm text-slate-500 hover:bg-slate-100" title="Clear formatting">Clear</button>
    </div>
    <div x-ref="editor" contenteditable="true" @input="sync()" @blur="sync()"
         class="rich-text min-h-[14rem] max-h-[32rem] overflow-y-auto px-4 py-3 focus:outline-none"></div>
    <input type="hidden" name="{{ $name }}" x-ref="input">
</div>
