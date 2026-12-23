<div class="consent" id="installHelp" role="dialog" aria-modal="true" aria-labelledby="ihTitle" hidden>
  <div class="consent-card">
    <button type="button" class="modal-x" data-close-modal aria-label="<?= esc(t('install.close'), 'attr') ?>">×</button>
    <div class="cookie" aria-hidden="true">📲</div>
    <h2 id="ihTitle"><?= t('install.title') ?></h2>
    <p class="lead-s"><?= t('install.lead') ?></p>
    <div class="seg" role="tablist"><?php foreach (['android' => '🤖 Android', 'ios' => '🍎 iPhone', 'desktop' => '💻 PC'] as $k => $lab): ?><label><input type="radio" name="ihos" value="<?= $k ?>" <?= $k === 'android' ? 'checked' : '' ?>><span><?= $lab ?></span></label><?php endforeach; ?></div>
    <ol class="ih-steps" data-os="android"><?php for ($i = 1; $i <= 4; $i++): ?><li><?= t('install.a' . $i) ?></li><?php endfor; ?></ol>
    <ol class="ih-steps" data-os="ios" hidden><?php for ($i = 1; $i <= 4; $i++): ?><li><?= t('install.i' . $i) ?></li><?php endfor; ?></ol>
    <ol class="ih-steps" data-os="desktop" hidden><?php for ($i = 1; $i <= 3; $i++): ?><li><?= t('install.d' . $i) ?></li><?php endfor; ?></ol>
    <button type="button" class="btn btn-primary lg" data-close-modal><?= t('install.close') ?></button>
  </div>
</div>
