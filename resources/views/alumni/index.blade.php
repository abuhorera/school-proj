@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Alumni Directory')

@section('content')
<style>
    .list-shell { background: #fff; border-radius: 12px; border: 1px solid var(--al-border); box-shadow: 0 4px 20px rgba(0, 0, 0, .04); padding: 18px 20px; }
    .ls-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 12px; }
    .ls-title-wrap { display: flex; align-items: baseline; gap: 10px; }
    .ls-title { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 1.3rem; font-weight: 700; color: var(--al-navy); margin: 0; }
    .ls-count { font-size: 13px; color: var(--al-muted); font-weight: 600; }
    .ls-header-actions { display: flex; gap: 8px; }

    .ls-tabs { display: flex; gap: 8px; border-bottom: 1px solid var(--al-border); margin-bottom: 16px; overflow-x: auto; }
    .ls-tab { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-bottom: 2px solid transparent; font-size: 14px; font-weight: 600; color: var(--al-muted) !important; text-decoration: none !important; }
    .ls-tab.on { color: var(--al-navy) !important; border-bottom-color: var(--al-navy); }
    .ls-tab-n { background: #f1f5f9; color: var(--al-muted); border-radius: 999px; padding: 1px 7px; font-size: 11px; }
    .ls-tab.on .ls-tab-n { background: var(--al-navy); color: #fff; }

    .ls-toolbar { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; align-items: center; }
    .ls-search { position: relative; flex: 1; min-width: 220px; }
    .ls-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--al-muted); font-size: 13px; }
    .ls-search input { width: 100%; border: 1px solid var(--al-border); border-radius: 8px; padding: 7px 12px 7px 32px; font-size: 13.5px; }
    .ls-select { border: 1px solid var(--al-border); border-radius: 8px; padding: 7px 12px; font-size: 13px; background: #fff; color: var(--tpl-text-2); }
    .ls-apply { border: 0; border-radius: 8px; background: var(--al-navy); color: #fff; padding: 7px 16px; font-weight: 600; font-size: 13px; }

    .al-person { display: flex; align-items: center; gap: 10px; text-decoration: none !important; }
    .al-avatar { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; flex: none; }
    .al-avatar-txt { display: grid; place-items: center; background: var(--tpl-primary-soft); color: var(--tpl-primary); font-size: 12px; font-weight: 700; }
    .al-person-name { font-weight: 600; color: var(--tpl-text); }
    .al-person:hover .al-person-name { color: var(--tpl-primary); }
    .al-sub { font-size: 12px; color: var(--tpl-text-3); }
    .al-guardian { font-size: 11px; color: var(--tpl-amber); margin-left: 4px; font-weight: 600; }
    .al-leaver-note { background: #f8fafc; border: 1px solid var(--tpl-border); border-radius: 10px; padding: 10px 14px; font-size: 13px; color: var(--tpl-text-2); margin-bottom: 14px; }

    .ls-fab {
        position: fixed; bottom: 20px; right: 20px; width: 50px; height: 50px; border-radius: 50%;
        background: var(--al-accent-grad); color: #fff; display: flex; align-items: center; justify-content: center;
        box-shadow: 0 4px 12px rgba(255, 140, 0, .4); z-index: 99; font-size: 20px; text-decoration: none !important;
    }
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
            @if(session('info'))
                <div class="al-flash al-flash-info">
                    <i class="fas fa-info-circle"></i> {{ session('info') }}
                </div>
            @endif

            <div class="list-shell">
                <div class="ls-header">
                    <div class="ls-title-wrap">
                        <h1 class="ls-title">Alumni Directory</h1>
                        <span class="ls-count">{{ $tab === 'leavers' ? $leaversCount : ($tab === 'archived' ? $archivedCount : $activeCount) }} total</span>
                    </div>
                    <div class="ls-header-actions">
                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('alumni.export', request()->query()) }}">
                            <i class="fas fa-file-csv mr-1"></i> Export CSV
                        </a>
                        <a class="btn btn-primary btn-sm shadow-sm ls-add d-none d-md-inline-block" href="{{ route('alumni.create') }}">
                            <i class="fas fa-plus-circle mr-1"></i> Add alumnus
                        </a>
                    </div>
                </div>

                <div class="ls-tabs">
                    <a class="ls-tab {{ $tab === 'active' ? 'on' : '' }}" href="{{ route('alumni.index', ['tab' => 'active']) }}">
                        Alumni
                        <span class="ls-tab-n">{{ $activeCount }}</span>
                    </a>
                    <a class="ls-tab {{ $tab === 'archived' ? 'on' : '' }}" href="{{ route('alumni.index', ['tab' => 'archived']) }}">
                        Archived
                        <span class="ls-tab-n">{{ $archivedCount }}</span>
                    </a>
                    <a class="ls-tab {{ $tab === 'leavers' ? 'on' : '' }}" href="{{ route('alumni.index', ['tab' => 'leavers']) }}">
                        Leavers not on register
                        <span class="ls-tab-n">{{ $leaversCount }}</span>
                    </a>
                </div>

                @if($tab === 'leavers')
                    <div class="al-leaver-note">
                        <i class="fas fa-info-circle text-primary mr-1"></i>
                        Pupils who left early (with a Transfer Certificate or withdrawn) wait here. You can add them one by one to the alumni register, or switch on <b>Add leavers automatically</b> from the Dashboard.
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover tpl-table">
                            <thead>
                                <tr>
                                    <th>Adm No.</th>
                                    <th>Student</th>
                                    <th>Exit type</th>
                                    <th>Left on</th>
                                    <th>Last Class</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($leavers as $l)
                                    <tr>
                                        <td><b>{{ $l->admission_no }}</b></td>
                                        <td>
                                            <div class="al-person">
                                                <span class="al-avatar al-avatar-txt">{{ mb_substr($l->first_name, 0, 1) }}{{ mb_substr($l->last_name, 0, 1) }}</span>
                                                <span class="al-person-name">{{ $l->first_name }} {{ $l->last_name }}</span>
                                            </div>
                                        </td>
                                        <td><span class="tpl-chip is-amber">{{ ucfirst($l->status ?? 'Transferred') }}</span></td>
                                        <td>{{ $l->updated_at ? $l->updated_at->format('d M Y') : '—' }}</td>
                                        <td>{{ optional($l->schoolClass)->name ?? '—' }}</td>
                                        <td class="text-right">
                                            <form action="{{ route('alumni.add_leaver', $l->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-primary" type="submit">
                                                    <i class="fas fa-user-plus mr-1"></i> Add to alumni
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">No leavers waiting.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        {{ $leavers->links() }}
                    </div>
                @else
                    {{-- Search Toolbar --}}
                    <form class="ls-toolbar" method="GET" action="{{ route('alumni.index') }}">
                        <input name="tab" type="hidden" value="{{ $tab }}"/>
                        <label class="ls-search mb-0">
                            <i class="fas fa-search"></i>
                            <input autocomplete="off" name="search" placeholder="Name, admission no., phone, email, organisation…" type="text" value="{{ request('search') }}"/>
                        </label>
                        <select class="ls-select" name="batch" onchange="this.form.submit()">
                            <option value="">All batches</option>
                            @foreach($availableBatches as $by)
                                <option value="{{ $by }}" {{ request('batch') == $by ? 'selected' : '' }}>Batch of {{ $by }}</option>
                            @endforeach
                        </select>
                        <select class="ls-select" name="class" onchange="this.form.submit()">
                            <option value="">All classes</option>
                            @foreach($availableClasses as $cls)
                                <option value="{{ $cls }}" {{ request('class') == $cls ? 'selected' : '' }}>{{ $cls }}</option>
                            @endforeach
                        </select>
                        <select class="ls-select" name="source" onchange="this.form.submit()">
                            <option value="">Any source</option>
                            <option value="graduated" {{ request('source') == 'graduated' ? 'selected' : '' }}>Graduated</option>
                            <option value="left" {{ request('source') == 'left' ? 'selected' : '' }}>Left early</option>
                            <option value="imported" {{ request('source') == 'imported' ? 'selected' : '' }}>Imported</option>
                            <option value="self_registered" {{ request('source') == 'self_registered' ? 'selected' : '' }}>Self-registered</option>
                            <option value="manual" {{ request('source') == 'manual' ? 'selected' : '' }}>Added by hand</option>
                        </select>
                        <select class="ls-select" name="verified" onchange="this.form.submit()">
                            <option value="">Verified or not</option>
                            <option value="yes" {{ request('verified') == 'yes' ? 'selected' : '' }}>Verified</option>
                            <option value="no" {{ request('verified') == 'no' ? 'selected' : '' }}>Not verified</option>
                        </select>
                        <button class="ls-apply" type="submit">
                            <i class="fas fa-search d-md-none"></i><span class="d-none d-md-inline">Search</span>
                        </button>
                    </form>

                    {{-- Desktop Table --}}
                    <div class="d-none d-md-block">
                        <div class="table-responsive">
                            <table class="table table-hover tpl-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Batch</th>
                                        <th>Last Class</th>
                                        <th>Contact</th>
                                        <th>Now</th>
                                        <th>Status</th>
                                        <th class="text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($alumni as $al)
                                        <tr>
                                            <td>
                                                <a class="al-person" href="{{ route('alumni.show', $al->id) }}">
                                                    @if($al->photo)
                                                        <img src="{{ asset('storage/' . $al->photo) }}" class="al-avatar" alt="">
                                                    @else
                                                        <span class="al-avatar al-avatar-txt">{{ $al->initials }}</span>
                                                    @endif
                                                    <span>
                                                        <span class="al-person-name">{{ $al->full_name }}</span>
                                                        @if($al->admission_no)
                                                            <div class="al-sub">{{ $al->admission_no }}</div>
                                                        @endif
                                                    </span>
                                                </a>
                                            </td>
                                            <td>{{ $al->batch_year ?? '—' }}</td>
                                            <td>{{ $al->last_class_name ? $al->last_class_name . ($al->last_section_name ? ' · ' . $al->last_section_name : '') : '—' }}</td>
                                            <td>
                                                <div>{{ $al->phone ?? '—' }}</div>
                                                <div class="al-sub">{{ $al->email }}</div>
                                                @if($al->contact_is_parent)
                                                    <span class="al-guardian" title="Copied from a parent's details">parent's</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($al->occupation || $al->organisation)
                                                    <div><b>{{ $al->occupation }}</b></div>
                                                    <div class="al-sub">{{ $al->organisation }}</div>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($al->status === 'archived')
                                                    <span class="tpl-chip is-muted">Archived</span>
                                                @elseif($al->is_verified)
                                                    <span class="tpl-chip is-green">Verified</span>
                                                @else
                                                    <span class="tpl-chip is-blue">Active</span>
                                                @endif
                                            </td>
                                            <td class="text-right text-nowrap">
                                                <a class="tpl-icon-btn" href="{{ route('alumni.show', $al->id) }}" title="View"><i class="fas fa-eye"></i></a>
                                                <a class="tpl-icon-btn" href="{{ route('alumni.edit', $al->id) }}" title="Edit"><i class="fas fa-pen"></i></a>
                                                @if($al->status === 'archived')
                                                    <form action="{{ route('alumni.restore', $al->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button class="tpl-icon-btn text-success" title="Restore" type="submit"><i class="fas fa-undo"></i></button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">
                                                {{ $tab === 'archived' ? 'Nothing archived.' : 'No alumni found matching criteria.' }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Mobile Card View --}}
                    <div class="d-md-none">
                        @forelse($alumni as $al)
                            <div class="card mb-2">
                                <div class="card-body py-2 px-3">
                                    <a class="al-person" href="{{ route('alumni.show', $al->id) }}">
                                        @if($al->photo)
                                            <img src="{{ asset('storage/' . $al->photo) }}" class="al-avatar" alt="">
                                        @else
                                            <span class="al-avatar al-avatar-txt">{{ $al->initials }}</span>
                                        @endif
                                        <span>
                                            <span class="al-person-name">{{ $al->full_name }}</span>
                                            <div class="al-sub">Batch {{ $al->batch_year ?? '—' }} · {{ $al->last_class_name }}</div>
                                        </span>
                                    </a>
                                    @if($al->phone)
                                        <div class="small mt-1"><i class="fas fa-phone-alt mr-1 text-muted"></i>{{ $al->phone }}</div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-center text-muted py-4 mb-0">No records found.</p>
                        @endforelse
                    </div>

                    <div class="mt-3">
                        {{ $alumni->links() }}
                    </div>

                    <a aria-label="Add alumnus" class="ls-fab d-md-none" href="{{ route('alumni.create') }}">
                        <i class="fas fa-plus"></i>
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
