<?php
// Messages de l'administrateur aux professionnels : à une personne, à une sélection ou à tous (messagerie Ekié-e, en option WhatsApp).
$wa = static fn (string $phone, string $text = ''): string => 'https://wa.me/' . preg_replace('/\D+/', '', $phone) . ($text !== '' ? '?text=' . rawurlencode($text) : '');
$hidden = array_filter($f);
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('bc.title') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container">
  <h1 class="h1"><?= t('bc.title') ?></h1><?= view('admin/_nav') ?>
  <p class="muted"><?= t('bc.help') ?></p>

  <?php if (! empty($manual['list'])): ?>
  <div class="card stack">
    <h2 class="h3">🟢 <?= t('bc.manual_t', ['n' => count($manual['list'])]) ?></h2>
    <p class="muted small"><?= t('bc.manual_p') ?></p>
    <ul class="bc-wa-list">
      <?php foreach ($manual['list'] as $m): ?><li><a class="btn btn-wa sm" href="<?= esc($wa($m['phone'], 'Ekié-e : ' . $manual['body']), 'attr') ?>" target="_blank" rel="noopener">🟢 <?= esc($m['name']) ?> · +<?= esc($m['phone']) ?></a></li><?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <form class="finder light" method="get">
    <label class="field wide"><span><?= t('f.keyword') ?></span><input name="q" value="<?= esc($f['q'], 'attr') ?>"></label>
    <label class="field"><span><?= t('f.country') ?></span><select name="country"><option value="">—</option><?php foreach ($countries as $co): ?><option value="<?= $co['id'] ?>" <?= $f['country'] === (int) $co['id'] ? 'selected' : '' ?>><?= esc($co['name']) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span><?= t('nav.plans') ?></span><select name="sub"><option value="">—</option><option value="active" <?= $f['sub'] === 'active' ? 'selected' : '' ?>><?= t('bc.sub_active') ?></option><option value="none" <?= $f['sub'] === 'none' ? 'selected' : '' ?>><?= t('bc.sub_none') ?></option></select></label>
    <button class="btn btn-primary" type="submit"><?= t('f.find') ?></button>
  </form>

  <form method="post" action="<?= base_url('admin/broadcast') ?>" id="bcForm"><?= csrf_field() ?>
    <?php foreach ($hidden as $k => $v): ?><input type="hidden" name="<?= esc($k, 'attr') ?>" value="<?= esc((string) $v, 'attr') ?>"><?php endforeach; ?>
    <div class="card stack">
      <h2 class="h3">📣 <?= t('bc.compose') ?></h2>
      <label class="field"><span><?= t('bc.body') ?></span><textarea name="body" rows="5" maxlength="2000" required><?= esc(old('body', null, false) ?? '') ?></textarea></label>
      <fieldset class="bc-scope"><legend><?= t('bc.to') ?></legend>
        <label><input type="radio" name="scope" value="all" checked> <?= t('bc.scope_all', ['n' => count($rows)]) ?></label>
        <label><input type="radio" name="scope" value="selected"> <?= t('bc.scope_sel') ?> (<b id="bcCount">0</b>)</label>
      </fieldset>
      <label><input type="checkbox" name="whatsapp" value="1"> 🟢 <?= t('bc.also_wa') ?></label>
      <small class="muted"><?= $waApi ? t('bc.wa_api') : t('bc.wa_manual') ?></small>
      <p><button class="btn btn-primary" type="submit">📨 <?= t('bc.send') ?></button></p>
    </div>

    <p class="muted"><?= count($rows) ?></p>
    <div class="table-wrap"><table class="table"><thead><tr><th><input type="checkbox" id="bcAll" aria-label="<?= esc(t('bc.select_all'), 'attr') ?>"></th><th><?= t('f.last_name') ?></th><th><?= t('f.phone') ?></th><th><?= t('nav.plans') ?></th><th><?= t('bc.personal') ?></th></tr></thead><tbody>
    <?php foreach ($rows as $p): ?><tr>
      <td><input type="checkbox" name="ids[]" value="<?= (int) $p['id'] ?>" class="bc-id" aria-label="<?= esc($p['first_name'] . ' ' . $p['last_name'], 'attr') ?>"></td>
      <td><a href="<?= base_url('admin/users/' . (int) $p['id']) ?>"><?= esc($p['first_name'] . ' ' . $p['last_name']) ?></a></td>
      <td><?= $p['phone'] ? '+' . esc($p['phone']) : '—' ?></td>
      <td><span class="chip <?= $p['subscribed'] ? 'ok' : '' ?>"><?= $p['subscribed'] ? t('bc.sub_active') : t('bc.sub_none') ?></span></td>
      <td class="actions">
        <a class="btn btn-primary sm" href="<?= base_url('messages/with/' . (int) $p['id']) ?>">💬 <?= t('bc.write') ?></a>
        <?php if ($p['phone']): ?><a class="btn btn-wa sm" href="<?= esc($wa($p['phone'], t('bc.wa_hello', ['name' => $p['first_name']])), 'attr') ?>" target="_blank" rel="noopener">🟢 WhatsApp</a><?php endif; ?>
      </td></tr><?php endforeach; ?>
    </tbody></table></div>
  </form>
</div></section>
<script>
(function () {
  var f = document.getElementById('bcForm'), all = document.getElementById('bcAll'), n = document.getElementById('bcCount');
  var boxes = function () { return f.querySelectorAll('.bc-id'); };
  var count = function () { var c = f.querySelectorAll('.bc-id:checked').length; n.textContent = c; if (c) { f.querySelector('[name=scope][value=selected]').checked = true; } };
  all.addEventListener('change', function () { boxes().forEach(function (b) { b.checked = all.checked; }); count(); });
  f.addEventListener('change', function (e) { if (e.target.classList.contains('bc-id')) { count(); } });
  f.addEventListener('submit', function (e) {
    var sel = f.querySelector('[name=scope]:checked').value === 'selected';
    var k = sel ? f.querySelectorAll('.bc-id:checked').length : <?= count($rows) ?>;
    if (!k) { e.preventDefault(); alert(<?= json_encode(t('bc.err_none'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>); return; }
    if (!confirm(<?= json_encode(t('bc.confirm'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>.replace('{n}', k))) { e.preventDefault(); }
  });
})();
</script>
<?= $this->endSection() ?>
