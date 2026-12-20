<?php

/**
 * FSSForum：匿名公共聊天。
 *
 * 与站内讨论区不同，这里没有用户表依赖：浏览器访客令牌只用于认出“自己发过的消息”，
 * 展示身份始终是“访客短码 + 来源 IP”。消息、附件、回复、删除事件都落在 social.db。
 * 站务设置单独放在 store/forum/settings.json，避免把匿名频道和登录站点的配置混在一起。
 */

function fchat_cookie_name()
{
    return 'NDF_GUEST';
}

function fchat_guest()
{
    static $guest = null;
    if ($guest !== null) {
        return $guest;
    }
    $raw = isset($_COOKIE[fchat_cookie_name()]) ? (string) $_COOKIE[fchat_cookie_name()] : '';
    if (preg_match('/^[a-f0-9]{32}$/', $raw)) {
        $guest = $raw;
        return $guest;
    }
    try {
        $guest = bin2hex(random_bytes(16));
    } catch (Throwable $e) {
        $guest = md5(uniqid('', true) . mt_rand());
    }
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    @setcookie(fchat_cookie_name(), $guest, time() + 31536000, ND_BASE_URL, '', $secure, true);
    $_COOKIE[fchat_cookie_name()] = $guest;
    return $guest;
}

function fchat_valid_guest($guest)
{
    return is_string($guest) && preg_match('/^[a-f0-9]{32}$/', $guest) ? $guest : '';
}

function fchat_guest_hash($guest = null)
{
    $guest = $guest === null ? fchat_guest() : fchat_valid_guest($guest);
    return hash('sha256', (string) $guest);
}

function fchat_guest_code($guest = null)
{
    $hash = fchat_guest_hash($guest);
    return strtoupper(substr($hash, 0, 4));
}

function fchat_avatar_hue($guest = null)
{
    $hash = fchat_guest_hash($guest);
    return (int) (hexdec(substr($hash, 0, 4)) % 360);
}

function fchat_ip_name($ip)
{
    $ip = trim((string) $ip);
    $packed = $ip !== '' ? @inet_pton($ip) : false;
    if (!is_string($packed)) {
        return 'GUEST';
    }
    return strtoupper(bin2hex($packed));
}

function fchat_profile($guestHash)
{
    $guestHash = (string) $guestHash;
    if (!preg_match('/^[a-f0-9]{64}$/', $guestHash)) {
        return array('name' => '', 'signature' => '');
    }
    // 不在这里做进程级缓存：Workerman 是长驻进程，缓存会让人改完名字后
    // 广播出去的新消息仍显示旧名。单次请求内消息量有限，SQLite 主键查询足够快。
    $row = db_one(social_db(), 'SELECT name, signature FROM forum_chat_guests WHERE guest = ?', array($guestHash));
    return array(
        'name' => $row ? (string) $row['name'] : '',
        'signature' => $row ? (string) $row['signature'] : '',
    );
}

function fchat_profile_save($guest, $name, $signature)
{
    $hash = fchat_guest_hash($guest);
    $name = trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string) $name));
    $signature = trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string) $signature));
    $name = mb_substr($name, 0, 20, 'UTF-8');
    $signature = mb_substr($signature, 0, 80, 'UTF-8');
    if ($name === '' && $signature === '') {
        db_run(social_db(), 'DELETE FROM forum_chat_guests WHERE guest = ?', array($hash));
        return array('name' => '', 'signature' => '');
    }
    db_run(
        social_db(),
        'INSERT OR REPLACE INTO forum_chat_guests(guest, name, signature, created_at, updated_at) VALUES(?, ?, ?, ?, ?)',
        array($hash, $name, $signature, now(), now())
    );
    return array('name' => $name, 'signature' => $signature);
}

function fchat_profile_payload($guestHash, $ip)
{
    $profile = fchat_profile($guestHash);
    $name = trim((string) $profile['name']);
    if ($name === '') {
        $name = fchat_ip_name($ip);
    }
    return array(
        'name' => $name,
        'signature' => (string) $profile['signature'],
        'default_name' => fchat_ip_name($ip),
        'custom_name' => (string) $profile['name'],
        'custom_signature' => (string) $profile['signature'],
    );
}

function fchat_message_author($row)
{
    return fchat_profile_payload((string) $row['guest'], (string) $row['ip']);
}

function fchat_secret()
{
    static $secret = null;
    if ($secret !== null) {
        return $secret;
    }
    $dir = ND_STORE . '/forum';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $file = $dir . '/secret';
    $fp = @fopen($file, 'c+');
    if ($fp) {
        @flock($fp, LOCK_EX);
        $value = trim((string) stream_get_contents($fp));
        if (!preg_match('/^[a-f0-9]{64}$/', $value)) {
            try {
                $value = bin2hex(random_bytes(32));
            } catch (Throwable $e) {
                $value = hash('sha256', uniqid('fssforum', true) . mt_rand());
            }
            rewind($fp);
            ftruncate($fp, 0);
            fwrite($fp, $value);
            fflush($fp);
        }
        @flock($fp, LOCK_UN);
        @fclose($fp);
        @chmod($file, 0600);
        $secret = $value;
        return $secret;
    }
    // store 不可写时退回安装路径派生值，至少保证同一站点前后请求一致。
    $secret = hash('sha256', 'fssforum|' . ND_ROOT . '|' . (defined('ND_PRODUCT') ? ND_PRODUCT : ''));
    return $secret;
}

function fchat_csrf($guest = null)
{
    $guest = $guest === null ? fchat_guest() : (string) $guest;
    return hash_hmac('sha256', (string) $guest, fchat_secret());
}

function fchat_verify_csrf($token, $guest = null)
{
    $known = fchat_csrf($guest);
    return is_string($token) && $token !== '' && hash_equals($known, $token);
}

/* -------------------------------------------------------------------------
 * 站务设置
 * ---------------------------------------------------------------------- */

function fchat_ws_url_normalize($url)
{
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (strlen($url) > 500 || preg_match('/[\x00-\x20\x7F]/', $url)) {
        return '';
    }
    if (!preg_match('#^wss?://[^\s]+$#i', $url)) {
        return '';
    }
    return $url;
}

function fchat_settings_defaults()
{
    return array(
        'max_body' => defined('ND_FORUM_MAX_BODY') ? (int) ND_FORUM_MAX_BODY : 5000,
        'max_file_mb' => defined('ND_FORUM_FILE_MB') ? (int) ND_FORUM_FILE_MB : 64,
        'ws_url' => '',
        'filter_mode' => 'mask',
        'bad_words' => array(),
        'blocked_ext' => array(),
        'block_uploads' => 0,
        'rate_enabled' => 1,
        'send_count' => 8,
        'send_window' => 10,
        'minute_count' => 60,
        'minute_window' => 60,
        'upload_count' => 12,
        'upload_window' => 60,
    );
}

function fchat_settings_file()
{
    return ND_STORE . '/forum/settings.json';
}

function fchat_settings()
{
    if (isset($GLOBALS['__fchat_settings']) && is_array($GLOBALS['__fchat_settings'])) {
        return $GLOBALS['__fchat_settings'];
    }
    $data = fchat_settings_defaults();
    $raw = @file_get_contents(fchat_settings_file());
    if (is_string($raw) && $raw !== '') {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $data = array_merge($data, $json);
        }
    }
    $data['max_body'] = max(20, min(50000, (int) $data['max_body']));
    $data['max_file_mb'] = max(1, min(2048, (int) $data['max_file_mb']));
    $data['ws_url'] = fchat_ws_url_normalize(isset($data['ws_url']) ? $data['ws_url'] : '');
    if (!in_array($data['filter_mode'], array('off', 'block', 'mask'), true)) {
        $data['filter_mode'] = 'mask';
    }
    $data['bad_words'] = is_array($data['bad_words']) ? array_values(array_filter(array_map('strval', $data['bad_words']), 'strlen')) : array();
    $data['blocked_ext'] = is_array($data['blocked_ext']) ? array_values(array_filter(array_map('strval', $data['blocked_ext']), 'strlen')) : array();
    $data['block_uploads'] = empty($data['block_uploads']) ? 0 : 1;
    $data['rate_enabled'] = empty($data['rate_enabled']) ? 0 : 1;
    foreach (array('send_count', 'send_window', 'minute_count', 'minute_window', 'upload_count', 'upload_window') as $key) {
        $min = in_array($key, array('send_window', 'minute_window', 'upload_window'), true) ? 1 : 0;
        $data[$key] = max($min, min(1000, (int) $data[$key]));
    }
    $GLOBALS['__fchat_settings'] = $data;
    return $data;
}

function fchat_setting($key, $default = null)
{
    $data = fchat_settings();
    return array_key_exists($key, $data) ? $data[$key] : $default;
}

