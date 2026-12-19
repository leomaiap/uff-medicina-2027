// ============================================================================
// COMPARTILHAMENTO DO EDITAL + MÉTRICAS INTERNAS (PHP + CLARITY + GA4)
// ============================================================================
(function () {
    'use strict';

    const cfg = window.UFF_SITE_CONFIG || {};
    const DEFAULT_SHARE_URL = cfg.shareUrl || 'https://www.medicina.uff.br/editalUnificado/';
    const SHARE_ENDPOINT = cfg.shareEndpoint || 'api/share-count.php';
    const GA4_ID = typeof cfg.ga4MeasurementId === 'string' ? cfg.ga4MeasurementId.trim() : '';

    // Carrega Google Analytics (GA4) automaticamente em produção (ignora localhost/file para não poluir métricas)
    const currentHost = (window.location.hostname || '').toLowerCase();
    const isLocalTestHost = !currentHost || currentHost === 'localhost' || currentHost === '127.0.0.1' || window.location.protocol === 'file:';
    if (!isLocalTestHost && GA4_ID && /^G-[A-Z0-9]+$/i.test(GA4_ID) && typeof window.gtag !== 'function') {
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () { window.dataLayer.push(arguments); };
        window.gtag('js', new Date());
        window.gtag('config', GA4_ID, { anonymize_ip: true });

        let gaLoaded = false;
        const loadGaScript = function () {
            if (gaLoaded) return;
            gaLoaded = true;
            const gaScript = document.createElement('script');
            gaScript.async = true;
            gaScript.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(GA4_ID);
            document.head.appendChild(gaScript);
        };
        const onFirstInteract = function () {
            window.removeEventListener('scroll', onFirstInteract);
            window.removeEventListener('pointerdown', onFirstInteract);
            window.removeEventListener('keydown', onFirstInteract);
            loadGaScript();
        };
        window.addEventListener('scroll', onFirstInteract, { passive: true, once: true });
        window.addEventListener('pointerdown', onFirstInteract, { passive: true, once: true });
        window.addEventListener('keydown', onFirstInteract, { once: true });

        const kickGaIdle = function () {
            if ('requestIdleCallback' in window) {
                requestIdleCallback(loadGaScript, { timeout: 3500 });
            } else {
                setTimeout(loadGaScript, 3000);
            }
        };
        if (document.readyState === 'complete') {
            setTimeout(kickGaIdle, 1800);
        } else {
            window.addEventListener('load', function () { setTimeout(kickGaIdle, 1800); }, { once: true });
        }
    }

    function isLikelyMobileDevice() {
        if (navigator.userAgentData && typeof navigator.userAgentData.mobile === 'boolean') {
            return navigator.userAgentData.mobile;
        }
        return /Android|iPhone|iPad|iPod|IEMobile|Opera Mini/i.test(navigator.userAgent) ||
            (window.matchMedia && window.matchMedia('(pointer: coarse)').matches && window.innerWidth < 1024);
    }

    function resolveSpecialtySlug(specialty, specialtyId) {
        const cleanId = specialtyId ? String(specialtyId).trim() : '';
        if (cleanId) return cleanId;
        const cleanName = specialty ? String(specialty).trim() : '';
        if (!cleanName || !Array.isArray(window.UFF_SPECIALTIES)) return '';
        const norm = (v) => String(v || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
        const target = norm(cleanName);
        const found = window.UFF_SPECIALTIES.find((s) => norm(s.title) === target || norm(s.id) === target);
        return found && found.id ? String(found.id).trim() : '';
    }

    function buildSharePayload(specialty, specialtyId) {
        const cleanSpec = specialty ? String(specialty).trim() : '';
        const slug = resolveSpecialtySlug(cleanSpec, specialtyId);
        let shareUrl = DEFAULT_SHARE_URL;
        if (slug) {
            const sep = shareUrl.includes('?') ? '&' : '?';
            shareUrl = `${shareUrl}${sep}curso=${encodeURIComponent(slug)}`;
        }
        const title = cleanSpec
            ? `Medicina UFF — Especialização em ${cleanSpec} (Edital 2027)`
            : 'Medicina UFF — Edital Unificado 2027 (Pós-Graduação Gratuita)';
        const text = cleanSpec
            ? `Confira o curso gratuito de Especialização em ${cleanSpec} no Edital Unificado 2027 da Faculdade de Medicina da UFF:`
            : 'Confira o Edital Unificado 2027 da Faculdade de Medicina da UFF — 14 cursos gratuitos de Pós-Graduação e Especialização (104+ vagas):';
        return { title, text, url: shareUrl, specialty: cleanSpec, specialtyId: slug };
    }

    function sendMetricBeacon(payloadObj) {
        const host = (window.location.hostname || '').toLowerCase();
        const isStaticPreview = host.endsWith('github.io') || window.location.protocol === 'file:';
        if (!SHARE_ENDPOINT || isStaticPreview) return;

        const body = JSON.stringify(payloadObj);
        try {
            if (navigator.sendBeacon) {
                const blob = new Blob([body], { type: 'application/json' });
                navigator.sendBeacon(SHARE_ENDPOINT, blob);
                return;
            }
        } catch (_) { /* fallback para fetch */ }

        try {
            fetch(SHARE_ENDPOINT, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: body,
                keepalive: true,
                credentials: 'same-origin'
            }).catch(function () {});
        } catch (_) { /* ignore */ }
    }

    function updateFooterVisits(total) {
        const count = Number(total);
        if (!Number.isFinite(count) || count <= 0) return;
        const wrap = document.getElementById('footer-visits-wrap');
        const el = document.getElementById('footer-visits-count');
        if (!wrap || !el) return;
        const formatted = count.toLocaleString('pt-BR');
        el.textContent = formatted + (count === 1 ? ' visita' : ' visitas');
        wrap.hidden = false;
    }

    const VISIT_CTX_STORAGE_KEY = 'uff_med_2027_visit_ctx_v1';

    function loadSavedVisitContext() {
        try {
            const raw = window.sessionStorage.getItem(VISIT_CTX_STORAGE_KEY);
            if (!raw) return {};
            const parsed = JSON.parse(raw);
            return parsed && typeof parsed === 'object' ? parsed : {};
        } catch (_) {
            return {};
        }
    }

    function saveVisitContext(ctx) {
        try {
            window.sessionStorage.setItem(VISIT_CTX_STORAGE_KEY, JSON.stringify(ctx));
        } catch (_) { /* private mode */ }
    }

    function resolveInitialVisitContext() {
        const saved = loadSavedVisitContext();
        const device = isLikelyMobileDevice() ? 'mobile' : 'desktop';
        const ref = typeof document.referrer === 'string' ? document.referrer.slice(0, 260) : '';
        let utmSource = '';
        try {
            const qs = new URLSearchParams(window.location.search || '');
            utmSource = (qs.get('utm_source') || qs.get('origem') || qs.get('ref') || '').trim().slice(0, 64);
        } catch (_) { /* ignore */ }

        let refHost = '';
        try {
            refHost = ref ? new URL(ref).hostname.toLowerCase() : '';
        } catch (_) { /* ignore */ }
        const isExternalRef = Boolean(refHost && refHost !== currentHost);

        const ctx = {
            device: device,
            referrer: isExternalRef ? ref : (typeof saved.referrer === 'string' ? saved.referrer : ref),
            utmSource: utmSource || (typeof saved.utmSource === 'string' ? saved.utmSource : ''),
            visitId: typeof saved.visitId === 'string' ? saved.visitId : ''
        };
        saveVisitContext(ctx);
        return ctx;
    }

    const activeVisitContext = resolveInitialVisitContext();

    // Registra visita da página internamente no servidor PHP (1x por carregamento, sem bloquear render)
    function trackPageVisitInternal() {
        const host = (window.location.hostname || '').toLowerCase();
        const isStaticPreview = host.endsWith('github.io') || window.location.protocol === 'file:';
        if (!SHARE_ENDPOINT || isStaticPreview) return;

        const body = JSON.stringify({
            type: 'visit',
            device: activeVisitContext.device,
            referrer: activeVisitContext.referrer,
            utmSource: activeVisitContext.utmSource
        });

        try {
            fetch(SHARE_ENDPOINT, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: body,
                keepalive: true,
                credentials: 'same-origin'
            })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (data && typeof data.visitId === 'string' && data.visitId) {
                        activeVisitContext.visitId = data.visitId;
                        saveVisitContext(activeVisitContext);
                    }
                    if (data && typeof data.visits === 'number' && data.visits > 0) {
                        updateFooterVisits(data.visits);
                        return;
                    }
                    // Se o POST foi limitado por cooldown rápido (F5), busca apenas o total público
                    return fetch(SHARE_ENDPOINT + '?public=1', { credentials: 'same-origin' })
                        .then(function (r2) { return r2.ok ? r2.json() : null; })
                        .then(function (d2) {
                            if (d2 && typeof d2.visits === 'number') updateFooterVisits(d2.visits);
                        });
                })
                .catch(function () {});
        } catch (_) { /* ignore */ }
    }
    if (document.visibilityState !== 'prerender') {
        trackPageVisitInternal();
    } else {
        document.addEventListener('visibilitychange', function onVis() {
            if (document.visibilityState !== 'prerender') {
                document.removeEventListener('visibilitychange', onVis);
                trackPageVisitInternal();
            }
        });
    }

    // Registra compartilhamento internamente (sem exibir números ao visitante)
    function trackShareInternal(method, source, specialty) {
        const cleanSpec = specialty ? String(specialty).trim() : '';

        // 1. Microsoft Clarity (já ativo no site)
        if (typeof window.clarity === 'function') {
            try {
                window.clarity('set', 'share_method', method);
                window.clarity('set', 'share_source', source);
                if (cleanSpec) window.clarity('set', 'share_specialty', cleanSpec);
                window.clarity('event', 'share_edital');
            } catch (_) { /* ignore */ }
        }

        // 2. Google Analytics 4 (caso gtag esteja ativo)
        if (typeof window.gtag === 'function') {
            try {
                window.gtag('event', 'share', {
                    method: method,
                    content_type: cleanSpec ? 'especialidade' : 'edital',
                    item_id: cleanSpec || 'edital-unificado-2027',
                    share_source: source
                });
            } catch (_) { /* ignore */ }
        }

        // 3. Contador próprio em PHP no servidor de produção (ignora silenciosamente em preview estático)
        sendMetricBeacon({
            type: 'share',
            method: method,
            source: source,
            specialty: cleanSpec
        });
    }

    // Toast discreto de feedback ("Link copiado!")
    let toastTimer = null;
    let toastHideTimer = null;
    function showShareToast(message) {
        const toast = document.getElementById('share-toast');
        if (!toast) return;
        if (toastTimer) clearTimeout(toastTimer);
        if (toastHideTimer) clearTimeout(toastHideTimer);
        toast.textContent = message;
        if (typeof toast.showPopover === 'function') {
            try {
                if (toast.matches(':popover-open')) toast.hidePopover();
                toast.showPopover();
            } catch (_) { /* ignore */ }
        }
        void toast.offsetWidth;
        toast.classList.add('is-visible');
        toastTimer = setTimeout(function () {
            toast.classList.remove('is-visible');
            if (typeof toast.hidePopover === 'function') {
                toastHideTimer = setTimeout(function () {
                    try {
                        if (toast.matches(':popover-open')) toast.hidePopover();
                    } catch (_) { /* ignore */ }
                }, 260);
            }
        }, 2800);
    }

    // Popover de compartilhamento (Nativo <dialog> no top-layer)
    const popover = document.getElementById('share-popover');
    const popoverTitle = document.getElementById('share-popover-title');
    const popoverSubtitle = document.getElementById('share-popover-subtitle');
    const popoverClose = document.getElementById('share-popover-close');
    const copyBtn = document.getElementById('share-opt-copy');
    const copyLabel = document.getElementById('share-opt-copy-label');
    const waLink = document.getElementById('share-opt-whatsapp');
    const tgLink = document.getElementById('share-opt-telegram');
    const mailLink = document.getElementById('share-opt-email');

    let activeShareContext = { source: 'cta', specialty: '' };
    let lastTriggerEl = null;
    let popoverCloseTimer = null;

    function finalizeSharePopoverClose() {
        document.body.classList.remove('share-popover-open');
        const triggerToFocus = lastTriggerEl;
        lastTriggerEl = null;
        if (triggerToFocus && typeof triggerToFocus.focus === 'function') {
            try { triggerToFocus.focus({ preventScroll: true }); } catch (_) {}
        }
    }

    function closeSharePopover() {
        if (!popover || !popover.open) return;
        if (popoverCloseTimer) {
            clearTimeout(popoverCloseTimer);
            popoverCloseTimer = null;
        }
        popover.classList.remove('is-open');
        const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const finish = function () {
            popoverCloseTimer = null;
            if (popover.open) {
                popover.close();
            } else {
                finalizeSharePopoverClose();
            }
        };
        if (reduceMotion) {
            finish();
        } else {
            popoverCloseTimer = setTimeout(finish, 230);
        }
    }

    function openSharePopover(source, specialty, triggerEl, specialtyId) {
        if (!popover) return;
        if (popoverCloseTimer) {
            clearTimeout(popoverCloseTimer);
            popoverCloseTimer = null;
        }
        const payload = buildSharePayload(specialty, specialtyId);
        activeShareContext = {
            source: source || 'cta',
            specialty: payload.specialty || '',
            specialtyId: payload.specialtyId || '',
            url: payload.url || DEFAULT_SHARE_URL
        };
        lastTriggerEl = triggerEl || document.activeElement || null;

        if (popoverTitle) {
            popoverTitle.textContent = payload.specialty
                ? `Compartilhar · ${payload.specialty}`
                : 'Compartilhar edital';
        }
        if (popoverSubtitle) {
            popoverSubtitle.textContent = payload.specialty
                ? 'Envie o link direto desta especialização no Edital Unificado 2027.'
                : 'Envie o Edital Unificado 2027 da FacMed UFF pelo canal de sua preferência.';
        }

        const sep = payload.url.includes('?') ? '&' : '?';
        const waUrl = `${payload.url}${sep}utm_source=whatsapp`;
        const tgUrl = `${payload.url}${sep}utm_source=telegram`;
        const mailUrl = `${payload.url}${sep}utm_source=email`;

        const fullWhatsAppText = `${payload.text} ${waUrl}`;
        if (waLink) {
            waLink.href = 'https://wa.me/?text=' + encodeURIComponent(fullWhatsAppText);
        }
        if (tgLink) {
            tgLink.href = 'https://t.me/share/url?url=' + encodeURIComponent(tgUrl) + '&text=' + encodeURIComponent(payload.text);
        }
        if (mailLink) {
            mailLink.href = 'mailto:?subject=' + encodeURIComponent(payload.title) + '&body=' + encodeURIComponent(payload.text + '\n\n' + mailUrl);
        }
        if (copyLabel) {
            copyLabel.textContent = 'Copiar link';
        }
        if (copyBtn) {
            copyBtn.classList.remove('is-copied');
        }

        document.body.classList.add('share-popover-open');
        if (!popover.open && typeof popover.showModal === 'function') {
            popover.showModal();
        }
        void popover.offsetWidth;
        requestAnimationFrame(function () {
            popover.classList.add('is-open');
        });
    }

    async function copyToClipboard(text) {
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            await navigator.clipboard.writeText(text);
            return;
        }
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
    }

    async function handleShareTrigger(triggerEl) {
        const source = triggerEl.getAttribute('data-share-source') || 'cta';
        const specialty = triggerEl.getAttribute('data-share-specialty') || '';
        const specialtyId = triggerEl.getAttribute('data-share-specialty-id') || '';
        const payload = buildSharePayload(specialty, specialtyId);

        // No celular, usa o menu nativo do sistema (WhatsApp, Instagram, Telegram, etc.)
        if (typeof navigator.share === 'function' && isLikelyMobileDevice()) {
            try {
                await navigator.share({
                    title: payload.title,
                    text: payload.text,
                    url: payload.url
                });
                trackShareInternal('native', source, specialty);
                showShareToast('Obrigado por compartilhar!');
                return;
            } catch (err) {
                // Se o usuário cancelou o menu nativo, apenas encerra sem abrir fallback
                if (err && err.name === 'AbortError') return;
            }
        }

        // No computador (ou fallback), abre o painel limpo de opções
        openSharePopover(source, specialty, triggerEl, specialtyId);
    }

    // Delegação global de cliques para qualquer botão [data-share-trigger] (inclusive injetado no modal)
    document.addEventListener('click', function (ev) {
        const trigger = ev.target && ev.target.closest ? ev.target.closest('[data-share-trigger]') : null;
        if (trigger) {
            ev.preventDefault();
            handleShareTrigger(trigger);
            return;
        }
    });

    if (popover) {
        // Intercepta Esc / closedby="any" para rodar a animação suave de saída
        popover.addEventListener('cancel', function (ev) {
            ev.preventDefault();
            closeSharePopover();
        });
        popover.addEventListener('close', function () {
            popover.classList.remove('is-open');
            finalizeSharePopoverClose();
        });
        // Fallback de light-dismiss para navegadores sem suporte a dialog[closedby="any"] (ex.: Safari)
        if (!('closedBy' in HTMLDialogElement.prototype)) {
            const isOutsideDialog = function (ev) {
                const r = popover.getBoundingClientRect();
                return ev.clientX < r.left || ev.clientX > r.right || ev.clientY < r.top || ev.clientY > r.bottom;
            };
            let pressedOutside = false;
            popover.addEventListener('pointerdown', function (ev) {
                pressedOutside = isOutsideDialog(ev);
            });
            popover.addEventListener('pointerup', function (ev) {
                if (pressedOutside && isOutsideDialog(ev)) {
                    closeSharePopover();
                }
            });
        }
    }

    if (popoverClose) {
        popoverClose.addEventListener('click', closeSharePopover);
    }

    if (waLink) {
        waLink.addEventListener('click', function () {
            trackShareInternal('whatsapp', activeShareContext.source, activeShareContext.specialty);
            closeSharePopover();
        });
    }
    if (tgLink) {
        tgLink.addEventListener('click', function () {
            trackShareInternal('telegram', activeShareContext.source, activeShareContext.specialty);
            closeSharePopover();
        });
    }
    if (mailLink) {
        mailLink.addEventListener('click', function () {
            trackShareInternal('email', activeShareContext.source, activeShareContext.specialty);
            closeSharePopover();
        });
    }
    if (copyBtn) {
        copyBtn.addEventListener('click', async function () {
            try {
                const urlToCopy = activeShareContext.url || DEFAULT_SHARE_URL;
                await copyToClipboard(urlToCopy);
                trackShareInternal('copy', activeShareContext.source, activeShareContext.specialty);
                copyBtn.classList.add('is-copied');
                if (copyLabel) copyLabel.textContent = 'Link copiado!';
                showShareToast(activeShareContext.specialty ? 'Link do curso copiado!' : 'Link do edital copiado!');
                setTimeout(closeSharePopover, 850);
            } catch (_) {
                showShareToast('Não foi possível copiar o link.');
            }
        });
    }

    // =========================================================================
    // BOTÃO FLUTUANTE — APARECE AO CHEGAR EM #cronograma
    // =========================================================================
    const floatingBtn = document.getElementById('floating-share-btn');
    const cronogramaEl = document.getElementById('cronograma');
    const ctaSectionEl = document.getElementById('cta-final');
    const footerEl = document.querySelector('footer.site-footer');

    if (floatingBtn && cronogramaEl) {
        let rafPending = false;

        function updateFloatingVisibility() {
            rafPending = false;
            const vh = window.innerHeight || document.documentElement.clientHeight || 800;
            // Se o modo waiting estiver ativo (#cronograma oculto), usa #faq como referência
            const anchorEl = (cronogramaEl.offsetParent !== null)
                ? cronogramaEl
                : (document.getElementById('faq') || cronogramaEl);
            const rect = anchorEl.getBoundingClientRect();
            const reachedCronograma = rect.top <= vh * 0.65;

            // Oculta a partir do momento em que a chamada final (#cta-final) ou o rodapé entram na tela (e continua oculto até o fim da página)
            const stopEl = ctaSectionEl || footerEl;
            const reachedBottomArea = stopEl
                ? stopEl.getBoundingClientRect().top <= vh * 0.92
                : false;
            const reachedFooter = footerEl
                ? footerEl.getBoundingClientRect().top <= vh
                : false;

            const shouldShow = reachedCronograma && !reachedBottomArea && !reachedFooter;

            floatingBtn.classList.toggle('is-visible', shouldShow);
            floatingBtn.setAttribute('aria-hidden', shouldShow ? 'false' : 'true');
            floatingBtn.tabIndex = shouldShow ? 0 : -1;
        }

        function scheduleFloatingUpdate() {
            if (rafPending) return;
            rafPending = true;
            requestAnimationFrame(updateFloatingVisibility);
        }

        window.addEventListener('scroll', scheduleFloatingUpdate, { passive: true });
        window.addEventListener('resize', scheduleFloatingUpdate, { passive: true });
        scheduleFloatingUpdate();
    }

    // =========================================================================
    // TERMÔMETRO DE INTERESSE POR CURSO (1x POR NAVEGADOR, ATÉ 22/01/2027 16:00h)
    // =========================================================================
    const INTEREST_STORAGE_KEY = 'uff_med_2027_interest_v1';
    const INTEREST_DEADLINE_MS = Date.parse('2027-01-22T16:00:00-03:00');
    const interestBox = document.getElementById('course-interest-box');
    const interestForm = document.getElementById('course-interest-form');
    const interestSelect = document.getElementById('course-interest-select');
    const interestThanks = document.getElementById('course-interest-thanks');
    const interestBg = document.getElementById('course-interest-bg');

    if (interestBox && interestForm && interestSelect && interestThanks) {
        let savedInterest = '';
        try {
            savedInterest = window.localStorage.getItem(INTEREST_STORAGE_KEY) || '';
        } catch (_) { /* private mode */ }

        const isPastDeadline = Number.isFinite(INTEREST_DEADLINE_MS) && Date.now() > INTEREST_DEADLINE_MS;

        if (savedInterest || isPastDeadline) {
            // Oculta definitivamente após o visitante responder ou após o fim das inscrições (22/01/2027 16:00h)
            interestBox.hidden = true;
        } else {
            // Troca a foto cinematográfica de fundo em tempo real conforme o curso escolhido
            interestSelect.addEventListener('change', function () {
                const slug = (interestSelect.value || '').trim();
                if (!slug || !interestBg) return;
                interestBg.src = `assets/img/especialidades/${encodeURIComponent(slug)}.webp`;
            });

            interestForm.addEventListener('submit', function (ev) {
                ev.preventDefault();
                const slug = (interestSelect.value || '').trim();
                if (!slug) {
                    interestSelect.focus();
                    return;
                }
                const selectedOpt = interestSelect.options[interestSelect.selectedIndex];
                const courseLabel = selectedOpt ? selectedOpt.textContent.trim() : slug;

                try {
                    window.localStorage.setItem(INTEREST_STORAGE_KEY, slug);
                } catch (_) { /* ignore */ }

                // Envia para o endpoint interno api/share-count.php (com origem + vínculo à visita)
                sendMetricBeacon({
                    type: 'interest',
                    course: slug,
                    visitId: activeVisitContext.visitId || '',
                    device: activeVisitContext.device || (isLikelyMobileDevice() ? 'mobile' : 'desktop'),
                    referrer: activeVisitContext.referrer || '',
                    utmSource: activeVisitContext.utmSource || ''
                });

                // Também registra no GA4 e Clarity, se ativos
                try {
                    if (typeof window.gtag === 'function') {
                        window.gtag('event', 'course_interest', {
                            course_id: slug,
                            course_name: courseLabel
                        });
                    }
                    if (typeof window.clarity === 'function') {
                        window.clarity('set', 'interest_course', courseLabel);
                        window.clarity('event', 'course_interest');
                    }
                } catch (_) { /* ignore */ }

                interestForm.hidden = true;
                interestThanks.replaceChildren();
                const msgSpan = document.createElement('span');
                msgSpan.textContent = `Obrigado! Interesse em ${courseLabel} registrado.`;
                interestThanks.appendChild(msgSpan);

                if (typeof window.openSpecialtyById === 'function') {
                    const openBtn = document.createElement('button');
                    openBtn.type = 'button';
                    openBtn.className = 'course-interest-open-btn';
                    openBtn.textContent = 'Ver detalhes do curso →';
                    openBtn.addEventListener('click', function () {
                        window.openSpecialtyById(slug, openBtn);
                    });
                    interestThanks.appendChild(openBtn);
                }
                interestThanks.hidden = false;
            });
        }
    }
})();
