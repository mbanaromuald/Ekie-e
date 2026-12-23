<?php /** @var ?array $a  @var array $countries  @var array $profs */
$isNew = empty($a);
$action = $isNew ? base_url('admin/annonces') : base_url('admin/annonces/' . $a['id']);
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Annonces<?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1">📢 <?= $isNew ? t('ann.admin.new') : t('ann.admin.edit') ?></h1><?= view('admin/_nav') ?>
  <p><a class="muted small" href="<?= base_url('admin/annonces') ?>">← <?= t('ann.title') ?></a></p>
  <?php if (! empty($pro)): ?>
    <div class="callout">
      <b>💡 <?= t('ann.admin.from_pro', ['name' => esc($pro['first_name'] . ' ' . $pro['last_name'])]) ?></b>
      <?php if ($a['status'] === 'pending'): ?><p><?= t('ann.admin.pending_help') ?></p><?php endif; ?>
      <?php if ($a['status'] === 'rejected'): ?><p><?= t('ann.admin.rejected') ?><?= $a['review_note'] !== '' ? ' : ' . esc($a['review_note']) : '' ?></p><?php endif; ?>
      <p class="row-gap"><a class="btn btn-ghost sm" href="<?= base_url('messages/with/' . (int) $pro['id']) ?>">💬 <?= t('msg.admin_write') ?></a></p>
    </div>
  <?php endif; ?>
  <form class="card stack" method="post" action="<?= esc($action, 'attr') ?>"><?= csrf_field() ?>
<?= view('partials/annonce_fields', ['a' => $a, 'countries' => $countries, 'profs' => $profs]) ?>
    <div class="two">
      <label class="field"><span><?= t('admin.status') ?></span>
        <select name="status"><?php $st = old('status', $a['status'] ?? 'draft', false); ?>
          <?php if (($a['status'] ?? '') === 'pending'): ?><option value="pending" <?= $st === 'pending' ? 'selected' : '' ?>><?= t('ann.admin.pending') ?></option><?php endif; ?>
          <option value="draft" <?= $st === 'draft' ? 'selected' : '' ?>><?= t('ann.admin.draft') ?></option>
          <option value="published" <?= $st === 'published' ? 'selected' : '' ?>><?= t('ann.admin.published') ?></option>
        </select></label>
    </div>
    <div class="row-gap">
      <button class="btn btn-primary" type="submit"><?= t('ann.admin.save') ?></button>
      <?php if (! $isNew): ?><a class="btn btn-ghost" href="<?= base_url('annonces/' . $a['id']) ?>" target="_blank" rel="noopener"><?= t('ann.admin.view') ?></a><?php endif; ?>
    </div>
  </form>
  <?php if (! $isNew && $a['status'] === 'pending'): ?>
    <form class="card stack" method="post" action="<?= base_url('admin/annonces/' . $a['id'] . '/reject') ?>"><?= csrf_field() ?>
      <label class="field"><span><?= t('ann.admin.reject_note') ?></span><textarea name="note" rows="2" maxlength="255" placeholder="<?= esc(t('ann.admin.reject_ph'), 'attr') ?>"></textarea></label>
      <p><button class="btn btn-ghost" type="submit">✋ <?= t('ann.admin.reject') ?></button></p>
    </form>
  <?php endif; ?>
  <?php if (! $isNew): ?>
    <form method="post" action="<?= base_url('admin/annonces/' . $a['id'] . '/delete') ?>" onsubmit="return confirm(<?= esc(json_encode(t('ann.admin.delete_ask')), 'attr') ?>)"><?= csrf_field() ?>
      <button class="btn btn-ghost sm" type="submit">🗑 <?= t('ann.admin.delete') ?></button>
    </form>
  <?php endif; ?>
</div></section>
<?= $this->endSection() ?>
