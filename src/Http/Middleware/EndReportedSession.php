<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use VmEngine\SynAuth\Enums\LoginFailureReason;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Services\SuspiciousLoginService;

/**
 * Signs out a session whose sign-in the account owner reported as "not me".
 *
 * The sign-in's id lives in the session data, so it survives session id regeneration.
 */
class EndReportedSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $attemptId = $request->hasSession() ? $request->session()->get(SuspiciousLoginService::SESSION_KEY) : null;

        if ($attemptId === null || ! Auth::check()
            || ! LoginAttempt::query()->whereKey($attemptId)->where('failure_reason', LoginFailureReason::ReportedNotMe->value)->exists()) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('auth.login');
    }
}
