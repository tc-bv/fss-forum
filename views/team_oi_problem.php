<?php
$__gid = (int) $g['id'];
$__cid = (int) $c['id'];
$__pid = (int) $p['id'];
$__oi = url('team/oi', array('id' => $__gid));
$__contest = url('team/oi/contest', array('id' => $__gid, 'cid' => $__cid));
$__problem = url('team/oi/problem', array('id' => $__gid, 'pid' => $__pid));
$__label = trim((string) $p['label']) !== '' ? (string) $p['label'] : '?';
$__st = $progress ? (string) $progress['status'] : 'todo';
?>
<div class="page-head">
  <div>
    <nav class="crumbs">
      <a href="<?= e(url('teams')) ?>"><?= e(ed_text('团队空间', '战队空间')) ?></a><span class="sep">/</span>
      <a href="<?= e($__oi) ?>">竞赛与训练</a><span class="sep">/</span>
      <a href="<?= e($__contest) ?>"><?= e($c['title']) ?></a><span class="sep">/</span>
      <span><?= e($__label) ?></span>
    </nav>
    <h1><span class="oi-label" style="vertical-align:middle;margin-right:8px"><?= e($__label) ?></span><?= e($p['title']) ?></h1>
    <p class="muted">
      <span class="oi-platform <?= e(oi_platform_class((string) $p['platform'])) ?>"><?= e($p['platform'] !== '' ? $p['platform'] : '外站') ?></span>
      · <?= e($p['difficulty'] !== '' ? $p['difficulty'] : '未标注难度') ?>
      <?php if (trim((string) $p['tags']) !== ''): ?> · <?= e(trim((string) $p['tags'])) ?><?php endif; ?>
    </p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="<?= e($__contest) ?>"><?= icon('arrow-left', 16) ?> 返回题单</a>
    <?php if (trim((string) $p['source_url']) !== ''): ?><a class="btn" href="<?= e($p['source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('link', 16) ?> 去外站做题</a><?php endif; ?>
  </div>
</div>

