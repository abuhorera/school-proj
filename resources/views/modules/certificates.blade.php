@extends('layouts.app')
@section('flash_success_handled', '1')
@section('flash_handled', '1')

@section('title', 'Certificates & Documents')

@section('content')
<div class="space-y-6">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="space-y-1">
            <div class="flex items-center space-x-2 text-xs font-medium text-slate-500">
                <a href="{{ route('dashboard') }}" class="hover:text-blue-600 transition"><i class="fa-solid fa-house"></i></a>
                <span>/</span>
                <span class="text-slate-700 font-medium">Certificates &amp; Documents</span>
                <span>/</span>
                <span class="text-blue-600 font-semibold">{{ ucfirst($tab) }}</span>
            </div>
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-amber-600 text-white flex items-center justify-center text-lg shadow-sm shrink-0" style="background: linear-gradient(135deg, #d97706 0%, #ea580c 100%); color: #ffffff;">
                    <i class="fa-solid fa-certificate" style="color: #ffffff;"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight">Certificates &amp; Documents</h1>
                    <p class="text-xs text-slate-600">Design templates, issue Transfer, Bonafide, Character &amp; Merit certificates, and track official records.</p>
                </div>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('certificates.verify') }}" target="_blank" class="inline-flex items-center space-x-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 font-semibold text-xs px-3.5 py-2 rounded-lg shadow-xs transition">
                <i class="fa-solid fa-shield-halved text-emerald-700"></i>
                <span>Verify Certificate</span>
            </a>
            <button type="button" onclick="openCreateTemplateModal()" class="inline-flex items-center space-x-1.5 bg-blue-600 hover:brightness-110 text-white font-semibold text-xs px-4 py-2 rounded-lg shadow-sm transition cursor-pointer" style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.35);">
                <i class="fa-solid fa-plus" style="color: #ffffff;"></i>
                <span>New Certificate Template</span>
            </button>
        </div>
    </div>

    <!-- Flash & Validation Alerts -->
    @if(session('success'))
        <div class="flex items-center justify-between p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-medium">
            <div class="flex items-center space-x-2">
                <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center justify-between p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-medium">
            <div class="flex items-center space-x-2">
                <i class="fa-solid fa-circle-exclamation text-rose-600 text-sm"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700">&times;</button>
        </div>
    @endif
    @if(session('info'))
        <div class="flex items-center justify-between p-3.5 bg-blue-50 border border-blue-200 text-blue-800 rounded-xl text-xs font-medium">
            <div class="flex items-center space-x-2">
                <i class="fa-solid fa-circle-info text-blue-600 text-sm"></i>
                <span>{{ session('info') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-blue-500 hover:text-blue-700">&times;</button>
        </div>
    @endif
    @if($errors->any())
        <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs space-y-1">
            <div class="font-bold flex items-center space-x-1.5">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Please fix the following errors:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200/90 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Active Templates</div>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ $stats['templates'] }}</div>
            <div class="text-[11px] text-slate-600 mt-0.5">Student &amp; Staff designs</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200/90 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Issued Certificates</div>
            <div class="text-2xl font-black text-emerald-700 mt-1">{{ $stats['issued'] }}</div>
            <div class="text-[11px] text-slate-600 mt-0.5">Valid &amp; verifiable records</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200/90 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Revoked</div>
            <div class="text-2xl font-black text-rose-700 mt-1">{{ $stats['revoked'] }}</div>
            <div class="text-[11px] text-slate-600 mt-0.5">Cancelled certificates</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200/90 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Portal Requests</div>
            <div class="text-2xl font-black text-amber-700 mt-1">{{ $stats['pending_requests'] }}</div>
            <div class="text-[11px] text-slate-600 mt-0.5">Awaiting office action</div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white p-2 rounded-xl border border-slate-200 shadow-xs">
        <div class="flex flex-wrap items-center gap-1.5 bg-slate-100 p-1 rounded-lg text-xs font-semibold">
            <a href="{{ route('modules.certificates', ['tab' => 'templates']) }}" class="px-3.5 py-2 rounded-md transition flex items-center space-x-1.5 {{ $tab === 'templates' ? 'bg-white text-blue-700 border border-slate-200/80 shadow-xs' : 'text-slate-700 hover:text-slate-900 hover:bg-white/60' }}">
                <i class="fa-solid fa-layer-group"></i>
                <span>Certificate Templates</span>
            </a>
            <a href="{{ route('modules.certificates', ['tab' => 'generate']) }}" class="px-3.5 py-2 rounded-md transition flex items-center space-x-1.5 {{ $tab === 'generate' ? 'bg-white text-blue-700 border border-slate-200/80 shadow-xs' : 'text-slate-700 hover:text-slate-900 hover:bg-white/60' }}">
                <i class="fa-solid fa-print"></i>
                <span>Generate Certificates</span>
            </a>
            <a href="{{ route('modules.certificates', ['tab' => 'issued']) }}" class="px-3.5 py-2 rounded-md transition flex items-center space-x-1.5 {{ $tab === 'issued' ? 'bg-white text-blue-700 border border-slate-200/80 shadow-xs' : 'text-slate-700 hover:text-slate-900 hover:bg-white/60' }}">
                <i class="fa-solid fa-clipboard-list"></i>
                <span>Issued Register</span>
            </a>
            <a href="{{ route('modules.certificates', ['tab' => 'requests']) }}" class="px-3.5 py-2 rounded-md transition flex items-center space-x-1.5 {{ $tab === 'requests' ? 'bg-white text-blue-700 border border-slate-200/80 shadow-xs' : 'text-slate-700 hover:text-slate-900 hover:bg-white/60' }}">
                <i class="fa-solid fa-inbox"></i>
                <span>Portal Requests</span>
                @if($stats['pending_requests'] > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">{{ $stats['pending_requests'] }}</span>
                @endif
            </a>
        </div>
    </div>

    {{-- TAB 1: TEMPLATES --}}
    @if($tab === 'templates')
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Certificate Layout Templates</h2>
                    <p class="text-[11px] text-slate-500">Click any template's Preview or Edit Design button to customize layout, border, signature, seal, and merge tags.</p>
                </div>
            </div>
            <div class="overflow-x-auto text-xs">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Template Name</th>
                            <th class="py-3 px-4">Type / Target</th>
                            <th class="py-3 px-4">Page &amp; Border</th>
                            <th class="py-3 px-4">Detected Merge Tags</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($templates as $tpl)
                            @php
                                $usedTags = \App\Support\CertificateRenderer::extractTags($tpl);
                                $tplPayload = [
                                    'id' => $tpl->id,
                                    'name' => $tpl->name,
                                    'certificate_type' => $tpl->certificate_type,
                                    'target_type' => $tpl->target_type ?? 'student',
                                    'category' => $tpl->category ?? 'custom',
                                    'layout' => $tpl->layout ?? 'Portrait',
                                    'page_size' => $tpl->page_size ?? 'A4',
                                    'accent_color' => $tpl->accent_color ?? '#1e3a8a',
                                    'border_style' => $tpl->border_style ?? 'classic',
                                    'header_text' => $tpl->header_text ?? '',
                                    'body_content' => $tpl->body_content ?? '',
                                    'footer_text' => $tpl->footer_text ?? '',
                                    'signatory_left_label' => $tpl->signatory_left_label ?? '',
                                    'signatory_right_label' => $tpl->signatory_right_label ?? '',
                                    'is_default' => (bool) $tpl->is_default,
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center space-x-2.5">
                                        <span class="w-3 h-3 rounded-full shrink-0 border border-slate-200" style="background-color: {{ $tpl->accent_color ?? '#1e3a8a' }}"></span>
                                        <div>
                                            <div class="font-bold text-slate-900 flex items-center space-x-1.5">
                                                <span>{{ $tpl->name }}</span>
                                                @if($tpl->is_default)
                                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold">Default</span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-slate-500 truncate max-w-xs">{{ strip_tags($tpl->header_text ?: ($school?->name ?? '')) }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-bold text-[10px]">{{ $tpl->certificate_type }}</span>
                                    <div class="text-[10px] text-slate-500 mt-1 uppercase font-semibold">{{ $tpl->target_type ?? 'student' }} · {{ $tpl->category ?? 'custom' }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-slate-700">
                                    <div class="font-semibold">{{ $tpl->page_size ?? 'A4' }} · {{ $tpl->layout ?? 'Portrait' }}</div>
                                    <div class="text-[10px] text-slate-500 capitalize">{{ $tpl->border_style ?? 'classic' }} border</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex flex-wrap gap-1 max-w-xs">
                                        @forelse(array_slice($usedTags, 0, 6) as $tag)
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10px]">{ {{ $tag }} }</span>
                                        @empty
                                            <span class="text-slate-400 italic">No tags</span>
                                        @endforelse
                                        @if(count($usedTags) > 6)
                                            <span class="text-[10px] text-slate-400">+{{ count($usedTags) - 6 }} more</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center space-x-1">
                                        <a href="{{ route('certificates.templates.preview', $tpl->id) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition" title="Preview with Sample Data">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                        <button type="button" onclick='openEditTemplateModal(@json($tplPayload))' class="px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold transition cursor-pointer" title="Edit Design">
                                            <i class="fa-solid fa-pen"></i>
                                            <span class="ml-1">Edit</span>
                                        </button>
                                        <form method="POST" action="{{ route('certificates.templates.clone', $tpl->id) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition cursor-pointer" title="Clone Template">
                                                <i class="fa-solid fa-copy"></i>
                                            </button>
                                        </form>
                                        @if(!$tpl->is_default)
                                            <form method="POST" action="{{ route('certificates.templates.default', $tpl->id) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold transition cursor-pointer" title="Set Default">
                                                    <i class="fa-solid fa-star"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('certificates.templates.delete', $tpl->id) }}" onsubmit="return confirm('Delete this certificate template?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold transition cursor-pointer" title="Delete">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-400">
                                    No certificate templates found for this school yet. Click <strong>New Certificate Template</strong> to create one.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    {{-- TAB 2: GENERATE CERTIFICATES --}}
    @elseif($tab === 'generate')
        <div class="space-y-4">
            <!-- Target Switcher + Filter Form -->
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <div class="inline-flex rounded-lg bg-slate-100 p-1 text-xs font-bold">
                        <a href="{{ route('modules.certificates', ['tab' => 'generate', 'target_type' => 'student']) }}" class="px-3.5 py-1.5 rounded-md transition {{ $targetType === 'student' ? 'bg-white text-blue-600 shadow-xs' : 'text-slate-600' }}">
                            <i class="fa-solid fa-user-graduate mr-1"></i> Students
                        </a>
                        <a href="{{ route('modules.certificates', ['tab' => 'generate', 'target_type' => 'staff']) }}" class="px-3.5 py-1.5 rounded-md transition {{ $targetType === 'staff' ? 'bg-white text-blue-600 shadow-xs' : 'text-slate-600' }}">
                            <i class="fa-solid fa-chalkboard-user mr-1"></i> Staff
                        </a>
                    </div>
                    <span class="text-[11px] text-slate-500">Filter recipients, tick one or many, choose a template, and generate verifiable certificates.</span>
                </div>

                <form method="GET" action="{{ route('modules.certificates') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
                    <input type="hidden" name="tab" value="generate">
                    <input type="hidden" name="target_type" value="{{ $targetType }}">

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Search</label>
                        <input type="text" name="search" value="{{ $search }}" placeholder="{{ $targetType === 'staff' ? 'Name, employee ID, phone...' : 'Name, admission no, roll no...' }}" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs">
                    </div>

                    @if($targetType === 'student')
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Class</label>
                            <select name="class_id" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                                <option value="">All Classes</option>
                                @foreach($classes as $cls)
                                    <option value="{{ $cls->id }}" {{ (string) $classId === (string) $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Section</label>
                            <select name="section_id" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                                <option value="">All Sections</option>
                                @foreach($activeSections as $sec)
                                    <option value="{{ $sec->id }}" {{ (string) $sectionId === (string) $sec->id ? 'selected' : '' }}>{{ $sec->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Status</label>
                            <select name="status" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                                <option value="active" {{ $studentStatus === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="withdrawn" {{ $studentStatus === 'withdrawn' ? 'selected' : '' }}>Withdrawn / Alumni</option>
                                <option value="all" {{ $studentStatus === 'all' ? 'selected' : '' }}>All</option>
                            </select>
                        </div>
                    @else
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Department</label>
                            <select name="department" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                                <option value="">All Departments</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept }}" {{ $department === $dept ? 'selected' : '' }}>{{ $dept }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="flex items-end space-x-2">
                        <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-lg transition cursor-pointer">Filter</button>
                        <a href="{{ route('modules.certificates', ['tab' => 'generate', 'target_type' => $targetType]) }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg transition">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Generation Form -->
            @php
                $matchingTemplates = $templates->where('target_type', $targetType)->values();
            @endphp
            <form method="POST" action="{{ route('certificates.generate') }}" target="_blank" id="cert-generate-form" class="space-y-4">
                @csrf
                <input type="hidden" name="recipient_type" value="{{ $targetType }}">

                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs space-y-3 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                        <h3 class="font-bold text-slate-900">1. Certificate Settings &amp; Dynamic Fields</h3>
                        <button type="submit" class="px-4 py-2 bg-blue-600 hover:brightness-110 text-white font-bold rounded-lg shadow-xs transition cursor-pointer flex items-center space-x-1.5" style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: #ffffff;">
                            <i class="fa-solid fa-print" style="color: #ffffff;"></i>
                            <span>Generate &amp; Print Selected</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="lg:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Certificate Template <span class="text-rose-500">*</span></label>
                            <select name="template_id" required class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                                @forelse($matchingTemplates as $tpl)
                                    <option value="{{ $tpl->id }}" {{ $tpl->is_default ? 'selected' : '' }}>{{ $tpl->name }} ({{ $tpl->certificate_type }} · {{ $tpl->layout }})</option>
                                @empty
                                    <option value="">No {{ $targetType }} templates created yet</option>
                                @endforelse
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Issue Date</label>
                            <input type="date" name="issue_date" value="{{ date('Y-m-d') }}" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Conduct / Character</label>
                            <input type="text" name="conduct" placeholder="e.g. Good / Exemplary" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Leaving / Relieving Date</label>
                            <input type="date" name="leaving_date" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Leaving Reason (for TC)</label>
                            <input type="text" name="leaving_reason" placeholder="e.g. Parent Transfer / Graduated" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Event / Competition (for Merit)</label>
                            <input type="text" name="event_name" placeholder="e.g. Annual Science Exhibition" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Award / Position</label>
                            <input type="text" name="award_position" placeholder="e.g. First Place" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Additional Remarks</label>
                        <input type="text" name="remarks" placeholder="Optional official note to embed via {remarks}" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                    </div>

                    <details class="pt-1">
                        <summary class="text-[11px] font-bold text-emerald-700 cursor-pointer select-none">Indian School TC (CBSE) Optional Details (Book No., DOB Proof, Category, Result, Dues, Attendance)</summary>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mt-3 pt-3 border-t border-slate-100">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Book No.</label>
                                <input type="text" name="book_no" placeholder="e.g. BK-01" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">DOB Proof Override</label>
                                <input type="text" name="dob_proof" placeholder="e.g. Birth Certificate / Aadhaar" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">SC / ST / OBC / Category</label>
                                <input type="text" name="social_category" placeholder="e.g. General / OBC / SC / ST" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Fee Dues Paid Upto</label>
                                <input type="text" name="dues_paid_upto" placeholder="e.g. March 2026" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Last Exam Taken &amp; Result</label>
                                <input type="text" name="last_exam_result" placeholder="e.g. Annual Exam - Passed" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Failed in Same Class</label>
                                <input type="text" name="failed_status" placeholder="e.g. No" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Qualified for Promotion</label>
                                <input type="text" name="promotion_status" placeholder="e.g. Yes, Promoted to next class" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Subjects Studied Override</label>
                                <input type="text" name="subjects_studied" placeholder="Auto from class subjects if blank" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                            </div>
                        </div>
                    </details>
                </div>

                <!-- Recipients Table -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">
                            2. Select {{ $targetType === 'staff' ? 'Staff Members' : 'Students' }}
                        </h3>
                        <span class="text-[11px] text-slate-500">
                            Showing {{ $targetType === 'staff' ? $staff->count() : $students->count() }} on this page
                        </span>
                    </div>
                    <div class="overflow-x-auto text-xs">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                                <tr>
                                    <th class="py-3 px-4 w-10">
                                        <input type="checkbox" onclick="document.querySelectorAll('.recipient-cb').forEach(cb => cb.checked = this.checked)">
                                    </th>
                                    @if($targetType === 'staff')
                                        <th class="py-3 px-4">Employee ID</th>
                                        <th class="py-3 px-4">Staff Name</th>
                                        <th class="py-3 px-4">Department</th>
                                        <th class="py-3 px-4">Designation</th>
                                    @else
                                        <th class="py-3 px-4">Admission No</th>
                                        <th class="py-3 px-4">Student Name</th>
                                        <th class="py-3 px-4">Class &amp; Section</th>
                                        <th class="py-3 px-4">Roll No</th>
                                        <th class="py-3 px-4">Status</th>
                                    @endif
                                    <th class="py-3 px-4 text-right">Quick Print</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @if($targetType === 'staff')
                                    @forelse($staff as $member)
                                        <tr class="hover:bg-slate-50/70 transition">
                                            <td class="py-3 px-4">
                                                <input type="checkbox" name="recipient_ids[]" value="{{ $member->id }}" class="recipient-cb">
                                            </td>
                                            <td class="py-3 px-4 font-mono font-bold text-blue-700">{{ $member->employee_id ?? '—' }}</td>
                                            <td class="py-3 px-4 font-bold text-slate-900">{{ trim($member->first_name . ' ' . $member->last_name) }}</td>
                                            <td class="py-3 px-4 text-slate-600">{{ $member->department ?? '—' }}</td>
                                            <td class="py-3 px-4 text-slate-600">{{ $member->designation ?? '—' }}</td>
                                            <td class="py-3 px-4 text-right">
                                                <button type="button" onclick="quickGenerateSingle({{ $member->id }})" class="px-3 py-1 rounded-lg border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-[11px] cursor-pointer">
                                                    <i class="fa-solid fa-print mr-1"></i> Issue &amp; Print
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="py-8 text-center text-slate-400">No staff records match your filter.</td></tr>
                                    @endforelse
                                @else
                                    @forelse($students as $st)
                                        @php
                                            $cls = $st->latestEnrollment?->schoolClass?->name ?? $st->schoolClass?->name;
                                            $sec = $st->latestEnrollment?->section?->name ?? $st->section?->name;
                                            $father = $st->guardian?->father_name ?? $st->father_name;
                                        @endphp
                                        <tr class="hover:bg-slate-50/70 transition">
                                            <td class="py-3 px-4">
                                                <input type="checkbox" name="recipient_ids[]" value="{{ $st->id }}" class="recipient-cb">
                                            </td>
                                            <td class="py-3 px-4 font-mono font-bold text-blue-700">{{ $st->admission_no ?? '—' }}</td>
                                            <td class="py-3 px-4">
                                                <div class="font-bold text-slate-900">{{ $st->full_name ?: trim($st->first_name . ' ' . $st->last_name) }}</div>
                                                @if($father)
                                                    <div class="text-[11px] text-slate-400">Father: {{ $father }}</div>
                                                @endif
                                            </td>
                                            <td class="py-3 px-4">
                                                @if($cls)
                                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold">{{ $cls }}{{ $sec ? ' (' . $sec . ')' : '' }}</span>
                                                @else
                                                    <span class="text-slate-400">—</span>
                                                @endif
                                            </td>
                                            <td class="py-3 px-4 text-slate-600">{{ $st->roll_no ?? '—' }}</td>
                                            <td class="py-3 px-4">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $st->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                                    {{ $st->status }}
                                                </span>
                                            </td>
                                            <td class="py-3 px-4 text-right">
                                                <button type="button" onclick="quickGenerateSingle({{ $st->id }})" class="px-3 py-1 rounded-lg border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-[11px] cursor-pointer">
                                                    <i class="fa-solid fa-print mr-1"></i> Issue &amp; Print
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="py-8 text-center text-slate-400">No students match your filter.</td></tr>
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div>
                    @if(($targetType === 'staff' && method_exists($staff, 'links') && $staff->hasPages()) || ($targetType === 'student' && method_exists($students, 'links') && $students->hasPages()))
                        <div class="p-3 border-t border-slate-100 bg-slate-50/50">
                            {{ $targetType === 'staff' ? $staff->links() : $students->links() }}
                        </div>
                    @endif
                </div>
            </form>
        </div>

    {{-- TAB 3: ISSUED CERTIFICATES REGISTER --}}
    @elseif($tab === 'issued')
        <div class="space-y-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
                <form method="GET" action="{{ route('modules.certificates') }}" class="flex flex-wrap items-end gap-3 text-xs">
                    <input type="hidden" name="tab" value="issued">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Search Register</label>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Certificate no, verification code, recipient name..." class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Status</label>
                        <select name="issue_status" class="bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                            <option value="all" {{ request('issue_status', 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
                            <option value="issued" {{ request('issue_status') === 'issued' ? 'selected' : '' }}>Issued</option>
                            <option value="revoked" {{ request('issue_status') === 'revoked' ? 'selected' : '' }}>Revoked</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Type</label>
                        <select name="certificate_type" class="bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                            <option value="all">All Types</option>
                            @foreach($certificateTypes as $ct)
                                <option value="{{ $ct }}" {{ request('certificate_type') === $ct ? 'selected' : '' }}>{{ $ct }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-lg cursor-pointer">Filter</button>
                    <a href="{{ route('certificates.export') }}" class="px-3.5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-lg transition">
                        <i class="fa-solid fa-file-csv mr-1"></i> Export CSV
                    </a>
                </form>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="overflow-x-auto text-xs">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Certificate No</th>
                                <th class="py-3 px-4">Recipient</th>
                                <th class="py-3 px-4">Type &amp; Template</th>
                                <th class="py-3 px-4">Issue Date</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($issuedCertificates as $ic)
                                @php $snap = $ic->rendered_snapshot ?? []; @endphp
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="py-3.5 px-4">
                                        <div class="font-mono font-bold text-blue-700">{{ $ic->certificate_no }}</div>
                                        <div class="font-mono text-[10px] text-slate-400">Code: {{ $ic->verification_code }}</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-slate-900">{{ $snap['recipient_name'] ?? '—' }}</div>
                                        <div class="text-[11px] text-slate-500">
                                            {{ ucfirst($ic->recipient_type) }}
                                            @if(!empty($snap['admission_no'])) · {{ $snap['admission_no'] }} @endif
                                            @if(!empty($snap['recipient_sub'])) · {{ $snap['recipient_sub'] }} @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-bold text-[10px]">{{ $ic->certificate_type }}</span>
                                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $ic->title }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-600">
                                        <div>{{ $ic->issue_date ? $ic->issue_date->format('d M Y') : '—' }}</div>
                                        <div class="text-[10px] text-slate-400">Prints: {{ $ic->print_count }}</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($ic->status === 'issued')
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]">Issued</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-[10px]">Revoked</span>
                                            @if($ic->revoked_reason)
                                                <div class="text-[10px] text-rose-600 mt-0.5 max-w-[180px] truncate" title="{{ $ic->revoked_reason }}">{{ $ic->revoked_reason }}</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1">
                                        <a href="{{ route('certificates.print', $ic->id) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition">
                                            <i class="fa-solid fa-print mr-1"></i> Print
                                        </a>
                                        <a href="{{ route('certificates.verify', ['code' => $ic->verification_code]) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-semibold transition" title="Verification Page">
                                            <i class="fa-solid fa-shield-halved"></i>
                                        </a>
                                        @if($ic->status === 'issued')
                                            <button type="button" onclick="openRevokeModal({{ $ic->id }}, '{{ $ic->certificate_no }}')" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold transition cursor-pointer">
                                                <i class="fa-solid fa-ban mr-1"></i> Revoke
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-10 text-center text-slate-400">No issued certificates recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if(method_exists($issuedCertificates, 'links') && $issuedCertificates->hasPages())
                    <div class="p-3 border-t border-slate-100">{{ $issuedCertificates->links() }}</div>
                @endif
            </div>
        </div>

    {{-- TAB 4: PORTAL REQUESTS --}}
    @elseif($tab === 'requests')
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Student &amp; Parent Portal Requests</h2>
                    <p class="text-[11px] text-slate-500">Approve and issue official certificates requested through the self-service portal.</p>
                </div>
                <form method="GET" action="{{ route('modules.certificates') }}" class="flex items-center space-x-2 text-xs">
                    <input type="hidden" name="tab" value="requests">
                    <select name="req_status" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs">
                        <option value="all" {{ request('req_status', 'all') === 'all' ? 'selected' : '' }}>All</option>
                        <option value="pending" {{ request('req_status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="issued" {{ request('req_status') === 'issued' ? 'selected' : '' }}>Issued</option>
                        <option value="rejected" {{ request('req_status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </form>
            </div>
            <div class="overflow-x-auto text-xs">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Student</th>
                            <th class="py-3 px-4">Certificate Type</th>
                            <th class="py-3 px-4">Purpose</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Office Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @php $studentTemplates = $templates->where('target_type', 'student')->values(); @endphp
                        @forelse($certificateRequests as $reqRow)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-4">
                                    @if($reqRow->student)
                                        <div class="font-bold text-slate-900">{{ $reqRow->student->full_name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $reqRow->student->admission_no }} · {{ $reqRow->student->latestEnrollment?->schoolClass?->name ?? '—' }}</div>
                                    @else
                                        <span class="text-slate-400">Student #{{ $reqRow->student_id }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 font-bold text-blue-700">{{ $reqRow->certificate_type }}</td>
                                <td class="py-3.5 px-4 text-slate-600 max-w-xs">{{ $reqRow->purpose }}</td>
                                <td class="py-3.5 px-4">
                                    @if($reqRow->status === 'issued')
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]">Issued</span>
                                        @if($reqRow->issuedCertificate)
                                            <div class="font-mono text-[10px] text-slate-500 mt-0.5">{{ $reqRow->issuedCertificate->certificate_no }}</div>
                                        @endif
                                    @elseif($reqRow->status === 'rejected')
                                        <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-[10px]">Rejected</span>
                                        @if($reqRow->admin_remarks)
                                            <div class="text-[10px] text-rose-600 mt-0.5">{{ $reqRow->admin_remarks }}</div>
                                        @endif
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]">Pending</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    @if($reqRow->status === 'pending')
                                        <div class="flex flex-col sm:flex-row sm:justify-end gap-2">
                                            <form method="POST" action="{{ route('certificates.requests.handle', $reqRow->id) }}" class="inline-flex items-center gap-1.5">
                                                @csrf
                                                <input type="hidden" name="action" value="issue">
                                                <select name="template_id" required class="bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 text-[11px]">
                                                    @foreach($studentTemplates as $tpl)
                                                        <option value="{{ $tpl->id }}" {{ stripos($reqRow->certificate_type, explode(' ', $tpl->certificate_type)[0]) !== false ? 'selected' : '' }}>{{ $tpl->name }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="px-2.5 py-1 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-lg text-[11px] cursor-pointer">Issue</button>
                                            </form>
                                            <form method="POST" action="{{ route('certificates.requests.handle', $reqRow->id) }}" class="inline-flex items-center gap-1">
                                                @csrf
                                                <input type="hidden" name="action" value="reject">
                                                <input type="text" name="admin_remarks" required placeholder="Reject reason" class="bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 text-[11px] w-28">
                                                <button type="submit" class="px-2.5 py-1 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-lg text-[11px] cursor-pointer">Reject</button>
                                            </form>
                                        </div>
                                    @elseif($reqRow->issued_certificate_id)
                                        <a href="{{ route('certificates.print', $reqRow->issued_certificate_id) }}" target="_blank" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px]">
                                            <i class="fa-solid fa-print mr-1"></i> Print
                                        </a>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-slate-400">No certificate requests from students or parents yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($certificateRequests, 'links') && $certificateRequests->hasPages())
                <div class="p-3 border-t border-slate-100">{{ $certificateRequests->links() }}</div>
            @endif
        </div>
    @endif
</div>

<!-- Create / Edit Template Modal -->
<div id="templateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 hidden">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-3xl w-full max-h-[92vh] overflow-y-auto text-xs">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-10">
            <h3 id="templateModalTitle" class="font-bold text-sm text-slate-900 flex items-center space-x-2">
                <i class="fa-solid fa-certificate text-amber-600"></i>
                <span>New Certificate Template</span>
            </h3>
            <button type="button" onclick="closeModal('templateModal')" class="text-slate-400 hover:text-slate-600 text-lg leading-none cursor-pointer">&times;</button>
        </div>

        <form id="templateForm" method="POST" action="{{ route('certificates.templates.store') }}" enctype="multipart/form-data" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="templateFormMethod" value="POST">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Template Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="tpl_name" required placeholder="e.g. Official Bonafide Certificate" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Certificate Title / Type <span class="text-rose-500">*</span></label>
                    <input type="text" name="certificate_type" id="tpl_certificate_type" required placeholder="e.g. Transfer Certificate, Bonafide Certificate" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Target</label>
                    <select name="target_type" id="tpl_target_type" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2">
                        <option value="student">Student</option>
                        <option value="staff">Staff</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Category</label>
                    <select name="category" id="tpl_category" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2">
                        <option value="tc">Transfer (TC)</option>
                        <option value="bonafide">Bonafide</option>
                        <option value="character">Character</option>
                        <option value="study">Study</option>
                        <option value="merit">Merit / Award</option>
                        <option value="experience">Staff Experience</option>
                        <option value="relieving">Staff Relieving</option>
                        <option value="custom">Custom</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Orientation</label>
                    <select name="layout" id="tpl_layout" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2">
                        <option value="Portrait">Portrait</option>
                        <option value="Landscape">Landscape</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Page Size</label>
                    <select name="page_size" id="tpl_page_size" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2">
                        <option value="A4">A4</option>
                        <option value="A5">A5</option>
                        <option value="Letter">Letter</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Border / Accent</label>
                    <div class="flex items-center space-x-1.5">
                        <select name="border_style" id="tpl_border_style" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2 py-2">
                            <option value="classic">Classic</option>
                            <option value="modern">Modern</option>
                            <option value="ornate">Ornate</option>
                            <option value="minimal">Minimal</option>
                            <option value="indian_tc">Indian School TC (Emerald DPS)</option>
                            <option value="indian_tc_classic">Indian School TC (Classic White)</option>
                        </select>
                        <input type="color" name="accent_color" id="tpl_accent_color" value="#1e3a8a" class="h-8 w-10 rounded border border-slate-200 cursor-pointer">
                    </div>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Header Text</label>
                <input type="text" name="header_text" id="tpl_header_text" value="{school_name}" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="font-bold text-slate-700">Certificate Body (HTML or Plain Text with Merge Tags) <span class="text-rose-500">*</span></label>
                    <button type="button" onclick="loadIndianTcPreset()" class="px-2.5 py-1 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold text-[10px] cursor-pointer">
                        Load Indian CBSE TC Layout
                    </button>
                </div>
                <div class="flex flex-wrap gap-1 mb-2 p-2 bg-slate-50 rounded-lg border border-slate-200">
                    @foreach(['student_name', 'father_name', 'mother_name', 'admission_no', 'class_section', 'dob', 'dob_words', 'dob_proof', 'nationality', 'social_category', 'admission_with_class', 'subjects_studied', 'academic_session', 'tc_number', 'book_no', 'leaving_date', 'leaving_reason', 'conduct', 'event_name', 'award_position', 'staff_name', 'employee_id', 'designation', 'issue_date'] as $chip)
                        <button type="button" onclick="insertTag('{{{ $chip }}}')" class="px-1.5 py-0.5 rounded bg-white hover:bg-blue-50 border border-slate-200 text-blue-700 font-mono text-[10px] cursor-pointer">{{ '{' . $chip . '}' }}</button>
                    @endforeach
                </div>
                <textarea name="body_content" id="tpl_body_content" rows="5" required placeholder="This is to certify that {student_name}, ward of {father_name}..." class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 font-mono text-[11px]"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Footer Note</label>
                    <input type="text" name="footer_text" id="tpl_footer_text" placeholder="Verified by school records" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Left Signatory Label</label>
                    <input type="text" name="signatory_left_label" id="tpl_signatory_left_label" value="Office Clerk" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Right Signatory Label</label>
                    <input type="text" name="signatory_right_label" id="tpl_signatory_right_label" value="Principal Signature" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Background Watermark (optional)</label>
                    <input type="file" name="background_image" accept=".png,.jpg,.jpeg,.webp" class="w-full text-[11px] text-slate-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Principal Signature Image</label>
                    <input type="file" name="signature_image" accept=".png,.jpg,.jpeg,.webp" class="w-full text-[11px] text-slate-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">School Seal / Stamp Image</label>
                    <input type="file" name="seal_image" accept=".png,.jpg,.jpeg,.webp" class="w-full text-[11px] text-slate-500">
                </div>
            </div>

            <label class="inline-flex items-center space-x-2 pt-1 cursor-pointer">
                <input type="checkbox" name="is_default" id="tpl_is_default" value="1" class="rounded border-slate-300">
                <span class="font-semibold text-slate-700">Set as default template for this target type</span>
            </label>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="closeModal('templateModal')" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 font-bold cursor-pointer">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 hover:brightness-110 text-white font-bold cursor-pointer" style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: #ffffff;">Save Template</button>
            </div>
        </form>
    </div>
</div>

<!-- Revoke Certificate Modal -->
<div id="revokeModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 hidden">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full text-xs">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-sm text-rose-700">Revoke Certificate <span id="revokeCertNo" class="font-mono"></span></h3>
            <button type="button" onclick="closeModal('revokeModal')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form id="revokeForm" method="POST" action="" class="p-5 space-y-3">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Reason for Revocation <span class="text-rose-500">*</span></label>
                <textarea name="reason" rows="3" required placeholder="e.g. Typographical error in DOB, re-issued under new serial..." class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2"></textarea>
            </div>
            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="closeModal('revokeModal')" class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-600 font-bold">Cancel</button>
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold cursor-pointer">Confirm Revoke</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateTemplateModal() {
    document.getElementById('templateModalTitle').innerHTML = '<i class="fa-solid fa-certificate text-amber-600"></i><span>New Certificate Template</span>';
    document.getElementById('templateForm').action = @json(route('certificates.templates.store'));
    document.getElementById('templateFormMethod').value = 'POST';
    document.getElementById('tpl_name').value = '';
    document.getElementById('tpl_certificate_type').value = '';
    document.getElementById('tpl_target_type').value = 'student';
    document.getElementById('tpl_category').value = 'bonafide';
    document.getElementById('tpl_layout').value = 'Portrait';
    document.getElementById('tpl_page_size').value = 'A4';
    document.getElementById('tpl_border_style').value = 'classic';
    document.getElementById('tpl_accent_color').value = '#1e3a8a';
    document.getElementById('tpl_header_text').value = '{school_name}';
    document.getElementById('tpl_body_content').value = '';
    document.getElementById('tpl_footer_text').value = '';
    document.getElementById('tpl_signatory_left_label').value = 'Office Clerk';
    document.getElementById('tpl_signatory_right_label').value = 'Principal Signature';
    document.getElementById('tpl_is_default').checked = false;
    openModal('templateModal');
}

function openEditTemplateModal(tpl) {
    document.getElementById('templateModalTitle').innerHTML = '<i class="fa-solid fa-pen text-blue-600"></i><span>Edit Certificate Template</span>';
    document.getElementById('templateForm').action = @json(url('/school/certificates/templates')) + '/' + tpl.id;
    document.getElementById('templateFormMethod').value = 'PUT';
    document.getElementById('tpl_name').value = tpl.name || '';
    document.getElementById('tpl_certificate_type').value = tpl.certificate_type || '';
    document.getElementById('tpl_target_type').value = tpl.target_type || 'student';
    document.getElementById('tpl_category').value = tpl.category || 'custom';
    document.getElementById('tpl_layout').value = tpl.layout || 'Portrait';
    document.getElementById('tpl_page_size').value = tpl.page_size || 'A4';
    document.getElementById('tpl_border_style').value = tpl.border_style || 'classic';
    document.getElementById('tpl_accent_color').value = tpl.accent_color || '#1e3a8a';
    document.getElementById('tpl_header_text').value = tpl.header_text || '';
    document.getElementById('tpl_body_content').value = tpl.body_content || '';
    document.getElementById('tpl_footer_text').value = tpl.footer_text || '';
    document.getElementById('tpl_signatory_left_label').value = tpl.signatory_left_label || '';
    document.getElementById('tpl_signatory_right_label').value = tpl.signatory_right_label || '';
    document.getElementById('tpl_is_default').checked = !!tpl.is_default;
    openModal('templateModal');
}

function insertTag(tag) {
    const area = document.getElementById('tpl_body_content');
    const start = area.selectionStart || area.value.length;
    const end = area.selectionEnd || area.value.length;
    area.value = area.value.slice(0, start) + tag + area.value.slice(end);
    area.focus();
    area.selectionStart = area.selectionEnd = start + tag.length;
}

function quickGenerateSingle(id) {
    document.querySelectorAll('.recipient-cb').forEach(cb => {
        cb.checked = (parseInt(cb.value, 10) === id);
    });
    document.getElementById('cert-generate-form').submit();
}

function openRevokeModal(id, certNo) {
    document.getElementById('revokeCertNo').textContent = certNo;
    document.getElementById('revokeForm').action = @json(url('/school/certificates/issued')) + '/' + id + '/revoke';
    openModal('revokeModal');
}

function loadIndianTcPreset() {
    document.getElementById('tpl_category').value = 'tc';
    document.getElementById('tpl_certificate_type').value = 'Transfer Certificate';
    document.getElementById('tpl_layout').value = 'Portrait';
    document.getElementById('tpl_page_size').value = 'A4';
    document.getElementById('tpl_border_style').value = 'indian_tc';
    document.getElementById('tpl_accent_color').value = '#14532d';
    document.getElementById('tpl_header_text').value = '{school_name}';
    document.getElementById('tpl_body_content').value = @json(\App\Support\CertificateRenderer::indianTcDefaultBody());
    document.getElementById('tpl_footer_text').value = 'Certified that the above particulars are in accordance with the School Admission & Withdrawal Register.';
    document.getElementById('tpl_signatory_left_label').value = 'Prepared by / Office Asstt.';
    document.getElementById('tpl_signatory_right_label').value = 'Principal Signature';
}
</script>
@endsection
