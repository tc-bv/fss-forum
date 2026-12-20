<?php
$__private = (int) $me['is_private'] === 1;
$__tabs = array(
    'profile' => array('资料', 'user'),
    'security' => array('安全', 'lock'),
    'appearance' => array('外观', 'grid'),
    'admin' => array('管理员', 'shield'),
    'danger' => array('注销', 'trash'),
);
?>
<div class="page-head">
  <div>
    <h1>账号设置</h1>
    <nav class="crumbs"><span>UserID #<?= (int) $me['id'] ?></span><span class="sep">·</span><span><?= e($me['username']) ?></span><span class="sep">·</span><span><?= $__private ? '隐私用户 · 未绑定邮箱' : e($me['email']) ?></span></nav>
  </div>
  <div class="page-actions">
    <span class="badge"><?= $__private ? '隐私用户' : '普通账号' ?></span>
    <span class="badge"><?= e(fmt_size($used)) ?> <?= $quota > 0 ? '/ ' . e(fmt_size($quota)) : '/ 不限' ?></span>
  </div>
</div>

<div class="settings-layout">
  <nav class="settings-nav card">
    <?php foreach ($__tabs as $k => $t): ?>
      <a class="settings-tab<?= $tab === $k ? ' is-active' : '' ?>" href="<?= e(url('settings', array('tab' => $k))) ?>"><?= icon($t[1], 16) ?> <?= e($t[0]) ?></a>
    <?php endforeach; ?>
  </nav>

  <div class="settings-panel card">
    <?php if ($tab === 'profile'): ?>
      <h2>基本资料</h2>
      <form method="post" action="<?= e(url('settings')) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="profile">
        <label class="field"><span>用户名</span><input type="text" name="username" value="<?= e($me['username']) ?>" required></label>
        <?php if ($__private): ?>
          <div class="alert alert-info">隐私用户不绑定邮箱，也不会收到邮件通知。需要邮箱功能时请注册普通账号。</div>
        <?php else: ?>
          <label class="field"><span>邮箱 <em class="muted">修改后会重新校验可用性</em></span><input type="email" name="email" value="<?= e($me['email']) ?>" required></label>
        <?php endif; ?>
        <label class="field"><span>显示名称 <em class="muted"><?= e(ed_text('可选，文章和主页优先显示', '可选，题解和主页优先显示')) ?></em></span><input type="text" name="display_name" value="<?= e($me['display_name']) ?>" maxlength="30" placeholder="例如：小林"></label>
        <label class="field"><span>个人简介</span><textarea name="bio" maxlength="300" rows="3" placeholder="介绍一下自己，最多 300 字"><?= e($me['bio']) ?></textarea></label>
        <div class="field-row">
          <label class="field"><span>主页链接</span><input type="text" name="website" value="<?= e($me['website']) ?>" maxlength="190" placeholder="https://"></label>
          <label class="field"><span>所在地</span><input type="text" name="location" value="<?= e($me['location']) ?>" maxlength="60" placeholder="例如：上海"></label>
        </div>
        <?php if ($__private): ?>
          <div class="muted small">隐私用户的主页默认不公开，不出现在成员目录。公共功能可用但有限额：公共空间 64MB/文件、256MB 累计，<?= e(ed_text('公开文章和公开帖子每天各 3 篇', '公开题解和公开帖子每天各 3 篇')) ?>，帖子置顶量最高 2。</div>
        <?php else: ?>
          <label class="check"><input type="checkbox" name="profile_public" value="1"<?= (int) $me['profile_public'] === 1 ? ' checked' : '' ?>> 公开我的主页，允许其他成员关注</label>
        <?php endif; ?>
        <div class="meta-row">
          <span>注册时间 <?= e($me['created_at']) ?></span>
          <span>上次登录 <?= e($me['last_login_at'] !== '' ? $me['last_login_at'] : '—') ?></span>
          <span>登录 IP <?= e($me['last_login_ip'] !== '' ? $me['last_login_ip'] : '—') ?></span>
        </div>
        <button class="btn block" type="submit">保存资料</button>
      </form>

    <?php elseif ($tab === 'security'): ?>
      <h2>修改密码</h2>
      <?php if ((int) $me['id'] === 1): ?>
        <div class="alert alert-info">站务账号使用部署时设定的固定密码，不能在这里修改；如需更换，请由部署者调整配置。</div>
      <?php else: ?>
        <form method="post" action="<?= e(url('settings')) ?>" class="form">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="password">
          <label class="field"><span>当前密码</span><input type="password" name="old_password" required autocomplete="current-password"></label>
          <label class="field"><span>新密码</span><input type="password" name="new_password" placeholder="8-128 位" required autocomplete="new-password"></label>
          <label class="field"><span>确认新密码</span><input type="password" name="new_password2" required autocomplete="new-password"></label>
          <button class="btn block" type="submit">更新密码</button>
        </form>
        <p class="muted small">密码使用手写的加盐迭代 SHA-256（60000 轮）保存，只用 PHP 内置 hash()，不依赖 openssl 等扩展。</p>
      <?php endif; ?>

    <?php elseif ($tab === 'appearance'): ?>
      <h2>外观与默认设置</h2>
      <form method="post" action="<?= e(url('settings')) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="appearance">
        <?php
        $__families = array(
            '经典外观' => array(
                'gorgeous' => array('精美', '玻璃质感、渐变光晕与动效，适合大屏和好看优先'),
                'balanced' => array('平衡', '干净的卡片与柔和阴影，日常最舒服的一档'),
                'light' => array('轻量', '纯白极简、零阴影零动画，老机器也飞快'),
                'minimal' => array('极简', '零圆角零模糊零过渡，最低配电脑专用'),
            ),
            '全新 · Editorial' => array(
                'editorial' => array('全量', '纸感、衬线大字与细线网格，完整的官网气质'),
                'editorial-balanced' => array('平衡', '保留版式与纸感，减少装饰，日常更稳'),
                'editorial-light' => array('轻量', '只留排版和线条，去掉重效果'),
                'editorial-minimal' => array('极简', '无动效无阴影，新外观的低配模式'),
            ),
            '全新 · Ember' => array(
                'ember' => array('全量', '奶油纸底、赤陶主色与暖棕导航，云盘和社区共用一套大厂工作台骨架'),
                'ember-balanced' => array('平衡', '压掉背景光晕和重阴影，保留暖色层次与信息密度'),
                'ember-light' => array('轻量', '暖白底、浅杏线，长时间阅读更轻'),
                'ember-minimal' => array('极简', '直角、零阴影、零过渡，低配和键盘操作优先'),
            ),
        );
        ?>
        <?php foreach ($__families as $__family => $__styles): ?>
          <div class="theme-family-head">
            <h3><?= e($__family) ?></h3>
            <?php if ($__family === '全新 · Editorial'): ?><p class="muted small">另一种设计语言：暖纸底色、衬线大标题、细线分栏，不沿用旧主题的卡片堆叠。</p><?php endif; ?>
            <?php if ($__family === '全新 · Ember'): ?><p class="muted small">暖色工作台：奶油纸底、赤陶主色、暖棕导航和细线表格，文章、文件、私信保持同一套密度。</p><?php endif; ?>
          </div>
          <div class="theme-grid theme-grid-4">
            <?php foreach ($__styles as $k => $s): ?>
              <label class="theme-card<?= $theme['style'] === $k ? ' is-active' : '' ?>">
                <input type="radio" name="theme_style" value="<?= e($k) ?>"<?= $theme['style'] === $k ? ' checked' : '' ?> hidden data-theme-pick>
                <span class="theme-swatch swatch-<?= e($k) ?>"><i></i><i></i><i></i></span>
                <b><?= e($s[0]) ?></b>
                <small class="muted"><?= e($s[1]) ?></small>
              </label>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>

        <div class="field">
          <span>明暗</span>
          <div class="segmented" data-mode-group>
            <?php foreach (array('auto' => array('跟随系统', 'monitor'), 'light' => array('浅色', 'sun'), 'dark' => array('深色', 'moon')) as $k => $m): ?>
              <label class="seg-item<?= $theme['mode'] === $k ? ' is-active' : '' ?>">
                <input type="radio" name="theme_mode" value="<?= e($k) ?>"<?= $theme['mode'] === $k ? ' checked' : '' ?>>
                <?= icon($m[1], 15) ?> <?= e($m[0]) ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="field"><span>默认上传到</span>
          <div class="segmented scope-seg">
            <label class="seg-item<?= $pref_public !== '1' ? ' is-active' : '' ?>">
              <input type="radio" name="default_public" value="0"<?= $pref_public !== '1' ? ' checked' : '' ?>><?= icon('lock', 15) ?> 我的空间（私有）
            </label>
            <label class="seg-item<?= $pref_public === '1' ? ' is-active' : '' ?>">
              <input type="radio" name="default_public" value="1"<?= $pref_public === '1' ? ' checked' : '' ?>><?= icon('users', 15) ?> 公共空间
            </label>
          </div>
        </div>
        <label class="field"><span>默认下载密码 <em class="muted">可选</em></span><input type="text" name="default_pw" value="<?= e($pref_pw) ?>" placeholder="留空表示不设置"></label>
        <div class="field"><span>列表密度</span>
          <div class="segmented scope-seg">
            <label class="seg-item<?= $pref_density !== 'compact' ? ' is-active' : '' ?>">
              <input type="radio" name="density" value="comfortable"<?= $pref_density !== 'compact' ? ' checked' : '' ?>> 舒适
            </label>
            <label class="seg-item<?= $pref_density === 'compact' ? ' is-active' : '' ?>">
              <input type="radio" name="density" value="compact"<?= $pref_density === 'compact' ? ' checked' : '' ?>> 紧凑
            </label>
          </div>
        </div>
        <div class="field"><span>默认视图</span>
          <div class="segmented scope-seg">
            <label class="seg-item<?= $pref_view !== 'grid' ? ' is-active' : '' ?>">
              <input type="radio" name="view_mode" value="list"<?= $pref_view !== 'grid' ? ' checked' : '' ?>><?= icon('list', 15) ?> 列表
            </label>
            <label class="seg-item<?= $pref_view === 'grid' ? ' is-active' : '' ?>">
              <input type="radio" name="view_mode" value="grid"<?= $pref_view === 'grid' ? ' checked' : '' ?>><?= icon('grid', 15) ?> 网格
            </label>
          </div>
        </div>
        <div class="theme-family-head"><h3>私信与通知</h3></div>
        <label class="check"><input type="checkbox" name="im_enter_send" value="1"<?= $pref_im_enter === '1' ? ' checked' : '' ?>> Enter 发送，Ctrl+Enter 换行（取消则 Ctrl+Enter 发送）</label>
        <label class="check"><input type="checkbox" name="im_show_online" value="1"<?= $pref_im_online === '1' ? ' checked' : '' ?>> 显示联系人是否在线</label>
        <label class="check"><input type="checkbox" name="im_show_read" value="1"<?= $pref_im_read === '1' ? ' checked' : '' ?>> 显示消息已读状态</label>
        <label class="check"><input type="checkbox" name="im_sound" value="1"<?= $pref_im_sound === '1' ? ' checked' : '' ?>> 新私信提示音</label>
        <div class="field"><span>私信文件发送方式</span>
          <div class="segmented scope-seg">
            <label class="seg-item<?= $pref_im_file_mode !== 'direct' ? ' is-active' : '' ?>">
              <input type="radio" name="im_file_mode" value="link"<?= $pref_im_file_mode !== 'direct' ? ' checked' : '' ?>> 保存到聊天文件，发送分享链接
            </label>
            <label class="seg-item<?= $pref_im_file_mode === 'direct' ? ' is-active' : '' ?>">
              <input type="radio" name="im_file_mode" value="direct"<?= $pref_im_file_mode === 'direct' ? ' checked' : '' ?>> 保存到聊天文件，只发文件
            </label>
          </div>
          <p class="muted small">两种方式都会存到「我的文件 / 聊天文件 / 对方用户名」，占用你的网盘空间；分享链接模式会额外生成可关闭的分享链接。</p>
        </div>
        <p class="muted small">这些偏好保存在服务器端，换设备登录也会跟着你。</p>
        <button class="btn block" type="submit">保存外观</button>
      </form>

    <?php elseif ($tab === 'admin'): ?>
      <h2>管理模式</h2>
      <?php if ($admin_mode): ?>
        <p>你正在以管理员身份运行，可以进入 <a href="<?= e(url('admin')) ?>">管理控制台</a>：<?= e(ed_text('管理用户、浏览全站文件、查看日志。', '管理成员、浏览全站资料、查看日志。')) ?></p>
        <?php if ((int) $me['id'] === 1 || (int) $me['is_admin'] === 1): ?>
          <p class="muted small">你的账号本身具备管理员身份，退出管理模式不会收回权限；普通账号通过密码进入的有效期与登录会话相同。</p>
        <?php endif; ?>
        <form method="post" action="<?= e(url('settings')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="admin_exit">
          <button class="btn ghost" type="submit">退出管理模式</button>
        </form>
      <?php else: ?>
        <p class="muted">输入站点管理员密码，即可临时获得管理员权限（InitUser 除外，它永远拥有最高权限）。</p>
        <form method="post" action="<?= e(url('settings')) ?>" class="form">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="admin_enter">
          <label class="field"><span>管理员密码</span><input type="password" name="admin_password" required autofocus></label>
          <button class="btn block" type="submit"><?= icon('key', 16) ?> 进入管理模式</button>
        </form>
      <?php endif; ?>

    <?php else: ?>
      <h2>注销账号</h2>
      <?php if ((int) $me['id'] === 1): ?>
        <div class="alert alert-warning">InitUser 是站点的根账号，不能注销。</div>
      <?php else: ?>
        <?php if (!empty($del_confirm)): ?>
          <div class="alert alert-warning">最后一步：输入你的用户名 <b><?= e($me['username']) ?></b> 确认注销。此操作不可撤销。</div>
          <form method="post" action="<?= e(url('settings')) ?>" class="form" data-confirm="最后确认：注销后账号无法登录，确定继续？">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_account">
            <input type="hidden" name="step" value="2">
            <label class="field"><span>用户名</span><input type="text" name="confirm_name" placeholder="<?= e($me['username']) ?>" autocomplete="off" required></label>
            <button class="btn danger block" type="submit"><?= icon('trash', 16) ?> 确认注销</button>
          </form>
          <p class="muted small">不想注销了？<a href="<?= e(url('settings', array('tab' => 'danger'))) ?>">取消</a></p>
        <?php else: ?>
          <p class="muted">注销后账号立即无法登录，个人空间也不再展示。需要两步确认，避免误操作。</p>
          <form method="post" action="<?= e(url('settings')) ?>" class="form" data-confirm="第一步：验证密码后还需要再次确认，继续？">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_account">
            <input type="hidden" name="step" value="1">
            <label class="field"><span>输入密码确认</span><input type="password" name="password" required></label>
            <button class="btn danger block" type="submit">注销我的账号</button>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
