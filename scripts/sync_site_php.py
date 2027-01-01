#!/usr/bin/env python3
"""
Sincroniza a pasta `site-php/` com exatamente os arquivos necessários para
publicação em servidor PHP (Apache/Nginx/cPanel/FTP), sem arquivos sobrando.

Uso:
    python3 scripts/sync_site_php.py
"""
import os
import re
import shutil
import glob

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT_DIR = os.path.join(BASE_DIR, 'site-php')

JS_MODULES = [
    'js/specialties-data.js',
    'js/smooth-scroll.js',
    'js/hero-parallax.js',
    'js/scrolly-jaleco.js',
    'js/specialties-carousel.js',
    'js/inscricao-view.js',
    'js/faq-grid.js',
    'js/kinetic-typography.js',
    'js/ui-interactions.js',
    'js/share-edital.js',
    'js/waitlist.js',
    'js/aurora-bg.js',
]

HTACCESS_CONTENT = """# UFF Medicina 2027 — Configuração para servidor PHP / Apache
DirectoryIndex index.php index.html
Options -Indexes

# Bloqueia acesso direto a arquivos ocultos (.env, .git, .htaccess, etc.)
<FilesMatch "^\\.">
  <IfModule mod_authz_core.c>
    Require all denied
  </IfModule>
  <IfModule !mod_authz_core.c>
    Order allow,deny
    Deny from all
  </IfModule>
</FilesMatch>

AddType image/webp .webp
AddType application/manifest+json .webmanifest
AddType text/calendar .ics

# Cabeçalhos de segurança HTTP e política de cache
<IfModule mod_headers.c>
  Header always set X-Frame-Options "SAMEORIGIN"
  Header always set X-Content-Type-Options "nosniff"
  Header always set Referrer-Policy "strict-origin-when-cross-origin"
  Header always set Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=(), usb=()"
  Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains" env=HTTPS
  Header always set Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://unpkg.com https://www.clarity.ms https://scripts.clarity.ms https://tally.so https://cdn.onesignal.com https://onesignal.com https://www.googletagmanager.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://onesignal.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob: https://*.clarity.ms https://c.bing.com https://onesignal.com https://*.onesignal.com https://www.google-analytics.com; connect-src 'self' https://*.clarity.ms https://tally.so https://onesignal.com https://*.onesignal.com https://www.google-analytics.com https://*.google-analytics.com https://*.analytics.google.com; worker-src 'self' https://cdn.onesignal.com; frame-src https://tally.so https://*.tally.so; frame-ancestors 'self'; base-uri 'self'; object-src 'none'"

  # HTML/PHP/manifest nunca ficam presos no cache -> visitantes sempre recebem a versão nova do ?v=
  <FilesMatch "\\.(php|html?|webmanifest)$">
    Header always set Cache-Control "no-cache, no-store, must-revalidate, max-age=0"
    Header always set Pragma "no-cache"
    Header always set Expires "0"
  </FilesMatch>

  # CSS/JS/imagens/fontes versionados: cache longo em visitas repetidas
  <FilesMatch "\\.(css|js|webp|png|jpg|jpeg|svg|woff2)$">
    Header set Cache-Control "public, max-age=31536000, immutable"
  </FilesMatch>
</IfModule>

<IfModule mod_deflate.c>
  AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css application/javascript application/json application/manifest+json image/svg+xml text/calendar font/woff2
</IfModule>

<IfModule mod_expires.c>
  ExpiresActive On
  ExpiresByType text/html "access plus 0 seconds"
  ExpiresByType application/manifest+json "access plus 0 seconds"
  ExpiresByType image/webp "access plus 1 year"
  ExpiresByType image/png "access plus 1 year"
  ExpiresByType image/jpeg "access plus 1 year"
  ExpiresByType image/svg+xml "access plus 1 year"
  ExpiresByType font/woff2 "access plus 1 year"
  ExpiresByType text/css "access plus 1 year"
  ExpiresByType application/javascript "access plus 1 year"
</IfModule>
"""


