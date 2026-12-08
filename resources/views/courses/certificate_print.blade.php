<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate {{ $cert->certificate_no }} · {{ $cert->learner_name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Inter:wght@400;500;600;700&family=Great+Vibes&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @page { size: A4 landscape; margin: 0; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            background: #e2e8f0;
            font-family: 'Inter', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .cert-container {
            width: 1050px;
            height: 720px;
            background: #ffffff;
            padding: 26px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.18);
            position: relative;
        }
        .cert-outer-border {
            border: 6px double #1e3a8a;
            height: 100%;
            padding: 28px 36px;
            position: relative;
            background: radial-gradient(circle at center, #ffffff 0%, #fcfbf7 100%);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: center;
        }
        .cert-inner-rule {
            position: absolute;
            inset: 10px;
            border: 1px solid rgba(180, 83, 9, 0.35);
            pointer-events: none;
        }
        .cert-header h1 {
            font-family: 'Cinzel', serif;
            font-size: 26px;
            color: #0b1a3d;
            margin: 0;
            letter-spacing: 2.5px;
            text-transform: uppercase;
        }
        .cert-header h4 {
            font-family: 'Cinzel', serif;
            font-size: 13px;
            color: #475569;
            margin: 5px 0 0;
            letter-spacing: 3px;
            text-transform: uppercase;
        }
        .cert-title {
            font-family: 'Cinzel', serif;
            font-size: 34px;
            font-weight: 800;
            color: #b45309;
            letter-spacing: 4px;
            margin: 18px 0 6px;
            text-transform: uppercase;
        }
        .cert-subtitle {
            font-size: 13px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: 600;
        }
        .cert-name {
            font-family: 'Great Vibes', cursive;
            font-size: 58px;
            color: #0f172a;
            margin: 8px 0;
            line-height: 1.15;
        }
        .cert-body {
            font-size: 15px;
            color: #334155;
            max-width: 780px;
            margin: 0 auto;
            line-height: 1.6;
        }
        .cert-course-name {
            font-size: 21px;
            font-weight: 800;
            color: #1e3a8a;
            margin-top: 6px;
        }
        .cert-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding: 0 36px;
            margin-top: 16px;
        }
        .sig-block { text-align: center; width: 220px; }
        .sig-line {
            border-top: 1px solid #94a3b8;
            margin-top: 48px;
            padding-top: 6px;
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
        }
        .sig-title {
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .cert-badge { display: flex; flex-direction: column; align-items: center; }
        .cert-seal {
            width: 82px;
            height: 82px;
            border-radius: 50%;
            border: 3px dashed #b45309;
            background: rgba(254, 243, 199, 0.35);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #b45309;
            font-size: 11px;
            font-weight: 800;
            margin-bottom: 6px;
        }
        .cert-no { font-size: 11px; color: #64748b; font-family: monospace; }
        .no-print-bar {
            position: fixed;
            top: 16px;
            right: 20px;
            z-index: 9999;
            display: flex;
            gap: 8px;
        }
        .btn-print {
            background: #1e3a8a;
            color: #fff;
            border: none;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .cert-container { box-shadow: none; width: 100vw; height: 100vh; }
            .no-print-bar { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <button class="btn-print" onclick="window.print()">
            <i class="fa-solid fa-print"></i> Print / Save PDF
        </button>
        <button class="btn-print" style="background:#475569;" onclick="window.close()">
            Close
        </button>
    </div>

    <div class="cert-container">
        <div class="cert-outer-border">
            <div class="cert-inner-rule"></div>

            <div class="cert-header">
                <h1>{{ $school->name ?? 'School Academy' }}</h1>
                <h4>Online Courses &amp; Learning Management Academy</h4>
                <div class="cert-title">Certificate of {{ ucfirst($cert->kind) }}</div>
                <div class="cert-subtitle">This is officially presented to</div>
            </div>

            <div class="cert-name">{{ $cert->learner_name }}</div>

            <div class="cert-body">
                for successfully meeting all academic requirements, practical projects, check-in assessments, and curriculum modules for
                <div class="cert-course-name">{{ $cert->course->title ?? 'Online Specialization Course' }}</div>
                @if($cert->score)
                    <div style="font-weight: 700; color: #047857; margin-top: 6px;">with an overall score of {{ $cert->score }}% Distinction</div>
                @endif
                <div style="font-size: 13px; color: #64748b; margin-top: 6px;">
                    Issued on {{ $cert->issued_at ? $cert->issued_at->format('F d, Y') : date('F d, Y') }}
                </div>
            </div>

            <div class="cert-footer">
                <div class="sig-block">
                    <div class="sig-line">{{ $cert->course->lead_instructor_name ?? 'Lead Course Instructor' }}</div>
                    <div class="sig-title">Lead Instructor</div>
                </div>

                <div class="cert-badge">
                    <div class="cert-seal">
                        <i class="fa-solid fa-certificate" style="font-size: 22px; margin-bottom: 3px;"></i>
                        <span>OFFICIAL</span>
                    </div>
                    <div class="cert-no">Cert No: {{ $cert->certificate_no }}</div>
                </div>

                <div class="sig-block">
                    <div class="sig-line">Authorized Signatory</div>
                    <div class="sig-title">Principal &amp; Director of Studies</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
