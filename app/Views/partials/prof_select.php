<?php /** Sélecteur de métier groupé par catégorie. Variables : $cats, $profsByCat, $sel, $name, $required */
$name = $name ?? 'profession_id'; $selRaw = (string) ($sel ?? 0); $sel = (int) $selRaw; ?>
<select name="<?= $name ?>" <?= ! empty($required) ? 'required' : '' ?>>
  <option value=""><?= t('f.choose') ?></option>
  <?php foreach ($cats as $c): if (empty($profsByCat[$c['id']])) { continue; } ?>
    <optgroup label="<?= esc($c['icon'] . ' ' . $c['name'], 'attr') ?>">
      <?php foreach ($profsByCat[$c['id']] as $p): ?><option value="<?= $p['id'] ?>" <?= $sel === (int) $p['id'] ? 'selected' : '' ?>><?= esc(prof_emoji($p['slug'] ?? null, $p['icon'] ?? null) . ' ' . $p['name']) ?></option><?php endforeach; ?>
    </optgroup>
  <?php endforeach; ?>
  <?php if (! empty($allowOther)): ?><option value="other" <?= $selRaw === 'other' ? 'selected' : '' ?>>➕ <?= t('f.job_other') ?></option><?php endif; ?>
</select>
