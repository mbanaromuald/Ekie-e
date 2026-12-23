<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Ékie-news<?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1">📰 Ékie-news</h1><?= view('admin/_nav') ?>
  <div class="row-gap" style="justify-content:space-between;align-items:center;margin:1rem 0">
    <p class="muted" style="margin:0"><?= t('enews.admin.recipients', ['n' => (int) $audience]) ?></p>
    <a class="btn btn-primary" href="<?= base_url('admin/news/new') ?>">＋ <?= t('enews.admin.new') ?></a>
  </div>
  <?php if (! $posts): ?>
    <p class="muted"><?= t('enews.admin.empty') ?></p>
  <?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th><?= t('admin.date') ?></th><th><?= t('enews.admin.t_title') ?></th><th><?= t('admin.status') ?></th><th><?= t('enews.admin.mail') ?></th><th></th></tr></thead><tbody>
    <?php foreach ($posts as $p): ?>
      <tr>
        <td><?= date('d/m/Y', strtotime((string) ($p['published_at'] ?: $p['created_at']))) ?></td>
        <td><?= esc($p['title']) ?></td>
        <td><span class="chip <?= $p['status'] === 'published' ? 'ok' : '' ?>"><?= $p['status'] === 'published' ? t('enews.admin.published') : t('enews.admin.draft') ?></span></td>
        <td><?php if ($p['mail_status'] === 'done'): ?><span class="chip ok">✔ <?= (int) $p['mail_sent'] ?>/<?= (int) $p['mail_total'] ?></span><?php if ((int) $p['mail_failed'] > 0): ?> <span class="chip sos">✘ <?= (int) $p['mail_failed'] ?></span><?php endif; ?><?php elseif ($p['mail_status'] === 'sending'): ?><span class="chip"><?= t('enews.admin.mail_sending') ?> <?= (int) $p['mail_sent'] + (int) $p['mail_failed'] ?>/<?= (int) $p['mail_total'] ?></span><?php else: ?><span class="muted small"><?= t('enews.admin.mail_none') ?></span><?php endif; ?></td>
        <td><a class="btn btn-ghost sm" href="<?= base_url('admin/news/' . $p['id']) ?>"><?= t('enews.admin.edit') ?></a> <a class="btn btn-ghost sm" href="<?= base_url('news/' . $p['slug']) ?>" target="_blank" rel="noopener"><?= t('enews.admin.view') ?></a></td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</div></section>
<?= $this->endSection() ?>
