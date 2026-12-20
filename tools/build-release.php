<?php

/**
 * 发布 FSSHub / FSSOI 的预编译包和源码包。
 *
 *   php tools/build-release.php                          # 两个版本的预编译包
 *   php tools/build-release.php --product=oi            # 只发 FSSOI
 *   php tools/build-release.php --product=oi --source   # FSSOI 预编译包 + 源码包
 *
 * “预编译包”保留 vendor 和 static/vendor，解压即可运行；
 * “源码包”去掉第三方运行依赖，体积更小，适合审阅和二次开发。
 */

if (PHP_SAPI !== 'cli') {
    exit("cli only\n");
}

$root = dirname(__DIR__);
$buildStartedAt = microtime(true);
set_exception_handler(function ($e) {
    fwrite(STDERR, "发布失败: " . $e->getMessage() . "\n");
    exit(1);
});
$options = getopt('', array('dest::', 'out::', 'product::', 'source', 'help'));
if (isset($options['help'])) {
    echo <<<'TXT'
用法:
  php tools/build-release.php --product=forum           构建 FSSForum.ZIP（FSSForum/、php.ini）
  php tools/build-release.php                          构建三版本 FSS.ZIP（FSSHub/、FSSOI/、FSSForum/、php.ini）

参数:
  --product=forum|hub|oi|all  指定单版本或全部；all 为默认
  --dest=目录            交付目录，默认与 --out 相同
  --out=目录             临时输出目录，默认 dist/
  --help                 显示本说明

所有文本文件在打包前统一转换为 CRLF。
TXT;
    echo "\n";
    exit(0);
}

$outDir = isset($options['out']) && $options['out'] !== '' ? rtrim($options['out'], '/\\') : $root . '/dist';
$destDir = isset($options['dest']) && $options['dest'] !== '' ? rtrim($options['dest'], '/\\') : $outDir;
$withSource = isset($options['source']);
$productOption = isset($options['product']) ? strtolower(trim((string) $options['product'])) : 'all';
if (!in_array($productOption, array('all', 'hub', 'oi', 'forum'), true)) {
    fwrite(STDERR, "未知版本: {$productOption}（可选 all、hub、oi、forum）\n");
    exit(1);
}

if (!is_dir($outDir) && !@mkdir($outDir, 0775, true) && !is_dir($outDir)) {
    fwrite(STDERR, "无法创建输出目录: {$outDir}\n");
    exit(1);
}
if (!is_dir($destDir) && !@mkdir($destDir, 0775, true) && !is_dir($destDir)) {
    fwrite(STDERR, "无法创建交付目录: {$destDir}\n");
    exit(1);
}

$variants = array(
    'FSSHub' => array(
        'ND_EDITION' => 'hub',
        'ND_PRODUCT' => 'FSS Hub',
        'ND_PRODUCT_SHORT' => 'FSS',
        'ND_PRODUCT_TAGLINE' => '私有优先 · 自托管 · 可审计',
        'ND_DEFAULT_SLOGAN' => '文件、文章与社区，都在自己的服务器上',
        'ND_DEFAULT_TEAM_TYPE' => 'work',
        'drop' => array(),
    ),
    'FSSOI' => array(
        'ND_EDITION' => 'oi',
        'ND_PRODUCT' => 'FSSOI',
        'ND_PRODUCT_SHORT' => 'FSS',
        'ND_PRODUCT_TAGLINE' => '竞赛、题单与队内协作',
        'ND_DEFAULT_SLOGAN' => '文件、题单与队内协作，都在自己的服务器上',
        'ND_DEFAULT_TEAM_TYPE' => 'oi',
        'drop' => array(
            'core/feed.php',
            'routes/feed.php',
            'views/feed.php',
            'core/file-comment.php',
            'routes/files/comment.php',
            'app/notices.php',
            'core/admin/notices.php',
            'routes/admin/notices.php',
            'views/admin_notices.php',
        ),
    ),
    'FSSForum' => array(
        'ND_EDITION' => 'forum',
        'ND_PRODUCT' => 'FSSForum',
        'ND_PRODUCT_SHORT' => 'FSS',
        'ND_PRODUCT_TAGLINE' => '匿名公共聊天 · 打开即说',
        'ND_DEFAULT_SLOGAN' => '不用注册，打开就能聊',
        'ND_DEFAULT_TEAM_TYPE' => 'work',
        'ND_DEFAULT_THEME_STYLE' => 'forum',
        'ND_DEFAULT_THEME_MODE' => 'auto',
        'ND_FORUM_FILE_MB' => 64,
        'ND_FORUM_WS_PORT' => 8283,
        'ND_FORUM_WS_URL' => '',
        'ND_FORUM_WS_WORKERS' => 2,
        'ND_FORUM_WS_MAX' => 2000,
        'drop' => array(
            'messages.php',
            'routes/messages.php',
            'views/messages.php',
            'core/api/messages.php',
        ),
    ),
);

