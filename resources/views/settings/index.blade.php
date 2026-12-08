@extends('layouts.app')

@section('title', 'System & AI Settings')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    <!-- Header -->
    <x-glass-banner
        theme="blue"
        eyebrow="Platform Configuration"
        title="System & AI Settings"
        subtitle="Manage encrypted AI API credentials, model selection, and daily token limits directly from the admin panel."
        icon="fa-solid fa-sliders"
    >
        <x-slot:actions>
            <a href="{{ route('management.index') }}" class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white/95 hover:bg-white border border-blue-200 text-slate-700 text-xs font-bold shadow-xs transition">
                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                <span>Management Hub</span>
            </a>
            <a href="{{ route('settings.updates') }}" class="inline-flex items-center space-x-1.5 px-5 py-2.5 rounded-full text-xs font-bold hover:brightness-110 transition whitespace-nowrap" style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 52%, #3b82f6 100%); color: #ffffff; box-shadow: 0 10px 22px -4px rgba(37, 99, 235, 0.5);">
                <i class="fa-solid fa-cloud-arrow-up text-xs"></i>
                <span>System Updates</span>
                <i class="fa-solid fa-chevron-right text-[10px] opacity-90"></i>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($ai['has_api_key'] && !$ai['enabled'])
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs font-semibold flex items-center justify-between gap-3">
            <div class="flex items-center space-x-2">
                <i class="fa-solid fa-triangle-exclamation text-amber-600 text-sm"></i>
                <span>Your API key is saved, but <strong>Enable Gemini AI</strong> is currently <strong>OFF</strong>. Turn it ON below and click <strong>Save AI Settings</strong> so the chatbot uses Gemini instead of basic keyword fallback.</span>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            <div class="font-bold flex items-center space-x-1.5">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Please fix the following errors:</span>
            </div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Status & Today's Usage Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">AI Status</span>
            @if($ai['enabled'] && $ai['has_api_key'])
                <span class="text-sm font-black text-emerald-600 mt-1 inline-flex items-center space-x-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Active</span>
                </span>
            @elseif($ai['enabled'] && !$ai['has_api_key'])
                <span class="text-sm font-black text-amber-600 mt-1 block">Key Missing</span>
            @else
                <span class="text-sm font-black text-slate-500 mt-1 block">Disabled (Fallback)</span>
            @endif
            <span class="text-[10px] text-slate-400 block mt-0.5">Source: {{ strtoupper($ai['source']) }}</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Active Model</span>
            <span class="text-sm font-black text-indigo-600 mt-1 block truncate" title="{{ $ai['model'] }}">{{ $ai['model'] }}</span>
            <span class="text-[10px] text-slate-400 block mt-0.5">Thinking budget: {{ $ai['thinking_budget'] }}</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">AI Requests Today</span>
            <span class="text-lg font-black text-slate-900 mt-1 block">{{ number_format($todayStats['requests_today']) }}</span>
            <span class="text-[10px] {{ $todayStats['errors_today'] > 0 ? 'text-rose-500' : 'text-slate-400' }} block mt-0.5">
                {{ $todayStats['errors_today'] }} failed today
            </span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Tokens Used Today</span>
            <span class="text-lg font-black text-cyan-600 mt-1 block">{{ number_format($todayStats['tokens_today']) }}</span>
            <span class="text-[10px] text-slate-400 block mt-0.5">
                User cap: {{ $ai['daily_user_token_limit'] === 0 ? 'Unlimited' : number_format($ai['daily_user_token_limit']) . '/day' }}
            </span>
        </div>
    </div>

    <!-- AI Settings Card -->
    @php
        $selectedModel = old('gemini_model', array_key_exists($ai['model'], $modelOptions) ? $ai['model'] : '__custom__');
        $customModelValue = old('gemini_custom_model', array_key_exists($ai['model'], $modelOptions) ? '' : $ai['model']);
    @endphp

    <form method="POST" action="{{ route('settings.ai.update') }}" id="aiSettingsForm" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        @csrf

        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-sm">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">AI Settings (Google Gemini)</h2>
                    <p class="text-[11px] text-slate-500">Powers Help Center AI Chatbot and Communicate Broadcast Draft / Translate.</p>
                </div>
            </div>
            <label class="inline-flex items-center space-x-2 cursor-pointer bg-white px-3 py-1.5 rounded-lg border border-slate-200">
                <input type="checkbox" name="gemini_enabled" value="1" {{ old('gemini_enabled', $ai['enabled']) ? 'checked' : '' }} class="rounded text-indigo-600 focus:ring-indigo-500 h-4 w-4">
                <span class="text-xs font-bold text-slate-700">Enable Gemini AI</span>
            </label>
        </div>

        <div class="p-6 space-y-5">
            <!-- API Key -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="gemini_api_key" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Gemini API Key
                    </label>
                    @if($ai['has_api_key'])
                        <span class="text-[11px] font-mono bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded">
                            Saved: {{ $ai['masked_api_key'] }}
                        </span>
                    @else
                        <span class="text-[11px] font-medium text-amber-600">No API key saved yet</span>
                    @endif
                </div>
                <div class="relative flex items-center">
                    <input
                        type="password"
                        name="gemini_api_key"
                        id="gemini_api_key"
                        autocomplete="new-password"
                        placeholder="{{ $ai['has_api_key'] ? 'Leave blank to keep existing saved API key, or paste new key to replace' : 'Paste your Google AI Studio Gemini API Key (AIza...)' }}"
                        class="w-full px-3.5 py-2.5 pr-20 text-xs font-mono border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                    >
                    <button type="button" onclick="toggleApiKeyVisibility()" class="absolute right-2.5 px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 rounded-lg">
                        <span id="toggleKeyLabel">Show</span>
                    </button>
                </div>
                <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                    <p class="text-[11px] text-slate-500">
                        Stored encrypted in the database (<code class="bg-slate-100 px-1 rounded">system_settings</code>) — never exposed in audit logs or HTML source.
                    </p>
                    @if($ai['has_api_key'])
                        <label class="inline-flex items-center space-x-1.5 text-[11px] text-rose-600 font-medium cursor-pointer">
                            <input type="checkbox" name="clear_api_key" value="1" class="rounded text-rose-600 focus:ring-rose-500 h-3.5 w-3.5">
                            <span>Clear saved API key</span>
                        </label>
                    @endif
                </div>
            </div>

            <!-- Model Selection -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="gemini_model" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                        Gemini Model <span class="text-rose-500">*</span>
                    </label>
                    <select name="gemini_model" id="gemini_model" onchange="toggleCustomModelField()" class="w-full px-3.5 py-2.5 text-xs border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:outline-none bg-white font-medium text-slate-800">
                        @foreach($modelOptions as $value => $label)
                            <option value="{{ $value }}" {{ $selectedModel === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                        <option value="__custom__" {{ $selectedModel === '__custom__' ? 'selected' : '' }}>Custom Model ID...</option>
                    </select>
                </div>

                <div id="customModelWrap" class="{{ $selectedModel === '__custom__' ? '' : 'hidden' }}">
                    <label for="gemini_custom_model" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                        Custom Model ID <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="gemini_custom_model" id="gemini_custom_model" value="{{ $customModelValue }}" placeholder="e.g. gemini-2.5-flash-lite" class="w-full px-3.5 py-2.5 text-xs font-mono border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>

                <div>
                    <label for="gemini_base_url" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                        API Base URL <span class="text-rose-500">*</span>
                    </label>
                    <input type="url" name="gemini_base_url" id="gemini_base_url" required value="{{ old('gemini_base_url', $ai['base_url']) }}" class="w-full px-3.5 py-2.5 text-xs font-mono border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    <span class="text-[10px] text-slate-400">Use base URL only: <code class="bg-slate-100 px-1 rounded">https://generativelanguage.googleapis.com/v1beta</code> (do not include <code>/models/...</code>).</span>
                </div>
            </div>

            <!-- Tuning & Quotas -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="gemini_thinking_budget" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                        Thinking Budget (Tokens)
                    </label>
                    <input type="number" min="0" max="24576" name="gemini_thinking_budget" id="gemini_thinking_budget" required value="{{ old('gemini_thinking_budget', $ai['thinking_budget']) }}" class="w-full px-3.5 py-2.5 text-xs border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    <span class="text-[10px] text-slate-400">0 = instant low-latency replies</span>
                </div>

                <div>
                    <label for="gemini_timeout" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                        Request Timeout (Seconds)
                    </label>
                    <input type="number" min="3" max="120" name="gemini_timeout" id="gemini_timeout" required value="{{ old('gemini_timeout', $ai['timeout']) }}" class="w-full px-3.5 py-2.5 text-xs border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    <span class="text-[10px] text-slate-400">Recommended: 15–30 seconds</span>
                </div>

                <div>
                    <label for="gemini_daily_user_token_limit" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                        Daily User Token Limit
                    </label>
                    <input type="number" min="0" max="5000000" name="gemini_daily_user_token_limit" id="gemini_daily_user_token_limit" required value="{{ old('gemini_daily_user_token_limit', $ai['daily_user_token_limit']) }}" class="w-full px-3.5 py-2.5 text-xs border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    <span class="text-[10px] text-slate-400">0 = unlimited per user</span>
                </div>
            </div>

            <!-- Test Result Banner -->
            <div id="aiTestResult" class="hidden p-3 rounded-xl text-xs font-semibold"></div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <button type="button" id="btnTestAi" onclick="testGeminiConnection()" class="px-4 py-2 text-xs font-semibold bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-xl transition">
                <i class="fa-solid fa-plug-circle-check mr-1.5 text-indigo-600"></i> Test Connection
            </button>
            <button type="submit" class="px-6 py-2.5 text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-sm transition cursor-pointer">
                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Save AI Settings
            </button>
        </div>
    </form>

    <!-- Student & Parent Portal Module Visibility Settings -->
    <form method="POST" action="{{ route('settings.portal-modules.update') }}" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        @csrf
        <div class="p-5 border-b border-slate-100 bg-slate-50/60">
            <h2 class="text-sm font-black text-slate-800">Student &amp; Parent Portal Modules</h2>
            <p class="text-[11px] text-slate-500">Choose which tabs and features are enabled for students and parents.</p>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-xs">
            @foreach($portalModules ?? [] as $modKey => $enabled)
                <label class="flex items-center justify-between p-3 rounded-xl border border-slate-200 hover:border-purple-300 cursor-pointer">
                    <span class="font-bold text-slate-700 capitalize">{{ str_replace('_', ' ', $modKey) }}</span>
                    <input type="checkbox" name="modules[{{ $modKey }}]" value="1" {{ $enabled ? 'checked' : '' }} class="rounded text-purple-600 focus:ring-purple-500">
                </label>
            @endforeach
        </div>
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex justify-end">
            <button type="submit" class="px-5 py-2 text-xs font-bold bg-purple-600 hover:bg-purple-700 text-white rounded-xl transition">
                Save Portal Module Settings
            </button>
        </div>
    </form>
</div>

<script>
function toggleApiKeyVisibility() {
    const input = document.getElementById('gemini_api_key');
    const label = document.getElementById('toggleKeyLabel');
    if (input.type === 'password') {
        input.type = 'text';
        label.textContent = 'Hide';
    } else {
        input.type = 'password';
        label.textContent = 'Show';
    }
}

function toggleCustomModelField() {
    const sel = document.getElementById('gemini_model').value;
    const wrap = document.getElementById('customModelWrap');
    if (sel === '__custom__') {
        wrap.classList.remove('hidden');
    } else {
        wrap.classList.add('hidden');
    }
}

async function testGeminiConnection() {
    const btn = document.getElementById('btnTestAi');
    const box = document.getElementById('aiTestResult');
    btn.disabled = true;
    box.className = 'p-3 rounded-xl text-xs font-semibold bg-indigo-50 border border-indigo-200 text-indigo-800';
    box.textContent = 'Testing Gemini API connection...';
    box.classList.remove('hidden');

    try {
        const res = await fetch("{{ route('settings.ai.test') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                gemini_api_key: document.getElementById('gemini_api_key').value,
                gemini_model: document.getElementById('gemini_model').value,
                gemini_custom_model: document.getElementById('gemini_custom_model').value,
                gemini_base_url: document.getElementById('gemini_base_url').value,
                gemini_timeout: document.getElementById('gemini_timeout').value
            })
        });

        const data = await res.json();
        if (res.ok && data.success) {
            box.className = 'p-3 rounded-xl text-xs font-semibold bg-emerald-50 border border-emerald-200 text-emerald-800';
            box.textContent = data.message;
        } else {
            box.className = 'p-3 rounded-xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-800';
            box.textContent = data.message || 'Connection test failed.';
        }
    } catch (e) {
        box.className = 'p-3 rounded-xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-800';
        box.textContent = 'Network error while testing connection.';
    } finally {
        btn.disabled = false;
    }
}
</script>
@endsection
