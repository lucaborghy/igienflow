<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Catalogo attività') }}
            </h2>

            @can('create', App\Models\Activity::class)
                <a href="{{ route('activities.create') }}"
                   class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700 dark:hover:bg-white">
                    {{ __('Nuova attività') }}
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 text-sm font-medium text-green-600 dark:text-green-400">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-900/40 text-left text-gray-600 dark:text-gray-400">
                        <tr>
                            <th class="px-6 py-3 font-medium">{{ __('Attività') }}</th>
                            <th class="px-6 py-3 font-medium">{{ __('Unità') }}</th>
                            <th class="px-6 py-3 font-medium">{{ __('Minuti per unità') }}</th>
                            <th class="px-6 py-3 font-medium">{{ __('Stato') }}</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700 text-gray-900 dark:text-gray-100">
                        @forelse ($activities as $activity)
                            <tr>
                                <td class="px-6 py-3">
                                    <div class="font-medium">{{ $activity->name }}</div>
                                    @if ($activity->description)
                                        <div class="text-gray-500 dark:text-gray-400">{{ $activity->description }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-3">
                                    {{ ['sqm' => __('mq'), 'piece' => __('pezzo'), 'hour' => __('ora')][$activity->unit] ?? '–' }}
                                </td>
                                <td class="px-6 py-3">{{ $activity->standard_minutes_per_unit ?? '–' }}</td>
                                <td class="px-6 py-3">
                                    {{ $activity->is_active ? __('Attiva') : __('Disattivata') }}
                                </td>
                                <td class="px-6 py-3 text-right">
                                    @can('update', $activity)
                                        <a href="{{ route('activities.edit', $activity) }}" class="underline text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100">
                                            {{ __('Modifica') }}
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-6 text-center text-gray-500 dark:text-gray-400">
                                    {{ __('Nessuna attività nel catalogo.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
