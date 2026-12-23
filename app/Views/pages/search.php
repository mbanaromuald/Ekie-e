<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('nav.search') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section page-head"><div class="container">
  <h1 class="h1"><?= t('search.title') ?></h1>
  <form class="finder light" method="get" action="<?= base_url('search') ?>">
    <label class="field wide"><span><?= t('f.keyword') ?></span><input type="search" name="q" value="<?= esc($f['q'], 'attr') ?>" placeholder="<?= esc(t('f.keyword_ph'), 'attr') ?>" maxlength="60"></label>
    <label class="field"><span><?= t('f.job') ?></span><?= view('partials/prof_select', ['cats' => $cats, 'profsByCat' => $profsByCat, 'name' => 'prof', 'sel' => $f['prof']]) ?></label>
    <label class="field"><span><?= t('f.country') ?></span><select name="country" data-country><option value=""><?= t('f.all_africa') ?></option><?php foreach ($countries as $c): ?><option value="<?= $c['id'] ?>" <?= $f['country'] === (int) $c['id'] ? 'selected' : '' ?>><?= flag($c['iso']) ?> <?= esc($c['name']) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span><?= t('f.city') ?></span><select name="city" data-city data-selected="<?= $f['city'] ?>" data-any="<?= esc(t('f.all_cities'), 'attr') ?>"><option value=""><?= t('f.all_cities') ?></option></select></label>
    <label class="field"><span><?= t('f.category') ?></span><select name="cat"><option value=""><?= t('f.all_cats') ?></option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $f['cat'] === (int) $c['id'] ? 'selected' : '' ?>><?= $c['icon'] ?> <?= esc($c['name']) ?></option><?php endforeach; ?></select></label>
    <button class="btn btn-primary" type="submit"><?= t('f.find') ?></button>
  </form>
</div></section>
<section class="section"><div class="container">
  <p class="muted count"><?= t('search.count', ['n' => $total]) ?></p>
  <?php if (! $rows): ?><div class="empty"><div class="big-emoji">🧭</div><h2 class="h3"><?= t('search.empty_t') ?></h2><p><?= t('search.empty_p') ?></p><a class="btn btn-ghost" href="<?= base_url('search') ?>"><?= t('search.reset') ?></a></div><?php endif; ?>
  <div class="grid pros"><?php foreach ($rows as $r): echo view('partials/pro_card', ['r' => $r]); endforeach; ?></div>
  <?php if ($pages > 1): $qs = $f; ?>
    <nav class="pager" aria-label="Pages"><?php for ($i = 1; $i <= $pages; $i++): $qs['page'] = $i; ?><a class="<?= $i === $page ? 'on' : '' ?>" href="<?= base_url('search?' . http_build_query(array_filter($qs))) ?>"><?= $i ?></a><?php endfor; ?></nav>
  <?php endif; ?>
</div></section>
<?= $this->endSection() ?>
