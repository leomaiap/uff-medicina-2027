/**
 * ============================================================================
 * CONFIGURAÇÃO PRINCIPAL DO SITE — CONCURSO UNIFICADO FACMED UFF 2027
 * ============================================================================
 * Edite apenas este arquivo (inclusive direto pelo navegador no GitHub),
 * sem precisar rodar build.
 *
 * COMO VOLTAR O CRONOGRAMA QUANDO O EDITAL OFICIAL SAIR:
 *   - editalPublicado: false -> Modo "Aguardando Edital" (exibe Lista de Espera Tally e oculta #cronograma)
 *   - editalPublicado: true  -> Modo "Edital Publicado" (oculta Lista de Espera e reativa #cronograma + Countdown)
 */
window.UFF_SITE_CONFIG = {
    // Mude de `false` para `true` assim que o Edital Oficial for publicado:
    editalPublicado: true,

    // Link oficial do Edital publicado (CMM nº 1/2026):
    editalUrl: 'https://editais.uff.br/11855',

    // Cole aqui o link do seu formulário Tally (ex.: 'https://tally.so/r/SEU_ID'):
    tallyUrl: 'https://tally.so/r/8NL40Y',

    // Notificações Web Push (OneSignal — ativo no domínio oficial medicina.uff.br/editalUnificado/)
    oneSignalAppId: 'a28ba601-eed0-44a7-9b3e-a04164758b47',
    oneSignalAllowedHosts: ['www.medicina.uff.br', 'medicina.uff.br'],

    // Compartilhamento do edital + métricas internas (contador PHP no servidor + Clarity + Google Analytics 4)
    shareUrl: 'https://www.medicina.uff.br/editalUnificado/',
    shareEndpoint: 'api/share-count.php',
    // Google Analytics 4 oficial (mesmo ID ativo em siteFacMedUFF/novo site/concursoLatoSensu2026.php)
    ga4MeasurementId: 'G-GPLHRB7HWS'
};

// Aplica o modo antes da primeira pintura (sem flash visual entre modos)
document.documentElement.dataset.siteMode = window.UFF_SITE_CONFIG.editalPublicado
    ? 'published'
    : 'waiting';
