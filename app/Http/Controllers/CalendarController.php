<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Intervention;
use App\Models\Team;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Calendario settimanale degli interventi: righe per squadra, per operatore o per sede.
 * ?settimana=AAAA-MM-GG (un giorno qualsiasi della settimana), ?vista=squadre|operatori|sedi
 */
class CalendarController extends Controller
{
    public const VIEWS = ['squadre', 'operatori', 'sedi'];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Intervention::class);

        $weekStart = $this->weekStart($request->query('settimana'));
        $view = in_array($request->query('vista'), self::VIEWS, true) ? $request->query('vista') : 'squadre';
        $days = collect(range(0, 6))->map(fn (int $i) => $weekStart->addDays($i));

        $interventions = Intervention::query()
            ->betweenDates($weekStart, $weekStart->addWeek())
            ->with(['site.client', 'team.members', 'assignees'])
            ->orderBy('planned_start')
            ->get();

        $conflicts = Intervention::conflictsFor($interventions);

        $rows = match ($view) {
            'operatori' => $this->rowsByEmployee($interventions),
            'sedi' => $this->rowsBySite($interventions),
            default => $this->rowsByTeam($interventions),
        };

        return view('calendar.index', [
            'weekStart' => $weekStart,
            'days' => $days,
            'view' => $view,
            'rows' => $rows->map(fn (array $row) => [
                ...$row,
                'cells' => $row['interventions']->groupBy(fn (Intervention $intervention) => $intervention->planned_start->toDateString()),
            ]),
            'total' => $interventions->count(),
            'needsReview' => $interventions->where('status.value', 'needs_review')->count(),
            'conflicts' => $conflicts,
        ]);
    }

    private function weekStart(mixed $value): CarbonImmutable
    {
        try {
            $date = is_string($value) && $value !== '' ? CarbonImmutable::createFromFormat('Y-m-d', $value)->startOfDay() : CarbonImmutable::today();
        } catch (\Throwable) {
            $date = CarbonImmutable::today();
        }

        return $date->startOfWeek(CarbonImmutable::MONDAY);
    }

    /**
     * @param  Collection<int, Intervention>  $interventions
     * @return Collection<int, array{label: string, sublabel: string|null, color: string|null, interventions: Collection<int, Intervention>}>
     */
    private function rowsByTeam(Collection $interventions): Collection
    {
        $teams = Team::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $interventions->pluck('team_id')->filter()))
            ->orderBy('name')
            ->get();

        $rows = $teams->map(fn (Team $team) => [
            'label' => $team->name,
            'sublabel' => null,
            'color' => $team->color,
            'interventions' => $interventions->where('team_id', $team->id)->values(),
        ]);

        $withoutTeam = $interventions->whereNull('team_id')->values();

        if ($withoutTeam->isNotEmpty()) {
            $rows->push(['label' => __('Senza squadra'), 'sublabel' => __('operatori singoli o da assegnare'), 'color' => null, 'interventions' => $withoutTeam]);
        }

        return $rows;
    }

    /**
     * Un operatore vede gli interventi a cui è assegnato e quelli della sua squadra.
     *
     * @param  Collection<int, Intervention>  $interventions
     */
    private function rowsByEmployee(Collection $interventions): Collection
    {
        $membersByTeam = Team::with('members')->get()->mapWithKeys(fn (Team $team) => [$team->id => $team->members->modelKeys()]);

        $rows = Employee::active()->ordered()->get()->map(fn (Employee $employee) => [
            'label' => $employee->fullName(),
            'sublabel' => null,
            'color' => null,
            'interventions' => $interventions->filter(fn (Intervention $intervention) => $intervention->assignees->contains($employee)
                || in_array($employee->id, $membersByTeam[$intervention->team_id] ?? [], true))->values(),
        ]);

        $unassigned = $interventions->filter(fn (Intervention $intervention) => $intervention->team_id === null && $intervention->assignees->isEmpty())->values();

        if ($unassigned->isNotEmpty()) {
            $rows->push(['label' => __('Da assegnare'), 'sublabel' => null, 'color' => null, 'interventions' => $unassigned]);
        }

        return $rows;
    }

    /**
     * @param  Collection<int, Intervention>  $interventions
     */
    private function rowsBySite(Collection $interventions): Collection
    {
        return $interventions->groupBy('site_id')
            ->map(fn (Collection $items) => [
                'label' => $items->first()->site->name,
                'sublabel' => $items->first()->site->client->name,
                'color' => null,
                'interventions' => $items->values(),
            ])
            ->sortBy('sublabel')
            ->values();
    }
}
