<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('ann.title') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<style>
.ann-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1.1rem;margin-top:1.2rem}
.ann-card{display:flex;flex-direction:column;gap:.45rem;background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:1.1rem 1.2rem;color:var(--ink);transition:transform .15s,box-shadow .15s}
.ann-card:hover{text-decoration:none;transform:translateY(-3px);box-shadow:0 8px 22px rgba(8,47,107,.12)}
.ann-card h2{font-size:1.15rem;margin:0;line-height:1.3}
.ann-card p{margin:0;color:var(--muted);font-size:.95rem}
.ann-meta{display:flex;flex-wrap:wrap;gap:.4rem;font-size:.85rem}
.ann-meta span{background:#EAF1FB;color:var(--blue-d);border-radius:999px;padding:.15rem .65rem}
.ann-more{margin-top:auto;color:var(--orange-ink);font-weight:700;font-size:.9rem}
.ann-search{display:flex;gap:.6rem;margin-top:1rem;max-width:520px}.ann-search input{flex:1}
.ann-pager{display:flex;justify-content:center;gap:.8rem;margin-top:1.6rem}
</style>
<section class="section page-head"><div class="container">
  <h1 class="h1">📢 <?= t('ann.title') ?></h1>
  <p class="lead"><?= t('ann.lead') ?></p>
  <form class="ann-search" method="get" action="<?= base_url('annonces') ?>">
    <input type="search" name="q" value="<?= esc($q, 'attr') ?>" placeholder="<?= esc(t('ann.search_ph'), 'attr') ?>" aria-label="<?= esc(t('ann.search_ph'), 'attr') ?>">
    <button class="btn btn-primary" type="submit">🔎</button>
  </form>
</div></section>
<section class="section"><div class="container">
  <?php if (! $rows): ?>
    <p class="muted"><?= t('ann.empty') ?></p>
  <?php else: ?>
    <div class="ann-grid">
      <?php foreach ($rows as $r): ?>
        <a class="ann-card" href="<?= base_url('annonces/' . $r['id']) ?>">
          <div class="ann-meta">
            <?php if ($r['city']): ?><span>📍 <?= esc($r['city']) ?></span><?php endif; ?>
            <?php if ($r['profession']): ?><span>🛠 <?= esc($r['profession']) ?></span><?php endif; ?>
            <?php if ($r['budget'] !== ''): ?><span>💰 <?= esc($r['budget']) ?></span><?php endif; ?>
          </div>
          <h2><?= esc($r['title']) ?></h2>
          <p><?= esc(mb_strlen($r['body']) > 150 ? mb_substr($r['body'], 0, 150) . '…' : $r['body']) ?></p>
          <span class="muted small"><?= t('enews.published_on', ['date' => date('d/m/Y', strtotime((string) $r['published_at']))]) ?><?php if ($r['expires_at']): ?> · <?= t('ann.until', ['date' => date('d/m/Y', strtotime((string) $r['expires_at']))]) ?><?php endif; ?></span>
          <span class="ann-more"><?= t('ann.read') ?> →</span>
        </a>
      <?php endforeach; ?>
    </div>
    <?php if ($pages > 1): ?>
      <div class="ann-pager">
        <?php $qs = $q !== '' ? '&q=' . rawurlencode($q) : ''; ?>
        <?php if ($page > 1): ?><a class="btn btn-ghost sm" href="<?= base_url('annonces?page=' . ($page - 1) . $qs) ?>">←</a><?php endif; ?>
        <span class="muted"><?= (int) $page ?> / <?= (int) $pages ?></span>
        <?php if ($page < $pages): ?><a class="btn btn-ghost sm" href="<?= base_url('annonces?page=' . ($page + 1) . $qs) ?>">→</a><?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div></section>
<?= $this->endSection() ?>
