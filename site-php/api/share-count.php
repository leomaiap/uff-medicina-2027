<?php
/**
 * API interna de métricas (Visitas + Compartilhamentos) — Edital Unificado Medicina UFF 2027
 *
 * - POST { "type": "visit", ... }  -> registra 1 visualização (+ visitante único diário, dispositivo e origem)
 * - POST { "type": "share", ... }  -> registra 1 compartilhamento (canal, local e especialidade)
 * - GET ?key=SUA_CHAVE             -> retorna JSON com as métricas internas
 * - GET ?key=SUA_CHAVE&view=1      -> exibe painel visual interno completo
 *
 * Segurança & LGPD:
 * - Nenhum dado pessoal ou IP bruto é armazenado (apenas hash diário com sal para deduplicação e anti-spam).
 * - Filtra bots/crawlers conhecidos na contagem de visitas.
 * - A pasta ../data/ é bloqueada pelo .htaccess contra acesso público direto.
 */

declare(strict_types=1);

// Altere esta chave se quiser trocar a senha do painel interno de métricas:
const UFF_SHARE_ADMIN_KEY = 'facmed-uff-2027-metricas';

// Limites anti-spam (janela curta por IP com hash diário)
const UFF_SHARE_COOLDOWN_SECONDS = 3;
const UFF_SHARE_HOURLY_MAX = 30;
const UFF_VISIT_COOLDOWN_SECONDS = 2;
const UFF_VISIT_HOURLY_MAX = 120;

header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function uff_resolve_storage_dir(): string {
    $preferred = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data';
    if (!is_dir($preferred)) {
        @mkdir($preferred, 0750, true);
    }
    if (is_dir($preferred) && is_writable($preferred)) {
        return $preferred;
    }
    $fallback = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'uff-med-2027-share';
    if (!is_dir($fallback)) {
        @mkdir($fallback, 0700, true);
    }
    return $fallback;
}

function uff_default_stats(): array {
    return [
        // Compartilhamentos (mantém chaves de topo para retrocompatibilidade)
        'total' => 0,
        'byMethod' => [],
        'bySource' => [],
        'bySpecialty' => [],
        'byDay' => [],
        // Visitas
        'visits' => [
            'total' => 0,
            'unique' => 0,
            'byDevice' => [],
            'byReferrer' => [],
            'byDay' => [],
        ],
        'updatedAt' => null,
    ];
}

function uff_normalize_stats(?array $decoded): array {
    $base = uff_default_stats();
    if (!is_array($decoded)) {
        return $base;
    }
    $merged = array_merge($base, $decoded);
    $visits = is_array($merged['visits'] ?? null) ? $merged['visits'] : [];
    $merged['visits'] = array_merge($base['visits'], $visits);
    return $merged;
}

function uff_read_stats(string $file): array {
    if (!is_file($file)) {
        return uff_default_stats();
    }
    $raw = @file_get_contents($file);
    if ($raw === false || trim($raw) === '') {
        return uff_default_stats();
    }
    $decoded = json_decode($raw, true);
    return uff_normalize_stats(is_array($decoded) ? $decoded : null);
}

function uff_is_same_origin(): bool {
    $serverHost = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '')));
    $serverHost = preg_replace('/:\d+$/', '', $serverHost);
    if ($serverHost === '') {
        return true;
    }
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    $referer = (string)($_SERVER['HTTP_REFERER'] ?? '');
    $candidate = $origin !== '' ? $origin : $referer;
    if ($candidate === '') {
        return false;
    }
    $parsedHost = strtolower((string)(parse_url($candidate, PHP_URL_HOST) ?? ''));
    return $parsedHost === $serverHost;
}

function uff_is_bot_ua(string $ua): bool {
    if (trim($ua) === '') {
        return true;
    }
    return (bool)preg_match(
        '/(bot|crawler|spider|slurp|bingpreview|facebookexternalhit|whatsapp|telegrambot|twitterbot|linkedinbot|discordbot|curl|wget|python-requests|go-http-client|uptime|pingdom|lighthouse|pagespeed|gtmetrix|ahrefs|semrush|mj12bot|yandex|baidu|duckduckbot|applebot|petalbot)/i',
        $ua
    );
}

