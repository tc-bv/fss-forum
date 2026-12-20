<?php

/**
 * 邮箱可用性检查：
 * 1. RFC 语法与长度；
 * 2. 域名必须存在真实 MX 记录（不再把普通 A 记录当成可收信）；
 * 3. DNS + SMTP 模式下向 MX 做 RCPT TO 探测。
 *
 * 返回 array(是否可用, 提示, 状态)，状态为 ok / invalid / unknown。
 */
function email_syntax_ok($email)
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $parts = explode('@', $email);
    if (count($parts) !== 2) {
        return false;
    }
    $local = $parts[0];
    $domain = strtolower($parts[1]);
    if ($local === '' || strlen($local) > 64 || strlen($domain) > 190) {
        return false;
    }
    if (strpos($domain, '.') === false || substr($domain, -1) === '.') {
        return false;
    }
    return true;
}

function email_domain_has_mx($domain)
{
    static $cache = array();
    $domain = strtolower(trim((string) $domain));
    if ($domain === '') {
        return false;
    }
    if (isset($cache[$domain])) {
        return $cache[$domain];
    }

    $hosts = array();
    if (function_exists('dns_get_record')) {
        $mx = @dns_get_record($domain, DNS_MX);
        if (is_array($mx)) {
            foreach ($mx as $r) {
                if (!empty($r['target'])) {
                    $hosts[] = rtrim((string) $r['target'], '.');
                }
            }
        }
    }
    if (!$hosts && function_exists('getmxrr')) {
        $list = array();
        $weights = array();
        if (@getmxrr($domain, $list, $weights) && $list) {
            foreach ($list as $h) {
                if ($h !== '') {
                    $hosts[] = rtrim((string) $h, '.');
                }
            }
        }
    }

    $hosts = array_values(array_unique(array_filter($hosts)));
    $cache[$domain] = (bool) $hosts;
    return $cache[$domain];
}

function email_mx_hosts($domain)
{
    $domain = strtolower(trim((string) $domain));
    $hosts = array();
    if (function_exists('getmxrr')) {
        $list = array();
        $weights = array();
        if (@getmxrr($domain, $list, $weights) && $list) {
            foreach ($list as $h) {
                if ($h !== '') {
                    $hosts[] = rtrim((string) $h, '.');
                }
            }
        }
    }
    if (!$hosts && function_exists('dns_get_record')) {
        $mx = @dns_get_record($domain, DNS_MX);
        if (is_array($mx)) {
            foreach ($mx as $r) {
                if (!empty($r['target'])) {
                    $hosts[] = rtrim((string) $r['target'], '.');
                }
            }
        }
    }
    return array_values(array_unique(array_filter($hosts)));
}

function smtp_read($fp)
{
    $out = '';
    while (!feof($fp)) {
        $line = fgets($fp, 2048);
        if ($line === false) {
            break;
        }
        $out .= $line;
        if (strlen($line) < 4 || $line[3] !== '-') {
            break;
        }
    }
    return $out;
}

function smtp_probe($domain, $email)
{
    $hosts = email_mx_hosts($domain);
    if (!$hosts) {
        return null;
    }
    $tried = 0;
    $sawReject = false;
    foreach ($hosts as $mxHost) {
        if ($tried >= 3) {
            break;
        }
        $tried++;
        $fp = @fsockopen($mxHost, 25, $errno, $errstr, 4);
        if (!$fp) {
            continue;
        }
        stream_set_timeout($fp, 5);
        $greet = smtp_read($fp);
        if (!preg_match('/^220/m', $greet)) {
            fclose($fp);
            continue;
        }
        fwrite($fp, "EHLO netdisk.local\r\n");
        $helo = smtp_read($fp);
        if (!preg_match('/^250/m', $helo)) {
            fwrite($fp, "HELO netdisk.local\r\n");
            $helo = smtp_read($fp);
        }
        if (!preg_match('/^250/m', $helo)) {
            fwrite($fp, "QUIT\r\n");
            fclose($fp);
            continue;
        }
        fwrite($fp, "MAIL FROM:<no-reply@netdisk.local>\r\n");
        $mail = smtp_read($fp);
        if (!preg_match('/^250/m', $mail)) {
            fwrite($fp, "QUIT\r\n");
            fclose($fp);
            continue;
        }
        fwrite($fp, "RCPT TO:<" . $email . ">\r\n");
        $resp = smtp_read($fp);
        fwrite($fp, "QUIT\r\n");
        fclose($fp);

        if (preg_match('/^25[01]/m', $resp)) {
            return true;
        }
        if (preg_match('/^5[0-9][0-9]/m', $resp)
            || preg_match('/5\.1\.1|user unknown|does not exist|no such user|recipient rejected|mailbox unavailable|address rejected/i', $resp)) {
            $sawReject = true;
            continue;
        }
    }
    return $sawReject ? false : null;
}

function email_check($email, $strict = false)
{
    $email = trim((string) $email);
    if (strlen($email) > 190) {
        return array(false, '邮箱地址太长了', 'invalid');
    }
    if (!email_syntax_ok($email)) {
        return array(false, '邮箱格式不正确', 'invalid');
    }
    $mode = cfg('email_check', 'dns_smtp');
    if ($mode === 'off') {
        return array(true, '', 'ok');
    }
    $parts = explode('@', $email);
    $domain = $parts[1];
    if (!email_domain_has_mx($domain)) {
        return array(false, '这个邮箱域名没有 MX 记录，收不到邮件', 'invalid');
    }
    if ($mode === 'dns') {
        return array(true, '', 'ok');
    }
    $probe = smtp_probe($domain, $email);
    if ($probe === true) {
        return array(true, '', 'ok');
    }
    if ($probe === false) {
        return array(false, '邮箱地址不存在或拒收邮件', 'invalid');
    }
    if (cfg_bool('email_unknown_pass', false)) {
        return array(true, '', 'unknown');
    }
    return array(false, '暂时无法确认这个邮箱是否存在（SMTP 端口不可达），请更换邮箱或联系站务', 'unknown');
}
