document.addEventListener("DOMContentLoaded", () => {
        // 2. RENDERIZAR CARDS COM COR PREDOMINANTE & LOOP CIRCULAR INFINITO
        // -------------------------------------------------------------
        const specTrack = document.getElementById('spec-cards-track');
        let autoCycleTimer = null;
        let isAutoLooping = true;
        let isUserInteracting = false;
        let isTouchActive = false;
        let isCircularReady = false;
        let activeTargetLeft = null;
        let targetResetTimer = null;
        let resumeTimeout = null;
        let wrapTimer = null;

        const BUFFER_LEFT = 4;

        function getCardStep() {
            const firstCard = specTrack ? specTrack.querySelector('.spec-card') : null;
            if (!firstCard) return 320;
            const nextCard = firstCard.nextElementSibling;
            if (nextCard) {
                return nextCard.offsetLeft - firstCard.offsetLeft;
            }
            return firstCard.offsetWidth + 24;
        }

        function getTrackPaddingLeft() {
            if (!specTrack) return 0;
            return parseFloat(getComputedStyle(specTrack).paddingLeft) || 0;
        }

        // Lista circular real com apenas os 14 cards no DOM (sem clonar 3x)
        function rebalanceCircularTrack() {
            if (!isCircularReady || !specTrack || specTrack.children.length < 2) return;
            if (isTouchActive || specTrack.classList.contains('is-dragging')) return;

            const step = getCardStep();
            if (step <= 0) return;

            const padLeft = getTrackPaddingLeft();
            const minScroll = padLeft + (BUFFER_LEFT - 1) * step;
            const maxScroll = padLeft + (BUFFER_LEFT + 1) * step;

            if (specTrack.scrollLeft >= minScroll && specTrack.scrollLeft <= maxScroll) {
                return;
            }

            const prevSnap = specTrack.style.scrollSnapType;
            const prevBehavior = specTrack.style.scrollBehavior;
            specTrack.style.scrollSnapType = 'none';
            specTrack.style.scrollBehavior = 'auto';

            let guard = 0;
            while (specTrack.scrollLeft > maxScroll && guard < specialties.length) {
                const first = specTrack.firstElementChild;
                specTrack.appendChild(first);
                specTrack.scrollLeft -= step;
                if (activeTargetLeft !== null) activeTargetLeft -= step;
                guard++;
            }

            guard = 0;
            while (specTrack.scrollLeft < minScroll && guard < specialties.length) {
                const last = specTrack.lastElementChild;
                specTrack.insertBefore(last, specTrack.firstElementChild);
                specTrack.scrollLeft += step;
                if (activeTargetLeft !== null) activeTargetLeft += step;
                guard++;
            }

            // Garante commit de layout e scrollLeft antes de reativar scroll-snap
            void specTrack.offsetLeft;
            specTrack.style.scrollSnapType = prevSnap;
            specTrack.style.scrollBehavior = prevBehavior;
        }

        function stepCarousel(direction) {
            if (!specTrack || !isCircularReady) return;
            const step = getCardStep();
            const padLeft = getTrackPaddingLeft();

            if (activeTargetLeft === null) {
                rebalanceCircularTrack();
                const slot = Math.round((specTrack.scrollLeft - padLeft) / step);
                activeTargetLeft = padLeft + slot * step;
            }

            let nextLeft = activeTargetLeft + direction * step;
            const maxSafeLeft = specTrack.scrollWidth - specTrack.clientWidth - step * 0.5;
            if (nextLeft < padLeft + step || nextLeft > maxSafeLeft) {
                rebalanceCircularTrack();
                nextLeft = activeTargetLeft + direction * step;
            }

            activeTargetLeft = nextLeft;
            specTrack.scrollTo({ left: activeTargetLeft, behavior: 'smooth' });
            clearTimeout(targetResetTimer);
            targetResetTimer = setTimeout(() => {
                activeTargetLeft = null;
                rebalanceCircularTrack();
            }, 600);
        }

        function advanceCard() {
            stepCarousel(1);
        }

        function startAutoCycle() {
            if (autoCycleTimer) clearInterval(autoCycleTimer);
            autoCycleTimer = setInterval(() => {
                if (isAutoLooping && !isUserInteracting) {
                    advanceCard();
                }
            }, 3200);
        }

        function stopAutoCycle() {
            if (autoCycleTimer) clearInterval(autoCycleTimer);
            autoCycleTimer = null;
        }

        let specImagesHydrated = false;

        function hydrateSpecCardImages() {
            if (!specTrack || specImagesHydrated) return;
            specImagesHydrated = true;

            specTrack.querySelectorAll('img.spec-card-img').forEach((img) => {
                const targetSrc = img.getAttribute('data-src');
                if (targetSrc && !img.getAttribute('src')) {
                    img.setAttribute('src', targetSrc);
                }
                const markLoaded = () => img.classList.add('is-loaded');
                if (img.complete && img.naturalWidth > 0) {
                    markLoaded();
                } else {
                    img.addEventListener('load', markLoaded, { once: true });
                    img.addEventListener('error', markLoaded, { once: true });
                }
            });
        }

        function preloadSpecialtyImagesInBackground() {
            if (!window.__specPreloadStarted) {
                window.__specPreloadStarted = true;
                window.__preloadedSpecImages = window.__preloadedSpecImages || [];

                const uniqueUrls = [...new Set(specialties.map((s) => s.image))];
                uniqueUrls.forEach((url) => {
                    const preImg = new Image();
                    preImg.decoding = 'async';
                    if ('fetchPriority' in preImg) {
                        preImg.fetchPriority = 'low';
                    }
                    const markDomCards = () => {
                        if (!specTrack) return;
                        specTrack.querySelectorAll(`img.spec-card-img[data-src="${url}"]`).forEach((domImg) => {
                            if (!domImg.getAttribute('src')) {
                                domImg.setAttribute('src', url);
                            }
                            domImg.classList.add('is-loaded');
                        });
                    };
                    preImg.onload = () => {
                        if (typeof preImg.decode === 'function') {
                            preImg.decode().then(markDomCards).catch(markDomCards);
                        } else {
                            markDomCards();
                        }
                    };
                    preImg.onerror = markDomCards;
                    preImg.src = url;
                    window.__preloadedSpecImages.push(preImg);
                });
            }
            hydrateSpecCardImages();
        }

        function scheduleSpecialtyPreload() {
            if ('IntersectionObserver' in window && specTrack) {
                const earlyObserver = new IntersectionObserver((entries) => {
                    if (entries.some((e) => e.isIntersecting)) {
                        earlyObserver.disconnect();
                        preloadSpecialtyImagesInBackground();
                    }
                }, { rootMargin: '900px 0px' });
                earlyObserver.observe(specTrack);
            } else {
                const onScroll = () => {
                    window.removeEventListener('scroll', onScroll);
                    preloadSpecialtyImagesInBackground();
                };
                window.addEventListener('scroll', onScroll, { passive: true, once: true });
            }
        }

        function rgbToCardNumColor(rgbStr) {
            const parts = (rgbStr || '').split(',').map((v) => Number(v.trim()) / 255);
            if (parts.length !== 3 || parts.some(Number.isNaN)) return '#34D399';
            const [r, g, b] = parts;
            const max = Math.max(r, g, b);
            const min = Math.min(r, g, b);
            const d = max - min;
            let h = 0;
            if (d !== 0) {
                if (max === r) h = ((g - b) / d + (g < b ? 6 : 0)) * 60;
                else if (max === g) h = ((b - r) / d + 2) * 60;
                else h = ((r - g) / d + 4) * 60;
            }
            const l = (max + min) / 2;
            const s = d === 0 ? 0 : d / (1 - Math.abs(2 * l - 1));
            const targetS = Math.round(Math.min(82, Math.max(58, s * 100)));
            return `hsl(${Math.round(h)}, ${targetS}%, 66%)`;
        }

        function buildSpecialtyCards() {
            if (!specTrack) return;

            // Apenas os 14 cards reais rotacionados em anel circular:
            // os últimos 4 ficam à esquerda do scroll inicial para permitir recuo imediato
            const total = specialties.length;
            const ringOrder = [];
            for (let offset = 0; offset < total; offset++) {
                ringOrder.push((total - BUFFER_LEFT + offset) % total);
            }

            specTrack.innerHTML = ringOrder.map((realIndex) => {
                const spec = specialties[realIndex];
                const numColor = rgbToCardNumColor(spec.rgb);
                return `
                    <div class="spec-card"
                             data-index="${realIndex}"
                             style="--card-rgb: ${spec.rgb}; --card-rgb-dark: ${spec.rgbDark}; --card-num-color: ${numColor};"
                             role="button"
                             tabindex="0"
                             aria-label="Ver detalhes de ${spec.title}">
                        <span class="spec-card-number">${realIndex + 1}</span>
                        ${spec.seal ? `
                        <div class="spec-card-seal" title="${spec.seal.label}">
                            <span class="holo-seal-wrap spec-card-seal-wrap">
                                <img src="${spec.seal.src}" width="64" height="64" alt="${spec.seal.alt}" class="spec-card-seal-img holo-seal-img" loading="lazy" decoding="async">
                                <span class="holo-seal-foil" style="-webkit-mask-image:url('${spec.seal.src}');mask-image:url('${spec.seal.src}')" aria-hidden="true"></span>
                            </span>
                        </div>` : ''}
                        <div class="spec-card-img-wrap">
                            <img data-src="${spec.image}"
                                 width="440"
                                 height="587"
                                 alt="${spec.title} - Faculdade de Medicina da UFF"
                                 class="spec-card-img"
                                 loading="${realIndex < 4 ? 'eager' : 'lazy'}"
                                 decoding="async">
                        </div>
                        <div class="spec-card-gradient"></div>
                        <div class="spec-card-body">
                            <h3 class="spec-card-title">${spec.title}</h3>
                            <p class="spec-card-meta">${spec.vagasShort} • ${spec.duration} • ${spec.hours}</p>
                            <div class="spec-card-btn">
                                <span>Ver Detalhes</span>
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            scheduleSpecialtyPreload();

            // Posiciona no Card #1 (logo após o buffer esquerdo circular) antes de liberar o rebalanceamento
            const alignInitialTrack = () => {
                const step = getCardStep();
                const padLeft = getTrackPaddingLeft();
                const prevSnap = specTrack.style.scrollSnapType;
                const prevBehavior = specTrack.style.scrollBehavior;
                specTrack.style.scrollSnapType = 'none';
                specTrack.style.scrollBehavior = 'auto';
                specTrack.scrollLeft = padLeft + BUFFER_LEFT * step;
                void specTrack.offsetLeft;
                specTrack.style.scrollSnapType = prevSnap;
                specTrack.style.scrollBehavior = prevBehavior;
            };
            alignInitialTrack();
            requestAnimationFrame(() => {
                alignInitialTrack();
                requestAnimationFrame(() => {
                    clearTimeout(wrapTimer);
                    isCircularReady = true;
                });
            });

            // Click & keyboard handler to open specialty modal
            let dragMoved = false;
            specTrack.querySelectorAll('.spec-card').forEach((card) => {
                card.addEventListener('click', () => {
                    if (dragMoved) return;
                    const idx = Number(card.getAttribute('data-index'));
                    openSpecialtyModal(specialties[idx], card);
                });
                card.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        const idx = Number(card.getAttribute('data-index'));
                        openSpecialtyModal(specialties[idx], card);
                    }
                });
            });

            // Prev / Next navigation buttons
            const prevBtn = document.getElementById('spec-prev');
            const nextBtn = document.getElementById('spec-next');
            if (prevBtn) {
                prevBtn.addEventListener('click', () => {
                    isUserInteracting = true;
                    stepCarousel(-1);
                    clearTimeout(resumeTimeout);
                    resumeTimeout = setTimeout(() => { isUserInteracting = false; }, 3500);
                });
            }
            if (nextBtn) {
                nextBtn.addEventListener('click', () => {
                    isUserInteracting = true;
                    stepCarousel(1);
                    clearTimeout(resumeTimeout);
                    resumeTimeout = setTimeout(() => { isUserInteracting = false; }, 3500);
                });
            }

            // Loop Toggle button (sem ponto piscando)
            const loopToggleBtn = document.getElementById('spec-loop-toggle');
            const loopIcon = document.getElementById('loop-icon');
            const loopLabel = document.getElementById('loop-label');
            if (loopToggleBtn) {
                loopToggleBtn.addEventListener('click', () => {
                    isAutoLooping = !isAutoLooping;
                    if (isAutoLooping) {
                        if (loopIcon) {
                            loopIcon.innerHTML = '<rect x="6" y="4" width="4" height="16" rx="1"></rect><rect x="14" y="4" width="4" height="16" rx="1"></rect>';
                        }
                        if (loopLabel) loopLabel.textContent = 'Auto-Loop';
                        startAutoCycle();
                    } else {
                        if (loopIcon) {
                            loopIcon.innerHTML = '<polygon points="6,4 20,12 6,20"></polygon>';
                        }
                        if (loopLabel) loopLabel.textContent = 'Pausado';
                        stopAutoCycle();
                    }
                });
            }

            function scheduleRebalance(delay = 140) {
                clearTimeout(wrapTimer);
                wrapTimer = setTimeout(() => {
                    if (!isTouchActive && !specTrack.classList.contains('is-dragging') && activeTargetLeft === null) {
                        rebalanceCircularTrack();
                    }
                }, delay);
            }

            // Mouse hover / touch pause
            specTrack.addEventListener('mouseenter', () => { isUserInteracting = true; });
            specTrack.addEventListener('mouseleave', () => { isUserInteracting = false; });
            specTrack.addEventListener('wheel', () => {
                activeTargetLeft = null;
                clearTimeout(targetResetTimer);
            }, { passive: true });
            specTrack.addEventListener('touchstart', () => {
                isTouchActive = true;
                isUserInteracting = true;
                activeTargetLeft = null;
                clearTimeout(targetResetTimer);
                clearTimeout(wrapTimer);
            }, { passive: true });
            const handleTouchRelease = () => {
                isTouchActive = false;
                scheduleRebalance(140);
                clearTimeout(resumeTimeout);
                resumeTimeout = setTimeout(() => { isUserInteracting = false; }, 2800);
            };
            specTrack.addEventListener('touchend', handleTouchRelease, { passive: true });
            specTrack.addEventListener('touchcancel', handleTouchRelease, { passive: true });

            // Reequilibra o anel circular quando o scroll assenta
            specTrack.addEventListener('scroll', () => {
                if (!isCircularReady) return;
                if (!isTouchActive && !specTrack.classList.contains('is-dragging')) {
                    scheduleRebalance(140);
                }
            }, { passive: true });
            if ('onscrollend' in window) {
                specTrack.addEventListener('scrollend', () => {
                    if (!isCircularReady) return;
                    if (!isTouchActive && !specTrack.classList.contains('is-dragging')) {
                        activeTargetLeft = null;
                        clearTimeout(targetResetTimer);
                        rebalanceCircularTrack();
                    }
                }, { passive: true });
            }

            let resizeTimer = null;
            window.addEventListener('resize', () => {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(() => {
                    activeTargetLeft = null;
                    rebalanceCircularTrack();
                }, 150);
            }, { passive: true });

            // Mouse drag-to-scroll for desktop
            let isDown = false;
            let startX = 0;
            let scrollLeft = 0;
            specTrack.addEventListener('mousedown', (e) => {
                isDown = true;
                dragMoved = false;
                isUserInteracting = true;
                activeTargetLeft = null;
                clearTimeout(targetResetTimer);
                clearTimeout(wrapTimer);
                specTrack.classList.add('is-dragging');
                startX = e.pageX - specTrack.offsetLeft;
                scrollLeft = specTrack.scrollLeft;
            });
            window.addEventListener('mouseup', () => {
                if (!isDown) return;
                isDown = false;
                specTrack.classList.remove('is-dragging');
                scheduleRebalance(80);
                clearTimeout(resumeTimeout);
                resumeTimeout = setTimeout(() => { isUserInteracting = false; }, 2500);
                setTimeout(() => { dragMoved = false; }, 50);
            });
            specTrack.addEventListener('mousemove', (e) => {
                if (!isDown) return;
                const x = e.pageX - specTrack.offsetLeft;
                const walk = (x - startX) * 1.3;
                if (Math.abs(walk) > 8) {
                    dragMoved = true;
                    e.preventDefault();
                    specTrack.scrollLeft = scrollLeft - walk;
                }
            });

            startAutoCycle();
        }

        // -------------------------------------------------------------
        // 2.1 RODA ORBITAL DE DISCIPLINAS (OPTION WHEEL + SELO FACMED UFF)
        // -------------------------------------------------------------
        function initDisciplinesOptionWheel() {
            const sectionEl = document.getElementById('disciplinas-section');
            const viewportEl = document.getElementById('credits-viewport');
            const wheelEl = document.getElementById('disciplines-wheel');
            const srListEl = document.getElementById('spec-accessible-list');

            if (!wheelEl || !viewportEl || !specialties.length) return;

            const n = specialties.length;
            const SMOOTHING_MS = 410;
            const CURVE = 1;
            const BLUR_STEP = 2;
            const FADE_STEP = 0.25;
            const MIN_OPACITY = 0.05;
            const AUTO_STEP_MS = 2300;

            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const modIdx = (idx) => ((idx % n) + n) % n;
            const lerp = (a, b, t) => a + (b - a) * t;

            // Popula itens da roda orbital
            wheelEl.innerHTML = specialties.map((spec, idx) => `
                <div id="wheel-opt-${idx}"
                     class="option-wheel__item${idx === 0 ? ' option-wheel__item--selected' : ''}"
                     role="option"
                     data-index="${idx}"
                     aria-selected="${idx === 0 ? 'true' : 'false'}">
                    ${spec.title}
                </div>
            `).join('');

            const itemEls = Array.from(wheelEl.querySelectorAll('.option-wheel__item'));
            wheelEl.setAttribute('aria-activedescendant', 'wheel-opt-0');

            // Lista semântica acessível para leitores de tela
            if (srListEl) {
                srListEl.innerHTML = specialties.map((spec, index) => {
                    const isPending = spec.credenciado === 'em_processo';
                    const isCred = !isPending && Boolean(spec.credenciado || spec.seal);
                    const credText = isPending ? 'Em processo de reconhecimento' : (isCred ? 'Sim' : 'Não');
                    return `
                    <li>
                        <strong>${index + 1}. ${spec.title}</strong>: ${spec.vagasShort}. Duração: ${spec.duration} (${spec.hours}). Início: ${spec.inicio}. Credenciado: ${credText}. Pré-requisito: ${spec.prereq}.
                    </li>
                `;
                }).join('');
            }

            let cfg = {
                fontSize: 2.8,
                spacing: 1.05,
                tilt: 7.4,
                cx: -26,
                inset: 338,
                rowH: 47.04,
                tiltRad: (7.4 * Math.PI) / 180,
                R: 364.2,
                emblemSize: 530
            };

            function updateGeometry() {
                const remPx = parseFloat(getComputedStyle(document.documentElement).fontSize) || 16;
                const width = viewportEl.clientWidth || window.innerWidth;

                let fontSize;
                let spacing;
                let tilt;
                let cx;
                let emblemSize;

                if (width >= 1360) {
                    fontSize = 2.8;
                    spacing = 1.05;
                    tilt = 7.4;
                    cx = -26;
                } else if (width >= 1024) {
                    const t = (width - 1024) / (1360 - 1024);
                    fontSize = lerp(1.9, 2.55, t);
                    spacing = lerp(1.08, 1.05, t);
                    tilt = lerp(8.0, 7.4, t);
                    cx = lerp(-24, -26, t);
                } else if (width >= 640) {
                    const t = (width - 640) / (1024 - 640);
                    fontSize = lerp(1.5, 1.85, t);
                    spacing = lerp(1.22, 1.12, t);
                    tilt = lerp(8.8, 8.2, t);
                    cx = lerp(-22, -24, t);
                } else {
                    fontSize = width < 380 ? 1.1 : 1.18;
                    spacing = 1.44;
                    tilt = 9.6;
                    cx = -22;
                }

                const rowH = fontSize * remPx * spacing;
                const tiltRad = (tilt * Math.PI) / 180;
                const R = rowH / tiltRad;

                if (width >= 1024) {
                    const idealCx = width * 0.34 - 300;
                    const maxSafeCx = width - R - 760;
                    cx = Math.round(Math.max(-24, Math.min(idealCx, maxSafeCx)));
                }

                const inset = Math.round(cx + R);

                if (width >= 1360) {
                    emblemSize = 530;
                } else if (width >= 1024) {
                    emblemSize = Math.round(Math.min(510, Math.max(340, R * 1.44)));
                } else if (width >= 640) {
                    emblemSize = Math.round(Math.min(410, Math.max(270, R * 1.4)));
                } else {
                    emblemSize = Math.round(Math.min(228, Math.max(185, R * 1.36)));
                }

                cfg = { fontSize, spacing, tilt, cx, inset, rowH, tiltRad, R, emblemSize };

                viewportEl.style.setProperty('--ow-font-size', `${fontSize.toFixed(3)}rem`);
                viewportEl.style.setProperty('--ow-inset', `${inset}px`);
                viewportEl.style.setProperty('--ow-cx', `${cx.toFixed(1)}px`);
                viewportEl.style.setProperty('--ow-emblem-size', `${emblemSize}px`);
            }

            let pos = 0;
            let target = 0;
            let selectedIdx = 0;
            let rafId = null;
            let lastTime = 0;
            let isInView = true;
            let isHovering = false;
            let isDragging = false;
            let dragStartY = 0;
            let dragStartTarget = 0;
            let dragMoved = false;
            let pauseAutoUntil = 0;

            const isModalOpen = () => Boolean(modal && modal.open);

            function syncSelection(nextIdx) {
                if (nextIdx === selectedIdx) return;
                const prevEl = itemEls[selectedIdx];
                const nextEl = itemEls[nextIdx];
                if (prevEl) {
                    prevEl.classList.remove('option-wheel__item--selected');
                    prevEl.setAttribute('aria-selected', 'false');
                }
                if (nextEl) {
                    nextEl.classList.add('option-wheel__item--selected');
                    nextEl.setAttribute('aria-selected', 'true');
                    wheelEl.setAttribute('aria-activedescendant', nextEl.id);
                }
                selectedIdx = nextIdx;
            }

            function paint(value) {
                const { tiltRad, R } = cfg;
                const wrapped = ((value % n) + n) % n;

                for (let i = 0; i < n; i++) {
                    const el = itemEls[i];
                    if (!el) continue;

                    let d = i - wrapped;
                    if (d > n / 2) d -= n;
                    else if (d < -n / 2) d += n;

                    const absD = Math.abs(d);
                    const steps = absD;
                    let opacity = Math.max(MIN_OPACITY, 1 - steps * FADE_STEP);
                    if (absD > 5.4) {
                        opacity *= Math.max(0, 1 - (absD - 5.4) / 0.9);
                    }

                    if (opacity <= 0.004 || absD > 6.35) {
                        el.style.visibility = 'hidden';
                        el.style.opacity = '0';
                        continue;
                    }

                    const ang = Math.max(-Math.PI / 2, Math.min(Math.PI / 2, d * tiltRad));
                    const y = R * Math.sin(ang);
                    const x = -R * (1 - Math.cos(ang)) * CURVE;
                    const rot = (ang * 180) / Math.PI;
                    const p = Math.max(0, Math.min(1, 1 - steps));

                    el.style.visibility = 'visible';
                    el.style.transform = `translate3d(${x.toFixed(2)}px, ${y.toFixed(2)}px, 0) translateY(-50%) rotate(${rot.toFixed(2)}deg)`;
                    el.style.opacity = opacity.toFixed(3);
                    el.style.setProperty('--ow-p', p.toFixed(3));
                    el.style.zIndex = String(Math.round(50 - steps * 4));
                }

                syncSelection(modIdx(Math.round(value)));
            }

            function stepFrame(now) {
                if (!lastTime) lastTime = now;
                const dt = Math.min(0.05, Math.max(0.001, (now - lastTime) / 1000));
                lastTime = now;

                const diff = target - pos;
                if (prefersReducedMotion || Math.abs(diff) < 0.0008) {
                    pos = target;
                    paint(pos);
                    rafId = null;
                    lastTime = 0;
                    return;
                }

                const tau = SMOOTHING_MS / 1000;
                const k = isDragging ? Math.min(1, dt * 18) : (1 - Math.exp(-dt / tau));
                pos += diff * k;
                paint(pos);

                if (isInView && !document.hidden) {
                    rafId = requestAnimationFrame(stepFrame);
                } else {
                    rafId = null;
                    lastTime = 0;
                }
            }

            function ensureLoop() {
                if (prefersReducedMotion) {
                    pos = target;
                    paint(pos);
                    return;
                }
                if (!rafId && isInView && !document.hidden) {
                    lastTime = 0;
                    rafId = requestAnimationFrame(stepFrame);
                }
            }

            function goToShortestIndex(itemIdx, openModalNow) {
                const curIdx = modIdx(Math.round(target));
                let diff = itemIdx - curIdx;
                if (diff > n / 2) diff -= n;
                else if (diff < -n / 2) diff += n;

                if (diff !== 0) {
                    target = Math.round(target) + diff;
                    ensureLoop();
                }
                pauseAutoUntil = Date.now() + 4500;
                if (openModalNow) {
                    openSpecialtyModal(specialties[itemIdx]);
                }
            }

            // Cliques diretos nas opções da roda -> centraliza e abre o modal de informações
            wheelEl.addEventListener('click', (e) => {
                if (dragMoved) {
                    dragMoved = false;
                    return;
                }
                const item = e.target.closest('.option-wheel__item');
                if (!item) return;
                const idx = Number(item.getAttribute('data-index'));
                if (Number.isNaN(idx)) return;
                goToShortestIndex(idx, true);
            });

            // Arraste vertical direto com mouse/caneta (mantém scroll vertical nativo da página no toque mobile)
            let activePointerId = null;
            let capturedPointer = false;
            wheelEl.addEventListener('pointerdown', (e) => {
                if (e.pointerType === 'touch') return;
                if (e.button && e.button !== 0) return;
                isDragging = true;
                dragMoved = false;
                capturedPointer = false;
                activePointerId = e.pointerId;
                dragStartY = e.clientY;
                dragStartTarget = target;
                pauseAutoUntil = Date.now() + 5000;
            });

            wheelEl.addEventListener('pointermove', (e) => {
                if (!isDragging) return;
                const dy = e.clientY - dragStartY;
                if (!dragMoved && Math.abs(dy) > 5) {
                    dragMoved = true;
                    wheelEl.classList.add('option-wheel--dragging');
                    if (!capturedPointer && activePointerId !== null) {
                        capturedPointer = true;
                        try { wheelEl.setPointerCapture(activePointerId); } catch (_) {}
                    }
                    ensureLoop();
                }
                if (!dragMoved) return;
                target = dragStartTarget - dy / Math.max(20, cfg.rowH);
                pauseAutoUntil = Date.now() + 5000;
                ensureLoop();
            });

            const finishDrag = (e) => {
                if (!isDragging) return;
                isDragging = false;
                wheelEl.classList.remove('option-wheel--dragging');
                if (capturedPointer) {
                    try { wheelEl.releasePointerCapture(e.pointerId); } catch (_) {}
                }
                capturedPointer = false;
                activePointerId = null;
                if (dragMoved) {
                    target = Math.round(target);
                    pauseAutoUntil = Date.now() + 3800;
                    ensureLoop();
                }
                setTimeout(() => { dragMoved = false; }, 40);
            };
            wheelEl.addEventListener('pointerup', finishDrag);
            wheelEl.addEventListener('pointercancel', finishDrag);

            // Teclado acessível (Setas / Enter)
            wheelEl.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown' || e.key === 'ArrowRight') {
                    e.preventDefault();
                    target = Math.round(target) + 1;
                    pauseAutoUntil = Date.now() + 4500;
                    ensureLoop();
                } else if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') {
                    e.preventDefault();
                    target = Math.round(target) - 1;
                    pauseAutoUntil = Date.now() + 4500;
                    ensureLoop();
                } else if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openSpecialtyModal(specialties[selectedIdx]);
                }
            });

            // Pausa elegante durante hover na área de interação
            if (sectionEl) {
                sectionEl.addEventListener('mouseenter', () => { isHovering = true; });
                sectionEl.addEventListener('mouseleave', () => { isHovering = false; });
            }

            // Giro orbital cinematográfico ao chegar na seção e resposta suave ao scroll da página
            let hasPlayedEntrance = false;
            let lastScrollY = window.scrollY;
            let scrollSnapTimer = null;

            const triggerEntranceSpin = () => {
                if (hasPlayedEntrance || prefersReducedMotion) return;
                hasPlayedEntrance = true;
                pos = target - 3.6;
                paint(pos);
                pauseAutoUntil = Date.now() + 2600;
                ensureLoop();
            };

            window.addEventListener('scroll', () => {
                const currentScrollY = window.scrollY;
                const deltaY = currentScrollY - lastScrollY;
                lastScrollY = currentScrollY;

                if (!isInView || prefersReducedMotion || isDragging || isModalOpen()) return;
                if (!hasPlayedEntrance) {
                    const rect = (sectionEl || viewportEl).getBoundingClientRect();
                    if (rect.top < window.innerHeight * 0.88 && rect.bottom > 0) {
                        triggerEntranceSpin();
                        return;
                    }
                }
                if (Math.abs(deltaY) < 1) return;

                target += deltaY * 0.0055;
                pauseAutoUntil = Date.now() + 2600;
                ensureLoop();

                clearTimeout(scrollSnapTimer);
                scrollSnapTimer = setTimeout(() => {
                    if (!isDragging) {
                        target = Math.round(target);
                        ensureLoop();
                    }
                }, 150);
            }, { passive: true });

            // Auto-rotação orbital suave para cima quando visível
            let autoTimer = null;
            if (!prefersReducedMotion) {
                autoTimer = setInterval(() => {
                    if (!isInView || document.hidden || isHovering || isDragging || isModalOpen()) return;
                    if (Date.now() < pauseAutoUntil) return;
                    target = Math.round(target) + 1;
                    ensureLoop();
                }, AUTO_STEP_MS);
            }

            // Pausar rAF quando a seção estiver fora da tela e disparar giro na chegada
            if ('IntersectionObserver' in window) {
                const viewObserver = new IntersectionObserver((entries) => {
                    isInView = entries.some((entry) => entry.isIntersecting);
                    if (isInView) {
                        const rect = (sectionEl || viewportEl).getBoundingClientRect();
                        if (!hasPlayedEntrance && rect.top < window.innerHeight * 0.9 && rect.bottom > 0) {
                            triggerEntranceSpin();
                        } else {
                            paint(pos);
                            if (Math.abs(target - pos) > 0.001) ensureLoop();
                        }
                    } else {
                        hasPlayedEntrance = false;
                        if (rafId) {
                            cancelAnimationFrame(rafId);
                            rafId = null;
                        }
                    }
                }, { rootMargin: '0px' });
                viewObserver.observe(sectionEl || viewportEl);
            }

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden && isInView && Math.abs(target - pos) > 0.001) {
                    ensureLoop();
                }
            });

            // Recalculo geométrico responsivo (ResizeObserver + window resize)
            const handleResize = () => {
                updateGeometry();
                paint(pos);
            };
            if ('ResizeObserver' in window) {
                const ro = new ResizeObserver(handleResize);
                ro.observe(viewportEl);
            } else {
                window.addEventListener('resize', handleResize, { passive: true });
            }

            updateGeometry();
            paint(pos);
        }

        buildSpecialtyCards();
        initDisciplinesOptionWheel();

        // -------------------------------------------------------------
        // 3. MODAL DE DETALHES DA ESPECIALIDADE (TELA CHEIA + NAVEGAÇÃO)
        // -------------------------------------------------------------
        const modal = document.getElementById('specialty-modal');
        const modalPanel = document.getElementById('specialty-modal-panel');
        const modalContent = document.getElementById('modal-content');
        const modalClose = document.getElementById('modal-close');
        const modalPrevBtn = document.getElementById('modal-prev');
        const modalNextBtn = document.getElementById('modal-next');
        const modalSidePrevBtn = document.getElementById('modal-side-prev');
        const modalSideNextBtn = document.getElementById('modal-side-next');
        const modalCounter = document.getElementById('modal-counter');
        let lastModalTrigger = null;
        let modalCloseTimer = null;
        let modalResumeTimer = null;
        let modalSwitchTimer = null;
        let currentModalIdx = 0;

        function setModalOriginFromElement(sourceEl) {
            if (!modalPanel) return;
            if (sourceEl && typeof sourceEl.getBoundingClientRect === 'function') {
                const rect = sourceEl.getBoundingClientRect();
                const vw = window.innerWidth || 1280;
                const vh = window.innerHeight || 800;
                const cardCx = rect.left + rect.width / 2;
                const cardCy = rect.top + rect.height / 2;
                const dx = Math.max(-90, Math.min(90, Math.round((cardCx - vw / 2) * 0.22)));
                const dy = Math.max(-52, Math.min(52, Math.round((cardCy - vh / 2) * 0.18)));
                modalPanel.style.setProperty('--modal-origin-x', `${dx}px`);
                modalPanel.style.setProperty('--modal-origin-y', `${dy}px`);
            } else {
                modalPanel.style.setProperty('--modal-origin-x', '0px');
                modalPanel.style.setProperty('--modal-origin-y', '24px');
            }
        }

        function updateModalNavControls(specIdx) {
            const total = specialties.length;
            const prevIdx = (specIdx - 1 + total) % total;
            const nextIdx = (specIdx + 1) % total;
            const prevTitle = specialties[prevIdx] ? specialties[prevIdx].title : 'Disciplina anterior';
            const nextTitle = specialties[nextIdx] ? specialties[nextIdx].title : 'Próxima disciplina';

            if (modalCounter) {
                modalCounter.textContent = `${specIdx + 1} / ${total}`;
            }
            [modalPrevBtn, modalSidePrevBtn].forEach((btn) => {
                if (!btn) return;
                btn.title = `Anterior: ${prevTitle}`;
                btn.setAttribute('aria-label', `Disciplina anterior: ${prevTitle}`);
            });
            [modalNextBtn, modalSideNextBtn].forEach((btn) => {
                if (!btn) return;
                btn.title = `Próxima: ${nextTitle}`;
                btn.setAttribute('aria-label', `Próxima disciplina: ${nextTitle}`);
            });
        }

        function renderSpecialtyModalContent(spec, specIdx) {
            const specNum = specIdx >= 0 ? specIdx + 1 : '';
            const accentColor = rgbToCardNumColor(spec.rgb);

            modalPanel.style.setProperty('--modal-rgb', spec.rgb || '15, 54, 85');
            modalPanel.style.setProperty('--modal-rgb-dark', spec.rgbDark || '9, 34, 56');
            modalPanel.style.setProperty('--modal-accent', accentColor);
            updateModalNavControls(specIdx >= 0 ? specIdx : 0);

            if (typeof window.clarity === 'function') {
                window.clarity('set', 'especialidade', spec.title);
                window.clarity('event', 'abrir_especialidade');
            }

            const siteCfg = window.UFF_SITE_CONFIG || {};
            const isPublished = Boolean(siteCfg.editalPublicado);
            const editalUrl = siteCfg.editalUrl || 'https://editais.uff.br/11855';
            const modalEyebrow = isPublished
                ? 'Edital Unificado CMM 01/2026 · Turmas 2027'
                : 'Minuta CMM 01/2026 · Turmas 2027';

            const showDetailedVagas = Boolean(spec.vagas && spec.vagas !== spec.vagasShort && spec.vagas.length > 34);
            const primaryVagasLabel = showDetailedVagas ? spec.vagasShort : (spec.vagas || spec.vagasShort);

            const safeSpecTitle = String(spec.title || '').replace(/"/g, '&quot;');
            const safeSpecId = String(spec.id || '').replace(/"/g, '&quot;');
            const shareIconSvg = `
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/>
                    <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
                </svg>`;

            const inscricaoHref = safeSpecId === 'gerontologia' ? '#inscricao/gerontologia' : '#inscricao';
            const modalActionsHtml = isPublished
                ? `
                    <a href="${inscricaoHref}" data-open-inscricao data-inscricao-course="${safeSpecId}" class="spec-modal-cta-primary">
                        <span>Inscrever-se neste curso</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M13 5l7 7-7 7"/>
                        </svg>
                    </a>
                    <a href="${editalUrl}" target="_blank" rel="noopener noreferrer" class="spec-modal-cta-secondary">
                        <span>Consultar Edital Oficial</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M7 17L17 7M9 7h8v8"/>
                        </svg>
                    </a>
                    <button type="button" class="spec-modal-cta-secondary spec-modal-share-btn" data-share-trigger data-share-source="modal" data-share-specialty="${safeSpecTitle}" data-share-specialty-id="${safeSpecId}">
                        ${shareIconSvg}
                        <span>Compartilhar curso</span>
                    </button>
                    <a href="mailto:concursos.cmm@id.uff.br" class="spec-modal-cta-secondary">
                        concursos.cmm@id.uff.br
                    </a>`
                : `
                    <button type="button" id="modal-waitlist-btn" class="spec-modal-cta-primary">
                        <span>Avise-me sobre este curso</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M13 5l7 7-7 7"/>
                        </svg>
                    </button>
                    <button type="button" class="spec-modal-cta-secondary spec-modal-share-btn" data-share-trigger data-share-source="modal" data-share-specialty="${safeSpecTitle}" data-share-specialty-id="${safeSpecId}">
                        ${shareIconSvg}
                        <span>Compartilhar curso</span>
                    </button>
                    <a href="${editalUrl}" target="_blank" rel="noopener noreferrer" class="spec-modal-cta-secondary">
                        Portal de Editais da UFF
                    </a>`;

            modalContent.innerHTML = `
                <div class="spec-modal-layout">
                    <div class="spec-modal-media">
                        ${specNum ? `<span class="spec-modal-number" aria-hidden="true">${specNum}</span>` : ''}
                        <img src="${spec.image}" width="440" height="587" alt="${spec.title} - Faculdade de Medicina da UFF" class="spec-modal-hero-img">
                        <div class="spec-modal-hero-gradient" aria-hidden="true"></div>
                    </div>
                    <div class="spec-modal-hero-content">
                        <p class="spec-modal-eyebrow">${modalEyebrow}</p>
                        <h2 id="spec-modal-title" class="spec-modal-title">${spec.fullTitle || spec.title}</h2>
                    </div>

                    <div class="spec-modal-body">
                    <div class="spec-modal-body-inner">
                        <div class="spec-modal-stats">
                            <div class="spec-modal-stat">
                                <span class="spec-modal-stat-label">Vagas</span>
                                <span class="spec-modal-stat-value">${primaryVagasLabel}</span>
                            </div>
                            <div class="spec-modal-stat">
                                <span class="spec-modal-stat-label">Duração</span>
                                <span class="spec-modal-stat-value">${spec.duration}</span>
                            </div>
                            <div class="spec-modal-stat">
                                <span class="spec-modal-stat-label">Carga horária</span>
                                <span class="spec-modal-stat-value">${spec.hours}</span>
                            </div>
                            <div class="spec-modal-stat">
                                <span class="spec-modal-stat-label">Início</span>
                                <span class="spec-modal-stat-value">${spec.inicio}</span>
                            </div>
                        </div>

                        ${spec.seal ? `
                        <a href="${spec.seal.url}" target="_blank" rel="noopener noreferrer" class="modal-seal-banner holo-card" data-holo-tilt>
                            <span class="holo-card-sheen" aria-hidden="true"></span>
                            <span class="holo-seal-wrap modal-seal-wrap">
                                <img src="${spec.seal.src}" width="64" height="64" alt="${spec.seal.alt}" class="modal-seal-img holo-seal-img">
                                <span class="holo-seal-foil" style="-webkit-mask-image:url('${spec.seal.src}');mask-image:url('${spec.seal.src}')" aria-hidden="true"></span>
                            </span>
                            <div class="modal-seal-text">
                                <span class="modal-seal-eyebrow">${spec.seal.eyebrow || 'Reconhecimento oficial'}</span>
                                <strong class="modal-seal-title">${spec.seal.title || spec.seal.label}</strong>
                                <span class="modal-seal-link">${spec.seal.linkText || 'Consultar credenciamento no portal oficial'}</span>
                            </div>
                        </a>` : ''}

                        <div class="spec-modal-stages">
                            <div class="spec-modal-stage">
                                <span class="spec-modal-label">1ª Etapa · Prova escrita</span>
                                <span class="spec-modal-value">${spec.stage1}</span>
                            </div>
                            <div class="spec-modal-stage">
                                <span class="spec-modal-label">2ª Etapa</span>
                                <span class="spec-modal-value">${spec.stage2}</span>
                            </div>
                        </div>

                        <div class="spec-modal-list">
                            ${showDetailedVagas ? `
                            <div class="spec-modal-row">
                                <span class="spec-modal-label">Distribuição de vagas</span>
                                <span class="spec-modal-value">${spec.vagas}</span>
                            </div>` : ''}
                            ${spec.schedule ? `
                            <div class="spec-modal-row">
                                <span class="spec-modal-label">Horário e modalidade</span>
                                <span class="spec-modal-value">${spec.schedule}</span>
                            </div>` : ''}
                            <div class="spec-modal-row">
                                <span class="spec-modal-label">Pré-requisito</span>
                                <span class="spec-modal-value">${spec.prereq}</span>
                            </div>
                            <div class="spec-modal-row">
                                <span class="spec-modal-label">Turma mínima</span>
                                <span class="spec-modal-value">${spec.minAlunos}</span>
                            </div>
                            <div class="spec-modal-row">
                                <span class="spec-modal-label">Diploma obtido no exterior</span>
                                <span class="spec-modal-value">${spec.revalidacao}</span>
                            </div>
                            ${(() => {
                                const isPending = spec.credenciado === 'em_processo';
                                const isCred = !isPending && Boolean(spec.credenciado || spec.seal);
                                const credStatusLabel = isPending ? 'Em processo' : (isCred ? 'Sim' : 'Não');
                                const stateClass = isPending ? 'is-pending' : (isCred ? 'is-yes' : 'is-no');
                                const statusDesc = (spec.credenciamentoStatus || '').trim();
                                const credDetail = statusDesc
                                    ? `<span class="spec-cred-note">— ${statusDesc}</span>`
                                    : (isCred && spec.seal && spec.seal.label ? `<span class="spec-cred-note">— ${spec.seal.label}</span>` : '');
                                const howToText = (spec.comoCredenciar || '').trim();
                                return `
                            <div class="spec-modal-row">
                                <span class="spec-modal-label">Credenciado?</span>
                                <span class="spec-modal-value spec-cred-row">
                                    <strong class="spec-cred-status ${stateClass}">${credStatusLabel}</strong>
                                    ${credDetail}
                                </span>
                                <span class="spec-cred-source">Informação prestada pela coordenação do curso.</span>
                            </div>${isCred && howToText ? `
                            <div class="spec-modal-row">
                                <span class="spec-modal-label">Obtenção do título de especialista</span>
                                <span class="spec-modal-value">${howToText}</span>
                            </div>` : ''}`;
                            })()}
                        </div>

                        ${spec.syllabus ? (() => {
                            const topics = Array.isArray(spec.syllabus.topics) ? spec.syllabus.topics : [];
                            const refs = Array.isArray(spec.syllabus.references) ? spec.syllabus.references : [];
                            const isGrouped = topics.length > 0 && typeof topics[0] === 'object' && topics[0] !== null;
                            const totalTopics = isGrouped
                                ? topics.reduce((sum, g) => sum + (Array.isArray(g.items) ? g.items.length : 0), 0)
                                : topics.length;
                            const topicsHtml = isGrouped
                                ? topics.map((g) => `
                                    <div class="spec-modal-syllabus-group">
                                        <p class="spec-modal-syllabus-group-title">${g.group}</p>
                                        <ul class="spec-modal-syllabus-topics">
                                            ${(g.items || []).map((item, idx) => `<li><span class="spec-modal-syllabus-idx">${idx + 1}.</span><span>${item}</span></li>`).join('')}
                                        </ul>
                                    </div>
                                `).join('')
                                : `
                                    <ul class="spec-modal-syllabus-topics">
                                        ${topics.map((item, idx) => `<li><span class="spec-modal-syllabus-idx">${idx + 1}.</span><span>${item}</span></li>`).join('')}
                                    </ul>
                                `;
                            const refsHtml = refs.length
                                ? `
                                    <p class="spec-modal-syllabus-section-title">Referências bibliográficas</p>
                                    <ul class="spec-modal-syllabus-refs">
                                        ${refs.map((ref) => `<li>${ref}</li>`).join('')}
                                    </ul>
                                `
                                : '';
                            return `
                            <div class="spec-modal-syllabus" id="modal-syllabus-box">
                                <button type="button" class="spec-modal-syllabus-trigger" id="modal-syllabus-trigger" aria-expanded="false" aria-controls="modal-syllabus-panel">
                                    <span class="spec-modal-syllabus-heading">
                                        <span class="spec-modal-syllabus-title">Conteúdo programático e referências</span>
                                        <span class="spec-modal-syllabus-sub">${isPublished ? 'Anexo III do Edital' : 'Anexo III da Minuta'} · ${totalTopics} ${totalTopics === 1 ? 'tema' : 'temas'}</span>
                                    </span>
                                    <svg class="spec-modal-syllabus-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M6 9l6 6 6-6"/>
                                    </svg>
                                </button>
                                <div class="spec-modal-syllabus-collapse" id="modal-syllabus-panel">
                                    <div class="spec-modal-syllabus-inner">
                                        <div class="spec-modal-syllabus-content">
                                            <p class="spec-modal-syllabus-section-title">Temas da prova escrita</p>
                                            ${topicsHtml}
                                            ${refsHtml}
                                        </div>
                                    </div>
                                </div>
                            </div>`;
                        })() : ''}

                        <div class="spec-modal-footer">
                            ${modalActionsHtml}
                        </div>
                    </div>
                </div>
                </div>
            `;

            modalContent.scrollTop = 0;

            const syllabusBox = document.getElementById('modal-syllabus-box');
            const syllabusTrigger = document.getElementById('modal-syllabus-trigger');
            if (syllabusBox && syllabusTrigger) {
                syllabusTrigger.onclick = () => {
                    const expanded = syllabusBox.classList.toggle('is-expanded');
                    syllabusTrigger.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                    if (expanded) {
                        if (typeof window.clarity === 'function') {
                            window.clarity('event', 'ver_conteudo_programatico');
                        }
                        setTimeout(() => {
                            try { syllabusBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); } catch (_) {}
                        }, 180);
                    }
                };
            }

            const waitlistBtn = document.getElementById('modal-waitlist-btn');
            if (waitlistBtn) {
                waitlistBtn.onclick = () => {
                    closeSpecialtyModal({ restoreFocus: false, resumeDelay: 600 });
                    if (typeof window.selectWaitlistSpecialty === 'function') {
                        setTimeout(() => window.selectWaitlistSpecialty(spec.id), 220);
                    }
                };
            }
        }

        function syncCourseUrlParam(specId) {
            if (typeof window.history === 'undefined' || typeof window.history.replaceState !== 'function') return;
            try {
                const url = new URL(window.location.href);
                if (specId) {
                    url.searchParams.set('curso', specId);
                } else {
                    url.searchParams.delete('curso');
                    url.searchParams.delete('especialidade');
                }
                const nextUrl = url.pathname + (url.search ? url.search : '') + (url.hash || '');
                window.history.replaceState(null, '', nextUrl);
            } catch (_) { /* ignore file:// or restricted origins */ }
        }

        function findSpecialtyBySlug(rawValue) {
            const raw = String(rawValue || '').trim();
            if (!raw) return null;
            const norm = (v) => String(v || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
            const target = norm(raw);
            if (!target) return null;
            return specialties.find((s) =>
                s.id === raw ||
                norm(s.id) === target ||
                norm(s.title) === target
            ) || null;
        }

        function navigateSpecialtyModal(delta) {
            if (!modal || !modal.classList.contains('is-open') || !modalContent) return;
            const total = specialties.length;
            if (!total) return;

            clearTimeout(modalSwitchTimer);
            const nextIdx = (currentModalIdx + delta + total) % total;
            currentModalIdx = nextIdx;
            if (specialties[nextIdx] && specialties[nextIdx].id) {
                syncCourseUrlParam(specialties[nextIdx].id);
            }

            const outClass = delta > 0 ? 'is-switching-next' : 'is-switching-prev';
            const inClass = delta > 0 ? 'is-switching-prev' : 'is-switching-next';

            modalContent.classList.remove('is-switching-next', 'is-switching-prev');
            modalContent.classList.add(outClass);

            modalSwitchTimer = setTimeout(() => {
                renderSpecialtyModalContent(specialties[nextIdx], nextIdx);
                modalContent.classList.remove(outClass);
                modalContent.classList.add(inClass);
                void modalContent.offsetWidth;
                requestAnimationFrame(() => {
                    modalContent.classList.remove(inClass);
                });
            }, 150);
        }

        function finalizeSpecialtyModalClose(options = {}) {
            const { restoreFocus = true, resumeDelay = 1200 } = options;
            syncCourseUrlParam('');
            if (window.__lenis && typeof window.__lenis.start === 'function') {
                window.__lenis.start();
            }

            const triggerToFocus = lastModalTrigger;
            lastModalTrigger = null;
            if (restoreFocus && triggerToFocus && typeof triggerToFocus.focus === 'function') {
                try { triggerToFocus.focus({ preventScroll: true }); } catch (_) {}
            }

            clearTimeout(modalResumeTimer);
            modalResumeTimer = setTimeout(() => {
                isUserInteracting = false;
            }, resumeDelay);
        }

        function closeSpecialtyModal(options = {}) {
            if (!modal || !modal.open) return;

            clearTimeout(modalCloseTimer);
            clearTimeout(modalResumeTimer);
            clearTimeout(modalSwitchTimer);

            modal.classList.remove('is-open');
            const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const finish = () => {
                modalCloseTimer = null;
                if (modal.open) {
                    modal._closeOptions = options;
                    modal.close();
                } else {
                    finalizeSpecialtyModalClose(options);
                }
            };

            if (reduceMotion) {
                finish();
            } else {
                modalCloseTimer = setTimeout(finish, 260);
            }
        }

        function openSpecialtyModal(spec, sourceEl = null) {
            if (!modal || !modalPanel || !modalContent || !spec) return;

            clearTimeout(modalCloseTimer);
            clearTimeout(modalResumeTimer);
            clearTimeout(modalSwitchTimer);
            isUserInteracting = true;
            lastModalTrigger = sourceEl || document.activeElement;

            const specIdx = specialties.indexOf(spec);
            currentModalIdx = specIdx >= 0 ? specIdx : 0;

            setModalOriginFromElement(sourceEl);
            modalContent.classList.remove('is-switching-next', 'is-switching-prev');
            renderSpecialtyModalContent(spec, currentModalIdx);
            if (spec.id) {
                syncCourseUrlParam(spec.id);
            }

            if (window.__lenis && typeof window.__lenis.stop === 'function') {
                window.__lenis.stop();
            }

            if (!modal.open && typeof modal.showModal === 'function') {
                modal.showModal();
            }

            // Force reflow so open transition always plays smoothly from origin
            void modalPanel.offsetWidth;
            requestAnimationFrame(() => {
                modal.classList.add('is-open');
            });

            if (modalPanel && typeof modalPanel.focus === 'function') {
                modalPanel.setAttribute('tabindex', '-1');
                setTimeout(() => {
                    try { modalPanel.focus({ preventScroll: true }); } catch (_) {}
                }, 120);
            }
        }

        window.openSpecialtyById = (specId, sourceEl = null) => {
            const match = findSpecialtyBySlug(specId);
            if (match) openSpecialtyModal(match, sourceEl);
        };

        if (modalClose) {
            modalClose.onclick = () => closeSpecialtyModal();
        }
        [modalPrevBtn, modalSidePrevBtn].forEach((btn) => {
            if (btn) btn.onclick = () => navigateSpecialtyModal(-1);
        });
        [modalNextBtn, modalSideNextBtn].forEach((btn) => {
            if (btn) btn.onclick = () => navigateSpecialtyModal(1);
        });
        if (modal) {
            modal.addEventListener('cancel', (e) => {
                e.preventDefault();
                closeSpecialtyModal();
            });
            modal.addEventListener('close', () => {
                modal.classList.remove('is-open');
                const opts = modal._closeOptions || {};
                modal._closeOptions = null;
                finalizeSpecialtyModalClose(opts);
            });
            if (!('closedBy' in HTMLDialogElement.prototype)) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) {
                        closeSpecialtyModal();
                    }
                });
            }
        }
        document.addEventListener('keydown', (e) => {
            if (!modal || !modal.open || !modal.classList.contains('is-open')) return;
            const shareDlg = document.getElementById('share-popover');
            if (shareDlg && shareDlg.open) return;
            if (e.key === 'ArrowRight') {
                e.preventDefault();
                navigateSpecialtyModal(1);
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                navigateSpecialtyModal(-1);
            }
        });

        // Deep link: abre automaticamente a ficha do curso quando a URL traz ?curso=<slug> ou #curso=<slug>
        try {
            const params = new URLSearchParams(window.location.search || '');
            let requestedCourse = params.get('curso') || params.get('especialidade') || '';
            if (!requestedCourse && window.location.hash && window.location.hash.startsWith('#curso=')) {
                requestedCourse = decodeURIComponent(window.location.hash.slice('#curso='.length));
            }
            const deepLinkedSpec = findSpecialtyBySlug(requestedCourse);
            if (deepLinkedSpec) {
                requestAnimationFrame(() => {
                    openSpecialtyModal(deepLinkedSpec, null);
                });
            }
        } catch (_) { /* ignore */ }

        // -------------------------------------------------------------
});