function fchat_settings_save($data)
{
    $defaults = fchat_settings_defaults();
    $data = is_array($data) ? array_merge($defaults, $data) : $defaults;
    $data['max_body'] = max(20, min(50000, (int) $data['max_body']));
    $data['max_file_mb'] = max(1, min(2048, (int) $data['max_file_mb']));
    $data['ws_url'] = fchat_ws_url_normalize(isset($data['ws_url']) ? $data['ws_url'] : '');
    if (!in_array($data['filter_mode'], array('off', 'block', 'mask'), true)) {
        $data['filter_mode'] = 'mask';
    }
    $data['bad_words'] = is_array($data['bad_words']) ? array_values(array_unique(array_filter(array_map('strval', $data['bad_words']), 'strlen'))) : array();
    $data['blocked_ext'] = is_array($data['blocked_ext']) ? array_values(array_unique(array_map(function ($v) {
        return strtolower(ltrim(trim((string) $v), '.'));
    }, array_filter($data['blocked_ext'], 'strlen')))) : array();
    $data['block_uploads'] = empty($data['block_uploads']) ? 0 : 1;
    $data['rate_enabled'] = empty($data['rate_enabled']) ? 0 : 1;
    foreach (array('send_count', 'send_window', 'minute_count', 'minute_window', 'upload_count', 'upload_window') as $key) {
        $min = in_array($key, array('send_window', 'minute_window', 'upload_window'), true) ? 1 : 0;
        $data[$key] = max($min, min(1000, (int) $data[$key]));
    }
    $dir = dirname(fchat_settings_file());
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    $tmp = fchat_settings_file() . '.tmp-' . getmypid();
    if (@file_put_contents($tmp, $json) !== false) {
        @chmod($tmp, 0600);
        if (!@rename($tmp, fchat_settings_file())) {
            @unlink(fchat_settings_file());
            @rename($tmp, fchat_settings_file());
        }
    }
    $GLOBALS['__fchat_settings'] = $data;
    return $data;
}

function fchat_settings_from_input($input)
{
    $bad = isset($input['bad_words']) ? $input['bad_words'] : '';
    $ext = isset($input['blocked_ext']) ? $input['blocked_ext'] : '';
    if (is_array($bad)) {
        $bad = implode("\n", array_map('strval', $bad));
    }
    if (is_array($ext)) {
        $ext = implode("\n", array_map('strval', $ext));
    }
    $bad = (string) $bad;
    $ext = (string) $ext;
    $badLines = preg_split('/[\r\n]+/u', $bad);
    $extLines = preg_split('/[\s,，、]+/u', $ext);
    $clean = function ($lines) {
        $out = array();
        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line !== '' && !in_array($line, $out, true)) {
                $out[] = $line;
            }
        }
        return array_slice($out, 0, 500);
    };
    return array(
        'max_body' => isset($input['max_body']) ? (int) $input['max_body'] : 5000,
        'max_file_mb' => isset($input['max_file_mb']) ? (int) $input['max_file_mb'] : 64,
        'ws_url' => isset($input['ws_url']) ? (string) $input['ws_url'] : '',
        'filter_mode' => isset($input['filter_mode']) ? (string) $input['filter_mode'] : 'mask',
        'bad_words' => $clean(is_array($badLines) ? $badLines : array()),
        'blocked_ext' => $clean(is_array($extLines) ? $extLines : array()),
        'block_uploads' => empty($input['block_uploads']) ? 0 : 1,
        'rate_enabled' => empty($input['rate_enabled']) ? 0 : 1,
        'send_count' => isset($input['send_count']) ? (int) $input['send_count'] : 8,
        'send_window' => isset($input['send_window']) ? (int) $input['send_window'] : 10,
        'minute_count' => isset($input['minute_count']) ? (int) $input['minute_count'] : 60,
        'minute_window' => isset($input['minute_window']) ? (int) $input['minute_window'] : 60,
        'upload_count' => isset($input['upload_count']) ? (int) $input['upload_count'] : 12,
        'upload_window' => isset($input['upload_window']) ? (int) $input['upload_window'] : 60,
    );
}

/* -------------------------------------------------------------------------
 * 站务登录
 * ---------------------------------------------------------------------- */

function fchat_admin_logged_in()
{
    if (empty($_SESSION['fchat_admin'])) {
        return false;
    }
    $at = isset($_SESSION['fchat_admin_time']) ? (int) $_SESSION['fchat_admin_time'] : 0;
    if ($at > 0 && time() - $at > 7200) {
        unset($_SESSION['fchat_admin'], $_SESSION['fchat_admin_time']);
        return false;
    }
    return true;
}

function fchat_admin_login($password)
{
    $stored = (string) cfg('admin_password', '');
    $ok = false;
    if ($stored !== '') {
        $ok = pw_verify((string) $password, $stored);
    } else {
        // 极端情况下配置还没建好：仍允许用 InitUser 默认密码进入，登录后必须改密。
        $ok = hash_equals('123456789abcdefgh', (string) $password);
    }
    if (!$ok) {
        return false;
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_regenerate_id(true);
    }
    $_SESSION['fchat_admin'] = 1;
    $_SESSION['fchat_admin_time'] = time();
    return true;
}

function fchat_admin_logout()
{
    unset($_SESSION['fchat_admin'], $_SESSION['fchat_admin_time']);
}

function fchat_admin_require()
{
    if (!fchat_admin_logged_in()) {
        redirect(url('admin'));
    }
}

function fchat_admin_stats()
{
    $db = social_db();
    return array(
        'messages' => (int) db_val($db, 'SELECT COUNT(*) FROM forum_chat_messages WHERE deleted = 0', array(), 0),
        'deleted' => (int) db_val($db, 'SELECT COUNT(*) FROM forum_chat_messages WHERE deleted = 1', array(), 0),
        'attachments' => (int) db_val($db, 'SELECT COUNT(*) FROM forum_chat_attachments', array(), 0),
        'bytes' => (int) db_val($db, 'SELECT COALESCE(SUM(size), 0) FROM forum_chat_attachments', array(), 0),
    );
}

/* -------------------------------------------------------------------------
 * 限流与文本过滤
 * ---------------------------------------------------------------------- */

function fchat_channel_stats($channel)
{
    $channel = (int) $channel;
    if ($channel <= 0) {
        return array('messages' => 0, 'images' => 0, 'files' => 0, 'bytes' => 0);
    }
    $row = db_one(
        social_db(),
        'SELECT COUNT(*) AS messages,
                COALESCE(SUM(CASE WHEN a.is_image = 1 THEN 1 ELSE 0 END), 0) AS images,
                COALESCE(SUM(CASE WHEN a.id > 0 AND a.is_image = 0 THEN 1 ELSE 0 END), 0) AS files,
                COALESCE(SUM(CASE WHEN a.plain_size > 0 THEN a.plain_size ELSE a.size END), 0) AS bytes
         FROM forum_chat_messages m
         LEFT JOIN forum_chat_attachments a ON a.id = m.attachment_id
         WHERE m.deleted = 0 AND m.channel_id = ?',
        array($channel)
    );
    if (!$row) {
        return array('messages' => 0, 'images' => 0, 'files' => 0, 'bytes' => 0);
    }
    return array(
        'messages' => (int) $row['messages'],
        'images' => (int) $row['images'],
        'files' => (int) $row['files'],
        'bytes' => (int) $row['bytes'],
    );
}

function fchat_channel_row($id)
{
    return db_one(social_db(), 'SELECT * FROM forum_chat_channels WHERE id = ?', array((int) $id));
}

function fchat_channel_by_slug($slug)
{
    $slug = strtolower(trim((string) $slug));
    if (!preg_match('/^[a-z0-9]{4,32}$/', $slug)) {
        return null;
    }
    return db_one(social_db(), 'SELECT * FROM forum_chat_channels WHERE slug = ?', array($slug));
}

function fchat_secure_available()
{
    static $available = null;
    if ($available !== null) {
        return $available;
    }
    $available = false;
    if (function_exists('openssl_encrypt') && function_exists('openssl_decrypt') && function_exists('openssl_get_cipher_methods')) {
        $methods = openssl_get_cipher_methods();
        $available = is_array($methods) && in_array('aes-256-gcm', $methods, true);
    }
    return $available;
}

function fchat_secure_key($channel)
{
    if (!is_array($channel) || (int) $channel['secure'] !== 1 || (string) $channel['password'] === '') {
        return '';
    }
    // 安全频道的密钥材料来自频道密码哈希；不保存密码明文。
    return hash('sha256', 'FSSForum|secure-channel|' . (string) $channel['password'], true);
}

function fchat_secure_aad($channel)
{
    return 'FSSForum|secure-channel-aad|' . (int) $channel['id'];
}

function fchat_secure_encrypt($plain, $channel)
{
    $plain = (string) $plain;
    if ($plain === '') {
        return '';
    }
    $key = fchat_secure_key($channel);
    if ($key === '' || !fchat_secure_available()) {
        return false;
    }
    try {
        $nonce = random_bytes(12);
    } catch (Throwable $e) {
        return false;
    }
    $tag = '';
    $cipher = openssl_encrypt(
        $plain,
        'aes-256-gcm',
        $key,
        OPENSSL_RAW_DATA,
        $nonce,
        $tag,
        fchat_secure_aad($channel),
        16
    );
    if ($cipher === false || strlen($tag) !== 16) {
        return false;
    }
    return 'FSSG1:' . base64_encode($nonce . $tag . $cipher);
}

