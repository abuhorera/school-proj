{{--
    The module permission grid, shared by the per-teacher editor, the role
    template editor and the preset editor.

    Expects:
      $grouped   — Modules::grouped()
      $actions   — config('modules.actions')
      $matrix    — module key => ['view' => bool, …]
      $namePrefix (optional) — defaults to "modules"
      $compareMatrix / $compareLabel (optional) — shows a "differs from" hint
--}}
@php
    $namePrefix = $namePrefix ?? 'modules';
    $compareMatrix = $compareMatrix ?? null;
@endphp

<div class="space-y-5" data-matrix-root>

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl p-3">
        <div class="flex items-center gap-2 mr-auto">
            <i class="fa-solid fa-sliders text-slate-400 text-xs"></i>
            <input type="search" data-matrix-filter placeholder="Filter modules…"
                   class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5 w-48 focus:ring-1 focus:ring-indigo-400 focus:border-indigo-400">
            <span class="text-[11px] text-slate-500">
                <span data-matrix-count>0</span> of {{ count(\App\Support\Modules::keys()) }} modules granted
            </span>
        </div>
        <button type="button" data-matrix-all="view"
                class="text-[11px] font-semibold px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-100">
            View all
        </button>
        <button type="button" data-matrix-all="full"
                class="text-[11px] font-semibold px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-100">
            Grant everything
        </button>
        <button type="button" data-matrix-all="none"
                class="text-[11px] font-semibold px-2.5 py-1.5 rounded-lg bg-white border border-rose-300 text-rose-700 hover:bg-rose-50">
            Clear all
        </button>
    </div>

    @foreach ($grouped as $groupKey => $modules)
        <div data-matrix-group>
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-[11px] font-black uppercase tracking-widest text-slate-500">
                    {{ \App\Support\Modules::groupLabel($groupKey) }}
                    <span class="text-slate-400 font-semibold">({{ count($modules) }})</span>
                </h3>
                <div class="flex items-center gap-2">
                    <button type="button" data-matrix-group-all="view" class="text-[10px] font-bold text-indigo-600 hover:text-indigo-800 uppercase">View all</button>
                    <span class="text-slate-300">|</span>
                    <button type="button" data-matrix-group-all="none" class="text-[10px] font-bold text-slate-400 hover:text-rose-600 uppercase">Clear</button>
                </div>
            </div>

            <div class="overflow-hidden border border-slate-200 rounded-xl bg-white">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="text-left font-bold text-slate-600 px-3 py-2">Module</th>
                            @foreach ($actions as $actionKey => $action)
                                <th class="font-bold text-slate-600 px-2 py-2 w-20 text-center" title="{{ $action['help'] }}">
                                    {{ $action['label'] }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($modules as $key => $module)
                            @php
                                $flags = $matrix[$key] ?? [];
                                $differs = $compareMatrix !== null
                                    && array_filter($compareMatrix[$key] ?? []) != array_filter($flags);
                            @endphp
                            <tr data-matrix-row data-module-label="{{ strtolower($module['label'] . ' ' . $key . ' ' . ($module['summary'] ?? '')) }}"
                                class="hover:bg-slate-50/80">
                                <td class="px-3 py-2.5">
                                    <div class="flex items-start gap-2.5">
                                        <i class="fa-solid {{ $module['icon'] ?? 'fa-cube' }} w-4 text-center text-indigo-500 mt-0.5"></i>
                                        <div>
                                            <div class="font-semibold text-slate-800 flex items-center gap-1.5">
                                                {{ $module['label'] }}
                                                @if ($differs)
                                                    <span class="text-[9px] font-bold uppercase bg-amber-100 text-amber-700 px-1.5 py-0.5 rounded">
                                                        differs from {{ $compareLabel ?? 'template' }}
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-slate-500 leading-snug">{{ $module['summary'] ?? '' }}</div>
                                        </div>
                                    </div>
                                </td>
                                @foreach ($actions as $actionKey => $action)
                                    <td class="px-2 py-2.5 text-center">
                                        @if (\App\Support\Modules::supports($key, $actionKey))
                                            <input type="checkbox"
                                                   name="{{ $namePrefix }}[{{ $key }}][{{ $actionKey }}]"
                                                   value="1"
                                                   data-matrix-box
                                                   data-action="{{ $actionKey }}"
                                                   @checked(!empty($flags[$actionKey]))
                                                   class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400 cursor-pointer">
                                        @else
                                            <span class="text-slate-300" title="{{ $module['label'] }} has no {{ strtolower($action['label']) }} action">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
</div>

<script>
(function () {
    var root = document.querySelector('[data-matrix-root]');
    if (!root || root.dataset.wired) return;
    root.dataset.wired = '1';

    function rows(scope) { return Array.prototype.slice.call((scope || root).querySelectorAll('[data-matrix-row]')); }
    function boxes(row) { return Array.prototype.slice.call(row.querySelectorAll('[data-matrix-box]')); }

    function apply(scope, mode) {
        rows(scope).forEach(function (row) {
            if (row.hidden) return;
            boxes(row).forEach(function (box) {
                if (mode === 'none') box.checked = false;
                else if (mode === 'full') box.checked = true;
                else box.checked = box.dataset.action === 'view';
            });
        });
        sync();
    }

    // "View" is the floor: ticking a write grant implies the module is visible,
    // and untying view clears the writes, so a saved grid is never unreachable.
    function enforceViewFloor(row) {
        var all = boxes(row);
        var view = all.filter(function (b) { return b.dataset.action === 'view'; })[0];
        if (!view) return;
        var writes = all.filter(function (b) { return b.dataset.action !== 'view'; });
        if (writes.some(function (b) { return b.checked; })) view.checked = true;
        if (!view.checked) writes.forEach(function (b) { b.checked = false; });
    }

    function sync() {
        var granted = 0;
        rows().forEach(function (row) {
            if (boxes(row).some(function (b) { return b.checked; })) granted++;
        });
        var counter = root.querySelector('[data-matrix-count]');
        if (counter) counter.textContent = granted;
    }

    root.addEventListener('change', function (e) {
        var box = e.target.closest('[data-matrix-box]');
        if (!box) return;
        enforceViewFloor(box.closest('[data-matrix-row]'));
        sync();
    });

    root.addEventListener('click', function (e) {
        var all = e.target.closest('[data-matrix-all]');
        if (all) { apply(root, all.dataset.matrixAll); return; }

        var groupBtn = e.target.closest('[data-matrix-group-all]');
        if (groupBtn) { apply(groupBtn.closest('[data-matrix-group]'), groupBtn.dataset.matrixGroupAll); }
    });

    var filter = root.querySelector('[data-matrix-filter]');
    if (filter) {
        filter.addEventListener('input', function () {
            var term = filter.value.trim().toLowerCase();
            rows().forEach(function (row) {
                row.hidden = term !== '' && row.dataset.moduleLabel.indexOf(term) === -1;
            });
            root.querySelectorAll('[data-matrix-group]').forEach(function (group) {
                group.hidden = rows(group).every(function (row) { return row.hidden; });
            });
        });
    }

    sync();
})();
</script>
