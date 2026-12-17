<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerified
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || (
            $user instanceof MustVerifyEmail
            && $user->getAttribute('email') !== null
            && ! $user->hasVerifiedEmail()
        )) {
            return response()->json(['message' => __('messages.email_not_verified')], 409);
        }

        return $next($request);
    }
}
