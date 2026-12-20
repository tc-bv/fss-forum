<?php
$__allContests = 0;
$__allProblems = 0;
foreach ($teams as $t) {
    $__allContests += count($t['contests']);
    $__allProblems += (int) $t['problems'];
}
?>
<div class="page-head">
  <div>
    <nav class="crumbs"><a href="<?= e(url('home')) ?>">首页</a><span class="sep">/</span><span>竞赛与训练</span></nav>
    <h1>竞赛与训练</h1>
    <p class="muted">队内赛和训练题单只挂外站题目链接；站内记录进度、完成榜、题解和公告。</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="<?= e(url('upload', array('scope' => 'public', 'oi' => 'source'))) ?>"><?= icon('code', 16) ?> 发布源码</a>
    <a class="btn ghost" href="<?= e(url('upload', array('scope' => 'public', 'oi' => 'binary'))) ?>"><?= icon('download', 16) ?> 发布预编译包</a>
    <a class="btn ghost" href="<?= e(url('teams')) ?>"><?= icon('users', 16) ?> 团队空间</a>
    <?php if ($is_admin): ?><a class="btn" href="<?= e(url('teams')) ?>"><?= icon('plus', 16) ?> 新建 OI 战队</a><?php endif; ?>
  </div>
</div>

<div class="oi-stats">
  <div class="oi-stat"><span>OI 战队</span><b><?= count($teams) ?><small> 个</small></b></div>
  <div class="oi-stat"><span>比赛与题单</span><b><?= $__allContests ?><small> 个</small></b></div>
  <div class="oi-stat"><span>题目</span><b><?= $__allProblems ?><small> 题</small></b></div>
  <div class="oi-stat"><span>我的身份</span><b style="font-size:1.05rem;line-height:1.5"><?= $is_admin ? '站务' : '参赛成员' ?></b></div>
</div>

<?php if (!$teams): ?>
  <section class="card"><div class="oi-empty"><?= icon('book', 34) ?><p>还没有你可以进入的 OI 战队。<?= $is_admin ? '可以到团队空间创建一个，类型选“OI 战队”。' : '请联系战队管理员邀请你加入。' ?></p><a class="btn ghost" href="<?= e(url('teams')) ?>">去团队空间</a></div></section>
<?php else: ?>
  <div class="oi-layout">
    <div class="oi-stack">
      <?php foreach ($teams as $t): $g = $t['g']; $gid = (int) $g['id']; ?>
        <section class="card">
          <div class="card-toolbar">
            <span class="card-title"><a href="<?= e(url('team/oi', array('id' => $gid))) ?>"><?= e($g['name']) ?></a> <span class="badge team-type-badge type-oi">OI</span></span>
            <a class="btn sm ghost" href="<?= e(url('team/oi', array('id' => $gid))) ?>">进入</a>
          </div>
          <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1px;background:var(--border)">
            <div style="background:var(--panel);padding:12px 16px"><span class="muted small">比赛 / 题单</span><div style="font-size:1.2rem;font-weight:700"><?= count($t['contests']) ?></div></div>
            <div style="background:var(--panel);padding:12px 16px"><span class="muted small">题目</span><div style="font-size:1.2rem;font-weight:700"><?= (int) $t['problems'] ?></div></div>
            <div style="background:var(--panel);padding:12px 16px"><span class="muted small">我的完成</span><div style="font-size:1.2rem;font-weight:700"><?= (int) $t['stats']['done'] ?> <span class="muted" style="font-size:.8rem;font-weight:400">/ <?= (int) $t['stats']['total'] ?></span></div></div>
          </div>
          <?php if (!$t['live']): ?>
            <div class="oi-empty" style="padding:20px"><?= icon('clock', 22) ?><p>暂时没有进行中的比赛，可以进题单继续训练。</p></div>
          <?php else: ?>
            <?php foreach ($t['live'] as $c): ?>
              <div class="oi-contest-row">
                <div class="oi-contest-main">
                  <h3><a href="<?= e(url('team/oi/contest', array('id' => $gid, 'cid' => (int) $c['id']))) ?>"><?= e($c['title']) ?></a> <span class="oi-status <?= e($c['status']['key']) ?>"><?= e($c['status']['label']) ?></span></h3>
                  <div class="oi-contest-meta"><span><?= (int) $c['problem_count'] ?> 题</span><span><?= $c['kind'] === 'training' ? '训练题单' : '比赛' ?></span><?php if ($c['end_at'] !== ''): ?><span>截止 <?= e(date('m-d H:i', strtotime($c['end_at']))) ?></span><?php endif; ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </section>
      <?php endforeach; ?>
    </div>
    <aside class="oi-stack">
      <section class="card">
        <div class="card-toolbar"><span class="card-title">怎么用</span></div>
        <div style="padding:14px 16px;line-height:1.8;font-size:.9rem">
          <p style="margin:0 0 10px"><b>1. 管理员建比赛</b><br>创建比赛或训练题单，单条添加或批量粘贴外站链接。</p>
          <p style="margin:0 0 10px"><b>2. 成员做题</b><br>点链接去洛谷、Codeforces、AtCoder 等外站做题，回来标记进度。</p>
          <p style="margin:0 0 10px"><b>3. 看完成榜</b><br>比赛页按已完成题数排名，同分比较进行中题数。</p>
          <p style="margin:0"><b>4. 公告同步</b><br>训练安排、赛后总结放在战队公告里。</p>
        </div>
      </section>
      <section class="card">
        <div class="card-toolbar"><span class="card-title">支持的外站</span></div>
        <div style="padding:14px 16px;display:flex;flex-wrap:wrap;gap:6px">
          <span class="oi-platform luogu">洛谷</span><span class="oi-platform cf">Codeforces</span><span class="oi-platform atcoder">AtCoder</span><span class="oi-platform other">牛客</span><span class="oi-platform other">VJudge</span><span class="oi-platform other">其他链接</span>
        </div>
        <p class="muted small" style="padding:0 16px 14px;margin:0">只保存标题、链接、平台、难度和标签，不复制题面，不做站内评测。平台按域名自动识别。</p>
      </section>
    </aside>
  </div>
<?php endif; ?>
