<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('admin.reports') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1">🚩 <?= t('admin.reports') ?></h1><?= view('admin/_nav') ?>
  <p class="muted"><?= t('admin.reports_help') ?></p>
  <p class="actions">
    <a class="btn <?= $filter === '' ? 'btn-primary' : 'btn-ghost' ?> sm" href="<?= base_url('admin/reports') ?>"><?= t('admin.reports_all') ?></a>
    <?php foreach (['new', 'progress', 'resolved'] as $st): ?><a class="btn <?= $filter === $st ? 'btn-primary' : 'btn-ghost' ?> sm" href="<?= base_url('admin/reports?status=' . $st) ?>"><?= t('admin.report_st_' . $st) ?></a><?php endforeach; ?>
  </p>
  <div class="table-wrap"><table class="table"><thead><tr><th><?= t('admin.date') ?></th><th><?= t('report.kind') ?></th><th><?= t('admin.report_from') ?></th><th><?= t('admin.report_target') ?></th><th><?= t('report.message') ?></th><th><?= t('admin.report_handle') ?></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
      <td><span class="chip <?= $r['kind'] === 'fake_pro' ? 'sos' : '' ?>"><?= t('report.kind_' . $r['kind']) ?></span></td>
      <td><b><?= esc($r['reporter_name']) ?></b><?= $r['reporter_id'] ? ' <a href="' . base_url('admin/users/' . (int) $r['reporter_id']) . '">#' . (int) $r['reporter_id'] . '</a>' : '' ?><br><small class="muted"><?= esc($r['reporter_contact']) ?></small></td>
      <td><?php if ($r['tuid']): ?><a href="<?= base_url('admin/users/' . (int) $r['tuid']) ?>"><?= esc($r['tname']) ?></a><?= $r['tstatus'] === 'blocked' ? ' <span class="chip">⛔</span>' : '' ?><?php if ($r['target_profile_id']): ?><br><small><a href="<?= base_url('pro/' . (int) $r['target_profile_id']) ?>" target="_blank" rel="noopener"><?= t('report.see_profile') ?></a></small><?php endif; ?>
        <?php else: ?><?= $r['target_label'] !== '' ? esc($r['target_label']) : '—' ?><?php endif; ?></td>
      <td style="min-width:240px;white-space:pre-wrap"><?= esc($r['message']) ?></td>
      <td><form method="post" action="<?= base_url('admin/reports/' . (int) $r['id']) ?>" class="stack"><?= csrf_field() ?>
        <select name="status" aria-label="<?= esc(t('admin.report_handle'), 'attr') ?>"><?php foreach (['new', 'progress', 'resolved'] as $st): ?><option value="<?= $st ?>" <?= $r['status'] === $st ? 'selected' : '' ?>><?= t('admin.report_st_' . $st) ?></option><?php endforeach; ?></select>
        <input name="admin_note" maxlength="500" value="<?= esc((string) $r['admin_note'], 'attr') ?>" placeholder="<?= esc(t('admin.report_note'), 'attr') ?>">
        <button class="btn btn-primary sm" type="submit"><?= t('f.save') ?></button></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="6" class="muted"><?= t('admin.reports_none') ?></td></tr><?php endif; ?>
  </tbody></table></div>
</div></section>
<?= $this->endSection() ?>
