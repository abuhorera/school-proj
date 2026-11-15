{{--
    Notice for fee screens that are only partly built (FEES_UPGRADE_PLAN U0).
    Usage: @include('fees.partials.planned_notice', ['step' => 'U3', 'works' => '…', 'planned' => '…'])
--}}
<div class="mb-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900" role="note">
    <i class="fa-solid fa-person-digging mt-0.5 text-amber-600"></i>
    <div>
        <div class="font-semibold">This screen is not fully built yet.</div>
        <div class="mt-0.5">
            <span class="font-medium">Works today:</span> {{ $works }}
            <span class="mx-1 text-amber-400">•</span>
            <span class="font-medium">Planned ({{ $step }}):</span> {{ $planned }}
        </div>
    </div>
</div>
