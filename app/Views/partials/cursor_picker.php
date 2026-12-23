<?php
$styles = [
    'comet'  => ['cursor.comet', 'cursor.comet_d', '<svg viewBox="0 0 64 40" aria-hidden="true"><defs><linearGradient id="cg" x1="0" x2="1"><stop offset="0" stop-color="#0B54BA" stop-opacity="0"/><stop offset="1" stop-color="#FC7438"/></linearGradient><radialGradient id="co"><stop offset="0" stop-color="#fff"/><stop offset=".45" stop-color="#FFC48C"/><stop offset="1" stop-color="#FC7438"/></radialGradient></defs><path d="M6 32 C 20 30, 30 22, 46 14" fill="none" stroke="url(#cg)" stroke-width="5" stroke-linecap="round"/><circle cx="14" cy="24" r="1.6" fill="#4FA3F7"/><circle cx="24" cy="31" r="1.3" fill="#FC7438"/><circle cx="33" cy="17" r="1.5" fill="#0B54BA"/><circle cx="38" cy="27" r="1.1" fill="#FFC48C"/><circle cx="48" cy="13" r="6" fill="url(#co)"/></svg>'],
    'curve'  => ['cursor.curve', 'cursor.curve_d', '<svg viewBox="0 0 64 40" aria-hidden="true"><path d="M4 32 L20 20 L32 26 L46 10 L60 6" fill="none" stroke="#B7B7B7" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/><circle cx="20" cy="20" r="4" fill="#fff" stroke="#B7B7B7" stroke-width="2.5"/><circle cx="46" cy="10" r="4" fill="#fff" stroke="#B7B7B7" stroke-width="2.5"/><circle cx="60" cy="6" r="9" fill="none" stroke="#0B54BA" stroke-width="3"/><circle cx="60" cy="6" r="3.5" fill="#FC7438"/></svg>'],
    'pencil' => ['cursor.pencil', 'cursor.pencil_d', '<svg viewBox="0 0 64 40" aria-hidden="true"><path d="M4 34 C 16 26, 24 34, 36 24" fill="none" stroke="#FC7438" stroke-width="3.5" stroke-linecap="round" opacity=".8"/><g transform="translate(36 24) rotate(-40)"><path d="M0 0 L9 -4 L9 4 Z" fill="#F4D9B8"/><path d="M0 0 L3 -1.3 L3 1.3Z" fill="#0A1A33"/><rect x="9" y="-4" width="26" height="8" rx="1.5" fill="#FC7438"/><rect x="35" y="-4" width="4" height="8" rx="2" fill="#0B54BA"/></g></svg>'],
    'needle' => ['cursor.needle', 'cursor.needle_d', '<svg viewBox="0 0 64 40" aria-hidden="true"><path d="M6 36 L34 12" stroke="url(#ng)" stroke-width="4" stroke-linecap="round" opacity=".55"/><defs><linearGradient id="ng" x1="0" x2="1"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#0B54BA"/></linearGradient></defs><path d="M34 6 L34 30 L40 24.5 L44 33 L48 31.2 L44 22.8 L52 22.8 Z" fill="#0B54BA" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/><circle cx="34" cy="6" r="2.8" fill="#FC7438"/></svg>'],
];
?>
<div class="cur-pick" id="curPick" hidden>
  <button type="button" class="cur-pick-fab" id="curPickBtn" aria-expanded="false" aria-controls="curPickPanel" aria-label="<?= esc(t('cursor.title'), 'attr') ?>" data-cursor="<?= esc(t('cursor.title'), 'attr') ?>">🖱️</button>
  <div class="cur-pick-panel" id="curPickPanel" hidden>
    <b><?= t('cursor.title') ?></b>
    <?php foreach ($styles as $k => [$name, $desc, $svg]): ?>
      <label class="cur-opt"><input type="radio" name="curstyle" value="<?= $k ?>"><span class="cur-prev"><?= $svg ?></span><span><b><?= t($name) ?></b><small><?= t($desc) ?></small></span></label>
    <?php endforeach; ?>
    <label class="cur-snd"><input type="checkbox" id="curSound"><span>🔊 <?= t('cursor.sound') ?></span></label>
    <small class="muted"><?= t('cursor.note') ?></small>
  </div>
</div>
