@if (!empty($site('school.logo')))
    <img src="{{ $site->img($site('school.logo')) }}" alt="" class="brand-logo">
@else
<svg viewBox="0 0 64 64" aria-hidden="true">
    <defs><linearGradient id="lgShield" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1d4fa8"/><stop offset="1" stop-color="#0b2559"/></linearGradient></defs>
    <path d="M32 3 58 12v18c0 16-11 26-26 31C17 56 6 46 6 30V12Z" fill="url(#lgShield)"/>
    <path d="M32 7 54 14.5V30c0 13.6-9.2 22.2-22 26.8C19.2 52.2 10 43.6 10 30V14.5Z" fill="none" stroke="#f7a928" stroke-width="1.6"/>
    <path d="M17 24c6-3 10.5-3 15 0 4.5-3 9-3 15 0v15c-6-3-10.5-3-15 0-4.5-3-9-3-15 0Z" fill="#f7a928"/>
    <path d="M32 24v15" stroke="#0b2559" stroke-width="1.6"/>
    <path d="M32 11l1.8 3.6 4 .6-2.9 2.8.7 4L32 20.1 28.4 22l.7-4-2.9-2.8 4-.6Z" fill="#ffc861"/>
    <text x="32" y="51" text-anchor="middle" font-family="Poppins, sans-serif" font-weight="800" font-size="8.5" fill="#fff" letter-spacing=".6">IDPS</text>
</svg>
@endif
