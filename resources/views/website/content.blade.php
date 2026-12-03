@extends('layouts.app')

@section('title', 'Website · ' . $page['label'])

@php
    $canEdit = Gate::allows('website.manage');
    $pageUrl = route($page['route']);
    $icons = ['fa-star','fa-heart','fa-book','fa-book-open','fa-book-open-reader','fa-graduation-cap','fa-user-graduate','fa-chalkboard','fa-chalkboard-user','fa-school','fa-school-flag','fa-building','fa-building-columns','fa-children','fa-child','fa-users','fa-people-group','fa-user-tie','fa-hands','fa-hand-holding-heart','fa-hands-holding-child','fa-shield-heart','fa-shield-halved','fa-lock','fa-computer','fa-laptop-code','fa-display','fa-microscope','fa-flask','fa-atom','fa-calculator','fa-palette','fa-music','fa-masks-theater','fa-futbol','fa-basketball','fa-person-running','fa-medal','fa-trophy','fa-award','fa-certificate','fa-bus','fa-faucet-drip','fa-utensils','fa-leaf','fa-seedling','fa-tree','fa-earth-asia','fa-lightbulb','fa-puzzle-piece','fa-shapes','fa-chart-line','fa-clipboard-check','fa-clipboard-list','fa-file-pen','fa-file-lines','fa-comments','fa-circle-check','fa-calendar-check','fa-clock','fa-phone','fa-envelope','fa-location-dot','fa-camera','fa-video','fa-cake-candles','fa-fire','fa-scale-balanced','fa-eye','fa-bullseye','fa-users-viewfinder','fa-wifi','fa-first-aid','fa-heart-pulse','fa-language','fa-pen-nib','fa-globe'];
@endphp

