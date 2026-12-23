<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('pro.edit') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container narrow">
  <h1 class="h1"><?= t('pro.edit') ?></h1>
  <form class="card stack" method="post" action="<?= base_url('pro-area/profile') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row-gap"><?= avatar_html($me + ['user_id' => $me['id']], 84) ?><label class="field grow"><span><?= t('pro.photo') ?></span><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></label></div>
    <label class="field"><span><?= t('f.job') ?></span><?= view('partials/prof_select', ['cats' => $cats, 'profsByCat' => $profsByCat, 'sel' => (int) $p['profession_id'], 'required' => true, 'allowOther' => true]) ?></label>
    <?= view('partials/prof_other', ['cats' => $cats]) ?>
    <div class="two"><?= view('partials/place_fields', ['countries' => $countries, 'selCountry' => (int) $p['country_id'], 'selCity' => (int) $p['city_id'], 'required' => true]) ?></div>
    <?= view('partials/quartier_field', ['selQuartier' => old('quartier', (string) ($p['quartier'] ?? ''), false)]) ?>
    <label class="field"><span><?= t('f.headline') ?></span><input name="headline" maxlength="160" value="<?= esc($p['headline'], 'attr') ?>" placeholder="<?= esc(t('f.headline_ph'), 'attr') ?>"></label>
    <label class="field"><span><?= t('f.bio') ?></span><textarea name="bio" rows="5" maxlength="2000"><?= esc($p['bio']) ?></textarea></label>
    <label class="field"><span><?= t('f.years') ?></span><input type="number" name="years_exp" min="0" max="60" value="<?= (int) $p['years_exp'] ?>"></label>
    <label class="check"><input type="checkbox" name="visible" value="1" <?= $p['visible'] ? 'checked' : '' ?>><span><?= t('pro.visible') ?></span></label>
    <button class="btn btn-primary lg magnetic" type="submit"><?= t('f.save') ?></button>
  </form>
  <h2 class="h2" id="media"><?= t('pro.works') ?></h2>
  <form class="card stack" method="post" action="<?= base_url('pro-area/media') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label class="field"><span><?= t('pro.add_media') ?></span><input type="file" name="file" required accept="image/jpeg,image/png,image/webp,video/mp4,video/webm"></label>
    <label class="field"><span><?= t('pro.caption') ?></span><input name="caption" maxlength="160"></label>
    <p class="muted small"><?= t('pro.media_help') ?></p>
    <button class="btn btn-accent" type="submit"><?= t('pro.upload') ?></button>
  </form>
  <div class="gallery manage"><?php foreach ($media as $m): ?>
    <div class="shot-wrap"><?php if ($m['type'] === 'video'): ?><video src="<?= esc(base_url($m['path']), 'attr') ?>" muted preload="metadata"></video><?php else: ?><div class="shot" style="background-image:url('<?= esc(base_url($m['path']), 'attr') ?>')"></div><?php endif; ?>
      <form method="post" action="<?= base_url('pro-area/media/' . $m['id'] . '/delete') ?>" onsubmit="return confirm('<?= esc(t('js.confirm'), 'js') ?>')"><?= csrf_field() ?><button class="btn btn-danger sm" type="submit">🗑</button></form></div>
  <?php endforeach; ?></div>
</div></section>
<?= $this->endSection() ?>