def rebuild_js_bundle():
    import subprocess
    parts = []
    for rel in JS_MODULES:
        full = os.path.join(BASE_DIR, rel)
        with open(full, 'r', encoding='utf-8') as fh:
            parts.append(f'// === {rel} ===\n' + fh.read().rstrip() + '\n')
    raw_bundle = '\n'.join(parts)
    bundle_path = os.path.join(BASE_DIR, 'js', 'bundle.min.js')

    minified = None
    for cmd in (
        ['esbuild', '--minify', '--loader=js', '--target=es2020'],
        ['npx', '--yes', 'esbuild', '--minify', '--loader=js', '--target=es2020'],
    ):
        try:
            proc = subprocess.run(
                cmd,
                input=raw_bundle,
                text=True,
                capture_output=True,
                check=True,
                timeout=30,
            )
            if proc.stdout.strip():
                minified = proc.stdout
                break
        except (FileNotFoundError, subprocess.SubprocessError):
            continue

    output = minified if minified is not None else raw_bundle
    with open(bundle_path, 'w', encoding='utf-8') as out:
        out.write(output)
    mode = 'minificado com esbuild' if minified is not None else 'concatenado (fallback sem esbuild)'
    print(f'[sync_site_php] js/bundle.min.js {mode}: {len(output)/1024:.1f} KB (antes: {len(raw_bundle)/1024:.1f} KB).')


def copy_file(src_rel, dst_rel=None):
    dst_rel = dst_rel or src_rel
    src = os.path.join(BASE_DIR, src_rel)
    dst = os.path.join(OUT_DIR, dst_rel)
    if not os.path.isfile(src):
        raise FileNotFoundError(f'Arquivo esperado não encontrado: {src_rel}')
    os.makedirs(os.path.dirname(dst), exist_ok=True)
    shutil.copy2(src, dst)


def collect_referenced_assets():
    scan_files = [
        'index.html',
        'css/bundle.min.css',
        'js/bundle.min.js',
        'js/site-config.js',
        'manifest.webmanifest',
    ]
    assets = set()
    pattern = re.compile(
        r'assets/[A-Za-z0-9_./ -]+?\.(?:webp|png|jpg|jpeg|svg|ics|json|webmanifest|woff2)'
    )
    for rel in scan_files:
        full = os.path.join(BASE_DIR, rel)
        with open(full, 'r', encoding='utf-8') as fh:
            for match in pattern.findall(fh.read()):
                assets.add(match)

    # Sprite sheets carregados dinamicamente por scrolly-jaleco.js
    for sheet_path in glob.glob(
        os.path.join(BASE_DIR, 'assets', 'transformation', 'sheets', '*', '*.webp')
    ):
        assets.add(os.path.relpath(sheet_path, BASE_DIR))

    # Thumbs Open Graph individuais por curso (assets/img/og/curso-*.jpg)
    for og_path in glob.glob(
        os.path.join(BASE_DIR, 'assets', 'img', 'og', '*.jpg')
    ):
        assets.add(os.path.relpath(og_path, BASE_DIR))

    return sorted(assets)


GITHUB_PAGES_BASE = 'https://leomaiap.github.io/uff-medicina-2027/'
OFFICIAL_PROD_URL = 'https://www.medicina.uff.br/editalUnificado/'

PROD_ROBOTS_TXT = f"""# Faculdade de Medicina da UFF — Edital Unificado 2027
User-agent: *
Allow: /

Sitemap: {OFFICIAL_PROD_URL}sitemap.xml
"""

