<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('ann.pro.new') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container narrow">
  <h1 class="h1">💡 <?= t('ann.pro.new') ?></h1>
  <p><a class="muted small" href="<?= base_url('pro-area/annonces') ?>">← <?= t('ann.pro.title') ?></a></p>
  <p class="muted"><?= t('ann.pro.form_help') ?></p>
  <form class="card stack" method="post" action="<?= base_url('pro-area/annonces') ?>"><?= csrf_field() ?>
    <?= view('partials/annonce_fields', ['a' => $a, 'countries' => $countries, 'profs' => $profs]) ?>
    <p><button class="btn btn-primary" type="submit">📨 <?= t('ann.pro.submit') ?></button></p>
  </form>
</div></section>
<?= $this->endSection() ?>
