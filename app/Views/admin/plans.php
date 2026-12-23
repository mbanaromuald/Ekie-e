<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('nav.plans') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1"><?= t('nav.plans') ?></h1><?= view('admin/_nav') ?>
  <?php foreach ($plans as $p): ?>
    <form class="card inline wrap" method="post" action="<?= base_url('admin/plans/' . $p['id']) ?>"><?= csrf_field() ?>
      <label class="field"><span><?= t('admin.name') ?></span><input name="name" value="<?= esc($p['name'], 'attr') ?>" required></label>
      <label class="field"><span><?= t('admin.cities') ?></span><input type="number" name="cities_limit" value="<?= $p['cities_limit'] ?>" min="0"></label>
      <label class="field"><span><?= t('admin.price') ?></span><input type="number" name="price" value="<?= $p['price'] ?>" min="0"></label>
      <label class="check"><input type="checkbox" name="active" value="1" <?= $p['active'] ? 'checked' : '' ?>><span><?= t('admin.active') ?></span></label>
      <button class="btn btn-primary sm"><?= t('f.save') ?></button></form>
  <?php endforeach; ?>
</div></section>
<?= $this->endSection() ?>
