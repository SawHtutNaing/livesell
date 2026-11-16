<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Telegram webhooks: no session / CSRF (the bot's secret in the URL + header is checked instead)
            \Illuminate\Support\Facades\Route::post('telegram/webhook/{bot}/{secret}', \App\Http\Controllers\TelegramWebhookController::class)
                ->whereNumber('bot')
                ->middleware('throttle:120,1')
                ->name('telegram.webhook');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureTenantIsActive::class);
        $middleware->appendToGroup('web', \App\Http\Middleware\SetLocale::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