function uff_classify_referrer(string $rawRef, string $serverHost, string $utmSource = ''): string {
    $utm = strtolower(trim($utmSource));
    if ($utm !== '') {
        if (in_array($utm, ['linksfacmed', 'links-facmed', 'links_facmed', 'bio', 'linktree'], true)) {
            return 'Links FacMed (Bio)';
        }
        if (in_array($utm, ['instagram', 'ig'], true)) {
            return 'Instagram';
        }
        if (in_array($utm, ['whatsapp', 'wpp', 'zap'], true)) {
            return 'WhatsApp';
        }
        if (in_array($utm, ['facebook', 'fb'], true)) {
            return 'Facebook';
        }
        if ($utm === 'linkedin') {
            return 'LinkedIn';
        }
        if (in_array($utm, ['telegram', 'tg'], true)) {
            return 'Telegram';
        }
        if (in_array($utm, ['email', 'e-mail', 'newsletter'], true)) {
            return 'E-mail';
        }
        if (in_array($utm, ['uff', 'portal-uff', 'portal_uff', 'site-uff'], true)) {
            return 'Portal UFF';
        }
        if (in_array($utm, ['youtube', 'yt'], true)) {
            return 'YouTube';
        }
    }

    $rawRef = trim($rawRef);
    if ($rawRef === '') {
        return 'Direto';
    }
    $host = strtolower((string)(parse_url($rawRef, PHP_URL_HOST) ?? ''));
    if ($host === '' || ($serverHost !== '' && $host === $serverHost)) {
        return 'Direto';
    }
    if (strpos($host, 'linksfacmed.vercel.app') !== false) {
        return 'Links FacMed (Bio)';
    }
    if (strpos($host, 'instagram.com') !== false) {
        return 'Instagram';
    }
    if (strpos($host, 'whatsapp.com') !== false || strpos($host, 'wa.me') !== false) {
        return 'WhatsApp';
    }
    if (strpos($host, 'google.') !== false) {
        return 'Google';
    }
    if (strpos($host, 'uff.br') !== false) {
        return 'Portal UFF';
    }
    if (strpos($host, 'facebook.com') !== false || strpos($host, 'fb.com') !== false) {
        return 'Facebook';
    }
    if (strpos($host, 'linkedin.com') !== false || strpos($host, 'lnkd.in') !== false) {
        return 'LinkedIn';
    }
    if (strpos($host, 't.me') !== false || strpos($host, 'telegram.') !== false) {
        return 'Telegram';
    }
    if (strpos($host, 'youtube.com') !== false || strpos($host, 'youtu.be') !== false) {
        return 'YouTube';
    }
    if (strpos($host, 'bing.com') !== false || strpos($host, 'yahoo.') !== false || strpos($host, 'duckduckgo.') !== false) {
        return 'Buscadores';
    }
    return 'Outros';
}

function uff_daily_visitor_hash(string $dayKey, string $scope): string {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    return hash('sha256', $dayKey . '|' . $scope . '|uff-med-2027|' . $ip . '|' . substr($ua, 0, 120));
}

function uff_check_rate_limit(string $storageDir, string $scope, int $cooldownSeconds, int $hourlyMax): bool {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $daySalt = gmdate('Y-m-d') . '|uff-med-2027-rl|' . $scope;
    $key = hash('sha256', $daySalt . '|' . $ip);

    $rlFile = $storageDir . DIRECTORY_SEPARATOR . '.rate-limit.json';
    $fp = @fopen($rlFile, 'c+');
    if (!$fp) {
        return true;
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return true;
    }

    $raw = stream_get_contents($fp);
    $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
    if (!is_array($data)) {
        $data = [];
    }

    $now = time();
    foreach ($data as $k => $entry) {
        if (!is_array($entry) || ($now - (int)($entry['last'] ?? 0)) > 3600) {
            unset($data[$k]);
        }
    }

    $entry = $data[$key] ?? ['last' => 0, 'count' => 0, 'window' => $now];
    if (($now - (int)$entry['window']) > 3600) {
        $entry = ['last' => 0, 'count' => 0, 'window' => $now];
    }

    $allowed = true;
    if (($now - (int)$entry['last']) < $cooldownSeconds) {
        $allowed = false;
    } elseif ((int)$entry['count'] >= $hourlyMax) {
        $allowed = false;
    } else {
        $entry['last'] = $now;
        $entry['count'] = (int)$entry['count'] + 1;
        $data[$key] = $entry;
    }

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data, JSON_UNESCAPED_UNICODE));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    return $allowed;
}

