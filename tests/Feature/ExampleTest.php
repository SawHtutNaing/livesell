<?php

it('redirects the home page directly to login', function () {
    $response = $this->get('/');

    $response->assertRedirect('/login');
});
