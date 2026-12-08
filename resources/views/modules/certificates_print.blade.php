<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isPreview ? 'Template Preview' : 'Official Certificate' }} · {{ $school->name ?? 'School ERP' }}</title>
    <style>
        @php
            $cssSize = in_array($pageSize ?? 'A4', ['A4', 'A5', 'Letter'], true) ? $pageSize : 'A4';
            $cssOrient = ($layout ?? 'Portrait') === 'Landscape' ? 'landscape' : 'portrait';
        @endphp
        @page {
            size: {{ $cssSize }} {{ $cssOrient }};
            margin: 6mm;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 18px;
            background: #e2e8f0;
            font-family: Georgia, "Times New Roman", serif;
            color: #1e293b;
        }
        .toolbar {
            position: sticky;
            top: 10px;
            z-index: 30;
            max-width: 980px;
            margin: 0 auto 18px;
            background: #0f172a;
            color: #fff;
            padding: 10px 16px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 13px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, .25);
        }
        .toolbar a, .toolbar button {
            padding: 7px 14px;
            border-radius: 8px;
            border: 0;
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-back { background: #334155; color: #f8fafc; }
        .btn-print { background: #2563eb; color: #fff; }
        .sheet {
            margin: 0 auto 24px;
            background: #fff;
            position: relative;
            box-shadow: 0 14px 34px rgba(15, 23, 42, .14);
            padding: 20px;
            overflow: hidden;
            page-break-after: always;
        }
        .sheet:last-of-type { page-break-after: auto; }
        .sheet-portrait { width: 210mm; min-height: 285mm; }
        .sheet-landscape { width: 285mm; min-height: 196mm; }
        .frame {
            position: relative;
            z-index: 2;
            height: 100%;
            min-height: inherit;
            padding: 26px 32px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .border-classic { border: 4px double var(--accent); }
        .border-ornate { border: 6px ridge var(--accent); outline: 2px solid var(--accent); outline-offset: -12px; }
        .border-modern { border: 2px solid var(--accent); border-top: 10px solid var(--accent); }
        .border-minimal { border: 1px solid #cbd5e1; }
        .bg-watermark {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: .09;
            z-index: 0;
            pointer-events: none;
        }
        .status-stamp {
            position: absolute;
            top: 46%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-24deg);
            font-family: system-ui, sans-serif;
            font-size: 56px;
            font-weight: 900;
            letter-spacing: 6px;
            padding: 10px 28px;
            border: 5px solid;
            opacity: .22;
            z-index: 10;
            pointer-events: none;
        }
        .stamp-revoked { color: #dc2626; border-color: #dc2626; }
        .stamp-preview { color: #475569; border-color: #475569; }
        .header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            border-bottom: 2px solid var(--accent);
            padding-bottom: 14px;
        }
        .school-logo { height: 64px; width: 64px; object-fit: contain; }
        .school-title { text-align: center; flex: 1; }
        .school-title h1 {
            margin: 0;
            font-size: 24px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--accent-readable, var(--accent));
        }
        .school-sub {
            margin-top: 4px;
            font-family: system-ui, sans-serif;
            font-size: 11px;
            color: #475569;
        }
        .meta-bar {
            display: flex;
            justify-content: space-between;
            font-family: system-ui, sans-serif;
            font-size: 11px;
            color: #475569;
            margin-top: 12px;
        }
        .cert-badge { text-align: center; margin: 22px 0 18px; }
        .cert-badge span {
            display: inline-block;
            padding: 7px 26px;
            border: 1.5px solid var(--accent-readable, var(--accent));
            color: var(--accent-readable, var(--accent));
            font-size: 18px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .cert-body {
            font-size: 15px;
            line-height: 1.85;
            color: #1e293b;
            text-align: justify;
            margin: 12px 0;
        }
        .cert-footer-note {
            margin-top: 14px;
            font-size: 12px;
            font-style: italic;
            color: #475569;
            text-align: center;
        }
        .sig-row {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            margin-top: 16px;
        }
        .sig-col {
            width: 32%;
            text-align: center;
            font-family: system-ui, sans-serif;
            font-size: 10.5px;
        }
        .sig-line {
            border-top: 1.2px solid #334155;
            padding-top: 5px;
            font-weight: 700;
            color: #1e293b;
        }
        .sig-img { max-height: 44px; max-width: 130px; object-fit: contain; margin-bottom: 3px; }
        .seal-img { max-height: 64px; max-width: 88px; object-fit: contain; }
        .verify-foot {
            margin-top: 10px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 6px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-family: system-ui, sans-serif;
            font-size: 9.5px;
            color: #64748b;
        }
        .barcode-box { width: 155px; }
        .barcode-bars { display: flex; align-items: stretch; height: 22px; width: 100%; background: #fff; }
        .barcode-bars span { display: block; height: 100%; }
        .barcode-bars span.dark { background: #000; }
        .barcode-text { font-family: "Courier New", monospace; font-size: 8.5px; font-weight: 700; text-align: center; margin-top: 2px; color: #334155; }

        /* =========================================================
           EXECUTIVE INDIAN SCHOOL TRANSFER CERTIFICATE (DPS / CBSE + CLASSIC)
           ========================================================= */
        .itc-sheet {
            padding: 8px !important;
            background: #fdf9ec !important;
            font-family: Georgia, "Times New Roman", serif;
            color: #0f172a;
        }
        .itc-sheet.itc-classic {
            background: #ffffff !important;
        }
        .itc-outer-frame {
            position: relative;
            z-index: 2;
            border: 2.5px solid var(--accent, #14532d);
            padding: 4px;
            min-height: calc(285mm - 16px);
            display: flex;
            flex-direction: column;
        }
        .itc-inner-frame {
            position: relative;
            border: 1px solid var(--accent, #14532d);
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .itc-watermark {
            position: absolute;
            top: 54%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 290px;
            height: 290px;
            opacity: 0.055;
            pointer-events: none;
            z-index: 0;
        }
        /* Emerald / DPS Split Banner */
        .itc-banner {
            display: flex;
            align-items: stretch;
            width: 100%;
            border-bottom: 3px solid #c59b27;
            position: relative;
            z-index: 2;
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
        }
        .itc-banner-left {
            flex: 1 1 67%;
            background: var(--accent, #14532d);
            color: var(--band-text, #ffffff);
            padding: 13px 18px;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .itc-crest-box {
            width: 66px;
            height: 66px;
            border-radius: 12px;
            background: #ffffff;
            border: 2px solid #d4af37;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4px;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(0,0,0,.18);
        }
        .itc-crest-box img { max-width: 100%; max-height: 100%; object-fit: contain; }
        .itc-banner-left h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }
        .itc-banner-left .itc-addr {
            font-size: 11.5px;
            font-weight: 600;
            margin-top: 3px;
            opacity: .95;
        }
        .itc-banner-left .itc-aegis {
            font-size: 10px;
            font-style: italic;
            margin-top: 3px;
            color: var(--band-text, #fef3c7);
            opacity: 0.9;
        }
        .itc-banner-right {
            flex: 0 0 33%;
            background: #a7d797;
            color: var(--accent, #14532d);
            padding: 12px 14px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            border-left: 2px solid #c59b27;
        }
        .itc-banner-right .itc-kicker {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .itc-banner-right .itc-session {
            font-size: 23px;
            font-weight: 900;
            line-height: 1.15;
            margin: 2px 0;
        }
        .itc-banner-right .itc-subtag {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            opacity: .85;
        }
        /* Classic White Institutional Header */
        .itc-classic-header {
            padding: 14px 24px 10px;
            border-bottom: 3px double var(--accent, #1e293b);
            display: flex;
            align-items: center;
            gap: 16px;
            position: relative;
            z-index: 2;
        }
        .itc-classic-header .itc-classic-title {
            flex: 1;
            text-align: center;
        }
        .itc-classic-header h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--accent, #0f172a);
        }
        .itc-classic-header .itc-addr {
            font-family: system-ui, sans-serif;
            font-size: 11px;
            font-weight: 600;
            color: #334155;
            margin-top: 3px;
        }
        .itc-classic-header .itc-aegis {
            font-family: system-ui, sans-serif;
            font-size: 10px;
            color: #475569;
            margin-top: 2px;
        }
        .itc-content {
            position: relative;
            z-index: 2;
            padding: 12px 24px 14px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .itc-top-strip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-family: system-ui, sans-serif;
            font-size: 11px;
            margin-bottom: 6px;
        }
        .itc-serial-stamp {
            font-family: "Courier New", monospace;
            font-size: 14px;
            font-weight: 900;
            color: #b91c1c;
            letter-spacing: 0.8px;
            border: 1.5px dashed rgba(185, 28, 28, .45);
            background: rgba(254, 226, 226, .35);
            padding: 2px 9px;
            border-radius: 4px;
        }
        .itc-title-wrap {
            text-align: center;
            margin: 4px 0 10px;
        }
        .itc-title-box {
            display: inline-block;
            border: 2px solid var(--accent, #14532d);
            box-shadow: 3px 3px 0 var(--accent, #14532d);
            background: #ffffff;
            color: var(--accent, #14532d);
            padding: 5px 26px;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 14.5px;
            font-weight: 900;
            letter-spacing: 1.8px;
            text-transform: uppercase;
        }
        .itc-meta-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 6px 12px;
            background: rgba(255, 255, 255, .65);
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 6px 10px;
            margin-bottom: 10px;
            font-family: system-ui, sans-serif;
            font-size: 10.5px;
        }
        .itc-meta-cell .k {
            display: block;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
            font-weight: 700;
        }
        .itc-meta-cell .v {
            font-weight: 800;
            color: #1e3a8a;
        }
        .tc-ledger {
            font-size: 11.4px;
            line-height: 1.55;
        }
        .tc-line, .tc-subline {
            display: flex;
            align-items: baseline;
            gap: 8px;
            margin-bottom: 4.5px;
        }
        .tc-subline { padding-left: 22px; }
        .tc-lbl {
            white-space: nowrap;
            color: #1e293b;
            font-weight: 500;
        }
        .tc-val {
            flex: 1;
            border-bottom: 1.5px dotted #64748b;
            padding: 0 6px 1px;
            font-family: system-ui, -apple-system, sans-serif;
            font-weight: 700;
            font-size: 11.2px;
            color: #1e3a8a;
            min-height: 16px;
        }
        .tc-val-short { flex: 0 0 135px; }
        .itc-declaration {
            margin-top: 8px;
            padding: 7px 12px;
            border-left: 3px solid var(--accent, #14532d);
            background: rgba(255, 255, 255, .72);
            border-top: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
            font-size: 10.5px;
            font-style: italic;
            color: #334155;
            line-height: 1.45;
        }
        .itc-seal-svg {
            width: 68px;
            height: 68px;
            transform: rotate(-8deg);
            opacity: 0.82;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; margin: 0; padding: 8px; }
            .itc-sheet { padding: 4px !important; }
            .barcode-bars, .barcode-bars span,
            .itc-sheet, .itc-banner-left, .itc-banner-right, .itc-title-box, .itc-serial-stamp, .itc-meta-grid {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <strong>{{ $isPreview ? 'Template Preview Mode' : 'Official Certificate Print Sheet' }}</strong>
            <span style="opacity:.7; margin-left:8px;">{{ count($cards) }} document(s)</span>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="{{ $backUrl ?? route('modules.certificates') }}" class="btn-back">Back</a>
            <button type="button" onclick="window.print()" class="btn-print">Print / Save PDF</button>
        </div>
    </div>

    @foreach($cards as $card)
        @php
            $isLandscape = ($card['layout'] ?? 'Portrait') === 'Landscape';
            $borderStyle = $card['border_style'] ?? 'classic';
            $borderClass = 'border-' . $borderStyle;
            $accent = $card['accent_color'] ?? '#1e3a8a';
            $logoPath = !empty($card['school_logo']) && !str_contains($card['school_logo'], '..') && file_exists(public_path($card['school_logo']))
                ? asset($card['school_logo'])
                : null;
            $bgPath = !empty($card['background_image']) ? asset('storage/' . $card['background_image']) : null;
            $sigPath = !empty($card['signature_image'])
                ? (file_exists(public_path($card['signature_image'])) ? asset($card['signature_image']) : asset('storage/' . $card['signature_image']))
                : null;
            $sealPath = !empty($card['seal_image'])
                ? (file_exists(public_path($card['seal_image'])) ? asset($card['seal_image']) : asset('storage/' . $card['seal_image']))
                : null;
            $isIndianTc = in_array($borderStyle, ['indian_tc', 'indian_tc_classic'], true);
            $isClassicTc = $borderStyle === 'indian_tc_classic';
            if ($borderStyle === 'indian_tc' && $accent === '#1e3a8a') {
                $accent = '#14532d';
            }
            $schoolDisplay = $card['school_name'] ?: strip_tags((string) ($card['header_html'] ?? ''));
            $shortSchool = \Illuminate\Support\Str::limit(strtoupper($schoolDisplay ?: 'OFFICIAL SCHOOL SEAL'), 28, '');
            $bandText = \App\Support\IdCard::contrastText($accent, '#1e3a8a');
            $accentReadable = \App\Support\IdCard::readableOnWhite($accent, '#1e3a8a');
        @endphp

        @if($isIndianTc)
            <div class="sheet {{ $isLandscape ? 'sheet-landscape' : 'sheet-portrait' }} itc-sheet {{ $isClassicTc ? 'itc-classic' : '' }}" style="--accent: {{ $accent }}; --band-text: {{ $bandText }}; --accent-readable: {{ $accentReadable }};">
                @if($bgPath)
                    <img src="{{ $bgPath }}" alt="" class="bg-watermark">
                @endif

                @if(($card['status'] ?? 'issued') === 'revoked')
                    <div class="status-stamp stamp-revoked">REVOKED</div>
                @elseif($isPreview)
                    <div class="status-stamp stamp-preview">PREVIEW</div>
                @endif

                <div class="itc-outer-frame">
                    <div class="itc-inner-frame">
                        <!-- Faint Watermark Crest behind certificate body -->
                        @if($logoPath)
                            <img src="{{ $logoPath }}" alt="" class="itc-watermark" style="object-fit:contain;">
                        @else
                            <svg class="itc-watermark" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="60" cy="60" r="54" stroke="{{ $accent }}" stroke-width="3" stroke-dasharray="4 3"/>
                                <path d="M60 16L94 30V58C94 80 79 97 60 105C41 97 26 80 26 58V30L60 16Z" stroke="{{ $accent }}" stroke-width="3" fill="{{ $accent }}" fill-opacity="0.18"/>
                                <path d="M40 50C47 46 54 46 60 50C66 46 73 46 80 50V72C73 68 66 68 60 72C54 68 47 68 40 72V50Z" stroke="{{ $accent }}" stroke-width="2.5" fill="none"/>
                                <line x1="60" y1="50" x2="60" y2="72" stroke="{{ $accent }}" stroke-width="2"/>
                            </svg>
                        @endif

                        @if($isClassicTc)
                            <div class="itc-classic-header">
                                <div class="itc-crest-box" style="border-color: {{ $accent }};">
                                    @if($logoPath)
                                        <img src="{{ $logoPath }}" alt="Crest">
                                    @else
                                        <svg viewBox="0 0 64 64" width="46" height="46" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M32 6L54 15V31C54 44 44 54 32 59C20 54 10 44 10 31V15L32 6Z" fill="{{ $accent }}" fill-opacity="0.12" stroke="{{ $accent }}" stroke-width="2.5"/>
                                            <path d="M20 26C24 23 28 23 32 26C36 23 40 23 44 26V40C40 37 36 37 32 40C28 37 24 37 20 40V26Z" stroke="{{ $accent }}" stroke-width="2" fill="#fff"/>
                                            <circle cx="32" cy="18" r="3" fill="#c59b27"/>
                                        </svg>
                                    @endif
                                </div>
                                <div class="itc-classic-title">
                                    <h1>{!! $card['header_html'] ?: e($card['school_name']) !!}</h1>
                                    @if(!empty($card['school_address']))
                                        <div class="itc-addr">{{ $card['school_address'] }}</div>
                                    @endif
                                    <div class="itc-aegis">
                                        {{ collect([
                                            !empty($card['board']) ? 'Affiliated to ' . $card['board'] : null,
                                            !empty($card['affiliation_no']) ? 'Affiliation No: ' . $card['affiliation_no'] : null,
                                            !empty($card['school_phone']) ? 'Ph: ' . $card['school_phone'] : null,
                                            !empty($card['school_email']) ? $card['school_email'] : null,
                                        ])->filter()->implode(' • ') }}
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="itc-banner">
                                <div class="itc-banner-left">
                                    <div class="itc-crest-box">
                                        @if($logoPath)
                                            <img src="{{ $logoPath }}" alt="School Crest">
                                        @else
                                            <svg viewBox="0 0 64 64" width="46" height="46" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M32 6L54 15V31C54 44 44 54 32 59C20 54 10 44 10 31V15L32 6Z" fill="{{ $accent }}" fill-opacity="0.14" stroke="{{ $accent }}" stroke-width="2.5"/>
                                                <path d="M20 26C24 23 28 23 32 26C36 23 40 23 44 26V40C40 37 36 37 32 40C28 37 24 37 20 40V26Z" stroke="{{ $accent }}" stroke-width="2" fill="#fff"/>
                                                <circle cx="32" cy="18" r="3.2" fill="#c59b27"/>
                                            </svg>
                                        @endif
                                    </div>
                                    <div>
                                        <h1>{!! $card['header_html'] ?: e($card['school_name']) !!}</h1>
                                        @if(!empty($card['school_address']))
                                            <div class="itc-addr">{{ $card['school_address'] }}</div>
                                        @endif
                                        @if(!empty($card['board']) || !empty($card['affiliation_no']) || !empty($card['school_phone']))
                                            <div class="itc-aegis">
                                                {{ collect([
                                                    !empty($card['board']) ? 'Affiliated to ' . $card['board'] : null,
                                                    !empty($card['affiliation_no']) ? 'Affiliation No. ' . $card['affiliation_no'] : null,
                                                    !empty($card['school_phone']) ? 'Ph: ' . $card['school_phone'] : null,
                                                ])->filter()->implode(' • ') }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="itc-banner-right">
                                    <div class="itc-kicker">{{ $card['certificate_type'] ?: 'Transfer Certificate' }}</div>
                                    <div class="itc-session">{{ $card['academic_session'] ?: date('Y') . '-' . (date('Y') + 1) }}</div>
                                    <div class="itc-subtag">Official Student Record</div>
                                </div>
                            </div>
                        @endif

                        <div class="itc-content">
                            <div>
                                <div class="itc-top-strip">
                                    <div>
                                        <span style="font-weight:700; color:#334155;">Sl. No.:</span>
                                        <span class="itc-serial-stamp">{{ $card['certificate_no'] }}</span>
                                    </div>
                                    <div>
                                        <span style="font-weight:700; color:#334155;">Date of Issue:</span>
                                        <span style="font-weight:800; color:#1e3a8a; border-bottom:1.5px dotted #64748b; padding:0 6px;">{{ $card['issue_date'] }}</span>
                                    </div>
                                </div>

                                <div class="itc-title-wrap">
                                    <span class="itc-title-box">TRANSFER CERTIFICATE</span>
                                </div>

                                <div class="itc-meta-grid">
                                    <div class="itc-meta-cell">
                                        <span class="k">Affiliation No.</span>
                                        <span class="v">{{ !empty($card['affiliation_no']) ? $card['affiliation_no'] : '—' }}</span>
                                    </div>
                                    <div class="itc-meta-cell">
                                        <span class="k">School Code</span>
                                        <span class="v">{{ !empty($card['school_code']) ? $card['school_code'] : '—' }}</span>
                                    </div>
                                    <div class="itc-meta-cell">
                                        <span class="k">Book No.</span>
                                        <span class="v">{{ !empty($card['book_no']) ? $card['book_no'] : '—' }}</span>
                                    </div>
                                    <div class="itc-meta-cell">
                                        <span class="k">Admission No.</span>
                                        <span class="v">{{ !empty($card['admission_no']) ? $card['admission_no'] : '—' }}</span>
                                    </div>
                                </div>

                                <div class="tc-ledger-wrap">
                                    {!! $card['body_html'] !!}
                                </div>

                                <div class="itc-declaration">
                                    {!! !empty($card['footer_html']) ? $card['footer_html'] : 'Certified that the above particulars are in accordance with the School Admission &amp; Withdrawal Register.' !!}
                                </div>
                            </div>

                            <div>
                                <div class="sig-row">
                                    <div class="sig-col">
                                        <div style="height:44px;"></div>
                                        <div class="sig-line">{{ $card['signatory_left_label'] ?? 'Prepared by / Office Asstt.' }}</div>
                                    </div>
                                    <div class="sig-col">
                                        @if($sealPath)
                                            <img src="{{ $sealPath }}" alt="Official Seal" class="seal-img">
                                        @else
                                            <svg class="itc-seal-svg" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                                                <circle cx="50" cy="50" r="45" fill="none" stroke="#1e3a8a" stroke-width="2.4"/>
                                                <circle cx="50" cy="50" r="39" fill="none" stroke="#1e3a8a" stroke-width="1" stroke-dasharray="2 2"/>
                                                <circle cx="50" cy="50" r="24" fill="none" stroke="#1e3a8a" stroke-width="1.2"/>
                                                <defs><path id="sealArc{{ $loop->index }}" d="M 18,50 A 32,32 0 1,1 82,50 A 32,32 0 1,1 18,50"/></defs>
                                                <text font-size="6.4" font-family="system-ui, sans-serif" font-weight="800" fill="#1e3a8a" letter-spacing="1.1">
                                                    <textPath href="#sealArc{{ $loop->index }}" startOffset="4%">{{ $shortSchool }} •</textPath>
                                                </text>
                                                <text x="50" y="48" text-anchor="middle" font-size="7" font-family="system-ui, sans-serif" font-weight="900" fill="#1e3a8a">OFFICIAL</text>
                                                <text x="50" y="57" text-anchor="middle" font-size="7" font-family="system-ui, sans-serif" font-weight="900" fill="#1e3a8a">SEAL</text>
                                            </svg>
                                        @endif
                                        <div class="sig-line">Checked by / School Seal</div>
                                    </div>
                                    <div class="sig-col">
                                        @if($sigPath)
                                            <img src="{{ $sigPath }}" alt="Principal Signature" class="sig-img">
                                        @else
                                            <div style="height:44px;"></div>
                                        @endif
                                        <div class="sig-line">{{ $card['signatory_right_label'] ?? 'Principal Signature' }}</div>
                                    </div>
                                </div>

                                <div class="verify-foot">
                                    <div>
                                        <strong>Verification Code:</strong> {{ $card['verification_code'] }}
                                        @if(!empty($card['verify_url']))
                                            · Verify at {{ $card['verify_url'] }}
                                        @endif
                                    </div>
                                    @if(!empty($card['barcode']['bars']))
                                        <div class="barcode-box">
                                            <div class="barcode-bars">
                                                @foreach($card['barcode']['bars'] as $bar)
                                                    <span class="{{ $bar['dark'] ? 'dark' : '' }}" style="width: {{ round($bar['units'] / $card['barcode']['units'] * 100, 4) }}%;"></span>
                                                @endforeach
                                            </div>
                                            <div class="barcode-text">{{ $card['barcode']['text'] }}</div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="sheet {{ $isLandscape ? 'sheet-landscape' : 'sheet-portrait' }}" style="--accent: {{ $accent }}; --band-text: {{ $bandText }}; --accent-readable: {{ $accentReadable }};">
                @if($bgPath)
                    <img src="{{ $bgPath }}" alt="" class="bg-watermark">
                @endif

                @if(($card['status'] ?? 'issued') === 'revoked')
                    <div class="status-stamp stamp-revoked">REVOKED</div>
                @elseif($isPreview)
                    <div class="status-stamp stamp-preview">PREVIEW</div>
                @endif

                <div class="frame {{ $borderClass }}">
                    <div>
                        <div class="header-row">
                            @if($logoPath)
                                <img src="{{ $logoPath }}" alt="School Logo" class="school-logo">
                            @endif
                            <div class="school-title">
                                <h1>{!! $card['header_html'] ?: e($card['school_name']) !!}</h1>
                                @if(!empty($card['school_address']) || !empty($card['school_phone']) || !empty($card['school_email']))
                                    <div class="school-sub">
                                        {{ collect([$card['school_address'] ?? null, $card['school_phone'] ?? null, $card['school_email'] ?? null])->filter()->implode(' • ') }}
                                    </div>
                                @endif
                            </div>
                            @if($logoPath)
                                <div style="width:64px;"></div>
                            @endif
                        </div>

                        <div class="meta-bar">
                            <span><strong>Certificate No:</strong> {{ $card['certificate_no'] }}</span>
                            <span><strong>Date of Issue:</strong> {{ $card['issue_date'] }}</span>
                        </div>

                        <div class="cert-badge">
                            <span>{{ $card['certificate_type'] }}</span>
                        </div>

                        <div class="cert-body">
                            {!! $card['body_html'] !!}
                        </div>

                        @if(!empty($card['footer_html']))
                            <div class="cert-footer-note">{!! $card['footer_html'] !!}</div>
                        @endif
                    </div>

                    <div>
                        <div class="sig-row" style="margin-top:34px;">
                            <div class="sig-col">
                                <div style="height:46px;"></div>
                                <div class="sig-line">{{ $card['signatory_left_label'] ?? 'Office Clerk' }}</div>
                            </div>
                            <div class="sig-col">
                                @if($sealPath)
                                    <img src="{{ $sealPath }}" alt="Official Seal" class="seal-img">
                                @else
                                    <div style="height:46px;"></div>
                                @endif
                                <div style="font-size:10px; color:#64748b; text-transform:uppercase;">Official Seal</div>
                            </div>
                            <div class="sig-col">
                                @if($sigPath)
                                    <img src="{{ $sigPath }}" alt="Authorized Signature" class="sig-img">
                                @else
                                    <div style="height:46px;"></div>
                                @endif
                                <div class="sig-line">{{ $card['signatory_right_label'] ?? 'Principal' }}</div>
                            </div>
                        </div>

                        <div class="verify-foot">
                            <div>
                                <strong>Verification Code:</strong> {{ $card['verification_code'] }}
                                @if(!empty($card['verify_url']))
                                    · Verify at {{ $card['verify_url'] }}
                                @endif
                            </div>
                            @if(!empty($card['barcode']['bars']))
                                <div class="barcode-box">
                                    <div class="barcode-bars">
                                        @foreach($card['barcode']['bars'] as $bar)
                                            <span class="{{ $bar['dark'] ? 'dark' : '' }}" style="width: {{ round($bar['units'] / $card['barcode']['units'] * 100, 4) }}%;"></span>
                                        @endforeach
                                    </div>
                                    <div class="barcode-text">{{ $card['barcode']['text'] }}</div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endforeach
</body>
</html>
