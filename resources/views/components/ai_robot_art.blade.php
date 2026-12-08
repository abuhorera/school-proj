@props(['part' => 'robot-avatar', 'class' => 'w-9 h-9'])

@if($part === 'robot-avatar')
<svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }}>
    <defs>
        <linearGradient id="aiBotHead" x1="12" y1="8" x2="54" y2="56" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#ffffff"/>
            <stop offset="55%" stop-color="#e2edff"/>
            <stop offset="100%" stop-color="#bfdbfe"/>
        </linearGradient>
        <linearGradient id="aiBotEar" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#38bdf8"/>
            <stop offset="100%" stop-color="#2563eb"/>
        </linearGradient>
        <linearGradient id="aiBotVisor" x1="18" y1="22" x2="46" y2="42" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#0f172a"/>
            <stop offset="100%" stop-color="#1e293b"/>
        </linearGradient>
    </defs>
    <!-- Antenna -->
    <rect x="30" y="5" width="4" height="8" rx="2" fill="#93c5fd"/>
    <circle cx="32" cy="5.5" r="3.5" fill="#38bdf8"/>
    <!-- Ear Pods -->
    <rect x="6" y="25" width="7" height="16" rx="3.5" fill="url(#aiBotEar)"/>
    <rect x="51" y="25" width="7" height="16" rx="3.5" fill="url(#aiBotEar)"/>
    <!-- Head Shell -->
    <rect x="11" y="12" width="42" height="40" rx="16" fill="url(#aiBotHead)" stroke="#93c5fd" stroke-width="1.5"/>
    <!-- Top Highlight -->
    <ellipse cx="28" cy="17" rx="10" ry="2.6" fill="#ffffff" opacity="0.85"/>
    <!-- Visor Screen -->
    <rect x="17" y="21" width="30" height="21" rx="9" fill="url(#aiBotVisor)" stroke="#38bdf8" stroke-width="1.2"/>
    <!-- Glowing Cyan Eyes -->
    <ellipse cx="25.5" cy="30.5" rx="3.2" ry="3.8" fill="#38bdf8"/>
    <ellipse cx="38.5" cy="30.5" rx="3.2" ry="3.8" fill="#38bdf8"/>
    <circle cx="24.5" cy="29.3" r="1.1" fill="#e0f2fe"/>
    <circle cx="37.5" cy="29.3" r="1.1" fill="#e0f2fe"/>
    <!-- Smile -->
    <path d="M27.5 36.2C29.2 38.2 34.8 38.2 36.5 36.2" stroke="#38bdf8" stroke-width="2" stroke-linecap="round"/>
    <!-- Shoulder hint -->
    <path d="M20 53C23 49.5 41 49.5 44 53V58H20V53Z" fill="#dbeafe"/>
</svg>
@elseif($part === 'robot-hero')
<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }}>
    <defs>
        <linearGradient id="heroShell" x1="25" y1="15" x2="95" y2="108" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#ffffff"/>
            <stop offset="60%" stop-color="#e0edff"/>
            <stop offset="100%" stop-color="#bfdbfe"/>
        </linearGradient>
        <linearGradient id="heroBlue" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#3b82f6"/>
            <stop offset="100%" stop-color="#1d4ed8"/>
        </linearGradient>
    </defs>
    <!-- Soft Glow -->
    <circle cx="62" cy="64" r="46" fill="#bfdbfe" opacity="0.35"/>
    <!-- Motion/Wave Sparkles -->
    <path d="M92 26L98 18" stroke="#2563eb" stroke-width="2.5" stroke-linecap="round"/>
    <path d="M98 33L106 28" stroke="#38bdf8" stroke-width="2.5" stroke-linecap="round"/>
    <path d="M99 42L108 42" stroke="#60a5fa" stroke-width="2.5" stroke-linecap="round"/>
    <!-- Left Waving Arm -->
    <path d="M31 76C18 70 15 57 20 49" stroke="#cbd5e1" stroke-width="10" stroke-linecap="round"/>
    <circle cx="20" cy="48" r="6.5" fill="url(#heroBlue)"/>
    <!-- Right Arm -->
    <path d="M89 76C98 81 99 91 93 97" stroke="#cbd5e1" stroke-width="9" stroke-linecap="round"/>
    <circle cx="93" cy="97" r="5.5" fill="url(#heroBlue)"/>
    <!-- Body -->
    <rect x="35" y="70" width="50" height="36" rx="16" fill="url(#heroShell)" stroke="#93c5fd" stroke-width="1.5"/>
    <circle cx="60" cy="87" r="7" fill="url(#heroBlue)"/>
    <circle cx="60" cy="87" r="3" fill="#7dd3fc"/>
    <!-- Antenna -->
    <rect x="57.5" y="9" width="5" height="10" rx="2.5" fill="#93c5fd"/>
    <circle cx="60" cy="9" r="4.5" fill="#38bdf8"/>
    <!-- Ears -->
    <rect x="26" y="34" width="8" height="20" rx="4" fill="url(#heroBlue)"/>
    <rect x="86" y="34" width="8" height="20" rx="4" fill="url(#heroBlue)"/>
    <!-- Head -->
    <rect x="32" y="18" width="56" height="49" rx="20" fill="url(#heroShell)" stroke="#93c5fd" stroke-width="1.6"/>
    <!-- Visor -->
    <rect x="40" y="29" width="40" height="27" rx="11" fill="#0f172a" stroke="#38bdf8" stroke-width="1.5"/>
    <!-- Eyes & Happy Smile -->
    <ellipse cx="51" cy="40" rx="3.8" ry="4.6" fill="#38bdf8"/>
    <ellipse cx="69" cy="40" rx="3.8" ry="4.6" fill="#38bdf8"/>
    <circle cx="49.7" cy="38.5" r="1.3" fill="#ffffff"/>
    <circle cx="67.7" cy="38.5" r="1.3" fill="#ffffff"/>
    <path d="M53 48C56 51 64 51 67 48" stroke="#38bdf8" stroke-width="2.4" stroke-linecap="round"/>
