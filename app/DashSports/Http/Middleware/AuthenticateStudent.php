<?php

namespace App\DashSports\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticateStudent
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::guard('dashsports_student')->user()?->is_active) {
            Auth::guard('dashsports_student')->logout();

            return redirect()->route('dashsports.student.login');
        }

        return $next($request);
    }
}
