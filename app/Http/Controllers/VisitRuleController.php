<?php

namespace App\Http\Controllers;

use App\Http\Requests\VisitRuleRequest;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\Team;
use App\Models\VisitRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VisitRuleController extends Controller
{
    public function create(Contract $contract): View
    {
        Gate::authorize('update', $contract);

        return view('visit-rules.create', [
            'contract' => $contract->load('site.client'),
            'visitRule' => new VisitRule([
                'rrule' => 'FREQ=WEEKLY;INTERVAL=1;BYDAY=MO,WE,FR',
                'starts_on' => $contract->starts_on,
                'start_time' => '18:00',
                'duration_minutes' => 120,
                'is_active' => true,
            ]),
            ...$this->options(),
        ]);
    }

    public function store(VisitRuleRequest $request, Contract $contract): RedirectResponse
    {
        Gate::authorize('update', $contract);

        DB::transaction(function () use ($request, $contract) {
            $rule = new VisitRule($request->ruleData());
            $rule->forceFill(['default_team_id' => $request->input('default_team_id')]);
            $contract->visitRules()->save($rule);
            $rule->syncEmployees($request->input('employees', []));
        });

        $contract->regenerateInterventions();

        return redirect()->route('contracts.show', $contract)->with('success', __('Regola di visita aggiunta.'));
    }

    public function edit(VisitRule $visitRule): View
    {
        Gate::authorize('update', $visitRule->contract);

        return view('visit-rules.edit', [
            'contract' => $visitRule->contract->load('site.client'),
            'visitRule' => $visitRule->load('employees'),
            ...$this->options(),
        ]);
    }

    public function update(VisitRuleRequest $request, VisitRule $visitRule): RedirectResponse
    {
        Gate::authorize('update', $visitRule->contract);

        DB::transaction(function () use ($request, $visitRule) {
            $visitRule->fill($request->ruleData());
            $visitRule->forceFill(['default_team_id' => $request->input('default_team_id')])->save();
            $visitRule->syncEmployees($request->input('employees', []));
        });

        $visitRule->contract->regenerateInterventions();

        return redirect()->route('contracts.show', $visitRule->contract)->with('success', __('Regola di visita aggiornata.'));
    }

    public function destroy(VisitRule $visitRule): RedirectResponse
    {
        $contract = $visitRule->contract;

        Gate::authorize('update', $contract);

        // Prima si tolgono gli interventi futuri non bloccati generati da questa regola.
        $visitRule->forceFill(['is_active' => false])->save();
        $contract->regenerateInterventions();

        // Se restano interventi (passati o modificati a mano) la regola resta nello storico, disattivata.
        if ($visitRule->interventions()->exists()) {
            return redirect()->route('contracts.show', $contract)
                ->with('warning', __('La regola ha già interventi passati o modificati a mano: è stata disattivata invece che eliminata.'));
        }

        // Le attività legate a questa regola tornano valide per tutte le visite.
        DB::transaction(function () use ($visitRule) {
            $visitRule->contract->tasks()->where('visit_rule_id', $visitRule->getKey())->update(['visit_rule_id' => null]);
            $visitRule->delete();
        });

        $contract->regenerateInterventions();

        return redirect()->route('contracts.show', $contract)->with('success', __('Regola di visita eliminata.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'teams' => Team::where('is_active', true)->orderBy('name')->get(),
            'employees' => Employee::active()->ordered()->get(),
        ];
    }
}
