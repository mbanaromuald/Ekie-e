<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('nav.agent') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1"><?= t('agent.title') ?></h1><p class="lead"><?= t('agent.lead') ?></p>
  <div class="two-col">
    <form class="card stack" method="post" action="<?= base_url('agent/pros') ?>">
      <?= csrf_field() ?><h2 class="h3"><?= t('agent.new') ?></h2>
      <div class="two"><label class="field"><span><?= t('f.first_name') ?></span><input name="first_name" required maxlength="80"></label><label class="field"><span><?= t('f.last_name') ?></span><input name="last_name" required maxlength="80"></label></div>
      <div class="two"><?= view('partials/place_fields', ['countries' => $countries, 'required' => true]) ?></div>
      <?= view('partials/quartier_field', ['selQuartier' => old('quartier', '', false)]) ?>
      <label class="field"><span><?= t('f.phone') ?></span><div class="phone"><b data-dial>+</b><input type="tel" name="phone" required inputmode="tel"></div></label>
      <label class="field"><span><?= t('f.job') ?></span><?= view('partials/prof_select', ['cats' => $cats, 'profsByCat' => $profsByCat, 'required' => true, 'allowOther' => true]) ?></label>
      <?= view('partials/prof_other', ['cats' => $cats]) ?>
      <label class="field"><span><?= t('f.headline') ?></span><input name="headline" maxlength="160"></label>
      <label class="check"><input type="checkbox" name="sms_only" value="1" checked><span><?= t('agent.sms_only') ?></span></label>
      <label class="check"><input type="checkbox" name="pilot" value="1"><span><?= t('agent.pilot') ?></span></label>
      <button class="btn btn-primary" type="submit"><?= t('agent.register') ?></button>
    </form>
    <div>
      <div class="card"><h2 class="h3"><?= t('agent.progress', ['n' => $target]) ?></h2>
        <?php if (! $perCity): ?><p class="muted"><?= t('agent.none') ?></p><?php endif; ?>
        <?php foreach ($perCity as $c): $pct = min(100, (int) round($c['n'] / max(1, $target) * 100)); ?><div class="bar-row"><span><?= esc($c['name']) ?></span><div class="bar"><i style="width:<?= $pct ?>%"></i></div><b><?= (int) $c['n'] ?>/<?= $target ?></b></div><?php endforeach; ?></div>
      <h2 class="h3"><?= t('agent.recent') ?></h2>
      <ul class="list"><?php foreach ($pros as $r): ?><li class="list-item"><a href="<?= base_url('pro/' . $r['id']) ?>"><b><?= esc($r['first_name'] . ' ' . $r['last_name']) ?></b><span><?= esc($r['prof']) ?> · <?= esc($r['city']) ?> · +<?= esc($r['phone']) ?></span></a></li><?php endforeach; ?></ul>
    </div>
  </div>
</div></section>
<?= $this->endSection() ?>
