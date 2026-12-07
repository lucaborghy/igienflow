<?php

namespace App\Http\Controllers;

use App\Models\Intervention;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InterventionController extends Controller
{
    public function show(Intervention $intervention): View
    {
        Gate::authorize('view', $intervention);

        $intervention->load(['site.client', 'contract', 'visitRule', 'team.members', 'assignees', 'tasks']);

        return view('interventions.show', [
            'intervention' => $intervention,
            'tasksByArea' => $intervention->tasks->groupBy(fn ($task) => $task->area_name ?? __('Intera sede')),
        ]);
    }
}
