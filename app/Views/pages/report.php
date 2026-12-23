<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('report.title') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section auth"><div class="container narrow">
  <div class="card">
    <h1 class="h2">🚩 <?= t('report.title') ?></h1>
    <p class="muted"><?= t('report.intro') ?></p>
    <form method="post" action="<?= base_url('report') ?>" class="stack"><?= csrf_field() ?>
      <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      <?php $k = old('kind', null, false) ?: $kind; ?>
      <fieldset class="agree"><legend><?= t('report.kind') ?></legend>
        <label class="radio"><input type="radio" name="kind" value="fake_pro" <?= $k === 'fake_pro' ? 'checked' : '' ?>><span><b><?= t('report.kind_fake_pro') ?></b><small><?= t('report.kind_fake_pro_d') ?></small></span></label>
        <label class="radio"><input type="radio" name="kind" value="problem" <?= $k !== 'fake_pro' ? 'checked' : '' ?>><span><b><?= t('report.kind_problem') ?></b><small><?= t('report.kind_problem_d') ?></small></span></label>
      </fieldset>
      <?php if ($target): ?>
        <input type="hidden" name="profile_id" value="<?= (int) $target['id'] ?>">
        <p class="chip">👤 <?= esc(trim($target['first_name'] . ' ' . $target['last_name'])) ?> · <a href="<?= base_url('pro/' . (int) $target['id']) ?>"><?= t('report.see_profile') ?></a></p>
      <?php else: ?>
        <label class="field"><span><?= t('report.target') ?></span><input name="target_label" maxlength="190" value="<?= esc(old('target_label', null, false), 'attr') ?>" placeholder="<?= esc(t('report.target_ph'), 'attr') ?>"></label>
      <?php endif; ?>
      <?php if (! $me): ?>
        <label class="field"><span><?= t('report.name') ?></span><input name="name" required minlength="2" maxlength="160" value="<?= esc(old('name', null, false), 'attr') ?>" autocomplete="name"></label>
        <label class="field"><span><?= t('report.contact') ?></span><input name="contact" required minlength="5" maxlength="160" value="<?= esc(old('contact', null, false), 'attr') ?>" autocomplete="email" placeholder="<?= esc(t('report.contact_ph'), 'attr') ?>"><small class="muted"><?= t('report.contact_help') ?></small></label>
      <?php endif; ?>
      <label class="field"><span><?= t('report.message') ?></span><textarea name="message" rows="6" required minlength="10" maxlength="2000" placeholder="<?= esc(t('report.message_ph'), 'attr') ?>"><?= esc(old('message', null, false)) ?></textarea></label>
      <button class="btn btn-primary lg" type="submit"><?= t('report.send') ?></button>
      <small class="muted center"><?= t('report.note') ?></small>
    </form>
  </div>
</div></section>
<?= $this->endSection() ?>