function fchat_secure_decrypt($stored, $channel)
{
    $stored = (string) $stored;
    if ($stored === '' || strpos($stored, 'FSSG1:') !== 0) {
        return $stored;
    }
    $key = fchat_secure_key($channel);
    if ($key === '' || !fchat_secure_available()) {
        return '[安全频道密钥不可用]';
    }
    $raw = base64_decode(substr($stored, 6), true);
    if ($raw === false || strlen($raw) < 28) {
        return '[无法解密的安全消息]';
    }
    $nonce = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain = openssl_decrypt(
        $cipher,
        'aes-256-gcm',
        $key,
        OPENSSL_RAW_DATA,
        $nonce,
        $tag,
        fchat_secure_aad($channel)
    );
    return $plain === false ? '[无法解密的安全消息]' : $plain;
}

function fchat_channel_cached($id)
{
    static $cache = array();
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $cache[$id] = fchat_channel_row($id);
    }
    return $cache[$id];
}

function fchat_message_plain_row($row)
{
    if (!is_array($row)) {
        return $row;
    }
    $channel = fchat_channel_cached(isset($row['channel_id']) ? (int) $row['channel_id'] : 1);
    if (!$channel || (int) $channel['secure'] !== 1) {
        return $row;
    }
    if (isset($row['body'])) {
        $body = (string) $row['body'];
        // FSSG2 是浏览器端加密的新格式：服务端没有密钥，原样返回给前端解密。
        if (strpos($body, 'FSSG2:') === 0) {
            $row['encrypted'] = 1;
            return $row;
        }
        $row['body'] = fchat_secure_decrypt($body, $channel);
        $row['encrypted'] = 0;
    }
    return $row;
}

function fchat_channel_cookie_name()
{
    return 'NDF_CHANNELS';
}

function fchat_channel_cookie_name_for($id)
{
    $id = (int) $id;
    return $id > 0 ? 'NDF_CHANNEL_' . $id : fchat_channel_cookie_name();
}

function fchat_channel_token($channel)
{
    if (!is_array($channel) || (string) $channel['password'] === '') {
        return '';
    }
    return hash_hmac('sha256', 'channel|' . (int) $channel['id'] . '|' . (string) $channel['password'], fchat_secret());
}

function fchat_channel_tokens()
{
    $out = array();
    $add = function ($id, $token) use (&$out) {
        $id = (int) $id;
        $token = (string) $token;
        if ($id > 0 && preg_match('/^[a-f0-9]{64}$/', $token)) {
            if (!isset($out[$id])) {
                $out[$id] = array();
            }
            $out[$id][$token] = true;
        }
    };
    // 旧版把多个频道令牌塞进一个 Cookie，继续读取，兼容升级前已经解锁的浏览器。
    $raw = isset($_COOKIE[fchat_channel_cookie_name()]) ? (string) $_COOKIE[fchat_channel_cookie_name()] : '';
    foreach (explode(',', $raw) as $pair) {
        $pair = trim($pair);
        if ($pair === '' || strpos($pair, ':') === false) {
            continue;
        }
        list($id, $token) = explode(':', $pair, 2);
        $add($id, $token);
    }
    // 服务端 HttpOnly Cookie 和前端兜底 Cookie 都接受；同一频道可能同时存在两个令牌，逐个比较。
    foreach ($_COOKIE as $name => $value) {
        if (!preg_match('/^NDF_CHANNEL_(\d+)(?:_J)?$/', (string) $name, $m)) {
            continue;
        }
        $add($m[1], $value);
    }
    return $out;
}

function fchat_channel_has_access($channel, $token = null)
{
    if (!is_array($channel)) {
        return false;
    }
    if ((string) $channel['password'] === '') {
        return true;
    }
    $expected = fchat_channel_token($channel);
    // 显式传入 token 时只认本次请求携带的凭证，不读 Cookie；页面刷新因此不会自动解锁。
    if ($token !== null) {
        return (string) $token !== '' && hash_equals($expected, (string) $token);
    }
    $tokens = fchat_channel_tokens();
    $id = (int) $channel['id'];
    if (!empty($tokens[$id])) {
        foreach ($tokens[$id] as $token => $unused) {
            if (hash_equals($expected, (string) $token)) {
                return true;
            }
        }
    }
    return false;
}

function fchat_channel_token_verify($channel, $token)
{
    if (!is_array($channel)) {
        return false;
    }
    if ((string) $channel['password'] === '') {
        return true;
    }
    $token = (string) $token;
    return $token !== '' && hash_equals(fchat_channel_token($channel), $token);
}

function fchat_channel_token_set($channel)
{
    if (!is_array($channel) || (string) $channel['password'] === '') {
        return true;
    }
    $id = (int) $channel['id'];
    if ($id <= 0) {
        return false;
    }
    $token = fchat_channel_token($channel);
    $name = fchat_channel_cookie_name_for($id);
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $_COOKIE[$name] = $token;
    // 只做当前浏览器会话的附件资源凭证；页面入口不读它，刷新仍然回到密码页。
    return @setcookie($name, $token, 0, '/', '', $secure, true);
}

function fchat_channel_secure_config(&$channel)
{
    if (!is_array($channel) || !isset($channel['secure']) || (int) $channel['secure'] !== 1) {
        return array('salt' => '', 'iter' => 0);
    }
    $salt = isset($channel['secure_salt']) ? strtolower((string) $channel['secure_salt']) : '';
    $iter = isset($channel['secure_iter']) ? (int) $channel['secure_iter'] : 0;
    if (preg_match('/^[a-f0-9]{32,128}$/', $salt) && $iter >= 10000 && $iter <= 2000000) {
        return array('salt' => $salt, 'iter' => $iter);
    }
    try {
        $salt = bin2hex(random_bytes(16));
    } catch (Throwable $e) {
        $salt = hash('sha256', uniqid('fssforum-salt', true) . mt_rand());
        $salt = substr($salt, 0, 32);
    }
    $iter = 150000;
    db_run(
        social_db(),
        'UPDATE forum_chat_channels SET secure_salt = ?, secure_iter = ? WHERE id = ?',
        array($salt, $iter, (int) $channel['id'])
    );
    $channel['secure_salt'] = $salt;
    $channel['secure_iter'] = $iter;
    return array('salt' => $salt, 'iter' => $iter);
}

function fchat_channel_public($channel)
{
    if (!is_array($channel)) {
        return null;
    }
    $id = (int) $channel['id'];
    $secure = isset($channel['secure']) && (int) $channel['secure'] === 1;
    $secureConfig = $secure ? fchat_channel_secure_config($channel) : array('salt' => '', 'iter' => 0);
    return array(
        'id' => $id,
        'slug' => (string) $channel['slug'],
        'name' => (string) $channel['name'],
        'url' => $id === 1 ? url('home') : url('fchat/channel', array('slug' => (string) $channel['slug'])),
        'has_password' => (string) $channel['password'] !== '',
        'secure' => $secure ? 1 : 0,
        'secure_salt' => (string) $secureConfig['salt'],
        'secure_iter' => (int) $secureConfig['iter'],
        'locked' => !fchat_channel_has_access($channel),
        'message_count' => isset($channel['message_count']) ? (int) $channel['message_count'] : fchat_count($id),
        'last_at' => isset($channel['last_at']) ? (string) $channel['last_at'] : '',
        'created_at' => (string) $channel['created_at'],
    );
}

function fchat_channels($limit = 500)
{
    $limit = max(1, min(500, (int) $limit));
    $rows = db_all(
        social_db(),
        'SELECT c.*, COUNT(m.id) AS message_count, MAX(m.id) AS last_message_id
         FROM forum_chat_channels c
         LEFT JOIN forum_chat_messages m ON m.channel_id = c.id AND m.deleted = 0
         GROUP BY c.id
         ORDER BY CASE WHEN c.id = 1 THEN 0 ELSE 1 END, COALESCE(MAX(m.id), 0) DESC, c.id ASC
         LIMIT ' . $limit
    );
    $out = array();
    foreach ($rows as $row) {
        $out[] = fchat_channel_public($row);
    }
    return $out;
}

function fchat_channel_default()
{
    $row = fchat_channel_row(1);
    if ($row) {
        return $row;
    }
    db_run(
        social_db(),
        'INSERT OR IGNORE INTO forum_chat_channels(id, slug, name, password, created_at, last_at) VALUES(1, ?, ?, ?, ?, ?)',
        array('main', '大厅', '', now(), now())
    );
    return fchat_channel_row(1);
}