/**
 * Retorna true se este visitante (hash diário sem PII) ainda não foi contado hoje.
 */
function uff_mark_daily_unique(string $storageDir, string $dayKey): bool {
    $visitorHash = uff_daily_visitor_hash($dayKey, 'visit');
    $uniqFile = $storageDir . DIRECTORY_SEPARATOR . '.unique-visitors.json';
    $fp = @fopen($uniqFile, 'c+');
    if (!$fp) {
        return true;
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return true;
    }

    $raw = stream_get_contents($fp);
    $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
    if (!is_array($data) || ($data['day'] ?? '') !== $dayKey) {
        $data = ['day' => $dayKey, 'hashes' => []];
    }
    if (!is_array($data['hashes'] ?? null)) {
        $data['hashes'] = [];
    }

    $isNew = !isset($data['hashes'][$visitorHash]);
    if ($isNew) {
        $data['hashes'][$visitorHash] = 1;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($data));
        fflush($fp);
    }

    flock($fp, LOCK_UN);
    fclose($fp);
    return $isNew;
}

$storageDir = uff_resolve_storage_dir();
$statsFile = $storageDir . DIRECTORY_SEPARATOR . 'share-stats.json';
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

// -----------------------------------------------------------------------------
// 1. REGISTRO INTERNO (POST) — VISITAS E COMPARTILHAMENTOS
// -----------------------------------------------------------------------------
if ($method === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    if (!uff_is_same_origin()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'forbidden']);
        exit;
    }

    $rawBody = file_get_contents('php://input', false, null, 0, 2048);
    $payload = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : [];
    if (!is_array($payload)) {
        $payload = [];
    }

    $eventType = strtolower(trim((string)($payload['type'] ?? 'share')));
    if ($eventType !== 'visit' && $eventType !== 'share') {
        $eventType = 'share';
    }

    $tz = new DateTimeZone('America/Sao_Paulo');
    $nowDt = new DateTimeImmutable('now', $tz);
    $dayKey = $nowDt->format('Y-m-d');

    if ($eventType === 'visit') {
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        if (uff_is_bot_ua($ua)) {
            http_response_code(200);
            echo json_encode(['ok' => true, 'ignored' => 'bot']);
            exit;
        }
        if (!uff_check_rate_limit($storageDir, 'visit', UFF_VISIT_COOLDOWN_SECONDS, UFF_VISIT_HOURLY_MAX)) {
            http_response_code(200);
            echo json_encode(['ok' => true, 'throttled' => true]);
            exit;
        }

        $device = strtolower(trim((string)($payload['device'] ?? 'desktop')));
        if ($device !== 'mobile' && $device !== 'desktop') {
            $device = preg_match('/Android|iPhone|iPad|iPod|Mobile/i', $ua) ? 'mobile' : 'desktop';
        }

        $serverHost = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '')));
        $serverHost = preg_replace('/:\d+$/', '', $serverHost);
        $referrerLabel = uff_classify_referrer(
            (string)($payload['referrer'] ?? ''),
            $serverHost,
            (string)($payload['utmSource'] ?? '')
        );
        $isUniqueToday = uff_mark_daily_unique($storageDir, $dayKey);

        $fp = @fopen($statsFile, 'c+');
        if (!$fp) {
            http_response_code(500);
            echo json_encode(['ok' => false]);
            exit;
        }
        if (flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            $decoded = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : null;
            $stats = uff_normalize_stats(is_array($decoded) ? $decoded : null);

            $stats['visits']['total'] = (int)$stats['visits']['total'] + 1;
            if ($isUniqueToday) {
                $stats['visits']['unique'] = (int)$stats['visits']['unique'] + 1;
            }
            $stats['visits']['byDevice'][$device] = (int)($stats['visits']['byDevice'][$device] ?? 0) + 1;
            $stats['visits']['byReferrer'][$referrerLabel] = (int)($stats['visits']['byReferrer'][$referrerLabel] ?? 0) + 1;

            $dayEntry = is_array($stats['visits']['byDay'][$dayKey] ?? null)
                ? $stats['visits']['byDay'][$dayKey]
                : ['views' => 0, 'unique' => 0];
            $dayEntry['views'] = (int)($dayEntry['views'] ?? 0) + 1;
            if ($isUniqueToday) {
                $dayEntry['unique'] = (int)($dayEntry['unique'] ?? 0) + 1;
            }
            $stats['visits']['byDay'][$dayKey] = $dayEntry;
            $stats['updatedAt'] = $nowDt->format(DATE_ATOM);

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);

        http_response_code(200);
        echo json_encode(['ok' => true]);
        exit;
    }

    // --- EVENTO DE COMPARTILHAMENTO ---
    if (!uff_check_rate_limit($storageDir, 'share', UFF_SHARE_COOLDOWN_SECONDS, UFF_SHARE_HOURLY_MAX)) {
        http_response_code(200);
        echo json_encode(['ok' => true, 'throttled' => true]);
        exit;
    }

    $allowedMethods = ['native', 'whatsapp', 'telegram', 'email', 'copy'];
    $allowedSources = ['floating', 'cta', 'modal', 'vagas'];

    $shareMethod = strtolower(trim((string)($payload['method'] ?? 'copy')));
    if (!in_array($shareMethod, $allowedMethods, true)) {
        $shareMethod = 'copy';
    }

    $shareSource = strtolower(trim((string)($payload['source'] ?? 'cta')));
    if (!in_array($shareSource, $allowedSources, true)) {
        $shareSource = 'cta';
    }

    $specialty = trim((string)($payload['specialty'] ?? ''));
    $specialty = preg_replace('/[^\p{L}\p{N}\s\-\/\.]/u', '', $specialty);
    if (function_exists('mb_substr')) {
        $specialty = mb_substr($specialty, 0, 64, 'UTF-8');
    } else {
        $specialty = substr($specialty, 0, 64);
    }

    $fp = @fopen($statsFile, 'c+');
    if (!$fp) {
        http_response_code(500);
        echo json_encode(['ok' => false]);
        exit;
    }

    if (flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        $decoded = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : null;
        $stats = uff_normalize_stats(is_array($decoded) ? $decoded : null);

        $stats['total'] = (int)$stats['total'] + 1;
        $stats['byMethod'][$shareMethod] = (int)($stats['byMethod'][$shareMethod] ?? 0) + 1;
        $stats['bySource'][$shareSource] = (int)($stats['bySource'][$shareSource] ?? 0) + 1;
        if ($specialty !== '') {
            $stats['bySpecialty'][$specialty] = (int)($stats['bySpecialty'][$specialty] ?? 0) + 1;
        }
        $stats['byDay'][$dayKey] = (int)($stats['byDay'][$dayKey] ?? 0) + 1;
        $stats['updatedAt'] = $nowDt->format(DATE_ATOM);

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);

    http_response_code(200);
    echo json_encode(['ok' => true]);
    exit;
}

