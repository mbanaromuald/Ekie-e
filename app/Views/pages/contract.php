<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('contract.title') ?><?= $this->endSection() ?>
<?= $this->section('bodyclass') ?>contract-page<?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container narrow contract-dl">
  <div class="cd-ico" aria-hidden="true">📜</div>
  <h1 class="h1"><?= t('contract.title') ?></h1>
  <p class="lead"><?= t('contract.lead') ?></p>
  <a class="btn btn-accent lg ripple magnetic" href="<?= base_url('docs/Contrat-Prestation-Ekie-e.pdf') ?>" download>⬇ <?= t('contract.dl_word') ?></a>
</div></section>
<?= $this->endSection() ?>
