{{-- One repeater item. Params: $field, $name, $r (row index or __I__), $row, $collapsed --}}
@php
    $labelKey = $field['item_label'] ?? null;
    $thumbKey = collect($field['fields'])->firstWhere('type', 'image')['key'] ?? null;
    $preview = $labelKey ? trim(str_replace(['{', '}'], '', (string) ($row[$labelKey] ?? ''))) : '';
@endphp
<div class="rounded-xl border border-slate-200 bg-slate-50/60 {{ $collapsed ? 'is-collapsed' : '' }}" data-row>
    <div class="flex items-center gap-2 px-3 py-2 cursor-pointer select-none" data-row-toggle>
        <i class="fa-solid fa-grip-vertical text-slate-300 text-xs"></i>
        @if ($thumbKey && !empty($row[$thumbKey]))
            <img src="{{ $site->img($row[$thumbKey]) }}" class="w-8 h-8 rounded object-cover" alt="">
        @endif
        <span class="text-[11px] font-bold text-slate-400" data-row-num></span>
        <span class="text-xs font-semibold text-slate-700 truncate flex-1" data-row-label data-key="{{ $labelKey }}">{{ $preview ?: 'New item' }}</span>
        <div class="flex items-center gap-0.5 shrink-0" data-row-actions>
            <button type="button" data-up class="w-7 h-7 rounded-md text-slate-400 hover:text-slate-700 hover:bg-white" title="Move up"><i class="fa-solid fa-arrow-up text-[10px]"></i></button>
            <button type="button" data-down class="w-7 h-7 rounded-md text-slate-400 hover:text-slate-700 hover:bg-white" title="Move down"><i class="fa-solid fa-arrow-down text-[10px]"></i></button>
            <button type="button" data-dup class="w-7 h-7 rounded-md text-slate-400 hover:text-sky-700 hover:bg-white" title="Duplicate"><i class="fa-regular fa-copy text-[10px]"></i></button>
            <button type="button" data-remove class="w-7 h-7 rounded-md text-slate-400 hover:text-rose-600 hover:bg-white" title="Remove"><i class="fa-solid fa-trash text-[10px]"></i></button>
            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 ml-1 transition" data-chevron></i>
        </div>
    </div>
    <div class="grid grid-cols-12 gap-3 px-3 pb-3 pt-1 border-t border-slate-200 bg-white rounded-b-xl" data-row-body>
        @foreach ($field['fields'] as $sub)
            @include('website.partials.field', ['field' => $sub, 'name' => $name . '[' . $r . '][' . $sub['key'] . ']', 'value' => $row[$sub['key']] ?? ($sub['type'] === 'toggle' ? true : null)])
        @endforeach
    </div>
</div>
