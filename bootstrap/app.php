<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Acessos diretos a /callback (ex.: robôs de busca) chegam sem os
        // parâmetros OAuth; o senhaunica-socialite já responde com 503,
        // então não há o que registrar no log.
        $exceptions->dontReportWhen(fn (Throwable $e) => $e instanceof InvalidArgumentException
            && str_contains($e->getMessage(), 'Missing OAuth verifier'));
    })->create();
