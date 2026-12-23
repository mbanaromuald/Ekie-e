<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('admin.professions') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $active = array_values(array_filter($rows, fn ($r) => $r['status'] === 'active')); ?>
<section class="section"><div class="container">
  <h1 class="h1">🛠️ <?= t('admin.professions') ?></h1><?= view('admin/_nav') ?>
  <details class="card"><summary><b>➕ <?= t('admin.prof_add') ?></b></summary>
    <form class="stack" method="post" action="<?= base_url('admin/professions') ?>"><?= csrf_field() ?>
      <div class="two"><label class="field"><span>Français</span><input id="newProfName" name="name_fr" required maxlength="90"></label><label class="field"><span>English</span><input name="name_en" maxlength="90"></label>
      <label class="field"><span>Português</span><input name="name_pt" maxlength="90"></label><label class="field"><span>Español</span><input name="name_es" maxlength="90"></label><label class="field"><span>العربية</span><input name="name_ar" maxlength="90" dir="rtl"></label><label class="field"><span>Malagasy</span><input name="name_mg" maxlength="90"></label></div>
      <div class="field"><span><?= t('emoji.label') ?></span><?= view('partials/emoji_picker', ['name' => 'icon', 'value' => '', 'suggest' => '#newProfName']) ?><small class="muted"><?= t('emoji.help') ?></small></div>
      <label class="field"><span><?= t('prof.other_cat') ?></span><select name="category_id" required><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= $c['icon'] ?> <?= esc($c['name']) ?></option><?php endforeach; ?></select></label>
      <button class="btn btn-primary sm" type="submit"><?= t('admin.prof_add') ?></button></form></details>
  <div class="table-wrap"><table class="table"><thead><tr><th><?= t('admin.name') ?></th><th><?= t('f.category') ?></th><th><?= t('admin.prof_profiles') ?></th><th><?= t('admin.status') ?></th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr class="<?= $r['status'] === 'pending' ? 'row-pending' : '' ?>"><td><b><?= prof_emoji($r['slug'], $r['icon'] ?? null) ?> <?= esc($r['name_fr']) ?></b><br><small class="muted"><?= esc($r['name_en']) ?> · <?= esc($r['name_pt']) ?> · <?= esc($r['name_es']) ?></small></td><td><?= esc($r['cat_fr']) ?></td><td><?= (int) $r['n'] ?></td>
      <td><span class="chip <?= $r['status'] === 'pending' ? 'sos' : 'ok' ?>"><?= $r['status'] === 'pending' ? t('admin.prof_status_pending') : 'OK' ?></span><?php if ($r['author']): ?><br><small class="muted"><?= esc($r['author']) ?></small><?php endif; ?></td>
      <td><details><summary class="btn btn-ghost sm"><?= t('admin.prof_edit') ?></summary>
        <form class="stack" method="post" action="<?= base_url('admin/professions/' . $r['id']) ?>"><?= csrf_field() ?>
          <div class="two"><input id="pn<?= $r['id'] ?>" name="name_fr" value="<?= esc($r['name_fr'], 'attr') ?>" required><input name="name_en" value="<?= esc($r['name_en'], 'attr') ?>"><input name="name_pt" value="<?= esc($r['name_pt'], 'attr') ?>"><input name="name_es" value="<?= esc($r['name_es'], 'attr') ?>"><input name="name_ar" dir="rtl" placeholder="العربية" value="<?= esc($r['name_ar'] ?? '', 'attr') ?>"><input name="name_mg" value="<?= esc($r['name_mg'] ?? '', 'attr') ?>" maxlength="90" placeholder="Malagasy"></div>
          <?= view('partials/emoji_picker', ['name' => 'icon', 'value' => $r['icon'] ?? '', 'slug' => $r['slug'], 'suggest' => '#pn' . $r['id']]) ?>
          <select name="category_id"><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int) $c['id'] === (int) $r['category_id'] ? 'selected' : '' ?>><?= $c['icon'] ?> <?= esc($c['name']) ?></option><?php endforeach; ?></select>
          <button class="btn btn-primary sm" type="submit"><?= $r['status'] === 'pending' ? t('admin.prof_approve') : t('f.save') ?></button></form>
        <form class="inline" method="post" action="<?= base_url('admin/professions/' . $r['id'] . '/merge') ?>"><?= csrf_field() ?>
          <select name="target_id" required><option value=""><?= t('admin.prof_merge') ?>…</option><?php foreach ($active as $a): if ($a['id'] === $r['id']) { continue; } ?><option value="<?= $a['id'] ?>"><?= esc($a['name_fr']) ?></option><?php endforeach; ?></select><button class="btn btn-ghost sm" type="submit"><?= t('admin.prof_merge_btn') ?></button></form>
        <?php if ((int) $r['n'] === 0): ?><form method="post" action="<?= base_url('admin/professions/' . $r['id'] . '/delete') ?>" onsubmit="return confirm('<?= esc(t('js.confirm'), 'js') ?>')"><?= csrf_field() ?><button class="btn btn-danger sm" type="submit">🗑 <?= t('admin.prof_delete') ?></button></form><?php endif; ?>
      </details></td></tr>
  <?php endforeach; ?></tbody></table></div>
</div></section>
<?= $this->endSection() ?>
