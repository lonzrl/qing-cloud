<?php
/**
 * 我的工单
 * @var array $tickets
 * @var int   $ticketTotal
 * @var int   $page
 * @var int   $perPage
 */
$totalPages = $perPage > 0 ? (int)ceil($ticketTotal / $perPage) : 1;
?>
<div class="wrap breadcrumb">
    <a href="<?= url('home/index') ?>">首页</a><span>/</span>
    <a href="<?= url('user/balance') ?>">个人中心</a><span>/</span><em>我的工单</em>
</div>

<div class="wrap page-shell">
    <div class="page-head">
        <div>
            <h1>我的工单</h1>
            <p>商品、账单或技术问题都可以提交工单，我们会尽快回复。</p>
        </div>
        <a class="btn btn-primary" href="<?= url('ticket/create') ?>">提交工单</a>
    </div>

    <div class="panel">
        <?php if (!$tickets): ?>
            <div class="empty-state">还没有工单，遇到问题可以随时提交。</div>
        <?php else: ?>
        <div class="ticket-list">
            <?php foreach ($tickets as $t): ?>
                <?php
                $st = (int)$t['status'];
                $stClass = $st === 0 ? 'pending' : ($st === 1 ? 'replied' : 'closed');
                ?>
                <a class="ticket-row" href="<?= url('ticket/show', ['id' => (int)$t['id']]) ?>">
                    <div class="ticket-main">
                        <div class="ticket-subject">
                            <span class="ticket-id">#<?= (int)$t['id'] ?></span>
                            <?= e($t['subject']) ?>
                        </div>
                        <div class="ticket-meta">
                            <?= e(\App\Models\Ticket::categoryText((string)$t['category'])) ?>
                            · 更新于 <?= e($t['updated_at']) ?>
                        </div>
                    </div>
                    <span class="tk-badge tk-<?= $stClass ?>"><?= e(\App\Models\Ticket::statusText($st)) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="pager">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a class="<?= $i === $page ? 'on' : '' ?>" href="<?= url('ticket/index', ['page' => $i]) ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
