{{-- Buyer-Side Christmas Theme Overlay (Fairy Lights + Snowfall + Interactive Gift Box) --}}
<div class="zyra-xmas-lights" aria-hidden="true">
    <svg class="zyra-xmas-lights-svg" viewBox="0 0 1200 28" preserveAspectRatio="none">
        <path d="M0,4 Q75,16 150,4 T300,4 T450,4 T600,4 T750,4 T900,4 T1050,4 T1200,4"
              fill="none" stroke="rgba(212, 175, 55, 0.55)" stroke-width="1.3" />
        @php
            $bulbs = [
                ['x' => 45,   'y' => 10, 'color' => '#E63946', 'cls' => 'zyra-xmas-bulb-a'],
                ['x' => 115,  'y' => 9,  'color' => '#F7D060', 'cls' => 'zyra-xmas-bulb-b'],
                ['x' => 195,  'y' => 10, 'color' => '#2EC4B6', 'cls' => 'zyra-xmas-bulb-c'],
                ['x' => 265,  'y' => 9,  'color' => '#FFF3C4', 'cls' => 'zyra-xmas-bulb-d'],
                ['x' => 345,  'y' => 10, 'color' => '#E63946', 'cls' => 'zyra-xmas-bulb-a'],
                ['x' => 415,  'y' => 9,  'color' => '#F7D060', 'cls' => 'zyra-xmas-bulb-b'],
                ['x' => 495,  'y' => 10, 'color' => '#2EC4B6', 'cls' => 'zyra-xmas-bulb-c'],
                ['x' => 565,  'y' => 9,  'color' => '#FFF3C4', 'cls' => 'zyra-xmas-bulb-d'],
                ['x' => 645,  'y' => 10, 'color' => '#E63946', 'cls' => 'zyra-xmas-bulb-a'],
                ['x' => 715,  'y' => 9,  'color' => '#F7D060', 'cls' => 'zyra-xmas-bulb-b'],
                ['x' => 795,  'y' => 10, 'color' => '#2EC4B6', 'cls' => 'zyra-xmas-bulb-c'],
                ['x' => 865,  'y' => 9,  'color' => '#FFF3C4', 'cls' => 'zyra-xmas-bulb-d'],
                ['x' => 945,  'y' => 10, 'color' => '#E63946', 'cls' => 'zyra-xmas-bulb-a'],
                ['x' => 1015, 'y' => 9,  'color' => '#F7D060', 'cls' => 'zyra-xmas-bulb-b'],
                ['x' => 1095, 'y' => 10, 'color' => '#2EC4B6', 'cls' => 'zyra-xmas-bulb-c'],
                ['x' => 1165, 'y' => 9,  'color' => '#FFF3C4', 'cls' => 'zyra-xmas-bulb-d'],
            ];
        @endphp
        @foreach($bulbs as $bulb)
            <rect x="{{ $bulb['x'] - 2 }}" y="{{ $bulb['y'] - 4 }}" width="4" height="3.5" rx="1" fill="#D4AF37" />
            <ellipse cx="{{ $bulb['x'] }}" cy="{{ $bulb['y'] + 4 }}" rx="3.6" ry="5.2"
                     fill="{{ $bulb['color'] }}"
                     style="color: {{ $bulb['color'] }};"
                     class="zyra-xmas-bulb {{ $bulb['cls'] }}" />
        @endforeach
    </svg>
</div>

<canvas id="zyraSnowCanvas" aria-hidden="true"></canvas>

