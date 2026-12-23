<?php /** Quartier du professionnel (précision géographique). Variable : $selQuartier */ ?>
<label class="field"><span><?= t('f.quartier') ?></span>
  <input name="quartier" maxlength="100" required minlength="2" placeholder="<?= esc(t('f.quartier_ph'), 'attr') ?>" value="<?= esc((string) ($selQuartier ?? ''), 'attr') ?>"></label>
