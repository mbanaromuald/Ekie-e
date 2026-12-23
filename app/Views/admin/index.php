<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('nav.admin') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$k = $d['k'];
$pct = $d['pct'];
$delta = static function (?int $p): string {
    if ($p === null) { return '<span class="kpi-delta neutral">' . t('dash.new') . '</span>'; }
    $cls = $p > 0 ? 'up' : ($p < 0 ? 'down' : 'neutral');
    return '<span class="kpi-delta ' . $cls . '">' . ($p > 0 ? '▲ +' : ($p < 0 ? '▼ ' : '● ')) . $p . ' %</span>';
};
$tiles = [
    ['users', t('dash.k_users'), number_format((int) $k['users_total'], 0, ',', ' '), $delta($pct($k['users'][0], $k['users'][1])), t('dash.k_users_s', ['n' => (int) $k['users'][0]]), 'users'],
    ['pros', t('admin.pros'), number_format((int) $s['pros'], 0, ',', ' '), $delta($pct($k['pros'][0], $k['pros'][1])), t('dash.k_pros_s', ['n' => (int) $k['pros'][0]]), null],
    ['rev', t('dash.k_rev'), money($k['rev'][0]), $delta($pct($k['rev'][0], $k['rev'][1])), t('dash.k_rev_s', ['v' => money($s['revenue'])]), 'rev'],
    ['subs', t('admin.subs'), number_format((int) $s['subs'], 0, ',', ' '), '', t('dash.k_subs_s', ['n' => (int) $s['pending']]), null],
    ['leads', t('admin.leads30'), number_format((int) $k['leads'][0], 0, ',', ' '), $delta($pct($k['leads'][0], $k['leads'][1])), t('dash.k_prev', ['n' => (int) $k['leads'][1]]), 'leads'],
    ['msgs', t('dash.k_msgs'), number_format((int) $k['msgs'][0], 0, ',', ' '), $delta($pct($k['msgs'][0], $k['msgs'][1])), t('dash.k_prev', ['n' => (int) $k['msgs'][1]]), 'msgs'],
    ['rating', t('dash.k_rating'), $k['reviews'] > 0 ? number_format($k['rating'], 1, ',', ' ') . ' / 5' : '—', '', t('dash.k_rating_s', ['n' => (int) $k['reviews']]), null],
    ['verified', t('dash.k_verified'), $k['profiles'] > 0 ? (int) round($k['verified'] / $k['profiles'] * 100) . ' %' : '—', '', t('dash.k_verified_s', ['n' => (int) $k['verified'], 't' => (int) $k['profiles']]), null],
];
?>
<section class="section"><div class="container">
  <header class="adm-head">
    <div><p class="adm-kicker"><?= t('dash.backoffice') ?></p><h1 class="h1"><?= t('admin.dashboard') ?></h1><p class="muted"><?= t('dash.sub', ['date' => date('d/m/Y H:i')]) ?></p></div>
    <div class="adm-head-actions"><a class="btn btn-ghost sm" href="<?= base_url('admin/users') ?>"><?= t('admin.users') ?></a><a class="btn btn-primary sm" href="<?= base_url('admin/payments') ?>"><?= t('admin.payments') ?></a></div>
  </header>
  <?= view('admin/_nav') ?>

  <div class="kpis">
    <?php foreach ($tiles as [$id, $label, $value, $dl, $sub, $spark]): ?>
      <article class="kpi kpi-<?= $id ?>">
        <p class="kpi-label"><?= esc($label) ?></p>
        <p class="kpi-value"><?= esc($value) ?></p>
        <p class="kpi-foot"><?= $dl ?><span><?= esc($sub) ?></span></p>
        <?php if ($spark): ?><div class="kpi-spark" data-spark="<?= $spark ?>" aria-hidden="true"></div><?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>

  <div class="adm-grid">
    <article class="panel span-8"><header><div><h2><?= t('dash.c_signups') ?></h2><p><?= t('dash.last30') ?></p></div></header><div class="chart" data-chart="line" data-key="signups" data-area="1" style="height:290px"></div></article>
    <article class="panel span-4 insights"><header><div><h2>✦ <?= t('dash.insights') ?></h2><p><?= t('dash.insights_s') ?></p></div></header>
      <ul><?php foreach ($d['insights'] as $in): ?><li class="tone-<?= $in['tone'] ?>"><i aria-hidden="true"><?= ['up' => '↗', 'down' => '↘', 'warn' => '!', 'info' => 'i'][$in['tone']] ?></i><span><?= esc($in['text']) ?></span></li><?php endforeach; ?></ul>
    </article>

    <article class="panel span-8"><header><div><h2><?= t('dash.c_revenue') ?></h2><p><?= t('dash.last12') ?> · <?= t('dash.total') ?> <?= money(array_sum($d['charts']['revenue']['series'][0]['data'])) ?></p></div></header><div class="chart" data-chart="bars" data-key="revenue" style="height:280px"></div></article>
    <article class="panel span-4"><header><div><h2><?= t('dash.c_subs') ?></h2><p><?= t('dash.now') ?></p></div></header><div class="chart" data-chart="donut" data-key="subsPlan"></div></article>

    <article class="panel span-4"><header><div><h2><?= t('dash.c_roles') ?></h2><p><?= t('dash.all_time') ?></p></div></header><div class="chart" data-chart="donut" data-key="roles"></div></article>
    <article class="panel span-4"><header><div><h2><?= t('dash.c_funnel') ?></h2><p><?= t('dash.last90') ?></p></div></header><div class="chart" data-chart="funnel" data-key="funnel"></div></article>
    <article class="panel span-4"><header><div><h2><?= t('dash.c_pay') ?></h2><p><?= t('dash.all_time') ?></p></div></header><div class="chart" data-chart="donut" data-key="payStatus" data-status="1"></div></article>

    <article class="panel span-6"><header><div><h2><?= t('dash.c_prof') ?></h2><p><?= t('dash.c_prof_s') ?></p></div></header><div class="chart" data-chart="hbars" data-key="topProf"></div></article>
    <article class="panel span-6"><header><div><h2><?= t('dash.c_cities') ?></h2><p><?= t('dash.c_cities_s') ?></p></div></header><div class="chart" data-chart="hbars" data-key="topCities" data-l1="<?= esc(t('dash.profiles'), 'attr') ?>" data-l2="<?= esc(t('dash.leads90'), 'attr') ?>"></div></article>

    <article class="panel span-8"><header><div><h2><?= t('dash.c_activity') ?></h2><p><?= t('dash.last30') ?></p></div></header><div class="chart" data-chart="line" data-key="activity" style="height:250px"></div></article>
    <article class="panel span-4"><header><div><h2><?= t('dash.c_ratings') ?></h2><p><?= t('dash.k_rating_s', ['n' => (int) $k['reviews']]) ?></p></div></header><div class="chart" data-chart="bars" data-key="ratings" style="height:250px"></div></article>

    <article class="panel span-6"><header><div><h2><?= t('dash.c_gateways') ?></h2><p><?= t('dash.c_gateways_s') ?></p></div></header><div class="chart" data-chart="hbars" data-key="gateways" data-money="1"></div></article>
    <article class="panel span-6"><header><div><h2><?= t('dash.c_ops') ?></h2><p><?= t('dash.now') ?></p></div></header>
      <ul class="ops">
        <li><span><?= t('admin.clients') ?></span><b><?= number_format((int) $s['clients'], 0, ',', ' ') ?></b></li>
        <li><span><?= t('admin.agents') ?></span><b><?= (int) $s['agents'] ?></b></li>
        <li><span><?= t('admin.pending') ?></span><b><?= (int) $s['pending'] ?></b><?php if ($s['pending'] > 0): ?><a href="<?= base_url('admin/payments') ?>">→</a><?php endif; ?></li>
        <li><span><?= t('admin.prof_pending') ?></span><b><?= (int) $s['pending_prof'] ?></b><?php if ($s['pending_prof'] > 0): ?><a class="btn btn-accent sm" href="<?= base_url('admin/professions') ?>"><?= t('admin.prof_review') ?></a><?php endif; ?></li>
        <li><span><?= t('admin.team_chats') ?></span><b><?= (int) $s['team'] ?></b></li>
        <li><span><?= t('admin.reports') ?></span><b><?= (int) $k['reports_new'] ?></b><?php if ($k['reports_new'] > 0): ?><a href="<?= base_url('admin/reports') ?>">→</a><?php endif; ?></li>
        <li><span><?= t('admin.newsletter') ?></span><b><?= number_format((int) $k['nl'], 0, ',', ' ') ?></b></li>
      </ul>
    </article>

    <article class="panel span-6"><header><div><h2>🩺 <?= t('admin.diag_t') ?></h2></div></header>
      <p><?= t('admin.diag_p', ['pros' => (int) $s['pros'], 'profiles' => (int) $s['profiles'], 'hidden' => (int) $s['hidden'], 'blocked' => (int) $s['blocked_pros']]) ?></p>
      <?php if ($s['no_profile'] > 0): ?><p><?= t('admin.diag_fix', ['n' => (int) $s['no_profile']]) ?></p><form method="post" action="<?= base_url('admin/repair-pros') ?>"><?= csrf_field() ?><button class="btn btn-accent sm" type="submit"><?= t('admin.diag_btn') ?></button></form><?php endif; ?>
    </article>
    <article class="panel span-6"><header><div><h2><?= t('admin.latest') ?></h2></div><a class="panel-link" href="<?= base_url('admin/users') ?>"><?= t('dash.see_all') ?> →</a></header>
      <ul class="people"><?php foreach ($last as $u): ?><li><span class="av"><?= esc(mb_strtoupper(mb_substr($u['first_name'], 0, 1) . mb_substr($u['last_name'], 0, 1))) ?></span><a href="<?= base_url('admin/users/' . $u['id']) ?>"><b><?= esc($u['first_name'] . ' ' . $u['last_name']) ?></b></a><span class="chip role-<?= esc($u['role'], 'attr') ?>"><?= esc($u['role']) ?></span><time><?= time_ago($u['created_at']) ?></time></li><?php endforeach; ?></ul>
    </article>
  </div>
  <script type="application/json" id="dashData"><?= json_encode($d['charts'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script type="application/json" id="dashI18n"><?= json_encode(['data' => t('dash.table'), 'empty' => t('dash.empty'), 'total' => t('dash.total'), 'currency' => 'FCFA', 'roles' => ['client' => t('admin.clients'), 'pro' => t('admin.pros'), 'agent' => t('admin.agents'), 'admin' => t('dash.admins')], 'status' => ['successful' => t('dash.st_ok'), 'pending' => t('dash.st_pending'), 'failed' => t('dash.st_failed')]], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</div></section>
<?= $this->endSection() ?>