{{-- 4D-Animated Flying Santa & Reindeer Sleigh --}}
<div class="zyra-xmas-sleigh-stage" aria-hidden="true">
    <div class="zyra-xmas-sleigh-flight">
        <svg class="zyra-xmas-sleigh-svg" viewBox="0 0 320 96" fill="none">
            <defs>
                <linearGradient id="zyraSleighGold" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#F7D060"/>
                    <stop offset="100%" stop-color="#B8860B"/>
                </linearGradient>
                <linearGradient id="zyraSleighRed" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#DC2626"/>
                    <stop offset="100%" stop-color="#7F1D1D"/>
                </linearGradient>
                <linearGradient id="zyraTrailGrad" x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0%" stop-color="#F7D060" stop-opacity="0"/>
                    <stop offset="100%" stop-color="#F7D060" stop-opacity="0.75"/>
                </linearGradient>
            </defs>

            <!-- Golden Stardust Trail -->
            <path d="M4 62 Q48 52 84 62" stroke="url(#zyraTrailGrad)" stroke-width="3" stroke-linecap="round" stroke-dasharray="4 6"/>
            <circle cx="24" cy="52" r="2" fill="#F7D060" opacity="0.65"/>
            <circle cx="46" cy="68" r="1.8" fill="#FFF3C4" opacity="0.8"/>
            <circle cx="66" cy="48" r="2.2" fill="#F7D060" opacity="0.85"/>

            <!-- Sleigh Runners -->
            <path d="M74 74 Q82 82 96 80 L152 80 Q168 80 172 68" stroke="url(#zyraSleighGold)" stroke-width="3" stroke-linecap="round" fill="none"/>
            <path d="M98 72 L98 80 M138 72 L138 80" stroke="url(#zyraSleighGold)" stroke-width="2.5"/>

            <!-- Gift Sack & Boxes in Sleigh -->
            <rect x="92" y="42" width="16" height="16" rx="2" fill="#143628" stroke="#F7D060" stroke-width="1.2"/>
            <rect x="98" y="42" width="4" height="16" fill="#F7D060"/>
            <rect x="106" y="46" width="13" height="12" rx="2" fill="#F7D060"/>

            <!-- Santa Claus -->
            <circle cx="132" cy="44" r="9" fill="#B91C1C"/>
            <circle cx="133" cy="31" r="6" fill="#FDE2C8"/>
            <!-- Santa Beard -->
            <path d="M128 33 Q133 41 139 33 Z" fill="#FFFFFF"/>
            <!-- Santa Hat -->
            <path d="M127 29 C128 21, 136 20, 141 25 Z" fill="#DC2626"/>
            <circle cx="142" cy="25" r="2.2" fill="#FFFFFF"/>
            <rect x="126" y="27" width="13" height="3" rx="1.5" fill="#FFFFFF"/>
            <!-- Waving Arm -->
            <path class="zyra-santa-wave-arm" d="M137 42 L147 33" stroke="#DC2626" stroke-width="4" stroke-linecap="round"/>

            <!-- Sleigh Body -->
            <path d="M84 52 C88 68, 102 74, 126 74 L148 74 C158 74, 166 64, 162 50 C154 55, 144 56, 136 52 L116 52 C104 52, 94 46, 84 52 Z"
                  fill="url(#zyraSleighRed)" stroke="url(#zyraSleighGold)" stroke-width="2"/>

            <!-- Golden Reins -->
            <path d="M158 55 Q196 48 232 45 M158 57 Q216 49 278 44" stroke="#F7D060" stroke-width="1.2" opacity="0.85" fill="none"/>

            <!-- Back Reindeer -->
            <g class="zyra-deer-back">
                <ellipse cx="222" cy="50" rx="14" ry="7.5" fill="#7C4D2B"/>
                <path d="M232 47 L238 35 L245 36 L241 48 Z" fill="#7C4D2B"/>
                <ellipse cx="242" cy="35" rx="5.5" ry="3.8" fill="#7C4D2B"/>
                <!-- Antlers -->
                <path d="M238 31 L234 22 M236 26 L231 24 M241 31 L244 22 M242 26 L247 24" stroke="#4A2C16" stroke-width="1.5" stroke-linecap="round"/>
                <!-- Galloping Legs -->
                <path class="zyra-deer-legs-a" d="M212 55 L204 68 M216 56 L213 70" stroke="#5C361B" stroke-width="2.6" stroke-linecap="round"/>
                <path class="zyra-deer-legs-b" d="M229 55 L238 66 M232 54 L242 62" stroke="#5C361B" stroke-width="2.6" stroke-linecap="round"/>
            </g>

            <!-- Lead Reindeer (Rudolph with Glowing Red Nose) -->
            <g class="zyra-deer-lead">
                <ellipse cx="272" cy="46" rx="15" ry="8" fill="#8D5833"/>
                <path d="M282 43 L289 30 L296 31 L291 44 Z" fill="#8D5833"/>
                <ellipse cx="294" cy="30" rx="6" ry="4" fill="#8D5833"/>
                <!-- Gold Collar -->
                <path d="M282 41 L290 43" stroke="#F7D060" stroke-width="2.4" stroke-linecap="round"/>
                <!-- Glowing Red Nose -->
                <circle class="zyra-rudolph-nose" cx="300" cy="30" r="2.8" fill="#EF4444"/>
                <!-- Antlers -->
                <path d="M290 26 L286 16 M288 21 L282 19 M293 26 L297 16 M295 21 L300 19" stroke="#4A2C16" stroke-width="1.6" stroke-linecap="round"/>
                <!-- Galloping Legs -->
                <path class="zyra-deer-legs-b" d="M262 52 L252 65 M266 53 L262 68" stroke="#6B3F20" stroke-width="2.8" stroke-linecap="round"/>
                <path class="zyra-deer-legs-a" d="M280 51 L291 62 M283 50 L295 57" stroke="#6B3F20" stroke-width="2.8" stroke-linecap="round"/>
            </g>
        </svg>
    </div>
