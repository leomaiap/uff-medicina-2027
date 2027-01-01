<?php
// Compactação gzip via PHP caso o Apache não esteja aplicando mod_deflate (economia ~75% no HTML)
if (PHP_SAPI !== 'cli'
    && extension_loaded('zlib')
    && !ini_get('zlib.output_compression')
    && !in_array('ob_gzhandler', ob_list_handlers(), true)
    && isset($_SERVER['HTTP_ACCEPT_ENCODING'])
    && strpos((string)$_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip') !== false) {
    @ob_start('ob_gzhandler');
}

$uffRawProto = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']))
    ? strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]))
    : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');
$uffProto = ($uffRawProto === 'https' || $uffRawProto === 'http') ? $uffRawProto : 'https';

// Evita Host Header Injection: prioriza SERVER_NAME configurado no servidor e valida formato estrito
$uffCandidateHost = trim((string)($_SERVER['SERVER_NAME'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost'));
if (!preg_match('/^[a-z0-9.-]+(?::[0-9]{1,5})?$/i', $uffCandidateHost)) {
    $uffCandidateHost = 'localhost';
}
$uffServerPort = (int)($_SERVER['SERVER_PORT'] ?? 0);
if (strpos($uffCandidateHost, ':') === false && $uffServerPort > 0
    && !(($uffProto === 'http' && $uffServerPort === 80) || ($uffProto === 'https' && $uffServerPort === 443))) {
    $uffCandidateHost .= ':' . $uffServerPort;
}

$uffDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$uffDir = preg_replace('/[^a-zA-Z0-9_\/.\-]/', '', $uffDir);
$uffBaseUrl = $uffProto . '://' . $uffCandidateHost . ($uffDir ? $uffDir . '/' : '/');
$uffBaseUrlEsc = htmlspecialchars($uffBaseUrl, ENT_QUOTES, 'UTF-8');

// Cache-busting dinâmico (hash + data de modificação do arquivo no servidor via filemtime)
$uffAssetVer = static function (string $relPath, string $fallbackHash = ''): string {
    $mtime = @filemtime(__DIR__ . '/' . ltrim($relPath, '/'));
    if ($mtime !== false) {
        return ($fallbackHash !== '' ? $fallbackHash . '-' : '') . (string)$mtime;
    }
    return $fallbackHash !== '' ? $fallbackHash : '1';
};
$uffCssVer = htmlspecialchars($uffAssetVer('css/bundle.min.css', '07798cba'), ENT_QUOTES, 'UTF-8');
$uffCfgVer = htmlspecialchars($uffAssetVer('js/site-config.js', 'eb04718c'), ENT_QUOTES, 'UTF-8');
$uffJsVer = htmlspecialchars($uffAssetVer('js/bundle.min.js', 'f646c7c4'), ENT_QUOTES, 'UTF-8');
$uffManifestVer = htmlspecialchars($uffAssetVer('manifest.webmanifest', '278407d3'), ENT_QUOTES, 'UTF-8');

// Preview dinâmico (WhatsApp / Telegram / Open Graph) quando compartilhado com ?curso=<slug>
$uffCourses = [
    'analises-clinicas' => [
        'title' => 'Análises Clínicas — Medicina UFF | Edital Unificado 2027 (Gratuita)',
        'ogTitle' => 'Análises Clínicas — Medicina UFF 2027 | Pós-Graduação Gratuita',
        'desc' => 'Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). 25 vagas (22 AC + 3 Ext) · 12 Meses. Inscrições pelo PASUFF.',
        'image' => 'assets/img/og/curso-analises-clinicas.jpg',
    ],
    'anestesiologia' => [
        'title' => 'Anestesiologia — Medicina UFF | Edital Unificado 2027 (Gratuita)',
        'ogTitle' => 'Anestesiologia — Medicina UFF 2027 | Pós-Graduação Gratuita',
        'desc' => 'Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). 02 vagas + CR* · 36 Meses · Credenciamento SBA. Inscrições pelo PASUFF.',
        'image' => 'assets/img/og/curso-anestesiologia.jpg',
    ],
    'cardiologia' => [
        'title' => 'Cardiologia — Medicina UFF | Edital Unificado 2027 (Gratuita)',
        'ogTitle' => 'Cardiologia — Medicina UFF 2027 | Pós-Graduação Gratuita',
        'desc' => 'Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). 18 vagas (15 AC + 3 Ext) · 2 Anos · Credenciamento SBC. Inscrições pelo PASUFF.',
        'image' => 'assets/img/og/curso-cardiologia.jpg',
    ],
    'dermatologia' => [
        'title' => 'Dermatologia — Medicina UFF | Edital Unificado 2027 (Gratuita)',
        'ogTitle' => 'Dermatologia — Medicina UFF 2027 | Pós-Graduação Gratuita',
        'desc' => 'Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). 02 vagas · 3 Anos · Credenciamento SBD. Inscrições pelo PASUFF.',
        'image' => 'assets/img/og/curso-dermatologia.jpg',
    ],
    'gastroenterologia' => [
        'title' => 'Gastroenterologia — Medicina UFF | Edital Unificado 2027 (Gratuita)',
        'ogTitle' => 'Gastroenterologia — Medicina UFF 2027 | Pós-Graduação Gratuita',
        'desc' => 'Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). 01 vaga · 2 Anos · Reconhecimento FBG. Inscrições pelo PASUFF.',
        'image' => 'assets/img/og/curso-gastroenterologia.jpg',
    ],
    'gerontologia' => [
        'title' => 'Gerontologia e Geriatria Interdisciplinar — Medicina UFF | Edital Unificado 2027 (Gratuita)',
        'ogTitle' => 'Gerontologia e Geriatria Interdisciplinar — Medicina UFF 2027 | Pós-Graduação Gratuita',
        'desc' => 'Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). 30 vagas (10 Médicos + 20 Demais Profissionais) · 2 Anos (Médicos) / 1 Ano e 6 Meses (Demais Profissionais) · Credenciamento SBGG. Inscrições pelo PASUFF.',
        'image' => 'assets/img/og/curso-gerontologia.jpg',
    ],
    'hematologia' => [
        'title' => 'Hematologia Clínica — Medicina UFF | Edital Unificado 2027 (Gratuita)',
        'ogTitle' => 'Hematologia Clínica — Medicina UFF 2027 | Pós-Graduação Gratuita',
        'desc' => 'Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). 02 vagas + CR* · 2 Anos. Inscrições pelo PASUFF.',
        'image' => 'assets/img/og/curso-hematologia.jpg',
    ],
    'neurologia' => [
        'title' => 'Neurologia — Medicina UFF | Edital Unificado 2027 (Gratuita)',
        'ogTitle' => 'Neurologia — Medicina UFF 2027 | Pós-Graduação Gratuita',
        'desc' => 'Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). 05 vagas + CR* · 3 Anos · Credenciamento ABN. Inscrições pelo PASUFF.',
        'image' => 'assets/img/og/curso-neurologia.jpg',
    ],
    'otorrinolaringologia' => [
        'title' => 'Otorrinolaringologia — Medicina UFF | Edital Unificado 2027 (Gratuita)',
        'ogTitle' => 'Otorrinolaringologia — Medicina UFF 2027 | Pós-Graduação Gratuita',
        'desc' => 'Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). 01 vaga + CR* · 3 Anos · Credenciamento ABORL-CCF. Inscrições pelo PASUFF.',
        'image' => 'assets/img/og/curso-otorrinolaringologia.jpg',
    ],
    'pediatria' => [
        'title' => 'Pediatria — Medicina UFF | Edital Unificado 2027 (Gratuita)',
        'ogTitle' => 'Pediatria — Medicina UFF 2027 | Pós-Graduação Gratuita',
        'desc' => 'Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). 03 vagas + CR* · 3 Anos. Inscrições pelo PASUFF.',
        'image' => 'assets/img/og/curso-pediatria.jpg',
    ],
    'pneumologia' => [
        'title' => 'Pneumologia — Medicina UFF | Edital Unificado 2027 (Gratuita)',
        'ogTitle' => 'Pneumologia — Medicina UFF 2027 | Pós-Graduação Gratuita',
        'desc' => 'Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). 08 vagas (6 AC + 2 Ext) · 2 Anos. Inscrições pelo PASUFF.',
        'image' => 'assets/img/og/curso-pneumologia.jpg',
    ],
    'psiquiatria' => [
        'title' => 'Psiquiatria — Medicina UFF | Edital Unificado 2027 (Gratuita)',
        'ogTitle' => 'Psiquiatria — Medicina UFF 2027 | Pós-Graduação Gratuita',
        'desc' => 'Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). 03 vagas + CR* · 3 Anos. Inscrições pelo PASUFF.',
        'image' => 'assets/img/og/curso-psiquiatria.jpg',
    ],
    'radiologia' => [
        'title' => 'Radiologia — Medicina UFF | Edital Unificado 2027 (Gratuita)',
        'ogTitle' => 'Radiologia — Medicina UFF 2027 | Pós-Graduação Gratuita',
        'desc' => 'Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). 02 vagas · 3 Anos · Credenciamento CBR. Inscrições pelo PASUFF.',
        'image' => 'assets/img/og/curso-radiologia.jpg',
    ],
    'radiologia-toracica' => [
        'title' => 'Radiologia e Diagnóstico por Imagem do Tórax — Medicina UFF | Edital Unificado 2027 (Gratuita)',
        'ogTitle' => 'Radiologia e Diagnóstico por Imagem do Tórax — Medicina UFF 2027 | Pós-Graduação Gratuita',
        'desc' => 'Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). 02 vagas · 1 Ano e 6 Meses. Inscrições pelo PASUFF.',
        'image' => 'assets/img/og/curso-radiologia-toracica.jpg',
    ],
];
$uffReqCurso = strtolower(trim((string)($_GET['curso'] ?? $_GET['especialidade'] ?? '')));
$uffReqCurso = preg_replace('/[^a-z0-9\-]/', '', $uffReqCurso);
$uffActiveCourse = ($uffReqCurso !== '' && isset($uffCourses[$uffReqCurso])) ? $uffCourses[$uffReqCurso] : null;

$uffPageTitle = $uffActiveCourse
    ? $uffActiveCourse['title']
    : 'Medicina UFF — Edital Unificado 2027 | Pós-Graduação e Especialização Gratuita';
$uffMetaDesc = $uffActiveCourse
    ? $uffActiveCourse['desc']
    : 'Edital Unificado 2027 da Faculdade de Medicina da UFF (CMM nº 01/2026). 14 cursos gratuitos de Pós-Graduação Lato Sensu e especialização médica em Niterói — inscrições via PASUFF, cronograma, vagas e credenciamentos.';
$uffOgTitle = $uffActiveCourse
    ? $uffActiveCourse['ogTitle']
    : 'Medicina UFF — Edital Unificado 2027 | Pós-Graduação Gratuita';
$uffOgDesc = $uffActiveCourse
    ? $uffActiveCourse['desc']
    : 'Pós-graduação Lato Sensu gratuita na Faculdade de Medicina da UFF. 14 cursos, 104+ vagas, cronograma, sociedades credenciadoras e edital (Turmas 2027).';
$uffOgUrl = $uffActiveCourse
    ? ($uffBaseUrl . '?curso=' . rawurlencode($uffReqCurso))
    : $uffBaseUrl;
$uffCanonicalUrl = $uffActiveCourse
    ? ('https://www.medicina.uff.br/editalUnificado/?curso=' . rawurlencode($uffReqCurso))
    : 'https://www.medicina.uff.br/editalUnificado/';
$uffOgImageRel = ($uffActiveCourse && !empty($uffActiveCourse['image']) && is_file(__DIR__ . '/' . $uffActiveCourse['image']))
    ? $uffActiveCourse['image']
    : 'assets/img/og-preview-uff-2027.jpg';
$uffOgImage = $uffBaseUrl . $uffOgImageRel . '?v=' . $uffAssetVer($uffOgImageRel);
$uffOgImageAlt = $uffActiveCourse
    ? $uffActiveCourse['ogTitle']
    : 'Medicina UFF — Concurso Unificado 2027 de Pós-Graduação Lato Sensu gratuita';

if (!headers_sent()) {
    // Garante que todos os visitantes sempre carreguem o HTML atualizado (com novos ?v= de CSS/JS)
    header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('Link: <' . $uffCanonicalUrl . '>; rel="canonical"');
}

$uffPageTitleEsc = htmlspecialchars($uffPageTitle, ENT_QUOTES, 'UTF-8');
$uffMetaDescEsc = htmlspecialchars($uffMetaDesc, ENT_QUOTES, 'UTF-8');
$uffOgTitleEsc = htmlspecialchars($uffOgTitle, ENT_QUOTES, 'UTF-8');
$uffOgDescEsc = htmlspecialchars($uffOgDesc, ENT_QUOTES, 'UTF-8');
$uffOgUrlEsc = htmlspecialchars($uffOgUrl, ENT_QUOTES, 'UTF-8');
$uffCanonicalUrlEsc = htmlspecialchars($uffCanonicalUrl, ENT_QUOTES, 'UTF-8');
$uffOgImageEsc = htmlspecialchars($uffOgImage, ENT_QUOTES, 'UTF-8');
$uffOgImageAltEsc = htmlspecialchars($uffOgImageAlt, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR" data-site-mode="published">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= $uffPageTitleEsc ?></title>
    
    <!-- SEO & Metadata (GitHub Pages marcado como noindex; site-php/ habilita indexação oficial) -->
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    <meta name="description" content="<?= $uffMetaDescEsc ?>">
    <meta name="author" content="Faculdade de Medicina — Universidade Federal Fluminense (UFF)">
    <meta name="theme-color" content="#006843">
    <link rel="manifest" href="manifest.webmanifest?v=<?= $uffManifestVer ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Medicina UFF">
    <link rel="apple-touch-icon" sizes="192x192" href="assets/img/icons/icon-192.png">
    <link rel="icon" href="favicon.ico" sizes="any">
    <link rel="icon" type="image/svg+xml" href="assets/img/icons/favicon.svg">
    <link rel="icon" type="image/png" sizes="48x48" href="assets/img/icons/favicon-48.png">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/img/icons/favicon-32.png">
    
    <!-- Canonical Oficial (evita conteúdo duplicado com espelhos/GitHub Pages) & Preview de Link -->
    <link rel="canonical" href="<?= $uffCanonicalUrlEsc ?>" />
    <meta property="og:site_name" content="Faculdade de Medicina da UFF" />
    <meta property="og:locale" content="pt_BR" />
    <meta property="og:type" content="website" />
    <meta property="og:url" content="<?= $uffOgUrlEsc ?>" />
    <meta property="og:title" content="<?= $uffOgTitleEsc ?>" />
    <meta property="og:description" content="<?= $uffOgDescEsc ?>" />
    <meta property="og:image" content="<?= $uffOgImageEsc ?>" />
    <meta property="og:image:secure_url" content="<?= $uffOgImageEsc ?>" />
    <meta property="og:image:type" content="image/jpeg" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="630" />
    <meta property="og:image:alt" content="<?= $uffOgImageAltEsc ?>" />
    <meta itemprop="image" content="<?= $uffOgImageEsc ?>" />

    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="<?= $uffOgTitleEsc ?>" />
    <meta name="twitter:description" content="<?= $uffOgDescEsc ?>" />
    <meta name="twitter:image" content="<?= $uffOgImageEsc ?>" />
    <meta name="twitter:image:alt" content="<?= $uffOgImageAltEsc ?>" />

    <!-- Dados Estruturados (Schema.org JSON-LD) para destaque no Google -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@graph": [
        {
          "@type": "EducationalOrganization",
          "@id": "https://www.medicina.uff.br/#organization",
          "name": "Faculdade de Medicina da Universidade Federal Fluminense (UFF)",
          "alternateName": ["Medicina UFF", "FacMed UFF", "CMM UFF"],
          "url": "https://www.medicina.uff.br/",
          "address": {
            "@type": "PostalAddress",
            "streetAddress": "Rua Ataíde Parreiras, 100 — 6º andar, Fátima",
            "addressLocality": "Niterói",
            "addressRegion": "RJ",
            "addressCountry": "BR"
          }
        },
        {
          "@type": "BreadcrumbList",
          "@id": "https://www.medicina.uff.br/editalUnificado/#breadcrumb",
          "itemListElement": [
            {
              "@type": "ListItem",
              "position": 1,
              "name": "Faculdade de Medicina UFF",
              "item": "https://www.medicina.uff.br/"
            },
            {
              "@type": "ListItem",
              "position": 2,
              "name": "Edital Unificado 2027 — Pós-Graduação Lato Sensu",
              "item": "https://www.medicina.uff.br/editalUnificado/"
            }
          ]
        },
        {
          "@type": "WebPage",
          "@id": "https://www.medicina.uff.br/editalUnificado/#webpage",
          "url": "https://www.medicina.uff.br/editalUnificado/",
          "name": "Medicina UFF — Edital Unificado 2027 | Pós-Graduação e Especialização Gratuita",
          "description": "Concurso Unificado de Pós-Graduação Lato Sensu 2027 da Faculdade de Medicina da UFF (CMM nº 01/2026) com 14 cursos gratuitos em Niterói.",
          "inLanguage": "pt-BR",
          "isPartOf": { "@id": "https://www.medicina.uff.br/#organization" },
          "breadcrumb": { "@id": "https://www.medicina.uff.br/editalUnificado/#breadcrumb" }
        },
        {
          "@type": "ItemList",
          "@id": "https://www.medicina.uff.br/editalUnificado/#cursos",
          "name": "Cursos de Pós-Graduação Lato Sensu — Medicina UFF 2027",
          "numberOfItems": 14,
          "itemListElement": [
            { "@type": "ListItem", "position": 1, "url": "https://www.medicina.uff.br/editalUnificado/?curso=analises-clinicas", "item": { "@type": "Course", "url": "https://www.medicina.uff.br/editalUnificado/?curso=analises-clinicas", "name": "Especialização em Análises Clínicas — Medicina UFF", "description": "Pós-graduação Lato Sensu gratuita da Faculdade de Medicina da UFF.", "image": "https://www.medicina.uff.br/editalUnificado/assets/img/og/curso-analises-clinicas.jpg", "inLanguage": "pt-BR", "isAccessibleForFree": true, "offers": { "@type": "Offer", "price": "0", "priceCurrency": "BRL", "category": "Gratuito" }, "provider": { "@id": "https://www.medicina.uff.br/#organization" } } },
            { "@type": "ListItem", "position": 2, "url": "https://www.medicina.uff.br/editalUnificado/?curso=anestesiologia", "item": { "@type": "Course", "url": "https://www.medicina.uff.br/editalUnificado/?curso=anestesiologia", "name": "Especialização em Anestesiologia — Medicina UFF (Credenciado SBA)", "description": "Pós-graduação Lato Sensu gratuita credenciada pela Sociedade Brasileira de Anestesiologia (SBA).", "image": "https://www.medicina.uff.br/editalUnificado/assets/img/og/curso-anestesiologia.jpg", "inLanguage": "pt-BR", "isAccessibleForFree": true, "offers": { "@type": "Offer", "price": "0", "priceCurrency": "BRL", "category": "Gratuito" }, "provider": { "@id": "https://www.medicina.uff.br/#organization" } } },
            { "@type": "ListItem", "position": 3, "url": "https://www.medicina.uff.br/editalUnificado/?curso=cardiologia", "item": { "@type": "Course", "url": "https://www.medicina.uff.br/editalUnificado/?curso=cardiologia", "name": "Especialização em Cardiologia — Medicina UFF (Credenciado SBC)", "description": "Pós-graduação Lato Sensu gratuita credenciada pela Sociedade Brasileira de Cardiologia (SBC).", "image": "https://www.medicina.uff.br/editalUnificado/assets/img/og/curso-cardiologia.jpg", "inLanguage": "pt-BR", "isAccessibleForFree": true, "offers": { "@type": "Offer", "price": "0", "priceCurrency": "BRL", "category": "Gratuito" }, "provider": { "@id": "https://www.medicina.uff.br/#organization" } } },
            { "@type": "ListItem", "position": 4, "url": "https://www.medicina.uff.br/editalUnificado/?curso=dermatologia", "item": { "@type": "Course", "url": "https://www.medicina.uff.br/editalUnificado/?curso=dermatologia", "name": "Especialização em Dermatologia — Medicina UFF (Credenciado SBD)", "description": "Pós-graduação Lato Sensu gratuita credenciada pela Sociedade Brasileira de Dermatologia (SBD).", "image": "https://www.medicina.uff.br/editalUnificado/assets/img/og/curso-dermatologia.jpg", "inLanguage": "pt-BR", "isAccessibleForFree": true, "offers": { "@type": "Offer", "price": "0", "priceCurrency": "BRL", "category": "Gratuito" }, "provider": { "@id": "https://www.medicina.uff.br/#organization" } } },
            { "@type": "ListItem", "position": 5, "url": "https://www.medicina.uff.br/editalUnificado/?curso=gastroenterologia", "item": { "@type": "Course", "url": "https://www.medicina.uff.br/editalUnificado/?curso=gastroenterologia", "name": "Especialização em Gastroenterologia — Medicina UFF (Reconhecido FBG)", "description": "Pós-graduação Lato Sensu gratuita reconhecida pela Federação Brasileira de Gastroenterologia (FBG).", "image": "https://www.medicina.uff.br/editalUnificado/assets/img/og/curso-gastroenterologia.jpg", "inLanguage": "pt-BR", "isAccessibleForFree": true, "offers": { "@type": "Offer", "price": "0", "priceCurrency": "BRL", "category": "Gratuito" }, "provider": { "@id": "https://www.medicina.uff.br/#organization" } } },
            { "@type": "ListItem", "position": 6, "url": "https://www.medicina.uff.br/editalUnificado/?curso=gerontologia", "item": { "@type": "Course", "url": "https://www.medicina.uff.br/editalUnificado/?curso=gerontologia", "name": "Especialização em Gerontologia e Geriatria Interdisciplinar — Medicina UFF (Credenciado SBGG)", "description": "Pós-graduação Lato Sensu gratuita credenciada pela Sociedade Brasileira de Geriatria e Gerontologia (SBGG).", "image": "https://www.medicina.uff.br/editalUnificado/assets/img/og/curso-gerontologia.jpg", "inLanguage": "pt-BR", "isAccessibleForFree": true, "offers": { "@type": "Offer", "price": "0", "priceCurrency": "BRL", "category": "Gratuito" }, "provider": { "@id": "https://www.medicina.uff.br/#organization" } } },
            { "@type": "ListItem", "position": 7, "url": "https://www.medicina.uff.br/editalUnificado/?curso=hematologia", "item": { "@type": "Course", "url": "https://www.medicina.uff.br/editalUnificado/?curso=hematologia", "name": "Especialização em Hematologia Clínica — Medicina UFF", "description": "Pós-graduação Lato Sensu gratuita da Faculdade de Medicina da UFF.", "image": "https://www.medicina.uff.br/editalUnificado/assets/img/og/curso-hematologia.jpg", "inLanguage": "pt-BR", "isAccessibleForFree": true, "offers": { "@type": "Offer", "price": "0", "priceCurrency": "BRL", "category": "Gratuito" }, "provider": { "@id": "https://www.medicina.uff.br/#organization" } } },
            { "@type": "ListItem", "position": 8, "url": "https://www.medicina.uff.br/editalUnificado/?curso=neurologia", "item": { "@type": "Course", "url": "https://www.medicina.uff.br/editalUnificado/?curso=neurologia", "name": "Especialização em Neurologia — Medicina UFF (Credenciado ABN)", "description": "Pós-graduação Lato Sensu gratuita credenciada pela Academia Brasileira de Neurologia (ABN).", "image": "https://www.medicina.uff.br/editalUnificado/assets/img/og/curso-neurologia.jpg", "inLanguage": "pt-BR", "isAccessibleForFree": true, "offers": { "@type": "Offer", "price": "0", "priceCurrency": "BRL", "category": "Gratuito" }, "provider": { "@id": "https://www.medicina.uff.br/#organization" } } },
            { "@type": "ListItem", "position": 9, "url": "https://www.medicina.uff.br/editalUnificado/?curso=otorrinolaringologia", "item": { "@type": "Course", "url": "https://www.medicina.uff.br/editalUnificado/?curso=otorrinolaringologia", "name": "Especialização em Otorrinolaringologia — Medicina UFF (Credenciado ABORL-CCF)", "description": "Pós-graduação Lato Sensu gratuita credenciada pela ABORL-CCF.", "image": "https://www.medicina.uff.br/editalUnificado/assets/img/og/curso-otorrinolaringologia.jpg", "inLanguage": "pt-BR", "isAccessibleForFree": true, "offers": { "@type": "Offer", "price": "0", "priceCurrency": "BRL", "category": "Gratuito" }, "provider": { "@id": "https://www.medicina.uff.br/#organization" } } },
            { "@type": "ListItem", "position": 10, "url": "https://www.medicina.uff.br/editalUnificado/?curso=pediatria", "item": { "@type": "Course", "url": "https://www.medicina.uff.br/editalUnificado/?curso=pediatria", "name": "Especialização em Pediatria — Medicina UFF", "description": "Pós-graduação Lato Sensu gratuita da Faculdade de Medicina da UFF.", "image": "https://www.medicina.uff.br/editalUnificado/assets/img/og/curso-pediatria.jpg", "inLanguage": "pt-BR", "isAccessibleForFree": true, "offers": { "@type": "Offer", "price": "0", "priceCurrency": "BRL", "category": "Gratuito" }, "provider": { "@id": "https://www.medicina.uff.br/#organization" } } },
            { "@type": "ListItem", "position": 11, "url": "https://www.medicina.uff.br/editalUnificado/?curso=pneumologia", "item": { "@type": "Course", "url": "https://www.medicina.uff.br/editalUnificado/?curso=pneumologia", "name": "Especialização em Pneumologia — Medicina UFF", "description": "Pós-graduação Lato Sensu gratuita em processo de reconhecimento pela SBPT.", "image": "https://www.medicina.uff.br/editalUnificado/assets/img/og/curso-pneumologia.jpg", "inLanguage": "pt-BR", "isAccessibleForFree": true, "offers": { "@type": "Offer", "price": "0", "priceCurrency": "BRL", "category": "Gratuito" }, "provider": { "@id": "https://www.medicina.uff.br/#organization" } } },
            { "@type": "ListItem", "position": 12, "url": "https://www.medicina.uff.br/editalUnificado/?curso=psiquiatria", "item": { "@type": "Course", "url": "https://www.medicina.uff.br/editalUnificado/?curso=psiquiatria", "name": "Especialização em Psiquiatria — Medicina UFF", "description": "Pós-graduação Lato Sensu gratuita da Faculdade de Medicina da UFF.", "image": "https://www.medicina.uff.br/editalUnificado/assets/img/og/curso-psiquiatria.jpg", "inLanguage": "pt-BR", "isAccessibleForFree": true, "offers": { "@type": "Offer", "price": "0", "priceCurrency": "BRL", "category": "Gratuito" }, "provider": { "@id": "https://www.medicina.uff.br/#organization" } } },
            { "@type": "ListItem", "position": 13, "url": "https://www.medicina.uff.br/editalUnificado/?curso=radiologia", "item": { "@type": "Course", "url": "https://www.medicina.uff.br/editalUnificado/?curso=radiologia", "name": "Especialização em Radiologia — Medicina UFF (Credenciado CBR)", "description": "Pós-graduação Lato Sensu gratuita credenciada pelo Colégio Brasileiro de Radiologia (CBR).", "image": "https://www.medicina.uff.br/editalUnificado/assets/img/og/curso-radiologia.jpg", "inLanguage": "pt-BR", "isAccessibleForFree": true, "offers": { "@type": "Offer", "price": "0", "priceCurrency": "BRL", "category": "Gratuito" }, "provider": { "@id": "https://www.medicina.uff.br/#organization" } } },
            { "@type": "ListItem", "position": 14, "url": "https://www.medicina.uff.br/editalUnificado/?curso=radiologia-toracica", "item": { "@type": "Course", "url": "https://www.medicina.uff.br/editalUnificado/?curso=radiologia-toracica", "name": "Especialização em Radiologia e Diagnóstico por Imagem do Tórax — Medicina UFF", "description": "Pós-graduação Lato Sensu gratuita da Faculdade de Medicina da UFF.", "image": "https://www.medicina.uff.br/editalUnificado/assets/img/og/curso-radiologia-toracica.jpg", "inLanguage": "pt-BR", "isAccessibleForFree": true, "offers": { "@type": "Offer", "price": "0", "priceCurrency": "BRL", "category": "Gratuito" }, "provider": { "@id": "https://www.medicina.uff.br/#organization" } } }
          ]
        },
        {
          "@type": "FAQPage",
          "@id": "https://www.medicina.uff.br/editalUnificado/#faq",
          "mainEntity": [
            {
              "@type": "Question",
              "name": "Os cursos de Pós-Graduação Lato Sensu da Faculdade de Medicina da UFF são gratuitos?",
              "acceptedAnswer": {
                "@type": "Answer",
                "text": "Sim. Todos os 14 cursos de especialização ofertados no Concurso Unificado da Faculdade de Medicina da UFF são públicos e gratuitos, havendo apenas taxa de inscrição no processo seletivo (com possibilidade de isenção conforme o edital)."
              }
            },
            {
              "@type": "Question",
              "name": "Como realizar a inscrição no Edital Unificado 2027 da Medicina UFF?",
              "acceptedAnswer": {
                "@type": "Answer",
                "text": "A inscrição e o pagamento da taxa de R$ 400,00 são realizados exclusivamente pelo portal PASUFF (app.uff.br/pasuff), de 01/01/2027 às 11:00h até 22/01/2027 às 16:00h."
              }
            },
            {
              "@type": "Question",
              "name": "Quando será a prova escrita do Edital Unificado Medicina UFF 2027?",
              "acceptedAnswer": {
                "@type": "Answer",
                "text": "A prova escrita será aplicada em 31/01/2027, com abertura dos portões às 07:30h, fechamento às 09:00h e aplicação das 10:00h às 13:00h (10:00h às 11:00h para Radiologia e Radiologia do Tórax)."
              }
            },
            {
              "@type": "Question",
              "name": "Quais especialidades da Medicina UFF são credenciadas ou reconhecidas por sociedades médicas?",
              "acceptedAnswer": {
                "@type": "Answer",
                "text": "São 8 especializações credenciadas ou reconhecidas pelas sociedades oficiais: Anestesiologia (SBA), Cardiologia (SBC), Dermatologia (SBD), Gastroenterologia (FBG), Gerontologia e Geriatria Interdisciplinar (SBGG), Neurologia (ABN), Otorrinolaringologia (ABORL-CCF) e Radiologia (CBR)."
              }
            }
          ]
        }
      ]
    }
    </script>

    <!-- Fontes locais (self-hosted WOFF2 variável, zero FOUT e zero ida ao Google Fonts) -->
    <link rel="preload" as="font" type="font/woff2" href="assets/fonts/plus-jakarta-sans-latin.woff2" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="assets/fonts/space-grotesk-latin.woff2" crossorigin>

    <!-- Tailwind CSS v3 compilado estaticamente em css/bundle.min.css (zero JS de compilação em runtime) -->

    <!-- Preload responsivo de Alta Prioridade dos Assets do Hero -->
    <link rel="preload" as="image" href="assets/img/medicos-cutout-mobile.webp" media="(max-width: 767px)" fetchpriority="high">
    <link rel="preload" as="image" href="assets/img/medicos-cutout.webp" media="(min-width: 768px)" fetchpriority="high">
    <link rel="preload" as="image" href="assets/img/hero-bg-predio-facmed-mobile.webp" media="(max-width: 767px)">
    <link rel="preload" as="image" href="assets/img/hero-bg-predio-facmed.webp" media="(min-width: 768px)">

    <!-- CSS Crítico da 1ª dobra inline (zero bloqueio de renderização e zero FOUC/FOUT) -->
    <style id="critical-css">@font-face{font-family:Plus Jakarta Sans;font-style:normal;font-weight:400 800;font-display:block;src:url(assets/fonts/plus-jakarta-sans-latin.woff2) format("woff2");unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}@font-face{font-family:Plus Jakarta Sans;font-style:italic;font-weight:400;font-display:block;src:url(assets/fonts/plus-jakarta-sans-italic-latin.woff2) format("woff2");unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}@font-face{font-family:Space Grotesk;font-style:normal;font-weight:400 700;font-display:block;src:url(assets/fonts/space-grotesk-latin.woff2) format("woff2");unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}*,:before,:after{box-sizing:border-box;border-width:0;border-style:solid;border-color:#e5e7eb}body{margin:0;line-height:inherit}h1,h2,h3,h4,p{margin:0}a{color:inherit;text-decoration:inherit}img,svg{display:block;vertical-align:middle}[hidden],html[data-site-mode=published] [data-mode-only=waiting],html[data-site-mode=waiting] [data-mode-only=published]{display:none!important}.flex{display:flex}.inline-flex{display:inline-flex}.flex-col{flex-direction:column}.items-center{align-items:center}.justify-between{justify-content:space-between}.justify-center{justify-content:center}.justify-end{justify-content:flex-end}.relative{position:relative}.z-20{z-index:20}.z-30{z-index:30}.z-50{z-index:50}.w-full{width:100%}.w-5{width:1.25rem}.h-5{height:1.25rem}.mx-auto{margin-left:auto;margin-right:auto}.max-w-7xl{max-width:80rem}.max-w-3xl{max-width:48rem}.gap-3{gap:.75rem}.gap-4{gap:1rem}.floating-share-btn{position:fixed;bottom:1.25rem;right:1.25rem;opacity:0;pointer-events:none}.mt-1{margin-top:.25rem}.mt-6{margin-top:1.5rem}.mt-3\.5{margin-top:.875rem}.px-5{padding-left:1.25rem;padding-right:1.25rem}.px-6{padding-left:1.5rem;padding-right:1.5rem}.pt-\[max\(1rem\,env\(safe-area-inset-top\)\)\]{padding-top:max(1rem,env(safe-area-inset-top))}.pt-24{padding-top:6rem}.pb-\[max\(2\.5rem\,env\(safe-area-inset-bottom\)\)\]{padding-bottom:max(2.5rem,env(safe-area-inset-bottom))}.text-center{text-align:center}.text-white{color:#fff}.font-sans{font-family:Plus Jakarta Sans,Plus Jakarta Sans Fallback,system-ui,sans-serif}.font-bold{font-weight:700}.text-sm{font-size:.875rem;line-height:1.25rem}.text-\[1\.85rem\]{font-size:1.85rem}.leading-\[1\.1\]{line-height:1.1}.tracking-tight{letter-spacing:-.025em}.drop-shadow-2xl{filter:drop-shadow(0 25px 25px rgb(0 0 0 / .15))}.aurora-container{position:fixed;inset:0;z-index:0;pointer-events:none;overflow:hidden}.aurora-canvas{width:100%;height:100%;display:block}@media(min-width:640px){.sm\:px-8{padding-left:2rem;padding-right:2rem}.sm\:pt-\[max\(1\.25rem\,env\(safe-area-inset-top\)\)\]{padding-top:max(1.25rem,env(safe-area-inset-top))}.sm\:text-5xl{font-size:3rem;line-height:1}.sm\:text-base{font-size:1rem;line-height:1.5rem}.sm\:mt-4{margin-top:1rem}}@media(min-width:768px){.md\:px-12{padding-left:3rem;padding-right:3rem}.md\:pt-7{padding-top:1.75rem}.md\:mt-4{margin-top:1rem}.md\:mt-7{margin-top:1.75rem}.md\:mt-8{margin-top:2rem}.md\:pb-12{padding-bottom:3rem}.md\:pt-44{padding-top:11rem}.md\:text-\[3\.25rem\]{font-size:3.25rem}}.leading-\[1\.1\]{line-height:1.1}@media(min-width:1024px){.lg\:px-16{padding-left:4rem;padding-right:4rem}.lg\:max-w-4xl{max-width:56rem}}@font-face{font-family:Plus Jakarta Sans Fallback;src:local("Arial"),local("Roboto"),local("Helvetica Neue"),local("Liberation Sans");font-weight:100 500;size-adjust:104%;ascent-override:93%;descent-override:24%;line-gap-override:0%}@font-face{font-family:Plus Jakarta Sans Fallback;src:local("Arial Bold"),local("Roboto Bold"),local("Helvetica Neue Bold"),local("Liberation Sans Bold");font-weight:600 900;size-adjust:104%;ascent-override:93%;descent-override:24%;line-gap-override:0%}@font-face{font-family:Space Grotesk Fallback;src:local("Arial"),local("Roboto"),local("Helvetica Neue"),local("Liberation Sans");font-weight:100 500;size-adjust:101%;ascent-override:95%;descent-override:25%;line-gap-override:0%}@font-face{font-family:Space Grotesk Fallback;src:local("Arial Bold"),local("Roboto Bold"),local("Helvetica Neue Bold"),local("Liberation Sans Bold");font-weight:600 900;size-adjust:101%;ascent-override:95%;descent-override:25%;line-gap-override:0%}html.lenis,html.lenis body{height:auto}.lenis.lenis-smooth [data-lenis-prevent]{overscroll-behavior:contain}.lenis.lenis-stopped{overflow:clip}.lenis.lenis-smooth iframe{pointer-events:none}html{--scrollbar-thumb: #006843;--scrollbar-track: #08382b;scroll-behavior:auto;width:100%;max-width:100vw;overflow-x:clip;overscroll-behavior-y:none;overscroll-behavior-x:none;background-color:#08382b;color:#f8fafc;scrollbar-color:var(--scrollbar-thumb) var(--scrollbar-track);scrollbar-width:thin}body{width:100%;max-width:100vw;overflow-x:clip;overscroll-behavior-y:none;overscroll-behavior-x:none;background-color:#08382b;font-family:Plus Jakarta Sans,Plus Jakarta Sans Fallback,system-ui,sans-serif;-webkit-font-smoothing:antialiased;touch-action:pan-y}h1:not(.hero-title),h2,h3{text-wrap:balance}p,.faq-answer,.spec-modal-desc{text-wrap:pretty}@supports not (scrollbar-color: auto){html{scrollbar-width:auto}::-webkit-scrollbar{width:8px}::-webkit-scrollbar-track{background:var(--scrollbar-track)}::-webkit-scrollbar-thumb{background:var(--scrollbar-thumb);border-radius:4px}::-webkit-scrollbar-thumb:hover{background:#10b981}}.word-mask{display:inline-block;overflow:hidden;vertical-align:bottom;padding-bottom:.08em;margin-bottom:-.08em}.word-inner{display:inline-block;transform-origin:0% 100%}.scroll-lit-word{display:inline;transition:color .15s ease,opacity .15s ease}.kinetic-card-3d{transform-style:preserve-3d}.home-hero-area{position:relative;width:100%;max-width:100vw;height:100svh;z-index:10;background-color:#08382b;overflow:hidden;will-change:opacity,transform;touch-action:pan-y}#scrolly-stage{position:relative;width:100%;max-width:100vw;height:100svh;z-index:20;overflow:hidden;background-color:transparent;touch-action:pan-y}#main-content{position:relative;z-index:10}.hero-layer-bg{position:absolute;inset:0;z-index:1;background-image:linear-gradient(180deg,#006843a6,#00684340 35%,#08382b73 75%,#08382b),url(assets/img/hero-bg-predio-facmed.webp);background-position:0 0,50% 22%;background-repeat:no-repeat,no-repeat;background-size:100% 100%,cover;will-change:transform}@media(max-width:767px){.hero-layer-bg{background-image:linear-gradient(180deg,#006843a6,#00684340 35%,#08382b73 75%,#08382b),url(assets/img/hero-bg-predio-facmed-mobile.webp)}}.hero-color-glow{position:absolute;top:0;left:0;right:0;height:36rem;background:radial-gradient(ellipse 90% 70% at 65% 0%,rgba(52,211,153,.5) 0%,rgba(0,104,67,.55) 50%,transparent 100%);pointer-events:none;z-index:2}.home-hero-area:after{content:"";position:absolute;inset:0;z-index:3;pointer-events:none;background-image:url(assets/img/bg-noise.png);background-repeat:repeat;background-size:128px 128px;opacity:.028}.hero-top-logos{display:inline-flex;align-items:center;gap:.55rem;flex-shrink:0;min-width:0;opacity:.95;transition:opacity .2s ease}.hero-top-logos:hover{opacity:1}.hero-top-logo-facmed{height:1.35rem;width:auto}.hero-top-divider{height:.95rem;width:1px;background:#ffffff40;flex-shrink:0}.hero-top-logo-uff{height:.95rem;width:auto;opacity:.95}.hero-top-links{display:flex;align-items:center;gap:1.25rem;flex-shrink:0}.hero-top-link{display:inline-flex;align-items:center;gap:.35rem;font-size:.8125rem;font-weight:500;color:#ffffffd6;white-space:nowrap;transition:color .15s ease}.hero-top-link:hover{color:#fff}.hero-top-link-faq{display:none}.hero-top-link-icon{width:.85rem;height:.85rem;opacity:.78;flex-shrink:0}@media(min-width:640px){.hero-top-logos{gap:.85rem}.hero-top-logo-facmed{height:1.75rem}.hero-top-divider,.hero-top-logo-uff{height:1.25rem}.hero-top-links{gap:1.75rem}.hero-top-link{font-size:.875rem}.hero-top-link-faq{display:inline-flex}}@media(min-width:768px){.hero-top-logos{gap:1rem}.hero-top-logo-facmed{height:2.25rem}.hero-top-divider{height:1.5rem}.hero-top-logo-uff{height:1.75rem}}.hero-layer-text{position:relative;z-index:10;width:100%;text-align:center;padding-top:1rem;user-select:none;pointer-events:none;will-change:transform}.hero-title{font-family:Plus Jakarta Sans,Plus Jakarta Sans Fallback,system-ui,sans-serif;font-weight:800;font-size:clamp(2.2rem,6.8vw,10.5rem);line-height:.88;letter-spacing:-.04em;margin:0 auto;padding-bottom:.08em;padding-left:1rem;padding-right:1rem;-webkit-text-fill-color:transparent;background-image:linear-gradient(180deg,#fff 55%,#ffffff26 95%);-webkit-background-clip:text;background-clip:text;display:inline-flex;flex-direction:row;flex-wrap:nowrap;align-items:baseline;justify-content:center;gap:.28em;text-align:center;white-space:nowrap;width:100%;max-width:100%;box-sizing:border-box;filter:drop-shadow(0 12px 30px rgba(0,40,25,.35))}.hero-title-line-1,.hero-title-line-2{display:inline;font-size:inherit;line-height:inherit;letter-spacing:inherit}.hero-title-space{display:none}.hero-layer-doctors{position:absolute;inset:0;z-index:20;pointer-events:none;display:flex;align-items:flex-end;justify-content:center;will-change:transform}.hero-doctors-img{width:auto;max-width:92vw;height:min(76vh,680px);object-fit:contain;object-position:50% 100%;filter:drop-shadow(0 -8px 25px rgba(0,0,0,.38))}.hero-bottom-vignette{position:absolute;left:0;right:0;bottom:0;height:58%;background:linear-gradient(180deg,transparent 0%,rgba(8,56,43,.4) 28%,rgba(8,56,43,.88) 60%,#08382b 100%);z-index:25;pointer-events:none}.hero-bottom-ui{margin-top:auto}.hero-urgency-line{display:inline-flex;flex-direction:row;flex-wrap:wrap;align-items:center;justify-content:center;gap:.15rem .4rem;min-height:2.85rem;font-size:.8rem;line-height:1.35;color:#e2e8f0e6;text-decoration:none;text-shadow:0 2px 10px rgba(0,0,0,.55);transition:color .2s ease}.hero-urgency-line:hover{color:#fff}.hero-urgency-stage{flex-basis:100%;font-weight:700;color:#6ee7b7}.hero-urgency-line[data-timer-state=ending] .hero-urgency-stage{color:#fde68a}.hero-urgency-sep{display:none;opacity:.55}.hero-urgency-time{font-family:Space Grotesk,Space Grotesk Fallback,monospace;font-variant-numeric:tabular-nums;font-weight:600;color:#f8fafc}.hero-urgency-arrow{color:#6ee7b7;transition:transform .2s ease}.hero-urgency-line:hover .hero-urgency-arrow{transform:translate(3px)}@media(min-width:640px){.hero-urgency-line{min-height:1.5rem;gap:.35rem .5rem;font-size:.88rem}.hero-urgency-stage{flex-basis:auto}.hero-urgency-sep{display:inline}}@media(max-width:767px){#hero{height:100svh;min-height:100svh}.hero-layer-bg{background-position:0 0,50% 18%}.hero-layer-text{position:relative;width:100%;padding-top:clamp(.2rem,1.8svh,1rem);margin-top:.25rem!important;text-align:center;z-index:10;pointer-events:none;flex-shrink:0}.hero-title{display:flex;flex-direction:column;align-items:center;justify-content:center;width:100%;padding:0 .5rem;font-size:inherit;line-height:1;letter-spacing:normal;white-space:normal;background-image:none!important;-webkit-text-fill-color:initial!important;filter:none}.hero-title-space{display:none}.hero-title-line-1,.hero-title-line-2{display:block;width:100%;text-align:center;margin-left:auto;margin-right:auto;-webkit-text-fill-color:transparent;-webkit-background-clip:text;background-clip:text;background-image:linear-gradient(180deg,#fff 56%,#ffffff42 95%);filter:drop-shadow(0 10px 25px rgba(0,30,20,.45))}.hero-title-line-1{font-size:clamp(1.85rem,11.5vw,3.2rem);line-height:.9;letter-spacing:-.03em}.hero-title-line-2{font-size:clamp(1.75rem,10.7vw,3rem);line-height:.9;letter-spacing:-.035em;margin-top:.06em}.hero-layer-doctors{position:absolute;top:var(--hero-doctors-top, clamp(7.2rem, 18.5svh, 9.8rem));left:0;right:0;bottom:0;width:100%;z-index:20;pointer-events:none;display:flex;align-items:flex-start;justify-content:center;overflow:hidden}.hero-doctors-img{width:174%;max-width:none;height:auto;object-fit:contain;object-position:50% 0%;filter:drop-shadow(0 -8px 25px rgba(0,0,0,.38))}.hero-bottom-vignette{height:65%;background:linear-gradient(180deg,transparent 0%,rgba(8,56,43,.55) 20%,rgba(8,56,43,.96) 35%,#08382b 42%,#08382b 100%)}.hero-bottom-ui{margin-top:auto;padding-top:0!important;padding-bottom:max(clamp(1.25rem,6.5svh,3.75rem),env(safe-area-inset-bottom,16px))!important}.avenora-btn{padding-left:1.4rem;gap:1rem}}@media(max-width:767px)and (max-height:680px){.hero-title-line-1{font-size:clamp(1.65rem,9.8vw,2.3rem)}.hero-title-line-2{font-size:clamp(1.55rem,9.2vw,2.15rem)}.hero-doctors-img{width:162%}.hero-bottom-ui h2{font-size:1.45rem!important;line-height:1.15!important}.hero-bottom-ui{padding-bottom:max(1rem,env(safe-area-inset-bottom,12px))!important}}.avenora-btn{position:relative;overflow:hidden;isolation:isolate;display:inline-flex;align-items:center;justify-content:space-between;gap:1.25rem;background-color:#fff;color:#021813;padding:.5rem .5rem .5rem 1.75rem;border-radius:9999px;font-weight:700;transition:transform .3s cubic-bezier(.2,.8,.2,1),background-color .25s ease,box-shadow .3s ease;box-shadow:0 15px 35px -5px #00000073}.avenora-btn:after{content:"";position:absolute;top:0;bottom:0;left:-45%;width:36%;pointer-events:none;background:linear-gradient(105deg,#fff0,#a7f3d07a,#fff0);transform:translate(-120%) skew(-22deg);animation:avenoraBtnSheen 5.6s cubic-bezier(.25,.8,.25,1) 1.6s infinite}@keyframes avenoraBtnSheen{0%,74%{transform:translate(-120%) skew(-22deg)}to{transform:translate(480%) skew(-22deg)}}@media(prefers-reduced-motion:reduce){.avenora-btn:after{animation:none;display:none}}.avenora-btn:hover{transform:translateY(-3px);background-color:#f8fafc;box-shadow:0 20px 40px -5px #009e5e73}.avenora-btn:hover:after{animation:none;transform:translate(480%) skew(-22deg);transition:transform .72s cubic-bezier(.16,1,.3,1)}.avenora-btn:active{transform:translateY(0) scale(.98)}#counter-vagas,#counter-especialidades,#counter-gratuito{font-variant-numeric:tabular-nums;display:inline-block}.avenora-btn-circle{width:2.75rem;height:2.75rem;border-radius:9999px;background-color:#006843;color:#fff;display:flex;align-items:center;justify-content:center;transition:transform .35s ease,background-color .35s ease}.avenora-btn:hover .avenora-btn-circle{background-color:#009e5e;transform:translate(2px)}.hero-cta-row{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:.65rem 1rem}.hero-secondary-link{display:inline-flex;align-items:center;gap:.4rem;padding:.7rem 1.25rem;border-radius:9999px;font-size:.875rem;font-weight:600;color:#e2e8f0;background:rgba(255,255,255,.09);transition:background-color .2s ease,color .2s ease}.hero-secondary-link:hover{background:rgba(255,255,255,.16);color:#fff}.hero-top-link-inscricao{display:none;color:#6ee7b7;font-weight:700}.hero-top-link-inscricao:hover{color:#fff}@media(min-width:640px){.hero-top-link-inscricao{display:inline-flex}}#inscricao-view[hidden]{display:none!important}</style>

    <!-- Bundle CSS completo carregado de forma assíncrona (não bloqueante) -->
    <link rel="preload" as="style" href="css/bundle.min.css?v=<?= $uffCssVer ?>" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="css/bundle.min.css?v=<?= $uffCssVer ?>"></noscript>

    <!-- Interruptor Único de Modo (editalPublicado: false <-> true) + Config OneSignal (executado antes do bundle.min.js via ordem defer) -->
    <script defer src="js/site-config.js?v=<?= $uffCfgVer ?>"></script>

    <!-- Microsoft Clarity (fila imediata + injeção adiada após load/interação para zero impacto em TBT/LCP) -->
    <script>
        (function(c,l,a,r,i){
            c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
            var loaded=false;
            function inject(){
                if(loaded)return;loaded=true;
                var t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
                var y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
            }
            function onInteract(){
                c.removeEventListener('scroll',onInteract);
                c.removeEventListener('pointerdown',onInteract);
                c.removeEventListener('keydown',onInteract);
                inject();
            }
            c.addEventListener('scroll',onInteract,{passive:true,once:true});
            c.addEventListener('pointerdown',onInteract,{passive:true,once:true});
            c.addEventListener('keydown',onInteract,{once:true});
            c.addEventListener('load',function(){
                if('requestIdleCallback' in c){c.requestIdleCallback(inject,{timeout:3500});}
                else{c.setTimeout(inject,2500);}
            },{once:true});
        })(window,document,"clarity","script","zj8j2nwiff");
    </script>
</head>
<body class="selection:bg-brand-emerald selection:text-white">

    <!-- Background WebGL2 Aurora (fixo atrás do conteúdo principal, z-0) -->
    <div id="aurora-bg" class="aurora-container" aria-hidden="true">
        <canvas id="aurora-canvas" class="aurora-canvas"></canvas>
    </div>

    <!-- ============================================================== -->
    <!-- 1. HERO PRINCIPAL (SAÍDA COM PARALAXE AO ROLAR)               -->
    <!-- ============================================================== -->
    <section id="hero" class="home-hero-area flex flex-col justify-between">
        
        <!-- CAMADA 1 (Fundo): Imagem do Átrio da Faculdade sem médicos + Luz Esmeralda -->
        <div id="hero-bg-layer" class="hero-layer-bg"></div>
        <div class="hero-color-glow"></div>

        <!-- CABEÇALHO INSTITUCIONAL LIMPO (z-50: Logos + Links discretos, sem barra/pílula) -->
        <header id="main-nav" class="hero-top-header relative z-50 w-full pt-[max(1rem,env(safe-area-inset-top))] sm:pt-[max(1.25rem,env(safe-area-inset-top))] md:pt-7 px-5 sm:px-8 md:px-12 lg:px-16">
            <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">
                
                <!-- Logos FacMed & UFF -->
                <a href="#hero" class="hero-top-logos">
                    <img src="assets/img/logo facmedwhite.svg" width="824" height="197" alt="Faculdade de Medicina da UFF" class="hero-top-logo-facmed" decoding="async">
                    <span class="hero-top-divider" aria-hidden="true"></span>
                    <img src="assets/img/logo-uff-white.webp" width="120" height="61" alt="Universidade Federal Fluminense" class="hero-top-logo-uff" decoding="async">
                </a>

                <!-- Links discretos em texto (sem botão CTA concorrente) -->
                <nav aria-label="Acesso rápido" class="hero-top-links">
                    <a href="#lista-espera" class="hero-top-link" data-mode-only="waiting">
                        Lista de Espera
                    </a>
                    <a href="#inscricao" data-open-inscricao class="hero-top-link hero-top-link-inscricao" data-mode-only="published">
                        Inscrever-se
                    </a>
                    <a href="#cronograma" class="hero-top-link" data-mode-only="published">
                        Cronograma
                    </a>
                    <a href="#faq" class="hero-top-link hero-top-link-faq">
                        Dúvidas
                    </a>
                    <a href="https://editais.uff.br/11855" data-edital-link target="_blank" rel="noopener noreferrer" class="hero-top-link">
                        <span>Edital</span>
                        <svg class="hero-top-link-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                    </a>
                </nav>

            </div>
        </header>

        <!-- CAMADA 2 (Meio - z-10): Texto Monumental "CONCURSO UNIFICADO 27" -->
        <div id="hero-text-layer" class="hero-layer-text mt-1 md:mt-4">
            <h1 class="hero-title"><span class="hero-title-line-1">CONCURSO</span><span class="hero-title-space"> </span><span class="hero-title-line-2">UNIFICADO 27</span></h1>
        </div>

        <!-- CAMADA 3 (Frente - z-20): Médicos Brasileiros Recortados em WebP Transparente (Sobrepostos ao Texto!) -->
        <div id="hero-doctors-layer" class="hero-layer-doctors">
            <picture>
                <source srcset="assets/img/medicos-cutout-mobile.webp" media="(max-width: 767px)" width="560" height="380" type="image/webp">
                <img src="assets/img/medicos-cutout.webp"
                     width="900"
                     height="611"
                     fetchpriority="high"
                     decoding="async"
                     alt="Equipe de Médicos Brasileiros da Faculdade de Medicina da UFF"
                     class="hero-doctors-img">
            </picture>
        </div>

        <!-- Vinheta Suave na Base para leitura perfeita dos textos inferiores -->
        <div class="hero-bottom-vignette"></div>

        <!-- CAMADA 4 (UI Frontal Inferior - z-30): Chamada Principal com Botão Centralizado -->
        <div class="relative z-30 max-w-7xl w-full mx-auto px-6 md:px-12 lg:px-16 pb-[max(2.5rem,env(safe-area-inset-bottom))] md:pb-12 pt-24 md:pt-44 hero-bottom-ui flex flex-col items-center justify-end text-center">
            <div class="max-w-3xl lg:max-w-4xl mx-auto flex flex-col items-center text-center">
                
                <h2 class="font-sans font-bold text-[1.85rem] sm:text-5xl md:text-[3.25rem] text-white tracking-tight leading-[1.1] drop-shadow-2xl text-center">
                    Pós-graduação Lato Sensu gratuita na Faculdade de Medicina da UFF.
                </h2>
                
                <!-- CTA Modo Aguardando Edital (editalPublicado: false) -->
                <div class="mt-6 md:mt-7 flex items-center justify-center" data-mode-only="waiting">
                    <a href="#lista-espera" class="avenora-btn text-sm sm:text-base">
                        <span>Entrar na Lista de Espera</span>
                        <span class="avenora-btn-circle">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </span>
                    </a>
                </div>

                <!-- CTA Modo Edital Publicado (editalPublicado: true) -->
                <div class="mt-6 md:mt-7 flex flex-col items-center justify-center gap-3" data-mode-only="published">
                    <div class="hero-cta-row">
                        <a href="#inscricao" data-open-inscricao class="avenora-btn text-sm sm:text-base">
                            <span>Inscrever-se agora</span>
                            <span class="avenora-btn-circle">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                            </span>
                        </a>
                        <a href="#especialidades" class="hero-secondary-link">
                            <span>Explorar 14 Cursos</span>
                        </a>
                    </div>
                    <a href="#cronograma" id="hero-urgency-line" class="hero-urgency-line">
                        <span id="hero-urgency-stage" class="hero-urgency-stage">Cronograma oficial</span>
                        <span class="hero-urgency-sep" aria-hidden="true">·</span>
                        <span id="hero-urgency-time" class="hero-urgency-time">Ver datas e prazos</span>
                        <span class="hero-urgency-arrow" aria-hidden="true">→</span>
                    </a>
                </div>

            </div>
        </div>

    </section>
    <!-- FIM DO #hero -->

    <!-- ============================================================== -->
    <!-- 2. PALCO PINADO DO MÉDICO (JALECO + CONTORNO + 4 PILARES)      -->
    <!-- ============================================================== -->
    <section id="scrolly-stage" class="relative z-20 w-full h-[100svh] overflow-hidden flex flex-col justify-between">

        <!-- 3. A FACULDADE DE MEDICINA DA UFF (SOBRE - PINADO COM JALECO ANIMADO) -->
        <div id="sobre" class="relative w-full flex-1 flex flex-col justify-between overflow-hidden">

            <!-- CAMADA 1 (SILHUETA DO MÉDICO): Canvas 2D Ultra-Leve de Fita Contornando o Médico -->
            <div id="scrolly-contour-wrap" class="absolute pointer-events-none z-15 overflow-visible">
                <canvas id="scrolly-contour-canvas" class="w-full h-full pointer-events-none"></canvas>
            </div>

            <!-- CAMADA 2 (TOPO): Título Principal Centralizado -->
            <div class="relative z-30 w-full max-w-7xl mx-auto px-4 sm:px-8 pt-4 sm:pt-6 md:pt-8 text-center">
                <h2 id="sobre-heading" class="font-sans font-black text-2xl sm:text-3xl md:text-4xl lg:text-[2.85rem] text-white tracking-tight leading-tight drop-shadow-lg">
                    Tradição Centenária, Ciência de Vanguarda.
                </h2>
            </div>

            <!-- CAMADA 3 (CENTRO/BASE): Canvas da Médica / Médico Vestindo o Jaleco (Ancorado na base) -->
            <div class="absolute inset-0 z-20 flex items-end justify-center pointer-events-none">
                <canvas id="scrolly-canvas" class="w-full h-full object-contain pointer-events-none"></canvas>
            </div>

            <!-- CAMADA 4 (FRENTE): Os 4 Cards Informativos Flutuantes -->
            <div class="absolute inset-0 z-30 pointer-events-none max-w-7xl mx-auto w-full h-full">
                
                <!-- Card 01 (Esquerda Superior) -->
                <div id="scrolly-card-1" class="scrolly-pillar-card glass-card absolute p-3.5 sm:p-4 md:p-5 rounded-2xl max-w-[260px] sm:max-w-[290px] lg:max-w-[310px]">
                    <div class="pillar-num text-brand-gold text-lg sm:text-xl md:text-2xl font-black font-mono leading-none">01</div>
                    <h3 class="font-bold text-sm sm:text-base md:text-lg text-white mt-1.5">Zero Mensalidades</h3>
                    <p class="text-[11px] sm:text-xs text-slate-300 mt-1 leading-relaxed">
                        Conforme o Item 1.5 do Edital, os cursos são gratuitos e sem mensalidades, com taxa única de inscrição (R$ 400,00) e isenção prevista.
                    </p>
                </div>

                <!-- Card 02 (Esquerda Inferior) -->
                <div id="scrolly-card-2" class="scrolly-pillar-card glass-card absolute p-3.5 sm:p-4 md:p-5 rounded-2xl max-w-[260px] sm:max-w-[290px] lg:max-w-[310px]">
                    <div class="pillar-num text-brand-gold text-lg sm:text-xl md:text-2xl font-black font-mono leading-none">02</div>
                    <h3 class="font-bold text-sm sm:text-base md:text-lg text-white mt-1.5">14 Cursos e 104+ Vagas</h3>
                    <p class="text-[11px] sm:text-xs text-slate-300 mt-1 leading-relaxed">
                        104 vagas imediatas + Cadastro Reserva em cursos selecionados, com 10% reservados a servidores técnico-administrativos e docentes da UFF.
                    </p>
                </div>

                <!-- Card 03 (Direita Superior) -->
                <div id="scrolly-card-3" class="scrolly-pillar-card glass-card absolute p-3.5 sm:p-4 md:p-5 rounded-2xl max-w-[260px] sm:max-w-[290px] lg:max-w-[310px]">
                    <div class="pillar-num text-brand-gold text-lg sm:text-xl md:text-2xl font-black font-mono leading-none">03</div>
                    <h3 class="font-bold text-sm sm:text-base md:text-lg text-white mt-1.5">Sede em Niterói</h3>
                    <p class="text-[11px] sm:text-xs text-slate-300 mt-1 leading-relaxed">
                        Todas as fases da seleção ocorrem na Faculdade de Medicina da UFF, na Rua Ataíde Parreiras, nº 100, Bairro de Fátima.
                    </p>
                </div>

                <!-- Card 04 (Direita Inferior) -->
                <div id="scrolly-card-4" class="scrolly-pillar-card glass-card absolute p-3.5 sm:p-4 md:p-5 rounded-2xl max-w-[260px] sm:max-w-[290px] lg:max-w-[310px]">
                    <div class="pillar-num text-brand-gold text-lg sm:text-xl md:text-2xl font-black font-mono leading-none">04</div>
                    <h3 class="font-bold text-sm sm:text-base md:text-lg text-white mt-1.5">Certificação UFF</h3>
                    <p class="text-[11px] sm:text-xs text-slate-300 mt-1 leading-relaxed">
                        Cursos regidos pela Resolução CEPEX nº 838/2022, com certificação condicionada à integralização das disciplinas no prazo máximo.
                    </p>
                </div>

            </div>

        </div>

        <!-- CAMADA 3 (OVERLAY DO PALCO PINADO - z-40): CHEVRON DISCRETO BRANCO PARA ROLAR -->
        <div id="scrolly-hud" class="scrolly-hud-wrap" style="opacity: 0;">
            <button type="button" id="scrolly-scroll-cue" class="scroll-chevron-cue" aria-label="Rolar para continuar" title="Rolar para continuar">
                <svg class="scroll-chevron-svg" width="28" height="28" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                    <path class="scroll-chevron-line scroll-chevron-top" d="M7.5 13L14 6.5L20.5 13" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path class="scroll-chevron-line scroll-chevron-bottom" d="M7.5 20.5L14 14L20.5 20.5" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </div>

    </section>
    <!-- FIM DO #scrolly-stage -->

    <!-- RESTANTE DA PÁGINA (SCROLL NORMAL CONTÍNUO A PARTIR DE #vagas) -->
    <main id="main-content" class="relative z-10">

        <!-- ============================================================== -->
        <!-- 3.5. INDICADORES & VAGAS DO CONCURSO (CMM Nº 01/2026)          -->
        <!-- ============================================================== -->
        <section id="vagas" class="py-6 md:py-8 px-6 md:px-12 lg:px-20 max-w-7xl mx-auto relative" aria-label="Indicadores e Vagas do Concurso Unificado CMM Nº 01/2026">

            <!-- 3-Card Metrics Grid (Clean, Direct & Sem Linhas Cinzas / Sem Sombras Coloridas) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-6xl mx-auto relative z-10">
                
                <!-- Card 1: 104 VAGAS -->
                <div class="stat-card p-7 sm:p-8 rounded-2xl md:rounded-3xl bg-brand-surface/80 relative overflow-hidden transition-all duration-300">
                    <div class="flex items-baseline">
                        <span id="counter-vagas" class="font-mono font-black text-5xl sm:text-6xl text-white tracking-tight" aria-label="104 vagas">0</span>
                        <span class="font-mono font-black text-3xl sm:text-4xl text-white ml-1">+</span>
                    </div>

                    <h3 class="font-bold text-xl sm:text-2xl text-white mt-3">Vagas Oferecidas</h3>
                </div>

                <!-- Card 2: 14 CURSOS DE ESPECIALIZAÇÃO -->
                <div class="stat-card p-7 sm:p-8 rounded-2xl md:rounded-3xl bg-brand-surface/80 relative overflow-hidden transition-all duration-300">
                    <div class="flex items-baseline">
                        <span id="counter-especialidades" class="font-mono font-black text-5xl sm:text-6xl text-white tracking-tight" aria-label="14 cursos de especialização">0</span>
                    </div>

                    <h3 class="font-bold text-xl sm:text-2xl text-white mt-3">Cursos de Especialização</h3>
                </div>

                <!-- Card 3: 100% PÚBLICA E GRATUITA -->
                <div class="stat-card p-7 sm:p-8 rounded-2xl md:rounded-3xl bg-brand-surface/80 relative overflow-hidden transition-all duration-300">
                    <div class="flex items-baseline">
                        <span id="counter-gratuito" class="font-mono font-black text-5xl sm:text-6xl text-white tracking-tight" aria-label="100 por cento gratuito">0</span>
                        <span class="font-mono font-black text-3xl sm:text-4xl text-white ml-0.5">%</span>
                    </div>

                    <h3 class="font-bold text-xl sm:text-2xl text-white mt-3">Pública e Gratuita</h3>
                </div>

            </div>

            <div class="share-vagas-row">
                <button type="button" class="share-inline-btn" data-share-trigger data-share-source="vagas">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/>
                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
                    </svg>
                    <span>Compartilhar edital</span>
                </button>
            </div>

        </section>

        <!-- ============================================================== -->
        <!-- 3.7. LISTA DE ESPERA — AGUARDANDO PUBLICAÇÃO DO EDITAL 2027    -->
        <!-- ============================================================== -->
        <section id="lista-espera" class="waitlist-section" data-mode-only="waiting" aria-labelledby="waitlist-heading">
            <div class="glass-card waitlist-card">
                <div class="waitlist-grid">

                    <!-- Título e formulário em coluna única -->
                    <div class="waitlist-info">
                        <h2 id="waitlist-heading" class="waitlist-title">
                            O Edital Oficial 2027 ainda será publicado. Cadastre-se para receber um aviso assim que sair.
                        </h2>
                    </div>

                    <!-- Coluna Tally Embed -->
                    <div class="waitlist-embed-shell" data-lenis-prevent>
                        <div id="waitlist-embed-container" class="waitlist-embed-container">
                            <div id="waitlist-embed-placeholder" class="waitlist-embed-placeholder">
                                <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="waitlist-placeholder-icon" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                <p class="waitlist-placeholder-title">Formulário pronto para conectar</p>
                                <p class="waitlist-placeholder-desc">
                                    Cole o link do Tally em <code class="font-mono text-slate-200">js/site-config.js</code> (<code class="font-mono text-slate-200">tallyUrl</code>) para exibir o cadastro transparente aqui.
                                </p>
                            </div>

                            <div id="waitlist-success-box" class="waitlist-success-box" role="status" aria-live="polite" hidden>
                                <div class="waitlist-success-icon-wrap" aria-hidden="true">
                                    <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </div>
                                <p class="waitlist-success-title">Cadastro recebido e confirmado!</p>
                                <button type="button" id="waitlist-reset-btn" class="waitlist-success-reset">
                                    Cadastrar outro interessado
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- ============================================================== -->
        <!-- 4. CURSOS DE ESPECIALIZAÇÃO (Cards com Cor Predominante)       -->
        <!-- ============================================================== -->
        <section id="especialidades" class="pt-6 md:pt-8 pb-0" aria-label="14 Cursos de Especialização Oficiais">
            
            <!-- Section Header + Carousel Controls (Aligned with Navbar max-w-7xl) -->
            <div class="max-w-7xl mx-auto px-4 md:px-12 lg:px-16 mb-4 md:mb-5 flex flex-col sm:flex-row sm:items-end justify-between gap-5">
                <div>
                    <h2 class="font-sans font-black text-3xl sm:text-4xl md:text-5xl text-white tracking-tight leading-tight">
                        14 Cursos de Especialização
                    </h2>
                  
                </div>

                <!-- Navigation Controls + Loop Status -->
                <div class="flex items-center gap-3 self-start sm:self-end shrink-0">
                    <button id="spec-loop-toggle" type="button" class="px-3.5 py-2 rounded-full text-xs font-mono font-semibold text-slate-300 hover:text-white bg-white/5 transition-all flex items-center gap-2" aria-label="Pausar ou Retomar Giro Automático">
                        <svg id="loop-icon" width="11" height="11" class="shrink-0 text-slate-300" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <rect x="6" y="4" width="4" height="16" rx="1"></rect>
                            <rect x="14" y="4" width="4" height="16" rx="1"></rect>
                        </svg>
                        <span id="loop-label">Auto-Loop</span>
                    </button>
                    <button id="spec-prev" type="button" class="spec-nav-btn" aria-label="Curso Anterior">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"></path>
                        </svg>
                    </button>
                    <button id="spec-next" type="button" class="spec-nav-btn" aria-label="Próximo Curso">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Horizontal Cards Track Container (Enclosed strictly within max-w-7xl navbar bounds!) -->
            <div class="max-w-7xl mx-auto px-4 md:px-12 lg:px-16 overflow-hidden">
                <div id="spec-cards-track" class="spec-carousel-track" data-native-scroll>
                    <!-- Cards injected via JS -->
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- CURSOS EM RODA ORBITAL (OPTION WHEEL + SELO FACMED UFF)        -->
            <!-- ============================================================== -->
            <div id="disciplinas-section" class="disciplines-wheel-section relative w-full mt-4 md:mt-5 pt-0 overflow-hidden">

                <div class="max-w-7xl mx-auto px-4 md:px-12 lg:px-16 relative z-20 mb-1 sm:mb-2 text-center">
                    <h3 class="font-sans font-black text-2xl sm:text-4xl text-white tracking-tight">
                        Especializações Ofertadas no Concurso
                    </h3>
                </div>

                <!-- Palco Full-Bleed: Selo Redondo Marca d'Água à Esquerda + OptionWheel Curvando Ao Redor -->
                <div id="credits-viewport" class="credits-viewport relative w-full h-[280px] sm:h-[410px] lg:h-[530px] overflow-hidden select-none">

                    <!-- Selo Redondo FacMed UFF Branco (80% opacidade) à Esquerda -->
                    <div id="wheel-emblem-wrap" class="wheel-emblem-wrap pointer-events-none" aria-hidden="true">
                        <img src="assets/img/facmed-redondo.svg" width="813" height="813"
                             alt=""
                             class="wheel-emblem-img"
                             loading="eager"
                             decoding="async">
                    </div>

                    <!-- Roda Interativa de Opções Orbitais (Draggable OptionWheel) -->
                    <div id="disciplines-wheel"
                         class="option-wheel"
                         role="listbox"
                         tabindex="0"
                         aria-label="Cursos ofertados no concurso em seletor orbital">
                        <!-- Itens injetados dinamicamente via JS -->
                    </div>

                </div>

                <!-- Lista Semântica Invisível para Leitores de Tela (TalkBack, VoiceOver, NVDA) -->
                <ul id="spec-accessible-list" class="sr-only" aria-label="Relação completa em texto dos 14 cursos de especialização do Edital Unificado CMM Nº 1/2026 da UFF">
                    <!-- Populado via JS para leitura linear acessível -->
                </ul>

            </div>

            <!-- Termômetro discreto de interesse por curso — Modelo B (encerra automaticamente em 22/01/2027 16:00h e oculta após a escolha) -->
            <div id="course-interest-box" class="course-interest-wrap" data-mode-only="published">
                <form id="course-interest-form" class="course-interest-card" novalidate>
                    <img id="course-interest-bg"
                         src="assets/img/especialidades/cardiologia.webp"
                         width="440"
                         height="587"
                         alt=""
                         class="course-interest-bg"
                         loading="lazy"
                         decoding="async"
                         aria-hidden="true">
                    <div class="course-interest-scrim" aria-hidden="true"></div>
                    <div class="course-interest-content">
                        <div class="course-interest-copy">
                            <span class="course-interest-eyebrow">Seu próximo passo na UFF</span>
                            <h3 class="course-interest-title">Tem interesse em algum curso?</h3>
                            <p class="course-interest-desc">Selecione a especialização que você pretende prestar — sem cadastro e sem pedir seus dados.</p>
                        </div>
                        <div class="course-interest-controls">
                            <label for="course-interest-select" class="sr-only">Escolha o curso de interesse</label>
                            <select id="course-interest-select" class="course-interest-select" required>
                                <option value="" disabled selected>Escolha um curso...</option>
                                <option value="analises-clinicas">Análises Clínicas</option>
                                <option value="anestesiologia">Anestesiologia</option>
                                <option value="cardiologia">Cardiologia</option>
                                <option value="dermatologia">Dermatologia</option>
                                <option value="gastroenterologia">Gastroenterologia</option>
                                <option value="gerontologia">Gerontologia e Geriatria Interdisciplinar</option>
                                <option value="hematologia">Hematologia Clínica</option>
                                <option value="neurologia">Neurologia</option>
                                <option value="otorrinolaringologia">Otorrinolaringologia</option>
                                <option value="pediatria">Pediatria</option>
                                <option value="pneumologia">Pneumologia</option>
                                <option value="psiquiatria">Psiquiatria</option>
                                <option value="radiologia">Radiologia</option>
                                <option value="radiologia-toracica">Radiologia e Diagnóstico por Imagem do Tórax</option>
                            </select>
                            <button type="submit" id="course-interest-submit" class="avenora-btn course-interest-submit">
                                <span>Confirmar</span>
                                <span class="avenora-btn-circle course-interest-submit-circle">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                    </svg>
                                </span>
                            </button>
                        </div>
                    </div>
                </form>
                <div id="course-interest-thanks" class="course-interest-thanks" role="status" aria-live="polite" hidden></div>
            </div>

        </section>

        <!-- ============================================================== -->
        <!-- 4.5. CURSOS CREDENCIADOS (SELOS REDONDOS HOLOGRÁFICOS)         -->
        <!-- ============================================================== -->
        <section id="credenciados" class="holo-seals-section py-10 md:py-16 px-6 md:px-12 lg:px-20 max-w-6xl mx-auto relative" aria-labelledby="credenciados-heading">
            <div class="holo-seals-header text-center max-w-3xl mx-auto">
                <h2 id="credenciados-heading" class="font-sans font-black text-3xl sm:text-5xl text-white">
                    Cursos Credenciados
                </h2>
                <button type="button" id="holo-gyro-btn" class="holo-gyro-btn" hidden>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="7" y="2" width="10" height="20" rx="2.5"></rect>
                        <path d="M12 18h.01"></path>
                    </svg>
                    <span>Ativar brilho holográfico por movimento</span>
                </button>
            </div>

            <div class="holo-seals-grid" id="holo-seals-grid">
                <button type="button" class="holo-medallion" data-spec-open="anestesiologia" data-base-angle="-24" style="--med-rgb: 56, 232, 185; --med-angle-base: -24deg; --med-lx: -16%; --med-ly: -10%; --float-dur: 5.4s; --float-delay: -0.3s;">
                    <span class="holo-medallion-float">
                        <span class="holo-medallion-disc">
                            <span class="holo-medallion-cd" aria-hidden="true"></span>
                            <span class="holo-medallion-prism" aria-hidden="true"></span>
                            <span class="holo-medallion-grooves" aria-hidden="true"></span>
                            <span class="holo-medallion-glare" aria-hidden="true"></span>
                            <span class="holo-medallion-ring" aria-hidden="true"></span>
                            <img src="assets/img/selo-sba.webp" width="160" height="120" alt="Selo oficial SBA — Sociedade Brasileira de Anestesiologia" class="holo-medallion-logo" loading="lazy" decoding="async">
                        </span>
                    </span>
                    <span class="holo-medallion-meta">
                        <strong class="holo-medallion-name">Anestesiologia</strong>
                        <span class="holo-medallion-org">SBA · Credenciado</span>
                    </span>
                </button>

                <button type="button" class="holo-medallion" data-spec-open="cardiologia" data-base-angle="18" style="--med-rgb: 236, 98, 154; --med-angle-base: 18deg; --med-lx: 14%; --med-ly: -12%; --float-dur: 6.1s; --float-delay: -2.1s;">
                    <span class="holo-medallion-float">
                        <span class="holo-medallion-disc">
                            <span class="holo-medallion-cd" aria-hidden="true"></span>
                            <span class="holo-medallion-prism" aria-hidden="true"></span>
                            <span class="holo-medallion-grooves" aria-hidden="true"></span>
                            <span class="holo-medallion-glare" aria-hidden="true"></span>
                            <span class="holo-medallion-ring" aria-hidden="true"></span>
                            <img src="assets/img/selo-sbc.webp" width="160" height="160" alt="Selo oficial SBC — Sociedade Brasileira de Cardiologia" class="holo-medallion-logo" loading="lazy" decoding="async">
                        </span>
                    </span>
                    <span class="holo-medallion-meta">
                        <strong class="holo-medallion-name">Cardiologia</strong>
                        <span class="holo-medallion-org">SBC · Credenciado</span>
                    </span>
                </button>

                <button type="button" class="holo-medallion" data-spec-open="dermatologia" data-base-angle="54" style="--med-rgb: 255, 198, 128; --med-angle-base: 54deg; --med-lx: -12%; --med-ly: 12%; --float-dur: 5.8s; --float-delay: -1.2s;">
                    <span class="holo-medallion-float">
                        <span class="holo-medallion-disc">
                            <span class="holo-medallion-cd" aria-hidden="true"></span>
                            <span class="holo-medallion-prism" aria-hidden="true"></span>
                            <span class="holo-medallion-grooves" aria-hidden="true"></span>
                            <span class="holo-medallion-glare" aria-hidden="true"></span>
                            <span class="holo-medallion-ring" aria-hidden="true"></span>
                            <img src="assets/img/selo-sbd.webp" width="160" height="160" alt="Selo oficial SBD — Sociedade Brasileira de Dermatologia" class="holo-medallion-logo" loading="lazy" decoding="async">
                        </span>
                    </span>
                    <span class="holo-medallion-meta">
                        <strong class="holo-medallion-name">Dermatologia</strong>
                        <span class="holo-medallion-org">SBD · Credenciado</span>
                    </span>
                </button>

                <button type="button" class="holo-medallion" data-spec-open="gastroenterologia" data-base-angle="-62" style="--med-rgb: 255, 160, 122; --med-angle-base: -62deg; --med-lx: 12%; --med-ly: -4%; --float-dur: 6.4s; --float-delay: -3.4s;">
                    <span class="holo-medallion-float">
                        <span class="holo-medallion-disc">
                            <span class="holo-medallion-cd" aria-hidden="true"></span>
                            <span class="holo-medallion-prism" aria-hidden="true"></span>
                            <span class="holo-medallion-grooves" aria-hidden="true"></span>
                            <span class="holo-medallion-glare" aria-hidden="true"></span>
                            <span class="holo-medallion-ring" aria-hidden="true"></span>
                            <img src="assets/img/selo-fbg.webp" width="160" height="148" alt="Selo oficial FBG — Federação Brasileira de Gastroenterologia" class="holo-medallion-logo" loading="lazy" decoding="async">
                        </span>
                    </span>
                    <span class="holo-medallion-meta">
                        <strong class="holo-medallion-name">Gastroenterologia</strong>
                        <span class="holo-medallion-org">FBG · Reconhecido</span>
                    </span>
                </button>

                <button type="button" class="holo-medallion" data-spec-open="gerontologia" data-base-angle="32" style="--med-rgb: 240, 214, 152; --med-angle-base: 32deg; --med-lx: -14%; --med-ly: -12%; --float-dur: 5.9s; --float-delay: -2.8s;">
                    <span class="holo-medallion-float">
                        <span class="holo-medallion-disc">
                            <span class="holo-medallion-cd" aria-hidden="true"></span>
                            <span class="holo-medallion-prism" aria-hidden="true"></span>
                            <span class="holo-medallion-grooves" aria-hidden="true"></span>
                            <span class="holo-medallion-glare" aria-hidden="true"></span>
                            <span class="holo-medallion-ring" aria-hidden="true"></span>
                            <img src="assets/img/selo-sbgg.webp" width="160" height="160" alt="Selo oficial SBGG — Sociedade Brasileira de Geriatria e Gerontologia" class="holo-medallion-logo" loading="lazy" decoding="async">
                        </span>
                    </span>
                    <span class="holo-medallion-meta">
                        <strong class="holo-medallion-name">Gerontologia e Geriatria</strong>
                        <span class="holo-medallion-org">SBGG · Credenciado</span>
                    </span>
                </button>

                <button type="button" class="holo-medallion" data-spec-open="neurologia" data-base-angle="-12" style="--med-rgb: 158, 114, 255; --med-angle-base: -12deg; --med-lx: 14%; --med-ly: -10%; --float-dur: 5.3s; --float-delay: -0.9s;">
                    <span class="holo-medallion-float">
                        <span class="holo-medallion-disc">
                            <span class="holo-medallion-cd" aria-hidden="true"></span>
                            <span class="holo-medallion-prism" aria-hidden="true"></span>
                            <span class="holo-medallion-grooves" aria-hidden="true"></span>
                            <span class="holo-medallion-glare" aria-hidden="true"></span>
                            <span class="holo-medallion-ring" aria-hidden="true"></span>
                            <img src="assets/img/selo-abn.webp" width="160" height="160" alt="Selo oficial ABN — Academia Brasileira de Neurologia" class="holo-medallion-logo" loading="lazy" decoding="async">
                        </span>
                    </span>
                    <span class="holo-medallion-meta">
                        <strong class="holo-medallion-name">Neurologia</strong>
                        <span class="holo-medallion-org">ABN · Credenciado</span>
                    </span>
                </button>

                <button type="button" class="holo-medallion" data-spec-open="otorrinolaringologia" data-base-angle="70" style="--med-rgb: 110, 231, 183; --med-angle-base: 70deg; --med-lx: -14%; --med-ly: 8%; --float-dur: 6.5s; --float-delay: -4.0s;">
                    <span class="holo-medallion-float">
                        <span class="holo-medallion-disc">
                            <span class="holo-medallion-cd" aria-hidden="true"></span>
                            <span class="holo-medallion-prism" aria-hidden="true"></span>
                            <span class="holo-medallion-grooves" aria-hidden="true"></span>
                            <span class="holo-medallion-glare" aria-hidden="true"></span>
                            <span class="holo-medallion-ring" aria-hidden="true"></span>
                            <img src="assets/img/selo-aborl-ccf.webp" width="160" height="50" alt="Selo oficial ABORL-CCF — Otorrinolaringologia e Cirurgia Cérvico-Facial" class="holo-medallion-logo holo-medallion-logo--wide" loading="lazy" decoding="async">
                        </span>
                    </span>
                    <span class="holo-medallion-meta">
                        <strong class="holo-medallion-name">Otorrinolaringologia</strong>
                        <span class="holo-medallion-org">ABORL-CCF · Credenciado</span>
                    </span>
                </button>

                <button type="button" class="holo-medallion" data-spec-open="radiologia" data-base-angle="-44" style="--med-rgb: 56, 189, 248; --med-angle-base: -44deg; --med-lx: 16%; --med-ly: -10%; --float-dur: 5.6s; --float-delay: -1.7s;">
                    <span class="holo-medallion-float">
                        <span class="holo-medallion-disc">
                            <span class="holo-medallion-cd" aria-hidden="true"></span>
                            <span class="holo-medallion-prism" aria-hidden="true"></span>
                            <span class="holo-medallion-grooves" aria-hidden="true"></span>
                            <span class="holo-medallion-glare" aria-hidden="true"></span>
                            <span class="holo-medallion-ring" aria-hidden="true"></span>
                            <img src="assets/img/selo-cbr.webp" width="160" height="75" alt="Selo oficial CBR — Colégio Brasileiro de Radiologia e Diagnóstico por Imagem" class="holo-medallion-logo holo-medallion-logo--wide" loading="lazy" decoding="async">
                        </span>
                    </span>
                    <span class="holo-medallion-meta">
                        <strong class="holo-medallion-name">Radiologia</strong>
                        <span class="holo-medallion-org">CBR · Credenciado</span>
                    </span>
                </button>
            </div>

            <p class="holo-seals-footnote text-center text-[11px] mt-8">
                Informações prestadas pelas respectivas coordenações dos cursos.
            </p>
        </section>

        <!-- ============================================================== -->
        <!-- 5. CRONOGRAMA 2027 (MINUTA EDITAL UNIFICADO CMM Nº 01/2026)    -->
        <!-- ============================================================== -->
        <section id="cronograma" class="pt-2 md:pt-3 pb-8 md:pb-10 px-6 md:px-12 lg:px-20 max-w-6xl mx-auto" data-mode-only="published">
            
            <div class="text-center max-w-3xl mx-auto mb-6 sm:mb-8">
                <h2 class="font-sans font-black text-3xl sm:text-5xl text-white">
                    Cronograma 2027
                </h2>
            </div>

            <!-- Countdown HUD Panel + PASUFF -->
            <div class="glass-card rounded-3xl p-5 md:p-8 shadow-2xl relative overflow-hidden mb-8 sm:mb-10">
                <div class="flex flex-col lg:flex-row items-center justify-between gap-6 lg:gap-8 relative z-10">
                    <div class="w-full lg:w-auto text-center lg:text-left">
                        <h3 id="hud-title" class="font-sans font-black text-2xl sm:text-3xl text-white">
                            Período de Isenção da Taxa
                        </h3>
                        <p id="hud-desc" class="text-xs sm:text-sm text-slate-300 mt-2 max-w-xl mx-auto lg:mx-0 leading-relaxed">
                            De <strong class="text-white">07/12</strong> a <strong class="text-white">11/12/2026</strong>, para inscritos no CadÚnico e servidores da UFF. Resultado em <strong class="text-white">16/12/2026</strong>.
                        </p>
                    </div>

                    <!-- Digits Counter ("Faltam [cronômetro] para iniciar / finalizar") -->
                    <div id="hud-timer-shell" class="hud-timer-shell w-full sm:w-auto shrink-0" data-timer-state="ending">
                        <span id="hud-timer-prefix" class="hud-timer-prefix">Faltam</span>

                        <div class="grid grid-cols-4 gap-2 sm:gap-4 text-center">
                            <div class="glass-card rounded-2xl px-2 py-3 sm:p-4 min-w-0 sm:min-w-[84px]">
                                <span id="hud-days" class="font-mono font-black text-2xl sm:text-4xl text-white">04</span>
                                <span class="block text-[10px] uppercase font-bold tracking-widest text-slate-300 mt-1">Dias</span>
                            </div>
                            <div class="glass-card rounded-2xl px-2 py-3 sm:p-4 min-w-0 sm:min-w-[84px]">
                                <span id="hud-hours" class="font-mono font-black text-2xl sm:text-4xl text-white">00</span>
                                <span class="block text-[10px] uppercase font-bold tracking-widest text-slate-300 mt-1">Horas</span>
                            </div>
                            <div class="glass-card rounded-2xl px-2 py-3 sm:p-4 min-w-0 sm:min-w-[84px]">
                                <span id="hud-minutes" class="font-mono font-black text-2xl sm:text-4xl text-white">00</span>
                                <span class="block text-[10px] uppercase font-bold tracking-widest text-slate-300 mt-1">Min</span>
                            </div>
                            <div class="glass-card rounded-2xl px-2 py-3 sm:p-4 min-w-0 sm:min-w-[84px]">
                                <span id="hud-seconds" class="font-mono font-black text-2xl sm:text-4xl text-white">00</span>
                                <span class="block text-[10px] uppercase font-bold tracking-widest text-slate-300 mt-1">Seg</span>
                            </div>
                        </div>

                        <span id="hud-timer-suffix" class="hud-timer-suffix">para finalizar</span>
                    </div>
                </div>
            </div>

            <!-- Avisos Push Opcionais das Etapas (OneSignal Web Push) -->
            <div id="push-alerts-card" class="push-alerts-card mb-8 sm:mb-10" aria-labelledby="push-alerts-heading">
                <div class="push-alerts-top">
                    <div class="push-alerts-copy">
                        <div class="push-alerts-title-row">
                            <span class="push-alerts-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                                </svg>
                            </span>
                            <h3 id="push-alerts-heading" class="push-alerts-title">
                                Receba avisos de abertura e encerramento
                            </h3>
                        </div>
                        <p class="push-alerts-desc">
                            Ative para receber lembretes no celular ou computador quando cada etapa do Edital Unificado 2027 começar e quando o prazo estiver acabando.
                        </p>
                    </div>

                    <div class="push-alerts-actions">
                        <button type="button" id="push-subscribe-btn" class="push-alerts-btn">
                            <span id="push-subscribe-label">Ativar notificações</span>
                        </button>
                        <button type="button" id="push-unsubscribe-btn" class="push-alerts-unsub" hidden>
                            Não receber mais notificações
                        </button>
                    </div>
                </div>

                <p id="push-alerts-status" class="push-alerts-status" role="status" aria-live="polite" hidden></p>
            </div>

            <!-- Timeline Edital Unificado CMM 01/2026 (Item 13) — Cronológica direta -->
            <div id="cronograma-timeline" class="cronograma-tl relative border-l-2 border-brand-emerald/30 ml-3 sm:ml-8">

                <!-- 1. Isenção (Período) -->
                <div class="timeline-step timeline-major relative pl-6 sm:pl-10 group"
                     data-step-start="2026-12-07T00:00:00-03:00"
                     data-step-end="2026-12-11T23:59:59-03:00">
                    <div class="timeline-dot"></div>
                    <div class="timeline-step-card">
                        <div class="timeline-date-row">
                            <span class="text-xs font-mono font-semibold text-slate-300 tracking-wider uppercase step-date-tag">07/12 a 11/12/2026</span>
                            <span class="timeline-status-txt" aria-hidden="true"></span>
                        </div>
                        <h4 class="font-bold text-lg sm:text-xl text-white mt-1">Período de Isenção da Taxa</h4>
                        <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                            Para inscritos no CadÚnico e servidores da UFF.
                        </p>
                        <div class="cal-wrap" data-cal-event="isencao"></div>
                    </div>
                </div>

                <!-- 1b. Resultado da análise de isenção -->
                <div class="timeline-step timeline-minor relative pl-6 sm:pl-10"
                     data-step-start="2026-12-16T00:00:00-03:00"
                     data-step-end="2026-12-16T23:59:59-03:00">
                    <div class="timeline-dot"></div>
                    <div class="timeline-minor-row">
                        <span class="timeline-minor-date">16/12/2026</span>
                        <span class="timeline-minor-text">Resultado da análise de isenção (<a href="https://editais.uff.br/11855" data-edital-link target="_blank" rel="noopener noreferrer" class="font-mono text-brand-glow underline decoration-brand-glow/50 hover:text-white transition-colors">editais.uff.br/11855</a>)<span class="timeline-status-txt" aria-hidden="true"></span></span>
                    </div>
                </div>

                <!-- 2. Inscrições e Pagamento -->
                <div class="timeline-step timeline-major relative pl-6 sm:pl-10 group"
                     data-step-start="2027-01-01T11:00:00-03:00"
                     data-step-end="2027-01-22T16:00:00-03:00">
                    <div class="timeline-dot"></div>
                    <div class="timeline-step-card">
                        <div class="timeline-date-row">
                            <span class="text-xs font-mono font-semibold text-slate-300 tracking-wider uppercase step-date-tag">01/01 (11:00h) a 22/01/2027 (16:00h)</span>
                            <span class="timeline-status-txt" aria-hidden="true"></span>
                        </div>
                        <h4 class="font-bold text-lg sm:text-xl text-white mt-1">Período de Inscrições e Pagamento (PASUFF)</h4>
                        <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                            Escolha do curso e pagamento da taxa de <strong class="text-white">R$ 400,00</strong> até as 16:00h de 22/01/2027 pelo portal <a href="#inscricao" data-open-inscricao class="text-brand-glow underline decoration-brand-glow/50 hover:text-white transition-colors font-semibold">PASUFF — Escolher curso e se inscrever →</a>.
                        </p>
                        <div class="cal-wrap" data-cal-event="inscricoes"></div>
                    </div>
                </div>

                <!-- 2b. Homologação das inscrições -->
                <div class="timeline-step timeline-minor relative pl-6 sm:pl-10"
                     data-step-start="2027-01-26T00:00:00-03:00"
                     data-step-end="2027-01-26T23:59:59-03:00">
                    <div class="timeline-dot"></div>
                    <div class="timeline-minor-row">
                        <span class="timeline-minor-date">26/01/2027</span>
                        <span class="timeline-minor-text">Homologação das inscrições e locais de prova (<a href="https://editais.uff.br/11855" data-edital-link target="_blank" rel="noopener noreferrer" class="font-mono text-brand-glow underline decoration-brand-glow/50 hover:text-white transition-colors">editais.uff.br/11855</a>)<span class="timeline-status-txt" aria-hidden="true"></span></span>
                    </div>
                </div>

                <!-- 3. 1ª Etapa: Prova Escrita Presencial -->
                <div class="timeline-step timeline-major relative pl-6 sm:pl-10 group"
                     data-step-start="2027-01-31T00:00:00-03:00"
                     data-step-end="2027-01-31T13:00:00-03:00">
                    <div class="timeline-dot"></div>
                    <div class="timeline-step-card">
                        <div class="timeline-date-row">
                            <span class="text-xs font-mono font-semibold text-slate-300 tracking-wider uppercase step-date-tag">31/01/2027</span>
                            <span class="timeline-status-txt" aria-hidden="true"></span>
                        </div>
                        <h4 class="font-bold text-lg sm:text-xl text-white mt-1">1ª Etapa: Prova Escrita Presencial</h4>
                        <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                            Na FacMed UFF (Rua Ataíde Parreiras, 100 — Niterói).
                        </p>
                        <ul class="timeline-subdates">
                            <li><span class="timeline-subdate">07:30h</span><span>Abertura dos portões</span></li>
                            <li><span class="timeline-subdate">09:00h</span><span>Fechamento impreterível dos portões</span></li>
                            <li><span class="timeline-subdate">10:00h às 13:00h</span><span>Horário de aplicação (demais cursos)</span></li>
                            <li><span class="timeline-subdate">10:00h às 11:00h</span><span>Horário de aplicação — <strong class="text-white">Radiologia</strong> e <strong class="text-white">Radiologia e Diagnóstico por Imagem do Tórax</strong> (1h de prova)</span></li>
                        </ul>
                        <div class="cal-wrap" data-cal-event="fase1"></div>
                    </div>
                </div>

                <!-- 3b. Resultado da prova escrita -->
                <div class="timeline-step timeline-minor relative pl-6 sm:pl-10"
                     data-step-start="2027-02-04T00:00:00-03:00"
                     data-step-end="2027-02-04T23:59:59-03:00">
                    <div class="timeline-dot"></div>
                    <div class="timeline-minor-row">
                        <span class="timeline-minor-date">04/02/2027</span>
                        <span class="timeline-minor-text">Resultado da prova escrita<span class="timeline-status-txt" aria-hidden="true"></span></span>
                    </div>
                </div>

                <!-- 3c. Recurso da prova escrita -->
                <div class="timeline-step timeline-minor relative pl-6 sm:pl-10"
                     data-step-start="2027-02-04T00:00:00-03:00"
                     data-step-end="2027-02-05T23:59:59-03:00">
                    <div class="timeline-dot"></div>
                    <div class="timeline-minor-row">
                        <span class="timeline-minor-date">04/02 a 05/02/2027</span>
                        <span class="timeline-minor-text">Recurso da prova escrita<span class="timeline-status-txt" aria-hidden="true"></span></span>
                    </div>
                </div>

                <!-- 3d. Resultado do recurso e convocação para a 2ª etapa -->
                <div class="timeline-step timeline-minor relative pl-6 sm:pl-10"
                     data-step-start="2027-02-12T00:00:00-03:00"
                     data-step-end="2027-02-12T23:59:59-03:00">
                    <div class="timeline-dot"></div>
                    <div class="timeline-minor-row">
                        <span class="timeline-minor-date">12/02/2027</span>
                        <span class="timeline-minor-text">Resultado do recurso e convocação para a 2ª etapa<span class="timeline-status-txt" aria-hidden="true"></span></span>
                    </div>
                </div>

                <!-- 4. 2ª Etapa: Análise Curricular -->
                <div class="timeline-step timeline-major relative pl-6 sm:pl-10 group"
                     data-step-start="2027-02-15T00:00:00-03:00"
                     data-step-end="2027-02-17T16:00:00-03:00">
                    <div class="timeline-dot"></div>
                    <div class="timeline-step-card">
                        <div class="timeline-date-row">
                            <span class="text-xs font-mono font-semibold text-slate-300 tracking-wider uppercase step-date-tag">15/02 a 17/02/2027 · 09:00h às 16:00h</span>
                            <span class="timeline-status-txt" aria-hidden="true"></span>
                        </div>
                        <h4 class="font-bold text-lg sm:text-xl text-white mt-1">2ª Etapa: Análise Curricular</h4>
                        <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                            Entrega presencial de comprovantes na <strong class="text-white">Secretaria Geral de Pós-Graduação (6º andar)</strong> (Rua Ataíde Parreiras, 100 — Niterói) pelos candidatos habilitados, exceto <strong class="text-white">Anestesiologia</strong>, <strong class="text-white">Cardiologia</strong> e <strong class="text-white">Pneumologia</strong>.
                        </p>
                        <div class="cal-wrap" data-cal-event="fase2"></div>
                    </div>
                </div>

                <!-- 4b. Resultado da análise curricular -->
                <div class="timeline-step timeline-minor relative pl-6 sm:pl-10"
                     data-step-start="2027-02-25T00:00:00-03:00"
                     data-step-end="2027-02-25T23:59:59-03:00">
                    <div class="timeline-dot"></div>
                    <div class="timeline-minor-row">
                        <span class="timeline-minor-date">25/02/2027</span>
                        <span class="timeline-minor-text">Resultado da análise curricular<span class="timeline-status-txt" aria-hidden="true"></span></span>
                    </div>
                </div>

                <!-- 4c. Recurso da análise curricular -->
                <div class="timeline-step timeline-minor relative pl-6 sm:pl-10"
                     data-step-start="2027-02-25T00:00:00-03:00"
                     data-step-end="2027-02-26T23:59:59-03:00">
                    <div class="timeline-dot"></div>
                    <div class="timeline-minor-row">
                        <span class="timeline-minor-date">25/02 a 26/02/2027</span>
                        <span class="timeline-minor-text">Recurso da análise curricular<span class="timeline-status-txt" aria-hidden="true"></span></span>
                    </div>
                </div>

                <!-- 5a. Resultado dos recursos e resultado final -->
                <div class="timeline-step timeline-minor relative pl-6 sm:pl-10"
                     data-step-start="2027-03-01T00:00:00-03:00"
                     data-step-end="2027-03-01T23:59:59-03:00">
                    <div class="timeline-dot"></div>
                    <div class="timeline-minor-row">
                        <span class="timeline-minor-date">01/03/2027</span>
                        <span class="timeline-minor-text">Resultado dos recursos e resultado final<span class="timeline-status-txt" aria-hidden="true"></span></span>
                    </div>
                </div>

                <!-- 5b. Matrícula dos candidatos classificados -->
                <div class="timeline-step timeline-major relative pl-6 sm:pl-10 group"
                     data-step-start="2027-03-01T13:00:00-03:00"
                     data-step-end="2027-03-04T23:59:59-03:00">
                    <div class="timeline-dot"></div>
                    <div class="timeline-step-card">
                        <div class="timeline-date-row">
                            <span class="text-xs font-mono font-semibold text-slate-300 tracking-wider uppercase step-date-tag">01/03 a 04/03/2027</span>
                            <span class="timeline-status-txt" aria-hidden="true"></span>
                        </div>
                        <h4 class="font-bold text-lg sm:text-xl text-white mt-1">Matrícula dos Candidatos Classificados</h4>
                        <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                            Pré-matrícula eletrônica dos aprovados conforme orientações enviadas pela Comissão Organizadora.
                        </p>
                    </div>
                </div>

                <!-- 5c. Curso de Integração Acadêmica -->
                <div class="timeline-step timeline-major relative pl-6 sm:pl-10 group"
                     data-step-start="2027-03-05T00:00:00-03:00"
                     data-step-end="2027-03-05T17:00:00-03:00">
                    <div class="timeline-dot"></div>
                    <div class="timeline-step-card">
                        <div class="timeline-date-row">
                            <span class="text-xs font-mono font-semibold text-slate-300 tracking-wider uppercase step-date-tag">05/03/2027</span>
                            <span class="timeline-status-txt" aria-hidden="true"></span>
                        </div>
                        <h4 class="font-bold text-lg sm:text-xl text-white mt-1">Curso de Integração Acadêmica (obrigatório)</h4>
                        <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                            Encontro presencial obrigatório de abertura das turmas 2027 na Faculdade de Medicina da UFF.
                        </p>
                        <div class="cal-wrap" data-cal-event="integracao"></div>
                    </div>
                </div>

            </div>

            <div class="mt-6 ml-3 sm:ml-8 pl-6 sm:pl-10 text-[11px] sm:text-xs text-slate-300 leading-relaxed max-w-2xl">
                <p>
                    * Os cursos são integralmente gratuitos (sem mensalidades); apenas a inscrição para candidatos que não se enquadram na isenção possui taxa única de R$ 400,00.
                </p>
                <p class="mt-1.5">
                    ** As datas previstas poderão ser alteradas por necessidade administrativa, mediante divulgação oficial em <a href="https://editais.uff.br/11855" data-edital-link target="_blank" rel="noopener noreferrer" class="font-mono text-slate-300 underline decoration-slate-400/50 hover:text-white transition-colors">editais.uff.br/11855</a>.
                </p>
            </div>

        </section>

        <!-- ============================================================== -->
        <!-- 6. PROCESSO SELETIVO (ITENS 5, 6, 7 E 9 DA MINUTA)             -->
        <!-- ============================================================== -->
        <section id="selecao" class="py-8 md:py-10 px-6 md:px-12 lg:px-20 max-w-7xl mx-auto">
            
            <div class="text-center max-w-3xl mx-auto mb-6 sm:mb-8">
                <h2 class="font-sans font-black text-3xl sm:text-5xl text-white">
                    Como Funciona a Seleção
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                
                <!-- Fase 1 Card -->
                <div class="glass-card rounded-3xl p-6 sm:p-8 relative overflow-hidden group">
                    <div class="img-reveal-wrap h-52 rounded-2xl mb-6 overflow-hidden">
                        <img src="assets/img/etapa-prova-escrita.webp" srcset="assets/img/etapa-prova-escrita-mobile.webp 480w, assets/img/etapa-prova-escrita.webp 720w" sizes="(max-width: 767px) 92vw, 540px" width="720" height="480" 
                             loading="lazy"
                             decoding="async"
                             alt="Candidato preenchendo cartão de respostas da prova escrita do concurso, vista de cima" 
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                    </div>
                    <span class="text-xs font-medium text-emerald-400 block mb-2">
                        Fase 1
                    </span>
                    <h3 class="font-bold text-2xl text-white">Prova Escrita Presencial</h3>
                    <p class="text-slate-300 text-sm mt-2 leading-relaxed">
                        Prova em Niterói, eliminatória e classificatória.
                    </p>
                </div>

                <!-- Fase 2 Card -->
                <div class="glass-card rounded-3xl p-6 sm:p-8 relative overflow-hidden group">
                    <div class="img-reveal-wrap h-52 rounded-2xl mb-6 overflow-hidden">
                        <img src="assets/img/etapa-entrevista-lattes.webp" srcset="assets/img/etapa-entrevista-lattes-mobile.webp 480w, assets/img/etapa-entrevista-lattes.webp 720w" sizes="(max-width: 767px) 92vw, 540px" width="720" height="480" 
                             loading="lazy"
                             decoding="async"
                             alt="Conferência presencial de Currículo Lattes e documentos para análise curricular" 
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                    </div>
                    <span class="text-xs font-medium text-emerald-400 block mb-2">
                        Fase 2
                    </span>
                    <h3 class="font-bold text-2xl text-white">Análise Curricular</h3>
                    <p class="text-slate-300 text-sm mt-2 leading-relaxed">
                        Entrega presencial de Currículo Lattes e comprovantes na Secretaria Geral de Pós-Graduação (6º andar — Rua Ataíde Parreiras, 100, Niterói), exceto Anestesiologia, Cardiologia e Pneumologia.
                    </p>
                </div>

            </div>

        </section>

        <!-- ============================================================== -->
        <!-- 7. FAQ EM GRID NUMERADO POR CATEGORIA (SEM CONTORNOS / PÍLULAS)-->
        <!-- ============================================================== -->
        <section id="faq" class="py-10 md:py-14 px-6 md:px-12 lg:px-20 max-w-6xl mx-auto">
            
            <div class="text-center max-w-2xl mx-auto mb-8 sm:mb-10">
                <h2 class="font-sans font-black text-3xl sm:text-5xl text-white tracking-tight">
                    Perguntas Frequentes
                </h2>
            </div>

            <div id="faq-grid" class="faq-cat-grid" aria-label="Categorias de perguntas frequentes"></div>

        </section>

        <!-- ============================================================== -->
        <!-- 8. FINAL RESOLUTE CTA                                          -->
        <!-- ============================================================== -->
        <section id="cta-final" class="pt-6 pb-8 md:pt-8 md:pb-10 px-6 md:px-12 lg:px-20 max-w-6xl mx-auto text-center relative">
            <div class="glass-card rounded-[28px] sm:rounded-[40px] p-6 sm:p-16 relative overflow-hidden">
                <div class="absolute inset-0 bg-gradient-to-br from-brand-primary/30 via-transparent to-brand-emerald/20 pointer-events-none"></div>
                
                <h2 class="font-sans font-black text-2xl sm:text-5xl md:text-6xl text-white tracking-tight leading-tight max-w-3xl mx-auto">
                    Especialize-se na Faculdade de Medicina da UFF.
                </h2>
                
                <p class="mt-5 sm:mt-6 text-sm sm:text-xl text-slate-300 max-w-2xl mx-auto font-light leading-relaxed" data-mode-only="waiting">
                    Cadastre-se na lista de espera para ser avisado assim que o Edital Unificado CMM Nº 1/2026 for publicado oficialmente no Portal de Editais da UFF.
                </p>
                <p class="mt-5 sm:mt-6 text-sm sm:text-xl text-slate-300 max-w-2xl mx-auto font-light leading-relaxed" data-mode-only="published">
                    Consulte todas as regras, critérios de avaliação (Anexo II), conteúdos programáticos (Anexo III) e horários (Anexo V) no Edital Unificado CMM Nº 1/2026.
                </p>

                <div class="mt-8 sm:mt-10 flex flex-col sm:flex-row items-center justify-center gap-4" data-mode-only="waiting">
                    <a href="#lista-espera" class="avenora-btn text-xs sm:text-lg whitespace-nowrap">
                        <span>Entrar na Lista de Espera</span>
                        <span class="avenora-btn-circle">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </span>
                    </a>
                    <a href="https://editais.uff.br/11855" data-edital-link target="_blank" rel="noopener noreferrer" 
                       class="w-full sm:w-auto px-8 py-4 rounded-full font-semibold text-sm sm:text-base text-slate-200 hover:text-white glass-pill hover:bg-white/10 transition-all">
                        Consultar Portal de Editais (UFF)
                    </a>
                </div>

                <div class="mt-8 sm:mt-10 flex flex-col sm:flex-row items-center justify-center gap-4" data-mode-only="published">
                    <a href="#inscricao" data-open-inscricao class="avenora-btn text-xs sm:text-lg whitespace-nowrap">
                        <span>Inscrever-se no Edital</span>
                        <span class="avenora-btn-circle">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </span>
                    </a>
                    <a href="https://editais.uff.br/11855" data-edital-link target="_blank" rel="noopener noreferrer" 
                       class="w-full sm:w-auto px-8 py-4 rounded-full font-semibold text-sm sm:text-base text-slate-200 hover:text-white glass-pill hover:bg-white/10 transition-all">
                        Consultar Edital Oficial (UFF)
                    </a>
                </div>

                <div class="share-cta-row">
                    <button type="button" class="share-inline-btn" data-share-trigger data-share-source="cta">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/>
                            <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
                        </svg>
                        <span>Compartilhar edital</span>
                    </button>
                </div>
            </div>
        </section>

    </main>

    <!-- ============================================================== -->
    <!-- 9. RODAPÉ INSTITUCIONAL (FACMED UFF • SGPG • UFF + NOTA EDITAL)-->
    <!-- ============================================================== -->
    <footer class="site-footer relative z-10">
        <div class="site-footer-inner">

            <!-- Logos Institucionais Unidas: Faculdade de Medicina UFF + SGPG + UFF -->
            <div class="site-footer-bottom">
                <div class="site-footer-logos">
                    <img src="assets/img/logo facmedwhite.svg" width="824" height="197" alt="Faculdade de Medicina da UFF" class="site-footer-logo-facmed" loading="lazy" decoding="async">
                    <div class="site-footer-divider"></div>
                    <img src="assets/img/logo-sgpg.svg" alt="SGPG - Secretaria Geral de Pós-graduação da UFF" width="744" height="508" class="site-footer-logo-sgpg" loading="lazy" decoding="async">
                    <div class="site-footer-divider"></div>
                    <img src="assets/img/logo-uff-white.webp" width="120" height="61" alt="Universidade Federal Fluminense" class="site-footer-logo-uff" loading="lazy" decoding="async">
                </div>

                <div class="site-footer-meta">
                    <p class="site-footer-title">Faculdade de Medicina, SGPG e Universidade Federal Fluminense</p>
                    <a href="mailto:concursos.cmm@id.uff.br" class="site-footer-link">Dúvidas e suporte: concursos.cmm@id.uff.br</a>
                </div>
            </div>

            <!-- Sociedades Médicas (Cursos Credenciados ou Reconhecidos) -->
            <div class="site-footer-societies" aria-label="Sociedades médicas com cursos credenciados ou reconhecidos">
                <div class="site-footer-societies-head">
                    <span class="site-footer-recognition-label">Cursos credenciados ou reconhecidos pelas sociedades oficiais</span>
                    <span class="site-footer-societies-note">Informações prestadas pelas respectivas coordenações dos cursos.</span>
                </div>
                <div class="site-footer-societies-grid">
                    <a href="https://www.sbahq.org/centro_ensino/centros-de-ensino-e-treinamento/" target="_blank" rel="noopener noreferrer" class="site-footer-society-item" title="Anestesiologia — Credenciado pela Sociedade Brasileira de Anestesiologia (SBA)">
                        <img src="assets/img/selo-sba.webp" width="160" height="120" alt="Sociedade Brasileira de Anestesiologia (SBA)" class="site-footer-society-logo" loading="lazy" decoding="async">
                        <span class="site-footer-society-ref">Anestesiologia · SBA</span>
                    </a>
                    <a href="https://www.portal.cardiol.br/credenciamento?tab=Credenciamento+Provis%C3%B3rio" target="_blank" rel="noopener noreferrer" class="site-footer-society-item" title="Cardiologia — Credenciado pela Sociedade Brasileira de Cardiologia (SBC)">
                        <img src="assets/img/selo-sbc.webp" width="160" height="160" alt="Sociedade Brasileira de Cardiologia (SBC)" class="site-footer-society-logo" loading="lazy" decoding="async">
                        <span class="site-footer-society-ref">Cardiologia · SBC</span>
                    </a>
                    <a href="https://www.sbd.org.br/" target="_blank" rel="noopener noreferrer" class="site-footer-society-item" title="Dermatologia — Credenciado pela Sociedade Brasileira de Dermatologia (SBD)">
                        <img src="assets/img/selo-sbd.webp" width="160" height="160" alt="Sociedade Brasileira de Dermatologia (SBD)" class="site-footer-society-logo" loading="lazy" decoding="async">
                        <span class="site-footer-society-ref">Dermatologia · SBD</span>
                    </a>
                    <a href="https://www.fbg.org.br/" target="_blank" rel="noopener noreferrer" class="site-footer-society-item" title="Gastroenterologia — Reconhecido pela Federação Brasileira de Gastroenterologia (FBG)">
                        <img src="assets/img/selo-fbg.webp" width="160" height="148" alt="Federação Brasileira de Gastroenterologia (FBG)" class="site-footer-society-logo" loading="lazy" decoding="async">
                        <span class="site-footer-society-ref">Gastroenterologia · FBG</span>
                    </a>
                    <a href="https://sbgg.org.br/" target="_blank" rel="noopener noreferrer" class="site-footer-society-item" title="Gerontologia e Geriatria — Credenciado pela Sociedade Brasileira de Geriatria e Gerontologia (SBGG)">
                        <img src="assets/img/selo-sbgg.webp" width="160" height="160" alt="Sociedade Brasileira de Geriatria e Gerontologia (SBGG)" class="site-footer-society-logo" loading="lazy" decoding="async">
                        <span class="site-footer-society-ref">Gerontologia · SBGG</span>
                    </a>
                    <a href="https://abneuro.org.br/institucional/residencias-medicas-e-especializacoes/" target="_blank" rel="noopener noreferrer" class="site-footer-society-item" title="Neurologia — Credenciado pela Academia Brasileira de Neurologia (ABN)">
                        <img src="assets/img/selo-abn.webp" width="160" height="160" alt="Academia Brasileira de Neurologia (ABN)" class="site-footer-society-logo" loading="lazy" decoding="async">
                        <span class="site-footer-society-ref">Neurologia · ABN</span>
                    </a>
                    <a href="https://aborlccf.org.br/residencia-e-treinamento/servicos-credenciados/editais-residencia/" target="_blank" rel="noopener noreferrer" class="site-footer-society-item" title="Otorrinolaringologia — Credenciado pela ABORL-CCF">
                        <img src="assets/img/selo-aborl-ccf.webp" width="160" height="50" alt="Associação Brasileira de Otorrinolaringologia e Cirurgia Cérvico-Facial (ABORL-CCF)" class="site-footer-society-logo site-footer-society-logo--wide" loading="lazy" decoding="async">
                        <span class="site-footer-society-ref">Otorrino · ABORL-CCF</span>
                    </a>
                    <a href="https://cbr.org.br/cbr-formacao/credenciamentos/" target="_blank" rel="noopener noreferrer" class="site-footer-society-item" title="Radiologia — Credenciado pelo Colégio Brasileiro de Radiologia e Diagnóstico por Imagem (CBR)">
                        <img src="assets/img/selo-cbr.webp" width="160" height="75" alt="Colégio Brasileiro de Radiologia e Diagnóstico por Imagem (CBR)" class="site-footer-society-logo site-footer-society-logo--wide" loading="lazy" decoding="async">
                        <span class="site-footer-society-ref">Radiologia · CBR</span>
                    </a>
                </div>
            </div>

            <!-- Nota Institucional -->
            <div class="site-footer-subrow">
                <p class="site-footer-disclaimer" data-mode-only="waiting">
                    As informações desta página seguem o Edital Unificado CMM Nº 1/2026 (Turmas 2027), publicado no Portal de Editais da UFF, e não substituem a leitura integral do documento oficial e de suas eventuais retificações.
                    <a href="https://editais.uff.br/11855" data-edital-link target="_blank" rel="noopener noreferrer" class="site-footer-disclaimer-link">Consultar Edital Oficial (UFF)</a>
                </p>
                <p class="site-footer-disclaimer" data-mode-only="published">
                    As regras, vagas, datas e critérios desta página resumem o Edital Unificado CMM Nº 1/2026 (Turmas 2027) e não substituem a leitura integral do documento oficial e de suas eventuais retificações.
                    <a href="https://editais.uff.br/11855" data-edital-link target="_blank" rel="noopener noreferrer" class="site-footer-disclaimer-link">Consultar Edital Oficial (UFF)</a>
                </p>
            </div>

            <div class="site-footer-metrics-line">
                <span>Última atualização: 01/01/2027 13:30 · Versão v2.6.1</span>
            </div>

        </div>
    </footer>

    <!-- ============================================================== -->
    <!-- VIEW INTERMEDIÁRIA DE INSCRIÇÃO (SPA — #inscricao)             -->
    <!-- ============================================================== -->
    <section id="inscricao-view" class="ins-view" hidden aria-label="Inscrição no Edital Unificado Medicina UFF 2027">
        <header class="ins-topbar">
            <div class="ins-topbar-inner">
                <button type="button" id="inscricao-back-landing" class="ins-back-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    <span>Voltar ao site</span>
                </button>
                <div class="hero-top-logos ins-topbar-logos">
                    <img src="assets/img/logo facmedwhite.svg" width="824" height="197" alt="Faculdade de Medicina da UFF" class="hero-top-logo-facmed" loading="lazy" decoding="async">
                    <span class="hero-top-divider" aria-hidden="true"></span>
                    <img src="assets/img/logo-uff-white.webp" width="120" height="61" alt="Universidade Federal Fluminense" class="hero-top-logo-uff" loading="lazy" decoding="async">
                </div>
            </div>
        </header>

        <div class="ins-container">

            <!-- ETAPA 1: GRID DOS 14 CURSOS (ORDEM ALFABÉTICA OFICIAL) -->
            <div id="inscricao-stage-courses" class="ins-stage">
                <div class="ins-header">
                    <p class="ins-eyebrow">Edital Unificado CMM nº 01/2026 · Inscrições de 01 a 22/01/2027</p>
                    <h1 id="inscricao-heading" class="ins-title" tabindex="-1">Em qual curso você deseja se inscrever?</h1>
                </div>

                <div class="ins-notice glass-card" role="note">
                    <svg class="ins-notice-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <p class="ins-notice-text">
                        Confira o curso antes de pagar. A taxa de inscrição é de <strong>R$ 400,00</strong> e o pagamento é feito pelo PagTesouro, na página oficial da UFF (PASUFF).
                    </p>
                </div>

                <div id="inscricao-courses-grid" class="ins-courses-grid"></div>

                <p class="ins-fallback-row">
                    Não encontrou seu curso?
                    <a href="https://app.uff.br/pasuff/servicos/por_area?area=23"
                       data-pasuff-fallback
                       target="_blank"
                       rel="noopener noreferrer"
                       class="ins-fallback-link">
                        Veja a lista completa no PASUFF ↗
                    </a>
                </p>
            </div>

            <!-- ETAPA 2: CATEGORIAS PROFISSIONAIS DA GERONTOLOGIA -->
            <div id="inscricao-stage-gerontologia" class="ins-stage" hidden inert>
                <div class="ins-substage-nav">
                    <button type="button" id="inscricao-back-courses" class="ins-back-btn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5M12 19l-7-7 7-7"/>
                        </svg>
                        <span>Voltar para os 14 cursos</span>
                    </button>
                </div>

                <div class="ins-header">
                    <p class="ins-eyebrow ins-eyebrow--accent">Gerontologia e Geriatria Interdisciplinar</p>
                    <h1 id="inscricao-geronto-heading" class="ins-title" tabindex="-1">Qual é a sua categoria profissional?</h1>
                </div>

                <div class="ins-notice glass-card" role="note">
                    <svg class="ins-notice-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <p class="ins-notice-text">
                        Escolha a opção correspondente à sua formação de graduação. A taxa de inscrição é de <strong>R$ 400,00</strong> e o pagamento é feito pelo PagTesouro, na página oficial da UFF (PASUFF).
                    </p>
                </div>

                <div id="inscricao-gerontologia-grid" class="ins-courses-grid ins-courses-grid--cats"></div>

                <p class="ins-fallback-row">
                    Não encontrou seu curso?
                    <a href="https://app.uff.br/pasuff/servicos/por_area?area=23"
                       data-pasuff-fallback
                       target="_blank"
                       rel="noopener noreferrer"
                       class="ins-fallback-link">
                        Veja a lista completa no PASUFF ↗
                    </a>
                </p>
            </div>

            <!-- TUTORIAL PASSO A PASSO PARA INICIANTES -->
            <section id="inscricao-tutorial" class="ins-tutorial glass-card" aria-labelledby="ins-tutorial-heading">
                <div class="ins-tutorial-head">
                    <p class="ins-eyebrow">Guia completo para iniciantes</p>
                    <h2 id="ins-tutorial-heading" class="ins-tutorial-title">Como se inscrever</h2>
                    <p class="ins-tutorial-intro">
                        O pagamento da taxa de inscrição é feito em dois sistemas oficiais integrados: o <strong>PASUFF</strong> (site oficial de serviços da UFF, onde você informa seus dados) e o <strong>PagTesouro</strong> (plataforma oficial de pagamentos do Governo Federal, onde você paga por Pix, cartão ou boleto/GRU). Nenhum dado pessoal é coletado aqui nesta página — tudo é preenchido apenas no site oficial da UFF.
                    </p>
                </div>

                <ol class="ins-steps-list">
                    <li class="ins-step">
                        <div class="ins-step-marker" aria-hidden="true">1</div>
                        <div class="ins-step-body">
                            <h3 class="ins-step-title">Escolha seu curso no grid acima</h3>
                            <p class="ins-step-text">
                                Clique no cartão do curso desejado no grid acima (ou, se abrir a lista geral do PASUFF, clique no cartão do seu curso). Se escolher <strong>Gerontologia e Geriatria Interdisciplinar</strong>, uma tela seguinte pedirá também que você clique na sua <strong>categoria profissional</strong>. Ao clicar, uma nova aba será aberta diretamente na página oficial de pagamento da UFF (PASUFF) para o curso escolhido.
                            </p>
                            <figure class="ins-step-figure">
                                <img src="assets/img/pasuff-lista-cursos-anotado.webp"
                                     width="1160"
                                     height="772"
                                     loading="lazy"
                                     decoding="async"
                                     alt="Tela oficial da lista de serviços disponíveis no PASUFF com o passo 1 destacado em verde ao redor do cartão do curso de especialização, mostrando onde clicar caso você acesse a lista completa do PASUFF."
                                     class="ins-step-img">
                                <figcaption class="ins-step-caption">
                                    Passo 1 — Caso acesse a lista completa do PASUFF, clique no cartão do seu curso (pelo grid acima, você já vai direto para a tela de pagamento do curso escolhido).
                                </figcaption>
                            </figure>
                        </div>
                    </li>

                    <li class="ins-step">
                        <div class="ins-step-marker" aria-hidden="true">2</div>
                        <div class="ins-step-body">
                            <h3 class="ins-step-title">Confira o nome do curso e o valor de R$ 400,00</h3>
                            <p class="ins-step-text">
                                Você verá a página <strong>"Novo Pagamento"</strong> do PASUFF com dois quadros principais. No primeiro quadro (<strong>"Dados do Serviço"</strong>), confirme se o campo <strong>Serviço</strong> mostra exatamente o curso (e a categoria, no caso de Gerontologia) em que você quer se inscrever; mais abaixo, confira se o campo <strong>Valor principal</strong> exibe <strong>R$ 400,00</strong>. Só avance se as duas informações estiverem corretas.
                            </p>
                            <figure class="ins-step-figure">
                                <img src="assets/img/pasuff-pagamento-anotado.webp"
                                     width="1160"
                                     height="983"
                                     loading="lazy"
                                     decoding="async"
                                     alt="Tela oficial Novo Pagamento no PASUFF com marcações numeradas: número 2 em dourado destacando os campos Serviço e Valor principal (R$ 400,00); número 3 em verde destacando a opção CPF, o campo CPF, Nome completo e E-mail em Dados do Pagador; e número 4 em verde destacando a caixa Não sou um robô e o botão azul Ir para o pagamento."
                                     class="ins-step-img">
                                <figcaption class="ins-step-caption">
                                    Passos 2, 3 e 4 — Confira Serviço e Valor (2), marque CPF e preencha seus dados pessoais (3), marque "Não sou um robô" e clique em "Ir para o pagamento" (4).
                                </figcaption>
                            </figure>
                        </div>
                    </li>

                    <li class="ins-step">
                        <div class="ins-step-marker" aria-hidden="true">3</div>
                        <div class="ins-step-body">
                            <h3 class="ins-step-title">Preencha os "Dados do Pagador" com os dados do candidato</h3>
                            <p class="ins-step-text">
                                No quadro <strong>"Dados do Pagador"</strong>, selecione a opção <strong>CPF</strong> e digite o <strong>CPF do próprio candidato</strong> (não use o CPF de outra pessoa, mesmo que outra pessoa faça o pagamento), o <strong>nome completo</strong> e um <strong>e-mail que você acessa com frequência</strong>. Preencha com calma e revise antes de avançar: são esses dados que identificam e vinculam o pagamento à sua inscrição na UFF.
                            </p>
                        </div>
                    </li>

                    <li class="ins-step">
                        <div class="ins-step-marker" aria-hidden="true">4</div>
                        <div class="ins-step-body">
                            <h3 class="ins-step-title">Marque "Não sou um robô" e clique em "Ir para o pagamento"</h3>
                            <p class="ins-step-text">
                                Logo abaixo do campo de e-mail, clique na caixinha <strong>"Não sou um robô"</strong> (se aparecer uma verificação de imagens, basta concluí-la) e depois clique no botão azul <strong>"Ir para o pagamento"</strong>. Em seguida, o site exibirá a tela oficial do <strong>PagTesouro</strong> já preenchida com o valor de R$ 400,00.
                            </p>
                        </div>
                    </li>

                    <li class="ins-step">
                        <div class="ins-step-marker" aria-hidden="true">5</div>
                        <div class="ins-step-body">
                            <h3 class="ins-step-title">Pague pelo PagTesouro e guarde o comprovante</h3>
                            <p class="ins-step-text">
                                Na tela do <strong>PagTesouro</strong>, escolha a forma de pagamento desejada entre as opções exibidas (<strong>Pix</strong>, <strong>cartão de crédito</strong> ou <strong>boleto/GRU</strong>) e finalize a operação. Ao concluir, salve ou imprima o <strong>comprovante de pagamento</strong> (ou tire print da tela) e guarde-o até o fim do processo seletivo.
                            </p>
                        </div>
                    </li>

                    <li class="ins-step">
                        <div class="ins-step-marker" aria-hidden="true">6</div>
                        <div class="ins-step-body">
                            <h3 class="ins-step-title">Atenção: acompanhe as demais etapas e prazos do edital</h3>
                            <p class="ins-step-text">
                                Pagar a taxa não conclui sozinho todas as obrigações do concurso — confira no edital oficial os documentos exigidos, a homologação das inscrições e as datas das provas. O período de inscrições vai de <strong>01 a 22/01/2027</strong> (até as 16:00h).
                            </p>
                        </div>
                    </li>
                </ol>

                <!-- CAIXINHA DE ERROS COMUNS -->
                <aside class="ins-mistakes" aria-labelledby="ins-mistakes-heading">
                    <h3 id="ins-mistakes-heading" class="ins-mistakes-title">Erros comuns — leia antes de pagar</h3>
                    <ul class="ins-mistakes-list">
                        <li>
                            <strong>Pagou no curso errado?</strong> Não pague de novo — procure a secretaria/coordenação do curso antes de qualquer novo pagamento.
                        </li>
                        <li>
                            <strong>O nome do curso na página de pagamento está diferente do que você escolheu?</strong> Volte e escolha de novo no grid, não pague.
                        </li>
                        <li>
                            <strong>Gerontologia:</strong> confira se escolheu a categoria da sua formação.
                        </li>
                        <li>
                            <strong>Pagar a taxa não é a inscrição completa:</strong> cumpra as demais etapas e o prazo do edital (inscrições de 01 a 22/01/2027).
                        </li>
                    </ul>
                </aside>
            </section>

        </div>
    </section>

    <!-- Modal de Detalhes da Especialidade (Tela Cheia, Nativo <dialog>) -->
    <dialog id="specialty-modal"
            class="spec-modal-backdrop"
            closedby="any"
            aria-labelledby="spec-modal-title">
        <div id="specialty-modal-panel" data-lenis-prevent class="spec-modal-panel">
            <div class="spec-modal-topbar">
                <div class="spec-modal-nav-pill" role="group" aria-label="Navegar entre disciplinas">
                    <button id="modal-prev" type="button" class="spec-modal-nav-btn" aria-label="Disciplina anterior">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 18l-6-6 6-6"/>
                        </svg>
                    </button>
                    <span id="modal-counter" class="spec-modal-counter">1 / 14</span>
                    <button id="modal-next" type="button" class="spec-modal-nav-btn" aria-label="Próxima disciplina">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 18l6-6-6-6"/>
                        </svg>
                    </button>
                </div>
                <button id="modal-close" type="button" class="spec-modal-close" aria-label="Fechar detalhes da especialidade">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6L6 18M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <button id="modal-side-prev" type="button" class="spec-modal-side-nav spec-modal-side-nav--prev" aria-label="Disciplina anterior">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M15 18l-6-6 6-6"/>
                </svg>
            </button>
            <button id="modal-side-next" type="button" class="spec-modal-side-nav spec-modal-side-nav--next" aria-label="Próxima disciplina">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 18l6-6-6-6"/>
                </svg>
            </button>

            <div id="modal-content" class="spec-modal-scroll" data-lenis-prevent></div>
        </div>
    </dialog>

    <!-- Botão Flutuante "Compartilhar edital" (aparece ao chegar no Cronograma) -->
    <button id="floating-share-btn"
            type="button"
            class="floating-share-btn"
            data-share-trigger
            data-share-source="floating"
            aria-hidden="true"
            tabindex="-1">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/>
            <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
        </svg>
        <span>Compartilhar edital</span>
    </button>

    <!-- Popover de Opções de Compartilhamento (Desktop / fallback, Nativo <dialog>) -->
    <dialog id="share-popover"
            class="share-popover"
            closedby="any"
            aria-labelledby="share-popover-title">
        <div class="share-popover-card">
            <div class="share-popover-head">
                <div>
                    <h3 id="share-popover-title" class="share-popover-title">Compartilhar edital</h3>
                    <p id="share-popover-subtitle" class="share-popover-subtitle">Envie o Edital Unificado 2027 da FacMed UFF pelo canal de sua preferência.</p>
                </div>
                <button id="share-popover-close" type="button" class="share-popover-close" aria-label="Fechar opções de compartilhamento" autofocus>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6L6 18M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="share-popover-grid">
                <a id="share-opt-whatsapp" href="#" target="_blank" rel="noopener noreferrer" class="share-opt-btn">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                    </svg>
                    <span>WhatsApp</span>
                </a>
                <a id="share-opt-telegram" href="#" target="_blank" rel="noopener noreferrer" class="share-opt-btn">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/>
                    </svg>
                    <span>Telegram</span>
                </a>
                <a id="share-opt-email" href="#" class="share-opt-btn">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>
                    </svg>
                    <span>E-mail</span>
                </a>
                <button id="share-opt-copy" type="button" class="share-opt-btn">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                    </svg>
                    <span id="share-opt-copy-label">Copiar link</span>
                </button>
            </div>
        </div>
    </dialog>

    <!-- Toast de feedback ao copiar/compartilhar -->
    <div id="share-toast" class="share-toast" popover="manual" role="status" aria-live="polite"></div>

    <!-- ============================================================== -->
    <!-- BUNDLE JAVASCRIPT ÚNICO (1 REQUEST PARA TODOS OS MÓDULOS)      -->
    <!-- ============================================================== -->
    <script defer src="js/bundle.min.js?v=<?= $uffJsVer ?>"></script>
</body>
</html>
