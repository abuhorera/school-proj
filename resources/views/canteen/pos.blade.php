<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>POS &middot; {{ $outlet->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/all.min.css') }}">
    <style>
        :root {
            --navy: #0b1a3d; --navy-2: #1e3a8a; --muted: #64748b; --border: #e2e8f0;
            --bg: #f1f5f9; --card: #ffffff; --accent: #ea580c; --accent-2: #f59e0b;
            --green: #16a34a; --red: #dc2626; --amber: #d97706;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; height: 100%; font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif; background: var(--bg); color: #0f172a; }
        body { display: flex; flex-direction: column; overflow: hidden; }
        button { font-family: inherit; cursor: pointer; }

        /* Top Bar */
        .bar {
            height: 60px; flex: 0 0 60px;
            background: linear-gradient(135deg, #0b1a3d 0%, #1e3a8a 100%);
            color: #fff; display: flex; align-items: center; gap: 12px; padding: 0 18px;
            box-shadow: 0 4px 16px rgba(11, 26, 61, 0.22); z-index: 15;
        }
        .bar .brand-ico {
            width: 36px; height: 36px; border-radius: 10px;
            background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);
            display: flex; align-items: center; justify-content: center; font-size: 16px;
            box-shadow: 0 4px 10px rgba(234, 88, 12, 0.35); flex: none;
        }
        .bar .where-wrap { min-width: 0; }
        .bar .where { font-weight: 800; font-size: 14.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; letter-spacing: -.01em; }
        .bar .who { color: #cbd5e1; font-size: 11.5px; white-space: nowrap; display: flex; align-items: center; gap: 6px; }
        .bar .pulse { width: 7px; height: 7px; border-radius: 50%; background: #4ade80; box-shadow: 0 0 0 3px rgba(74, 222, 128, .25); display: inline-block; }
        .bar .grow { flex: 1; }
        .bar .live {
            font-size: 12.5px; color: #e2e8f0; white-space: nowrap;
            background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.16);
            padding: 6px 12px; border-radius: 999px;
        }
        .bar .live b { color: #fff; font-variant-numeric: tabular-nums; }
        .bar a, .bar button.lnk {
            color: #fff; text-decoration: none; background: rgba(255,255,255,.12);
            border: 1px solid rgba(255,255,255,.15); border-radius: 10px;
            padding: 7px 12px; font-size: 12.5px; font-weight: 700; white-space: nowrap;
            display: inline-flex; align-items: center; gap: 6px; transition: background .15s;
        }
        .bar a:hover, .bar button.lnk:hover { background: rgba(255,255,255,.22); }
        .bar a.exit { background: rgba(239, 68, 68, .2); border-color: rgba(239, 68, 68, .35); }
        .bar a.exit:hover { background: rgba(239, 68, 68, .35); }

        .main { flex: 1; display: grid; grid-template-columns: minmax(0, 1fr) 430px; min-height: 0; }

        /* Menu side */
        .menu { display: flex; flex-direction: column; min-height: 0; padding: 14px 16px 0; }
        .menu-top { display: flex; gap: 10px; align-items: center; margin-bottom: 12px; }
        .cats { display: flex; gap: 8px; overflow-x: auto; flex: 1; scrollbar-width: none; padding: 2px 0; }
        .cats::-webkit-scrollbar { display: none; }
        .cat {
            border: 1px solid var(--border); background: #fff; color: var(--muted);
            padding: 8px 16px; border-radius: 999px; font-weight: 700; font-size: 13px; white-space: nowrap;
            transition: all .15s; box-shadow: 0 1px 2px rgba(15, 23, 42, .03);
        }
        .cat:hover { border-color: #cbd5e1; color: var(--navy); }
        .cat.on { background: var(--navy); color: #fff; border-color: var(--navy); box-shadow: 0 4px 10px rgba(11, 26, 61, .18); }
        .find-wrap { position: relative; width: 230px; flex: none; }
        .find-wrap i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 13px; pointer-events: none; }
        .find {
            width: 100%; border: 1px solid var(--border); border-radius: 11px;
            padding: 9px 12px 9px 34px; font-size: 13.5px; background: #fff; outline: none; transition: border-color .15s;
        }
        .find:focus { border-color: var(--navy-2); }

        .grid { flex: 1; overflow-y: auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(156px, 1fr)); gap: 12px; align-content: start; padding-bottom: 18px; }
        .tile {
            position: relative; background: var(--card); border: 1px solid var(--border);
            border-radius: 14px; padding: 0; text-align: left; overflow: hidden;
            display: flex; flex-direction: column; min-height: 158px; transition: all .15s;
            box-shadow: 0 2px 6px rgba(15, 23, 42, .03); user-select: none;
        }
        .tile:hover { box-shadow: 0 8px 20px rgba(15,23,42,.08); border-color: #cbd5e1; transform: translateY(-1px); }
        .tile:active { transform: scale(.98); }
        .tile.in-cart { border-color: #f59e0b; box-shadow: 0 0 0 2px rgba(245, 158, 11, .2); }
        .tile .img { height: 92px; background: #f8fafc center/cover no-repeat; display: flex; align-items: center; justify-content: center; color: #cbd5e1; font-size: 28px; border-bottom: 1px solid #f1f5f9; }
        .tile .body { padding: 9px 11px 10px; display: flex; flex-direction: column; gap: 3px; flex: 1; }
        .tile .nm { font-weight: 700; font-size: 13.5px; line-height: 1.25; color: var(--navy); }
        .tile .pr { font-weight: 800; font-size: 15px; color: #0f172a; margin-top: auto; padding-top: 4px; font-variant-numeric: tabular-nums; }
        .tile .meta { font-size: 11px; color: var(--muted); }
        .tile.out { opacity: .52; }
        .tile.out::after {
            content: "SOLD OUT"; position: absolute; top: 34px; left: 50%; transform: translateX(-50%);
            background: rgba(220, 38, 38, .92); color: #fff; padding: 3px 10px; border-radius: 999px;
            font-weight: 800; letter-spacing: .06em; font-size: 11px;
        }
        .tile.blocked { border-color: #fca5a5; background: #fef2f2; }
        .tile.blocked .nm::after { content: " · allergen blocked"; color: var(--red); font-weight: 700; font-size: 10.5px; }
        .tile .so { position: absolute; top: 6px; right: 6px; border: 1px solid rgba(15,23,42,.08); background: rgba(255,255,255,.94); border-radius: 8px; width: 28px; height: 28px; color: var(--muted); font-size: 11.5px; display: flex; align-items: center; justify-content: center; }
        .tile .so:hover { color: var(--red); background: #fff; }
        .tile .cbadge { position: absolute; top: 62px; right: 8px; min-width: 24px; height: 24px; padding: 0 7px; border-radius: 999px; background: linear-gradient(135deg, #f59e0b, #ea580c); color: #fff; font-size: 11.5px; font-weight: 800; display: flex; align-items: center; justify-content: center; box-shadow: 0 3px 8px rgba(234, 88, 12, .35); }
        .tile .stk { position: absolute; top: 6px; left: 6px; background: rgba(255,255,255,.94); border: 1px solid rgba(15,23,42,.06); border-radius: 8px; padding: 2px 7px; font-size: 10.5px; font-weight: 800; color: #334155; }
        .tile .stk.low { background: #fef3c7; color: #92400e; border-color: #fde68a; }
        .tile .stk.none { background: #fee2e2; color: #991b1b; border-color: #fecaca; }
        .mk { display: inline-block; width: 11px; height: 11px; border: 1.5px solid; border-radius: 2px; position: relative; vertical-align: -1px; margin-right: 4px; }
        .mk::after { content: ""; position: absolute; inset: 2px; border-radius: 50%; background: currentColor; }
        .mk.veg { color: var(--green); } .mk.nonveg { color: #b91c1c; } .mk.egg { color: var(--amber); } .mk.na { display: none; }

        /* Cart side */
        .side { background: #fff; border-left: 1px solid var(--border); display: flex; flex-direction: column; min-height: 0; box-shadow: -4px 0 18px rgba(15,23,42,.04); }
        .buyer { padding: 14px 16px; border-bottom: 1px solid var(--border); position: relative; background: #fafbfc; }
        .scan { display: flex; gap: 8px; align-items: center; }
        .scan input { flex: 1; border: 2px solid var(--border); border-radius: 12px; padding: 10px 14px; font-size: 14px; outline: none; background: #fff; transition: border-color .15s; }
        .scan input:focus { border-color: var(--accent); }
        .scan .led { width: 10px; height: 10px; border-radius: 50%; background: var(--green); flex: none; box-shadow: 0 0 0 3px #dcfce7; }
        .scan .led.off { background: #cbd5e1; box-shadow: none; }

        .results { position: absolute; left: 16px; right: 16px; top: 62px; background: #fff; border: 1px solid var(--border); border-radius: 12px; box-shadow: 0 14px 32px rgba(15,23,42,.16); z-index: 25; max-height: 320px; overflow-y: auto; display: none; }
        .results button { display: flex; width: 100%; gap: 10px; align-items: center; padding: 10px 12px; border: 0; background: #fff; text-align: left; border-bottom: 1px solid #f1f5f9; }
        .results button:hover, .results button.hl { background: #fff7ed; }
        .av { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; background: #e0e7ff; color: #3730a3; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: 12.5px; flex: none; }
        .results b { display: block; font-size: 13.5px; color: var(--navy); }
        .results small { color: var(--muted); font-size: 11.5px; }

        .card { display: none; margin-top: 12px; border: 1px solid var(--border); background: #fff; border-radius: 14px; padding: 12px; box-shadow: 0 2px 8px rgba(15,23,42,.04); }
        .card.show { display: block; }
        .card .row1 { display: flex; gap: 12px; align-items: center; }
        .card .av-lg { width: 72px; height: 72px; border-radius: 14px; object-fit: cover; background: #e0e7ff; color: #1e3a8a; flex: 0 0 72px; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 22px; }
        .card .nm { font-weight: 800; font-size: 15.5px; color: var(--navy); line-height: 1.2; }
        .card .sub { color: var(--muted); font-size: 12px; margin-top: 2px; }
        .card .bal { font-size: 20px; font-weight: 800; margin-top: 4px; font-variant-numeric: tabular-nums; }
        .card .lim { font-size: 11.5px; color: var(--muted); }
        .card .x { margin-left: auto; align-self: flex-start; border: 0; background: #f1f5f9; border-radius: 8px; width: 28px; height: 28px; color: var(--muted); }
        .card .x:hover { background: #e2e8f0; color: var(--navy); }
        .warn { margin-top: 8px; border-radius: 10px; padding: 8px 10px; font-size: 12.5px; font-weight: 600; }
        .warn.red { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .warn.amber { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
        .confirm { margin-top: 8px; display: flex; gap: 8px; }
        .confirm button { flex: 1; border: 0; border-radius: 10px; padding: 9px; font-weight: 700; font-size: 13px; }
        .confirm .yes { background: var(--green); color: #fff; }
        .confirm .no { background: #f1f5f9; color: #334155; }
        .tag { display: inline-block; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; border-radius: 6px; padding: 2px 6px; margin-left: 6px; vertical-align: 1px; }
        .tag.ok { background: #dcfce7; color: #166534; } .tag.chk { background: #fef3c7; color: #92400e; }

        .lines { flex: 1; overflow-y: auto; padding: 6px 16px; }
        .empty { color: var(--muted); text-align: center; padding: 40px 10px; font-size: 13.5px; }
        .ln { display: grid; grid-template-columns: 1fr auto auto auto; gap: 8px; align-items: center; padding: 10px 0; border-bottom: 1px dashed var(--border); }
        .ln .n { font-weight: 700; font-size: 13.5px; color: var(--navy); }
        .ln .u { font-size: 11.5px; color: var(--muted); }
        .qty { display: flex; align-items: center; gap: 4px; }
        .qty button { width: 30px; height: 30px; border-radius: 8px; border: 1px solid var(--border); background: #fff; font-size: 15px; font-weight: 700; color: var(--navy); }
        .qty button:hover { background: #f8fafc; }
        .qty span { min-width: 24px; text-align: center; font-weight: 800; font-size: 13.5px; font-variant-numeric: tabular-nums; }
        .ln .t { font-weight: 800; font-size: 13.5px; min-width: 66px; text-align: right; font-variant-numeric: tabular-nums; }
        .ln .rm { border: 0; background: transparent; color: #94a3b8; width: 22px; height: 22px; border-radius: 6px; font-size: 12px; }
        .ln .rm:hover { color: var(--red); background: #fee2e2; }

        .foot { border-top: 1px solid var(--border); padding: 12px 16px 14px; background: #fff; }
        .sum { display: flex; justify-content: space-between; font-size: 13px; color: var(--muted); margin-bottom: 4px; }
        .sum.total { color: var(--navy); font-size: 21px; font-weight: 900; margin: 6px 0 10px; }
        .sum b { font-variant-numeric: tabular-nums; }
        .pay { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
        .pay button { border: 1px solid var(--border); background: #fff; border-radius: 12px; padding: 10px 6px; font-weight: 700; font-size: 13px; color: var(--navy); transition: all .15s; }
        .pay button:hover:not(:disabled) { border-color: #94a3b8; background: #f8fafc; }
        .pay button i { display: block; font-size: 16px; margin-bottom: 4px; }
        .pay button.wallet {
            grid-column: 1 / -1;
            background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);
            color: #fff; border: 0; font-size: 15.5px; padding: 13px;
            box-shadow: 0 6px 14px rgba(234, 88, 12, .28);
        }
        .pay button.wallet i { display: inline; margin: 0 6px 0 0; }
        .pay button:disabled { opacity: .42; cursor: not-allowed; box-shadow: none; }

        .tools { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; margin-top: 9px; }
        .tools button {
            border: 1px solid #e2e8f0; background: #f8fafc; color: #334155;
            border-radius: 10px; padding: 8px 6px; font-size: 12px; font-weight: 700;
            display: inline-flex; align-items: center; justify-content: center; gap: 5px;
        }
        .tools button:hover:not(:disabled) { background: #e2e8f0; color: var(--navy); }
        .tools button:disabled { opacity: .45; cursor: not-allowed; }
        .tools button.has-disc { background: #fef3c7; border-color: #fde68a; color: #92400e; }

        /* Modal + toast */
        .mask { position: fixed; inset: 0; background: rgba(15,23,42,.5); backdrop-filter: blur(2px); display: none; align-items: center; justify-content: center; z-index: 50; }
        .mask.show { display: flex; }
        .modal { background: #fff; border-radius: 18px; width: 430px; max-width: calc(100vw - 32px); padding: 22px; box-shadow: 0 24px 54px rgba(0,0,0,.28); }
        .modal h3 { margin: 0 0 12px; color: var(--navy); font-size: 18px; font-weight: 800; }
        .modal label { display: block; font-size: 11.5px; font-weight: 700; color: var(--muted); margin: 10px 0 4px; text-transform: uppercase; letter-spacing: .04em; }
        .modal input, .modal select { width: 100%; border: 1px solid var(--border); border-radius: 10px; padding: 11px 12px; font-size: 15px; outline: none; }
        .modal input:focus { border-color: var(--navy-2); }
        .modal .big { font-size: 26px; font-weight: 800; text-align: center; letter-spacing: .3em; }
        .modal .act { display: flex; gap: 8px; margin-top: 16px; }
        .modal .act button { flex: 1; border: 0; border-radius: 10px; padding: 12px; font-weight: 700; font-size: 14px; }
        .modal .go { background: var(--navy); color: #fff; } .modal .cancel { background: #f1f5f9; color: #334155; }
        .modal .hint { font-size: 12.5px; color: var(--muted); margin-top: 6px; }
        .modal .change { font-size: 19px; font-weight: 800; color: var(--green); text-align: right; margin-top: 8px; }
        .quick { display: flex; gap: 6px; margin-top: 8px; flex-wrap: wrap; }
        .quick button { border: 1px solid var(--border); background: #fff; border-radius: 8px; padding: 6px 10px; font-weight: 700; font-size: 12.5px; }
        .toast { position: fixed; bottom: 22px; left: 50%; transform: translateX(-50%); background: var(--navy); color: #fff; padding: 11px 18px; border-radius: 12px; font-weight: 700; font-size: 13.5px; z-index: 60; display: none; max-width: 90vw; box-shadow: 0 12px 30px rgba(0,0,0,.28); }
        .toast.err { background: var(--red); }
        .toast.ok { background: var(--green); }
        .recent { max-height: 60vh; overflow-y: auto; }
        .recent .r { display: grid; grid-template-columns: 1fr auto; gap: 8px; padding: 10px 0; border-bottom: 1px dashed var(--border); font-size: 13px; }
        .recent .r small { color: var(--muted); }
        .recent .r .a { display: flex; gap: 6px; align-items: center; }
        .recent .r .a a, .recent .r .a button { border: 1px solid var(--border); background: #fff; border-radius: 8px; padding: 5px 9px; font-size: 12px; font-weight: 700; color: var(--navy); text-decoration: none; }
        .recent .r .a button.vbtn { color: var(--red); border-color: #fecaca; background: #fef2f2; }
        .void { color: var(--red); font-weight: 800; font-size: 10.5px; padding: 1px 6px; border-radius: 6px; background: #fee2e2; }

        @media (max-width: 900px) {
            .main { grid-template-columns: 1fr; grid-template-rows: minmax(0, 1fr) auto; }
            .side { border-left: 0; border-top: 1px solid var(--border); max-height: 62vh; }
            .bar .who, .bar .live { display: none; }
        }
    </style>
</head>
<body>
<div class="bar">
    <div class="brand-ico"><i class="fas fa-cash-register"></i></div>
    <div class="where-wrap">
        <div class="where">{{ $outlet->name }} &middot; {{ $counter->name }}</div>
        <div class="who">
            <span class="pulse"></span>
            <span>{{ Auth::user()->name ?? 'School Admin' }} &middot; Shift #{{ $shift->shift_no }} (since {{ $shift->opened_at ? \Carbon\Carbon::parse($shift->opened_at)->format('h:i A') : '08:30 AM' }})</span>
        </div>
    </div>
    <div class="grow"></div>
    <div class="live">
        Sales <b id="liveNet">&#8377;{{ number_format((float) ($shiftSummary['net'] ?? 0), 2) }}</b>
        &middot; <b id="liveOrders">{{ (int) ($shiftSummary['orders'] ?? 0) }}</b> bills
    </div>
    <button type="button" class="lnk" id="btnRecent"><i class="fas fa-history"></i> Bills</button>
    <a href="{{ route('canteen.shifts.show', $shift->id) }}"><i class="fas fa-clipboard-check"></i> Close shift</a>
    <a href="{{ route('canteen.dashboard') }}" class="exit"><i class="fas fa-sign-out-alt"></i> Exit</a>
</div>

<div class="main">
    <section class="menu">
        <div class="menu-top">
            <div class="cats" id="cats"></div>
            <div class="find-wrap">
                <i class="fas fa-search"></i>
                <input type="search" class="find" id="findItem" placeholder="Find an item…" aria-label="Find an item">
            </div>
        </div>
        <div class="grid" id="grid"></div>
    </section>

    <aside class="side">
        <div class="buyer">
            <div class="scan">
                <span class="led" id="led" title="Scanner ready"></span>
                <input type="text" id="scan" autocomplete="off" placeholder="Scan ID card / item barcode · or type a name" aria-label="Scan the ID card or type a name">
            </div>
            <div class="results" id="results"></div>
            <div class="card" id="card"></div>
        </div>
        <div class="lines" id="lines"></div>
        <div class="foot">
            <div class="sum"><span>Items</span><b id="sItems">0</b></div>
            <div class="sum" id="rowDisc" style="display:none"><span>Discount</span><b id="sDisc"></b></div>
            <div class="sum total"><span>Total</span><b id="sTotal">&#8377;0.00</b></div>
            <div class="pay">
                <button type="button" class="wallet" id="payWallet" disabled><i class="fas fa-wallet"></i> Charge wallet</button>
                <button type="button" id="payCash" disabled><i class="fas fa-money-bill-wave"></i>Cash</button>
                <button type="button" id="payUpi" disabled><i class="fas fa-qrcode"></i>UPI</button>
                <button type="button" id="payCard" disabled><i class="far fa-credit-card"></i>Card</button>
                <button type="button" id="paySplit" disabled><i class="fas fa-columns"></i>Split</button>
            </div>
            <div class="tools">
                <button type="button" id="btnClear"><i class="fas fa-trash-alt"></i> Clear</button>
                <button type="button" id="btnDisc"><i class="fas fa-percent"></i> Discount</button>
                @if(Gate::allows('canteen.pos'))
                <button type="button" id="btnTopup" disabled title="Quick cash top-up to scanned wallet"><i class="fas fa-plus-circle"></i> Top-up</button>
                @endif
                <button type="button" id="btnPrint" title="Print a receipt after each sale"><i class="fas fa-print"></i> <span id="printLbl">Print: on</span></button>
            </div>
        </div>
    </aside>
</div>

<div class="mask" id="mask"><div class="modal" id="modal"></div></div>
<div class="toast" id="toast"></div>
<iframe id="printFrame" title="Receipt" style="position:absolute;width:0;height:0;border:0;left:-9999px"></iframe>

<script>
(function () {
    'use strict';
    var CUR = "\u20b9";
    var MENU = @json($menu);
    var SHIFT_ID = @json($shift->id);
    var CAN_VOID = @json(Gate::allows('canteen.refund'));
    var URL = {
        identify: "{{ route('canteen.pos.identify') }}",
        search: "{{ route('canteen.pos.search') }}",
        holder: "{{ route('canteen.pos.holder') }}",
        sale: "{{ route('canteen.pos.sale') }}",
        recent: "{{ route('canteen.pos.recent', ['shift_id' => $shift->id]) }}",
        soldOut: "{{ url('school/canteen/pos/products') }}",
        voidBase: "{{ url('school/canteen/pos/orders') }}",
        topup: "{{ route('canteen.pos.topup') }}"
    };
    var CSRF = document.querySelector('meta[name=csrf-token]').content;
    var $ = function (id) { return document.getElementById(id); };
    var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };
    var money = function (n) { return CUR + (Math.round(n * 100) / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var initials = function (name) {
        var parts = String(name || '?').trim().split(/\s+/);
        return parts.slice(0, 2).map(function (p) { return p.charAt(0).toUpperCase(); }).join('') || '?';
    };
    var uuid = function () {
        if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) { var r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16); });
    };

    var state = { cat: 0, find: '', cart: [], buyer: null, scan: null, confirmed: false, discount: 0, discountReason: '', busy: false, saleId: uuid() };
    var printOn = true;
    try { printOn = localStorage.getItem('ctPosPrint') !== '0'; } catch (e) {}
    $('printLbl').textContent = 'Print: ' + (printOn ? 'on' : 'off');

    function api(url, method, body) {
        return fetch(url, {
            method: method || 'GET',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
            body: body ? JSON.stringify(body) : undefined,
            credentials: 'same-origin'
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (j) {
                if (!r.ok) {
                    var msg = j.message || (r.status === 419 ? 'Session expired. Reload the page.' : 'Something went wrong (' + r.status + ').');
                    if (j.errors) { var k = Object.keys(j.errors)[0]; if (k) msg = j.errors[k][0]; }
                    throw new Error(msg);
                }
                return j;
            });
        });
    }
    function toast(msg, kind) {
        var t = $('toast'); t.textContent = msg; t.className = 'toast ' + (kind || ''); t.style.display = 'block';
        clearTimeout(toast.t); toast.t = setTimeout(function () { t.style.display = 'none'; }, kind === 'err' ? 5000 : 2600);
    }

    function touched() { state.saleId = uuid(); }

    function avatarHtml(photoUrl, name, cls) {
        if (photoUrl) {
            return '<img src="' + esc(photoUrl) + '" alt="' + esc(name) + '" class="' + cls + '" onerror="this.outerHTML=\'<span class=&quot;' + cls + '&quot;>' + esc(initials(name)) + '</span>\'">';
        }
        return '<span class="' + cls + '">' + esc(initials(name)) + '</span>';
    }

    // ── Menu ──────────────────────────────────────────────────────────────
    function blockedFor(p) {
        var b = state.buyer && state.buyer.blocks; if (!b) return false;
        if ((b.products || []).indexOf(p.id) > -1 || (b.categories || []).indexOf(p.cat) > -1) return true;
        return (p.allergen_keys || []).some(function (a) { return (b.allergens || []).indexOf(a) > -1; });
    }
    function cartQtyFor(id) {
        var l = state.cart.find(function (x) { return x.id === id; });
        return l ? l.qty : 0;
    }
    function renderCats() {
        var html = '<button type="button" class="cat ' + (state.cat === 0 ? 'on' : '') + '" data-c="0">All</button>';
        MENU.categories.forEach(function (c) { html += '<button type="button" class="cat ' + (state.cat === c.id ? 'on' : '') + '" data-c="' + c.id + '">' + esc(c.name) + '</button>'; });
        $('cats').innerHTML = html;
    }
    function renderGrid() {
        var q = state.find.toLowerCase();
        var items = MENU.products.filter(function (p) { return (!state.cat || p.cat === state.cat) && (!q || p.name.toLowerCase().indexOf(q) > -1 || (p.barcode && p.barcode.toLowerCase().indexOf(q) > -1)); });
        if (!items.length) { $('grid').innerHTML = '<div class="empty" style="grid-column:1/-1">No items here. Add items in <b>Canteen → Menu &amp; Products</b>.</div>'; return; }
        $('grid').innerHTML = items.map(function (p) {
            var img = p.img ? 'style="background-image:url(\'' + esc(p.img) + '\')"' : '';
            var win = (p.from || p.to) ? '<div class="meta"><i class="far fa-clock"></i> ' + esc(p.from || '00:00') + '–' + esc(p.to || '23:59') + '</div>' : '';
            var alg = p.allergens && p.allergens.length ? '<div class="meta"><i class="fas fa-exclamation-circle"></i> ' + esc(p.allergens.join(', ')) + '</div>' : '';
            var empty = p.stock !== null && p.stock <= 0 && MENU.stop_at_zero;
            var cq = cartQtyFor(p.id);
            return '<div class="tile ' + (p.sold_out || empty ? 'out' : '') + (blockedFor(p) ? ' blocked' : '') + (cq > 0 ? ' in-cart' : '') + '" role="button" tabindex="0" data-p="' + p.id + '">'
                + stockBadge(p)
                + (cq > 0 ? '<span class="cbadge">' + cq + '</span>' : '')
                + '<div class="img" ' + img + '>' + (p.img ? '' : '<i class="fas fa-utensils"></i>') + '</div>'
                + '<button type="button" class="so" data-so="' + p.id + '" title="' + (p.sold_out ? 'Back on sale' : 'Mark sold out today') + '"><i class="fas fa-' + (p.sold_out ? 'undo' : 'ban') + '"></i></button>'
                + '<div class="body"><div class="nm"><span class="mk ' + esc(p.mark) + '"></span>' + esc(p.name) + '</div>' + win + alg
                + '<div class="pr">' + money(p.price) + '</div></div></div>';
        }).join('');
    }
    function stockBadge(p) {
        if (p.stock === null || p.stock === undefined) return '';
        var n = Math.round(p.stock * 1000) / 1000;
        var cls = n <= 0 ? 'none' : (p.min !== null && n <= p.min ? 'low' : '');
        return '<span class="stk ' + cls + '" title="On the shelf at this counter">' + (n <= 0 ? 'None left' : esc(String(n)) + ' left') + '</span>';
    }
    function applyStock(map) {
        if (!map) return;
        MENU.products.forEach(function (p) { if (p.stock !== null && map[p.id] !== undefined) p.stock = +map[p.id]; });
        renderGrid();
    }
    $('cats').addEventListener('click', function (e) { var b = e.target.closest('[data-c]'); if (!b) return; state.cat = +b.dataset.c; renderCats(); renderGrid(); refocus(); });
    $('findItem').addEventListener('input', function () { state.find = this.value.trim(); renderGrid(); });
    $('grid').addEventListener('click', function (e) {
        var so = e.target.closest('[data-so]');
        if (so) { e.stopPropagation(); toggleSoldOut(+so.dataset.so); return; }
        var t = e.target.closest('[data-p]'); if (!t) return;
        addItem(+t.dataset.p); refocus();
    });
    function toggleSoldOut(id) {
        api(URL.soldOut + '/' + id + '/sold-out', 'POST').then(function (j) {
            var isOut = !!(j.sold_out !== undefined ? j.sold_out : j.is_sold_out);
            MENU.products.forEach(function (p) { if (p.id === id) p.sold_out = isOut; });
            renderGrid(); toast(isOut ? 'Marked sold out for today.' : 'Back on sale.', isOut ? '' : 'ok');
        }).catch(function (e) { toast(e.message, 'err'); });
    }

    // ── Cart ──────────────────────────────────────────────────────────────
    function product(id) { for (var i = 0; i < MENU.products.length; i++) if (MENU.products[i].id === id) return MENU.products[i]; return null; }
    function addItem(id) {
        var p = product(id); if (!p) return;
        if (p.sold_out) { toast(p.name + ' is sold out today.', 'err'); return; }
        if (blockedFor(p)) { toast(p.name + ' conflicts with student allergies or parent blocks.', 'err'); return; }
        var line = state.cart.find(function (l) { return l.id === id; });
        if (MENU.stop_at_zero && p.stock !== null && (line ? line.qty : 0) >= p.stock) {
            toast(p.stock > 0 ? 'Only ' + p.stock + ' ' + p.name + ' left.' : p.name + ' is out of stock.', 'err'); return;
        }
        if (line) { if (line.qty < 50) line.qty++; else toast('Max 50 of one item per bill.', 'err'); } else state.cart.push({ id: id, qty: 1 });
        touched(); renderCart(); renderGrid();
    }
    function subtotal() { return state.cart.reduce(function (s, l) { var p = product(l.id); return s + (p ? Math.round(p.price * 100) * l.qty : 0); }, 0) / 100; }
    function total() { return Math.max(0, Math.round((subtotal() - state.discount) * 100) / 100); }
    function renderCart() {
        if (!state.cart.length) {
            $('lines').innerHTML = '<div class="empty"><i class="fas fa-shopping-basket" style="font-size:28px;color:#cbd5e1;display:block;margin-bottom:8px;"></i>Tap items to add them to the bill</div>';
        } else {
            $('lines').innerHTML = state.cart.map(function (l, i) {
                var p = product(l.id);
                return '<div class="ln"><div><div class="n">' + esc(p.name) + '</div><div class="u">' + money(p.price) + ' each</div></div>'
                    + '<div class="qty"><button type="button" data-q="' + i + '" data-d="-1" aria-label="Less">−</button><span>' + l.qty + '</span><button type="button" data-q="' + i + '" data-d="1" aria-label="More">+</button></div>'
                    + '<div class="t">' + money(p.price * l.qty) + '</div>'
                    + '<button type="button" class="rm" data-rm="' + i + '" aria-label="Remove"><i class="fas fa-times"></i></button></div>';
            }).join('');
        }
        if (state.discount > subtotal()) { state.discount = 0; state.discountReason = ''; }
        $('sItems').textContent = state.cart.reduce(function (s, l) { return s + l.qty; }, 0);
        $('rowDisc').style.display = state.discount > 0 ? '' : 'none';
        $('sDisc').textContent = '− ' + money(state.discount);
        $('sTotal').textContent = money(total());
        $('btnDisc').className = state.discount > 0 ? 'has-disc' : '';
        refreshPay();
    }
    $('lines').addEventListener('click', function (e) {
        var rm = e.target.closest('[data-rm]');
        if (rm) { state.cart.splice(+rm.dataset.rm, 1); touched(); renderCart(); renderGrid(); refocus(); return; }
        var b = e.target.closest('[data-q]'); if (!b) return;
        var idx = +b.dataset.q, l = state.cart[idx], p = product(l.id);
        if (+b.dataset.d > 0 && MENU.stop_at_zero && p && p.stock !== null && l.qty >= p.stock) {
            toast('Only ' + p.stock + ' ' + p.name + ' left.', 'err'); return;
        }
        l.qty += +b.dataset.d;
        if (l.qty <= 0) state.cart.splice(idx, 1);
        if (l.qty > 50) l.qty = 50;
        touched(); renderCart(); renderGrid(); refocus();
    });

    function walletCap(b) {
        if (!b || !b.usable) return 0;
        var cap = Math.max(0, +b.balance || 0);
        if (b.daily_left !== null && b.daily_left !== undefined) cap = Math.min(cap, Math.max(0, +b.daily_left));
        if (b.txn_limit !== null && b.txn_limit !== undefined) cap = Math.min(cap, Math.max(0, +b.txn_limit));
        return Math.floor(cap * 100) / 100;
    }

    function refreshPay() {
        var has = state.cart.length > 0, t = total(), b = state.buyer;
        var cap = walletCap(b);
        var cashAllowed = MENU.cash_enabled !== false;
        var walletOk = has && b && b.usable && (!b.needs_confirm || state.confirmed) && cap + 0.0001 >= t && t > 0;
        $('payWallet').disabled = !walletOk || state.busy;

        if (!b) {
            $('payWallet').innerHTML = '<i class="fas fa-wallet"></i> Scan ID card to charge wallet';
        } else if (!b.usable) {
            $('payWallet').innerHTML = '<i class="fas fa-ban"></i> Wallet blocked';
        } else if (has && t > 0 && cap + 0.0001 < t) {
            $('payWallet').innerHTML = '<i class="fas fa-wallet"></i> Wallet cap ' + money(cap) + ' (use Split)';
        } else {
            $('payWallet').innerHTML = '<i class="fas fa-wallet"></i> Charge wallet &middot; ' + money(t);
        }

        $('payCash').disabled = !cashAllowed || !has || state.busy || (b && b.needs_confirm && !state.confirmed);
        $('payCash').title = cashAllowed ? 'Collect Cash' : 'Cash is disabled in Canteen Settings';
        ['payUpi', 'payCard'].forEach(function (id) { $(id).disabled = !has || state.busy || (b && b.needs_confirm && !state.confirmed); });
        $('paySplit').disabled = !(cashAllowed && has && b && b.usable && (!b.needs_confirm || state.confirmed) && cap > 0 && cap < t) || state.busy;
        if ($('btnTopup')) $('btnTopup').disabled = !(b && b.usable) || state.busy;
    }
    $('btnClear').addEventListener('click', function () { resetSale(); refocus(); });
    $('btnPrint').addEventListener('click', function () {
        printOn = !printOn; $('printLbl').textContent = 'Print: ' + (printOn ? 'on' : 'off');
        try { localStorage.setItem('ctPosPrint', printOn ? '1' : '0'); } catch (e) {}
        refocus();
    });

    // ── Buyer: scan / search / card ───────────────────────────────────────
    var scanEl = $('scan');
    function refocus() { if (!$('mask').classList.contains('show')) setTimeout(function () { if (document.activeElement !== $('findItem')) scanEl.focus(); }, 0); }
    document.addEventListener('click', function (e) { if (!e.target.closest('input,select,textarea,.modal,.results')) refocus(); });
    scanEl.addEventListener('focus', function () { $('led').classList.remove('off'); });
    scanEl.addEventListener('blur', function () { $('led').classList.add('off'); });

    var searchTimer = null, hl = -1, hits = [];
    scanEl.addEventListener('input', function () {
        clearTimeout(searchTimer);
        var v = scanEl.value.trim();
        if (v.length < 2 || /^SSQR1:/i.test(v) || /^\d{6,}$/.test(v)) { hideResults(); return; }
        searchTimer = setTimeout(function () { runSearch(v); }, 350);
    });
    scanEl.addEventListener('keydown', function (e) {
        var box = $('results');
        if (box.style.display === 'block' && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
            e.preventDefault(); hl = Math.max(0, Math.min(hits.length - 1, hl + (e.key === 'ArrowDown' ? 1 : -1))); paintHits(); return;
        }
        if (e.key === 'Escape') { hideResults(); return; }
        if (e.key !== 'Enter') return;
        e.preventDefault();
        clearTimeout(searchTimer);
        if (box.style.display === 'block' && hl > -1 && hits[hl]) { pick(hits[hl]); return; }
        var v = scanEl.value.trim(); if (!v) return;
        var byCode = MENU.products.find(function (p) { return p.barcode && p.barcode === v; });
        if (byCode) { scanEl.value = ''; addItem(byCode.id); return; }
        identify(v);
    });
    function identify(v) {
        scanEl.value = ''; hideResults();
        api(URL.identify, 'POST', { scan: v }).then(function (j) {
            state.scan = j.holder.method === 'manual' ? null : v;
            setBuyer(j.holder, j.holder.method === 'manual' ? { type: j.holder.type, id: j.holder.id } : null);
        }).catch(function (e) {
            toast(e.message, 'err');
            if (/[a-z]\s?[a-z]/i.test(v)) runSearch(v);
        });
    }
    function runSearch(v) {
        api(URL.search + '?q=' + encodeURIComponent(v)).then(function (j) { hits = j.results || []; hl = hits.length ? 0 : -1; paintHits(); })
            .catch(function (e) { toast(e.message, 'err'); });
    }
    function paintHits() {
        var box = $('results');
        if (!hits.length) { box.innerHTML = '<div class="empty" style="padding:14px">No one found.</div>'; box.style.display = 'block'; return; }
        box.innerHTML = hits.map(function (h, i) {
            return '<button type="button" class="' + (i === hl ? 'hl' : '') + '" data-h="' + i + '">' + avatarHtml(h.photo_url, h.name, 'av') + '<span><b>' + esc(h.name) + '</b><small>' + esc(h.sub) + '</small></span></button>';
        }).join('');
        box.style.display = 'block';
    }
    function hideResults() { $('results').style.display = 'none'; hits = []; hl = -1; }
    $('results').addEventListener('click', function (e) { var b = e.target.closest('[data-h]'); if (b) pick(hits[+b.dataset.h]); });
    function pick(h) {
        hideResults(); scanEl.value = '';
        api(URL.holder, 'POST', { type: h.type, id: h.id }).then(function (j) { state.scan = null; setBuyer(j.holder, { type: h.type, id: h.id }); })
            .catch(function (e) { toast(e.message, 'err'); });
    }
    var manualRef = null;
    function setBuyer(h, manual) {
        state.buyer = h; state.confirmed = !h.needs_confirm; manualRef = manual;
        touched(); renderBuyer(); renderCart(); renderGrid(); refocus();
    }
    function renderBuyer() {
        var h = state.buyer, c = $('card');
        if (!h) { c.className = 'card'; c.innerHTML = ''; return; }
        var lim = [];
        if (h.daily_left !== null) lim.push(money(h.daily_left) + ' left today');
        if (h.txn_limit !== null) lim.push('max ' + money(h.txn_limit) + ' a bill');
        if (h.pin_mode === 'always') lim.push('PIN every purchase');
        if (h.pin_mode === 'above_amount') lim.push('PIN above ' + money(h.pin_above));
        var tag = h.method === 'manual' ? '<span class="tag chk">Lookup</span>' : '<span class="tag ok">' + (h.method === 'rfid' ? 'Chip card' : 'ID card') + '</span>';
        var html = '<div class="row1">' + avatarHtml(h.photo_url, h.name, 'av-lg')
            + '<div style="min-width:0;flex:1"><div class="nm">' + esc(h.name) + tag + '</div><div class="sub">' + esc(h.sub) + '</div>'
            + '<div class="bal" style="color:' + (h.balance > 0 ? 'var(--navy)' : 'var(--red)') + '">' + money(h.balance) + '</div>'
            + '<div class="lim">' + esc(lim.join(' · ') || 'No limits set') + '</div></div>'
            + '<button type="button" class="x" id="clearBuyer" aria-label="Clear buyer"><i class="fas fa-times"></i></button></div>';
        if (h.allergies) html += '<div class="warn red"><i class="fas fa-allergies"></i> Allergies: ' + esc(h.allergies) + '</div>';
        if (!h.usable) html += '<div class="warn red"><i class="fas fa-ban"></i> ' + esc(h.blocked) + '</div>';
        if (h.needs_confirm && !state.confirmed) {
            html += '<div class="warn amber"><i class="fas fa-user-check"></i> Not scanned from a card. ' + (h.has_photo ? 'Look at the student and check the photo.' : 'No photo on file — ask for the ID card.') + '</div>'
                + '<div class="confirm"><button type="button" class="yes" id="okPhoto"><i class="fas fa-check"></i> Photo matches</button><button type="button" class="no" id="noPhoto">Not the same</button></div>';
        }
        c.className = 'card show'; c.innerHTML = html;
        $('clearBuyer').onclick = function () { clearBuyer(); refocus(); };
        if ($('okPhoto')) { $('okPhoto').onclick = function () { state.confirmed = true; renderBuyer(); refreshPay(); refocus(); }; $('noPhoto').onclick = function () { clearBuyer(); refocus(); }; }
    }
    function clearBuyer() { state.buyer = null; state.scan = null; state.confirmed = false; manualRef = null; touched(); renderBuyer(); renderGrid(); refreshPay(); }

    // ── Paying ────────────────────────────────────────────────────────────
    function buyerPayload() {
        if (!state.buyer) return { type: 'walk_in' };
        if (state.scan) return { scan: state.scan, photo_confirmed: state.confirmed };
        return { type: manualRef.type, id: manualRef.id, photo_confirmed: state.confirmed };
    }
    function needsPin(walletAmt) {
        var h = state.buyer; if (!h || walletAmt <= 0) return false;
        return h.pin_mode === 'always' || (h.pin_mode === 'above_amount' && walletAmt > h.pin_above);
    }
    function charge(payments, pin) {
        if (state.busy) return;
        var walletAmt = payments.filter(function (p) { return p.tender === 'wallet'; }).reduce(function (s, p) { return s + p.amount; }, 0);
        if (needsPin(walletAmt) && pin === undefined) { askPin(function (p) { charge(payments, p); }); return; }
        state.busy = true; refreshPay();
        api(URL.sale, 'POST', {
            client_uuid: state.saleId, shift_id: SHIFT_ID, buyer: buyerPayload(),
            lines: state.cart.map(function (l) { return { product_id: l.id, qty: l.qty }; }),
            payments: payments, discount: state.discount || null, discount_reason: state.discountReason || null, pin: pin || null
        }).then(function (j) {
            toast('Paid · ' + j.order.no + (j.balance !== null ? ' · balance ' + money(j.balance) : ''), 'ok');
            $('liveNet').textContent = money(j.summary.net); $('liveOrders').textContent = j.summary.orders;
            applyStock(j.stock);
            if (printOn) printReceipt(j.receipt_url);
            resetSale();
        }).catch(function (e) {
            toast(e.message, 'err');
        }).then(function () { state.busy = false; refreshPay(); refocus(); });
    }
    function resetSale() {
        state.cart = []; state.discount = 0; state.discountReason = '';
        clearBuyer(); renderCart(); renderGrid();
    }
    function printReceipt(url) { $('printFrame').src = url + (url.indexOf('?') > -1 ? '&' : '?') + 'autoprint=1'; }

    $('payWallet').addEventListener('click', function () { charge([{ tender: 'wallet', amount: total() }]); });
    $('payCash').addEventListener('click', function () { cashModal(); });
    $('payUpi').addEventListener('click', function () { refModal('upi', 'UPI'); });
    $('payCard').addEventListener('click', function () { refModal('card', 'Card'); });
    $('paySplit').addEventListener('click', function () {
        var w = walletCap(state.buyer);
        w = Math.min(w, total());
        w = Math.floor(w * 100) / 100;
        var rest = Math.round((total() - w) * 100) / 100;
        openModal('<h3>Split payment</h3><p class="hint">' + money(w) + ' from the wallet, collect <b>' + money(rest) + '</b> in cash.</p>'
            + '<div class="act"><button type="button" class="cancel" data-close>Cancel</button><button type="button" class="go" id="goSplit">Charge</button></div>');
        $('goSplit').onclick = function () { closeModal(); charge([{ tender: 'wallet', amount: w }, { tender: 'cash', amount: rest }]); };
    });

    // ── Modals ────────────────────────────────────────────────────────────
    function openModal(html) { $('modal').innerHTML = html; $('mask').classList.add('show'); var f = $('modal').querySelector('input,select'); if (f) setTimeout(function () { f.focus(); f.select && f.select(); }, 30); }
    function closeModal() { $('mask').classList.remove('show'); refocus(); }
    $('mask').addEventListener('click', function (e) { if (e.target === $('mask') || e.target.closest('[data-close]')) closeModal(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && $('mask').classList.contains('show')) closeModal(); });

    function cashModal() {
        var t = total();
        var q = [t, Math.ceil(t / 50) * 50, Math.ceil(t / 100) * 100, 500].filter(function (v, i, a) { return v >= t && a.indexOf(v) === i; }).slice(0, 4);
        openModal('<h3>Cash &middot; ' + money(t) + '</h3><label for="tend">Cash received</label><input type="number" id="tend" min="0" step="0.01" inputmode="decimal" value="' + t.toFixed(2) + '">'
            + '<div class="quick">' + q.map(function (v) { return '<button type="button" data-v="' + v + '">' + money(v) + '</button>'; }).join('') + '</div>'
            + '<div class="change" id="chg">Change ' + money(0) + '</div>'
            + '<div class="act"><button type="button" class="cancel" data-close>Cancel</button><button type="button" class="go" id="goCash">Done</button></div>');
        var upd = function () { var c = (parseFloat($('tend').value) || 0) - t; $('chg').textContent = c < 0 ? 'Short by ' + money(-c) : 'Change ' + money(c); $('chg').style.color = c < 0 ? 'var(--red)' : 'var(--green)'; };
        $('tend').addEventListener('input', upd);
        $('modal').querySelectorAll('[data-v]').forEach(function (b) { b.onclick = function () { $('tend').value = (+b.dataset.v).toFixed(2); upd(); }; });
        var go = function () { if ((parseFloat($('tend').value) || 0) < t) { toast('Cash received is less than the bill.', 'err'); return; } closeModal(); charge([{ tender: 'cash', amount: t }]); };
        $('goCash').onclick = go; $('tend').addEventListener('keydown', function (e) { if (e.key === 'Enter') go(); });
    }
    function refModal(tender, label) {
        openModal('<h3>' + label + ' &middot; ' + money(total()) + '</h3><label for="ref">Reference (optional)</label><input type="text" id="ref" maxlength="120" placeholder="Last digits or UTR">'
            + '<p class="hint">Check the payment is received before you press Done.</p>'
            + '<div class="act"><button type="button" class="cancel" data-close>Cancel</button><button type="button" class="go" id="goRef">Done</button></div>');
        var go = function () { var r = $('ref').value.trim(); closeModal(); charge([{ tender: tender, amount: total(), reference: r }]); };
        $('goRef').onclick = go; $('ref').addEventListener('keydown', function (e) { if (e.key === 'Enter') go(); });
    }
    function askPin(done) {
        openModal('<h3><i class="fas fa-lock"></i> Wallet PIN</h3><p class="hint">Ask ' + esc(state.buyer.name) + ' to type their 4-digit PIN.</p>'
            + '<input type="password" id="pin" class="big" inputmode="numeric" maxlength="4" autocomplete="off" aria-label="PIN">'
            + '<div class="act"><button type="button" class="cancel" data-close>Cancel</button><button type="button" class="go" id="goPin">OK</button></div>');
        var go = function () { var p = $('pin').value; if (!/^\d{4}$/.test(p)) { toast('The PIN has 4 digits.', 'err'); return; } closeModal(); done(p); };
        $('goPin').onclick = go; $('pin').addEventListener('keydown', function (e) { if (e.key === 'Enter') go(); });
    }
    if ($('btnDisc')) $('btnDisc').addEventListener('click', function () {
        if (!state.cart.length) { toast('Add items first.', 'err'); return; }
        var maxPct = MENU.max_discount_pct !== undefined ? +MENU.max_discount_pct : 100;
        var maxAmt = Math.round((subtotal() * (maxPct / 100)) * 100) / 100;
        openModal('<h3>Discount</h3><label for="dAmt">Amount off (' + esc(CUR) + ' &middot; max ' + money(maxAmt) + ')</label><input type="number" id="dAmt" min="0" max="' + maxAmt + '" step="0.01" value="' + (state.discount || '') + '">'
            + '<label for="dWhy">Reason</label><input type="text" id="dWhy" maxlength="255" value="' + esc(state.discountReason) + '" placeholder="e.g. Staff meal, damaged item">'
            + '<div class="act"><button type="button" class="cancel" data-close>Cancel</button><button type="button" class="go" id="goDisc">Apply</button></div>');
        $('goDisc').onclick = function () {
            var a = Math.round((parseFloat($('dAmt').value) || 0) * 100) / 100, w = $('dWhy').value.trim();
            if (a < 0) { toast('Discount cannot be negative.', 'err'); return; }
            if (a > subtotal()) { toast('The discount is more than the bill.', 'err'); return; }
            if (a > maxAmt + 0.001) { toast('Discounts above ' + maxPct + '% (' + money(maxAmt) + ') are not allowed.', 'err'); return; }
            if (a > 0 && w.length < 3) { toast('Write why the discount is given.', 'err'); return; }
            state.discount = a; state.discountReason = a > 0 ? w : ''; touched(); closeModal(); renderCart();
        };
    });
    if ($('btnTopup')) $('btnTopup').addEventListener('click', function () {
        if (!state.buyer) { toast('Scan the ID card first.', 'err'); return; }
        openModal('<h3>Cash top-up &middot; ' + esc(state.buyer.name) + '</h3><label for="tAmt">Amount received (' + esc(CUR) + ')</label><input type="number" id="tAmt" min="1" step="0.01" inputmode="decimal">'
            + '<div class="quick">' + [50, 100, 200, 500].map(function (v) { return '<button type="button" data-tv="' + v + '">' + money(v) + '</button>'; }).join('') + '</div>'
            + '<p class="hint">The cash goes into this shift\'s drawer.</p>'
            + '<div class="act"><button type="button" class="cancel" data-close>Cancel</button><button type="button" class="go" id="goTop">Add money</button></div>');
        $('modal').querySelectorAll('[data-tv]').forEach(function (b) { b.onclick = function () { $('tAmt').value = b.dataset.tv; }; });
        $('goTop').onclick = function () {
            var a = parseFloat($('tAmt').value) || 0;
            if (a < 1) { toast('Enter at least ' + money(1) + '.', 'err'); return; }
            closeModal();
            api(URL.topup, 'POST', { wallet_id: state.buyer.wallet_id, amount: a }).then(function (j) {
                state.buyer.balance = j.balance; renderBuyer(); refreshPay(); toast('Top-up ' + j.topup_no + ' · balance ' + money(j.balance), 'ok');
            }).catch(function (e) { toast(e.message, 'err'); });
        };
    });

    // Recent bills + void
    $('btnRecent').addEventListener('click', function () {
        api(URL.recent).then(function (j) {
            var rows = (j.orders || []).map(function (o) {
                var acts = '<a href="' + esc(o.receipt) + '" target="_blank" rel="noopener" title="Print Receipt"><i class="fas fa-print"></i></a>';
                if (CAN_VOID && o.status === 'completed') acts += '<button type="button" class="vbtn" data-void="' + o.id + '">Void</button>';
                return '<div class="r"><div><b>' + esc(o.no) + '</b> &middot; ' + money(o.total) + (o.status === 'voided' ? ' <span class="void">VOIDED</span>' : '')
                    + '<br><small>' + esc(o.time) + ' &middot; ' + esc(o.buyer) + ' &middot; ' + esc(o.tenders) + '</small></div><div class="a">' + acts + '</div></div>';
            }).join('') || '<div class="empty">No bills in this shift yet.</div>';
            openModal('<h3>Bills this shift</h3><div class="recent">' + rows + '</div><div class="act"><button type="button" class="cancel" data-close>Close</button></div>');
            $('modal').querySelectorAll('[data-void]').forEach(function (b) {
                b.onclick = function () {
                    var why = prompt('Why is this bill voided? The wallet gets its money back.');
                    if (!why) return;
                    api(URL.voidBase + '/' + b.dataset.void + '/void', 'POST', { reason: why }).then(function (r) {
                        $('liveNet').textContent = money(r.summary.net); $('liveOrders').textContent = r.summary.orders;
                        applyStock(r.stock);
                        toast(r.order.no + ' voided.', 'ok'); closeModal();
                    }).catch(function (e) { toast(e.message, 'err'); });
                };
            });
        }).catch(function (e) { toast(e.message, 'err'); });
    });

    renderCats(); renderGrid(); renderCart(); refocus();
})();
</script>

</body>
</html>
