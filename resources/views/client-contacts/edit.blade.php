<x-app-layout>
    <x-back-link :href="route('clients.show', $contact->client)">{{ $contact->client->name }}</x-back-link>
    <x-page-header :title="__('Modifica referente')" :description="$contact->name" />

    <x-card class="max-w-2xl">
        <form method="POST" action="{{ route('contacts.update', $contact) }}">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-field name="name" :label="__('Nome e cognome')" :value="$contact->name" required autofocus />
                <x-field name="role" :label="__('Ruolo')" :value="$contact->role" />
                <x-field name="email" type="email" :label="__('Email')" :value="$contact->email" />
                <x-field name="phone" type="tel" :label="__('Telefono')" :value="$contact->phone" />
            </div>

            <label for="is_primary" class="mt-5 inline-flex items-center gap-3">
                <input id="is_primary" type="checkbox" name="is_primary" value="1" @checked(old('is_primary', $contact->is_primary))
                       class="h-5 w-5 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
                <span class="text-sm text-night-700">{{ __('Referente principale') }}</span>
            </label>

            <div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
                <a href="{{ route('clients.show', $contact->client) }}" class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-canvas hover:text-night">{{ __('Annulla') }}</a>
                <x-primary-button>{{ __('Salva') }}</x-primary-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
