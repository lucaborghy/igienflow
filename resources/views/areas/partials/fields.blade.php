{{-- Campi di un ambiente: $area (o null per uno nuovo), $areaTypes, $prefix per gli id. --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-6">
    <div class="sm:col-span-2">
        <x-field name="name" :id="$prefix.'name'" :label="__('Nome')" :value="$area?->name" required placeholder="{{ __('es. Bagni piano terra') }}" />
    </div>
    <div class="sm:col-span-2">
        <x-input-label :for="$prefix.'type'" :value="__('Tipo')" />
        <select id="{{ $prefix }}type" name="type"
                class="mt-1.5 block h-11 w-full rounded-xl border-slate-200 bg-white text-night shadow-sm focus:border-accent-500 focus:ring-accent-500">
            <option value="">{{ __('Non specificato') }}</option>
            @foreach ($areaTypes as $type)
                <option value="{{ $type->value }}" @selected(old('type', $area?->type?->value) === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('type')" class="mt-2" />
    </div>
    <x-field name="floor" :id="$prefix.'floor'" :label="__('Piano')" :value="$area?->floor" maxlength="20" />
    <x-field name="square_meters" :id="$prefix.'square_meters'" type="number" step="0.01" min="0" :label="__('Mq')" :value="$area?->square_meters" />
</div>
