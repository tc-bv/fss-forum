<?php $__u = current_user(); ?>
<?php if (!empty($notices)): ?>
<section class="notice-board">
  <?php foreach ($notices as $n): ?>
    <article class="notice-card notice-<?= e($n['level']) ?>">
      <div class="notice-card-head">
        <span class="badge"><?= e(isset($levels[$n['level']]) ? $levels[$n['level']] : '公告') ?></span>
        <?php if ((int) $n['pinned'] === 1): ?><span class="badge warn">置顶</span><?php endif; ?>
        <b><?= e($n['title']) ?></b>
        <small class="muted"><?= e(time_ago($n['created_at'])) ?></small>
      </div>
      <?php if (trim((string) $n['body']) !== ''): ?><p><?= nl2br(e($n['body'])) ?></p><?php endif; ?>
    </article>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="hero">
  <div class="hero-copy">
    <span class="eyebrow"><?= icon('database', 14) ?> SQLite 单文件 · 自己托管</span>
    <h1><?= e(cfg('site_name', ND_DEFAULT_SITE_NAME)) ?><br><span class="hero-sub">文件，应当属于你</span></h1>
    <p class="hero-desc"><?= e(cfg('site_slogan', '把文件放在自己的服务器上')) ?>。从个人备份到小团队资料库：嵌套目录、公共空间、下载密码、访问审计与独立用户数据库，全部落在自己的机器上。</p>
    <div class="hero-actions">
      <?php if ($__u): ?>
        <a class="btn lg" href="<?= e(url('files')) ?>"><?= icon('folder', 18) ?> 打开我的网盘</a>
        <a class="btn ghost lg" href="<?= e(url('upload')) ?>"><?= icon('upload', 18) ?> 上传文件</a>
      <?php else: ?>
        <a class="btn lg" href="<?= e(url('register')) ?>"><?= icon('plus', 18) ?> 免费注册</a>
        <a class="btn ghost lg" href="<?= e(url('login')) ?>">已有账号，去登录</a>
      <?php endif; ?>
    </div>
    <div class="hero-stats">
      <div><b><?= (int) $stats['users'] ?></b><span>注册用户</span></div>
      <div><b><?= (int) $stats['public'] ?></b><span>公共文件</span></div>
      <div><b><?= e(fmt_size($stats['bytes'])) ?></b><span>累计存储</span></div>
    </div>
  </div>
  <div class="hero-art">
    <div class="art-window">
      <div class="art-bar"><i></i><i></i><i></i><span><?= $recent ? ($__u ? '我的文件 / 最近' : '公共文件 / 最近') : '文件管理 / 等待第一个文件' ?></span></div>
      <div class="art-list">
        <?php if ($recent): ?>
          <?php foreach ($recent as $f): ?>
            <?php $k = file_kind($f['name'], $f['mime']); ?>
            <div class="art-row">
              <span class="art-ico"><?= icon(kind_icon($k), 16) ?></span>
              <span class="art-name"><?= e($f['name']) ?></span>
              <span class="art-size"><?= e(fmt_size($f['size'])) ?></span>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="art-empty">
            <span class="art-empty-ico"><?= icon('upload', 22) ?></span>
            <b>拖入文件或文件夹</b>
            <span>注册后即可上传，支持嵌套目录、批量选择与断点重试。</span>
          </div>
        <?php endif; ?>
      </div>
      <div class="art-foot">
        <span class="chip"><?= icon('lock', 12) ?> 下载密码</span>
        <span class="chip ok"><?= icon('cloud', 12) ?> 公共分享</span>
      </div>
    </div>
  </div>
</section>

<section class="features">
  <article class="feature">
    <span class="feature-ico"><?= icon('folder', 20) ?></span>
    <h3>目录、标签与权限</h3>
    <p>无限层级嵌套文件夹，每个用户一个独立目录与独立数据库；文件可加标签、写标题和描述，公共文件夹能单独决定别人是否可重命名、删除或上传。</p>
  </article>
  <article class="feature">
    <span class="feature-ico"><?= icon('lock', 20) ?></span>
    <h3>下载密码与直链</h3>
    <p>单个文件可设置下载密码，一键复制直链，拿到链接的人输入密码即可下载，全过程记录来源 IP。</p>
  </article>
  <article class="feature">
    <span class="feature-ico"><?= icon('eye', 20) ?></span>
    <h3>在线预览</h3>
    <p>图片直接看大图，文本、代码、Markdown、CSV 直接在页面里渲染，其余类型一键下载。</p>
  </article>
  <article class="feature">
    <span class="feature-ico"><?= icon('restore', 20) ?></span>
    <h3>回收站</h3>
    <p>删除的文件先放进回收站，误删也能一键还原，清空后才真正释放空间。</p>
  </article>
  <article class="feature">
    <span class="feature-ico"><?= icon('grid', 20) ?></span>
    <h3>三套设计语言 × 四档渲染</h3>
    <p>经典、Editorial 与 Ember 各自提供全量、平衡、轻量、极简四档，均可跟随系统或手动切换明暗，偏好保存在服务器端。</p>
  </article>
  <article class="feature">
    <span class="feature-ico"><?= icon('shield', 20) ?></span>
    <h3>分层管理</h3>
    <p>站务、管理员、成员各司其职，每一次上传与下载都有记录可查。</p>
  </article>
</section>

