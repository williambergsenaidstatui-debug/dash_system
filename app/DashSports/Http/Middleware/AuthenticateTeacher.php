<?php

namespace App\DashSports\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticateTeacher
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::guard('dashsports_teacher')->check()) {
            return redirect()->route('dashsports.teacher.login');
        }

        return $next($request);
    }
}
