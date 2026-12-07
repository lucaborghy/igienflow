<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Tenancy\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ActivityController extends Controller
{
    /**
     * Elenco del catalogo attività dell'impresa corrente, filtrabile per stato (?stato=attive|disattivate).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Activity::class);

        $status = in_array($request->query('stato'), ['attive', 'disattivate'], true) ? $request->query('stato') : 'tutte';

        $total = Activity::count();
        $active = Activity::where('is_active', true)->count();

        return view('activities.index', [
            'activities' => Activity::query()
                ->when($status === 'attive', fn ($query) => $query->where('is_active', true))
                ->when($status === 'disattivate', fn ($query) => $query->where('is_active', false))
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(),
            'status' => $status,
            'counts' => ['tutte' => $total, 'attive' => $active, 'disattivate' => $total - $active],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Activity::class);

        return view('activities.create', ['activity' => new Activity(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Activity::class);

        Activity::create($this->validated($request));

        return redirect()->route('activities.index')->with('success', __('Attività creata.'));
    }

    public function edit(Activity $activity): View
    {
        Gate::authorize('update', $activity);

        return view('activities.edit', ['activity' => $activity]);
    }

    public function update(Request $request, Activity $activity): RedirectResponse
    {
        Gate::authorize('update', $activity);

        $activity->update($this->validated($request, $activity));

        return redirect()->route('activities.index')->with('success', __('Attività aggiornata.'));
    }

    /**
     * @return array{name: string, description: string|null, unit: string|null, standard_minutes_per_unit: string|null, is_active: bool}
     */
    private function validated(Request $request, ?Activity $activity = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', TenantRule::unique('activities', 'name')->ignore($activity)],
            'description' => ['nullable', 'string', 'max:2000'],
            'unit' => ['nullable', 'in:sqm,piece,hour'],
            'standard_minutes_per_unit' => ['nullable', 'numeric', 'min:0', 'max:9999'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
