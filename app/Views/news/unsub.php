<?php /** @var string $mode  unsub | resub | invalid   @var int $uid */ ?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('enews.title') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container narrow center">
  <?php if ($mode === 'unsub'): ?>
    <h1 class="h1">✅ <?= t('enews.unsub_title') ?></h1>
    <p class="lead" style="margin:0 auto 1.4rem"><?= t('enews.unsub_body') ?></p>
    <div class="row-gap" style="justify-content:center">
      <a class="btn btn-ghost" href="<?= esc(\App\Libraries\EkieNews::resubUrl((int) $uid), 'attr') ?>"><?= t('enews.resub') ?></a>
      <a class="btn btn-primary" href="<?= base_url() ?>"><?= t('terms.back') ?></a>
    </div>
  <?php elseif ($mode === 'resub'): ?>
    <h1 class="h1">📰 <?= t('enews.resub_title') ?></h1>
    <p class="lead" style="margin:0 auto 1.4rem"><?= t('enews.resub_body') ?></p>
    <a class="btn btn-primary" href="<?= base_url('news') ?>"><?= t('enews.title') ?></a>
  <?php else: ?>
    <h1 class="h1">⚠️ <?= t('enews.invalid') ?></h1>
    <a class="btn btn-primary" href="<?= base_url() ?>"><?= t('terms.back') ?></a>
  <?php endif; ?>
</div></section>
<?= $this->endSection() ?>
