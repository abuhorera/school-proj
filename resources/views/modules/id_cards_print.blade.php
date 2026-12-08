@extends('layouts.app')

@section('title', 'ID Cards — Print Sheet')

@php
    /**
     * Typography scales with the card, not with CR80.
     *
     * Every size in this stylesheet used to be a fixed pt value tuned for a 54 mm card,
     * so choosing the A6 badge (105 × 148 mm) printed 5 pt rows on a card nearly three
     * times the area — a third of it empty. One factor, derived from the card's short
     * edge, drives all of them.
     */
    $cardShortEdge = min($cardWidthMm, $cardHeightMm);
    $scale = max(0.9, min(2.4, $cardShortEdge / 54));
    $isLandscape = $cardWidthMm > $cardHeightMm;
@endphp

@push('styles')
<style>
    /* ── Screen: a desk with paper sheets on it ─────────────────────────── */
    .imp-viewport {
        background-color: #e9ecef;
        padding: 24px 16px;
        overflow-x: auto;
        display: flex;
        flex-direction: column;
        align-items: center;
        min-height: calc(100vh - 220px);
    }

    .imp-sheet-info {
        text-align: center;
        color: #64748b;
        font-size: 0.85rem;
        font-weight: 600;
        letter-spacing: 0.3px;
        margin-bottom: 16px;
    }

    .imp-page {
        position: relative;
        background: #ffffff;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        margin: 0 auto 28px auto;
        overflow: hidden;
        box-sizing: border-box;
    }

    .imp-cell {
        position: absolute;
        box-sizing: border-box;
    }

    /* Crop marks are hairline black, not the light grey the sheet used to draw: a
       #94a3b8 line at 0.25 mm is below the threshold most laser drivers will put
       any toner on, so the marks were frequently absent from the printed sheet. */
    .imp-mark {
        position: absolute;
        background: #000000;
        pointer-events: none;
    }

    /* ── The card ───────────────────────────────────────────────────────── */
    .erp-card {
        width: 100%;
        height: 100%;
        background: #ffffff;
        box-sizing: border-box;
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        /* A guillotine cuts a straight line. The rounded corner is a screen
           affordance only; in print the card is squared off (see @media print)
           so the printed edge and the cut edge are the same edge. */
        border-radius: 3mm;
        border: 0.2mm solid #94a3b8;
        font-family: "Helvetica Neue", Arial, sans-serif;
        color: #0f172a;
    }

    .card-band {
        color: #ffffff;
        padding: calc(1.6mm * var(--s)) calc(2mm * var(--s));
        text-align: center;
        flex-shrink: 0;
    }

    .card-school {
        font-size: calc(7.4pt * var(--s));
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        line-height: 1.12;
    }

    .card-kind {
        font-size: calc(4.8pt * var(--s));
        font-weight: 700;
        opacity: 0.92;
        margin-top: calc(0.5mm * var(--s));
        letter-spacing: 0.4px;
        text-transform: uppercase;
    }

    .card-body {
        padding: calc(1.6mm * var(--s)) calc(2.2mm * var(--s));
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: calc(0.9mm * var(--s));
        min-height: 0;
    }

    .card-photo {
        /* The photo is the point of an ID card, so it takes the space the detail rows
           leave rather than sitting small above a void: the rows are anchored to the
           bottom of the body (margin-top: auto) and their number varies by design. */
        width: calc(19mm * var(--s));
        height: calc(23mm * var(--s));
        border: 0.2mm solid #cbd5e1;
        background: #f1f5f9;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        color: #64748b;
        font-size: calc(11pt * var(--s));
        flex-shrink: 0;
    }

    .card-photo img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* No photo on file is a fact about the record, so the card says so rather than
       presenting the initial as though it were the holder's likeness. */
    .card-photo-missing {
        flex-direction: column;
        gap: calc(0.4mm * var(--s));
    }

    .card-photo-missing small {
        font-size: calc(3.4pt * var(--s));
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.2px;
        color: #475569;
    }

    .card-name {
        font-size: calc(8pt * var(--s));
        font-weight: 800;
        line-height: 1.15;
        text-transform: uppercase;
    }

    .card-sub {
        font-size: calc(5.8pt * var(--s));
        font-weight: 700;
        margin-top: calc(0.3mm * var(--s));
    }

    .card-rows {
        width: 100%;
        border-top: 0.2mm solid #e2e8f0;
        padding-top: calc(0.9mm * var(--s));
        margin-top: auto;
        font-size: calc(5.6pt * var(--s));
        line-height: 1.3;
        text-align: left;
        color: #334155;
    }

    .card-row {
        display: flex;
        justify-content: space-between;
        gap: calc(1.2mm * var(--s));
        margin-bottom: calc(0.3mm * var(--s));
    }

    .card-row-label {
        color: #64748b;
        font-weight: 600;
        white-space: nowrap;
    }

    .card-row-value {
        font-weight: 700;
        color: #0f172a;
        text-align: right;
        overflow-wrap: anywhere;
    }

    .card-row-value.is-mono { font-family: "Courier New", monospace; }
    .card-row-value.is-accent { color: #be123c; }

    .card-foot {
        padding: calc(1mm * var(--s)) calc(2mm * var(--s));
        background: #f8fafc;
        border-top: 0.2mm solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: calc(1.5mm * var(--s));
        flex-shrink: 0;
    }

    /* A real Code 39 symbol: narrow and wide bars at a 1:3 ratio, drawn as flex
       children so the whole symbol scales with the card and still prints as solid
       black rectangles. The old card drew a Font Awesome barcode glyph next to the
       admission number — a picture of a barcode, which no scanner can read. */
    .card-barcode {
        flex: 1 1 auto;
        min-width: 0;
    }

    .card-barcode-bars {
        display: flex;
        align-items: stretch;
        height: calc(5mm * var(--s));
        width: 100%;
        background: #ffffff;
    }

    .card-barcode-bars span { display: block; height: 100%; }
    .card-barcode-bars span.dark { background: #000000; }

    .card-barcode-text {
        font-family: "Courier New", monospace;
        font-size: calc(4.6pt * var(--s));
        font-weight: 700;
        letter-spacing: 0.6px;
        color: #1e293b;
        margin-top: calc(0.3mm * var(--s));
        text-align: center;
    }

    .card-sign {
        flex: 0 0 auto;
        text-align: center;
        font-size: calc(4.4pt * var(--s));
        color: #334155;
        border-top: 0.2mm solid #64748b;
        padding-top: calc(0.4mm * var(--s));
        min-width: calc(14mm * var(--s));
        font-family: Georgia, serif;
        font-style: italic;
    }

    /* ── Landscape card ─────────────────────────────────────────────────────
       The old rule turned the whole card into a flex row, which made the footer
       band a third column: the barcode and signature were squeezed into a sliver
       beside the details instead of sitting along the bottom. A grid keeps the
       band down the left, the details on the right and the footer full width. */
    .erp-card.is-landscape {
        display: grid;
        grid-template-columns: 34% 1fr;
        grid-template-rows: 1fr auto;
        grid-template-areas:
            "band body"
            "foot foot";
    }

    .erp-card.is-landscape .card-band {
        grid-area: band;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: calc(1mm * var(--s));
    }

    .erp-card.is-landscape .card-band .card-photo {
        /* The landscape band is only about a third of an 85.6 mm card. */
        width: calc(16mm * var(--s));
        height: calc(19mm * var(--s));
        border-color: rgba(255, 255, 255, 0.65);
    }

    .erp-card.is-landscape .card-body {
        grid-area: body;
        align-items: flex-start;
        text-align: left;
    }

    .erp-card.is-landscape .card-rows { text-align: left; }
    .erp-card.is-landscape .card-foot { grid-area: foot; }

    /* ── Print ──────────────────────────────────────────────────────────── */
    @page {
        size: {{ $cssPageSize }};
        margin: 0;
    }

    @media print {
        header, #main-sidebar, nav, aside, footer,
        .print-controls, .imp-sheet-info, .content-header, .no-print {
            display: none !important;
        }

        /* Browsers drop background colours and images by default, which took the
           card's whole coloured header band with them: the printed card came out
           white with white text in the band, i.e. blank. These rules ask for exact
           colour; the toolbar also tells the user to leave "Background graphics"
           ticked, because a browser may still honour that checkbox over this. */
        html, body, .imp-page, .imp-cell, .erp-card, .card-band, .card-foot,
        .card-barcode-bars, .card-barcode-bars span, .imp-mark {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        html, body, main, .min-h-screen, .content-wrapper, .card, .card-body-wrap {
            padding: 0 !important;
            margin: 0 !important;
            border: none !important;
            box-shadow: none !important;
            background: #ffffff !important;
            overflow: visible !important;
        }

        .imp-viewport {
            background-color: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
            display: block !important;
            min-height: auto !important;
            overflow: visible !important;
        }

        .imp-page {
            margin: 0 !important;
            box-shadow: none !important;
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }

        /* A page break BETWEEN sheets, rather than AFTER each one. `break-after:
           always` on every sheet emits a break after the last sheet too, and with
           `@page { margin: 0 }` and a page box exactly as tall as the sheet, that
           break reliably produced a trailing blank page on every print. */
        .imp-page + .imp-page {
            break-before: page !important;
            page-break-before: always !important;
        }

        .erp-card {
            /* Squared for the guillotine, and a hairline so the cut line is visible
               without the printed border overlapping it. */
            border-radius: 0 !important;
            border: 0.2mm solid #64748b !important;
            box-shadow: none !important;
        }
    }
</style>
@endpush

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-200 no-print">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center text-lg shadow-sm shrink-0" style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: #ffffff;">
                <i class="fa-solid fa-print" style="color: #ffffff;"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold text-slate-900 tracking-tight">ID Card Print Sheet</h1>
                <div class="flex items-center space-x-2 text-xs text-slate-600 mt-0.5">
                    <a href="{{ route('dashboard') }}" class="hover:text-blue-600 transition">Dashboard</a>
                    <span>/</span>
                    <a href="{{ $type === 'staff' ? route('id-cards.staff') : route('id-cards.students') }}" class="hover:text-blue-600 transition">ID Cards</a>
                    <span>/</span>
                    <span class="text-blue-700 font-semibold">Print Sheet</span>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-4 bg-slate-50/80 border-b border-slate-200 print-controls">
            <div class="text-xs text-slate-700 mb-3 space-y-1.5">
                <p class="flex items-start space-x-1.5">
                    <i class="fa-solid fa-circle-info text-blue-500 mt-0.5"></i>
                    <span>
                        In the print dialog, set <strong>Margins</strong> to <strong>None</strong> and leave
                        <strong>Background graphics</strong> ticked &mdash; without it the browser drops the
                        card's coloured header band, and with any page margin the printer rescales the sheet
                        and the cards no longer measure {{ $cardWidthMm }} &times; {{ $cardHeightMm }} mm.
                    </span>
                </p>
                @if($sheetSpecs['oversized'])
                    <p class="flex items-start space-x-1.5 text-rose-700 bg-rose-50 border border-rose-200 rounded-lg p-2">
                        <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                        <span>
                            A {{ $cardWidthMm }} &times; {{ $cardHeightMm }} mm card does not fit
                            {{ strtoupper($paper) }} {{ $paperOrientation }} with a margin, so the margin was
                            dropped to zero and the card now runs to the paper edge. Most printers cannot print
                            there and will clip it &mdash; choose a larger paper or a smaller card.
                        </span>
                    </p>
                @elseif($sheetSpecs['tightMargin'])
                    <p class="flex items-start space-x-1.5 text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-2">
                        <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                        <span>
                            The sheet margin is {{ $sheetSpecs['marginMm'] }} mm. Most printers cannot print
                            within about {{ \App\Support\IdCardSheet::SAFE_MARGIN_MM }} mm of the paper edge,
                            so the outermost cards may be clipped.
                        </span>
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" onclick="window.print();" class="inline-flex items-center space-x-1.5 bg-blue-600 hover:brightness-110 text-white font-semibold text-xs px-4 py-2.5 rounded-lg shadow-sm transition cursor-pointer" style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: #ffffff;">
                    <i class="fa-solid fa-print" style="color: #ffffff;"></i>
                    <span>Print / Save as PDF ({{ strtoupper($paper) }} {{ ucfirst($paperOrientation) }})</span>
                </button>

                <form action="{{ $type === 'staff' ? route('id-cards.staff.generate') : route('id-cards.students.generate') }}" method="POST" class="inline-block m-0">
                    @csrf
                    <input type="hidden" name="template_id" value="{{ $template->id ?? '' }}">
                    @foreach($cards as $card)
                        <input type="hidden" name="{{ $type === 'staff' ? 'staff_ids[]' : 'student_ids[]' }}" value="{{ $card['id'] }}">
                    @endforeach
                    <input type="hidden" name="card_size" value="{{ $cardSize }}">
                    <input type="hidden" name="custom_card_width_mm" value="{{ $cardWidthMm }}">
                    <input type="hidden" name="custom_card_height_mm" value="{{ $cardHeightMm }}">
                    <input type="hidden" name="paper" value="{{ $paper }}">
                    <input type="hidden" name="paper_orientation" value="{{ $paperOrientation }}">
                    <input type="hidden" name="margin_mm" value="{{ $marginMm }}">
                    <input type="hidden" name="gap_mm" value="{{ $gapMm }}">
                    <input type="hidden" name="output_type" value="images">
                    <button type="submit" class="inline-flex items-center space-x-1.5 bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-xs px-4 py-2.5 rounded-lg shadow-sm transition cursor-pointer" title="One 300 dpi PNG per card, for a PVC card printer (Evolis, Zebra, Fargo).">
                        <i class="fa-solid fa-images"></i>
                        <span>Download as Images (ZIP)</span>
                    </button>
                </form>

                <a href="{{ $type === 'staff' ? route('id-cards.staff') : route('id-cards.students') }}" class="inline-flex items-center space-x-1.5 bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 font-semibold text-xs px-4 py-2.5 rounded-lg shadow-sm transition">
                    <i class="fa-solid fa-arrow-left text-slate-500"></i>
                    <span>Back to ID Cards</span>
                </a>
            </div>
        </div>

        <div class="imp-viewport">
            <div class="imp-sheet-info">
                {{ strtoupper($paper) }} {{ ucfirst($paperOrientation) }}
                &middot; {{ $template->title ?? 'Standard design' }}
                &middot; Card {{ $cardWidthMm }} &times; {{ $cardHeightMm }} mm
                &middot; {{ $sheetSpecs['cols'] }} &times; {{ $sheetSpecs['rows'] }} = {{ $sheetSpecs['perSheet'] }} per sheet
                &middot; {{ $cards->count() }} card{{ $cards->count() === 1 ? '' : 's' }} on {{ $pages->count() }} sheet{{ $pages->count() === 1 ? '' : 's' }}
            </div>

            @foreach($pages as $pageItems)
                <div class="imp-page" style="width: {{ $sheetSpecs['sheetW'] }}mm; height: {{ $sheetSpecs['sheetH'] }}mm;">

                    @if($cutMarks)
                        {{-- Edge marks, drawn only where the grid leaves room for them: a mark
                             inside a card is worse than no mark, and with align-center on a
                             full grid the cards can reach the paper edge. --}}
                        @if($sheetSpecs['startY'] >= 4)
                            @foreach($sheetSpecs['colCuts'] as $cut)
                                <div class="imp-mark" style="left: {{ $cut['left'] }}mm; top: 0; width: 0.2mm; height: 3.5mm;"></div>
                                <div class="imp-mark" style="left: {{ $cut['right'] }}mm; top: 0; width: 0.2mm; height: 3.5mm;"></div>
                                <div class="imp-mark" style="left: {{ $cut['left'] }}mm; bottom: 0; width: 0.2mm; height: 3.5mm;"></div>
                                <div class="imp-mark" style="left: {{ $cut['right'] }}mm; bottom: 0; width: 0.2mm; height: 3.5mm;"></div>
                            @endforeach
                        @endif

                        @if($sheetSpecs['startX'] >= 4)
                            @foreach($sheetSpecs['rowCuts'] as $cut)
                                <div class="imp-mark" style="top: {{ $cut['top'] }}mm; left: 0; height: 0.2mm; width: 3.5mm;"></div>
                                <div class="imp-mark" style="top: {{ $cut['bottom'] }}mm; left: 0; height: 0.2mm; width: 3.5mm;"></div>
                                <div class="imp-mark" style="top: {{ $cut['top'] }}mm; right: 0; height: 0.2mm; width: 3.5mm;"></div>
                                <div class="imp-mark" style="top: {{ $cut['bottom'] }}mm; right: 0; height: 0.2mm; width: 3.5mm;"></div>
                            @endforeach
                        @endif

                        {{-- Gutter ticks. The sheet only ever had marks at the paper edges, which
                             is no help cutting the interior of a 3 × 5 grid: you have to line the
                             blade up by eye across 200 mm of paper. --}}
                        @if($gapMm >= 2)
                            @foreach($sheetSpecs['rowCuts'] as $rIndex => $row)
                                @foreach($sheetSpecs['colCuts'] as $cIndex => $col)
                                    @if($cIndex > 0)
                                        <div class="imp-mark" style="left: {{ $col['left'] - $gapMm / 2 }}mm; top: {{ $row['top'] }}mm; width: 0.2mm; height: {{ min(3, $gapMm) }}mm;"></div>
                                    @endif
                                    @if($rIndex > 0)
                                        <div class="imp-mark" style="top: {{ $row['top'] - $gapMm / 2 }}mm; left: {{ $col['left'] }}mm; height: 0.2mm; width: {{ min(3, $gapMm) }}mm;"></div>
                                    @endif
                                @endforeach
                            @endforeach
                        @endif
                    @endif

                    @foreach($pageItems->values() as $i => $card)
                        @php
                            $colIndex = $i % $sheetSpecs['cols'];
                            $rowIndex = intdiv($i, $sheetSpecs['cols']);
                            $cellLeft = $sheetSpecs['startX'] + $colIndex * ($cardWidthMm + $gapMm);
                            $cellTop = $sheetSpecs['startY'] + $rowIndex * ($cardHeightMm + $gapMm);
                            $bandColour = $template->bg_color ?? '#1e40af';
                            $bandTextColour = \App\Support\IdCard::contrastText($bandColour);
                            $bandSubColour = \App\Support\IdCard::readableOnWhite($bandColour);
                        @endphp

                        <div class="imp-cell" style="left: {{ round($cellLeft, 2) }}mm; top: {{ round($cellTop, 2) }}mm; width: {{ $cardWidthMm }}mm; height: {{ $cardHeightMm }}mm;">
                            <div class="erp-card {{ $isLandscape ? 'is-landscape' : '' }}" style="--s: {{ round($scale, 3) }};">

                                <div class="card-band" style="background-color: {{ $bandColour }}; color: {{ $bandTextColour }};">
                                    @if($school?->name)
                                        <div class="card-school">{{ $school->name }}</div>
                                    @endif
                                    <div class="card-kind">{{ $type === 'staff' ? 'Staff Identity Card' : 'Student Identity Card' }}</div>

                                    @if($isLandscape && $card['wantsPhoto'])
                                        @include('modules.partials.id_card_photo', ['card' => $card])
                                    @endif
                                </div>

                                <div class="card-body">
                                    @if(!$isLandscape && $card['wantsPhoto'])
                                        @include('modules.partials.id_card_photo', ['card' => $card])
                                    @endif

                                    @if($card['name'])
                                        <div>
                                            <div class="card-name">{{ $card['name'] }}</div>
                                            @if($card['subtitle'])
                                                <div class="card-sub" style="color: {{ $bandSubColour }};">{{ $card['subtitle'] }}</div>
                                            @endif
                                        </div>
                                    @endif

                                    @if(count($card['rows']))
                                        <div class="card-rows">
                                            @foreach($card['rows'] as $row)
                                                <div class="card-row">
                                                    <span class="card-row-label">{{ $row['label'] }}</span>
                                                    <span class="card-row-value {{ $row['mono'] ? 'is-mono' : '' }} {{ $row['accent'] ? 'is-accent' : '' }}">{{ $row['value'] }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                @if($card['barcode'] || $card['showSignature'])
                                    <div class="card-foot">
                                        @if($card['barcode'])
                                            <div class="card-barcode">
                                                <div class="card-barcode-bars">
                                                    @foreach($card['barcode']['bars'] as $bar)
                                                        <span class="{{ $bar['dark'] ? 'dark' : '' }}" style="width: {{ round($bar['units'] / $card['barcode']['units'] * 100, 4) }}%;"></span>
                                                    @endforeach
                                                </div>
                                                <div class="card-barcode-text">{{ $card['barcode']['text'] }}</div>
                                            </div>
                                        @endif
                                        @if($card['showSignature'])
                                            <div class="card-sign">Authorized Signatory</div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
