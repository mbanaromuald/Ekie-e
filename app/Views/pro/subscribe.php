<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('pro.subscribe') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$payOk = ! empty($catalog);
$tx = static fn (string $s) => str_starts_with($s, 'pm.') ? t($s) : $s;
$isoName = array_column($countries, 'name', 'iso');
?>
<section class="section"><div class="container narrow">
  <h1 class="h1"><?= t('pro.subscribe') ?></h1>
  <?php if (! $payOk): ?><div class="callout warn"><b><?= t('pay.not_configured') ?></b></div><?php endif; ?>
  <form class="stack" method="post" action="<?= base_url('pro-area/subscribe') ?>" id="payForm">
    <?= csrf_field() ?>
    <h2 class="h3">1. <?= t('pay.step_plan') ?></h2>
    <div class="plan-pick">
      <?php foreach ($plans as $pl): ?>
        <label class="plan-opt tilt"><input type="radio" name="plan_id" value="<?= $pl['id'] ?>" data-limit="<?= (int) $pl['cities_limit'] ?>" data-price="<?= (int) $pl['price'] ?>" required <?= (string) $preplan === (string) $pl['id'] ? 'checked' : '' ?>>
          <span><span class="plan-cities"><b><?= (int) $pl['cities_limit'] ?></b> <?= t('pay.cities_word') ?></span><b class="plan-name"><?= esc($pl['name']) ?></b><em><?= money($pl['price']) ?><i>/<?= t('pay.month') ?></i></em>
          <small class="fx-line"><?= esc(fx_line((float) $pl['price'])) ?></small></span></label>
      <?php endforeach; ?>
    </div>
    <h2 class="h3">2. <?= t('pay.step_cities') ?> <small class="muted" id="cityCounter"></small></h2>
    <?php if (! empty($want)): ?><div class="callout" role="status"><b>📍 <?= t('sub.want_t', ['city' => $want['name']]) ?></b><p><?= t('sub.want_p') ?></p></div><?php endif; ?>
    <div class="card stack" data-citypicker <?= ! empty($want) ? 'data-want="' . esc($want['id'] . '|' . $want['name'], 'attr') . '"' : '' ?>>
      <label class="field"><span><?= t('f.country') ?></span><select data-cp-country><?php foreach ($countries as $c): ?><option value="<?= $c['id'] ?>" <?= (int) $me['country_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= flag($c['iso']) ?> <?= esc($c['name']) ?></option><?php endforeach; ?></select></label>
      <input type="search" data-cp-filter placeholder="<?= esc(t('f.filter_cities'), 'attr') ?>">
      <div class="citylist" data-cp-list></div>
      <div class="tags" data-cp-chosen></div><div data-cp-inputs></div>
    </div>
    <h2 class="h3">3. <?= t('pay.step_phone') ?></h2>
    <div class="card stack">
      <label class="field"><span><?= t('pay.country') ?></span><select name="pay_country" data-country data-paycountry required><?php foreach ($countries as $c): ?><option value="<?= $c['id'] ?>" data-dial="<?= esc($c['dial'], 'attr') ?>" data-iso="<?= esc($c['iso'], 'attr') ?>" <?= (int) $me['country_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= flag($c['iso']) ?> <?= esc($c['name']) ?> (+<?= esc($c['dial']) ?>)</option><?php endforeach; ?></select></label>
      <label class="field"><span><?= t('pay.phone') ?></span><div class="phone"><b data-dial>+</b><input type="tel" name="phone" required inputmode="tel" placeholder="6XX XXX XXX" value="<?= esc(old('phone', null, false), 'attr') ?>" data-phone-guard></div><small class="muted"><?= t('pay.phone_help') ?></small><small class="field-err" data-phone-err hidden></small></label>
    </div>
    <h2 class="h3">4. <?= t('pm.title') ?></h2>
    <p class="muted small"><?= t('pm.help') ?></p>
    <fieldset class="pm-pick" id="pmPick">
      <?php foreach ($catalog as $gk => $g): $main = array_values(array_filter($g['methods'], fn ($m) => $m['group'] === 'main')); $ops = array_values(array_filter($g['methods'], fn ($m) => $m['group'] === 'operators')); ?>
        <div class="pm-group"><h4><?= t('pm.via', ['gw' => esc($g['label'])]) ?></h4>
          <div class="pm-grid">
            <?php foreach ($main as $i => $m): ?>
              <label class="pm-card" data-countries="<?= esc(implode(',', $m['countries'] ?? []), 'attr') ?>"><input type="radio" name="pay_method" value="<?= esc($gk . ':' . $m['id'], 'attr') ?>" required <?= ($gk === $defaultGw && $i === 0) ? 'checked' : '' ?>>
                <span><i><?= $m['icon'] ?></i><b><?= esc($tx($m['label'])) ?></b><small><?= $m['desc'] !== '' ? esc($tx($m['desc'])) : ($m['countries'] ? esc(implode(' · ', $m['countries'])) : '') ?></small><em class="pm-reco" hidden>★ <?= t('pm.reco') ?></em></span></label>
            <?php endforeach; ?>
          </div>
          <?php if ($ops): $byIso = []; foreach ($ops as $m) { $byIso[(string) ($m['countries'][0] ?? '')][] = $m; } ?><div class="pm-ops" data-ops><h5><?= t('pm.ops_title') ?></h5>
            <?php foreach ($byIso as $iso => $list): ?>
              <details class="pm-opgrp" data-opgrp data-iso="<?= esc($iso, 'attr') ?>"><summary><?= flag($iso) ?> <?= esc($isoName[$iso] ?? $iso) ?> <em class="pm-reco" hidden>★ <?= t('pm.ops_mine') ?></em></summary>
                <div class="pm-grid">
                <?php foreach ($list as $m): ?>
                  <label class="pm-card pm-op" data-countries="<?= esc(implode(',', $m['countries'] ?? []), 'attr') ?>"><input type="radio" name="pay_method" value="<?= esc($gk . ':' . $m['id'], 'attr') ?>"><span><i><?= $m['icon'] ?></i><b><?= esc($tx($m['label'])) ?></b></span></label>
                <?php endforeach; ?></div></details>
            <?php endforeach; ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </fieldset>
    <div class="total"><span><?= t('pay.total') ?></span><div class="total-v"><b id="payTotal">—</b><small id="payTotalFx" class="fx-line"></small></div></div>
    <p class="muted small"><?= t('pay.local_note') ?></p>
    <button class="btn btn-primary lg magnetic ripple" type="submit" <?= $payOk ? '' : 'disabled' ?>><?= t('pay.cta') ?></button>
    <p class="muted small"><?= t('plans.note') ?> <?= t('fx.note') ?></p>
  </form>
</div></section>
<?= $this->endSection() ?>
