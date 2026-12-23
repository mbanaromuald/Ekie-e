<?php
$role = urole();
$langs = ['fr' => 'Français', 'en' => 'English', 'pt' => 'Português', 'es' => 'Español', 'ar' => 'العربية', 'mg' => 'Malagasy'];
$rtl = cur_lang() === 'ar';
$flash = ['success' => session()->getFlashdata('success'), 'error' => session()->getFlashdata('error'), 'info' => session()->getFlashdata('info')];
if ($flash['error'] === 'forbidden') { $flash['error'] = t('auth.forbidden'); }
$sec = function (string $n): string { ob_start(); $r = $this->renderSection($n); $o = (string) ob_get_clean(); return trim($o . (is_string($r) ? $r : '')); };
$title = $sec('title');
$bodyClass = $sec('bodyclass');
$path = trim((string) service('request')->getPath(), '/');
$isPro = $path === 'pro-area' || str_starts_with($path, 'pro-area/'); // espace pro : même habillage que le back-office
$isAdmin = str_starts_with($path, 'admin') || $isPro; // back-office : habillage dédié
if ($isAdmin) { $bodyClass = trim($bodyClass . ' admin-ui' . ($isPro ? ' pro-ui' : '')); }
$needConsent = ! str_starts_with((string) service('request')->getCookie('ek_consent'), 'v1') && ! str_ends_with(rtrim(current_url(), '/'), '/terms');
$links = [['search', 'nav.search'], ['plans', 'nav.plans'], ['contract', 'nav.contract'], ['terms', 'nav.terms'], ['news', 'nav.news'], ['annonces', 'nav.annonces']];
?>
<!doctype html>
<html lang="<?= cur_lang() ?>" dir="<?= $rtl ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= esc($title !== '' ? $title . ' · Ekié-e' : 'Ekié-e · ' . t('meta.tagline')) ?></title>
<meta name="description" content="<?= esc(t('meta.description'), 'attr') ?>">
<meta name="theme-color" content="#0B54BA">
<meta name="csrf-name" content="<?= csrf_token() ?>"><meta name="csrf-hash" content="<?= csrf_hash() ?>">
<script>document.documentElement.className+=" js"</script>
<script>(function(){var t='light';try{t=localStorage.getItem('ek-theme')||'light'}catch(e){}document.documentElement.setAttribute('data-theme',t==='dark'?'dark':'light')})()</script>
<link rel="manifest" href="<?= base_url('manifest.webmanifest') ?>">
<link rel="icon" href="<?= base_url('favicon.ico') ?>"><link rel="apple-touch-icon" href="<?= base_url('assets/img/apple-touch-icon.png') ?>">
<meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="Ekié-e">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&family=Marcellus&display=swap">
<?php if ($rtl): ?><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@500;700&family=Noto+Sans+Arabic:wght@400;500;600;700&display=swap"><?php endif; ?>
<link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
<?php if ($rtl): ?><link rel="stylesheet" href="<?= asset('assets/css/rtl.css') ?>"><?php endif; ?>
<?php if ($isAdmin): ?><link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>"><?php endif; ?>
<link rel="stylesheet" href="<?= asset('assets/css/dark.css') ?>">
<noscript><style>.consent{display:none!important}body.modal-open{overflow:auto}.js [data-reveal]{opacity:1}</style></noscript>
</head>
<body class="<?= esc(trim($bodyClass . ($needConsent ? ' modal-open' : '')), 'attr') ?>" data-base="<?= esc(base_url(), 'attr') ?>" data-auth="<?= uid() ? 1 : 0 ?>">
<a class="skip" href="#main"><?= t('a11y.skip') ?></a>
<div class="scrollbar" aria-hidden="true"><i id="scrollLine"></i><b id="scrollNode"></b></div>
<header class="nav" id="nav">
  <div class="container nav-in">
    <button class="burger" id="burger" type="button" aria-label="<?= esc(t('nav.menu'), 'attr') ?>" aria-expanded="false" aria-controls="mmenu"><i></i><i></i><i></i></button>
    <a class="brand" href="<?= base_url() ?>" aria-label="Ekié-e"><img src="<?= asset('assets/img/logo-t.png') ?>" alt="Ekié-e" width="110" height="83"></a>
    <nav class="nav-links" aria-label="Menu">
      <?php foreach ($links as [$path, $key]): ?><a href="<?= base_url($path) ?>"><?= t($key) ?></a><?php endforeach; ?>
    </nav>
    <div class="nav-right">
      <button class="theme-btn" type="button" data-theme-toggle aria-pressed="false" data-dark="<?= esc(t('theme.dark'), 'attr') ?>" data-light="<?= esc(t('theme.light'), 'attr') ?>" aria-label="<?= esc(t('theme.dark'), 'attr') ?>" title="<?= esc(t('theme.dark'), 'attr') ?>"><span class="t-moon" aria-hidden="true">🌙</span><span class="t-sun" aria-hidden="true">☀️</span></button>
      <div class="lang" data-menu>
        <button class="lang-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-label="Language">🌍 <?= esc($langs[cur_lang()]) ?></button>
        <ul class="menu" role="menu"><?php foreach ($langs as $c => $n): ?><li><a role="menuitem" href="<?= base_url('lang/' . $c) ?>" <?= $c === cur_lang() ? 'aria-current="true"' : '' ?> lang="<?= $c ?>"><?= strtoupper($c) ?> · <?= $n ?></a></li><?php endforeach; ?></ul>
      </div>
      <button class="btn-install" type="button" data-install><i class="pulse"></i>📲 <span class="long"><?= t('nav.install') ?></span><span class="short"><?= t('nav.install_s') ?></span></button>
      <?php if (uid()): ?>
        <div class="lang" data-menu>
          <button class="user-btn" type="button" aria-haspopup="true" aria-expanded="false"><span class="u-ini"><?= esc(mb_strtoupper(mb_substr((string) session('name'), 0, 1))) ?></span><span class="u-name"><?= esc(session('name')) ?></span><b class="badge" data-badge="total" hidden></b></button>
          <ul class="menu right" role="menu">
            <?php if ($role === 'pro'): ?><li><a href="<?= base_url('pro-area') ?>">🛠️ <?= t('nav.pro_area') ?></a></li><?php endif; ?>
            <?php if ($role === 'agent' || $role === 'admin'): ?><li><a href="<?= base_url('agent') ?>">🧭 <?= t('nav.agent') ?></a></li><?php endif; ?>
            <?php if ($role === 'admin'): ?><li><a href="<?= base_url('admin') ?>">⚙️ <?= t('nav.admin') ?></a></li><?php endif; ?>
            <li><a href="<?= base_url('messages') ?>">💬 <?= t('nav.messages') ?> <b class="badge on" data-badge="messages" hidden></b></a></li>
            <li><a href="<?= base_url('notifications') ?>">🔔 <?= t('nav.notifications') ?> <b class="badge on" data-badge="notifications" hidden></b></a></li>
            <li><button type="button" class="menu-btn" data-sound-toggle aria-pressed="true" data-on="<?= esc(t('snd.on'), 'attr') ?>" data-off="<?= esc(t('snd.off'), 'attr') ?>" title="<?= esc(t('snd.label'), 'attr') ?>"><span data-sound-ico>🔔</span> <span data-sound-label><?= t('snd.on') ?></span></button></li>
            <li><a href="<?= base_url('messages/team') ?>">🤝 <?= t('nav.team') ?></a></li>
            <li><a href="<?= base_url('logout') ?>">↪ <?= t('nav.logout') ?></a></li>
          </ul>
        </div>
      <?php else: ?>
        <a class="nav-login" href="<?= base_url('login') ?>"><?= t('nav.login') ?></a>
        <a class="btn btn-accent sm hide-s ripple" href="<?= base_url('register?as=pro') ?>"><?= t('nav.join') ?></a>
      <?php endif; ?>
    </div>
  </div>
