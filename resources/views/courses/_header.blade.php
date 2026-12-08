<div class="space-y-3">
    <!-- Top Header Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between pb-3.5 border-b border-slate-200 gap-3">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-indigo-600 mb-1">
                <span class="w-6 h-6 rounded-lg bg-indigo-50 border border-indigo-100 inline-flex items-center justify-center">
                    <i class="fa-solid fa-graduation-cap text-[11px]"></i>
                </span>
                <span>Online Courses &amp; LMS</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">
                {{ $title ?? 'Online Courses' }}
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $subtitle ?? 'Self-paced courses for students and staff — video, notes, quizzes, and honest progress tracking.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(isset($actions))
                {!! $actions !!}
            @else
                <a href="{{ route('courses.index') }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-book-open text-slate-500"></i>
                    <span>All Courses</span>
                </a>
                <a href="{{ route('courses.reports') }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold text-white transition inline-flex items-center gap-1.5 hover:brightness-110"
                   style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%); box-shadow: 0 4px 12px -2px rgba(79, 70, 229, 0.3);">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>Reports</span>
                </a>
            @endif
        </div>
    </div>

    <!-- 11 Navigation Tabs -->
    @php
        $currRoute = request()->route()?->getName() ?? ($activeTab ?? '');
        $markingCount = \App\Models\CourseLessonProgress::where('is_completed', 0)->whereNotNull('submitted_at')->count();
        $reportsAttention = \App\Models\CourseEnrolment::whereIn('status', ['overdue', 'at_risk'])->count();
    @endphp
    <nav aria-label="Online Courses Navigation" class="flex items-center gap-1 overflow-x-auto pb-2.5 border-b border-slate-200 text-xs font-semibold text-slate-600">
        <a href="{{ route('courses.dashboard') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ $currRoute === 'courses.dashboard' ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-gauge-high text-[11px]"></i> Dashboard
        </a>
        <a href="{{ route('courses.index') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ in_array($currRoute, ['courses.index', 'courses.edit']) ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-graduation-cap text-[11px]"></i> Courses
        </a>
        <a href="{{ route('courses.marking') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ $currRoute === 'courses.marking' ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-check-double text-[11px]"></i> Marking Queue
            @if($markingCount > 0)
                <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-amber-100 text-amber-800 font-black leading-none">{{ $markingCount }}</span>
            @endif
        </a>
        <a href="{{ route('courses.reports') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ in_array($currRoute, ['courses.reports', 'courses.reports.export']) ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-chart-pie text-[11px]"></i> Learner Reports
            @if($reportsAttention > 0)
                <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-rose-100 text-rose-700 font-black leading-none">{{ $reportsAttention }}</span>
            @endif
        </a>
        <a href="{{ route('courses.certificates') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ in_array($currRoute, ['courses.certificates', 'courses.certificates.print']) ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-award text-[11px]"></i> Certificates
        </a>
        <a href="{{ route('courses.orders') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ in_array($currRoute, ['courses.orders', 'courses.orders.create', 'courses.orders.receipt']) ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-receipt text-[11px]"></i> Orders
        </a>
        <a href="{{ route('courses.coupons') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ $currRoute === 'courses.coupons' ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-ticket text-[11px]"></i> Coupons
        </a>
        <a href="{{ route('courses.categories') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ $currRoute === 'courses.categories' ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-tags text-[11px]"></i> Categories
        </a>
        <a href="{{ route('courses.settings') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ $currRoute === 'courses.settings' ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-sliders text-[11px]"></i> Settings
        </a>
        <a href="{{ route('courses.guide') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ $currRoute === 'courses.guide' ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-compass text-[11px]"></i> Guide
        </a>
        <a href="{{ route('courses.learn') }}"
           class="ml-auto px-3 py-1.5 rounded-xl text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 font-bold whitespace-nowrap inline-flex items-center gap-1.5 transition">
            <i class="fa-solid fa-laptop-code text-[11px]"></i> My Learning
        </a>
    </nav>
</div>
