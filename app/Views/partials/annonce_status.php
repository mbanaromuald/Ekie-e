<?php // Pastille de statut d'une annonce (back-office et espace pro). @var string $s  @var bool $expired
$lab = ['published' => 'ann.admin.published', 'pending' => 'ann.admin.pending', 'rejected' => 'ann.admin.rejected', 'draft' => 'ann.admin.draft'];
$cls = $expired ? '' : (['published' => 'ok', 'pending' => 'sos'][$s] ?? '');
?><span class="chip <?= $cls ?>"><?= $expired && $s === 'published' ? t('ann.expired') : t($lab[$s] ?? 'ann.admin.draft') ?></span>
