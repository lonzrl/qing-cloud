<?php
/**
 * 工单详情（前台）
 * @var array $ticket
 * @var array $replies
 */
$st = (int)$ticket['status'];
$stClass = $st === 0 ? 'pending' : ($st === 1 ? 'replied' : 'closed');
?>
<div class="wrap breadcrumb">
    <a href="<?= url('home/index') ?>">首页</a><span>/</span>
    <a href="<?= url('ticket/index') ?>">我的工单</a><span>/</span><em>#<?= (int)$ticket['id'] ?></em>
</div>

<div class="wrap page-shell">
    <div class="page-head">
        <div>
            <h1><?= e($ticket['subject']) ?></h1>
            <p class="ticket-meta">
                工单 #<?= (int)$ticket['id'] ?> ·
                <?= e(\App\Models\Ticket::categoryText((string)$ticket['category'])) ?> ·
                创建于 <?= e($ticket['created_at']) ?>
                <span class="tk-badge tk-<?= $stClass ?>"><?= e(\App\Models\Ticket::statusText($st)) ?></span>
            </p>
        </div>
        <a class="btn btn-outline" href="<?= url('ticket/index') ?>">返回列表</a>
    </div>

    <div class="panel ticket-thread">
        <?php foreach ($replies as $r): ?>
            <?php $isAdmin = (int)$r['is_admin'] === 1; ?>
            <div class="thread-item <?= $isAdmin ? 'is-admin' : 'is-user' ?>">
                <div class="thread-avatar"><?= $isAdmin ? '客服' : '我' ?></div>
                <div class="thread-body">
                    <div class="thread-head">
                        <b><?= $isAdmin ? '晴云客服' : '我' ?></b>
                        <span><?= e($r['created_at']) ?></span>
                    </div>
                    <div class="thread-content"><?= nl2br(e($r['content'])) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($st !== \App\Models\Ticket::STATUS_CLOSED): ?>
    <div class="panel">
        <h2 class="panel-title">回复工单</h2>
        <form method="post" action="<?= url('ticket/reply') ?>" class="form-stack">
            <?= \App\Auth::csrfField() ?>
            <input type="hidden" name="id" value="<?= (int)$ticket['id'] ?>">
            <div class="field">
                <textarea name="content" rows="5" maxlength="5000" required placeholder="补充说明或回复客服..."></textarea>
            </div>
            <div class="form-actions-row">
                <button class="btn btn-primary" type="submit">发送回复</button>
            </div>
        </form>

        <form method="post" action="<?= url('ticket/close') ?>" style="margin-top:12px"
              onsubmit="return confirm('确定关闭该工单吗？关闭后无法继续回复。')">
            <?= \App\Auth::csrfField() ?>
            <input type="hidden" name="id" value="<?= (int)$ticket['id'] ?>">
            <button class="btn btn-ghost" type="submit">关闭工单</button>
        </form>
    </div>
    <?php else: ?>
        <div class="flash flash-info">该工单已关闭。如有新问题，请重新提交工单。</div>
    <?php endif; ?>
</div>
