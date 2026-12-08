@php
    $floatingAiConfig = app(\App\Services\Ai\AiSettingsStore::class)->effectiveConfig();
    $floatingAiEnabled = $floatingAiConfig['enabled'] && $floatingAiConfig['has_api_key'];
    $floatingAiHasKey = $floatingAiConfig['has_api_key'];
    $floatingAiModel = $floatingAiEnabled ? $floatingAiConfig['model'] : 'DB Assistant (AI Off)';
    $floatingUser = auth()->user();
    $floatingInitials = strtoupper(mb_substr(trim((string) ($floatingUser->name ?? 'A')), 0, 1));
@endphp

@include('components.ai_markdown_renderer')

<style>
    @keyframes erpAiPulse {
        0%, 100% { box-shadow: 0 12px 28px -6px rgba(37, 99, 235, 0.55), 0 0 0 0 rgba(56, 189, 248, 0.45); }
        50% { box-shadow: 0 14px 32px -6px rgba(79, 70, 229, 0.7), 0 0 0 9px rgba(56, 189, 248, 0); }
    }
    @keyframes erpAiSlideIn {
        from { opacity: 0; transform: translateY(14px) scale(0.97); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    @keyframes erpAiDot {
        0%, 80%, 100% { transform: scale(0.45); opacity: 0.4; }
        40% { transform: scale(1); opacity: 1; }
    }

    #erp-floating-ai-btn {
        animation: erpAiPulse 3.2s infinite;
    }

    #erp-floating-ai-popup {
        --fai-bg: #f4f7fe;
        --fai-surface: #ffffff;
        --fai-surface-soft: #f8faff;
        --fai-border: #dbe4f3;
        --fai-text: #0f172a;
        --fai-muted: #475569;
        --fai-ai-bubble: #ffffff;
        --fai-ai-border: #e2e8f0;
        --fai-user-bg: linear-gradient(135deg, #dcebff 0%, #e4ecff 100%);
        --fai-user-border: #bfdbfe;
        --fai-hero-bg: linear-gradient(135deg, #ddeaff 0%, #f1f6ff 55%, #e5eaff 100%);
        --fai-hero-border: #cbdcf8;
        --fai-code-bg: #e0e7ff;
        --fai-code-text: #312e81;
        --fai-warn-bg: #fffbeb;
        --fai-warn-border: #f59e0b;
        --fai-warn-text: #78350f;
        --fai-pill-bg: #ffffff;
        --fai-pill-border: #cbd5e1;
        background: var(--fai-surface);
        border: 1px solid var(--fai-border);
        box-shadow: 0 24px 60px -15px rgba(30, 58, 138, 0.28);
        animation: erpAiSlideIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }

    #erp-floating-ai-popup.fai-dark {
        --fai-bg: #0b1120;
        --fai-surface: #0f172a;
        --fai-surface-soft: #1e293b;
        --fai-border: #334155;
        --fai-text: #f8fafc;
        --fai-muted: #cbd5e1;
        --fai-ai-bubble: #1e293b;
        --fai-ai-border: #334155;
        --fai-user-bg: linear-gradient(135deg, #1d4ed8 0%, #312e81 100%);
        --fai-user-border: #3b82f6;
        --fai-hero-bg: linear-gradient(135deg, #172554 0%, #1e293b 55%, #312e81 100%);
        --fai-hero-border: #334155;
        --fai-code-bg: rgba(99, 102, 241, 0.25);
        --fai-code-text: #e0e7ff;
        --fai-warn-bg: rgba(245, 158, 11, 0.16);
        --fai-warn-border: rgba(251, 191, 36, 0.45);
        --fai-warn-text: #fde68a;
        --fai-pill-bg: #1e293b;
        --fai-pill-border: #475569;
    }

    #erp-floating-ai-popup.fai-expanded {
        width: 540px !important;
        height: 660px !important;
    }

    .fai-scroll::-webkit-scrollbar { width: 5px; }
    .fai-scroll::-webkit-scrollbar-track { background: transparent; }
    .fai-scroll::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.45); border-radius: 9999px; }

    .fai-surface { background: var(--fai-surface); color: var(--fai-text); }
    .fai-bg { background: var(--fai-bg); }
    .fai-border { border-color: var(--fai-border); }
    .fai-text { color: var(--fai-text); }
    .fai-muted { color: var(--fai-muted); }

    .fai-hero-card {
        background: var(--fai-hero-bg);
        border: 1px solid var(--fai-hero-border);
        box-shadow: 0 8px 24px -8px rgba(37, 99, 235, 0.14);
    }

    .fai-ai-bubble {
        background: var(--fai-ai-bubble);
        border: 1px solid var(--fai-ai-border);
        color: var(--fai-text);
        box-shadow: 0 6px 20px -6px rgba(15, 23, 42, 0.08);
    }

    .fai-user-bubble {
        background: var(--fai-user-bg);
        border: 1px solid var(--fai-user-border);
        color: #0f172a;
        font-weight: 500;
        box-shadow: 0 4px 12px -4px rgba(37, 99, 235, 0.16);
    }
    #erp-floating-ai-popup.fai-dark .fai-user-bubble {
        color: #f8fafc;
    }

    .fai-ai-bubble code {
        background: var(--fai-code-bg);
        color: var(--fai-code-text);
        padding: 1px 5px;
        border-radius: 5px;
        font-size: 11px;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    }

    .fai-input-shell {
        background: var(--fai-surface);
        border: 1.5px solid var(--fai-border);
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.07);
    }
    .fai-input-shell:focus-within {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.16);
    }
    #erp-floating-ai-input {
        color: var(--fai-text);
    }
    #erp-floating-ai-input::placeholder {
        color: var(--fai-muted);
        opacity: 0.85;
    }

    .fai-warn-banner {
        background: var(--fai-warn-bg);
        border: 1px solid var(--fai-warn-border);
        color: var(--fai-warn-text);
    }

    .fai-toolbar-pill {
        background: var(--fai-pill-bg);
        border: 1px solid var(--fai-pill-border);
        color: var(--fai-text);
        transition: all 0.15s ease;
        cursor: pointer;
    }
    .fai-toolbar-pill:hover {
        border-color: #3b82f6;
        background: #eff6ff;
        color: #1d4ed8;
    }
    #erp-floating-ai-popup.fai-dark .fai-toolbar-pill:hover {
        background: #334155;
        color: #93c5fd;
    }

    .fai-chip {
        border: 1px solid transparent;
        transition: transform 0.12s ease, filter 0.15s ease, border-color 0.15s ease;
        cursor: pointer;
    }
    .fai-chip:hover { transform: translateY(-1px); filter: brightness(0.97); }
    #erp-floating-ai-popup.fai-dark .fai-chip:hover { filter: brightness(1.12); }

    .fai-chip-indigo  { background: #e0e7ff; border-color: #c7d2fe; color: #312e81; }
    .fai-chip-emerald { background: #d1fae5; border-color: #a7f3d0; color: #064e3b; }
    .fai-chip-cyan    { background: #cffafe; border-color: #a5f3fc; color: #164e63; }
    .fai-chip-amber   { background: #fef3c7; border-color: #fde68a; color: #78350f; }
    .fai-chip-rose    { background: #ffe4e6; border-color: #fecdd3; color: #881337; }
    .fai-chip-purple  { background: #ede9fe; border-color: #ddd6fe; color: #4c1d95; }
    .fai-chip-neutral { background: #ffffff; border-color: #cbd5e1; color: #0f172a; }

    #erp-floating-ai-popup.fai-dark .fai-chip-indigo  { background: rgba(79, 70, 229, 0.25); border-color: rgba(129, 140, 248, 0.45); color: #e0e7ff; }
    #erp-floating-ai-popup.fai-dark .fai-chip-emerald { background: rgba(16, 185, 129, 0.22); border-color: rgba(52, 211, 153, 0.45); color: #d1fae5; }
    #erp-floating-ai-popup.fai-dark .fai-chip-cyan    { background: rgba(6, 182, 212, 0.22); border-color: rgba(34, 211, 238, 0.45); color: #cffafe; }
    #erp-floating-ai-popup.fai-dark .fai-chip-amber   { background: rgba(245, 158, 11, 0.22); border-color: rgba(251, 191, 36, 0.45); color: #fef3c7; }
    #erp-floating-ai-popup.fai-dark .fai-chip-rose    { background: rgba(244, 63, 94, 0.22); border-color: rgba(251, 113, 133, 0.45); color: #ffe4e6; }
    #erp-floating-ai-popup.fai-dark .fai-chip-purple  { background: rgba(139, 92, 246, 0.25); border-color: rgba(167, 139, 250, 0.45); color: #ede9fe; }
    #erp-floating-ai-popup.fai-dark .fai-chip-neutral { background: #1e293b; border-color: #475569; color: #f8fafc; }

    .erp-ai-typing-dot {
        width: 6px;
        height: 6px;
        border-radius: 9999px;
        background: #3b82f6;
        display: inline-block;
        animation: erpAiDot 1.3s infinite ease-in-out both;
    }
    .erp-ai-typing-dot:nth-child(2) { animation-delay: 0.16s; }
    .erp-ai-typing-dot:nth-child(3) { animation-delay: 0.32s; }

    /* Bulletproof explicit gradients (immune to Tailwind v3/v4 Preflight button resets) */
    #erp-floating-ai-btn {
        background: linear-gradient(120deg, #1d4ed8 0%, #2563eb 52%, #4f46e5 100%);
        color: #ffffff;
    }
    #erp-floating-ai-send {
        background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%) !important;
        color: #ffffff !important;
        border: none;
        box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.55);
    }
    #erp-floating-ai-send:hover:not(:disabled) {
        background: linear-gradient(135deg, #1d4ed8 0%, #4338ca 100%) !important;
        transform: scale(1.04);
    }
    #erp-floating-ai-send:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }
    #erp-floating-attach-btn {
        color: #475569;
    }
    #erp-floating-attach-btn:hover {
        color: #2563eb;
        background: rgba(37, 99, 235, 0.1);
    }
    #erp-floating-ai-popup.fai-dark #erp-floating-attach-btn {
        color: #cbd5e1;
    }
    #erp-floating-ai-popup.fai-dark #erp-floating-attach-btn:hover {
        color: #60a5fa;
        background: rgba(59, 130, 246, 0.18);
    }
