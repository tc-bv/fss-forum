<?php $dirName = ''; foreach ($crumbs as $c) { $dirName = $c['name']; } ?>
<?php
$__oiDefault = isset($oi_kind_default) ? (string) $oi_kind_default : '';
if (!in_array($__oiDefault, array('source', 'binary'), true)) { $__oiDefault = ''; }
$__oiHeading = $__oiDefault === 'source' ? '发布源码' : ($__oiDefault === 'binary' ? '发布预编译包' : '上传文件');
?>
<div class="page-head">
  <div>
    <h1 id="uploadPageTitle"><?= e($__oiHeading) ?></h1>
    <nav class="crumbs">
      <a href="<?= e(url('files')) ?>"><?= icon('home', 13) ?> 全部文件</a>
      <?php if ($scope === 'public'): ?>
        <span class="sep">/</span><a href="<?= e(url('public')) ?>">公共空间</a>
      <?php elseif ($scope === 'group' && !empty($team)): ?>
        <span class="sep">/</span><a href="<?= e(url('team', array('id' => (int) $team['id']))) ?>"><?= e($team['name']) ?></a>
      <?php endif; ?>
      <?php foreach ($crumbs as $c): ?>
        <span class="sep">/</span><span><?= e($c['name']) ?></span>
      <?php endforeach; ?>
    </nav>
  </div>
  <div class="page-actions">
    <?php
      $backUrl = $scope === 'group' && !empty($team) ? url('team', array('id' => (int) $team['id'], 'dir' => $dir ? $dir : null)) : ($scope === 'public' ? url('public', array('dir' => $dir)) : url('files', array('dir' => $dir)));
      $backLabel = $scope === 'group' && !empty($team) ? $team['name'] : ($scope === 'public' ? '公共空间' : '我的文件');
    ?>
    <a class="btn ghost" href="<?= e($backUrl) ?>"><?= icon('arrow-left', 16) ?> 返回<?= e($backLabel) ?></a>
  </div>
</div>

