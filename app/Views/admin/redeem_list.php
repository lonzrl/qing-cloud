<?php
/**
 * 后台兑换码列表
 * @var array $rows
 * @var int   $total
 * @var int   $page
 * @var int   $perPage
 * @var string $status
 * @var string $batchNo
 * @var string $keyword
 * @var array $stats
 * @var array $batches
 * @var string $minAmount
 * @var string $maxAmount
 */
$statusMap = [
    \App\Models\RedeemCode::STATUS_UNUSED => ['未使用', 'badge-ok'],
    \App\Models\RedeemCode::STATUS_USED   => ['已使用', 'badge-info'],
    \App\Models\RedeemCode::STATUS_VOID   => ['已作废', 'badge-muted'],
];
?>
<div class="card">
    <div class="card-head">
        <h3>兑换码管理 <small>共 <?= (int)$total ?> 个</small></h3>
        <div class="head-actions">
            <form method="post" action="<?= url('admin/redeem/cleanExpired') ?>" class="inline js-confirm"
                  data-confirm="确认清理所有已过期的未使用兑换码？">
                <?= \App\Auth::csrfField() ?>
                <button class="btn btn-sm btn-ghost" type="submit">清理过期</button>
            </form>
        </div>
    </div>

    <div class="stat-row">
        <div class="stat-box"><span>兑换码总数</span><b><?= (int)$stats['total'] ?></b></div>
        <div class="stat-box"><span>未使用</span><b class="c-ok"><?= (int)$stats['unused'] ?></b></div>
        <div class="stat-box"><span>已使用</span><b class="c-info"><?= (int)$stats['used'] ?></b></div>
        <div class="stat-box"><span>已作废</span><b class="c-muted"><?= (int)$stats['void'] ?></b></div>
        <div class="stat-box"><span>已兑换金额</span><b class="c-price">¥<?= money($stats['issued_amount']) ?></b></div>
    </div>

    <!-- 生成 -->
    <div class="panel-box" style="padding:0 22px 18px;">
        <h4 style="margin:0 0 12px;">批量生成</h4>
        <form method="post" action="<?= url('admin/redeem/generate') ?>" class="search-form">
            <?= \App\Auth::csrfField() ?>
            <input type="number" name="count" min="1" max="<?= (int)\App\Models\RedeemCode::MAX_BATCH ?>" value="10" placeholder="数量" style="width:100px" required>
            <input type="text" name="amount" value="<?= e(number_format((float)$minAmount, 2, '.', '')) ?>" placeholder="面额" style="width:120px" required>
            <input type="text" name="ttl_days" value="" placeholder="有效期天数（留空=永久）" style="width:190px">
            <input type="text" name="remark" value="" placeholder="备注（可选）" style="width:200px">
            <button class="btn btn-sm btn-primary" type="submit">生成兑换码</button>
            <span class="c-muted" style="font-size:12px;">面额范围 <?= money($minAmount) ?> ~ <?= money($maxAmount) ?> 元</span>
        </form>
    </div>

    <form class="search-form filter-form" method="get" action="<?= url('admin/redeem/list') ?>">
        <input type="hidden" name="r" value="admin/redeem/list">
        <input type="text" name="keyword" value="<?= e($keyword) ?>" placeholder="掩码 / 完整兑换码">
        <input type="text" name="batch_no" value="<?= e($batchNo) ?>" placeholder="批次号">
        <select name="status">
            <option value="">全部状态</option>
            <option value="0"<?= (string)$status === '0' ? ' selected' : '' ?>>未使用</option>
            <option value="1"<?= (string)$status === '1' ? ' selected' : '' ?>>已使用</option>
            <option value="2"<?= (string)$status === '2' ? ' selected' : '' ?>>已作废</option>
        </select>
        <button class="btn btn-sm btn-ghost" type="submit">筛选</button>
        <a class="btn btn-sm btn-ghost" href="<?= url('admin/redeem/list') ?>">重置</a>
    </form>

    <?php if (!$rows): ?>
        <div class="empty-line">暂无兑换码</div>
    <?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th style="width:56px">ID</th>
                <th style="width:150px">兑换码（掩码）</th>
                <th style="width:90px">面额</th>
                <th style="width:90px">状态</th>
                <th style="width:160px">批次</th>
                <th style="width:130px">使用者</th>
                <th style="width:150px">有效期 / 使用时间</th>
                <th>备注</th>
                <th style="width:90px">操作</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
            $st = $statusMap[(int)$r['status']] ?? ['未知', 'badge-muted'];
        ?>
            <tr>
                <td class="mono"><?= (int)$r['id'] ?></td>
                <td class="mono"><?= e($r['code_mask']) ?></td>
                <td class="c-price">¥<?= money($r['amount']) ?></td>
                <td><span class="badge <?= $st[1] ?>"><?= $st[0] ?></span></td>
                <td class="mono">
                    <?= $r['batch_no'] !== '' ? e($r['batch_no']) : '—' ?>
                    <?php if ($r['batch_no'] !== ''): ?>
                        <form method="post" action="<?= url('admin/redeem/voidBatch') ?>" class="inline js-confirm"
                              data-confirm="确认作废批次 <?= e($r['batch_no']) ?> 中所有未使用的兑换码？">
                            <?= \App\Auth::csrfField() ?>
                            <input type="hidden" name="batch_no" value="<?= e($r['batch_no']) ?>">
                            <button class="btn btn-sm btn-ghost" type="submit">整批作废</button>
                        </form>
                    <?php endif; ?>
                </td>
                <td class="mono"><?= (int)$r['used_by'] > 0 ? '#' . (int)$r['used_by'] : '—' ?></td>
                <td>
                    <div class="cell-sub">过期：<?= $r['expires_at'] ? e($r['expires_at']) : '永久' ?></div>
                    <?php if (!empty($r['used_at'])): ?>
                        <div class="cell-sub c-muted">使用：<?= e($r['used_at']) ?></div>
                    <?php endif; ?>
                </td>
                <td class="c-muted"><?= $r['remark'] !== '' ? e($r['remark']) : '—' ?></td>
                <td class="ops">
                    <?php if ((int)$r['status'] === \App\Models\RedeemCode::STATUS_UNUSED): ?>
                        <form method="post" action="<?= url('admin/redeem/void') ?>" class="inline js-confirm" data-confirm="确认作废该兑换码？">
                            <?= \App\Auth::csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="page" value="<?= (int)$page ?>">
                            <input type="hidden" name="status" value="<?= e((string)$status) ?>">
                            <input type="hidden" name="batch_no" value="<?= e($batchNo) ?>">
                            <input type="hidden" name="keyword" value="<?= e($keyword) ?>">
                            <button class="btn btn-sm btn-danger" type="submit">作废</button>
                        </form>
                    <?php else: ?>
                        <span class="c-muted">—</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= paginate((int)$total, (int)$perPage, (int)$page, 'admin/redeem/list', [
        'status' => (string)$status, 'batch_no' => $batchNo, 'keyword' => $keyword,
    ]) ?>
    <?php endif; ?>
</div>

<?php if (!empty($batches)): ?>
<div class="card" style="margin-top:16px;">
    <div class="card-head"><h3>最近批次</h3></div>
    <table class="table">
        <thead>
            <tr><th>批次号</th><th>面额</th><th>总数</th><th>未使用</th><th>已使用</th><th>已作废</th><th>创建时间</th></tr>
        </thead>
        <tbody>
        <?php foreach ($batches as $b): ?>
            <tr>
                <td class="mono"><a href="<?= url('admin/redeem/list', ['batch_no' => $b['batch_no']]) ?>"><?= e($b['batch_no']) ?></a></td>
                <td>¥<?= money($b['amount']) ?></td>
                <td><?= (int)$b['total'] ?></td>
                <td class="c-ok"><?= (int)$b['unused'] ?></td>
                <td class="c-info"><?= (int)$b['used'] ?></td>
                <td class="c-muted"><?= (int)$b['void_cnt'] ?></td>
                <td class="c-muted"><?= e($b['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
