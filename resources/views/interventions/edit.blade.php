<x-app-layout>
    <x-back-link :href="route('interventions.show', $intervention)">{{ $intervention->site->name }}</x-back-link>
    <x-page-header :title="__('Sposta o riassegna')" :description="$intervention->site->client->name.' · '.$intervention->site->name" />

    @unless ($intervention->isExtra() || $intervention->is_locked)
        <div class="mb-6 max-w-3xl rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
            {{ __('Dopo il salvataggio l\'intervento resta così com\'è anche se cambi la regola di visita o il contratto. Potrai sempre riportarlo alla pianificazione automatica.') }}
        </div>
    @endunless

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('interventions.update', $intervention) }}">
            @method('PUT')
            @include('interventions.partials.form')
        </form>
    </x-card>
</x-app-layout>
