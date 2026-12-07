<?php

namespace App\Http\Controllers;

use App\Enums\InterventionStatus;
use App\Models\Intervention;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Annulla le modifiche manuali di un intervento ricorrente: lo sblocca e lascia
 * che il generatore lo ricrei come previsto dalla regola di visita.
 */
class InterventionResetController extends Controller
{
    public function __invoke(Intervention $intervention): RedirectResponse
    {
        Gate::authorize('reset', $intervention);

        $ruleId = $intervention->visit_rule_id;
        $originalDate = $intervention->original_date->toDateString();

        $intervention->forceFill([
            'is_locked' => false,
            'status' => InterventionStatus::Planned,
            'cancellation_reason' => null,
        ])->save();

        $intervention->contract->regenerateInterventions();

        // Il generatore ricrea l'intervento con un nuovo ID.
        $regenerated = Intervention::where('visit_rule_id', $ruleId)->whereDate('original_date', $originalDate)->first();

        return $regenerated
            ? redirect()->route('interventions.show', $regenerated)->with('success', __('Intervento riportato alla pianificazione automatica.'))
            : redirect()->route('calendar.index', ['settimana' => $originalDate])->with('success', __('Intervento riportato alla pianificazione automatica.'));
    }
}
