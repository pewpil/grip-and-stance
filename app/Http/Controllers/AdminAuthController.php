<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Simulated admin authentication for the assessment demo.
 *
 * Credentials live in configuration and the authenticated state is a session
 * flag. There is no user provider, database table or real access control, so
 * this flow must never be used as production authentication.
 */
class AdminAuthController extends Controller
{
    /**
     * Show the demo login form, or skip it for an authenticated demo session.
     */
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->get(config('admin.session_key'))) {
            return redirect()->route('admin.index');
        }

        return view('admin.login', [
            'demoEmail' => config('admin.demo_email'),
            'demoPassword' => config('admin.demo_password'),
        ]);
    }

    /**
     * Authenticate the fixed demo account against the configured credentials.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $emailMatches = Str::lower($credentials['email']) === Str::lower((string) config('admin.demo_email'));
        $passwordMatches = hash_equals(
            Str::lower((string) config('admin.demo_password')),
            Str::lower($credentials['password']),
        );

        if (! $emailMatches || ! $passwordMatches) {
            return redirect()
                ->route('admin.login')
                ->withErrors(['email' => 'These credentials do not match our demo account.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->session()->put(config('admin.session_key'), true);
        $request->session()->put('admin_email', config('admin.demo_email'));

        return redirect()->intended(route('admin.index'));
    }

    /**
     * End the simulated admin session.
     *
     * Only the admin flags are removed; the customer cart and seeding marker
     * stay in the session. The session ID and CSRF token are rotated so the
     * previous admin session identifier cannot be reused.
     */
    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget([config('admin.session_key'), 'admin_email']);
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
