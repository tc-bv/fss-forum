<?php
$__gid = (int) $g['id'];
$__oi = url('team/oi', array('id' => $__gid));
$__ann = url('team/oi/announcements', array('id' => $__gid));
?>
<div class="page-head">
  <div>
    <nav class="crumbs">
      <a href="<?= e(url('teams')) ?>"><?= e(ed_text('团队空间', '战队空间')) ?></a><span class="sep">/</span>
      <a href="<?= e($__oi) ?>">竞赛与训练</a><span class="sep">/</span>
      <span>公告</span>
    </nav>
    <h1>战队公告</h1>
    <p class="muted">比赛安排、训练计划、赛后总结都放在这里。</p>
  </div>
  <div class="page-actions"><a class="btn ghost" href="<?= e($__oi) ?>"><?= icon('arrow-left', 16) ?> 返回概览</a></div>
</div>

<nav class="oi-nav">
  <a href="<?= e($__oi) ?>"><?= icon('book', 16) ?> 概览</a>
  <a class="is-on" href="<?= e($__ann) ?>"><?= icon('bell', 16) ?> 公告</a>
</nav>

<div class="oi-layout">
  <div class="oi-stack">
    <section class="card">
      <div class="card-toolbar"><span class="card-title">全部公告</span><span class="muted small"><?= count($announcements) ?> 条</span></div>
      <?php if (!$announcements): ?>
        <div class="oi-empty"><?= icon('bell', 30) ?><p>还没有公告。</p></div>
      <?php else: ?>
        <?php foreach ($announcements as $a): ?>
          <article class="oi-announcement" id="a<?= (int) $a['id'] ?>">
            <h3><?php if ((int) $a['pinned'] === 1): ?><span class="oi-pin">置顶</span><?php endif; ?><?= e($a['title']) ?></h3>
            <div class="md-body"><?= md_render((string) $a['body']) ?></div>
            <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;margin-top:10px">
              <span class="muted small"><?= e(social_user_display(user_by_id((int) $a['created_by']))) ?> · <?= e(time_ago($a['created_at'])) ?><?= $a['updated_at'] !== $a['created_at'] ? ' · 已编辑' : '' ?></span>
              <?php if ($can_manage): ?>
                <span style="display:flex;gap:6px">
                  <form method="post" action="<?= e($__ann) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_announcement"><input type="hidden" name="aid" value="<?= (int) $a['id'] ?>"><button class="btn sm ghost" type="submit"><?= (int) $a['pinned'] === 1 ? '取消置顶' : '置顶' ?></button></form>
                  <form method="post" action="<?= e($__ann) ?>" data-confirm="删除这条公告？"><?= csrf_field() ?><input type="hidden" name="action" value="delete_announcement"><input type="hidden" name="aid" value="<?= (int) $a['id'] ?>"><button class="btn sm ghost danger" type="submit">删除</button></form>
                </span>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  </div>

  <aside class="oi-stack">
    <?php if ($can_manage): ?>
      <section class="card">
        <div class="card-toolbar"><span class="card-title">发布公告</span></div>
        <form method="post" action="<?= e($__ann) ?>" class="form" style="padding:14px 16px">
          <?= csrf_field() ?><input type="hidden" name="action" value="create_announcement">
          <label class="field"><span>标题</span><input type="text" name="title" maxlength="120" required></label>
          <label class="field"><span>正文（Markdown）</span><textarea name="body" rows="7" placeholder="支持 Markdown、表格与 $...$ 公式"></textarea></label>
          <label class="check"><input type="checkbox" name="pinned" value="1"> 置顶</label>
          <button class="btn block" type="submit">发布</button>
        </form>
      </section>
    <?php else: ?>
      <section class="card"><div class="oi-empty"><?= icon('lock', 24) ?><p>只有战队管理员可以发布公告。</p></div></section>
    <?php endif; ?>
  </aside>
</div>
