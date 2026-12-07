<?php

namespace App\Http\Controllers;

use App\Enums\TaskFrequency;
use App\Http\Requests\ContractTaskRequest;
use App\Models\Activity;
use App\Models\Contract;
use App\Models\ContractTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ContractTaskController extends Controller
{
    public function store(ContractTaskRequest $request, Contract $contract): RedirectResponse
    {
        Gate::authorize('update', $contract);

        $contract->tasks()->create([...$request->taskData(), 'sort_order' => $contract->tasks()->count()]);
        $contract->regenerateInterventions();

        return redirect()->route('contracts.show', $contract)->with('success', __('Attività aggiunta al contratto.'));
    }

    public function edit(ContractTask $task): View
    {
        Gate::authorize('update', $task->contract);

        $contract = $task->contract->load(['site.client', 'site.areas', 'visitRules']);

        return view('contract-tasks.edit', [
            'task' => $task,
            'contract' => $contract,
            'activities' => Activity::where('is_active', true)->orWhere('id', $task->activity_id)->orderBy('name')->get(),
            'frequencies' => TaskFrequency::cases(),
        ]);
    }

    public function update(ContractTaskRequest $request, ContractTask $task): RedirectResponse
    {
        Gate::authorize('update', $task->contract);

        $task->update($request->taskData());
        $task->contract->regenerateInterventions();

        return redirect()->route('contracts.show', $task->contract)->with('success', __('Attività aggiornata.'));
    }

    public function destroy(ContractTask $task): RedirectResponse
    {
        $contract = $task->contract;

        Gate::authorize('update', $contract);

        $task->delete();
        $contract->regenerateInterventions();

        return redirect()->route('contracts.show', $contract)->with('success', __('Attività tolta dal contratto.'));
    }
}
