<?php
/**
 * API interna de métricas (Visitas + Compartilhamentos + Relatório de Horário/Local/IA)
 * Edital Unificado Medicina UFF 2027
 *
 * - POST { "type": "visit", ... }  -> registra 1 visualização (+ único diário, dispositivo, origem/IA, hora e cidade/UF)
 * - POST { "type": "share", ... }  -> registra 1 compartilhamento (canal, local na página e especialidade)
 * - GET ?key=SUA_CHAVE             -> retorna JSON com as métricas internas
 * - GET ?key=SUA_CHAVE&view=1      -> exibe painel visual completo com relatório de horário, local e IAs
 *
 * Segurança & LGPD:
 * - Nenhum dado pessoal ou IP bruto é armazenado em disco (apenas hash com sal para deduplicação, cache geo e anti-spam).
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
const UFF_INTEREST_COOLDOWN_SECONDS = 5;
const UFF_INTEREST_HOURLY_MAX = 10;
const UFF_RECENT_VISITS_MAX = 40;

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
        // Visitas + Relatório de horário e local
        'visits' => [
            'total' => 0,
            'unique' => 0,
            'byDevice' => [],
            'byReferrer' => [],
            'byHour' => [],
            'byLocation' => [],
            'byDay' => [],
            'recent' => [],
        ],
        // Interesse declarado por especialidade (enquete rápida abaixo dos 14 cursos)
        'interests' => [
            'total' => 0,
            'byCourse' => [],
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
    $interests = is_array($merged['interests'] ?? null) ? $merged['interests'] : [];
    $merged['interests'] = array_merge($base['interests'], $interests);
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

function uff_get_client_ip(): string {
    $candidates = [];
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $candidates[] = (string)$_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']);
        if (!empty($parts[0])) {
            $candidates[] = trim($parts[0]);
        }
    }
    if (!empty($_SERVER['REMOTE_ADDR'])) {
        $candidates[] = (string)$_SERVER['REMOTE_ADDR'];
    }
    foreach ($candidates as $ip) {
        $ip = trim($ip);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }
    return '0.0.0.0';
}

function uff_is_public_ip(string $ip): bool {
    return (bool)filter_var(
        $ip,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
    );
}

/**
 * Resolve localização aproximada (Cidade - UF ou País) sem salvar IP bruto em disco.
 */
