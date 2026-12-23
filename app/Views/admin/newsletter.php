<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('admin.newsletter') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1">📰 <?= t('admin.newsletter') ?></h1><?= view('admin/_nav') ?>
  <div class="grid dash">
    <div class="card"><h3><?= t('news.admin.active') ?></h3><p class="big" data-count="<?= $stats['active'] ?>">0</p><p class="muted"><?php foreach ($byLang as $b): ?><span class="tag"><?= strtoupper(esc($b['lang'])) ?> · <?= (int) $b['n'] ?></span><?php endforeach; ?></p></div>
    <div class="card"><h3><?= t('news.admin.unsub') ?></h3><p class="big"><?= $stats['unsub'] ?></p><a class="btn btn-ghost sm" href="<?= base_url('admin/newsletter/export') ?>">⬇ CSV</a></div>
  </div>
  <?php if ($run): ?>
    <div class="card" id="nlRun" data-id="<?= $run ?>"><h3>📨 <?= t('news.admin.sending') ?></h3><div class="bar"><i id="nlBar" style="width:0"></i></div><p class="muted" id="nlTxt">…</p></div>
  <?php endif; ?>
  <h2 class="h2"><?= t('news.admin.compose') ?></h2>
  <form class="card stack" method="post" action="<?= base_url('admin/newsletter') ?>"><?= csrf_field() ?>
    <label class="field"><span><?= t('news.admin.subject') ?></span><input name="subject" maxlength="190" required></label>
    <label class="field"><span><?= t('news.admin.body') ?></span><textarea name="body" rows="8" maxlength="8000" required></textarea><small class="muted"><?= t('news.admin.body_help') ?></small></label>
    <div class="two"><label class="field"><span><?= t('news.admin.btn_label') ?></span><input name="btn_label" maxlength="60"></label><label class="field"><span><?= t('news.admin.btn_url') ?></span><input name="btn_url" type="url" placeholder="https://"></label></div>
    <label class="field"><span><?= t('news.admin.audience') ?></span><select name="lang_filter"><option value=""><?= t('news.admin.all_langs') ?></option><?php foreach (['fr' => 'Français', 'en' => 'English', 'pt' => 'Português', 'es' => 'Español'] as $c => $n): ?><option value="<?= $c ?>"><?= $n ?></option><?php endforeach; ?></select></label>
    <div class="row-gap"><button class="btn btn-primary" type="submit"><?= t('news.admin.send') ?></button><button class="btn btn-ghost" type="submit" formaction="<?= base_url('admin/newsletter/test') ?>"><?= t('news.admin.test') ?></button></div>
    <p class="muted small"><?= t('news.admin.smtp_help') ?></p>
  </form>
  <h2 class="h2"><?= t('news.admin.campaigns') ?></h2>
  <div class="table-wrap"><table class="table"><thead><tr><th><?= t('admin.date') ?></th><th><?= t('news.admin.subject') ?></th><th>✔</th><th>✘</th><th><?= t('admin.status') ?></th></tr></thead><tbody>
  <?php foreach ($camps as $c): ?><tr><td><?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></td><td><?= esc($c['subject']) ?></td><td><?= (int) $c['sent'] ?>/<?= (int) $c['total'] ?></td><td><?= (int) $c['failed'] ?></td><td><span class="chip <?= $c['status'] === 'done' ? 'ok' : '' ?>"><?= esc($c['status']) ?></span></td></tr><?php endforeach; ?></tbody></table></div>
  <h2 class="h2"><?= t('news.admin.subscribers') ?></h2>
  <div class="table-wrap"><table class="table"><tbody><?php foreach ($subs as $s): ?><tr><td><?= esc($s['email']) ?></td><td><?= strtoupper(esc($s['lang'])) ?></td><td><?= date('d/m/Y', strtotime($s['created_at'])) ?></td><td><?= $s['unsubscribed_at'] ? '<span class="chip sos">✘</span>' : '<span class="chip ok">✔</span>' ?></td></tr><?php endforeach; ?></tbody></table></div>
</div></section>
<?= $this->endSection() ?>
