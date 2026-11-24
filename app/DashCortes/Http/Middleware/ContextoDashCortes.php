<?php

namespace App\DashCortes\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContextoDashCortes
{
    public function handle(Request $request, Closure $next)
    {
        $previous = Auth::getDefaultDriver();
        Auth::shouldUse('dashcortes');

        try {
            return $next($request);
        } finally {
            Auth::shouldUse($previous);
        }
    }
}
