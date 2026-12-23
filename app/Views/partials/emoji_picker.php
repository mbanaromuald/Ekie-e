<?php /** Sélecteur d'émoji. Variables : $name, $value, $suggest (sélecteur CSS du champ « nom »), $slug (émoji par défaut) */
$ev = clean_icon($value ?? ''); $show = $ev !== '' ? $ev : prof_emoji($slug ?? null, '');
$groups = []; foreach (['work', 'build', 'transport', 'health', 'beauty', 'food', 'nature', 'art', 'sport', 'tech', 'symbols'] as $g) { $groups[$g] = t('emoji.g_' . $g); } ?>
<div class="emoji-pick" data-emoji-picker data-suggest="<?= esc($suggest ?? '', 'attr') ?>" data-empty="<?= esc($show, 'attr') ?>" data-none="<?= esc(t('emoji.none'), 'attr') ?>" data-groups="<?= esc(json_encode($groups, JSON_UNESCAPED_UNICODE), 'attr') ?>">
  <details>
    <summary><span class="ep-prev" data-ep-prev><?= esc($show) ?></span> <span><?= t('emoji.choose') ?></span></summary>
    <div class="ep-body">
      <input type="search" data-ep-search placeholder="<?= esc(t('emoji.search'), 'attr') ?>" aria-label="<?= esc(t('emoji.search'), 'attr') ?>" autocomplete="off">
      <p class="ep-sugt small muted" data-ep-sugt hidden><?= t('emoji.suggest') ?></p>
      <div class="ep-grid ep-sug" data-ep-sug hidden></div>
      <div class="ep-tabs" data-ep-tabs></div>
      <div class="ep-grid" data-ep-grid></div>
      <button type="button" class="linklike small" data-ep-clear><?= t('emoji.auto') ?></button>
    </div>
  </details>
  <input type="hidden" name="<?= esc($name ?? 'icon', 'attr') ?>" value="<?= esc($ev, 'attr') ?>">
</div>
