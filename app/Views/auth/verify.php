<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('otp.title') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section auth"><div class="container narrow">
  <div class="card">
    <h1 class="h2">🔐 <?= t('otp.title') ?></h1>
    <p class="muted"><?= t('otp.intro') ?></p>
    <form method="post" action="<?= base_url('verify') ?>" class="stack"><?= csrf_field() ?>
      <label class="field"><span><?= t('pr.code') ?></span><input name="code" inputmode="numeric" pattern="[0-9 ]{6,8}" maxlength="8" required autocomplete="one-time-code" placeholder="000000" autofocus></label>
      <button class="btn btn-primary lg" type="submit"><?= t('otp.confirm') ?></button>
    </form>
    <h2 class="h3"><?= t('otp.resend') ?></h2>
    <form method="post" action="<?= base_url('verify/resend') ?>" class="stack"><?= csrf_field() ?>
      <?php foreach ($channels as $c): ?><button class="btn btn-ghost" type="submit" name="channel" value="<?= $c ?>"><?= ['sms' => '💬 ' . t('otp.ch_sms'), 'whatsapp' => '🟢 ' . t('otp.ch_wa'), 'email' => '✉️ ' . t('otp.ch_email')][$c] ?> — <?= esc($masks[$c]) ?></button><?php endforeach; ?>
    </form>
    <p class="muted center small"><a href="<?= base_url('login') ?>"><?= t('pr.back') ?></a></p>
  </div>
</div></section>
<?= $this->endSection() ?>
