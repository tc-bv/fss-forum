<?php

/**
 * 纯 PHP 流式 ZIP 打包（store 存储，不压缩，不占内存）
 * 内存占用只与文件数量有关，与文件大小无关。
 */

function nd_zip_dos_time($ts)
{
    $d = getdate($ts);
    if ($d['year'] < 1980) {
        $d = getdate(315532800);
    }
    $time = ($d['hours'] << 11) | ($d['minutes'] << 5) | ((int) ($d['seconds'] / 2));
    $date = (($d['year'] - 1980) << 9) | ($d['mon'] << 5) | $d['mday'];
    return array($time, $date);
}

function nd_zip_crc($path)
{
    $ctx = hash_init('crc32b');
    $fp = @fopen($path, 'rb');
    if (!$fp) {
        return 0;
    }
    hash_update_stream($ctx, $fp);
    fclose($fp);
    return (int) hexdec(hash_final($ctx));
}

function nd_zip_send($files, $zipName = 'files.zip')
{
    @set_time_limit(0);
    @ini_set('zlib.output_compression', 'Off');
    @ini_set('output_buffering', 'Off');

    if (!empty($_SESSION)) {
        if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $safe = preg_replace('/[^A-Za-z0-9._-]/', '_', $zipName);
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $safe . '"; filename*=UTF-8\'\'' . rawurlencode($zipName));
    header('Cache-Control: no-store');
    header('X-Accel-Buffering: no');

    $offset = 0;
    $central = '';
    $used = array();

    foreach ($files as $row) {
        $path = ND_UPLOADS . '/u' . (int) $row['owner_id'] . '/' . (int) $row['id'];
        if (!is_file($path)) {
            continue;
        }
        $size = (int) filesize($path);
        if ($size > 4294967295) {
            continue;
        }
        $probe = @fopen($path, 'rb');
        if (!$probe) {
            continue;
        }
        fclose($probe);
        $name = (string) $row['name'];
        $base = $name;
        $i = 2;
        while (isset($used[$name])) {
            $parts = split_ext($base);
            $name = $parts[0] . ' (' . $i . ')' . $parts[1];
            $i++;
        }
        $used[$name] = true;

        $crc = nd_zip_crc($path);
        list($dtime, $ddate) = nd_zip_dos_time((int) filemtime($path));
        $nameLen = strlen($name);

        $localOffset = $offset;
        $local = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0808, 0, $dtime, $ddate, 0, 0, 0, $nameLen, 0) . $name;
        echo $local;
        $offset += strlen($local);

        $fp = fopen($path, 'rb');
        $written = 0;
        while ($fp && !feof($fp) && $written < $size) {
            if (connection_aborted()) {
                if ($fp) {
                    fclose($fp);
                }
                exit;
            }
            $chunk = fread($fp, 131072);
            if ($chunk === false || $chunk === '') {
                break;
            }
            echo $chunk;
            $written += strlen($chunk);
            $offset += strlen($chunk);
            flush();
        }
        if ($fp) {
            fclose($fp);
        }

        $desc = pack('VVVV', 0x08074b50, $crc, $size, $size);
        echo $desc;
        $offset += strlen($desc);

        $central .= pack(
            'VvvvvvvVVVvvvvvVV',
            0x02014b50,
            20, 20, 0x0808, 0, $dtime, $ddate,
            $crc, $size, $size,
            $nameLen, 0, 0, 0, 0,
            0, $localOffset
        ) . $name;
    }

    $centralSize = strlen($central);
    echo $central;
    $count = count($used);
    echo pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, $centralSize, $offset, 0);
    exit;
}
