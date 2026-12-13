<?php

test('login sungguhan lewat form (bukan actingAs) mengarahkan orang tua ke portal', function () {
    $ctx = makeSchoolContext();

    $this->post(route('login.attempt'), [
        'email' => $ctx['parent']->email,
        'password' => 'password',
    ])->assertRedirect(route('portal'));

    $this->assertAuthenticatedAs($ctx['parent']);

    $this->get(route('portal'))->assertOk()->assertSee($ctx['student']->name);
});

test('login staf mengarahkan ke panel admin', function () {
    $ctx = makeSchoolContext();

    $this->post(route('login.attempt'), [
        'email' => $ctx['operator']->email,
        'password' => 'password',
    ])->assertRedirect('/admin');

    $this->assertAuthenticatedAs($ctx['operator']);
});

test('login dengan kata sandi salah ditolak', function () {
    $ctx = makeSchoolContext();

    $this->post(route('login.attempt'), [
        'email' => $ctx['parent']->email,
        'password' => 'salah-total',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});