<div class="upload-grid">
  <div class="card upload-card">
    <div class="dropzone" id="dropzone" data-dir="<?= (int) $dir ?>" data-scope="<?= e($scope) ?>" data-group="<?= !empty($team) ? (int) $team['id'] : 0 ?>">
      <span class="dropzone-ico"><?= icon('upload', 26) ?></span>
      <p class="dropzone-title">把文件拖到这里</p>
      <p class="muted">单文件最大 <?= e(fmt_size($max_bytes)) ?>，大文件自动分片上传，支持任意类型；选择文件夹时会保留目录结构</p>
      <div class="dropzone-actions">
        <button class="btn" type="button" id="pickFiles"><?= icon('plus', 16) ?> 选择文件</button>
        <button class="btn ghost" type="button" id="pickFolder"><?= icon('folder', 16) ?> 选择整个文件夹</button>
      </div>
      <input type="file" id="fileInput" multiple hidden>
      <input type="file" id="folderInput" webkitdirectory directory multiple hidden>
    </div>

    <div class="upload-options">
      <div class="field">
        <span>上传到</span>
        <div class="segmented scope-seg" id="scopeSeg">
          <?php if ($scope === 'group' && !empty($team)): ?>
            <label class="seg-item is-active">
              <input type="radio" name="scope_ui" value="group" checked>
              <?= icon('users', 15) ?> <?= e($team['name']) ?>
            </label>
          <?php else: ?>
            <label class="seg-item<?= $scope === 'user' ? ' is-active' : '' ?>">
              <input type="radio" name="scope_ui" value="user"<?= $scope === 'user' ? ' checked' : '' ?>>
              <?= icon('lock', 15) ?> 我的空间（私有）
            </label>
            <?php if (!empty($allow_public)): ?>
            <label class="seg-item<?= $scope === 'public' ? ' is-active' : '' ?>">
              <input type="radio" name="scope_ui" value="public"<?= $scope === 'public' ? ' checked' : '' ?>>
              <?= icon('users', 15) ?> 公共空间
            </label>
            <?php endif; ?>
          <?php endif; ?>
        </div>
        <em class="muted scope-hint">
          <?php if ($scope === 'group' && !empty($team)): ?>
            文件保存在「<?= e($team['name']) ?>」团队空间，按目录权限继承；默认组内可见。
          <?php elseif (!empty($allow_public) && !empty($is_private_user)): ?>
            隐私用户可上传公共空间：单文件 ≤ <?= e(fmt_size($privacy_file_max)) ?>，公共累计 ≤ <?= e(fmt_size($privacy_quota)) ?>（已用 <?= e(fmt_size($privacy_used)) ?>）；私有空间不受此限制。
          <?php elseif (!empty($allow_public)): ?>
            私有文件只有你自己能看到，随时可以改成公共。
          <?php else: ?>
            当前账号只能上传到私有空间。
          <?php endif; ?>
        </em>
      </div>
      <label class="field">
        <span>下载密码 <em class="muted">可选，留空则不需要密码</em></span>
        <input type="text" id="uploadPw" value="<?= e($default_pw) ?>" placeholder="例如 4 位数字" autocomplete="off">
      </label>
    </div>

    <?php if (ND_OI_EDITION): ?>
    <div class="upload-oi-panel" id="oiPanel">
      <div class="upload-oi-head">
        <div>
          <h3><?= icon('code', 16) ?> OI 资源标记 <span class="muted small">可选</span></h3>
          <p class="muted small">普通文件不用管这里。要发布源码或预编译包，选一个类型；同一批文件会共用下面的信息，上传后还能在文件详情里单独修改。</p>
        </div>
      </div>
      <div class="oi-kind-seg" id="oiKindSeg">
        <label class="seg-item<?= $__oiDefault === '' ? ' is-active' : '' ?>">
          <input type="radio" name="oi_kind" value=""<?= $__oiDefault === '' ? ' checked' : '' ?>>
          <?= icon('file', 15) ?> 普通文件
        </label>
        <label class="seg-item<?= $__oiDefault === 'source' ? ' is-active' : '' ?>">
          <input type="radio" name="oi_kind" value="source"<?= $__oiDefault === 'source' ? ' checked' : '' ?>>
          <?= icon('code', 15) ?> 发布源码
        </label>
        <label class="seg-item<?= $__oiDefault === 'binary' ? ' is-active' : '' ?>">
          <input type="radio" name="oi_kind" value="binary"<?= $__oiDefault === 'binary' ? ' checked' : '' ?>>
          <?= icon('download', 15) ?> 发布预编译包
        </label>
      </div>

      <div class="oi-upload-fields" data-oi-fields="source"<?= $__oiDefault === 'source' ? '' : ' hidden' ?>>
        <div class="oi-upload-note"><?= icon('code', 15) ?> 源码会原样保存，文件详情提供代码预览和一键复制；工程可以打包成 zip，语言选“源码压缩包”。</div>
        <div class="oi-upload-grid">
          <label class="field"><span>语言 / 标准 <em class="muted">留空按扩展名识别</em></span>
            <select name="oi_lang">
              <option value="">自动识别</option>
              <?php foreach (fs_oi_lang_options() as $__lang): ?><option value="<?= e($__lang) ?>"><?= e($__lang) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label class="field"><span>版本 / 题号 <em class="muted">可选</em></span><input type="text" name="oi_version" maxlength="40" placeholder="例如 v1.2 / P3371"></label>
          <label class="field field-wide"><span>构建或使用说明 <em class="muted">可选，建议写编译命令、依赖和入口文件</em></span><textarea name="oi_build" rows="3" placeholder="例如：g++ -O2 -std=c++17 main.cpp -o main"></textarea></label>
        </div>
      </div>

      <div class="oi-upload-fields" data-oi-fields="binary"<?= $__oiDefault === 'binary' ? '' : ' hidden' ?>>
        <div class="oi-upload-note"><?= icon('download', 15) ?> 预编译包会自动计算 SHA-256，并记录目标平台和版本；下载页先核对校验值，再按说明解压运行。</div>
        <div class="oi-upload-grid">
          <label class="field"><span>目标平台 <em class="muted">留空按扩展名识别</em></span>
            <select name="oi_platform">
              <option value="">自动识别</option>
              <?php foreach (fs_oi_platform_options() as $__plat): ?><option value="<?= e($__plat) ?>"><?= e($__plat) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label class="field"><span>版本 <em class="muted">可选</em></span><input type="text" name="oi_version" maxlength="40" placeholder="例如 1.0.0"></label>
          <label class="field field-wide"><span>运行说明 <em class="muted">可选，建议写依赖、启动参数和已知限制</em></span><textarea name="oi_build" rows="3" placeholder="例如：解压后运行 main.exe，数据从同目录 input.txt 读取"></textarea></label>
        </div>
      </div>

      <p class="muted small oi-upload-foot"><?= icon('alert', 13) ?> 要作为文章或帖子附件，请上传到“公共空间”并留空下载密码：私有、团队和带密码的文件不会出现在附件列表里。</p>
    </div>
    <?php endif; ?>
    <?php if ($wait_sec > 0 && $wait_mb > 0): ?>
      <p class="muted upload-wait-hint"><?= icon('clock', 14) ?> 单个文件超过 <?= (int) $wait_mb ?>MB 时，会先等待 <?= (int) $wait_sec ?> 秒再开始上传。</p>
    <?php endif; ?>
    <div class="upload-summary" id="uploadSummary" hidden>
      <div class="progress"><span id="uploadBar"></span></div>
      <span id="uploadText">0%</span>
    </div>
    <div class="upload-list" id="uploadList"></div>
  </div>

  <aside class="card side-tips">
    <h3><?= icon('alert', 16) ?> 小提示</h3>
    <ul>
      <li>可以一次选中多个文件，也可以直接拖拽整个文件夹，目录结构会自动创建。</li>
      <li>上传到公共空间的文件夹，所有人都能在「公共文件」里看到；文件夹所有者可以设置别人能否重命名、删除或继续上传。</li>
      <li>设置下载密码后，别人打开直链需要先输入密码，所有下载都会记录来源 IP。</li>
      <li>同名文件默认保存为新版本，旧版本可在文件详情里下载；站务也可以切换为自动改名或直接阻止覆盖。</li>
      <?php if (!empty($is_private_user)): ?>
        <li>隐私账号的公共空间有独立限额：单文件 <?= e(fmt_size($privacy_file_max)) ?>、累计 <?= e(fmt_size($privacy_quota)) ?>；私有空间不限。公开文章和公开帖子每天各限 <?= (int) privacy_daily_post_limit() ?> 篇。</li>
      <?php endif; ?>
    </ul>
    <div class="side-stat">
      <span><?= $scope === 'group' && !empty($team) ? '团队已用空间' : '已用空间' ?></span><b><?= e(fmt_size($scope === 'group' && !empty($team) ? nd_group_used_bytes((int) $team['id']) : fs_used_bytes((int) current_user()['id']))) ?></b>
    </div>
  </aside>
</div>
