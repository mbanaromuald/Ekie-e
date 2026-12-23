<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="section"><div class="container empty"><div class="big-emoji"><?= $ok ? '👋' : '🤔' ?></div><h1 class="h2"><?= $ok ? t('news.unsub_title') : t('news.unsub_bad') ?></h1><?php if ($ok): ?><p><?= t('news.unsub_p') ?></p><?php endif; ?><a class="btn btn-primary" href="<?= base_url() ?>"><?= t('terms.back') ?></a></div></section>
<?= $this->endSection() ?>