</style>

<div id="erp-floating-ai-root" class="no-print">
    <!-- Floating Bottom-Right AI Trigger Button -->
    <button
        type="button"
        id="erp-floating-ai-btn"
        onclick="toggleErpFloatingAi()"
        aria-expanded="false"
        aria-controls="erp-floating-ai-popup"
        title="Ask School ERP Assistant"
        class="fixed bottom-5 right-5 z-50 group flex items-center gap-2.5 pl-2.5 pr-4 py-2 rounded-full bg-gradient-to-r from-blue-700 via-blue-600 to-indigo-600 hover:from-blue-600 hover:to-indigo-500 text-white font-bold text-xs shadow-2xl border border-white/30 transition-all duration-200 hover:scale-105 cursor-pointer"
    >
        <span class="relative flex h-8 w-8 items-center justify-center rounded-full bg-white/15 backdrop-blur-sm">
            <x-ai_robot_art part="robot-avatar" class="w-7 h-7" />
            <span class="absolute -top-0.5 -right-0.5 h-2.5 w-2.5 rounded-full {{ $floatingAiEnabled ? 'bg-emerald-400' : 'bg-amber-300' }} ring-2 ring-blue-700"></span>
        </span>
        <span class="hidden sm:flex flex-col text-left leading-tight">
            <span class="text-[11px] font-extrabold tracking-wide">Ask ERP AI</span>
            <span class="text-[9px] font-medium text-blue-100">{{ $floatingAiEnabled ? 'Live AI Connected' : 'DB Assistant' }}</span>
        </span>
    </button>

    <!-- Floating Chat Dialog -->
    <div
        id="erp-floating-ai-popup"
        role="dialog"
        aria-label="School ERP Assistant"
        class="hidden fixed bottom-20 right-4 sm:right-5 z-50 w-[420px] max-w-[calc(100vw-2rem)] h-[590px] max-h-[calc(100vh-6.5rem)] rounded-3xl flex flex-col overflow-hidden transition-all duration-200"
    >
        <!-- Generated Aurora-Wave Header with Scaled Artwork Layer -->
        <div
            class="relative overflow-hidden text-white px-4 py-3 flex items-center justify-between shrink-0 shadow-md"
            style="background: linear-gradient(120deg, #1d4ed8 0%, #2563eb 50%, #4f46e5 100%); text-shadow: 0 1px 2px rgba(7, 16, 56, 0.55);"
        >
            <div
                aria-hidden="true"
                class="pointer-events-none absolute inset-0"
                style="background: url('{{ asset('images/ai-chat-header-bg.jpg') }}') center 52% / cover no-repeat; transform: scale(1.18); transform-origin: center;"
            ></div>
            <div
                aria-hidden="true"
                class="pointer-events-none absolute inset-0"
                style="background: linear-gradient(95deg, rgba(16, 46, 138, 0.44) 0%, rgba(22, 54, 156, 0.28) 45%, rgba(54, 30, 140, 0.48) 100%);"
            ></div>

            <div class="relative flex items-center space-x-2.5 min-w-0">
                <div class="w-10 h-10 rounded-2xl bg-slate-950/20 backdrop-blur-md border border-white/30 flex items-center justify-center shadow-sm shrink-0">
                    <x-ai_robot_art part="robot-avatar" class="w-8 h-8" />
                </div>
                <div class="min-w-0">
                    <div class="flex items-center space-x-1.5">
                        <span class="text-[13px] font-extrabold tracking-tight truncate text-white">School ERP Assistant</span>
                        <span class="px-1.5 py-0.5 rounded-md bg-slate-950/25 border border-white/35 text-[9px] font-extrabold uppercase tracking-wider text-white">AI</span>
                    </div>
                    <div class="flex items-center space-x-1.5 text-[10px] text-white/95 truncate mt-0.5">
                        <span class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-white text-[9px] font-black text-blue-700 shadow-xs shrink-0" style="text-shadow:none;">G</span>
                        <span id="erp-floating-ai-model" class="truncate font-semibold">Powered by {{ $floatingAiModel }}</span>
                    </div>
                </div>
            </div>

            <div class="relative flex items-center space-x-1 shrink-0">
                <button type="button" onclick="toggleErpFloatingTheme()" title="Toggle Light / Dark Mode" class="w-7 h-7 rounded-lg bg-slate-950/20 hover:bg-slate-950/35 border border-white/25 text-white flex items-center justify-center transition cursor-pointer">
                    <i id="erp-floating-theme-icon" class="fa-solid fa-moon text-xs"></i>
                </button>
                <span class="h-4 w-px bg-white/30"></span>
                <button type="button" onclick="toggleErpFloatingExpand()" title="Expand / Compact" class="hidden sm:flex w-7 h-7 rounded-lg bg-slate-950/20 hover:bg-slate-950/35 border border-white/25 text-white items-center justify-center transition cursor-pointer">
                    <i id="erp-floating-expand-icon" class="fa-solid fa-expand text-[11px]"></i>
                </button>
                <a href="{{ route('school.help-center.chatbot') }}" title="Open Full Screen Assistant" class="w-7 h-7 rounded-lg bg-slate-950/20 hover:bg-slate-950/35 border border-white/25 text-white flex items-center justify-center transition">
                    <i class="fa-solid fa-up-right-from-square text-[11px]"></i>
                </a>
                <button type="button" onclick="resetErpFloatingAi()" title="New Chat" class="w-7 h-7 rounded-lg bg-slate-950/20 hover:bg-slate-950/35 border border-white/25 text-white flex items-center justify-center transition cursor-pointer">
                    <i class="fa-solid fa-plus text-xs"></i>
                </button>
                <button type="button" id="erp-floating-history-btn" onclick="toggleErpFloatingHistory()" title="Profile &amp; Chat History" aria-expanded="false" class="relative flex w-7 h-7 rounded-full bg-slate-950/25 hover:bg-slate-950/40 border border-white/60 items-center justify-center text-[11px] font-bold text-white ml-0.5 transition cursor-pointer">
                    <span>{{ $floatingInitials }}</span>
                    <span class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 rounded-full bg-indigo-600 ring-1 ring-white flex items-center justify-center shadow-xs">
                        <i class="fa-solid fa-clock-rotate-left text-[7px] text-white"></i>
                    </span>
                </button>
                <button type="button" onclick="toggleErpFloatingAi(false)" title="Close (Esc)" class="w-7 h-7 rounded-lg bg-slate-950/20 hover:bg-rose-600/80 border border-white/25 text-white flex items-center justify-center transition cursor-pointer ml-0.5">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
        </div>

        <div class="relative flex-1 min-h-0 flex flex-col overflow-hidden">
            <!-- Profile Chat History Drawer Overlay -->
            <div id="erp-floating-history-panel" class="hidden absolute inset-0 z-30 fai-surface flex flex-col">
                <div class="px-3.5 py-2.5 border-b fai-border flex items-center justify-between gap-2 shrink-0">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-7 h-7 rounded-full bg-gradient-to-br from-blue-600 to-indigo-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">
                            {{ $floatingInitials }}
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs font-bold fai-text truncate">{{ $floatingUser->name ?? 'School Admin' }}</div>
                            <div class="text-[10px] fai-muted flex items-center gap-1">
                                <i class="fa-solid fa-clock-rotate-left text-blue-600"></i>
                                <span>Chat History</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" onclick="resetErpFloatingAi(); toggleErpFloatingHistory(false);" class="px-2.5 py-1 rounded-full bg-blue-600 hover:bg-blue-500 text-white text-[10px] font-semibold transition cursor-pointer">
                            + New Chat
                        </button>
                        <button type="button" onclick="toggleErpFloatingHistory(false)" title="Back to chat" class="w-7 h-7 rounded-lg fai-muted hover:fai-text flex items-center justify-center transition cursor-pointer">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>
                </div>
                <div id="erp-floating-history-list" class="flex-1 overflow-y-auto p-3 space-y-2 fai-bg fai-scroll">
                    <div class="text-xs fai-muted text-center py-6">Loading chat history...</div>
                </div>
            </div>

        <!-- Scrollable Messages Area -->
        <div id="erp-floating-ai-messages" class="flex-1 overflow-y-auto p-3.5 space-y-3 fai-bg fai-scroll">
            <!-- Hero Greeting Card -->
            <div id="erp-floating-ai-welcome" class="space-y-3">
                <div class="fai-hero-card rounded-2xl p-3.5 relative overflow-hidden flex items-center justify-between gap-2">
                    <div class="shrink-0">
                        <x-ai_robot_art part="robot-hero" class="w-16 h-16" />
                    </div>
                    <div class="flex-1 min-w-0 z-10">
                        <div class="text-sm font-black fai-text leading-tight">
                            Hello, {{ $floatingUser->name ?? 'School Admin' }}! 👋
                        </div>
                        <div class="text-[11px] fai-muted mt-1 leading-snug">
                            I'm your AI assistant. Ask me anything about your school ERP system.
                        </div>
                    </div>
                    <div class="hidden sm:block shrink-0 opacity-90 -mr-2 -mb-2">
                        <x-ai_robot_art part="school-hero" class="w-24 h-14" />
                    </div>
                </div>

                @if(!$floatingAiEnabled)
                    <div class="fai-warn-banner px-3 py-2 rounded-xl text-[11px] font-medium flex items-center justify-between gap-2">
                        <span>{{ $floatingAiHasKey ? 'API key saved, but Enable Gemini AI is OFF.' : 'Gemini AI is not enabled yet.' }}</span>
                        @can('settings.manage')
                            <a href="{{ route('settings.index') }}" class="font-bold underline shrink-0">Enable</a>
                        @endcan
                    </div>
                @endif

                <div class="fai-surface rounded-2xl border fai-border p-3 space-y-2 shadow-xs">
                    <div class="text-[10px] font-bold uppercase tracking-wider fai-muted">Quick Actions &amp; Live Data</div>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" onclick="sendErpFloatingChip('Today attendance summary')" class="fai-chip fai-chip-indigo px-2.5 py-1.5 rounded-xl text-[11px] font-semibold">
                            📊 Attendance
                        </button>
                        @can('fees.view')
                        <button type="button" onclick="sendErpFloatingChip('Income report banao')" class="fai-chip fai-chip-emerald px-2.5 py-1.5 rounded-xl text-[11px] font-semibold">
                            💰 Income Report
                        </button>
                        <button type="button" onclick="sendErpFloatingChip('Fee defaulters report banao')" class="fai-chip fai-chip-emerald px-2.5 py-1.5 rounded-xl text-[11px] font-semibold">
                            📑 Fee Defaulters
                        </button>
                        @endcan
                        <button type="button" onclick="sendErpFloatingChip('Students list batao')" class="fai-chip fai-chip-cyan px-2.5 py-1.5 rounded-xl text-[11px] font-semibold">
                            👨‍🎓 Students List
                        </button>
                        <button type="button" onclick="sendErpFloatingChip('How to add new student?')" class="fai-chip fai-chip-neutral px-2.5 py-1.5 rounded-xl text-[11px] font-semibold">
                            🎓 Add Student Guide
                        </button>
                        <button type="button" onclick="sendErpFloatingChip('Students ID card kaise print kar sakte hai?')" class="fai-chip fai-chip-purple px-2.5 py-1.5 rounded-xl text-[11px] font-semibold">
                            🪪 Student ID Cards
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Thinking Indicator Row matching Reference UI -->
        <div id="erp-floating-ai-typing" class="hidden px-4 py-2 fai-bg flex items-center space-x-2 shrink-0">
            <div class="w-7 h-7 rounded-full bg-white border border-blue-200 shadow-xs flex items-center justify-center shrink-0">
                <x-ai_robot_art part="robot-avatar" class="w-5 h-5" />
            </div>
            <div class="inline-flex items-center space-x-2 px-3 py-1.5 rounded-full bg-blue-50/90 border border-blue-200/80 shadow-xs">
                <div class="flex items-center space-x-1">
                    <span class="erp-ai-typing-dot"></span>
                    <span class="erp-ai-typing-dot"></span>
                    <span class="erp-ai-typing-dot"></span>
                </div>
                <span class="text-[11px] text-slate-600 font-semibold">Thinking...</span>
            </div>
        </div>

        <!-- Bottom Input Dock -->
        <div class="px-3 pt-2.5 pb-3 fai-surface border-t fai-border shrink-0 space-y-2">
            <div id="erp-floating-file-pill" class="hidden items-center justify-between gap-2 px-3 py-1.5 rounded-xl fai-chip-emerald text-[11px] font-semibold">
                <span class="truncate"><i class="fa-solid fa-file-excel mr-1.5"></i><span id="erp-floating-file-name"></span></span>
                <button type="button" onclick="clearErpFloatingFile()" title="Remove file" class="hover:opacity-75 shrink-0 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="fai-input-shell flex items-center space-x-2 rounded-full pl-2.5 pr-1.5 py-1.5 transition">
                <input
                    type="file"
                    id="erp-floating-ai-file"
                    accept=".xlsx,.csv"
                    class="hidden"
                    onchange="handleErpFloatingFileSelect(this)"
                >
                <button
                    type="button"
                    id="erp-floating-attach-btn"
                    onclick="document.getElementById('erp-floating-ai-file').click()"
                    title="Attach Student / Staff Excel (.xlsx / .csv)"
                    class="w-8 h-8 rounded-full text-slate-500 hover:text-blue-600 hover:bg-blue-50 flex items-center justify-center shrink-0 transition cursor-pointer"
                >
                    <i class="fa-solid fa-paperclip text-sm"></i>
                </button>
                <textarea
                    id="erp-floating-ai-input"
                    rows="1"
                    placeholder="Ask anything about your school ERP..."
                    class="flex-1 bg-transparent border-none outline-none resize-none text-xs fai-text max-h-24 leading-relaxed py-1"
                ></textarea>
                <button
                    type="button"
                    id="erp-floating-ai-send"
                    onclick="sendErpFloatingAiMessage()"
                    title="Send Message"
                    style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: #ffffff;"
                    class="w-9 h-9 rounded-full disabled:opacity-50 text-white flex items-center justify-center shrink-0 shadow-md transition cursor-pointer"
                >
                    <i id="erp-floating-send-icon" class="fa-solid fa-paper-plane text-xs" style="color:#ffffff;"></i>
                </button>
            </div>

            <div class="flex items-center justify-between gap-2 text-[10px] px-1 fai-muted">
                <span><kbd class="px-1.5 py-0.5 rounded border fai-border text-[9px] font-semibold">Enter</kbd> send &bull; <kbd class="px-1.5 py-0.5 rounded border fai-border text-[9px] font-semibold">Shift+Enter</kbd> newline</span>
                <span id="erp-floating-ai-usage" class="inline-flex items-center gap-1.5 text-[10px] font-semibold fai-muted shrink-0">
                    <span class="w-2 h-2 rounded-full {{ $floatingAiEnabled ? 'bg-emerald-500' : 'bg-amber-400' }}"></span>
                    <span>{{ $floatingAiEnabled ? 'Live AI Connected' : 'Fallback Mode' }}</span>
                </span>
            </div>
        </div>
        </div>
    </div>
