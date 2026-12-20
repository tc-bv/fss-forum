<?php
$__base = url('team', array('id' => (int) $g['id']));
$__oi = url('team/oi', array('id' => (int) $g['id']));
$__pct = $stats['total'] > 0 ? min(100, (int) round($stats['done'] * 100 / $stats['total'])) : 0;
?>
<div class="page-head">
  <div>
    <nav class="crumbs">
      <a href="<?= e(url('teams')) ?>"><?= e(ed_text('团队空间', '战队空间')) ?></a><span class="sep">/</span>
      <a href="<?= e($__base) ?>"><?= e($g['name']) ?></a><span class="sep">/</span>
      <span>竞赛与训练</span>
    </nav>
    <h1>竞赛与训练</h1>
    <p class="muted">比赛和训练题单只挂外站链接，站内记录进度、完成榜、题解与公告。</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="<?= e($__base) ?>"><?= icon('folder', 16) ?> 战队资料</a>
    <?php if ($can_manage): ?><a class="btn" href="<?= e(url('team/oi/announcements', array('id' => (int) $g['id']))) ?>"><?= icon('bell', 16) ?> 发布公告</a><?php endif; ?>
  </div>
</div>

<nav class="oi-nav">
  <a class="is-on" href="<?= e($__oi) ?>"><?= icon('book', 16) ?> 概览</a>
  <a href="<?= e(url('team/oi/announcements', array('id' => (int) $g['id']))) ?>"><?= icon('bell', 16) ?> 公告</a>
  <a href="<?= e($__base) ?>"><?= icon('folder', 16) ?> 文件</a>
  <?php if ($can_manage): ?><a href="<?= e(url('team/settings', array('id' => (int) $g['id']))) ?>"><?= icon('settings', 16) ?> 团队设置</a><?php endif; ?>
</nav>

<div class="oi-stats">
  <div class="oi-stat"><span>比赛与题单</span><b><?= count($contests) ?><small> 个</small></b></div>
  <div class="oi-stat"><span>题目总数</span><b><?= (int) $stats['total'] ?><small> 题</small></b></div>
  <div class="oi-stat"><span>我的完成</span><b><?= (int) $stats['done'] ?><small> / <?= (int) $stats['total'] ?> 题</small></b></div>
  <div class="oi-stat"><span>我的进行中</span><b><?= (int) $stats['doing'] ?><small> 题</small></b></div>
</div>

