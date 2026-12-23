<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Annonces<?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1">📢 <?= t('ann.title') ?></h1><?= view('admin/_nav') ?>
  <div class="row-gap" style="justify-content:flex-end;margin:1rem 0">
    <a class="btn btn-primary" href="<?= base_url('admin/annonces/new') ?>">＋ <?= t('ann.admin.new') ?></a>
  </div>
  <?php if (! $rows): ?>
    <p class="muted"><?= t('ann.admin.empty') ?></p>
  <?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th><?= t('admin.date') ?></th><th><?= t('ann.admin.t_title') ?></th><th><?= t('f.city') ?></th><th><?= t('admin.status') ?></th><th><?= t('ann.admin.expires') ?></th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): $expired = $r['expires_at'] && $r['expires_at'] < date('Y-m-d'); ?>
      <tr>
        <td><?= date('d/m/Y', strtotime((string) ($r['published_at'] ?: $r['created_at']))) ?></td>
        <td><?= esc($r['title']) ?><?php if ($r['pro_author'] !== ''): ?><br><small class="muted">💡 <?= t('ann.admin.from_pro', ['name' => esc($r['pro_author'])]) ?></small><?php endif; ?></td>
        <td><?= esc((string) $r['city']) ?></td>
        <td><?= view('partials/annonce_status', ['s' => $r['status'], 'expired' => $expired]) ?></td>
        <td><?= $r['expires_at'] ? date('d/m/Y', strtotime((string) $r['expires_at'])) : '—' ?></td>
        <td><a class="btn btn-ghost sm" href="<?= base_url('admin/annonces/' . $r['id']) ?>"><?= t('ann.admin.edit') ?></a> <a class="btn btn-ghost sm" href="<?= base_url('annonces/' . $r['id']) ?>" target="_blank" rel="noopener"><?= t('ann.admin.view') ?></a></td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</div></section>
<?= $this->endSection() ?>
