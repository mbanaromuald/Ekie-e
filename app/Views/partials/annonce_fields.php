<?php /** Champs d'une annonce, communs au back-office et à l'espace pro. @var ?array $a  @var array $countries  @var array $profs */ ?>
    <label class="field"><span><?= t('ann.admin.t_title') ?></span><input name="title" maxlength="190" required value="<?= esc(old('title', $a['title'] ?? '', false), 'attr') ?>"></label>
    <label class="field"><span><?= t('ann.admin.body') ?></span><textarea name="body" rows="9" maxlength="5000" required><?= esc(old('body', $a['body'] ?? '', false)) ?></textarea><small class="muted"><?= t('enews.admin.body_help') ?></small></label>
    <div class="two"><?= view('partials/place_fields', ['countries' => $countries, 'selCountry' => (int) old('country_id', $a['country_id'] ?? 0, false), 'selCity' => (int) old('city_id', $a['city_id'] ?? 0, false), 'required' => true]) ?></div>
    <label class="field"><span><?= t('ann.admin.profession') ?></span>
      <select name="profession_id"><?php $sp = (int) old('profession_id', $a['profession_id'] ?? 0, false); ?>
        <option value="">—</option>
        <?php foreach ($profs as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $sp === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option><?php endforeach; ?>
      </select></label>
    <label class="field"><span><?= t('ann.admin.budget') ?></span><input name="budget" maxlength="80" value="<?= esc(old('budget', $a['budget'] ?? '', false), 'attr') ?>" placeholder="<?= esc(t('ann.admin.budget_ph'), 'attr') ?>"></label>
    <div class="two">
      <label class="field"><span><?= t('ann.admin.contact_name') ?></span><input name="contact_name" maxlength="120" required value="<?= esc(old('contact_name', $a['contact_name'] ?? '', false), 'attr') ?>"></label>
      <label class="field"><span><?= t('ann.admin.contact_phone') ?></span><input name="contact_phone" inputmode="tel" required value="<?= esc(old('contact_phone', $a['contact_phone'] ?? '', false), 'attr') ?>"><small class="muted"><?= t('ann.admin.phone_help') ?></small></label>
    </div>
    <label class="field"><span><?= t('ann.admin.expires') ?></span><input type="date" name="expires_at" value="<?= esc(old('expires_at', $a['expires_at'] ?? '', false), 'attr') ?>"><small class="muted"><?= t('ann.admin.expires_help') ?></small></label>
