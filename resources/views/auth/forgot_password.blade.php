<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password{{ ($school->name ?? null) ? ' — ' . $school->name : '' }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/all.min.css') }}">
    <script src="{{ asset('js/tailwind.cdn.js') }}"></script>
</head>
<body class="bg-slate-950 text-slate-200 min-h-screen flex items-center justify-center p-4">
    <main class="max-w-md w-full space-y-5">
        <div class="text-center space-y-1">
            <h1 class="text-xl font-black text-white">Reset Your Password</h1>
            <p class="text-xs text-slate-400">Enter your registered Email, Parent Mobile Number, or Admission Number.</p>
        </div>

        @if (session('status'))
            <div role="status" class="bg-emerald-500/10 border border-emerald-500/30 p-3.5 rounded-xl text-emerald-300 text-xs">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="bg-rose-500/10 border border-rose-500/30 p-3.5 rounded-xl text-rose-300 text-xs space-y-1">
                @foreach ($errors->all() as $msg)
                    <p>{{ $msg }}</p>
                @endforeach
            </div>
        @endif

        <div class="bg-slate-900 p-6 rounded-2xl border border-slate-800 shadow-xl space-y-4">
            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="reset-login" class="block text-xs font-semibold text-slate-300 mb-1">Admission No. or Email</label>
                    <input id="reset-login" type="text" name="login" value="{{ old('login') }}" required
                           placeholder="ADM-2026-001 or you@school.example"
                           class="w-full px-3 py-2.5 text-xs bg-slate-950 border border-slate-700 rounded-xl text-white placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>
                <button type="submit" class="w-full py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs rounded-xl transition">
                    Send Reset Link
                </button>
            </form>
            <div class="text-center">
                <a href="{{ route('login') }}" class="text-xs text-slate-400 hover:text-white">Back to Sign In</a>
            </div>
        </div>
    </main>
</body>
</html>
