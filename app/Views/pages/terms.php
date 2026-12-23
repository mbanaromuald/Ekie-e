<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('consent.terms_link') ?><?= $this->endSection() ?>
<?= $this->section('bodyclass') ?>terms-page<?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section page-head"><div class="container narrow"><h1 class="h1"><?= t('consent.terms_link') ?></h1><p class="lead"><?= t('terms.lead') ?></p></div></section>
<section class="section"><div class="container narrow prose-doc">
  <?php for ($i = 1; $i <= 9; $i++): ?><article class="term" data-reveal><h2><span><?= $i ?></span> <?= t('terms.h' . $i) ?></h2><p><?= t('terms.p' . $i) ?></p></article><?php endfor; ?>
  <article class="term" data-reveal><h2><span>⚖️</span> <?= t('clause.title') ?></h2><div class="clause-text static"><?php for ($i = 1; $i <= 6; $i++): ?><p><?= t('clause.p' . $i) ?></p><?php endfor; ?></div></article>
  <p class="note"><?= t('terms.disclaimer') ?></p>
  <div class="row-gap"><a class="btn btn-primary" href="<?= base_url() ?>"><?= t('terms.back') ?></a><button type="button" class="btn btn-ghost" data-open-consent><?= t('footer.cookies') ?></button></div>
</div></section>
<?= $this->endSection() ?>
