<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt {{ $order->receipt_no }} · {{ $order->buyer_name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 28px;
            color: #1e293b;
            display: flex;
            justify-content: center;
        }
        .wrap { width: 740px; max-width: 100%; }
        .no-print {
            margin-bottom: 16px;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        .btn-print {
            background: #1e3a8a;
            color: #fff;
            border: none;
            padding: 9px 16px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .receipt-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            border: 1px solid #e2e8f0;
            padding: 36px 40px;
        }
        .receipt-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 20px;
            margin-bottom: 24px;
        }
        .school-name { font-size: 21px; font-weight: 800; color: #0b1a3d; margin: 0 0 4px; }
        .school-sub { font-size: 12.5px; color: #64748b; margin: 2px 0 0; }
        .receipt-meta { text-align: right; }
        .receipt-title { font-size: 14px; font-weight: 800; color: #047857; text-transform: uppercase; letter-spacing: 0.8px; }
        .receipt-num { font-family: 'JetBrains Mono', monospace; font-size: 15px; font-weight: 700; color: #0f172a; margin-top: 4px; }
        .status-pill {
            display: inline-block;
            margin-top: 6px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .status-paid { background: #dcfce7; color: #166534; }
        .status-refunded { background: #fee2e2; color: #991b1b; }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            margin-bottom: 26px;
            background: #f8fafc;
            padding: 16px 20px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }
        .info-row { margin-bottom: 8px; font-size: 13px; }
        .info-row:last-child { margin-bottom: 0; }
        .info-lbl { color: #64748b; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; }
        .info-val { font-weight: 700; color: #0f172a; margin-top: 2px; }
        table.receipt-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        table.receipt-table th {
            background: #f8fafc;
            text-align: left;
            padding: 11px 14px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #475569;
            font-weight: 800;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }
        table.receipt-table td { padding: 14px; border-bottom: 1px solid #e2e8f0; font-size: 13.5px; }
        .total-box { display: flex; justify-content: flex-end; margin-bottom: 32px; }
        .total-inner { width: 290px; }
        .total-line { display: flex; justify-content: space-between; padding: 6px 0; font-size: 13.5px; }
        .total-line.grand { border-top: 2px solid #0f172a; font-size: 17px; font-weight: 800; color: #047857; padding-top: 10px; margin-top: 4px; }
        .receipt-foot {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-top: 1px dashed #cbd5e1;
            padding-top: 22px;
        }
        .sig-block { text-align: center; width: 210px; }
        .sig-line { border-top: 1px solid #94a3b8; padding-top: 6px; font-size: 12px; color: #475569; font-weight: 700; }
        @media print {
            body { background: #fff; padding: 0; }
            .receipt-card { border: none; box-shadow: none; padding: 24px; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    @php
        $schoolObj = $school ?? \App\Models\School::first();
    @endphp
    <div class="wrap">
        <div class="no-print">
            <button class="btn-print" onclick="window.print()">
                <i class="fa-solid fa-print"></i> Print Receipt
            </button>
            <button class="btn-print" style="background:#475569;" onclick="window.close()">
                Close
            </button>
        </div>

        <div class="receipt-card">
            <div class="receipt-header">
                <div>
                    <h2 class="school-name">{{ $schoolObj->name ?? 'School Academy' }}</h2>
                    <p class="school-sub">Online Courses &amp; Learning Management Desk</p>
                    @if(!empty($schoolObj->address))
                        <p class="school-sub">{{ $schoolObj->address }}</p>
                    @endif
                </div>
                <div class="receipt-meta">
                    <div class="receipt-title">Official Course Receipt</div>
                    <div class="receipt-num">{{ $order->receipt_no }}</div>
                    <div class="school-sub">Order: {{ $order->order_no }}</div>
                    <span class="status-pill {{ $order->status === 'paid' ? 'status-paid' : 'status-refunded' }}">
                        {{ strtoupper($order->status) }}
                    </span>
                </div>
            </div>

            <div class="info-grid">
                <div>
                    <div class="info-row">
                        <div class="info-lbl">Learner Name</div>
                        <div class="info-val">{{ $order->buyer_name }}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-lbl">Admission / ID</div>
                        <div class="info-val">{{ $order->student->admission_no ?? '—' }}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-lbl">Class / Section</div>
                        <div class="info-val">
                            @if($order->student && $order->student->schoolClass)
                                Class {{ $order->student->schoolClass->name }} ({{ $order->student->section->name ?? 'A' }})
                            @else
                                —
                            @endif
                        </div>
                    </div>
                </div>
                <div>
                    <div class="info-row">
                        <div class="info-lbl">Payment Date</div>
                        <div class="info-val">{{ $order->paid_on ? \Carbon\Carbon::parse($order->paid_on)->format('d F Y') : date('d F Y') }}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-lbl">Payment Mode</div>
                        <div class="info-val">{{ strtoupper($order->pay_mode) }} (Office Counter)</div>
                    </div>
                    <div class="info-row">
                        <div class="info-lbl">Reference</div>
                        <div class="info-val">{{ $order->reference ?: '—' }}</div>
                    </div>
                </div>
            </div>

            <table class="receipt-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Course Particulars</th>
                        <th>Access Period</th>
                        <th style="text-align: right;">Amount (INR)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>1</td>
                        <td>
                            <strong>{{ $order->course->title ?? 'Online Course' }}</strong>
                            <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                                {{ $order->course->category_name ?? 'General' }} · Instructor: {{ $order->course->lead_instructor_name ?? 'School Faculty' }}
                            </div>
                        </td>
                        <td>{{ $order->course?->access_days ?: 365 }} days</td>
                        <td style="text-align: right; font-weight: 700;">&#8377;{{ number_format($order->amount + ($order->discount_amount ?: 0), 2) }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="total-box">
                <div class="total-inner">
                    @if($order->discount_amount > 0)
                        <div class="total-line">
                            <span style="color:#64748b;">Subtotal:</span>
                            <span>&#8377;{{ number_format($order->amount + $order->discount_amount, 2) }}</span>
                        </div>
                        <div class="total-line" style="color:#047857; font-weight: 600;">
                            <span>Coupon ({{ $order->coupon_code }}):</span>
                            <span>-&#8377;{{ number_format($order->discount_amount, 2) }}</span>
                        </div>
                    @endif
                    <div class="total-line grand">
                        <span>Total Paid:</span>
                        <span>&#8377;{{ number_format($order->amount, 2) }}</span>
                    </div>
                </div>
            </div>

            <div class="receipt-foot">
                <div style="font-size: 11px; color: #64748b; max-width: 390px; line-height: 1.5;">
                    * Computer-generated official receipt from {{ $schoolObj->name ?? 'the school' }} LMS Desk. Enrolment access and refunds follow institutional policy.
                </div>
                <div class="sig-block">
                    <div style="height: 36px;"></div>
                    <div class="sig-line">Cashier / Authorized Signatory</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
