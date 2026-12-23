<?= $this->extend('layouts/main') ?>
<?= $this->section('bodyclass') ?>home<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$chipSlugs = ['plombier', 'coiffeuse', 'chauffeur', 'patissier', 'carreleur', 'rep-telephone', 'meca-moto', 'peintre', 'traiteur', 'agent-securite', 'jardinier', 'potier'];
$bySlug = [];
foreach ($profsByCat as $list) { foreach ($list as $pp) { $bySlug[$pp['slug']] = $pp; } }
$doodles = [['🔨', 6, 14, 1.2], ['🖌️', 44, 8, .8], ['✂️', 88, 18, 1.6], ['🔧', 52, 70, 1.0], ['⭐', 30, 78, 1.4], ['🧱', 94, 62, .7], ['🍰', 4, 64, 1.1], ['📱', 70, 6, 1.3]];
$planData = [];
foreach ($plans as $pl) { if ((int) $pl['price'] > 0) { $planData[] = ['n' => $pl['name'], 'l' => (int) $pl['cities_limit'], 'p' => (int) $pl['price']]; } }
?>
<section class="hero" id="hero">
  <div class="doodles" aria-hidden="true"><?php foreach ($doodles as [$e, $x, $y, $d]): ?><span class="doodle" data-depth="<?= $d ?>" style="left:<?= $x ?>%;top:<?= $y ?>%"><?= $e ?></span><?php endforeach; ?></div>
  <svg class="hero-chart" id="heroChart" viewBox="0 0 1200 500" preserveAspectRatio="none" aria-hidden="true">
    <path id="heroArea" class="area" d=""/><path id="heroLine" class="line" d=""/><g id="heroNodes"></g>
  </svg>
  <div class="container hero-grid">
    <div class="hero-copy">
      <div class="slider" id="slider" data-interval="6500" aria-roledescription="carousel" aria-live="off">
        <?php for ($i = 1; $i <= 12; $i++): ?>
          <article class="slide<?= $i === 1 ? ' is-on' : '' ?>" aria-label="<?= $i ?>/12">
            <h1 class="slide-title"><?= t('hero.s' . $i . '.t') ?></h1>
            <p class="slide-sub"><?= t('hero.s' . $i . '.p') ?></p>
          </article>
        <?php endfor; ?>
        <div class="slider-ctl">
          <button type="button" class="round" data-prev aria-label="<?= t('js.prev') ?>">‹</button>
          <div class="progress"><i id="sliderBar"></i></div>
          <button type="button" class="round" data-next aria-label="<?= t('js.next') ?>">›</button>
          <span class="counter-s"><b id="slideNo">1</b>/12</span>
        </div>
      </div>
      <p class="typer"><?= t('hero.typer') ?> <b id="typer" data-words="<?= esc(json_encode($typer, JSON_UNESCAPED_UNICODE), 'attr') ?>"></b><i class="caret"></i></p>
      <div class="hero-cta">
        <a class="btn btn-accent lg magnetic ripple" href="<?= base_url('register?as=pro') ?>"><?= t('hero.cta_pro') ?></a>
        <a class="btn btn-ghost lg magnetic ripple" href="<?= base_url('search') ?>"><?= t('hero.cta_find') ?></a>
        <a class="btn btn-ghost lg magnetic ripple" href="<?= base_url('annonces') ?>">📢 <?= t('ann.home_btn') ?></a>
      </div>
    </div>
    <div class="chips" id="chips" aria-label="<?= t('hero.chips') ?>">
      <?php foreach ($chipSlugs as $slug): if (empty($bySlug[$slug])) { continue; } $pp = $bySlug[$slug]; ?>
        <a class="jobchip" href="<?= base_url('search?prof=' . $pp['id']) ?>" data-cursor="<?= esc($pp['name'], 'attr') ?>" draggable="false"><span><?= prof_icon($slug, 'pico', $pp['icon'] ?? null) ?></span><?= esc($pp['name']) ?></a>
      <?php endforeach; ?>
      <small class="chips-tip"><?= t('hero.drag') ?></small>
    </div>
  </div>
  <div class="container">
    <form class="finder" action="<?= base_url('search') ?>" method="get">
      <label class="field"><span><?= t('f.job') ?></span><?= view('partials/prof_select', ['cats' => $cats, 'profsByCat' => $profsByCat, 'name' => 'prof', 'sel' => 0]) ?></label>
      <label class="field"><span><?= t('f.country') ?></span>
        <select name="country" data-country><option value=""><?= t('f.all_africa') ?></option><?php foreach ($countries as $c): ?><option value="<?= $c['id'] ?>"><?= flag($c['iso']) ?> <?= esc($c['name']) ?></option><?php endforeach; ?></select></label>
      <label class="field"><span><?= t('f.city') ?></span><select name="city" data-city data-any="<?= esc(t('f.all_cities'), 'attr') ?>"><option value=""><?= t('f.all_cities') ?></option></select></label>
      <button class="btn btn-primary lg magnetic ripple" type="submit"><?= t('f.find') ?></button>
    </form>
  </div>
