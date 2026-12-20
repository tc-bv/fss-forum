<?php $__max = (int) $sticky_max; $__vis = $visibility; ?>
<nav class="crumbs">
  <a href="<?= e(url('forum')) ?>"><?= icon('comment', 13) ?> 帖子区</a>
  <span class="sep">/</span>
  <a href="<?= e(url('forum/post', array('id' => (int) $thread['id']))) ?>"><?= e($thread['title']) ?></a>
  <span class="sep">/</span>
  <span>编辑</span>
</nav>

<div class="page-head">
  <div>
    <p class="eyebrow"><?= icon('edit', 12) ?> 修改主题</p>
    <h1>编辑帖子</h1>
    <p class="muted"><?= $can_manage ? '保存后立即生效；你也可以调整可见性和置顶量。' : '这是公开编辑帖，你可以修改标题和正文；可见性、置顶和锁定由管理员维护。' ?></p>
  </div>
  <div class="page-actions"><a class="btn ghost" href="<?= e(url('forum/post', array('id' => (int) $thread['id']))) ?>"><?= icon('arrow-left', 16) ?> 返回帖子</a></div>
</div>

<?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="<?= e(url('forum/edit', array('id' => (int) $thread['id']))) ?>" class="card forum-editor">
  <?= csrf_field() ?>
  <label class="field">
    <span>标题</span>
    <input type="text" name="title" maxlength="120" value="<?= e($thread_title) ?>" required autofocus>
  </label>
  <div class="field">
    <span>正文 <em class="muted">Markdown · $...$ 行内公式 · $$...$$ 块公式</em></span>
    <div class="forum-editor-split">
      <textarea name="content" class="editor-textarea" rows="20" required data-live-preview><?= e($thread_content) ?></textarea>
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

  <?php if ($can_manage): ?>
    <fieldset class="field forum-vis-field">
      <legend>谁可以看，谁可以改</legend>
      <div class="forum-vis-options">
        <?php foreach ($visibility_options as $key => $opt): ?>
          <?php $__disabled = $is_private && $key !== 'private' && $__vis === 'private' && $public_left <= 0; ?>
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
        <small class="hint">隐私账号每天可发布 <?= (int) $public_limit ?> 个公开帖子，今天还剩 <?= (int) $public_left ?> 个；改成公开会消耗今天的额度。</small>
      <?php endif; ?>
    </fieldset>

    <div class="field-row">
      <label class="field">
        <span>置顶量 <em class="muted">默认 2，越高越靠前</em></span>
        <input type="number" name="sticky" min="1" max="<?= $__max ?>" value="<?= (int) $sticky ?>" required>
        <small class="hint">当前账号上限 <?= $__max ?>。</small>
      </label>
    </div>
  <?php else: ?>
    <input type="hidden" name="visibility" value="<?= e($__vis) ?>">
    <input type="hidden" name="sticky" value="<?= (int) $sticky ?>">
    <div class="forum-edit-note"><?= icon('users', 15) ?> 公开编辑帖没有所有者：任何登录成员都能修改标题和正文，创建者也不保留锁定、置顶或删除权限。</div>
  <?php endif; ?>

  <div class="forum-editor-foot">
    <span class="muted small"><?= $can_manage ? '锁定后仍可解锁；删除后帖子和回复会从公开列表隐藏。' : '修改会直接覆盖当前内容。' ?></span>
    <button class="btn" type="submit"><?= icon('send', 15) ?> 保存修改</button>
  </div>
</form>
