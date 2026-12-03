{{--
    The sticky live preview, rendered from the same payload the printed sheet uses.

    Both tabs previously drew their own mock-up here: the staff one was entirely
    literal ("Faculty Member", "Senior Teacher • Mathematics", "STF-001", "B+",
    "9876543210") and the student one read the first listed student through its own
    fallbacks, including a photo path under storage/ that this project does not use.
--}}
<div class="p-3 flex-1 flex flex-col items-center justify-between text-center space-y-1">
    @if($card)
        <div class="w-14 h-14 rounded-full bg-slate-100 border-2 border-white shadow-sm overflow-hidden flex items-center justify-center text-slate-400 text-xl font-bold">
            @if($card['photo'])
                <img src="{{ $card['photo'] }}" alt="{{ $card['name'] ?? '' }}" class="w-full h-full object-cover">
            @else
                <span>{{ $card['initial'] }}</span>
            @endif
        </div>
        <div>
            <div class="text-[11px] font-bold text-slate-900 leading-tight">{{ $card['name'] ?? 'No name on record' }}</div>
            @if($card['subtitle'])
                <div class="text-[8px] font-semibold" style="color: {{ $accent }};">{{ $card['subtitle'] }}</div>
            @endif
        </div>
        <div class="w-full text-[7.5px] text-left border-t border-slate-100 pt-1 space-y-0.5 text-slate-500 font-medium">
            @forelse($card['rows'] as $row)
                <div class="flex justify-between gap-1">
                    <span>{{ $row['label'] }}:</span>
                    <span class="text-right font-bold {{ $row['accent'] ? 'text-rose-600' : 'text-slate-800' }} {{ $row['mono'] ? 'font-mono' : '' }}">{{ $row['value'] }}</span>
                </div>
            @empty
                <div class="italic text-slate-400">This design prints no detail rows for this record.</div>
            @endforelse
        </div>
    @else
        <div class="flex-1 flex flex-col items-center justify-center text-slate-400 space-y-1">
            <i class="fa-regular fa-id-card text-2xl"></i>
            <div class="text-[9px] font-semibold">Nobody to preview yet</div>
        </div>
    @endif
</div>
<div class="px-2 py-1 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-[7px] text-slate-400 font-mono">
    <span>{{ $card['barcode']['text'] ?? '' }}</span>
    @if($card && $card['showSignature'])
        <span class="font-serif italic text-[6px] not-italic">Authorized Signatory</span>
    @endif
</div>