</section>

<div class="app-strip" data-install-wrap>
  <div class="container app-strip-in"><span class="as-ico" aria-hidden="true">📲</span><p><b><?= t('app.strip_t') ?></b> <?= t('app.strip_p') ?></p><button type="button" class="btn btn-accent sm ripple magnetic" data-install><?= t('nav.install') ?></button></div>
</div>

<section class="band stats">
  <div class="container">
    <h2 class="h2 on-dark"><?= t('stats.title') ?></h2>
    <div class="tiles">
      <?php $tiles = [
        ['👷', $stats['pros'], 'stats.pros'], ['🔎', $stats['clients'], 'stats.clients'], ['🏙️', $stats['cities'], 'stats.cities'], ['🌍', $stats['countries'], 'stats.countries'],
        ['🛠️', $stats['trades'], 'stats.trades'], ['✅', $stats['jobs'], 'stats.jobs'], ['⭐', $stats['rating'], 'stats.rating'], ['💬', $stats['reviews'], 'stats.reviews'],
        ['🛡️', $stats['verified'], 'stats.verified'], ['🎟️', $stats['subs'], 'stats.subs'], ['📨', $stats['messages'], 'stats.messages'], ['👀', $stats['views'], 'stats.views'],
      ]; foreach ($tiles as $k => [$ic, $n, $lab]): ?>
        <div class="tile" data-reveal style="--d:<?= $k * 50 ?>ms"><span class="t-ico"><?= $ic ?></span><b data-count="<?= $n ?>" <?= $lab === 'stats.rating' ? 'data-dec="1"' : '' ?>>0</b><span><?= t($lab) ?></span></div>
      <?php endforeach; ?>
    </div>
    <p class="demo-note"><?= t('stats.demo') ?></p>
  </div>
</section>

<section class="section">
  <div class="container">
    <h2 class="h2"><?= t('stats.insights') ?></h2>
    <div class="charts" id="charts" data-cats="<?= esc(json_encode($perCat, JSON_UNESCAPED_UNICODE), 'attr') ?>" data-countries="<?= esc(json_encode($topCountries, JSON_UNESCAPED_UNICODE), 'attr') ?>" data-stars="<?= esc(json_encode($starsDist), 'attr') ?>" data-series="<?= esc(json_encode($series), 'attr') ?>">
      <div class="card chart" data-reveal><h3><?= t('stats.by_cat') ?></h3><div id="chCats" class="hbars"></div></div>
      <div class="card chart" data-reveal style="--d:80ms"><h3><?= t('stats.top_countries') ?></h3><div id="chCountries" class="hbars"></div></div>
      <div class="card chart" data-reveal style="--d:160ms"><h3><?= t('stats.stars_dist') ?></h3><div id="chStars" class="donut-wrap"></div></div>
      <div class="card chart wide" data-reveal style="--d:240ms"><h3><?= t('stats.requests14') ?> <small class="muted">· <?= (int) $stats['leads30'] ?> / 30 <?= t('stats.days') ?></small></h3><div id="chSeries" class="spark"></div></div>
    </div>
  </div>
