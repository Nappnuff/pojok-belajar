<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function form(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('teacher')) {
            return redirect('/guru');
        }

        return view('teacher.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $expected = (string) config('services.teacher.password');

        if ($expected === '') {
            return back()->withErrors(['password' => 'TEACHER_PASSWORD belum diatur di file .env.']);
        }

        $input = (string) $request->input('password', '');

        if (! hash_equals($expected, $input)) {
            return back()->withErrors(['password' => 'Kata sandi salah.']);
        }

        $request->session()->regenerate();
        $request->session()->put('teacher', true);

        return redirect('/guru');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('teacher');
        $request->session()->regenerateToken();

        return redirect('/guru/masuk');
    }
}
