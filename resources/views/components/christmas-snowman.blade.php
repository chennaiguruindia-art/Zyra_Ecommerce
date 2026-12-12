{{-- 3D-Animated Waving Snowman (Anchored below ALL CRAFTS) --}}
<div class="zyra-xmas-snowman" aria-hidden="true">
    <svg class="zyra-snowman-rig" viewBox="0 0 100 128" fill="none">
        <defs>
            <radialGradient id="zyraSnowBodyGrad" cx="38%" cy="32%" r="68%">
                <stop offset="0%" stop-color="#FFFFFF"/>
                <stop offset="65%" stop-color="#F1F6FA"/>
                <stop offset="100%" stop-color="#C8DAE8"/>
            </radialGradient>
            <radialGradient id="zyraSnowHeadGrad" cx="38%" cy="30%" r="68%">
                <stop offset="0%" stop-color="#FFFFFF"/>
                <stop offset="70%" stop-color="#F4F8FC"/>
                <stop offset="100%" stop-color="#CEDEEB"/>
            </radialGradient>
            <linearGradient id="zyraScarfGrad" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="#C81E37"/>
                <stop offset="100%" stop-color="#7F1D1D"/>
            </linearGradient>
        </defs>

        <!-- Ground Shadow -->
        <ellipse class="zyra-snowman-shadow" cx="50" cy="120" rx="28" ry="5.5" fill="#0D2219" opacity="0.26"/>

        <!-- Left Twig Arm -->
        <path d="M29 66 L12 56 M18 59 L14 51 M19 60 L11 63" stroke="#5C3A21" stroke-width="3" stroke-linecap="round"/>

        <!-- Waving Right Twig Arm -->
        <g class="zyra-snowman-arm-wave">
            <path d="M70 65 L89 47 M81 55 L88 55 M82 54 L83 45" stroke="#5C3A21" stroke-width="3" stroke-linecap="round"/>
        </g>

        <!-- Bottom Snowball (3D Shaded) -->
        <circle cx="50" cy="96" r="24" fill="url(#zyraSnowBodyGrad)"/>
        <!-- Middle Snowball (3D Shaded) -->
        <circle cx="50" cy="66" r="19" fill="url(#zyraSnowBodyGrad)"/>

        <!-- Coal Buttons -->
        <circle cx="50" cy="62" r="2.2" fill="#143628"/>
        <circle cx="50" cy="70" r="2.2" fill="#143628"/>
        <circle cx="50" cy="90" r="2.4" fill="#143628"/>

        <!-- Scarf Tail (Fluttering) -->
        <g class="zyra-snowman-scarf-tail">
            <path d="M58 51 L68 72 L59 74 L52 54 Z" fill="url(#zyraScarfGrad)" stroke="#D4AF37" stroke-width="0.9"/>
        </g>
        <!-- Scarf Wrap -->
        <rect x="34" y="48" width="32" height="7" rx="3.5" fill="url(#zyraScarfGrad)" stroke="#D4AF37" stroke-width="0.9"/>

        <!-- Head Group (Bobs gently) -->
        <g class="zyra-snowman-head">
            <circle cx="50" cy="36" r="15" fill="url(#zyraSnowHeadGrad)"/>
            <!-- Rosy Cheeks -->
            <circle cx="41" cy="39" r="2.6" fill="#F4A2A2" opacity="0.7"/>
            <circle cx="59" cy="39" r="2.6" fill="#F4A2A2" opacity="0.7"/>
            <!-- Blinking Eyes -->
            <circle class="zyra-snowman-eye" cx="44.5" cy="33" r="1.9" fill="#143628"/>
            <circle class="zyra-snowman-eye" cx="55.5" cy="33" r="1.9" fill="#143628"/>
            <!-- Carrot Nose -->
            <polygon points="50,35 61,38 50,40.5" fill="#F97316"/>
            <!-- Smile -->
            <path d="M44.5 42.5 Q50 46 55.5 42.5" stroke="#143628" stroke-width="1.6" stroke-linecap="round" fill="none"/>

            <!-- Luxury Top Hat with Gold Band & Holly -->
            <ellipse cx="50" cy="23" rx="17" ry="3.5" fill="#143628"/>
            <rect x="39" y="7" width="22" height="16" rx="2.5" fill="#143628"/>
            <rect x="39" y="18.5" width="22" height="3.5" fill="#9E1B32"/>
            <rect x="39" y="18.2" width="22" height="1" fill="#D4AF37"/>
            <circle cx="57" cy="19.5" r="2" fill="#D4AF37"/>
        </g>
    </svg>
</div>