</section>

<section class="section tint">
  <div class="container">
    <h2 class="h2"><?= t('how.title') ?></h2>
    <div class="steps-wrap"><svg class="steps-line" viewBox="0 0 1000 60" preserveAspectRatio="none" aria-hidden="true"><path id="stepsPath" d="M0 30 C 120 0, 250 60, 360 30 S 620 0, 700 30 S 900 60, 1000 20"/></svg>
    <ol class="steps">
      <li class="step tilt spot" data-reveal><b>1</b><h3><?= t('how.1.t') ?></h3><p><?= t('how.1.p') ?></p></li>
      <li class="step tilt spot" data-reveal style="--d:120ms"><b>2</b><h3><?= t('how.2.t') ?></h3><p><?= t('how.2.p') ?></p></li>
      <li class="step tilt spot" data-reveal style="--d:240ms"><b>3</b><h3><?= t('how.3.t') ?></h3><p><?= t('how.3.p') ?></p></li>
    </ol></div>
  </div>
</section>

<section class="section">
  <div class="container">
    <h2 class="h2"><?= t('cats.title') ?></h2>
    <div class="cats">
      <?php foreach ($cats as $k => $c): ?><a class="cat tilt spot" data-reveal style="--d:<?= $k * 45 ?>ms" href="<?= base_url('search?cat=' . $c['id']) ?>" data-cursor="<?= esc(t('js.view'), 'attr') ?>"><span class="cat-ico"><?= $c['icon'] ?></span><h3><?= esc($c['name']) ?></h3></a><?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section tint">
  <div class="container">
    <div class="row-between"><h2 class="h2"><?= t('feat.title') ?></h2><a class="btn btn-ghost sm" href="<?= base_url('search') ?>"><?= t('feat.all') ?></a></div>
    <div class="grid pros"><?php foreach ($featured as $r): echo view('partials/pro_card', ['r' => $r]); endforeach; ?></div>
  </div>
</section>

<section class="section">
  <div class="container sim" id="sim" data-plans="<?= esc(json_encode($planData, JSON_UNESCAPED_UNICODE), 'attr') ?>">
    <div class="sim-in">
      <div><h2 class="h2"><?= t('sim.title') ?></h2><p class="lead"><?= t('sim.lead') ?></p>
        <label class="sim-range"><span><?= t('sim.cities') ?> <b id="simOut">5</b></span><input type="range" id="simRange" min="1" max="76" value="5" aria-label="<?= esc(t('sim.cities'), 'attr') ?>"></label>
        <div class="sim-pins" id="simPins"></div></div>
      <div class="sim-card"><small><?= t('sim.best') ?></small><b id="simPlan">—</b><span id="simPrice">—</span><small id="simFx" class="fx-line"></small><span class="sim-cities" id="simCities"></span><div class="sim-bar"><i id="simFill"></i></div><a class="btn btn-accent magnetic ripple" href="<?= base_url('register?as=pro') ?>"><?= t('sim.cta') ?></a></div>
    </div>
  </div>
</section>

