@props(['title', 'subtitle' => '', 'routeName', 'user', 'students', 'selectedStudent'])

<x-glass-banner
    theme="purple"
    :eyebrow="$user->isParent() ? 'Parent / Guardian Portal' : 'Student Portal'"
    :title="$title"
    :subtitle="$subtitle"
    icon="fa-solid fa-graduation-cap"
>
    <x-slot:actions>
        @if($students->count() > 1)
            <form method="GET" action="{{ route($routeName) }}" class="flex items-center space-x-2 text-xs">
                <label for="portal-student-select" class="font-semibold text-purple-700">Child:</label>
                <select id="portal-student-select" name="student_id" onchange="this.form.submit()" class="px-3 py-1.5 bg-white border border-purple-200 text-slate-800 rounded-full font-semibold text-xs">
                    @foreach($students as $st)
                        <option value="{{ $st->id }}" {{ $selectedStudent && $selectedStudent->id === $st->id ? 'selected' : '' }}>
                            {{ $st->full_name }} ({{ $st->admission_number }})
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
        <a href="{{ route('dashboard', $selectedStudent ? ['student_id' => $selectedStudent->id] : []) }}" class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full text-xs font-bold hover:brightness-110 transition whitespace-nowrap" style="background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(124, 58, 237, 0.45);">
            <i class="fa-solid fa-arrow-left text-[10px]"></i>
            <span>Dashboard</span>
        </a>
    </x-slot:actions>
</x-glass-banner>