</header>
<div class="mmenu" id="mmenu" hidden>
  <nav aria-label="Menu">
    <?php foreach ($links as $i => [$path, $key]): ?><a style="--i:<?= $i ?>" href="<?= base_url($path) ?>"><?= t($key) ?></a><?php endforeach; ?>
    <button type="button" style="--i:4" class="mm-theme" data-theme-toggle data-dark="<?= esc(t('theme.dark'), 'attr') ?>" data-light="<?= esc(t('theme.light'), 'attr') ?>"><span class="t-moon">🌙 <?= t('theme.dark') ?></span><span class="t-sun">☀️ <?= t('theme.light') ?></span></button>
    <button type="button" style="--i:4" data-install>📲 <?= t('nav.install') ?></button>
    <a style="--i:5" href="#newsletter" data-close-mmenu>📰 <?= t('footer.newsletter') ?></a>
    <?php if (! uid()): ?><a style="--i:6" href="<?= base_url('login') ?>"><?= t('nav.login') ?></a><a class="btn btn-accent" style="--i:7" href="<?= base_url('register?as=pro') ?>"><?= t('nav.join') ?></a><?php endif; ?>
    <div class="mm-langs" style="--i:8"><?php foreach ($langs as $c => $n): ?><a href="<?= base_url('lang/' . $c) ?>" <?= $c === cur_lang() ? 'class="on"' : '' ?>><?= strtoupper($c) ?></a><?php endforeach; ?></div>
  </nav>
