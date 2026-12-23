<?php /** @var array $post  @var string $unsubUrl */
$url = base_url('news/' . $post['slug']); ?>
<!doctype html><html dir="<?= cur_lang() === 'ar' ? 'rtl' : 'ltr' ?>"><body style="margin:0;background:#F4F7FB;font-family:Arial,Helvetica,sans-serif;color:#0A1A33">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F7FB;padding:24px 12px"><tr><td align="center">
<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#fff;border-radius:18px;overflow:hidden">
<tr><td style="background:#0B54BA;padding:18px 24px;text-align:center"><a href="<?= base_url('news') ?>"><img src="<?= base_url('assets/img/logo.png') ?>" alt="Ékie-news" height="64" style="background:#fff;border-radius:12px;padding:6px"></a><div style="color:#fff;font-weight:bold;letter-spacing:1px;margin-top:8px">ÉKIE-NEWS</div></td></tr>
<?php if (! empty($post['cover'])): ?><tr><td><a href="<?= esc($url, 'attr') ?>"><img src="<?= esc(base_url($post['cover']), 'attr') ?>" alt="" width="560" style="display:block;width:100%;height:auto"></a></td></tr><?php endif; ?>
<tr><td style="padding:26px 28px;line-height:1.6;font-size:16px">
<h1 style="font-family:Georgia,serif;font-weight:400;color:#082F6B;font-size:24px;margin:0 0 14px"><?= esc($post['title']) ?></h1>
<?php if ($post['excerpt'] !== ''): ?><p style="margin:0 0 14px;color:#5B6678;font-size:17px"><?= esc($post['excerpt']) ?></p><?php endif; ?>
<?= \App\Libraries\EkieNews::render((string) $post['body'], true) ?>
<p style="text-align:center;margin:24px 0 6px"><a href="<?= esc($url, 'attr') ?>" style="background:#C2500A;color:#fff;text-decoration:none;font-weight:bold;padding:12px 26px;border-radius:999px;display:inline-block"><?= t('enews.mail_read') ?></a></p>
</td></tr>
<tr><td style="background:#F4F7FB;padding:14px 24px;text-align:center;font-size:12px;color:#5B6678"><?= t('enews.mail_why') ?><br>© <?= date('Y') ?> Ekié-e · <a href="<?= esc($unsubUrl, 'attr') ?>" style="color:#5B6678"><?= t('news.mail_unsub') ?></a></td></tr>
</table></td></tr></table></body></html>
