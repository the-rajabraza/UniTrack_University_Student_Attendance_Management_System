<?php

declare(strict_types=1);

it('redirects guest root visitors to the dark unitrack login screen', function (): void {
    $this->get('/')
        ->assertRedirect(route('login'));

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('UniTrack');
});
