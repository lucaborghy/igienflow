<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeamRequest;
use App\Models\Employee;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Team::class);

        return view('teams.index', [
            'teams' => Team::with('members')->orderByDesc('is_active')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Team::class);

        return view('teams.create', [
            'team' => new Team(['color' => Team::COLORS[0], 'is_active' => true]),
            'employees' => Employee::active()->ordered()->get(),
            'memberIds' => [],
            'leaderId' => null,
        ]);
    }

    public function store(TeamRequest $request): RedirectResponse
    {
        Gate::authorize('create', Team::class);

        DB::transaction(function () use ($request) {
            $team = Team::create([...$request->safe()->only(['name', 'color']), 'is_active' => true]);
            $team->syncMembers($request->input('members', []), $request->input('leader_id'));
        });

        return redirect()->route('teams.index')->with('success', __('Squadra creata.'));
    }

    public function edit(Team $team): View
    {
        Gate::authorize('update', $team);

        $team->load('members');

        return view('teams.edit', [
            'team' => $team,
            // Anche i membri non più attivi restano visibili, per poterli togliere.
            'employees' => Employee::query()
                ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $team->members->modelKeys()))
                ->ordered()
                ->get(),
            'memberIds' => $team->members->modelKeys(),
            'leaderId' => $team->members->firstWhere('pivot.is_leader', true)?->getKey(),
        ]);
    }

    public function update(TeamRequest $request, Team $team): RedirectResponse
    {
        Gate::authorize('update', $team);

        DB::transaction(function () use ($request, $team) {
            $team->update([...$request->safe()->only(['name', 'color']), 'is_active' => $request->boolean('is_active')]);
            $team->syncMembers($request->input('members', []), $request->input('leader_id'));
        });

        return redirect()->route('teams.index')->with('success', __('Squadra aggiornata.'));
    }
}