</svg>
@elseif($part === 'school-hero')
<svg viewBox="0 0 180 110" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }}>
    <!-- Soft Landscape Hills -->
    <path d="M0 102C36 86 68 88 102 96C136 104 156 92 180 86V110H0V102Z" fill="#bfdbfe" opacity="0.55"/>
    <!-- Trees -->
    <circle cx="24" cy="78" r="12" fill="#93c5fd" opacity="0.65"/>
    <rect x="22.5" y="84" width="3" height="12" fill="#64748b" opacity="0.5"/>
    <circle cx="158" cy="75" r="14" fill="#93c5fd" opacity="0.65"/>
    <rect x="156.5" y="83" width="3" height="14" fill="#64748b" opacity="0.5"/>
    <!-- Side Wings -->
    <rect x="38" y="54" width="32" height="42" rx="2" fill="#dbeafe" stroke="#93c5fd" stroke-width="1.2"/>
    <rect x="110" y="54" width="32" height="42" rx="2" fill="#dbeafe" stroke="#93c5fd" stroke-width="1.2"/>
    <!-- Wing Windows -->
    <rect x="44" y="61" width="6" height="8" rx="1" fill="#ffffff" opacity="0.85"/>
    <rect x="55" y="61" width="6" height="8" rx="1" fill="#ffffff" opacity="0.85"/>
    <rect x="44" y="75" width="6" height="8" rx="1" fill="#ffffff" opacity="0.85"/>
    <rect x="55" y="75" width="6" height="8" rx="1" fill="#ffffff" opacity="0.85"/>
    <rect x="119" y="61" width="6" height="8" rx="1" fill="#ffffff" opacity="0.85"/>
    <rect x="130" y="61" width="6" height="8" rx="1" fill="#ffffff" opacity="0.85"/>
    <rect x="119" y="75" width="6" height="8" rx="1" fill="#ffffff" opacity="0.85"/>
    <rect x="130" y="75" width="6" height="8" rx="1" fill="#ffffff" opacity="0.85"/>
    <!-- Center Hall -->
    <rect x="68" y="34" width="44" height="62" rx="3" fill="#eff6ff" stroke="#60a5fa" stroke-width="1.4"/>
    <!-- Roof Pediment -->
    <path d="M63 35L90 16L117 35H63Z" fill="#93c5fd"/>
    <!-- Clock -->
    <circle cx="90" cy="47" r="9.5" fill="#ffffff" stroke="#3b82f6" stroke-width="1.6"/>
    <path d="M90 42V47.5L93.5 49.5" stroke="#1d4ed8" stroke-width="1.6" stroke-linecap="round"/>
    <!-- Arch Door -->
    <path d="M81 96V74C81 69 85 65 90 65C95 65 99 69 99 74V96H81Z" fill="#93c5fd"/>
    <!-- Flag -->
    <rect x="89.2" y="7" width="1.6" height="10" fill="#3b82f6"/>
    <path d="M90.8 7H100L97.5 9.8L100 12.5H90.8V7Z" fill="#60a5fa"/>
</svg>
@endif
