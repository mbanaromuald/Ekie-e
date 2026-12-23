<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('admin.leads') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1">📍 <?= t('admin.leads') ?></h1><?= view('admin/_nav') ?>
  <p class="muted"><?= t('admin.leads_help') ?></p>
  <div class="table-wrap"><table class="table"><thead><tr><th><?= t('admin.date') ?></th><th><?= t('admin.lead_client') ?></th><th><?= t('admin.lead_pro') ?></th><th><?= t('f.city') ?></th><th><?= t('contact.message') ?></th><th><?= t('admin.lead_follow') ?></th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= date('d/m H:i', strtotime($r['created_at'])) ?></td>
      <td><b><?= esc($r['client']) ?></b><?= $r['is_guest'] ? ' <span class="chip">invité</span>' : '' ?><br><small class="muted"><?= $r['client_phone'] ? '+' . esc($r['client_phone']) : '' ?></small></td>
      <td><a href="<?= base_url('admin/users/' . $r['pro_uid']) ?>"><?= esc($r['pro']) ?></a><br><small class="muted"><?= $r['pro_phone'] ? '+' . esc($r['pro_phone']) : '' ?></small></td>
      <td><?= esc($r['city']) ?></td><td><?= esc(mb_substr((string) $r['message'], 0, 140)) ?></td>
      <td><?= (int) $r['notified_count'] ? (int) $r['notified_count'] . '× · ' . date('d/m H:i', strtotime($r['notified_at'])) : '—' ?></td>
      <td class="actions"><form method="post" action="<?= base_url('admin/leads/' . $r['id'] . '/notify') ?>"><?= csrf_field() ?><button class="btn btn-primary sm" type="submit">🔔 <?= t('admin.lead_notify') ?></button></form>
        <form method="post" action="<?= base_url('admin/leads/' . $r['id'] . '/close') ?>"><?= csrf_field() ?><button class="btn btn-ghost sm" type="submit">✔ <?= t('admin.lead_close') ?></button></form></td></tr>
  <?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="7" class="muted"><?= t('admin.leads_none') ?></td></tr><?php endif; ?>
  </tbody></table></div>
</div></section>
<?= $this->endSection() ?>