<section class="section ladder-sec">
  <div class="container">
    <h2 class="h2"><?= t('plans.title') ?></h2>
    <p class="lead"><?= t('plans.lead') ?></p>
    <div class="ladder">
      <?php foreach ($plans as $pl): $h = max(8, (int) round($pl['cities_limit'] / 76 * 100)); ?>
        <a class="rung" href="<?= base_url('plans') ?>" style="--h:<?= $h ?>%" data-cursor="<?= esc($pl['name'], 'attr') ?>">
          <span class="rung-bar"><i></i><span class="rb-n"><b><?= (int) $pl['cities_limit'] ?></b><em><?= t('pay.cities_word') ?></em></span></span><b class="rung-name"><?= esc($pl['name']) ?></b>
          <small><?= (int) $pl['price'] === 0 ? t('plans.free') : money($pl['price']) . t('plans.per_month') ?></small>
          <?php if ((int) $pl['price'] > 0): ?><small class="fx-line"><?= esc(fx_line((float) $pl['price'])) ?></small><?php endif; ?>
          <small><?= t('plans.cities', ['n' => (int) $pl['cities_limit']]) ?></small>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section tint">
  <div class="container">
    <h2 class="h2"><?= t('testi.title') ?></h2>
    <div class="marquee"><div class="marquee-track">
      <?php for ($loop = 0; $loop < 2; $loop++): for ($i = 1; $i <= 5; $i++): ?>
        <blockquote class="quote" <?= $loop ? 'aria-hidden="true"' : '' ?>><p><?= t('testi.' . $i . '.q') ?></p><cite><?= t('testi.' . $i . '.a') ?></cite></blockquote>
      <?php endfor; endfor; ?>
    </div></div>
  </div>
</section>

<section class="section tint" data-install-wrap>
  <div class="container app-promo">
    <div class="ap-copy"><h2 class="h2"><?= t('app.title') ?></h2><p class="lead"><?= t('app.p') ?></p>
      <ul class="ap-list"><li>⚡ <?= t('app.b1') ?></li><li>🔔 <?= t('app.b2') ?></li><li>📴 <?= t('app.b3') ?></li></ul>
      <div class="hero-cta"><button type="button" class="btn btn-accent lg ripple magnetic" data-install>📲 <?= t('nav.install') ?></button><a class="btn btn-ghost lg" href="#footer"><?= t('app.free') ?></a></div></div>
    <div class="phone" aria-hidden="true"><div class="phone-in"><div class="ph-bar"><i></i></div><div class="ph-logo"><img src="<?= asset('assets/img/logo-t.png') ?>" alt="" loading="lazy"></div>
      <div class="ph-card c1"><span>🖌️</span><div><b>Paul</b><small>★★★★</small></div></div><div class="ph-card c2"><span>💇‍♀️</span><div><b>Estelle</b><small>★★★★★</small></div></div><div class="ph-card c3"><span>🚰</span><div><b>Jean-Paul</b><small>★★★★★</small></div></div></div></div>
  </div>
</section>

<section class="section">
  <div class="container contract-promo tilt spot" data-reveal>
    <div class="cp-ico">📜</div>
    <div><h2 class="h2"><?= t('cp.title') ?></h2><p><?= t('cp.p') ?></p></div>
    <div class="cp-btns"><a class="btn btn-primary ripple" href="<?= base_url('docs/Contrat-Prestation-Ekie-e.pdf') ?>" download>⬇ <?= t('cp.download') ?></a></div>
  </div>
</section>

<section class="section tint">
  <div class="container news-box" data-reveal>
    <div class="nb-ico" aria-hidden="true">💌</div>
    <div class="nb-copy"><h2 class="h2"><?= t('news.title') ?></h2><p><?= t('news.lead') ?></p>
      <ul class="ap-list"><li>🆕 <?= t('news.b1') ?></li><li>💡 <?= t('news.b2') ?></li><li>🎁 <?= t('news.b3') ?></li></ul>
      <?= view('partials/newsletter', ['variant' => 'section']) ?><small class="muted"><?= t('news.privacy') ?></small></div>
  </div>
</section>

<section class="section">
  <div class="container cta">
    <h2><?= t('cta.title') ?></h2>
    <p><?= t('cta.p') ?></p>
    <div class="hero-cta"><a class="btn btn-accent lg magnetic ripple" href="<?= base_url('register?as=pro') ?>"><?= t('hero.cta_pro') ?></a><button class="btn btn-light lg" type="button" data-install><?= t('pwa.install') ?></button></div>
  </div>
</section>
<?= $this->endSection() ?>
