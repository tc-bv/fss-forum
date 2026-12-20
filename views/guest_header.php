<?php
$__me = current_user();
$__ui = isset($ND_UI) ? $ND_UI : ui_theme();
$__title = isset($title) ? $title : cfg('site_name', ND_DEFAULT_SITE_NAME);
$__site = cfg('site_name', ND_DEFAULT_SITE_NAME);
$__page = isset($GLOBALS['nd_page_key']) ? $GLOBALS['nd_page_key'] : basename(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : 'index.php', '.php');
$__guestMap = array('articles' => 'articles', 'article' => 'articles', 'people' => 'people', 'profile' => 'people', 'public' => 'public');
$__cur = isset($__guestMap[$__page]) ? $__guestMap[$__page] : 'home';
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
<script src="<?= e(ND_BASE_URL) ?>static/js/app.js" defer></script>
</head>
<body class="guest-body">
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
    <div class="topbar-right">
      <?php if (edition_oi()): ?><a class="nav-link" href="<?= e(url('oi')) ?>">竞赛</a><?php endif; ?>
      <a class="nav-link<?= $__cur === 'public' ? ' is-active' : '' ?>" href="<?= e(url('public')) ?>"><?= e(ed_text('公共文件', '公共资料')) ?></a>
      <a class="nav-link<?= $__cur === 'articles' ? ' is-active' : '' ?>" href="<?= e(url('articles')) ?>"><?= e(ed_text('文章广场', '文章与题解')) ?></a>
      <a class="nav-link<?= $__cur === 'discuss' ? ' is-active' : '' ?>" href="<?= e(url('discuss')) ?>">讨论区</a>
      <a class="nav-link<?= $__cur === 'people' ? ' is-active' : '' ?>" href="<?= e(url('people')) ?>"><?= e(ed_text('社区成员', '选手社区')) ?></a>
      <button class="icon-btn" type="button" data-theme-toggle title="切换明暗"><?= icon('moon', 18) ?></button>
      <?php if ($__me): ?>
        <a class="btn sm" href="<?= e(url(edition_oi() ? 'oi' : 'files')) ?>"><?= e(ed_text('进入网盘', '进入竞赛')) ?></a>
      <?php else: ?>
        <a class="btn ghost sm" href="<?= e(url('login')) ?>">登录</a>
        <a class="btn sm" href="<?= e(url('register')) ?>"><?= e(ed_text('注册', '加入')) ?></a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main class="guest-main">
  <div class="wrap">
    <?php foreach (take_flashes() as $f): ?>
      <div class="alert alert-<?= e($f[0]) ?>"><?= e($f[1]) ?></div>
    <?php endforeach; ?>