function uff_resolve_location(string $storageDir, string $ip): string {
    // 1. Headers de CDN/Proxy (se presentes no servidor)
    $cfCity = trim((string)($_SERVER['HTTP_CF_IPCITY'] ?? ''));
    $cfRegion = trim((string)($_SERVER['HTTP_CF_REGION_CODE'] ?? $_SERVER['HTTP_CF_REGION'] ?? ''));
    $cfCountry = trim((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? ''));
    if ($cfCity !== '') {
        if ($cfCountry === 'BR' && $cfRegion !== '') {
            return "{$cfCity} - {$cfRegion}";
        }
        return $cfCountry !== '' ? "{$cfCity}, {$cfCountry}" : $cfCity;
    }

    if (!uff_is_public_ip($ip)) {
        return 'Rede local';
    }

    // 2. Cache local por hash do IP (nunca grava IP em texto puro; TTL 7 dias)
    $ipHash = hash('sha256', 'uff-med-2027-geo|' . $ip);
    $cacheFile = $storageDir . DIRECTORY_SEPARATOR . '.geo-cache.json';
    $now = time();
    $cache = [];

    if (is_file($cacheFile)) {
        $rawCache = @file_get_contents($cacheFile);
        $decoded = is_string($rawCache) && $rawCache !== '' ? json_decode($rawCache, true) : null;
        if (is_array($decoded)) {
            $cache = $decoded;
            if (isset($cache[$ipHash]) && is_array($cache[$ipHash])) {
                $ts = (int)($cache[$ipHash]['ts'] ?? 0);
                $loc = (string)($cache[$ipHash]['loc'] ?? '');
                if ($loc !== '' && ($now - $ts) < 604800) {
                    return $loc;
                }
            }
        }
    }

    // 3. Consulta leve com timeout curto (1.2s) para nunca atrasar a API
    $url = 'http://ip-api.com/json/' . rawurlencode($ip) . '?fields=status,country,countryCode,region,city&lang=pt-BR';
    $responseRaw = null;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT_MS => 900,
                CURLOPT_TIMEOUT_MS => 1300,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_USERAGENT => 'UFF-FacMed-Metrics/1.0',
            ]);
            $res = curl_exec($ch);
            if (is_string($res) && $res !== '') {
                $responseRaw = $res;
            }
            curl_close($ch);
        }
    } else {
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 1.3,
                'ignore_errors' => true,
                'header' => "User-Agent: UFF-FacMed-Metrics/1.0\r\n",
            ],
        ]);
        $res = @file_get_contents($url, false, $ctx);
        if (is_string($res) && $res !== '') {
            $responseRaw = $res;
        }
    }

    $location = 'Não identificado';
    if (is_string($responseRaw)) {
        $geo = json_decode($responseRaw, true);
        if (is_array($geo) && ($geo['status'] ?? '') === 'success') {
            $city = trim((string)($geo['city'] ?? ''));
            $region = trim((string)($geo['region'] ?? ''));
            $country = trim((string)($geo['country'] ?? ''));
            $countryCode = strtoupper(trim((string)($geo['countryCode'] ?? '')));

            if ($countryCode === 'BR') {
                if ($city !== '' && $region !== '') {
                    $location = "{$city} - {$region}";
                } elseif ($city !== '') {
                    $location = $city;
                } elseif ($region !== '') {
                    $location = "{$region}, Brasil";
                } else {
                    $location = 'Brasil';
                }
            } else {
                if ($city !== '' && $country !== '') {
                    $location = "{$city}, {$country}";
                } elseif ($country !== '') {
                    $location = $country;
                }
            }
        }
    }

    // Atualiza cache (mantém no máximo 500 entradas válidas)
    $fp = @fopen($cacheFile, 'c+');
    if ($fp && flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        $current = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        if (!is_array($current)) {
            $current = [];
        }
        foreach ($current as $k => $v) {
            if (!is_array($v) || ($now - (int)($v['ts'] ?? 0)) > 604800) {
                unset($current[$k]);
            }
        }
        if (count($current) > 500) {
            $current = array_slice($current, -400, null, true);
        }
        $current[$ipHash] = ['loc' => $location, 'ts' => $now];
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($current, JSON_UNESCAPED_UNICODE));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    if ($fp) {
        fclose($fp);
    }

    return $location;
}

