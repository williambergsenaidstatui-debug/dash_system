<?php

namespace App\DashSports\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class PaulaoController extends Controller
{
    public function index()
    {
        $dashboardRoute = route('dashsports.home');
        $dashboardLabel = 'Voltar para Início';

        if (Auth::guard('dashsports_teacher')->check()) {
            $dashboardRoute = route('dashsports.teacher.dashboard');
            $dashboardLabel = 'Voltar para o Dashboard';
        }

        if (Auth::guard('dashsports_student')->check()) {
            $dashboardRoute = route('dashsports.student.dashboard');
            $dashboardLabel = 'Voltar para o Dashboard';
        }

        return view('dashsports.paulao.inicio', [
            'dashboardRoute' => $dashboardRoute,
            'dashboardLabel' => $dashboardLabel,
        ]);
    }
}
