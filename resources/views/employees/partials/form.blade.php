@csrf

<div class="flex flex-col gap-5">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-field name="first_name" :label="__('Nome')" :value="$employee->first_name" required autofocus />
        <x-field name="last_name" :label="__('Cognome')" :value="$employee->last_name" required />
        <x-field name="email" type="email" :label="__('Email')" :value="$employee->email" :help="__('Serve per invitarlo ad accedere all\'app.')" />
        <x-field name="phone" type="tel" :label="__('Telefono')" :value="$employee->phone" />
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        <x-field name="weekly_hours" type="number" step="0.5" min="0" max="60" :label="__('Ore settimanali')" :value="$employee->weekly_hours" />
        <x-field name="hired_on" type="date" :label="__('Assunto il')" :value="$employee->hired_on?->format('Y-m-d')" />
        <x-field name="left_on" type="date" :label="__('Cessato il')" :value="$employee->left_on?->format('Y-m-d')" />
    </div>

    <label for="is_active" class="inline-flex items-center gap-3">
        <input type="hidden" name="is_active" value="0">
        <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $employee->is_active))
               class="h-5 w-5 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
        <span class="text-sm text-night-700">{{ __('Dipendente attivo (deseleziona quando non lavora più per te: si disattiva anche il suo accesso)') }}</span>
    </label>
</div>

<div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
    <a href="{{ $cancelUrl }}" class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-canvas hover:text-night">{{ __('Annulla') }}</a>
    <x-primary-button>{{ __('Salva') }}</x-primary-button>
</div>
