<?php

test('the application sends signed out visitors to login', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('login'));
});
