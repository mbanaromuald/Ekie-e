<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('nav.login') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section auth auth-login"><div class="container narrow">
  <div class="card">
    <h1 class="h2"><?= t('auth.login_title') ?></h1>
    <form method="post" action="<?= base_url('login') ?>" class="stack">
      <?= csrf_field() ?>
      <label class="field"><span><?= t('f.identifier') ?></span><input name="identifier" value="<?= esc(old('identifier', null, false), 'attr') ?>" required autocomplete="username" autofocus></label>
      <label class="field"><span><?= t('f.password') ?></span><input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn btn-primary lg magnetic" type="submit"><?= t('nav.login') ?></button>
    </form>
    <p class="muted center"><?= t('auth.no_account') ?> <a href="<?= base_url('register') ?>"><?= t('nav.register') ?></a></p>
    <p class="muted center small"><a href="<?= base_url('forgot-password') ?>"><?= t('auth.forgot') ?></a></p>
  </div>
</div></section>
<?= $this->endSection() ?>
