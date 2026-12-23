<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('pr.title') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section auth"><div class="container narrow">
  <div class="card">
    <h1 class="h2">🔑 <?= t('pr.title') ?></h1>
    <p class="muted"><?= t('pr.intro') ?></p>
    <form method="post" action="<?= base_url('forgot-password') ?>" class="stack"><?= csrf_field() ?>
      <label class="field"><span><?= t('f.identifier') ?></span><input name="identifier" value="<?= esc(old('identifier', null, false), 'attr') ?>" required maxlength="150" autocomplete="username" autofocus></label>
      <button class="btn btn-primary lg" type="submit"><?= t('pr.send') ?></button>
    </form>
    <p class="muted center small"><a href="<?= base_url('reset-password') ?>"><?= t('pr.have_code') ?></a> · <a href="<?= base_url('login') ?>"><?= t('pr.back') ?></a></p>
  </div>
</div></section>
<?= $this->endSection() ?>
