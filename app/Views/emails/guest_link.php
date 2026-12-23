<?php /** @var string $title  @var string $body  @var string $url  — e-mail du lien personnel d'un client sans compte */ ?>
<!doctype html><html dir="<?= cur_lang() === 'ar' ? 'rtl' : 'ltr' ?>"><body style="margin:0;background:#F4F7FB;font-family:Arial,Helvetica,sans-serif;color:#0A1A33">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F7FB;padding:24px 12px"><tr><td align="center">
<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#fff;border-radius:18px;overflow:hidden">
<tr><td style="background:#0B54BA;padding:18px 24px;text-align:center"><img src="<?= base_url('assets/img/logo.png') ?>" alt="Ekié-e" height="64" style="background:#fff;border-radius:12px;padding:6px"></td></tr>
<tr><td style="padding:26px 28px;line-height:1.6;font-size:16px">
<h1 style="font-family:Georgia,serif;font-weight:400;color:#082F6B;font-size:22px;margin:0 0 12px"><?= esc($title) ?></h1>
<?php if ($body !== ''): ?><p style="margin:0 0 16px"><?= esc($body) ?></p><?php endif; ?>
<p style="text-align:center;margin:22px 0"><a href="<?= esc($url, 'attr') ?>" style="background:#C2500A;color:#fff;text-decoration:none;font-weight:bold;padding:12px 26px;border-radius:999px;display:inline-block"><?= t('guest.mail_open') ?></a></p>
<p style="margin:0 0 8px;color:#5B6678;font-size:14px"><?= t('guest.mail_keep') ?></p>
<p style="margin:0;word-break:break-all;font-size:13px;background:#F4F7FB;border-radius:10px;padding:10px 12px"><?= esc($url) ?></p>
</td></tr>
<tr><td style="background:#F4F7FB;padding:14px 24px;text-align:center;font-size:12px;color:#5B6678">© <?= date('Y') ?> Ekié-e</td></tr>
</table></td></tr></table></body></html>