</div>
<div class="toasts" role="status" aria-live="polite">
<?php foreach ($flash as $type => $m): if ($m): ?><div class="toast <?= $type ?><?= mb_strlen($m) > 80 ? ' sticky' : '' ?>"><span><?= esc($m) ?></span><button type="button" aria-label="OK" data-close>×</button></div><?php endif; endforeach; ?>
</div>
<main id="main"><?= $isPro ? view('pro/_nav') : '' ?><?= $this->renderSection('content') ?></main>
<footer class="footer" id="footer">
  <div class="container foot-in">
    <div><img src="<?= asset('assets/img/logo-t.png') ?>" alt="Ekié-e" width="110" height="83" loading="lazy"><p><?= t('footer.pitch') ?></p></div>
    <div><h4><?= t('footer.explore') ?></h4><a href="<?= base_url('search') ?>"><?= t('nav.search') ?></a><a href="<?= base_url('plans') ?>"><?= t('nav.plans') ?></a><a href="<?= base_url('news') ?>">📰 <?= t('nav.news') ?></a><a href="<?= base_url('annonces') ?>">📢 <?= t('nav.annonces') ?></a><a href="<?= base_url('register?as=pro') ?>"><?= t('nav.join') ?></a><a href="<?= base_url('contract') ?>"><?= t('nav.contract') ?></a></div>
    <div><h4><?= t('footer.help') ?></h4><?php if (($waSupport = preg_replace('/\D/', '', (string) setting('support_whatsapp', ''))) !== ''): ?><a href="https://wa.me/<?= esc($waSupport, 'attr') ?>?text=<?= rawurlencode(t('wa.support_text')) ?>" target="_blank" rel="noopener">🟢 <?= t('wa.support_link') ?></a><?php endif; ?><a href="<?= base_url('terms') ?>"><?= t('nav.terms') ?></a><button type="button" class="linklike" data-open-consent><?= t('footer.cookies') ?></button><button type="button" class="linklike" data-install>📲 <?= t('nav.install') ?></button><a href="<?= base_url('messages/team') ?>"><?= t('nav.team') ?></a><a href="<?= base_url('report') ?>">🚩 <?= t('footer.report') ?></a></div>
    <div id="newsletter"><h4><?= t('footer.newsletter') ?></h4><p><?= t('news.footer_p') ?></p><?= view('partials/newsletter', ['variant' => 'footer']) ?></div>
  </div>
  <div class="container foot-bot">
    <span>© <?= date('Y') ?> Ekié-e · <?= t('footer.rights') ?></span>
    <span><?= t('footer.dev') ?> <b>Romuald Arthur MBANA</b> · <a href="https://www.linkedin.com/in/romuald-arthur-mbana-medjo-6029a6159/" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn — Romuald Arthur MBANA"><svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><path fill="currentColor" d="M20.4 20.5h-3.6v-5.6c0-1.3 0-3-1.8-3s-2.1 1.4-2.1 2.9v5.7H9.3V9h3.4v1.6h.1c.5-.9 1.6-1.8 3.4-1.8 3.6 0 4.3 2.4 4.3 5.5v6.2zM5.3 7.4a2.1 2.1 0 1 1 0-4.2 2.1 2.1 0 0 1 0 4.2zM7.1 20.5H3.6V9h3.5v11.5zM22.2 0H1.8C.8 0 0 .8 0 1.7v20.6c0 .9.8 1.7 1.8 1.7h20.4c1 0 1.8-.8 1.8-1.7V1.7C24 .8 23.2 0 22.2 0z"/></svg> LinkedIn</a></span>
    <span class="geo"><?= t('footer.geo') ?></span>
  </div>
