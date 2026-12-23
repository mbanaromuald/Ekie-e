<?php /** @var string $subject @var string $body @var ?string $btnLabel @var ?string $btnUrl @var ?string $unsubUrl */ ?>
<!doctype html><html><body style="margin:0;background:#F4F7FB;font-family:Arial,Helvetica,sans-serif;color:#0A1A33">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F7FB;padding:24px 12px"><tr><td align="center">
<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#fff;border-radius:18px;overflow:hidden">
<tr><td style="background:#0B54BA;padding:18px 24px;text-align:center"><a href="<?= base_url() ?>"><img src="<?= base_url('assets/img/logo.png') ?>" alt="Ekié-e" height="64" style="background:#fff;border-radius:12px;padding:6px"></a></td></tr>
<tr><td style="padding:26px 28px;line-height:1.6;font-size:16px">
<h1 style="font-family:Georgia,serif;font-weight:400;color:#082F6B;font-size:24px;margin:0 0 14px"><?= esc($subject) ?></h1>
<?php foreach (preg_split('/\R{2,}/', trim($body)) as $para): ?><p style="margin:0 0 14px"><?= nl2br(esc(trim($para))) ?></p><?php endforeach; ?>
<?php if ($btnLabel && $btnUrl): ?><p style="text-align:center;margin:22px 0"><a href="<?= esc($btnUrl, 'attr') ?>" style="background:#C2500A;color:#fff;text-decoration:none;font-weight:bold;padding:12px 26px;border-radius:999px;display:inline-block"><?= esc($btnLabel) ?></a></p><?php endif; ?>
</td></tr>
<tr><td style="background:#F4F7FB;padding:14px 24px;text-align:center;font-size:12px;color:#5B6678">© <?= date('Y') ?> Ekié-e<?php if ($unsubUrl): ?> · <a href="<?= esc($unsubUrl, 'attr') ?>" style="color:#5B6678"><?= t('news.mail_unsub') ?></a><?php endif; ?></td></tr>
</table></td></tr></table></body></html>
