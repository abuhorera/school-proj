{{--
    One editor field. Params: $field (schema), $name (input name), $value.
    Repeaters render their rows with this same partial.
--}}
@php
    $type = $field['type'];
    $w = [
        'half' => 'md:col-span-6', 'third' => 'md:col-span-4', 'two-thirds' => 'md:col-span-8',
        'quarter' => 'md:col-span-6 lg:col-span-3', 'eighth' => 'md:col-span-3 lg:col-span-2',
    ][$field['width'] ?? ''] ?? 'md:col-span-12';
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-sky-500 focus:ring-2 focus:ring-sky-100 outline-none transition';
    $lbl = 'block text-[11px] font-semibold text-slate-600 mb-1';
@endphp

@if ($type === 'divider')
    <div class="col-span-12 pt-3 mt-1 border-t border-dashed border-slate-200">
        <h4 class="text-xs font-bold uppercase tracking-wider text-sky-700">{{ $field['label'] }}</h4>
    </div>
@elseif ($type === 'repeater')
    @php $rows = is_array($value) ? array_values($value) : []; @endphp
    <div class="col-span-12" data-repeater data-name="{{ $name }}" data-max="{{ $field['max_items'] ?? 0 }}">
        <div class="flex items-center justify-between mb-2">
            <label class="{{ $lbl }} !mb-0">{{ $field['label'] }} <span class="text-slate-400 font-normal" data-count>({{ count($rows) }})</span></label>
            <div class="flex gap-2">
                <button type="button" data-collapse-all class="text-[11px] text-slate-500 hover:text-slate-800"><i class="fa-solid fa-compress"></i> Collapse all</button>
            </div>
        </div>
        @if (!empty($field['help']))<p class="text-[11px] text-slate-500 -mt-1 mb-2">{{ $field['help'] }}</p>@endif
        <div data-rows class="{{ ($field['layout'] ?? '') === 'grid' ? 'grid grid-cols-1 lg:grid-cols-2 gap-3' : 'space-y-2' }}">
            @foreach ($rows as $r => $row)
                @include('website.partials.repeater-row', ['field' => $field, 'name' => $name, 'r' => $r, 'row' => $row, 'collapsed' => count($rows) > 3])
            @endforeach
        </div>
        <template data-template>
            @include('website.partials.repeater-row', ['field' => $field, 'name' => $name, 'r' => '__I__', 'row' => [], 'collapsed' => false])
        </template>
        <button type="button" data-add class="mt-2 w-full border-2 border-dashed border-slate-300 hover:border-sky-400 hover:bg-sky-50 text-slate-500 hover:text-sky-700 rounded-lg py-2 text-xs font-semibold transition">
            <i class="fa-solid fa-plus"></i> {{ $field['add_label'] ?? 'Add item' }}
        </button>
    </div>
