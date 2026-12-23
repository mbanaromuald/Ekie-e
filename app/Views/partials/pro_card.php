<?php /** @var array $r */ ?>
<a class="pcard tilt spot" href="<?= base_url('pro/' . $r['id']) ?>" data-cursor="<?= esc(t('js.view'), 'attr') ?>">
  <div class="pcard-cover" <?= ! empty($r['cover']) ? 'style="background-image:url(\'' . esc(base_url($r['cover']), 'attr') . '\')"' : '' ?>>
    <?php if (empty($r['cover'])): ?><span class="cover-ico"><?= prof_icon($r['pslug'] ?? null, 'pico xl', $r['picon'] ?? null) ?></span><?php endif; ?>
    <?php if (! empty($r['verified'])): ?><span class="chip ok">✔ <?= t('pro.verified') ?></span><?php endif; ?>
    <?php if (isset($r['reachable'])): ?><span class="chip <?= $r['reachable'] ? 'live' : 'sos' ?>"><?= $r['reachable'] ? t('pro.available') : t('pro.sos') ?></span><?php endif; ?>
  </div>
  <div class="pcard-body">
    <div class="pcard-av"><?= avatar_html($r, 56) ?><span class="job-badge"><?= prof_icon($r['pslug'] ?? null, 'pico md', $r['picon'] ?? null) ?></span></div>
    <h3><?= esc($r['first_name'] . ' ' . $r['last_name']) ?></h3>
    <p class="muted"><?= esc($r['prof']) ?></p>
    <p class="loc"><?= flag($r['iso']) ?> <?= esc(trim((string) ($r['quartier'] ?? '')) !== '' ? $r['quartier'] . ', ' . $r['city'] : $r['city']) ?></p>
    <p class="rate"><?= stars_html((int) $r['stars']) ?> <?php if ((float) $r['rating_avg'] > 0): ?><b><?= number_format((float) $r['rating_avg'], 1) ?></b><?php endif; ?></p>
    <?php if (! empty($r['headline'])): ?><p class="hl"><?= esc($r['headline']) ?></p><?php endif; ?>
  </div>
</a>