function fchat_channel_create($name, $password, &$error = null, $secure = false)
{
    $error = '';
    $secure = !empty($secure);
    $db = social_db();
    $total = (int) db_val($db, 'SELECT COUNT(*) FROM forum_chat_channels', array(), 0);
    if ($total >= 500) {
        $error = '频道数量已达上限';
        return null;
    }
    $name = trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string) $name));
    $name = trim(preg_replace('/\s+/u', ' ', $name));
    $name = mb_substr($name, 0, 24, 'UTF-8');
    if ($name === '') {
        $error = '给频道起个名字';
        return null;
    }
    $password = trim((string) $password);
    if ($secure && $password === '') {
        $error = '安全频道必须设置进群密码';
        return null;
    }
    if ($password !== '') {
        $len = mb_strlen($password, 'UTF-8');
        if ($len < 4) {
            $error = '密码至少 4 位；留空就是公开频道';
            return null;
        }
        if ($len > 64) {
            $error = '频道密码最多 64 位';
            return null;
        }
    }
    $slug = '';
    for ($i = 0; $i < 5; $i++) {
        try {
            $candidate = bin2hex(random_bytes(6));
        } catch (Throwable $e) {
            $candidate = substr(md5(uniqid('', true) . mt_rand()), 0, 12);
        }
        if (!db_one($db, 'SELECT id FROM forum_chat_channels WHERE slug = ?', array($candidate))) {
            $slug = $candidate;
            break;
        }
    }
    if ($slug === '') {
        $error = '频道创建失败，请重试';
        return null;
    }
    $hash = $password === '' ? '' : pw_hash($password);
    $secureFlag = $secure ? 1 : 0;
    $secureSalt = '';
    $secureIter = 0;
    if ($secure) {
        try {
            $secureSalt = bin2hex(random_bytes(16));
        } catch (Throwable $e) {
            $secureSalt = substr(hash('sha256', uniqid('fssforum-salt', true) . mt_rand()), 0, 32);
        }
        $secureIter = 150000;
    }
    $id = (int) db_tx($db, function () use ($db, $slug, $name, $hash, $secureFlag, $secureSalt, $secureIter) {
        db_run(
            $db,
            'INSERT INTO forum_chat_channels(slug, name, password, secure, secure_salt, secure_iter, created_at, last_at) VALUES(?, ?, ?, ?, ?, ?, ?, ?)',
            array($slug, $name, $hash, $secureFlag, $secureSalt, $secureIter, now(), now())
        );
        return (int) $db->lastInsertRowID();
    });
    return fchat_channel_row($id);
}

function fchat_channel_setting_keys()
{
    return array(
        'max_body', 'max_file_mb', 'filter_mode', 'bad_words', 'blocked_ext', 'block_uploads',
        'rate_enabled', 'send_count', 'send_window', 'minute_count', 'minute_window', 'upload_count', 'upload_window'
    );
}

/**
 * 分频道覆盖配置。use_global=1 时所有项目都继承全站设置；否则保存独立配置。
 * 历史版本只在这里存限流字段，新版本兼容读取并默认继承缺失项。
 */
function fchat_channel_settings_normalize($data, $settings = null)
{
    $settings = is_array($settings) ? $settings : fchat_settings();
    $base = array('use_global' => 1);
    foreach (fchat_channel_setting_keys() as $key) {
        $base[$key] = isset($settings[$key]) ? $settings[$key] : '';
    }
    $data = is_array($data) ? array_merge($base, $data) : $base;
    $out = array(
        'use_global' => empty($data['use_global']) ? 0 : 1,
        'max_body' => max(20, min(50000, (int) $data['max_body'])),
        'max_file_mb' => max(1, min(2048, (int) $data['max_file_mb'])),
        'filter_mode' => in_array($data['filter_mode'], array('off', 'block', 'mask'), true) ? (string) $data['filter_mode'] : 'mask',
        'block_uploads' => empty($data['block_uploads']) ? 0 : 1,
        'rate_enabled' => empty($data['rate_enabled']) ? 0 : 1,
    );
    $bad = $data['bad_words'];
    if (is_string($bad)) {
        $bad = preg_split('/[\r\n]+/u', $bad);
    }
    $bad = is_array($bad) ? array_values(array_unique(array_filter(array_map('strval', $bad), 'strlen'))) : array();
    $out['bad_words'] = array_slice($bad, 0, 500);
    $ext = $data['blocked_ext'];
    if (is_string($ext)) {
        $ext = preg_split('/[\s,，、]+/u', $ext);
    }
    $ext = is_array($ext) ? array_values(array_unique(array_map(function ($v) {
        return strtolower(ltrim(trim((string) $v), '.'));
    }, array_filter($ext, 'strlen')))) : array();
    $out['blocked_ext'] = array_slice(array_values(array_filter($ext, 'strlen')), 0, 500);
    foreach (array('send_count', 'minute_count', 'upload_count') as $key) {
        $out[$key] = max(0, min(1000, (int) $data[$key]));
    }
    foreach (array('send_window', 'minute_window', 'upload_window') as $key) {
        $out[$key] = max(1, min(1000, (int) $data[$key]));
    }
    return $out;
}

function fchat_channel_settings_raw($channel, $settings = null)
{
    $settings = is_array($settings) ? $settings : fchat_settings();
    if (!is_array($channel)) {
        $channel = fchat_channel_row((int) $channel);
    }
    $raw = is_array($channel) && isset($channel['limits_json']) ? (string) $channel['limits_json'] : '';
    $data = $raw !== '' ? json_decode($raw, true) : null;
    return fchat_channel_settings_normalize($data, $settings);
}

function fchat_channel_settings($channel, $settings = null)
{
    $settings = is_array($settings) ? $settings : fchat_settings();
    $channelSettings = fchat_channel_settings_raw($channel, $settings);
    if (!empty($channelSettings['use_global'])) {
        foreach (fchat_channel_setting_keys() as $key) {
            $channelSettings[$key] = isset($settings[$key]) ? $settings[$key] : '';
        }
        $channelSettings['use_global'] = 1;
    }
    return $channelSettings;
}

function fchat_rate($key, $limit, $window)
{
    $limit = (int) $limit;
    if ($limit <= 0) {
        // 0 表示不限流：不创建计数文件，也不清理旧文件。
        return true;
    }
    $window = max(1, (int) $window);
    $dir = ND_STORE . '/forum/rate';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $file = $dir . '/' . sha1((string) $key) . '.json';
    $fp = @fopen($file, 'c+');
    if (!$fp) {
        return true;
    }
    if (!@flock($fp, LOCK_EX)) {
        @fclose($fp);
        return true;
    }
    $raw = stream_get_contents($fp);
    $arr = json_decode((string) $raw, true);
    if (!is_array($arr)) {
        $arr = array();
    }
    $now = microtime(true);
    $keep = array();
    foreach ($arr as $t) {
        if (is_numeric($t) && (float) $t > $now - $window) {
            $keep[] = (float) $t;
        }
    }
    if (count($keep) >= $limit) {
        @flock($fp, LOCK_UN);
        @fclose($fp);
        return false;
    }
    $keep[] = $now;
    rewind($fp);
    ftruncate($fp, 0);
    fwrite($fp, json_encode($keep));
    fflush($fp);
    @flock($fp, LOCK_UN);
    @fclose($fp);
    return true;
}

function fchat_rate_send($ip, $channel = 1)
{
    $channelId = is_array($channel) && isset($channel['id']) ? (int) $channel['id'] : (int) $channel;
    $limits = fchat_channel_settings($channel);
    if (empty($limits['rate_enabled'])) {
        return true;
    }
    $ip = (string) $ip;
    $scope = 'send:c' . max(1, $channelId) . ':';
    return fchat_rate($scope . $ip, (int) $limits['send_count'], (int) $limits['send_window'])
        && fchat_rate('send-minute:c' . max(1, $channelId) . ':' . $ip, (int) $limits['minute_count'], (int) $limits['minute_window']);
}

function fchat_rate_upload($ip, $channel = 1)
{
    $channelId = is_array($channel) && isset($channel['id']) ? (int) $channel['id'] : (int) $channel;
    $limits = fchat_channel_settings($channel);
    if (empty($limits['rate_enabled'])) {
        return true;
    }
    return fchat_rate('upload:c' . max(1, $channelId) . ':' . (string) $ip, (int) $limits['upload_count'], (int) $limits['upload_window']);
}

function fchat_filter_apply($body, $settings = null)
{
    $s = is_array($settings) ? $settings : fchat_settings();
    if ($s['filter_mode'] === 'off' || !$s['bad_words']) {
        return array((string) $body, '');
    }
    $body = (string) $body;
    foreach ($s['bad_words'] as $word) {
        $word = (string) $word;
        if ($word === '') {
            continue;
        }
        $pos = mb_stripos($body, $word, 0, 'UTF-8');
        if ($pos === false) {
            continue;
        }
        if ($s['filter_mode'] === 'block') {
            return array($body, $word);
        }
        $replace = str_repeat('＊', max(1, mb_strlen($word, 'UTF-8')));
        $offset = 0;
        while (($pos = mb_stripos($body, $word, $offset, 'UTF-8')) !== false) {
            $body = mb_substr($body, 0, $pos, 'UTF-8') . $replace . mb_substr($body, $pos + mb_strlen($word, 'UTF-8'), null, 'UTF-8');
            $offset = $pos + mb_strlen($replace, 'UTF-8');
        }
    }
    return array($body, '');
}

/* -------------------------------------------------------------------------
 * 文件与附件
 * ---------------------------------------------------------------------- */

function fchat_clean_name($name)
{
    $name = str_replace('\\', '/', (string) $name);
    $name = basename($name);
    $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name);
    $name = trim($name);
    if ($name === '' || $name === '.' || $name === '..') {
        $name = 'file';
    }
    if (mb_strlen($name, 'UTF-8') > 160) {
        $name = mb_substr($name, 0, 160, 'UTF-8');
    }
    return $name;
}

