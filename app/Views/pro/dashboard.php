<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('nav.pro_area') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$k = $d['k'];
$pct = $d['pct'];
$delta = static function (?int $x): string {
    if ($x === null) { return '<span class="kpi-delta neutral">' . t('dash.new') . '</span>'; }
    $cls = $x > 0 ? 'up' : ($x < 0 ? 'down' : 'neutral');
    return '<span class="kpi-delta ' . $cls . '">' . ($x > 0 ? '▲ +' : ($x < 0 ? '▼ ' : '● ')) . $x . ' %</span>';
};
$tiles = [
    ['users', t('pro.visits'), number_format((int) $p['views'], 0, ',', ' '), '', (int) $p['views'] > 0 ? t('pd.k_views_s', ['p' => round($k['leads_all'] / $p['views'] * 100, 1)]) : t('pro.visits_help'), null],
    ['leads', t('pro.requests'), (int) $k['leads'][0], $delta($pct($k['leads'][0], $k['leads'][1])), t('pro.requests_locked', ['n' => (int) $leads['locked']]), 'leads'],
    ['pros', t('pd.k_convs'), (int) $k['convs'][0], $delta($pct($k['convs'][0], $k['convs'][1])), t('dash.k_prev', ['n' => (int) $k['convs'][1]]), 'convs'],
    ['msgs', t('pd.k_msgs'), (int) $k['msg_in'][0], $delta($pct($k['msg_in'][0], $k['msg_in'][1])), t('dash.k_prev', ['n' => (int) $k['msg_in'][1]]), null],
    ['rating', t('dash.k_rating'), (int) $p['reviews_count'] > 0 ? number_format((float) $p['rating_avg'], 1, ',', ' ') . ' / 5' : '—', '', t('dash.k_rating_s', ['n' => (int) $p['reviews_count']]), null],
    ['subs', t('pro.stars'), str_repeat('★', (int) $p['stars']) . str_repeat('☆', max(0, 5 - (int) $p['stars'])), '', t('pro.jobs_done', ['n' => (int) $p['jobs_done']]), null],
    ['verified', t('pd.k_answer'), $k['answer_rate'] !== null ? $k['answer_rate'] . ' %' : '—', '', t('dash.last90'), null],
    ['rev', t('pd.k_delay'), $d['delay'] ?? '—', '', t('pd.k_delay_s'), null],
];
?>
<section class="section"><div class="container">
  <header class="adm-head">
    <div><p class="adm-kicker"><?= t('nav.pro_area') ?></p><h1 class="h1"><?= t('pro.hello', ['name' => esc(session('name'))]) ?></h1>
      <p class="muted"><?= esc($p['prof']) ?> · <?= esc($p['city']) ?><?php if ($k['rivals'] > 1): ?> · <b class="rank-pill">🏆 <?= t('pd.rank', ['r' => $k['rank'], 't' => $k['rivals']]) ?></b><?php endif; ?></p></div>
    <div class="adm-head-actions"><a class="btn btn-ghost sm" href="<?= base_url('pro/' . $p['id']) ?>"><?= t('pro.view_public') ?></a><a class="btn btn-primary sm" href="<?= base_url('pro-area/profile') ?>"><?= t('pro.edit') ?></a></div>
  </header>
  <?php if (($p['pstatus'] ?? '') === 'pending'): ?><div class="callout"><b>⏳ <?= t('prof.pending_t') ?></b><p><?= t('prof.pending_notice', ['name' => esc($p['prof'])]) ?></p></div><?php endif; ?>
  <?php if (! $subs): ?><div class="callout"><b><?= t('pro.sos_mode') ?></b><p><?= t('pro.sos_mode_p') ?></p><a class="btn btn-accent" href="<?= base_url('pro-area/subscribe') ?>"><?= t('pro.subscribe') ?></a></div><?php endif; ?>

  <div class="kpis">
    <?php foreach ($tiles as [$id, $label, $value, $dl, $sub, $spark]): ?>
      <article class="kpi kpi-<?= $id ?>">
        <p class="kpi-label"><?= esc($label) ?></p>
        <p class="kpi-value"><?= esc((string) $value) ?></p>
        <p class="kpi-foot"><?= $dl ?><span><?= esc($sub) ?></span></p>
        <?php if ($spark): ?><div class="kpi-spark" data-spark="<?= $spark ?>" aria-hidden="true"></div><?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>

  <div class="adm-grid">
    <article class="panel span-8"><header><div><h2><?= t('pd.c_activity') ?></h2><p><?= t('dash.last30') ?></p></div></header><div class="chart" data-chart="line" data-key="activity" data-area="1" style="height:280px"></div></article>
    <article class="panel span-4 insights"><header><div><h2>✦ <?= t('dash.insights') ?></h2><p><?= t('pd.insights_s') ?></p></div></header>
      <ul><?php foreach ($d['insights'] as $in): ?><li class="tone-<?= $in['tone'] ?>"><i aria-hidden="true"><?= ['up' => '↗', 'down' => '↘', 'warn' => '!', 'info' => 'i'][$in['tone']] ?></i><span><?= esc($in['text']) ?></span></li><?php endforeach; ?></ul>
    </article>

    <article class="panel span-8"><header><div><h2><?= t('pd.c_months') ?></h2><p><?= t('dash.last12') ?></p></div></header><div class="chart" data-chart="bars" data-key="months" style="height:250px"></div></article>
    <article class="panel span-4"><header><div><h2><?= t('pro.completion') ?></h2><p><?= t('pro.completion_help') ?></p></div></header>
      <div class="completion"><div class="ring" style="--p:<?= $completion ?>"><b><?= $completion ?>%</b></div>
        <p class="muted small"><?= $completion < 100 ? t('pd.completion_todo') : t('pd.completion_ok') ?></p>
        <?php if ($completion < 100): ?><a class="btn btn-primary sm" href="<?= base_url('pro-area/profile') ?>"><?= t('pro.edit') ?></a><?php endif; ?></div>
      <p class="muted small"><?= t('pro.stars_help') ?></p>
    </article>

    <article class="panel span-6"><header><div><h2><?= t('pd.c_cities') ?></h2><p><?= t('pd.c_cities_s') ?></p></div></header><div class="chart" data-chart="hbars" data-key="cities" data-l1="<?= esc(t('pd.leads'), 'attr') ?>" data-l2="<?= esc(t('pd.locked'), 'attr') ?>"></div>
      <?php if (! empty($waiting)): $tot = array_sum(array_column($waiting, 'n')); ?>
        <div class="callout lead-wait"><b>📍 <?= t('pro.waiting_t', ['n' => $tot]) ?></b>
          <p><?= $upsell ? t('pro.waiting_up', ['plan' => $upsell['name'], 'n' => $upsell['n'], 'price' => money($upsell['price'])]) : t('pro.waiting_none') ?></p>
          <a class="btn btn-accent sm" href="<?= base_url('pro-area/subscribe?city=' . (int) $waiting[0]['id']) ?>"><?= t('pro.unlock') ?></a></div>
      <?php elseif ((int) $leads['locked'] > 0 && ! $subs): ?><a class="btn btn-accent sm" href="<?= base_url('pro-area/subscribe') ?>"><?= t('pro.unlock') ?></a><?php endif; ?>
    </article>
    <article class="panel span-6"><header><div><h2><?= t('pd.c_funnel') ?></h2><p><?= t('pd.c_funnel_s') ?></p></div></header><div class="chart" data-chart="funnel" data-key="funnel"></div></article>

    <article class="panel span-4"><header><div><h2><?= t('dash.c_ratings') ?></h2><p><?= t('dash.k_rating_s', ['n' => (int) $p['reviews_count']]) ?></p></div></header><div class="chart" data-chart="bars" data-key="ratings" style="height:220px"></div></article>
    <article class="panel span-8"><header><div><h2><?= t('pd.c_reviews') ?></h2></div><a class="panel-link" href="<?= base_url('pro/' . $p['id']) ?>"><?= t('dash.see_all') ?> →</a></header>
      <?php if (! $d['reviews']): ?><div class="chart-empty"><?= t('pd.no_reviews') ?></div><?php else: ?>
      <ul class="quotes"><?php foreach ($d['reviews'] as $r): ?><li><p class="q-stars" aria-label="<?= (int) $r['rating'] ?>/5"><?= str_repeat('★', (int) $r['rating']) ?><span><?= str_repeat('★', 5 - (int) $r['rating']) ?></span></p><?php if ($r['comment'] !== ''): ?><blockquote><?= esc($r['comment']) ?></blockquote><?php endif; ?><p class="muted small"><?= esc($r['first_name']) ?> · <?= time_ago($r['created_at']) ?></p></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </article>
  </div>

  <?php if ($media > 0 && ! $worksVisible): ?><div class="callout"><b>🔒 <?= t('pro.works_owner_t') ?></b><p><?= t('pro.works_owner_p', ['n' => $media, 'plan' => $worksPlan['name'] ?? '', 'price' => $worksPlan ? money($worksPlan['price']) : '']) ?></p><a class="btn btn-accent" href="<?= base_url('pro-area/subscribe') ?>"><?= t('pro.subscribe') ?></a></div><?php endif; ?>

  <div class="adm-grid">
    <article class="panel span-6"><header><div><h2><?= t('pro.my_subs') ?></h2></div><a class="panel-link" href="<?= base_url('pro-area/subscribe') ?>"><?= $subs ? t('pro.renew') : t('pro.subscribe') ?> →</a></header>
      <?php if (! $subs): ?><div class="chart-empty"><?= t('pro.sos_mode') ?></div>
      <?php else: ?><ul class="subs-list"><?php foreach ($subs as $s): $left = max(0, (int) ceil((strtotime($s['ends_at']) - time()) / 86400)); ?>
        <li><div><b><?= esc($s['name']) ?></b><p class="muted small"><?= t('pro.sub_cities', ['n' => (int) $s['ncities'], 'max' => (int) $s['cities_limit']]) ?> · <?= t('pro.sub_until', ['d' => date('d/m/Y', strtotime($s['ends_at']))]) ?></p></div>
          <span class="chip <?= $left <= 5 ? 'sos' : 'ok' ?>"><?= t('pd.days_left', ['n' => $left]) ?></span></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </article>
    <article class="panel span-6"><header><div><h2><?= t('pro.payments') ?></h2></div></header>
      <?php if (! $pay): ?><div class="chart-empty"><?= t('dash.empty') ?></div><?php else: ?>
      <div class="table-wrap"><table class="table"><thead><tr><th><?= t('admin.date') ?></th><th><?= t('nav.plans') ?></th><th><?= t('admin.amount') ?></th><th><?= t('admin.status') ?></th></tr></thead><tbody>
        <?php foreach ($pay as $x): ?><tr><td><?= date('d/m/Y H:i', strtotime($x['created_at'])) ?></td><td><?= esc($x['plan']) ?></td><td><?= money($x['amount_xaf']) ?></td><td><span class="chip <?= $x['status'] === 'successful' ? 'ok' : ($x['status'] === 'failed' ? 'sos' : '') ?>"><?= t('pay.st.' . $x['status']) ?></span></td></tr><?php endforeach; ?></tbody></table></div>
      <?php endif; ?>
    </article>
  </div>
  <script type="application/json" id="dashData"><?= json_encode($d['charts'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script type="application/json" id="dashI18n"><?= json_encode(['data' => t('dash.table'), 'empty' => t('dash.empty'), 'total' => t('dash.total'), 'currency' => 'FCFA'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</div></section>
<?= $this->endSection() ?>
