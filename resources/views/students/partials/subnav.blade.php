<div class="bg-white border-b border-slate-200 px-6 py-2.5 mb-6 -mx-6 -mt-6 sticky top-0 z-10 flex flex-wrap items-center justify-between gap-3 shadow-xs">
    <div class="flex items-center space-x-1 overflow-x-auto custom-scroll text-xs">
        <a href="{{ route('students.dashboard') }}" class="px-3 py-1.5 rounded-lg font-semibold transition flex items-center space-x-1.5 {{ request()->routeIs('students.dashboard') ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <i class="fa-solid fa-gauge-high text-xs {{ request()->routeIs('students.dashboard') ? 'text-white' : 'text-blue-600' }}"></i>
            <span>Dashboard</span>
        </a>
        <a href="{{ route('students.create') }}" class="px-3 py-1.5 rounded-lg font-semibold transition flex items-center space-x-1.5 {{ request()->routeIs('students.create') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <i class="fa-solid fa-user-plus text-xs {{ request()->routeIs('students.create') ? 'text-white' : 'text-blue-600' }}"></i>
            <span>Admit Student</span>
        </a>
        <a href="{{ route('students.index') }}" class="px-3 py-1.5 rounded-lg font-semibold transition flex items-center space-x-1.5 {{ request()->routeIs('students.index') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <i class="fa-solid fa-users text-xs {{ request()->routeIs('students.index') ? 'text-white' : 'text-blue-600' }}"></i>
            <span>Student List</span>
        </a>
        <a href="{{ route('students.face-search') }}" class="px-3 py-1.5 rounded-lg font-semibold transition flex items-center space-x-1.5 {{ request()->routeIs('students.face-search') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <i class="fa-solid fa-camera text-xs {{ request()->routeIs('students.face-search') ? 'text-white' : 'text-indigo-600' }}"></i>
            <span>Photo Search</span>
        </a>
        <a href="{{ route('students.parents') }}" class="px-3 py-1.5 rounded-lg font-semibold transition flex items-center space-x-1.5 {{ request()->routeIs('students.parents') ? 'bg-purple-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <i class="fa-solid fa-people-roof text-xs {{ request()->routeIs('students.parents') ? 'text-white' : 'text-purple-600' }}"></i>
            <span>Parents</span>
        </a>
        <a href="{{ route('students.attendance') }}" class="px-3 py-1.5 rounded-lg font-semibold transition flex items-center space-x-1.5 {{ request()->routeIs('students.attendance') ? 'bg-amber-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <i class="fa-solid fa-clipboard-user text-xs {{ request()->routeIs('students.attendance') ? 'text-white' : 'text-amber-600' }}"></i>
            <span>Attendance</span>
        </a>
        <a href="{{ route('students.behavior') }}" class="px-3 py-1.5 rounded-lg font-semibold transition flex items-center space-x-1.5 {{ request()->routeIs('students.behavior') ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <i class="fa-solid fa-award text-xs {{ request()->routeIs('students.behavior') ? 'text-white' : 'text-emerald-600' }}"></i>
            <span>Behavior</span>
        </a>
        <a href="{{ route('students.houses') }}" class="px-3 py-1.5 rounded-lg font-semibold transition flex items-center space-x-1.5 {{ request()->routeIs('students.houses') ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <i class="fa-solid fa-shield-halved text-xs {{ request()->routeIs('students.houses') ? 'text-white' : 'text-rose-600' }}"></i>
            <span>Houses</span>
        </a>
        <a href="{{ route('students.categories') }}" class="px-3 py-1.5 rounded-lg font-semibold transition flex items-center space-x-1.5 {{ request()->routeIs('students.categories') ? 'bg-cyan-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <i class="fa-solid fa-layer-group text-xs {{ request()->routeIs('students.categories') ? 'text-white' : 'text-cyan-600' }}"></i>
            <span>Categories</span>
        </a>
        <a href="{{ route('students.exits') }}" class="px-3 py-1.5 rounded-lg font-semibold transition flex items-center space-x-1.5 {{ request()->routeIs('students.exits') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <i class="fa-solid fa-file-invoice text-xs {{ request()->routeIs('students.exits') ? 'text-white' : 'text-amber-600' }}"></i>
            <span>TC & Exit</span>
        </a>
        <a href="{{ route('students.health') }}" class="px-3 py-1.5 rounded-lg font-semibold transition flex items-center space-x-1.5 {{ request()->routeIs('students.health') ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <i class="fa-solid fa-heart-pulse text-xs {{ request()->routeIs('students.health') ? 'text-white' : 'text-teal-600' }}"></i>
            <span>Health</span>
        </a>
        <a href="{{ route('students.recycle-bin') }}" class="px-3 py-1.5 rounded-lg font-semibold transition flex items-center space-x-1.5 {{ request()->routeIs('students.recycle-bin') ? 'bg-red-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <i class="fa-solid fa-trash-can text-xs {{ request()->routeIs('students.recycle-bin') ? 'text-white' : 'text-red-600' }}"></i>
            <span>Recycle Bin</span>
        </a>
    </div>

    <!-- Quick Admission Action Button -->
    <div>
        <a href="{{ route('students.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg font-bold text-xs flex items-center space-x-1.5 shadow-xs transition">
            <i class="fa-solid fa-user-plus text-[10px] text-white"></i>
            <span class="text-white font-bold">New Admission</span>
        </a>
    </div>
</div>

