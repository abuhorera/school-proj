<div class="ct-head">
    <div class="ct-title">
        <h3 class="text-xl font-bold text-slate-800">{{ $title ?? 'Canteen & Cashless Campus' }}</h3>
        <p class="text-xs text-slate-500">{{ $subtitle ?? 'Today at every counter — ' . date('l, d M Y') }}</p>
    </div>
    <div class="ct-head-actions">
        <a class="btn" href="{{ route('canteen.wallets') }}"><i class="fas fa-wallet mr-1"></i> Wallets</a>
        <a class="btn btn-solid" href="{{ route('canteen.pos') }}" target="_blank"><i class="fas fa-cash-register mr-1"></i> Open POS</a>
    </div>
</div>

<nav aria-label="Canteen" class="ct-tabs ct-noprint">
    <a class="ct-tab {{ request()->routeIs('canteen.dashboard') ? 'active' : '' }}" href="{{ route('canteen.dashboard') }}">
        <i class="fas fa-chart-pie"></i> Dashboard
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.pos') ? 'active' : '' }}" href="{{ route('canteen.pos') }}" target="_blank">
        <i class="fas fa-cash-register"></i> POS
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.wallets*') ? 'active' : '' }}" href="{{ route('canteen.wallets') }}">
        <i class="fas fa-wallet"></i> Wallets
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.transactions') ? 'active' : '' }}" href="{{ route('canteen.transactions') }}">
        <i class="fas fa-exchange-alt"></i> Transactions
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.topups') ? 'active' : '' }}" href="{{ route('canteen.topups') }}">
        <i class="fas fa-arrow-circle-up"></i> Top-ups
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.refunds') ? 'active' : '' }}" href="{{ route('canteen.refunds') }}">
        <i class="fas fa-undo"></i> Refunds
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.leavers') ? 'active' : '' }}" href="{{ route('canteen.leavers') }}">
        <i class="fas fa-user-minus"></i> Leavers
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.products*') ? 'active' : '' }}" href="{{ route('canteen.products') }}">
        <i class="fas fa-utensils"></i> Menu & Products
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.stock*') ? 'active' : '' }}" href="{{ route('canteen.stock') }}">
        <i class="fas fa-boxes"></i> Stock
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.outlets*') ? 'active' : '' }}" href="{{ route('canteen.outlets') }}">
        <i class="fas fa-store"></i> Outlets & Cashiers
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.shifts*') ? 'active' : '' }}" href="{{ route('canteen.shifts') }}">
        <i class="fas fa-clock"></i> Shifts & Day Sheet
        @php $openShiftsCount = \App\Models\CanteenShift::where('status', 'open')->count(); @endphp
        @if($openShiftsCount > 0)
            <span class="badge badge-success ml-1" style="background:#10b981; color:#fff; padding:2px 6px; border-radius:10px; font-size:11px;">{{ $openShiftsCount }}</span>
        @endif
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.reports*') ? 'active' : '' }}" href="{{ route('canteen.reports') }}">
        <i class="fas fa-chart-line"></i> Canteen 360
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.accounts*') ? 'active' : '' }}" href="{{ route('canteen.accounts') }}">
        <i class="fas fa-book"></i> Accounts
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.settlements*') ? 'active' : '' }}" href="{{ route('canteen.settlements') }}">
        <i class="fas fa-handshake"></i> Settlements
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.settings*') ? 'active' : '' }}" href="{{ route('canteen.settings') }}">
        <i class="fas fa-cog"></i> Settings
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.guide') ? 'active' : '' }}" href="{{ route('canteen.guide') }}">
        <i class="fas fa-question-circle"></i> Guide
    </a>
    <a class="ct-tab {{ request()->routeIs('canteen.myWallet') ? 'active' : '' }}" href="{{ route('canteen.myWallet') }}">
        <i class="fas fa-id-card"></i> My Wallet
    </a>
</nav>

@if(session('success'))
    <div class="alert alert-success mt-3 mb-3 p-3 rounded" style="background:#d1fae5; border:1px solid #6ee7b7; color:#065f46; font-size:13px;">
        <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger mt-3 mb-3 p-3 rounded" style="background:#fee2e2; border:1px solid #fca5a5; color:#991b1b; font-size:13px;">
        <i class="fas fa-exclamation-circle mr-1"></i> {{ session('error') }}
    </div>
@endif