@section('content')
<div class="space-y-5" id="site-editor">
    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <a href="{{ route('website.index') }}" class="text-xs font-semibold text-sky-600 uppercase tracking-wider hover:underline"><i class="fa-solid fa-arrow-left"></i> School Website</a>
            <h1 class="text-2xl font-bold text-slate-800 mt-1 flex items-center gap-2"><i class="fa-solid {{ $page['icon'] }} text-sky-500 text-xl"></i> {{ $page['label'] }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ $page['desc'] }} {{ count($page['sections']) }} sections — edit any section and press <b>Save</b>; the website updates immediately.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ $pageUrl }}" target="_blank" class="bg-white border border-slate-300 hover:border-sky-400 text-slate-700 font-semibold text-xs px-3.5 py-2 rounded-lg transition flex items-center gap-2"><i class="fa-solid fa-arrow-up-right-from-square"></i> View page</a>
        </div>
    </div>

    {{-- Page switcher --}}
    <div class="flex gap-1.5 overflow-x-auto pb-1 -mt-1">
        @foreach ($pages as $key => $p)
            <a href="{{ route('website.content', $key) }}" class="shrink-0 px-3 py-1.5 rounded-full text-xs font-semibold transition {{ $key === $pageKey ? 'bg-sky-600 text-white shadow' : 'bg-white border border-slate-200 text-slate-600 hover:border-sky-300' }}"><i class="fa-solid {{ $p['icon'] }} mr-1 opacity-70"></i>{{ $p['label'] }}</a>
        @endforeach
    </div>

    @unless ($canEdit)
        <div class="bg-amber-50 border border-amber-200 text-amber-800 text-xs rounded-lg px-4 py-3"><i class="fa-solid fa-lock"></i> You can view the website content, but only school admins can change it.</div>
    @endunless

    <div class="grid grid-cols-1 xl:grid-cols-[230px_1fr] gap-5 items-start">
        {{-- Section list --}}
        <aside class="xl:sticky xl:top-4 bg-white border border-slate-200 rounded-xl p-2 hidden xl:block">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-2 py-1.5">Sections on this page</div>
            @foreach ($page['sections'] as $key => $section)
                @php $vis = empty($section['visibility']) || \App\Support\SiteContent::get('visibility.' . $section['visibility'], true); @endphp
                <a href="#sec-{{ $key }}" data-jump="{{ $key }}" class="flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs text-slate-600 hover:bg-sky-50 hover:text-sky-700 transition">
                    <i class="fa-solid {{ $section['icon'] ?? 'fa-square' }} w-4 text-center text-slate-400"></i>
                    <span class="flex-1 truncate">{{ $section['label'] }}</span>
                    @unless ($vis)<span class="text-[9px] font-bold bg-slate-100 text-slate-500 px-1.5 rounded">HIDDEN</span>@endunless
                    <span class="hidden w-2 h-2 rounded-full bg-amber-400" data-dirty-dot="{{ $key }}" title="Unsaved changes"></span>
                </a>
            @endforeach
        </aside>

        {{-- Sections --}}
        <div class="space-y-3">
            @foreach ($page['sections'] as $key => $section)
                @php
                    $vis = empty($section['visibility']) || \App\Support\SiteContent::get('visibility.' . $section['visibility'], true);
                    $anchor = $section['anchor'] ?? $key;
                @endphp
                <form id="sec-{{ $key }}" method="POST" action="{{ route('website.content.save', [$pageKey, $key]) }}" enctype="multipart/form-data"
                      class="bg-white border border-slate-200 rounded-xl shadow-sm scroll-mt-4 is-collapsed" data-section="{{ $key }}">
                    @csrf
                    <div class="flex items-center gap-3 px-4 py-3 cursor-pointer select-none" data-section-toggle>
                        <span class="w-9 h-9 rounded-lg bg-sky-50 text-sky-600 grid place-items-center shrink-0"><i class="fa-solid {{ $section['icon'] ?? 'fa-square' }}"></i></span>
                        <div class="flex-1 min-w-0">
                            <h3 class="font-bold text-slate-800 text-sm truncate">{{ $section['label'] }}</h3>
                            <p class="text-[11px] text-slate-400 truncate">{{ count(array_filter($section['fields'], fn ($f) => $f['type'] !== 'divider')) }} fields
                                @if (!$vis) · <span class="text-rose-500 font-semibold">hidden on website</span>@endif
                                <span class="hidden text-amber-600 font-semibold" data-dirty-label> · unsaved changes</span></p>
                        </div>
                        @if (!empty($section['visibility']))
                            <label class="inline-flex items-center gap-2 cursor-pointer" data-stop title="Show or hide this section on the website">
                                <span class="text-[11px] font-semibold text-slate-500 hidden sm:inline">Show</span>
                                <input type="checkbox" name="visible" value="1" class="sr-only peer" @checked($vis) @disabled(!$canEdit)>
                                <span class="relative w-9 h-5 bg-slate-300 rounded-full peer-checked:bg-emerald-500 transition after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:bg-white after:rounded-full after:transition peer-checked:after:translate-x-4"></span>
                            </label>
                        @endif
                        <i class="fa-solid fa-chevron-down text-slate-400 text-xs transition" data-chevron></i>
                    </div>

                    <div class="border-t border-slate-100 px-4 py-4" data-section-body>
                        @if (!empty($section['help']))
                            <div class="mb-3 text-[11px] bg-sky-50 text-sky-800 border border-sky-100 rounded-lg px-3 py-2"><i class="fa-solid fa-circle-info"></i> {{ $section['help'] }}</div>
                        @endif
                        <fieldset class="grid grid-cols-12 gap-3" @disabled(!$canEdit)>
                            @foreach ($section['fields'] as $i => $field)
                                @include('website.partials.field', ['field' => $field, 'name' => 'f[' . $i . ']', 'value' => $values[$key][$i] ?? null])
                            @endforeach
                        </fieldset>

                        <div class="flex flex-wrap items-center justify-between gap-2 mt-4 pt-3 border-t border-slate-100">
                            <a href="{{ $pageUrl }}{{ $anchor ? '#' . $anchor : '' }}" target="_blank" class="text-xs text-slate-500 hover:text-sky-700"><i class="fa-solid fa-eye"></i> See this section on the website</a>
                            @if ($canEdit)
                                <div class="flex items-center gap-2">
                                    <button type="submit" formaction="{{ route('website.content.reset', [$pageKey, $key]) }}" formnovalidate
                                            onclick="return confirm('Restore “{{ addslashes($section['label']) }}” to its original default content? Your edits to this section will be lost.')"
                                            class="text-xs font-semibold text-slate-500 hover:text-rose-600 px-3 py-2"><i class="fa-solid fa-rotate-left"></i> Restore defaults</button>
                                    <button type="submit" class="bg-sky-600 hover:bg-sky-700 text-white font-semibold text-xs px-5 py-2 rounded-lg shadow-sm transition flex items-center gap-2"><i class="fa-solid fa-floppy-disk"></i> Save section</button>
                                </div>
                            @endif
                        </div>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
