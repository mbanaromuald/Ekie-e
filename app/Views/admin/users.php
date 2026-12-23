<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('admin.users') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1"><?= t('admin.users') ?></h1><?= view('admin/_nav') ?>
  <form class="finder light" method="get"><label class="field wide"><span><?= t('f.keyword') ?></span><input name="q" value="<?= esc($q, 'attr') ?>"></label>
    <label class="field"><span>Role</span><select name="role"><option value="">—</option><?php foreach (['client', 'pro', 'agent', 'admin'] as $r): ?><option <?= $role === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select></label><button class="btn btn-primary" type="submit"><?= t('f.find') ?></button></form>
  <p class="muted"><?= $total ?></p>
  <div class="table-wrap"><table class="table"><thead><tr><th>#</th><th><?= t('f.last_name') ?></th><th>Contact</th><th>Role</th><th><?= t('admin.status') ?></th><th><?= t('nav.plans') ?></th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $u): ?><tr><td><?= $u['id'] ?></td><td><?= esc($u['first_name'] . ' ' . $u['last_name']) ?></td><td><?= esc($u['email'] ?: '') ?> <?= $u['phone'] ? '+' . esc($u['phone']) : '' ?></td><td><?= esc($u['role']) ?></td><td><span class="chip <?= $u['status'] === 'active' ? 'ok' : 'sos' ?>"><?= esc($u['status']) ?></span><?php if ($u['role'] === 'pro'): ?><br><small class="muted"><?= $u['pid'] ? ($u['visible'] ? '👁 ' . t('admin.visible') : '🙈 ' . t('admin.hidden')) : '⚠️ ' . t('admin.no_profile') ?></small><?php endif; ?></td><td><?= $u['role'] === 'pro' ? esc($u['plan'] ?: '—') : '' ?></td>
    <td class="actions">
      <a class="btn btn-primary sm" href="<?= base_url('admin/users/' . $u['id']) ?>">✏️ <?= t('admin.prof_edit') ?></a>
      <?php if ($u['role'] === 'pro'): ?><a class="btn btn-ghost sm" href="<?= base_url('messages/with/' . (int) $u['id']) ?>" title="<?= esc(t('msg.admin_write'), 'attr') ?>">💬</a><?php if ($u['phone']): ?><a class="btn btn-wa sm" href="https://wa.me/<?= esc(preg_replace('/\D+/', '', $u['phone']), 'attr') ?>?text=<?= rawurlencode(t('bc.wa_hello', ['name' => $u['first_name']])) ?>" target="_blank" rel="noopener" title="WhatsApp">🟢</a><?php endif; ?><?php endif; ?>
      <form method="post" action="<?= base_url('admin/users/' . $u['id'] . '/toggle') ?>"><?= csrf_field() ?><button class="btn btn-ghost sm"><?= $u['status'] === 'active' ? t('admin.block') : t('admin.unblock') ?></button></form>
      <?php if ((int) $u['id'] !== (int) uid()): ?><form method="post" action="<?= base_url('admin/users/' . $u['id'] . '/delete') ?>" onsubmit="return confirm('<?= esc(t('admin.delete_confirm'), 'js') ?>')"><?= csrf_field() ?><button class="btn btn-danger sm" type="submit">🗑</button></form><?php endif; ?>
      <?php if ($u['pid']): ?><form method="post" action="<?= base_url('admin/users/' . $u['id'] . '/verify') ?>"><?= csrf_field() ?><button class="btn btn-ghost sm"><?= $u['verified'] ? t('admin.unverify') : t('admin.verify') ?></button></form>
      <form method="post" action="<?= base_url('admin/grant') ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><select name="plan_id"><?php foreach ($plans as $pl): ?><option value="<?= $pl['id'] ?>"><?= esc($pl['name']) ?></option><?php endforeach; ?></select><input type="number" name="days" value="30" min="1" max="366" style="width:70px"><button class="btn btn-accent sm"><?= t('admin.grant') ?></button></form><?php endif; ?>
    </td></tr><?php endforeach; ?></tbody></table></div>
  <?php $pages = (int) ceil($total / 30); if ($pages > 1): ?><nav class="pager"><?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="<?= base_url('admin/users?' . http_build_query(array_filter(['q' => $q, 'role' => $role, 'page' => $i]))) ?>"><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
</div></section>
<?= $this->endSection() ?>
