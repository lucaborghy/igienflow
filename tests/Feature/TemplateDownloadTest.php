<?php

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/*
 * Pagina del modello Excel gratuito: iscrizione a una lista Brevo con doppio opt-in
 * e pagina del download per chi ha confermato.
 */

beforeEach(function () {
    config([
        'demo.template_list.enabled' => true,
        'demo.template_list.list_id' => 12,
        'demo.template_list.doi_template_id' => 13,
        'services.brevo.key' => 'chiave-di-prova',
    ]);

    // Risposta di Brevo letta a ogni richiesta: un test può cambiarla prima di inviare il modulo.
    $this->brevoResponse = Http::response(null, 201);
    Http::fake(['api.brevo.com/*' => fn () => $this->brevoResponse]);

    $this->formShownAgo = fn (int $seconds): string => Crypt::encryptString((string) (now()->getTimestamp() - $seconds));
});

test('the pages are not available when the template list is not configured', function () {
    config(['demo.template_list.enabled' => false]);

    $this->get(route('template.show'))->assertNotFound();
    $this->get(route('template.thanks'))->assertNotFound();
    $this->post(route('template.store'), ['email' => 'titolare@example.com', 'consent' => '1', 'token' => ($this->formShownAgo)(10)])->assertNotFound();
});

test('the opt-in page shows the form without menu or footer', function () {
    $this->get(route('template.show'))
        ->assertOk()
        ->assertSee('Scarica il modello gratis')
        ->assertSee(route('template.store'))
        ->assertDontSee('<nav', false)
        ->assertDontSee('<footer', false);
});

test('sends the contact to Brevo with double opt-in and the download page as redirect', function () {
    $this->post(route('template.store'), ['email' => 'titolare@example.com', 'consent' => '1', 'token' => ($this->formShownAgo)(10)])
        ->assertRedirect(route('template.show'))
        ->assertSessionHas('template_status');

    Http::assertSent(fn ($request) => $request['email'] === 'titolare@example.com'
        && $request['includeListIds'] === [12]
        && $request['templateId'] === 13
        && $request['redirectionUrl'] === route('template.thanks')
        && $request['attributes']['FONTE'] === config('demo.template_list.source')
        && $request['attributes']['CONSENSO_VERSIONE'] === config('demo.template_list.consent_version'));
});

test('requires consent and a valid email', function () {
    $this->post(route('template.store'), ['email' => 'non-una-email', 'token' => ($this->formShownAgo)(10)])
        ->assertSessionHasErrors(['email', 'consent'], null, 'template');

    Http::assertNothingSent();
});

test('pretends to succeed for bots and asks to retry when sent too quickly', function () {
    $this->post(route('template.store'), ['email' => 'bot@example.com', 'consent' => '1', 'token' => ($this->formShownAgo)(10), 'website' => 'spam'])
        ->assertSessionHas('template_status');
    $this->post(route('template.store'), ['email' => 'titolare@example.com', 'consent' => '1', 'token' => ($this->formShownAgo)(0)])
        ->assertSessionHasErrors(['email'], null, 'template');

    Http::assertNothingSent();
});

test('shows an error when Brevo refuses the contact', function () {
    $this->brevoResponse = Http::response(['code' => 'invalid_parameter'], 400);

    $this->post(route('template.store'), ['email' => 'titolare@example.com', 'consent' => '1', 'token' => ($this->formShownAgo)(10)])
        ->assertSessionHasErrors(['email'], null, 'template')
        ->assertSessionMissing('template_status');
});

test('the download page links to the file, which exists', function () {
    $this->get(route('template.thanks'))
        ->assertOk()
        ->assertSee(asset(config('demo.template_list.file')));

    expect(public_path(config('demo.template_list.file')))->toBeFile();
});