$skipTop = array('.git', 'dist', 'store', '__pycache__', '.DS_Store', 'WORKERMAN_MESSAGES.PORT', '.WORKERMAN_MESSAGES.PORT', 'FSS.ZIP', 'FSSForum.ZIP', 'FSSHub.ZIP', 'FSSOI.ZIP', 'SHA256SUMS');
$skipAny = array('.DS_Store', '__pycache__', '*.pid', '*.log');

function release_match($pattern, $name)
{
    $regex = '/^' . str_replace('\*', '.*', preg_quote($pattern, '/')) . '$/i';
    return (bool) preg_match($regex, $name);
}

function release_copy_tree($from, $to, $skipTop, $skipAny, $dropVendor)
{
    if (!is_dir($to) && !@mkdir($to, 0775, true) && !is_dir($to)) {
        throw new RuntimeException('mkdir failed: ' . $to);
    }
    $items = scandir($from);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        if (in_array($item, $skipTop, true)) {
            continue;
        }
        if ($dropVendor && ($item === 'vendor' || ($item === 'static' && is_dir($from . '/static/vendor')))) {
            if ($item === 'vendor') {
                continue;
            }
        }
        $src = $from . '/' . $item;
        $dst = $to . '/' . $item;
        if (is_link($src)) {
            continue;
        }
        if (is_dir($src)) {
            if ($dropVendor && $item === 'vendor' && dirname($from) === $from) {
                continue;
            }
            if ($dropVendor && $item === 'vendor' && basename($from) === 'static') {
                continue;
            }
            release_copy_tree($src, $dst, array(), $skipAny, $dropVendor);
            continue;
        }
        $skip = false;
        foreach ($skipAny as $pattern) {
            if (release_match($pattern, $item)) {
                $skip = true;
                break;
            }
        }
        if ($skip) {
            continue;
        }
        if (!@copy($src, $dst)) {
            throw new RuntimeException('copy failed: ' . $src);
        }
    }
}

function patch_config($text, $values)
{
    foreach ($values as $name => $value) {
        $replacement = "define('" . $name . "', " . var_export($value, true) . ");";
        $text = preg_replace("/define\\('" . preg_quote($name, '/') . "', [^;]+\\);/", $replacement, $text, 1);
    }
    return $text;
}

function write_skeleton_store($dir)
{
    if (!is_dir($dir . '/store')) {
        mkdir($dir . '/store', 0775, true);
    }
    file_put_contents($dir . '/store/.htaccess', "Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    file_put_contents($dir . '/store/index.html', "<!doctype html><title>403</title>\n");
}

function zip_tree($source, $zipPath, $prefix)
{
    if (file_exists($zipPath)) {
        unlink($zipPath);
    }
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('zip open failed: ' . $zipPath);
    }
    $base = rtrim($source, '/') . '/';
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($it as $file) {
        $path = $file->getPathname();
        $rel = substr($path, strlen($base));
        if ($rel === '' || strpos($rel, '..') !== false) {
            continue;
        }
        $name = ($prefix !== '' ? $prefix . '/' : '') . str_replace('\\', '/', $rel);
        if ($file->isDir()) {
            $zip->addEmptyDir($name);
        } else {
            $zip->addFile($path, $name);
        }
    }
    if (!$zip->close()) {
        throw new RuntimeException('zip close failed: ' . $zipPath);
    }
}

function release_remove($dir, $items)
{
    foreach ($items as $rel) {
        $path = $dir . '/' . str_replace('\\', '/', $rel);
        if (is_file($path)) {
            @unlink($path);
        } elseif (is_dir($path)) {
            rrmdir($path);
        }
    }
}

function crlf_tree($dir)
{
    $binaryExt = array(
        'png', 'jpg', 'jpeg', 'gif', 'webp', 'ico', 'bmp', 'avif',
        'woff', 'woff2', 'ttf', 'otf', 'eot',
        'zip', 'gz', 'bz2', 'xz', '7z', 'rar', 'tar',
        'pdf', 'mp3', 'mp4', 'webm', 'ogg', 'wav', 'wasm', 'phar',
        'db', 'sqlite', 'sqlite3',
    );
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    $count = 0;
    foreach ($it as $file) {
        if (!$file->isFile() || $file->isLink()) {
            continue;
        }
        $path = $file->getPathname();
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($ext, $binaryExt, true)) {
            continue;
        }
        $data = file_get_contents($path);
        if ($data === false || strpos($data, "\0") !== false) {
            continue;
        }
        $data = str_replace(array("\r\n", "\r"), "\n", $data);
        $data = str_replace("\n", "\r\n", $data);
        if (file_put_contents($path, $data) === false) {
            throw new RuntimeException('crlf write failed: ' . $path);
        }
        $count++;
    }
    return $count;
}

