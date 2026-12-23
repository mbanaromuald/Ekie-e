<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('pr.reset_title') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section auth"><div class="container narrow">
  <div class="card">
    <h1 class="h2">🔐 <?= t('pr.reset_title') ?></h1>
    <form method="post" action="<?= base_url('reset-password') ?>" class="stack"><?= csrf_field() ?>
      <?php if ($token !== ''): ?><input type="hidden" name="token" value="<?= esc($token, 'attr') ?>">
      <?php else: ?>
        <label class="field"><span><?= t('f.identifier') ?></span><input name="identifier" value="<?= esc(old('identifier', null, false) ?: $ident, 'attr') ?>" required maxlength="150" autocomplete="username"></label>
        <label class="field"><span><?= t('pr.code') ?></span><input name="code" inputmode="numeric" pattern="[0-9 ]{6,8}" maxlength="8" required autocomplete="one-time-code" placeholder="000000"></label>
      <?php endif; ?>
      <label class="field"><span><?= t('pr.new') ?></span><input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
      <label class="field"><span><?= t('pr.new2') ?></span><input type="password" name="password2" minlength="8" required autocomplete="new-password"></label>
      <button class="btn btn-primary lg" type="submit"><?= t('pr.save') ?></button>
    </form>
    <p class="muted center small"><a href="<?= base_url('forgot-password') ?>"><?= t('pr.resend') ?></a> · <a href="<?= base_url('login') ?>"><?= t('pr.back') ?></a></p>
  </div>
</div></section>
<?= $this->endSection() ?>
