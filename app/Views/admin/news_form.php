<?php /** @var ?array $post  @var int $audience */
$isNew = empty($post);
$action = $isNew ? base_url('admin/news') : base_url('admin/news/' . $post['id']);
$alreadySent = ! $isNew && $post['mail_status'] === 'done' && (int) $post['mail_sent'] > 0;
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Ékie-news<?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1">📰 <?= $isNew ? t('enews.admin.new') : t('enews.admin.edit') ?></h1><?= view('admin/_nav') ?>
  <p><a class="muted small" href="<?= base_url('admin/news') ?>">← Ékie-news</a></p>

  <form class="card stack" method="post" action="<?= esc($action, 'attr') ?>" enctype="multipart/form-data"><?= csrf_field() ?>
    <label class="field"><span><?= t('enews.admin.t_title') ?></span><input name="title" maxlength="190" required value="<?= esc(old('title', $post['title'] ?? '', false), 'attr') ?>"></label>
    <label class="field"><span><?= t('enews.admin.excerpt') ?></span><input name="excerpt" maxlength="300" value="<?= esc(old('excerpt', $post['excerpt'] ?? '', false), 'attr') ?>"></label>
    <label class="field"><span><?= t('enews.admin.body') ?></span><textarea name="body" rows="14" maxlength="20000" required><?= esc(old('body', $post['body'] ?? '', false)) ?></textarea><small class="muted"><?= t('enews.admin.body_help') ?></small></label>
    <label class="field"><span><?= t('enews.admin.cover') ?></span><input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
    <?php if (! $isNew && $post['cover']): ?>
      <div class="row-gap" style="align-items:center"><img src="<?= esc(base_url($post['cover']), 'attr') ?>" alt="" style="max-width:180px;border-radius:10px"><label><input type="checkbox" name="cover_remove" value="1"> <?= t('enews.admin.cover_remove') ?></label></div>
    <?php endif; ?>
    <label class="field"><span><?= t('admin.status') ?></span>
      <select name="status"><?php $st = old('status', $post['status'] ?? 'draft', false); ?>
        <option value="draft" <?= $st === 'draft' ? 'selected' : '' ?>><?= t('enews.admin.draft') ?></option>
        <option value="published" <?= $st === 'published' ? 'selected' : '' ?>><?= t('enews.admin.published') ?></option>
      </select></label>
    <div class="row-gap">
      <button class="btn btn-primary" type="submit"><?= t('enews.admin.save') ?></button>
      <?php if (! $isNew): ?>
        <button class="btn btn-ghost" type="submit" formaction="<?= base_url('admin/news/' . $post['id'] . '/test') ?>" formnovalidate><?= t('enews.admin.test') ?></button>
        <a class="btn btn-ghost" href="<?= base_url('news/' . $post['slug']) ?>" target="_blank" rel="noopener"><?= t('enews.admin.view') ?></a>
      <?php endif; ?>
    </div>
  </form>

  <?php if (! $isNew): ?>
    <div class="card stack">
      <h3>📨 <?= t('enews.admin.send_title') ?></h3>
      <p class="muted"><?= t('enews.admin.recipients', ['n' => (int) $audience]) ?></p>
      <?php if ($post['status'] !== 'published'): ?>
        <p class="muted"><?= t('enews.admin.send_need_pub') ?></p>
      <?php elseif ($alreadySent): ?>
        <p><span class="chip ok">✔ <?= (int) $post['mail_sent'] ?>/<?= (int) $post['mail_total'] ?></span><?php if ((int) $post['mail_failed'] > 0): ?> <span class="chip sos">✘ <?= (int) $post['mail_failed'] ?></span><?php endif; ?> <?= t('enews.admin.already') ?></p>
      <?php else: ?>
        <div><button class="btn btn-accent" type="button" id="enSend" data-url="<?= esc(base_url('admin/news/' . $post['id'] . '/send'), 'attr') ?>" data-ask="<?= esc(t('enews.admin.send_ask', ['n' => (int) $audience]), 'attr') ?>" data-none="<?= esc(t('enews.admin.no_recipient'), 'attr') ?>">📨 <?= t('enews.admin.send') ?></button></div>
        <div id="enRun" hidden><div class="bar"><i id="enBar" style="width:0"></i></div><p class="muted" id="enTxt">…</p></div>
      <?php endif; ?>
    </div>
    <form method="post" action="<?= base_url('admin/news/' . $post['id'] . '/delete') ?>" onsubmit="return confirm(<?= esc(json_encode(t('enews.admin.delete_ask')), 'attr') ?>)"><?= csrf_field() ?>
      <button class="btn btn-ghost sm" type="submit">🗑 <?= t('enews.admin.delete') ?></button>
    </form>
  <?php endif; ?>
</div></section>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var btn = document.getElementById('enSend');
  if (!btn) return;
  var box = document.getElementById('enRun'), bar = document.getElementById('enBar'), txt = document.getElementById('enTxt');
  btn.addEventListener('click', function () {
    if (!confirm(btn.dataset.ask)) return;
    btn.disabled = true; box.hidden = false;
    (async function loop() {
      var r = await window.EKX.api(btn.dataset.url, { method: 'POST' });
      var d = r.data;
      if (!d || d.error) { txt.textContent = d && d.error === 'none' ? btn.dataset.none : 'Error'; btn.disabled = false; return; }
      if (d.busy) { setTimeout(loop, 2000); return; }
      var pct = d.total ? Math.min(100, Math.round((d.sent + d.failed) / d.total * 100)) : 100;
      bar.style.width = pct + '%';
      txt.textContent = (d.sent + d.failed) + '/' + d.total + ' — ✔ ' + d.sent + ' · ✘ ' + d.failed;
      if (d.done) { txt.textContent += ' · OK'; } else { loop(); }
    })();
  });
});
</script>
<?= $this->endSection() ?>
