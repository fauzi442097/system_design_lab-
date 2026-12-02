<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Display the dedicated login page without redirecting authenticated users
     * to avoid round-robin redirect loops in Phase 1.
     */
    public function showLogin(): View
    {
        return view('login', [
            'serverId' => config('app.server_id'),
            'sessionDriver' => config('session.driver'),
            'authenticatedOnThisServer' => Auth::check(),
            'userEmail' => Auth::user()?->email,
        ]);
    }

    /**
     * Authenticate the user using Laravel session auth.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
 
        if (! Auth::attempt($credentials)) {
            return back()
                ->withErrors(['email' => 'Invalid credentials provided.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    /**
     * Log the user out and invalidate the current session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
