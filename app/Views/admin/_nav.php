<?php
// Barre latérale du back-office (groupes, icônes, page active, compteurs)
$cur = trim((string) service('request')->getPath(), '/');
try {
    $dbn = \Config\Database::connect();
    $nrep = (int) $dbn->query("SELECT COUNT(*) c FROM reports WHERE status='new'")->getRow()->c;
    $nprof = (int) $dbn->query("SELECT COUNT(*) c FROM professions WHERE status='pending'")->getRow()->c;
    $npay = (int) $dbn->query("SELECT COUNT(*) c FROM payments WHERE status='pending'")->getRow()->c;
    $nann = (int) $dbn->query("SELECT COUNT(*) c FROM announcements WHERE status='pending'")->getRow()->c;
} catch (\Throwable $e) { $nrep = $nprof = $npay = $nann = 0; }
$ico = [
    'dash' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
    'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.8c1.9.7 3.1 2.4 3.5 5.2"/>',
    'plans' => '<path d="M4 7h16v12H4z"/><path d="M8 7V5h8v2M4 12h16"/>',
    'pay' => '<rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19M6.5 15h4"/>',
    'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/>',
    'mega' => '<path d="M3 10v4h3l7 5V5L6 10z"/><path d="M17 9a4 4 0 0 1 0 6"/>',
    'news' => '<path d="M4 5h13v14H6a2 2 0 0 1-2-2z"/><path d="M17 9h3v8a2 2 0 0 1-2 2M8 9h5M8 13h5"/>',
    'tool' => '<path d="M14.5 6.5a4 4 0 0 0 5 5L12 19a2.1 2.1 0 0 1-3-3z"/><path d="M14.5 6.5 17 4l3 3-2.5 2.5"/>',
    'flag' => '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
    'pin' => '<path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0 1 13 0c0 5-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>',
    'folder' => '<path d="M3 6.5A1.5 1.5 0 0 1 4.5 5H9l2 2.5h8.5A1.5 1.5 0 0 1 21 9v9.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18.5z"/>',
    'city' => '<path d="M3 21h18M5 21V9l5-3v15M10 21V4l9 4v13"/><path d="M13 10h3M13 14h3M7 12h1M7 16h1"/>',
    'sms' => '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9.5h8M8 12.5h5"/>',
    'chat' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.4-4.9A8 8 0 1 1 21 12z"/>',
    'send' => '<path d="M21 3 10 14"/><path d="m21 3-7 18-4-7-7-4z"/>',
    'bot' => '<rect x="4" y="8" width="16" height="12" rx="3"/><path d="M12 4v4M9 13h.01M15 13h.01M9.5 16.5h5"/><circle cx="12" cy="3.5" r="1"/>',
    'cog' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
];
$groups = [
    t('dash.g_pilot') => [['admin', 'dash', t('admin.dashboard'), 0]],
    t('dash.g_people') => [['admin/users', 'users', t('admin.users'), 0], ['admin/leads', 'pin', t('admin.leads'), 0], ['admin/reports', 'flag', t('admin.reports'), $nrep], ['messages', 'chat', t('nav.messages'), 0], ['admin/broadcast', 'send', t('bc.nav'), 0]],
    t('dash.g_money') => [['admin/plans', 'plans', t('nav.plans'), 0], ['admin/payments', 'pay', t('admin.payments'), $npay]],
    t('dash.g_content') => [['admin/annonces', 'mega', 'Annonces', $nann], ['admin/news', 'news', 'Ékie-news', 0], ['admin/newsletter', 'mail', t('admin.newsletter'), 0]],
    t('dash.g_ref') => [['admin/professions', 'tool', t('admin.professions'), $nprof], ['admin/categories', 'folder', t('admin.categories'), 0], ['admin/cities', 'city', t('admin.cities_nav'), 0]],
    t('dash.g_system') => [['admin/assistant', 'bot', t('ai.title'), 0], ['admin/sms', 'sms', 'SMS', 0], ['admin/settings', 'cog', t('admin.settings'), 0]],
];
?>
<nav class="subnav adm-side" aria-label="<?= esc(t('nav.admin'), 'attr') ?>">
  <a class="adm-brand" href="<?= base_url('admin') ?>"><span class="adm-logo">E</span><span><b><?= esc(setting('site_name', 'Ekié-e')) ?></b><small><?= t('dash.backoffice') ?></small></span></a>
  <?php foreach ($groups as $gl => $items): ?>
    <p class="adm-group"><?= esc($gl) ?></p>
    <?php foreach ($items as [$path, $ic, $label, $badge]):
        $on = $path === 'admin' ? $cur === 'admin' : ($cur === $path || str_starts_with($cur, $path . '/')); ?>
      <a href="<?= base_url($path) ?>"<?= $on ? ' class="on" aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><?= $ico[$ic] ?></svg><span><?= esc($label) ?></span><?= $badge ? '<em class="adm-badge">' . $badge . '</em>' : '' ?></a>
    <?php endforeach; ?>
  <?php endforeach; ?>
  <a class="adm-back" href="<?= base_url() ?>">← <?= t('dash.back_site') ?></a>
</nav>
