<?php
$__gid = (int) $g['id'];
$__cid = (int) $c['id'];
$__oi = url('team/oi', array('id' => $__gid));
$__contest = url('team/oi/contest', array('id' => $__gid, 'cid' => $__cid));
$__mine = 0;
foreach ($progress as $row) { if ((string) $row['status'] === 'done') { $__mine++; } }
$__total = count($problems);
$__pct = $__total > 0 ? (int) round($__mine * 100 / $__total) : 0;
$__diffColors = array('入门' => '', '普及-' => 'ok', '普及/提高-' => '', '提高+/省选-' => 'warn', '省选/NOI-' => 'danger', 'NOI/NOI+' => 'danger');
?>
<div class="page-head">
  <div>
    <nav class="crumbs">
      <a href="<?= e(url('teams')) ?>"><?= e(ed_text('团队空间', '战队空间')) ?></a><span class="sep">/</span>
      <a href="<?= e($__oi) ?>">竞赛与训练</a><span class="sep">/</span>
      <span><?= e($c['title']) ?></span>
    </nav>
    <h1><?= e($c['title']) ?> <span class="oi-status <?= e($status['key']) ?>"><?= e($status['label']) ?></span></h1>
    <p class="muted"><?= $c['kind'] === 'training' ? '训练题单' : '比赛' ?> · <?= $__total ?> 题 · <?= $c['start_at'] !== '' ? e(date('Y-m-d H:i', strtotime($c['start_at']))) : '随时开始' ?><?= $c['end_at'] !== '' ? ' 至 ' . e(date('Y-m-d H:i', strtotime($c['end_at']))) : '' ?></p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="<?= e($__oi) ?>"><?= icon('arrow-left', 16) ?> 返回概览</a>
  </div>
</div>

<nav class="oi-nav">
  <a class="is-on" href="<?= e($__contest) ?>"><?= icon('list', 16) ?> 题目</a>
  <a href="#standings"><?= icon('target', 16) ?> 完成榜</a>
  <a href="<?= e(url('team/oi/announcements', array('id' => $__gid))) ?>"><?= icon('bell', 16) ?> 公告</a>
</nav>

<?php if (trim((string) $c['description']) !== ''): ?>
  <section class="card" style="margin-bottom:18px">
    <div class="md-body oi-statement" style="padding:18px 22px"><?= md_render((string) $c['description']) ?></div>
  </section>
<?php endif; ?>

