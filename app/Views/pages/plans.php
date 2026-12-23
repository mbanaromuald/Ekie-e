<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('nav.plans') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section page-head"><div class="container"><h1 class="h1"><?= t('plans.title') ?></h1><p class="lead"><?= t('plans.lead') ?></p></div></section>
<section class="section"><div class="container">
  <div class="grid plans">
    <?php foreach ($plans as $pl): $free = (int) $pl['price'] === 0; ?>
      <article class="plan tilt <?= $pl['code'] === 'tete' ? 'hot' : '' ?>">
        <h3><?= esc($pl['name']) ?></h3>
        <p class="price"><?= $free ? t('plans.free') : money($pl['price']) ?><small><?= $free ? '' : t('plans.per_month') ?></small></p>
        <?php if (! $free): ?><p class="fx-line"><?= esc(fx_line((float) $pl['price'])) ?></p><?php endif; ?>
        <p class="big"><?= $free ? t('plans.sos_cities') : t('plans.cities', ['n' => (int) $pl['cities_limit']]) ?></p>
        <p class="muted"><?= t('plans.desc.' . ($free ? 'sos' : 'paid')) ?></p>
        <a class="btn <?= $free ? 'btn-ghost' : 'btn-primary' ?>" href="<?= uid() && urole() === 'pro' ? base_url('pro-area/subscribe?plan=' . $pl['id']) : base_url('register?as=pro') ?>"><?= $free ? t('plans.start_free') : t('plans.choose') ?></a>
      </article>
    <?php endforeach; ?>
  </div>
  <p class="note"><?= t('plans.note') ?> <?= t('fx.note') ?> <a href="https://www.exchangerate-api.com" target="_blank" rel="noopener">ExchangeRate-API</a></p>
</div></section>
<?= $this->endSection() ?>
