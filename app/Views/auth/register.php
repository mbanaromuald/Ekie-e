<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('nav.register') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section auth"><div class="container narrow">
  <div class="card">
    <h1 class="h2"><?= t('auth.register_title') ?></h1>
    <form method="post" action="<?= base_url('register') ?>" class="stack" id="regForm" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="radio" name="role" value="pro" checked hidden>
      <p class="muted"><?= t('reg.pro_only') ?></p>
      <div class="two"><label class="field"><span><?= t('f.first_name') ?></span><input name="first_name" value="<?= esc(old('first_name', null, false), 'attr') ?>" required maxlength="80" autocomplete="given-name"></label>
      <label class="field"><span><?= t('f.last_name') ?></span><input name="last_name" value="<?= esc(old('last_name', null, false), 'attr') ?>" required maxlength="80" autocomplete="family-name"></label></div>
      <div class="two"><?= view('partials/place_fields', ['countries' => $countries, 'selCountry' => (int) old('country_id', null, false), 'selCity' => (int) old('city_id', null, false), 'required' => true]) ?></div>
      <?= view('partials/quartier_field', ['selQuartier' => old('quartier', '', false)]) ?>
      <label class="field"><span><?= t('f.nationality') ?></span>
        <select name="nationality" required><option value=""><?= t('f.choose') ?></option>
          <?php foreach ($countries as $c): ?><option value="<?= esc($c['iso'], 'attr') ?>" <?= old('nationality', null, false) === $c['iso'] ? 'selected' : '' ?>><?= flag($c['iso']) ?> <?= esc($c['name']) ?></option><?php endforeach; ?>
          <option value="XX" <?= old('nationality', null, false) === 'XX' ? 'selected' : '' ?>>🌍 <?= t('f.nationality_other') ?></option></select></label>
      <label class="field"><span><?= t('f.phone') ?></span><div class="phone"><b data-dial title="<?= esc(t('f.phone_hint'), 'attr') ?>">+</b><input type="tel" name="phone" value="<?= esc(old('phone', null, false), 'attr') ?>" required inputmode="tel" autocomplete="tel-national" placeholder="6XX XXX XXX" data-phone-guard></div><small class="muted"><?= t('f.phone_hint') ?></small><small class="field-err" data-phone-err hidden></small></label>
      <label class="field"><span><?= t('f.email_opt') ?></span><input type="email" name="email" value="<?= esc(old('email', null, false), 'attr') ?>" maxlength="150" autocomplete="email"></label>
      <?php if (! empty($verifyChannels)): $vv = old('verify_via', null, false) ?: $verifyChannels[0]; ?>
      <fieldset class="field verify-via"><legend><?= t('otp.via') ?></legend>
        <?php foreach ($verifyChannels as $vc): ?><label class="radio"><input type="radio" name="verify_via" value="<?= $vc ?>" <?= $vv === $vc ? 'checked' : '' ?>><span><b><?= ['sms' => '💬 ' . t('otp.ch_sms'), 'whatsapp' => '🟢 ' . t('otp.ch_wa'), 'email' => '✉️ ' . t('otp.ch_email')][$vc] ?></b></span></label><?php endforeach; ?>
        <small class="muted"><?= t('otp.via_help') ?></small></fieldset>
      <?php endif; ?>
      <div data-pro-only class="stack">
        <label class="field"><span><?= t('f.job') ?></span><?= view('partials/prof_select', ['cats' => $cats, 'profsByCat' => $profsByCat, 'sel' => old('profession_id', null, false), 'allowOther' => true]) ?></label>
        <?= view('partials/prof_other', ['cats' => $cats]) ?>
        <label class="field"><span><?= t('f.headline') ?></span><input name="headline" value="<?= esc(old('headline', null, false), 'attr') ?>" maxlength="160" placeholder="<?= esc(t('f.headline_ph'), 'attr') ?>"></label>
        <div class="field"><span><?= t('f.works') ?></span>
          <div class="dropzone" data-dropzone data-max="5">
            <input type="file" name="works[]" id="worksInput" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" multiple>
            <label for="worksInput" class="dz-hint"><span class="dz-ico">🖼️</span><b><?= t('reg.works_drop') ?></b><small><?= t('f.works_help') ?></small></label>
            <div class="dz-list" data-dz-list></div>
          </div><small class="muted"><?= t('f.works_note', ['plan' => $worksPlan['name'] ?? '', 'price' => $worksPlan ? money($worksPlan['price']) : '']) ?></small></div>
      </div>
      <div class="two"><label class="field"><span><?= t('f.password') ?></span><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
      <label class="field"><span><?= t('f.password2') ?></span><input type="password" name="password2" required minlength="8" autocomplete="new-password"></label></div>
      <label class="check"><input type="checkbox" name="terms" value="1" required><span><?= t('auth.terms') ?></span></label>
      <?= view('partials/clause') ?>
      <button class="btn btn-primary lg magnetic ripple" type="submit" id="regSubmit"><?= t('auth.create') ?></button>
    </form>
    <p class="muted center"><?= t('auth.have_account') ?> <a href="<?= base_url('login') ?>"><?= t('nav.login') ?></a></p>
  </div>
</div></section>
<?= $this->endSection() ?>