</footer>
<nav class="tabbar" aria-label="Menu">
  <a href="<?= base_url() ?>"><span>🏠</span><?= t('tab.home') ?></a>
  <a href="<?= base_url('search') ?>"><span>🔎</span><?= t('tab.search') ?></a>
  <a href="<?= base_url('annonces') ?>"><span>📢</span><?= t('tab.annonces') ?></a>
  <a href="<?= base_url('messages') ?>"><span>💬</span><?= t('tab.messages') ?><b class="badge" data-badge="messages" hidden></b></a>
  <a href="<?= base_url(uid() ? ($role === 'pro' ? 'pro-area' : 'notifications') : 'login') ?>"><span>👤</span><?= t('tab.me') ?></a>
</nav>
<?= view('partials/consent', ['needConsent' => $needConsent]) ?>
<?= view('partials/chatbot') ?>
<?= view('partials/cursor_picker') ?>
<?= view('partials/install_help') ?>
<div class="install-bar" id="installBar" hidden><span><?= t('pwa.prompt') ?></span><button class="btn btn-accent sm" type="button" data-install><?= t('pwa.install') ?></button><button type="button" class="x" data-dismiss-install aria-label="×">×</button></div>
<script>window.EK=<?= json_encode(['base' => base_url(), 'lang' => cur_lang(), 'fx' => \App\Libraries\Fx::forJs(), 'consented' => ! $needConsent, 'vapid' => uid() ? \App\Libraries\WebPush::publicKey() : '', 'i' => ['push_t' => t('push.ask'), 'push_on' => t('push.on'), 'push_later' => t('push.later'), 'push_ok' => t('push.ok'), 'push_denied' => t('push.denied'), 'loading' => t('js.loading'), 'pickCity' => t('js.pick_city'), 'limit' => t('js.limit'), 'sent' => t('js.sent'), 'error' => t('js.error'), 'paid' => t('js.paid'), 'failed' => t('js.failed'), 'waiting' => t('js.waiting'), 'selected' => t('js.selected'), 'view' => t('js.view'), 'terms_needed' => t('consent.must'), 'files_max' => t('val.works_count'), 'video_big' => t('val.video_size'), 'file_type' => t('val.upload_type'), 'img_big' => t('val.img_size'), 'remove' => t('js.remove'), 'copied' => t('js.copied'), 'nodata' => t('js.nodata'), 'sim_cities' => t('sim.cities_n'), 'free' => t('plans.free'), 'filter' => t('f.filter_cities'), 'phone_dial' => t('val.phone_dial', ['dial' => '{dial}']), 'bot_err' => t('bot.err'), 'fx_approx' => t('fx.approx'), 'sending' => t('news.admin.sending'), 'done' => t('admin.done')]], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= asset('assets/js/sound.js') ?>" defer></script>
<script src="<?= asset('assets/js/emoji.js') ?>" defer></script>
<script src="<?= asset('assets/js/app.js') ?>" defer></script>
<script src="<?= asset('assets/js/extra.js') ?>" defer></script>
<?php if ($isAdmin): ?><script src="<?= asset('assets/js/admin.js') ?>" defer></script><?php endif; ?>
</body>
</html>
