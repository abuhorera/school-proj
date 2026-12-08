<?php

namespace App\Http\Controllers;

use App\Models\Guardian;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        $school = School::first();
        return view('auth.login', compact('school'));
    }

    public function login(Request $request)
    {
        if ($request->input('panel') === 'parent') {
            return $this->loginParentPanel($request);
        }

        if ($request->input('panel') === 'student' || ($request->filled('login') && !$request->filled('email'))) {
            return $this->loginStudentPanel($request);
        }

        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (in_array(strtolower($credentials['email']), ['admin@school.com', 'admin@multischoolerp.com'])) {
            $credentials['email'] = 'admin@yugschool.com';
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();

            // An account a school admin suspended keeps its data but cannot be
            // used (TeacherAccessController@toggleActive).
            if ($user->is_active === false) {
                return $this->rejectActiveSession($request, 'email', 'This account has been suspended. Ask a school admin to restore it.', ['email', 'panel']);
            }

            if ($inactiveMessage = $this->inactivePortalStudentMessage($user)) {
                return $this->rejectActiveSession($request, 'email', $inactiveMessage, ['email', 'panel']);
            }

            $request->session()->regenerate();

            if ($user->isPortalUser() && $user->must_change_password) {
                return redirect()->route('portal.password.edit');
            }

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email', 'panel');
    }

    /**
     * Authenticates a Parent / Guardian signing in from the dedicated Parent Login panel
     * using registered Email, Phone Number, or linked child's Admission Number.
     */
    private function loginParentPanel(Request $request)
    {
        $validated = $request->validate([
            'login' => 'required|string|max:255',
            'password' => 'required|string',
        ]);

        $identifier = trim($validated['login']);
        $candidates = $this->resolveParentCandidatesFromIdentifier($identifier);
        $user = null;
        foreach ($candidates as $candidate) {
            if (Hash::check($validated['password'], $candidate->password)) {
                $user = $candidate;
                break;
            }
        }
        if (!$user && $candidates->isNotEmpty()) {
            $user = $candidates->first();
        }

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return back()->withErrors([
                'login' => 'Invalid Parent Email, Mobile Number, Admission No. or password.',
            ])->onlyInput('login', 'panel');
        }

        if ($user->is_active === false) {
            return back()->withErrors([
                'login' => 'This parent account has been suspended. Ask a school admin to restore it.',
            ])->onlyInput('login', 'panel');
        }

        if (!$user->isParent()) {
            return back()->withErrors([
                'login' => 'This panel is for Parent / Guardian accounts. Students or staff should use their respective panels.',
            ])->onlyInput('login', 'panel');
        }

        if ($inactiveMessage = $this->inactiveParentChildrenMessage($user)) {
            return back()->withErrors([
                'login' => $inactiveMessage,
            ])->onlyInput('login', 'panel');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($user->must_change_password) {
            return redirect()->route('portal.password.edit');
        }

        return redirect()->intended(route('dashboard'));
    }

    private function resolveParentFromIdentifier(string $identifier): ?User
    {
        return $this->resolveParentCandidatesFromIdentifier($identifier)->first();
    }

    /**
     * Resolves all matching User candidates for a parent identifier (email, admission no, or mobile)
     * so shared family/emergency phone numbers don't lock out another matching parent account.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function resolveParentCandidatesFromIdentifier(string $identifier)
    {
        $needle = strtolower($identifier);
        $results = collect();

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $direct = User::whereRaw('LOWER(email) = ?', [$needle])->first();
            if ($direct) {
                return collect([$direct]);
            }

            $guardian = Guardian::whereRaw('LOWER(parent_email) = ?', [$needle])
                ->whereNotNull('parent_account_id')
                ->first();
            if ($guardian?->parent_account_id && ($u = User::find($guardian->parent_account_id))) {
                return collect([$u]);
            }

            return collect();
        }

        // Match by Admission Number -> linked parent account
        $student = Student::with('guardian')->whereRaw('LOWER(admission_no) = ?', [$needle])->first();
        if ($student?->guardian) {
            if ($student->guardian->parent_account_id && ($u = User::find($student->guardian->parent_account_id))) {
                return collect([$u]);
            }
            if ($student->guardian->parent_email) {
                $u = User::where('school_id', $student->school_id ?? 1)
                    ->whereRaw('LOWER(email) = ?', [strtolower(trim($student->guardian->parent_email))])
                    ->first();
                if ($u) {
                    return collect([$u]);
                }
            }
        }

        // Match by registered parent mobile number (father_phone / mother_phone / emergency_contact_phone)
        $digits = preg_replace('/\D+/', '', $identifier);
        if (strlen($digits) >= 7) {
            $tail = strlen($digits) > 10 ? substr($digits, -10) : $digits;
            $guardians = Guardian::where(function ($q) use ($identifier, $tail) {
                $q->where('father_phone', $identifier)
                    ->orWhere('mother_phone', $identifier)
                    ->orWhere('emergency_contact_phone', $identifier)
                    ->orWhere('father_phone', 'like', '%' . $tail)
                    ->orWhere('mother_phone', 'like', '%' . $tail)
                    ->orWhere('emergency_contact_phone', 'like', '%' . $tail);
            })->get();

            foreach ($guardians as $g) {
                $matched = collect([$g->father_phone, $g->mother_phone, $g->emergency_contact_phone])
                    ->filter()
                    ->contains(function ($phone) use ($digits, $tail) {
                        $pDigits = preg_replace('/\D+/', '', (string) $phone);
                        return $pDigits === $digits || (strlen($pDigits) >= 10 && substr($pDigits, -10) === $tail);
                    });

                if (!$matched) {
                    continue;
                }

                if ($g->parent_account_id && ($u = User::find($g->parent_account_id)) && $u->isParent()) {
                    $results->push($u);
                } elseif ($g->parent_email) {
                    $u = User::whereRaw('LOWER(email) = ?', [strtolower(trim($g->parent_email))])->first();
                    if ($u && $u->isParent()) {
                        $results->push($u);
                    }
                }
            }
        }

        return $results->unique('id')->values();
    }

    private function inactiveParentChildrenMessage(User $user): ?string
    {
        $children = $user->linkedStudents();
        if ($children->isEmpty()) {
            return null;
        }

        $hasActive = $children->contains(function ($st) {
            return !$st->isAnonymized() && (!$st->status || strtolower($st->status) === 'active');
        });

        if (!$hasActive) {
            return 'No active student profiles are linked to this parent account. Please contact the school office.';
        }

        return null;
    }

    /**
     * Authenticates a Student or Parent signing in from the Student Portal panel
     * using either their Admission Number or registered email address.
     */
    private function loginStudentPanel(Request $request)
    {
        $validated = $request->validate([
            'login' => 'required|string|max:255',
            'password' => 'required|string',
        ]);

        $identifier = trim($validated['login']);
        $user = $this->resolveUserFromIdentifier($identifier) ?? $this->resolveParentFromIdentifier($identifier);

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return back()->withErrors([
                'login' => 'Invalid Admission Number / Email or password.',
            ])->onlyInput('login', 'panel');
        }

        if ($user->is_active === false) {
            return back()->withErrors([
                'login' => 'This account has been suspended. Ask a school admin to restore it.',
            ])->onlyInput('login', 'panel');
        }

        if (!$user->isPortalUser()) {
            return back()->withErrors([
                'login' => 'Please use the School Admin or Teacher panel for staff accounts.',
            ])->onlyInput('login', 'panel');
        }

        if ($inactiveMessage = $this->inactivePortalStudentMessage($user)) {
            return back()->withErrors([
                'login' => $inactiveMessage,
            ])->onlyInput('login', 'panel');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($user->must_change_password) {
            return redirect()->route('portal.password.edit');
        }

        return redirect()->intended(route('dashboard'));
    }

    private function resolveUserFromIdentifier(string $identifier): ?User
    {
        $needle = strtolower($identifier);

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return User::whereRaw('LOWER(email) = ?', [$needle])->first();
        }

        $student = Student::whereRaw('LOWER(admission_no) = ?', [$needle])->first();
        if (!$student) {
            return null;
        }

        if ($student->user_id) {
            $linked = User::find($student->user_id);
            if ($linked) {
                return $linked;
            }
        }

        if ($student->student_email) {
            return User::where('school_id', $student->school_id ?? 1)
                ->whereRaw('LOWER(email) = ?', [strtolower(trim($student->student_email))])
                ->first();
        }

        return $this->resolveParentFromIdentifier($identifier);
    }

    private function inactivePortalStudentMessage(User $user): ?string
    {
        if (!$user->isStudent()) {
            return null;
        }

        $student = $user->studentProfile();
        if ($student && ($student->isAnonymized() || ($student->status && strtolower($student->status) !== 'active'))) {
            return 'This student profile is inactive or withdrawn. Please contact the school office.';
        }

        return null;
    }

    private function rejectActiveSession(Request $request, string $field, string $message, array $onlyInputs)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return back()->withErrors([$field => $message])->onlyInput(...$onlyInputs);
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

    public function showForgotPassword()
    {
        $school = School::first();
        return view('auth.forgot_password', compact('school'));
    }

    /**
     * Generates a password-reset token for either a registered Email or a Student
     * Admission Number. Never leaks account existence on the response.
     */
    public function sendResetLink(Request $request)
    {
        $validated = $request->validate([
            'login' => 'required|string|max:255',
        ]);

        $identifier = trim($validated['login']);
        $user = $this->resolveUserFromIdentifier($identifier) ?? $this->resolveParentFromIdentifier($identifier);

        if ($user && $user->email && $user->is_active !== false) {
            $token = Str::random(64);
            DB::table('password_resets')->where('email', $user->email)->delete();
            DB::table('password_resets')->insert([
                'email' => $user->email,
                'token' => Hash::make($token),
                'created_at' => now(),
            ]);

            $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);
            try {
                Mail::raw(
                    "Hello {$user->name},\n\nUse this link to reset your School Portal password (valid for 60 minutes):\n{$resetUrl}\n\nIf you did not request this, please ignore this email.",
                    function ($msg) use ($user) {
                        $msg->to($user->email)->subject('Password Reset Request');
                    }
                );
            } catch (\Throwable) {
                // Mail driver may be unconfigured in local/offline installs; token stays stored safely.
            }
        }

        return back()->with('status', 'If an active account matches that Admission Number or Email, a password reset link has been sent to the registered email address.');
    }

    public function showResetPassword(Request $request, string $token)
    {
        $school = School::first();
        $email = (string) $request->query('email', '');

        return view('auth.reset_password', compact('school', 'token', 'email'));
    }

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $record = DB::table('password_resets')
            ->where('email', $validated['email'])
            ->first();

        $expired = !$record || !$record->created_at || now()->subMinutes(60)->gt($record->created_at);
        if ($expired || !Hash::check($validated['token'], $record->token)) {
            return back()->withErrors([
                'email' => 'This password reset link is invalid or has expired.',
            ])->onlyInput('email');
        }

        $user = User::whereRaw('LOWER(email) = ?', [strtolower(trim($validated['email']))])->first();
        if (!$user) {
            return back()->withErrors(['email' => 'No user account found for this email.']);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ]);

        DB::table('password_resets')->where('email', $validated['email'])->delete();

        return redirect()->route('login')->with('status', 'Your password has been reset. You can now sign in.');
    }
}
