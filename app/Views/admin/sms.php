<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>SMS<?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1">SMS / WhatsApp</h1><?= view('admin/_nav') ?><p class="muted"><?= t('admin.sms_help') ?></p>
  <form class="card stack" method="post" action="<?= base_url('admin/sms/test') ?>"><?= csrf_field() ?>
    <h2 class="h3">🧪 <?= t('admin.sms_test_t') ?></h2>
    <div class="two"><label class="field"><span><?= t('admin.sms_test_ph') ?></span><input name="phone" inputmode="tel" required placeholder="6 77 12 34 56"></label>
      <div style="align-self:end"><select name="kind" aria-label="Type de SMS" style="margin-bottom:.5rem"><option value="otp">Code de vérification (expéditeur OTP)</option><option value="">Notification (expéditeur normal)</option></select><button class="btn btn-primary" type="submit">📲 <?= t('admin.sms_test_btn') ?></button></div></div>
    <small class="muted"><?= t('admin.sms_test_help') ?></small></form>
  <div class="table-wrap"><table class="table"><thead><tr><th><?= t('admin.date') ?></th><th>Tel</th><th>Message</th><th><?= t('admin.status') ?></th><th>Réponse passerelle</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td><?= date('d/m H:i', strtotime($r['created_at'])) ?></td><td><?= ($r['channel'] ?? 'sms') === 'whatsapp' ? '🟢' : '💬' ?> <?= esc($r['phone']) ?></td><td><?= esc($r['body']) ?></td><td><span class="chip <?= $r['status'] === 'sent' ? 'ok' : ($r['status'] === 'failed' ? 'sos' : '') ?>"><?= esc($r['status']) ?></span></td><td><small class="muted"><?= esc((string) ($r['response'] ?? '')) ?></small></td></tr><?php endforeach; ?></tbody></table></div>
</div></section>
<?= $this->endSection() ?>