def build_prod_sitemap_xml(courses_map):
    from datetime import date
    from xml.sax.saxutils import escape

    lastmod = date.today().isoformat()
    lines = [
        '<?xml version="1.0" encoding="UTF-8"?>',
        '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"',
        '        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">',
        '  <url>',
        f'    <loc>{escape(OFFICIAL_PROD_URL)}</loc>',
        f'    <lastmod>{lastmod}</lastmod>',
        '    <changefreq>weekly</changefreq>',
        '    <priority>1.0</priority>',
        '    <image:image>',
        f'      <image:loc>{escape(OFFICIAL_PROD_URL + "assets/img/og-preview-uff-2027.jpg")}</image:loc>',
        '      <image:title>Medicina UFF — Edital Unificado 2027 (Pós-Graduação Gratuita)</image:title>',
        '    </image:image>',
        '  </url>',
    ]
    for slug, meta in courses_map.items():
        course_url = f'{OFFICIAL_PROD_URL}?curso={slug}'
        img_url = f'{OFFICIAL_PROD_URL}assets/img/og/curso-{slug}.jpg'
        img_title = escape(meta.get('ogTitle') or meta.get('title') or slug)
        lines.extend([
            '  <url>',
            f'    <loc>{escape(course_url)}</loc>',
            f'    <lastmod>{lastmod}</lastmod>',
            '    <changefreq>weekly</changefreq>',
            '    <priority>0.85</priority>',
            '    <image:image>',
            f'      <image:loc>{escape(img_url)}</image:loc>',
            f'      <image:title>{img_title}</image:title>',
            '    </image:image>',
            '  </url>',
        ])
    lines.append('</urlset>')
    return '\n'.join(lines) + '\n'

def extract_course_og_map():
    import json
    import subprocess
    js_path = os.path.join(BASE_DIR, 'js', 'specialties-data.js')
    node_script = (
        "const fs = require('fs');"
        "const code = fs.readFileSync(process.argv[1], 'utf8') + '\\nmodule.exports = specialties;';"
        "const mod = { exports: [] };"
        "new Function('module', 'exports', code)(mod, mod.exports);"
        "const out = {};"
        "for (const s of mod.exports) {"
        "  if (!s || !s.id || !s.title) continue;"
        "  const sealLabel = s.seal && s.seal.label ? s.seal.label : '';"
        "  const bits = [s.vagasShort || s.vagas || '', s.duration || '', sealLabel].filter(Boolean);"
        "  out[s.id] = {"
        "    title: `${s.title} — Medicina UFF | Edital Unificado 2027 (Gratuita)`,"
        "    ogTitle: `${s.title} — Medicina UFF 2027 | Pós-Graduação Gratuita`,"
        "    desc: `Especialização gratuita na Faculdade de Medicina da UFF (Turmas 2027). ${bits.join(' · ')}. Inscrições pelo PASUFF.`"
        "  };"
        "}"
        "process.stdout.write(JSON.stringify(out));"
    )
    raw = subprocess.check_output(['node', '-e', node_script, js_path], text=True)
    return json.loads(raw)


def php_single_quoted(value):
    return "'" + value.replace("\\", "\\\\").replace("'", "\\'") + "'"


