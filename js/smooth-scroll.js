/**
 * UFF Medicina 2027 - Carregador preguiçoso de bibliotecas de animação (GSAP + ScrollTrigger + Lenis desktop)
 * Evita baixar/executar ~128 KB de JS de scroll antes da primeira interação ou ociosidade pós-load.
 */
(() => {
    'use strict';

    const GSAP_URL = 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js';
    const GSAP_SRI = 'sha384-g4NTh/Iv5PPU4xPyhEWqPcwtNXOvdaDI8LLnyYfyNZOjKJeYQyjzQ9X5275eBjpt';
    const ST_URL = 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js';
    const ST_SRI = 'sha384-Z3REaz79l2IaAZqJsSABtTbhjgOUYyV3p90XNnAPCSHg3EMTz1fouunq9WZRtj3d';
    const LENIS_URL = 'https://unpkg.com/lenis@1.1.20/dist/lenis.min.js';
    const LENIS_SRI = 'sha384-eD5ubmuCcvTdCADWuSchJYE7wcj2nzNr0itbrh6w/KJyBiltSZ8w3VFRBSWu5YQ8';

    const queue = [];
    let motionReady = false;
    let loadStarted = false;

    function loadScript(src, integrity) {
        return new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = src;
            s.async = true;
            if (integrity) {
                s.integrity = integrity;
                s.crossOrigin = 'anonymous';
            }
            s.referrerPolicy = 'no-referrer';
            s.onload = () => resolve();
            s.onerror = () => reject(new Error('Failed to load ' + src));
            document.head.appendChild(s);
        });
    }

    function flushQueueChunked() {
        motionReady = true;
        const runNext = () => {
            if (!queue.length) return;
            const fn = queue.shift();
            try {
                fn();
            } catch (_) { /* ignore */ }
            if (queue.length) {
                setTimeout(runNext, 0);
            }
        };
        runNext();
    }

    function initDesktopLenis() {
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const isCoarsePointer = window.matchMedia('(pointer: coarse)').matches || window.innerWidth < 1024;
        if (prefersReducedMotion || isCoarsePointer || typeof Lenis === 'undefined') {
            window.__lenis = null;
            return;
        }
        const lenis = new Lenis({
            duration: 0.85,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            orientation: 'vertical',
            gestureOrientation: 'vertical',
            smoothWheel: true,
            wheelMultiplier: 1.0,
            touchMultiplier: 1.4,
            syncTouch: false
        });
        window.__lenis = lenis;
        if (typeof gsap !== 'undefined' && typeof ScrollTrigger !== 'undefined') {
            lenis.on('scroll', ScrollTrigger.update);
            gsap.ticker.add((time) => {
                lenis.raf(time * 1000);
            });
            gsap.ticker.lagSmoothing(500, 33);
        }
    }

    function startMotionLoad() {
        if (loadStarted) return;
        loadStarted = true;

        if (typeof gsap !== 'undefined' && typeof ScrollTrigger !== 'undefined') {
            gsap.registerPlugin(ScrollTrigger);
            initDesktopLenis();
            flushQueueChunked();
            return;
        }

        const isDesktopFine = !window.matchMedia('(pointer: coarse)').matches && window.innerWidth >= 1024;
        const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const jobs = [
            loadScript(GSAP_URL, GSAP_SRI).then(() => loadScript(ST_URL, ST_SRI))
        ];
        if (isDesktopFine && !prefersReduced) {
            jobs.push(loadScript(LENIS_URL, LENIS_SRI).catch(() => {}));
        }

        Promise.all(jobs)
            .then(() => {
                if (typeof gsap !== 'undefined' && typeof ScrollTrigger !== 'undefined') {
                    gsap.registerPlugin(ScrollTrigger);
                }
                initDesktopLenis();
                flushQueueChunked();
            })
            .catch(() => {});
    }

    window.__uffWhenMotionReady = function (cb) {
        if (typeof cb !== 'function') return;
        if (motionReady) {
            setTimeout(cb, 0);
        } else {
            queue.push(cb);
        }
    };

    const kickOnInteract = () => {
        window.removeEventListener('scroll', kickOnInteract);
        window.removeEventListener('pointerdown', kickOnInteract);
        window.removeEventListener('touchstart', kickOnInteract);
        window.removeEventListener('mousemove', kickOnInteract);
        window.removeEventListener('keydown', kickOnInteract);
        window.removeEventListener('wheel', kickOnInteract);
        startMotionLoad();
    };
    if ((window.scrollY || window.pageYOffset || 0) > 10) {
        startMotionLoad();
    } else {
        window.addEventListener('scroll', kickOnInteract, { passive: true, once: true });
        window.addEventListener('pointerdown', kickOnInteract, { passive: true, once: true });
        window.addEventListener('touchstart', kickOnInteract, { passive: true, once: true });
        window.addEventListener('mousemove', kickOnInteract, { passive: true, once: true });
        window.addEventListener('keydown', kickOnInteract, { once: true });
        window.addEventListener('wheel', kickOnInteract, { passive: true, once: true });
    }
})();
