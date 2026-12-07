<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientContactRequest;
use App\Models\Client;
use App\Models\ClientContact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClientContactController extends Controller
{
    public function store(ClientContactRequest $request, Client $client): RedirectResponse
    {
        Gate::authorize('update', $client);

        $contact = $client->contacts()->create($request->validated());

        if ($request->boolean('is_primary') || $client->contacts()->count() === 1) {
            $contact->makePrimary();
        }

        return redirect()->route('clients.show', $client)->with('success', __('Referente aggiunto.'));
    }

    public function edit(ClientContact $contact): View
    {
        Gate::authorize('update', $contact->client);

        return view('client-contacts.edit', ['contact' => $contact]);
    }

    public function update(ClientContactRequest $request, ClientContact $contact): RedirectResponse
    {
        Gate::authorize('update', $contact->client);

        $contact->update($request->validated());

        if ($request->boolean('is_primary')) {
            $contact->makePrimary();
        }

        return redirect()->route('clients.show', $contact->client)->with('success', __('Referente aggiornato.'));
    }

    public function destroy(ClientContact $contact): RedirectResponse
    {
        $client = $contact->client;

        Gate::authorize('update', $client);

        $contact->delete();

        return redirect()->route('clients.show', $client)->with('success', __('Referente eliminato.'));
    }
}
