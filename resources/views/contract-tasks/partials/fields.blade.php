{{-- Campi di un'attività del contratto: $task (o null), $contract (con site.areas e visitRules), $activities, $frequencies, $prefix. --}}
@php
    $selectClass = 'mt-1.5 block h-11 w-full rounded-xl border-slate-200 bg-white text-night shadow-sm focus:border-accent-500 focus:ring-accent-500';
    $frequency = old('frequency', $task?->frequency?->value ?? 'every_visit');
@endphp

<div x-data="{ frequency: @js($frequency) }" class="grid grid-cols-1 gap-4 sm:grid-cols-6">
    <div class="sm:col-span-3">
        <x-input-label :for="$prefix.'activity_id'" :value="__('Attività')" />
        <select id="{{ $prefix }}activity_id" name="activity_id" required class="{{ $selectClass }}">
            <option value="">{{ __('Scegli dal catalogo…') }}</option>
            @foreach ($activities as $activity)
                <option value="{{ $activity->id }}" @selected(old('activity_id', $task?->activity_id) === $activity->id)>{{ $activity->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('activity_id')" class="mt-2" />
    </div>

    <div class="sm:col-span-3">
        <x-input-label :for="$prefix.'area_id'" :value="__('Ambiente')" />
        <select id="{{ $prefix }}area_id" name="area_id" class="{{ $selectClass }}">
            <option value="">{{ __('Intera sede') }}</option>
            @foreach ($contract->site->areas as $area)
                <option value="{{ $area->id }}" @selected(old('area_id', $task?->area_id) === $area->id)>{{ $area->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('area_id')" class="mt-2" />
    </div>

    <div class="sm:col-span-2">
        <x-input-label :for="$prefix.'frequency'" :value="__('Frequenza')" />
        <select id="{{ $prefix }}frequency" name="frequency" x-model="frequency" class="{{ $selectClass }}">
            @foreach ($frequencies as $option)
                <option value="{{ $option->value }}" @selected($frequency === $option->value)>{{ $option->label() }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('frequency')" class="mt-2" />
    </div>

    <div x-show="frequency === 'every_n_weeks'">
        <x-field name="frequency_interval" :id="$prefix.'frequency_interval'" type="number" min="2" max="12" :label="__('Ogni (settimane)')" :value="$task?->frequency === App\Enums\TaskFrequency::EveryNWeeks ? $task->frequency_interval : 2" />
    </div>

    <div x-show="['weekly', 'every_n_weeks', 'monthly'].includes(frequency)" class="sm:col-span-2">
        <x-input-label :for="$prefix.'preferred_weekday'" :value="__('Giorno preferito')" />
        <select id="{{ $prefix }}preferred_weekday" name="preferred_weekday" class="{{ $selectClass }}">
            <option value="">{{ __('Prima visita utile') }}</option>
            @foreach (App\Models\ContractTask::WEEKDAYS as $number => $day)
                <option value="{{ $number }}" @selected((int) old('preferred_weekday', $task?->preferred_weekday) === $number)>{{ $day }}</option>
            @endforeach
        </select>
    </div>

    <div x-show="['quarterly', 'yearly'].includes(frequency)" class="sm:col-span-2">
        <x-input-label :for="$prefix.'preferred_month'" :value="__('A partire da')" />
        <select id="{{ $prefix }}preferred_month" name="preferred_month" class="{{ $selectClass }}">
            <option value="">{{ __('Mese di inizio contratto') }}</option>
            @foreach (App\Models\Site::MONTHS as $number => $month)
                <option value="{{ $number }}" @selected((int) old('preferred_month', $task?->preferred_month) === $number)>{{ $month }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <x-field name="estimated_minutes" :id="$prefix.'estimated_minutes'" type="number" min="1" max="600" :label="__('Minuti stimati')" :value="$task?->estimated_minutes" />
    </div>

    @if ($contract->visitRules->count() > 1)
        <div class="sm:col-span-3">
            <x-input-label :for="$prefix.'visit_rule_id'" :value="__('Solo nelle visite di')" />
            <select id="{{ $prefix }}visit_rule_id" name="visit_rule_id" class="{{ $selectClass }}">
                <option value="">{{ __('Tutte le regole di visita') }}</option>
                @foreach ($contract->visitRules as $rule)
                    <option value="{{ $rule->id }}" @selected(old('visit_rule_id', $task?->visit_rule_id) === $rule->id)>{{ $rule->name ?: ucfirst($rule->describe()) }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('visit_rule_id')" class="mt-2" />
        </div>
    @endif

    <div class="sm:col-span-6">
        <x-field name="notes" :id="$prefix.'notes'" :label="__('Note operative (facoltative)')" :value="$task?->notes" maxlength="1000" />
    </div>
</div>
