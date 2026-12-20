<?php
$__me = current_user();
$__ui = isset($ND_UI) ? $ND_UI : ui_theme();
$__title = isset($title) ? $title : cfg('site_name', ND_DEFAULT_SITE_NAME);
$__unread = current_user() ? social_unread_count((int) current_user()['id']) : 0;
$__imUnread = current_user() ? im_unread_total((int) current_user()['id']) : 0;
$__site = cfg('site_name', ND_DEFAULT_SITE_NAME);
$__nav = array(
    'files' => array(ed_text('我的文件', '资料'), edition_oi() ? 'archive' : 'folder'),
    'public' => array(ed_text('公共文件', '公共资料'), edition_oi() ? 'globe' : 'cloud'),
    'teams' => array(ed_text('团队', '战队'), edition_oi() ? 'trophy' : 'users'),
    'articles' => array(ed_text('文章', '文章'), 'book'),
    'forum' => array(ed_text('帖子', '题解帖'), edition_oi() ? 'book' : 'comment'),
    'discuss' => array(ed_text('讨论区', '讨论区'), 'comment'),
    'feed' => array(ed_text('社区', '队友'), 'users'),
);
if (edition_oi()) {
    $__nav = array_slice($__nav, 0, 3, true) + array('oi' => array('竞赛', 'code')) + array_slice($__nav, 3, null, true);
    unset($__nav['feed']);
}
$__page = isset($GLOBALS['nd_page_key']) ? $GLOBALS['nd_page_key'] : basename(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : 'index.php', '.php');
$__pageMap = array(
    'files' => 'files', 'trash' => 'files', 'file' => 'files', 'file-download' => 'files', 'file-comment' => 'files', 'preview' => 'files', 'raw' => 'files', 'download' => 'files',
    'recent' => 'recent', 'starred' => 'starred', 'public' => 'public',
    'teams' => 'teams', 'team' => 'teams', 'team-oi' => 'teams', 'oi' => 'oi', 'team/settings' => 'teams', 'team/upload' => 'teams', 'file/version' => 'files', 'search' => '',
    'shares' => 'shares', 'upload' => 'upload', 'settings' => 'settings',
    'articles' => 'articles', 'article' => 'articles', 'article-edit' => 'articles',
    'article-action' => 'articles', 'my-articles' => 'articles', 'article-trash' => 'articles',
    'forum' => 'forum', 'discuss' => 'discuss', 'forum-post' => 'forum', 'forum-new' => 'forum', 'forum-edit' => 'forum', 'forum-action' => 'forum',
    'people' => 'feed', 'profile' => 'feed', 'feed' => 'feed', 'notifications' => 'feed', 'messages' => 'feed', 'im-file' => 'feed',
    'share' => 'public',
    'admin' => 'admin', 'users' => 'admin', 'user' => 'admin', 'logs' => 'admin',
);
$__cur = isset($__pageMap[$__page]) ? $__pageMap[$__page] : 'home';
$__dir = isset($GLOBALS['nd_page_dir']) ? $GLOBALS['nd_page_dir'] : basename(dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : ''));
if ($__dir === 'admin') {
    $__cur = 'admin';
}
$__full_title = $__title === $__site ? $__site : $__title . ' · ' . $__site;
?>
<!doctype html>
<html lang="zh-CN" data-theme="<?= e($__ui['style']) ?>" data-mode="<?= e($__ui['mode']) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="<?= e(edition_oi() ? 'FSSOI 是自托管的 OI 训练与战队协作平台：外站题目、队内赛、进度、排名、题解和资料都在自己的服务器上。' : 'FSS Hub 是自托管的文件、文章与团队协作平台，数据与账号都在自己的服务器上。') ?>">
<title><?= e($__full_title) ?></title>
<link rel="icon" href="<?= e(ND_BASE_URL) ?>static/img/<?= edition_oi() ? 'favicon-oi.svg' : 'favicon.svg' ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(ND_BASE_URL) ?>static/css/base.css">
<link rel="stylesheet" href="<?= e(ND_BASE_URL) ?>static/css/<?= e(ui_theme_file($__ui['style'])) ?>">
<?php if (!empty($need_math)): ?><link rel="stylesheet" href="<?= e(ND_BASE_URL) ?>static/vendor/katex/katex.min.css"><?php endif; ?>
<?php if (!empty($extra_css)): foreach ((array) $extra_css as $__css): ?>
<link rel="stylesheet" href="<?= e(ND_BASE_URL) ?>static/css/<?= e($__css) ?>">
<?php endforeach; endif; ?>
<script src="<?= e(ND_BASE_URL) ?>static/js/app.js" defer></script>
<?php if (!empty($need_math)): ?><script src="<?= e(ND_BASE_URL) ?>static/vendor/katex/katex.min.js" defer></script><script src="<?= e(ND_BASE_URL) ?>static/js/math.js" defer></script><?php endif; ?>
<?php if (!empty($extra_js)): foreach ((array) $extra_js as $__js): ?>
<script src="<?= e(ND_BASE_URL) ?>static/js/<?= e($__js) ?>" defer></script>
<?php endforeach; endif; ?>
</head>
<?php
$__me = current_user();
$__density = $__me ? pref_get((int) $__me['id'], 'density', 'comfortable') : 'comfortable';
?>
<body class="density-<?= e($__density) ?>">
<div class="edition-strip" aria-hidden="true">
  <div class="wrap">
    <span><b><?= e(ND_PRODUCT_SHORT) ?></b> / <?= e(mb_strtoupper(ND_PRODUCT)) ?></span>
    <span><?= e(ND_PRODUCT_TAGLINE) ?></span>
  </div>
