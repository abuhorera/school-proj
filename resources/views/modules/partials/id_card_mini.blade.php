{{--
    The sticky live preview, rendered from the same payload the printed sheet uses.
--}}
@php
    $readableAccent = \App\Support\IdCard::readableOnWhite($accent ?? '#1e40af');
@endphp
<div class="p-3 flex-1 flex flex-col items-center justify-between text-center space-y-1.5 min-h-0">
    @if($card)
        <div class="w-12 h-12 rounded-full bg-slate-100 border border-slate-300 shadow-xs overflow-hidden flex items-center justify-center text-slate-700 text-base font-bold shrink-0">
            @if($card['photo'])
                <img src="{{ $card['photo'] }}" alt="{{ $card['name'] ?? '' }}" class="w-full h-full object-cover">
            @else
                <span>{{ $card['initial'] }}</span>
            @endif
        </div>
        <div class="w-full px-1">
            <div class="text-[11px] font-bold text-slate-900 leading-tight truncate">{{ $card['name'] ?? 'No name on record' }}</div>
            @if($card['subtitle'])
                <div class="text-[9px] font-bold mt-0.5 truncate" style="color: {{ $readableAccent }};">{{ $card['subtitle'] }}</div>
            @endif
        </div>
        <div class="w-full text-[8px] text-left border-t border-slate-200/80 pt-1.5 space-y-0.5 text-slate-600 font-medium">
            @forelse($card['rows'] as $row)
                <div class="flex justify-between gap-1.5">
                    <span class="text-slate-600 shrink-0">{{ $row['label'] }}:</span>
                    <span class="text-right font-bold truncate {{ $row['accent'] ? 'text-rose-700' : 'text-slate-900' }} {{ $row['mono'] ? 'font-mono' : '' }}">{{ $row['value'] }}</span>
                </div>
            @empty
                <div class="italic text-slate-500 text-center">This design prints no detail rows for this record.</div>
            @endforelse
        </div>
    @else
        <div class="flex-1 flex flex-col items-center justify-center text-slate-500 space-y-1">
            <i class="fa-regular fa-id-card text-2xl text-slate-400"></i>
            <div class="text-[10px] font-semibold">Nobody to preview yet</div>
        </div>
    @endif
</div>
<div class="px-2.5 py-1.5 bg-slate-100/90 border-t border-slate-200 flex items-center justify-between text-[7.5px] text-slate-600 font-mono shrink-0">
    <span class="font-bold">{{ $card['barcode']['text'] ?? '' }}</span>
    @if($card && $card['showSignature'])
        <span class="font-serif italic text-[7px] text-slate-700">Authorized Signatory</span>
    @endif
</div>
