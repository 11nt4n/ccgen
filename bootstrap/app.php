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
        $middleware->web(append: [
            \App\Http\Middleware\PrivateResponses::class,
        ]);
        $middleware->trustProxies(at: ['172.16.0.0/12', '10.0.0.0/8', '192.168.0.0/16']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $error, \Illuminate\Http\Request $request) {
            if ($error->getStatusCode() !== 419 || !$request->isMethod('post') || !$request->is('login') || $request->expectsJson()) return null;
            if ($request->user()) return redirect()->route('dashboard', [], 303)->header('Cache-Control', 'private, no-store, max-age=0');
            $email = $request->input('email');
            return redirect()->route('login', [], 303)
                ->withErrors(['email' => 'Sesi login kedaluwarsa. Silakan masukkan kembali password Anda.'])
                ->withInput(is_string($email) && strlen($email) <= 254 ? ['email' => $email] : [])
                ->header('Cache-Control', 'private, no-store, max-age=0');
        });
        //
    })->create();