def build_php_header(courses_map, css_hash, cfg_hash, js_hash, manifest_hash):
    lines = ["$uffCourses = ["]
    for slug, meta in courses_map.items():
        og_rel = f"assets/img/og/curso-{slug}.jpg"
        lines.append(
            f"    {php_single_quoted(slug)} => [\n"
            f"        'title' => {php_single_quoted(meta['title'])},\n"
            f"        'ogTitle' => {php_single_quoted(meta['ogTitle'])},\n"
            f"        'desc' => {php_single_quoted(meta['desc'])},\n"
            f"        'image' => {php_single_quoted(og_rel)},\n"
            f"    ],"
        )
    lines.append("];")
    courses_php = "\n".join(lines)

    return f"""<?php
// Compactação gzip via PHP caso o Apache não esteja aplicando mod_deflate (economia ~75% no HTML)
if (PHP_SAPI !== 'cli'
    && extension_loaded('zlib')
    && !ini_get('zlib.output_compression')
    && !in_array('ob_gzhandler', ob_list_handlers(), true)
    && isset($_SERVER['HTTP_ACCEPT_ENCODING'])
    && strpos((string)$_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip') !== false) {{
    @ob_start('ob_gzhandler');
}}

$uffRawProto = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']))
    ? strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]))
    : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');
$uffProto = ($uffRawProto === 'https' || $uffRawProto === 'http') ? $uffRawProto : 'https';

// Evita Host Header Injection: prioriza SERVER_NAME configurado no servidor e valida formato estrito
$uffCandidateHost = trim((string)($_SERVER['SERVER_NAME'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost'));
if (!preg_match('/^[a-z0-9.-]+(?::[0-9]{{1,5}})?$/i', $uffCandidateHost)) {{
    $uffCandidateHost = 'localhost';
}}
$uffServerPort = (int)($_SERVER['SERVER_PORT'] ?? 0);
if (strpos($uffCandidateHost, ':') === false && $uffServerPort > 0
    && !(($uffProto === 'http' && $uffServerPort === 80) || ($uffProto === 'https' && $uffServerPort === 443))) {{
    $uffCandidateHost .= ':' . $uffServerPort;
}}

$uffDir = rtrim(str_replace('\\\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$uffDir = preg_replace('/[^a-zA-Z0-9_\\/.\\-]/', '', $uffDir);
$uffBaseUrl = $uffProto . '://' . $uffCandidateHost . ($uffDir ? $uffDir . '/' : '/');
$uffBaseUrlEsc = htmlspecialchars($uffBaseUrl, ENT_QUOTES, 'UTF-8');

// Cache-busting dinâmico (hash + data de modificação do arquivo no servidor via filemtime)
$uffAssetVer = static function (string $relPath, string $fallbackHash = ''): string {{
    $mtime = @filemtime(__DIR__ . '/' . ltrim($relPath, '/'));
    if ($mtime !== false) {{
        return ($fallbackHash !== '' ? $fallbackHash . '-' : '') . (string)$mtime;
    }}
    return $fallbackHash !== '' ? $fallbackHash : '1';
}};
$uffCssVer = htmlspecialchars($uffAssetVer('css/bundle.min.css', {php_single_quoted(css_hash)}), ENT_QUOTES, 'UTF-8');
$uffCfgVer = htmlspecialchars($uffAssetVer('js/site-config.js', {php_single_quoted(cfg_hash)}), ENT_QUOTES, 'UTF-8');
$uffJsVer = htmlspecialchars($uffAssetVer('js/bundle.min.js', {php_single_quoted(js_hash)}), ENT_QUOTES, 'UTF-8');
$uffManifestVer = htmlspecialchars($uffAssetVer('manifest.webmanifest', {php_single_quoted(manifest_hash)}), ENT_QUOTES, 'UTF-8');

// Preview dinâmico (WhatsApp / Telegram / Open Graph) quando compartilhado com ?curso=<slug>
{courses_php}
$uffReqCurso = strtolower(trim((string)($_GET['curso'] ?? $_GET['especialidade'] ?? '')));
$uffReqCurso = preg_replace('/[^a-z0-9\\-]/', '', $uffReqCurso);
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

if (!headers_sent()) {{
    // Garante que todos os visitantes sempre carreguem o HTML atualizado (com novos ?v= de CSS/JS)
    header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('Link: <' . $uffCanonicalUrl . '>; rel="canonical"');
}}

$uffPageTitleEsc = htmlspecialchars($uffPageTitle, ENT_QUOTES, 'UTF-8');
$uffMetaDescEsc = htmlspecialchars($uffMetaDesc, ENT_QUOTES, 'UTF-8');
$uffOgTitleEsc = htmlspecialchars($uffOgTitle, ENT_QUOTES, 'UTF-8');
$uffOgDescEsc = htmlspecialchars($uffOgDesc, ENT_QUOTES, 'UTF-8');
$uffOgUrlEsc = htmlspecialchars($uffOgUrl, ENT_QUOTES, 'UTF-8');
$uffCanonicalUrlEsc = htmlspecialchars($uffCanonicalUrl, ENT_QUOTES, 'UTF-8');
$uffOgImageEsc = htmlspecialchars($uffOgImage, ENT_QUOTES, 'UTF-8');
$uffOgImageAltEsc = htmlspecialchars($uffOgImageAlt, ENT_QUOTES, 'UTF-8');
?>
"""


