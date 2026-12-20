<?php $__max = (int) $sticky_max; $__vis = $visibility; ?>
<nav class="crumbs">
  <a href="<?= e(url('forum')) ?>"><?= icon('comment', 13) ?> 帖子区</a>
  <span class="sep">/</span>
  <span>发帖</span>
</nav>

<div class="page-head">
  <div>
    <p class="eyebrow"><?= icon('edit', 12) ?> 新主题</p>
    <h1>发帖</h1>
    <p class="muted">帖子支持 Markdown 和 <code>$...$</code> 数学公式。公开帖会出现在列表，不公开帖只有你和管理员能看到。</p>
  </div>
</div>

<?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="<?= e(url('forum/new')) ?>" class="card forum-editor">
  <?= csrf_field() ?>
  <label class="field">
    <span>标题</span>
    <input type="text" name="title" maxlength="120" value="<?= e($thread_title) ?>" placeholder="一句话说明主题" required autofocus>
  </label>
  <div class="field">
    <span>正文 <em class="muted">Markdown · $...$ 行内公式 · $$...$$ 块公式</em></span>
    <div class="forum-editor-split">
      <textarea name="content" class="editor-textarea" rows="18" required data-live-preview placeholder="# 小标题&#10;&#10;正文……&#10;&#10;行内公式：$a^2+b^2=c^2$"><?= e($thread_content) ?></textarea>
      <div class="forum-preview">
        <div class="forum-preview-head"><span>实时预览</span><em>排版和公式</em></div>
        <div class="md-body forum-preview-body" data-preview-output><p class="muted forum-preview-empty">在左侧写正文，这里会实时显示排版效果。</p></div>
      </div>
    </div>
  </div>

  <?php if (!empty($oi_can_attach)): ?>
    <?php
    $oi_context = 'forum';
    include ND_ROOT . '/views/partials/oi_attachment_picker.php';
    ?>
  <?php endif; ?>

  <fieldset class="field forum-vis-field">
    <legend>谁可以看，谁可以改</legend>
    <div class="forum-vis-options">
      <?php foreach ($visibility_options as $key => $opt): ?>
        <?php $__disabled = $is_private && $key !== 'private' && $public_left <= 0; ?>
        <label class="forum-vis-option<?= $__disabled ? ' is-disabled' : '' ?>">
          <input type="radio" name="visibility" value="<?= e($key) ?>"<?= $__vis === $key ? ' checked' : '' ?><?= $__disabled ? ' disabled' : '' ?>>
          <span class="forum-vis-body">
            <b><?= e($opt['label']) ?></b>
            <em><?= e($opt['hint']) ?></em>
          </span>
        </label>
      <?php endforeach; ?>
    </div>
    <?php if ($is_private): ?>
      <small class="hint">隐私账号每天可发布 <?= (int) $public_limit ?> 个公开帖子，今天还剩 <?= (int) $public_left ?> 个；不公开帖子不限。</small>
    <?php endif; ?>
  </fieldset>

  <div class="field-row">
    <label class="field">
      <span>置顶量 <em class="muted">默认 2，越高越靠前</em></span>
      <input type="number" name="sticky" min="1" max="<?= $__max ?>" value="<?= (int) $sticky ?>" required>
      <small class="hint"><?= $is_private ? '隐私用户上限 ' : '普通用户 1-64，管理员最高 1024。当前账号上限 ' ?><?= $__max ?>。</small>
    </label>
  </div>
  <div class="forum-editor-foot">
    <span class="muted small">公开只读和不公开帖，楼主与管理员可以编辑、锁定、解锁和删除；公开编辑帖没有所有者，任何登录成员都能改正文。</span>
    <button class="btn" type="submit"><?= icon('send', 15) ?> 发布帖子</button>
  </div>
</form>