function uff_classify_referrer(string $rawRef, string $serverHost, string $utmSource = ''): string {
    $utm = strtolower(trim($utmSource));
    if ($utm !== '') {
        // IAs (ex.: ChatGPT adiciona ?utm_source=chatgpt.com automaticamente)
        if (strpos($utm, 'chatgpt') !== false || strpos($utm, 'openai') !== false) {
            return 'ChatGPT';
        }
        if (strpos($utm, 'perplexity') !== false) {
            return 'Perplexity';
        }
        if (strpos($utm, 'gemini') !== false) {
            return 'Gemini';
        }
        if (strpos($utm, 'claude') !== false || strpos($utm, 'anthropic') !== false) {
            return 'Claude';
        }
        if (strpos($utm, 'copilot') !== false) {
            return 'Copilot';
        }
        if (strpos($utm, 'grok') !== false) {
            return 'Grok';
        }
        if (strpos($utm, 'deepseek') !== false) {
            return 'DeepSeek';
        }
        if (strpos($utm, 'meta.ai') !== false || $utm === 'meta_ai' || $utm === 'metaai') {
            return 'Meta AI';
        }

        // Canais institucionais, QR Code e redes sociais
        if (strpos($utm, 'qrcode') !== false || strpos($utm, 'qr-code') !== false || strpos($utm, 'qr_code') !== false || $utm === 'qr') {
            return 'QR Code';
        }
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

        // Qualquer outro utm_source personalizado (ex.: cartaz_huap, folheto, turma2027)
        $cleanCustom = preg_replace('/[^a-z0-9_\-\.]/', '', $utm);
        if ($cleanCustom !== '') {
            return 'Campanha: ' . substr($cleanCustom, 0, 32);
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

    // IAs (antes de google./bing. para não misturar Gemini/Copilot com busca comum)
    if (strpos($host, 'chatgpt.com') !== false || strpos($host, 'chat.openai.com') !== false || strpos($host, 'openai.com') !== false) {
        return 'ChatGPT';
    }
    if (strpos($host, 'gemini.google.com') !== false || strpos($host, 'bard.google.com') !== false) {
        return 'Gemini';
    }
    if (strpos($host, 'perplexity.ai') !== false) {
        return 'Perplexity';
    }
    if (strpos($host, 'claude.ai') !== false) {
        return 'Claude';
    }
    if (strpos($host, 'copilot.microsoft.com') !== false) {
        return 'Copilot';
    }
    if (strpos($host, 'grok.com') !== false) {
        return 'Grok';
    }
    if (strpos($host, 'deepseek.com') !== false) {
        return 'DeepSeek';
    }
    if (strpos($host, 'meta.ai') !== false) {
        return 'Meta AI';
    }
    if (strpos($host, 'poe.com') !== false) {
        return 'Poe';
    }

    // Demais origens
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

function uff_daily_visitor_hash(string $dayKey, string $scope, string $ip): string {
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    return hash('sha256', $dayKey . '|' . $scope . '|uff-med-2027|' . $ip . '|' . substr($ua, 0, 120));
}

function uff_check_rate_limit(string $storageDir, string $scope, int $cooldownSeconds, int $hourlyMax, string $ip): bool {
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
function uff_mark_daily_unique(string $storageDir, string $dayKey, string $ip): bool {
    $visitorHash = uff_daily_visitor_hash($dayKey, 'visit', $ip);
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
    if ($eventType !== 'visit' && $eventType !== 'share' && $eventType !== 'interest') {
        $eventType = 'share';
    }

    $clientIp = uff_get_client_ip();
    $tz = new DateTimeZone('America/Sao_Paulo');
    $nowDt = new DateTimeImmutable('now', $tz);
    $dayKey = $nowDt->format('Y-m-d');
    $hourKey = $nowDt->format('H');

    if ($eventType === 'interest') {
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        if (uff_is_bot_ua($ua)) {
            http_response_code(200);
            echo json_encode(['ok' => true, 'ignored' => 'bot']);
            exit;
        }
        if (!uff_check_rate_limit($storageDir, 'interest', UFF_INTEREST_COOLDOWN_SECONDS, UFF_INTEREST_HOURLY_MAX, $clientIp)) {
            http_response_code(200);
            echo json_encode(['ok' => true, 'throttled' => true]);
            exit;
        }

        $courseLabels = [
            'analises-clinicas' => 'Análises Clínicas',
            'anestesiologia' => 'Anestesiologia',
            'cardiologia' => 'Cardiologia',
            'dermatologia' => 'Dermatologia',
            'gastroenterologia' => 'Gastroenterologia',
            'gerontologia' => 'Gerontologia e Geriatria Interdisciplinar',
            'hematologia' => 'Hematologia Clínica',
            'neurologia' => 'Neurologia',
            'otorrinolaringologia' => 'Otorrinolaringologia',
            'pediatria' => 'Pediatria',
            'pneumologia' => 'Pneumologia',
            'psiquiatria' => 'Psiquiatria',
            'radiologia' => 'Radiologia',
            'radiologia-toracica' => 'Radiologia e Diagnóstico por Imagem do Tórax',
        ];
        $courseSlug = strtolower(trim((string)($payload['course'] ?? $payload['specialty'] ?? '')));
        $courseSlug = preg_replace('/[^a-z0-9\-]/', '', $courseSlug);
        if (!isset($courseLabels[$courseSlug])) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'invalid_course']);
            exit;
        }
        $courseName = $courseLabels[$courseSlug];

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

            $stats['interests']['total'] = (int)($stats['interests']['total'] ?? 0) + 1;
            $stats['interests']['byCourse'][$courseName] = (int)($stats['interests']['byCourse'][$courseName] ?? 0) + 1;
            $stats['interests']['byDay'][$dayKey] = (int)($stats['interests']['byDay'][$dayKey] ?? 0) + 1;
            $stats['updatedAt'] = $nowDt->format(DATE_ATOM);

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);

        http_response_code(200);
        echo json_encode(['ok' => true, 'course' => $courseName], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($eventType === 'visit') {
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        if (uff_is_bot_ua($ua)) {
            http_response_code(200);
            echo json_encode(['ok' => true, 'ignored' => 'bot']);
            exit;
        }
        if (!uff_check_rate_limit($storageDir, 'visit', UFF_VISIT_COOLDOWN_SECONDS, UFF_VISIT_HOURLY_MAX, $clientIp)) {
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
        $locationLabel = uff_resolve_location($storageDir, $clientIp);
        $isUniqueToday = uff_mark_daily_unique($storageDir, $dayKey, $clientIp);

        $fp = @fopen($statsFile, 'c+');
        if (!$fp) {
            http_response_code(500);
            echo json_encode(['ok' => false]);
            exit;
        }
        $totalVisitsCount = 0;
        if (flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            $decoded = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : null;
            $stats = uff_normalize_stats(is_array($decoded) ? $decoded : null);

            $stats['visits']['total'] = (int)$stats['visits']['total'] + 1;
            $totalVisitsCount = (int)$stats['visits']['total'];
            if ($isUniqueToday) {
                $stats['visits']['unique'] = (int)$stats['visits']['unique'] + 1;
            }
            $stats['visits']['byDevice'][$device] = (int)($stats['visits']['byDevice'][$device] ?? 0) + 1;
            $stats['visits']['byReferrer'][$referrerLabel] = (int)($stats['visits']['byReferrer'][$referrerLabel] ?? 0) + 1;
            $stats['visits']['byHour'][$hourKey] = (int)($stats['visits']['byHour'][$hourKey] ?? 0) + 1;
            $stats['visits']['byLocation'][$locationLabel] = (int)($stats['visits']['byLocation'][$locationLabel] ?? 0) + 1;

            $dayEntry = is_array($stats['visits']['byDay'][$dayKey] ?? null)
                ? $stats['visits']['byDay'][$dayKey]
                : ['views' => 0, 'unique' => 0];
            $dayEntry['views'] = (int)($dayEntry['views'] ?? 0) + 1;
            if ($isUniqueToday) {
                $dayEntry['unique'] = (int)($dayEntry['unique'] ?? 0) + 1;
            }
            $stats['visits']['byDay'][$dayKey] = $dayEntry;

            $recent = is_array($stats['visits']['recent'] ?? null) ? $stats['visits']['recent'] : [];
            array_unshift($recent, [
                'at' => $nowDt->format('d/m/Y H:i'),
                'location' => $locationLabel,
                'source' => $referrerLabel,
                'device' => $device,
            ]);
            if (count($recent) > UFF_RECENT_VISITS_MAX) {
                $recent = array_slice($recent, 0, UFF_RECENT_VISITS_MAX);
            }
            $stats['visits']['recent'] = $recent;
            $stats['updatedAt'] = $nowDt->format(DATE_ATOM);

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);

        http_response_code(200);
        echo json_encode(['ok' => true, 'visits' => $totalVisitsCount]);
        exit;
    }

    // --- EVENTO DE COMPARTILHAMENTO ---
    if (!uff_check_rate_limit($storageDir, 'share', UFF_SHARE_COOLDOWN_SECONDS, UFF_SHARE_HOURLY_MAX, $clientIp)) {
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
    if (isset($_GET['public']) && $_GET['public'] === '1') {
        $stats = uff_read_stats($statsFile);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['visits' => (int)($stats['visits']['total'] ?? 0)]);
        exit;
    }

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
        $aiNames = ['ChatGPT', 'Gemini', 'Perplexity', 'Claude', 'Copilot', 'Grok', 'DeepSeek', 'Meta AI', 'Poe'];

        $visits = $stats['visits'];
        $interests = is_array($stats['interests'] ?? null) ? $stats['interests'] : [];
        $totalViews = (int)($visits['total'] ?? 0);
        $totalUnique = (int)($visits['unique'] ?? 0);
        $totalShares = (int)($stats['total'] ?? 0);
        $totalInterests = (int)($interests['total'] ?? 0);
        $shareRate = $totalUnique > 0 ? number_format(($totalShares / $totalUnique) * 100, 1, ',', '.') . '%' : '0,0%';
        $interestByCourse = is_array($interests['byCourse'] ?? null) ? $interests['byCourse'] : [];
        arsort($interestByCourse);

        $byDevice = is_array($visits['byDevice'] ?? null) ? $visits['byDevice'] : [];
        arsort($byDevice);
        $byReferrer = is_array($visits['byReferrer'] ?? null) ? $visits['byReferrer'] : [];
        arsort($byReferrer);
        $byLocation = is_array($visits['byLocation'] ?? null) ? $visits['byLocation'] : [];
        arsort($byLocation);
        $byHour = is_array($visits['byHour'] ?? null) ? $visits['byHour'] : [];
        $recentVisits = is_array($visits['recent'] ?? null) ? $visits['recent'] : [];

        // Separa totais vindos de IA para destaque no painel
        $byAI = [];
        $totalAI = 0;
        foreach ($aiNames as $ai) {
            if (!empty($byReferrer[$ai])) {
                $byAI[$ai] = (int)$byReferrer[$ai];
                $totalAI += (int)$byReferrer[$ai];
            }
        }
        arsort($byAI);

        $byMethod = is_array($stats['byMethod'] ?? null) ? $stats['byMethod'] : [];
        arsort($byMethod);
        $bySource = is_array($stats['bySource'] ?? null) ? $stats['bySource'] : [];
        arsort($bySource);
        $bySpec = is_array($stats['bySpecialty'] ?? null) ? $stats['bySpecialty'] : [];
        arsort($bySpec);

        $visitDays = is_array($visits['byDay'] ?? null) ? $visits['byDay'] : [];
        $shareDays = is_array($stats['byDay'] ?? null) ? $stats['byDay'] : [];
        $interestDays = is_array($interests['byDay'] ?? null) ? $interests['byDay'] : [];
        $allDays = array_unique(array_merge(array_keys($visitDays), array_keys($shareDays), array_keys($interestDays)));
        rsort($allDays);

        $maxHourVal = 1;
        for ($h = 0; $h < 24; $h++) {
            $hk = str_pad((string)$h, 2, '0', STR_PAD_LEFT);
            $val = (int)($byHour[$hk] ?? 0);
            if ($val > $maxHourVal) {
                $maxHourVal = $val;
            }
        }

        $updatedLabel = $stats['updatedAt'] ? $esc((string)$stats['updatedAt']) : 'Nenhum dado registrado ainda';

        echo "<!DOCTYPE html><html lang=\"pt-BR\"><head><meta charset=\"UTF-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1\">";
        echo "<title>Métricas Internas — Edital Unificado Medicina UFF 2027</title>";
        echo "<style>body{margin:0;padding:2rem 1.25rem;background:#021610;color:#e2e8f0;font-family:system-ui,-apple-system,sans-serif;line-height:1.5}";
        echo ".wrap{max-width:1020px;margin:0 auto}.card{background:rgba(4,43,31,.72);border:1px solid rgba(52,211,153,.22);border-radius:16px;padding:1.25rem 1.45rem;margin-bottom:1.15rem}";
        echo "h1{margin:0 0 .25rem;font-size:1.35rem;color:#fff}h2{margin:0 0 .85rem;font-size:.88rem;color:#6ee7b7;text-transform:uppercase;letter-spacing:.08em}";
        echo ".kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:1rem;margin-bottom:1.15rem}";
        echo ".kpi{background:rgba(4,43,31,.78);border:1px solid rgba(52,211,153,.25);border-radius:16px;padding:1.1rem 1.3rem}";
        echo ".big{font-size:2.25rem;font-weight:800;color:#34d399;line-height:1.1;font-variant-numeric:tabular-nums}.sub{color:#94a3b8;font-size:.82rem;margin-top:.2rem}";
        echo ".grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:1.15rem}";
        echo "table{width:100%;border-collapse:collapse;font-size:.88rem}td,th{padding:.48rem .35rem;border-bottom:1px solid rgba(255,255,255,.08);text-align:left}";
        echo "th{color:#94a3b8;font-weight:600;font-size:.76rem;text-transform:uppercase;letter-spacing:.05em}td.num,th.num{text-align:right;font-variant-numeric:tabular-nums}td.num{font-weight:600;color:#fff}";
        echo ".ibar-bg{width:100%;height:7px;border-radius:99px;background:rgba(255,255,255,.08);overflow:hidden;margin-top:4px}.ibar-fill{height:100%;border-radius:99px;background:linear-gradient(90deg,#10b981,#fde68a)}";
        echo ".hours{display:grid;grid-template-columns:repeat(24,minmax(0,1fr));gap:4px;align-items:end;height:124px;padding-top:14px}";
        echo ".hcol{display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%}";
        echo ".hbar-wrap{width:100%;flex:1;display:flex;align-items:flex-end;justify-content:center}";
        echo ".hbar{width:100%;min-height:2px;border-radius:4px 4px 0 0;background:linear-gradient(180deg,#34d399,#059669)}";
        echo ".hbar.is-zero{background:rgba(255,255,255,.08)}";
        echo ".hval{font-size:.66rem;color:#cbd5e1;margin-bottom:3px;font-variant-numeric:tabular-nums}";
        echo ".hlbl{font-size:.66rem;color:#94a3b8;margin-top:5px;font-variant-numeric:tabular-nums}";
        echo ".scroll-x{overflow-x:auto}@media(max-width:680px){.hours{min-width:540px}}</style></head><body><div class=\"wrap\">";

        echo "<div class=\"card\"><h1>Métricas — Edital Unificado Medicina UFF 2027</h1><div class=\"sub\">Painel interno (visitas, interesse por curso, horários, locais, IAs e compartilhamentos) • Horário de Brasília • Última atualização: {$updatedLabel}</div></div>";

        echo "<div class=\"kpis\">";
        echo "<div class=\"kpi\"><div class=\"big\">{$totalViews}</div><div class=\"sub\">Visualizações de página</div></div>";
        echo "<div class=\"kpi\"><div class=\"big\">{$totalUnique}</div><div class=\"sub\">Visitantes únicos (soma diária)</div></div>";
        echo "<div class=\"kpi\"><div class=\"big\">{$totalInterests}</div><div class=\"sub\">Interesses em cursos</div></div>";
        echo "<div class=\"kpi\"><div class=\"big\">{$totalAI}</div><div class=\"sub\">Acessos vindos de IAs</div></div>";
        echo "<div class=\"kpi\"><div class=\"big\">{$totalShares}</div><div class=\"sub\">Compartilhamentos ({$shareRate} dos únicos)</div></div>";
        echo "</div>";

        // Termômetro de interesse por especialidade
        echo "<div class=\"card\"><h2>Interesse por curso (enquete abaixo das especialidades)</h2><table>";
        if (!$interestByCourse) {
            echo "<tr><td class=\"sub\">Nenhum interesse declarado ainda</td><td class=\"num\">0</td></tr>";
        } else {
            $maxInt = max(1, (int)max($interestByCourse));
            foreach ($interestByCourse as $course => $v) {
                $cnt = (int)$v;
                $pctTotal = $totalInterests > 0 ? number_format(($cnt / $totalInterests) * 100, 1, ',', '.') . '%' : '0,0%';
                $barW = max(4, (int)round(($cnt / $maxInt) * 100));
                echo "<tr><td>" . $esc((string)$course) . "<div class=\"ibar-bg\"><div class=\"ibar-fill\" style=\"width:{$barW}%\"></div></div></td><td class=\"num\" style=\"width:110px;vertical-align:top\">{$cnt} <span class=\"sub\">({$pctTotal})</span></td></tr>";
            }
        }
        echo "</table></div>";

        // Gráfico de horários (00h–23h)
        echo "<div class=\"card\"><h2>Acessos por horário (00h às 23h — Brasília)</h2><div class=\"scroll-x\"><div class=\"hours\">";
        for ($h = 0; $h < 24; $h++) {
            $hk = str_pad((string)$h, 2, '0', STR_PAD_LEFT);
            $val = (int)($byHour[$hk] ?? 0);
            $pct = $val > 0 ? max(8, (int)round(($val / $maxHourVal) * 100)) : 3;
            $zeroCls = $val === 0 ? ' is-zero' : '';
            $valLabel = $val > 0 ? (string)$val : '';
            echo "<div class=\"hcol\" title=\"{$hk}h: {$val} acesso(s)\"><span class=\"hval\">{$valLabel}</span><div class=\"hbar-wrap\"><div class=\"hbar{$zeroCls}\" style=\"height:{$pct}%\"></div></div><span class=\"hlbl\">{$hk}</span></div>";
        }
        echo "</div></div></div>";

        // Locais + IAs
        echo "<div class=\"grid\">";
        echo "<div class=\"card\"><h2>Local dos acessos (Cidade / Estado)</h2><table>";
        if (!$byLocation) {
            echo "<tr><td class=\"sub\">Sem dados de localização ainda</td><td class=\"num\">0</td></tr>";
        } else {
            $shownLoc = 0;
            foreach ($byLocation as $loc => $v) {
                if (++$shownLoc > 20) break;
                echo "<tr><td>" . $esc((string)$loc) . "</td><td class=\"num\">" . (int)$v . "</td></tr>";
            }
        }
        echo "</table></div>";

        echo "<div class=\"card\"><h2>Acessos por Inteligência Artificial</h2><table>";
        if (!$byAI) {
            echo "<tr><td class=\"sub\">Nenhum redirecionamento de IA registrado ainda</td><td class=\"num\">0</td></tr>";
        } else {
            foreach ($byAI as $ai => $v) {
                echo "<tr><td>" . $esc((string)$ai) . "</td><td class=\"num\">" . (int)$v . "</td></tr>";
            }
        }
        echo "</table></div></div>";

        // Relatório detalhado dos últimos acessos (Horário + Local + Origem + Dispositivo)
        echo "<div class=\"card\"><h2>Relatório de acessos recentes (últimos " . UFF_RECENT_VISITS_MAX . ")</h2><div class=\"scroll-x\"><table><thead><tr><th>Data / Hora</th><th>Local</th><th>Origem</th><th>Dispositivo</th></tr></thead><tbody>";
        if (!$recentVisits) {
            echo "<tr><td colspan=\"4\" class=\"sub\">Nenhum acesso recente registrado ainda</td></tr>";
        } else {
            foreach ($recentVisits as $row) {
                if (!is_array($row)) continue;
                $at = $esc((string)($row['at'] ?? '-'));
                $loc = $esc((string)($row['location'] ?? 'Não identificado'));
                $src = $esc((string)($row['source'] ?? 'Direto'));
                $devKey = (string)($row['device'] ?? 'desktop');
                $dev = $esc($deviceLabels[$devKey] ?? $devKey);
                echo "<tr><td>{$at}</td><td>{$loc}</td><td>{$src}</td><td>{$dev}</td></tr>";
            }
        }
        echo "</tbody></table></div></div>";

        // Origem geral + Dispositivos
        echo "<div class=\"grid\">";
        echo "<div class=\"card\"><h2>Todas as origens das visitas</h2><table>";
        if (!$byReferrer) {
            echo "<tr><td class=\"sub\">Sem dados ainda</td><td class=\"num\">0</td></tr>";
        } else {
            foreach ($byReferrer as $k => $v) {
                echo "<tr><td>" . $esc((string)$k) . "</td><td class=\"num\">" . (int)$v . "</td></tr>";
            }
        }
        echo "</table></div>";

        echo "<div class=\"card\"><h2>Visitas por dispositivo</h2><table>";
        if (!$byDevice) {
            echo "<tr><td class=\"sub\">Sem dados ainda</td><td class=\"num\">0</td></tr>";
        } else {
            foreach ($byDevice as $k => $v) {
                $label = $deviceLabels[$k] ?? (string)$k;
                echo "<tr><td>" . $esc($label) . "</td><td class=\"num\">" . (int)$v . "</td></tr>";
            }
        }
        echo "</table></div></div>";

        // Histórico diário
        echo "<div class=\"card\"><h2>Histórico diário (últimos 30 dias)</h2><table><thead><tr><th>Data</th><th class=\"num\">Visualizações</th><th class=\"num\">Únicos</th><th class=\"num\">Interesses</th><th class=\"num\">Compartilhamentos</th></tr></thead><tbody>";
        if (!$allDays) {
            echo "<tr><td colspan=\"5\" class=\"sub\">Nenhum dado registrado ainda</td></tr>";
        } else {
            $shown = 0;
            foreach ($allDays as $day) {
                if (++$shown > 30) break;
                $vDay = is_array($visitDays[$day] ?? null) ? $visitDays[$day] : ['views' => 0, 'unique' => 0];
                $iDay = (int)($interestDays[$day] ?? 0);
                $sDay = (int)($shareDays[$day] ?? 0);
                echo "<tr><td>" . $esc((string)$day) . "</td><td class=\"num\">" . (int)($vDay['views'] ?? 0) . "</td><td class=\"num\">" . (int)($vDay['unique'] ?? 0) . "</td><td class=\"num\">{$iDay}</td><td class=\"num\">{$sDay}</td></tr>";
            }
        }
        echo "</tbody></table></div>";

        // Compartilhamentos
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
