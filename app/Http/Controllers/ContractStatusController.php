<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Models\Contract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Cambi di stato: bozza → attivo → sospeso/cessato, sospeso → attivo/cessato.
 */
class ContractStatusController extends Controller
{
    public function __invoke(Request $request, Contract $contract): RedirectResponse
    {
        Gate::authorize('changeStatus', $contract);

        $status = ContractStatus::from($request->validate([
            'status' => ['required', Rule::enum(ContractStatus::class)],
        ])['status']);

        if (! $contract->status->canTransitionTo($status)) {
            throw ValidationException::withMessages(['status' => __('Da :from non si può passare a :to.', [
                'from' => mb_strtolower($contract->status->label()),
                'to' => mb_strtolower($status->label()),
            ])]);
        }

        if ($status === ContractStatus::Active) {
            $this->ensureCanBeActivated($contract);
        }

        $contract->forceFill([
            'status' => $status,
            'activated_at' => $status === ContractStatus::Active ? ($contract->activated_at ?? now()) : $contract->activated_at,
        ])->save();

        $contract->regenerateInterventions();

        $message = match ($status) {
            ContractStatus::Active => __('Contratto attivo: gli interventi delle prossime settimane sono in calendario.'),
            ContractStatus::Suspended => __('Contratto sospeso: gli interventi futuri non modificati a mano sono stati tolti dal calendario.'),
            ContractStatus::Terminated => __('Contratto cessato. Resta consultabile ma non è più modificabile.'),
            default => __('Stato aggiornato.'),
        };

        return redirect()->route('contracts.show', $contract)->with('success', $message);
    }

    private function ensureCanBeActivated(Contract $contract): void
    {
        $errors = [];

        if (! $contract->site->isActive()) {
            $errors[] = __('La sede è archiviata.');
        }

        if (! $contract->visitRules()->where('is_active', true)->exists()) {
            $errors[] = __('Aggiungi almeno una regola di visita attiva.');
        }

        if (! $contract->tasks()->exists()) {
            $errors[] = __('Aggiungi almeno un\'attività.');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['status' => __('Il contratto non si può ancora attivare: :reasons', ['reasons' => implode(' ', $errors)])]);
        }
    }
}
