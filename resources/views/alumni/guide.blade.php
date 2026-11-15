@extends('layouts.app')

@section('title', 'Alumni — Guide')

@section('content')
<style>
    .fx-hero { background: linear-gradient(135deg, #0b1a3d 0%, #1e3a8a 100%); color: #fff; border-radius: 14px; padding: 32px 36px; margin-bottom: 24px; position: relative; overflow: hidden; box-shadow: 0 8px 30px rgba(11, 26, 61, 0.15); }
    .fx-badge { display: inline-flex; align-items: center; background: rgba(255, 255, 255, 0.15); border: 1px solid rgba(255, 255, 255, 0.25); border-radius: 999px; padding: 4px 14px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 14px; color: #ff8c00; }
    .fx-hero-title { font-size: 2rem; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif; line-height: 1.25; margin-bottom: 12px; }
    .fx-hero-title span { color: #ff8c00; }
    .fx-hero-sub { font-size: 15px; color: #cbd5e1; line-height: 1.6; max-width: 820px; margin-bottom: 24px; }
    .fx-stats { display: flex; gap: 24px; flex-wrap: wrap; border-top: 1px solid rgba(255, 255, 255, 0.15); padding-top: 20px; }
    .fx-stat { display: flex; flex-direction: column; min-width: 140px; }
    .fx-stat b { font-size: 1.35rem; font-weight: 800; color: #fff; font-family: 'Plus Jakarta Sans', sans-serif; }
    .fx-stat span { font-size: 12px; color: #94a3b8; }

    .fx-card { background: #fff; border-radius: 12px; border: 1px solid var(--al-border); box-shadow: 0 4px 20px rgba(0, 0, 0, .04); margin-bottom: 24px; }
    .fx-card-head { padding: 16px 22px; font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 700; color: var(--al-navy); font-size: 1.1rem; border-bottom: 1px solid var(--tpl-border); display: flex; align-items: center; gap: 8px; }
    .fx-card-body { padding: 22px; }
    .fx-sub-note { font-size: 12px; color: var(--al-muted); font-weight: 500; }

    /* Flowchart */
    .fx-flow { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .fx-fstep { flex: 1; min-width: 160px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px 14px; text-align: center; }
    .fx-fstep .ic { font-size: 26px; color: var(--al-navy); margin-bottom: 8px; }
    .fx-fstep .t { font-weight: 700; font-size: 14px; color: var(--al-navy); margin-bottom: 4px; }
    .fx-fstep .d { font-size: 12px; color: var(--al-muted); line-height: 1.4; }
    .fx-farr { color: #94a3b8; font-size: 18px; }
    @media (max-width: 767.98px) { .fx-farr { display: none; } }

    /* Grid */
    .fx-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; }
    .fx-tile { display: flex; gap: 14px; padding: 16px; border-radius: 12px; border: 1px solid #e2e8f0; background: #fff; }
    .fx-tile .ic { width: 38px; height: 38px; border-radius: 10px; display: grid; place-items: center; font-size: 16px; flex: none; }
    .fx-tile.fx-t-indigo .ic { background: #ede9fe; color: #6366f1; }
    .fx-tile.fx-t-emerald .ic { background: #dcfce7; color: #16a34a; }
    .fx-tile.fx-t-sky .ic { background: #e0f2fe; color: #0284c7; }
    .fx-tile.fx-t-amber .ic { background: #fef3c7; color: #d97706; }
    .fx-tile.fx-t-violet .ic { background: #f3e8ff; color: #9333ea; }
    .fx-tile.fx-t-rose .ic { background: #ffe4e6; color: #e11d48; }
    .fx-tile.fx-t-slate .ic { background: #f1f5f9; color: #475569; }
    .fx-tile .tx { font-size: 13px; color: var(--tpl-text-2); line-height: 1.5; }
    .fx-tile .tx b { display: block; font-size: 14px; font-weight: 700; color: var(--al-navy); margin-bottom: 4px; }
    .star { background: #ffedd5; color: #c2410c; font-size: 10px; padding: 1px 6px; border-radius: 4px; font-weight: 800; margin-left: 4px; }

    /* Steps */
    .fx-steps { padding-left: 20px; margin-bottom: 20px; font-size: 14px; line-height: 1.8; color: var(--tpl-text-2); }
    .fx-steps li { margin-bottom: 8px; }
    .fx-steps b { color: var(--al-navy); }

    .fx-punch { background: #fff7ed; border-left: 4px solid #ff8c00; padding: 16px 20px; border-radius: 0 10px 10px 0; font-size: 14.5px; font-style: italic; color: #9a3412; display: flex; align-items: center; gap: 12px; }
    .fx-punch i { font-size: 22px; color: #ff8c00; }
</style>

<div class="content-wrapper">
    @include('alumni._nav')

    <div class="content mt-3">
        <div class="container-fluid pb-4">
            {{-- Hero --}}
            <div class="fx-hero">
                <div class="fx-hero-inner">
                    <span class="fx-badge"><i class="fas fa-user-graduate mr-1"></i> Alumni register</span>
                    <h2 class="fx-hero-title">Every pupil who ever passed out — <span>in one searchable register</span>.</h2>
                    <p class="fx-hero-sub">
                        When a batch is <strong>passed out</strong> — by the year-end rollover or by recording a Passed Out exit —
                        each student is copied onto the alumni register automatically, with their photo, final
                        class, batch and contact details. Find anyone by batch, class,
                        name, phone or employer, keep their profile up to date, and export the list in one click.
                    </p>
                    <div class="fx-stats">
                        <div class="fx-stat"><b>Auto</b><span>from every graduating batch</span></div>
                        <div class="fx-stat"><b>Nightly</b><span>sync, plus Sync now</span></div>
                        <div class="fx-stat"><b>Undo-safe</b><span>follows cancelled exits</span></div>
                        <div class="fx-stat"><b>1-click</b><span>CSV export</span></div>
                    </div>
                </div>
            </div>

            {{-- The Big Picture --}}
            <div class="fx-card">
                <div class="fx-card-head"><i class="fas fa-project-diagram mr-1"></i> The big picture</div>
                <div class="fx-card-body">
                    <div class="fx-flow">
                        <div class="fx-fstep">
                            <div class="ic"><i class="fas fa-level-up-alt"></i></div>
                            <div class="t">Batch passes out</div>
                            <div class="d">year-end rollover or a Passed Out exit</div>
                        </div>
                        <div class="fx-farr"><i class="fas fa-arrow-right"></i></div>
                        <div class="fx-fstep">
                            <div class="ic"><i class="fas fa-sync-alt"></i></div>
                            <div class="t">Register syncs</div>
                            <div class="d">every night, or Sync now</div>
                        </div>
                        <div class="fx-farr"><i class="fas fa-arrow-right"></i></div>
                        <div class="fx-fstep">
                            <div class="ic"><i class="fas fa-user-edit"></i></div>
                            <div class="t">Keep it current</div>
                            <div class="d">job, city, own phone</div>
                        </div>
                        <div class="fx-farr"><i class="fas fa-arrow-right"></i></div>
                        <div class="fx-fstep">
                            <div class="ic"><i class="fas fa-search"></i></div>
                            <div class="t">Find &amp; export</div>
                            <div class="d">filter by batch, class, source</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- What it does --}}
            <div class="fx-card">
                <div class="fx-card-head"><i class="fas fa-bolt mr-1"></i> What it does <span class="fx-sub-note ml-2">— available today</span></div>
                <div class="fx-card-body">
                    <div class="fx-grid">
                        <div class="fx-tile fx-t-indigo">
                            <div class="ic"><i class="fas fa-magic"></i></div>
                            <div class="tx"><b>Builds itself <span class="star">STAR</span></b>Passed-out students land on the register with no typing. Their photo, last class and batch are copied across.</div>
                        </div>
                        <div class="fx-tile fx-t-emerald">
                            <div class="ic"><i class="fas fa-undo"></i></div>
                            <div class="tx"><b>Follows undo</b>Cancel an exit or undo a graduation and the next sync takes them off. If you had already edited the profile, it is archived instead of deleted.</div>
                        </div>
                        <div class="fx-tile fx-t-sky">
                            <div class="ic"><i class="fas fa-filter"></i></div>
                            <div class="tx"><b>Search that fits a school</b>Filter by batch, last class, source and verified; search name, admission no., phone, email or employer.</div>
                        </div>
                        <div class="fx-tile fx-t-amber">
                            <div class="ic"><i class="fas fa-door-open"></i></div>
                            <div class="tx"><b>Leavers, your choice</b>Pupils who left early wait on the Leavers tab. Add them one by one, or switch on automatic adding.</div>
                        </div>
                        <div class="fx-tile fx-t-violet">
                            <div class="ic"><i class="fas fa-briefcase"></i></div>
                            <div class="tx"><b>Life after school</b>Occupation, organisation, higher education and social profiles on every record.</div>
                        </div>
                        <div class="fx-tile fx-t-rose">
                            <div class="ic"><i class="fas fa-shield-alt"></i></div>
                            <div class="tx"><b>Consent on record</b>Contact, directory and showcase permissions are stored with the date they were given.</div>
                        </div>
                        <div class="fx-tile fx-t-slate">
                            <div class="ic"><i class="fas fa-heartbeat"></i></div>
                            <div class="tx"><b>Data health</b>The dashboard shows who has no contact, and whose number is really a parent's.</div>
                        </div>
                        <div class="fx-tile fx-t-emerald">
                            <div class="ic"><i class="fas fa-check-circle"></i></div>
                            <div class="tx"><b>Verify &amp; archive</b>Mark profiles you have confirmed. Archive instead of deleting, and restore any time.</div>
                        </div>
                        <div class="fx-tile fx-t-sky">
                            <div class="ic"><i class="fas fa-file-csv"></i></div>
                            <div class="tx"><b>Export</b>Download the filtered directory as CSV for a reunion call list or a mailing.</div>
                        </div>
                        <div class="fx-tile fx-t-rose">
                            <div class="ic"><i class="fas fa-glass-cheers"></i></div>
                            <div class="tx"><b>Reunions with one link <span class="star">NEW</span></b>Publish a meet, share one link in your alumni WhatsApp groups, and watch replies arrive. Nobody needs a login, and you get the headcount for catering.</div>
                        </div>
                        <div class="fx-tile fx-t-emerald">
                            <div class="ic"><i class="fas fa-door-open"></i></div>
                            <div class="tx"><b>Check-in desk on a phone</b>Scan the entry pass alumni get when they reply, or search by name or mobile. Walk-ins are added on the spot. A receptionist can run the door without seeing anything else.</div>
                        </div>
                        <div class="fx-tile fx-t-violet">
                            <div class="ic"><i class="fas fa-qrcode"></i></div>
                            <div class="tx"><b>Poster &amp; waitlist</b>A printable QR poster for notice boards. When places run out, "Going" replies join a waitlist automatically.</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Day to day --}}
            <div class="fx-card">
                <div class="fx-card-head"><i class="fas fa-list-ol mr-1"></i> Day-to-day</div>
                <div class="fx-card-body">
                    <ol class="fx-steps">
                        <li><b>After the year-end rollover</b>, open the Alumni dashboard. If it says former pupils are waiting, press <b>Sync now</b> — or leave it, the nightly sync will add them.</li>
                        <li><b>When an alumnus gets in touch</b>, open their profile and <b>Edit</b> it with their own phone and email, and what they are doing now. Then <b>Mark verified</b>.</li>
                        <li><b>For a pupil who left with a TC</b> and should still count as alumni, open <b>Directory → Leavers not on register</b> and press <b>Add to alumni</b>.</li>
                        <li><b>For someone from before the school used this system</b>, use <b>Add alumnus</b> and type their details.</li>
                        <li><b>To plan a reunion</b>, open <b>Events → New event</b>. Save it, press <b>Publish</b>, then <b>Copy</b> or <b>WhatsApp</b> the link into your alumni groups. Replies appear under <b>Responses</b>, and <b>Export CSV</b> gives the caterer's list.</li>
                        <li><b>When someone replies by phone</b>, add them under <b>Responses → Add a response</b>.</li>
                        <li><b>On the day</b>, open <b>Check-in → Open desk</b> on a phone at the entrance. Tap <b>Scan</b> for passes, or type a name. Use <b>Walk-in</b> for anyone who never replied. Afterwards, the event's <b>Attendance</b> card shows who came.</li>
                    </ol>

                    <div class="fx-punch">
                        <i class="fas fa-quote-left"></i>
                        Every batch you graduate keeps its place in your school's story — and you can always find them again.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

