<?php

namespace App\Http\Controllers;

use App\Enums\AreaType;
use App\Http\Requests\AreaRequest;
use App\Models\Area;
use App\Models\ContractTask;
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

    public function destroy(Area $area): RedirectResponse
    {
        $site = $area->site;

        Gate::authorize('update', $site);

        if (ContractTask::where('area_id', $area->getKey())->exists()) {
            return redirect()->route('sites.show', $site)
                ->with('warning', __('L\'ambiente «:name» è usato in un contratto: toglilo prima dalle attività del contratto.', ['name' => $area->name]));
        }

        $area->delete();

        return redirect()->route('sites.show', $site)->with('success', __('Ambiente eliminato.'));
    }
}