<div class="oi-layout">
  <div class="oi-stack">
    <section class="card">
      <div class="card-toolbar"><span class="card-title">外站题目</span><span class="badge <?= $__st === 'done' ? 'ok' : ($__st === 'doing' ? 'warn' : '') ?>"><?= e(oi_status_label($__st)) ?></span></div>
      <div class="oi-external">
        <span class="oi-external-ico"><?= icon('code', 30) ?></span>
        <div>
          <h2><?= e($p['title']) ?></h2>
          <p class="muted">题面、样例与评测都在 <?= e($p['platform'] !== '' ? $p['platform'] : '外站') ?>。这里只记录队内进度和题解，不做站内评测。</p>
          <?php if (trim((string) $p['source_url']) !== ''): ?>
            <a class="btn lg" href="<?= e($p['source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('link', 18) ?> 去 <?= e($p['platform'] !== '' ? $p['platform'] : '外站') ?> 做题</a>
            <div class="oi-url"><?= e($p['source_url']) ?></div>
          <?php else: ?>
            <div class="alert alert-info">这道题还没有填写外站链接，请管理员在右侧补充。</div>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section class="card" id="solutions">
      <div class="card-toolbar"><span class="card-title">题解与讨论</span><span class="muted small"><?= count($solutions) ?> 篇</span></div>
      <?php if (!$solutions): ?>
        <div class="oi-empty" style="padding:24px"><?= icon('comment', 26) ?><p>还没有题解。做完题可以把自己的做法留在这里。</p></div>
      <?php else: ?>
        <?php foreach ($solutions as $sol): ?>
          <article class="oi-announcement">
            <h3><?= e(social_user_display($sol)) ?><span class="muted small" style="font-weight:400"><?= e(time_ago($sol['created_at'])) ?></span></h3>
            <div class="md-body"><?= md_render((string) $sol['body']) ?></div>
            <?php if ($can_manage || (int) $sol['user_id'] === (int) $me['id']): ?>
              <form method="post" action="<?= e($__problem) ?>" style="margin-top:8px" data-confirm="删除这篇题解？">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete_solution"><input type="hidden" name="sid" value="<?= (int) $sol['id'] ?>">
                <button class="btn sm ghost danger" type="submit">删除</button>
              </form>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
      <?php if ($can_write): ?>
        <form method="post" action="<?= e($__problem) ?>" class="form" style="padding:14px 16px;border-top:1px solid var(--border)">
          <?= csrf_field() ?><input type="hidden" name="action" value="add_solution">
          <label class="field"><span>写题解 <em class="muted">Markdown / $...$ 公式</em></span><textarea name="body" rows="4" placeholder="思路、复杂度、易错点" required></textarea></label>
          <button class="btn" type="submit">发布题解</button>
        </form>
      <?php endif; ?>
    </section>
  </div>

  <aside class="oi-stack">
    <section class="card">
      <div class="card-toolbar"><span class="card-title">我的进度</span></div>
      <?php if (!$can_write): ?>
        <p class="muted small" style="padding:14px 16px">加入战队后可以记录进度和写题解。</p>
      <?php else: ?>
        <form method="post" action="<?= e($__problem) ?>" class="form" style="padding:14px 16px">
          <?= csrf_field() ?><input type="hidden" name="action" value="save_progress">
          <div class="oi-progress-btns">
            <?php foreach (array('todo' => '未开始', 'doing' => '进行中', 'done' => '已完成') as $k => $labelText): ?>
              <label><input type="radio" name="status" value="<?= e($k) ?>"<?= $__st === $k ? ' checked' : '' ?>><span><?= e($labelText) ?></span></label>
            <?php endforeach; ?>
          </div>
          <label class="field" style="margin-top:12px"><span>我的备注</span><textarea name="note" rows="3" placeholder="卡在哪、用了什么做法"><?= e($progress ? (string) $progress['note'] : '') ?></textarea></label>
          <button class="btn block" type="submit">保存进度</button>
        </form>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-toolbar"><span class="card-title">题目信息</span></div>
      <ul class="oi-meta-list" style="padding:4px 16px 12px">
        <li><span>平台</span><b><?= e($p['platform'] !== '' ? $p['platform'] : '外站') ?></b></li>
        <li><span>题号</span><b><?= e($__label) ?></b></li>
        <li><span>难度</span><b><?= e($p['difficulty'] !== '' ? $p['difficulty'] : '未标注') ?></b></li>
        <li><span>所属</span><b><a href="<?= e($__contest) ?>"><?= e($c['title']) ?></a></b></li>
      </ul>
    </section>

    <?php if ($can_manage): ?>
      <details class="card oi-create" style="border-top:0">
        <summary>编辑题目</summary>
        <form method="post" action="<?= e($__problem) ?>" class="form">
          <?= csrf_field() ?><input type="hidden" name="action" value="update_problem">
          <div class="oi-form-grid">
            <label class="field"><span>题号</span><input type="text" name="label" maxlength="8" value="<?= e($p['label']) ?>"></label>
            <label class="field"><span>平台</span><input type="text" name="platform" maxlength="20" value="<?= e($p['platform']) ?>"></label>
            <label class="field full"><span>题目名称</span><input type="text" name="title" maxlength="160" value="<?= e($p['title']) ?>" required></label>
            <label class="field full"><span>外站链接</span><input type="url" name="source_url" value="<?= e($p['source_url']) ?>" required></label>
            <label class="field"><span>难度</span><input type="text" name="difficulty" maxlength="20" value="<?= e($p['difficulty']) ?>"></label>
            <label class="field"><span>标签</span><input type="text" name="tags" value="<?= e($p['tags']) ?>"></label>
          </div>
          <button class="btn" type="submit">保存题目</button>
        </form>
        <form method="post" action="<?= e($__problem) ?>" class="form" data-confirm="删除这道题、进度和题解？">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete_problem">
          <button class="btn sm ghost danger" type="submit"><?= icon('trash', 15) ?> 删除题目</button>
        </form>
      </details>
    <?php endif; ?>
  </aside>
</div>
