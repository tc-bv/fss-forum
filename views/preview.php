<?php
$__back = $file['scope'] === 'public'
    ? url('public', array('dir' => (int) $file['parent']))
    : ($file['scope'] === 'group'
        ? url('team', array('id' => (int) $file['owner_id'], 'dir' => (int) $file['parent']))
        : url('files', array('dir' => (int) $file['parent'])));
$__isPublic = $file['scope'] === 'public';
$__isDir = (int) $file['is_dir'] === 1;
$__shareActive = $link !== '';
$__shareRow = isset($share_row) ? $share_row : null;
$__expire = $__shareRow ? (string) $__shareRow['expires_at'] : (isset($file['expire_at']) ? (string) $file['expire_at'] : '');
$__expired = $__shareRow ? !social_share_active($__shareRow) : ($__expire !== '' && strtotime($__expire) !== false && strtotime($__expire) < time());
$__oi = isset($file['oi_kind']) ? trim((string) $file['oi_kind']) : '';
$__oiLabel = fs_oi_kind_label($__oi);
$__oiLang = isset($file['oi_lang']) ? (string) $file['oi_lang'] : '';
$__oiPlatform = isset($file['oi_platform']) ? (string) $file['oi_platform'] : '';
$__oiVersion = isset($file['oi_version']) ? (string) $file['oi_version'] : '';
$__oiBuild = isset($file['oi_build']) ? (string) $file['oi_build'] : '';
$__oiSha = isset($file['oi_sha256']) ? (string) $file['oi_sha256'] : '';
?>
<div class="page-head detail-head">
  <div>
    <nav class="crumbs">
      <a href="<?= e($__back) ?>"><?= icon('arrow-left', 13) ?> 返回目录</a>
      <?php foreach ($crumbs as $c): ?>
        <span class="sep">/</span>
        <a href="<?= e($file['scope'] === 'public' ? url('public', array('dir' => (int) $c['id'])) : ($file['scope'] === 'group' ? url('team', array('id' => (int) $file['owner_id'], 'dir' => (int) $c['id'])) : url('files', array('dir' => (int) $c['id'])))) ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="detail-title">
      <span class="file-ico big <?= e($kind) ?>"><?= icon(kind_icon($kind), 26) ?></span>
      <div class="detail-title-text">
        <h1 class="file-title"><?= e(trim((string) $file['title']) !== '' ? $file['title'] : $file['name']) ?></h1>
        <?php if (trim((string) $file['title']) !== ''): ?><p class="file-filename muted small"><?= e($file['name']) ?></p><?php endif; ?>
        <p class="muted small">
          FileID #<?= (int) $file['id'] ?> · <?= e(fmt_size($file['size'])) ?> ·
          <?= e(time_ago($file['updated_at'])) ?>更新 ·
          <?= $__isPublic ? '公共空间' : ($file['scope'] === 'group' ? '团队空间' : '私有空间') ?>
          <?php if ($__oiLabel !== ''): ?><span class="badge oi-badge <?= e($__oi) ?>"><?= icon($__oi === 'source' ? 'code' : 'download', 11) ?> <?= e($__oiLabel) ?></span><?php endif; ?>
          <?php if ($need_pw): ?><span class="badge warn"><?= icon('lock', 11) ?> 需要密码</span><?php endif; ?>
          <?php if ($__isPublic && empty($guest_visible)): ?><span class="badge">仅登录可见</span><?php endif; ?>
        </p>
      </div>
    </div>
  </div>
  <div class="page-actions">
    <?php if (!empty($can_download)): ?><a class="btn" href="<?= e($download_href) ?>"><?= icon('download', 16) ?> 下载</a><?php endif; ?>
    <?php if (!$__isPublic && !$__isDir): ?>
      <form method="post" action="<?= e(url('files/action')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="star">
        <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
        <input type="hidden" name="scope" value="<?= e($file['scope']) ?>">
        <input type="hidden" name="group" value="<?= $file['scope'] === 'group' ? (int) $file['owner_id'] : 0 ?>">
        <input type="hidden" name="dir" value="<?= (int) $file['parent'] ?>">
        <button class="btn ghost" type="submit"><?= icon('star', 16) ?> <?= !empty($file['starred']) ? '取消收藏' : '收藏' ?></button>
      </form>
    <?php endif; ?>
    <?php if ($__shareActive || !empty($can_share)): ?>
      <a class="btn ghost" href="#share"><?= icon('share', 16) ?> 分享</a>
    <?php endif; ?>
  </div>
