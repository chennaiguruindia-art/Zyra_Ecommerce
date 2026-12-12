{{-- Static Glowing Christmas Tree (Inspired by reference: red skirt, baubles, bells, star & ON/OFF lights) --}}
<div class="zyra-xmas-tree" aria-hidden="true">
    <svg class="zyra-xmas-tree-svg" viewBox="0 0 180 220" fill="none">
        <defs>
            <radialGradient id="zyraTreeSkirt" cx="50%" cy="45%" r="55%">
                <stop offset="0%" stop-color="#DC2626"/>
                <stop offset="100%" stop-color="#7F1D1D"/>
            </radialGradient>
            <linearGradient id="zyraPineDark" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#1E5631"/>
                <stop offset="100%" stop-color="#0D2E1A"/>
            </linearGradient>
            <linearGradient id="zyraPineMid" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#2A6F40"/>
                <stop offset="100%" stop-color="#133D22"/>
            </linearGradient>
            <radialGradient id="zyraStarGlow" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#FFF9C4"/>
                <stop offset="60%" stop-color="#F7D060"/>
                <stop offset="100%" stop-color="#D4AF37"/>
            </radialGradient>
        </defs>

        <!-- Red Tree Skirt & Stand -->
        <ellipse cx="90" cy="204" rx="58" ry="11" fill="url(#zyraTreeSkirt)" stroke="#D4AF37" stroke-width="1"/>
        <path d="M90 176 L90 202 M74 205 L90 198 L106 205" stroke="#2D241E" stroke-width="3" stroke-linecap="round"/>

        <!-- Small Gift Boxes Beside Skirt -->
        <rect x="26" y="185" width="18" height="16" rx="2" fill="#B91C1C" stroke="#F7D060" stroke-width="1"/>
        <rect x="33" y="185" width="4" height="16" fill="#F7D060"/>
        <rect x="44" y="191" width="13" height="11" rx="1.5" fill="#143628" stroke="#F7D060" stroke-width="0.9"/>
        <rect x="49" y="191" width="3" height="11" fill="#F7D060"/>

        <!-- Tree Tiers (Bottom to Top) -->
        <path d="M90 108 L34 182 Q90 192 146 182 Z" fill="url(#zyraPineDark)"/>
        <path d="M90 82 L42 152 Q90 162 138 152 Z" fill="url(#zyraPineMid)"/>
        <path d="M90 56 L50 120 Q90 129 130 120 Z" fill="url(#zyraPineDark)"/>
        <path d="M90 34 L60 88 Q90 96 120 88 Z" fill="url(#zyraPineMid)"/>
        <path d="M90 18 L70 58 Q90 64 110 58 Z" fill="url(#zyraPineDark)"/>

        <!-- Gold Garland -->
        <path d="M72 56 Q90 68 108 55" stroke="#F7D060" stroke-width="1.6" stroke-dasharray="2 3" fill="none" opacity="0.85"/>
        <path d="M60 88 Q90 104 120 87" stroke="#F7D060" stroke-width="1.7" stroke-dasharray="2 3" fill="none" opacity="0.85"/>
        <path d="M50 122 Q90 140 130 120" stroke="#F7D060" stroke-width="1.8" stroke-dasharray="2 3" fill="none" opacity="0.85"/>
        <path d="M40 156 Q90 176 140 154" stroke="#F7D060" stroke-width="1.9" stroke-dasharray="2 3" fill="none" opacity="0.85"/>

        <!-- Red & Blue Baubles + Gold Bells -->
        <circle cx="84" cy="48" r="3.6" fill="#DC2626"/>
        <circle cx="98" cy="54" r="3.4" fill="#2563EB"/>
        <circle cx="74" cy="76" r="4.2" fill="#2563EB"/>
        <circle cx="94" cy="78" r="4.4" fill="#DC2626"/>
        <circle cx="108" cy="82" r="3.8" fill="#F7D060"/>
        <circle cx="65" cy="108" r="4.6" fill="#DC2626"/>
        <circle cx="86" cy="112" r="4.5" fill="#F7D060"/>
        <circle cx="108" cy="108" r="4.6" fill="#2563EB"/>
        <circle cx="56" cy="142" r="5" fill="#2563EB"/>
        <circle cx="78" cy="146" r="5.2" fill="#DC2626"/>
        <circle cx="102" cy="144" r="4.8" fill="#F7D060"/>
        <circle cx="124" cy="142" r="5" fill="#DC2626"/>
        <circle cx="48" cy="172" r="5.2" fill="#DC2626"/>
        <circle cx="72" cy="175" r="5.2" fill="#2563EB"/>
        <circle cx="96" cy="174" r="5" fill="#F7D060"/>
        <circle cx="122" cy="173" r="5.2" fill="#2563EB"/>

        <!-- Glowing ON/OFF Fairy Lights -->
        <circle class="zyra-tree-light zyra-tl-1" cx="90" cy="36" r="2.8" fill="#FFF3C4"/>
        <circle class="zyra-tree-light zyra-tl-2" cx="79" cy="60" r="2.8" fill="#F7D060"/>
        <circle class="zyra-tree-light zyra-tl-3" cx="101" cy="64" r="2.8" fill="#FF6B6B"/>
        <circle class="zyra-tree-light zyra-tl-1" cx="68" cy="92" r="3" fill="#60A5FA"/>
        <circle class="zyra-tree-light zyra-tl-2" cx="90" cy="95" r="3" fill="#FFF3C4"/>
        <circle class="zyra-tree-light zyra-tl-3" cx="114" cy="94" r="3" fill="#F7D060"/>
        <circle class="zyra-tree-light zyra-tl-2" cx="58" cy="125" r="3.2" fill="#FF6B6B"/>
        <circle class="zyra-tree-light zyra-tl-1" cx="82" cy="128" r="3.2" fill="#F7D060"/>
        <circle class="zyra-tree-light zyra-tl-3" cx="102" cy="126" r="3.2" fill="#FFF3C4"/>
        <circle class="zyra-tree-light zyra-tl-1" cx="124" cy="124" r="3.2" fill="#60A5FA"/>
        <circle class="zyra-tree-light zyra-tl-3" cx="46" cy="158" r="3.4" fill="#FFF3C4"/>
        <circle class="zyra-tree-light zyra-tl-2" cx="68" cy="160" r="3.4" fill="#60A5FA"/>
        <circle class="zyra-tree-light zyra-tl-1" cx="90" cy="162" r="3.4" fill="#FF6B6B"/>
        <circle class="zyra-tree-light zyra-tl-3" cx="112" cy="159" r="3.4" fill="#F7D060"/>
        <circle class="zyra-tree-light zyra-tl-2" cx="134" cy="157" r="3.4" fill="#FFF3C4"/>

        <!-- Glowing Star Topper -->
        <polygon class="zyra-tree-star" points="90,2 93.5,10 102,10.5 95.5,16 97.5,24 90,19.5 82.5,24 84.5,16 78,10.5 86.5,10"
                 fill="url(#zyraStarGlow)"/>
    </svg>
</div>
