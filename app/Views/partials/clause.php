<fieldset class="clause" id="clauseBox">
  <legend>⚖️ <?= t('clause.title') ?></legend>
  <div class="clause-text" tabindex="0" role="region" aria-label="<?= esc(t('clause.title'), 'attr') ?>">
    <?php for ($i = 1; $i <= 6; $i++): ?><p><?= t('clause.p' . $i) ?></p><?php endfor; ?>
  </div>
  <p class="clause-q"><b><?= t('clause.q') ?></b></p>
  <div class="yn" role="radiogroup" aria-label="<?= esc(t('clause.q'), 'attr') ?>">
    <label><input type="radio" name="disclaimer" value="yes" required><span>✅ <?= t('clause.yes') ?></span></label>
    <label><input type="radio" name="disclaimer" value="no"><span>❌ <?= t('clause.no') ?></span></label>
  </div>
  <p class="warn" data-clause-no role="alert" hidden><?= t('clause.warn') ?></p>
</fieldset>
