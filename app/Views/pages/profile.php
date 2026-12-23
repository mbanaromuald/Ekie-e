<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= esc($p['first_name'] . ' ' . $p['last_name'] . ' · ' . $p['prof']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $imgs = array_values(array_filter($media, fn ($m) => $m['type'] === 'image')); $vids = array_values(array_filter($media, fn ($m) => $m['type'] === 'video')); $mine = (int) $p['user_id'] === uid(); ?>
<section class="pf-head">
  <div class="container pf-grid">
    <div class="pf-id">
      <?= avatar_html($p, 108) ?>
      <div>
        <h1 class="h1"><?= esc($p['first_name'] . ' ' . $p['last_name']) ?> <?php if ($p['verified']): ?><span class="chip ok">✔ <?= t('pro.verified') ?></span><?php endif; ?></h1>
        <p class="lead"><span class="job-badge inl"><?= prof_icon($p['pslug'] ?? null, 'pico md', $p['picon'] ?? null) ?></span> <?= esc($p['prof']) ?> · <?= flag($p['iso']) ?> <?= esc(trim((string) ($p['quartier'] ?? '')) !== '' ? $p['quartier'] . ', ' . $p['city'] : $p['city']) ?>, <?= esc($p['country']) ?></p>
        <p class="rate lg"><?= stars_html((int) $p['stars']) ?> <b><?= $p['reviews_count'] ? number_format((float) $p['rating_avg'], 1) : '—' ?></b> <span class="muted">(<?= t('pro.reviews_n', ['n' => (int) $p['reviews_count']]) ?>)</span></p>
        <p class="muted"><?= t('pro.jobs_done', ['n' => (int) $p['jobs_done']]) ?> · <?= t('pro.years', ['n' => (int) $p['years_exp']]) ?><?php if (! empty($p['nat_name'])): ?> · <?= t('f.nationality') ?> : <?= flag((string) $p['nationality']) ?> <?= esc($p['nat_name']) ?><?php endif; ?></p>
      </div>
    </div>
  </div>
</section>
<section class="section"><div class="container pf-main">
  <div class="pf-col">
    <?php if ($p['headline']): ?><h2 class="h3"><?= esc($p['headline']) ?></h2><?php endif; ?>
    <?php if (trim((string) $p['bio']) !== ''): ?><p class="prose"><?= nl2br(esc($p['bio'])) ?></p><?php endif; ?>
    <?php if ($worksMode === 'none' && $worksCount > 0 && ! $mine): ?><h3 class="h3"><?= t('pro.works') ?></h3><p class="muted"><?= t('pro.works_off') ?></p>
    <?php elseif ($worksHidden || $ownerHidden): ?>
      <h3 class="h3"><?= t('pro.works') ?></h3>
      <div class="works-lock"><div class="wl-tiles" aria-hidden="true"><?php for ($i = 0; $i < min(4, max(1, $worksCount)); $i++): ?><i></i><?php endfor; ?></div>
        <div class="wl-msg"><b>🔒 <?= $worksHidden ? t('pro.works_locked_t') : t('pro.works_owner_t') ?></b>
          <p><?= $worksHidden ? t('pro.works_locked_p', ['n' => $worksCount, 'plan' => $worksPlan['name'] ?? '', 'price' => $worksPlan ? money($worksPlan['price']) : '']) : t('pro.works_owner_p', ['n' => $worksCount, 'plan' => $worksPlan['name'] ?? '', 'price' => $worksPlan ? money($worksPlan['price']) : '']) ?></p>
          <?php if ($ownerHidden && $worksMode === 'plan'): ?><a class="btn btn-accent sm" href="<?= base_url('pro-area/subscribe') ?>"><?= t('pro.subscribe') ?></a><?php endif; ?></div></div>
    <?php endif; ?>
    <?php if ($imgs): ?><h3 class="h3"><?= t('pro.works') ?></h3>
      <div class="gallery"><?php foreach ($imgs as $m): ?><button type="button" class="shot" data-lightbox="<?= esc(base_url($m['path']), 'attr') ?>" style="background-image:url('<?= esc(base_url($m['path']), 'attr') ?>')" aria-label="<?= esc($m['caption'] ?: t('pro.works'), 'attr') ?>"><?php if ($m['caption']): ?><span><?= esc($m['caption']) ?></span><?php endif; ?></button><?php endforeach; ?></div><?php endif; ?>
    <?php if ($vids): ?><h3 class="h3"><?= t('pro.videos') ?></h3><div class="videos"><?php foreach ($vids as $m): ?><video controls preload="metadata" playsinline src="<?= esc(base_url($m['path']), 'attr') ?>"></video><?php endforeach; ?></div><?php endif; ?>
    <?php if (! $imgs && ! $vids && ! $worksHidden && ! $ownerHidden): ?><p class="muted"><?= t('pro.no_works') ?></p><?php endif; ?>
    <?php if ($covered): ?><h3 class="h3"><?= t('pro.covers') ?></h3><p class="tags"><?php foreach ($covered as $c): ?><span class="tag"><?= esc($c['name']) ?></span><?php endforeach; ?></p><?php endif; ?>
    <h3 class="h3"><?= t('pro.reviews') ?></h3>
    <?php if (! $reviews): ?><p class="muted"><?= t('pro.no_reviews') ?></p><?php endif; ?>
    <?php foreach ($reviews as $rv): ?><div class="review"><div><?= stars_html((int) $rv['rating']) ?> <b><?= esc($rv['first_name'] . ' ' . mb_substr($rv['last_name'], 0, 1) . '.') ?></b> <time class="muted"><?= date('d/m/Y', strtotime($rv['created_at'])) ?></time></div><?php if ($rv['comment']): ?><p><?= esc($rv['comment']) ?></p><?php endif; ?></div><?php endforeach; ?>
  </div>
  <aside class="pf-side">
    <div class="contact-card">
      <?php if ($mine): ?>
        <h3><?= t('contact.yours') ?></h3><a class="btn btn-primary" href="<?= base_url('pro-area/profile') ?>"><?= t('pro.edit') ?></a>
      <?php elseif (in_array(urole(), ['agent', 'admin'], true)): ?>
        <h3><?= t('msg.admin_write_t') ?></h3><a class="btn btn-primary" href="<?= base_url('messages/with/' . (int) $p['user_id']) ?>">💬 <?= t('msg.admin_write') ?></a>
      <?php else: ?>
        <?php if (! empty($waPhone)): ?><a class="btn btn-wa" href="https://wa.me/<?= esc($waPhone, 'attr') ?>?text=<?= rawurlencode(t('wa.pro_text', ['name' => $p['first_name'], 'url' => current_url()])) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.7 14.9L2 22l5.3-1.3A10 10 0 1 0 12 2zm5.8 14.1c-.2.7-1.4 1.3-2 1.4-.5.1-1.2.1-1.9-.1a17 17 0 0 1-1.7-.6 13.4 13.4 0 0 1-5.1-4.5c-.6-.8-1.1-1.9-1.1-3s.6-1.7.9-2c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.3.5-.4.4c-.1.2-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.7-.1l1.9.9c.3.1.5.2.5.4.1.1.1.6-.1 1.3z"/></svg><?= t('wa.contact_pro') ?></a><p class="muted small center"><?= t('wa.or_form') ?></p><?php endif; ?>
        <h3><?= t('contact.title') ?></h3>
        <p class="muted"><?= uid() ? t('contact.intro_in') : t('contact.intro') ?></p>
        <form method="post" action="<?= base_url('contact/' . $p['id']) ?>" class="stack contact-form" id="contactForm">
          <?= csrf_field() ?>
          <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
          <label class="field"><span><?= t('contact.sign') ?></span><input name="signed_name" required minlength="5" maxlength="160" value="<?= esc(old('signed_name', null, false) ?: $meFull, 'attr') ?>" autocomplete="name" placeholder="<?= esc(t('contact.sign_ph'), 'attr') ?>"></label>
          <?php if (! uid()): ?>
            <label class="field"><span><?= t('contact.phone') ?></span><div class="phone-row"><select name="country_id" aria-label="<?= esc(t('f.country'), 'attr') ?>"><?php foreach ($contactCountries as $cc): ?><option value="<?= $cc['id'] ?>" <?= (int) (old('country_id', null, false) ?: $p['country_id']) === (int) $cc['id'] ? 'selected' : '' ?>><?= esc(flag($cc['iso']) . ' +' . $cc['dial']) ?></option><?php endforeach; ?></select>
              <input type="tel" name="phone" required inputmode="tel" value="<?= esc(old('phone', null, false), 'attr') ?>" autocomplete="tel-national" placeholder="6 77 00 00 00"></div></label>
          <?php endif; ?>
          <label class="field"><span><?= t('contact.city') ?></span><select name="city_id" required data-load-cities data-country-id="<?= (int) $p['country_id'] ?>" data-selected="<?= (int) $cityRow['id'] ?>"><option value="<?= (int) $cityRow['id'] ?>" selected><?= esc($cityRow['name']) ?></option></select></label>
          <label class="field"><span><?= t('contact.message') ?></span><textarea name="message" rows="3" required minlength="3" maxlength="2000" placeholder="<?= esc(t('contact.message_ph'), 'attr') ?>"><?= esc(old('message', null, false)) ?></textarea>
            <span class="chips-q"><?php foreach (['chip1', 'chip2', 'chip3'] as $ch): ?><button type="button" class="chip" data-fill="<?= esc(t('contact.' . $ch), 'attr') ?>"><?= t('contact.' . $ch) ?></button><?php endforeach; ?></span></label>
          <fieldset class="agree"><legend><?= t('contact.agreement') ?></legend>
            <label class="radio"><input type="radio" name="agreement" value="waiver" checked><span><b><?= t('contact.waiver') ?></b><small><?= t('contact.waiver_p') ?></small></span></label>
            <label class="radio"><input type="radio" name="agreement" value="contract"><span><b><?= t('contact.contract') ?></b><small><?= t('contact.contract_p') ?> <a href="<?= base_url('contract') ?>" target="_blank" rel="noopener"><?= t('contact.contract_see') ?></a></small></span></label>
          </fieldset>
          <label class="check"><input type="checkbox" name="accept" value="1" required><span><?= t('contact.accept') ?></span></label>
          <button class="btn btn-primary lg magnetic" type="submit"><?= t('contact.cta') ?></button>
          <small class="muted center"><?= t('contact.no_account') ?></small>
        </form>
      <?php endif; ?>
    </div>
    <button class="btn btn-ghost sm" type="button" data-share="<?= esc(current_url(), 'attr') ?>" data-title="<?= esc($p['first_name'] . ' · ' . $p['prof'], 'attr') ?>">↗ <?= t('pro.share') ?></button>
    <?php if (! $mine): ?><a class="btn btn-ghost sm" href="<?= base_url('report?kind=fake_pro&pro=' . (int) $p['id']) ?>">🚩 <?= t('report.profile_btn') ?></a><?php endif; ?>
  </aside>
</div></section>
<?= $this->endSection() ?>