@else
    <div class="col-span-12 {{ $w }}">
        @if ($type !== 'toggle')
            <label class="{{ $lbl }}">{{ $field['label'] }}
                @if ($type === 'title')<span class="font-normal text-slate-400" title="Wrap words in curly braces to show them in the gold highlight colour">— {braces} = highlight</span>@endif
            </label>
        @endif

        @switch($type)
            @case('textarea')
                <textarea name="{{ $name }}" rows="{{ $field['rows'] ?? 3 }}" class="{{ $in }}" @isset($field['max']) maxlength="{{ $field['max'] }}" @endisset>{{ is_array($value) ? '' : $value }}</textarea>
                @break
            @case('lines')
                <textarea name="{{ $name }}" rows="{{ $field['rows'] ?? 4 }}" class="{{ $in }} font-mono text-[13px]" placeholder="One item per line">{{ is_array($value) ? implode("\n", $value) : $value }}</textarea>
                @break
            @case('toggle')
                <input type="hidden" name="{{ $name }}" value="0">
                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none py-2">
                    <input type="checkbox" name="{{ $name }}" value="1" class="sr-only peer" @checked($value)>
                    <span class="relative w-9 h-5 bg-slate-300 rounded-full peer-checked:bg-emerald-500 transition after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:bg-white after:rounded-full after:transition peer-checked:after:translate-x-4"></span>
                    <span class="text-xs font-semibold text-slate-700">{{ $field['label'] }}</span>
                </label>
                @break
            @case('number')
                <input type="number" name="{{ $name }}" value="{{ $value }}" class="{{ $in }}" @isset($field['min']) min="{{ $field['min'] }}" @endisset @isset($field['max']) max="{{ $field['max'] }}" @endisset>
                @break
            @case('date')
                <input type="date" name="{{ $name }}" value="{{ $value }}" class="{{ $in }}">
                @break
            @case('select')
                @if (!empty($field['allow_custom']))
                    <input name="{{ $name }}" value="{{ $value }}" list="opts-{{ md5(json_encode($field['options'])) }}" class="{{ $in }}">
                    <datalist id="opts-{{ md5(json_encode($field['options'])) }}">@foreach ($field['options'] as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</datalist>
                @else
                    <select name="{{ $name }}" class="{{ $in }}">
                        @foreach ($field['options'] as $k => $l)<option value="{{ $k }}" @selected((string) $value === (string) $k)>{{ $l }}</option>@endforeach
                    </select>
                @endif
                @break
            @case('icon')
                <div class="flex gap-2 items-center">
                    <span class="w-9 h-9 shrink-0 rounded-lg bg-sky-50 text-sky-700 grid place-items-center" data-icon-preview><i class="fa-solid {{ $value }}"></i></span>
                    <input name="{{ $name }}" value="{{ $value }}" list="fa-icons" class="{{ $in }} font-mono text-[13px]" placeholder="fa-star" data-icon-input>
                </div>
                @break
            @case('url')
                <input name="{{ $name }}" value="{{ $value }}" class="{{ $in }}" placeholder="/site/admissions#apply or https://…">
                @break
            @case('image')
            @case('file')
                @php $isImg = $type === 'image'; @endphp
                <div class="flex gap-3 items-start" data-media>
                    @if ($isImg)
                        <div class="w-20 h-16 shrink-0 rounded-lg border border-slate-200 bg-slate-50 overflow-hidden grid place-items-center text-slate-300" data-preview>
                            @if ($value)<img src="{{ $site->img($value) }}" class="w-full h-full object-cover" alt="">@else<i class="fa-regular fa-image text-xl"></i>@endif
                        </div>
                    @else
                        <div class="w-12 h-14 shrink-0 rounded-lg grid place-items-center {{ $value ? 'bg-rose-50 text-rose-500' : 'bg-slate-50 text-slate-300' }}" data-preview><i class="fa-solid fa-file-pdf text-xl"></i></div>
                    @endif
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <div class="flex gap-1.5">
                            <input name="{{ $name }}[value]" value="{{ $value }}" class="{{ $in }} text-xs" placeholder="{{ $isImg ? 'Image URL, or upload below' : 'PDF link, or upload below' }}" data-media-value>
                            @if ($value)<a href="{{ $site->img($value) }}" target="_blank" class="shrink-0 px-2 grid place-items-center rounded-lg border border-slate-200 text-slate-500 hover:text-sky-700" title="Open"><i class="fa-solid fa-up-right-from-square text-xs"></i></a>@endif
                            <button type="button" class="shrink-0 px-2 rounded-lg border border-slate-200 text-slate-400 hover:text-rose-600" title="Remove" data-media-clear><i class="fa-solid fa-xmark text-xs"></i></button>
                        </div>
                        <input type="file" name="{{ $name }}[upload]" accept="{{ $isImg ? 'image/png,image/jpeg,image/webp,image/gif,image/x-icon' : 'application/pdf' }}" class="block w-full text-[11px] text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-[11px] file:font-semibold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100" data-media-file>
                        <p class="text-[10px] text-slate-400">{{ $isImg ? 'JPG, PNG, WEBP or GIF · max 5 MB' : 'PDF · max 10 MB' }}</p>
                    </div>
                </div>
                @break
            @default
                <input name="{{ $name }}" value="{{ is_array($value) ? '' : $value }}" class="{{ $in }}" @isset($field['max']) maxlength="{{ $field['max'] }}" @endisset>
        @endswitch

        @if (!empty($field['help']) && $type !== 'repeater')<p class="text-[11px] text-slate-500 mt-1">{{ $field['help'] }}</p>@endif
    </div>
@endif