function fchat_mime_allowed($mime, $name, $settings = null)
{
    // 默认不拒绝危险扩展名；管理员在 /admin 配置后才生效。
    $s = is_array($settings) ? $settings : fchat_settings();
    $blocked = isset($s['blocked_ext']) && is_array($s['blocked_ext']) ? $s['blocked_ext'] : array();
    if (!$blocked) {
        return true;
    }
    $ext = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
    $base = strtolower(basename((string) $name));
    foreach ($blocked as $item) {
        $item = strtolower(ltrim(trim((string) $item), '.'));
        if ($item !== '' && ($item === $ext || $item === $base)) {
            return false;
        }
    }
    return true;
}

function fchat_file_dir()
{
    return ND_STORE . '/forum/files';
}

function fchat_thumb_dir()
{
    return ND_STORE . '/forum/thumbs';
}

function fchat_file_path($hash)
{
    $hash = (string) $hash;
    if (!preg_match('/^[a-f0-9]{64}$/', $hash)) {
        return '';
    }
    return fchat_file_dir() . '/' . substr($hash, 0, 2) . '/' . $hash;
}

function fchat_thumb_path($hash)
{
    $hash = (string) $hash;
    if (!preg_match('/^[a-f0-9]{64}$/', $hash)) {
        return '';
    }
    return fchat_thumb_dir() . '/' . substr($hash, 0, 2) . '/' . $hash . '.jpg';
}

function fchat_thumb_build($src, $hash, $mime, $width, $height)
{
    if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg') || $width <= 0 || $height <= 0) {
        return false;
    }
    if ($width * $height > 24000000) {
        return false;
    }
    $max = 720;
    $scale = min(1, $max / max($width, $height));
    $nw = max(1, (int) round($width * $scale));
    $nh = max(1, (int) round($height * $scale));
    $im = null;
    if (function_exists('imagecreatefromstring')) {
        $bytes = @file_get_contents($src);
        if ($bytes !== false) {
            $im = @imagecreatefromstring($bytes);
        }
    }
    if (!$im) {
        return false;
    }
    $out = imagecreatetruecolor($nw, $nh);
    if (!$out) {
        imagedestroy($im);
        return false;
    }
    $paper = imagecolorallocate($out, 247, 241, 231);
    imagefilledrectangle($out, 0, 0, $nw, $nh, $paper);
    imagecopyresampled($out, $im, 0, 0, 0, 0, $nw, $nh, $width, $height);
    $path = fchat_thumb_path($hash);
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $ok = @imagejpeg($out, $path, 82);
    imagedestroy($out);
    imagedestroy($im);
    if ($ok) {
        @chmod($path, 0644);
    }
    return (bool) $ok;
}

function fchat_ini_bytes($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return 0;
    }
    $unit = strtolower(substr($value, -1));
    $number = (float) $value;
    if ($unit === 'g') {
        $number *= 1024 * 1024 * 1024;
    } elseif ($unit === 'm') {
        $number *= 1024 * 1024;
    } elseif ($unit === 'k') {
        $number *= 1024;
    } elseif (!preg_match('/^\d+$/', $value)) {
        return 0;
    }
    return (int) $number;
}

function fchat_upload_chunk_size()
{
    // 单片预留 multipart 边界和表单字段开销；服务器限制很小时自动降到 16 KB。
    $limits = array();
    $upload = fchat_ini_bytes(ini_get('upload_max_filesize'));
    $post = fchat_ini_bytes(ini_get('post_max_size'));
    if ($upload > 0) {
        $limits[] = $upload;
    }
    if ($post > 0) {
        $limits[] = $post;
    }
    $limit = $limits ? min($limits) : 2097152;
    $chunk = (int) floor($limit * 0.6);
    if ($chunk > 4194304) {
        $chunk = 4194304;
    }
    if ($chunk < 4096) {
        $chunk = 4096;
    }
    return (int) (floor($chunk / 4096) * 4096);
}

function fchat_chunk_root()
{
    return ND_STORE . '/forum/chunks';
}

function fchat_chunk_dir($id)
{
    $id = strtolower((string) $id);
    if (!preg_match('/^[a-f0-9]{32}$/', $id)) {
        return '';
    }
    return fchat_chunk_root() . '/' . $id;
}

function fchat_rmtree($dir)
{
    $dir = (string) $dir;
    if ($dir === '' || !is_dir($dir)) {
        return;
    }
    $items = @scandir($dir);
    if (!is_array($items)) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . '/' . $item;
        if (is_link($path) || is_file($path)) {
            @unlink($path);
        } elseif (is_dir($path)) {
            fchat_rmtree($path);
        }
    }
    @rmdir($dir);
}

function fchat_chunk_cleanup($ttl = 3600)
{
    $root = fchat_chunk_root();
    if (!is_dir($root)) {
        return;
    }
    $now = time();
    $items = @scandir($root);
    if (!is_array($items)) {
        return;
    }
    foreach ($items as $item) {
        if (!preg_match('/^[a-f0-9]{32}$/', $item)) {
            continue;
        }
        $dir = $root . '/' . $item;
        if (!is_dir($dir)) {
            continue;
        }
        $mtime = @filemtime($dir);
        if ($mtime === false || $now - (int) $mtime > $ttl) {
            fchat_rmtree($dir);
        }
    }
}

function fchat_chunk_meta_read($dir)
{
    $file = $dir . '/meta.json';
    if (!is_file($file)) {
        return null;
    }
    $raw = @file_get_contents($file);
    if (!is_string($raw) || $raw === '') {
        return null;
    }
    $meta = json_decode($raw, true);
    return is_array($meta) ? $meta : null;
}

function fchat_chunk_meta_write($dir, $meta)
{
    $raw = json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return is_string($raw) && @file_put_contents($dir . '/meta.json', $raw, LOCK_EX) !== false;
}

function fchat_chunk_receive($id, $guest, $index, $total, $declaredSize, $name, $tmp, &$error, &$status, &$done, $encrypted = 0, $mime = '', $plainSize = 0, $channel = null)
{
    $error = '';
    $status = 422;
    $done = false;
    $dir = fchat_chunk_dir($id);
    if ($dir === '') {
        $error = '上传会话无效，请刷新后重试';
        $status = 400;
        return null;
    }

    $s = fchat_channel_settings($channel);
    $encrypted = !empty($encrypted) ? 1 : 0;
    $max = (int) $s['max_file_mb'] * 1024 * 1024;
    $limit = $max + ($encrypted ? 1048576 : 0);
    $plainSize = (int) $plainSize;
    $total = (int) $total;
    $index = (int) $index;
    $declaredSize = (int) $declaredSize;
    if ($total < 1 || $total > 8192 || $index < 0 || $index >= $total) {
        $error = '分片参数无效';
        $status = 422;
        return null;
    }
    if ($declaredSize <= 0 || $declaredSize > $limit || ($encrypted && ($plainSize <= 0 || $plainSize > $max))) {
        $error = '单个文件最大 ' . (int) $s['max_file_mb'] . ' MB';
        $status = 413;
        return null;
    }

    if ($index === 0) {
        if (is_dir($dir)) {
            fchat_rmtree($dir);
        }
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            $error = '无法创建临时目录';
            $status = 500;
            return null;
        }
        $meta = array(
            'guest' => (string) $guest,
            'name' => fchat_clean_name($name),
            'size' => $declaredSize,
            'total' => $total,
            'encrypted' => $encrypted,
            'mime' => (string) $mime,
            'plain_size' => $plainSize,
            'created_at' => time(),
        );
        if (!fchat_chunk_meta_write($dir, $meta)) {
            fchat_rmtree($dir);
            $error = '无法写入上传会话';
            $status = 500;
            return null;
        }
    } else {
        $meta = fchat_chunk_meta_read($dir);
        if (!$meta) {
            $error = '上传会话已过期，请重新上传';
            $status = 410;
            return null;
        }
        if (!hash_equals((string) $meta['guest'], (string) $guest)) {
            $error = '上传会话不属于当前访客';
            $status = 403;
            return null;
        }
        if ((int) $meta['total'] !== $total || (int) $meta['size'] !== $declaredSize) {
            $error = '上传会话参数不一致';
            $status = 422;
            return null;
        }
        $name = (string) $meta['name'];
        $encrypted = !empty($meta['encrypted']) ? 1 : 0;
        $mime = isset($meta['mime']) ? (string) $meta['mime'] : '';
        $plainSize = isset($meta['plain_size']) ? (int) $meta['plain_size'] : 0;
    }

    $part = $dir . '/' . sprintf('%06d', $index) . '.part';
    $moved = is_uploaded_file($tmp) ? @move_uploaded_file($tmp, $part) : @copy($tmp, $part);
    if (!$moved) {
        $error = '分片写入失败，请重试';
        $status = 500;
        return null;
    }
    @chmod($part, 0644);
    @touch($dir);

    if ($index < $total - 1) {
        return null;
    }

    // 最后一片到齐后再合并，合并和校验都在临时目录里完成。
    $assembled = $dir . '/assembled.tmp';
    $out = @fopen($assembled, 'wb');
    if (!$out) {
        fchat_rmtree($dir);
        $error = '无法合并分片';
        $status = 500;
        return null;
    }
    $written = 0;
    for ($i = 0; $i < $total; $i++) {
        $piece = $dir . '/' . sprintf('%06d', $i) . '.part';
        if (!is_file($piece)) {
            fclose($out);
            fchat_rmtree($dir);
            $error = '分片不完整，请重新上传';
            $status = 422;
            return null;
        }
        $in = @fopen($piece, 'rb');
        if (!$in) {
            fclose($out);
            fchat_rmtree($dir);
            $error = '读取分片失败，请重新上传';
            $status = 500;
            return null;
        }
        while (!feof($in)) {
            $buf = fread($in, 1048576);
            if ($buf === false) {
                break;
            }
            if ($buf !== '' && fwrite($out, $buf) === false) {
                fclose($in);
                fclose($out);
                fchat_rmtree($dir);
                $error = '写入合并文件失败';
                $status = 500;
                return null;
            }
            $written += strlen($buf);
        }
        fclose($in);
    }
    fclose($out);

    if ($written !== $declaredSize || @filesize($assembled) !== $declaredSize) {
        fchat_rmtree($dir);
        $error = '文件大小与声明不一致，请重新上传';
        $status = 422;
        return null;
    }

    if (!$encrypted) {
        $mime = 'application/octet-stream';
        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->file($assembled);
            if (is_string($detected) && $detected !== '') {
                $mime = $detected;
            }
        }
    }
    $row = fchat_store_upload($assembled, (string) $meta['name'], $mime, $encrypted, (int) $meta['plain_size'], $s);
    fchat_rmtree($dir);
    if (!$row) {
        $error = '不支持这种文件，或文件已损坏';
        $status = 415;
        return null;
    }
    $done = true;
    return $row;
}