</div>

<div class="detail-layout">
  <div class="detail-main">
    <?php if ($__oiLabel !== ''): ?>
    <section class="card oi-resource-card">
      <div class="oi-resource-head">
        <span class="oi-resource-mark <?= e($__oi) ?>"><?= icon($__oi === 'source' ? 'code' : 'download', 20) ?></span>
        <div class="oi-resource-title">
          <div class="oi-resource-kicker"><?= e($__oiLabel) ?><?php if ($__oiVersion !== ''): ?> · <?= e($__oiVersion) ?><?php endif; ?></div>
          <p class="muted small"><?= $__oi === 'source' ? '源码按原文件保存，可在线查看并一键复制；下载后按说明编译。' : '预编译包下载后先核对 SHA-256，再按运行说明解压或安装。' ?></p>
        </div>
        <div class="oi-resource-actions">
          <?php if (!empty($can_download)): ?><a class="btn sm" href="<?= e($download_href) ?>"><?= icon('download', 15) ?> 下载<?= $__oi === 'source' ? '源码' : '程序' ?></a><?php endif; ?>
          <?php if ($__oi === 'source' && $kind === 'text' && !$need_pw): ?><button class="btn sm ghost" type="button" data-copy-code="#sourceCode" data-copy-label="源码已复制"><?= icon('copy', 15) ?> 复制源码</button><?php endif; ?>
        </div>
      </div>
      <div class="oi-resource-meta">
        <?php if ($__oiLang !== ''): ?><span><b>语言</b><?= e($__oiLang) ?></span><?php endif; ?>
        <?php if ($__oiPlatform !== ''): ?><span><b>平台</b><?= e($__oiPlatform) ?></span><?php endif; ?>
        <span><b>大小</b><?= e(fmt_size($file['size'])) ?></span>
        <?php if ($__oiSha !== ''): ?><span class="oi-sha"><b>SHA-256</b><code><?= e($__oiSha) ?></code><button class="btn sm ghost" type="button" data-copy="<?= e($__oiSha) ?>" data-copy-label="校验值已复制">复制</button></span><?php endif; ?>
      </div>
      <?php if ($__oiBuild !== ''): ?>
        <div class="oi-build-note"><b>构建 / 运行说明</b><pre><?= e($__oiBuild) ?></pre></div>
      <?php endif; ?>
    </section>
    <?php endif; ?>
    <?php if (!empty($can_rename) || !empty($can_delete) || !empty($can_purge)): ?>
      <section class="card detail-edit">
        <?php if (!empty($can_rename)): ?>
          <form method="post" action="<?= e(url('files/action')) ?>" class="form detail-meta-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="meta">
            <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
            <input type="hidden" name="scope" value="<?= e($file['scope']) ?>">
            <input type="hidden" name="dir" value="<?= (int) $file['parent'] ?>">
            <div class="detail-meta-grid">
              <label class="field"><span>标题 <em class="muted">留空则显示文件名</em></span><input type="text" name="title" value="<?= e($file['title']) ?>" placeholder="例如：2026 年度备份"></label>
              <label class="field"><span>描述</span><textarea name="description" rows="4" placeholder="补充用途、来源或注意事项"><?= e($file['description']) ?></textarea></label>
              <label class="field field-wide"><span>标签 <em class="muted">逗号分隔，最多 8 个</em></span><input type="text" name="tags" value="<?= e(isset($file['tags']) ? $file['tags'] : '') ?>" maxlength="180" placeholder="例如：项目资料, 2026, 备份"></label>
              <?php if (ND_OI_EDITION && !$__isDir): ?>
              <div class="oi-meta-fields field-wide">
                <div class="oi-meta-head"><?= icon('code', 15) ?> OI 资源信息 <span class="muted small">普通文件保持“不标记”即可</span></div>
                <div class="oi-meta-grid">
                  <label class="field"><span>资源类型</span>
                    <select name="oi_kind">
                      <option value=""<?= $__oi === '' ? ' selected' : '' ?>>不标记</option>
                      <option value="source"<?= $__oi === 'source' ? ' selected' : '' ?>>OI 源码</option>
                      <option value="binary"<?= $__oi === 'binary' ? ' selected' : '' ?>>OI 预编译包</option>
                    </select>
                  </label>
                  <label class="field"><span>语言 / 标准</span><input type="text" name="oi_lang" maxlength="40" value="<?= e($__oiLang) ?>" placeholder="例如 C++17"></label>
                  <label class="field"><span>目标平台</span><input type="text" name="oi_platform" maxlength="40" value="<?= e($__oiPlatform) ?>" placeholder="例如 Windows x64"></label>
                  <label class="field"><span>版本</span><input type="text" name="oi_version" maxlength="40" value="<?= e($__oiVersion) ?>" placeholder="例如 1.0.0"></label>
                  <label class="field field-wide"><span>构建 / 运行说明</span><textarea name="oi_build" rows="3" placeholder="编译命令、依赖、入口文件或运行参数"><?= e($__oiBuild) ?></textarea></label>
                </div>
                <p class="muted small">保存时会重新计算 SHA-256；源码留空语言、预编译包留空平台时按扩展名自动识别。</p>
              </div>
              <?php endif; ?>
              <div class="detail-meta-foot"><button class="btn sm" type="submit"><?= icon('check', 15) ?> 保存信息</button></div>
            </div>
          </form>
        <?php endif; ?>
        <div class="detail-edit-ops">
          <span class="detail-ops-label">操作</span>
          <div class="detail-ops">
            <?php if (!empty($can_rename) && !$__isDir): ?>
              <button class="btn sm ghost" type="button" data-op="rename" data-id="<?= (int) $file['id'] ?>" data-name="<?= e($file['name']) ?>" data-scope="<?= e($file['scope']) ?>" data-group="<?= $file['scope'] === 'group' ? (int) $file['owner_id'] : 0 ?>" data-dir="<?= (int) $file['parent'] ?>"><?= icon('edit', 15) ?> 重命名</button>
              <button class="btn sm ghost" type="button" data-op="pw" data-id="<?= (int) $file['id'] ?>" data-scope="<?= e($file['scope']) ?>" data-group="<?= $file['scope'] === 'group' ? (int) $file['owner_id'] : 0 ?>" data-dir="<?= (int) $file['parent'] ?>"><?= icon('lock', 15) ?> 下载密码</button>
            <?php endif; ?>
            <?php if (!empty($can_move)): ?>
              <button class="btn sm ghost" type="button" data-dest="move" data-id="<?= (int) $file['id'] ?>" data-scope="<?= e($file['scope']) ?>" data-group="<?= $file['scope'] === 'group' ? (int) $file['owner_id'] : 0 ?>"><?= icon('folder', 15) ?> 移动到</button>
              <button class="btn sm ghost" type="button" data-dest="copy" data-id="<?= (int) $file['id'] ?>" data-scope="<?= e($file['scope']) ?>" data-group="<?= $file['scope'] === 'group' ? (int) $file['owner_id'] : 0 ?>"><?= icon('plus', 15) ?> 复制到</button>
            <?php endif; ?>
            <?php if (!empty($can_delete)): ?>
              <form method="post" action="<?= e(url('files/action')) ?>" data-confirm="移入回收站？可以之后恢复">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
                <input type="hidden" name="scope" value="<?= e($file['scope']) ?>">
                <input type="hidden" name="dir" value="<?= (int) $file['parent'] ?>">
                <button class="btn sm ghost danger" type="submit"><?= icon('trash', 15) ?> 删除</button>
              </form>
            <?php endif; ?>
            <?php if (!empty($can_purge)): ?>
              <form method="post" action="<?= e(url('files/action')) ?>" data-confirm="彻底删除后无法恢复，确定？">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="purge">
                <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
                <input type="hidden" name="scope" value="<?= e($file['scope']) ?>">
                <input type="hidden" name="dir" value="<?= (int) $file['parent'] ?>">
                <button class="btn sm ghost danger" type="submit"><?= icon('trash', 15) ?> 彻底删除</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <div class="card detail-media media-<?= e($kind) ?>">
      <?php if ($need_pw): ?>
        <div class="empty">
          <?= icon('lock', 32) ?>
          <p>这个文件设置了下载密码，输入密码后才能预览和下载</p>
          <a class="btn sm" href="<?= e($download_href) ?>">输入密码</a>
        </div>
      <?php elseif ($kind === 'image'): ?>
        <img class="preview-image" src="<?= e($preview_href) ?>" alt="<?= e($file['name']) ?>">
      <?php elseif ($kind === 'text'): ?>
        <pre class="preview-text" id="sourceCode"><?= e($text) ?></pre>
      <?php elseif ($kind === 'video'): ?>
        <video class="preview-video" controls preload="metadata" src="<?= e($preview_href) ?>"></video>
      <?php elseif ($kind === 'audio'): ?>
        <div class="preview-audio">
          <?= icon('file', 40) ?>
          <audio controls preload="metadata" src="<?= e($preview_href) ?>"></audio>
        </div>
      <?php else: ?>
        <div class="empty">
          <?= icon(kind_icon($kind), 34) ?>
          <p>这种类型不支持在线预览，下载后用本地软件打开</p>
          <a class="btn" href="<?= e($download_href) ?>"><?= icon('download', 16) ?> 下载文件</a>
        </div>
      <?php endif; ?>
    </div>
  <section class="card detail-share-card" id="share">
    <div class="detail-share-head">
      <div>
        <h3><?= icon('share', 15) ?> 分享与直链</h3>
        <p class="muted small">分享链接是文件落地页，适合发给站外的人；文件直链直接指向文件本体。两者都经过服务端权限与下载密码校验。</p>
      </div>
    </div>
    <div class="detail-share-grid">
      <div class="detail-share-col">
            <h3><?= icon('share', 15) ?> 文件分享</h3>
            <?php if ($__shareActive): ?>
              <p class="muted small">分享链接打开后是文件落地页；有下载密码时必须在服务端验证后才能下载。</p>
              <div class="link-box">
                <input type="text" readonly value="<?= e($link) ?>" onclick="this.select()">
                <button class="btn sm" type="button" data-copy="<?= e($link) ?>">复制分享链接</button>
              </div>
              <p class="muted small">
                <?php if ($__expire === ''): ?>分享状态：永久有效
                <?php elseif ($__expired): ?>分享状态：<span class="danger-text">已过期</span>
                <?php else: ?>分享状态：有效期至 <?= e($__expire) ?>
                <?php endif; ?>
                · 下载行为会记录访问者账号与 IP。
              </p>
              <?php if (!empty($can_share)): ?>
                <div class="detail-share-form">
                  <form method="post" action="<?= e(url('files/action')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="share">
                    <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
                    <input type="hidden" name="scope" value="<?= e($file['scope']) ?>">
                    <input type="hidden" name="dir" value="<?= (int) $file['parent'] ?>">
                    <select name="days">
                      <option value="0"<?= $__expire === '' ? ' selected' : '' ?>>永久有效</option>
                      <option value="1">1 天</option>
                      <option value="7">7 天</option>
                      <option value="30">30 天</option>
                    </select>
                    <label class="check"><input type="checkbox" name="regen" value="1"> 换新链接</label>
                    <button class="btn sm" type="submit">更新分享</button>
                  </form>
                  <form method="post" action="<?= e(url('files/action')) ?>" data-confirm="只关闭你自己生成的分享链接，不影响其他人的链接。确定？">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="unshare">
                    <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
                    <input type="hidden" name="scope" value="<?= e($file['scope']) ?>">
                    <input type="hidden" name="dir" value="<?= (int) $file['parent'] ?>">
                    <button class="btn sm ghost danger" type="submit">关闭分享</button>
                  </form>
                </div>
              <?php endif; ?>
            <?php else: ?>
              <p class="muted small">
                <?php if ($__expired): ?>分享已关闭或过期，旧链接已失效。重新创建会生成新链接。
                <?php else: ?>还没有创建分享链接。创建后其他人才可以通过分享页访问这个文件。
                <?php endif; ?>
              </p>
              <?php if (!empty($can_share)): ?>
                <form method="post" action="<?= e(url('files/action')) ?>" class="detail-share-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="share">
                  <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
                  <input type="hidden" name="scope" value="<?= e($file['scope']) ?>">
                  <input type="hidden" name="dir" value="<?= (int) $file['parent'] ?>">
                  <input type="hidden" name="regen" value="1">
                  <select name="days">
                    <option value="7" selected>7 天</option>
                    <option value="1">1 天</option>
                    <option value="30">30 天</option>
                    <option value="0">永久有效</option>
                  </select>
                  <button class="btn sm" type="submit"><?= icon('share', 15) ?> 创建分享链接</button>
                </form>
              <?php endif; ?>
            <?php endif; ?>
      </div>
      <div class="detail-share-col">
        <h3><?= icon('link', 15) ?> 文件直链</h3>
        <p class="muted small">直接指向文件本体，不经过分享页。私有文件需要登录且具备权限，密码仍由服务端校验，不能靠 URL 参数绕过。</p>
        <div class="link-box">
          <input type="text" readonly value="<?= e($direct_link) ?>" onclick="this.select()">
          <button class="btn sm" type="button" data-copy="<?= e($direct_link) ?>">复制文件直链</button>
        </div>
      </div>
    </div>
  </section>

  <?php if (!edition_oi()): ?>
  <section class="card article-comments detail-history" id="comments">
    <div class="card-head">
      <h3><?= icon('comment', 18) ?> 文件讨论 <span class="muted small"><?= count($comments) ?></span></h3>
      <span class="muted small">登录成员可以交流文件用途和注意事项</span>
    </div>
    <?php if ($can_comment): ?>
      <form method="post" action="<?= e(url('file/comment')) ?>" class="reply-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="comment">
        <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
        <textarea name="content" rows="3" maxlength="1000" placeholder="写下你的评论…" required></textarea>
        <div class="reply-form-foot">
          <span class="muted small">评论会通知上传者；请勿发布隐私信息。</span>
          <button class="btn sm" type="submit"><?= icon('send', 15) ?> 发布评论</button>
        </div>
      </form>
    <?php elseif ($need_pw): ?>
      <div class="reply-login muted">文件受下载密码保护，解锁后才能参与讨论。</div>
    <?php else: ?>
      <div class="reply-login muted">当前文件暂不支持评论。</div>
    <?php endif; ?>

    <?php if (!$comments): ?>
      <div class="empty small-empty"><?= icon('comment', 26) ?><p>还没有评论，来说两句吧</p></div>
    <?php else: ?>
      <div class="reply-list">
        <?php foreach ($comments as $c): ?>
          <?php
          $cu = isset($comment_users[(int) $c['user_id']]) ? $comment_users[(int) $c['user_id']] : null;
          $cn = social_user_display($cu);
          $cav = mb_strtoupper(mb_substr($cn, 0, 1, 'UTF-8'), 'UTF-8');
          ?>
          <div class="reply-item" id="comment-<?= (int) $c['id'] ?>">
            <?php if ($cu): ?><a class="avatar sm" href="<?= e(url('profile', array('id' => (int) $cu['id']))) ?>"><?= e($cav) ?></a><?php else: ?><span class="avatar sm">?</span><?php endif; ?>
            <div class="reply-body">
              <div class="reply-meta">
                <?php if ($cu): ?><a href="<?= e(url('profile', array('id' => (int) $cu['id']))) ?>"><b><?= e($cn) ?></b></a><?php else: ?><b>已注销用户</b><?php endif; ?>
                <span class="muted small"><?= e(time_ago($c['created_at'])) ?></span>
              </div>
              <p class="reply-text"><?= nl2br(e($c['content'])) ?></p>
              <?php if (!empty($comment_can_delete[(int) $c['id']])): ?>
                <div class="reply-actions">
                  <form method="post" action="<?= e(url('file/comment')) ?>" data-confirm="删除这条评论？">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="comment_delete">
                    <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
                    <input type="hidden" name="comment_id" value="<?= (int) $c['id'] ?>">
                    <button class="btn sm ghost danger" type="submit">删除</button>
                  </form>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>
  </div>

  <aside class="card detail-side">
    <h3>文件信息</h3>
    <dl class="info-list">
      <div><dt>FileID</dt><dd>#<?= (int) $file['id'] ?></dd></div>
      <div><dt>大小</dt><dd><?= e(fmt_size($file['size'])) ?></dd></div>
      <div><dt>类型</dt><dd title="<?= e($file['mime']) ?>"><?= e($file['mime'] !== '' ? $file['mime'] : '未知') ?></dd></div>
      <div><dt>空间</dt><dd><?= $__isPublic ? '公共空间' : ($file['scope'] === 'group' ? '团队空间 · ' . e($group ? $group['name'] : ('#' . (int) $file['owner_id'])) : '私有空间') ?></dd></div>
      <div><dt>上传者</dt><dd><?= e($uploader ? $uploader['username'] : ((int) $file['owner_id'] === 1 ? 'InitUser' : '已注销用户')) ?></dd></div>
      <div><dt>上传时间</dt><dd><?= e($file['created_at']) ?></dd></div>
      <div><dt>修改时间</dt><dd><?= e($file['updated_at']) ?></dd></div>
      <?php if ($__oiLabel !== ''): ?>
        <div><dt>OI 类型</dt><dd><?= e($__oiLabel) ?></dd></div>
        <?php if ($__oiLang !== ''): ?><div><dt>语言</dt><dd><?= e($__oiLang) ?></dd></div><?php endif; ?>
        <?php if ($__oiPlatform !== ''): ?><div><dt>平台</dt><dd><?= e($__oiPlatform) ?></dd></div><?php endif; ?>
        <?php if ($__oiVersion !== ''): ?><div><dt>版本</dt><dd><?= e($__oiVersion) ?></dd></div><?php endif; ?>
        <?php if ($__oiSha !== ''): ?><div><dt>SHA-256</dt><dd class="oi-sha-cell" title="<?= e($__oiSha) ?>"><?= e(substr($__oiSha, 0, 16)) ?>…</dd></div><?php endif; ?>
      <?php endif; ?>
      <div><dt>标签</dt><dd class="detail-tags"><?php $__tags = isset($file['tags']) && $file['tags'] !== '' ? explode(',', $file['tags']) : array(); ?><?php if ($__tags): ?><?php foreach ($__tags as $__tag): ?><a class="tag" href="<?= e($file['scope'] === 'public' ? url('public', array('q' => $__tag)) : ($file['scope'] === 'group' ? url('team', array('id' => (int) $file['owner_id'], 'q' => $__tag)) : url('files', array('q' => $__tag)))) ?>"><?= e($__tag) ?></a><?php endforeach; ?><?php else: ?>—<?php endif; ?></dd></div>
      <div><dt>上传 IP</dt><dd><?= e(!empty($upload_log['ip']) ? $upload_log['ip'] : '—') ?></dd></div>
      <div><dt>下载次数</dt><dd><?= (int) $dl_count ?></dd></div>
      <div><dt>下载密码</dt><dd><?= $file['pw'] !== '' ? '已设置' : '无' ?></dd></div>
      <?php if ($__isPublic): ?>
        <div><dt>访客可见</dt><dd><?= !empty($guest_visible) ? '是' : '否' ?></dd></div>
      <?php endif; ?>
    </dl>

    <?php if (!empty($versions)): ?>
      <h3 class="side-subtitle">历史版本</h3>
      <ul class="version-list">
        <?php foreach ($versions as $v): ?>
          <li><span><b>v<?= (int) $v['version'] ?></b> · <?= e(fmt_size($v['size'])) ?></span><span class="muted small"><?= e(time_ago($v['created_at'])) ?></span><a class="icon-btn" href="<?= e(url('file/version', array('id' => (int) $file['id'], 'v' => (int) $v['version']))) ?>" title="下载这个版本"><?= icon('download', 14) ?></a><?php if (!edition_oi()): ?><form method="post" action="<?= e(url('files/action')) ?>" data-confirm="恢复到 v<?= (int) $v['version'] ?>？当前内容会先保存为新版本。"><?= csrf_field() ?><input type="hidden" name="action" value="restore_version"><input type="hidden" name="id" value="<?= (int) $file['id'] ?>"><input type="hidden" name="scope" value="<?= e($file['scope']) ?>"><input type="hidden" name="group" value="<?= $group ? (int) $group['id'] : 0 ?>"><input type="hidden" name="dir" value="<?= (int) $file['parent'] ?>"><input type="hidden" name="v" value="<?= (int) $v['version'] ?>"><button class="icon-btn" type="submit" title="恢复这个版本"><?= icon('restore', 14) ?></button></form><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </aside>



  <?php if ($can_see_logs): ?>
    <section class="card detail-history">
      <div class="card-head">
        <h3>下载记录</h3>
        <span class="muted small">最近 <?= count($recent) ?> 条</span>
      </div>
      <?php if (!$recent): ?>
        <p class="muted small pad">还没有人下载这个文件。</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table slim">
            <thead><tr><th>时间</th><th>用户</th><th>IP</th><th>方式</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $r): ?>
              <tr>
                <td class="muted"><?= e($r['created_at']) ?></td>
                <td><?= e($r['username'] !== '' ? $r['username'] : '游客') ?></td>
                <td class="muted"><?= e($r['ip']) ?></td>
                <td class="muted"><?= $r['kind'] === 'preview' ? '预览' : '下载' ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</div>

<dialog class="dialog" id="opDialog">
  <form method="post" action="<?= e(url('files/action')) ?>" id="opForm">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="">
    <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
    <input type="hidden" name="scope" value="<?= e($file['scope']) ?>">
    <input type="hidden" name="group" value="<?= $file['scope'] === 'group' ? (int) $file['owner_id'] : 0 ?>">
    <input type="hidden" name="dir" value="<?= (int) $file['parent'] ?>">
    <h3 id="opTitle">操作</h3>
    <div id="opFields" class="dialog-fields"></div>
    <menu class="dialog-actions">
      <button class="btn ghost" type="button" data-close>取消</button>
      <button class="btn" type="submit">确定</button>
    </menu>
  </form>
</dialog>
