<?php
/**
 * 后台库存添加 / 编辑
 * @var array|null $stock
 * @var array $products
 */
$isEdit = !empty($stock);
$v = function (string $key, string $default = '') use ($stock) {
    return $stock !== null && isset($stock[$key]) ? (string)$stock[$key] : $default;
};
?>
<div class="card">
    <div class="card-head">
        <h3><?= $isEdit ? '编辑面板信息' : '添加面板信息' ?></h3>
        <div class="head-actions">
            <a class="btn btn-sm btn-ghost" href="<?= url('admin/stock/list') ?>">返回列表</a>
        </div>
    </div>

    <form method="post" action="<?= url('admin/stock/save') ?>" class="form-horizontal">
        <?= \App\Auth::csrfField() ?>
        <input type="hidden" name="id" value="<?= $isEdit ? (int)$stock['id'] : 0 ?>">

        <div class="form-row">
            <label>所属商品 <em>*</em></label>
            <div class="form-control">
                <select name="product_id" required>
                    <option value="">请选择商品</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"<?= (string)$v('product_id') === (string)$p['id'] ? ' selected' : '' ?>>
                            <?= e($p['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <label>面板登录链接 <em>*</em></label>
            <div class="form-control">
                <input type="text" name="panel_url" maxlength="250" required value="<?= e($v('panel_url')) ?>" placeholder="http://[IPv6]:8888/xxxx">
            </div>
        </div>

        <div class="form-row">
            <label>面板账号 <em>*</em></label>
            <div class="form-control">
                <input type="text" name="panel_user" maxlength="110" required value="<?= e($v('panel_user')) ?>">
            </div>
        </div>

        <div class="form-row">
            <label>面板密码 <em>*</em></label>
            <div class="form-control">
                <input type="text" name="panel_pass" maxlength="110" required value="<?= e($v('panel_pass')) ?>">
                <small>买家支付成功后，该链接 / 账号 / 密码会在订单详情页展示，并发送发货邮件。</small>
            </div>
        </div>

        <div class="form-row">
            <label>备注</label>
            <div class="form-control">
                <input type="text" name="remark" maxlength="250" value="<?= e($v('remark')) ?>" placeholder="到期时间 / 节点 / 其他说明">
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">保存</button>
            <a class="btn btn-ghost" href="<?= url('admin/stock/list') ?>">取消</a>
        </div>
    </form>
</div>
