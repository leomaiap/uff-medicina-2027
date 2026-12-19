document.addEventListener("DOMContentLoaded", () => {
        // -------------------------------------------------------------
        // 5. COUNTDOWN DINÂMICO POR ETAPA (ITEM 13 DO EDITAL CMM 01/2026)
        // -------------------------------------------------------------
        const COUNTDOWN_STAGES = [
            {
                until: '2026-12-07T00:00:00-03:00',
                target: '2026-12-07T00:00:00-03:00',
                timerState: 'starting',
                timerSuffix: 'para iniciar',
                eyebrow: 'Próxima etapa · Edital Unificado CMM Nº 1/2026',
                title: 'Período de Isenção da Taxa',
                desc: 'De <strong class="text-white">07/12</strong> a <strong class="text-white">11/12/2026</strong>, para inscritos no CadÚnico e servidores da UFF. Resultado em <strong class="text-white">16/12/2026</strong>.'
            },
            {
                until: '2026-12-11T23:59:59-03:00',
                target: '2026-12-11T23:59:59-03:00',
                timerState: 'ending',
                timerSuffix: 'para finalizar',
                eyebrow: 'Etapa em andamento · Encerra em',
                title: 'Período de Isenção da Taxa',
                desc: 'Solicitação aberta até <strong class="text-white">11/12/2026</strong> para inscritos no CadÚnico e servidores da UFF.'
            },
            {
                until: '2026-12-16T17:00:00-03:00',
                target: '2026-12-16T17:00:00-03:00',
                timerState: 'starting',
                timerSuffix: 'para a divulgação',
                eyebrow: 'Próxima etapa · Edital Unificado CMM Nº 1/2026',
                title: 'Resultado da Análise de Isenção',
                desc: 'Divulgação prevista para <strong class="text-white">16/12/2026</strong> em <a href="https://editais.uff.br/11855" target="_blank" rel="noopener noreferrer" class="font-mono text-brand-glow underline hover:text-white">editais.uff.br/11855 ↗</a>.'
            },
            {
                until: '2027-01-01T11:00:00-03:00',
                target: '2027-01-01T11:00:00-03:00',
                timerState: 'starting',
                timerSuffix: 'para iniciar',
                eyebrow: 'Próxima etapa · Edital Unificado CMM Nº 1/2026',
                title: 'Período de Inscrições (PASUFF)',
                desc: 'Exclusivamente via <a href="https://app.uff.br/pasuff" target="_blank" rel="noopener noreferrer" class="text-brand-glow underline hover:text-white font-semibold">PASUFF (app.uff.br/pasuff) ↗</a>, de <strong class="text-white">01/01/2027 (11:00h)</strong> a <strong class="text-white">22/01/2027 (16:00h)</strong>. Taxa de <strong class="text-white">R$ 400,00</strong>.'
            },
            {
                until: '2027-01-22T16:00:00-03:00',
                target: '2027-01-22T16:00:00-03:00',
                timerState: 'ending',
                timerSuffix: 'para finalizar',
                eyebrow: 'Etapa em andamento · Encerra em',
                title: 'Período de Inscrições e Pagamento',
                desc: 'Inscrições abertas no <a href="https://app.uff.br/pasuff" target="_blank" rel="noopener noreferrer" class="text-brand-glow underline hover:text-white font-semibold">PASUFF (app.uff.br/pasuff) ↗</a>. Taxa de <strong class="text-white">R$ 400,00</strong> até <strong class="text-white">22/01/2027 (16:00h)</strong>.'
            },
            {
                until: '2027-01-26T17:00:00-03:00',
                target: '2027-01-26T17:00:00-03:00',
                timerState: 'starting',
                timerSuffix: 'para a divulgação',
                eyebrow: 'Próxima etapa · Edital Unificado CMM Nº 1/2026',
                title: 'Homologação das Inscrições',
                desc: 'Homologação e locais de prova divulgados em <strong class="text-white">26/01/2027</strong> em <a href="https://editais.uff.br/11855" target="_blank" rel="noopener noreferrer" class="font-mono text-brand-glow underline hover:text-white">editais.uff.br/11855 ↗</a>.'
            },
            {
                until: '2027-01-31T07:30:00-03:00',
                target: '2027-01-31T07:30:00-03:00',
                timerState: 'starting',
                timerSuffix: 'para iniciar',
                eyebrow: 'Próxima etapa · 1ª Etapa',
                title: 'Prova Escrita Presencial',
                desc: 'Dia <strong class="text-white">31/01/2027</strong> na FacMed UFF (Rua Ataíde Parreiras, 100 — Niterói).<br>Abertura dos portões: <strong class="text-white">07:30h</strong> · Fechamento: <strong class="text-white">09:00h</strong>.<br>Horário de aplicação: <strong class="text-white">10:00h às 13:00h</strong> (exceto Radiologia e Radiologia do Tórax: 10:00h às 11:00h).'
            },
            {
                until: '2027-01-31T13:00:00-03:00',
                target: '2027-01-31T13:00:00-03:00',
                timerState: 'ending',
                timerSuffix: 'para finalizar',
                eyebrow: 'Etapa em andamento · 1ª Etapa',
                title: 'Prova Escrita Presencial',
                desc: 'Aplicação hoje (<strong class="text-white">31/01/2027</strong>) na FacMed UFF das <strong class="text-white">10:00h às 13:00h</strong> (Radiologia e Radiologia do Tórax: 10:00h às 11:00h). Fechamento dos portões às <strong class="text-white">09:00h</strong>.'
            },
            {
                until: '2027-02-04T17:00:00-03:00',
                target: '2027-02-04T17:00:00-03:00',
                timerState: 'starting',
                timerSuffix: 'para a divulgação',
                eyebrow: 'Próxima etapa · 1ª Etapa',
                title: 'Resultado da Prova Escrita',
                desc: 'Divulgação em <strong class="text-white">04/02/2027</strong> em <a href="https://editais.uff.br/11855" target="_blank" rel="noopener noreferrer" class="font-mono text-brand-glow underline hover:text-white">editais.uff.br/11855 ↗</a>. Recursos em 04 e 05/02/2027.'
            },
            {
                until: '2027-02-05T23:59:59-03:00',
                target: '2027-02-05T23:59:59-03:00',
                timerState: 'ending',
                timerSuffix: 'para finalizar',
                eyebrow: 'Etapa em andamento · Encerra em',
                title: 'Recurso da Prova Escrita',
                desc: 'Prazo para recursos da 1ª etapa aberto até <strong class="text-white">05/02/2027</strong>.'
            },
            {
                until: '2027-02-12T10:00:00-03:00',
                target: '2027-02-12T10:00:00-03:00',
                timerState: 'starting',
                timerSuffix: 'para a divulgação',
                eyebrow: 'Próxima etapa · 1ª Etapa',
                title: 'Convocação para a 2ª Etapa',
                desc: 'Resultado dos recursos da prova escrita e convocação para análise curricular em <strong class="text-white">12/02/2027</strong>.'
            },
            {
                until: '2027-02-15T09:00:00-03:00',
                target: '2027-02-15T09:00:00-03:00',
                timerState: 'starting',
                timerSuffix: 'para iniciar',
                eyebrow: 'Próxima etapa · 2ª Etapa',
                title: '2ª Etapa: Análise Curricular',
                desc: 'Entrega presencial na <strong class="text-white">Secretaria Geral de Pós-Graduação (6º andar)</strong> (Rua Ataíde Parreiras, 100 — Niterói), de <strong class="text-white">15/02</strong> a <strong class="text-white">17/02/2027 (09:00h às 16:00h)</strong>, exceto Anestesiologia, Cardiologia e Pneumologia.'
            },
            {
                until: '2027-02-17T16:00:00-03:00',
                target: '2027-02-17T16:00:00-03:00',
                timerState: 'ending',
                timerSuffix: 'para finalizar',
                eyebrow: 'Etapa em andamento · Encerra em',
                title: '2ª Etapa: Análise Curricular',
                desc: 'Entrega presencial de comprovantes na <strong class="text-white">Secretaria Geral de Pós-Graduação (6º andar)</strong> (Rua Ataíde Parreiras, 100 — Niterói) aberta até <strong class="text-white">17/02/2027 (16:00h)</strong>, exceto Anestesiologia, Cardiologia e Pneumologia.'
            },
            {
                until: '2027-02-25T17:00:00-03:00',
                target: '2027-02-25T17:00:00-03:00',
                timerState: 'starting',
                timerSuffix: 'para a divulgação',
                eyebrow: 'Próxima etapa · 2ª Etapa',
                title: 'Resultado da Análise Curricular',
                desc: 'Divulgação em <strong class="text-white">25/02/2027</strong> em <a href="https://editais.uff.br/11855" target="_blank" rel="noopener noreferrer" class="font-mono text-brand-glow underline hover:text-white">editais.uff.br/11855 ↗</a>. Recursos em 25 e 26/02/2027.'
            },
            {
                until: '2027-02-26T23:59:59-03:00',
                target: '2027-02-26T23:59:59-03:00',
                timerState: 'ending',
                timerSuffix: 'para finalizar',
                eyebrow: 'Etapa em andamento · Encerra em',
                title: 'Recurso da Análise Curricular',
                desc: 'Prazo para recursos da 2ª etapa aberto até <strong class="text-white">26/02/2027</strong>.'
            },
            {
                until: '2027-03-01T13:00:00-03:00',
                target: '2027-03-01T13:00:00-03:00',
                timerState: 'starting',
                timerSuffix: 'para iniciar',
                eyebrow: 'Próxima etapa · Resultado Final',
                title: 'Resultado Final e Matrícula',
                desc: 'Resultado dos recursos, classificação final e abertura da pré-matrícula em <strong class="text-white">01/03/2027 (13:00h)</strong>.'
            },
            {
                until: '2027-03-04T23:59:59-03:00',
                target: '2027-03-04T23:59:59-03:00',
                timerState: 'ending',
                timerSuffix: 'para finalizar',
                eyebrow: 'Etapa em andamento · Encerra em',
                title: 'Matrícula dos Classificados',
                desc: 'Pré-matrícula eletrônica aberta de <strong class="text-white">01/03</strong> a <strong class="text-white">04/03/2027</strong>.'
            },
            {
                until: '2027-03-05T09:00:00-03:00',
                target: '2027-03-05T09:00:00-03:00',
                timerState: 'starting',
                timerSuffix: 'para iniciar',
                eyebrow: 'Etapa final · Edital Unificado CMM Nº 1/2026',
                title: 'Curso de Integração Acadêmica',
                desc: 'Integração obrigatória em <strong class="text-white">05/03/2027</strong> na Faculdade de Medicina da UFF.'
            },
            {
                until: '2027-03-05T17:00:00-03:00',
                target: '2027-03-05T17:00:00-03:00',
                timerState: 'ending',
                timerSuffix: 'para finalizar',
                eyebrow: 'Etapa em andamento · Etapa final',
                title: 'Curso de Integração Acadêmica',
                desc: 'Integração obrigatória em andamento hoje (<strong class="text-white">05/03/2027</strong>) na Faculdade de Medicina da UFF.'
            }
        ];

        const hudEyebrowEl = document.getElementById('hud-eyebrow');
        const hudTitleEl = document.getElementById('hud-title');
        const hudDescEl = document.getElementById('hud-desc');
        const hudTimerShellEl = document.getElementById('hud-timer-shell');
        const hudTimerPrefixEl = document.getElementById('hud-timer-prefix');
        const hudTimerSuffixEl = document.getElementById('hud-timer-suffix');
        const daysEl = document.getElementById('hud-days');
        const hoursEl = document.getElementById('hud-hours');
        const minutesEl = document.getElementById('hud-minutes');
        const secondsEl = document.getElementById('hud-seconds');
        let lastStageKey = null;

        let lastTimelineStateKey = '';

        function formatDateBr(ms) {
            try {
                return new Intl.DateTimeFormat('pt-BR', {
                    timeZone: 'America/Sao_Paulo',
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric'
                }).format(new Date(ms));
            } catch (_) {
                const d = new Date(ms);
                const dd = String(d.getDate()).padStart(2, '0');
                const mm = String(d.getMonth() + 1).padStart(2, '0');
                return `${dd}/${mm}/${d.getFullYear()}`;
            }
        }

        function syncTimelineStepStates(nowMs) {
            const container = document.getElementById('cronograma-timeline');
            const steps = Array.from(document.querySelectorAll('.timeline-step[data-step-start][data-step-end]'));
            let hasCurrent = false;
            let hasPast = false;
            let firstUpcoming = null;
            const stateBits = [];

            steps.forEach((step) => {
                const startMs = Date.parse(step.getAttribute('data-step-start'));
                const endMs = Date.parse(step.getAttribute('data-step-end'));
                if (Number.isNaN(startMs) || Number.isNaN(endMs)) return;
                const isCurrent = nowMs >= startMs && nowMs <= endMs;
                const isPast = nowMs > endMs;
                step.classList.toggle('is-current', isCurrent);
                step.classList.toggle('is-past', isPast);

                const statusEl = step.querySelector('.timeline-status-txt');
                if (statusEl) {
                    statusEl.textContent = isCurrent ? '· Em andamento' : '';
                }

                if (isCurrent) hasCurrent = true;
                if (isPast) hasPast = true;
                if (!isPast && !firstUpcoming) firstUpcoming = step;
                stateBits.push(isCurrent ? 'C' : (isPast ? 'P' : 'F'));
            });

            const todayLabel = formatDateBr(nowMs);
            const stateKey = stateBits.join('') + '|' + todayLabel;
            if (stateKey === lastTimelineStateKey) return;
            lastTimelineStateKey = stateKey;

            const existingDivider = document.getElementById('timeline-now-divider');
            if (existingDivider) existingDivider.remove();

            // Exibe "Próximas datas a partir de ..." somente quando NÃO há nenhuma etapa em andamento
            if (container && !hasCurrent && hasPast && firstUpcoming && firstUpcoming.parentNode === container) {
                const divider = document.createElement('div');
                divider.id = 'timeline-now-divider';
                divider.className = 'timeline-now-divider';
                divider.textContent = `Próximas datas a partir de ${todayLabel}`;
                container.insertBefore(divider, firstUpcoming);
            }
        }

        const heroUrgencyEl = document.getElementById('hero-urgency-line');
        const heroUrgencyStageEl = document.getElementById('hero-urgency-stage');
        const heroUrgencyTimeEl = document.getElementById('hero-urgency-time');

        function updateCountdown() {
            if (!daysEl || !hoursEl || !minutesEl || !secondsEl) return;
            const nowMs = Date.now();
            const stage = COUNTDOWN_STAGES.find((s) => nowMs <= Date.parse(s.until));
            const stageKey = stage ? stage.until : 'done';

            if (stageKey !== lastStageKey) {
                lastStageKey = stageKey;
                if (stage) {
                    if (hudEyebrowEl) hudEyebrowEl.textContent = stage.eyebrow;
                    if (hudTitleEl) hudTitleEl.textContent = stage.title;
                    if (hudDescEl) hudDescEl.innerHTML = stage.desc;
                    if (hudTimerShellEl) hudTimerShellEl.setAttribute('data-timer-state', stage.timerState || 'starting');
                    if (hudTimerPrefixEl) {
                        hudTimerPrefixEl.textContent = 'Faltam';
                        hudTimerPrefixEl.hidden = false;
                    }
                    if (hudTimerSuffixEl) hudTimerSuffixEl.textContent = stage.timerSuffix || 'para iniciar';
                    if (heroUrgencyEl) heroUrgencyEl.setAttribute('data-timer-state', stage.timerState || 'starting');
                    if (heroUrgencyStageEl) heroUrgencyStageEl.textContent = stage.title;
                } else {
                    if (hudEyebrowEl) hudEyebrowEl.textContent = 'Edital Unificado CMM Nº 1/2026 · Turmas 2027';
                    if (hudTitleEl) hudTitleEl.textContent = 'Processo Seletivo Concluído';
                    if (hudDescEl) hudDescEl.innerHTML = 'Todas as etapas previstas no cronograma foram encerradas. Acompanhe convocações em <a href="https://editais.uff.br/11855" target="_blank" rel="noopener noreferrer" class="font-mono text-brand-glow underline hover:text-white">editais.uff.br/11855 ↗</a>.';
                    if (hudTimerShellEl) hudTimerShellEl.setAttribute('data-timer-state', 'done');
                    if (hudTimerPrefixEl) hudTimerPrefixEl.hidden = true;
                    if (hudTimerSuffixEl) hudTimerSuffixEl.textContent = 'cronograma encerrado';
                    if (heroUrgencyEl) heroUrgencyEl.setAttribute('data-timer-state', 'done');
                    if (heroUrgencyStageEl) heroUrgencyStageEl.textContent = 'Processo Seletivo Concluído';
                    if (heroUrgencyTimeEl) heroUrgencyTimeEl.textContent = 'Ver convocações';
                }
                syncTimelineStepStates(nowMs);
            }

            const diff = stage ? Math.max(0, Date.parse(stage.target) - nowMs) : 0;
            const d = Math.floor(diff / (1000 * 60 * 60 * 24));
            const h = Math.floor((diff / (1000 * 60 * 60)) % 24);
            const m = Math.floor((diff / (1000 * 60)) % 60);
            const s = Math.floor((diff / 1000) % 60);

            daysEl.textContent = d < 10 ? '0' + d : String(d);
            hoursEl.textContent = h < 10 ? '0' + h : String(h);
            minutesEl.textContent = m < 10 ? '0' + m : String(m);
            secondsEl.textContent = s < 10 ? '0' + s : String(s);

            if (stage && heroUrgencyTimeEl) {
                const suffix = stage.timerSuffix || 'para iniciar';
                const compact = d > 0
                    ? `${d}d ${String(h).padStart(2, '0')}h ${String(m).padStart(2, '0')}m`
                    : `${String(h).padStart(2, '0')}h ${String(m).padStart(2, '0')}m ${String(s).padStart(2, '0')}s`;
                heroUrgencyTimeEl.textContent = `Faltam ${compact} ${suffix}`;
            }
        }

        if (daysEl) {
            setInterval(updateCountdown, 1000);
            updateCountdown();
        } else {
            syncTimelineStepStates(Date.now());
        }

        // -------------------------------------------------------------
        // 6. SMOOTH ANCHOR NAVIGATION (INTEGRADA AO LENIS)
        // -------------------------------------------------------------
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const targetId = this.getAttribute('href');
                if (targetId === '#') return;
                const targetEl = document.querySelector(targetId);
                if (targetEl) {
                    e.preventDefault();
                    if (window.__lenis) {
                        window.__lenis.scrollTo(targetEl, { duration: 1.1 });
                    } else {
                        targetEl.scrollIntoView({ behavior: 'smooth' });
                    }
                }
            });
        });

        // -------------------------------------------------------------

            // 9. ANIMATED STAT COUNTERS ON SCROLL (104+ VAGAS & 14 CURSOS)
            // -------------------------------------------------------------
            const vagasSection = document.getElementById('vagas');
            if (vagasSection) {
                const counters = [
                    { id: 'counter-vagas', target: 104, duration: 1350, delay: 0 },
                    { id: 'counter-especialidades', target: 14, duration: 1100, delay: 120 },
                    { id: 'counter-gratuito', target: 100, duration: 1250, delay: 220 }
                ];

                const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const setFinal = () => {
                    counters.forEach(c => {
                        const el = document.getElementById(c.id);
                        if (el) el.textContent = c.target;
                    });
                };

                if (prefersReducedMotion || !('IntersectionObserver' in window)) {
                    setFinal();
                } else {
                    const runCounters = () => {
                        counters.forEach(c => {
                            const el = document.getElementById(c.id);
                            if (!el) return;
                            const startAnim = () => {
                                const t0 = performance.now();
                                const tick = (now) => {
                                    const p = Math.min(1, (now - t0) / c.duration);
                                    const eased = 1 - Math.pow(1 - p, 3);
                                    el.textContent = String(Math.round(c.target * eased));
                                    if (p < 1) {
                                        requestAnimationFrame(tick);
                                    } else {
                                        el.textContent = String(c.target);
                                    }
                                };
                                requestAnimationFrame(tick);
                            };
                            if (c.delay > 0) setTimeout(startAnim, c.delay);
                            else startAnim();
                        });
                    };

                    const counterIo = new IntersectionObserver((entries) => {
                        if (entries.some((e) => e.isIntersecting)) {
                            counterIo.disconnect();
                            runCounters();
                        }
                    }, { threshold: 0.15 });
                    counterIo.observe(vagasSection);
                }
            }

            // -------------------------------------------------------------
            // 10. ADICIONAR AO CALENDÁRIO (PC, ANDROID E iOS)
            // -------------------------------------------------------------
            const CALENDAR_EVENTS = {
                isencao: {
                    title: 'UFF Medicina 2027 — Solicitação de Isenção da Taxa',
                    location: 'concursos.cmm@id.uff.br',
                    details: 'Edital Unificado CMM 01/2026: envio do formulário assinado via GOV.BR e PDFs (até 5 MB cada) para concursos.cmm@id.uff.br entre 07/12 e 11/12/2026. Resultado em 16/12/2026 (17:00h).',
                    startUtc: '20261207T120000Z',
                    endUtc: '20261207T210000Z',
                    startIso: '2026-12-07T09:00:00-03:00',
                    endIso: '2026-12-07T18:00:00-03:00',
                    ics: 'assets/cal/uff-2027-isencao.ics'
                },
                inscricoes: {
                    title: 'UFF Medicina 2027 — Abertura das Inscrições (PASUFF)',
                    location: 'PASUFF (https://app.uff.br/pasuff)',
                    details: 'Edital Unificado CMM 01/2026: inscrições de 01/01/2027 (11:00h) a 22/01/2027 (16:00h) exclusivamente no PASUFF, com taxa de R$ 400,00 paga no CPF do candidato. Homologação e salas em 26/01/2027 (17:00h).',
                    startUtc: '20270101T140000Z',
                    endUtc: '20270101T150000Z',
                    startIso: '2027-01-01T11:00:00-03:00',
                    endIso: '2027-01-01T12:00:00-03:00',
                    ics: 'assets/cal/uff-2027-inscricoes.ics'
                },
                fase1: {
                    title: 'UFF Medicina 2027 — 1ª Etapa: Prova Escrita Presencial',
                    location: 'Faculdade de Medicina da UFF - Rua Ataíde Parreiras, 100, Niterói/RJ',
                    details: 'Edital Unificado CMM 01/2026: Prova escrita em 31/01/2027 (abertura dos portões às 07:30h, fechamento às 09:00h e horário de aplicação das 10:00h às 13:00h, exceto Radiologia e Radiologia e Diagnóstico por Imagem do Tórax, com 1h de prova). Resultado em 04/02, recursos até 05/02 e convocação em 12/02/2027.',
                    startUtc: '20270131T103000Z',
                    endUtc: '20270131T160000Z',
                    startIso: '2027-01-31T07:30:00-03:00',
                    endIso: '2027-01-31T13:00:00-03:00',
                    ics: 'assets/cal/uff-2027-fase1.ics'
                },
                fase2: {
                    title: 'UFF Medicina 2027 — 2ª Etapa: Entrega de Currículo',
                    location: 'Secretaria Geral de Pós-Graduação (6º andar), Rua Ataíde Parreiras, 100, Niterói/RJ',
                    details: 'Edital Unificado CMM nº 1/2026: entrega presencial de comprovantes na Secretaria Geral de Pós-Graduação (6º andar) (Rua Ataíde Parreiras, 100 — Niterói/RJ) de 15/02 a 17/02/2027 (09:00h às 16:00h), exceto Anestesiologia, Cardiologia e Pneumologia. Resultado em 25/02 e recursos até 26/02/2027. Edital: https://editais.uff.br/11855',
                    startUtc: '20270215T120000Z',
                    endUtc: '20270215T190000Z',
                    startIso: '2027-02-15T09:00:00-03:00',
                    endIso: '2027-02-15T16:00:00-03:00',
                    ics: 'assets/cal/uff-2027-fase2.ics'
                },
                integracao: {
                    title: 'UFF Medicina 2027 — Curso de Integração Obrigatório',
                    location: 'Faculdade de Medicina da UFF, Niterói/RJ',
                    details: 'Edital Unificado CMM 01/2026: Resultado final em 01/03 (13:00h), pré-matrícula no CANDIDATURAPOS de 01/03 a 04/03 (RG ou CIN; CNH não aceita), Curso de Integração obrigatório em 05/03/2027 e início das aulas a partir de 05/03/2027.',
                    startUtc: '20270305T120000Z',
                    endUtc: '20270305T150000Z',
                    startIso: '2027-03-05T09:00:00-03:00',
                    endIso: '2027-03-05T12:00:00-03:00',
                    ics: 'assets/cal/uff-2027-resultado-integracao.ics'
                }
            };

            const isIOSDevice = /iPad|iPhone|iPod/.test(navigator.userAgent) ||
                (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

            function closeAllCalMenus() {
                document.querySelectorAll('.cal-menu.is-open').forEach(menu => {
                    menu.classList.remove('is-open');
                    const wrap = menu.closest('.cal-wrap');
                    const btn = wrap ? wrap.querySelector('.cal-btn') : null;
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                    const step = menu.closest('.group');
                    if (step) step.classList.remove('timeline-step-open');
                });
            }

            document.querySelectorAll('.cal-wrap[data-cal-event]').forEach(wrap => {
                const key = wrap.getAttribute('data-cal-event');
                const ev = CALENDAR_EVENTS[key];
                if (!ev) return;

                const googleUrl = 'https://calendar.google.com/calendar/render?action=TEMPLATE'
                    + '&text=' + encodeURIComponent(ev.title)
                    + '&dates=' + encodeURIComponent(ev.startUtc + '/' + ev.endUtc)
                    + '&details=' + encodeURIComponent(ev.details)
                    + '&location=' + encodeURIComponent(ev.location);

                const outlookUrl = 'https://outlook.live.com/calendar/0/action/compose?rru=addevent'
                    + '&startdt=' + encodeURIComponent(ev.startIso)
                    + '&enddt=' + encodeURIComponent(ev.endIso)
                    + '&subject=' + encodeURIComponent(ev.title)
                    + '&body=' + encodeURIComponent(ev.details)
                    + '&location=' + encodeURIComponent(ev.location);

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'cal-btn';
                btn.setAttribute('aria-expanded', 'false');
                btn.setAttribute('aria-haspopup', 'true');
                btn.innerHTML = ''
                    + '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                    + '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>'
                    + '<line x1="16" y1="2" x2="16" y2="6"></line>'
                    + '<line x1="8" y1="2" x2="8" y2="6"></line>'
                    + '<line x1="3" y1="10" x2="21" y2="10"></line>'
                    + '</svg>'
                    + '<span>Adicionar ao calendário</span>'
                    + '<svg class="cal-btn-chevron" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>';

                const menu = document.createElement('div');
                menu.className = 'cal-menu';
                menu.setAttribute('role', 'menu');

                const icsAttr = isIOSDevice ? '' : ` download="${ev.ics.split('/').pop()}"`;
                menu.innerHTML = ''
                    + `<a class="cal-menu-item" role="menuitem" href="${googleUrl}" target="_blank" rel="noopener noreferrer"><span>Google Agenda</span><span class="cal-menu-sub">Android • Web</span></a>`
                    + `<a class="cal-menu-item" role="menuitem" href="${outlookUrl}" target="_blank" rel="noopener noreferrer"><span>Outlook</span><span class="cal-menu-sub">Windows • Web</span></a>`
                    + `<a class="cal-menu-item" role="menuitem" href="${ev.ics}"${icsAttr}><span>Apple / Outros (.ics)</span><span class="cal-menu-sub">iOS • Mac • PC</span></a>`;

                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const willOpen = !menu.classList.contains('is-open');
                    closeAllCalMenus();
                    if (willOpen) {
                        menu.classList.add('is-open');
                        btn.setAttribute('aria-expanded', 'true');
                        const step = wrap.closest('.group');
                        if (step) step.classList.add('timeline-step-open');
                    }
                });

                menu.addEventListener('click', () => {
                    setTimeout(closeAllCalMenus, 80);
                });

                wrap.appendChild(btn);
                wrap.appendChild(menu);
            });

            document.addEventListener('click', (e) => {
                if (!e.target.closest('.cal-wrap')) closeAllCalMenus();
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeAllCalMenus();
            });

            // -----------------------------------------------------------------
            // PRISM RAINBOW FOIL — Controller leve (CSS vars + GPU, zero WebGL)
            // -----------------------------------------------------------------
            const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!reducedMotion) {
                const HOLO_SELECTOR = '.modal-seal-banner[data-holo-tilt], .spec-card';
                let activeHoloHost = null;
                let pendingEvent = null;
                let pointerRaf = 0;

                const clearHoloHost = (host) => {
                    if (!host) return;
                    host.classList.remove('is-holo-active');
                    host.style.setProperty('--holo-rx', '0deg');
                    host.style.setProperty('--holo-ry', '0deg');
                };

                const flushPointer = () => {
                    pointerRaf = 0;
                    const e = pendingEvent;
                    if (!e) return;
                    const host = e.target && e.target.closest ? e.target.closest(HOLO_SELECTOR) : null;
                    if (activeHoloHost && activeHoloHost !== host) {
                        clearHoloHost(activeHoloHost);
                    }
                    activeHoloHost = host;
                    if (!host) return;

                    const rect = host.getBoundingClientRect();
                    if (!rect.width || !rect.height) return;
                    const nx = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
                    const ny = Math.max(0, Math.min(1, (e.clientY - rect.top) / rect.height));

                    const xPct = (nx * 100).toFixed(1) + '%';
                    const yPct = (ny * 100).toFixed(1) + '%';
                    const posPct = ((nx * 72) + (ny * 28)).toFixed(1) + '%';

                    host.classList.add('is-holo-active');
                    host.style.setProperty('--holo-x', xPct);
                    host.style.setProperty('--holo-y', yPct);
                    host.style.setProperty('--holo-p', posPct);

                    if (host.hasAttribute('data-holo-tilt')) {
                        const ry = ((nx - 0.5) * 9).toFixed(2) + 'deg';
                        const rx = ((0.5 - ny) * 7).toFixed(2) + 'deg';
                        host.style.setProperty('--holo-rx', rx);
                        host.style.setProperty('--holo-ry', ry);
                    }
                };

                document.addEventListener('pointermove', (e) => {
                    if (e.pointerType === 'touch') return;
                    const host = e.target && e.target.closest ? e.target.closest(HOLO_SELECTOR) : null;
                    if (!host && !activeHoloHost) return;
                    pendingEvent = e;
                    if (!pointerRaf) pointerRaf = requestAnimationFrame(flushPointer);
                }, { passive: true });

                document.addEventListener('pointerout', (e) => {
                    if (!activeHoloHost) return;
                    const next = e.relatedTarget;
                    if (!next || !activeHoloHost.contains(next)) {
                        clearHoloHost(activeHoloHost);
                        activeHoloHost = null;
                    }
                }, { passive: true });
            }

            // -----------------------------------------------------------------
            // SEÇÃO CURSOS CREDENCIADOS — CDs holográficos 100% GPU (Zero Repaint / Zero Layout)
            // -----------------------------------------------------------------
            const credSection = document.getElementById('credenciados');
            const medallions = credSection ? Array.from(credSection.querySelectorAll('.holo-medallion')) : [];

            if (credSection && medallions.length) {
                // Clique em qualquer selo abre diretamente o modal da especialidade
                medallions.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const specId = btn.getAttribute('data-spec-open');
                        if (specId && typeof window.openSpecialtyById === 'function') {
                            window.openSpecialtyById(specId, btn);
                        }
                    });
                });

                if (!reducedMotion) {
                    const medData = medallions.map((el, idx) => ({
                        el,
                        disc: el.querySelector('.holo-medallion-disc'),
                        cd: el.querySelector('.holo-medallion-cd'),
                        prism: el.querySelector('.holo-medallion-prism'),
                        baseAngle: parseFloat(el.getAttribute('data-base-angle') || '-24'),
                        phase: ((idx % 4) - 1.5) * 0.055,
                        rect: null
                    }));

                    const applyMedallionGpu = (item, nx, ny, maxTilt = 10, scale = 1.05) => {
                        const cx = Math.max(0, Math.min(1, nx));
                        const cy = Math.max(0, Math.min(1, ny));
                        const dx = (cx - 0.5) * 2; // -1 .. 1
                        const dy = (cy - 0.5) * 2; // -1 .. 1

                        // Escrita direta de transform em nós folha -> rotação bem sutil e natural (0 Paint / 0 Layout)
                        if (item.disc) {
                            item.disc.style.transform = `perspective(760px) rotateX(${(-dy * maxTilt).toFixed(2)}deg) rotateY(${(dx * maxTilt).toFixed(2)}deg) scale(${scale})`;
                        }
                        if (item.cd) {
                            item.cd.style.transform = `rotate(${(item.baseAngle + dx * 18 + dy * 12).toFixed(1)}deg) translateZ(0)`;
                        }
                        if (item.prism) {
                            item.prism.style.transform = `translate3d(${(dx * 16).toFixed(1)}px, ${(dy * 16).toFixed(1)}px, 0)`;
                        }
                    };

                    const resetMedallionGpu = (item) => {
                        item.el.classList.remove('is-tilting');
                        if (item.disc) item.disc.style.transform = '';
                        if (item.cd) item.cd.style.transform = '';
                        if (item.prism) item.prism.style.transform = '';
                    };

                    // Pausa flutuação e giroscópio quando a seção está fora da tela (0% CPU/GPU)
                    let sectionInView = true;
                    if ('IntersectionObserver' in window) {
                        const io = new IntersectionObserver((entries) => {
                            sectionInView = Boolean(entries[0] && entries[0].isIntersecting);
                            credSection.classList.toggle('is-offscreen', !sectionInView);
                        }, { rootMargin: '120px 0px' });
                        io.observe(credSection);
                    }

                    // 1) Desktop: anima SOMENTE o selo sob o cursor, com rect cacheado no pointerenter (zero reflow!)
                    let activeItem = null;
                    let pendingX = 0;
                    let pendingY = 0;
                    let medRaf = 0;

                    const flushMedPointer = () => {
                        medRaf = 0;
                        if (!activeItem || !activeItem.rect) return;
                        const r = activeItem.rect;
                        const nx = (pendingX - r.left) / (r.width || 1);
                        const ny = (pendingY - r.top) / (r.height || 1);
                        applyMedallionGpu(activeItem, nx, ny, 10, 1.05);
                    };

                    medData.forEach((item) => {
                        item.el.addEventListener('pointerenter', (e) => {
                            if (e.pointerType === 'touch') return;
                            item.rect = item.el.getBoundingClientRect();
                            activeItem = item;
                            item.el.classList.add('is-tilting');
                            pendingX = e.clientX;
                            pendingY = e.clientY;
                            if (!medRaf) medRaf = requestAnimationFrame(flushMedPointer);
                        }, { passive: true });

                        item.el.addEventListener('pointermove', (e) => {
                            if (e.pointerType === 'touch') return;
                            if (activeItem !== item) {
                                item.rect = item.el.getBoundingClientRect();
                                activeItem = item;
                                item.el.classList.add('is-tilting');
                            }
                            pendingX = e.clientX;
                            pendingY = e.clientY;
                            if (!medRaf) medRaf = requestAnimationFrame(flushMedPointer);
                        }, { passive: true });

                        item.el.addEventListener('pointerleave', () => {
                            if (activeItem === item) activeItem = null;
                            item.rect = null;
                            resetMedallionGpu(item);
                        }, { passive: true });
                    });

                    // 2) Smartphone: Giroscópio (DeviceOrientationEvent) 100% GPU transform + deadband + pausa offscreen
                    const isTouchLike = window.matchMedia && window.matchMedia('(hover: none), (pointer: coarse)').matches;
                    const gyroBtn = document.getElementById('holo-gyro-btn');
                    let gyroActive = false;

                    // 1b) Brilho holográfico suave ligado ao scroll (100% GPU transform, pausado quando fora da tela ou em hover/giroscópio)
                    let scrollHoloRaf = 0;
                    const flushScrollHolo = () => {
                        scrollHoloRaf = 0;
                        if (!sectionInView || gyroActive) return;
                        const rect = credSection.getBoundingClientRect();
                        const vh = window.innerHeight || 1;
                        // Progresso -1 .. 1 enquanto a seção atravessa a viewport
                        const p = Math.max(-1, Math.min(1, ((vh * 0.5) - (rect.top + rect.height * 0.5)) / (vh * 0.65)));
                        for (let i = 0; i < medData.length; i++) {
                            const item = medData[i];
                            if (activeItem === item) continue;
                            const wave = p + item.phase * 2.2;
                            if (item.cd) {
                                item.cd.style.transform = `rotate(${(item.baseAngle + wave * 28).toFixed(1)}deg) translateZ(0)`;
                            }
                            if (item.prism) {
                                item.prism.style.transform = `translate3d(${(wave * 14).toFixed(1)}px, ${(-wave * 10).toFixed(1)}px, 0)`;
                            }
                        }
                    };
                    window.addEventListener('scroll', () => {
                        if (!sectionInView || gyroActive || scrollHoloRaf) return;
                        scrollHoloRaf = requestAnimationFrame(flushScrollHolo);
                    }, { passive: true });
                    flushScrollHolo();
                    let baseBeta = null;
                    let baseGamma = null;
                    let curNx = 0.5;
                    let curNy = 0.5;
                    let targetNx = 0.5;
                    let targetNy = 0.5;
                    let gyroRaf = 0;

                    const stepGyro = () => {
                        gyroRaf = 0;
                        if (!gyroActive || !sectionInView) return;
                        curNx += (targetNx - curNx) * 0.18;
                        curNy += (targetNy - curNy) * 0.18;

                        for (let i = 0; i < medData.length; i++) {
                            const item = medData[i];
                            applyMedallionGpu(item, curNx + item.phase, curNy - item.phase * 0.6, 9, 1);
                        }

                        if (Math.abs(targetNx - curNx) > 0.008 || Math.abs(targetNy - curNy) > 0.008) {
                            gyroRaf = requestAnimationFrame(stepGyro);
                        }
                    };

                    const onDeviceOrientation = (ev) => {
                        if (!sectionInView || ev.beta == null || ev.gamma == null) return;
                        if (baseBeta === null) baseBeta = ev.beta;
                        if (baseGamma === null) baseGamma = ev.gamma;

                        const dGamma = Math.max(-32, Math.min(32, ev.gamma - baseGamma));
                        const dBeta = Math.max(-28, Math.min(28, ev.beta - baseBeta));
                        baseGamma += (ev.gamma - baseGamma) * 0.015;
                        baseBeta += (ev.beta - baseBeta) * 0.015;

                        const nextNx = 0.5 + (dGamma / 32) * 0.5;
                        const nextNy = 0.5 + (dBeta / 28) * 0.5;
                        if (Math.abs(nextNx - targetNx) < 0.006 && Math.abs(nextNy - targetNy) < 0.006) return;
                        targetNx = nextNx;
                        targetNy = nextNy;

                        if (!gyroRaf) gyroRaf = requestAnimationFrame(stepGyro);
                    };

                    const startGyro = () => {
                        if (gyroActive) return;
                        gyroActive = true;
                        baseBeta = null;
                        baseGamma = null;
                        credSection.classList.add('is-gyro-active');
                        window.addEventListener('deviceorientation', onDeviceOrientation, { passive: true });
                        if (gyroBtn) gyroBtn.hidden = true;
                    };

                    if (isTouchLike && typeof window.DeviceOrientationEvent !== 'undefined') {
                        if (typeof window.DeviceOrientationEvent.requestPermission === 'function') {
                            const probeGyro = (ev) => {
                                if (ev && (ev.beta !== null || ev.gamma !== null)) {
                                    window.removeEventListener('deviceorientation', probeGyro);
                                    startGyro();
                                    onDeviceOrientation(ev);
                                }
                            };
                            window.addEventListener('deviceorientation', probeGyro, { passive: true });

                            if (gyroBtn) {
                                gyroBtn.hidden = false;
                                gyroBtn.addEventListener('click', () => {
                                    window.removeEventListener('deviceorientation', probeGyro);
                                    window.DeviceOrientationEvent.requestPermission()
                                        .then((state) => {
                                            if (state === 'granted') startGyro();
                                            else gyroBtn.hidden = true;
                                        })
                                        .catch(() => { gyroBtn.hidden = true; });
                                });
                            }
                        } else {
                            startGyro();
                        }
                    }
                }
            }

            // -----------------------------------------------------------------
            // AVISOS PUSH DO CRONOGRAMA — OneSignal Web SDK v16 (Opt-in / Opt-out)
            // -----------------------------------------------------------------
            const pushCard = document.getElementById('push-alerts-card');
            const pushBtn = document.getElementById('push-subscribe-btn');
            const pushBtnLabel = document.getElementById('push-subscribe-label');
            const pushUnsubBtn = document.getElementById('push-unsubscribe-btn');
            const pushStatusEl = document.getElementById('push-alerts-status');

            if (pushCard && pushBtn) {
                const cfg = window.UFF_SITE_CONFIG || {};
                const appId = typeof cfg.oneSignalAppId === 'string' ? cfg.oneSignalAppId.trim() : '';
                const allowedHosts = Array.isArray(cfg.oneSignalAllowedHosts) && cfg.oneSignalAllowedHosts.length
                    ? cfg.oneSignalAllowedHosts
                    : ['www.medicina.uff.br', 'medicina.uff.br'];
                const host = (window.location.hostname || '').toLowerCase();
                const isAllowedOrigin = allowedHosts.some((h) => host === h.toLowerCase());
                const ua = navigator.userAgent || '';
                const isIOS = /iPad|iPhone|iPod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
                const isStandalone = Boolean(
                    (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) ||
                    window.navigator.standalone
                );

                const setStatus = (msg, tone = 'ok') => {
                    if (!pushStatusEl) return;
                    if (!msg) {
                        pushStatusEl.hidden = true;
                        pushStatusEl.textContent = '';
                        return;
                    }
                    pushStatusEl.hidden = false;
                    pushStatusEl.textContent = msg;
                    pushStatusEl.classList.toggle('is-warn', tone === 'warn');
                    pushStatusEl.classList.toggle('is-info', tone === 'info');
                };

                const setSubscribedUI = (subscribed) => {
                    pushBtn.classList.toggle('is-subscribed', subscribed);
                    if (pushBtnLabel) {
                        pushBtnLabel.textContent = subscribed
                            ? 'Notificações ativadas ✓'
                            : 'Ativar notificações';
                    }
                    if (pushUnsubBtn) pushUnsubBtn.hidden = !subscribed;
                };

                let oneSignalInstance = null;
                let isSubscribed = false;

                // Detecta escopo da subpasta automaticamente (ex.: /editalUnificado/)
                const pathMatch = (window.location.pathname || '/').match(/^(\/[^/]+)\//);
                const baseScope = pathMatch ? `${pathMatch[1]}/` : '/';
                const swBaseNoSlash = baseScope.replace(/^\//, '');

                if (appId && isAllowedOrigin) {
                    window.OneSignalDeferred = window.OneSignalDeferred || [];
                    window.OneSignalDeferred.push(async (OneSignal) => {
                        try {
                            await OneSignal.init({
                                appId,
                                serviceWorkerPath: `${swBaseNoSlash}OneSignalSDKWorker.js`,
                                serviceWorkerUpdaterPath: `${swBaseNoSlash}OneSignalSDKUpdaterWorker.js`,
                                serviceWorkerParam: { scope: baseScope },
                                notifyButton: { enable: false },
                                promptOptions: {
                                    slidedown: { prompts: [] }
                                }
                            });
                            oneSignalInstance = OneSignal;

                            const refreshSubState = () => {
                                const optedIn = Boolean(
                                    OneSignal.User &&
                                    OneSignal.User.PushSubscription &&
                                    OneSignal.User.PushSubscription.optedIn
                                );
                                isSubscribed = optedIn;
                                setSubscribedUI(optedIn);
                            };

                            refreshSubState();
                            if (OneSignal.User && OneSignal.User.PushSubscription && typeof OneSignal.User.PushSubscription.addEventListener === 'function') {
                                OneSignal.User.PushSubscription.addEventListener('change', refreshSubState);
                            }

                            // Desinscrição automática com 1 toque vinda do botão na própria notificação (?desativar_avisos=1)
                            const params = new URLSearchParams(window.location.search || '');
                            if (params.get('desativar_avisos') === '1') {
                                if (OneSignal.User && OneSignal.User.PushSubscription) {
                                    await OneSignal.User.PushSubscription.optOut();
                                }
                                isSubscribed = false;
                                setSubscribedUI(false);
                                if (typeof window.clarity === 'function') {
                                    window.clarity('event', 'push_opt_out_notification');
                                }
                                setStatus('Pronto — suas notificações foram canceladas. Você não receberá mais avisos (mas pode reativar quando quiser).', 'info');
                                try {
                                    params.delete('desativar_avisos');
                                    const cleanQs = params.toString();
                                    const cleanUrl = window.location.pathname + (cleanQs ? '?' + cleanQs : '') + (window.location.hash || '');
                                    window.history.replaceState({}, '', cleanUrl);
                                } catch (_) {}
                                pushCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                        } catch (_) {
                            // Falha silenciosa se bloqueador de anúncios impedir OneSignal
                        }
                    });

                    let oneSignalLoaded = false;
                    const loadOneSignalSdk = () => {
                        if (oneSignalLoaded) return;
                        oneSignalLoaded = true;
                        const s = document.createElement('script');
                        s.src = 'https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js';
                        s.defer = true;
                        document.head.appendChild(s);
                    };

                    const initParams = new URLSearchParams(window.location.search || '');
                    if (initParams.get('desativar_avisos') === '1') {
                        loadOneSignalSdk();
                    } else {
                        pushBtn.addEventListener('pointerenter', loadOneSignalSdk, { once: true });
                        pushBtn.addEventListener('click', loadOneSignalSdk, { once: true });
                        if ('IntersectionObserver' in window) {
                            const pushIo = new IntersectionObserver((entries) => {
                                if (entries.some((e) => e.isIntersecting)) {
                                    pushIo.disconnect();
                                    loadOneSignalSdk();
                                }
                            }, { rootMargin: '500px 0px' });
                            pushIo.observe(pushCard);
                        }
                        const kickPushIdle = () => {
                            if ('requestIdleCallback' in window) {
                                requestIdleCallback(loadOneSignalSdk, { timeout: 4500 });
                            } else {
                                setTimeout(loadOneSignalSdk, 4000);
                            }
                        };
                        if (document.readyState === 'complete') {
                            setTimeout(kickPushIdle, 3000);
                        } else {
                            window.addEventListener('load', () => setTimeout(kickPushIdle, 3000), { once: true });
                        }
                    }
                }

                pushBtn.addEventListener('click', async () => {
                    if (isSubscribed) {
                        setStatus('Suas notificações já estão ativas. Se quiser interromper, clique em "Não receber mais notificações".', 'ok');
                        return;
                    }

                    // iOS Safari fora da Tela de Início não suporta Web Push (limitação da Apple)
                    if (isIOS && !isStandalone) {
                        setStatus('No iPhone/iPad: toque em Compartilhar (↑) → "Adicionar à Tela de Início", abra o ícone "Medicina UFF" e toque aqui para ativar — ou use "Lembrar no calendário" abaixo.', 'info');
                        return;
                    }

                    if (!('Notification' in window) || !('serviceWorker' in navigator)) {
                        setStatus('Este navegador não suporta notificações push. Use os botões "Lembrar no calendário" nas etapas abaixo.', 'warn');
                        return;
                    }

                    if (!isAllowedOrigin) {
                        setStatus('As notificações push ficam ativas no endereço oficial medicina.uff.br/editalUnificado/.', 'info');
                        return;
                    }

                    if (Notification.permission === 'denied') {
                        setStatus('As notificações estão bloqueadas neste navegador. Clique no cadeado ao lado do endereço do site para permitir e tente novamente.', 'warn');
                        return;
                    }

                    if (!oneSignalInstance) {
                        setStatus('Aguarde um instante ou desative bloqueadores de conteúdo para ativar os avisos.', 'warn');
                        return;
                    }

                    pushBtn.disabled = true;
                    setStatus('Aguardando autorização do navegador...', 'info');
                    try {
                        // Evita chamar requestPermission() + optIn() em sequência (causava 2x Welcome Notification)
                        if (Notification.permission === 'granted') {
                            if (oneSignalInstance.User && oneSignalInstance.User.PushSubscription) {
                                await oneSignalInstance.User.PushSubscription.optIn();
                            }
                        } else {
                            await oneSignalInstance.Notifications.requestPermission();
                        }

                        const optedIn = Boolean(
                            (oneSignalInstance.User &&
                             oneSignalInstance.User.PushSubscription &&
                             oneSignalInstance.User.PushSubscription.optedIn) ||
                            Notification.permission === 'granted'
                        );
                        isSubscribed = optedIn;
                        setSubscribedUI(optedIn);
                        if (optedIn) {
                            if (typeof window.clarity === 'function') {
                                window.clarity('event', 'push_opt_in');
                            }
                            setStatus('Notificações ativadas! Avisaremos quando cada etapa começar e quando o prazo estiver acabando.', 'ok');
                        } else {
                            setStatus('Permissão não concedida. Você pode ativar a qualquer momento clicando no botão acima.', 'warn');
                        }
                    } catch (_) {
                        setStatus('Não foi possível ativar as notificações agora. Verifique as permissões do navegador.', 'warn');
                    } finally {
                        pushBtn.disabled = false;
                    }
                });

                if (pushUnsubBtn) {
                    pushUnsubBtn.addEventListener('click', async () => {
                        if (!oneSignalInstance) return;
                        pushUnsubBtn.disabled = true;
                        try {
                            if (oneSignalInstance.User && oneSignalInstance.User.PushSubscription) {
                                await oneSignalInstance.User.PushSubscription.optOut();
                            }
                            isSubscribed = false;
                            setSubscribedUI(false);
                            if (typeof window.clarity === 'function') {
                                window.clarity('event', 'push_opt_out');
                            }
                            setStatus('Pronto — você não receberá mais notificações. Se mudar de ideia, é só ativar novamente.', 'info');
                        } catch (_) {
                            setStatus('Não foi possível desativar agora. Tente novamente.', 'warn');
                        } finally {
                            pushUnsubBtn.disabled = false;
                        }
                    });
                }
            }
});
