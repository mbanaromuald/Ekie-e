<?php /** @var string $code @var string $link @var string $name */ ?>
<!doctype html><html><body style="margin:0;background:#F4F7FB;font-family:Arial,Helvetica,sans-serif;color:#0A1A33">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F7FB;padding:24px 12px"><tr><td align="center">
<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#fff;border-radius:18px;overflow:hidden">
<tr><td style="background:#0B54BA;padding:18px 24px;text-align:center"><a href="<?= base_url() ?>"><img src="<?= base_url('assets/img/logo.png') ?>" alt="Ekié-e" height="64" style="background:#fff;border-radius:12px;padding:6px"></a></td></tr>
<tr><td style="padding:26px 28px;line-height:1.6;font-size:16px">
<p><?= esc(t('pr.mail_hello', ['name' => $name])) ?></p>
<p><?= esc(t('pr.mail_p')) ?></p>
<p style="text-align:center;font-size:32px;font-weight:700;letter-spacing:8px;margin:22px 0"><?= esc($code) ?></p>
<p style="text-align:center"><a href="<?= esc($link, 'attr') ?>" style="display:inline-block;background:#F59E0B;color:#0A1A33;text-decoration:none;font-weight:700;padding:13px 24px;border-radius:12px"><?= esc(t('pr.mail_btn')) ?></a></p>
<p style="color:#5B6B85;font-size:13px"><?= esc(t('pr.mail_ignore')) ?></p>
</td></tr></table></td></tr></table></body></html>
