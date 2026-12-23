<?php /** @var array $a  @var ?array $contact  @var string $reason  @var bool $live */ ?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= esc($a['title']) ?> · <?= t('ann.title') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<style>
.ann-art{max-width:760px;margin:0 auto}
.ann-art p{font-size:1.08rem;line-height:1.7}
.ann-facts{display:flex;flex-wrap:wrap;gap:.5rem;margin:.6rem 0 1.2rem}
.ann-facts span{background:#EAF1FB;color:var(--blue-d);border-radius:999px;padding:.25rem .8rem;font-size:.92rem}
.ann-contact{border:2px solid var(--orange-d,#C2500A);border-radius:var(--r);padding:1.1rem 1.2rem;margin-top:1.6rem;background:#fff}
.ann-contact h3{margin:0 0 .5rem}
.ann-phone{font-size:1.5rem;font-weight:700;color:var(--blue-d);margin:.3rem 0 .8rem;word-break:break-all}
</style>
<section class="section"><div class="container">
  <article class="ann-art">
    <a class="muted small" href="<?= base_url('annonces') ?>">← <?= t('ann.back') ?></a>
    <h1 class="h1" style="margin-top:.6rem"><?= esc($a['title']) ?></h1>
    <?php if (! $live): ?><p><span class="chip"><?= t('ann.admin.draft') ?> / <?= t('ann.expired') ?></span></p><?php endif; ?>
    <div class="ann-facts">
      <?php if ($a['city']): ?><span>📍 <?= esc($a['city']) ?><?= $a['country'] ? ', ' . esc($a['country']) : '' ?></span><?php endif; ?>
      <?php if ($a['profession']): ?><span>🛠 <?= esc($a['profession']) ?></span><?php endif; ?>
      <?php if ($a['budget'] !== ''): ?><span>💰 <?= esc($a['budget']) ?></span><?php endif; ?>
      <?php if ($a['published_at']): ?><span>🗓 <?= t('enews.published_on', ['date' => date('d/m/Y', strtotime((string) $a['published_at']))]) ?></span><?php endif; ?>
      <?php if ($a['expires_at']): ?><span>⏳ <?= t('ann.until', ['date' => date('d/m/Y', strtotime((string) $a['expires_at']))]) ?></span><?php endif; ?>
    </div>
    <?= \App\Libraries\EkieNews::render((string) $a['body']) ?>

    <div class="ann-contact">
      <h3>📞 <?= t('ann.contact_t') ?></h3>
      <?php if ($contact): ?>
        <?php if ($contact['name'] !== ''): ?><p style="margin:0"><b><?= esc($contact['name']) ?></b></p><?php endif; ?>
        <div class="ann-phone">+<?= esc($contact['phone']) ?></div>
        <div class="row-gap">
          <a class="btn btn-primary" href="tel:+<?= esc($contact['phone'], 'attr') ?>">📞 <?= t('ann.call') ?></a>
          <a class="btn btn-accent" href="https://wa.me/<?= esc($contact['phone'], 'attr') ?>" target="_blank" rel="noopener">💬 WhatsApp</a>
        </div>
      <?php elseif ($reason === 'subscribe'): ?>
        <p><?= t('ann.need_subscribe') ?></p>
        <a class="btn btn-accent" href="<?= base_url('pro-area/subscribe') ?>"><?= t('ann.btn_subscribe') ?></a>
      <?php elseif ($reason === 'pros_only'): ?>
        <p><?= t('ann.pros_only') ?></p>
        <a class="btn btn-accent" href="<?= base_url('register?as=pro') ?>"><?= t('nav.join') ?></a>
      <?php else: ?>
        <p><?= t('ann.need_login') ?></p>
        <div class="row-gap">
          <a class="btn btn-primary" href="<?= base_url('login') ?>"><?= t('nav.login') ?></a>
          <a class="btn btn-accent" href="<?= base_url('register?as=pro') ?>"><?= t('nav.join') ?></a>
        </div>
      <?php endif; ?>
    </div>
  </article>
</div></section>
<?= $this->endSection() ?>