// -----------------------------------------------------------------------------
// 2. CONSULTA INTERNA PROTEGIDA POR CHAVE (GET)
// -----------------------------------------------------------------------------
if ($method === 'GET') {
    $providedKey = (string)($_GET['key'] ?? '');
    if ($providedKey === '' || !hash_equals(UFF_SHARE_ADMIN_KEY, $providedKey)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Acesso restrito. Informe ?key=... válida.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stats = uff_read_stats($statsFile);

    if (isset($_GET['view']) && $_GET['view'] === '1') {
        header('Content-Type: text/html; charset=utf-8');
        $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

        $methodLabels = [
            'native' => 'Menu nativo do celular (WhatsApp/outros)',
            'whatsapp' => 'WhatsApp (desktop/web)',
            'copy' => 'Copiar link',
            'telegram' => 'Telegram',
            'email' => 'E-mail',
        ];
        $sourceLabels = [
            'floating' => 'Botão flutuante (a partir do Cronograma)',
            'cta' => 'Chamada final (rodapé)',
            'modal' => 'Janela de especialidade',
            'vagas' => 'Seção de Indicadores (104+ vagas)',
        ];
        $deviceLabels = [
            'mobile' => 'Celular / Tablet',
            'desktop' => 'Computador',
        ];

        $visits = $stats['visits'];
        $totalViews = (int)($visits['total'] ?? 0);
        $totalUnique = (int)($visits['unique'] ?? 0);
        $totalShares = (int)($stats['total'] ?? 0);
        $shareRate = $totalUnique > 0 ? number_format(($totalShares / $totalUnique) * 100, 1, ',', '.') . '%' : '0,0%';

        $byDevice = is_array($visits['byDevice'] ?? null) ? $visits['byDevice'] : [];
        arsort($byDevice);
        $byReferrer = is_array($visits['byReferrer'] ?? null) ? $visits['byReferrer'] : [];
        arsort($byReferrer);
        $byMethod = is_array($stats['byMethod'] ?? null) ? $stats['byMethod'] : [];
        arsort($byMethod);
        $bySource = is_array($stats['bySource'] ?? null) ? $stats['bySource'] : [];
        arsort($bySource);
        $bySpec = is_array($stats['bySpecialty'] ?? null) ? $stats['bySpecialty'] : [];
        arsort($bySpec);

        $visitDays = is_array($visits['byDay'] ?? null) ? $visits['byDay'] : [];
        $shareDays = is_array($stats['byDay'] ?? null) ? $stats['byDay'] : [];
        $allDays = array_unique(array_merge(array_keys($visitDays), array_keys($shareDays)));
        rsort($allDays);

        $updatedLabel = $stats['updatedAt'] ? $esc((string)$stats['updatedAt']) : 'Nenhum dado registrado ainda';

        echo "<!DOCTYPE html><html lang=\"pt-BR\"><head><meta charset=\"UTF-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1\">";
        echo "<title>Métricas Internas — Edital Unificado Medicina UFF 2027</title>";
        echo "<style>body{margin:0;padding:2rem 1.25rem;background:#021610;color:#e2e8f0;font-family:system-ui,-apple-system,sans-serif;line-height:1.5}";
        echo ".wrap{max-width:960px;margin:0 auto}.card{background:rgba(4,43,31,.72);border:1px solid rgba(52,211,153,.22);border-radius:16px;padding:1.25rem 1.45rem;margin-bottom:1.15rem}";
        echo "h1{margin:0 0 .25rem;font-size:1.35rem;color:#fff}h2{margin:0 0 .85rem;font-size:.9rem;color:#6ee7b7;text-transform:uppercase;letter-spacing:.08em}";
        echo ".kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:1.15rem}";
        echo ".kpi{background:rgba(4,43,31,.78);border:1px solid rgba(52,211,153,.25);border-radius:16px;padding:1.15rem 1.35rem}";
        echo ".big{font-size:2.4rem;font-weight:800;color:#34d399;line-height:1.1;font-variant-numeric:tabular-nums}.sub{color:#94a3b8;font-size:.82rem;margin-top:.2rem}";
        echo ".grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:1.15rem}";
        echo "table{width:100%;border-collapse:collapse;font-size:.88rem}td,th{padding:.48rem .35rem;border-bottom:1px solid rgba(255,255,255,.08);text-align:left}";
        echo "th{color:#94a3b8;font-weight:600;font-size:.78rem;text-transform:uppercase;letter-spacing:.05em}td.num,th.num{text-align:right;font-variant-numeric:tabular-nums}td.num{font-weight:600;color:#fff}</style></head><body><div class=\"wrap\">";

        echo "<div class=\"card\"><h1>Métricas — Edital Unificado Medicina UFF 2027</h1><div class=\"sub\">Painel interno (visitas + compartilhamentos) • Última atualização: {$updatedLabel}</div></div>";

        echo "<div class=\"kpis\">";
        echo "<div class=\"kpi\"><div class=\"big\">{$totalViews}</div><div class=\"sub\">Visualizações de página</div></div>";
        echo "<div class=\"kpi\"><div class=\"big\">{$totalUnique}</div><div class=\"sub\">Visitantes únicos (soma diária)</div></div>";
        echo "<div class=\"kpi\"><div class=\"big\">{$totalShares}</div><div class=\"sub\">Compartilhamentos ({$shareRate} dos únicos)</div></div>";
        echo "</div>";

        echo "<div class=\"card\"><h2>Histórico diário (últimos 30 dias)</h2><table><thead><tr><th>Data</th><th class=\"num\">Visualizações</th><th class=\"num\">Únicos</th><th class=\"num\">Compartilhamentos</th></tr></thead><tbody>";
        if (!$allDays) {
            echo "<tr><td colspan=\"4\" class=\"sub\">Nenhum dado registrado ainda</td></tr>";
        } else {
            $shown = 0;
            foreach ($allDays as $day) {
                if (++$shown > 30) break;
                $vDay = is_array($visitDays[$day] ?? null) ? $visitDays[$day] : ['views' => 0, 'unique' => 0];
                $sDay = (int)($shareDays[$day] ?? 0);
                echo "<tr><td>" . $esc((string)$day) . "</td><td class=\"num\">" . (int)($vDay['views'] ?? 0) . "</td><td class=\"num\">" . (int)($vDay['unique'] ?? 0) . "</td><td class=\"num\">{$sDay}</td></tr>";
            }
        }
        echo "</tbody></table></div>";

        echo "<div class=\"grid\">";
        echo "<div class=\"card\"><h2>Visitas por dispositivo</h2><table>";
        if (!$byDevice) {
            echo "<tr><td class=\"sub\">Sem dados ainda</td><td class=\"num\">0</td></tr>";
        } else {
            foreach ($byDevice as $k => $v) {
                $label = $deviceLabels[$k] ?? (string)$k;
                echo "<tr><td>" . $esc($label) . "</td><td class=\"num\">" . (int)$v . "</td></tr>";
            }
        }
        echo "</table></div>";

        echo "<div class=\"card\"><h2>Origem das visitas</h2><table>";
        if (!$byReferrer) {
            echo "<tr><td class=\"sub\">Sem dados ainda</td><td class=\"num\">0</td></tr>";
        } else {
            foreach ($byReferrer as $k => $v) {
                echo "<tr><td>" . $esc((string)$k) . "</td><td class=\"num\">" . (int)$v . "</td></tr>";
            }
        }
        echo "</table></div></div>";

        echo "<div class=\"grid\">";
        echo "<div class=\"card\"><h2>Compartilhamentos por canal</h2><table>";
        if (!$byMethod) {
            echo "<tr><td class=\"sub\">Sem dados ainda</td><td class=\"num\">0</td></tr>";
        } else {
            foreach ($byMethod as $k => $v) {
                $label = $methodLabels[$k] ?? (string)$k;
                echo "<tr><td>" . $esc($label) . "</td><td class=\"num\">" . (int)$v . "</td></tr>";
            }
        }
        echo "</table></div>";

        echo "<div class=\"card\"><h2>Compartilhamentos por local na página</h2><table>";
        if (!$bySource) {
            echo "<tr><td class=\"sub\">Sem dados ainda</td><td class=\"num\">0</td></tr>";
        } else {
            foreach ($bySource as $k => $v) {
                $label = $sourceLabels[$k] ?? (string)$k;
                echo "<tr><td>" . $esc($label) . "</td><td class=\"num\">" . (int)$v . "</td></tr>";
            }
        }
        echo "</table></div></div>";

        echo "<div class=\"card\"><h2>Especialidades mais compartilhadas</h2><table>";
        if (!$bySpec) {
            echo "<tr><td class=\"sub\">Nenhum curso específico compartilhado ainda</td><td class=\"num\">0</td></tr>";
        } else {
            foreach ($bySpec as $k => $v) {
                echo "<tr><td>" . $esc((string)$k) . "</td><td class=\"num\">" . (int)$v . "</td></tr>";
            }
        }
        echo "</table></div>";

        echo "</div></body></html>";
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
header('Allow: GET, POST');
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['error' => 'Method not allowed']);
