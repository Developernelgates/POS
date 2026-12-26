<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Support\Access;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user?->active) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login');
        }

        abort_unless(Access::allows($user, ...array_map(Role::from(...), $roles)), 403);

        return $next($request);
    }
}
