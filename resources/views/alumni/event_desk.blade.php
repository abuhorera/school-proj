<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Check-in · {{ $event->title }}</title>
    
    <style>
        :root {
            --primary: #4f46e5; --bg: #f4f5fb; --card: #fff; --text: #111827; --muted: #6b7280; --border: #e5e7eb;
            --green: #16a34a; --green-bg: #dcfce7; --amber: #b45309; --amber-bg: #fef3c7; --red: #b91c1c; --red-bg: #fee2e2;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--bg); color: var(--text); }
        .top { position: sticky; top: 0; z-index: 5; background: var(--primary); color: #fff; padding: 10px 14px; display: flex; align-items: center; gap: 12px; }
        .top a { color: #fff; text-decoration: none; font-size: 22px; line-height: 1; }
        .top h1 { font-size: 16px; margin: 0; flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: 700; }
        .count { text-align: right; font-size: 12px; line-height: 1.2; white-space: nowrap; }
        .count b { font-size: 20px; display: block; }
        .wrap { max-width: 720px; margin: 0 auto; padding: 12px; }
        .flash { border-radius: 12px; padding: 14px 16px; font-weight: 700; font-size: 16px; margin-bottom: 12px; display: none; }
        .flash.ok { display: block; background: var(--green-bg); color: var(--green); }
        .flash.warn { display: block; background: var(--amber-bg); color: var(--amber); }
        .flash.err { display: block; background: var(--red-bg); color: var(--red); }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 14px; padding: 14px; margin-bottom: 12px; box-shadow: 0 2px 6px rgba(0,0,0,0.03); }
        .row { display: flex; gap: 8px; }
        input[type=text], input[type=tel], input[type=number], input[type=search] { width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 10px; font-size: 16px; font-family: inherit; }
        input:focus { outline: none; border-color: var(--primary); }
        button { font-family: inherit; cursor: pointer; }
        .btn { border: 0; border-radius: 10px; padding: 12px 18px; font-size: 15px; font-weight: 700; background: var(--primary); color: #fff; white-space: nowrap; }
        .btn.ghost { background: #fff; color: var(--text); border: 1px solid var(--border); }
        .btn.green { background: var(--green); }
        .btn.small { padding: 8px 12px; font-size: 14px; border-radius: 8px; }
        #reader { width: 100%; border-radius: 10px; overflow: hidden; margin-top: 10px; display: none; }
        .res { border-top: 1px solid var(--border); padding: 12px 2px; display: flex; gap: 10px; align-items: center; }
        .res:first-child { border-top: 0; }
        .res .who { flex: 1; min-width: 0; }
        .res .nm { font-weight: 700; font-size: 16px; }
        .res .meta { font-size: 13px; color: var(--muted); margin-top: 2px; }
        .chip { display: inline-block; font-size: 12px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #eef2ff; color: #3730a3; margin-right: 4px; }
        .chip.going { background: var(--green-bg); color: var(--green); }
        .chip.maybe { background: var(--amber-bg); color: var(--amber); }
        .chip.declined, .chip.waitlisted { background: var(--red-bg); color: var(--red); }
        .chip.in { background: var(--green); color: #fff; }
        .g { width: 64px; padding: 9px 6px !important; font-size: 15px !important; text-align: center; }
        .muted { color: var(--muted); font-size: 13px; }
        details summary { font-weight: 700; cursor: pointer; padding: 4px 0; outline: none; }
        .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 8px; }
        .grid2 .full { grid-column: 1 / -1; }
        .log div { padding: 8px 0; border-top: 1px dashed var(--border); font-size: 14px; }
        .log div:first-child { border-top: 0; }
    </style>
</head>
<body>
<div class="top">
    <a href="{{ route('alumni.events.show', $event->id) }}" aria-label="Back">&larr;</a>
    <h1>{{ $event->title }}</h1>
    <div class="count">
        <b id="c-arrived">{{ $event->arrived_count }}</b>
        arrived · <span id="c-head">{{ $event->arrived_headcount }}</span>/<span id="c-exp">{{ $event->headcount }}</span> people
    </div>
</div>

<div class="wrap">
    <div id="flash" class="flash"></div>

    <div class="card">
        <div class="row">
            <input type="search" id="q" placeholder="Name, mobile or pass code" autocomplete="off" autofocus>
            <button type="button" class="btn ghost" id="scan-btn">Scan</button>
        </div>
        <div id="reader"></div>
        <div class="muted" style="margin-top:8px">A USB scanner can type into the box — press Enter to check in by pass code.</div>
    </div>

    <div class="card" id="results" style="display:none"></div>

    <div class="card">
        <details id="walkin">
            <summary>+ Walk-in (no reply)</summary>
            <form id="walkin-form" autocomplete="off">
                <div class="grid2">
                    <input type="text" name="name" placeholder="Name *" class="full" required maxlength="120">
                    <input type="tel" name="phone" placeholder="Mobile" maxlength="20">
                    <input type="number" name="batch_year" placeholder="Batch year" min="1900" max="2035">
                    <input type="number" name="guests" placeholder="Guests" min="0" max="20" class="full">
                </div>
                <button type="submit" class="btn green" style="width:100%;margin-top:10px">Add &amp; check in</button>
            </form>
        </details>
    </div>

    <div class="card">
        <div style="font-weight:700;margin-bottom:6px">This device — recent arrivals</div>
        <div class="log" id="log"><div class="muted">Nobody checked in from this device yet.</div></div>
    </div>
</div>

<script>
(function () {
    var urls = {
        search: "{{ route('alumni.events.desk.search', $event->id) }}",
        checkin: "{{ route('alumni.events.desk.checkin', $event->id) }}",
        undo: "{{ route('alumni.events.desk.undo', $event->id) }}",
        walkin: "{{ route('alumni.events.desk.walkin', $event->id) }}"
    };
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    var q = document.getElementById('q');
    var resultsEl = document.getElementById('results');
    var flash = document.getElementById('flash');
    var logEl = document.getElementById('log');
    var busy = false;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function show(kind, msg) {
        flash.className = 'flash ' + kind;
        flash.textContent = msg;
        if (navigator.vibrate) { navigator.vibrate(kind === 'ok' ? 60 : [80, 60, 80]); }
    }

    function counts(c) {
        if (!c) { return; }
        document.getElementById('c-arrived').textContent = c.arrived;
        document.getElementById('c-head').textContent = c.arrived_headcount;
        document.getElementById('c-exp').textContent = c.expected_headcount;
    }

    function post(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(body)
        }).then(function (r) {
            return r.json().catch(function () { return { status: 'error', message: 'Unexpected reply (' + r.status + ').' }; })
                .then(function (j) {
                    if (r.status === 422 && j.errors) { j.status = 'error'; j.message = Object.values(j.errors)[0][0]; }
                    if (r.status === 419) { j.status = 'error'; j.message = 'Session expired — reload the page.'; }
                    return j;
                });
        }).catch(function () { return { status: 'error', message: 'No connection. Try again.' }; });
    }

    function handle(j) {
        counts(j.counts);
        var kind = j.status === 'checked_in' || j.status === 'undone' ? 'ok' : (j.status === 'already' ? 'warn' : 'err');
        show(kind, j.message || 'Done.');
        if (j.status === 'checked_in' && j.rsvp) {
            if (logEl.querySelector('.muted')) { logEl.innerHTML = ''; }
            var d = document.createElement('div');
            d.innerHTML = '<b>' + esc(j.rsvp.checked_in_at) + '</b> · ' + esc(j.rsvp.name) + (j.rsvp.guests ? ' (+' + j.rsvp.guests + ')' : '');
            logEl.insertBefore(d, logEl.firstChild);
        }
        if (q.value.trim().length >= 2) { search(q.value); }
    }

    function checkin(body) {
        if (busy) { return; }
        busy = true;
        post(urls.checkin, body).then(handle).finally(function () { busy = false; });
    }

    // ── Search ──────────────────────────────────────────────────────────
    var timer = null;
    function render(rows) {
        if (!rows.length) {
            resultsEl.style.display = 'block';
            resultsEl.innerHTML = '<div class="muted">No match. Check the spelling, or add them as a walk-in below.</div>';
            return;
        }
        resultsEl.style.display = 'block';
        resultsEl.innerHTML = rows.map(function (r) {
            var status = r.checked_in_at
                ? '<span class="chip in">Arrived ' + esc(r.checked_in_at) + '</span>'
                : '<span class="chip ' + esc(r.response) + '">' + esc(r.response_text) + '</span>';
            var meta = [r.phone, r.batch_year ? 'Batch ' + r.batch_year : '', r.pass_code ? 'Pass ' + r.pass_code : '']
                .filter(Boolean).map(esc).join(' · ');
            var action = r.checked_in_at
                ? '<button class="btn ghost small" data-undo="' + r.id + '">Undo</button>'
                : '<input type="number" class="g" min="0" max="20" value="' + (r.guests || 0) + '" title="Guests" data-g="' + r.id + '">' +
                  '<button class="btn green small" data-in="' + r.id + '">Check in</button>';
            return '<div class="res"><div class="who"><div class="nm">' + esc(r.name) + '</div>' +
                '<div class="meta">' + status + meta + '</div></div>' + action + '</div>';
        }).join('');
    }

    function search(text) {
        fetch(urls.search + '?q=' + encodeURIComponent(text.trim()), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (j) { render(j.results || []); })
            .catch(function () {});
    }

    q.addEventListener('input', function () {
        clearTimeout(timer);
        var v = q.value;
        if (v.trim().length < 2) { resultsEl.style.display = 'none'; return; }
        timer = setTimeout(function () { search(v); }, 250);
    });

    q.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') { return; }
        e.preventDefault();
        var v = q.value.trim();
        var code = v.toUpperCase().replace(/^AEV-/, '').replace(/[^A-Z0-9]/g, '');
        if (code.length === 6 && /^[A-Z0-9]{6}$/.test(code) && /[A-Z]/.test(code) && !busy) {
            busy = true;
            post(urls.checkin, { code: v }).then(function (j) {
                if (j.status === 'not_found') {
                    flash.className = 'flash';
                    search(v);
                } else {
                    q.value = '';
                    resultsEl.style.display = 'none';
                    handle(j);
                }
            }).finally(function () { busy = false; });
        } else if (v.length >= 2) {
            search(v);
        }
    });

    resultsEl.addEventListener('click', function (e) {
        var inBtn = e.target.closest('[data-in]');
        var undoBtn = e.target.closest('[data-undo]');
        if (inBtn) {
            var id = inBtn.getAttribute('data-in');
            var g = resultsEl.querySelector('[data-g="' + id + '"]');
            checkin({ rsvp_id: Number(id), guests: g && g.value !== '' ? Number(g.value) : null });
        } else if (undoBtn && confirm('Undo this arrival?')) {
            post(urls.undo, { rsvp_id: Number(undoBtn.getAttribute('data-undo')) }).then(handle);
        }
    });

    // ── Walk-in ─────────────────────────────────────────────────────────
    document.getElementById('walkin-form').addEventListener('submit', function (e) {
        e.preventDefault();
        var f = e.target;
        var body = {
            name: f.name.value, phone: f.phone.value || null,
            batch_year: f.batch_year.value ? Number(f.batch_year.value) : null,
            guests: f.guests.value ? Number(f.guests.value) : 0
        };
        post(urls.walkin, body).then(function (j) {
            handle(j);
            if (j.status === 'checked_in' || j.status === 'already') { f.reset(); document.getElementById('walkin').open = false; }
        });
    });
})();
</script>
</body>
</html>

