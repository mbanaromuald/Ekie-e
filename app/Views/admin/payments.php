<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('admin.payments') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1"><?= t('admin.payments') ?></h1><?= view('admin/_nav') ?>
  <div class="table-wrap"><table class="table"><thead><tr><th><?= t('admin.date') ?></th><th>Pro</th><th><?= t('nav.plans') ?></th><th><?= t('admin.amount') ?></th><th>Tel</th><th>Réf.</th><th><?= t('admin.status') ?></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td><td><?= esc($r['first_name'] . ' ' . $r['last_name']) ?></td><td><?= esc($r['plan']) ?></td><td><?= money($r['amount_xaf']) ?><br><small class="muted"><?= esc(fx_format((float) $r['amount'], $r['currency'])) ?> · <?= esc($r['gateway']) ?></small></td><td>+<?= esc($r['phone']) ?></td><td class="small"><?= esc($r['gateway_reference'] ?: $r['external_reference']) ?></td><td><span class="chip <?= $r['status'] === 'successful' ? 'ok' : ($r['status'] === 'failed' ? 'sos' : '') ?>"><?= esc($r['status']) ?></span><?= $r['error'] ? '<small class="muted"> ' . esc($r['error']) . '</small>' : '' ?>
    <?php if ($r['gateway'] === 'cash' && $r['status'] === 'pending'): ?><form method="post" action="<?= base_url('admin/payments/' . $r['id'] . '/cash') ?>" class="row-gap"><?= csrf_field() ?><button class="btn btn-primary sm" name="decision" value="ok">💵 <?= t('cash.received') ?></button><button class="btn btn-ghost sm" name="decision" value="ko" onclick="return confirm(<?= esc(json_encode(t('cash.refuse_confirm')), 'attr') ?>)"><?= t('cash.refuse') ?></button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
</div></section>
<?= $this->endSection() ?>