<div class="oi-layout">
  <div class="oi-stack">
    <section class="card">
      <div class="card-toolbar">
        <span class="card-title">比赛与题单</span>
        <span class="muted small">共 <?= count($contests) ?> 个</span>
      </div>
      <?php if (!$contests): ?>
        <div class="oi-empty"><?= icon('book', 30) ?><p>还没有比赛或训练题单。<?= $can_manage ? '从下面创建一个。' : '等管理员发布。' ?></p></div>
      <?php else: ?>
        <div class="oi-contest-list">
          <?php foreach ($contests as $c): $st = oi_contest_status($c); $startTs = $c['start_at'] !== '' ? strtotime($c['start_at']) : 0; ?>
            <article class="oi-contest-row">
              <div class="oi-contest-date">
                <?php if ($startTs): ?><b><?= e(date('d', $startTs)) ?></b><span><?= e(date('m月', $startTs)) ?></span><?php else: ?><b>∞</b><span>长期</span><?php endif; ?>
              </div>
              <div class="oi-contest-main">
                <h3><a href="<?= e(url('team/oi/contest', array('id' => (int) $g['id'], 'cid' => (int) $c['id']))) ?>"><?= e($c['title']) ?></a> <span class="oi-status <?= e($st['key']) ?>"><?= e($st['label']) ?></span></h3>
                <p><?= e($c['description'] !== '' ? $c['description'] : '暂无说明') ?></p>
                <div class="oi-contest-meta">
                  <span><?= icon('list', 13) ?> <?= (int) $c['problem_count'] ?> 题</span>
                  <span><?= icon('clock', 13) ?> <?= $c['start_at'] !== '' ? e(date('m-d H:i', strtotime($c['start_at']))) : '随时' ?><?= $c['end_at'] !== '' ? ' — ' . e(date('m-d H:i', strtotime($c['end_at']))) : '' ?></span>
                  <span><?= $c['kind'] === 'training' ? '训练题单' : '比赛' ?></span>
                </div>
              </div>
              <a class="btn sm ghost" href="<?= e(url('team/oi/contest', array('id' => (int) $g['id'], 'cid' => (int) $c['id']))) ?>">进入</a>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if ($can_manage): ?>
        <details class="oi-create">
          <summary>新建比赛或训练题单</summary>
          <form method="post" action="<?= e($__oi) ?>" class="form">
            <?= csrf_field() ?><input type="hidden" name="action" value="create_contest">
            <div class="oi-form-grid">
              <label class="field full"><span>名称</span><input type="text" name="title" maxlength="120" placeholder="例如 2026 冬季队内赛 / 图论专题训练" required></label>
              <label class="field"><span>类型</span><select name="kind" class="sort-select"><option value="contest">比赛</option><option value="training">训练题单</option></select></label>
              <label class="field"><span>开始时间 <em class="muted">留空表示随时</em></span><input type="datetime-local" name="start_at"></label>
              <label class="field"><span>结束时间 <em class="muted">留空表示长期</em></span><input type="datetime-local" name="end_at"></label>
              <label class="field full"><span>说明</span><textarea name="description" rows="3" placeholder="赛制、难度范围、注意事项"></textarea></label>
            </div>
            <button class="btn" type="submit">创建</button>
          </form>
        </details>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-toolbar"><span class="card-title">战队公告</span><a class="btn sm ghost" href="<?= e(url('team/oi/announcements', array('id' => (int) $g['id']))) ?>">全部</a></div>
      <?php if (!$announcements): ?>
        <div class="oi-empty"><?= icon('bell', 28) ?><p>暂时没有公告。</p></div>
      <?php else: ?>
        <?php foreach ($announcements as $a): ?>
          <article class="oi-announcement">
            <h3><?php if ((int) $a['pinned'] === 1): ?><span class="oi-pin">置顶</span><?php endif; ?><?= e($a['title']) ?></h3>
            <div class="md-body"><?= md_render((string) $a['body']) ?></div>
            <p class="muted small" style="margin:8px 0 0"><?= e(social_user_display(user_by_id((int) $a['created_by']))) ?> · <?= e(time_ago($a['created_at'])) ?></p>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  </div>

  <aside class="oi-stack">
    <section class="card">
      <div class="card-toolbar"><span class="card-title">我的训练进度</span><span class="muted small"><?= $__pct ?>%</span></div>
      <div style="padding:14px 16px">
        <div class="oi-progress-line"><i style="width:<?= $__pct ?>%"></i></div>
        <p class="muted small" style="margin:6px 0 0">已完成 <?= (int) $stats['done'] ?> 题，进行中 <?= (int) $stats['doing'] ?> 题。题目在外站完成，这里只记录队内进度。</p>
      </div>
    </section>

    <section class="card">
      <div class="card-toolbar"><span class="card-title">最近进度</span></div>
      <?php if (!$recent): ?>
        <div class="oi-empty" style="padding:24px"><?= icon('target', 24) ?><p>还没有人标记进度。</p></div>
      <?php else: ?>
        <?php foreach ($recent as $r): $st = (string) $r['status']; ?>
          <div class="oi-sub-row">
            <div class="oi-sub-main">
              <b><a href="<?= e(url('profile', array('id' => (int) $r['user_id']))) ?>"><?= e(social_user_display($r)) ?></a></b>
              <p><?= e($r['label'] !== '' ? $r['label'] . ' · ' : '') ?><?= e($r['title']) ?></p>
            </div>
            <div class="oi-sub-side"><span class="badge <?= $st === 'done' ? 'ok' : ($st === 'doing' ? 'warn' : '') ?>"><?= e(oi_status_label($st)) ?></span><small><?= e(time_ago($r['updated_at'])) ?></small></div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-toolbar"><span class="card-title">战队</span><span class="muted small"><?= (int) $member_count ?> 人</span></div>
      <div style="padding:12px 16px;display:flex;flex-wrap:wrap;gap:6px">
        <?php foreach ($members as $m): ?><a class="badge" href="<?= e(url('profile', array('id' => (int) $m['user_id']))) ?>"><?= e(social_user_display($m)) ?></a><?php endforeach; ?>
      </div>
    </section>
  </aside>
</div>