def file_short_hash(rel_path):
    import hashlib
    full = os.path.join(BASE_DIR, rel_path)
    h = hashlib.sha256()
    with open(full, 'rb') as fh:
        while True:
            chunk = fh.read(65536)
            if not chunk:
                break
            h.update(chunk)
    return h.hexdigest()[:8]


def write_php_index():
    src = os.path.join(BASE_DIR, 'index.html')
    dst = os.path.join(OUT_DIR, 'index.php')
    with open(src, 'r', encoding='utf-8') as fh:
        html_content = fh.read()
    # Na versão oficial PHP, habilita indexação plena no Google (substitui o noindex do preview GitHub Pages)
    html_content = html_content.replace(
        '<meta name="robots" content="noindex, nofollow">',
        '<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">',
        1,
    )
    # Metadados dinâmicos por curso (?curso=<slug>) para preview rico no WhatsApp/Telegram
    html_content = re.sub(
        r'<title>.*?</title>',
        '<title><?= $uffPageTitleEsc ?></title>',
        html_content,
        count=1,
    )
    html_content = re.sub(
        r'<meta name="description" content="[^"]*">',
        '<meta name="description" content="<?= $uffMetaDescEsc ?>">',
        html_content,
        count=1,
    )
    html_content = re.sub(
        r'<link rel="canonical" href="[^"]*"\s*/?>',
        '<link rel="canonical" href="<?= $uffCanonicalUrlEsc ?>" />',
        html_content,
        count=1,
    )
    html_content = re.sub(
        r'<meta property="og:url" content="[^"]*"\s*/?>',
        '<meta property="og:url" content="<?= $uffOgUrlEsc ?>" />',
        html_content,
        count=1,
    )
    html_content = re.sub(
        r'<meta property="og:title" content="[^"]*"\s*/?>',
        '<meta property="og:title" content="<?= $uffOgTitleEsc ?>" />',
        html_content,
        count=1,
    )
    html_content = re.sub(
        r'<meta property="og:description" content="[^"]*"\s*/?>',
        '<meta property="og:description" content="<?= $uffOgDescEsc ?>" />',
        html_content,
        count=1,
    )
    html_content = re.sub(
        r'<meta property="og:image" content="[^"]*"\s*/?>',
        '<meta property="og:image" content="<?= $uffOgImageEsc ?>" />',
        html_content,
        count=1,
    )
    html_content = re.sub(
        r'<meta property="og:image:secure_url" content="[^"]*"\s*/?>',
        '<meta property="og:image:secure_url" content="<?= $uffOgImageEsc ?>" />',
        html_content,
        count=1,
    )
    html_content = re.sub(
        r'<meta property="og:image:alt" content="[^"]*"\s*/?>',
        '<meta property="og:image:alt" content="<?= $uffOgImageAltEsc ?>" />',
        html_content,
        count=1,
    )
    html_content = re.sub(
        r'<meta itemprop="image" content="[^"]*"\s*/?>',
        '<meta itemprop="image" content="<?= $uffOgImageEsc ?>" />',
        html_content,
        count=1,
    )
    html_content = re.sub(
        r'<meta name="twitter:title" content="[^"]*"\s*/?>',
        '<meta name="twitter:title" content="<?= $uffOgTitleEsc ?>" />',
        html_content,
        count=1,
    )
    html_content = re.sub(
        r'<meta name="twitter:description" content="[^"]*"\s*/?>',
        '<meta name="twitter:description" content="<?= $uffOgDescEsc ?>" />',
        html_content,
        count=1,
    )
    html_content = re.sub(
        r'<meta name="twitter:image" content="[^"]*"\s*/?>',
        '<meta name="twitter:image" content="<?= $uffOgImageEsc ?>" />',
        html_content,
        count=1,
    )
    html_content = re.sub(
        r'<meta name="twitter:image:alt" content="[^"]*"\s*/?>',
        '<meta name="twitter:image:alt" content="<?= $uffOgImageAltEsc ?>" />',
        html_content,
        count=1,
    )
    # Cache-busting dinâmico (hash + filemtime no servidor PHP) para forçar reload em todos os visitantes a cada upload
    css_v = file_short_hash('css/bundle.min.css')
    cfg_v = file_short_hash('js/site-config.js')
    js_v = file_short_hash('js/bundle.min.js')
    manifest_v = file_short_hash('manifest.webmanifest')
    html_content = html_content.replace('href="css/bundle.min.css"', 'href="css/bundle.min.css?v=<?= $uffCssVer ?>"')
    html_content = html_content.replace('src="js/site-config.js"', 'src="js/site-config.js?v=<?= $uffCfgVer ?>"', 1)
    html_content = html_content.replace('src="js/bundle.min.js"', 'src="js/bundle.min.js?v=<?= $uffJsVer ?>"', 1)
    html_content = html_content.replace('href="manifest.webmanifest"', 'href="manifest.webmanifest?v=<?= $uffManifestVer ?>"', 1)

    courses_map = extract_course_og_map()
    php_header = build_php_header(courses_map, css_v, cfg_v, js_v, manifest_v)
    php_content = php_header + html_content.replace(
        GITHUB_PAGES_BASE, '<?= $uffBaseUrlEsc ?>'
    )
    with open(dst, 'w', encoding='utf-8') as out:
        out.write(php_content)


