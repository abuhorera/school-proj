<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate {{ $cert->certificate_no }} · {{ $cert->learner_name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Inter:wght@400;500;600;700&family=Great+Vibes&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }
        body {
            margin: 0;
            padding: 20px;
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
            background: #fff;
            padding: 30px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            position: relative;
            box-sizing: border-box;
        }
        .cert-outer-border {
            border: 6px double #1e3a8a;
            height: 100%;
            padding: 25px;
            box-sizing: border-box;
            position: relative;
            background: radial-gradient(circle at center, #ffffff 0%, #fcfbf9 100%);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: center;
        }
        .cert-header h1 {
            font-family: 'Cinzel', serif;
            font-size: 28px;
            color: #1e3a8a;
            margin: 0;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        .cert-header h4 {
            font-family: 'Cinzel', serif;
            font-size: 16px;
            color: #475569;
            margin: 4px 0 0 0;
            letter-spacing: 3px;
            text-transform: uppercase;
        }
        .cert-title {
            font-family: 'Cinzel', serif;
            font-size: 34px;
            font-weight: 800;
            color: #b45309;
            letter-spacing: 4px;
            margin: 15px 0 5px 0;
            text-transform: uppercase;
        }
        .cert-subtitle {
            font-size: 14px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }
        .cert-name {
            font-family: 'Great Vibes', cursive;
            font-size: 54px;
            color: #1e293b;
            margin: 10px 0;
            line-height: 1.2;
        }
        .cert-body {
            font-size: 15px;
            color: #334155;
            max-width: 800px;
            margin: 0 auto;
            line-height: 1.6;
        }
        .cert-course-name {
            font-size: 20px;
            font-weight: 700;
            color: #1e3a8a;
            margin-top: 4px;
        }
        .cert-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding: 0 40px;
            margin-top: 20px;
        }
        .sig-block {
            text-align: center;
            width: 220px;
        }
        .sig-line {
            border-top: 1px solid #94a3b8;
            margin-top: 50px;
            padding-top: 6px;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
        }
        .sig-title {
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
        }
        .cert-badge {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .cert-seal {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 3px dashed #b45309;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #b45309;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .cert-no {
            font-size: 11px;
            color: #64748b;
            font-family: monospace;
        }
        .no-print-bar {
            position: fixed;
            top: 15px;
            right: 20px;
            z-index: 9999;
            display: flex;
            gap: 10px;
        }
        .btn-print {
            background: #1e3a8a;
            color: #fff;
            border: none;
            padding: 10px 18px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .cert-container {
                box-shadow: none;
                width: 100vw;
                height: 100vh;
            }
            .no-print-bar {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <button class="btn-print" onclick="window.print()">
            <i class="fas fa-print"></i> Print / Save PDF
        </button>
        <button class="btn-print" style="background:#64748b;" onclick="window.close()">
            Close
        </button>
    </div>

    <div class="cert-container">
        <div class="cert-outer-border">
            <div class="cert-header">
                <h1>Mount Carmel High School</h1>
                <h4>Online Courses &amp; Learning Management Academy</h4>
                <div class="cert-title">Certificate of {{ ucfirst($cert->kind) }}</div>
                <div class="cert-subtitle">This is officially presented to</div>
            </div>

            <div class="cert-name">
                {{ $cert->learner_name }}
            </div>

            <div class="cert-body">
                for successfully meeting all academic requirements, practical projects, check-in quizzes, and curriculum modules for
                <div class="cert-course-name">{{ $cert->course->title ?? 'Online Specialization Course' }}</div>
                @if($cert->score)
                    <div style="font-weight: 600; color: #047857; margin-top: 4px;">with an overall grade of {{ $cert->score }}% Distinction</div>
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
                        <i class="fas fa-certificate fa-2x mb-1"></i>
                        <span>OFFICIAL</span>
                    </div>
                    <div class="cert-no">Cert No: {{ $cert->certificate_no }}</div>
                </div>

                <div class="sig-block">
                    <div class="sig-line">Dr. Alok Nath, Ph.D.</div>
                    <div class="sig-title">Principal &amp; Director of Studies</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

