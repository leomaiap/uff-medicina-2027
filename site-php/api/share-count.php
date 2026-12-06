<?php
/**
 * Contador interno de compartilhamentos — Edital Unificado Medicina UFF 2027
 *
 * - POST (chamado automaticamente pelo site): registra 1 compartilhamento sem exibir números ao público.
 * - GET ?key=SUA_CHAVE           -> retorna JSON com as métricas internas.
 * - GET ?key=SUA_CHAVE&view=1    -> exibe painel visual simples com totais, canais, locais, cursos e histórico diário.
 *
 * Segurança & LGPD:
 * - Nenhum dado pessoal ou IP bruto é armazenado (apenas hash diário temporário para controle anti-spam).
 * - A pasta ../data/ é bloqueada pelo .htaccess contra acesso público direto.
 */

declare(strict_types=1);

// Altere esta chave se quiser trocar a senha do painel interno de métricas:
const UFF_SHARE_ADMIN_KEY = 'facmed-uff-2027-metricas';

// Limites anti-spam (janela curta por IP com hash diário)
const UFF_RATE_COOLDOWN_SECONDS = 3;
const UFF_RATE_HOURLY_MAX = 30;

header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

/**
 * Resolve diretório gravável para armazenar o JSON de estatísticas.
 */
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
        'total' => 0,
        'byMethod' => [],
        'bySource' => [],
        'bySpecialty' => [],
        'byDay' => [],
        'updatedAt' => null,
    ];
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
    if (!is_array($decoded)) {
        return uff_default_stats();
    }
    return array_merge(uff_default_stats(), $decoded);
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

