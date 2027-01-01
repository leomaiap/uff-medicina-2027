/* ==============================================================
   VIEW INTERMEDIÁRIA DE INSCRIÇÃO (SPA — #inscricao / #inscricao/gerontologia)
   Edital Unificado CMM nº 01/2026 — Faculdade de Medicina da UFF (Turma 2027)
   ============================================================== */
(() => {
    'use strict';

    const PASUFF_BASE_URL = 'https://app.uff.br/pasuff/pagamentos_pag_tesouro/new?servico_id=';
    const PASUFF_FALLBACK_URL = 'https://app.uff.br/pasuff/servicos/por_area?area=23';

    // 14 cursos oficiais em ordem alfabética (nomes exatos do Edital CMM 01/2026)
    const INSCRICAO_COURSES = [
        { specialtyId: 'analises-clinicas', name: 'Análises Clínicas', servicoId: 158 },
        { specialtyId: 'anestesiologia', name: 'Anestesiologia', servicoId: 161 },
        { specialtyId: 'cardiologia', name: 'Cardiologia', servicoId: 162 },
        { specialtyId: 'dermatologia', name: 'Dermatologia', servicoId: 157 },
        { specialtyId: 'gastroenterologia', name: 'Gastroenterologia', servicoId: 168 },
        { specialtyId: 'gerontologia', name: 'Gerontologia e Geriatria Interdisciplinar', hasCategories: true },
        { specialtyId: 'hematologia', name: 'Hematologia Clínica', servicoId: 163 },
        { specialtyId: 'neurologia', name: 'Neurologia', servicoId: 169 },
        { specialtyId: 'otorrinolaringologia', name: 'Otorrinolaringologia', servicoId: 160 },
        { specialtyId: 'pediatria', name: 'Pediatria', servicoId: 159 },
        { specialtyId: 'pneumologia', name: 'Pneumologia', servicoId: 165 },
        { specialtyId: 'psiquiatria', name: 'Psiquiatria', servicoId: 154 },
        { specialtyId: 'radiologia', name: 'Radiologia', servicoId: 164 },
        { specialtyId: 'radiologia-toracica', name: 'Radiologia e Diagnóstico por Imagem do Tórax', servicoId: 202 },
    ];

    // 10 categorias profissionais da Gerontologia e Geriatria Interdisciplinar
    const GERONTOLOGIA_CATEGORIES = [
        { name: 'Médico', servicoId: 170 },
        { name: 'Fisioterapia', servicoId: 166 },
        { name: 'Educação Física', servicoId: 167 },
        { name: 'Enfermagem', servicoId: 372 },
        { name: 'Farmácia', servicoId: 373 },
        { name: 'Nutrição', servicoId: 375 },
        { name: 'Fonoaudiologia', servicoId: 377 },
        { name: 'Terapia Ocupacional', servicoId: 378 },
        { name: 'Serviço Social', servicoId: 379 },
        { name: 'Demais profissões', servicoId: 380 },
    ];

    /**
     * Reutiliza a mesma derivação de cor de destaque da landing (rgbToCardNumColor)
     * com luminosidade garantida para contraste WCAG AA (>= 6:1 sobre o fundo escuro do card).
     */
    function deriveSpecialtyAccent(rgbStr) {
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
        return `hsl(${Math.round(h)}, ${targetS}%, 70%)`;
    }

    function getSpecialtyTheme(specialtyId) {
        const list = typeof specialties !== 'undefined' && Array.isArray(specialties) ? specialties : [];
        const match = list.find((item) => item && item.id === specialtyId);
        const rgb = match && match.rgb ? match.rgb : '0, 104, 67';
        const rgbDark = match && match.rgbDark ? match.rgbDark : '8, 56, 43';
        return {
            rgb,
            rgbDark,
            accent: deriveSpecialtyAccent(rgb),
        };
    }

    function trackInscricaoEvent(eventName, params) {
        try {
            if (typeof window.gtag === 'function') {
                window.gtag('event', eventName, params || {});
            }
            if (typeof window.clarity === 'function') {
                window.clarity('event', eventName);
            }
        } catch {
            // Silencioso se telemetria não estiver carregada
        }
    }

    function initInscricaoView() {
        const viewEl = document.getElementById('inscricao-view');
        const coursesStage = document.getElementById('inscricao-stage-courses');
        const gerontoStage = document.getElementById('inscricao-stage-gerontologia');
        const coursesGrid = document.getElementById('inscricao-courses-grid');
        const gerontoGrid = document.getElementById('inscricao-gerontologia-grid');
        const backToLandingBtn = document.getElementById('inscricao-back-landing');
        const backToCoursesBtn = document.getElementById('inscricao-back-courses');
        const mainHeading = document.getElementById('inscricao-heading');
        const gerontoHeading = document.getElementById('inscricao-geronto-heading');
        const fallbackLinks = document.querySelectorAll('[data-pasuff-fallback]');

        if (!viewEl || !coursesStage || !gerontoStage || !coursesGrid || !gerontoGrid) return;

        fallbackLinks.forEach((el) => {
            el.setAttribute('href', PASUFF_FALLBACK_URL);
        });

        const landingRoots = [
            document.getElementById('hero'),
            document.getElementById('scrolly-stage'),
            document.getElementById('main-content'),
            document.querySelector('footer.site-footer'),
            document.getElementById('floating-share-btn'),
        ].filter(Boolean);

        const defaultTitle = document.title;
        let activeRoute = null; // null | 'courses' | 'gerontologia'
        let savedScrollY = 0;
        let returnFocusEl = null;
        let gerontoTriggerEl = null;
        let isBuilt = false;

        function buildGridsOnce() {
            if (isBuilt) return;
            isBuilt = true;

            const externalIcon =
                '<svg class="ins-card-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg>';
            const nextStepIcon =
                '<svg class="ins-card-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';

            // 1. Grid dos 14 cursos (ordem alfabética oficial)
            coursesGrid.innerHTML = INSCRICAO_COURSES.map((course, idx) => {
                const theme = getSpecialtyTheme(course.specialtyId);
                const num = String(idx + 1).padStart(2, '0');
                const styleAttr = `--ins-rgb: ${theme.rgb}; --ins-rgb-dark: ${theme.rgbDark}; --ins-accent: ${theme.accent};`;

                if (course.hasCategories) {
                    return `
                        <a href="#inscricao/gerontologia"
                           class="ins-course-card ins-course-card--branch"
                           data-inscricao-gerontologia
                           data-course-id="${course.specialtyId}"
                           style="${styleAttr}">
                            <span class="ins-card-accent-bar" aria-hidden="true"></span>
                            <div class="ins-card-top">
                                <span class="ins-card-num" aria-hidden="true">${num}</span>
                                <span class="ins-card-action">Escolher categoria ${nextStepIcon}</span>
                            </div>
                            <h2 class="ins-card-title">${course.name}</h2>
                            <p class="ins-card-sub">10 categorias profissionais disponíveis</p>
                        </a>
                    `;
                }

                const href = `${PASUFF_BASE_URL}${course.servicoId}`;
                return `
                    <a href="${href}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="ins-course-card"
                       data-pasuff-link
                       data-servico-id="${course.servicoId}"
                       data-course-id="${course.specialtyId}"
                       data-course-name="${course.name}"
                       style="${styleAttr}">
                        <span class="ins-card-accent-bar" aria-hidden="true"></span>
                        <div class="ins-card-top">
                            <span class="ins-card-num" aria-hidden="true">${num}</span>
                            <span class="ins-card-action">Ir ao PASUFF ${externalIcon}</span>
                        </div>
                        <h2 class="ins-card-title">${course.name}</h2>
                        <p class="ins-card-sub">Taxa única: R$ 400,00 · PagTesouro</p>
                    </a>
                `;
            }).join('');

            // 2. Grid das 10 categorias de Gerontologia (usa exatamente a cor de destaque da Gerontologia)
            const gerontoTheme = getSpecialtyTheme('gerontologia');
            const gerontoStyleAttr = `--ins-rgb: ${gerontoTheme.rgb}; --ins-rgb-dark: ${gerontoTheme.rgbDark}; --ins-accent: ${gerontoTheme.accent};`;
            gerontoStage.style.setProperty('--ins-rgb', gerontoTheme.rgb);
            gerontoStage.style.setProperty('--ins-rgb-dark', gerontoTheme.rgbDark);
            gerontoStage.style.setProperty('--ins-accent', gerontoTheme.accent);

            gerontoGrid.innerHTML = GERONTOLOGIA_CATEGORIES.map((cat, idx) => {
                const num = String(idx + 1).padStart(2, '0');
                const href = `${PASUFF_BASE_URL}${cat.servicoId}`;
                return `
                    <a href="${href}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="ins-course-card ins-course-card--cat"
                       data-pasuff-link
                       data-servico-id="${cat.servicoId}"
                       data-course-id="gerontologia"
                       data-course-name="Gerontologia — ${cat.name}"
                       style="${gerontoStyleAttr}">
                        <span class="ins-card-accent-bar" aria-hidden="true"></span>
                        <div class="ins-card-top">
                            <span class="ins-card-num" aria-hidden="true">${num}</span>
                            <span class="ins-card-action">Ir ao PASUFF ${externalIcon}</span>
                        </div>
                        <h3 class="ins-card-title">${cat.name}</h3>
                        <p class="ins-card-sub">Taxa única: R$ 400,00 · PagTesouro</p>
                    </a>
                `;
            }).join('');
        }

        function setLandingHidden(isHidden) {
            const pinSpacers = Array.from(document.querySelectorAll('.pin-spacer'));
            const targets = landingRoots.concat(pinSpacers);
            targets.forEach((el) => {
                el.hidden = isHidden;
                if (isHidden) {
                    el.setAttribute('inert', '');
                } else {
                    el.removeAttribute('inert');
                }
            });
            document.documentElement.classList.toggle('is-inscricao-view', isHidden);
            if (window.__lenis) {
                if (isHidden && typeof window.__lenis.stop === 'function') window.__lenis.stop();
                if (!isHidden && typeof window.__lenis.start === 'function') window.__lenis.start();
            }
            if (!isHidden && window.ScrollTrigger && typeof window.ScrollTrigger.refresh === 'function') {
                requestAnimationFrame(() => window.ScrollTrigger.refresh());
            }
        }

        function highlightCourseCard(courseId) {
            coursesGrid.querySelectorAll('.ins-course-card.is-highlighted').forEach((c) => {
                c.classList.remove('is-highlighted');
            });
            if (!courseId) return;
            const target = coursesGrid.querySelector(`[data-course-id="${CSS.escape(courseId)}"]`);
            if (target) {
                target.classList.add('is-highlighted');
            }
        }

        function applyViewState(route, opts) {
            const options = opts || {};
            const prevRoute = activeRoute;

            if (!route) {
                if (prevRoute === null) return;
                activeRoute = null;
                viewEl.hidden = true;
                setLandingHidden(false);
                document.title = defaultTitle;
                window.scrollTo({ top: savedScrollY, behavior: 'auto' });
                if (returnFocusEl && document.contains(returnFocusEl) && typeof returnFocusEl.focus === 'function') {
                    returnFocusEl.focus({ preventScroll: true });
                }
                returnFocusEl = null;
                return;
            }

            buildGridsOnce();

            // Fecha o modal de especialidade caso a abertura tenha vindo de dentro dele
            const specModal = document.getElementById('specialty-modal');
            if (specModal && specModal.open && typeof specModal.close === 'function') {
                specModal.close();
            }

            if (prevRoute === null) {
                savedScrollY = window.scrollY || window.pageYOffset || 0;
                if (options.triggerEl) {
                    returnFocusEl = options.triggerEl;
                }
                setLandingHidden(true);
                viewEl.hidden = false;
            }

            activeRoute = route;
            const isGeronto = route === 'gerontologia';
            coursesStage.hidden = isGeronto;
            gerontoStage.hidden = !isGeronto;

            if (isGeronto) {
                coursesStage.setAttribute('inert', '');
                gerontoStage.removeAttribute('inert');
                document.title = 'Categoria Profissional — Gerontologia | Inscrição Medicina UFF 2027';
                trackInscricaoEvent('inscricao_gerontologia_categorias');
            } else {
                gerontoStage.setAttribute('inert', '');
                coursesStage.removeAttribute('inert');
                document.title = 'Inscrição — Edital Unificado Medicina UFF 2027';
                highlightCourseCard(options.highlightCourseId || '');
                trackInscricaoEvent('inscricao_abrir');
            }

            window.scrollTo({ top: 0, behavior: 'auto' });

            requestAnimationFrame(() => {
                if (isGeronto && gerontoHeading) {
                    gerontoHeading.focus({ preventScroll: true });
                } else if (prevRoute === 'gerontologia' && gerontoTriggerEl && document.contains(gerontoTriggerEl)) {
                    gerontoTriggerEl.focus({ preventScroll: true });
                } else if (mainHeading) {
                    mainHeading.focus({ preventScroll: true });
                }
            });
        }

        function parseRouteFromLocation() {
            const hash = (window.location.hash || '').toLowerCase();
            if (hash === '#inscricao/gerontologia') return 'gerontologia';
            if (hash === '#inscricao') return 'courses';
            try {
                const params = new URLSearchParams(window.location.search);
                const pageParam = (params.get('pagina') || '').toLowerCase();
                if (pageParam === 'inscricao-gerontologia') return 'gerontologia';
                if (pageParam === 'inscricao' || params.get('inscricao') === '1') return 'courses';
            } catch {
                // ignore
            }
            return null;
        }

        function navigateTo(route, opts) {
            const options = opts || {};
            const targetHash =
                route === 'gerontologia'
                    ? '#inscricao/gerontologia'
                    : route === 'courses'
                        ? '#inscricao'
                        : '';

            const url = new URL(window.location.href);
            url.searchParams.delete('inscricao');
            url.searchParams.delete('pagina');
            url.hash = targetHash;

            if (options.replace) {
                history.replaceState({ inscricaoRoute: route }, '', url.toString());
            } else if (window.location.hash !== targetHash || route !== activeRoute) {
                history.pushState({ inscricaoRoute: route }, '', url.toString());
            }
            applyViewState(route, options);
        }

        // Expor API global limpa para botões e modal de especialidades
        window.openInscricaoView = (opts) => {
            const options = opts || {};
            const route = options.courseId === 'gerontologia' || options.route === 'gerontologia'
                ? 'gerontologia'
                : 'courses';
            navigateTo(route, {
                triggerEl: options.triggerEl || document.activeElement,
                highlightCourseId: options.courseId || '',
            });
        };

        // Delegação global para qualquer botão/link [data-open-inscricao] na landing
        document.addEventListener('click', (e) => {
            const trigger = e.target && e.target.closest ? e.target.closest('[data-open-inscricao]') : null;
            if (!trigger) return;
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
            e.preventDefault();
            const courseId = trigger.getAttribute('data-inscricao-course') || '';
            window.openInscricaoView({ triggerEl: trigger, courseId });
        });

        // Clique no card de Gerontologia -> etapa 2 (10 categorias)
        coursesGrid.addEventListener('click', (e) => {
            const branchLink = e.target && e.target.closest ? e.target.closest('[data-inscricao-gerontologia]') : null;
            if (branchLink) {
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                e.preventDefault();
                gerontoTriggerEl = branchLink;
                navigateTo('gerontologia');
                return;
            }
            const pasuffLink = e.target && e.target.closest ? e.target.closest('[data-pasuff-link]') : null;
            if (pasuffLink) {
                trackInscricaoEvent('inscricao_clique_pasuff', {
                    servico_id: pasuffLink.getAttribute('data-servico-id') || '',
                    course_name: pasuffLink.getAttribute('data-course-name') || '',
                });
            }
        });

        gerontoGrid.addEventListener('click', (e) => {
            const pasuffLink = e.target && e.target.closest ? e.target.closest('[data-pasuff-link]') : null;
            if (pasuffLink) {
                trackInscricaoEvent('inscricao_clique_pasuff', {
                    servico_id: pasuffLink.getAttribute('data-servico-id') || '',
                    course_name: pasuffLink.getAttribute('data-course-name') || '',
                });
            }
        });

        // Botão "Voltar aos 14 cursos" (da etapa 2 -> etapa 1)
        if (backToCoursesBtn) {
            backToCoursesBtn.addEventListener('click', (e) => {
                e.preventDefault();
                navigateTo('courses');
            });
        }

        // Botão "Voltar ao site" (fecha a view SPA e volta para a landing)
        if (backToLandingBtn) {
            backToLandingBtn.addEventListener('click', (e) => {
                e.preventDefault();
                navigateTo(null);
            });
        }

        // Sincronização com Voltar/Avançar do navegador e hash manual
        window.addEventListener('popstate', () => {
            applyViewState(parseRouteFromLocation());
        });
        window.addEventListener('hashchange', () => {
            const nextRoute = parseRouteFromLocation();
            if (nextRoute !== activeRoute) {
                applyViewState(nextRoute);
            }
        });

        // Tecla Esc volta 1 nível (Gerontologia -> 14 cursos -> Landing)
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape' || !activeRoute) return;
            if (activeRoute === 'gerontologia') {
                navigateTo('courses');
            } else {
                navigateTo(null);
            }
        });

        // Suporte a abertura direta via link compartilhado (#inscricao ou ?inscricao=1)
        const initialRoute = parseRouteFromLocation();
        if (initialRoute) {
            applyViewState(initialRoute);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initInscricaoView);
    } else {
        initInscricaoView();
    }
})();
