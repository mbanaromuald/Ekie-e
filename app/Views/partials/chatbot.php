<div class="bot" id="bot" data-welcome="<?= esc(t('bot.welcome'), 'attr') ?>">
  <button type="button" class="bot-fab" id="botFab" aria-label="<?= esc(t('bot.open'), 'attr') ?>" aria-expanded="false" aria-controls="botPanel">
    <span class="bot-fab-ico"><img src="<?= asset('assets/img/icon-192.png') ?>" alt="" width="34" height="34"></span><span class="bot-fab-tip"><?= t('bot.tip') ?></span><i class="bot-dot" id="botDot"></i>
  </button>
  <section class="bot-panel" id="botPanel" role="dialog" aria-label="<?= esc(t('bot.name'), 'attr') ?>" hidden>
    <header><span class="bot-av"><img src="<?= asset('assets/img/icon-192.png') ?>" alt="" width="36" height="36"></span><div><b><?= t('bot.name') ?></b><small><i></i><?= t('bot.sub') ?></small></div><button type="button" class="bot-x" id="botClose" aria-label="<?= esc(t('bot.close'), 'attr') ?>">×</button></header>
    <div class="bot-log" id="botLog" aria-live="polite"></div>
    <div class="bot-chips" id="botChips"></div>
    <form class="bot-form" id="botForm" autocomplete="off"><input id="botInput" type="text" maxlength="200" placeholder="<?= esc(t('bot.ph'), 'attr') ?>" aria-label="<?= esc(t('bot.ph'), 'attr') ?>"><button class="btn btn-primary" type="submit" aria-label="<?= esc(t('bot.send'), 'attr') ?>">➤</button></form>
    <p class="bot-note"><?= t('bot.note') ?></p>
  </section>
</div>
