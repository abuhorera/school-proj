@props([
    'theme' => 'indigo',
    'eyebrow' => null,
    'title' => '',
    'version' => null,
    'subtitle' => null,
    'icon' => 'fa-solid fa-layer-group',
    'badge' => null,
])

@php
    $themes = [
        'blue' => [
            'wave' => 'images/banners/waves-blue.svg',
            'border' => '#bfdbfe',
            'shadow' => 'rgba(37, 99, 235, 0.24)',
            'tileBg' => 'linear-gradient(135deg, #ffffff 0%, #eff6ff 100%)',
            'tileBorder' => '#bfdbfe',
            'tileShadow' => 'rgba(37, 99, 235, 0.26)',
            'iconColor' => '#2563eb',
            'pillBg' => 'rgba(37, 99, 235, 0.10)',
            'pillBorder' => 'rgba(37, 99, 235, 0.22)',
            'pillText' => '#1d4ed8',
            'dotColor' => '#2563eb',
            'versionBg' => 'linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%)',
            'boltColor' => '#2563eb',
        ],
        'indigo' => [
            'wave' => 'images/banners/waves-indigo.svg',
            'border' => '#c7d2fe',
            'shadow' => 'rgba(79, 70, 229, 0.24)',
            'tileBg' => 'linear-gradient(135deg, #ffffff 0%, #eef2ff 100%)',
            'tileBorder' => '#c7d2fe',
            'tileShadow' => 'rgba(79, 70, 229, 0.26)',
            'iconColor' => '#4f46e5',
            'pillBg' => 'rgba(79, 70, 229, 0.10)',
            'pillBorder' => 'rgba(79, 70, 229, 0.22)',
            'pillText' => '#4338ca',
            'dotColor' => '#4f46e5',
            'versionBg' => 'linear-gradient(135deg, #4f46e5 0%, #2563eb 100%)',
            'boltColor' => '#4f46e5',
        ],
        'emerald' => [
            'wave' => 'images/banners/waves-emerald.svg',
            'border' => '#a7f3d0',
            'shadow' => 'rgba(16, 185, 129, 0.24)',
            'tileBg' => 'linear-gradient(135deg, #ffffff 0%, #ecfdf5 100%)',
            'tileBorder' => '#a7f3d0',
            'tileShadow' => 'rgba(16, 185, 129, 0.26)',
            'iconColor' => '#059669',
            'pillBg' => 'rgba(16, 185, 129, 0.12)',
            'pillBorder' => 'rgba(16, 185, 129, 0.25)',
            'pillText' => '#047857',
            'dotColor' => '#10b981',
            'versionBg' => 'linear-gradient(135deg, #059669 0%, #0d9488 100%)',
            'boltColor' => '#059669',
        ],
        'purple' => [
            'wave' => 'images/banners/waves-purple.svg',
            'border' => '#ddd6fe',
            'shadow' => 'rgba(124, 58, 237, 0.24)',
            'tileBg' => 'linear-gradient(135deg, #ffffff 0%, #f5f3ff 100%)',
            'tileBorder' => '#ddd6fe',
            'tileShadow' => 'rgba(124, 58, 237, 0.26)',
            'iconColor' => '#7c3aed',
            'pillBg' => 'rgba(124, 58, 237, 0.10)',
            'pillBorder' => 'rgba(124, 58, 237, 0.22)',
            'pillText' => '#6d28d9',
            'dotColor' => '#7c3aed',
            'versionBg' => 'linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%)',
            'boltColor' => '#7c3aed',
        ],
    ];
    $cfg = $themes[$theme] ?? $themes['indigo'];
@endphp

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-[22px] bg-white']) }}
     style="border: 1.5px solid {{ $cfg['border'] }}; box-shadow: 0 12px 32px -12px {{ $cfg['shadow'] }};">
    <img src="{{ asset($cfg['wave']) }}" alt="" aria-hidden="true" class="pointer-events-none select-none absolute inset-0 w-full h-full object-cover">

    <div class="relative z-10 px-5 py-4 sm:px-7 sm:py-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start sm:items-center gap-4 sm:gap-5 min-w-0">
            <!-- Glowing Squircle Icon Tile -->
            <div class="relative shrink-0">
                <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-xl"
                     style="background: {{ $cfg['tileBg'] }}; border: 1.5px solid {{ $cfg['tileBorder'] }}; box-shadow: 0 10px 26px {{ $cfg['tileShadow'] }}; color: {{ $cfg['iconColor'] }};">
                    @if(isset($iconSvg))
                        {{ $iconSvg }}
                    @else
                        <i class="{{ $icon }}"></i>
                    @endif
                </div>
                @if($badge !== null && $badge !== '')
                    <span class="absolute -top-1.5 -right-1.5 min-w-[22px] h-5 px-1.5 rounded-full text-white text-[10px] font-extrabold flex items-center justify-center ring-2 ring-white shadow-sm"
                          style="background: {{ $cfg['versionBg'] }};">
                        {{ $badge }}
                    </span>
                @endif
            </div>

            <div class="hidden sm:block w-px self-stretch my-1 bg-slate-200/80 shrink-0"></div>

            <div class="min-w-0 space-y-1">
                @if($eyebrow || isset($meta))
                    <div class="flex flex-wrap items-center gap-2">
                        @if($eyebrow)
                            <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                                  style="background: {{ $cfg['pillBg'] }}; border: 1px solid {{ $cfg['pillBorder'] }}; color: {{ $cfg['pillText'] }};">
                                <span class="w-2 h-2 rounded-full" style="background: {{ $cfg['dotColor'] }}; box-shadow: 0 0 6px {{ $cfg['dotColor'] }};"></span>
                                <span>{{ $eyebrow }}</span>
                            </span>
                        @endif
                        @if(isset($meta))
                            {{ $meta }}
                        @endif
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-lg sm:text-xl font-black tracking-tight text-slate-900 leading-tight">{{ $title }}</h1>
                    @if($version)
                        <span class="px-3 py-0.5 rounded-full text-white font-mono font-bold text-xs shadow-sm"
                              style="background: {{ $cfg['versionBg'] }};">
                            {{ $version }}
                        </span>
                    @endif
                </div>

                @if($subtitle)
                    <p class="text-xs text-slate-600 flex items-start gap-1.5 leading-relaxed max-w-2xl">
                        <svg class="w-3.5 h-3.5 shrink-0 mt-0.5" style="color: {{ $cfg['boltColor'] }};" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ $subtitle }}</span>
                    </p>
                @endif
            </div>
        </div>

        @if(isset($actions))
            <div class="shrink-0 flex flex-wrap items-center gap-2">
                {{ $actions }}
            </div>
        @endif
    </div>
</div>
