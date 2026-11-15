<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safety rules — {{ $lab->name }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 30px;
            color: #0f172a;
        }
        .page {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            padding: 48px;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
            border: 2px solid #e2e8f0;
        }
        .header {
            text-align: center;
            border-bottom: 3px double #0b1a3d;
            padding-bottom: 24px;
            margin-bottom: 32px;
        }
        .school-name {
            font-size: 1.4rem;
            font-weight: 800;
            color: #ff8c00;
            text-transform: uppercase;
            letter-spacing: .05em;
            margin-bottom: 6px;
        }
        .doc-title {
            font-size: 2.2rem;
            font-weight: 800;
            color: #0b1a3d;
            margin: 0 0 8px;
        }
        .lab-subtitle {
            font-size: 1.1rem;
            color: #64748b;
            font-weight: 600;
        }
        .banner {
            background: #fff7ed;
            border: 2px solid #fed7aa;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 32px;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .banner-icon {
            font-size: 2rem;
            color: #ea580c;
        }
        .banner-text h4 {
            margin: 0 0 4px;
            color: #9a3412;
            font-size: 1.1rem;
            font-weight: 800;
            letter-spacing: .03em;
        }
        .banner-text p {
            margin: 0;
            color: #c2410c;
            font-size: .9rem;
        }
        .rules-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .rule-item {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            padding: 14px 18px;
            background: #f8fafc;
            border-radius: 10px;
            border-left: 4px solid #0b1a3d;
            font-size: 1.05rem;
            line-height: 1.5;
            color: #1e293b;
        }
        .rule-num {
            background: #0b1a3d;
            color: #fff;
            width: 28px;
            height: 28px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: .85rem;
            flex-shrink: 0;
        }
        .footer {
            margin-top: 48px;
            padding-top: 24px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: .85rem;
            color: #94a3b8;
        }
        .print-btn-bar {
            text-align: center;
            margin-bottom: 24px;
        }
        .print-btn {
            background: #ff8c00;
            color: #fff;
            border: none;
            padding: 10px 24px;
            font-size: 1rem;
            font-weight: 700;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(255, 140, 0, 0.3);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .page { border: none; box-shadow: none; padding: 0; }
            .print-btn-bar { display: none; }
        }
    </style>
</head>
<body>
    <div class="print-btn-bar">
        <button class="print-btn" onclick="window.print()">
            <i class="fas fa-print"></i> Print Poster (A4)
        </button>
    </div>

    <div class="page">
        <div class="header">
            <div class="school-name">{{ $school->name ?? 'YUG INTERNATIONAL SCHOOL' }}</div>
            <h1 class="doc-title">Lab Safety Rules</h1>
            <div class="lab-subtitle">
                {{ $lab->name }} &middot; {{ $lab->code }} &middot; {{ $lab->floor ?? 'Floor 1' }}
            </div>
        </div>

        <div class="banner">
            <div class="banner-icon"><i class="fas fa-triangle-exclamation"></i></div>
            <div class="banner-text">
                <h4>SAFETY FIRST — READ BEFORE YOU START</h4>
                <p>Strict compliance is mandatory for all students, staff, and visitors entering this laboratory.</p>
            </div>
        </div>

        <ul class="rules-list">
            @php
                $rules = array_filter(array_map('trim', explode("\n", $lab->safety_rules ?: "Check every circuit or apparatus with the teacher before switching on or heating.\nNever touch electrical points or reagents with wet hands.\nWear appropriate personal protective equipment (safety goggles, lab coat, gloves) as instructed.\nHandle delicate instruments, glassware, and dissection sets with care and keep trays tidy.\nReturn all instruments, tools, and chemicals to their designated storage after the practical.\nEnter the lab only when an authorized teacher or lab assistant is present in the room.\nNo food, drink, or unauthorized personal electronic devices are permitted inside the laboratory.\nIn case of any chemical spill, fire, breakage, or injury, alert the teacher immediately.")));
                $idx = 1;
            @endphp
            @foreach($rules as $rule)
                <li class="rule-item">
                    <span class="rule-num">{{ $idx++ }}</span>
                    <span>{{ $rule }}</span>
                </li>
            @endforeach
        </ul>

        <div class="footer">
            <div>Emergency Contact: Lab In-charge / Principal's Office</div>
            <div>Generated by Multischool ERP Lab Safety System</div>
        </div>
    </div>
</body>
</html>

