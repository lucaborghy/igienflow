@csrf

<div>
    <x-input-label for="name" :value="__('Nome attività')" />
    <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name', $activity->name)" required autofocus />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="description" :value="__('Descrizione')" />
    <textarea id="description" name="description" rows="3"
              class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">{{ old('description', $activity->description) }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>

<div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <x-input-label for="unit" :value="__('Unità di misura')" />
        <select id="unit" name="unit"
                class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
            <option value="">{{ __('Nessuna') }}</option>
            @foreach (['sqm' => __('mq'), 'piece' => __('pezzo'), 'hour' => __('ora')] as $value => $label)
                <option value="{{ $value }}" @selected(old('unit', $activity->unit) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('unit')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="standard_minutes_per_unit" :value="__('Minuti standard per unità')" />
        <x-text-input id="standard_minutes_per_unit" class="block mt-1 w-full" type="number" step="0.01" min="0"
                      name="standard_minutes_per_unit" :value="old('standard_minutes_per_unit', $activity->standard_minutes_per_unit)" />
        <x-input-error :messages="$errors->get('standard_minutes_per_unit')" class="mt-2" />
    </div>
</div>

<div class="mt-4">
    <label for="is_active" class="inline-flex items-center">
        <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $activity->is_active))
               class="rounded dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:focus:ring-indigo-600 dark:focus:ring-offset-gray-800">
        <span class="ms-2 text-sm text-gray-600 dark:text-gray-400">{{ __('Attiva (disponibile nei contratti)') }}</span>
    </label>
</div>

<div class="flex items-center justify-end mt-6 gap-4">
    <a href="{{ route('activities.index') }}" class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100">
        {{ __('Annulla') }}
    </a>
    <x-primary-button>{{ __('Salva') }}</x-primary-button>
</div>
