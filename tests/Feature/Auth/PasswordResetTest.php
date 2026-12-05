<?php
test('email reset routes are unavailable for username PIN accounts', function () {
    expect(\Illuminate\Support\Facades\Route::has('password.request'))->toBeFalse()
        ->and(\Illuminate\Support\Facades\Route::has('password.reset'))->toBeFalse();
    $this->get('/forgot-password')->assertNotFound();
    $this->get('/reset-password/token')->assertNotFound();
});