</div>

{{-- Floating Interactive Gift Box (Bottom-Left) with "Click Here" Pill --}}
<div class="zyra-xmas-gift-wrap">
    <span class="zyra-xmas-gift-label" aria-hidden="true">Click Here</span>
    <button type="button" class="zyra-xmas-gift-btn" id="zyraXmasGiftBtn"
            data-customer-name="{{ auth()->check() ? auth()->user()->name : '' }}"
            aria-label="Open Festive Surprise Gift" title="Open Festive Gift">
        <svg viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <!-- Box Base -->
            <rect x="10" y="26" width="44" height="28" rx="4" fill="#B91C1C"/>
            <!-- Box Lid -->
            <rect x="7" y="18" width="50" height="10" rx="3" fill="#DC2626"/>
            <!-- Vertical Gold Ribbon -->
            <rect x="28" y="18" width="8" height="36" fill="#F7D060"/>
            <!-- Horizontal Gold Ribbon -->
            <rect x="10" y="36" width="44" height="6" fill="#F7D060"/>
            <!-- Bow Loops -->
            <path d="M32 18 C24 8, 14 10, 18 18 Z" fill="#F7D060"/>
            <path d="M32 18 C40 8, 50 10, 46 18 Z" fill="#F7D060"/>
            <circle cx="32" cy="17" r="3.5" fill="#D4AF37"/>
        </svg>
    </button>
</div>

{{-- Alternating 3D Burst Holiday Greeting Popup --}}
<div class="zyra-xmas-gift-backdrop" id="zyraXmasGiftModal" role="dialog" aria-modal="true" aria-labelledby="zyraXmasGiftTitle">
    <canvas id="zyraBurstCanvas" aria-hidden="true"></canvas>
    <div class="zyra-xmas-gift-card" id="zyraXmasGiftCard">
        <button type="button" class="zyra-xmas-gift-close" id="zyraXmasGiftClose" aria-label="Close">&times;</button>
        <div class="zyra-xmas-gift-emoji" id="zyraXmasGiftEmoji">🎄</div>
        <h3 class="zyra-xmas-gift-title" id="zyraXmasGiftTitle">Happy Christmas!</h3>
        <p class="zyra-xmas-gift-text" id="zyraXmasGiftText">
            Wishing you a joyful, warm, and stylish Christmas season from ZYRA.
        </p>
        <button type="button" class="zyra-xmas-gift-cta" id="zyraXmasGiftOk">Celebrate with ZYRA</button>
    </div>
</div>

