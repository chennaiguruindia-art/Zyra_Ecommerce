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

{{-- Floating Interactive Gift Box (Bottom-Left) --}}
<button type="button" class="zyra-xmas-gift-btn" id="zyraXmasGiftBtn" aria-label="Open Festive Surprise Gift" title="Open Festive Gift">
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

{{-- Alternating Holiday Greeting Popup --}}
<div class="zyra-xmas-gift-backdrop" id="zyraXmasGiftModal" role="dialog" aria-modal="true" aria-labelledby="zyraXmasGiftTitle">
    <div class="zyra-xmas-gift-card">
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
        // Interactive Gift Box Popup (alternates: Happy Christmas -> Happy New Year)
        const giftBtn = document.getElementById('zyraXmasGiftBtn');
        const giftModal = document.getElementById('zyraXmasGiftModal');
        const giftClose = document.getElementById('zyraXmasGiftClose');
        const giftOk = document.getElementById('zyraXmasGiftOk');
        const giftEmoji = document.getElementById('zyraXmasGiftEmoji');
        const giftTitle = document.getElementById('zyraXmasGiftTitle');
        const giftText = document.getElementById('zyraXmasGiftText');

        let clickCount = 0;

        function openGiftPopup() {
            if (!giftModal) return;
            clickCount += 1;
            const isNewYear = clickCount % 2 === 0;

            if (isNewYear) {
                giftEmoji.textContent = '✨🎉';
                giftTitle.textContent = 'Happy New Year!';
                giftText.textContent = 'Wishing you new beginnings, confidence, and timeless elegance in the year ahead from ZYRA.';
            } else {
                giftEmoji.textContent = '🎄🎁';
                giftTitle.textContent = 'Happy Christmas!';
                giftText.textContent = 'Wishing you warmth, joy, and effortless festive style this Christmas from ZYRA.';
            }

            giftModal.classList.add('is-open');
        }

        function closeGiftPopup() {
            if (giftModal) giftModal.classList.remove('is-open');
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

        // Snowfall & Gold Sparkles Canvas (No falling Santa caps)
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const canvas = document.getElementById('zyraSnowCanvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        let width = 0;
        let height = 0;
        let flakes = [];
        let animId = null;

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
            if (!animId && !document.hidden) {
                animId = requestAnimationFrame(tick);
            }
        }

        function stop() {
            if (animId) {
                cancelAnimationFrame(animId);
                animId = null;
            }
        }

        resize();
        start();

        window.addEventListener('resize', resize, { passive: true });
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) stop();
            else start();
        });
    })();
</script>
