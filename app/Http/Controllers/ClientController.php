<?php

namespace App\Http\Controllers;

use App\Enums\ClientType;
use App\Http\Requests\ClientRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClientController extends Controller
{
    /**
     * Elenco clienti dell'impresa corrente, con ricerca (?q=) e filtro (?stato=archiviati).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Client::class);

        $status = $request->query('stato') === 'archiviati' ? 'archiviati' : 'attivi';
        $search = (string) $request->query('q', '');

        $clients = Client::query()
            ->search($search)
            ->where('is_active', $status === 'attivi')
            ->withCount('sites')
            ->with('primaryContact')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('clients.index', [
            'clients' => $clients,
            'status' => $status,
            'search' => $search,
            'counts' => [
                'attivi' => Client::where('is_active', true)->count(),
                'archiviati' => Client::where('is_active', false)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Client::class);

        return view('clients.create', [
            'client' => new Client(['type' => ClientType::Company, 'is_active' => true]),
        ]);
    }

    public function store(ClientRequest $request): RedirectResponse
    {
        Gate::authorize('create', Client::class);

        $client = Client::create($request->clientData());

        return redirect()->route('clients.show', $client)->with('success', __('Cliente creato. Ora aggiungi le sue sedi.'));
    }

    public function show(Client $client): View
    {
        Gate::authorize('view', $client);

        $client->load([
            'contacts',
            'sites' => fn ($query) => $query->withCount('areas')->withSum('areas', 'square_meters'),
        ]);

        return view('clients.show', ['client' => $client]);
    }

    public function edit(Client $client): View
    {
        Gate::authorize('update', $client);

        return view('clients.edit', ['client' => $client]);
    }

    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        Gate::authorize('update', $client);

        $client->update($request->clientData());

        return redirect()->route('clients.show', $client)->with('success', __('Cliente aggiornato.'));
    }
}
