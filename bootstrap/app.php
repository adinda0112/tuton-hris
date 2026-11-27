<?php

use App\Http\Middleware\EnsureAccountIsUsable;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\App\Http\Middleware\WebSecurityHeaders::class, EnsureAccountIsUsable::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['payload', 'template', 'credential_hash', 'employee_number']);
        $exceptions->dontFlash(['amount','reason','reference','employees']);
        $exceptions->report(function (\Throwable $error) {
            if (request()->is('office/payroll','office/payroll/*')) {
                logger()->error('Payroll exception', ['type'=>$error::class]);
                return false;
            }
        });
        $exceptions->render(function (\Throwable $error, \Illuminate\Http\Request $request) {
            if (!$request->is('office/payroll','office/payroll/*')) return null;
            if ($error instanceof \Illuminate\Validation\ValidationException
                || $error instanceof \Illuminate\Auth\AuthenticationException) return null;
            $status = $error instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
                ? $error->getStatusCode() : ($error instanceof \Illuminate\Database\QueryException ? 409 : 500);
            return response('Akses atau operasi penggajian tidak tersedia.', $status, [
                'Cache-Control'=>'private, no-store, max-age=0',
            ]);
        });
    })->create();
