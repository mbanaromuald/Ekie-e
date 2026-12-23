<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('nav.notifications') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container narrow">
  <h1 class="h1"><?= t('nav.notifications') ?></h1>
  <?php if (! $rows): ?><div class="empty"><div class="big-emoji">🔔</div><p><?= t('notif.empty') ?></p></div><?php endif; ?>
  <ul class="list">
  <?php foreach ($rows as $n): ?>
    <li class="list-item <?= $n['read_at'] ? '' : 'unread' ?>">
      <a href="<?= base_url(ltrim($n['link'] ?: 'notifications', '/')) ?>"><b><?= esc($n['title']) ?></b><?php if ($n['body']): ?><span><?= esc($n['body']) ?></span><?php endif; ?></a>
      <time><?= time_ago($n['created_at']) ?></time>
    </li>
  <?php endforeach; ?>
  </ul>
</div></section>
<?= $this->endSection() ?>
