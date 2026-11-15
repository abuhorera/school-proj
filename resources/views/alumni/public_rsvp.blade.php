<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>{{ $event->title }} · {{ optional($school)->name ?? 'School Alumni' }}</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4f46e5; --bg: #f8fafc; --card: #fff; --text: #0f172a; --muted: #64748b; --border: #e2e8f0;
            --green: #16a34a; --green-bg: #dcfce7;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--bg); color: var(--text); line-height: 1.5; padding: 20px 14px; }
        .wrap { max-width: 640px; margin: 0 auto; }
        .card { background: #fff; border: 1px solid var(--border); border-radius: 16px; padding: 24px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .school { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--primary); margin-bottom: 6px; }
        h1 { font-size: 24px; font-weight: 800; margin: 0 0 12px; color: var(--text); }
        .meta-list { display: flex; flex-direction: column; gap: 8px; margin-bottom: 16px; font-size: 14.5px; color: #334155; }
        .meta-list i { width: 20px; color: var(--primary); }
        .desc { font-size: 14px; color: var(--muted); border-top: 1px solid var(--border); padding-top: 14px; margin-top: 14px; white-space: pre-line; }

        .form-group { margin-bottom: 14px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: var(--text); }
        input[type=text], input[type=tel], input[type=email], input[type=number], select, textarea {
            width: 100%; padding: 11px 13px; border: 1px solid var(--border); border-radius: 10px; font-size: 15px; font-family: inherit;
        }
        input:focus, select:focus, textarea:focus { outline: none; border-color: var(--primary); }
        .btn-submit { width: 100%; border: 0; border-radius: 10px; background: var(--primary); color: #fff; padding: 14px; font-size: 16px; font-weight: 700; cursor: pointer; transition: opacity .2s; }
        .btn-submit:hover { opacity: 0.95; }

        .response-options { display: flex; gap: 10px; margin-bottom: 18px; }
        .resp-opt { flex: 1; text-align: center; }
        .resp-opt input { display: none; }
        .resp-opt label {
            display: block; padding: 12px; border: 1px solid var(--border); border-radius: 10px; cursor: pointer; font-weight: 700; font-size: 14px; transition: all .2s;
        }
        .resp-opt input:checked + label { background: var(--primary); color: #fff; border-color: var(--primary); }
        .resp-going input:checked + label { background: #16a34a; border-color: #16a34a; }
        .resp-maybe input:checked + label { background: #d97706; border-color: #d97706; }
        .resp-declined input:checked + label { background: #dc2626; border-color: #dc2626; }

        .pass-box { text-align: center; padding: 24px 16px; background: #f0fdf4; border: 2px dashed #86efac; border-radius: 14px; margin-bottom: 16px; }
        .pass-code { font-size: 28px; font-weight: 800; font-family: monospace; color: #15803d; letter-spacing: 0.1em; margin: 10px 0; }
        .pass-qr { margin: 14px auto; display: block; border-radius: 8px; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <div class="school">{{ optional($school)->name ?? 'ALUMNI EVENT' }}</div>
        <h1>{{ $event->title }}</h1>
        <div class="meta-list">
            <div><i class="far fa-calendar-alt"></i> {{ $event->starts_at->format('l, d F Y · h:i A') }} @if($event->ends_at) – {{ $event->ends_at->format('h:i A') }} @endif</div>
            @if($event->venue)
                <div><i class="fas fa-map-marker-alt"></i> {{ $event->venue }}</div>
            @endif
            @if($event->contribution_note)
                <div><i class="fas fa-ticket-alt"></i> {{ $event->contribution_note }}</div>
            @endif
            @if($event->audience_batches)
                <div><i class="fas fa-user-graduate"></i> Batch of {{ $event->audience_batches }}</div>
            @endif
        </div>
        @if($event->description)
            <div class="desc">{{ $event->description }}</div>
        @endif
    </div>

    @if(session('rsvp_success'))
        <div class="card">
            <div class="pass-box">
                <i class="fas fa-check-circle" style="font-size: 40px; color: #16a34a; margin-bottom: 8px;"></i>
                <h3 style="margin: 0; color: #15803d;">RSVP Confirmed!</h3>
                <p style="margin: 4px 0; color: #334155;">Thank you, <b>{{ session('guest_name') }}</b>. Your entry pass is ready:</p>
                <div class="pass-code">{{ session('pass_code') }}</div>
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data={{ session('pass_code') }}" class="pass-qr" alt="QR Pass" width="160" height="160">
                <p style="font-size: 13px; color: #64748b; margin-bottom: 0;">Screenshot or save this pass to show at the entrance check-in desk.</p>
            </div>
        </div>
    @else
        <div class="card">
            <h3 style="margin: 0 0 16px; font-size: 18px;">Will you be attending?</h3>
            <form action="{{ route('alumni.public_event.store', $event->public_token) }}" method="POST">
                @csrf
                {{-- Anti-spam honeypot --}}
                <div style="display:none">
                    <input type="text" name="website" value="">
                </div>

                <div class="response-options">
                    <div class="resp-opt resp-going">
                        <input type="radio" id="r_going" name="response" value="going" checked>
                        <label for="r_going"><i class="fas fa-check mr-1"></i> Going</label>
                    </div>
                    <div class="resp-opt resp-maybe">
                        <input type="radio" id="r_maybe" name="response" value="maybe">
                        <label for="r_maybe"><i class="fas fa-question mr-1"></i> Maybe</label>
                    </div>
                    <div class="resp-opt resp-declined">
                        <input type="radio" id="r_declined" name="response" value="declined">
                        <label for="r_declined"><i class="fas fa-times mr-1"></i> Not Going</label>
                    </div>
                </div>

                <div class="form-group">
                    <label>Your Name <span style="color:red">*</span></label>
                    <input type="text" name="name" required placeholder="Full Name" maxlength="120">
                </div>

                <div class="form-group">
                    <label>Mobile Number</label>
                    <input type="tel" name="phone" placeholder="e.g. 9876543210" maxlength="20">
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="you@example.com" maxlength="255">
                </div>

                <div class="form-group">
                    <label>Batch Year <small style="color:var(--muted)">(year you left school)</small></label>
                    <input type="number" name="batch_year" placeholder="e.g. 2022" min="1900" max="2035">
                </div>

                @if($event->allow_guests)
                    <div class="form-group">
                        <label>Guests Bringing Along <small style="color:var(--muted)">(up to {{ $event->max_guests }})</small></label>
                        <input type="number" name="guests" min="0" max="{{ $event->max_guests }}" value="0">
                    </div>
                @endif

                <div class="form-group">
                    <label>Message / Note</label>
                    <textarea name="note" rows="2" placeholder="Any special notes or dietary requirements..." maxlength="500"></textarea>
                </div>

                <button type="submit" class="btn-submit">Submit Response</button>
            </form>
        </div>
    @endif
</div>
</body>
</html>

