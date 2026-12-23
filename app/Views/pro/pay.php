<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('pay.status_title') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container narrow center">
  <div class="card pay-box" id="payBox" data-ref="<?= esc($pay['external_reference'], 'attr') ?>" data-status="<?= $pay['status'] ?>">
    <?php $cashWait = ($pay['gateway'] ?? '') === 'cash' && $pay['status'] === 'pending'; ?>
    <div class="pay-ico" id="payIco"><?= $pay['status'] === 'successful' ? '🎉' : ($pay['status'] === 'failed' ? '😕' : ($cashWait ? '💵' : '📲')) ?></div>
    <h1 class="h2" id="payTitle"><?= $pay['status'] === 'successful' ? t('pay.ok_t') : ($pay['status'] === 'failed' ? t('pay.ko_t') : ($cashWait ? t('cash.wait_t') : t('pay.wait_t'))) ?></h1>
    <p id="payText"><?= $pay['status'] === 'successful' ? t('pay.ok_p') : ($pay['status'] === 'failed' ? t('pay.ko_p') : ($cashWait ? fx_format((float) $pay['amount'], $pay['currency']) . ' (' . money($pay['amount_xaf']) . ')' : t('pay.wait_p', ['amount' => fx_format((float) $pay['amount'], $pay['currency']) . ' (' . money($pay['amount_xaf']) . ')', 'phone' => '+' . $pay['phone']]))) ?></p>
    <?php if (! empty($provisional)): ?><div class="callout" id="payProv"><b>✅ <?= t('pay.prov_t') ?></b><p><?= t('pay.prov_p') ?></p></div><?php endif; ?>
    <?php if (! empty($pay['checkout_url']) && $pay['status'] === 'pending'): ?><p><a class="btn btn-accent lg ripple" id="checkoutLink" href="<?= esc($pay['checkout_url'], 'attr') ?>" rel="noopener"><?= t('pay.open_checkout') ?> →</a></p><p class="muted small"><?= t('pay.redirecting') ?></p><?php endif; ?>
    <?php if (($pay['gateway'] ?? '') === 'cash' && $pay['status'] === 'pending'): ?><div class="callout"><p><?= t('cash.wait_p') ?></p><?php if (setting('cash_instructions', '') !== ''): ?><p><?= nl2br(esc(setting('cash_instructions', ''))) ?></p><?php endif; ?><p class="muted small"><?= t('cash.ref', ['ref' => esc($pay['external_reference'])]) ?></p></div><?php endif; ?>
    <?php if ($pay['ussd_code'] && $pay['status'] === 'pending'): ?><p class="ussd"><?= t('pay.ussd') ?> <code><?= esc($pay['ussd_code']) ?></code></p><?php endif; ?>
    <div class="spinner" id="paySpin" <?= $pay['status'] === 'pending' ? '' : 'hidden' ?>></div>
    <a class="btn btn-primary" href="<?= base_url('pro-area') ?>" id="payBack" <?= $pay['status'] === 'pending' ? 'hidden' : '' ?>><?= t('pay.back') ?></a>
    <a class="btn btn-ghost" href="<?= base_url('pro-area/subscribe') ?>" id="payRetry" <?= $pay['status'] === 'failed' ? '' : 'hidden' ?>><?= t('pay.retry') ?></a>
  </div>
</div></section>
<?= $this->endSection() ?>
