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
        $adminUsernames = config('app.api_admin_usernames', []);

        $isAdministrator = $user !== null && (
            ($user->email !== null && in_array(strtolower($user->email), $adminEmails, true))
            || ($user->username !== null && in_array(strtolower($user->username), $adminUsernames, true))
        );

        if (! $isAdministrator) {
            abort(403, __('messages.administrator_required'));
        }

        return $next($request);
    }
}
