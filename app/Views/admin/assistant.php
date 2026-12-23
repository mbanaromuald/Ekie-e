<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('ai.title') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
use App\Libraries\Ai;

$prov = $s['ai_provider'] ?? 'rules';
$cards = ['rules' => ['⚙️', t('ai.rules'), t('ai.rules_d')]];
foreach (Ai::PROVIDERS as $p => $def) {
    $cards[$p] = [$p === 'anthropic' ? '✳️' : '⚡', $def['label'], t('ai.' . $p . '_d')];
}
?>
<section class="section"><div class="container">
  <header class="adm-head">
    <div><p class="adm-kicker"><?= t('dash.g_system') ?></p><h1 class="h1"><?= t('ai.title') ?></h1><p class="muted"><?= t('ai.sub') ?></p></div>
    <div class="adm-head-actions"><span class="status-pill <?= $active ? 'ok' : 'idle' ?>"><i></i><?= $active ? t('ai.live', ['p' => Ai::PROVIDERS[$active]['label'], 'm' => Ai::model($active)]) : t('ai.off') ?></span></div>
  </header>
  <?= view('admin/_nav') ?>

  <form method="post" action="<?= base_url('admin/assistant') ?>" class="adm-grid"><?= csrf_field() ?>
    <article class="panel span-12"><header><div><h2><?= t('ai.engine') ?></h2><p><?= t('ai.engine_s') ?></p></div></header>
      <div class="prov-cards">
        <?php foreach ($cards as $p => [$ic, $label, $desc]): $ready = $p === 'rules' || ($keys[$p] ?? '') !== ''; ?>
          <label class="prov-card">
            <input type="radio" name="ai_provider" value="<?= $p ?>" <?= $prov === $p ? 'checked' : '' ?>>
            <span class="prov-ico" aria-hidden="true"><?= $ic ?></span>
            <b><?= esc($label) ?></b><small><?= esc($desc) ?></small>
            <em class="<?= $ready ? 'ok' : 'ko' ?>"><?= $ready ? t('ai.ready') : t('ai.no_key') ?></em>
          </label>
        <?php endforeach; ?>
      </div>
      <p class="muted small"><?= t('ai.fallback') ?></p>
    </article>

    <?php foreach (Ai::PROVIDERS as $p => $def): $saved = $s['ai_' . $p . '_key'] ?? ''; ?>
      <article class="panel span-6"><header><div><h2><?= esc($def['label']) ?></h2><p><a href="<?= esc($def['console'], 'attr') ?>" target="_blank" rel="noopener"><?= t('ai.get_key') ?> ↗</a></p></div></header>
        <div class="stack">
          <label class="field"><span><?= t('ai.key') ?></span><input type="password" name="ai_<?= $p ?>_key" autocomplete="off" placeholder="<?= esc($keys[$p] !== '' ? t('ai.key_saved', ['k' => Ai::mask($keys[$p])]) : t('ai.key_ph'), 'attr') ?>">
            <small class="muted"><?= $saved === '' && $keys[$p] !== '' ? t('ai.key_env') : t('ai.key_help') ?></small></label>
          <?php if ($saved !== ''): ?><label class="check"><input type="checkbox" name="ai_<?= $p ?>_key_clear" value="1"><span><?= t('ai.key_clear') ?></span></label><?php endif; ?>
          <label class="field"><span><?= t('ai.model') ?></span><input name="ai_<?= $p ?>_model" list="models-<?= $p ?>" value="<?= esc($s['ai_' . $p . '_model'] ?? $def['model'], 'attr') ?>">
            <datalist id="models-<?= $p ?>"><?php foreach ($def['models'] as $m): ?><option value="<?= esc($m, 'attr') ?>"><?php endforeach; ?></datalist>
            <small class="muted"><?= t('ai.model_help') ?></small></label>
        </div>
      </article>
    <?php endforeach; ?>

    <article class="panel span-12"><header><div><h2><?= t('ai.tuning') ?></h2><p><?= t('ai.tuning_s') ?></p></div></header>
      <div class="two">
        <label class="field"><span><?= t('ai.temp') ?> : <output id="tempOut"><?= esc($s['ai_temperature'] ?? '0.4') ?></output></span><input type="range" name="ai_temperature" min="0" max="1" step="0.05" value="<?= esc($s['ai_temperature'] ?? '0.4', 'attr') ?>" oninput="document.getElementById('tempOut').value=this.value"><small class="muted"><?= t('ai.temp_help') ?></small></label>
        <label class="field"><span><?= t('ai.max_tokens') ?></span><input type="number" name="ai_max_tokens" min="64" max="2048" step="16" value="<?= esc($s['ai_max_tokens'] ?? '400', 'attr') ?>"><small class="muted"><?= t('ai.max_tokens_help') ?></small></label>
      </div>
      <label class="field"><span><?= t('ai.instructions') ?></span><textarea name="ai_instructions" rows="4" maxlength="2000" placeholder="<?= esc(t('ai.instructions_ph'), 'attr') ?>"><?= esc($s['ai_instructions'] ?? '') ?></textarea><small class="muted"><?= t('ai.instructions_help') ?></small></label>
      <div class="row-gap"><button class="btn btn-primary" type="submit"><?= t('f.save') ?></button></div>
    </article>
  </form>

  <div class="adm-grid">
    <article class="panel span-12"><header><div><h2>🧪 <?= t('ai.test') ?></h2><p><?= t('ai.test_s') ?></p></div></header>
      <form method="post" action="<?= base_url('admin/assistant/test') ?>" class="test-row"><?= csrf_field() ?>
        <select name="provider" aria-label="<?= esc(t('ai.engine'), 'attr') ?>"><?php foreach (Ai::PROVIDERS as $p => $def): ?><option value="<?= $p ?>" <?= ($test['provider'] ?? $prov) === $p ? 'selected' : '' ?>><?= esc($def['label']) ?></option><?php endforeach; ?></select>
        <input name="q" maxlength="300" placeholder="<?= esc(t('ai.test_ph'), 'attr') ?>" value="<?= esc($test['q'] ?? '', 'attr') ?>" aria-label="<?= esc(t('ai.test_ph'), 'attr') ?>">
        <button class="btn btn-accent" type="submit"><?= t('ai.test_btn') ?></button>
      </form>
      <?php if ($test): ?>
        <div class="test-result <?= $test['ok'] ? 'ok' : 'ko' ?>">
          <p class="meta"><?= $test['ok'] ? '✔ ' . t('ai.test_ok') : '✖ ' . t('ai.test_ko') ?> · <?= esc(Ai::PROVIDERS[$test['provider']]['label']) ?> · <code><?= esc($test['model']) ?></code> · <?= (int) $test['ms'] ?> ms</p>
          <p><?= nl2br(esc($test['ok'] ? $test['text'] : $test['error'])) ?></p>
        </div>
      <?php endif; ?>
    </article>
  </div>
</div></section>
<?= $this->endSection() ?>