function fchat_store_upload($tmp, $name, $mime, $encrypted = 0, $plainSize = 0, $settings = null)
{
    if (!is_file($tmp)) {
        return null;
    }
    $s = is_array($settings) ? $settings : fchat_settings();
    if (!empty($s['block_uploads'])) {
        return null;
    }
    $name = fchat_clean_name($name);
    $mime = strtolower(trim((string) $mime));
    if ($mime === '') {
        $mime = 'application/octet-stream';
    }
    if (!fchat_mime_allowed($mime, $name, $s)) {
        return null;
    }
    $encrypted = !empty($encrypted) ? 1 : 0;
    $plainSize = (int) $plainSize;
    $size = (int) @filesize($tmp);
    $max = (int) $s['max_file_mb'];
    if ($size <= 0 || $size > $max * 1024 * 1024 + ($encrypted ? 1048576 : 0) || ($encrypted && ($plainSize <= 0 || $plainSize > $max * 1024 * 1024))) {
        return null;
    }
    if ($encrypted) {
        $head = @file_get_contents($tmp, false, null, 0, 5);
        if (!is_string($head) || $head !== 'FSSF1') {
            return null;
        }
    }
    $hash = @hash_file('sha256', $tmp);
    if (!$hash) {
        return null;
    }
    $dest = fchat_file_path($hash);
    $dir = dirname($dest);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $moved = false;
    if (!is_file($dest)) {
        if (is_uploaded_file($tmp)) {
            $moved = @move_uploaded_file($tmp, $dest);
        } else {
            $moved = @rename($tmp, $dest);
        }
        if (!$moved) {
            $moved = @copy($tmp, $dest);
            if ($moved) {
                @unlink($tmp);
            }
        }
    } else {
        @unlink($tmp);
        $moved = true;
    }
    if (!$moved) {
        return null;
    }
    @chmod($dest, 0644);

    $width = 0;
    $height = 0;
    $isImage = 0;
    if ($encrypted) {
        // 加密后的图片没有服务端缩略图，is_image 只用于前端选择预览方式。
        $isImage = strpos($mime, 'image/') === 0 && $mime !== 'image/svg+xml' ? 1 : 0;
    } elseif (strpos($mime, 'image/') === 0 && $mime !== 'image/svg+xml') {
        $info = @getimagesize($dest);
        if ($info) {
            $width = (int) $info[0];
            $height = (int) $info[1];
            $isImage = 1;
            if (strpos($mime, 'gif') === false) {
                fchat_thumb_build($dest, $hash, $mime, $width, $height);
            }
        }
    }

    $db = social_db();
    db_run(
        $db,
        'INSERT INTO forum_chat_attachments(hash, name, mime, size, width, height, is_image, encrypted, plain_size, created_at) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        array($hash, $name, $mime, $size, $width, $height, $isImage, $encrypted, $plainSize, now())
    );
    return fchat_attachment_row((int) $db->lastInsertRowID());
}

function fchat_attachment_row($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    return db_one(social_db(), 'SELECT * FROM forum_chat_attachments WHERE id = ?', array($id));
}

function fchat_attachment_channel($id)
{
    $row = db_one(social_db(), 'SELECT channel_id FROM forum_chat_messages WHERE attachment_id = ? ORDER BY id LIMIT 1', array((int) $id));
    return $row ? (int) $row['channel_id'] : 0;
}

function fchat_attachment_access($id)
{
    $channelId = fchat_attachment_channel($id);
    if ($channelId <= 0) {
        return true;
    }
    $token = '';
    if (!empty($_SERVER['HTTP_X_FCHANNEL_TOKEN'])) {
        $token = (string) $_SERVER['HTTP_X_FCHANNEL_TOKEN'];
    } elseif (isset($_GET['fct'])) {
        $token = (string) $_GET['fct'];
    }
    return fchat_channel_has_access(fchat_channel_row($channelId), $token !== '' ? $token : null);
}

function fchat_attachment_payload($att)
{
    if (!$att) {
        return null;
    }
    $id = (int) $att['id'];
    $isImage = (int) $att['is_image'] === 1;
    return array(
        'id' => $id,
        'name' => (string) $att['name'],
        'mime' => (string) $att['mime'],
        'size' => (int) (isset($att['plain_size']) && (int) $att['plain_size'] > 0 ? $att['plain_size'] : $att['size']),
        'size_text' => fmt_size((int) (isset($att['plain_size']) && (int) $att['plain_size'] > 0 ? $att['plain_size'] : $att['size'])),
        'width' => (int) $att['width'],
        'height' => (int) $att['height'],
        'is_image' => $isImage ? 1 : 0,
        'encrypted' => !empty($att['encrypted']) ? 1 : 0,
        'url' => url('fchat/attachment', array('id' => $id)),
        'thumb' => ($isImage && empty($att['encrypted'])) ? url('fchat/thumb', array('id' => $id)) : '',
        'download' => url('fchat/download', array('id' => $id)),
    );
}

/* -------------------------------------------------------------------------
 * 消息展示
 * ---------------------------------------------------------------------- */

function fchat_linkify($text)
{
    $text = (string) $text;
    $parts = preg_split('~(https?://[^\s<>"\']+)~i', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false) {
        return e($text);
    }
    $out = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        if (preg_match('~^https?://~i', $part) && filter_var($part, FILTER_VALIDATE_URL)) {
            $out .= '<a class="fc-link" href="' . e($part) . '" target="_blank" rel="noopener noreferrer nofollow">' . e($part) . '</a>';
        } else {
            $out .= e($part);
        }
    }
    return $out;
}

function fchat_body_html($body)
{
    return nl2br(fchat_linkify((string) $body), false);
}

function fchat_reply_payload($row)
{
    if (!$row) {
        return null;
    }
    $deleted = (int) $row['deleted'] === 1;
    $encrypted = !empty($row['encrypted']) ? 1 : 0;
    $body = $deleted ? '' : (string) $row['body'];
    if (!$encrypted) {
        $body = trim(preg_replace('/\s+/u', ' ', $body));
        if (mb_strlen($body, 'UTF-8') > 140) {
            $body = mb_substr($body, 0, 140, 'UTF-8') . '…';
        }
    }
    $author = fchat_message_author($row);
    return array(
        'id' => (int) $row['id'],
        'guest' => strtoupper(substr((string) $row['guest'], 0, 4)),
        'name' => $author['name'],
        'signature' => $author['signature'],
        'ip' => (string) $row['ip'],
        'body' => $body,
        'encrypted' => $encrypted,
        'deleted' => $deleted ? 1 : 0,
        'attachment' => (int) $row['attachment_id'] > 0 ? '附件' : '',
        'created_ago' => time_ago((string) $row['created_at']),
    );
}

function fchat_payload_decorated($m)
{
    if (!$m) {
        return null;
    }
    $hash = (string) $m['guest'];
    $author = fchat_message_author($m);
    return array(
        'id' => (int) $m['id'],
        'channel_id' => isset($m['channel_id']) ? (int) $m['channel_id'] : 1,
        'guest' => strtoupper(substr($hash, 0, 4)),
        'name' => $author['name'],
        'signature' => $author['signature'],
        'avatar_hue' => (int) (hexdec(substr($hash, 0, 4)) % 360),
        'body' => (string) $m['body'],
        'body_html' => isset($m['body_html']) ? (string) $m['body_html'] : fchat_body_html((string) $m['body']),
        'encrypted' => !empty($m['encrypted']) ? 1 : 0,
        'ip' => (string) $m['ip'],
        'created_at' => (string) $m['created_at'],
        'created_ago' => time_ago((string) $m['created_at']),
        'attachment' => isset($m['attachment_payload']) ? $m['attachment_payload'] : null,
        'reply_id' => isset($m['reply_to']) ? (int) $m['reply_to'] : 0,
        'reply' => isset($m['reply_payload']) ? $m['reply_payload'] : null,
    );
}

