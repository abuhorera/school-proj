@extends('layouts.app')

@section('title', 'Add New Notice')

@section('content')
<div class="space-y-6">

    <!-- Top Breadcrumb & Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="space-y-1">
            <div class="flex items-center space-x-2 text-xs font-medium text-slate-500">
                <a href="{{ route('dashboard') }}" class="hover:text-blue-600 transition"><i class="fa-solid fa-house"></i></a>
                <span>/</span>
                <span class="text-slate-700 font-semibold">Communicate</span>
                <span>/</span>
                <a href="{{ route('school.notices') }}" class="hover:text-blue-600 transition">Notice Board</a>
                <span>/</span>
                <span class="text-blue-600 font-semibold">Add Notice</span>
            </div>
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center text-lg shadow-sm shrink-0" style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: #ffffff;">
                    <i class="fa-solid fa-bullhorn" style="color: #ffffff;"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight">Add New Notice</h1>
                    <p class="text-xs text-slate-500">Draft and publish campus announcements with optional attachments and mobile pop-up alerts.</p>
                </div>
            </div>
        </div>
        <div class="flex items-center">
            <a href="{{ route('school.notices') }}" class="inline-flex items-center space-x-1.5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs px-3.5 py-2.5 rounded-lg shadow-sm transition">
                <i class="fa-solid fa-arrow-left text-slate-500"></i>
                <span>Back to Notice Board</span>
            </a>
        </div>
    </div>

    <!-- Main 2-Column Workspace Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left Column: Notice Composer Form -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-200/80 flex items-center justify-between gap-3">
                <div class="flex items-center space-x-2.5">
                    <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-plus"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Notice Details &amp; Scheduling</h2>
                        <p class="text-[11px] text-slate-500">Fields marked with <span class="text-rose-500 font-bold">*</span> are required to publish.</p>
                    </div>
                </div>
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-100">Campus Board</span>
            </div>

            <form action="{{ route('school.notices.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="p-6 space-y-5">
                    <!-- Title -->
                    <div>
                        <label for="noticeTitleInput" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                            Notice Title <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="noticeTitleInput"
                            name="title"
                            required
                            value="{{ old('title') }}"
                            oninput="updateNoticePreview()"
                            placeholder="e.g., Annual Day rehearsal schedule &amp; reporting timings"
                            class="w-full px-3.5 py-2.5 text-xs bg-slate-50/60 focus:bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 focus:outline-none transition"
                        >
                        @error('title') <p class="text-rose-600 text-[11px] font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Audience, Publish Date & Priority (Even 3-Column Row) -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="recipientTypeSelect" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                                Send To <span class="text-rose-500">*</span>
                            </label>
                            <select
                                name="recipient_type"
                                id="recipientTypeSelect"
                                required
                                onchange="toggleNoticeClass(this.value); updateNoticePreview();"
                                class="w-full px-3.5 py-2.5 text-xs bg-slate-50/60 focus:bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 focus:outline-none transition"
                            >
                                <option value="all" {{ old('recipient_type', 'all') === 'all' ? 'selected' : '' }}>All (Entire School)</option>
                                <option value="staff" {{ old('recipient_type') === 'staff' ? 'selected' : '' }}>All Staff Only</option>
                                <option value="parents" {{ old('recipient_type') === 'parents' ? 'selected' : '' }}>All Parents Only</option>
                                <option value="class" {{ old('recipient_type') === 'class' ? 'selected' : '' }}>A Specific Class</option>
                            </select>
                            @error('recipient_type') <p class="text-rose-600 text-[11px] font-medium mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="publishDateInput" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                                Publish Date <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="date"
                                id="publishDateInput"
                                name="published_at"
                                required
                                value="{{ old('published_at', date('Y-m-d')) }}"
                                onchange="updateNoticePreview()"
                                class="w-full px-3.5 py-2.5 text-xs bg-slate-50/60 focus:bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 focus:outline-none transition"
                            >
                            @error('published_at') <p class="text-rose-600 text-[11px] font-medium mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="prioritySelect" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                                Priority Level
                            </label>
                            <select
                                id="prioritySelect"
                                name="priority"
                                onchange="updateNoticePreview()"
                                class="w-full px-3.5 py-2.5 text-xs bg-slate-50/60 focus:bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 focus:outline-none transition"
                            >
                                <option value="normal" {{ old('priority', 'normal') === 'normal' ? 'selected' : '' }}>Normal</option>
                                <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>High Priority</option>
                                <option value="urgent" {{ old('priority') === 'urgent' ? 'selected' : '' }}>Urgent Alert</option>
                            </select>
                        </div>
                    </div>

                    <!-- Conditional Class Selector (No Blank Grid Hole When Hidden) -->
                    <div id="noticeClassWrap" class="{{ old('recipient_type') === 'class' ? '' : 'hidden' }} p-4 rounded-xl bg-amber-50/70 border border-amber-200/80">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex items-center space-x-2.5">
                                <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center text-xs shrink-0">
                                    <i class="fa-solid fa-graduation-cap"></i>
                                </span>
                                <div>
                                    <label for="noticeClassSelect" class="block text-xs font-bold text-slate-800">
                                        Target Class <span class="text-rose-500">*</span>
                                    </label>
                                    <p class="text-[11px] text-slate-600">Restrict visibility of this notice to students and parents of one class.</p>
                                </div>
                            </div>
                            <div class="w-full sm:w-64">
                                <select
                                    id="noticeClassSelect"
                                    name="class_id"
                                    onchange="updateNoticePreview()"
                                    class="w-full px-3.5 py-2 text-xs bg-white border border-amber-300 rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 focus:outline-none"
                                >
                                    <option value="">-- Select Class --</option>
                                    @foreach($classes as $c)
                                        <option value="{{ $c->id }}" {{ (string) old('class_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Notice Content -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="noticeContentInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Notice Content / Description <span class="text-rose-500">*</span>
                            </label>
                            <span id="noticeCharCount" class="text-[11px] text-slate-400 font-medium">0 characters</span>
                        </div>
                        <textarea
                            id="noticeContentInput"
                            name="content"
                            rows="7"
                            required
                            oninput="updateNoticePreview()"
                            placeholder="Type the complete text of the notice here..."
                            class="w-full p-3.5 text-xs bg-slate-50/60 focus:bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 focus:outline-none leading-relaxed transition"
                        >{{ old('content') }}</textarea>
                        @error('content') <p class="text-rose-600 text-[11px] font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Optional Attachment -->
                    <div class="p-4 bg-slate-50/80 border border-dashed border-slate-300 rounded-xl space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label for="noticeAttachmentInput" class="text-xs font-bold text-slate-700 flex items-center space-x-2">
                                <i class="fa-solid fa-paperclip text-blue-600"></i>
                                <span>Document Attachment</span>
                            </label>
                            <span class="text-[11px] text-slate-500">PDF, Images, Word doc • Max 10MB</span>
                        </div>
                        <input
                            type="file"
                            id="noticeAttachmentInput"
                            name="attachment"
                            class="w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer"
                        >
                        @error('attachment') <p class="text-rose-600 text-[11px] font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- App Popup Alert Box -->
                    <div class="p-4 bg-indigo-50/50 border border-indigo-200/80 rounded-xl space-y-3">
                        <label for="is_popup" class="flex items-start space-x-3 cursor-pointer">
                            <input
                                type="checkbox"
                                id="is_popup"
                                name="is_popup"
                                value="1"
                                {{ old('is_popup') ? 'checked' : '' }}
                                onchange="togglePopupExpiry(this.checked); updateNoticePreview();"
                                class="mt-0.5 rounded text-blue-600 focus:ring-blue-500 h-4 w-4"
                            >
                            <span class="space-y-0.5">
                                <span class="block text-xs font-bold text-slate-800">
                                    <i class="fa-solid fa-mobile-screen text-indigo-600 mr-1"></i> App Popup Alert
                                </span>
                                <span class="block text-[11px] text-slate-600">
                                    Show this announcement immediately as a highlight banner when users open the portal or parent app.
                                </span>
                            </span>
                        </label>
                        <div id="popupExpiryWrap" class="{{ old('is_popup') ? '' : 'hidden' }} pl-7 pt-2 border-t border-indigo-200/60">
                            <label for="popupExpiresInput" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                Popup Expires On (Optional auto-dismiss date)
                            </label>
                            <input
                                type="date"
                                id="popupExpiresInput"
                                name="popup_expires_at"
                                value="{{ old('popup_expires_at') }}"
                                class="w-full sm:max-w-xs px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 focus:outline-none"
                            >
                        </div>
                    </div>
                </div>

                <!-- Form Actions Footer -->
                <div class="px-6 py-4 bg-slate-50/70 border-t border-slate-200/80 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
                    <span class="text-[11px] text-slate-500 flex items-center space-x-1.5">
                        <i class="fa-solid fa-circle-info text-blue-500"></i>
                        <span>Notice goes live on the Campus Notice Board immediately after publishing.</span>
                    </span>
                    <div class="flex items-center justify-end space-x-2.5">
                        <a href="{{ route('school.notices') }}" class="px-4 py-2.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 rounded-lg transition">
                            Cancel
                        </a>
                        <button
                            type="submit"
                            class="px-5 py-2.5 text-xs font-semibold bg-blue-600 hover:brightness-110 text-white rounded-lg shadow-sm transition cursor-pointer inline-flex items-center space-x-1.5"
                            style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.4);"
                        >
                            <i class="fa-solid fa-paper-plane" style="color: #ffffff;"></i>
                            <span>Publish Notice</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Right Column: Live Preview & Quick Guidelines -->
        <div class="lg:col-span-4 space-y-5 lg:sticky lg:top-6">

            <!-- Live Preview Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-200/80 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="w-6 h-6 rounded-md bg-blue-100 text-blue-600 flex items-center justify-center text-[11px]">
                            <i class="fa-solid fa-eye"></i>
                        </span>
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Live Card Preview</h3>
                    </div>
                    <span id="previewPriorityBadge" class="bg-slate-100 text-slate-600 font-bold px-2 py-0.5 rounded text-[10px]">Normal</span>
                </div>
                <div class="p-5 space-y-3 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                        <span id="previewAudienceBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold">
                            All (Entire School)
                        </span>
                        <span id="previewDateLabel" class="font-medium text-slate-500">
                            <i class="fa-solid fa-calendar-days mr-1 text-slate-400"></i>{{ old('published_at', date('Y-m-d')) }}
                        </span>
                    </div>

                    <div id="previewTitleText" class="text-sm font-bold text-slate-900 leading-snug">
                        {{ old('title') ?: 'Your notice title will appear here...' }}
                    </div>

                    <p id="previewContentText" class="text-xs text-slate-600 leading-relaxed whitespace-pre-line">
                        {{ old('content') ?: 'Start typing the notice message to preview how parents, teachers, and students will read it on the board.' }}
                    </p>

                    <div id="previewPopupTag" class="{{ old('is_popup') ? '' : 'hidden' }} pt-2 border-t border-slate-100">
                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-indigo-100 text-indigo-700 font-bold text-[10px]">
                            <i class="fa-solid fa-mobile-screen mr-1"></i> App Popup Alert Enabled
                        </span>
                    </div>
                </div>
            </div>

            <!-- Publishing Tips Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                <div class="flex items-center space-x-2 text-xs font-bold text-slate-800 uppercase tracking-wider">
                    <i class="fa-solid fa-flag text-blue-600"></i>
                    <span>Publishing Guidelines</span>
                </div>
                <ul class="space-y-2.5 text-[11px] text-slate-600 leading-relaxed">
                    <li class="flex items-start space-x-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 mt-1.5 shrink-0"></span>
                        <span><strong>Target Audience:</strong> Choose <em>All</em> for school-wide circulars, or filter specifically to Staff, Parents, or one Class.</span>
                    </li>
                    <li class="flex items-start space-x-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mt-1.5 shrink-0"></span>
                        <span><strong>Priority Tags:</strong> Reserve <em>Urgent Alert</em> for weather closures, exam reschedules, or time-critical advisories.</span>
                    </li>
                    <li class="flex items-start space-x-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 mt-1.5 shrink-0"></span>
                        <span><strong>Popup Expiry:</strong> Set an expiry date on App Popups so outdated reminders dismiss automatically.</span>
                    </li>
                </ul>
            </div>

        </div>
    </div>
</div>

<script>
function toggleNoticeClass(val) {
    const wrap = document.getElementById('noticeClassWrap');
    const select = document.getElementById('noticeClassSelect');
    if (val === 'class') {
        wrap.classList.remove('hidden');
        if (select) select.required = true;
    } else {
        wrap.classList.add('hidden');
        if (select) select.required = false;
    }
}

function togglePopupExpiry(checked) {
    const wrap = document.getElementById('popupExpiryWrap');
    if (checked) {
        wrap.classList.remove('hidden');
    } else {
        wrap.classList.add('hidden');
    }
}

function updateNoticePreview() {
    const titleEl = document.getElementById('noticeTitleInput');
    const contentEl = document.getElementById('noticeContentInput');
    const recipientEl = document.getElementById('recipientTypeSelect');
    const classEl = document.getElementById('noticeClassSelect');
    const dateEl = document.getElementById('publishDateInput');
    const priorityEl = document.getElementById('prioritySelect');
    const popupEl = document.getElementById('is_popup');

    const titleOut = document.getElementById('previewTitleText');
    const contentOut = document.getElementById('previewContentText');
    const countOut = document.getElementById('noticeCharCount');
    const audOut = document.getElementById('previewAudienceBadge');
    const dateOut = document.getElementById('previewDateLabel');
    const prioOut = document.getElementById('previewPriorityBadge');
    const popupOut = document.getElementById('previewPopupTag');

    if (titleOut && titleEl) {
        titleOut.textContent = titleEl.value.trim() || 'Your notice title will appear here...';
    }
    if (contentOut && contentEl) {
        const val = contentEl.value.trim();
        contentOut.textContent = val || 'Start typing the notice message to preview how parents, teachers, and students will read it on the board.';
        if (countOut) countOut.textContent = contentEl.value.length + ' characters';
    }
    if (audOut && recipientEl) {
        const labels = {
            all: 'All (Entire School)',
            staff: 'All Staff Only',
            parents: 'All Parents Only',
            class: classEl && classEl.value ? 'Class: ' + classEl.options[classEl.selectedIndex].text : 'Specific Class'
        };
        audOut.textContent = labels[recipientEl.value] || 'All (Entire School)';
    }
    if (dateOut && dateEl) {
        dateOut.innerHTML = '<i class="fa-solid fa-calendar-days mr-1 text-slate-400"></i>' + (dateEl.value || 'Today');
    }
    if (prioOut && priorityEl) {
        const map = {
            normal: ['Normal', 'bg-slate-100 text-slate-600 font-bold px-2 py-0.5 rounded text-[10px]'],
            high: ['High Priority', 'bg-amber-100 text-amber-700 font-bold px-2 py-0.5 rounded text-[10px]'],
            urgent: ['Urgent Alert', 'bg-rose-100 text-rose-700 font-bold px-2 py-0.5 rounded text-[10px]']
        };
        const cfg = map[priorityEl.value] || map.normal;
        prioOut.textContent = cfg[0];
        prioOut.className = cfg[1];
    }
    if (popupOut && popupEl) {
        popupOut.classList.toggle('hidden', !popupEl.checked);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const rec = document.getElementById('recipientTypeSelect');
    if (rec) toggleNoticeClass(rec.value);
    updateNoticePreview();
});
</script>
@endsection
