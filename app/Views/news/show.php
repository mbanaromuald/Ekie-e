<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= esc($post['title']) ?> · <?= t('enews.title') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<style>
.enews-art{max-width:760px;margin:0 auto}
.enews-art .cover{width:100%;border-radius:var(--r);margin:1rem 0 1.4rem;display:block}
.enews-art h2{margin:1.6rem 0 .6rem}
.enews-art p{font-size:1.08rem;line-height:1.7}
.enews-rel{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:1rem;margin-top:1rem}
.enews-rel a{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:.9rem 1rem;color:var(--ink);font-weight:600}
.enews-rel a:hover{text-decoration:none;border-color:var(--blue)}
</style>
<section class="section"><div class="container">
  <article class="enews-art">
    <a class="muted small" href="<?= base_url('news') ?>"><?= t('enews.back') ?></a>
    <h1 class="h1" style="margin-top:.6rem"><?= esc($post['title']) ?></h1>
    <p class="muted small">
      <?php if ($post['status'] === 'published' && $post['published_at']): ?><?= t('enews.published_on', ['date' => date('d/m/Y', strtotime((string) $post['published_at']))]) ?><?php else: ?><span class="chip"><?= t('enews.admin.draft') ?></span><?php endif; ?>
    </p>
    <?php if ($post['cover']): ?><img class="cover" src="<?= esc(base_url($post['cover']), 'attr') ?>" alt=""><?php endif; ?>
    <?php if ($post['excerpt'] !== ''): ?><p class="lead"><?= esc($post['excerpt']) ?></p><?php endif; ?>
    <?= \App\Libraries\EkieNews::render((string) $post['body']) ?>
  </article>
  <?php if ($more): ?>
    <div class="enews-art" style="margin-top:2.2rem">
      <h2 class="h2">📰 <?= t('enews.title') ?></h2>
      <div class="enews-rel"><?php foreach ($more as $m): ?><a href="<?= base_url('news/' . $m['slug']) ?>"><?= esc($m['title']) ?></a><?php endforeach; ?></div>
    </div>
  <?php endif; ?>
</div></section>
<?= $this->endSection() ?>
