<?php

use App\Http\Middleware\AuthenticateGameParticipant;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureApiAdministrator;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\SetApiLocale;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['prefix' => 'api', 'middleware' => ['api', 'game.participant', 'throttle:api']],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [SetApiLocale::class]);

        $middleware->alias([
            'verified' => EnsureEmailIsVerified::class,
            'active.user' => EnsureActiveUser::class,
            'api.admin' => EnsureApiAdministrator::class,
            'game.participant' => AuthenticateGameParticipant::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($exception instanceof ValidationException) {
                return response()->json([
                    'message' => Lang::get('messages.validation_failed', [], 'fr'),
                    'errors' => $exception->errors(),
                ], $exception->status);
            }

            $status = match (true) {
                $exception instanceof AuthenticationException => 401,
                $exception instanceof AuthorizationException => 403,
                $exception instanceof ModelNotFoundException => 404,
                $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
                default => 500,
            };
            $status = $status >= 400 && $status <= 599 ? $status : 500;
            $customMessage = trim($exception->getMessage());
            $frenchMessages = Arr::flatten(Lang::get('messages', [], 'fr'));
            $message = $status >= 500
                ? Lang::get('messages.internal_error', [], 'fr')
                : ($customMessage !== '' && in_array($customMessage, $frenchMessages, true)
                    ? $customMessage
                    : Lang::get(match ($status) {
                        401 => 'messages.unauthenticated',
                        403 => 'messages.forbidden',
                        404 => 'messages.not_found',
                        405 => 'messages.method_not_allowed',
                        409 => 'messages.conflict',
                        422 => 'messages.validation_failed',
                        429 => 'messages.too_many_requests',
                        default => 'messages.request_failed',
                    }, [], 'fr'));

            $headers = $exception instanceof HttpExceptionInterface
                ? $exception->getHeaders()
                : [];

            return response()->json(['message' => $message], $status, $headers);
        });
    })->create();
