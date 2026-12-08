@extends('layouts.app')

@section('title', 'Create Classwork & Logbook Entry')

@section('content')
<div class="space-y-6">

    <!-- Top Breadcrumb & Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="space-y-1">
            <div class="flex items-center space-x-2 text-xs font-medium text-slate-500">
                <a href="{{ route('dashboard') }}" class="hover:text-blue-600 transition"><i class="fa-solid fa-house"></i></a>
                <span>/</span>
                <a href="{{ route('study-center.index') }}" class="text-slate-700 hover:text-blue-600 font-medium">Study Center</a>
                <span>/</span>
                <a href="{{ route('study-center.classwork') }}" class="text-slate-700 hover:text-blue-600 font-medium">Classwork &amp; Logbook</a>
                <span>/</span>
                <span class="text-blue-600 font-semibold">Create Entry</span>
            </div>
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-lg shadow-sm shrink-0" style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%); color: #ffffff;">
                    <i class="fa-solid fa-book-open" style="color: #ffffff;"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight">Create Classwork &amp; Logbook Entry</h1>
                    <p class="text-xs text-slate-600">Record topics taught, classroom activities, and textbook exercises.</p>
                </div>
            </div>
        </div>
        <div>
            <a href="{{ route('study-center.classwork') }}" class="inline-flex items-center space-x-1.5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs px-3.5 py-2.5 rounded-lg shadow-sm transition">
                <i class="fa-solid fa-arrow-left text-slate-500"></i>
                <span>Back to Logbook</span>
            </a>
        </div>
    </div>

    <!-- Main Card & Form -->
    <div class="max-w-4xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
        <form method="POST" action="{{ route('study-center.classwork.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Entry Type -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Entry Type <span class="text-rose-500">*</span></label>
                    <select name="type" required class="w-full text-xs rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none py-2.5 px-3 bg-slate-50/70 focus:bg-white text-slate-800">
                        <option value="Classwork">Classwork (Standard Lecture &amp; Exercises)</option>
                        <option value="Activity">Activity (Hands-on, Project, Field Work)</option>
                        <option value="Revision">Revision (Exam Prep &amp; Q&amp;A)</option>
                        <option value="Practical">Practical (Laboratory Experiment)</option>
                        <option value="Unit Test">Unit Test (Classroom Assessment)</option>
                    </select>
                </div>

                <!-- Date -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Date <span class="text-rose-500">*</span></label>
                    <input type="date" name="date" required value="{{ date('Y-m-d') }}" class="w-full text-xs rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none py-2.5 px-3 bg-slate-50/70 focus:bg-white text-slate-800">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <!-- Class -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Class <span class="text-rose-500">*</span></label>
                    <select name="school_class_id" required class="w-full text-xs rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none py-2.5 px-3 bg-slate-50/70 focus:bg-white text-slate-800">
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Section -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Section</label>
                    <select name="section_id" class="w-full text-xs rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none py-2.5 px-3 bg-slate-50/70 focus:bg-white text-slate-800">
                        <option value="">-- All Sections / Default A --</option>
                        <option value="1">Section A</option>
                        <option value="2">Section B</option>
                        <option value="3">Section C</option>
                    </select>
                </div>

                <!-- Subject -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Subject <span class="text-rose-500">*</span></label>
                    <select name="subject_id" required class="w-full text-xs rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none py-2.5 px-3 bg-slate-50/70 focus:bg-white text-slate-800">
                        @foreach($subjects as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Teacher -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Teacher</label>
                    <select name="staff_id" class="w-full text-xs rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none py-2.5 px-3 bg-slate-50/70 focus:bg-white text-slate-800">
                        @foreach($staffMembers as $st)
                            <option value="{{ $st->id }}">{{ $st->first_name }} {{ $st->last_name }} ({{ $st->designation->name ?? 'Faculty' }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Attachment -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Attachment (Optional)</label>
                    <input type="file" name="file" class="w-full text-xs border border-slate-300 rounded-xl py-2 px-3 bg-slate-50/70 file:mr-3 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>
            </div>

            <!-- Topic / Title -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Topic / Title <span class="text-rose-500">*</span></label>
                <input type="text" name="topic" required placeholder="e.g., Chapter 3: Laws of Motion - Numerical Problem Solving" class="w-full text-xs rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none py-2.5 px-3 bg-slate-50/70 focus:bg-white text-slate-800">
            </div>

            <!-- Content / Notes -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Content / Notes</label>
                <textarea name="content" rows="4" placeholder="Detail the concepts explained in class, textbook exercise questions assigned, blackboard notes, or student questions raised..." class="w-full text-xs rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none py-2.5 px-3 bg-slate-50/70 focus:bg-white text-slate-800"></textarea>
            </div>

            <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-200/80">
                <a href="{{ route('study-center.classwork') }}" class="px-5 py-2.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 rounded-xl transition">
                    Cancel
                </a>
                <button type="submit" class="inline-flex items-center space-x-2 bg-blue-600 hover:brightness-110 text-white font-semibold text-xs px-6 py-2.5 rounded-xl shadow-sm transition cursor-pointer" style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: #ffffff;">
                    <i class="fa-solid fa-check" style="color: #ffffff;"></i>
                    <span>Save Log Entry</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

