<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiAdministrator
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $adminEmails = config('app.api_admin_emails', []);

        if (
            $user === null
            || (config('app.env') !== 'local' && ! in_array(strtolower($user->email), $adminEmails, true))
        ) {
            abort(403, 'Administrator access is required.');
        }

        return $next($request);
    }
}
