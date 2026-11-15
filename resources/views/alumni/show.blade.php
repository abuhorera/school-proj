@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', $alumnus->full_name . ' — Alumni')

@section('content')
<style>
    .al-photo { width: 110px; height: 110px; border-radius: 50%; object-fit: cover; margin: 6px auto 12px; display: block; border: 3px solid var(--tpl-primary-soft); }
    .al-photo-txt { display: grid; place-items: center; background: var(--tpl-primary-soft); color: var(--tpl-primary); font-size: 34px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif; }
    .al-name { font-weight: 800; color: var(--tpl-text); margin: 0; font-size: 1.3rem; font-family: 'Plus Jakarta Sans', sans-serif; }
    .al-meta { color: var(--tpl-text-3); font-size: 13px; margin-top: 4px; }
    .al-actions { display: flex; flex-wrap: wrap; gap: 6px; justify-content: center; }
    .al-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 24px; }
    @media (max-width: 575px) { .al-grid { grid-template-columns: 1fr; } }
    .al-kv { display: flex; flex-direction: column; padding: 8px 0; border-bottom: 1px solid var(--tpl-divider); }
    .al-kv span { font-size: 11.5px; text-transform: uppercase; letter-spacing: .03em; color: var(--tpl-text-3); font-weight: 600; }
    .al-kv b { font-weight: 600; color: var(--tpl-text); font-size: 14px; word-break: break-word; }
    .al-pre { white-space: pre-line; }
    .al-note { font-size: 12.5px; color: var(--tpl-text-3); }
    .al-social { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
    .al-social a { display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 8px; border: 1px solid var(--al-border); font-size: 12.5px; text-decoration: none !important; color: var(--al-navy); background: #fff; }
    .al-social a:hover { background: #f8fafc; color: var(--tpl-primary); }

    .tpl-banner { padding: 12px 16px; border-radius: 10px; font-size: 13px; display: flex; align-items: center; gap: 10px; }
    .tpl-banner.is-warning { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
</style>

<div class="content-wrapper">
    @include('alumni._nav')

    <div class="content mt-3">
        <div class="container-fluid">
            @if(session('success'))
                <div class="al-flash al-flash-success">
                    <i class="fas fa-check-circle"></i> {{ session('success') }}
                </div>
            @endif

            <div class="row">
                {{-- Left Column --}}
                <div class="col-lg-4">
                    <div class="tpl-card">
                        <div class="tpl-card-body text-center">
                            @if($alumnus->photo)
                                <img src="{{ asset('storage/' . $alumnus->photo) }}" class="al-photo" alt="">
                            @else
                                <div class="al-photo al-photo-txt">{{ $alumnus->initials }}</div>
                            @endif
                            <h4 class="al-name">{{ $alumnus->full_name }}</h4>
                            <div class="al-meta">
                                Batch of {{ $alumnus->batch_year ?? '—' }} · {{ $alumnus->last_class_name }} {{ $alumnus->last_section_name ? '· ' . $alumnus->last_section_name : '' }}
                            </div>
                            <div class="mt-2">
                                @if($alumnus->status === 'active')
                                    <span class="tpl-chip is-green">Active</span>
                                @else
                                    <span class="tpl-chip is-muted">Archived</span>
                                @endif
                                <span class="tpl-chip is-muted">{{ ucfirst($alumnus->source) }}</span>
                                @if($alumnus->is_verified)
                                    <span class="tpl-chip is-blue"><i class="fas fa-check-circle mr-1"></i> Verified</span>
                                @endif
                            </div>
                        </div>
                        <div class="tpl-card-foot al-actions">
                            <a class="btn tpl-btn-primary btn-sm" href="{{ route('alumni.edit', $alumnus->id) }}">
                                <i class="fas fa-pen mr-1"></i> Edit
                            </a>
                            <form action="{{ route('alumni.verify', $alumnus->id) }}" class="m-0" method="POST">
                                @csrf
                                <input name="verified" type="hidden" value="{{ $alumnus->is_verified ? '0' : '1' }}"/>
                                <button class="btn tpl-btn-ghost btn-sm" type="submit">
                                    <i class="fas fa-check-circle mr-1"></i>
                                    {{ $alumnus->is_verified ? 'Unverify' : 'Mark verified' }}
                                </button>
                            </form>
                            @if($alumnus->status === 'active')
                                <form action="{{ route('alumni.archive', $alumnus->id) }}" class="m-0" method="POST" onsubmit="return confirm('Move {{ $alumnus->full_name }} to Archived? You can restore them later.');">
                                    @csrf
                                    <button class="btn tpl-btn-ghost btn-sm text-danger" type="submit">
                                        <i class="fas fa-archive mr-1"></i> Archive
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('alumni.restore', $alumnus->id) }}" class="m-0" method="POST">
                                    @csrf
                                    <button class="btn tpl-btn-ghost btn-sm text-success" type="submit">
                                        <i class="fas fa-undo mr-1"></i> Restore
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    {{-- Consent Card --}}
                    <div class="tpl-card">
                        <div class="tpl-card-head">
                            <h5 class="tpl-card-title"><i class="fas fa-shield-alt mr-1"></i> Consent</h5>
                        </div>
                        <div class="tpl-card-body">
                            <div class="al-kv">
                                <span>Listed in alumni directory</span>
                                <b>{{ $alumnus->consent_directory ? 'Yes' : 'No' }}</b>
                            </div>
                            <div class="al-kv">
                                <span>May be contacted</span>
                                <b>{{ $alumnus->consent_contact ? 'Yes' : 'No' }}</b>
                            </div>
                            <div class="al-kv">
                                <span>May be featured / showcased</span>
                                <b>{{ $alumnus->consent_showcase ? 'Yes' : 'No' }}</b>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right Column --}}
                <div class="col-lg-8">
                    {{-- Contact Card --}}
                    <div class="tpl-card">
                        <div class="tpl-card-head">
                            <h5 class="tpl-card-title"><i class="fas fa-address-book mr-1"></i> Contact</h5>
                        </div>
                        <div class="tpl-card-body">
                            @if($alumnus->contact_is_parent)
                                <div class="tpl-banner is-warning mb-3">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    Some of these details were copied from a parent's record. Update them when the alumnus shares their own.
                                </div>
                            @endif
                            <div class="al-grid">
                                <div class="al-kv"><span>Phone</span><b>{{ $alumnus->phone ?? '—' }}</b></div>
                                <div class="al-kv"><span>Email</span><b>{{ $alumnus->email ?? '—' }}</b></div>
                                <div class="al-kv"><span>City</span><b>{{ $alumnus->city ?? '—' }}</b></div>
                                <div class="al-kv"><span>State / Country</span><b>{{ ($alumnus->state ? $alumnus->state . ' / ' : '') . ($alumnus->country ?? '—') }}</b></div>
                            </div>
                            <div class="al-kv mt-1">
                                <span>Address</span>
                                <b class="al-pre">{{ $alumnus->address ?? '—' }}</b>
                            </div>
                        </div>
                    </div>

                    {{-- Life after school --}}
                    <div class="tpl-card">
                        <div class="tpl-card-head">
                            <h5 class="tpl-card-title"><i class="fas fa-briefcase mr-1"></i> Life after school</h5>
                        </div>
                        <div class="tpl-card-body">
                            <div class="al-grid">
                                <div class="al-kv"><span>Occupation</span><b>{{ $alumnus->occupation ?? '—' }}</b></div>
                                <div class="al-kv"><span>Organisation</span><b>{{ $alumnus->organisation ?? '—' }}</b></div>
                                <div class="al-kv"><span>Designation</span><b>{{ $alumnus->designation ?? '—' }}</b></div>
                                <div class="al-kv"><span>Industry</span><b>{{ $alumnus->industry ?? '—' }}</b></div>
                            </div>
                            @if($alumnus->higher_education)
                                <div class="al-kv mt-2">
                                    <span>Higher Education</span>
                                    <b class="al-pre">{{ $alumnus->higher_education }}</b>
                                </div>
                            @endif
                            @if(!empty($alumnus->social_links) && count(array_filter($alumnus->social_links)) > 0)
                                <div class="al-kv mt-2">
                                    <span>Social Profiles</span>
                                    <div class="al-social">
                                        @if(!empty($alumnus->social_links['linkedin']))
                                            <a href="{{ $alumnus->social_links['linkedin'] }}" target="_blank"><i class="fab fa-linkedin text-primary"></i> LinkedIn</a>
                                        @endif
                                        @if(!empty($alumnus->social_links['facebook']))
                                            <a href="{{ $alumnus->social_links['facebook'] }}" target="_blank"><i class="fab fa-facebook text-primary"></i> Facebook</a>
                                        @endif
                                        @if(!empty($alumnus->social_links['instagram']))
                                            <a href="{{ $alumnus->social_links['instagram'] }}" target="_blank"><i class="fab fa-instagram text-danger"></i> Instagram</a>
                                        @endif
                                        @if(!empty($alumnus->social_links['twitter']))
                                            <a href="{{ $alumnus->social_links['twitter'] }}" target="_blank"><i class="fab fa-x-twitter"></i> X / Twitter</a>
                                        @endif
                                        @if(!empty($alumnus->social_links['website']))
                                            <a href="{{ $alumnus->social_links['website'] }}" target="_blank"><i class="fas fa-globe text-secondary"></i> Website</a>
                                        @endif
                                    </div>
                                </div>
                            @endif
                            @if(!$alumnus->occupation && !$alumnus->organisation && !$alumnus->higher_education)
                                <p class="text-muted small mb-0 mt-2">Nothing recorded yet. Alumni usually share this themselves — for now, add it with <b>Edit</b>.</p>
                            @endif
                        </div>
                    </div>

                    {{-- School record --}}
                    <div class="tpl-card">
                        <div class="tpl-card-head">
                            <h5 class="tpl-card-title"><i class="fas fa-school mr-1"></i> School record</h5>
                        </div>
                        <div class="tpl-card-body">
                            <div class="al-grid">
                                <div class="al-kv"><span>Admission no.</span><b>{{ $alumnus->admission_no ?? '—' }}</b></div>
                                <div class="al-kv"><span>Passed out in</span><b>{{ $alumnus->batch_label ?? ($alumnus->batch_year ? ($alumnus->batch_year - 1) . '-' . $alumnus->batch_year : '—') }}</b></div>
                                <div class="al-kv"><span>Last Class</span><b>{{ $alumnus->last_class_name }} {{ $alumnus->last_section_name ? '· ' . $alumnus->last_section_name : '' }}</b></div>
                                <div class="al-kv"><span>Left on</span><b>{{ $alumnus->left_at ? $alumnus->left_at->format('d M Y') : ($alumnus->passed_out_at ? $alumnus->passed_out_at->format('d M Y') : '—') }}</b></div>
                                <div class="al-kv"><span>Date of birth</span><b>{{ $alumnus->date_of_birth ? $alumnus->date_of_birth->format('d M Y') : '—' }}</b></div>
                                <div class="al-kv"><span>Gender</span><b>{{ $alumnus->gender ?? '—' }}</b></div>
                            </div>
                            @if($alumnus->student_id)
                                <div class="al-note mt-2">
                                    Linked to the student record — <a href="{{ route('students.show', $alumnus->student_id) }}">open the student profile</a>.
                                </div>
                            @endif
                            @if($alumnus->notes)
                                <div class="al-kv mt-2">
                                    <span>Staff Notes</span>
                                    <b class="al-pre text-muted font-weight-normal">{{ $alumnus->notes }}</b>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

