<?php
/** Sélecteur pays + ville (ville chargée en AJAX). Variables : $countries, $selCountry, $selCity, $required */
$selCountry = $selCountry ?? 0; $selCity = $selCity ?? 0; $req = ! empty($required) ? 'required' : '';
?>
<label class="field"><span><?= t('f.country') ?></span>
  <select name="country_id" data-country <?= $req ?>>
    <option value=""><?= t('f.choose') ?></option>
    <?php foreach ($countries as $c): ?><option value="<?= $c['id'] ?>" data-dial="<?= esc($c['dial'], 'attr') ?>" <?= (int) $selCountry === (int) $c['id'] ? 'selected' : '' ?>><?= flag($c['iso']) ?> <?= esc($c['name']) ?></option><?php endforeach; ?>
  </select></label>
<label class="field"><span><?= t('f.city') ?></span>
  <select name="city_id" data-city data-selected="<?= (int) $selCity ?>" <?= $req ?>><option value=""><?= t('f.choose') ?></option></select></label>
