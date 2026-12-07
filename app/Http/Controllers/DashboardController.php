<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Enums\InterventionStatus;
use App\Enums\Role;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\EmployeeUnavailability;
use App\Models\Intervention;
use App\Models\Site;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Dashboard: per titolare e capo squadra la situazione di oggi e dei prossimi 7 giorni
 * (interventi, cose da sistemare, contratti in scadenza, assenze); per l'operatore i suoi interventi.
 */
class DashboardController extends Controller
{
    public const DAYS_AHEAD = 7;

    public const EXPIRING_DAYS = 60;

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return $user->hasRole(Role::Owner, Role::TeamLeader)
            ? $this->planner($user)
            : $this->operator($user);
    }

    private function planner(User $user): View
    {
        $today = CarbonImmutable::today();
        $until = $today->addDays(self::DAYS_AHEAD);

        $upcoming = Intervention::query()
            ->betweenDates($today, $until)
            ->where('status', '!=', InterventionStatus::Cancelled->value)
            ->with(['site.client', 'team.members', 'assignees'])
            ->orderBy('planned_start')
            ->get();

        $conflicts = Intervention::conflictsFor($upcoming);

        $needsReview = Intervention::query()
            ->where('status', InterventionStatus::NeedsReview->value)
            ->where('planned_start', '>=', $today)
            ->with(['site.client', 'assignees'])
            ->orderBy('planned_start')
            ->get();

        $attention = $this->attentionItems($needsReview, $upcoming, $conflicts);

        return view('dashboard', [
            'mode' => 'planner',
            'today' => $today,
            'todayInterventions' => $upcoming->filter(fn (Intervention $intervention) => $intervention->planned_start->isSameDay($today))->values(),
            'conflicts' => $conflicts,
            'stats' => [
                'today' => $upcoming->filter(fn (Intervention $intervention) => $intervention->planned_start->isSameDay($today))->count(),
                'week' => $upcoming->count(),
                'review' => $needsReview->count(),
                'conflicts' => count($conflicts),
            ],
            'attention' => $attention->take(8),
            'attentionTotal' => $attention->count(),
            'expiringContracts' => Contract::query()
                ->where('status', ContractStatus::Active->value)
                ->where('auto_renew', false)
                ->whereBetween('ends_on', [$today, $today->addDays(self::EXPIRING_DAYS)])
                ->with('site.client')
                ->orderBy('ends_on')
                ->get(),
            'draftContracts' => Contract::where('status', ContractStatus::Draft->value)->count(),
            'absences' => EmployeeUnavailability::query()
                ->where('starts_at', '<', $until)
                ->where('ends_at', '>=', $today)
                ->whereHas('employee', fn ($query) => $query->where('is_active', true))
                ->with('employee')
                ->orderBy('starts_at')
                ->get(),
            'setup' => $user->hasRole(Role::Owner) ? $this->setupSteps() : null,
        ]);
    }

    /**
     * Interventi da sistemare: da verificare (tutti quelli futuri) e con conflitti (prossimi 7 giorni).
     *
     * @param  Collection<int, Intervention>  $needsReview
     * @param  Collection<int, Intervention>  $upcoming
     * @param  array<string, list<string>>  $conflicts
     * @return Collection<int, array{intervention: Intervention, reason: string, tone: string}>
     */
    private function attentionItems(Collection $needsReview, Collection $upcoming, array $conflicts): Collection
    {
        $items = collect();

        foreach ($upcoming as $intervention) {
            if (isset($conflicts[$intervention->id])) {
                $messages = $conflicts[$intervention->id];
                $items->put($intervention->id, [
                    'intervention' => $intervention,
                    'reason' => $messages[0].(count($messages) > 1 ? ' '.trans_choice('(e :count altro)|(e altri :count)', count($messages) - 1, ['count' => count($messages) - 1]) : ''),
                    'tone' => 'danger',
                ]);
            }
        }

        foreach ($needsReview as $intervention) {
            if ($items->has($intervention->id)) {
                continue;
            }

            $items->put($intervention->id, [
                'intervention' => $intervention,
                'reason' => $intervention->team_id === null && $intervention->assignees->isEmpty()
                    ? __('Nessuna squadra o operatore assegnato.')
                    : __('Cade in un festivo senza un giorno utile vicino.'),
                'tone' => 'warning',
            ]);
        }

        return $items->sortBy(fn (array $item) => $item['intervention']->planned_start)->values();
    }

    /**
     * Primi passi per un'impresa appena registrata. Null quando sono tutti completati.
     *
     * @return list<array{label: string, done: bool, route: string}>|null
     */
    private function setupSteps(): ?array
    {
        $steps = [
            ['label' => __('Inserisci un cliente con la sua sede'), 'done' => Site::where('status', 'active')->exists(), 'route' => route('clients.index')],
            ['label' => __('Aggiungi i dipendenti'), 'done' => Employee::exists(), 'route' => route('employees.index')],
            ['label' => __('Crea una squadra'), 'done' => Team::exists(), 'route' => route('teams.index')],
            ['label' => __('Attiva il primo contratto'), 'done' => Contract::where('status', ContractStatus::Active->value)->exists(), 'route' => route('contracts.index')],
            ['label' => __('Invita i dipendenti ad accedere'), 'done' => Employee::whereNotNull('user_id')->exists(), 'route' => route('employees.index')],
        ];

        return collect($steps)->every('done') ? null : $steps;
    }

    /**
     * L'operatore vede i propri interventi dei prossimi giorni: quelli a cui è assegnato e quelli della sua squadra.
     */
    private function operator(User $user): View
    {
        $today = CarbonImmutable::today();
        $employee = Employee::where('user_id', $user->id)->first();
        $interventions = collect();

        if ($employee !== null) {
            $teamIds = $employee->teams()->pluck('teams.id');

            $interventions = Intervention::query()
                ->betweenDates($today, $today->addDays(self::DAYS_AHEAD))
                ->where('status', '!=', InterventionStatus::Cancelled->value)
                ->where(fn ($query) => $query
                    ->whereHas('assignees', fn ($query) => $query->whereKey($employee->id))
                    ->orWhereIn('team_id', $teamIds))
                ->with(['site', 'team', 'tasks'])
                ->orderBy('planned_start')
                ->get();
        }

        return view('dashboard', [
            'mode' => 'operator',
            'today' => $today,
            'employee' => $employee,
            'myInterventions' => $interventions->groupBy(fn (Intervention $intervention) => $intervention->planned_start->toDateString()),
        ]);
    }
}