</div>
<header class="topbar">
  <div class="wrap topbar-inner">
    <a class="brand" href="<?= e(url('home')) ?>">
      <span class="logo"><?= icon(edition_oi() ? 'trophy' : 'cloud', 20) ?></span>
      <span class="brand-name"><?= e($__site) ?></span>
      <span class="brand-sub"><?= e(mb_strtoupper(ND_PRODUCT)) ?></span>
    </a>
    <nav class="nav">
      <?php foreach ($__nav as $r => $item): ?>
        <a class="nav-link<?= $__cur === $r || ($r === 'files' && $__cur === 'file/view') ? ' is-active' : '' ?>" href="<?= e(url($r)) ?>"><?= icon($item[1], 17) ?><span><?= e($item[0]) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <div class="topbar-right">
      <?php if (in_admin_mode()): ?>
        <a class="icon-btn<?= strpos($__cur, 'admin') === 0 ? ' is-active' : '' ?>" href="<?= e(url('admin')) ?>" title="管理"><?= icon('shield', 18) ?></a>
      <?php endif; ?>
      <?php if ($__me): ?>
        <a class="icon-btn" href="<?= e(url('search')) ?>" title="搜索"><?= icon('search', 18) ?></a>
        <a class="btn sm nav-upload" href="<?= e(url('upload')) ?>"><?= icon('upload', 16) ?><span><?= e(ed_text('上传', '上传资料')) ?></span></a>
        <a class="icon-btn bell-btn" href="<?= e(url('notifications')) ?>" title="通知">
          <?= icon('bell', 18) ?><?php if ($__unread > 0): ?><span class="bell-dot"><?= $__unread > 99 ? '99+' : (int) $__unread ?></span><?php endif; ?>
        </a>
        <a class="icon-btn im-btn" href="<?= e(url('messages')) ?>" title="私信">
          <?= icon('mail', 18) ?><?php if ($__imUnread > 0): ?><span class="bell-dot"><?= $__imUnread > 99 ? '99+' : (int) $__imUnread ?></span><?php endif; ?>
        </a>
      <?php endif; ?>
      <button class="icon-btn" type="button" data-theme-toggle title="切换明暗"><?= icon('moon', 18) ?></button>
      <?php if ($__me): ?>
        <a class="user-chip" href="<?= e(url('settings')) ?>" title="账号设置">
          <span class="avatar"><?= e(mb_strtoupper(mb_substr($__me['username'], 0, 1))) ?></span>
          <span class="user-name"><?= e($__me['username']) ?></span>
        </a>
        <form method="post" action="<?= e(url('logout')) ?>" class="inline-form">
          <?= csrf_field() ?>
          <button class="icon-btn" type="submit" title="退出登录"><?= icon('logout', 18) ?></button>
        </form>
      <?php else: ?>
        <a class="btn ghost sm" href="<?= e(url('login')) ?>">登录</a>
        <a class="btn sm" href="<?= e(url('register')) ?>">注册</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main class="main">
  <div class="wrap">
    <?php foreach (take_flashes() as $f): ?>
      <div class="alert alert-<?= e($f[0]) ?>"><?= e($f[1]) ?></div>
    <?php endforeach; ?>
    <?php if (cfg('site_notice', '') !== ''): ?>
      <div class="alert alert-info"><?= nl2br(e(cfg('site_notice'))) ?></div>
    <?php endif; ?>
