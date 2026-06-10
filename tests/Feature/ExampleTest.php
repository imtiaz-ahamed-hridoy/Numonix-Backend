<?php

it('homepage redirects to login when unauthenticated', function () {
    $response = $this->get('/');

    // The homepage route redirects unauthenticated users to /login
    $response->assertRedirect(route('login'));
});
