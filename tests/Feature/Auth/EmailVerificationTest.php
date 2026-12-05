<?php
test('username PIN accounts require no email verification routes', function () {
    expect(\Illuminate\Support\Facades\Route::has('verification.notice'))->toBeFalse()
        ->and(\Illuminate\Support\Facades\Route::has('verification.verify'))->toBeFalse();
    $this->get('/verify-email')->assertNotFound();
    $this->get('/verify-email/1/hash')->assertNotFound();
});
