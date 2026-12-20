<?php
/**
 * 后台工单列表
 * @var array  $rows
 * @var int    $total
 * @var int    $page
 * @var int    $perPage
 * @var string $status
 * @var string $keyword
 * @var array  $counts
 */
$statusOptions = ['' => '全部状态', 0 => '待处理', 1 => '已回复', 2 => '已关闭'];
$totalPages = $perPage > 0 ? (int)ceil($total / $perPage) : 1;
?>
<div class="card">
    <div class="card-head">
        <h3>工单管理 <small>共 <?= (int)$total ?> 条</small></h3>
        <div class="head-actions">
            <form class="search-form" method="get" action="<?= url('admin/ticket/list') ?>">
                <input type="hidden" name="r" value="admin/ticket/list">
                <select name="status">
                    <?php foreach ($statusOptions as $k => $label): ?>
                        <option value="<?= e((string)$k) ?>" <?= (string)$status === (string)$k ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="keyword" value="<?= e($keyword) ?>" placeholder="标题 / 昵称 / 邮箱 / UID">
                <button class="btn btn-sm btn-ghost" type="submit">筛选</button>
            </form>
        </div>
    </div>

    <div class="ticket-stats">
        <a href="<?= url('admin/ticket/list') ?>" class="<?= $status === '' ? 'on' : '' ?>">全部 <b><?= (int)$counts['all'] ?></b></a>
        <a href="<?= url('admin/ticket/list', ['status' => 0]) ?>" class="<?= $status === '0' ? 'on' : '' ?>">待处理 <b><?= (int)$counts['pending'] ?></b></a>
        <a href="<?= url('admin/ticket/list', ['status' => 1]) ?>" class="<?= $status === '1' ? 'on' : '' ?>">已回复 <b><?= (int)$counts['replied'] ?></b></a>
        <a href="<?= url('admin/ticket/list', ['status' => 2]) ?>" class="<?= $status === '2' ? 'on' : '' ?>">已关闭 <b><?= (int)$counts['closed'] ?></b></a>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th><th>标题</th><th>用户</th><th>分类</th><th>状态</th><th>更新时间</th><th>操作</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="7" class="table-empty">暂无工单</td></tr>
            <?php else: foreach ($rows as $r): ?>
                <?php $st = (int)$r['status']; $stClass = $st === 0 ? 'pending' : ($st === 1 ? 'replied' : 'closed'); ?>
                <tr>
                    <td>#<?= (int)$r['id'] ?></td>
                    <td><a href="<?= url('admin/ticket/show', ['id' => (int)$r['id']]) ?>"><?= e($r['subject']) ?></a></td>
                    <td>
                        <?= e(\App\Models\User::displayName(['nickname' => $r['nickname'] ?? '', 'cus_uid' => $r['cus_uid'] ?? ''])) ?>
                        <small class="muted"><?= e($r['email'] ?? '') ?></small>
                    </td>
                    <td><?= e(\App\Models\Ticket::categoryText((string)$r['category'])) ?></td>
                    <td><span class="tk-badge tk-<?= $stClass ?>"><?= e(\App\Models\Ticket::statusText($st)) ?></span></td>
                    <td><?= e($r['updated_at']) ?></td>
                    <td><a class="btn btn-sm btn-ghost" href="<?= url('admin/ticket/show', ['id' => (int)$r['id']]) ?>">查看</a></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pager">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a class="<?= $i === $page ? 'on' : '' ?>" href="<?= url('admin/ticket/list', ['page' => $i, 'status' => $status, 'keyword' => $keyword]) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>
