<?php
/**
 * 后台库存列表
 * @var array $rows
 * @var int   $total
 * @var int   $page
 * @var int   $perPage
 * @var array $filter
 * @var array $products
 * @var array $stats
 */
$filter   = $filter ?? ['product_id' => 0, 'status' => '', 'keyword' => ''];
$products = $products ?? [];
$stats    = $stats ?? ['total' => 0, 'sold' => 0, 'available' => 0];
?>
<div class="card">
    <div class="card-head">
        <h3>库存管理 <small>共 <?= (int)$total ?> 条</small></h3>
        <div class="head-actions">
            <a class="btn btn-sm btn-ghost" href="<?= url('admin/stock/import') ?>">批量导入</a>
            <a class="btn btn-sm btn-primary" href="<?= url('admin/stock/form') ?>">添加面板信息</a>
        </div>
    </div>

    <div class="stat-row">
        <div class="stat-box"><span>库存总数</span><b><?= (int)$stats['total'] ?></b></div>
        <div class="stat-box"><span>未售</span><b class="c-ok"><?= (int)$stats['available'] ?></b></div>
        <div class="stat-box"><span>已售</span><b class="c-info"><?= (int)$stats['sold'] ?></b></div>
    </div>

    <form class="search-form filter-form" method="get" action="<?= url('admin/stock/list') ?>">
        <input type="hidden" name="r" value="admin/stock/list">
        <select name="product_id">
            <option value="0">全部商品</option>
            <?php foreach ($products as $p): ?>
                <option value="<?= (int)$p['id'] ?>"<?= (int)$filter['product_id'] === (int)$p['id'] ? ' selected' : '' ?>>
                    <?= e($p['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="status">
            <option value="">全部状态</option>
            <option value="0"<?= (string)$filter['status'] === '0' ? ' selected' : '' ?>>未售</option>
            <option value="1"<?= (string)$filter['status'] === '1' ? ' selected' : '' ?>>已售</option>
        </select>
        <input type="text" name="keyword" value="<?= e($filter['keyword']) ?>" placeholder="链接 / 账号 / 备注">
        <button class="btn btn-sm btn-ghost" type="submit">筛选</button>
        <a class="btn btn-sm btn-ghost" href="<?= url('admin/stock/list') ?>">重置</a>
    </form>

    <?php if (!$rows): ?>
        <div class="empty-line">暂无库存记录</div>
    <?php else: ?>
    <form method="post" action="<?= url('admin/stock/batchDelete') ?>" class="js-confirm" data-confirm="确认删除勾选的未售库存？">
        <?= \App\Auth::csrfField() ?>
        <table class="table">
            <thead>
                <tr>
                    <th style="width:42px"><input type="checkbox" id="checkAll"></th>
                    <th style="width:56px">ID</th>
                    <th>商品 / 备注</th>
                    <th>面板链接</th>
                    <th style="width:150px">账号 / 密码</th>
                    <th style="width:90px">来源</th>
                    <th style="width:80px">状态</th>
                    <th style="width:170px">操作</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $s):
                $sid = (int)$s['id'];
                $sold = (int)$s['status'] === 1;
            ?>
                <tr>
                    <td><input type="checkbox" name="ids[]" value="<?= $sid ?>"<?= $sold ? ' disabled' : '' ?>></td>
                    <td class="mono"><?= $sid ?></td>
                    <td>
                        <b><?= e($s['product_name'] ?? ('商品#' . (int)$s['product_id'])) ?></b>
                        <?php if (!empty($s['remark'])): ?>
                            <div class="cell-sub c-muted"><?= e($s['remark']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="mono" style="word-break:break-all;"><?= e($s['panel_url']) ?></td>
                    <td>
                        <div class="mono"><?= e($s['panel_user']) ?></div>
                        <div class="cell-sub mono"><?= e($s['panel_pass']) ?></div>
                    </td>
                    <td>
                        <span class="badge <?= (int)($s['source'] ?? 1) === 2 ? 'badge-info' : 'badge-muted' ?>">
                            <?= (int)($s['source'] ?? 1) === 2 ? 'MNBT' : '预录' ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge <?= $sold ? 'badge-muted' : 'badge-ok' ?>"><?= $sold ? '已售' : '未售' ?></span>
                        <?php if (!empty($s['order_id'])): ?>
                            <div class="cell-sub c-muted">订单 #<?= (int)$s['order_id'] ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="ops">
                        <?php if (!$sold): ?>
                            <a class="btn btn-sm btn-ghost" href="<?= url('admin/stock/form', ['id' => $sid]) ?>">编辑</a>
                        <?php endif; ?>
                        <?php if ($sold): ?>
                            <span class="c-muted">已售出不可删</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div style="padding:0 22px 18px;">
            <button class="btn btn-sm btn-danger" type="submit">删除勾选的未售库存</button>
        </div>
    </form>
    <?= paginate((int)$total, (int)$perPage, (int)$page, 'admin/stock/list', [
        'product_id' => (int)$filter['product_id'],
        'status' => (string)$filter['status'],
        'keyword' => (string)$filter['keyword'],
    ]) ?>
    <?php endif; ?>
</div>
