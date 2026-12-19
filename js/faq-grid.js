/**
 * UFF Medicina 2027 — FAQ em Grid Numerado por Categoria
 * 8 categorias e 55 perguntas oficiais (Edital Unificado CMM nº 01/2026)
 * Sem contornos e sem pílulas — expansão fluida no próprio grid
 */
document.addEventListener('DOMContentLoaded', () => {
    const faqGrid = document.getElementById('faq-grid');
    if (!faqGrid) return;

    const FAQ_CATEGORIES = [
    {
        "num": "01",
        "title": "Informações gerais",
        "teaser": "Gratuidade, residência, vagas, carga horária, bolsas e canais oficiais",
        "items": [
            {
                "num": "1.1",
                "q": "Os cursos de especialização são gratuitos?",
                "a": "Sim. Os cursos são integralmente gratuitos, sendo cobrada apenas a taxa de inscrição de R$ 400,00 dos candidatos não isentos."
            },
            {
                "num": "1.2",
                "q": "Os cursos são de residência médica?",
                "a": "Não. São cursos de pós-graduação lato sensu, na modalidade especialização, oferecidos pela Universidade Federal Fluminense."
            },
            {
                "num": "1.3",
                "q": "Quais cursos são oferecidos, quantas vagas estão disponíveis e qual é a duração de cada curso?",
                "a": "Essas informações estão disponíveis no quadro constante do item 1.1 do Edital Unificado."
            },
            {
                "num": "1.4",
                "q": "Quais são os pré-requisitos para ingresso em cada curso?",
                "a": "Os requisitos de formação acadêmica e experiência profissional estão especificados no item 1.1 do edital."
            },
            {
                "num": "1.5",
                "q": "Qual é a carga horária dos cursos?",
                "a": "A carga horária e a duração de cada curso estão especificadas no item 1.1 do edital."
            },
            {
                "num": "1.6",
                "q": "Os cursos oferecem bolsa de estudos?",
                "a": "Não há previsão de concessão de bolsas de estudos."
            },
            {
                "num": "1.7",
                "q": "Onde posso acompanhar as publicações referentes ao processo seletivo?",
                "a": "No <a href=\"https://editais.uff.br/11855\" data-edital-link target=\"_blank\" rel=\"noopener noreferrer\" class=\"faq-inline-link\">Portal de Editais da UFF</a>, no site da Faculdade de Medicina e no Instagram."
            }
        ]
    },
    {
        "num": "02",
        "title": "Inscrições e isenção",
        "teaser": "PASUFF, múltiplos cursos, formandos, isenção e devolução de taxa",
        "items": [
            {
                "num": "2.1",
                "q": "Como faço minha inscrição?",
                "a": "A inscrição e o pagamento de taxas deverão ser realizados exclusivamente pelo <a href=\"https://app.uff.br/pasuff\" target=\"_blank\" rel=\"noopener noreferrer\" class=\"faq-inline-link\">PASUFF (app.uff.br/pasuff) ↗</a>"
            },
            {
                "num": "2.2",
                "q": "Posso me inscrever em mais de um curso?",
                "a": "As provas são realizadas simultaneamente, impossibilitando a participação na seleção de mais de um curso."
            },
            {
                "num": "2.3",
                "q": "Estou concluindo a graduação. Posso participar do processo seletivo?",
                "a": "Sim, desde que cumpra os pré-requisitos do curso pretendido e apresente, no ato da matrícula, o diploma de graduação ou declaração de conclusão de curso que ateste expressamente a realização da colação de grau. Neste último caso, o diploma deverá ser apresentado no prazo máximo de seis meses, sob pena de cancelamento da matrícula."
            },
            {
                "num": "2.4",
                "q": "Quem pode solicitar isenção da taxa de inscrição?",
                "a": "Podem solicitar a isenção da taxa de inscrição os servidores públicos federais da UFF, ativos ou aposentados, e os candidatos inscritos no Cadastro Único para Programas Sociais do Governo Federal (CadÚnico), cuja renda familiar mensal por pessoa seja igual ou inferior a meio salário mínimo, observados os prazos, procedimentos e requisitos estabelecidos no item 2 do Edital Unificado."
            },
            {
                "num": "2.5",
                "q": "Posso complementar a documentação após solicitar a isenção?",
                "a": "Não. A documentação deverá ser encaminhada integralmente, conforme as orientações do edital."
            },
            {
                "num": "2.6",
                "q": "Caso meu pedido de isenção seja indeferido, poderei participar do processo seletivo?",
                "a": "Sim, desde que realize a inscrição mediante o pagamento da taxa dentro do prazo estabelecido."
            },
            {
                "num": "2.7",
                "q": "Em caso de desistência, posso solicitar a devolução da taxa de inscrição?",
                "a": "Não haverá devolução de taxa de inscrição, exceto na possibilidade de não realização do processo seletivo."
            }
        ]
    },
    {
        "num": "03",
        "title": "Candidatos estrangeiros e brasileiros formados no exterior",
        "teaser": "Vagas específicas, revalidação de diploma, Celpe-Bras e convênios",
        "items": [
            {
                "num": "3.1",
                "q": "Candidatos estrangeiros podem participar do processo seletivo?",
                "a": "Sim, desde que atendam aos requisitos acadêmicos e documentais estabelecidos no edital."
            },
            {
                "num": "3.2",
                "q": "Quais cursos oferecem vagas específicas para estrangeiros?",
                "a": "A distribuição das vagas está disponível no item 1.1 do edital."
            },
            {
                "num": "3.3",
                "q": "É necessário revalidar o diploma obtido no exterior?",
                "a": "A exigência varia conforme o curso pretendido. Consulte o item 1.4 do edital."
            },
            {
                "num": "3.4",
                "q": "É necessário comprovar proficiência em língua portuguesa?",
                "a": "Sim. Os candidatos estrangeiros deverão apresentar, no ato da matrícula, o Certificado de Proficiência em Língua Portuguesa para Estrangeiros (Celpe-Bras), no nível intermediário superior. Estão dispensados dessa exigência os candidatos nacionais de países integrantes da Comunidade dos Países de Língua Portuguesa (CPLP), conforme o item 1.2 do Edital Unificado."
            },
            {
                "num": "3.5",
                "q": "A existência de convênio entre minha universidade e a UFF garante ingresso na especialização?",
                "a": "Não. O ingresso está condicionado ao cumprimento dos requisitos e à aprovação no processo seletivo."
            }
        ]
    },
    {
        "num": "04",
        "title": "Prova escrita e etapas do processo seletivo",
        "teaser": "Data, local, horários, salas, conteúdo programático e documento digital",
        "items": [
            {
                "num": "4.1",
                "q": "Quando será realizada a prova escrita?",
                "a": "No domingo, 31 de janeiro de 2027."
            },
            {
                "num": "4.2",
                "q": "Onde serão realizadas as provas?",
                "a": "Na Faculdade de Medicina da UFF, situada na Rua Ataíde Parreiras, nº 100, bairro de Fátima, Niterói/RJ."
            },
            {
                "num": "4.3",
                "q": "Qual é o horário de realização das provas?",
                "a": "As provas serão realizadas no dia 31 de janeiro de 2027 (domingo). Os portões serão fechados impreterivelmente às 09:00h, sendo recomendado o comparecimento ao local de prova às 08:00h. Não será permitido o ingresso de candidatos após o fechamento dos portões."
            },
            {
                "num": "4.4",
                "q": "Como saberei em qual sala realizarei a prova?",
                "a": "As informações serão divulgadas no <a href=\"https://editais.uff.br/11855\" data-edital-link target=\"_blank\" rel=\"noopener noreferrer\" class=\"faq-inline-link\">Portal de Editais da UFF</a> e por e-mail, conforme o cronograma do processo seletivo."
            },
            {
                "num": "4.5",
                "q": "Haverá entrevista?",
                "a": "Não. O processo seletivo será constituído por prova escrita e, quando prevista, análise curricular."
            },
            {
                "num": "4.6",
                "q": "Quais cursos não possuem etapa de análise curricular?",
                "a": "Anestesiologia, Cardiologia e Pneumologia."
            },
            {
                "num": "4.7",
                "q": "Onde encontro o conteúdo programático para estudar?",
                "a": "No Anexo III, que apresenta o conteúdo programático específico de cada curso."
            },
            {
                "num": "4.8",
                "q": "Quantas questões terá a prova e qual será a nota mínima para aprovação?",
                "a": "A composição das provas e os critérios de aprovação estão estabelecidos nos itens 5 e 7 do edital, de acordo com as especificidades de cada curso."
            },
            {
                "num": "4.9",
                "q": "Posso apresentar documento de identidade digital para realizar a prova?",
                "a": "Sim, desde que apresentado diretamente no aplicativo oficial. Fotografias e capturas de tela não serão aceitas."
            },
            {
                "num": "4.10",
                "q": "Haverá segunda chamada para a prova escrita?",
                "a": "Não."
            }
        ]
    },
    {
        "num": "05",
        "title": "Análise curricular",
        "teaser": "Convocação, entrega presencial, pontuação, originais e pesos",
        "items": [
            {
                "num": "5.1",
                "q": "Todos os candidatos aprovados na prova escrita serão convocados para a análise curricular?",
                "a": "Não. Exclusivamente nos cursos em que estiver prevista a análise curricular, serão convocados para a segunda etapa os candidatos aprovados e melhor classificados na prova escrita, em número correspondente ao triplo do número de vagas oferecidas por curso (item 7.4 do edital). Em caso de empate na nota da prova escrita, serão convocados todos os candidatos com nota igual à do último classificado."
            },
            {
                "num": "5.2",
                "q": "Quando e onde devo entregar a documentação para análise curricular?",
                "a": "A entrega ocorrerá de 15 a 17 de fevereiro de 2027, das 09:00h às 16:00h, na Secretaria Geral de Pós-Graduação (6º andar do prédio da Faculdade de Medicina), conforme as orientações do item 9 do edital."
            },
            {
                "num": "5.3",
                "q": "Quais documentos devo apresentar para análise curricular?",
                "a": "A documentação exigida e os procedimentos de entrega estão estabelecidos no item 9 do edital."
            },
            {
                "num": "5.4",
                "q": "Onde posso consultar os critérios de pontuação do currículo?",
                "a": "No Anexo II do edital, que apresenta os critérios de pontuação específicos de cada curso."
            },
            {
                "num": "5.5",
                "q": "Posso encaminhar a documentação por e-mail?",
                "a": "Não. A documentação deverá ser entregue presencialmente."
            },
            {
                "num": "5.6",
                "q": "Outra pessoa poderá entregar minha documentação?",
                "a": "Sim, observadas as orientações estabelecidas no edital."
            },
            {
                "num": "5.7",
                "q": "Os documentos originais ficarão retidos na Secretaria?",
                "a": "Não. Os documentos originais serão devolvidos após a conferência."
            },
            {
                "num": "5.8",
                "q": "Certificados emitidos eletronicamente serão aceitos?",
                "a": "Sim, desde que possuam mecanismos que permitam verificar sua autenticidade."
            },
            {
                "num": "5.9",
                "q": "Posso complementar ou substituir documentos após a entrega do currículo?",
                "a": "Não. A documentação deverá ser entregue integralmente, em ato único."
            },
            {
                "num": "5.10",
                "q": "Qual é o peso da análise curricular na nota final?",
                "a": "Os pesos atribuídos às etapas do processo seletivo estão estabelecidos no edital, conforme o curso pretendido."
            }
        ]
    },
    {
        "num": "06",
        "title": "Resultados e recursos",
        "teaser": "Publicação dos resultados, cronograma, formulário e prazos de recurso",
        "items": [
            {
                "num": "6.1",
                "q": "Onde serão publicados os resultados do processo seletivo?",
                "a": "No <a href=\"https://editais.uff.br/11855\" data-edital-link target=\"_blank\" rel=\"noopener noreferrer\" class=\"faq-inline-link\">Portal de Editais da UFF</a>."
            },
            {
                "num": "6.2",
                "q": "Quando serão divulgados os resultados?",
                "a": "As datas de divulgação de todos os resultados estão estabelecidas no cronograma constante do item 13 do edital."
            },
            {
                "num": "6.3",
                "q": "Como posso interpor recurso?",
                "a": "Mediante preenchimento do formulário constante do Anexo VI, devidamente assinado eletronicamente por certificado GOV ou similar e encaminhado em PDF para <a href=\"mailto:concursos.cmm@id.uff.br\" class=\"faq-inline-link\">concursos.cmm@id.uff.br</a>."
            },
            {
                "num": "6.4",
                "q": "Quais são os prazos para interposição de recursos?",
                "a": "Os prazos estão estabelecidos no item 13 do edital."
            }
        ]
    },
    {
        "num": "07",
        "title": "Matrícula e início das atividades acadêmicas",
        "teaser": "Pré-matrícula no CANDIDATURAPOS, documentos, cadastro reserva e integração",
        "items": [
            {
                "num": "7.1",
                "q": "Quando será realizada a matrícula?",
                "a": "De 1º a 4 de março de 2027."
            },
            {
                "num": "7.2",
                "q": "A matrícula será presencial?",
                "a": "Não. A pré-matrícula será realizada eletronicamente pelo sistema CANDIDATURAPOS, mediante inserção da documentação exigida, conforme o endereço eletrônico de acesso e as orientações que serão futuramente encaminhadas por e-mail pela Comissão Organizadora aos candidatos no momento da convocação oficial (item 14.1 do edital)."
            },
            {
                "num": "7.3",
                "q": "Quais documentos serão exigidos para matrícula?",
                "a": "A relação de documentos e os procedimentos de matrícula estão estabelecidos no item 14 do edital."
            },
            {
                "num": "7.4",
                "q": "Posso apresentar declaração de conclusão da graduação em substituição ao diploma?",
                "a": "Sim. Será aceita, no ato da matrícula, a declaração de conclusão de curso que ateste expressamente a realização da colação de grau. O diploma de graduação deverá ser apresentado no prazo máximo de seis meses, sob pena de cancelamento da matrícula."
            },
            {
                "num": "7.5",
                "q": "O que significa cadastro de reserva?",
                "a": "É a relação de candidatos classificados além do número de vagas imediatas, cuja convocação está condicionada à disponibilidade de vagas e às disposições do edital."
            },
            {
                "num": "7.6",
                "q": "A participação no Curso de Integração Acadêmica é obrigatória?",
                "a": "Sim, observadas as condições estabelecidas no item 11.3 do edital."
            },
            {
                "num": "7.7",
                "q": "Quando terão início as atividades acadêmicas?",
                "a": "As datas de início das atividades de cada curso estão disponíveis no item 1.1 do edital."
            }
        ]
    },
    {
        "num": "08",
        "title": "Certificação acadêmica e titulação profissional",
        "teaser": "Certificado lato sensu, título de especialista, RQE e credenciamento",
        "items": [
            {
                "num": "8.1",
                "q": "Qual é a diferença entre certificado de especialização e título de especialista?",
                "a": "O certificado de especialização comprova a conclusão de um curso de pós-graduação lato sensu. O título de especialista, no âmbito médico, constitui uma certificação profissional sujeita a requisitos específicos de titulação."
            },
            {
                "num": "8.2",
                "q": "A conclusão do curso confere automaticamente o Registro de Qualificação de Especialista (RQE)?",
                "a": "Não. A obtenção do RQE está condicionada ao cumprimento das exigências estabelecidas pelos órgãos competentes."
            },
            {
                "num": "8.3",
                "q": "Todos os cursos possuem credenciamento junto às respectivas sociedades ou associações profissionais?",
                "a": "Não. O credenciamento varia conforme o curso. Consulte as informações específicas disponibilizadas na página de cada especialização."
            },
            {
                "num": "8.4",
                "q": "A ausência de credenciamento junto a uma sociedade médica invalida o certificado emitido pela UFF?",
                "a": "Não. A certificação acadêmica universitária e o credenciamento perante sociedades profissionais possuem finalidades distintas."
            },
            {
                "num": "8.5",
                "q": "A conclusão de uma especialização permite realizar a prova de título de especialista?",
                "a": "Depende dos requisitos de elegibilidade estabelecidos pela respectiva sociedade ou associação profissional no edital de titulação vigente."
            }
        ]
    }
];

    function buildCategoryCard(cat, catIdx) {
        const card = document.createElement('article');
        card.className = 'faq-cat-card';
        card.dataset.catIndex = String(catIdx);

        const renderItem = (item, qIdx) => {
            const panelId = `faq-q-${cat.num}-${qIdx}`;
            const btnId = `faq-btn-${cat.num}-${qIdx}`;
            const openFirst = qIdx === 0;
            return `
                <div class="faq-q-item${openFirst ? ' is-open' : ''}">
                    <button id="${btnId}"
                            type="button"
                            class="faq-q-trigger"
                            aria-expanded="${openFirst ? 'true' : 'false'}"
                            aria-controls="${panelId}">
                        <span class="faq-q-num">${item.num}</span>
                        <span class="faq-q-title">${item.q}</span>
                        <span class="faq-q-toggle" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path class="faq-q-plus-v" d="M12 5v14"/>
                                <path d="M5 12h14"/>
                            </svg>
                        </span>
                    </button>
                    <div id="${panelId}" class="faq-q-answer-wrap" role="region" aria-labelledby="${btnId}">
                        <div class="faq-q-answer-inner">
                            <p class="faq-q-answer">${item.a}</p>
                        </div>
                    </div>
                </div>
            `;
        };
        const bodyId = `faq-cat-panel-${cat.num}`;
        card.innerHTML = `
            <span class="faq-cat-num" aria-hidden="true">${cat.num}</span>
            <button type="button"
                    class="faq-cat-trigger"
                    aria-expanded="false"
                    aria-controls="${bodyId}">
                <div class="faq-cat-copy">
                    <h3 class="faq-cat-title">${cat.title}</h3>
                    <p class="faq-cat-teaser">${cat.teaser}</p>
                </div>
                <div class="faq-cat-footer">
                    <span class="faq-cat-cta">
                        <span class="faq-cat-cta-text">Explorar dúvidas</span>
                        <svg class="faq-cat-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"/>
                            <path d="M13 6l6 6-6 6"/>
                        </svg>
                    </span>
                </div>
            </button>
            <div id="${bodyId}" class="faq-cat-panel" role="region" aria-label="${cat.title}">
                <div class="faq-cat-panel-inner">
                    <div class="faq-cat-toolbar">
                        <span class="faq-cat-toolbar-hint">Clique em cada pergunta para ler a resposta</span>
                        <button type="button" class="faq-cat-expand-all" data-expanded-all="false">Abrir todas</button>
                    </div>
                    <div class="faq-q-grid"></div>
                </div>
            </div>
        `;

        const catTrigger = card.querySelector('.faq-cat-trigger');
        const ctaText = card.querySelector('.faq-cat-cta-text');
        const expandAllBtn = card.querySelector('.faq-cat-expand-all');
        const qGridEl = card.querySelector('.faq-q-grid');
        let hydrated = false;

        function ensureQuestionsHydrated() {
            if (hydrated || !qGridEl) return;
            hydrated = true;
            const splitAt = Math.ceil(cat.items.length / 2);
            const leftColHtml = cat.items.slice(0, splitAt).map((item, idx) => renderItem(item, idx)).join('');
            const rightColHtml = cat.items.slice(splitAt).map((item, idx) => renderItem(item, splitAt + idx)).join('');
            qGridEl.innerHTML = `<div class="faq-q-col">${leftColHtml}</div><div class="faq-q-col">${rightColHtml}</div>`;
            qGridEl.querySelectorAll('.faq-q-trigger').forEach((qBtn) => {
                qBtn.addEventListener('click', () => {
                    const item = qBtn.closest('.faq-q-item');
                    if (!item) return;
                    const willOpenQ = !item.classList.contains('is-open');
                    item.classList.toggle('is-open', willOpenQ);
                    qBtn.setAttribute('aria-expanded', willOpenQ ? 'true' : 'false');
                    syncExpandAllLabel();
                });
            });
        }

        function syncExpandAllLabel() {
            if (!expandAllBtn) return;
            const qItems = Array.from(card.querySelectorAll('.faq-q-item'));
            const allOpen = qItems.length > 0 && qItems.every((el) => el.classList.contains('is-open'));
            expandAllBtn.dataset.expandedAll = allOpen ? 'true' : 'false';
            expandAllBtn.textContent = allOpen ? 'Recolher todas' : 'Abrir todas';
        }

        function setCardOpen(open) {
            if (open) ensureQuestionsHydrated();
            card.classList.toggle('is-open', open);
            catTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (ctaText) {
                ctaText.textContent = open ? 'Recolher categoria' : 'Explorar dúvidas';
            }
        }

        catTrigger.addEventListener('click', () => {
            const willOpen = !card.classList.contains('is-open');

            faqGrid.querySelectorAll('.faq-cat-card.is-open').forEach((other) => {
                if (other !== card) {
                    other.classList.remove('is-open');
                    const otherBtn = other.querySelector('.faq-cat-trigger');
                    const otherCta = other.querySelector('.faq-cat-cta-text');
                    if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
                    if (otherCta) otherCta.textContent = 'Explorar dúvidas';
                }
            });

            setCardOpen(willOpen);

            if (willOpen) {
                syncExpandAllLabel();
                if (typeof window.clarity === 'function') {
                    window.clarity('event', 'faq_categoria_' + cat.num);
                }
                // Garante enquadramento suave após a expansão da linha no grid
                requestAnimationFrame(() => {
                    setTimeout(() => {
                        const rect = card.getBoundingClientRect();
                        if (rect.top < 24 || rect.top > window.innerHeight * 0.65) {
                            const targetY = window.scrollY + rect.top - 28;
                            if (window.__lenis) {
                                window.__lenis.scrollTo(targetY, { duration: 0.65 });
                            } else {
                                window.scrollTo({ top: targetY, behavior: 'smooth' });
                            }
                        }
                    }, 140);
                });
            }
        });

        if (expandAllBtn) {
            expandAllBtn.addEventListener('click', () => {
                ensureQuestionsHydrated();
                const shouldOpenAll = expandAllBtn.dataset.expandedAll !== 'true';
                card.querySelectorAll('.faq-q-item').forEach((item) => {
                    item.classList.toggle('is-open', shouldOpenAll);
                    const btn = item.querySelector('.faq-q-trigger');
                    if (btn) btn.setAttribute('aria-expanded', shouldOpenAll ? 'true' : 'false');
                });
                syncExpandAllLabel();
            });
        }

        return card;
    }

    const frag = document.createDocumentFragment();
    FAQ_CATEGORIES.forEach((cat, idx) => {
        frag.appendChild(buildCategoryCard(cat, idx));
    });
    faqGrid.replaceChildren(frag);
});
