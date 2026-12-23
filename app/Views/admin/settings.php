<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('admin.settings') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container narrow">
  <h1 class="h1"><?= t('admin.settings') ?></h1><?= view('admin/_nav') ?>
  <form class="card stack" method="post" action="<?= base_url('admin/settings') ?>"><?= csrf_field() ?>
    <label class="field"><span><?= t('admin.site_name') ?></span><input name="site_name" value="<?= esc($s['site_name'] ?? '', 'attr') ?>"></label>
    <label class="field"><span><?= t('admin.support_phone') ?></span><input name="support_phone" value="<?= esc($s['support_phone'] ?? '', 'attr') ?>"></label>
    <label class="field"><span><?= t('admin.sub_days') ?></span><input type="number" name="sub_days" min="1" value="<?= esc($s['sub_days'] ?? '30', 'attr') ?>"></label>
    <label class="field"><span><?= t('admin.pilot_target') ?></span><input type="number" name="pilot_target_per_city" min="1" value="<?= esc($s['pilot_target_per_city'] ?? '50', 'attr') ?>"></label>
    <label class="field"><span><?= t('admin.works_min') ?></span><input type="number" name="works_min_price" min="0" step="500" value="<?= esc($s['works_min_price'] ?? '5000', 'attr') ?>"><small class="muted"><?= t('admin.works_min_help') ?></small></label>
    <fieldset class="field"><span><?= t('admin.works_mode') ?></span>
      <?php foreach (['plan' => 'admin.works_mode_plan', 'all' => 'admin.works_mode_all', 'none' => 'admin.works_mode_none'] as $k => $lab): ?><label class="radio"><input type="radio" name="works_visibility" value="<?= $k ?>" <?= ($s['works_visibility'] ?? 'plan') === $k ? 'checked' : '' ?>><span><?= t($lab) ?></span></label><?php endforeach; ?>
      <small class="muted"><?= t('admin.works_mode_help') ?></small></fieldset>
    <label class="check"><input type="hidden" name="signup_verify" value="0"><input type="checkbox" name="signup_verify" value="1" <?= ($s['signup_verify'] ?? '1') === '1' ? 'checked' : '' ?>><span><b><?= t('admin.signup_verify') ?></b><br><small class="muted"><?= t('admin.signup_verify_help') ?></small></span></label>
    <fieldset class="field"><span>🟢 WhatsApp</span>
      <label class="field"><span>Driver</span><select name="wa_driver"><?php foreach (['log' => 'log (' . t('admin.wa_log') . ')', 'cloud' => 'cloud (WhatsApp Business Cloud API)', 'http' => 'http (' . t('admin.wa_http') . ')'] as $k => $lab): ?><option value="<?= $k ?>" <?= ($s['wa_driver'] ?? 'log') === $k ? 'selected' : '' ?>><?= $lab ?></option><?php endforeach; ?></select></label>
      <div class="two"><label class="field"><span>Phone number ID</span><input name="wa_cloud_phone_id" value="<?= esc($s['wa_cloud_phone_id'] ?? '', 'attr') ?>"></label><label class="field"><span>Access token</span><input name="wa_cloud_token" type="password" value="<?= esc($s['wa_cloud_token'] ?? '', 'attr') ?>" autocomplete="off"></label></div>
      <div class="two"><label class="field"><span><?= t('admin.wa_template') ?></span><input name="wa_cloud_template" value="<?= esc($s['wa_cloud_template'] ?? 'ekiee_code', 'attr') ?>"></label><label class="field"><span><?= t('admin.wa_lang') ?></span><input name="wa_cloud_lang" value="<?= esc($s['wa_cloud_lang'] ?? 'fr', 'attr') ?>" maxlength="8"></label></div>
      <label class="field"><span>HTTP URL</span><input name="wa_http_url" value="<?= esc($s['wa_http_url'] ?? '', 'attr') ?>"></label>
      <div class="two"><label class="field"><span>HTTP body</span><input name="wa_http_body" value="<?= esc($s['wa_http_body'] ?? 'to={to}&message={message}', 'attr') ?>"></label><label class="field"><span>Authorization</span><input name="wa_http_auth" value="<?= esc($s['wa_http_auth'] ?? '', 'attr') ?>" placeholder="Bearer …"></label></div>
      <small class="muted"><?= t('admin.wa_help') ?></small></fieldset>
    <label class="check"><input type="hidden" name="activate_on_choice" value="0"><input type="checkbox" name="activate_on_choice" value="1" <?= ($s['activate_on_choice'] ?? '1') === '1' ? 'checked' : '' ?>><span><b><?= t('admin.activate_choice') ?></b><br><small class="muted"><?= t('admin.activate_choice_help') ?></small></span></label>
    <fieldset class="field"><span><?= t('admin.gateways') ?></span><?php $en = array_filter(array_map('trim', explode(',', $s['gateways_enabled'] ?? 'geniuspay,wmm,campay'))); foreach (\App\Libraries\Gateway::ALL as $k => $cls): $g = new $cls(); ?><label class="check"><input type="checkbox" name="gateways[]" value="<?= $k ?>" <?= in_array($k, $en, true) ? 'checked' : '' ?>><span><?= esc($g->label()) ?> <small class="muted">— <?= $g->configured() ? t('admin.gw_ok') : t('admin.gw_ko') ?></small></span></label><?php endforeach; ?></fieldset>
    <fieldset class="field"><span>🇲🇬 <?= t('mg.admin_title') ?></span>
      <small class="muted"><?= t('mg.admin_help') ?> <code><?= esc(base_url('payment/webhook')) ?></code></small>
      <?php $sb = static fn (string $k) => '<label class="check"><input type="hidden" name="' . $k . '" value="0"><input type="checkbox" name="' . $k . '" value="1" ' . (($s[$k] ?? '1') === '1' ? 'checked' : '') . '><span>' . t('mg.sandbox') . '</span></label>'; ?>
      <b>MVola</b>
      <div class="two"><label class="field"><span>Consumer key</span><input name="mvola_consumer_key" autocomplete="off" value="<?= esc($s['mvola_consumer_key'] ?? '', 'attr') ?>"></label><label class="field"><span>Consumer secret</span><input type="password" autocomplete="off" name="mvola_consumer_secret" value="<?= esc($s['mvola_consumer_secret'] ?? '', 'attr') ?>"></label></div>
      <div class="two"><label class="field"><span><?= t('mg.merchant_number') ?></span><input name="mvola_merchant" placeholder="0343500004" value="<?= esc($s['mvola_merchant'] ?? '', 'attr') ?>"></label><label class="field"><span><?= t('mg.partner') ?></span><input name="mvola_partner" maxlength="50" placeholder="Ekiee" value="<?= esc($s['mvola_partner'] ?? '', 'attr') ?>"></label></div>
      <?= $sb('mvola_sandbox') ?>
      <b>Orange Money</b>
      <div class="two"><label class="field"><span>Authorization header</span><input type="password" autocomplete="off" name="orangemg_auth_header" placeholder="Basic …" value="<?= esc($s['orangemg_auth_header'] ?? '', 'attr') ?>"></label><label class="field"><span>Merchant key</span><input type="password" autocomplete="off" name="orangemg_merchant_key" value="<?= esc($s['orangemg_merchant_key'] ?? '', 'attr') ?>"></label></div>
      <?= $sb('orangemg_sandbox') ?>
      <b>Airtel Money</b>
      <div class="two"><label class="field"><span>Client ID</span><input name="airtelmg_client_id" autocomplete="off" value="<?= esc($s['airtelmg_client_id'] ?? '', 'attr') ?>"></label><label class="field"><span>Client secret</span><input type="password" autocomplete="off" name="airtelmg_client_secret" value="<?= esc($s['airtelmg_client_secret'] ?? '', 'attr') ?>"></label></div>
      <?= $sb('airtelmg_sandbox') ?>
    </fieldset>
    <label class="field"><span>💵 <?= t('cash.instructions') ?></span><textarea name="cash_instructions" rows="3" maxlength="500" placeholder="<?= esc(t('cash.instructions_ph'), 'attr') ?>"><?= esc($s['cash_instructions'] ?? '') ?></textarea><small class="muted"><?= t('cash.instructions_help') ?></small></label>
    <label class="field"><span>🟢 <?= t('wa.support_number') ?></span><input name="support_whatsapp" inputmode="tel" placeholder="261340000000" value="<?= esc($s['support_whatsapp'] ?? '', 'attr') ?>"><small class="muted"><?= t('wa.support_help') ?></small></label>
    <label class="field"><span>SMS driver</span><select name="sms_driver"><option value="log" <?= ($s['sms_driver'] ?? '') === 'log' ? 'selected' : '' ?>>log (<?= t('admin.sms_log') ?>)</option><option value="http" <?= ($s['sms_driver'] ?? '') === 'http' ? 'selected' : '' ?>>http</option></select></label>
    <label class="field"><span>SMS gateway URL</span><input name="sms_http_url" value="<?= esc($s['sms_http_url'] ?? '', 'attr') ?>" placeholder="https://…"></label>
    <label class="field"><span>SMS body (<code>{to}</code>, <code>{message}</code>, <code>{from}</code>)</span><input name="sms_http_body" value="<?= esc($s['sms_http_body'] ?? '', 'attr') ?>"></label>
    <small class="muted">Variables du corps et de l'URL : <code>{to}</code> (+237677123456) · <code>{to_digits}</code> (237677123456) · <code>{to_local}</code> (677123456) · <code>{message}</code> · <code>{from}</code> (expéditeur, voir ci-dessous). Corps vide = appel GET (mets les variables dans l'URL). Corps commençant par <code>{</code> = JSON. En-tête : <code>Bearer …</code> / <code>Basic …</code>, ou <code>Nom: valeur</code> (plusieurs séparés par <code>||</code>).</small>
    <label class="field"><span>Authorization header</span><input name="sms_http_auth" value="<?= esc($s['sms_http_auth'] ?? '', 'attr') ?>" placeholder="Bearer …"></label>
    <div class="two"><label class="field"><span>Expéditeur SMS (<code>{from}</code>) — notifications</span><input name="sms_from" maxlength="11" value="<?= esc($s['sms_from'] ?? '', 'attr') ?>" placeholder="EKIEE"></label>
      <label class="field"><span>Expéditeur pour les codes de vérification (OTP)</span><input name="sms_from_otp" maxlength="11" value="<?= esc($s['sms_from_otp'] ?? '', 'attr') ?>" placeholder="EKIEE-OTP"></label></div>
    <label class="field"><span>Envoyer des SMS uniquement vers ces indicatifs (séparés par des virgules ; vide = tous les pays)</span><input name="sms_only_dial" value="<?= esc($s['sms_only_dial'] ?? '', 'attr') ?>" placeholder="237"></label>
    <button class="btn btn-primary" type="submit"><?= t('f.save') ?></button>
  </form>
</div></section>
<?= $this->endSection() ?>
