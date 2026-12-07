<?php

namespace App\Http\Controllers;

use App\Enums\AreaType;
use App\Http\Requests\SiteRequest;
use App\Models\Client;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function create(Client $client): View
    {
        Gate::authorize('update', $client);

        return view('sites.create', ['client' => $client, 'site' => new Site(['status' => 'active'])]);
    }

    public function store(SiteRequest $request, Client $client): RedirectResponse
    {
        Gate::authorize('update', $client);

        $site = $client->sites()->create($request->siteData());

        return redirect()->route('sites.show', $site)->with('success', __('Sede creata. Ora aggiungi i suoi ambienti.'));
    }

    public function show(Site $site): View
    {
        Gate::authorize('view', $site);

        $site->load(['client', 'areas', 'contracts']);

        return view('sites.show', [
            'site' => $site,
            'areaTypes' => AreaType::cases(),
            'totalSquareMeters' => $site->areas->sum('square_meters'),
        ]);
    }

    public function edit(Site $site): View
    {
        Gate::authorize('update', $site);

        return view('sites.edit', ['site' => $site, 'client' => $site->client]);
    }

    public function update(SiteRequest $request, Site $site): RedirectResponse
    {
        Gate::authorize('update', $site);

        $site->update($request->siteData());

        // Patrono e stato della sede incidono sul calendario dei contratti attivi.
        $site->contracts()->where('status', 'active')->get()->each->regenerateInterventions();

        return redirect()->route('sites.show', $site)->with('success', __('Sede aggiornata.'));
    }
}
