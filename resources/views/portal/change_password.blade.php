@extends('layouts.app')

@section('title', 'Change Password — Student Portal')

@section('content')
<div class="max-w-lg mx-auto space-y-6 py-4">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 space-y-4">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center text-base">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div>
                <h1 class="text-base font-black text-slate-900">Change Your Password</h1>
                <p class="text-xs text-slate-500">
                    @if($user->must_change_password)
                        Please set a new personal password to activate your portal access.
                    @else
                        Keep your student portal account secure with a strong password.
                    @endif
                </p>
            </div>
        </div>

        @if(session('warning'))
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium">
                {{ session('warning') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <p>{{ $err }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('portal.password.update') }}" class="space-y-4 text-xs">
            @csrf

            <div>
                <label for="current_password" class="block font-bold text-slate-700 mb-1">Current Password</label>
                <input id="current_password" type="password" name="current_password" required
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-purple-500">
            </div>

            <div>
                <label for="password" class="block font-bold text-slate-700 mb-1">New Password (minimum 8 characters)</label>
                <input id="password" type="password" name="password" required minlength="8"
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-purple-500">
            </div>

            <div>
                <label for="password_confirmation" class="block font-bold text-slate-700 mb-1">Confirm New Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-purple-500">
            </div>

            <div class="flex items-center justify-between pt-2">
                @unless($user->must_change_password)
                    <a href="{{ route('dashboard') }}" class="text-slate-500 hover:text-slate-800 font-semibold">Cancel</a>
                @else
                    <span class="text-[11px] text-slate-400">Required on first sign-in</span>
                @endunless
                <button type="submit" class="px-5 py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl transition">
                    Update Password
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
