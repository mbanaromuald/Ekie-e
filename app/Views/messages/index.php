<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= t('nav.messages') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="section"><div class="container narrow">
  <div class="row-between"><h1 class="h1"><?= t('nav.messages') ?></h1><?php if (! in_array(urole(), ['agent', 'admin'], true)): ?><a class="btn btn-accent sm" href="<?= base_url('messages/team') ?>">💬 <?= t('nav.team') ?></a><?php endif; ?></div>
  <?php if (! $rows): ?><div class="empty"><div class="big-emoji">💬</div><h2 class="h3"><?= t('msg.empty_t') ?></h2><p><?= t('msg.empty_p') ?></p><a class="btn btn-primary" href="<?= base_url('search') ?>"><?= t('nav.search') ?></a></div><?php endif; ?>
  <ul class="list">
  <?php foreach ($rows as $r): $team = $r['type'] === 'team'; $label = $r['first_name'] ? $r['first_name'] . ' ' . $r['last_name'] : t('nav.team'); if ($team && (int) $r['owner_id'] === uid()) { $label = t('nav.team'); } ?>
    <li class="list-item <?= $r['unread'] > 0 ? 'unread' : '' ?>">
      <a class="conv" href="<?= base_url('messages/' . $r['id']) ?>">
        <?= $team && (int) $r['owner_id'] === uid() ? '<span class="avatar team" style="width:48px;height:48px">E</span>' : avatar_html(['first_name' => $r['first_name'] ?: 'E', 'last_name' => $r['last_name'] ?: '', 'avatar' => $r['avatar'], 'id' => $r['oid']], 48) ?>
        <span class="conv-t"><b><?= esc($label) ?> <?php if ($team): ?><small class="chip"><?= t('msg.team_tag') ?></small><?php endif; ?></b><span class="muted"><?= esc(mb_substr((string) $r['last_body'], 0, 70)) ?></span></span>
        <time><?= time_ago($r['last_message_at']) ?></time><?php if ($r['unread'] > 0): ?><b class="badge on"><?= (int) $r['unread'] ?></b><?php endif; ?>
      </a>
    </li>
  <?php endforeach; ?>
  </ul>
</div></section>
<?= $this->endSection() ?>