<div class="oi-layout">
  <div class="oi-stack">
    <section class="card">
      <div class="card-toolbar">
        <span class="card-title">题目列表</span>
        <span class="muted small"><?= $__total ?> 题 · 我的完成 <?= $__mine ?></span>
      </div>
      <?php if (!$problems): ?>
        <div class="oi-empty"><?= icon('book', 30) ?><p>题单还是空的。<?= $can_manage ? '在右侧添加第一道题。' : '' ?></p></div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table oi-table">
            <thead><tr><th style="width:56px">#</th><th>题目</th><th style="width:96px">平台</th><th style="width:96px">难度</th><th style="width:88px">我的进度</th><th style="width:84px">外站</th></tr></thead>
            <tbody>
            <?php foreach ($problems as $p): $pid = (int) $p['id']; $pr = isset($progress[$pid]) ? (string) $progress[$pid]['status'] : 'todo'; ?>
              <tr>
                <td><a href="<?= e(url('team/oi/problem', array('id' => $__gid, 'pid' => $pid))) ?>" title="查看进度与题解"><span class="oi-label"><?= e($labels[$pid]) ?></span></a></td>
                <td>
                  <?php if (trim((string) $p['source_url']) !== ''): ?><a class="file-name" href="<?= e($p['source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($p['title']) ?> <?= icon('link', 13) ?></a><?php else: ?><a class="file-name" href="<?= e(url('team/oi/problem', array('id' => $__gid, 'pid' => $pid))) ?>"><?= e($p['title']) ?></a><?php endif; ?>
                  <?php if (trim((string) $p['tags']) !== ''): ?><div><?php foreach (preg_split('/[,，\s]+/u', (string) $p['tags']) as $t): if (trim($t) !== ''): ?><span class="oi-tag"><?= e(trim($t)) ?></span><?php endif; endforeach; ?></div><?php endif; ?>
                </td>
                <td><span class="oi-platform <?= e(oi_platform_class((string) $p['platform'])) ?>"><?= e($p['platform'] !== '' ? $p['platform'] : '外站') ?></span></td>
                <td><span class="oi-diff"><?= e($p['difficulty'] !== '' ? $p['difficulty'] : '未标注') ?></span></td>
                <td><span class="badge <?= $pr === 'done' ? 'ok' : ($pr === 'doing' ? 'warn' : '') ?>"><?= e(oi_status_label($pr)) ?></span></td>
                <td><?php if (trim((string) $p['source_url']) !== ''): ?><a class="btn sm ghost" href="<?= e($p['source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('link', 13) ?> 去做</a><?php else: ?><span class="muted small">未填链接</span><?php endif; ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <section class="card" id="standings">
      <div class="card-toolbar">
        <span class="card-title">完成榜</span>
        <span class="muted small">按已完成题数排名，同分比进行中</span>
      </div>
      <?php if (!$standings): ?>
        <div class="oi-empty"><?= icon('target', 28) ?><p>题单还没有题目，完成榜暂时为空。</p></div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table oi-standings">
            <thead><tr><th>#</th><th>成员</th><th style="width:100px">已完成</th><th style="width:100px">进行中</th><th>进度</th></tr></thead>
            <tbody>
            <?php foreach ($standings as $row): $isMe = (int) $row['user']['id'] === (int) $me['id']; $pct = (int) $row['total'] > 0 ? (int) round((int) $row['done'] * 100 / (int) $row['total']) : 0; ?>
              <tr class="<?= $isMe ? 'is-me' : '' ?>">
                <td><?= (int) $row['rank'] ?></td>
                <td><a href="<?= e(url('profile', array('id' => (int) $row['user']['id']))) ?>"><?= e(social_user_display($row['user'])) ?></a><?php if ($isMe): ?> <span class="badge">我</span><?php endif; ?></td>
                <td><b><?= (int) $row['done'] ?></b> <span class="muted small">/ <?= (int) $row['total'] ?></span></td>
                <td><?= (int) $row['doing'] ?></td>
                <td><div class="oi-progress-line" style="margin:0"><i style="width:<?= $pct ?>%"></i></div></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <aside class="oi-stack">
    <section class="card">
      <div class="card-toolbar"><span class="card-title">本场信息</span></div>
      <ul class="oi-meta-list" style="padding:4px 16px 12px">
        <li><span>类型</span><b><?= $c['kind'] === 'training' ? '训练题单' : '比赛' ?></b></li>
        <li><span>状态</span><b><?= e($status['label']) ?></b></li>
        <li><span>题目</span><b><?= $__total ?> 题</b></li>
        <li><span>开始</span><b><?= $c['start_at'] !== '' ? e(date('Y-m-d H:i', strtotime($c['start_at']))) : '随时' ?></b></li>
        <li><span>结束</span><b><?= $c['end_at'] !== '' ? e(date('Y-m-d H:i', strtotime($c['end_at']))) : '长期' ?></b></li>
        <li><span>创建者</span><b><?= e(social_user_display(user_by_id((int) $c['created_by']))) ?></b></li>
      </ul>
      <div style="padding:0 16px 16px">
        <div class="oi-progress-line"><i style="width:<?= $__pct ?>%"></i></div>
        <p class="muted small" style="margin:4px 0 0">我的完成度 <?= $__pct ?>%（<?= $__mine ?> / <?= $__total ?>）</p>
      </div>
    </section>

    <section class="card">
      <div class="card-toolbar"><span class="card-title">我的进度</span></div>
      <?php if (!$problems): ?><p class="muted small" style="padding:14px 16px">暂无题目</p><?php else: ?>
        <div style="padding:6px 16px 14px">
          <?php foreach ($problems as $p): $pid = (int) $p['id']; $pr = isset($progress[$pid]) ? (string) $progress[$pid]['status'] : 'todo'; ?>
            <div style="display:flex;justify-content:space-between;gap:8px;padding:7px 0;border-top:1px solid var(--border);font-size:.86rem">
              <a href="<?= e(url('team/oi/problem', array('id' => $__gid, 'pid' => $pid))) ?>" style="min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e($labels[$pid]) ?> · <?= e($p['title']) ?></a>
              <span class="badge <?= $pr === 'done' ? 'ok' : ($pr === 'doing' ? 'warn' : '') ?>"><?= e(oi_status_label($pr)) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <?php if ($can_manage): ?>
      <details class="card oi-create" style="border-top:0">
        <summary>编辑比赛信息</summary>
        <form method="post" action="<?= e($__contest) ?>" class="form">
          <?= csrf_field() ?><input type="hidden" name="action" value="update_contest">
          <div class="oi-form-grid">
            <label class="field full"><span>名称</span><input type="text" name="title" maxlength="120" value="<?= e($c['title']) ?>" required></label>
            <label class="field"><span>类型</span><select name="kind" class="sort-select"><option value="contest"<?= $c['kind'] === 'contest' ? ' selected' : '' ?>>比赛</option><option value="training"<?= $c['kind'] === 'training' ? ' selected' : '' ?>>训练题单</option></select></label>
            <label class="field"><span>锁定</span><select name="locked" class="sort-select"><option value="0"<?= (int) $c['locked'] === 0 ? ' selected' : '' ?>>开放</option><option value="1"<?= (int) $c['locked'] === 1 ? ' selected' : '' ?>>锁定（题单只读）</option></select></label>
            <label class="field"><span>开始</span><input type="datetime-local" name="start_at" value="<?= e(oi_dt_input($c['start_at'])) ?>"></label>
            <label class="field"><span>结束</span><input type="datetime-local" name="end_at" value="<?= e(oi_dt_input($c['end_at'])) ?>"></label>
            <label class="field full"><span>说明</span><textarea name="description" rows="3"><?= e($c['description']) ?></textarea></label>
          </div>
          <button class="btn" type="submit">保存</button>
        </form>
        <form method="post" action="<?= e($__contest) ?>" class="form" data-confirm="删除这场比赛和全部题目、进度、题解？该操作不可恢复。">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete_contest">
          <button class="btn sm ghost danger" type="submit"><?= icon('trash', 15) ?> 删除比赛</button>
        </form>
      </details>

      <details class="card oi-create" style="border-top:0">
        <summary>添加题目</summary>
        <form method="post" action="<?= e($__contest) ?>" class="form">
          <?= csrf_field() ?><input type="hidden" name="action" value="create_problem">
          <div class="oi-form-grid">
            <label class="field"><span>题号</span><input type="text" name="label" maxlength="8" placeholder="留空自动 A/B/C"></label>
            <label class="field"><span>平台</span><input type="text" name="platform" maxlength="20" placeholder="洛谷 / Codeforces，留空自动识别"></label>
            <label class="field full"><span>题目名称</span><input type="text" name="title" maxlength="160" placeholder="例如 P3371 【模板】单源最短路径" required></label>
            <label class="field full"><span>外站链接</span><input type="url" name="source_url" placeholder="https://www.luogu.com.cn/problem/P3371" required></label>
            <label class="field"><span>难度</span><input type="text" name="difficulty" maxlength="20" placeholder="普及/提高-"></label>
            <label class="field"><span>标签</span><input type="text" name="tags" placeholder="图论, 最短路"></label>
          </div>
          <button class="btn" type="submit">加入题单</button>
        </form>
      </details>

      <details class="card oi-create" style="border-top:0">
        <summary>批量导入外站题目</summary>
        <form method="post" action="<?= e($__contest) ?>" class="form">
          <?= csrf_field() ?><input type="hidden" name="action" value="import_problems">
          <label class="field"><span>每行一题，支持「题号 标题 链接」或直接粘贴链接</span><textarea name="urls" rows="6" placeholder="A 单源最短路 https://www.luogu.com.cn/problem/P3371&#10;B 区间 DP https://codeforces.com/problemset/problem/1900/E&#10;https://atcoder.jp/contests/abc300/tasks/abc300_f"></textarea></label>
          <p class="hint">平台按域名自动识别；同一链接不会重复导入。题号留空会自动排 A、B、C。</p>
          <button class="btn" type="submit">开始导入</button>
        </form>
      </details>
    <?php endif; ?>
  </aside>
</div>