</div>

<script>
(function () {
    const CONV_STORAGE_KEY = 'erp_floating_ai_conv_id';
    const THEME_STORAGE_KEY = 'erp_floating_ai_dark';
    const EXPAND_STORAGE_KEY = 'erp_floating_ai_expanded';

    let floatingConvId = null;
    try { floatingConvId = sessionStorage.getItem(CONV_STORAGE_KEY); } catch (e) {}

    const popup = document.getElementById('erp-floating-ai-popup');
    const triggerBtn = document.getElementById('erp-floating-ai-btn');
    const messagesBox = document.getElementById('erp-floating-ai-messages');
    const welcomeCard = document.getElementById('erp-floating-ai-welcome');
    const typingRow = document.getElementById('erp-floating-ai-typing');
    const inputEl = document.getElementById('erp-floating-ai-input');
    const sendBtn = document.getElementById('erp-floating-ai-send');
    const sendIcon = document.getElementById('erp-floating-send-icon');
    const usageLabel = document.getElementById('erp-floating-ai-usage');
    const themeIcon = document.getElementById('erp-floating-theme-icon');
    const historyBtn = document.getElementById('erp-floating-history-btn');
    const historyPanel = document.getElementById('erp-floating-history-panel');
    const historyListEl = document.getElementById('erp-floating-history-list');

    try {
        if (localStorage.getItem(THEME_STORAGE_KEY) === '1' && popup) {
            popup.classList.add('fai-dark');
            if (themeIcon) themeIcon.className = 'fa-solid fa-sun text-xs';
        }
        if (localStorage.getItem(EXPAND_STORAGE_KEY) === '1' && popup) {
            popup.classList.add('fai-expanded');
        }
    } catch (e) {}

    function currentTimeLabel() {
        return new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function setFloatingWelcomeVisible(visible) {
        if (!welcomeCard) return;
        welcomeCard.classList.toggle('hidden', !visible);
    }

    function appendFloatingBubble(role, text) {
        setFloatingWelcomeVisible(false);
        const isUser = role === 'user';
        const row = document.createElement('div');
        row.className = isUser ? 'flex items-start justify-end gap-2' : 'flex items-start gap-2 group';

        if (isUser) {
            const col = document.createElement('div');
            col.className = 'flex flex-col items-end space-y-1 max-w-[82%]';

            const bubble = document.createElement('div');
            bubble.className = 'fai-user-bubble px-3.5 py-2 rounded-2xl rounded-tr-sm text-xs leading-relaxed';
            bubble.innerHTML = window.erpAiEscapeHtml(text).replace(/\n/g, '<br>');

            const meta = document.createElement('span');
            meta.className = 'text-[9px] fai-muted px-1 inline-flex items-center gap-1';
            meta.innerHTML = `${currentTimeLabel()} <i class="fa-solid fa-check-double text-blue-600 text-[9px]"></i>`;

            col.appendChild(bubble);
            col.appendChild(meta);

            const uAvatar = document.createElement('div');
            uAvatar.className = 'w-7 h-7 rounded-full bg-blue-600 text-white flex items-center justify-center text-[11px] shrink-0 mt-0.5 shadow-sm';
            uAvatar.innerHTML = '<i class="fa-solid fa-user"></i>';

            row.appendChild(col);
            row.appendChild(uAvatar);
        } else {
            const avatar = document.createElement('div');
            avatar.className = 'w-8 h-8 rounded-full bg-white border border-blue-200 shadow-xs flex items-center justify-center shrink-0 mt-0.5';
            avatar.innerHTML = `<svg viewBox="0 0 64 64" class="w-6 h-6" fill="none"><rect x="11" y="12" width="42" height="40" rx="16" fill="#e0edff" stroke="#93c5fd" stroke-width="2"/><rect x="17" y="21" width="30" height="21" rx="9" fill="#0f172a"/><circle cx="26" cy="31" r="3" fill="#38bdf8"/><circle cx="38" cy="31" r="3" fill="#38bdf8"/><path d="M27 37C29 39 35 39 37 37" stroke="#38bdf8" stroke-width="2.2" stroke-linecap="round"/></svg>`;

            const col = document.createElement('div');
            col.className = 'flex-1 min-w-0';

            const bubble = document.createElement('div');
            bubble.className = 'fai-ai-bubble px-3.5 py-2.5 rounded-2xl rounded-tl-sm text-xs leading-relaxed';
            bubble.innerHTML = window.erpAiFormatRichHtml(text);

            const footer = document.createElement('div');
            footer.className = 'flex items-center justify-between mt-1 px-1 text-[9px] fai-muted';

            const copyBtn = document.createElement('button');
            copyBtn.type = 'button';
            copyBtn.className = 'opacity-75 hover:opacity-100 hover:text-blue-600 transition cursor-pointer';
            copyBtn.innerHTML = '<i class="fa-regular fa-copy mr-0.5"></i>Copy';
            copyBtn.onclick = function () {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(text).then(() => {
                        copyBtn.innerHTML = '<i class="fa-solid fa-check text-emerald-500 mr-0.5"></i>Copied';
                        setTimeout(() => { copyBtn.innerHTML = '<i class="fa-regular fa-copy mr-0.5"></i>Copy'; }, 1500);
                    }).catch(() => {});
                }
            };

            const timeSpan = document.createElement('span');
            timeSpan.textContent = currentTimeLabel();

            footer.appendChild(copyBtn);
            footer.appendChild(timeSpan);
            col.appendChild(bubble);
            col.appendChild(footer);

            row.appendChild(avatar);
            row.appendChild(col);
        }

        messagesBox.appendChild(row);
        messagesBox.scrollTop = messagesBox.scrollHeight;
    }

    function updateFloatingUsage(usage) {
        if (!usage || !usageLabel) return;
        const countLabel = usage.is_unlimited
            ? `${Number(usage.total_tokens_today || 0).toLocaleString()} tokens`
            : `${Number(usage.total_tokens_today || 0).toLocaleString()} / ${Number(usage.daily_limit || 0).toLocaleString()}`;
        usageLabel.title = 'Daily AI usage: ' + countLabel;
    }

    async function hydrateFloatingConversation() {
        if (!floatingConvId) {
            setFloatingWelcomeVisible(true);
            return;
        }
        try {
            const res = await fetch(`{{ url('/school/knowledge-base/chatbot/conversations') }}/${encodeURIComponent(floatingConvId)}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) {
                floatingConvId = null;
                try { sessionStorage.removeItem(CONV_STORAGE_KEY); } catch (e) {}
                messagesBox.querySelectorAll(':scope > div:not(#erp-floating-ai-welcome)').forEach(el => el.remove());
                setFloatingWelcomeVisible(true);
                return;
            }
            const data = await res.json();
            const msgs = (data.success && data.conversation && Array.isArray(data.conversation.messages))
                ? data.conversation.messages
                : [];
            messagesBox.querySelectorAll(':scope > div:not(#erp-floating-ai-welcome)').forEach(el => el.remove());
            if (msgs.length === 0) {
                setFloatingWelcomeVisible(true);
                return;
            }
            setFloatingWelcomeVisible(false);
            msgs.forEach(m => {
                appendFloatingBubble(m.role === 'user' ? 'user' : 'assistant', m.content || m.text || '');
            });
        } catch (e) {}
    }

    async function loadErpFloatingHistoryList() {
        if (!historyListEl) return;
        historyListEl.innerHTML = '<div class="text-xs fai-muted text-center py-6"><i class="fa-solid fa-spinner fa-spin mr-1.5"></i>Loading chat history...</div>';
        try {
            const res = await fetch("{{ route('school.help-center.chatbot.conversations') }}", {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) throw new Error('Request failed');
            const data = await res.json();
            const items = Array.isArray(data.conversations) ? data.conversations : [];
            if (items.length === 0) {
                historyListEl.innerHTML = '<div class="text-xs fai-muted text-center py-8 px-4">No previous chats yet. Ask a question to start a conversation!</div>';
                return;
            }
            historyListEl.innerHTML = items.map(c => {
                const isActive = String(floatingConvId || '') === String(c.id);
                const title = window.erpAiEscapeHtml(c.title || 'Untitled Chat');
                const snippet = window.erpAiEscapeHtml((c.last_message || '').substring(0, 75));
                const time = window.erpAiEscapeHtml(c.created_at || 'Recently');
                return `
                    <button type="button" data-conv-id="${Number(c.id)}" onclick="openErpFloatingHistoryItem(${Number(c.id)})"
                        class="w-full text-left p-2.5 rounded-xl border transition cursor-pointer ${isActive ? 'fai-chip-indigo border-blue-400' : 'fai-surface fai-border hover:border-blue-400'}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold fai-text truncate">${title}</span>
                            <span class="text-[10px] fai-muted shrink-0">${time}</span>
                        </div>
                        ${snippet ? `<div class="text-[11px] fai-muted truncate mt-0.5">${snippet}</div>` : ''}
                    </button>
                `;
            }).join('');
        } catch (e) {
            historyListEl.innerHTML = '<div class="text-xs text-rose-500 text-center py-6">Could not load chat history.</div>';
        }
    }

    window.toggleErpFloatingHistory = function (forceState) {
        if (!historyPanel) return;
        const willShow = typeof forceState === 'boolean' ? forceState : historyPanel.classList.contains('hidden');
        historyPanel.classList.toggle('hidden', !willShow);
        if (historyBtn) historyBtn.setAttribute('aria-expanded', willShow ? 'true' : 'false');
        if (willShow) loadErpFloatingHistoryList();
    };

    window.openErpFloatingHistoryItem = async function (convId) {
        floatingConvId = String(convId);
        try { sessionStorage.setItem(CONV_STORAGE_KEY, floatingConvId); } catch (e) {}
        setFloatingWelcomeVisible(false);
        window.toggleErpFloatingHistory(false);
        await hydrateFloatingConversation();
    };

    window.toggleErpFloatingTheme = function () {
        if (!popup) return;
        const isDark = popup.classList.toggle('fai-dark');
        if (themeIcon) themeIcon.className = isDark ? 'fa-solid fa-sun text-xs' : 'fa-solid fa-moon text-xs';
        try { localStorage.setItem(THEME_STORAGE_KEY, isDark ? '1' : '0'); } catch (e) {}
    };

    window.toggleErpFloatingExpand = function () {
        if (!popup) return;
        const expanded = popup.classList.toggle('fai-expanded');
        try { localStorage.setItem(EXPAND_STORAGE_KEY, expanded ? '1' : '0'); } catch (e) {}
    };

    window.toggleErpFloatingAi = function (forceState) {
        if (!popup || !triggerBtn) return;
        const willOpen = typeof forceState === 'boolean' ? forceState : popup.classList.contains('hidden');
        popup.classList.toggle('hidden', !willOpen);
        triggerBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        if (willOpen) {
            const hasRenderedMsgs = messagesBox.querySelectorAll(':scope > div:not(#erp-floating-ai-welcome)').length > 0;
            if (floatingConvId && !hasRenderedMsgs) {
                setFloatingWelcomeVisible(false);
                hydrateFloatingConversation();
            } else if (!floatingConvId && !hasRenderedMsgs) {
                setFloatingWelcomeVisible(true);
            }
            setTimeout(() => inputEl && inputEl.focus(), 60);
        }
    };

    window.resetErpFloatingAi = function () {
        floatingConvId = null;
        try { sessionStorage.removeItem(CONV_STORAGE_KEY); } catch (e) {}
        messagesBox.querySelectorAll(':scope > div:not(#erp-floating-ai-welcome)').forEach(el => el.remove());
        window.clearErpFloatingFile();
        window.toggleErpFloatingHistory(false);
        setFloatingWelcomeVisible(true);
        if (inputEl) inputEl.focus();
    };

    const fileInputEl = document.getElementById('erp-floating-ai-file');
    const filePillEl = document.getElementById('erp-floating-file-pill');
    const fileNameEl = document.getElementById('erp-floating-file-name');

    window.handleErpFloatingFileSelect = function (input) {
        const file = input && input.files && input.files[0];
        if (!file) {
            window.clearErpFloatingFile();
            return;
        }
        if (fileNameEl) fileNameEl.textContent = file.name;
        if (filePillEl) {
            filePillEl.classList.remove('hidden');
            filePillEl.classList.add('flex');
        }
    };

    window.clearErpFloatingFile = function () {
        if (fileInputEl) fileInputEl.value = '';
        if (fileNameEl) fileNameEl.textContent = '';
        if (filePillEl) {
            filePillEl.classList.add('hidden');
            filePillEl.classList.remove('flex');
        }
    };

    window.sendErpFloatingChip = function (text) {
        if (!inputEl) return;
        inputEl.value = text;
        window.sendErpFloatingAiMessage();
    };

    window.sendErpFloatingAiMessage = async function () {
        if (!inputEl || sendBtn.disabled) return;
        const text = inputEl.value.trim();
        const file = fileInputEl && fileInputEl.files && fileInputEl.files[0] ? fileInputEl.files[0] : null;
        if (!text && !file) return;

        const userDisplay = file
            ? `📎 ${file.name}${text ? '\n' + text : ''}`
            : text;
        appendFloatingBubble('user', userDisplay);
        inputEl.value = '';
        inputEl.style.height = 'auto';
        sendBtn.disabled = true;
        if (sendIcon) sendIcon.className = 'fa-solid fa-spinner fa-spin text-xs';
        typingRow.classList.remove('hidden');
        messagesBox.scrollTop = messagesBox.scrollHeight;

        try {
            let res;
            if (file) {
                const formData = new FormData();
                formData.append('message', text || 'Import students from Excel');
                if (floatingConvId) formData.append('conversation_id', floatingConvId);
                formData.append('file', file);
                res = await fetch("{{ route('school.help-center.chatbot.message') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: formData
                });
                window.clearErpFloatingFile();
            } else {
                res = await fetch("{{ route('school.help-center.chatbot.message') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        message: text,
                        conversation_id: floatingConvId
                    })
                });
            }

            const data = await res.json();
            if (data.usage) updateFloatingUsage(data.usage);

            if (data.conversation_id) {
                floatingConvId = data.conversation_id;
                try { sessionStorage.setItem(CONV_STORAGE_KEY, String(floatingConvId)); } catch (e) {}
            }

            if (data.success) {
                appendFloatingBubble('assistant', data.reply || data.response || '');
            } else {
                appendFloatingBubble('assistant', data.reply || data.response || 'Could not process that request.');
            }
        } catch (err) {
            appendFloatingBubble('assistant', 'Network error while reaching School ERP Assistant.');
        } finally {
            typingRow.classList.add('hidden');
            sendBtn.disabled = false;
            if (sendIcon) sendIcon.className = 'fa-solid fa-paper-plane text-xs';
        }
    };

    if (inputEl) {
        inputEl.addEventListener('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 96) + 'px';
        });
        inputEl.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                window.sendErpFloatingAiMessage();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && popup && !popup.classList.contains('hidden')) {
            window.toggleErpFloatingAi(false);
        }
    });
})();
</script>