function fchat_payload($row)
{
    if (!$row) {
        return null;
    }
    $rows = fchat_decorate(array($row));
    return fchat_payload_decorated($rows[0]);
}

function fchat_decorate($rows)
{
    $attIds = array();
    $replyIds = array();
    foreach ($rows as $__rowIndex => $__row) {
        $rows[$__rowIndex] = fchat_message_plain_row($__row);
    }
    unset($__rowIndex, $__row);
    foreach ($rows as $row) {
        $id = (int) $row['attachment_id'];
        if ($id > 0) {
            $attIds[$id] = true;
        }
        $rid = isset($row['reply_to']) ? (int) $row['reply_to'] : 0;
        if ($rid > 0) {
            $replyIds[$rid] = true;
        }
    }
    $attachments = array();
    if ($attIds) {
        $list = array_keys($attIds);
        $marks = implode(',', array_fill(0, count($list), '?'));
        foreach (db_all(social_db(), 'SELECT * FROM forum_chat_attachments WHERE id IN (' . $marks . ')', $list) as $att) {
            $attachments[(int) $att['id']] = $att;
        }
    }
    $replies = array();
    if ($replyIds) {
        $list = array_keys($replyIds);
        $marks = implode(',', array_fill(0, count($list), '?'));
        foreach (db_all(social_db(), 'SELECT * FROM forum_chat_messages WHERE id IN (' . $marks . ')', $list) as $rep) {
            $replies[(int) $rep['id']] = fchat_message_plain_row($rep);
        }
    }
    $out = array();
    foreach ($rows as $row) {
        $aid = (int) $row['attachment_id'];
        $row['attachment_payload'] = $aid > 0 && isset($attachments[$aid]) ? fchat_attachment_payload($attachments[$aid]) : null;
        $row['body_html'] = !empty($row['encrypted']) ? '' : fchat_body_html((string) $row['body']);
        $rid = isset($row['reply_to']) ? (int) $row['reply_to'] : 0;
        $row['reply_payload'] = $rid > 0 && isset($replies[$rid]) ? fchat_reply_payload($replies[$rid]) : null;
        $out[] = $row;
    }
    return $out;
}

function fchat_latest($limit = 40, $channel = 1)
{
    $limit = max(1, min(200, (int) $limit));
    $channel = (int) $channel;
    if ($channel > 0) {
        $rows = db_all(social_db(), 'SELECT * FROM forum_chat_messages WHERE deleted = 0 AND channel_id = ? ORDER BY id DESC LIMIT ' . $limit, array($channel));
    } else {
        $rows = db_all(social_db(), 'SELECT * FROM forum_chat_messages WHERE deleted = 0 ORDER BY id DESC LIMIT ' . $limit);
    }
    $rows = array_reverse($rows);
    return fchat_decorate($rows);
}

function fchat_after($afterId, $limit = 100, $channel = 1)
{
    $limit = max(1, min(200, (int) $limit));
    $channel = (int) $channel;
    if ($channel > 0) {
        $rows = db_all(
            social_db(),
            'SELECT * FROM forum_chat_messages WHERE deleted = 0 AND channel_id = ? AND id > ? ORDER BY id ASC LIMIT ' . $limit,
            array($channel, (int) $afterId)
        );
    } else {
        $rows = db_all(
            social_db(),
            'SELECT * FROM forum_chat_messages WHERE deleted = 0 AND id > ? ORDER BY id ASC LIMIT ' . $limit,
            array((int) $afterId)
        );
    }
    return fchat_decorate($rows);
}

function fchat_before($beforeId, $limit = 50, $channel = 1)
{
    $limit = max(1, min(120, (int) $limit));
    $channel = (int) $channel;
    if ($channel > 0) {
        $rows = db_all(
            social_db(),
            'SELECT * FROM forum_chat_messages WHERE deleted = 0 AND channel_id = ? AND id < ? ORDER BY id DESC LIMIT ' . $limit,
            array($channel, (int) $beforeId)
        );
    } else {
        $rows = db_all(
            social_db(),
            'SELECT * FROM forum_chat_messages WHERE deleted = 0 AND id < ? ORDER BY id DESC LIMIT ' . $limit,
            array((int) $beforeId)
        );
    }
    $rows = array_reverse($rows);
    return fchat_decorate($rows);
}

function fchat_row($id)
{
    return db_one(social_db(), 'SELECT * FROM forum_chat_messages WHERE id = ?', array((int) $id));
}

function fchat_send($body, $ip, $ua, $attachmentId, $guest = null, $replyTo = 0, &$error = null, $channel = 1)
{
    $error = '';
    $settings = fchat_settings();
    $body = str_replace(array("\r\n", "\r"), "\n", (string) $body);
    $body = rtrim($body);
    $attachmentId = (int) $attachmentId;
    $channel = (int) $channel;
    if ($channel <= 0) {
        $channel = 1;
    }
    $channelRow = fchat_channel_row($channel);
    if (!$channelRow) {
        $error = '频道不存在';
        return 0;
    }
    $isSecure = (int) $channelRow['secure'] === 1;
    $channelSettings = fchat_channel_settings($channelRow, $settings);
    if ($body === '' && $attachmentId <= 0) {
        $error = '写点什么，或者带一个文件';
        return 0;
    }
    if ($isSecure) {
        // 安全频道的正文只能由浏览器加密后提交，服务端不再接触明文或密钥。
        if ($body !== '' && strpos($body, 'FSSG2:') !== 0) {
            $error = '安全频道消息必须由浏览器加密后发送，请刷新页面重试';
            return 0;
        }
        $maxCipher = max(20000, (int) $channelSettings['max_body'] * 8 + 512);
        if (mb_strlen($body, 'UTF-8') > $maxCipher) {
            $error = '加密后的消息过长，请缩短正文';
            return 0;
        }
    } else {
        if (mb_strlen($body, 'UTF-8') > (int) $channelSettings['max_body']) {
            $error = '单条消息最多 ' . (int) $channelSettings['max_body'] . ' 字';
            return 0;
        }
        list($filtered, $hit) = fchat_filter_apply($body, $channelSettings);
        if ($hit !== '' && $channelSettings['filter_mode'] === 'block') {
            $error = '内容包含违禁词，请修改后再发';
            return 0;
        }
        $body = $filtered;
    }
    if ($attachmentId > 0 && !fchat_attachment_row($attachmentId)) {
        $attachmentId = 0;
        if (trim($body) === '') {
            $error = '附件已失效，请重新上传';
            return 0;
        }
    }
    $replyTo = (int) $replyTo;
    if ($replyTo > 0) {
        $reply = fchat_row($replyTo);
        if (!$reply || (int) $reply['deleted'] === 1 || (int) $reply['channel_id'] !== $channel) {
            $replyTo = 0;
        }
    }
    $guest = $guest === null ? fchat_guest() : fchat_valid_guest($guest);
    $hash = fchat_guest_hash($guest);
    $ip = mb_substr((string) $ip, 0, 80, 'UTF-8');
    $ua = mb_substr((string) $ua, 0, 255, 'UTF-8');
    $storedBody = $body;
    $db = social_db();
    $id = (int) db_tx($db, function () use ($db, $hash, $storedBody, $ip, $ua, $attachmentId, $replyTo, $channel) {
        db_run(
            $db,
            'INSERT INTO forum_chat_messages(channel_id, guest, body, ip, ua, attachment_id, reply_to, created_at) VALUES(?, ?, ?, ?, ?, ?, ?, ?)',
            array($channel, $hash, $storedBody, $ip, $ua, $attachmentId, $replyTo, now())
        );
        db_run($db, 'UPDATE forum_chat_channels SET last_at = ? WHERE id = ?', array(now(), $channel));
        return (int) $db->lastInsertRowID();
    });
    return $id;
}

function fchat_delete($id, $guest = null, $channel = 0)
{
    $id = (int) $id;
    $row = fchat_row($id);
    if (!$row || (int) $row['deleted'] === 1) {
        return false;
    }
    if ((int) $channel > 0 && (int) $row['channel_id'] !== (int) $channel) {
        return false;
    }
    $guest = $guest === null ? fchat_guest() : fchat_valid_guest($guest);
    if (!hash_equals((string) $row['guest'], fchat_guest_hash($guest))) {
        return false;
    }
    $db = social_db();
    return (bool) db_tx($db, function () use ($db, $id, $row) {
        db_run($db, 'UPDATE forum_chat_messages SET deleted = 1 WHERE id = ?', array($id));
        db_run($db, 'INSERT INTO forum_chat_events(channel_id, kind, message_id, created_at) VALUES(?, ?, ?, ?)', array((int) $row['channel_id'], 'delete', $id, now()));
        return true;
    });
}

function fchat_count($channel = 0)
{
    $channel = (int) $channel;
    if ($channel > 0) {
        return (int) db_val(social_db(), 'SELECT COUNT(*) FROM forum_chat_messages WHERE deleted = 0 AND channel_id = ?', array($channel), 0);
    }
    return (int) db_val(social_db(), 'SELECT COUNT(*) FROM forum_chat_messages WHERE deleted = 0', array(), 0);
}

