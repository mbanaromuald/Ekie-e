<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="section"><div class="container empty"><div class="big-emoji">📡</div><h1 class="h2"><?= t('offline.title') ?></h1><p><?= t('offline.p') ?></p><a class="btn btn-primary" href="<?= base_url() ?>"><?= t('offline.retry') ?></a></div></section>
<?= $this->endSection() ?>
