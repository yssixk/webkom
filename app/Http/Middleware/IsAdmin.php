<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IsAdmin
{
    public function handle(Request $request, Closure $next)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if ($user && $user->role === 3) {
            return $next($request);
        }

        abort(403, 'Unauthorized. Admin access required.');
    }
}
