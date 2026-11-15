<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #{{ $order->bill_no }}</title>
    <style>
        * { box-sizing: border-box; font-family: 'Courier New', Courier, monospace; }
        body { margin: 0; padding: 12px; background: #fff; color: #000; width: 80mm; font-size: 13px; line-height: 1.35; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }
        .divider { border-top: 1px dashed #444; margin: 8px 0; }
        .divider-double { border-top: 2px dashed #000; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 3px 0; font-size: 12px; }
        .header { margin-bottom: 10px; }
        .title { font-size: 16px; font-weight: bold; }
        .subtitle { font-size: 11px; color: #555; }
        .footer { margin-top: 15px; font-size: 11px; text-align: center; color: #333; }
        @media print {
            body { padding: 0; width: 100%; }
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="header text-center">
        <div class="title">CAMPUS CANTEEN</div>
        <div class="subtitle">{{ $order->outlet->name ?? 'Main Outlet' }} · {{ $order->counter->name ?? 'Counter 1' }}</div>
        <div class="subtitle">MultiSchool ERP Cashless Campus</div>
    </div>

    <div class="divider"></div>

    <div>
        <div><b>Bill:</b> {{ $order->bill_no }}</div>
        <div><b>Date:</b> {{ $order->created_at->format('d/m/Y h:i A') }}</div>
        <div><b>Cashier:</b> {{ Auth::user()->name ?? 'Cashier' }}</div>
        @if($order->wallet)
            <div><b>Customer:</b> {{ $order->wallet->holder_name }}</div>
            <div><b>Wallet:</b> {{ $order->wallet->wallet_number }}</div>
        @else
            <div><b>Customer:</b> Walk-in Customer</div>
        @endif
        <div><b>Payment:</b> {{ strtoupper($order->payment_method) }}</div>
    </div>

    <div class="divider"></div>

    <table>
        <thead>
            <tr style="border-bottom: 1px solid #000;">
                <th style="text-align: left;">Item</th>
                <th style="text-align: center;">Qty</th>
                <th style="text-align: right;">Price</th>
                <th style="text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->item_name }}</td>
                    <td style="text-align: center;">{{ $item->quantity }}</td>
                    <td style="text-align: right;">{{ number_format($item->unit_price, 2) }}</td>
                    <td style="text-align: right;">{{ number_format($item->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="divider"></div>

    <table>
        <tr>
            <td>Subtotal:</td>
            <td class="text-right">₹{{ number_format($order->subtotal, 2) }}</td>
        </tr>
        @if($order->discount_amount > 0)
            <tr>
                <td>Discount:</td>
                <td class="text-right">-₹{{ number_format($order->discount_amount, 2) }}</td>
            </tr>
        @endif
        <tr>
            <td>Tax (Incl):</td>
            <td class="text-right">₹{{ number_format($order->tax_amount, 2) }}</td>
        </tr>
        <tr class="bold" style="font-size: 15px;">
            <td>TOTAL:</td>
            <td class="text-right">₹{{ number_format($order->total_amount, 2) }}</td>
        </tr>
    </table>

    <div class="divider"></div>

    @if($order->payment_method === 'wallet' && $order->wallet)
        <div><b>Wallet Balance After:</b> ₹{{ number_format($order->wallet->balance, 2) }}</div>
    @elseif($order->payment_method === 'cash')
        @if($order->cash_tendered)
            <div><b>Cash Tendered:</b> ₹{{ number_format($order->cash_tendered, 2) }}</div>
            <div><b>Change Returned:</b> ₹{{ number_format($order->cash_change, 2) }}</div>
        @endif
    @endif

    <div class="divider-double"></div>

    <div class="footer">
        <div>Thank you for dining with us!</div>
        <div>Please keep this receipt for verification.</div>
    </div>

    <div class="no-print" style="margin-top: 20px; text-align: center;">
        <button onclick="window.print()" style="padding: 6px 16px; cursor: pointer;">Print Again</button>
        <button onclick="window.close()" style="padding: 6px 16px; cursor: pointer; margin-left: 8px;">Close</button>
    </div>
</body>
</html>

