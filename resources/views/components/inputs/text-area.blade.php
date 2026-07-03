@props(['id','name', 'label'=>null , 'value'=>'', 'placeholder'=>'', 'cols'=>30, 'rows'=>5])
<div class="mb-4">
    <label class="block text-gray-700" for="{{ $id }}">{{ $label }}</label>
    <textarea cols="{{ $cols }}" rows="{{ $rows }}" id="{{ $id }}" name="{{ $name }}" class="w-full px-4 py-2 border rounded focus:outline-none @error($name) border-red-500 @enderror" placeholder="{{ $placeholder }}">{{ old($name, $value) }}</textarea>
        @error($name)
        <p class="text-red-500 text-xs mt-2">{{ $message }}</p>
    @enderror
</div>
