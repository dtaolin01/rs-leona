<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login()
    {
        return view('admin.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);

        if (! auth('admin')->attempt($credentials)) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Email atau password salah.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        auth('admin')->logout();
        $request->session()->regenerate();

        return redirect()->route('admin.login');
    }
}