function fchat_today_count($channel = 0)
{
    $channel = (int) $channel;
    if ($channel > 0) {
        return (int) db_val(social_db(), 'SELECT COUNT(*) FROM forum_chat_messages WHERE deleted = 0 AND channel_id = ? AND created_at >= ?', array($channel, date('Y-m-d') . ' 00:00:00'), 0);
    }
    return (int) db_val(social_db(), 'SELECT COUNT(*) FROM forum_chat_messages WHERE deleted = 0 AND created_at >= ?', array(date('Y-m-d') . ' 00:00:00'), 0);
}

function fchat_last_id($channel = 0)
{
    $channel = (int) $channel;
    if ($channel > 0) {
        return (int) db_val(social_db(), 'SELECT MAX(id) FROM forum_chat_messages WHERE channel_id = ?', array($channel), 0);
    }
    return (int) db_val(social_db(), 'SELECT MAX(id) FROM forum_chat_messages', array(), 0);
}

function fchat_events_after($afterId, $limit = 200, $channel = 0)
{
    $limit = max(1, min(500, (int) $limit));
    $channel = (int) $channel;
    if ($channel > 0) {
        return db_all(
            social_db(),
            'SELECT * FROM forum_chat_events WHERE channel_id = ? AND id > ? ORDER BY id ASC LIMIT ' . $limit,
            array($channel, (int) $afterId)
        );
    }
    return db_all(
        social_db(),
        'SELECT * FROM forum_chat_events WHERE id > ? ORDER BY id ASC LIMIT ' . $limit,
        array((int) $afterId)
    );
}

function fchat_last_event_id($channel = 0)
{
    $channel = (int) $channel;
    if ($channel > 0) {
        return (int) db_val(social_db(), 'SELECT MAX(id) FROM forum_chat_events WHERE channel_id = ?', array($channel), 0);
    }
    return (int) db_val(social_db(), 'SELECT MAX(id) FROM forum_chat_events', array(), 0);
}

function fchat_message_payload($row)
{
    if (!$row) {
        return null;
    }
    $decorated = fchat_decorate(array($row));
    return fchat_payload_decorated($decorated[0]);
}

function fchat_around($id, $before = 20, $after = 20, $channel = 0)
{
    $row = fchat_row($id);
    if (!$row || (int) $row['deleted'] === 1) {
        return null;
    }
    $rowChannel = (int) $row['channel_id'];
    $channel = (int) $channel;
    if ($channel > 0 && $channel !== $rowChannel) {
        return null;
    }
    if ($channel <= 0) {
        $channel = $rowChannel;
    }
    $before = max(1, min(80, (int) $before));
    $after = max(1, min(80, (int) $after));
    $left = fchat_before((int) $id, $before, $channel);
    $right = fchat_after((int) $id, $after, $channel);
    $center = fchat_decorate(array($row));
    $items = array();
    foreach (array_merge($left, $center, $right) as $itemRow) {
        $payload = fchat_payload_decorated($itemRow);
        if ($payload) {
            $items[] = $payload;
        }
    }
    return array(
        'items' => $items,
        'has_older' => count($left) >= $before ? 1 : 0,
        'has_newer' => count($right) >= $after ? 1 : 0,
        'last' => fchat_last_id($channel),
    );
}

function fchat_secure_search($query, $limit, $channel)
{
    $limit = max(1, min(100, (int) $limit));
    $channel = (int) $channel;
    $query = (string) $query;
    $found = array();
    $before = 0;
    $scanned = 0;
    while (count($found) < $limit && $scanned < 5000) {
        $where = 'm.deleted = 0 AND m.channel_id = ?';
        $args = array($channel);
        if ($before > 0) {
            $where .= ' AND m.id < ?';
            $args[] = $before;
        }
        $rows = db_all(
            social_db(),
            'SELECT m.* FROM forum_chat_messages m
             WHERE ' . $where . '
             ORDER BY m.id DESC LIMIT 200',
            $args
        );
        if (!$rows) {
            break;
        }
        $scanned += count($rows);
        $decorated = fchat_decorate($rows);
        foreach ($decorated as $row) {
            $body = isset($row['body']) ? (string) $row['body'] : '';
            $ip = isset($row['ip']) ? (string) $row['ip'] : '';
            $attName = '';
            if (isset($row['attachment_payload']) && is_array($row['attachment_payload'])) {
                $attName = isset($row['attachment_payload']['name']) ? (string) $row['attachment_payload']['name'] : '';
            }
            $hit = $body !== '' && (function_exists('mb_stripos') ? mb_stripos($body, $query, 0, 'UTF-8') !== false : stripos($body, $query) !== false);
            if (!$hit && $ip !== '') {
                $hit = stripos($ip, $query) !== false;
            }
            if (!$hit && $attName !== '') {
                $hit = (function_exists('mb_stripos') ? mb_stripos($attName, $query, 0, 'UTF-8') !== false : stripos($attName, $query) !== false);
            }
            if ($hit) {
                $found[] = $row;
                if (count($found) >= $limit) {
                    break;
                }
            }
        }
        $last = $rows[count($rows) - 1];
        $before = (int) $last['id'];
        if (count($rows) < 200) {
            break;
        }
    }
    return $found;
}

function fchat_search($query, $limit = 50, $channel = 1)
{
    $query = trim((string) $query);
    if ($query === '') {
        return array();
    }
    $limit = max(1, min(100, (int) $limit));
    $channel = (int) $channel;
    $channelRow = $channel > 0 ? fchat_channel_row($channel) : null;
    if ($channelRow && (int) $channelRow['secure'] === 1) {
        // 新安全频道由浏览器解密后本地搜索，服务端只保存密文。
        return array();
    }
    $like = '%' . str_replace(array('!', '%', '_'), array('!!', '!%', '!_'), $query) . '%';
    $where = "m.deleted = 0";
    $args = array();
    if ($channel > 0) {
        $where .= " AND m.channel_id = ?";
        $args[] = $channel;
    }
    $args[] = $like;
    $args[] = $like;
    $args[] = $like;
    $rows = db_all(
        social_db(),
        "SELECT m.* FROM forum_chat_messages m
         LEFT JOIN forum_chat_attachments a ON a.id = m.attachment_id
         WHERE " . $where . "
           AND (m.body LIKE ? ESCAPE '!' OR m.ip LIKE ? ESCAPE '!' OR a.name LIKE ? ESCAPE '!')
         ORDER BY m.id DESC LIMIT " . $limit,
        $args
    );
    return fchat_decorate($rows);
}

function fchat_sidebar($limit = 18, $channel = 1)
{
    $limit = max(1, min(60, (int) $limit));
    $channel = (int) $channel;
    $out = array('images' => array(), 'files' => array());
    $base = 'SELECT m.id AS message_id, m.guest AS message_guest, m.ip AS message_ip, m.created_at AS message_created, a.*
             FROM forum_chat_messages m
             JOIN forum_chat_attachments a ON a.id = m.attachment_id
             WHERE m.deleted = 0 AND a.is_image = ?';
    $argsBase = array();
    if ($channel > 0) {
        $base .= ' AND m.channel_id = ?';
    }
    foreach (array('images' => 1, 'files' => 0) as $key => $isImage) {
        $args = array($isImage);
        if ($channel > 0) {
            $args[] = $channel;
        }
        $rows = db_all(social_db(), $base . ' ORDER BY m.id DESC LIMIT ' . $limit, $args);
        foreach ($rows as $row) {
            $author = fchat_profile_payload((string) $row['message_guest'], (string) $row['message_ip']);
            $out[$key][] = array(
                'message_id' => (int) $row['message_id'],
                'guest' => strtoupper(substr((string) $row['message_guest'], 0, 4)),
                'name' => $author['name'],
                'created_ago' => time_ago((string) $row['message_created']),
                'attachment' => fchat_attachment_payload($row),
            );
        }
    }
    $out['stats'] = fchat_channel_stats($channel);
    return $out;
}

function fchat_request_is_https()
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    $proto = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) ? strtolower(trim((string) $_SERVER['HTTP_X_FORWARDED_PROTO'])) : '';
    if ($proto !== '') {
        $proto = trim(explode(',', $proto)[0]);
        if ($proto === 'https') {
            return true;
        }
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
        return true;
    }
    if (!empty($_SERVER['HTTP_CF_VISITOR']) && stripos((string) $_SERVER['HTTP_CF_VISITOR'], 'https') !== false) {
        return true;
    }
    return false;
}

function fchat_ws_url()
{
    $custom = fchat_ws_url_normalize(fchat_setting('ws_url', ''));
    if ($custom !== '') {
        return $custom;
    }
    if (defined('ND_FORUM_WS_URL') && ND_FORUM_WS_URL !== '') {
        return (string) ND_FORUM_WS_URL;
    }
    $port = defined('ND_FORUM_WS_PORT') ? (int) ND_FORUM_WS_PORT : 8283;
    if ($port <= 0 || $port > 65535) {
        $port = 8283;
    }
    $host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : 'localhost';
    $host = preg_replace('/:\d+$/', '', $host);
    if ($host === '') {
        $host = 'localhost';
    }
    $secure = fchat_request_is_https();
    return ($secure ? 'wss' : 'ws') . '://' . $host . ':' . $port;
}
