<?php

function lanzou_acw_cookie(string $html): string
{
    if (!preg_match("/arg1='([0-9A-F]+)'/", $html, $m)) return '';
    $arg = $m[1];
    $key = '3000176000856006061501533003690027800375';
    $order = [15,35,29,24,33,16,1,38,10,9,19,31,40,27,22,23,25,13,6,11,39,18,20,8,14,21,32,26,2,30,7,4,17,5,3,28,34,37,12,36];
    $q = array_fill(0, count($order), '');
    for ($x = 0; $x < strlen($arg); $x++) {
        for ($z = 0; $z < count($order); $z++) if ($order[$z] === $x + 1) $q[$z] = $arg[$x];
    }
    $u = implode('', $q);
    $v = '';
    for ($x = 0; $x < strlen($u) && $x < strlen($key); $x += 2) {
        $a = dechex(hexdec(substr($u, $x, 2)) ^ hexdec(substr($key, $x, 2)));
        $v .= str_pad($a, 2, '0', STR_PAD_LEFT);
    }
    return 'acw_sc__v2=' . $v;
}

function lanzou_login(string $account, string $password): array
{
    if (!function_exists('curl_init')) return [false, '', '服务器未启用 cURL，无法登录蓝奏云。'];
    $jar = tempnam(sys_get_temp_dir(), 'lz');
    $url = 'https://accounts.woozooo.com/accounts.php?action=login&ref=pc.woozooo.com';
    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36';

    $req = function (string $url, array $post = null, string $cookie = '') use ($jar, $ua): string {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar,
            CURLOPT_USERAGENT => $ua, CURLOPT_TIMEOUT => 40,
        ]);
        if ($cookie !== '') curl_setopt($ch, CURLOPT_COOKIE, $cookie);
        if ($post !== null) { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
        $body = curl_exec($ch);
        curl_close($ch);
        return is_string($body) ? $body : '';
    };

    $first = $req($url);
    $acw = lanzou_acw_cookie($first);
    if ($acw === '') return [false, '', '蓝奏云登录页解析失败。'];
    $req($url, null, $acw);
    $body = $req('https://accounts.woozooo.com/accounts.php', [
        'task' => 'uselogin', 'username' => $account, 'password' => $password, 'ref' => 'pc.woozooo.com',
    ], $acw);
    $json = json_decode($body, true);
    if (!is_array($json)) return [false, '', '蓝奏云登录返回异常。'];
    if ((int) ($json['zt'] ?? 0) !== 1) return [false, '', (string) ($json['msgs'] ?? '账号或密码错误。')];

    $cookies = [];
    foreach (file($jar, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        if ($line === '' || $line[0] === '#') continue;
        $parts = explode("\t", $line);
        if (count($parts) >= 7) $cookies[] = $parts[5] . '=' . $parts[6];
    }
    @unlink($jar);
    if (!$cookies) return [false, '', '登录成功但未获取到 Cookie。'];
    return [true, implode('; ', $cookies), '登录成功。'];
}

function lanzou_upload_file(string $cookie, string $path, string $name): array
{
    if (!is_file($path)) return [false, '', '文件不存在。'];
    if (!function_exists('curl_init')) return [false, '', '服务器未启用 cURL。'];
    $ch = curl_init('https://pc.woozooo.com/html5up.php');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'task' => '1', 'vie' => '2', 've' => '2', 'id' => '0',
            'name' => $name, 'size' => (string) filesize($path),
            'upload_file' => new CURLFile($path, 'application/vnd.android.package-archive', $name),
        ],
        CURLOPT_COOKIE => $cookie,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36',
        CURLOPT_TIMEOUT => 180,
    ]);
    $body = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);
    if (!is_string($body) || $body === '') return [false, '', $error !== '' ? $error : '上传请求失败。'];
    $json = json_decode($body, true);
    if (!is_array($json)) return [false, '', '蓝奏云上传返回异常。'];
    if ((int) ($json['zt'] ?? 0) !== 1) return [false, '', (string) ($json['info'] ?? '上传失败。')];
    $id = (string) ($json['text'][0]['id'] ?? '');
    if ($id === '') return [false, '', '上传成功但没有返回文件 ID。'];
    $domain = rtrim((string) ($json['is_newd'] ?? 'https://www.lanzoui.com'), '/');
    return [true, $domain . '/' . $id, '上传成功。'];
}
