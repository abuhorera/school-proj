<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt {{ $order->receipt_no }} · {{ $order->buyer_name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 30px;
            color: #1e293b;
            display: flex;
            justify-content: center;
        }
        .receipt-card {
            width: 720px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border: 1px solid #e2e8f0;
            padding: 40px;
            box-sizing: border-box;
        }
        .receipt-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 20px;
            margin-bottom: 24px;
        }
        .school-name {
            font-size: 22px;
            font-weight: 800;
            color: #1e3a8a;
            margin: 0 0 4px 0;
        }
        .school-sub {
            font-size: 13px;
            color: #64748b;
            margin: 0;
        }
        .receipt-meta {
            text-align: right;
        }
        .receipt-title {
            font-size: 18px;
            font-weight: 700;
            color: #047857;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .receipt-num {
            font-family: 'JetBrains Mono', monospace;
            font-size: 14px;
            font-weight: 600;
            color: #334155;
            margin-top: 4px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
            background: #f8fafc;
            padding: 16px 20px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }
        .info-row {
            margin-bottom: 6px;
            font-size: 13px;
        }
        .info-lbl {
            color: #64748b;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        .info-val {
            font-weight: 600;
            color: #1e293b;
        }
        table.receipt-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        table.receipt-table th {
            background: #f1f5f9;
            text-align: left;
            padding: 12px 16px;
            font-size: 12px;
            text-transform: uppercase;
            color: #475569;
            font-weight: 700;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
        }
        table.receipt-table td {
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
        }
        .total-box {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 40px;
        }
        .total-inner {
            width: 280px;
        }
        .total-line {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            font-size: 14px;
        }
        .total-line.grand {
            border-top: 2px solid #1e293b;
            font-size: 18px;
            font-weight: 800;
            color: #047857;
            padding-top: 10px;
        }
        .receipt-foot {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-top: 1px dashed #cbd5e1;
            padding-top: 24px;
            margin-top: 20px;
        }
        .sig-block {
            text-align: center;
            width: 200px;
        }
        .sig-line {
            border-top: 1px solid #94a3b8;
            padding-top: 6px;
            font-size: 12px;
            color: #475569;
            font-weight: 600;
        }
        .no-print {
            margin-bottom: 20px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .btn-print {
            background: #1e3a8a;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .receipt-card { border: none; box-shadow: none; width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div style="width: 720px;">
        <div class="no-print">
            <button class="btn-print" onclick="window.print()">
                <i class="fas fa-print"></i> Print Receipt
            </button>
            <button class="btn-print" style="background:#64748b;" onclick="window.close()">
                Close
            </button>
        </div>

        <div class="receipt-card">
            <div class="receipt-header">
                <div>
                    <h2 class="school-name">Mount Carmel High School</h2>
                    <p class="school-sub">Online Courses &amp; Learning Management Desk</p>
                    <p class="school-sub">CBSE Affiliation No: 1930214 · Academic Session 2026-2027</p>
                </div>
                <div class="receipt-meta">
                    <div class="receipt-title">Payment Receipt</div>
                    <div class="receipt-num">{{ $order->receipt_no }}</div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;">Order: {{ $order->order_no }}</div>
                </div>
            </div>

            <div class="info-grid">
                <div>
                    <div class="info-row">
                        <div class="info-lbl">Learner Name</div>
                        <div class="info-val">{{ $order->buyer_name }}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-lbl">Admission / Student ID</div>
                        <div class="info-val">{{ $order->student->admission_no ?? 'SSCKLB2026' }}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-lbl">Class / Section</div>
                        <div class="info-val">Class {{ $order->student->schoolClass->name ?? '—' }} ({{ $order->student->section->name ?? 'A' }})</div>
                    </div>
                </div>
                <div>
                    <div class="info-row">
                        <div class="info-lbl">Payment Date</div>
                        <div class="info-val">{{ $order->paid_on ? \Carbon\Carbon::parse($order->paid_on)->format('d F Y') : date('d F Y') }}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-lbl">Payment Mode</div>
                        <div class="info-val text-uppercase">{{ $order->pay_mode }} (Office Counter)</div>
                    </div>
                    <div class="info-row">
                        <div class="info-lbl">Payment Status</div>
                        <div class="info-val" style="color: {{ $order->status === 'paid' ? '#047857' : '#b91c1c' }}; text-transform: uppercase;">
                            {{ $order->status }}
                        </div>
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
                            <b>{{ $order->course->title ?? 'Specialization Course' }}</b>
                            <div style="font-size: 12px; color: #64748b;">
                                Category: {{ $order->course->category_name ?? 'General' }} · Instructor: {{ $order->course->lead_instructor_name ?? 'School Faculty' }}
                            </div>
                        </td>
                        <td>{{ $order->course->access_days ?: 365 }} days</td>
                        <td style="text-align: right; font-weight: 600;">₹{{ number_format($order->amount + ($order->discount_amount ?: 0), 2) }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="total-box">
                <div class="total-inner">
                    @if($order->discount_amount > 0)
                        <div class="total-line">
                            <span style="color:#64748b;">Subtotal:</span>
                            <span>₹{{ number_format($order->amount + $order->discount_amount, 2) }}</span>
                        </div>
                        <div class="total-line" style="color:#047857;">
                            <span>Coupon ({{ $order->coupon_code }}):</span>
                            <span>-₹{{ number_format($order->discount_amount, 2) }}</span>
                        </div>
                    @endif
                    <div class="total-line grand">
                        <span>Total Paid:</span>
                        <span>₹{{ number_format($order->amount, 2) }}</span>
                    </div>
                </div>
            </div>

            <div class="receipt-foot">
                <div style="font-size: 11px; color: #64748b; max-width: 380px;">
                    * This is an officially generated computer receipt from Mount Carmel School LMS Desk. All course enrolments are subject to academic guidelines.
                </div>
                <div class="sig-block">
                    <div style="height: 40px;"></div>
                    <div class="sig-line">Cashier / Authorized Signatory</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

