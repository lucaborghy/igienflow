<?php

namespace App\Http\Controllers;

use App\Enums\InterventionStatus;
use App\Models\Intervention;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Annullare un intervento (resta nello storico, bloccato) e ripristinarlo.
 */
class InterventionCancellationController extends Controller
{
    public function store(Request $request, Intervention $intervention): RedirectResponse
    {
        Gate::authorize('update', $intervention);

        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $intervention->forceFill([
            'status' => InterventionStatus::Cancelled,
            'cancellation_reason' => $validated['cancellation_reason'] ?? null,
            'is_locked' => true,
        ])->save();

        return redirect()->route('interventions.show', $intervention)->with('success', __('Intervento annullato.'));
    }

    public function destroy(Intervention $intervention): RedirectResponse
    {
        Gate::authorize('restore', $intervention);

        $intervention->forceFill([
            'status' => InterventionStatus::Planned,
            'cancellation_reason' => null,
        ])->save();
        $intervention->refreshPlanningStatus();

        return redirect()->route('interventions.show', $intervention)->with('success', __('Intervento ripristinato.'));
    }
}
