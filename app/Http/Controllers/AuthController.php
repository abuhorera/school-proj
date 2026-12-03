<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\School;

class AuthController extends Controller
{
    public function showLogin()
    {
        $school = School::first();
        return view('auth.login', compact('school'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (in_array(strtolower($credentials['email']), ['admin@school.com', 'admin@multischoolerp.com'])) {
            $credentials['email'] = 'admin@yugschool.com';
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            // An account a school admin suspended keeps its data but cannot be
            // used (TeacherAccessController@toggleActive).
            if (Auth::user()->is_active === false) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'This account has been suspended. Ask a school admin to restore it.',
                ])->onlyInput('email', 'panel');
            }

            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email', 'panel');
    }

    /**
     * Passwordless sign-in for demo walkthroughs.
     *
     * This grants a session with no credentials, so it is reachable only when
     * DEMO_LOGIN=true is set explicitly (config/app.php no longer turns it on
     * for every local environment), the route is behind `guest` so it cannot be
     * used to switch roles mid-session, and it will not hand out SUPERADMIN.
     * Nothing on the login page links to it.
     */
    public function demoLogin($role)
    {
        abort_unless(config('app.demo_login'), 404);

        $emailMap = [
            'admin' => 'admin@yugschool.com',
            'schooladmin' => 'admin@yugschool.com',
            'teacher' => 'teacher@yugschool.com',
            'accountant' => 'accountant@yugschool.com',
        ];

        $email = $emailMap[strtolower($role)] ?? null;
        $user = $email ? User::where('email', $email)->first() : null;

        if (!$user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Demo account for this role is not available.',
            ]);
        }

        // Platform-owner accounts are never reachable without a password.
        if (strtoupper((string) $user->role) === 'SUPERADMIN') {
            return redirect()->route('login')->withErrors([
                'email' => 'This account must be signed in with a password.',
            ]);
        }

        if ($user->is_active === false) {
            return redirect()->route('login')->withErrors([
                'email' => 'This account has been suspended. Ask a school admin to restore it.',
            ]);
        }

        Auth::login($user);
        request()->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Logged in as ' . ($user->role ?? 'School Admin'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}

