<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\RecoveryPrivacy;
use App\Http\Middleware\RequireCsrfToken;
use App\Http\Middleware\SafeStartSession;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [EnsureAccountIsActive::class, AuthenticateSession::class, RecoveryPrivacy::class], replace: [
            PreventRequestForgery::class => RequireCsrfToken::class,
            StartSession::class => SafeStartSession::class,
        ]);
        $middleware->alias(['role' => EnsureUserHasRole::class]);
        $middleware->appendToPriorityList(StartSession::class, EnsureAccountIsActive::class);
        $middleware->appendToPriorityList(AuthenticatesRequests::class, EnsureUserHasRole::class);
        $middleware->trustProxies(at: []);
        $middleware->redirectGuestsTo(fn (Request $request): string => route('login'));
        $middleware->redirectUsersTo(fn (Request $request): string => route('account.profile.edit'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['token', 'reset_link']);
        $exceptions->report(function (Throwable $exception): ?bool {
            if (! RecoveryPrivacy::isSensitive(request())) {
                return null;
            }
            Log::error('Pemulihan akun gagal diproses.', ['exception_type' => $exception::class]);

            return false;
        });
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if (! RecoveryPrivacy::isSensitive($request)) {
                return $response;
            }
            if ($response->getStatusCode() >= 500) {
                $response = $request->expectsJson()
                    ? response()->json(['message' => 'Pemulihan akun belum dapat diproses. Coba lagi nanti.'], 503)
                    : response()->view('recovery.unavailable', [], 503);
            } elseif ($request->is('reset/*') && $response->getStatusCode() === 404) {
                $response = response()->view('auth.reset-invalid', [], 404);
            }

            return RecoveryPrivacy::headers($response);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create()
    ->useEnvironmentPath(dirname(__DIR__, 2))
    ->loadEnvironmentFrom('.env.development');
