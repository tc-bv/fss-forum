<?php
$__style = (string) cfg('default_theme_style', 'editorial-balanced');
if (strpos($__style, 'graphite') === 0) {
    $__style = 'ember' . substr($__style, 8);
}
$__mode = cfg('default_theme_mode', 'auto');
?>
<div class="page-head">
  <div>
    <h1>站点设置</h1>
    <nav class="crumbs">
      <span>存在 <code>store/config.db</code></span><span class="sep">·</span>
      <span><?= $is_init ? 'InitUser 可修改全部配置' : '管理员可修改站长开放的部分' ?></span>
    </nav>
  </div>
</div>

<?php include ND_ROOT . '/views/admin_nav.php'; ?>

<div class="admin-grid">
  <div class="card">
    <h2>基本信息</h2>
    <form method="post" action="<?= e(url('admin/settings')) ?>" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="site">
      <label class="field"><span>站点名称</span><input type="text" name="site_name" value="<?= e($config['site_name']) ?>" required></label>
      <label class="field"><span>一句话介绍</span><input type="text" name="site_slogan" value="<?= e($config['site_slogan']) ?>"></label>
      <label class="field"><span>站点公告 <em class="muted">显示在页面顶部，可留空</em></span><textarea name="site_notice" rows="3"><?= e($config['site_notice']) ?></textarea></label>
      <label class="check"><input type="checkbox" name="public_guest" value="1"<?= $config['public_guest'] === '1' ? ' checked' : '' ?>> 游客可以浏览公共文件</label>

      <?php if ($is_init): ?>
        <hr class="hr">
        <label class="check"><input type="checkbox" name="allow_register" value="1"<?= $config['allow_register'] === '1' ? ' checked' : '' ?>> 开放注册</label>
        <label class="field"><span>邮箱校验方式</span>
          <select name="email_check">
            <option value="dns_smtp"<?= $config['email_check'] === 'dns_smtp' ? ' selected' : '' ?>>DNS + SMTP 探测（最严格）</option>
            <option value="dns"<?= $config['email_check'] === 'dns' ? ' selected' : '' ?>>仅 DNS MX 记录</option>
            <option value="off"<?= $config['email_check'] === 'off' ? ' selected' : '' ?>>关闭校验</option>
          </select>
        </label>
        <label class="check"><input type="checkbox" name="email_unknown_pass" value="1"<?= $config['email_unknown_pass'] === '1' ? ' checked' : '' ?>> SMTP 端口不可达时仍允许注册（不推荐，可能放过不存在的邮箱）</label>
        <div class="field-row">
          <label class="field"><span>单文件上限（MB）</span><input type="number" name="max_upload_mb" min="0" value="<?= (int) $config['max_upload_mb'] ?>"></label>
          <label class="field"><span>默认配额（MB，0 不限）</span><input type="number" name="default_quota_mb" min="0" value="<?= (int) $config['default_quota_mb'] ?>"></label>
        </div>
        <div class="field-row">
          <label class="field"><span>大文件阈值（MB）</span><input type="number" name="bigfile_wait_mb" min="0" value="<?= (int) $config['bigfile_wait_mb'] ?>"></label>
          <label class="field"><span>大文件等待（秒，0 不等待）</span><input type="number" name="bigfile_wait_sec" min="0" value="<?= (int) $config['bigfile_wait_sec'] ?>"></label>
        </div>
        <div class="field-row">
          <label class="field"><span>私信附件上限（MB）</span><input type="number" name="im_file_max_mb" min="1" max="2048" value="<?= (int) $config['im_file_max_mb'] ?>"></label>
          <label class="field"><span>私信 WebSocket 端口</span><input type="number" name="im_ws_port" min="1" max="65535" value="<?= (int) $config['im_ws_port'] ?>"></label>
          <label class="field"><span>对外 WebSocket 地址 <em class="muted">可留空</em></span><input type="text" name="im_ws_url" value="<?= e($config['im_ws_url']) ?>" placeholder="wss://example.com/im-ws"></label>
        </div>
        <hr class="hr">
        <h3 class="sub-title">内容与分页</h3>
        <p class="muted small">列表每页数量由站务统一控制；回复顺序只影响楼层展示，不改变楼层号。栈顺序为最新回复在前，队列顺序为最早回复在前。</p>
        <div class="field-row">
          <label class="field"><span>帖子列表每页</span><input type="number" name="forum_thread_page_size" min="5" max="100" value="<?= (int) $config['forum_thread_page_size'] ?>"></label>
          <label class="field"><span>文章列表每页</span><input type="number" name="article_page_size" min="5" max="50" value="<?= (int) $config['article_page_size'] ?>"></label>
          <label class="field"><span>成员列表每页</span><input type="number" name="people_page_size" min="6" max="100" value="<?= (int) $config['people_page_size'] ?>"></label>
        </div>
        <div class="field-row">
          <label class="field"><span>动态列表每页</span><input type="number" name="feed_page_size" min="5" max="100" value="<?= (int) $config['feed_page_size'] ?>"></label>
          <label class="field"><span>回复每页</span><input type="number" name="reply_page_size" min="5" max="100" value="<?= (int) $config['reply_page_size'] ?>"></label>
          <label class="field"><span>回复顺序</span>
            <select name="reply_order">
              <option value="stack"<?= $config['reply_order'] === 'stack' ? ' selected' : '' ?>>栈顺序 · 最新在前</option>
              <option value="queue"<?= $config['reply_order'] === 'queue' ? ' selected' : '' ?>>队列顺序 · 最早在前</option>
            </select>
          </label>
        </div>
        <div class="field-row">
          <label class="field"><span>后台用户每页</span><input type="number" name="admin_user_page_size" min="10" max="100" value="<?= (int) $config['admin_user_page_size'] ?>"></label>
          <label class="field"><span>运行日志每页</span><input type="number" name="log_page_size" min="10" max="200" value="<?= (int) $config['log_page_size'] ?>"></label>
          <label class="field"><span>首页公共文件展示</span><input type="number" name="home_public_limit" min="1" max="24" value="<?= (int) $config['home_public_limit'] ?>"></label>
        </div>

        <hr class="hr">
        <h3 class="sub-title">团队空间与搜索</h3>
        <div class="field-row">
          <label class="field"><span>团队默认配额（MB，0 不限）</span><input type="number" name="group_quota_mb" min="0" value="<?= (int) $config['group_quota_mb'] ?>"></label>
          <label class="field"><span>团队列表每页</span><input type="number" name="group_page_size" min="5" max="100" value="<?= (int) $config['group_page_size'] ?>"></label>
          <label class="field"><span>团队默认可见性</span>
            <select name="group_default_visibility">
              <option value="group"<?= $config['group_default_visibility'] === 'group' ? ' selected' : '' ?>>组内可见</option>
              <option value="site"<?= $config['group_default_visibility'] === 'site' ? ' selected' : '' ?>>全站可见（只读）</option>
              <option value="private"<?= $config['group_default_visibility'] === 'private' ? ' selected' : '' ?>>私有</option>
            </select>
          </label>
          <label class="field"><span>团队默认类型</span>
            <select name="group_default_type">
              <option value="work"<?= $config['group_default_type'] === 'work' ? ' selected' : '' ?>>工作团队</option>
              <option value="oi"<?= $config['group_default_type'] === 'oi' ? ' selected' : '' ?>>OI 团队</option>
              <option value="custom"<?= $config['group_default_type'] === 'custom' ? ' selected' : '' ?>>自定义</option>
            </select>
          </label>
        </div>
        <div class="field-row">
          <label class="field"><span>搜索正文上限（KB，0 只搜文件名）</span><input type="number" name="search_content_kb" min="0" max="8192" value="<?= (int) $config['search_content_kb'] ?>"></label>
          <label class="field"><span>邀请默认有效期（小时，0 永久）</span><input type="number" name="invite_expire_hours" min="0" max="8760" value="<?= (int) $config['invite_expire_hours'] ?>"></label>
          <label class="field"><span>同名文件覆盖保护</span>
            <select name="overwrite_mode">
              <option value="version"<?= $config['overwrite_mode'] === 'version' ? ' selected' : '' ?>>保留为新版本</option>
              <option value="rename"<?= $config['overwrite_mode'] === 'rename' ? ' selected' : '' ?>>自动改名</option>
              <option value="reject"<?= $config['overwrite_mode'] === 'reject' ? ' selected' : '' ?>>拒绝上传</option>
            </select>
          </label>
        </div>
        <label class="check"><input type="checkbox" name="allow_user_create_group" value="1"<?= $config['allow_user_create_group'] === '1' ? ' checked' : '' ?>> 允许普通用户创建团队空间</label>
        <p class="muted small">版本模式会覆盖原文件，并把旧实体备份为历史版本，磁盘占用按版本累计；改名模式保留旧文件不动，新上传自动加序号另存；拒绝模式直接提示同名冲突。</p>

        <div class="field-row">
          <label class="field"><span>默认外观</span>
            <select name="default_theme_style">
              <optgroup label="经典外观">
                <option value="gorgeous"<?= $__style === 'gorgeous' ? ' selected' : '' ?>>精美</option>
                <option value="balanced"<?= $__style === 'balanced' ? ' selected' : '' ?>>平衡</option>
                <option value="light"<?= $__style === 'light' ? ' selected' : '' ?>>轻量</option>
                <option value="minimal"<?= $__style === 'minimal' ? ' selected' : '' ?>>极简</option>
              </optgroup>
              <optgroup label="全新 · Editorial">
                <option value="editorial"<?= $__style === 'editorial' ? ' selected' : '' ?>>全量</option>
                <option value="editorial-balanced"<?= $__style === 'editorial-balanced' ? ' selected' : '' ?>>平衡</option>
                <option value="editorial-light"<?= $__style === 'editorial-light' ? ' selected' : '' ?>>轻量</option>
                <option value="editorial-minimal"<?= $__style === 'editorial-minimal' ? ' selected' : '' ?>>极简</option>
              </optgroup>
              <optgroup label="全新 · Ember">
                <option value="ember"<?= $__style === 'ember' ? ' selected' : '' ?>>全量</option>
                <option value="ember-balanced"<?= $__style === 'ember-balanced' ? ' selected' : '' ?>>平衡</option>
                <option value="ember-light"<?= $__style === 'ember-light' ? ' selected' : '' ?>>轻量</option>
                <option value="ember-minimal"<?= $__style === 'ember-minimal' ? ' selected' : '' ?>>极简</option>
              </optgroup>
            </select>
          </label>
          <label class="field"><span>默认明暗</span>
            <select name="default_theme_mode">
              <option value="auto"<?= $__mode === 'auto' ? ' selected' : '' ?>>跟随系统</option>
              <option value="light"<?= $__mode === 'light' ? ' selected' : '' ?>>浅色</option>
              <option value="dark"<?= $__mode === 'dark' ? ' selected' : '' ?>>深色</option>
            </select>
          </label>
        </div>
      <?php endif; ?>

      <button class="btn block" type="submit">保存站点设置</button>
    </form>
  </div>

  <div class="card">
    <?php if ($is_init): ?>
      <h2>搜索索引</h2>
      <p class="muted small">索引会随上传、改名、移动自动更新。从旧版本升级或怀疑结果不完整时，可以全量重建。</p>
      <form method="post" action="<?= e(url('admin/settings')) ?>" class="form" data-confirm="重建全部搜索索引？文件较多时会执行一段时间。">
        <?= csrf_field() ?><input type="hidden" name="action" value="rebuild_search">
        <button class="btn ghost" type="submit"><?= icon('database', 16) ?> 重建搜索索引</button>
      </form>
      <hr class="hr">
      <h2>管理员密码</h2>
      <p class="muted small">任何登录用户输入这串密码都能进入管理模式；InitUser 永远拥有最高权限。修改后请立刻记住新密码。</p>
      <form method="post" action="<?= e(url('admin/settings')) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="admin_password">
        <label class="field"><span>当前管理员密码</span><input type="password" name="old_password" required></label>
        <label class="field"><span>新的管理员密码</span><input type="password" name="new_password" placeholder="8-128 位" required></label>
        <label class="field"><span>确认新密码</span><input type="password" name="new_password2" required></label>
        <button class="btn block" type="submit">更新管理员密码</button>
      </form>
    <?php else: ?>
      <h2>权限说明</h2>
      <ul class="plain-list">
        <li>你可以调整站点名称、介绍、公告，以及游客能否浏览公共文件。</li>
        <li>注册开关、邮箱校验、上传上限、默认配额与管理员密码由站务账号统一管理。</li>
        <li>彻底删除文件与账号属于站务操作，普通成员的删除只会进入回收站。</li>
      </ul>
    <?php endif; ?>

    <h3 class="sub-title">数据文件</h3>
    <dl class="info-list">
      <div><dt>站点配置</dt><dd><code>store/config.db</code></dd></div>
      <div><dt>用户账号</dt><dd><code>store/users.db</code></dd></div>
      <div><dt>用户个性库</dt><dd><code>store/users/u&lt;ID&gt;.db</code></dd></div>
      <div><dt>公共文件</dt><dd><code>store/public.db</code></dd></div>
      <div><dt>日志</dt><dd><code>store/logs.db</code></dd></div>
    </dl>
  </div>
</div>
