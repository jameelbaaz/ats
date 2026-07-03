@props(['id', 'name', 'label' => null, 'value' => '', 'placeholder' => '', 'required' => false])

@php
    $initialTags = collect(explode(',', (string) old($name, $value)))
        ->map(fn ($tag) => trim($tag))
        ->filter()
        ->unique()
        ->values()
        ->all();
@endphp

<div
    class="mb-4"
    x-data="{
        tags: @js($initialTags),
        draft: '',
        addTag() {
            let value = this.draft.replace(/,/g, '').trim();
            if (value && ! this.tags.some(t => t.toLowerCase() === value.toLowerCase())) {
                this.tags.push(value);
            }
            this.draft = '';
        },
        removeTag(index) { this.tags.splice(index, 1); },
        removeLast() { if (this.draft === '' && this.tags.length) { this.tags.pop(); } }
    }"
>
    @if($label)
        <label class="block text-gray-700" for="{{ $id }}_field">{{ $label }}</label>
    @endif

    <div
        class="w-full px-2 py-2 border rounded flex flex-wrap gap-2 items-center cursor-text focus-within:outline-none focus-within:ring focus-within:ring-blue-200 @error($name) border-red-500 @enderror"
        @click="$refs.field.focus()"
    >
        <template x-for="(tag, index) in tags" :key="index">
            <span class="inline-flex items-center gap-1 bg-blue-100 text-blue-800 text-sm px-2 py-1 rounded">
                <span x-text="tag"></span>
                <button type="button" class="leading-none text-blue-600 hover:text-blue-900" @click="removeTag(index)" aria-label="Remove skill">&times;</button>
            </span>
        </template>

        <input
            id="{{ $id }}_field"
            x-ref="field"
            type="text"
            class="flex-1 min-w-[8rem] bg-transparent py-1 outline-none"
            placeholder="{{ $placeholder }}"
            x-model="draft"
            @keydown.enter.prevent="addTag()"
            @keydown="if ($event.key === ',') { $event.preventDefault(); addTag(); }"
            @keydown.backspace="removeLast()"
            @blur="addTag()"
            autocomplete="off"
        >
    </div>

    {{-- Actual value submitted with the form (comma-separated, same as a plain text field) --}}
    <input type="hidden" name="{{ $name }}" :value="tags.join(',')" @if($required) x-bind:required="tags.length === 0" @endif>

    <p class="mt-1 text-xs text-gray-500">Type a skill and press <span class="font-semibold">Enter</span> or <span class="font-semibold">,</span> to add it.</p>

    @error($name)
        <p class="text-red-500 text-xs mt-2">{{ $message }}</p>
    @enderror
</div>
