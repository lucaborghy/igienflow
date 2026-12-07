<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Enums\TaskFrequency;
use App\Http\Requests\ContractRequest;
use App\Models\Activity;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ContractController extends Controller
{
    /**
     * Elenco contratti per stato (?stato=bozze|sospesi|cessati, predefinito: attivi) con ricerca (?q=).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Contract::class);

        $tabs = ['attivi' => ContractStatus::Active, 'bozze' => ContractStatus::Draft, 'sospesi' => ContractStatus::Suspended, 'cessati' => ContractStatus::Terminated];
        $tab = array_key_exists((string) $request->query('stato'), $tabs) ? (string) $request->query('stato') : 'attivi';
        $search = (string) $request->query('q', '');

        $counts = Contract::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('contracts.index', [
            'contracts' => Contract::query()
                ->withStatus($tabs[$tab])
                ->search($search)
                ->with('site.client')
                ->withCount('visitRules')
                ->orderBy('number')
                ->paginate(25)
                ->withQueryString(),
            'tabs' => collect($tabs)->map(fn (ContractStatus $status) => (int) ($counts[$status->value] ?? 0)),
            'tab' => $tab,
            'search' => $search,
        ]);
    }

    /**
     * Nuovo contratto; ?site=ID preseleziona la sede (dal pulsante nella scheda sede).
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Contract::class);

        return view('contracts.create', [
            'contract' => new Contract([
                'number' => Contract::nextNumber(),
                'billing_mode' => 'fixed',
                'holiday_policy' => 'skip',
                'starts_on' => now()->startOfMonth()->addMonth(),
                'auto_renew' => true,
            ]),
            'selectedSiteId' => $request->query('site'),
            'clients' => $this->clientsWithActiveSites(),
        ]);
    }

    public function store(ContractRequest $request): RedirectResponse
    {
        Gate::authorize('create', Contract::class);

        $site = Site::findOrFail($request->validated('site_id'));
        $contract = $site->contracts()->create($request->contractData());

        return redirect()->route('contracts.show', $contract)
            ->with('success', __('Contratto creato in bozza. Aggiungi le regole di visita e le attività, poi attivalo.'));
    }

    public function show(Contract $contract): View
    {
        Gate::authorize('view', $contract);

        $contract->load([
            'site.client',
            'site.areas',
            'visitRules.defaultTeam',
            'visitRules.employees',
            'tasks.area',
            'tasks.activity',
            'tasks.visitRule',
        ]);

        return view('contracts.show', [
            'contract' => $contract,
            'activities' => Activity::where('is_active', true)->orderBy('name')->get(),
            'frequencies' => TaskFrequency::cases(),
            'tasksByArea' => $contract->tasks->groupBy(fn ($task) => $task->area_id ?? 'site'),
            'upcoming' => $contract->interventions()
                ->where('planned_start', '>=', now()->startOfDay())
                ->with('team')
                ->limit(6)
                ->get(),
        ]);
    }

    public function edit(Contract $contract): View
    {
        Gate::authorize('update', $contract);

        $contract->load('site.client');

        return view('contracts.edit', ['contract' => $contract]);
    }

    public function update(ContractRequest $request, Contract $contract): RedirectResponse
    {
        Gate::authorize('update', $contract);

        $contract->update($request->contractData());
        $contract->regenerateInterventions();

        return redirect()->route('contracts.show', $contract)->with('success', __('Contratto aggiornato.'));
    }

    /**
     * Si possono eliminare solo le bozze: un contratto attivato resta nello storico.
     */
    public function destroy(Contract $contract): RedirectResponse
    {
        Gate::authorize('update', $contract);
        abort_unless($contract->status === ContractStatus::Draft, 403, __('Solo le bozze si possono eliminare.'));

        $contract->delete();

        return redirect()->route('contracts.index', ['stato' => 'bozze'])->with('success', __('Bozza eliminata.'));
    }

    /**
     * @return Collection<int, Client>
     */
    private function clientsWithActiveSites()
    {
        return Client::query()
            ->where('is_active', true)
            ->whereHas('sites', fn ($query) => $query->where('status', 'active'))
            ->with(['sites' => fn ($query) => $query->where('status', 'active')])
            ->orderBy('name')
            ->get();
    }
}
