<?php
/**
 * 后台批量导入库存
 * @var array $products
 */
$products = $products ?? [];
?>
<div class="card">
    <div class="card-head">
        <h3>批量导入库存</h3>
        <div class="head-actions">
            <a class="btn btn-sm btn-ghost" href="<?= url('admin/stock/list') ?>">返回库存列表</a>
        </div>
    </div>

    <form method="post" action="<?= url('admin/stock/import') ?>" class="form-horizontal">
        <?= \App\Auth::csrfField() ?>

        <div class="form-row">
            <label>导入到商品 <em>*</em></label>
            <div class="form-control">
                <select name="product_id" required>
                    <option value="">请选择商品</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"<?= (int)($_POST['product_id'] ?? 0) === (int)$p['id'] ? ' selected' : '' ?>>
                            <?= e($p['name']) ?><?= (int)$p['stock_mode'] === 0 ? '（不限量模式）' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small>仅「库存池卡密」模式的商品需要导入面板信息；MNBT 实时开通商品由上游自动分配，无需预录。</small>
            </div>
        </div>

        <div class="form-row">
            <label>面板信息 <em>*</em></label>
            <div class="form-control">
                <textarea name="content" rows="14" required
                          placeholder="每行一条：面板链接|账号|密码|备注（备注可省略）&#10;http://[2408:xxxx::10]:8888/a1b2c3|root_a1|Bt@K9mPq2xL|到期 2027-01-15"><?= e($_POST['content'] ?? '') ?></textarea>
                <small>
                    支持 <b>竖线 |</b>、<b>逗号 ,</b> 或 <b>制表符</b> 分隔；每行必须包含链接、账号、密码三项，备注可留空。<br>
                    导入后面板信息会以「未售」状态进入库存池，支付成功后自动分配给买家。
                </small>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">开始导入</button>
        </div>
    </form>
</div>
