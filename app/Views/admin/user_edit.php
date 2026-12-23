<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('admin.user_edit') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $self = (int) $u['id'] === (int) uid(); $ctry = (int) ($u['country_id'] ?: ($p['country_id'] ?? 0)); $cty = (int) ($u['city_id'] ?: ($p['city_id'] ?? 0)); $activeSub = null; foreach ($subs as $x) { if ($x['status'] === 'active' && strtotime($x['ends_at']) > time()) { $activeSub = $x; break; } } ?>
<section class="section"><div class="container">
  <h1 class="h1"><?= esc($u['first_name'] . ' ' . $u['last_name']) ?> <span class="chip"><?= esc($u['role']) ?></span> <span class="chip <?= $u['status'] === 'active' ? 'ok' : 'sos' ?>"><?= esc($u['status']) ?></span></h1><?= view('admin/_nav') ?>
  <p><a href="<?= base_url('admin/users') ?>">← <?= t('admin.users') ?></a></p>
  <?php if ($u['role'] === 'pro' && ! $self): ?><p><a class="btn btn-primary sm" href="<?= base_url('messages/with/' . (int) $u['id']) ?>">💬 <?= t('msg.admin_write') ?></a><?php if ($u['phone']): ?> <a class="btn btn-wa sm" href="https://wa.me/<?= esc(preg_replace('/\D+/', '', $u['phone']), 'attr') ?>?text=<?= rawurlencode(t('bc.wa_hello', ['name' => $u['first_name']])) ?>" target="_blank" rel="noopener">🟢 WhatsApp</a><?php endif; ?></p><?php endif; ?>

  <form class="card stack" method="post" action="<?= base_url('admin/users/' . $u['id']) ?>"><?= csrf_field() ?>
    <h2 class="h3"><?= t('admin.user_edit') ?></h2>
    <div class="two"><label class="field"><span><?= t('f.first_name') ?></span><input name="first_name" required maxlength="80" value="<?= esc($u['first_name'], 'attr') ?>"></label>
      <label class="field"><span><?= t('f.last_name') ?></span><input name="last_name" required maxlength="80" value="<?= esc($u['last_name'], 'attr') ?>"></label></div>
    <div class="two"><label class="field"><span><?= t('f.phone') ?></span><input name="phone" inputmode="tel" value="<?= $u['phone'] ? '+' . esc($u['phone'], 'attr') : '' ?>"></label>
      <label class="field"><span>E-mail</span><input type="email" name="email" maxlength="150" value="<?= esc((string) $u['email'], 'attr') ?>"></label></div>
    <div class="two"><label class="field"><span><?= t('f.country') ?></span><select name="country_id" data-country><?php foreach ($countries as $c): ?><option value="<?= $c['id'] ?>" <?= $ctry === (int) $c['id'] ? 'selected' : '' ?>><?= flag($c['iso']) ?> <?= esc($c['name']) ?></option><?php endforeach; ?></select></label>
      <label class="field"><span><?= t('f.city') ?></span><select name="city_id" data-city data-selected="<?= $cty ?>" required></select></label></div>
    <div class="two">
      <label class="field"><span><?= t('admin.role') ?></span><?php if ($self || $p): ?><input value="<?= esc($u['role']) ?>" disabled><?php else: ?><select name="role"><?php foreach (['client', 'agent', 'admin'] as $r): ?><option <?= $u['role'] === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select><?php endif; ?></label>
      <label class="field"><span><?= t('admin.status') ?></span><?php if ($self): ?><input value="<?= esc($u['status']) ?>" disabled><?php else: ?><select name="status"><option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>><?= t('admin.st_active') ?></option><option value="blocked" <?= $u['status'] === 'blocked' ? 'selected' : '' ?>><?= t('admin.st_blocked') ?></option></select><?php endif; ?></label></div>
    <div class="two"><label class="field"><span><?= t('f.lang') ?></span><select name="lang"><?php foreach (['fr' => 'Français', 'en' => 'English', 'pt' => 'Português', 'es' => 'Español'] as $k => $n): ?><option value="<?= $k ?>" <?= $u['lang'] === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></label>
      <label class="field"><span><?= t('admin.new_password') ?></span><input type="text" name="new_password" minlength="8" autocomplete="off" placeholder="<?= esc(t('admin.new_password_ph'), 'attr') ?>"></label></div>
    <?php if ($p): ?>
      <h3 class="h3">🛠️ <?= t('admin.pro_profile') ?></h3>
      <label class="field"><span><?= t('f.job') ?></span><?= view('partials/prof_select', ['cats' => $cats, 'profsByCat' => $profsByCat, 'name' => 'profession_id', 'sel' => (int) $p['profession_id']]) ?><?php if ($profPending): ?><small class="muted">⏳ <?= esc($profPending['name']) ?> — <?= t('prof.pending_t') ?></small><?php endif; ?></label>
      <label class="field"><span><?= t('f.headline') ?></span><input name="headline" maxlength="160" value="<?= esc($p['headline'], 'attr') ?>"></label>
      <label class="field"><span><?= t('f.bio') ?></span><textarea name="bio" rows="4" maxlength="2000"><?= esc((string) $p['bio']) ?></textarea></label>
      <div class="two"><label class="field"><span><?= t('f.years') ?></span><input type="number" name="years_exp" min="0" max="60" value="<?= (int) $p['years_exp'] ?>"></label>
        <div><label class="check"><input type="checkbox" name="visible" value="1" <?= $p['visible'] ? 'checked' : '' ?>><span><?= t('pro.visible') ?></span></label>
        <label class="check"><input type="checkbox" name="verified" value="1" <?= $p['verified'] ? 'checked' : '' ?>><span><?= t('pro.verified') ?></span></label></div></div>
    <?php endif; ?>
    <button class="btn btn-primary" type="submit"><?= t('f.save') ?></button>
  </form>

  <?php if ($u['role'] === 'pro'): ?>
  <div class="card stack"><h2 class="h3">💳 <?= t('admin.plan_title') ?></h2>
    <?php if ($activeSub): ?><p><b><?= esc($activeSub['plan']) ?></b> · <?= t('pro.sub_cities', ['n' => (int) $activeSub['ncities'], 'max' => (int) $activeSub['cities_limit']]) ?> · <?= t('pro.sub_until', ['d' => date('d/m/Y', strtotime($activeSub['ends_at']))]) ?> <span class="chip"><?= esc($activeSub['source']) ?></span></p>
    <?php else: ?><p class="muted"><?= t('admin.plan_none') ?></p><?php endif; ?>
    <form class="stack" method="post" action="<?= base_url('admin/users/' . $u['id'] . '/plan') ?>"><?= csrf_field() ?>
      <div class="two"><label class="field"><span><?= t('admin.plan_new') ?></span><select name="plan_id"><option value="0">— <?= t('admin.plan_cancel') ?> —</option><?php foreach ($plans as $pl): ?><option value="<?= $pl['id'] ?>" <?= $activeSub && (int) $activeSub['plan_id'] === (int) $pl['id'] ? 'selected' : '' ?>><?= esc($pl['name']) ?> · <?= (int) $pl['cities_limit'] ?> <?= t('admin.cities') ?> · <?= money($pl['price']) ?></option><?php endforeach; ?></select></label>
        <label class="field"><span><?= t('admin.plan_days') ?></span><input type="number" name="days" min="1" max="3660" placeholder="<?= esc($activeSub ? t('admin.plan_keep_end') : '30', 'attr') ?>"></label></div>
      <label class="check"><input type="checkbox" name="country_wide" value="1"><span><?= t('admin.plan_fill') ?></span></label>
      <button class="btn btn-accent" type="submit"><?= t('admin.plan_apply') ?></button></form>
    <?php if ($pay): ?><details><summary><?= t('pro.payments') ?></summary><div class="table-wrap"><table class="table"><tbody><?php foreach ($pay as $x): ?><tr><td><?= date('d/m/Y H:i', strtotime($x['created_at'])) ?></td><td><?= esc($x['plan']) ?></td><td><?= money($x['amount_xaf']) ?></td><td><?= esc($x['gateway']) ?></td><td><span class="chip <?= $x['status'] === 'successful' ? 'ok' : ($x['status'] === 'failed' ? 'sos' : '') ?>"><?= esc($x['status']) ?></span></td></tr><?php endforeach; ?></tbody></table></div></details><?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if (empty($u['verified_at'])): ?>
  <div class="card stack"><h2 class="h3">🔐 <?= t('admin.unverified_t') ?></h2><p class="muted"><?= t('admin.unverified_p') ?></p>
    <form method="post" action="<?= base_url('admin/users/' . $u['id'] . '/verify-account') ?>"><?= csrf_field() ?><button class="btn btn-accent" type="submit">✅ <?= t('admin.verify_account') ?></button></form></div>
  <?php endif; ?>
  <?php if (! $self): ?>
  <div class="card stack"><h2 class="h3">⚠️ <?= t('admin.danger') ?></h2>
    <form method="post" action="<?= base_url('admin/users/' . $u['id'] . '/toggle') ?>"><?= csrf_field() ?><button class="btn btn-ghost" type="submit"><?= $u['status'] === 'active' ? '⏸ ' . t('admin.block') : '▶ ' . t('admin.unblock') ?></button></form>
    <form method="post" action="<?= base_url('admin/users/' . $u['id'] . '/delete') ?>" onsubmit="return confirm('<?= esc(t('admin.delete_confirm'), 'js') ?>')"><?= csrf_field() ?><button class="btn btn-danger" type="submit">🗑 <?= t('admin.prof_delete') ?></button></form>
    <small class="muted"><?= t('admin.delete_help') ?></small></div>
  <?php endif; ?>
</div></section>
<?= $this->endSection() ?>
