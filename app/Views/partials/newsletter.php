<?php /** Formulaire d'inscription à la newsletter. Variable : $variant ('footer' | 'section') */ ?>
<form class="nl-form <?= esc($variant, 'attr') ?>" method="post" action="<?= base_url('newsletter') ?>" data-newsletter novalidate>
  <?= csrf_field() ?>
  <input type="text" name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
  <label class="sr-only" for="nl-<?= esc($variant, 'attr') ?>"><?= t('news.label') ?></label>
  <input type="email" id="nl-<?= esc($variant, 'attr') ?>" name="email" required maxlength="150" placeholder="<?= esc(t('news.ph'), 'attr') ?>" autocomplete="email">
  <button class="btn btn-accent ripple" type="submit"><?= t('news.cta') ?> ✉️</button>
</form>