function uff_check_rate_limit(string $storageDir): bool {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $daySalt = gmdate('Y-m-d') . '|uff-med-2027-rl';
    $key = hash('sha256', $daySalt . '|' . $ip);

    $rlFile = $storageDir . DIRECTORY_SEPARATOR . '.rate-limit.json';
    $fp = @fopen($rlFile, 'c+');
    if (!$fp) {
        return true; // Não bloqueia contagem se não conseguir abrir arquivo auxiliar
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
    // Limpa entradas com mais de 1 hora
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
    if (($now - (int)$entry['last']) < UFF_RATE_COOLDOWN_SECONDS) {
        $allowed = false;
    } elseif ((int)$entry['count'] >= UFF_RATE_HOURLY_MAX) {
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

$storageDir = uff_resolve_storage_dir();
$statsFile = $storageDir . DIRECTORY_SEPARATOR . 'share-stats.json';
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

// -----------------------------------------------------------------------------
// 1. REGISTRO INTERNO (POST)
// -----------------------------------------------------------------------------
if ($method === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    if (!uff_is_same_origin()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'forbidden']);
        exit;
    }

    if (!uff_check_rate_limit($storageDir)) {
        http_response_code(200);
        echo json_encode(['ok' => true, 'throttled' => true]);
        exit;
    }

    $rawBody = file_get_contents('php://input', false, null, 0, 2048);
    $payload = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : [];
    if (!is_array($payload)) {
        $payload = [];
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

    $tz = new DateTimeZone('America/Sao_Paulo');
    $nowDt = new DateTimeImmutable('now', $tz);
    $dayKey = $nowDt->format('Y-m-d');

    $fp = @fopen($statsFile, 'c+');
    if (!$fp) {
        http_response_code(500);
        echo json_encode(['ok' => false]);
        exit;
    }

    if (flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        $stats = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : null;
        if (!is_array($stats)) {
            $stats = uff_default_stats();
        } else {
            $stats = array_merge(uff_default_stats(), $stats);
        }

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

        $byMethod = $stats['byMethod'];
        arsort($byMethod);
        $bySource = $stats['bySource'];
        arsort($bySource);
        $bySpec = $stats['bySpecialty'];
        arsort($bySpec);
        $byDay = $stats['byDay'];
        krsort($byDay);

        $updatedLabel = $stats['updatedAt'] ? $esc((string)$stats['updatedAt']) : 'Nenhum compartilhamento registrado ainda';
        echo "<!DOCTYPE html><html lang=\"pt-BR\"><head><meta charset=\"UTF-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1\">";
        echo "<title>Métricas de Compartilhamento — Edital Unificado UFF 2027</title>";
        echo "<style>body{margin:0;padding:2rem 1.25rem;background:#021610;color:#e2e8f0;font-family:system-ui,-apple-system,sans-serif;line-height:1.5}";
        echo ".wrap{max-width:860px;margin:0 auto}.card{background:rgba(4,43,31,.72);border:1px solid rgba(52,211,153,.22);border-radius:16px;padding:1.25rem 1.5rem;margin-bottom:1.25rem}";
        echo "h1{margin:0 0 .25rem;font-size:1.4rem;color:#fff}h2{margin:0 0 .85rem;font-size:1rem;color:#6ee7b7;text-transform:uppercase;letter-spacing:.08em}";
        echo ".big{font-size:3rem;font-weight:800;color:#34d399;line-height:1.1}.sub{color:#94a3b8;font-size:.85rem}";
        echo ".grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.25rem}";
        echo "table{width:100%;border-collapse:collapse;font-size:.9rem}td,th{padding:.48rem .25rem;border-bottom:1px solid rgba(255,255,255,.08);text-align:left}td:last-child,th:last-child{text-align:right;font-variant-numeric:tabular-nums;font-weight:600;color:#fff}</style></head><body><div class=\"wrap\">";
        echo "<div class=\"card\"><h1>Compartilhamentos do Edital Unificado 2027</h1><div class=\"sub\">Painel interno • Última atualização: {$updatedLabel}</div><div class=\"big\" style=\"margin-top:.85rem\">" . (int)$stats['total'] . "</div><div class=\"sub\">total de compartilhamentos registrados</div></div>";
        echo "<div class=\"grid\">";

        echo "<div class=\"card\"><h2>Por canal</h2><table>";
        if (!$byMethod) {
            echo "<tr><td class=\"sub\">Sem dados ainda</td><td>0</td></tr>";
        } else {
            foreach ($byMethod as $k => $v) {
                $label = $methodLabels[$k] ?? (string)$k;
                echo "<tr><td>" . $esc($label) . "</td><td>" . (int)$v . "</td></tr>";
            }
        }
        echo "</table></div>";

        echo "<div class=\"card\"><h2>Por local na página</h2><table>";
        if (!$bySource) {
            echo "<tr><td class=\"sub\">Sem dados ainda</td><td>0</td></tr>";
        } else {
            foreach ($bySource as $k => $v) {
                $label = $sourceLabels[$k] ?? (string)$k;
                echo "<tr><td>" . $esc($label) . "</td><td>" . (int)$v . "</td></tr>";
            }
        }
        echo "</table></div></div>";

        echo "<div class=\"grid\"><div class=\"card\"><h2>Especialidades mais compartilhadas</h2><table>";
        if (!$bySpec) {
            echo "<tr><td class=\"sub\">Nenhum curso específico compartilhado ainda</td><td>0</td></tr>";
        } else {
            foreach ($bySpec as $k => $v) {
                echo "<tr><td>" . $esc((string)$k) . "</td><td>" . (int)$v . "</td></tr>";
            }
        }
        echo "</table></div>";

        echo "<div class=\"card\"><h2>Histórico diário</h2><table>";
        if (!$byDay) {
            echo "<tr><td class=\"sub\">Sem dados ainda</td><td>0</td></tr>";
        } else {
            $shown = 0;
            foreach ($byDay as $day => $v) {
                if (++$shown > 30) break;
                echo "<tr><td>" . $esc((string)$day) . "</td><td>" . (int)$v . "</td></tr>";
            }
        }
        echo "</table></div></div></div></body></html>";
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
