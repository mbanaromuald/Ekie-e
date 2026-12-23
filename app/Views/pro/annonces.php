<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('ann.pro.title') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1">💡 <?= t('ann.pro.title') ?></h1>
  <p class="muted"><?= t('ann.pro.lead') ?></p>
  <p><a class="btn btn-primary" href="<?= base_url('pro-area/annonces/new') ?>">＋ <?= t('ann.pro.new') ?></a> <a class="btn btn-ghost" href="<?= base_url('annonces') ?>"><?= t('ann.home_btn') ?></a></p>
  <?php if (! $rows): ?>
    <p class="muted"><?= t('ann.pro.empty') ?></p>
  <?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th><?= t('admin.date') ?></th><th><?= t('ann.admin.t_title') ?></th><th><?= t('f.city') ?></th><th><?= t('admin.status') ?></th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): $expired = $r['expires_at'] && $r['expires_at'] < date('Y-m-d'); ?>
      <tr>
        <td><?= date('d/m/Y', strtotime((string) $r['created_at'])) ?></td>
        <td><?= esc($r['title']) ?><?php if ($r['status'] === 'rejected' && $r['review_note'] !== ''): ?><br><small class="muted"><?= esc($r['review_note']) ?></small><?php endif; ?></td>
        <td><?= esc((string) $r['city']) ?></td>
        <td><?= view('partials/annonce_status', ['s' => $r['status'], 'expired' => $expired]) ?></td>
        <td class="actions">
          <?php if ($r['status'] === 'published' && ! $expired): ?><a class="btn btn-ghost sm" href="<?= base_url('annonces/' . $r['id']) ?>"><?= t('ann.admin.view') ?></a><?php endif; ?>
          <?php if (in_array($r['status'], ['pending', 'rejected'], true)): ?>
            <form method="post" action="<?= base_url('pro-area/annonces/' . $r['id'] . '/delete') ?>" onsubmit="return confirm(<?= esc(json_encode(t('ann.pro.withdraw_ask')), 'attr') ?>)"><?= csrf_field() ?><button class="btn btn-ghost sm" type="submit">🗑 <?= t('ann.pro.withdraw') ?></button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</div></section>
<?= $this->endSection() ?>
