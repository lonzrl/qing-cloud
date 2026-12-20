<?php
/**
 * 后台工单详情
 * @var array      $ticket
 * @var array      $replies
 * @var array|null $user
 */
$st = (int)$ticket['status'];
$stClass = $st === 0 ? 'pending' : ($st === 1 ? 'replied' : 'closed');
?>
<div class="card">
    <div class="card-head">
        <h3><?= e($ticket['subject']) ?> <small>工单 #<?= (int)$ticket['id'] ?></small></h3>
        <div class="head-actions">
            <a class="btn btn-outline btn-sm" href="<?= url('admin/ticket/list') ?>">返回列表</a>
        </div>
    </div>

    <div class="ticket-detail-meta">
        <span class="tk-badge tk-<?= $stClass ?>"><?= e(\App\Models\Ticket::statusText($st)) ?></span>
        <span>用户：<?= e(\App\Models\User::displayName($user)) ?>（UID <?= e($user['cus_uid'] ?? '') ?>）</span>
        <span>分类：<?= e(\App\Models\Ticket::categoryText((string)$ticket['category'])) ?></span>
        <span>创建：<?= e($ticket['created_at']) ?></span>
    </div>

    <div class="ticket-thread">
        <?php foreach ($replies as $r): ?>
            <?php $isAdmin = (int)$r['is_admin'] === 1; ?>
            <div class="thread-item <?= $isAdmin ? 'is-admin' : 'is-user' ?>">
                <div class="thread-avatar"><?= $isAdmin ? '客服' : '用户' ?></div>
                <div class="thread-body">
                    <div class="thread-head">
                        <b><?= $isAdmin ? '管理员' : e(\App\Models\User::displayName($user)) ?></b>
                        <span><?= e($r['created_at']) ?></span>
                    </div>
                    <div class="thread-content"><?= nl2br(e($r['content'])) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <hr class="sep">

    <form method="post" action="<?= url('admin/ticket/reply') ?>" class="form-stack">
        <?= \App\Auth::csrfField() ?>
        <input type="hidden" name="id" value="<?= (int)$ticket['id'] ?>">
        <div class="field">
            <label>回复用户</label>
            <textarea name="content" rows="5" maxlength="5000" required placeholder="输入回复内容..."></textarea>
        </div>
        <div class="form-actions-row">
            <button class="btn btn-primary" type="submit">发送回复</button>
        </div>
    </form>

    <div class="form-actions-row" style="margin-top:12px">
        <?php if ($st !== \App\Models\Ticket::STATUS_CLOSED): ?>
        <form method="post" action="<?= url('admin/ticket/close') ?>" onsubmit="return confirm('确定关闭该工单吗？')">
            <?= \App\Auth::csrfField() ?>
            <input type="hidden" name="id" value="<?= (int)$ticket['id'] ?>">
            <button class="btn btn-ghost" type="submit">关闭工单</button>
        </form>
        <?php else: ?>
        <form method="post" action="<?= url('admin/ticket/reopen') ?>">
            <?= \App\Auth::csrfField() ?>
            <input type="hidden" name="id" value="<?= (int)$ticket['id'] ?>">
            <button class="btn btn-outline" type="submit">重新打开</button>
        </form>
        <?php endif; ?>
    </div>
</div>
