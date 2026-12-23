<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('admin.categories') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1">🗂️ <?= t('admin.categories') ?></h1><?= view('admin/_nav') ?>
  <p class="muted"><?= t('admin.cat_help') ?> <a href="<?= base_url('admin/professions') ?>">🛠️ <?= t('admin.professions') ?> →</a></p>
  <details class="card"><summary><b>➕ <?= t('admin.cat_add') ?></b></summary>
    <form class="stack" method="post" action="<?= base_url('admin/categories') ?>"><?= csrf_field() ?>
      <div class="two"><label class="field"><span>Français</span><input name="name_fr" required maxlength="90"></label><label class="field"><span>English</span><input name="name_en" maxlength="90"></label>
      <label class="field"><span>Português</span><input name="name_pt" maxlength="90"></label><label class="field"><span>Español</span><input name="name_es" maxlength="90"></label><label class="field"><span>العربية</span><input name="name_ar" maxlength="90" dir="rtl"></label><label class="field"><span>Malagasy</span><input name="name_mg" maxlength="90"></label></div>
      <div class="two"><label class="field"><span><?= t('admin.cat_icon') ?></span><input name="icon" maxlength="8" placeholder="🛠️"></label><label class="field"><span><?= t('admin.cat_sort') ?></span><input type="number" name="sort" min="0" max="9999" placeholder="auto"></label></div>
      <button class="btn btn-primary sm" type="submit"><?= t('admin.cat_add') ?></button></form></details>
  <div class="table-wrap"><table class="table"><thead><tr><th><?= t('admin.name') ?></th><th><?= t('admin.cat_sort') ?></th><th><?= t('admin.prof_count') ?></th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><b><?= esc($r['icon']) ?> <?= esc($r['name_fr']) ?></b><br><small class="muted"><?= esc($r['name_en']) ?> · <?= esc($r['name_pt']) ?> · <?= esc($r['name_es']) ?></small></td><td><?= (int) $r['sort'] ?></td><td><?= (int) $r['n'] ?></td>
      <td><details><summary class="btn btn-ghost sm"><?= t('admin.prof_edit') ?></summary>
        <form class="stack" method="post" action="<?= base_url('admin/categories/' . $r['id']) ?>"><?= csrf_field() ?>
          <div class="two"><input name="name_fr" value="<?= esc($r['name_fr'], 'attr') ?>" required maxlength="90"><input name="name_en" value="<?= esc($r['name_en'], 'attr') ?>" maxlength="90"><input name="name_pt" value="<?= esc($r['name_pt'], 'attr') ?>" maxlength="90"><input name="name_es" value="<?= esc($r['name_es'], 'attr') ?>" maxlength="90"><input name="name_ar" dir="rtl" placeholder="العربية" value="<?= esc($r['name_ar'] ?? '', 'attr') ?>" maxlength="90"><input name="name_mg" value="<?= esc($r['name_mg'] ?? '', 'attr') ?>" maxlength="90" placeholder="Malagasy"></div>
          <div class="two"><input name="icon" value="<?= esc($r['icon'], 'attr') ?>" maxlength="8"><input type="number" name="sort" min="0" max="9999" value="<?= (int) $r['sort'] ?>"></div>
          <button class="btn btn-primary sm" type="submit"><?= t('f.save') ?></button></form>
        <?php if ((int) $r['n'] === 0): ?><form method="post" action="<?= base_url('admin/categories/' . $r['id'] . '/delete') ?>" onsubmit="return confirm('<?= esc(t('js.confirm'), 'js') ?>')"><?= csrf_field() ?><button class="btn btn-danger sm" type="submit">🗑 <?= t('admin.prof_delete') ?></button></form>
        <?php else: ?><small class="muted"><?= t('admin.cat_not_empty') ?></small><?php endif; ?>
      </details></td></tr>
  <?php endforeach; ?></tbody></table></div>
</div></section>
<?= $this->endSection() ?>