function release_php_ini($root, $target)
{
    $source = $root . '/docs/php.ini';
    if (!is_file($source)) {
        throw new RuntimeException('missing docs/php.ini');
    }
    if (!@copy($source, $target)) {
        throw new RuntimeException('copy php.ini failed');
    }
    $data = file_get_contents($target);
    $data = str_replace(array("\r\n", "\r"), "\n", $data);
    $data = str_replace("\n", "\r\n", $data);
    file_put_contents($target, $data);
}

function rrmdir($dir)
{
    if (!is_dir($dir)) {
        return;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $file) {
        if ($file->isDir()) {
            @rmdir($file->getPathname());
        } else {
            @unlink($file->getPathname());
        }
    }
    @rmdir($dir);
}

$temp = sys_get_temp_dir() . '/fss-release-' . getmypid();
rrmdir($temp);
mkdir($temp, 0775, true);
$bundleDir = $temp . '/bundle';
if (!is_dir($bundleDir)) {
    mkdir($bundleDir, 0775, true);
}

$variantsBuilt = array();
foreach ($variants as $product => $config) {
    if ($productOption === 'hub' && $product !== 'FSSHub') {
        continue;
    }
    if ($productOption === 'oi' && $product !== 'FSSOI') {
        continue;
    }
    if ($productOption === 'forum' && $product !== 'FSSForum') {
        continue;
    }
    echo "→ 构建 {$product}\n";
    $releaseDir = $temp . '/' . $product;
    release_copy_tree($root, $releaseDir, $skipTop, $skipAny, false);
    release_remove($releaseDir, isset($config['drop']) ? $config['drop'] : array());
    $configFile = $releaseDir . '/config/config.php';
    $text = file_get_contents($configFile);
    if ($text === false) {
        throw new RuntimeException('config read failed');
    }
    $patch = $config;
    unset($patch['drop']);
    file_put_contents($configFile, patch_config($text, $patch));
    write_skeleton_store($releaseDir);
    $textCount = crlf_tree($releaseDir);
    echo "  文本文件 CRLF：{$textCount}\n";
    $releaseZip = $temp . '/' . $product . '.ZIP';
    zip_tree($releaseDir, $releaseZip, $product);
    $variantsBuilt[] = array('product' => $product, 'zip' => $releaseZip, 'dir' => $releaseDir);

    $targetDir = $bundleDir . '/' . $product;
    if (!@rename($releaseDir, $targetDir)) {
        release_copy_tree($releaseDir, $targetDir, array(), $skipAny, false);
        rrmdir($releaseDir);
    }
}

if ($productOption === 'forum') {
    release_php_ini($root, $bundleDir . '/php.ini');
    crlf_tree($bundleDir);
    $forumZip = $outDir . '/FSSForum.ZIP';
    zip_tree($bundleDir, $forumZip, '');
    $hash = hash_file('sha256', $forumZip);
    file_put_contents($outDir . '/SHA256SUMS', $hash . "  FSSForum.ZIP\n");
    if (realpath($destDir) !== realpath($outDir)) {
        copy($forumZip, $destDir . '/FSSForum.ZIP');
        copy($outDir . '/SHA256SUMS', $destDir . '/SHA256SUMS');
    }
    echo "\n构建完成，输出目录：{$destDir}\n";
    echo '  [单包] FSSForum.ZIP' . "\t" . number_format(filesize($forumZip) / 1024, 1) . " KB\t" . $hash . "\n";
    echo "  [内容] FSSForum/、php.ini，文本文件全部 CRLF\n";
    echo "耗时 " . number_format(microtime(true) - $buildStartedAt, 1) . " 秒\n";
    rrmdir($temp);
    exit(0);
}

if ($productOption !== 'all' || count($variantsBuilt) !== 3) {
    throw new RuntimeException('FSS.ZIP 需要同时包含 FSSHub、FSSOI 与 FSSForum');
}

release_php_ini($root, $bundleDir . '/php.ini');
crlf_tree($bundleDir);

$bundleZip = $outDir . '/FSS.ZIP';
zip_tree($bundleDir, $bundleZip, '');
$hash = hash_file('sha256', $bundleZip);
$sums = $hash . "  FSS.ZIP\n";
file_put_contents($outDir . '/SHA256SUMS', $sums);

if (realpath($destDir) !== realpath($outDir)) {
    copy($bundleZip, $destDir . '/FSS.ZIP');
    copy($outDir . '/SHA256SUMS', $destDir . '/SHA256SUMS');
}

echo "\n构建完成，输出目录：{$destDir}\n";
echo '  [单包] FSS.ZIP' . "\t" . number_format(filesize($bundleZip) / 1024, 1) . " KB\t" . $hash . "\n";
echo "  [内容] FSSHub/、FSSOI/、FSSForum/、php.ini，文本文件全部 CRLF\n";
echo "耗时 " . number_format(microtime(true) - $buildStartedAt, 1) . " 秒\n";
rrmdir($temp);
