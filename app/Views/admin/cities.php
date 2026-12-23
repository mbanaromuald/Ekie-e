<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('admin.cities_nav') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1">🏙️ <?= t('admin.cities_nav') ?></h1><?= view('admin/_nav') ?>
  <div class="card"><h3><?= t('cities.total') ?></h3><p class="big" data-count="<?= (int) $total ?>">0</p><p class="muted"><?= t('cities.help') ?></p></div>
  <div class="two-col">
    <form class="card stack" method="post" action="<?= base_url('admin/cities/import') ?>"><?= csrf_field() ?><input type="hidden" name="mode" value="download">
      <h2 class="h3"><?= t('cities.dl_title') ?></h2><p class="muted"><?= t('cities.dl_p') ?></p>
      <?php if (! $zipOk): ?><p class="warn">⚠ ZipArchive : <?= t('cities.err_zip') ?></p><?php endif; ?>
      <button class="btn btn-primary" type="submit" data-busy="<?= esc(t('js.loading'), 'attr') ?>">⬇ <?= t('cities.dl_btn') ?></button></form>
    <form class="card stack" method="post" action="<?= base_url('admin/cities/import') ?>" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="mode" value="upload">
      <h2 class="h3"><?= t('cities.up_title') ?></h2><p class="muted"><?= t('cities.up_p') ?></p>
      <input type="file" name="file" accept=".zip,.txt" required><button class="btn btn-ghost" type="submit" data-busy="<?= esc(t('js.loading'), 'attr') ?>"><?= t('cities.up_btn') ?></button></form>
  </div>
  <form class="card inline wrap" method="post" action="<?= base_url('admin/cities/add') ?>"><?= csrf_field() ?>
    <label class="field"><span><?= t('f.country') ?></span><select name="country_id" required><?php foreach ($countries as $c): ?><option value="<?= $c['id'] ?>"><?= flag($c['iso']) ?> <?= esc($c['name']) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span><?= t('f.city') ?></span><input name="name" required maxlength="90"></label><button class="btn btn-accent sm" type="submit"><?= t('cities.add') ?></button></form>
  <div class="table-wrap"><table class="table"><thead><tr><th><?= t('f.country') ?></th><th><?= t('stats.cities') ?></th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= flag($r['iso']) ?> <?= esc($r['name']) ?></td><td><?= number_format((int) $r['n'], 0, ',', ' ') ?></td></tr><?php endforeach; ?></tbody></table></div>
  <p class="muted small">Source : <a href="https://www.geonames.org" target="_blank" rel="noopener">GeoNames</a> (CC BY 4.0).</p>
</div></section>
<?= $this->endSection() ?>
