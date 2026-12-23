<?php /** Saisie d'un métier absent de la liste. Variable : $cats */ ?>
<div class="other-prof" data-other-box>
  <b>➕ <?= t('prof.other_title') ?></b>
  <label class="field"><span><?= t('prof.other_name') ?></span><input name="custom_profession" maxlength="60" value="<?= esc(old('custom_profession', null, false), 'attr') ?>" placeholder="<?= esc(t('prof.other_ph'), 'attr') ?>"></label>
  <div class="field"><span><?= t('emoji.label') ?></span><?= view('partials/emoji_picker', ['name' => 'custom_icon', 'value' => old('custom_icon', null, false), 'suggest' => '[name=custom_profession]']) ?></div>
  <label class="field"><span><?= t('prof.other_cat') ?></span><select name="custom_category"><option value=""><?= t('f.choose') ?></option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int) old('custom_category', null, false) === (int) $c['id'] ? 'selected' : '' ?>><?= $c['icon'] ?> <?= esc($c['name']) ?></option><?php endforeach; ?><option value="none" <?= (string) old('custom_category', null, false) === 'none' ? 'selected' : '' ?>>❓ <?= t('prof.cat_none') ?></option></select></label>
  <label class="field" data-newcat-box hidden><span><?= t('prof.cat_name') ?></span><input name="custom_category_name" maxlength="60" value="<?= esc(old('custom_category_name', null, false), 'attr') ?>" placeholder="<?= esc(t('prof.cat_ph'), 'attr') ?>"></label>
  <small class="muted"><?= t('prof.other_help') ?></small>
</div>
