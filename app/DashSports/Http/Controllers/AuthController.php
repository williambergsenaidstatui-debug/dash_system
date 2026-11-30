<?php

namespace App\DashSports\Http\Controllers;

use App\DashSports\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function teacherRegister()
    {
        return view('dashsports.auth.teacher-register');
    }

    public function teacherStore(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:dashsports_teachers'],
            'password' => ['required', 'min:6', 'confirmed'],
        ]);

        Teacher::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        return redirect()->route('dashsports.teacher.login')->with('success', 'Cadastro realizado com sucesso.');
    }

    public function teacherLogin()
    {
        return view('dashsports.auth.teacher-login');
    }

    public function teacherAuthenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::guard('dashsports_teacher')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->route('dashsports.teacher.dashboard');
        }

        return back()->withErrors(['email' => 'Credenciais inválidas.']);
    }

    public function studentLogin()
    {
        return view('dashsports.auth.student-login');
    }

    public function studentAuthenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::guard('dashsports_student')->attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->route('dashsports.student.dashboard');
        }

        return back()->withErrors(['email' => 'Credenciais inválidas.']);
    }

    public function logout(Request $request)
    {
        Auth::guard('dashsports_teacher')->logout();
        Auth::guard('dashsports_student')->logout();
        $request->session()->regenerate();

        return redirect()->route('dashsports.home');
    }
}
