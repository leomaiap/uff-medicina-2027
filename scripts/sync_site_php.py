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
    'js/kinetic-typography.js',
    'js/ui-interactions.js',
    'js/waitlist.js',
    'js/aurora-bg.js',
]

HTACCESS_CONTENT = """# UFF Medicina 2027 — Configuração para servidor PHP / Apache
DirectoryIndex index.php index.html
Options -Indexes

AddType image/webp .webp
AddType application/manifest+json .webmanifest
AddType text/calendar .ics

<IfModule mod_deflate.c>
  AddOutputFilterByType DEFLATE text/html text/css application/javascript application/manifest+json image/svg+xml text/calendar
</IfModule>

<IfModule mod_expires.c>
  ExpiresActive On
  ExpiresByType image/webp "access plus 1 month"
  ExpiresByType image/png "access plus 1 month"
  ExpiresByType image/jpeg "access plus 1 month"
  ExpiresByType image/svg+xml "access plus 1 month"
  ExpiresByType text/css "access plus 7 days"
  ExpiresByType application/javascript "access plus 7 days"
</IfModule>
"""


def rebuild_js_bundle():
    parts = []
    for rel in JS_MODULES:
        full = os.path.join(BASE_DIR, rel)
        with open(full, 'r', encoding='utf-8') as fh:
            parts.append(f'// === {rel} ===\n' + fh.read().rstrip() + '\n')
    bundle_path = os.path.join(BASE_DIR, 'js', 'bundle.min.js')
    with open(bundle_path, 'w', encoding='utf-8') as out:
        out.write('\n'.join(parts))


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
        r'assets/[A-Za-z0-9_./ -]+?\.(?:webp|png|jpg|jpeg|svg|ics|json|webmanifest)'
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

    return sorted(assets)


GITHUB_PAGES_BASE = 'https://leomaiap.github.io/uff-medicina-2027/'

PHP_BASE_URL_HEADER = """<?php
$uffProto = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']))
    ? explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]
    : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');
$uffHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$uffDir = rtrim(str_replace('\\\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$uffBaseUrl = trim($uffProto) . '://' . $uffHost . ($uffDir ? $uffDir . '/' : '/');
$uffBaseUrlEsc = htmlspecialchars($uffBaseUrl, ENT_QUOTES, 'UTF-8');
?>
"""


def write_php_index():
    src = os.path.join(BASE_DIR, 'index.html')
    dst = os.path.join(OUT_DIR, 'index.php')
    with open(src, 'r', encoding='utf-8') as fh:
        html_content = fh.read()
    php_content = PHP_BASE_URL_HEADER + html_content.replace(
        GITHUB_PAGES_BASE, '<?= $uffBaseUrlEsc ?>'
    )
    with open(dst, 'w', encoding='utf-8') as out:
        out.write(php_content)


def main():
    rebuild_js_bundle()

    if os.path.exists(OUT_DIR):
        shutil.rmtree(OUT_DIR)
    os.makedirs(OUT_DIR, exist_ok=True)

    # 1. Entrada PHP com detecção automática da URL absoluta para preview do WhatsApp/OG
    write_php_index()

    # 2. Arquivos de raiz (PWA + Web Push OneSignal + Apache .htaccess)
    copy_file('manifest.webmanifest')
    copy_file('OneSignalSDKWorker.js')
    with open(os.path.join(OUT_DIR, '.htaccess'), 'w', encoding='utf-8') as fh:
        fh.write(HTACCESS_CONTENT)

    # 3. CSS e JS de produção
    copy_file('css/bundle.min.css')
    copy_file('js/site-config.js')
    copy_file('js/bundle.min.js')

    # 4. Todos os assets efetivamente referenciados + sprite sheets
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
