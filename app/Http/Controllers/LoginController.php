<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View|RedirectResponse
    {
        return Auth::check() ? $this->home() : view('login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['username' => 'required|string|max:50', 'password' => 'required|string|max:200']);
        $username = strtolower(trim($data['username']));

        // Five wrong tries, then wait one minute.
        $key = 'login:'.$username.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['username' => 'Too many tries. Wait '.RateLimiter::availableIn($key).' seconds.']);
        }

        if (! Auth::attempt(['username' => $username, 'password' => $data['password'], 'active' => true])) {
            RateLimiter::hit($key);
            throw ValidationException::withMessages(['username' => 'Wrong username or password.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return $this->home();
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function home(): RedirectResponse
    {
        return redirect()->route(Auth::user()->role->homeRoute());
    }
}
