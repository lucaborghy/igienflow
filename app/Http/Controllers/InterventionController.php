<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Enums\InterventionStatus;
use App\Http\Requests\InterventionRequest;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\Intervention;
use App\Models\Site;
use App\Models\Team;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Scheda dell'intervento, modifiche manuali (spostare, riassegnare) e interventi extra.
 * Ogni modifica manuale blocca l'intervento: il generatore non lo cambierà più.
 */
class InterventionController extends Controller
{
    public function show(Intervention $intervention): View
    {
        Gate::authorize('view', $intervention);

        $intervention->load(['site.client', 'contract', 'visitRule', 'team.members', 'assignees', 'tasks']);

        return view('interventions.show', [
            'intervention' => $intervention,
            'tasksByArea' => $intervention->tasks->groupBy(fn ($task) => $task->area_name ?? __('Intera sede')),
            'conflicts' => $this->conflictsOf($intervention),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Intervention::class);

        $date = rescue(fn () => CarbonImmutable::createFromFormat('Y-m-d', (string) $request->query('data')), null, false)
            ?: CarbonImmutable::today();

        $intervention = new Intervention([
            'site_id' => $request->query('sede'),
            'planned_start' => $date->setTime(8, 0),
            'planned_minutes' => 120,
        ]);

        return view('interventions.create', [
            'intervention' => $intervention,
            'sites' => Site::with('client')->where('status', 'active')->orderBy('name')->get()->sortBy('client.name')->values(),
            'contracts' => Contract::where('status', ContractStatus::Active->value)->orderBy('number')->get(['id', 'site_id', 'number']),
            ...$this->assignmentOptions($intervention),
        ]);
    }

    public function store(InterventionRequest $request): RedirectResponse
    {
        Gate::authorize('create', Intervention::class);

        $intervention = DB::transaction(function () use ($request) {
            $intervention = new Intervention([
                ...$request->planningData(),
                'site_id' => $request->input('site_id'),
                'contract_id' => $request->input('contract_id') ?: null,
                'extra_price' => $request->input('extra_price'),
                'type' => Intervention::TYPE_EXTRA,
                'status' => InterventionStatus::Planned,
                'is_locked' => true,
                'created_by' => $request->user()->id,
            ]);
            $intervention->save();
            $intervention->syncAssignees($request->employeeIds());

            foreach ($request->activityNames() as $index => $name) {
                $intervention->tasks()->create(['activity_name' => $name, 'sort_order' => $index]);
            }

            $intervention->refreshPlanningStatus();

            return $intervention;
        });

        return $this->redirectWithConflicts($intervention, __('Intervento extra creato.'));
    }

    public function edit(Intervention $intervention): View
    {
        Gate::authorize('update', $intervention);

        $intervention->load(['site.client', 'assignees']);

        return view('interventions.edit', [
            'intervention' => $intervention,
            ...$this->assignmentOptions($intervention),
        ]);
    }

    public function update(InterventionRequest $request, Intervention $intervention): RedirectResponse
    {
        Gate::authorize('update', $intervention);

        DB::transaction(function () use ($request, $intervention) {
            $data = $request->planningData();

            // Spostato a mano: non è più "spostato per festività".
            if (! $data['planned_start']->isSameDay($intervention->planned_start)) {
                $data['holiday_adjusted'] = false;
            }

            $intervention->fill($data)->forceFill(['is_locked' => true])->save();
            $intervention->syncAssignees($request->employeeIds());
            $intervention->refreshPlanningStatus();
        });

        return $this->redirectWithConflicts($intervention, __('Intervento aggiornato. Il generatore non lo modificherà più.'));
    }

    public function destroy(Intervention $intervention): RedirectResponse
    {
        Gate::authorize('delete', $intervention);

        $week = $intervention->planned_start->toDateString();
        $intervention->delete();

        return redirect()->route('calendar.index', ['settimana' => $week])->with('success', __('Intervento extra eliminato.'));
    }

    /**
     * Squadre e operatori attivi, più quelli già assegnati anche se nel frattempo disattivati.
     *
     * @return array{teams: Collection<int, Team>, employees: Collection<int, Employee>}
     */
    private function assignmentOptions(Intervention $intervention): array
    {
        $assigned = $intervention->exists ? $intervention->assignees->modelKeys() : [];

        return [
            'teams' => Team::query()
                ->where(fn ($query) => $query->where('is_active', true)->when($intervention->team_id, fn ($query, $id) => $query->orWhere('id', $id)))
                ->orderBy('name')
                ->get(),
            'employees' => Employee::query()
                ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $assigned))
                ->ordered()
                ->get(),
        ];
    }

    /**
     * Conflitti dell'intervento confrontandolo con gli altri dello stesso giorno.
     *
     * @return list<string>
     */
    private function conflictsOf(Intervention $intervention): array
    {
        $sameDay = Intervention::query()
            ->whereDate('planned_start', $intervention->planned_start->toDateString())
            ->with(['site', 'team.members', 'assignees'])
            ->get();

        return Intervention::conflictsFor($sameDay)[$intervention->id] ?? [];
    }

    private function redirectWithConflicts(Intervention $intervention, string $message): RedirectResponse
    {
        $redirect = redirect()->route('interventions.show', $intervention);
        $conflicts = $this->conflictsOf($intervention->fresh());

        return $conflicts === []
            ? $redirect->with('success', $message)
            : $redirect->with('warning', $message.' '.__('Attenzione:').' '.implode(' ', $conflicts));
    }
}
