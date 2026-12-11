<?php

/* ---------------------------------------------------------------------------
 * 搜索引擎收录提交：Bing Webmaster API / 百度搜索资源平台
 * ------------------------------------------------------------------------- */

function seo_origin(): string
{
    $configured = trim((string) setting('site_url', ''));
    $base = $configured !== '' ? $configured : base_url();
    $parts = parse_url($base);
    if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
        return rtrim(base_url(), '/');
    }
    $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
    return $parts['scheme'] . '://' . $parts['host'] . $port;
}

function seo_absolute_url(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $url)) {
        return $url;
    }
    return seo_origin() . '/' . ltrim($url, '/');
}

function seo_http_post(string $url, string $body, array $headers = []): array
{
    $timeout = 8;
    if (function_exists('curl_init')) {
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => 'lxlovo-seo/1.0',
        ]);
        $response = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        curl_close($handle);
        return [
            'ok' => $response !== false && $status >= 200 && $status < 300,
            'status' => $status,
            'body' => is_string($response) ? $response : '',
            'error' => $error,
        ];
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => implode("\r\n", array_merge($headers, ['Content-Length: ' . strlen($body)])),
            'content' => $body,
            'timeout' => $timeout,
            'ignore_errors' => true,
            'user_agent' => 'lxlovo-seo/1.0',
        ],
    ]);
    $response = @file_get_contents($url, false, $context);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }
    return [
        'ok' => $response !== false && $status >= 200 && $status < 300,
        'status' => $status,
        'body' => is_string($response) ? $response : '',
        'error' => $response === false ? '网络请求失败' : '',
    ];
}

function seo_short_response(array $result): array
{
    $body = trim((string) ($result['body'] ?? ''));
    return [
        'ok' => (bool) ($result['ok'] ?? false),
        'status' => (int) ($result['status'] ?? 0),
        'response' => mb_substr($body, 0, 1500),
        'error' => (string) ($result['error'] ?? ''),
    ];
}

function seo_submit_urls(array $urls, bool $force = false): array
{
    if (!$force && !setting_bool('seo_auto_submit', false)) {
        return ['ok' => false, 'message' => '自动收录未开启。', 'bing' => null, 'baidu' => null, 'urls' => []];
    }

    $origin = seo_origin();
    $clean = [];
    foreach ($urls as $url) {
        $absolute = seo_absolute_url((string) $url);
        if ($absolute === '' || !preg_match('#^https?://#i', $absolute)) {
            continue;
        }
        $clean[$absolute] = $absolute;
    }
    $clean = array_values($clean);
    if ($clean === []) {
        return ['ok' => false, 'message' => '没有可提交的 URL。', 'bing' => null, 'baidu' => null, 'urls' => []];
    }

    $bing = null;
    if (setting_bool('seo_bing_enabled', false)) {
        $key = trim((string) setting('seo_bing_api_key', ''));
        $site = trim((string) setting('seo_bing_site_url', '')) ?: $origin;
        if ($key === '') {
            $bing = ['ok' => false, 'status' => 0, 'response' => '', 'error' => 'Bing API Key 未填写'];
        } else {
            $endpoint = 'https://ssl.bing.com/webmaster/api.svc/json/SubmitUrlbatch?apikey=' . rawurlencode($key);
            $payload = json_encode([
                'siteUrl' => rtrim($site, '/'),
                'urlList' => $clean,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $bing = seo_short_response(seo_http_post(
                $endpoint,
                $payload ?: '{}',
                ['Content-Type: application/json; charset=utf-8', 'Accept: application/json']
            ));
        }
    }

    $baidu = null;
    if (setting_bool('seo_baidu_enabled', false)) {
        $token = trim((string) setting('seo_baidu_token', ''));
        $site = trim((string) setting('seo_baidu_site_url', '')) ?: $origin;
        if ($token === '') {
            $baidu = ['ok' => false, 'status' => 0, 'response' => '', 'error' => '百度推送 token 未填写'];
        } else {
            $endpoint = 'https://data.zz.baidu.com/urls?site=' . rawurlencode(rtrim($site, '/')) . '&token=' . rawurlencode($token);
            $baidu = seo_short_response(seo_http_post(
                $endpoint,
                implode("\n", $clean),
                ['Content-Type: text/plain; charset=utf-8']
            ));
        }
    }

    $result = [
        'at' => date('Y-m-d H:i:s'),
        'urls' => $clean,
        'bing' => $bing,
        'baidu' => $baidu,
        'ok' => (($bing['ok'] ?? false) || ($baidu['ok'] ?? false)),
    ];
    $result['message'] = $result['ok'] ? '提交完成。' : '提交未成功，请检查配置或接口返回。';
    set_settings(['seo_last_submit' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    return $result;
}

function seo_submit_post(int $postId): void
{
    if (!setting_bool('seo_auto_submit', false)) {
        return;
    }
    $post = db_one("SELECT id, status FROM posts WHERE id = ? AND status = 'published'", [$postId]);
    if (!$post) {
        return;
    }
    try {
        seo_submit_urls([url('post', ['id' => $postId])]);
    } catch (Throwable $e) {
        error_log('[lxlovo seo] ' . $e->getMessage());
    }
}

function seo_latest_posts(int $limit = 20): array
{
    $limit = max(1, min(100, $limit));
    return db_all(
        "SELECT id, title, created_at FROM posts WHERE status = 'published' ORDER BY created_at DESC LIMIT {$limit}"
    );
}

function seo_last_submit(): ?array
{
    $raw = trim((string) setting('seo_last_submit', ''));
    if ($raw === '') {
        return null;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

function seo_result_label(?array $provider): string
{
    if ($provider === null) {
        return '未启用';
    }
    if (!empty($provider['ok'])) {
        return '成功';
    }
    $error = trim((string) ($provider['error'] ?? ''));
    $response = trim((string) ($provider['response'] ?? ''));
    return $error !== '' ? $error : ($response !== '' ? mb_substr($response, 0, 120) : '失败');
}
