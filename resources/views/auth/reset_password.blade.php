<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password{{ ($school->name ?? null) ? ' — ' . $school->name : '' }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/all.min.css') }}">
    <script src="{{ asset('js/tailwind.cdn.js') }}"></script>
</head>
<body class="bg-slate-950 text-slate-200 min-h-screen flex items-center justify-center p-4">
    <main class="max-w-md w-full space-y-5">
        <div class="text-center space-y-1">
            <h1 class="text-xl font-black text-white">Choose a New Password</h1>
            <p class="text-xs text-slate-400">Minimum 8 characters required.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="bg-rose-500/10 border border-rose-500/30 p-3.5 rounded-xl text-rose-300 text-xs space-y-1">
                @foreach ($errors->all() as $msg)
                    <p>{{ $msg }}</p>
                @endforeach
            </div>
        @endif

        <div class="bg-slate-900 p-6 rounded-2xl border border-slate-800 shadow-xl space-y-4">
            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="reset-email" class="block text-xs font-semibold text-slate-300 mb-1">Registered Email</label>
                    <input id="reset-email" type="email" name="email" value="{{ old('email', $email) }}" required
                           class="w-full px-3 py-2.5 text-xs bg-slate-950 border border-slate-700 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>

                <div>
                    <label for="reset-password" class="block text-xs font-semibold text-slate-300 mb-1">New Password</label>
                    <input id="reset-password" type="password" name="password" required minlength="8"
                           class="w-full px-3 py-2.5 text-xs bg-slate-950 border border-slate-700 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>

                <div>
                    <label for="reset-password-confirmation" class="block text-xs font-semibold text-slate-300 mb-1">Confirm Password</label>
                    <input id="reset-password-confirmation" type="password" name="password_confirmation" required minlength="8"
                           class="w-full px-3 py-2.5 text-xs bg-slate-950 border border-slate-700 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>

                <button type="submit" class="w-full py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs rounded-xl transition">
                    Reset Password
                </button>
            </form>
        </div>
    </main>
</body>
</html>
