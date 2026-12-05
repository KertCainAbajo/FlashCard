<?php

use App\Http\Middleware\SecurityHeaders;
use App\Livewire\Actions\Logout;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SecurityHeaders::class,
            // Requests per minute per user / guest IP; covers Livewire actions too (see AppServiceProvider).
            'throttle:web',
        ]);

        // Run the headers right after the session starts (the nonce lives there), before sign-in
        // checks, rate limits and {deck} lookups, so their 403 / 404 / 429 pages get the headers too.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // A page left open after its session ended has an old CSRF token. Users stay signed in
        // (the remember cookie), so instead of a "Page expired" error: finish a log out
        // anyway, and send other form posts back to a fresh copy of the page.
        // (Livewire requests get the same treatment in resources/js/app.js.)
        // Laravel has already turned the TokenMismatchException into a 419 HttpException here.
        $exceptions->render(function (HttpException $e, Request $request) {
            if (! $e->getPrevious() instanceof TokenMismatchException || $request->hasHeader('X-Livewire') || $request->expectsJson()) {
                return null;
            }

            if ($request->routeIs('logout')) {
                return app(Logout::class)();
            }

            return redirect()->back();
        });
    })->create();
