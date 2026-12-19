<?php
/**
 * 后台商品列表
 * @var array  $rows
 * @var int    $total
 * @var int    $page
 * @var int    $perPage
 * @var string $keyword
 * @var array  $categories
 * @var array  $catMap
 * @var int|string $catFilter
 */
$rows       = $rows ?? [];
$categories = $categories ?? [];
$catMap     = $catMap ?? [];
$catFilter  = $catFilter ?? '';
?>
<div class="card">
    <div class="card-head">
        <h3>商品管理 <small>共 <?= (int)$total ?> 个</small></h3>
        <div class="head-actions">
            <a class="btn btn-sm btn-primary" href="<?= url('admin/product/form') ?>">新增商品</a>
        </div>
    </div>

    <form class="search-form filter-form" method="get" action="<?= url('admin/product/list') ?>">
        <input type="hidden" name="r" value="admin/product/list">
        <input type="text" name="keyword" value="<?= e($keyword) ?>" placeholder="商品名称">
        <select name="category">
            <option value="">全部分类</option>
            <option value="0"<?= (string)$catFilter === '0' ? ' selected' : '' ?>>未分类</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>"<?= (string)$catFilter === (string)$c['id'] ? ' selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-ghost" type="submit">筛选</button>
        <a class="btn btn-sm btn-ghost" href="<?= url('admin/product/list') ?>">重置</a>
    </form>

    <?php if (!$rows): ?>
        <div class="empty-line">暂无商品，点击右上角「新增商品」开始配置</div>
    <?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th style="width:56px">ID</th>
                <th>商品</th>
                <th style="width:120px">分类</th>
                <th style="width:110px">售价</th>
                <th style="width:130px">交付方式</th>
                <th style="width:120px">库存 / 已售</th>
                <th style="width:130px">有效期 / 限购</th>
                <th style="width:70px">排序</th>
                <th style="width:80px">状态</th>
                <th style="width:190px">操作</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $p):
            $pid   = (int)$p['id'];
            $on    = (int)$p['status'] === 1;
            $mode  = \App\Models\Product::normalizeDeliverMode((int)$p['deliver_mode']);
            $badge = $mode === \App\Models\Product::DELIVER_MNBT ? 'badge-info'
                : ($mode === \App\Models\Product::DELIVER_MANUAL ? 'badge-warn' : 'badge-ok');
        ?>
            <tr>
                <td class="mono"><?= $pid ?></td>
                <td>
                    <b><?= e($p['name']) ?></b>
                    <?php if (!empty($p['subtitle'])): ?>
                        <div class="cell-sub"><?= e($p['subtitle']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($p['tags'])): ?>
                        <div class="cell-sub c-muted"><?= e($p['tags']) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <?php $cat = $catMap[(int)$p['category_id']] ?? null; ?>
                    <?= $cat ? '<span class="badge badge-info">' . e($cat['name']) . '</span>' : '<span class="c-muted">未分类</span>' ?>
                </td>
                <td class="c-price">¥<?= money($p['price']) ?></td>
                <td>
                    <span class="badge <?= $badge ?>"><?= e(\App\Models\Product::DELIVER_TEXT[$mode]) ?></span>
                    <?php if ($mode === \App\Models\Product::DELIVER_MNBT): ?>
                        <div class="cell-sub c-muted"><?= e(\App\Models\Product::mnbtSpecText($p)) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ((int)$p['stock_mode'] === 0): ?>
                        <span class="badge badge-info">不限量</span>
                    <?php else: ?>
                        <b class="<?= (int)$p['stock_count'] < 3 ? 'c-warn' : 'c-ok' ?>"><?= (int)$p['stock_count'] ?></b>
                        <span class="c-muted">/ <?= (int)$p['sold_count'] ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <div><?= e(\App\Models\Product::durationText($p)) ?></div>
                    <div class="cell-sub c-muted"><?= e(\App\Models\Product::limitText($p)) ?></div>
                </td>
                <td class="mono"><?= (int)$p['sort'] ?></td>
                <td><span class="badge <?= $on ? 'badge-ok' : 'badge-muted' ?>"><?= $on ? '上架' : '下架' ?></span></td>
                <td class="ops">
                    <a class="btn btn-sm btn-ghost" href="<?= url('admin/product/form', ['id' => $pid]) ?>">编辑</a>
                    <form method="post" action="<?= url('admin/product/toggle') ?>" class="inline">
                        <?= \App\Auth::csrfField() ?>
                        <input type="hidden" name="id" value="<?= $pid ?>">
                        <button class="btn btn-sm btn-ghost" type="submit"><?= $on ? '下架' : '上架' ?></button>
                    </form>
                    <form method="post" action="<?= url('admin/product/delete') ?>" class="inline js-confirm"
                          data-confirm="确认删除商品「<?= e($p['name']) ?>」？未售库存会一并清理，已售订单记录保留。">
                        <?= \App\Auth::csrfField() ?>
                        <input type="hidden" name="id" value="<?= $pid ?>">
                        <button class="btn btn-sm btn-danger" type="submit">删除</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= paginate((int)$total, (int)$perPage, (int)$page, 'admin/product/list', ['keyword' => $keyword, 'category' => $catFilter]) ?>
    <?php endif; ?>
</div>
