<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safety Rules — {{ $lab->name }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 28px;
            color: #0f172a;
        }
        .print-btn-bar { text-align: center; margin-bottom: 18px; }
        .print-btn {
            background: #ea580c;
            color: #fff;
            border: none;
            padding: 10px 22px;
            font-size: 14px;
            font-weight: 700;
            border-radius: 10px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(234, 88, 12, 0.3);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .page {
            max-width: 820px;
            margin: 0 auto;
            background: #fff;
            padding: 44px;
            border-radius: 18px;
            box-shadow: 0 12px 30px -8px rgba(15, 23, 42, 0.08);
            border: 2px solid #cbd5e1;
        }
        .header {
            text-align: center;
            border-bottom: 3px double #0b1a3d;
            padding-bottom: 22px;
            margin-bottom: 28px;
        }
        .school-name {
            font-size: 1.2rem;
            font-weight: 800;
            color: #ea580c;
            text-transform: uppercase;
            letter-spacing: .08em;
            margin-bottom: 6px;
        }
        .doc-title {
            font-size: 2.15rem;
            font-weight: 800;
            color: #0b1a3d;
            margin: 0 0 8px;
        }
        .lab-subtitle { font-size: 1rem; color: #64748b; font-weight: 600; }
        .banner {
            background: #fff7ed;
            border: 2px solid #fed7aa;
            border-radius: 14px;
            padding: 16px 20px;
            margin-bottom: 28px;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .banner-icon { font-size: 1.9rem; color: #ea580c; }
        .banner-text h4 { margin: 0 0 4px; color: #9a3412; font-size: 1.05rem; font-weight: 800; letter-spacing: .03em; }
        .banner-text p { margin: 0; color: #c2410c; font-size: .9rem; }
        .rules-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 12px; }
        .rule-item {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 13px 16px;
            background: #f8fafc;
            border-radius: 12px;
            border-left: 4px solid #0b1a3d;
            font-size: 1rem;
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
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: .82rem;
            color: #64748b;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .page { border: none; box-shadow: none; padding: 24px; }
            .print-btn-bar { display: none; }
        }
    </style>
</head>
<body>
    <div class="print-btn-bar">
        <button class="print-btn" onclick="window.print()">
            <i class="fa-solid fa-print"></i> Print Safety Poster (A4)
        </button>
    </div>

    <div class="page">
        <div class="header">
            <div class="school-name">{{ $school->name ?? 'School Laboratory' }}</div>
            <h1 class="doc-title">Lab Safety Rules</h1>
            <div class="lab-subtitle">
                {{ $lab->name }} · {{ $lab->code }} · {{ $lab->floor ?? 'Floor 1' }}
            </div>
        </div>

        <div class="banner">
            <div class="banner-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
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
            <div>Emergency Contact: Lab In-Charge / Principal's Office</div>
            <div>{{ $school->name ?? 'School ERP' }} · Lab Safety System</div>
        </div>
    </div>
</body>
</html>