</div>

<datalist id="fa-icons">@foreach ($icons as $ic)<option value="{{ $ic }}">@endforeach</datalist>
@endsection

@push('styles')
<style>
    #site-editor .is-collapsed > [data-section-body], #site-editor [data-row].is-collapsed > [data-row-body] { display: none; }
    #site-editor form:not(.is-collapsed) > [data-section-toggle] [data-chevron], #site-editor [data-row]:not(.is-collapsed) [data-chevron] { transform: rotate(180deg); }
    #site-editor form.is-dirty { border-color: #fbbf24; box-shadow: 0 0 0 3px rgba(251,191,36,.15); }
    #site-editor form:target, #site-editor form.flash { animation: secflash 1.6s ease; }
    @keyframes secflash { 0%, 40% { box-shadow: 0 0 0 4px rgba(14,165,233,.35); } 100% { box-shadow: none; } }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const root = document.getElementById('site-editor');
    if (!root) return;
    const $$ = (s, c = root) => Array.from(c.querySelectorAll(s));
    let dirty = new Set();

    /* Sections: collapse / expand, open from URL hash */
    const openSection = (form, scroll) => {
        form.classList.remove('is-collapsed');
        if (scroll) { form.scrollIntoView({ behavior: 'smooth', block: 'start' }); form.classList.add('flash'); setTimeout(() => form.classList.remove('flash'), 1700); }
    };
    $$('[data-section-toggle]').forEach(h => h.addEventListener('click', e => {
        if (e.target.closest('[data-stop]')) return;
        h.closest('form').classList.toggle('is-collapsed');
    }));
    $$('[data-jump]').forEach(a => a.addEventListener('click', e => {
        e.preventDefault();
        const f = document.getElementById('sec-' + a.dataset.jump);
        if (f) { openSection(f, true); history.replaceState(null, '', '#sec-' + a.dataset.jump); }
    }));
    const fromHash = () => { const f = location.hash && document.querySelector(location.hash); if (f && f.matches('form[data-section]')) openSection(f, true); };
    fromHash();
    if (!location.hash) { const first = root.querySelector('form[data-section]'); first && openSection(first, false); }

    /* Repeaters */
    const renumber = (rep) => {
        const rows = Array.from(rep.querySelector('[data-rows]').children);
        rows.forEach((row, i) => { const n = row.querySelector('[data-row-num]'); if (n) n.textContent = '#' + (i + 1); });
        const c = rep.querySelector('[data-count]'); if (c) c.textContent = '(' + rows.length + ')';
        const max = +rep.dataset.max; const add = rep.querySelector(':scope > [data-add]');
        if (add) add.disabled = max > 0 && rows.length >= max, add.classList.toggle('opacity-40', max > 0 && rows.length >= max);
    };
    const markDirty = (form) => {
        if (!form || !form.dataset.section) return;
        form.classList.add('is-dirty'); dirty.add(form.dataset.section);
        form.querySelector('[data-dirty-label]')?.classList.remove('hidden');
        document.querySelector('[data-dirty-dot="' + form.dataset.section + '"]')?.classList.remove('hidden');
    };
    const bindRow = (row) => {
        row.querySelector('[data-row-toggle]').addEventListener('click', e => { if (!e.target.closest('[data-row-actions] button')) row.classList.toggle('is-collapsed'); });
        const rep = () => row.closest('[data-repeater]');
        row.querySelector('[data-up]').onclick = () => { const p = row.previousElementSibling; if (p) { row.parentNode.insertBefore(row, p); renumber(rep()); markDirty(row.closest('form')); } };
        row.querySelector('[data-down]').onclick = () => { const n = row.nextElementSibling; if (n) { row.parentNode.insertBefore(n, row); renumber(rep()); markDirty(row.closest('form')); } };
        row.querySelector('[data-remove]').onclick = () => { if (!confirm('Remove this item?')) return; const r = rep(), f = row.closest('form'); row.remove(); renumber(r); markDirty(f); };
        row.querySelector('[data-dup]').onclick = () => {
            const r = rep(); const max = +r.dataset.max;
            if (max && r.querySelector('[data-rows]').children.length >= max) return;
            const clone = row.cloneNode(true);
            // File inputs can't be copied; clear them.
            clone.querySelectorAll('input[type=file]').forEach(i => i.value = '');
            row.after(clone); bindRow(clone); bindFields(clone); renumber(r); markDirty(row.closest('form'));
        };
        const key = row.querySelector('[data-row-label]')?.dataset.key;
        if (key) {
            const body = row.querySelector('[data-row-body]');
            const src = Array.from(body.querySelectorAll('input,textarea')).find(i => i.name && i.name.endsWith('[' + key + ']'));
            src && src.addEventListener('input', () => { row.querySelector('[data-row-label]').textContent = src.value.replace(/[{}]/g, '') || 'New item'; });
        }
    };
    $$('[data-repeater]').forEach(rep => {
        Array.from(rep.querySelector('[data-rows]').children).forEach(bindRow);
        renumber(rep);
        rep.querySelector(':scope > [data-add]').addEventListener('click', () => {
            const tpl = rep.querySelector(':scope > template[data-template]');
            const html = tpl.innerHTML.replaceAll('__I__', 'n' + Date.now());
            const wrap = document.createElement('div'); wrap.innerHTML = html.trim();
            const row = wrap.firstElementChild;
            rep.querySelector('[data-rows]').appendChild(row);
            bindRow(row); bindFields(row); renumber(rep); markDirty(rep.closest('form'));
            row.querySelector('input:not([type=hidden]),textarea')?.focus();
        });
        rep.querySelector('[data-collapse-all]')?.addEventListener('click', () => Array.from(rep.querySelector('[data-rows]').children).forEach(r => r.classList.add('is-collapsed')));
    });

    /* Field helpers: icon preview, image preview, clear */
    function bindFields(scope) {
        scope.querySelectorAll('[data-icon-input]').forEach(inp => inp.addEventListener('input', () => {
            inp.parentNode.querySelector('[data-icon-preview]').innerHTML = '<i class="fa-solid ' + inp.value.replace(/[^a-z0-9\- ]/gi, '') + '"></i>';
        }));
        scope.querySelectorAll('[data-media]').forEach(box => {
            const prev = box.querySelector('[data-preview]'), val = box.querySelector('[data-media-value]'), file = box.querySelector('[data-media-file]');
            const isImg = !!file && file.accept.startsWith('image');
            const show = (src) => { if (!prev || !isImg) return; prev.innerHTML = src ? '<img class="w-full h-full object-cover" alt="">' : '<i class="fa-regular fa-image text-xl"></i>'; if (src) prev.querySelector('img').src = src; };
            val && val.addEventListener('change', () => { const v = val.value.trim(); show(v ? (/^https?:\/\//.test(v) ? v : '{{ url('/') }}/' + v.replace(/^\//, '')) : ''); });
            file && file.addEventListener('change', () => { if (file.files[0]) { show(URL.createObjectURL(file.files[0])); if (!isImg && prev) prev.className = prev.className.replace('text-slate-300', 'text-rose-500'); } });
            box.querySelector('[data-media-clear]')?.addEventListener('click', () => { val.value = ''; if (file) file.value = ''; show(''); markDirty(box.closest('form')); });
        });
    }
    bindFields(root);

    /* Dirty tracking + leave warning */
    $$('form[data-section]').forEach(form => {
        form.addEventListener('input', () => markDirty(form));
        form.addEventListener('change', () => markDirty(form));
        form.addEventListener('submit', (e) => {
            // Rows keep their on-screen order: renumber names so f[i][<row>] follows the DOM.
            form.querySelectorAll('[data-repeater]').forEach(rep => {
                const base = rep.dataset.name;
                Array.from(rep.querySelector('[data-rows]').children).forEach((row, i) => {
                    row.querySelectorAll('[name]').forEach(el => {
                        if (el.name.startsWith(base + '[')) el.name = base + '[' + i + ']' + el.name.slice(el.name.indexOf(']', base.length) + 1);
                    });
                });
            });
            dirty.delete(form.dataset.section);
            const btn = (e.submitter && e.submitter.type === 'submit') ? e.submitter : form.querySelector('button[type=submit]:last-child');
            if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving…'; }
        });
    });
    window.addEventListener('beforeunload', e => { if (dirty.size) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
@endpush
