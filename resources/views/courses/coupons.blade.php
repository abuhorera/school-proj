@extends('layouts.app')

@section('title', 'Course Coupons & Discounts - Online Courses & LMS')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('courses._header', [
        'title' => 'Course Coupons & Promo Codes',
        'subtitle' => 'Configure percentage or flat discounts, usage caps, and expiry dates for paid courses.',
        'activeTab' => 'coupons'
    ])

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 8 Cols: Coupons Directory -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-ticket text-indigo-600 text-sm"></i>
                    <h2 class="text-sm font-black text-slate-800">Active &amp; Scheduled Codes</h2>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold">
                    {{ $coupons->count() }} configured
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3 w-12">#</th>
                            <th class="px-4 py-3">Code</th>
                            <th class="px-4 py-3">Discount</th>
                            <th class="px-4 py-3">Courses</th>
                            <th class="px-4 py-3">Valid Until</th>
                            <th class="px-4 py-3 text-center">Redemptions</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Delete</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        @forelse($coupons as $index => $cp)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-4 py-3.5 text-slate-400 font-mono text-[11px]">{{ $index + 1 }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 font-mono font-black text-xs tracking-wide">
                                        {{ $cp->code }}
                                    </span>
                                    @if($cp->note)
                                        <div class="text-[11px] text-slate-400 mt-1">{{ $cp->note }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 font-black text-emerald-600">
                                    {{ $cp->type === 'percent' ? rtrim(rtrim(number_format((float) $cp->value, 2), '0'), '.') . '%' : '₹' . number_format((float) $cp->value, 2) }}
                                </td>
                                <td class="px-4 py-3.5 text-[11px] text-slate-500">
                                    {{ !empty($cp->course_ids) ? count($cp->course_ids) . ' selected' : 'All paid courses' }}
                                </td>
                                <td class="px-4 py-3.5 text-[11px] text-slate-500">
                                    {{ $cp->ends_at ? $cp->ends_at->format('d M Y') : 'No expiry' }}
                                </td>
                                <td class="px-4 py-3.5 text-center font-bold">
                                    <span class="text-slate-900">{{ (int) $cp->times_used }}</span>
                                    <span class="text-slate-400">/ {{ $cp->max_uses ?: '∞' }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <form action="{{ route('courses.coupons.toggle', $cp->id) }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                                class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase border cursor-pointer transition {{ $cp->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                                            {{ $cp->is_active ? 'Active' : 'Disabled' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <form action="{{ route('courses.coupons.destroy', $cp->id) }}" method="POST" onsubmit="return confirm('Delete this coupon code?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Delete Coupon"
                                                class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 inline-flex items-center justify-center cursor-pointer transition">
                                            <i class="fa-solid fa-trash text-xs"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5 text-lg">
                                        <i class="fa-solid fa-tag"></i>
                                    </div>
                                    <div class="font-bold text-slate-700 text-sm">No discount coupons created yet</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right 4 Cols: New Coupon Form -->
        <div class="lg:col-span-4">
            <form action="{{ route('courses.coupons.store') }}" method="POST"
                  class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                @csrf
                <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-plus"></i>
                    </span>
                    <h2 class="text-sm font-black text-slate-800">Create Coupon</h2>
                </div>

                <div class="p-5 space-y-4 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Coupon Code <span class="text-rose-500">*</span></label>
                        <input type="text" name="code" required value="{{ old('code') }}" placeholder="e.g. SUMMER2026"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none uppercase font-mono font-bold">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Discount Type</label>
                            <select name="type" class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50">
                                <option value="percent" {{ old('type') == 'percent' ? 'selected' : '' }}>Percent (%)</option>
                                <option value="flat" {{ old('type') == 'flat' ? 'selected' : '' }}>Fixed (&#8377;)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Value <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="0" name="value" required value="{{ old('value') }}" placeholder="20"
                                   class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none font-bold">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Applicable Courses</label>
                        <select name="course_ids[]" multiple
                                class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 min-h-[84px]">
                            @foreach($courses as $c)
                                <option value="{{ $c->id }}">{{ $c->title }}</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Leave unselected to apply to all paid courses.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Starts At</label>
                            <input type="date" name="starts_at" value="{{ old('starts_at', date('Y-m-d')) }}"
                                   class="w-full text-xs py-2 px-2.5 rounded-xl border border-slate-200 bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Expires At</label>
                            <input type="date" name="ends_at" value="{{ old('ends_at') }}"
                                   class="w-full text-xs py-2 px-2.5 rounded-xl border border-slate-200 bg-slate-50">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Max Uses</label>
                            <input type="number" min="1" name="max_uses" value="{{ old('max_uses', 100) }}"
                                   class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Min Cart (&#8377;)</label>
                            <input type="number" min="0" name="min_amount" value="{{ old('min_amount', 0) }}"
                                   class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Internal Note</label>
                        <input type="text" name="note" value="{{ old('note') }}" placeholder="e.g. Early bird discount"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                            style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%); box-shadow: 0 4px 12px -2px rgba(79, 70, 229, 0.35);">
                        <i class="fa-solid fa-check mr-1.5"></i> Save Coupon Code
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
