<?php

use App\Models\User;

test('the dashboard message depends on the role', function (string $state, string $expected, array $hidden) {
    $user = User::factory()->{$state}()->create();

    $response = $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee($expected);

    foreach ($hidden as $text) {
        $response->assertDontSee($text);
    }
})->with([
    'owner' => ['owner', 'Per iniziare, inserisci i tuoi clienti', []],
    'team leader' => ['teamLeader', 'Da qui puoi consultare i clienti', ['Per iniziare']],
    'operator' => ['operator', 'Qui troverai gli interventi', ['catalogo delle attività', 'Vai ai clienti']],
]);
