<style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap');
    :root {
        --al-navy: #0b1a3d;
        --al-muted: #64748b;
        --al-border: #e2e8f0;
        --al-accent: #ff8c00;
        --al-accent-grad: linear-gradient(135deg, #feb64e 0%, #ff8c00 100%);
        --tpl-primary: #ff8c00;
        --tpl-primary-soft: #fff3e6;
        --tpl-primary-border: #fed7aa;
        --tpl-blue: #0284c7;
        --tpl-blue-soft: #e0f2fe;
        --tpl-violet: #7c3aed;
        --tpl-violet-soft: #ede9fe;
        --tpl-green: #16a34a;
        --tpl-green-soft: #dcfce7;
        --tpl-amber: #d97706;
        --tpl-amber-soft: #fef3c7;
        --tpl-red: #dc2626;
        --tpl-red-soft: #fee2e2;
        --tpl-text: #0f172a;
        --tpl-text-2: #334155;
        --tpl-text-3: #64748b;
        --tpl-border: #e2e8f0;
        --tpl-divider: #f1f5f9;
        --tpl-radius: 12px;
        --tpl-grad: linear-gradient(135deg, #0b1a3d 0%, #1e3a8a 100%);
    }

    .al-head { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; padding-top: 8px; margin-bottom: 18px; }
    .al-head-title { min-width: 0; }
    .al-head-title h3 { font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 700; color: var(--al-navy); font-size: 1.5rem; margin: 0 0 4px; letter-spacing: -.01em; }
    .al-head-title p { color: var(--al-muted); font-size: .9rem; margin: 0; }
    .al-head-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .al-head-actions form { margin: 0; }
    .al-head-actions .btn {
        background: #fff; border: 1px solid var(--al-border); color: var(--al-navy) !important;
        font-weight: 600; border-radius: 8px; padding: 8px 16px; font-size: .88rem;
    }
    .al-head-actions .btn:hover { background: #f8fafc; }

    .al-head-actions .btn.btn-solid, .content .tpl-btn-primary {
        background: var(--al-accent-grad) !important; border: none !important; color: #fff !important;
        box-shadow: 0 4px 6px -1px rgba(255, 140, 0, .2);
    }
    .al-head-actions .btn.btn-solid:hover, .content .tpl-btn-primary:hover { background: var(--al-accent) !important; filter: none; }

    .al-tabs {
        display: flex; gap: 22px; border-bottom: 1px solid var(--al-border); margin-bottom: 8px;
        overflow-x: auto; scrollbar-width: none;
    }
    .al-tabs::-webkit-scrollbar { display: none; }
    .al-tab {
        position: relative; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;
        padding: 10px 4px; color: var(--al-muted) !important; font-weight: 500; font-size: .95rem; text-decoration: none !important;
    }
    .al-tab i { font-size: .85em; opacity: .85; }
    .al-tab:hover { color: var(--al-navy) !important; }
    .al-tab.active { color: var(--al-navy) !important; font-weight: 600; }
    .al-tab.active::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 2px; background: var(--al-navy); }

    .tpl-card { background: #fff; border-radius: 12px; border: 1px solid var(--al-border); box-shadow: 0 4px 20px rgba(0, 0, 0, .04); margin-bottom: 20px; }
    .tpl-card-head { padding: 14px 18px; border-bottom: 1px solid var(--tpl-border); display: flex; align-items: center; justify-content: space-between; }
    .tpl-card-title { font-family: 'Plus Jakarta Sans', sans-serif; color: var(--al-navy); font-weight: 700; margin: 0; font-size: 1rem; }
    .tpl-card-body { padding: 18px; }
    .tpl-card-foot { padding: 12px 18px; background: #fafafa; border-top: 1px solid var(--tpl-border); border-bottom-left-radius: 12px; border-bottom-right-radius: 12px; }

    .tpl-chip { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
    .tpl-chip.is-green { background: var(--tpl-green-soft); color: var(--tpl-green); }
    .tpl-chip.is-blue { background: var(--tpl-blue-soft); color: var(--tpl-blue); }
    .tpl-chip.is-muted { background: #f1f5f9; color: var(--tpl-text-3); }
    .tpl-chip.is-amber { background: var(--tpl-amber-soft); color: var(--tpl-amber); }
    .tpl-chip.is-red { background: var(--tpl-red-soft); color: var(--tpl-red); }

    .tpl-btn-ghost { background: #fff; border: 1px solid var(--al-border); color: var(--tpl-text-2) !important; border-radius: 8px; font-weight: 600; }
    .tpl-btn-ghost:hover { background: #f8fafc; }
    .tpl-icon-btn { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; border: 1px solid var(--al-border); color: var(--tpl-text-2); background: #fff; margin-left: 4px; }
    .tpl-icon-btn:hover { background: #f1f5f9; color: var(--al-navy); }

    /* Empty state */
    .tpl-empty { text-align: center; padding: 40px 20px; }
    .tpl-empty-ico { font-size: 44px; color: #cbd5e1; margin-bottom: 12px; }
    .tpl-empty-title { font-weight: 700; font-size: 16px; color: var(--tpl-text); margin-bottom: 6px; }
    .tpl-empty-sub { font-size: 13px; color: var(--tpl-text-3); max-width: 460px; margin: 0 auto; }

    /* Flash Messages */
    .al-flash { border-radius: 10px; padding: 12px 16px; font-size: 14px; margin-bottom: 16px; display: flex; align-items: center; gap: 10px; }
    .al-flash-success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
    .al-flash-info { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }

    @media (max-width: 767.98px) { .al-head-title h3 { font-size: 1.25rem; } .al-tabs { gap: 16px; } }
</style>

<div class="content-header pb-0">
    <div class="container-fluid">
        <div class="al-head">
            <div class="al-head-title">
                <h3>Alumni Management</h3>
                <p>Every former pupil in one register, built from your graduating batches — plus reunions and events.</p>
            </div>
            <div class="al-head-actions">
                @if(request()->routeIs('alumni.dashboard'))
                    <a class="btn" href="{{ route('alumni.index') }}"><i class="fas fa-address-book mr-1"></i> Directory</a>
                    <a class="btn btn-solid" href="{{ route('alumni.create') }}"><i class="fas fa-plus mr-1"></i> Add alumnus</a>
                @elseif(request()->routeIs('alumni.index'))
                    <a class="btn" href="{{ route('alumni.export') }}"><i class="fas fa-file-csv mr-1"></i> Export CSV</a>
                    <a class="btn btn-solid" href="{{ route('alumni.create') }}"><i class="fas fa-plus mr-1"></i> Add alumnus</a>
                @elseif(request()->routeIs('alumni.events'))
                    <a class="btn btn-solid" href="{{ route('alumni.events.create') }}"><i class="fas fa-plus mr-1"></i> New event</a>
                @else
                    <a class="btn" href="{{ route('alumni.index') }}"><i class="fas fa-address-book mr-1"></i> Directory</a>
                    <a class="btn btn-solid" href="{{ route('alumni.create') }}"><i class="fas fa-plus mr-1"></i> Add alumnus</a>
                @endif
            </div>
        </div>

        <nav aria-label="Alumni sections" class="al-tabs">
            <a class="al-tab {{ request()->routeIs('alumni.dashboard') ? 'active' : '' }}" href="{{ route('alumni.dashboard') }}">
                <i class="fas fa-chart-pie"></i> Dashboard
            </a>
            <a class="al-tab {{ request()->routeIs('alumni.index', 'alumni.show', 'alumni.edit', 'alumni.create') ? 'active' : '' }}" href="{{ route('alumni.index') }}">
                <i class="fas fa-address-book"></i> Directory
            </a>
            <a class="al-tab {{ request()->routeIs('alumni.events*') ? 'active' : '' }}" href="{{ route('alumni.events') }}">
                <i class="fas fa-glass-cheers"></i> Events
            </a>
            <a class="al-tab {{ request()->routeIs('alumni.checkin') ? 'active' : '' }}" href="{{ route('alumni.checkin') }}">
                <i class="fas fa-qrcode"></i> Check-in
            </a>
            <a class="al-tab {{ request()->routeIs('alumni.guide') ? 'active' : '' }}" href="{{ route('alumni.guide') }}">
                <i class="fas fa-book-open"></i> Guide
            </a>
        </nav>
    </div>
</div>

