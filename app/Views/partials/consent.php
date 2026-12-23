<div class="consent<?= ! empty($needConsent) ? ' show' : '' ?>" id="consent" role="dialog" aria-modal="true" aria-labelledby="cTitle" <?= ! empty($needConsent) ? '' : 'hidden' ?>>
  <div class="consent-card" id="consentCard">
    <div class="cookie" id="cookie" aria-hidden="true">🍪</div>
    <h2 id="cTitle"><?= t('consent.title') ?></h2>
    <p class="lead-s"><?= t('consent.intro') ?></p>
    <div class="pref"><div><b><?= t('consent.essential') ?></b><small><?= t('consent.essential_p') ?></small></div><span class="sw on locked" aria-hidden="true"></span></div>
    <label class="pref"><div><b><?= t('consent.prefs') ?></b><small><?= t('consent.prefs_p') ?></small></div><input type="checkbox" id="cPrefs" class="sw-in"><span class="sw"></span></label>
    <label class="check strong"><input type="checkbox" id="cTerms"><span><?= t('consent.terms_label', ['link' => '']) ?> <a href="<?= base_url('terms') ?>" target="_blank" rel="noopener"><?= t('consent.terms_link') ?></a></span></label>
    <p class="warn" id="cWarn" role="alert" hidden><?= t('consent.must') ?></p>
    <div class="consent-btns"><button type="button" class="btn btn-accent lg" id="cAll"><?= t('consent.accept_all') ?></button><button type="button" class="btn btn-ghost" id="cEss"><?= t('consent.accept_ess') ?></button></div>
  </div>
</div>