def main():
    rebuild_js_bundle()

    if os.path.exists(OUT_DIR):
        shutil.rmtree(OUT_DIR)
    os.makedirs(OUT_DIR, exist_ok=True)

    # 1. Entrada PHP com detecção automática da URL absoluta para preview do WhatsApp/OG e indexação oficial
    write_php_index()

    # 2. Arquivos de raiz (PWA manifest, favicon.ico, OneSignal SWs, Apache .htaccess, robots.txt, sitemap.xml e llms.txt)
    copy_file('manifest.webmanifest')
    copy_file('favicon.ico')
    copy_file('OneSignalSDKWorker.js')
    copy_file('OneSignalSDKUpdaterWorker.js')
    copy_file('llms.txt')
    with open(os.path.join(OUT_DIR, '.htaccess'), 'w', encoding='utf-8') as fh:
        fh.write(HTACCESS_CONTENT)
    with open(os.path.join(OUT_DIR, 'robots.txt'), 'w', encoding='utf-8') as fh:
        fh.write(PROD_ROBOTS_TXT)
    with open(os.path.join(OUT_DIR, 'sitemap.xml'), 'w', encoding='utf-8') as fh:
        fh.write(build_prod_sitemap_xml(extract_course_og_map()))

    # 3. API interna de métricas de compartilhamento + proteção da pasta data/
    copy_file('php/share-count.php', 'api/share-count.php')
    data_dir = os.path.join(OUT_DIR, 'data')
    os.makedirs(data_dir, exist_ok=True)
    with open(os.path.join(data_dir, '.htaccess'), 'w', encoding='utf-8') as fh:
        fh.write(
            "<IfModule mod_authz_core.c>\n"
            "  Require all denied\n"
            "</IfModule>\n"
            "<IfModule !mod_authz_core.c>\n"
            "  Order allow,deny\n"
            "  Deny from all\n"
            "</IfModule>\n"
        )

    # 4. CSS e JS de produção
    copy_file('css/bundle.min.css')
    copy_file('js/site-config.js')
    copy_file('js/bundle.min.js')

    # 5. Todos os assets efetivamente referenciados + sprite sheets
    assets = collect_referenced_assets()
    for asset_rel in assets:
        copy_file(asset_rel)

    # Resumo
    total_files = 0
    total_bytes = 0
    for root, _, files in os.walk(OUT_DIR):
        for fn in files:
            total_files += 1
            total_bytes += os.path.getsize(os.path.join(root, fn))

    print(
        f'[sync_site_php] Pasta site-php/ sincronizada: '
        f'{total_files} arquivos ({total_bytes / (1024 * 1024):.2f} MB).'
    )


if __name__ == '__main__':
    main()
