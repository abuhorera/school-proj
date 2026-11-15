<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Poster · {{ $event->title }}</title>
    
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e5e7eb; font-family: Georgia, "Times New Roman", serif; color: #111827; }
        .bar { display: flex; justify-content: center; gap: 10px; padding: 12px; font-family: system-ui, sans-serif; }
        .bar button, .bar a { border: 0; border-radius: 8px; padding: 9px 16px; font-size: 14px; font-weight: 600; cursor: pointer; background: #4f46e5; color: #fff; text-decoration: none; }
        .bar a { background: #fff; color: #374151; border: 1px solid #d1d5db; }
        .sheet { width: 210mm; min-height: 297mm; margin: 0 auto 24px; background: #fff; padding: 18mm 16mm; display: flex; flex-direction: column; align-items: center; text-align: center; border-top: 10mm solid #4f46e5; }
        .logo { height: 22mm; margin-bottom: 4mm; object-fit: contain; }
        .school { font-size: 15pt; letter-spacing: .04em; text-transform: uppercase; color: #374151; font-weight: bold; }
        .kicker { margin-top: 12mm; font-family: system-ui, sans-serif; font-weight: 700; letter-spacing: .25em; text-transform: uppercase; color: #4f46e5; font-size: 12pt; }
        h1 { font-size: 34pt; line-height: 1.12; margin: 4mm 0 6mm; font-family: Georgia, serif; }
        .when { font-size: 18pt; font-weight: 700; }
        .where { font-size: 14pt; color: #374151; margin-top: 2mm; }
        .who { font-family: system-ui, sans-serif; font-size: 12pt; color: #4b5563; margin-top: 4mm; }
        .qr { margin-top: 10mm; padding: 6mm; border: 2px dashed #c7d2fe; border-radius: 6mm; display: inline-block; background: #fff; }
        .scan { font-family: system-ui, sans-serif; font-size: 15pt; font-weight: 700; margin-top: 5mm; }
        .url { font-family: monospace; font-size: 10pt; color: #6b7280; margin-top: 2mm; word-break: break-all; }
        .note { font-family: system-ui, sans-serif; font-size: 11pt; color: #374151; margin-top: 6mm; font-weight: 600; }
        .foot { margin-top: auto; padding-top: 10mm; font-family: system-ui, sans-serif; font-size: 10pt; color: #9ca3af; }
        @media print { body { background: #fff; } .bar { display: none; } .sheet { margin: 0; border-top: none; } }
    </style>
</head>
<body>
    <div class="bar">
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
        <a href="{{ route('alumni.events.show', $event->id) }}">Back to event</a>
    </div>

    <div class="sheet">
        @if(optional($school)->logo)
            <img src="{{ asset('storage/' . $school->logo) }}" alt="" class="logo">
        @endif
        <div class="school">{{ optional($school)->name ?? 'MULTISCHOOL ERP ACADEMY' }}</div>

        <div class="kicker">{{ ucfirst(str_replace('_', ' ', $event->type)) }}</div>
        <h1>{{ $event->title }}</h1>
        <div class="when">{{ $event->starts_at->format('l, d F Y · h:i A') }}</div>
        @if($event->venue)
            <div class="where">{{ $event->venue }}</div>
        @endif
        @if($event->audience_batches)
            <div class="who">Batch of {{ $event->audience_batches }}</div>
        @endif

        <div class="qr">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=240x240&data={{ urlencode($publicUrl) }}" alt="QR Code" width="240" height="240" style="display:block">
        </div>
        <div class="scan">Scan to reply — no login needed</div>
        <div class="url">{{ $publicUrl }}</div>

        @if($event->rsvp_deadline)
            <div class="note">Please reply by {{ $event->rsvp_deadline->format('d F Y') }}.</div>
        @endif
        @if($event->contribution_note)
            <div class="note">{{ $event->contribution_note }}</div>
        @endif

        <div class="foot">{{ optional($school)->name ?? 'School Administration' }} · {{ optional($school)->phone ?? '+91 9876543210' }}</div>
    </div>
</body>
</html>
