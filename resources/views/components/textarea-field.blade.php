@props(['name', 'label', 'value' => null, 'rows' => 3, 'id' => null])

@php($id = $id ?? $name)

<div>
    <x-input-label :for="$id" :value="$label" />
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
              {{ $attributes->merge(['class' => 'mt-1.5 block w-full rounded-xl border-slate-200 bg-white text-night shadow-sm placeholder:text-slate-400 focus:border-accent-500 focus:ring-accent-500']) }}>{{ old($name, $value) }}</textarea>
    <x-input-error :messages="$errors->get($name)" class="mt-2" />
</div>
