<?php
/**
 * 后台用户管理
 * @var array $rows
 * @var int   $total
 * @var int   $page
 * @var int   $perPage
 * @var string $keyword
 */
?>
<div class="card">
    <div class="card-head">
        <h3>用户管理 <small>共 <?= (int)$total ?> 人</small></h3>
    </div>

    <div class="flash flash-info" style="margin:0 22px 16px;">
        本站用户由 <b>CUS 统一用户系统</b> 托管：昵称、头像、邮箱随 CUS 同步；密码与登录状态请前往 CUS 管理。
        此处仅维护本站余额与启用状态。
    </div>

    <form class="search-form filter-form" method="get" action="<?= url('admin/user/list') ?>">
        <input type="hidden" name="r" value="admin/user/list">
        <input type="text" name="keyword" value="<?= e($keyword) ?>" placeholder="CUS uid / 用户名 / 昵称 / 邮箱">
        <button class="btn btn-sm btn-ghost" type="submit">搜索</button>
        <a class="btn btn-sm btn-ghost" href="<?= url('admin/user/list') ?>">重置</a>
    </form>

    <?php if (!$rows): ?>
        <div class="empty-line">暂无用户</div>
    <?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th style="width:56px">ID</th>
                <th>用户</th>
                <th style="width:190px">邮箱</th>
                <th style="width:110px">余额</th>
                <th style="width:120px">订单 / 消费</th>
                <th style="width:160px">注册 / 最近登录</th>
                <th style="width:80px">状态</th>
                <th style="width:220px">操作</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $u):
            $uid = (int)$u['id'];
            $on  = (int)$u['status'] === 1;
        ?>
            <tr>
                <td class="mono"><?= $uid ?></td>
                <td>
                    <b><?= e(\App\Models\User::displayName($u)) ?></b>
                    <div class="cell-sub mono c-muted">CUS: <?= e($u['cus_uid'] ?: '未绑定') ?></div>
                    <?php if (!empty($u['cus_username'])): ?>
                        <div class="cell-sub c-muted">@<?= e($u['cus_username']) ?></div>
                    <?php endif; ?>
                </td>
                <td class="mono"><?= $u['email'] ? e($u['email']) : '<span class="c-muted">—</span>' ?></td>
                <td class="c-price">¥<?= money($u['balance']) ?></td>
                <td>
                    <?= (int)($u['order_count'] ?? 0) ?> 单
                    <div class="cell-sub c-muted">¥<?= money($u['total_paid'] ?? 0) ?></div>
                </td>
                <td>
                    <div class="cell-sub">注册：<?= e($u['created_at']) ?></div>
                    <div class="cell-sub c-muted">登录：<?= $u['last_login_at'] ? e($u['last_login_at']) : '—' ?></div>
                </td>
                <td>
                    <span class="badge <?= $on ? 'badge-ok' : 'badge-muted' ?>"><?= $on ? '正常' : '禁用' ?></span>
                </td>
                <td class="ops">
                    <form method="post" action="<?= url('admin/user/toggle') ?>" class="inline js-confirm"
                          data-confirm="确认<?= $on ? '禁用' : '启用' ?>该用户？">
                        <?= \App\Auth::csrfField() ?>
                        <input type="hidden" name="id" value="<?= $uid ?>">
                        <input type="hidden" name="page" value="<?= (int)$page ?>">
                        <button class="btn btn-sm btn-ghost" type="submit"><?= $on ? '禁用' : '启用' ?></button>
                    </form>
                    <details class="ops-details">
                        <summary class="btn btn-sm btn-ghost">调整余额</summary>
                        <form method="post" action="<?= url('admin/user/adjustBalance') ?>" class="ops-form">
                            <?= \App\Auth::csrfField() ?>
                            <input type="hidden" name="id" value="<?= $uid ?>">
                            <input type="hidden" name="page" value="<?= (int)$page ?>">
                            <input type="hidden" name="keyword" value="<?= e($keyword) ?>">
                            <input type="text" name="amount" placeholder="正数入账 / 负数扣减" required>
                            <input type="text" name="remark" placeholder="备注（可选）">
                            <button class="btn btn-sm btn-primary" type="submit">确认</button>
                        </form>
                    </details>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= paginate((int)$total, (int)$perPage, (int)$page, 'admin/user/list', ['keyword' => $keyword]) ?>
    <?php endif; ?>
</div>
