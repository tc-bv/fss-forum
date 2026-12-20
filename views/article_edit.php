<div class="page-head">
  <div>
    <p class="eyebrow"><?= icon('feather', 12) ?> <?= $is_new ? '新的创作' : '修改文章' ?></p>
    <h1><?= $is_new ? '写文章' : '编辑文章' ?></h1>
    <p class="muted">支持 Markdown：# 标题、**粗体**、列表、代码块、引用、链接、表格，以及 $...$ 数学公式。HTML 会被转义，不能注入脚本。</p>
  </div>
  <div class="page-actions"><a class="btn ghost" href="<?= e(url('articles')) ?>"><?= icon('arrow-left', 16) ?> 返回广场</a></div>
</div>

<form method="post" action="<?= e(url('article/edit', array('id' => $is_new ? null : (int) $article['id']))) ?>" class="article-editor">
  <?= csrf_field() ?>
  <div class="card editor-main">
    <label class="field"><span>标题</span><input type="text" name="title" value="<?= e($article['title']) ?>" maxlength="120" required placeholder="一句话说清楚这篇文章讲什么"></label>
    <label class="field"><span>正文（Markdown）</span><textarea name="content" class="editor-textarea" rows="22" required placeholder="# 小标题&#10;&#10;正文……"><?= e($article['content']) ?></textarea></label>
    <?php if (!empty($oi_can_attach)): ?>
      <?php
      $oi_context = 'article';
      include ND_ROOT . '/views/partials/oi_attachment_picker.php';
      ?>
    <?php endif; ?>
  </div>
  <aside class="card editor-side">
    <h3>发布设置</h3>
    <div class="field"><span>可见范围</span>
      <div class="stacked-options">
        <label class="check"><input type="radio" name="visibility" value="public"<?= $article['visibility'] === 'public' ? ' checked' : '' ?>> 公开：所有人可读，出现在广场</label>
        <label class="check"><input type="radio" name="visibility" value="login"<?= $article['visibility'] === 'login' ? ' checked' : '' ?>> 登录可见：登录成员可读</label>
        <label class="check"><input type="radio" name="visibility" value="private"<?= $article['visibility'] === 'private' ? ' checked' : '' ?>> 私有：仅自己可见，可通过分享链接访问</label>
        <?php if ($is_private): ?>
          <div class="muted small">隐私账号每天可发布 <?= (int) $public_limit ?> 篇公开文章，今天还剩 <?= (int) $public_left ?> 篇；登录可见和私有文章不限。</div>
        <?php endif; ?>
      </div>
    </div>
    <label class="field"><span>标签 <em class="muted">逗号分隔，最多 6 个</em></span><input type="text" name="tags" value="<?= e($article['tags']) ?>" maxlength="160" placeholder="网盘, PHP, 折腾"></label>
    <label class="check"><input type="checkbox" name="allow_reply" value="1"<?= (int) $article['allow_reply'] === 1 ? ' checked' : '' ?>> 允许其他成员回复</label>
    <button class="btn block" type="submit"><?= icon('send', 16) ?> <?= $is_new ? '发布文章' : '保存修改' ?></button>
    <p class="muted small">发布后仍可随时修改标题、正文和公开权限；删除只做软删除，作者可在回收站恢复。</p>
  </aside>
</form>
