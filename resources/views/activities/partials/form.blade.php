@csrf

<div class="flex flex-col gap-5">
    <div>
        <x-input-label for="name" :value="__('Nome attività')" />
        <x-text-input id="name" class="mt-1.5 block w-full" type="text" name="name" :value="old('name', $activity->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="description" :value="__('Descrizione')" />
        <textarea id="description" name="description" rows="3"
                  class="mt-1.5 block w-full rounded-xl border-slate-200 bg-white text-night shadow-sm placeholder:text-slate-400 focus:border-accent-500 focus:ring-accent-500">{{ old('description', $activity->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="unit" :value="__('Unità di misura')" />
            <select id="unit" name="unit"
                    class="mt-1.5 block h-11 w-full rounded-xl border-slate-200 bg-white text-night shadow-sm focus:border-accent-500 focus:ring-accent-500">
                <option value="">{{ __('Nessuna') }}</option>
                @foreach (['sqm' => __('mq'), 'piece' => __('pezzo'), 'hour' => __('ora')] as $value => $label)
                    <option value="{{ $value }}" @selected(old('unit', $activity->unit) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('unit')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="standard_minutes_per_unit" :value="__('Minuti standard per unità')" />
            <x-text-input id="standard_minutes_per_unit" class="mt-1.5 block w-full" type="number" step="0.01" min="0"
                          name="standard_minutes_per_unit" :value="old('standard_minutes_per_unit', $activity->standard_minutes_per_unit)" />
            <x-input-error :messages="$errors->get('standard_minutes_per_unit')" class="mt-2" />
        </div>
    </div>

    <label for="is_active" class="inline-flex items-center gap-3">
        <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $activity->is_active))
               class="h-5 w-5 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
        <span class="text-sm text-night-700">{{ __('Attiva (disponibile nei contratti)') }}</span>
    </label>
</div>

<div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
    <a href="{{ route('activities.index') }}" class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-canvas hover:text-night">
        {{ __('Annulla') }}
    </a>
    <x-primary-button>{{ __('Salva') }}</x-primary-button>
</div>
