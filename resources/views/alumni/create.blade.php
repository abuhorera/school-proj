@extends('layouts.app')
@section('flash_handled', '1')

@section('title', 'Add Alumnus — Alumni')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('alumni._nav')

    @if($errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
        <div class="font-bold flex items-center space-x-1.5 mb-1">
            <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
            <span>Please review the highlighted fields:</span>
        </div>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Hero Banner -->
    <x-glass-banner
        theme="indigo"
        eyebrow="Alumni Register"
        title="Add a Former Pupil"
        subtitle="Record batch history, contact details, higher education & career milestones, profile photo, and communication consent."
    >
        <x-slot:iconSvg>
            <svg class="w-8 h-8" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <linearGradient id="alumniAddGrad" x1="4" y1="6" x2="32" y2="30" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#4f46e5"/>
                        <stop offset="100%" stop-color="#2563eb"/>
                    </linearGradient>
                </defs>
                <path d="M18 6L4 13L18 20L32 13L18 6Z" fill="url(#alumniAddGrad)" fill-opacity="0.16" stroke="url(#alumniAddGrad)" stroke-width="2" stroke-linejoin="round"/>
                <path d="M9 15.5V23.5C9 26.2614 13.0294 28.5 18 28.5C22.9706 28.5 27 26.2614 27 23.5V15.5" stroke="#4f46e5" stroke-width="2" stroke-linecap="round"/>
                <path d="M31 14V22" stroke="#2563eb" stroke-width="2" stroke-linecap="round"/>
                <circle cx="31" cy="24" r="1.5" fill="#d97706"/>
            </svg>
        </x-slot:iconSvg>

        <x-slot:actions>
            <a href="{{ route('alumni.index') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs border border-indigo-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-address-book text-[11px] text-indigo-600"></i>
                <span>Directory</span>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <form action="{{ route('alumni.store') }}" autocomplete="off" enctype="multipart/form-data" method="POST">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left 8 Columns -->
            <div class="lg:col-span-8 space-y-6">
                <!-- Pupil Details -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-id-card"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-800">Pupil &amp; Batch Details</h2>
                            <p class="text-[11px] text-slate-500">Identity, admission record, and graduating batch information</p>
                        </div>
                    </div>

                    <div class="p-6 space-y-4 text-xs">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                            <div class="md:col-span-8 space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Full name <span class="text-rose-500">*</span></label>
                                <input id="al-full-name" name="full_name" type="text" maxlength="255" required value="{{ old('full_name') }}"
                                       oninput="updateInitialAvatar()"
                                       placeholder="e.g. Aarav Sharma"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition font-semibold text-slate-800">
                            </div>

                            <div class="md:col-span-4 space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Gender</label>
                                <select name="gender"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-700">
                                    <option value="">&mdash;</option>
                                    <option value="Male" {{ old('gender') == 'Male' ? 'selected' : '' }}>Male</option>
                                    <option value="Female" {{ old('gender') == 'Female' ? 'selected' : '' }}>Female</option>
                                    <option value="Other" {{ old('gender') == 'Other' ? 'selected' : '' }}>Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Admission no.</label>
                                <input name="admission_no" type="text" maxlength="60" value="{{ old('admission_no') }}"
                                       placeholder="e.g. ADM-2019-042"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition font-mono text-slate-800">
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Batch year <span class="text-slate-400 font-normal normal-case">(left)</span></label>
                                <input name="batch_year" type="number" min="1900" max="2035" value="{{ old('batch_year', date('Y')) }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition font-bold text-slate-800">
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Session label</label>
                                <input name="batch_label" type="text" maxlength="60" value="{{ old('batch_label') }}"
                                       placeholder="e.g. 2026-2027"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Last Class</label>
                                <input name="last_class_name" type="text" maxlength="100" value="{{ old('last_class_name') }}" placeholder="e.g. Class X"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Last Section</label>
                                <input name="last_section_name" type="text" maxlength="100" value="{{ old('last_section_name') }}" placeholder="e.g. A"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Date of birth</label>
                                <input name="date_of_birth" type="date" value="{{ old('date_of_birth') }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Details -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-sky-100 text-sky-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-address-book"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-800">Contact &amp; Location</h2>
                            <p class="text-[11px] text-slate-500">Reachability details for reunion invites and alumni directory</p>
                        </div>
                    </div>

                    <div class="p-6 space-y-4 text-xs">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Phone</label>
                                <input name="phone" type="text" inputmode="tel" maxlength="30" value="{{ old('phone') }}"
                                       placeholder="+91 98XXXXXXXX"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Email</label>
                                <input name="email" type="email" maxlength="255" value="{{ old('email') }}"
                                       placeholder="alumnus@example.com"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">City</label>
                                <input name="city" type="text" maxlength="100" value="{{ old('city') }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">State</label>
                                <input name="state" type="text" maxlength="100" value="{{ old('state') }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Country</label>
                                <input name="country" type="text" maxlength="100" value="{{ old('country', 'India') }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Address</label>
                            <textarea name="address" rows="2" maxlength="1000"
                                      class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">{{ old('address') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Life After School -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-briefcase"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-800">Life After School</h2>
                            <p class="text-[11px] text-slate-500">Career, university background, and social links</p>
                        </div>
                    </div>

                    <div class="p-6 space-y-4 text-xs">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Occupation</label>
                                <input name="occupation" type="text" maxlength="150" value="{{ old('occupation') }}"
                                       placeholder="e.g. Software engineer, Doctor, Student"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Organisation</label>
                                <input name="organisation" type="text" maxlength="150" value="{{ old('organisation') }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Designation</label>
                                <input name="designation" type="text" maxlength="150" value="{{ old('designation') }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Industry</label>
                                <input name="industry" type="text" maxlength="100" value="{{ old('industry') }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Higher education</label>
                            <textarea name="higher_education" rows="2" maxlength="2000" placeholder="e.g. B.Tech, IIT Delhi (2019–2023)"
                                      class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">{{ old('higher_education') }}</textarea>
                        </div>

                        <div class="pt-2 border-t border-slate-100 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">LinkedIn</label>
                                <div class="relative">
                                    <i class="fa-brands fa-linkedin text-sky-600 absolute left-3.5 top-1/2 -translate-y-1/2 text-xs"></i>
                                    <input name="social_links[linkedin]" type="url" maxlength="255" value="{{ old('social_links.linkedin') }}" placeholder="https://linkedin.com/in/…"
                                           class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Facebook</label>
                                <div class="relative">
                                    <i class="fa-brands fa-facebook text-blue-600 absolute left-3.5 top-1/2 -translate-y-1/2 text-xs"></i>
                                    <input name="social_links[facebook]" type="url" maxlength="255" value="{{ old('social_links.facebook') }}" placeholder="https://facebook.com/…"
                                           class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Instagram</label>
                                <div class="relative">
                                    <i class="fa-brands fa-instagram text-pink-600 absolute left-3.5 top-1/2 -translate-y-1/2 text-xs"></i>
                                    <input name="social_links[instagram]" type="url" maxlength="255" value="{{ old('social_links.instagram') }}" placeholder="https://instagram.com/…"
                                           class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">X / Twitter</label>
                                <div class="relative">
                                    <i class="fa-brands fa-x-twitter text-slate-700 absolute left-3.5 top-1/2 -translate-y-1/2 text-xs"></i>
                                    <input name="social_links[twitter]" type="url" maxlength="255" value="{{ old('social_links.twitter') }}" placeholder="https://x.com/…"
                                           class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                                </div>
                            </div>

                            <div class="md:col-span-2 space-y-1.5">
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Website</label>
                                <div class="relative">
                                    <i class="fa-solid fa-globe text-indigo-500 absolute left-3.5 top-1/2 -translate-y-1/2 text-xs"></i>
                                    <input name="social_links[website]" type="url" maxlength="255" value="{{ old('social_links.website') }}" placeholder="https://"
                                           class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-800">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right 4 Columns -->
            <div class="lg:col-span-4 space-y-6">
                <!-- Photo Card -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2">
                        <i class="fa-solid fa-camera text-indigo-600 text-xs"></i>
                        <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider">Photo</h3>
                    </div>

                    <div class="p-6 text-center space-y-3 text-xs">
                        <div class="mx-auto w-28 h-28 rounded-full bg-amber-50 border-2 border-amber-200 flex items-center justify-center overflow-hidden shadow-xs">
                            <span id="al-ph-txt" class="text-3xl font-black text-amber-600 select-none">?</span>
                            <img id="al-ph-img" alt="Alumnus Photo Preview" class="w-full h-full object-cover hidden">
                        </div>

                        <div>
                            <label for="al-ph-input"
                                   class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold shadow-2xs transition cursor-pointer">
                                <i class="fa-solid fa-upload text-[11px] text-indigo-600"></i>
                                <span>Upload photo</span>
                            </label>
                            <input accept="image/jpeg,image/png,image/webp" class="hidden" id="al-ph-input" name="photo" type="file" onchange="previewPhoto(this)"/>
                        </div>

                        <div class="text-[11px] font-semibold text-indigo-600 truncate" id="al-ph-name"></div>
                        <div class="text-[11px] text-slate-400">JPG, PNG or WebP, up to 2 MB.</div>
                    </div>
                </div>

                <!-- Consent Card -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2">
                        <i class="fa-solid fa-shield-halved text-emerald-600 text-xs"></i>
                        <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider">Consent</h3>
                    </div>

                    <div class="p-5 space-y-3 text-xs">
                        <p class="text-[11px] text-slate-500 leading-relaxed">Record only what the alumnus has agreed to. Each change is stamped with the date.</p>

                        <label for="consent_contact" class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50/70 hover:bg-indigo-50/40 border border-slate-200/70 cursor-pointer transition">
                            <input checked id="consent_contact" name="consent_contact" type="checkbox" value="1" class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                            <span class="font-semibold text-slate-700">May be contacted by the school</span>
                        </label>

                        <label for="consent_directory" class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50/70 hover:bg-indigo-50/40 border border-slate-200/70 cursor-pointer transition">
                            <input id="consent_directory" name="consent_directory" type="checkbox" value="1" class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                            <span class="font-semibold text-slate-700">May be listed in the alumni directory</span>
                        </label>

                        <label for="consent_showcase" class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50/70 hover:bg-indigo-50/40 border border-slate-200/70 cursor-pointer transition">
                            <input id="consent_showcase" name="consent_showcase" type="checkbox" value="1" class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                            <span class="font-semibold text-slate-700">May be featured as an achiever</span>
                        </label>
                    </div>
                </div>

                <!-- Staff Notes Card -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2">
                        <i class="fa-solid fa-note-sticky text-amber-500 text-xs"></i>
                        <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider">Notes</h3>
                    </div>
                    <div class="p-5 text-xs">
                        <textarea name="notes" maxlength="2000" placeholder="Visible to staff only" rows="4"
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-700">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center gap-2.5 text-xs">
                    <button type="submit"
                            class="flex-1 py-3 px-5 rounded-xl font-bold text-white transition flex items-center justify-center space-x-1.5 hover:brightness-110 cursor-pointer"
                            style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 6px 16px -4px rgba(234, 88, 12, 0.4);">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Add to register</span>
                    </button>
                    <a href="{{ route('alumni.index') }}"
                       class="py-3 px-4 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold transition">
                        Cancel
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function updateInitialAvatar() {
    var nameInput = document.getElementById('al-full-name');
    var txt = document.getElementById('al-ph-txt');
    if (!nameInput || !txt) return;
    var val = nameInput.value.trim();
    if (!val) {
        txt.innerText = '?';
        return;
    }
    var parts = val.split(/\s+/);
    var initials = parts.slice(0, 2).map(function(p) { return p.charAt(0).toUpperCase(); }).join('');
    txt.innerText = initials || '?';
}

function previewPhoto(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('al-ph-txt').classList.add('hidden');
            var img = document.getElementById('al-ph-img');
            img.src = e.target.result;
            img.classList.remove('hidden');
            document.getElementById('al-ph-name').textContent = input.files[0].name;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endsection
