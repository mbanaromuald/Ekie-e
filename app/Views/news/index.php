<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('enews.title') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<style>
.enews-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1.2rem;margin-top:1.4rem}
.enews-card{display:flex;flex-direction:column;background:#fff;border:1px solid var(--line);border-radius:var(--r);overflow:hidden;color:var(--ink);transition:transform .15s,box-shadow .15s}
.enews-card:hover{text-decoration:none;transform:translateY(-3px);box-shadow:0 8px 22px rgba(8,47,107,.12)}
.enews-img{aspect-ratio:16/9;background:linear-gradient(135deg,var(--blue),var(--blue-d));display:flex;align-items:center;justify-content:center;font-size:2.6rem;color:#fff}
.enews-img img{width:100%;height:100%;object-fit:cover;display:block}
.enews-body{padding:1rem 1.1rem 1.2rem;display:flex;flex-direction:column;gap:.4rem;flex:1}
.enews-body h2{font-size:1.15rem;margin:0;line-height:1.3}
.enews-body p{margin:0;color:var(--muted);font-size:.95rem}
.enews-more{margin-top:auto;color:var(--orange-ink);font-weight:700;font-size:.9rem}
.enews-pager{display:flex;justify-content:center;gap:.8rem;margin-top:1.6rem}
</style>
<section class="section page-head"><div class="container">
  <h1 class="h1">📰 <?= t('enews.title') ?></h1>
  <p class="lead"><?= t('enews.lead') ?></p>
</div></section>
<section class="section"><div class="container">
  <?php if (! $posts): ?>
    <p class="muted"><?= t('enews.empty') ?></p>
  <?php else: ?>
    <div class="enews-grid">
      <?php foreach ($posts as $p): ?>
        <a class="enews-card" href="<?= base_url('news/' . $p['slug']) ?>">
          <div class="enews-img"><?php if ($p['cover']): ?><img src="<?= esc(base_url($p['cover']), 'attr') ?>" alt="" loading="lazy"><?php else: ?>📰<?php endif; ?></div>
          <div class="enews-body">
            <span class="muted small"><?= t('enews.published_on', ['date' => date('d/m/Y', strtotime((string) $p['published_at']))]) ?></span>
            <h2><?= esc($p['title']) ?></h2>
            <?php if ($p['excerpt'] !== ''): ?><p><?= esc($p['excerpt']) ?></p><?php endif; ?>
            <span class="enews-more"><?= t('enews.read') ?> →</span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
    <?php if ($pages > 1): ?>
      <div class="enews-pager">
        <?php if ($page > 1): ?><a class="btn btn-ghost sm" href="<?= base_url('news?page=' . ($page - 1)) ?>">←</a><?php endif; ?>
        <span class="muted"><?= (int) $page ?> / <?= (int) $pages ?></span>
        <?php if ($page < $pages): ?><a class="btn btn-ghost sm" href="<?= base_url('news?page=' . ($page + 1)) ?>">→</a><?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div></section>
<?= $this->endSection() ?>
