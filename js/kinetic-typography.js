/**
 * UFF Medicina 2027 - Tipografia Cinética e Revelações no Scroll
 * Curtain Rise nos títulos, leitura iluminada nos parágrafos e micro-interações
 */
const initKineticTypography = () => {
    if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') return;

            const isMobileViewport = window.innerWidth < 768;

            // Image reveals in lower sections (apenas desktop para evitar scrub contínuo em mobile)
            if (!isMobileViewport) {
                gsap.utils.toArray('.img-reveal-wrap').forEach((wrap) => {
                    const img = wrap.querySelector('img');
                    if (img) {
                        gsap.fromTo(img,
                            { scale: 1.15, y: -15 },
                            {
                                scale: 1,
                                y: 15,
                                scrollTrigger: {
                                    trigger: wrap,
                                    start: 'top bottom',
                                    end: 'bottom top',
                                    scrub: true
                                }
                            }
                        );
                    }
                });
            }

            // 10. KINETIC TYPOGRAPHY & SCROLL-INTERACTIVE CHOREOGRAPHY
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!reduceMotion) {

                // Helper: Usa textContent (sem forced reflow de innerText) e evita multiplicar nós DOM no mobile
                const splitHeadingWords = (el) => {
                    if (!el || el.dataset.splitDone || isMobileViewport) return [];
                    el.dataset.splitDone = 'true';
                    const words = (el.textContent || '').trim().split(/\s+/).filter(Boolean);
                    el.innerHTML = words.map(w => `<span class="word-mask"><span class="word-inner">${w}</span></span>`).join(' ');
                    return el.querySelectorAll('.word-inner');
                };

                const splitParagraphLitWords = (el) => {
                    if (!el || el.dataset.litDone || isMobileViewport) return [];
                    el.dataset.litDone = 'true';
                    const words = (el.textContent || '').trim().split(/\s+/).filter(Boolean);
                    el.innerHTML = words.map(w => `<span class="scroll-lit-word" style="opacity: 0.25;">${w}</span>`).join(' ');
                    return el.querySelectorAll('.scroll-lit-word');
                };

                // 10.1. Títulos de todas as seções no <main>
                const sectionHeadings = document.querySelectorAll('#main-content h2, #disciplinas-section h3');
                sectionHeadings.forEach((heading) => {
                    const wordInners = splitHeadingWords(heading);
                    if (wordInners.length) {
                        gsap.fromTo(wordInners,
                            { yPercent: 120, rotateZ: 5, opacity: 0 },
                            {
                                yPercent: 0,
                                rotateZ: 0,
                                opacity: 1,
                                stagger: 0.045,
                                duration: 0.85,
                                ease: 'power3.out',
                                scrollTrigger: {
                                    trigger: heading,
                                    start: 'top 88%',
                                    end: 'top 55%',
                                    once: true
                                }
                            }
                        );
                    } else if (isMobileViewport) {
                        gsap.fromTo(heading,
                            { y: 18, opacity: 0 },
                            {
                                y: 0,
                                opacity: 1,
                                duration: 0.55,
                                ease: 'power2.out',
                                scrollTrigger: {
                                    trigger: heading,
                                    start: 'top 90%',
                                    once: true
                                }
                            }
                        );
                    }
                });

                // 10.2. Subtítulos editoriais com iluminação progressiva no desktop
                if (!isMobileViewport) {
                    const scrubSubtitles = document.querySelectorAll(
                        '#especialidades > div:first-child p, #cronograma > div:first-child p, #selecao > div:first-child p, #main-content > section:last-of-type p'
                    );
                    scrubSubtitles.forEach((p) => {
                        const litWords = splitParagraphLitWords(p);
                        if (!litWords.length) return;

                        gsap.fromTo(litWords,
                            { opacity: 0.22, y: 6 },
                            {
                                opacity: 1,
                                y: 0,
                                stagger: 0.05,
                                ease: 'none',
                                scrollTrigger: {
                                    trigger: p,
                                    start: 'top 88%',
                                    end: 'top 52%',
                                    scrub: 0.4
                                }
                            }
                        );
                    });
                }

                // 10.3. Cards de Indicadores (#vagas): Entrada 3D com inclinação e surgimento escalonado
                const statCards = gsap.utils.toArray('#vagas .stat-card');
                if (statCards.length) {
                    gsap.fromTo(statCards,
                        { y: 65, opacity: 0, scale: 0.92, rotateX: 12 },
                        {
                            y: 0,
                            opacity: 1,
                            scale: 1,
                            rotateX: 0,
                            stagger: 0.14,
                            duration: 0.9,
                            ease: 'power3.out',
                            scrollTrigger: {
                                trigger: '#vagas',
                                start: 'top 86%',
                                once: true
                            }
                        }
                    );
                }

                // 10.4. Seção Especialidades: Controles de navegação, Carrossel de Cards e Créditos surgindo em cascata
                const specControls = document.querySelector('#especialidades > div:first-child > div:last-child');
                if (specControls) {
                    gsap.fromTo(specControls,
                        { x: 35, opacity: 0 },
                        {
                            x: 0,
                            opacity: 1,
                            duration: 0.8,
                            ease: 'power3.out',
                            scrollTrigger: {
                                trigger: '#especialidades',
                                start: 'top 82%',
                                once: true
                            }
                        }
                    );
                }

                const specTrackWrap = document.getElementById('spec-cards-track');
                if (specTrackWrap) {
                    gsap.fromTo(specTrackWrap,
                        { y: 24, opacity: 1 },
                        {
                            y: 0,
                            opacity: 1,
                            duration: 0.65,
                            ease: 'power2.out',
                            scrollTrigger: {
                                trigger: specTrackWrap,
                                start: 'top 92%',
                                once: true
                            }
                        }
                    );
                }

                const creditsViewport = document.getElementById('credits-viewport');
                if (creditsViewport) {
                    const wheelEmblemImg = creditsViewport.querySelector('.wheel-emblem-img');
                    const wheelEl = document.getElementById('disciplines-wheel');

                    const wheelTl = gsap.timeline({
                        scrollTrigger: {
                            trigger: '#disciplinas-section',
                            start: 'top 86%',
                            end: 'top 52%',
                            once: true
                        }
                    });

                    if (wheelEmblemImg) {
                        wheelTl.fromTo(wheelEmblemImg,
                            { x: -72, scale: 0.86, opacity: 0 },
                            {
                                x: 0,
                                scale: 1,
                                opacity: 0.8,
                                duration: 0.9,
                                ease: 'power3.out'
                            },
                            0
                        );

                        gsap.fromTo(wheelEmblemImg,
                            { rotation: -8 },
                            {
                                rotation: 8,
                                ease: 'none',
                                scrollTrigger: {
                                    trigger: '#disciplinas-section',
                                    start: 'top bottom',
                                    end: 'bottom top',
                                    scrub: 0.5
                                }
                            }
                        );
                    }

                    if (wheelEl) {
                        wheelTl.fromTo(wheelEl,
                            { x: 42, y: 36, scale: 0.95, opacity: 0 },
                            {
                                x: 0,
                                y: 0,
                                scale: 1,
                                opacity: 1,
                                duration: 0.85,
                                ease: 'power3.out'
                            },
                            0.08
                        );
                    }
                }

                // 10.4b. Seção Cursos Credenciados (#credenciados): Entrada escalonada dos 8 selos dourados holográficos
                const credMedallions = gsap.utils.toArray('#credenciados .holo-medallion');
                if (credMedallions.length) {
                    gsap.fromTo(credMedallions,
                        { y: 34, opacity: 0, scale: 0.92 },
                        {
                            y: 0,
                            opacity: 1,
                            scale: 1,
                            duration: 0.72,
                            stagger: 0.065,
                            ease: 'power3.out',
                            clearProps: 'transform',
                            scrollTrigger: {
                                trigger: '#credenciados',
                                start: 'top 84%',
                                once: true
                            }
                        }
                    );
                }

                // 10.5. Seção Cronograma: Painel HUD de Contagem Regressiva + Linha do Tempo desenhada pelo Scroll
                const hudPanel = document.querySelector('#cronograma .glass-card');
                if (hudPanel) {
                    gsap.fromTo(hudPanel,
                        { y: 55, opacity: 0, scale: 0.96 },
                        {
                            y: 0,
                            opacity: 1,
                            scale: 1,
                            duration: 0.9,
                            ease: 'power3.out',
                            scrollTrigger: {
                                trigger: hudPanel,
                                start: 'top 86%',
                                once: true
                            }
                        }
                    );

                    const hudDigits = hudPanel.querySelectorAll('.grid-cols-4 > div');
                    if (hudDigits.length) {
                        gsap.fromTo(hudDigits,
                            { y: 30, opacity: 0, scale: 0.88 },
                            {
                                y: 0,
                                opacity: 1,
                                scale: 1,
                                stagger: 0.09,
                                duration: 0.7,
                                ease: 'back.out(1.5)',
                                scrollTrigger: {
                                    trigger: hudPanel,
                                    start: 'top 80%',
                                    once: true
                                }
                            }
                        );
                    }
                }

                // Animação dos passos do Cronograma conforme o scroll
                const timelineContainer = document.querySelector('#cronograma .border-l-2');
                if (timelineContainer) {
                    const timelineSteps = timelineContainer.querySelectorAll('.group');
                    timelineSteps.forEach((step, idx) => {
                        const dot = step.querySelector('.timeline-dot') || step.querySelector('div:first-child');
                        const dateTag = step.querySelector('.step-date-tag') || step.querySelector('span');
                        const stepTitle = step.querySelector('h4');
                        const stepDesc = step.querySelector('p');
                        const highlightCard = step.querySelector('.timeline-highlight-card');

                        const stepTl = gsap.timeline({
                            scrollTrigger: {
                                trigger: step,
                                start: 'top 86%',
                                end: 'top 55%',
                                once: true
                            }
                        });

                        if (dot) {
                            stepTl.fromTo(dot,
                                { scale: 0, opacity: 0 },
                                { scale: 1, opacity: 1, duration: 0.4, ease: 'back.out(2)' },
                                0
                            );
                        }
                        if (highlightCard) {
                            stepTl.fromTo(highlightCard,
                                { y: 28, opacity: 0, scale: 0.98 },
                                { y: 0, opacity: 1, scale: 1, duration: 0.65, ease: 'power3.out' },
                                0.04
                            );
                        }
                        if (dateTag) {
                            stepTl.fromTo(dateTag,
                                { x: -20, opacity: 0 },
                                { x: 0, opacity: 1, duration: 0.45, ease: 'power2.out' },
                                0.08
                            );
                        }
                        if (stepTitle) {
                            stepTl.fromTo(stepTitle,
                                { x: 25, opacity: 0 },
                                { x: 0, opacity: 1, duration: 0.55, ease: 'power3.out' },
                                0.12
                            );
                        }
                        if (stepDesc) {
                            stepTl.fromTo(stepDesc,
                                { y: 15, opacity: 0 },
                                { y: 0, opacity: 1, duration: 0.5, ease: 'power2.out' },
                                0.18
                            );
                        }
                    });
                }

                // 10.6. Seção Seleção (#selecao): Cards de Fase 1 e Fase 2 surgindo em convergência 3D com textos animados
                const selecaoCards = gsap.utils.toArray('#selecao .glass-card');
                selecaoCards.forEach((card, i) => {
                    const fromX = i === 0 ? -45 : 45;
                    const rotZ = i === 0 ? -1.5 : 1.5;

                    gsap.fromTo(card,
                        { x: fromX, y: 50, rotateZ: rotZ, opacity: 0, scale: 0.95 },
                        {
                            x: 0,
                            y: 0,
                            rotateZ: 0,
                            opacity: 1,
                            scale: 1,
                            duration: 0.9,
                            ease: 'power3.out',
                            scrollTrigger: {
                                trigger: card,
                                start: 'top 86%',
                                once: true
                            }
                        }
                    );

                    const cardTitle = card.querySelector('h3');
                    const cardDesc = card.querySelector('p');
                    if (cardTitle) {
                        const titleWords = splitHeadingWords(cardTitle);
                        if (titleWords.length) {
                            gsap.fromTo(titleWords,
                                { yPercent: 110, opacity: 0 },
                                {
                                    yPercent: 0,
                                    opacity: 1,
                                    stagger: 0.05,
                                    duration: 0.65,
                                    ease: 'power3.out',
                                    scrollTrigger: {
                                        trigger: card,
                                        start: 'top 80%',
                                        once: true
                                    }
                                }
                            );
                        }
                    }
                    if (cardDesc) {
                        const litWords = splitParagraphLitWords(cardDesc);
                        if (litWords.length) {
                            gsap.fromTo(litWords,
                                { opacity: 0.25 },
                                {
                                    opacity: 1,
                                    stagger: 0.03,
                                    ease: 'none',
                                    scrollTrigger: {
                                        trigger: card,
                                        start: 'top 78%',
                                        end: 'bottom 65%',
                                        scrub: 0.3
                                    }
                                }
                            );
                        }
                    }
                });

                // 10.7. Seção FAQ (#faq): Surgimento em cascata suave das 8 categorias ao rolar
                const bindFaqCardsAnimation = () => {
                    const faqCards = gsap.utils.toArray('#faq .faq-cat-card');
                    if (!faqCards.length) return false;
                    gsap.fromTo(faqCards,
                        { y: 28, opacity: 0, scale: 0.985 },
                        {
                            y: 0,
                            opacity: 1,
                            scale: 1,
                            duration: 0.62,
                            stagger: 0.06,
                            ease: 'power3.out',
                            clearProps: 'transform',
                            scrollTrigger: {
                                trigger: '#faq-grid',
                                start: 'top 86%',
                                once: true
                            }
                        }
                    );
                    return true;
                };
                if (!bindFaqCardsAnimation()) {
                    requestAnimationFrame(bindFaqCardsAnimation);
                }

                // 10.8. Seção Final CTA: Expansão cinematográfica ligada ao scroll + botões em destaque
                const finalCtaCard = document.querySelector('#main-content > section:last-of-type .glass-card');
                if (finalCtaCard) {
                    gsap.fromTo(finalCtaCard,
                        { y: 60, scale: 0.92, opacity: 0 },
                        {
                            y: 0,
                            scale: 1,
                            opacity: 1,
                            ease: 'power2.out',
                            scrollTrigger: {
                                trigger: finalCtaCard,
                                start: 'top 90%',
                                end: 'top 55%',
                                scrub: 0.4
                            }
                        }
                    );

                    const ctaButtons = finalCtaCard.querySelectorAll('a');
                    if (ctaButtons.length) {
                        gsap.fromTo(ctaButtons,
                            { y: 25, opacity: 0, scale: 0.95 },
                            {
                                y: 0,
                                opacity: 1,
                                scale: 1,
                                stagger: 0.12,
                                duration: 0.7,
                                ease: 'back.out(1.4)',
                                scrollTrigger: {
                                    trigger: finalCtaCard,
                                    start: 'top 70%',
                                    once: true
                                }
                            }
                        );
                    }
                }
            }

};
if (typeof window.__uffWhenMotionReady === 'function') {
    window.__uffWhenMotionReady(initKineticTypography);
} else {
    document.addEventListener('DOMContentLoaded', initKineticTypography);
}
