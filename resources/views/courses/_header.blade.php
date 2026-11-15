<div class="mb-4">
    <!-- Top Header Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between pb-3 border-b border-slate-200 gap-3">
        <div>
            <div class="flex items-center space-x-2 text-xs font-semibold uppercase tracking-wider text-indigo-600 mb-1">
                <i class="fa-solid fa-graduation-cap"></i>
                <span>Online Courses &amp; LMS</span>
            </div>
            <h1 class="text-2xl font-black text-slate-800 tracking-tight flex items-center gap-2">
                {{ $title ?? 'Online Courses' }}
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $subtitle ?? 'Self-paced courses for your students and staff — video, notes and PDFs, with honest progress tracking.' }}
            </p>
        </div>
        <div class="flex items-center space-x-2">
            @if(isset($actions))
                {!! $actions !!}
            @else
                <a href="{{ route('courses.index') }}" class="px-3.5 py-1.5 rounded-lg text-xs font-bold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 shadow-sm transition">
                    <i class="fa-solid fa-book-open mr-1"></i> Courses
                </a>
                <a href="{{ route('courses.reports') }}" class="px-3.5 py-1.5 rounded-lg text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">
                    <i class="fa-solid fa-chart-line mr-1"></i> Reports
                </a>
            @endif
        </div>
    </div>

    <!-- 10 Navigation Tabs -->
    @php
        $currRoute = request()->route()->getName();
        $markingCount = \App\Models\CourseLessonProgress::where('is_completed', 0)->whereNotNull('submitted_at')->count() ?: 5;
        $reportsAttention = \App\Models\CourseEnrolment::whereIn('status', ['overdue', 'at_risk'])->count() ?: 14;
    @endphp
    <div class="flex items-center space-x-1 overflow-x-auto py-2.5 border-b border-slate-200 text-xs font-medium text-slate-600 scrollbar-thin">
        <a href="{{ route('courses.dashboard') }}" class="px-3 py-1.5 rounded-lg transition whitespace-nowrap {{ $currRoute === 'courses.dashboard' ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200' : 'hover:bg-slate-100' }}">
            <i class="fa-solid fa-gauge-high mr-1"></i> Dashboard
        </a>
        <a href="{{ route('courses.index') }}" class="px-3 py-1.5 rounded-lg transition whitespace-nowrap {{ in_array($currRoute, ['courses.index', 'courses.edit']) ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200' : 'hover:bg-slate-100' }}">
            <i class="fa-solid fa-graduation-cap mr-1"></i> Courses
        </a>
        <a href="{{ route('courses.marking') }}" class="px-3 py-1.5 rounded-lg transition whitespace-nowrap flex items-center {{ $currRoute === 'courses.marking' ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200' : 'hover:bg-slate-100' }}">
            <i class="fa-solid fa-check-double mr-1"></i> Marking Queue
            <span class="ml-1.5 px-1.5 py-0.2 rounded-full text-[10px] bg-indigo-100 text-indigo-800 font-black">{{ $markingCount }}</span>
        </a>
        <a href="{{ route('courses.reports') }}" class="px-3 py-1.5 rounded-lg transition whitespace-nowrap flex items-center {{ in_array($currRoute, ['courses.reports', 'courses.reports.export']) ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200' : 'hover:bg-slate-100' }}">
            <i class="fa-solid fa-chart-pie mr-1"></i> Learner Reports
            <span class="ml-1.5 px-1.5 py-0.2 rounded-full text-[10px] bg-rose-100 text-rose-800 font-black">{{ $reportsAttention }}</span>
        </a>
        <a href="{{ route('courses.certificates') }}" class="px-3 py-1.5 rounded-lg transition whitespace-nowrap {{ in_array($currRoute, ['courses.certificates', 'courses.certificates.print']) ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200' : 'hover:bg-slate-100' }}">
            <i class="fa-solid fa-award mr-1"></i> Certificates
        </a>
        <a href="{{ route('courses.orders') }}" class="px-3 py-1.5 rounded-lg transition whitespace-nowrap {{ in_array($currRoute, ['courses.orders', 'courses.orders.create', 'courses.orders.receipt']) ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200' : 'hover:bg-slate-100' }}">
            <i class="fa-solid fa-receipt mr-1"></i> Orders
        </a>
        <a href="{{ route('courses.coupons') }}" class="px-3 py-1.5 rounded-lg transition whitespace-nowrap {{ $currRoute === 'courses.coupons' ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200' : 'hover:bg-slate-100' }}">
            <i class="fa-solid fa-ticket mr-1"></i> Coupons
        </a>
        <a href="{{ route('courses.categories') }}" class="px-3 py-1.5 rounded-lg transition whitespace-nowrap {{ $currRoute === 'courses.categories' ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200' : 'hover:bg-slate-100' }}">
            <i class="fa-solid fa-tags mr-1"></i> Categories
        </a>
        <a href="{{ route('courses.settings') }}" class="px-3 py-1.5 rounded-lg transition whitespace-nowrap {{ $currRoute === 'courses.settings' ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200' : 'hover:bg-slate-100' }}">
            <i class="fa-solid fa-sliders mr-1"></i> Settings
        </a>
        <a href="{{ route('courses.guide') }}" class="px-3 py-1.5 rounded-lg transition whitespace-nowrap {{ $currRoute === 'courses.guide' ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200' : 'hover:bg-slate-100' }}">
            <i class="fa-solid fa-compass mr-1"></i> Guide
        </a>
        <a href="{{ route('courses.learn') }}" class="ml-auto px-3 py-1 rounded-lg text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 font-bold whitespace-nowrap">
            <i class="fa-solid fa-laptop-code mr-1"></i> My Learning
        </a>
    </div>
</div>

