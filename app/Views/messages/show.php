<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('nav.messages') ?><?= $this->endSection() ?>
<?= $this->section('bodyclass') ?>chat-page<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $team = $c['type'] === 'team'; $iAmPro = (int) $c['pro_user_id'] === uid(); $needSign = ! $team && $iAmPro && ! $c['pro_signed_at']; $last = $msgs ? end($msgs)['id'] : 0; ?>
<section class="chat" id="chat" data-id="<?= $c['id'] ?>" data-last="<?= (int) $last ?>" data-me="<?= uid() ?>" data-locked="<?= $needSign ? 1 : 0 ?>">
  <header class="chat-head">
    <a class="icon-btn" href="<?= base_url('messages') ?>" aria-label="←">←</a>
    <?php if ($team && (int) $c['owner_id'] === uid()): ?><span class="avatar team" style="width:44px;height:44px">E</span><div><b>Ekié-e</b><small class="muted"><?= t('msg.team_sub') ?></small></div>
    <?php else: ?><?= avatar_html($other ?? ['first_name' => '?'], 44) ?><div><b><?= esc(($other['first_name'] ?? '') . ' ' . ($other['last_name'] ?? '')) ?></b>
      <?php if ($profile && ! $iAmPro): ?><a class="small" href="<?= base_url('pro/' . $profile['id']) ?>"><?= t('msg.see_profile') ?></a><?php endif; ?></div><?php endif; ?>
  </header>
  <?php if (! empty($guestLink)): ?>
    <div class="guest-link"><b>🔗 <?= t('guest.link_t') ?></b><p class="small"><?= t('guest.link_p') ?></p>
      <div class="gl-row"><input readonly value="<?= esc($guestLink, 'attr') ?>" onfocus="this.select()" aria-label="<?= esc(t('guest.link_t'), 'attr') ?>"><button type="button" class="btn btn-ghost sm" data-copy="<?= esc($guestLink, 'attr') ?>" data-ok="✓ <?= esc(t('guest.copied'), 'attr') ?>" onclick="var b=this,i=b.previousElementSibling;i.select();(navigator.clipboard?navigator.clipboard.writeText(b.dataset.copy):Promise.reject()).catch(function(){document.execCommand('copy')}).then(function(){var o=b.textContent;b.textContent=b.dataset.ok;setTimeout(function(){b.textContent=o},2000)})">📋 <?= t('guest.copy') ?></button>
      <button type="button" class="btn btn-ghost sm" data-share="<?= esc($guestLink, 'attr') ?>" data-title="Ekié-e">↗ <?= t('pro.share') ?></button>
      <a class="btn btn-accent sm" href="<?= base_url('register') ?>"><?= t('guest.become_pro') ?></a></div></div>
  <?php endif; ?>
  <?php if (! $team): ?>
    <div class="agree-banner"><b>📜 <?= $c['agreement'] === 'contract' ? t('contact.contract') : t('contact.waiver') ?></b>
      <?php if ($c['agreement'] === 'contract'): ?><a class="small" href="<?= base_url('docs/Contrat-Prestation-Ekie-e.pdf') ?>" download>📜 <?= t('cp.download') ?></a><?php endif; ?><span><?= t('msg.signed_by', ['name' => $c['owner_signed_name']]) ?><?= $c['pro_signed_at'] ? ' · ' . t('msg.signed_by', ['name' => $c['pro_signed_name']]) : '' ?></span></div>
  <?php endif; ?>
  <?php if ($needSign): ?>
    <form class="sign-box" method="post" action="<?= base_url('messages/' . $c['id'] . '/sign') ?>">
      <?= csrf_field() ?><p><b><?= t('msg.pro_sign_t') ?></b> <?= t('msg.pro_sign_p') ?></p>
      <div class="inline"><input name="signed_name" required minlength="3" maxlength="160" placeholder="<?= esc(t('contact.sign'), 'attr') ?>" autocomplete="name">
      <label class="check"><input type="checkbox" name="accept" value="1" required><span><?= t('contact.accept') ?></span></label>
      <button class="btn btn-primary sm" type="submit"><?= t('msg.sign_btn') ?></button></div>
    </form>
  <?php endif; ?>
  <div class="thread" id="thread" aria-live="polite">
    <?php foreach ($msgs as $m): ?><div class="msg <?= (int) $m['sender_id'] === uid() ? 'mine' : '' ?>" data-id="<?= $m['id'] ?>"><p><?= nl2br(esc($m['body'])) ?></p><time><?= substr($m['created_at'], 11, 5) ?></time></div><?php endforeach; ?>
    <?php if (! $msgs): ?><p class="muted center" id="threadEmpty"><?= t('msg.say_hi') ?></p><?php endif; ?>
  </div>
  <?php if ($canReview): ?>
    <style>
    .review-box{border:2px solid var(--orange-d,#C2500A);border-radius:14px;margin:.8rem 0;padding:1rem 1.1rem}
    .review-box summary{font-size:1.1rem}
    .review-box .rating-input label{font-size:2.3rem}
    </style>
    <details class="review-box" open><summary>⭐ <?= t('msg.review_cta') ?></summary>
      <form method="post" action="<?= base_url('messages/' . $c['id'] . '/review') ?>" class="stack"><?= csrf_field() ?>
        <div class="rating-input" role="radiogroup"><?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="rt<?= $i ?>" name="rating" value="<?= $i ?>" required><label for="rt<?= $i ?>" title="<?= $i ?>">★</label><?php endfor; ?></div>
        <label class="field"><span><?= t('msg.review_comment') ?></span><textarea name="comment" maxlength="500" rows="2"></textarea></label>
        <button class="btn btn-accent sm" type="submit"><?= t('msg.review_send') ?></button></form></details>
  <?php endif; ?>
  <form class="composer" id="composer" autocomplete="off">
    <textarea id="msgBody" rows="1" maxlength="2000" placeholder="<?= esc(t('msg.type'), 'attr') ?>" required <?= $needSign ? 'disabled' : '' ?>></textarea>
    <button class="btn btn-primary round-send" type="submit" <?= $needSign ? 'disabled' : '' ?> aria-label="<?= t('msg.send') ?>">➤</button>
  </form>
</section>
<?= $this->endSection() ?>
