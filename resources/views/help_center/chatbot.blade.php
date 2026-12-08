@extends('layouts.app')

@section('content')
@php
    $kbUser = auth()->user();
    $kbInitials = strtoupper(mb_substr(trim((string) ($kbUser->name ?? 'A')), 0, 1));
    $usageSummary = $usageSummary ?? ['is_unlimited' => false, 'daily_limit' => 50000, 'total_tokens_today' => 0, 'remaining_tokens' => 50000, 'percent_used' => 0];
    $aiEnabled = $aiEnabled ?? false;
    $activeModelLabel = $aiEnabled ? ($aiModel ?? 'gemini-3.5-flash-lite') : 'DB Assistant (AI Off)';
@endphp

@include('components.ai_markdown_renderer')

<style>
    :root {
        --bg-primary: #0b1120;
        --bg-sidebar: rgba(15, 23, 42, 0.94);
        --bg-input-area: rgba(15, 23, 42, 0.92);
        --bg-input: #1e293b;
        --bg-input-focus: #1e293b;
        --bg-msg-ai: #1e293b;
        --bg-conv-hover: rgba(255, 255, 255, 0.06);
        --bg-conv-active: rgba(59, 130, 246, 0.22);
        --bg-chip: rgba(59, 130, 246, 0.14);
        --bg-chip-hover: rgba(59, 130, 246, 0.28);
        --bg-hero: linear-gradient(135deg, #172554 0%, #1e293b 55%, #312e81 100%);
        --border-hero: #334155;
        --bg-user-msg: linear-gradient(135deg, #1d4ed8 0%, #312e81 100%);
        --border-user-msg: #3b82f6;
        --text-user-msg: #f8fafc;
        --border-main: #334155;
        --border-input: #475569;
        --border-chip: rgba(96, 165, 250, 0.35);
        --border-conv-active: #60a5fa;
        --text-primary: #f8fafc;
        --text-secondary: #cbd5e1;
        --text-muted: #94a3b8;
        --text-conv-title: #e2e8f0;
        --text-input: #f8fafc;
        --text-placeholder: #94a3b8;
        --text-welcome-sub: #cbd5e1;
        --text-chip: #bfdbfe;
        --bg-pill: #1e293b;
        --border-pill: #475569;
        --mode-badge-bg: rgba(59, 130, 246, 0.2);
        --mode-badge-text: #bfdbfe;
    }

    .light-mode {
        --bg-primary: #f4f7fe;
        --bg-sidebar: #ffffff;
        --bg-input-area: #ffffff;
        --bg-input: #ffffff;
        --bg-input-focus: #ffffff;
        --bg-msg-ai: #ffffff;
        --bg-conv-hover: #f1f5f9;
        --bg-conv-active: #e0edff;
        --bg-chip: #ffffff;
        --bg-chip-hover: #eff6ff;
        --bg-hero: linear-gradient(135deg, #dceaff 0%, #f1f6ff 55%, #e4e9ff 100%);
        --border-hero: #cbdcf8;
        --bg-user-msg: linear-gradient(135deg, #dcebff 0%, #e5edff 100%);
        --border-user-msg: #bfdbfe;
        --text-user-msg: #0f172a;
        --border-main: #dbe4f3;
        --border-input: #cbd5e1;
        --border-chip: #cbd5e1;
        --border-conv-active: #3b82f6;
        --text-primary: #0f172a;
        --text-secondary: #334155;
        --text-muted: #475569;
        --text-conv-title: #0f172a;
        --text-input: #0f172a;
        --text-placeholder: #64748b;
        --text-welcome-sub: #334155;
        --text-chip: #0f172a;
        --bg-pill: #ffffff;
        --border-pill: #cbd5e1;
        --mode-badge-bg: #eff6ff;
        --mode-badge-text: #1d4ed8;
    }

    .ai-container {
        position: relative;
        background: var(--bg-primary);
        border-radius: 22px;
        overflow: hidden;
        border: 1px solid var(--border-main);
        box-shadow: 0 20px 50px -15px rgba(30, 58, 138, 0.16);
    }

    .ai-container.is-fullscreen {
        position: fixed;
        inset: 14px;
        z-index: 60;
        border-radius: 22px;
    }
    .ai-container.is-fullscreen .chat-wrapper {
        height: calc(100vh - 28px);
    }

    .chat-wrapper {
        position: relative;
        z-index: 1;
        display: flex;
        height: 740px;
        min-height: 540px;
    }

    /* Sidebar */
    .chat-sidebar {
        width: 268px;
        background: var(--bg-sidebar);
        border-right: 1px solid var(--border-main);
        display: flex;
        flex-direction: column;
        flex-shrink: 0;
    }
    @media (max-width: 900px) {
        .chat-sidebar { display: none; }
    }
    .sidebar-top {
        padding: 16px;
        border-bottom: 1px solid var(--border-main);
    }
    .btn-new-chat {
        width: 100%;
        padding: 10px 14px;
        border: none;
        border-radius: 12px;
        background: linear-gradient(135deg, #2563eb, #4f46e5);
        color: #ffffff;
        font-size: 0.85rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 6px 16px -6px rgba(37, 99, 235, 0.55);
    }
    .btn-new-chat:hover {
        filter: brightness(1.06);
        transform: translateY(-1px);
    }
    .conversation-list {
        flex: 1;
        overflow-y: auto;
        padding: 10px;
    }
    .conversation-item {
        padding: 10px 12px;
        border-radius: 10px;
        cursor: pointer;
        margin-bottom: 4px;
        transition: all 0.18s;
        border: 1px solid transparent;
    }
    .conversation-item:hover { background: var(--bg-conv-hover); }
    .conversation-item.active {
        background: var(--bg-conv-active);
        border-color: var(--border-conv-active);
    }
    .conv-title {
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--text-conv-title);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .conv-time {
        font-size: 0.7rem;
        color: var(--text-muted);
        margin-top: 2px;
    }
    .sidebar-bottom {
        padding: 14px;
        border-top: 1px solid var(--border-main);
    }
    .mode-badge {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 9999px;
        background: var(--mode-badge-bg);
        color: var(--mode-badge-text);
        font-size: 0.74rem;
        font-weight: 700;
    }
    .pulse-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #10b981;
        box-shadow: 0 0 8px #10b981;
        animation: kbPulse 2s infinite;
    }
    @keyframes kbPulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.5; transform: scale(0.85); }
    }

    /* Main Chat Area */
    .chat-main {
        flex: 1;
        display: flex;
        flex-direction: column;
        background: var(--bg-primary);
        overflow: hidden;
    }

    /* Generated Aurora-Wave Header with Scaled Artwork Layer */
    .chat-topbar {
        position: relative;
        overflow: hidden;
        padding: 12px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: linear-gradient(120deg, #1d4ed8 0%, #2563eb 50%, #4f46e5 100%);
        color: #ffffff;
        text-shadow: 0 1px 2px rgba(7, 16, 56, 0.55);
        box-shadow: 0 6px 18px -6px rgba(15, 23, 42, 0.45);
        flex-shrink: 0;
    }
    .chat-topbar::before {
        content: '';
        position: absolute;
        inset: 0;
        background: url('{{ asset('images/ai-chat-header-bg.jpg') }}') center 52% / cover no-repeat;
        transform: scale(1.18);
        transform-origin: center;
        pointer-events: none;
        z-index: 0;
    }
    .chat-topbar::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(95deg, rgba(16, 46, 138, 0.44) 0%, rgba(22, 54, 156, 0.28) 45%, rgba(54, 30, 140, 0.48) 100%);
        pointer-events: none;
        z-index: 0;
    }
    .topbar-left {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }
    .ai-icon-circle {
        width: 44px;
        height: 44px;
        border-radius: 14px;
        background: rgba(10, 22, 70, 0.22);
        border: 1px solid rgba(255, 255, 255, 0.32);
        backdrop-filter: blur(8px);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .topbar-title-row {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .topbar-title {
        font-size: 1.05rem;
        font-weight: 800;
        color: #ffffff;
        letter-spacing: -0.01em;
    }
    .topbar-ai-pill {
        padding: 2px 7px;
        border-radius: 7px;
        background: rgba(10, 22, 70, 0.28);
        border: 1px solid rgba(255, 255, 255, 0.35);
        font-size: 0.68rem;
        font-weight: 800;
        color: #ffffff;
        letter-spacing: 0.04em;
    }
    .topbar-status {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.76rem;
        color: #f8fafc;
        font-weight: 600;
        margin-top: 2px;
    }
    .topbar-g-badge {
        width: 15px;
        height: 15px;
        border-radius: 9999px;
        background: #ffffff;
        color: #1d4ed8;
        font-size: 10px;
        font-weight: 900;
        text-shadow: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .topbar-actions {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .topbar-divider {
        width: 1px;
        height: 18px;
        background: rgba(255, 255, 255, 0.3);
    }
    .btn-header-icon {
        background: rgba(10, 22, 70, 0.22);
        border: 1px solid rgba(255, 255, 255, 0.25);
        color: #ffffff;
        width: 34px;
        height: 34px;
        border-radius: 10px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        transition: background 0.15s;
    }
    .btn-header-icon:hover {
        background: rgba(10, 22, 70, 0.42);
        color: #ffffff;
    }
    .header-bell-dot {
        position: absolute;
        top: 5px;
        right: 5px;
        min-width: 14px;
        height: 14px;
        padding: 0 3px;
        border-radius: 9999px;
        background: #ef4444;
        color: #ffffff;
        font-size: 9px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .header-user-avatar {
        position: relative;
        width: 34px;
        height: 34px;
        border-radius: 9999px;
        background: rgba(10, 22, 70, 0.28);
        border: 2px solid rgba(255, 255, 255, 0.72);
        color: #ffffff;
        font-size: 0.8rem;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
        transition: background 0.15s, transform 0.15s;
    }
    .header-user-avatar:hover {
        background: rgba(10, 22, 70, 0.48);
        transform: translateY(-1px);
    }
    .header-user-online {
        position: absolute;
        bottom: -2px;
        right: -2px;
        width: 15px;
        height: 15px;
        border-radius: 9999px;
        background: #4f46e5;
        border: 1.5px solid #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 7px;
        color: #ffffff;
    }

    /* Profile Chat History Panel */
    .kb-history-panel {
        position: absolute;
        inset: 0;
        z-index: 40;
        background: var(--bg-primary);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .kb-history-header {
        padding: 14px 20px;
        background: var(--bg-input-area);
        border-bottom: 1px solid var(--border-main);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-shrink: 0;
    }
    .kb-history-list {
        flex: 1;
        overflow-y: auto;
        padding: 16px 20px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .kb-history-card {
        width: 100%;
        text-align: left;
        padding: 12px 14px;
        border-radius: 14px;
        background: var(--bg-msg-ai);
        border: 1px solid var(--border-main);
        color: var(--text-primary);
        cursor: pointer;
        transition: border-color 0.15s, transform 0.12s;
    }
    .kb-history-card:hover {
        border-color: var(--border-conv-active);
        transform: translateY(-1px);
    }
    .kb-history-card.active {
        background: var(--bg-conv-active);
        border-color: var(--border-conv-active);
    }

    /* Messages Pane */
    .chat-messages {
        flex: 1;
        overflow-y: auto;
        padding: 20px 24px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    /* Hero Greeting Card */
    .welcome-screen {
        max-width: 780px;
        width: 100%;
        margin: 8px auto;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .hero-welcome-card {
        background: var(--bg-hero);
        border: 1px solid var(--border-hero);
        border-radius: 20px;
        padding: 18px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        box-shadow: 0 10px 28px -10px rgba(37, 99, 235, 0.16);
        overflow: hidden;
    }
    .hero-copy {
        flex: 1;
        min-width: 0;
    }
    .welcome-title {
        font-size: 1.45rem;
        font-weight: 900;
        color: var(--text-primary);
        margin-bottom: 4px;
        letter-spacing: -0.02em;
    }
    .welcome-subtitle {
        font-size: 0.9rem;
        color: var(--text-welcome-sub);
        line-height: 1.45;
        margin: 0;
    }
    .suggestion-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        justify-content: center;
    }
    .suggestion-chip {
        padding: 8px 15px;
        border-radius: 9999px;
        background: var(--bg-chip);
        border: 1px solid var(--border-chip);
        color: var(--text-chip);
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.18s;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }
    .suggestion-chip:hover {
        background: var(--bg-chip-hover);
        border-color: #3b82f6;
        transform: translateY(-1px);
    }

    /* Message Bubbles */
    .message {
        display: flex;
        gap: 10px;
        max-width: 84%;
    }
    .message.user-msg {
        align-self: flex-end;
        flex-direction: row-reverse;
    }
    .message.assistant-msg {
        align-self: flex-start;
        max-width: 86%;
    }
    .msg-avatar {
        width: 34px;
        height: 34px;
        border-radius: 9999px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
    }
    .user-msg .msg-avatar {
        background: #2563eb;
        color: #fff;
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.3);
    }
    .assistant-msg .msg-avatar {
        background: #ffffff;
        border: 1px solid #cbdcf8;
        box-shadow: 0 3px 10px rgba(37, 99, 235, 0.12);
    }
    .msg-col {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }
    .user-msg .msg-col { align-items: flex-end; }
    .assistant-msg .msg-col { align-items: flex-start; }
    .msg-bubble {
        padding: 13px 17px;
        font-size: 0.88rem;
        line-height: 1.55;
        word-wrap: break-word;
    }
    .user-msg .msg-bubble {
        background: var(--bg-user-msg);
        border: 1px solid var(--border-user-msg);
        color: var(--text-user-msg);
        border-radius: 18px 18px 4px 18px;
        font-weight: 500;
        box-shadow: 0 4px 14px -4px rgba(37, 99, 235, 0.16);
    }
    .assistant-msg .msg-bubble {
        background: var(--bg-msg-ai);
        border: 1px solid var(--border-input);
        color: var(--text-primary);
        border-radius: 18px 18px 18px 4px;
        box-shadow: 0 8px 24px -8px rgba(15, 23, 42, 0.08);
    }
    .msg-meta {
        font-size: 0.7rem;
        color: var(--text-muted);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0 4px;
    }

    /* Typing / Thinking indicator */
    .typing-area {
        padding: 2px 24px 6px;
        min-height: 20px;
    }
    .typing-indicator {
        display: none;
        align-items: center;
        gap: 8px;
    }
    .typing-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 7px 14px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 9999px;
    }
    .ai-container:not(.light-mode) .typing-pill {
        background: #1e293b;
        border-color: #334155;
    }
    .typing-dots { display: flex; gap: 4px; }
    .typing-dots span {
        width: 6px; height: 6px;
        background: #3b82f6;
        border-radius: 50%;
        animation: typingDot 1.4s infinite ease-in-out both;
    }
    .typing-dots span:nth-child(1) { animation-delay: -0.32s; }
    .typing-dots span:nth-child(2) { animation-delay: -0.16s; }
    @keyframes typingDot {
        0%, 80%, 100% { transform: scale(0.4); opacity: 0.4; }
        40% { transform: scale(1); opacity: 1; }
    }

    /* Bottom Composer Dock */
    .chat-input-area {
        padding: 12px 22px 16px;
        background: var(--bg-input-area);
        border-top: 1px solid var(--border-main);
    }
    .input-wrapper {
        display: flex;
        align-items: center;
        gap: 10px;
        background: var(--bg-input);
        border: 1.5px solid var(--border-input);
        border-radius: 9999px;
        padding: 6px 8px 6px 14px;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.08);
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .input-wrapper:focus-within {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.16);
    }
    #chat-input {
        flex: 1;
        background: transparent;
        border: none;
        outline: none;
        color: var(--text-input);
        font-size: 0.9rem;
        resize: none;
        max-height: 110px;
        line-height: 1.4;
        padding: 6px 0;
    }
    #chat-input::placeholder { color: var(--text-placeholder); }
    #btn-send.btn-send-ai,
    .btn-send-ai {
        width: 40px;
        height: 40px;
        border-radius: 9999px;
        background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%) !important;
        border: none;
        color: #ffffff !important;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.55);
        transition: transform 0.2s, opacity 0.2s, filter 0.15s;
        flex-shrink: 0;
    }
    #btn-send.btn-send-ai:hover:not(:disabled),
    .btn-send-ai:hover:not(:disabled) {
        transform: scale(1.05);
        background: linear-gradient(135deg, #1d4ed8 0%, #4338ca 100%) !important;
    }
    #btn-send.btn-send-ai:disabled,
    .btn-send-ai:disabled { opacity: 0.55; cursor: not-allowed; }

    .composer-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 10px;
    }
    .toolbar-pills {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .kb-toolbar-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 13px;
        border-radius: 9999px;
        background: var(--bg-pill);
        border: 1px solid var(--border-pill);
        color: var(--text-primary);
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s;
    }
    .kb-toolbar-pill:hover {
        border-color: #3b82f6;
        color: #2563eb;
        background: #eff6ff;
    }
    .ai-container:not(.light-mode) .kb-toolbar-pill:hover {
        background: #334155;
        color: #93c5fd;
    }
    .live-ai-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--text-muted);
    }
</style>

<div class="container-fluid px-4 py-3">
    @include('help_center.nav')

    <div class="ai-container light-mode" id="chatbot-container">
        <div class="chat-wrapper">
            <!-- Left Conversations Sidebar -->
            <div class="chat-sidebar">
                <div class="sidebar-top">
                    <button class="btn-new-chat" id="btn-new-chat" onclick="startNewChat()">
                        <i class="fas fa-plus"></i> New Chat
                    </button>
                </div>

                <div class="conversation-list" id="conversation-list">
                    @forelse($conversations as $c)
                        <div class="conversation-item" data-id="{{ $c->id }}" onclick="loadConversation({{ $c->id }}, this)">
                            <div class="conv-title">{{ $c->title }}</div>
                            <div class="conv-time">{{ $c->created_at ? $c->created_at->diffForHumans() : 'Recently' }}</div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted" style="font-size: 0.8rem;">
                            <i class="far fa-comments fa-2x mb-2 d-block opacity-50"></i>
                            No past threads yet
                        </div>
                    @endforelse
                </div>

                <div class="sidebar-bottom">
                    <div id="usage-stats" style="margin-bottom: 10px; font-size: 0.75rem; color: var(--text-muted); text-align: center;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
                            <span>AI Tokens Today</span>
                            <span id="usage-text">
                                @if(!empty($usageSummary['is_unlimited']))
                                    {{ number_format($usageSummary['total_tokens_today']) }} / ∞
                                @else
                                    {{ number_format($usageSummary['total_tokens_today']) }} / {{ number_format($usageSummary['daily_limit']) }}
                                @endif
                            </span>
                        </div>
                        <div style="height:5px;background:var(--border-main);border-radius:9999px;overflow:hidden;">
                            <div id="usage-bar" style="width:{{ (int) ($usageSummary['percent_used'] ?? 0) }}%;height:100%;background:#10b981;transition:width 0.3s ease;"></div>
                        </div>
                    </div>
                    <div class="mode-badge">
                        <div class="pulse-dot"></div>
                        <span id="model-display-name">{{ $activeModelLabel }}</span>
                    </div>
                </div>
            </div>

            <!-- Main Chat Pane -->
            <div class="chat-main">
                <!-- Gradient Header matching Reference Image -->
                <div class="chat-topbar">
                    <div class="topbar-left">
                        <div class="ai-icon-circle">
                            <x-ai_robot_art part="robot-avatar" class="w-9 h-9" />
                        </div>
                        <div>
                            <div class="topbar-title-row">
                                <span class="topbar-title">School ERP Assistant</span>
                                <span class="topbar-ai-pill">AI</span>
                            </div>
                            <div class="topbar-status">
                                <span class="topbar-g-badge">G</span>
                                <span>Powered by {{ $activeModelLabel }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="topbar-actions">
                        <button type="button" class="btn-header-icon" id="btn-theme-toggle" title="Toggle Light/Dark Mode">
                            <i class="fas fa-moon" id="theme-icon"></i>
                        </button>
                        <span class="topbar-divider"></span>
                        <button type="button" class="btn-header-icon" onclick="toggleKbFullscreen()" title="Expand / Full Screen">
                            <i class="fas fa-expand" id="kb-expand-icon"></i>
                        </button>
                        <span class="topbar-divider"></span>
                        <button type="button" class="btn-header-icon" onclick="startNewChat()" title="New Chat">
                            <i class="fas fa-plus"></i>
                        </button>
                        <button type="button" id="kb-history-btn" class="header-user-avatar" onclick="toggleKbHistoryPanel()" title="Profile &amp; Chat History" aria-expanded="false">
                            <span>{{ $kbInitials }}</span>
                            <span class="header-user-online"><i class="fas fa-history"></i></span>
                        </button>
                    </div>
                </div>

                <div style="position:relative;flex:1;min-height:0;display:flex;flex-direction:column;overflow:hidden;">
                    <!-- Profile Chat History Drawer -->
                    <div id="kb-history-panel" class="kb-history-panel" style="display:none;">
                        <div class="kb-history-header">
                            <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                                <div style="width:36px;height:36px;border-radius:9999px;background:linear-gradient(135deg,#2563eb,#4f46e5);color:#fff;font-weight:800;font-size:0.85rem;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    {{ $kbInitials }}
                                </div>
                                <div style="min-width:0;">
                                    <div style="font-size:0.9rem;font-weight:800;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $kbUser->name ?? 'School Admin' }}</div>
                                    <div style="font-size:0.75rem;color:var(--text-muted);display:flex;align-items:center;gap:6px;">
                                        <i class="fas fa-history" style="color:#2563eb;"></i>
                                        <span>Chat History</span>
                                    </div>
                                </div>
                            </div>
                            <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                                <button type="button" onclick="startNewChat(); toggleKbHistoryPanel(false);" style="padding:6px 12px;border-radius:9999px;border:none;background:#2563eb;color:#fff;font-size:0.76rem;font-weight:700;cursor:pointer;">
                                    + New Chat
                                </button>
                                <button type="button" onclick="toggleKbHistoryPanel(false)" title="Close history" style="width:30px;height:30px;border-radius:8px;border:1px solid var(--border-main);background:transparent;color:var(--text-muted);cursor:pointer;display:flex;align-items:center;justify-content:center;">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                        <div id="kb-history-list" class="kb-history-list">
                            <div style="text-align:center;color:var(--text-muted);font-size:0.84rem;padding:24px;">Loading chat history...</div>
                        </div>
                    </div>

                <!-- Scrollable Conversation Feed -->
                <div class="chat-messages" id="chat-messages">
                    <div class="welcome-screen" id="welcome-screen">
                        <div class="hero-welcome-card">
                            <div style="flex-shrink:0;">
                                <x-ai_robot_art part="robot-hero" class="w-24 h-24" />
                            </div>
                            <div class="hero-copy">
                                <div class="welcome-title">Hello, {{ $kbUser->name ?? 'School Admin' }}! 👋</div>
                                <p class="welcome-subtitle">I'm your AI assistant. Ask me anything about your school ERP system.</p>
                            </div>
                            <div class="d-none d-md-block" style="flex-shrink:0;margin:-8px -10px -18px 0;">
                                <x-ai_robot_art part="school-hero" class="w-36 h-24" />
                            </div>
                        </div>

                        <div class="suggestion-chips">
                            <div class="suggestion-chip" onclick="sendSuggestion(this)">
                                📊 Today's attendance summary
                            </div>
                            @can('fees.view')
                            <div class="suggestion-chip" onclick="sendSuggestion(this)">
                                💰 Income report banao
                            </div>
                            <div class="suggestion-chip" onclick="sendSuggestion(this)">
                                📑 Fee defaulters report banao
                            </div>
                            @endcan
                            <div class="suggestion-chip" onclick="sendSuggestion(this)">
                                👨‍🎓 Students list batao
                            </div>
                            <div class="suggestion-chip" onclick="sendSuggestion(this)">
                                🎓 How to add new student?
                            </div>
                            <div class="suggestion-chip" onclick="sendSuggestion(this)">
                                🪪 Students ID card kaise print kare?
                            </div>
                            @if(\App\Support\ModuleAccess::isUnrestricted(auth()->user()) || \App\Support\ModuleAccess::allows(auth()->user(), 'students', 'create'))
                            <div class="suggestion-chip" onclick="sendSuggestion(this)">
                                📥 Generate student import Excel file
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Thinking Pill -->
                <div class="typing-area">
                    <div class="typing-indicator" id="typing-indicator">
                        <div class="msg-avatar" style="width:28px;height:28px;background:#fff;border:1px solid #cbdcf8;">
                            <x-ai_robot_art part="robot-avatar" class="w-5 h-5" />
                        </div>
                        <div class="typing-pill">
                            <div class="typing-dots">
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>
                            <span style="color:var(--text-muted);font-size:0.78rem;font-weight:600;">Thinking...</span>
                        </div>
                    </div>
                </div>

                <!-- Composer Dock -->
                <div class="chat-input-area">
                    <div id="kb-file-pill" style="display:none;align-items:center;justify-content:space-between;gap:8px;padding:6px 12px;margin-bottom:8px;border-radius:10px;background:#d1fae5;border:1px solid #6ee7b7;color:#064e3b;font-size:0.78rem;font-weight:600;">
                        <span><i class="fas fa-file-excel" style="margin-right:6px;"></i><span id="kb-file-name"></span></span>
                        <button type="button" onclick="clearKbSelectedFile()" style="background:none;border:none;color:#064e3b;cursor:pointer;font-weight:700;">&times;</button>
                    </div>
                    <div class="input-wrapper">
                        <input type="file" id="chat-file-input" accept=".xlsx,.csv" style="display:none;" onchange="handleKbFileSelect(this)">
                        <button type="button" onclick="document.getElementById('chat-file-input').click()" title="Attach Excel (.xlsx / .csv)" style="background:transparent;border:none;color:var(--text-muted);width:32px;height:32px;border-radius:9999px;cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="fas fa-paperclip"></i>
                        </button>
                        <textarea id="chat-input" rows="1" placeholder="Ask anything about your school ERP..."></textarea>
                        <button type="button" class="btn-send-ai" id="btn-send" onclick="sendMessage()" title="Send Message" style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: #ffffff;">
                            <i class="fas fa-paper-plane" style="color:#ffffff;"></i>
                        </button>
                    </div>

                    <div class="composer-toolbar" style="justify-content:flex-end;">
                        <div class="live-ai-pill">
                            <span style="width:9px;height:9px;border-radius:9999px;background:{{ $aiEnabled ? '#10b981' : '#f59e0b' }};display:inline-block;"></span>
                            <span>{{ $aiEnabled ? 'Live AI Connected' : 'Fallback Mode' }}</span>
                        </div>
                    </div>
                </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let currentConversationId = null;
    const csrfToken = '{{ csrf_token() }}';
    const chatInput = document.getElementById('chat-input');
    const chatMessages = document.getElementById('chat-messages');
    const typingIndicator = document.getElementById('typing-indicator');
    const welcomeScreen = document.getElementById('welcome-screen');
    const btnSend = document.getElementById('btn-send');
    const container = document.getElementById('chatbot-container');

    // Theme toggler (Light Mode default matching design)
    const btnThemeToggle = document.getElementById('btn-theme-toggle');
    const themeIcon = document.getElementById('theme-icon');

    if (localStorage.getItem('kb_ai_theme') === 'dark') {
        container.classList.remove('light-mode');
        themeIcon.className = 'fas fa-sun';
    } else {
        container.classList.add('light-mode');
        themeIcon.className = 'fas fa-moon';
    }

    btnThemeToggle.addEventListener('click', () => {
        container.classList.toggle('light-mode');
        const isLight = container.classList.contains('light-mode');
        localStorage.setItem('kb_ai_theme', isLight ? 'light' : 'dark');
        themeIcon.className = isLight ? 'fas fa-moon' : 'fas fa-sun';
    });

    function toggleKbFullscreen() {
        container.classList.toggle('is-fullscreen');
        const ic = document.getElementById('kb-expand-icon');
        if (ic) {
            ic.className = container.classList.contains('is-fullscreen') ? 'fas fa-compress' : 'fas fa-expand';
        }
    }

    function sendSuggestion(chip) {
        const text = chip.innerText.replace(/^[^\w\s]+/, '').trim();
        chatInput.value = text;
        sendMessage();
    }

    chatInput.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });

    chatInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    function toggleKbHistoryPanel(forceState) {
        const panel = document.getElementById('kb-history-panel');
        const btn = document.getElementById('kb-history-btn');
        if (!panel) return;
        const isClosed = panel.style.display === 'none' || panel.style.display === '';
        const willShow = typeof forceState === 'boolean' ? forceState : isClosed;
        panel.style.display = willShow ? 'flex' : 'none';
        if (btn) btn.setAttribute('aria-expanded', willShow ? 'true' : 'false');
        if (willShow) loadKbHistoryList();
    }

    async function loadKbHistoryList() {
        const listEl = document.getElementById('kb-history-list');
        if (!listEl) return;
        listEl.innerHTML = '<div style="text-align:center;color:var(--text-muted);font-size:0.84rem;padding:24px;"><i class="fas fa-spinner fa-spin" style="margin-right:6px;"></i>Loading chat history...</div>';
        try {
            const res = await fetch("{{ route('school.help-center.chatbot.conversations') }}", {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) throw new Error('Request failed');
            const data = await res.json();
            const items = Array.isArray(data.conversations) ? data.conversations : [];
            if (items.length === 0) {
                listEl.innerHTML = '<div style="text-align:center;color:var(--text-muted);font-size:0.84rem;padding:32px;">No previous chats yet. Ask a question to start a conversation!</div>';
                return;
            }
            listEl.innerHTML = items.map(c => {
                const isActive = String(currentConversationId || '') === String(c.id);
                const title = escapeHtml(c.title || 'Untitled Chat');
                const snippet = escapeHtml((c.last_message || '').substring(0, 90));
                const time = escapeHtml(c.created_at || 'Recently');
                return `
                    <button type="button" class="kb-history-card ${isActive ? 'active' : ''}" onclick="openKbHistoryConversation(${Number(c.id)})">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                            <span style="font-size:0.86rem;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${title}</span>
                            <span style="font-size:0.72rem;color:var(--text-muted);flex-shrink:0;">${time}</span>
                        </div>
                        ${snippet ? `<div style="font-size:0.78rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:4px;">${snippet}</div>` : ''}
                    </button>
                `;
            }).join('');
        } catch (e) {
            listEl.innerHTML = '<div style="text-align:center;color:#ef4444;font-size:0.84rem;padding:24px;">Could not load chat history.</div>';
        }
    }

    async function openKbHistoryConversation(id) {
        toggleKbHistoryPanel(false);
        const sidebarItem = document.querySelector(`.conversation-item[data-id="${id}"]`);
        await loadConversation(id, sidebarItem);
    }

    function setKbWelcomeVisible(visible) {
        if (!welcomeScreen) return;
        welcomeScreen.style.display = visible ? 'flex' : 'none';
    }

    function clearKbMessageNodes() {
        chatMessages.querySelectorAll(':scope > .message').forEach(el => el.remove());
    }

    function startNewChat() {
        currentConversationId = null;
        clearKbMessageNodes();
        clearKbSelectedFile();
        toggleKbHistoryPanel(false);
        setKbWelcomeVisible(true);
        document.querySelectorAll('.conversation-item').forEach(el => el.classList.remove('active'));
        if (chatInput) chatInput.focus();
    }

    function escapeHtml(str) {
        return window.erpAiEscapeHtml ? window.erpAiEscapeHtml(str) : String(str);
    }

    function updateUsageDisplay(usage) {
        if (!usage) return;
        const textEl = document.getElementById('usage-text');
        const barEl = document.getElementById('usage-bar');
        if (textEl) {
            textEl.textContent = usage.is_unlimited
                ? `${Number(usage.total_tokens_today || 0).toLocaleString()} / ∞`
                : `${Number(usage.total_tokens_today || 0).toLocaleString()} / ${Number(usage.daily_limit || 0).toLocaleString()}`;
        }
        if (barEl) {
            barEl.style.width = `${Math.min(100, Number(usage.percent_used || 0))}%`;
        }
    }

    function appendMessage(sender, text) {
        setKbWelcomeVisible(false);

        const timeStr = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        const msgDiv = document.createElement('div');
        msgDiv.className = `message ${sender === 'user' ? 'user-msg' : 'assistant-msg'}`;

        const avatar = document.createElement('div');
        avatar.className = 'msg-avatar';
        avatar.innerHTML = sender === 'user'
            ? '<i class="fas fa-user"></i>'
            : `<svg viewBox="0 0 64 64" width="24" height="24" fill="none"><rect x="11" y="12" width="42" height="40" rx="16" fill="#e0edff" stroke="#93c5fd" stroke-width="2"/><rect x="17" y="21" width="30" height="21" rx="9" fill="#0f172a"/><circle cx="26" cy="31" r="3" fill="#38bdf8"/><circle cx="38" cy="31" r="3" fill="#38bdf8"/><path d="M27 37C29 39 35 39 37 37" stroke="#38bdf8" stroke-width="2.2" stroke-linecap="round"/></svg>`;

        const col = document.createElement('div');
        col.className = 'msg-col';

        const bubble = document.createElement('div');
        bubble.className = 'msg-bubble';
        bubble.innerHTML = sender === 'user'
            ? escapeHtml(text).replace(/\n/g, '<br>')
            : window.erpAiFormatRichHtml(text);

        const meta = document.createElement('div');
        meta.className = 'msg-meta';
        if (sender === 'user') {
            meta.innerHTML = `${timeStr} <i class="fas fa-check-double" style="color:#2563eb;"></i>`;
        } else {
            meta.textContent = timeStr;
        }

        col.appendChild(bubble);
        col.appendChild(meta);

        msgDiv.appendChild(avatar);
        msgDiv.appendChild(col);
        chatMessages.appendChild(msgDiv);

        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    const chatFileInput = document.getElementById('chat-file-input');
    const kbFilePill = document.getElementById('kb-file-pill');
    const kbFileName = document.getElementById('kb-file-name');

    function handleKbFileSelect(input) {
        const file = input && input.files && input.files[0];
        if (!file) {
            clearKbSelectedFile();
            return;
        }
        if (kbFileName) kbFileName.textContent = file.name;
        if (kbFilePill) kbFilePill.style.display = 'flex';
    }

    function clearKbSelectedFile() {
        if (chatFileInput) chatFileInput.value = '';
        if (kbFileName) kbFileName.textContent = '';
        if (kbFilePill) kbFilePill.style.display = 'none';
    }

    async function sendMessage() {
        const text = chatInput.value.trim();
        const file = chatFileInput && chatFileInput.files && chatFileInput.files[0] ? chatFileInput.files[0] : null;
        if (!text && !file) return;

        appendMessage('user', file ? `📎 ${file.name}${text ? '\n' + text : ''}` : text);
        chatInput.value = '';
        chatInput.style.height = 'auto';
        btnSend.disabled = true;
        typingIndicator.style.display = 'flex';
        chatMessages.scrollTop = chatMessages.scrollHeight;

        try {
            let res;
            if (file) {
                const formData = new FormData();
                formData.append('message', text || 'Import students from Excel');
                if (currentConversationId) formData.append('conversation_id', currentConversationId);
                formData.append('file', file);
                res = await fetch("{{ route('school.help-center.chatbot.message') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: formData
                });
                clearKbSelectedFile();
            } else {
                res = await fetch("{{ route('school.help-center.chatbot.message') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        message: text,
                        conversation_id: currentConversationId
                    })
                });
            }

            const data = await res.json();
            typingIndicator.style.display = 'none';
            btnSend.disabled = false;

            if (data.usage) {
                updateUsageDisplay(data.usage);
            }

            if (data.success) {
                appendMessage('assistant', data.response);
                if (data.conversation_id) {
                    currentConversationId = data.conversation_id;
                    updateConversationList(data.conversation_id, text || (file ? file.name : 'Chat'));
                }
            } else {
                appendMessage('assistant', data.reply || data.response || 'Sorry, I encountered an issue while retrieving that information. Please try again.');
            }
        } catch (err) {
            typingIndicator.style.display = 'none';
            btnSend.disabled = false;
            appendMessage('assistant', 'Connection error. Please ensure you are connected to the network.');
        }
    }

    function updateConversationList(convId, firstMsg) {
        let existing = document.querySelector(`.conversation-item[data-id="${convId}"]`);
        if (!existing) {
            const list = document.getElementById('conversation-list');
            const item = document.createElement('div');
            item.className = 'conversation-item active';
            item.setAttribute('data-id', convId);
            item.onclick = function() { loadConversation(convId, this); };
            item.innerHTML = `
                <div class="conv-title">${escapeHtml((firstMsg || '').substring(0, 30))}</div>
                <div class="conv-time">Just now</div>
            `;
            list.insertBefore(item, list.firstChild);
        }
    }

    async function loadConversation(id, element) {
        currentConversationId = id;
        toggleKbHistoryPanel(false);
        setKbWelcomeVisible(false);
        document.querySelectorAll('.conversation-item').forEach(el => el.classList.remove('active'));
        const targetItem = element || document.querySelector(`.conversation-item[data-id="${id}"]`);
        if (targetItem) targetItem.classList.add('active');

        try {
            const res = await fetch(`{{ url('/school/knowledge-base/chatbot/conversations') }}/${id}`);
            const data = await res.json();
            if (data.success && data.conversation) {
                clearKbMessageNodes();
                const msgs = Array.isArray(data.conversation.messages) ? data.conversation.messages : [];
                if (msgs.length === 0) {
                    setKbWelcomeVisible(false);
                    return;
                }
                setKbWelcomeVisible(false);
                msgs.forEach(m => {
                    appendMessage(m.role === 'user' ? 'user' : 'assistant', m.content);
                });
            }
        } catch (e) {
            console.error('Error loading thread', e);
        }
    }
</script>
@endsection
