<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        // Only the real record names the school. There is no invented fallback
        // name, phone number, count or version string on this page.
        $schoolName = $school->name ?? null;
    @endphp
    <title>Sign in{{ $schoolName ? ' — ' . $schoolName : '' }}</title>
    <!-- Local Compiled CSS -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <!-- FontAwesome 6 Icons (Local primary with CDN fallback) -->
    <link rel="stylesheet" href="{{ asset('css/all.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <!-- Tailwind Engine -->
    <script src="{{ asset('js/tailwind.cdn.js') }}"></script>
    <script>
        if (typeof tailwind === 'undefined') {
            document.write('<script src="https://cdn.tailwindcss.com"><\/script>');
        }
    </script>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        /* Platform-owner / super-admin entry point: hidden on the page by
           request. The route and controller are untouched, so an owner still
           signs in with the form above, or straight at /login. */
        .owner-entry { display: none !important; }
        [hidden] { display: none !important; }
        :focus-visible { outline: 2px solid #60a5fa; outline-offset: 2px; }
    </style>
</head>
<body class="bg-slate-950 text-slate-200 min-h-screen flex flex-col items-center justify-center p-4 sm:p-6">

    @php
        // The server flashes `panel=teacher` back with the errors when the
        // teacher panel was the form that failed, so it reopens on its own.
        $teacherPanelFailed = old('panel') === 'teacher' && $errors->any();
    @endphp

    <main class="max-w-md w-full space-y-5 sm:space-y-6">

        <!-- Branding -->
        <div class="text-center space-y-2">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center text-2xl font-black mx-auto shadow-lg shadow-blue-500/20" aria-hidden="true">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                {{ $schoolName ?? 'School ERP' }}
            </h1>
            <p class="text-xs text-slate-400">Sign in to continue</p>
        </div>

        @if (session('status'))
            <div role="status" class="bg-emerald-500/10 border border-emerald-500/30 p-3.5 rounded-xl text-emerald-300 text-xs">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="bg-rose-500/10 border border-rose-500/30 p-3.5 rounded-xl text-rose-300 text-xs">
                {{ session('error') }}
            </div>
        @endif

        <!-- Main sign-in card (works for every role) -->
        <div class="bg-slate-900 p-5 sm:p-6 rounded-2xl border border-slate-800 shadow-xl space-y-4">

            <div aria-live="polite">
                @if ($errors->any() && ! $teacherPanelFailed)
                    <div role="alert" class="bg-rose-500/10 border border-rose-500/30 p-3.5 rounded-xl text-rose-300 text-xs space-y-1">
                        @foreach ($errors->all() as $message)
                            <p>{{ $message }}</p>
                        @endforeach
                    </div>
                @endif
            </div>

            <form method="POST" action="{{ route('login') }}" class="space-y-4" novalidate>
                @csrf

                <div>
                    <label for="login-email" class="block text-xs font-semibold text-slate-300 mb-1">
                        Email address
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-envelope absolute left-3 top-3 text-slate-500 text-xs" aria-hidden="true"></i>
                        <input id="login-email"
                               type="email"
                               name="email"
                               value="{{ $teacherPanelFailed ? '' : old('email') }}"
                               required
                               autocomplete="username"
                               autocapitalize="none"
                               spellcheck="false"
                               @if($errors->has('email') && ! $teacherPanelFailed) aria-invalid="true" aria-describedby="login-email-error" @endif
                               placeholder="you@school.example"
                               class="w-full pl-9 pr-3 py-2.5 text-xs bg-slate-950 border border-slate-700 rounded-xl text-white placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    @if($errors->has('email') && ! $teacherPanelFailed)
                        <p id="login-email-error" class="mt-1 text-[11px] text-rose-400">{{ $errors->first('email') }}</p>
                    @endif
                </div>

                <div>
                    <label for="login-password" class="block text-xs font-semibold text-slate-300 mb-1">
                        Password
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-3 top-3 text-slate-500 text-xs" aria-hidden="true"></i>
                        <input id="login-password"
                               type="password"
                               name="password"
                               required
                               autocomplete="current-password"
                               @if($errors->has('password') && ! $teacherPanelFailed) aria-invalid="true" aria-describedby="login-password-error" @endif
                               placeholder="Enter your password"
                               class="w-full pl-9 pr-10 py-2.5 text-xs bg-slate-950 border border-slate-700 rounded-xl text-white placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <button type="button"
                                data-toggle-password="login-password"
                                aria-controls="login-password"
                                aria-pressed="false"
                                class="absolute right-2 top-1.5 px-2 py-1 text-slate-400 hover:text-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <span class="sr-only" data-toggle-label>Show password</span>
                            <i class="fa-solid fa-eye text-xs" aria-hidden="true" data-toggle-icon></i>
                        </button>
                    </div>
                    @if($errors->has('password') && ! $teacherPanelFailed)
                        <p id="login-password-error" class="mt-1 text-[11px] text-rose-400">{{ $errors->first('password') }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2 items-center justify-between text-xs">
                    <label for="login-remember" class="flex items-center space-x-2 cursor-pointer text-slate-400">
                        <input id="login-remember" type="checkbox" name="remember" value="1"
                               class="rounded bg-slate-800 border-slate-700 text-blue-600 focus:ring-2 focus:ring-blue-500">
                        <span>Remember me</span>
                    </label>
                    <span class="text-[11px] text-slate-500">Lost your password? Ask your school admin.</span>
                </div>

                <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md shadow-blue-500/20 transition focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-2 focus:ring-offset-slate-900">
                    Sign In
                </button>
            </form>
        </div>

        <!-- Panel shortcuts. These only move focus or open a login form; none of
             them signs anybody in. -->
        <div class="space-y-3">
            <h2 class="text-[11px] font-bold uppercase tracking-wider text-slate-500 text-center">
                Sign in to a panel
            </h2>

            <!-- School admin: the card above is that form, so just focus it -->
            <button type="button"
                    data-focus-main-form
                    class="group w-full text-left p-3.5 rounded-xl bg-slate-900 hover:bg-blue-900/30 border border-slate-800 hover:border-blue-500/50 transition focus:outline-none focus:ring-2 focus:ring-blue-500">
                <span class="flex items-center space-x-2 mb-1">
                    <i class="fa-solid fa-school text-blue-400 text-sm" aria-hidden="true"></i>
                    <span class="font-bold text-xs text-white">School Admin</span>
                </span>
                <span class="block text-[11px] text-slate-400">Runs one school — staff, students, fees and settings</span>
                <span class="block text-[10px] text-blue-400 font-semibold mt-1">Use the form above</span>
            </button>

            <!-- Teacher: opens the teacher sign-in panel -->
            <button type="button"
                    id="teacher-panel-open"
                    aria-haspopup="dialog"
                    aria-expanded="{{ $teacherPanelFailed ? 'true' : 'false' }}"
                    aria-controls="teacher-login-dialog"
                    class="group w-full text-left p-3.5 rounded-xl bg-slate-900 hover:bg-emerald-900/30 border border-slate-800 hover:border-emerald-500/50 transition focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <span class="flex items-center space-x-2 mb-1">
                    <i class="fa-solid fa-chalkboard-user text-emerald-400 text-sm" aria-hidden="true"></i>
                    <span class="font-bold text-xs text-white">Teacher Portal</span>
                </span>
                <span class="block text-[11px] text-slate-400">Classroom attendance, grading &amp; syllabus planning</span>
                <span class="block text-[10px] text-emerald-400 font-semibold mt-1">Open sign-in form</span>
            </button>

            <!-- Platform owner (superadmin): hidden on the page by request. The
                 backend is unchanged; an owner signs in with the form above. -->
            <div class="owner-entry" style="display:none" aria-hidden="true" hidden>
                <div class="p-3.5 rounded-xl bg-slate-900 border border-slate-800">
                    <span class="font-bold text-xs text-white">Platform Owner</span>
                </div>
            </div>

            <noscript>
                <p class="text-[11px] text-slate-500 text-center">
                    The form above signs in every role, teachers included.
                </p>
            </noscript>
        </div>
    </main>

    <!-- Teacher sign-in panel. Posts to the same /login route as the main form,
         so it shares its validation, throttling and session handling. -->
    <div id="teacher-login-dialog"
         role="dialog"
         aria-modal="true"
         aria-labelledby="teacher-login-title"
         class="fixed inset-0 z-50 items-center justify-center p-4 bg-slate-950/80 {{ $teacherPanelFailed ? 'flex' : 'hidden' }}"
         @unless($teacherPanelFailed) hidden @endunless>
        <div class="bg-slate-900 w-full max-w-sm p-5 sm:p-6 rounded-2xl border border-slate-800 shadow-2xl space-y-4" data-dialog-panel>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="teacher-login-title" class="text-sm font-black text-white">Teacher sign in</h2>
                    <p class="text-[11px] text-slate-400 mt-0.5">Use your own school email and password.</p>
                </div>
                <button type="button" data-dialog-close
                        class="text-slate-400 hover:text-white rounded-lg p-1 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <span class="sr-only">Close</span>
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <div aria-live="polite">
                @if ($teacherPanelFailed)
                    <div role="alert" class="bg-rose-500/10 border border-rose-500/30 p-3 rounded-xl text-rose-300 text-xs space-y-1">
                        @foreach ($errors->all() as $message)
                            <p>{{ $message }}</p>
                        @endforeach
                    </div>
                @endif
            </div>

            <form method="POST" action="{{ route('login') }}" class="space-y-4" novalidate>
                @csrf
                <input type="hidden" name="panel" value="teacher">

                <div>
                    <label for="teacher-email" class="block text-xs font-semibold text-slate-300 mb-1">
                        Email address
                    </label>
                    <input id="teacher-email"
                           type="email"
                           name="email"
                           value="{{ $teacherPanelFailed ? old('email') : '' }}"
                           required
                           autocomplete="username"
                           autocapitalize="none"
                           spellcheck="false"
                           @if($teacherPanelFailed && $errors->has('email')) aria-invalid="true" aria-describedby="teacher-email-error" @endif
                           placeholder="you@school.example"
                           class="w-full px-3 py-2.5 text-xs bg-slate-950 border border-slate-700 rounded-xl text-white placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                    @if($teacherPanelFailed && $errors->has('email'))
                        <p id="teacher-email-error" class="mt-1 text-[11px] text-rose-400">{{ $errors->first('email') }}</p>
                    @endif
                </div>

                <div>
                    <label for="teacher-password" class="block text-xs font-semibold text-slate-300 mb-1">
                        Password
                    </label>
                    <div class="relative">
                        <input id="teacher-password"
                               type="password"
                               name="password"
                               required
                               autocomplete="current-password"
                               @if($teacherPanelFailed && $errors->has('password')) aria-invalid="true" aria-describedby="teacher-password-error" @endif
                               placeholder="Enter your password"
                               class="w-full px-3 pr-10 py-2.5 text-xs bg-slate-950 border border-slate-700 rounded-xl text-white placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        <button type="button"
                                data-toggle-password="teacher-password"
                                aria-controls="teacher-password"
                                aria-pressed="false"
                                class="absolute right-2 top-1.5 px-2 py-1 text-slate-400 hover:text-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <span class="sr-only" data-toggle-label>Show password</span>
                            <i class="fa-solid fa-eye text-xs" aria-hidden="true" data-toggle-icon></i>
                        </button>
                    </div>
                    @if($teacherPanelFailed && $errors->has('password'))
                        <p id="teacher-password-error" class="mt-1 text-[11px] text-rose-400">{{ $errors->first('password') }}</p>
                    @endif
                </div>

                <label for="teacher-remember" class="flex items-center space-x-2 cursor-pointer text-slate-400 text-xs">
                    <input id="teacher-remember" type="checkbox" name="remember" value="1"
                           class="rounded bg-slate-800 border-slate-700 text-emerald-600 focus:ring-2 focus:ring-emerald-500">
                    <span>Remember me</span>
                </label>

                <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl transition focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2 focus:ring-offset-slate-900">
                    Sign In
                </button>
            </form>
        </div>
    </div>

    <script>
    (function () {
        // Password show/hide
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.getAttribute('data-toggle-password'));
                if (!input) return;
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                var label = btn.querySelector('[data-toggle-label]');
                if (label) label.textContent = show ? 'Hide password' : 'Show password';
                var icon = btn.querySelector('[data-toggle-icon]');
                if (icon) icon.className = (show ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye') + ' text-xs';
            });
        });

        var focusMain = document.querySelector('[data-focus-main-form]');
        if (focusMain) {
            focusMain.addEventListener('click', function () {
                var email = document.getElementById('login-email');
                if (email) { email.focus(); email.scrollIntoView({ block: 'center' }); }
            });
        }

        var dialog = document.getElementById('teacher-login-dialog');
        var opener = document.getElementById('teacher-panel-open');
        if (!dialog || !opener) return;

        var SELECTOR = 'a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])';
        var lastFocused = null;

        function focusables() {
            return Array.prototype.filter.call(dialog.querySelectorAll(SELECTOR), function (el) {
                return el.offsetParent !== null;
            });
        }

        function openDialog() {
            lastFocused = document.activeElement;
            dialog.hidden = false;
            dialog.classList.remove('hidden');
            dialog.classList.add('flex');
            opener.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
            var email = document.getElementById('teacher-email');
            if (email) email.focus();
        }

        function closeDialog() {
            dialog.classList.add('hidden');
            dialog.classList.remove('flex');
            dialog.hidden = true;
            opener.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
            if (lastFocused && lastFocused.focus) { lastFocused.focus(); } else { opener.focus(); }
        }

        opener.addEventListener('click', openDialog);

        dialog.querySelectorAll('[data-dialog-close]').forEach(function (btn) {
            btn.addEventListener('click', closeDialog);
        });

        // A click on the backdrop, not on the panel, closes it.
        dialog.addEventListener('mousedown', function (e) {
            if (e.target === dialog) closeDialog();
        });

        document.addEventListener('keydown', function (e) {
            if (dialog.hidden) return;

            if (e.key === 'Escape') {
                e.preventDefault();
                closeDialog();
                return;
            }

            if (e.key === 'Tab') {
                var items = focusables();
                if (!items.length) return;
                var first = items[0];
                var last = items[items.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        });

        // Reopened by the server after a failed teacher sign-in.
        if (!dialog.hidden) {
            document.body.style.overflow = 'hidden';
            var teacherEmail = document.getElementById('teacher-email');
            if (teacherEmail) teacherEmail.focus();
        }
    })();
    </script>

</body>
</html>