<script>
    (function () {
        function initZyraChristmas() {
            // Interactive Gift Box Popup with 3D Burst & Customer Name (alternates: Happy Christmas -> Happy New Year)
            const giftBtn = document.getElementById('zyraXmasGiftBtn');
        const giftModal = document.getElementById('zyraXmasGiftModal');
        const giftCard = document.getElementById('zyraXmasGiftCard');
        const giftClose = document.getElementById('zyraXmasGiftClose');
        const giftOk = document.getElementById('zyraXmasGiftOk');
        const giftEmoji = document.getElementById('zyraXmasGiftEmoji');
        const giftTitle = document.getElementById('zyraXmasGiftTitle');
        const giftText = document.getElementById('zyraXmasGiftText');
        const burstCanvas = document.getElementById('zyraBurstCanvas');

        let clickCount = 0;
        let burstAnimId = null;

        function launch3DBurst() {
            if (!burstCanvas) return;
            const bCtx = burstCanvas.getContext('2d');
            if (!bCtx) return;

            if (burstAnimId) {
                cancelAnimationFrame(burstAnimId);
                burstAnimId = null;
            }

            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            const w = window.innerWidth;
            const h = window.innerHeight;
            burstCanvas.width = Math.floor(w * dpr);
            burstCanvas.height = Math.floor(h * dpr);
            bCtx.setTransform(dpr, 0, 0, dpr, 0, 0);

            const colors = ['#F7D060', '#EF4444', '#22C55E', '#FFFFFF', '#F59E0B', '#EC4899'];
            const particles = [];
            const cx = w / 2;
            const cy = h / 2;

            for (let i = 0; i < 85; i++) {
                const angle = Math.random() * Math.PI * 2;
                const speed = 3 + Math.random() * 9;
                particles.push({
                    x: cx,
                    y: cy,
                    vx: Math.cos(angle) * speed,
                    vy: Math.sin(angle) * speed - 2.5,
                    size: 4 + Math.random() * 6,
                    color: colors[i % colors.length],
                    rot: Math.random() * Math.PI * 2,
                    rotSpeed: (Math.random() - 0.5) * 0.25,
                    life: 1
                });
            }

            function renderBurst() {
                bCtx.clearRect(0, 0, w, h);
                let alive = 0;

                for (let i = 0; i < particles.length; i++) {
                    const p = particles[i];
                    if (p.life <= 0) continue;
                    alive++;
                    p.x += p.vx;
                    p.y += p.vy;
                    p.vy += 0.18; // gravity
                    p.vx *= 0.985;
                    p.rot += p.rotSpeed;
                    p.life -= 0.015;

                    bCtx.save();
                    bCtx.globalAlpha = Math.max(0, p.life);
                    bCtx.translate(p.x, p.y);
                    bCtx.rotate(p.rot);
                    bCtx.fillStyle = p.color;
                    bCtx.fillRect(-p.size / 2, -p.size / 3, p.size, p.size * 0.65);
                    bCtx.restore();
                }

                if (alive > 0 && giftModal.classList.contains('is-open')) {
                    burstAnimId = requestAnimationFrame(renderBurst);
                } else {
                    bCtx.clearRect(0, 0, w, h);
                    burstAnimId = null;
                }
            }

            burstAnimId = requestAnimationFrame(renderBurst);
        }

        function openGiftPopup() {
            if (!giftModal) return;
            clickCount += 1;
            const isNewYear = clickCount % 2 === 0;
            const rawName = (giftBtn && giftBtn.dataset.customerName) ? giftBtn.dataset.customerName.trim() : '';
            const customerSuffix = rawName ? ', ' + rawName : '';

            if (isNewYear) {
                giftEmoji.textContent = '✨🎉🥂';
                giftTitle.textContent = 'Happy New Year' + customerSuffix + '!';
                giftText.textContent = 'Wishing you new beginnings, confidence, and timeless elegance in the year ahead from ZYRA.';
            } else {
                giftEmoji.textContent = '🎄🎁✨';
                giftTitle.textContent = 'Happy Christmas' + customerSuffix + '!';
                giftText.textContent = 'Wishing you warmth, joy, and effortless festive style this Christmas from ZYRA.';
            }

            // Replay 3D pop animation
            if (giftCard) {
                giftCard.classList.remove('zyra-3d-burst');
                void giftCard.offsetWidth;
                giftCard.classList.add('zyra-3d-burst');
            }

            giftModal.classList.add('is-open');
            launch3DBurst();
        }

        function closeGiftPopup() {
            if (giftModal) giftModal.classList.remove('is-open');
            if (burstAnimId) {
                cancelAnimationFrame(burstAnimId);
                burstAnimId = null;
            }
        }

        if (giftBtn) giftBtn.addEventListener('click', openGiftPopup);
        if (giftClose) giftClose.addEventListener('click', closeGiftPopup);
        if (giftOk) giftOk.addEventListener('click', closeGiftPopup);
        if (giftModal) {
            giftModal.addEventListener('click', function (e) {
                if (e.target === giftModal) closeGiftPopup();
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeGiftPopup();
        });

        // Snowfall & Gold Sparkles Canvas + Play/Pause Control
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const canvas = document.getElementById('zyraSnowCanvas');
        const snowToggleBtn = document.getElementById('zyraSnowToggleBtn');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        let width = 0;
        let height = 0;
        let flakes = [];
        let animId = null;
        let isSnowPaused = false;

        try {
            isSnowPaused = localStorage.getItem('zyra_snow_paused') === '1';
        } catch (err) {}

        function updateToggleUI() {
            const btn = document.getElementById('zyraSnowToggleBtn');
            if (!btn) return;
            const icon = btn.querySelector('i');
            if (isSnowPaused) {
                if (icon) icon.className = 'bi bi-play-fill';
                btn.title = 'Play Snow';
                btn.setAttribute('aria-label', 'Play Snow');
                btn.setAttribute('aria-pressed', 'true');
                btn.classList.add('is-paused');
            } else {
                if (icon) icon.className = 'bi bi-pause-fill';
                btn.title = 'Pause Snow';
                btn.setAttribute('aria-label', 'Pause Snow');
                btn.setAttribute('aria-pressed', 'false');
                btn.classList.remove('is-paused');
            }
        }

        function targetFlakeCount() {
            return window.innerWidth < 768 ? 26 : 52;
        }

        function createFlake(randomY) {
            const isGold = Math.random() < 0.25;
            return {
                x: Math.random() * width,
                y: randomY ? Math.random() * height : -14,
                r: isGold ? (2.2 + Math.random() * 2.0) : (3.4 + Math.random() * 3.8),
                speedY: 0.55 + Math.random() * 0.95,
                drift: (Math.random() - 0.5) * 0.35,
                phase: Math.random() * Math.PI * 2,
                opacity: isGold ? (0.55 + Math.random() * 0.35) : (0.72 + Math.random() * 0.25),
                isGold: isGold,
                isCrystal: !isGold && Math.random() < 0.45
            };
        }

        function drawCrystal(x, y, r, opacity) {
            ctx.save();
            ctx.translate(x, y);
            ctx.strokeStyle = 'rgba(255, 255, 255, ' + opacity.toFixed(2) + ')';
            ctx.shadowColor = 'rgba(120, 160, 195, 0.55)';
            ctx.shadowBlur = 4;
            ctx.lineWidth = 1.3;
            for (let a = 0; a < 3; a++) {
                ctx.rotate(Math.PI / 3);
                ctx.beginPath();
                ctx.moveTo(-r, 0);
                ctx.lineTo(r, 0);
                ctx.stroke();
            }
            ctx.restore();
        }

        function resize() {
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            width = window.innerWidth;
            height = window.innerHeight;
            canvas.width = Math.floor(width * dpr);
            canvas.height = Math.floor(height * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            const fCount = targetFlakeCount();
            while (flakes.length < fCount) flakes.push(createFlake(true));
            if (flakes.length > fCount) flakes.length = fCount;
        }

        function tick() {
            ctx.clearRect(0, 0, width, height);

            for (let i = 0; i < flakes.length; i++) {
                const f = flakes[i];
                f.phase += 0.016;
                f.y += f.speedY;
                f.x += f.drift + Math.sin(f.phase) * 0.3;

                if (f.y > height + 12) {
                    flakes[i] = createFlake(false);
                    continue;
                }
                if (f.x > width + 12) f.x = -10;
                if (f.x < -12) f.x = width + 10;

                if (f.isCrystal) {
                    drawCrystal(f.x, f.y, f.r, f.opacity);
                } else {
                    ctx.save();
                    ctx.beginPath();
                    ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                    if (f.isGold) {
                        ctx.fillStyle = 'rgba(212, 175, 55, ' + f.opacity.toFixed(2) + ')';
                        ctx.shadowColor = 'rgba(212, 175, 55, 0.5)';
                        ctx.shadowBlur = 5;
                    } else {
                        ctx.fillStyle = 'rgba(255, 255, 255, ' + f.opacity.toFixed(2) + ')';
                        ctx.shadowColor = 'rgba(130, 165, 195, 0.6)';
                        ctx.shadowBlur = 4;
                    }
                    ctx.fill();
                    ctx.restore();
                }
            }

            animId = requestAnimationFrame(tick);
        }

        function start() {
            canvas.style.display = 'block';
            if (!isSnowPaused && !animId && !document.hidden) {
                animId = requestAnimationFrame(tick);
            }
        }

        function stop(clearCanvas) {
            if (animId) {
                cancelAnimationFrame(animId);
                animId = null;
            }
            if (clearCanvas) {
                ctx.clearRect(0, 0, width, height);
                canvas.style.display = 'none';
            }
        }

        updateToggleUI();
        resize();
        if (isSnowPaused) {
            stop(true);
        } else {
            start();
        }

        if (snowToggleBtn) {
            snowToggleBtn.addEventListener('click', function () {
                isSnowPaused = !isSnowPaused;
                try {
                    localStorage.setItem('zyra_snow_paused', isSnowPaused ? '1' : '0');
                } catch (err) {}
                updateToggleUI();
                if (isSnowPaused) {
                    stop(true);
                } else {
                    start();
                }
            });
        }

        window.addEventListener('resize', resize, { passive: true });
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) stop(false);
            else if (!isSnowPaused) start();
        });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initZyraChristmas);
        } else {
            initZyraChristmas();
        }
    })();
</script>
