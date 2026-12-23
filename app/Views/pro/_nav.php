<?php
// Barre latérale de l'espace professionnel (injectée par layouts/main.php sur /pro-area)
$cur = trim((string) service('request')->getPath(), '/');
$pid = 0; $nlock = $nmsg = 0;
try {
    $dbn = \Config\Database::connect();
    $pid = (int) ($dbn->query('SELECT id FROM profiles WHERE user_id=?', [uid()])->getRow()->id ?? 0);
    $nlock = (int) $dbn->query('SELECT COUNT(*) c FROM leads WHERE profile_id=? AND locked=1 AND converted_at IS NULL AND created_at>DATE_SUB(NOW(),INTERVAL 30 DAY)', [$pid])->getRow()->c;
    $nmsg = (int) $dbn->query('SELECT COUNT(*) c FROM messages m JOIN conversations c ON c.id=m.conversation_id WHERE (c.pro_user_id=? OR c.owner_id=?) AND m.sender_id<>? AND m.read_at IS NULL', [uid(), uid(), uid()])->getRow()->c;
} catch (\Throwable $e) {}
$ico = [
    'dash' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4.2 4.2-6.5 8-6.5s7 2.3 8 6.5"/>',
    'pin' => '<path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0 1 13 0c0 5-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>',
    'chat' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.4-4.9A8 8 0 1 1 21 12z"/>',
    'idea' => '<path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2V17h5v-1.1c0-.8.4-1.5 1-2A6 6 0 0 0 12 3z"/>',
    'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
];
$groups = [
    t('dash.g_pilot') => [['pro-area', 'dash', t('admin.dashboard'), $nlock]],
    t('pd.g_activity') => [['pro-area/profile', 'user', t('pro.edit'), 0], ['pro-area/subscribe', 'pin', t('pro.subscribe'), 0], ['messages', 'chat', t('nav.messages'), $nmsg], ['pro-area/annonces', 'idea', t('ann.pro.title'), 0]],
    t('pd.g_public') => $pid ? [['pro/' . $pid, 'eye', t('pro.view_public'), 0]] : [],
];
?>
<nav class="subnav adm-side" aria-label="<?= esc(t('nav.pro_area'), 'attr') ?>">
  <a class="adm-brand" href="<?= base_url('pro-area') ?>"><span class="adm-logo">E</span><span><b><?= esc(setting('site_name', 'Ekié-e')) ?></b><small><?= t('nav.pro_area') ?></small></span></a>
  <?php foreach ($groups as $gl => $items): if (! $items) { continue; } ?>
    <p class="adm-group"><?= esc($gl) ?></p>
    <?php foreach ($items as [$path, $ic, $label, $badge]):
        $on = $path === 'pro-area' ? $cur === 'pro-area' : ($cur === $path || str_starts_with($cur, $path . '/')); ?>
      <a href="<?= base_url($path) ?>"<?= $on ? ' class="on" aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><?= $ico[$ic] ?></svg><span><?= esc($label) ?></span><?= $badge ? '<em class="adm-badge">' . $badge . '</em>' : '' ?></a>
    <?php endforeach; ?>
  <?php endforeach; ?>
  <a class="adm-back" href="<?= base_url() ?>">← <?= t('dash.back_site') ?></a>
</nav>
