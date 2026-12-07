<?php

namespace App\Http\Controllers;

use App\Enums\AreaType;
use App\Http\Requests\AreaRequest;
use App\Models\Area;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AreaController extends Controller
{
    public function store(AreaRequest $request, Site $site): RedirectResponse
    {
        Gate::authorize('update', $site);

        $site->areas()->create($request->areaData());

        return redirect()->route('sites.show', $site)->with('success', __('Ambiente aggiunto.'));
    }

    public function edit(Area $area): View
    {
        Gate::authorize('update', $area->site);

        return view('areas.edit', ['area' => $area, 'areaTypes' => AreaType::cases()]);
    }

    public function update(AreaRequest $request, Area $area): RedirectResponse
    {
        Gate::authorize('update', $area->site);

        $area->update($request->areaData());

        return redirect()->route('sites.show', $area->site)->with('success', __('Ambiente aggiornato.'));
    }

    /**
     * Quando gli ambienti saranno collegati ai contratti, la cancellazione verrà bloccata
     * dalla chiave esterna di contract_tasks: andrà gestita con un messaggio.
     */
    public function destroy(Area $area): RedirectResponse
    {
        $site = $area->site;

        Gate::authorize('update', $site);

        $area->delete();

        return redirect()->route('sites.show', $site)->with('success', __('Ambiente eliminato.'));
    }
}
