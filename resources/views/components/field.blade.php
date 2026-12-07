@props(['name', 'label', 'value' => null, 'type' => 'text', 'help' => null, 'id' => null])

{{-- Campo di testo completo: etichetta, input, aiuto ed errore. Gli altri attributi vanno sull'input. --}}
@php($id = $id ?? $name)

<div>
    <x-input-label :for="$id" :value="$label" />
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
           @if ($help) aria-describedby="{{ $id }}-help" @endif
           {{ $attributes->merge(['class' => 'mt-1.5 block h-11 w-full rounded-xl border-slate-200 bg-white text-night shadow-sm placeholder:text-slate-400 focus:border-accent-500 focus:ring-accent-500']) }}>
    @if ($help)
        <p id="{{ $id }}-help" class="mt-1.5 text-xs text-slate-500">{{ $help }}</p>
    @endif
    <x-input-error :messages="$errors->get($name)" class="mt-2" />
</div>
