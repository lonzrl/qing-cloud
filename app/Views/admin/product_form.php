<?php
/**
 * 后台商品新增 / 编辑
 * @var array|null $product
 * @var array $categories
 * @var bool  $mnbtReady
 * @var string $mnbtDefaultPrefix
 * @var array $mnbtNodes 节点 id => 显示名
 * @var bool  $mnbtNodeTableReady
 */
$isEdit = !empty($product);
$v = function (string $key, string $default = '') use ($product) {
    if ($product !== null && array_key_exists($key, $product) && $product[$key] !== null) {
        return (string)$product[$key];
    }
    return $default;
};
$mode = \App\Models\Product::normalizeDeliverMode((int)$v('deliver_mode', '1'));
?>
<div class="card">
    <div class="card-head">
        <h3><?= $isEdit ? '编辑商品' : '新增商品' ?></h3>
        <div class="head-actions">
            <a class="btn btn-sm btn-ghost" href="<?= url('admin/product/list') ?>">返回列表</a>
        </div>
    </div>

    <form method="post" action="<?= url('admin/product/save') ?>" class="form-horizontal">
        <?= \App\Auth::csrfField() ?>
        <input type="hidden" name="id" value="<?= $isEdit ? (int)$product['id'] : 0 ?>">

        <div class="form-row">
            <label>商品名称 <em>*</em></label>
            <div class="form-control">
                <input type="text" name="name" maxlength="140" required value="<?= e($v('name')) ?>" placeholder="例如：MNBT 宝塔主机 · 入门版">
            </div>
        </div>

        <div class="form-row">
            <label>副标题</label>
            <div class="form-control">
                <input type="text" name="subtitle" maxlength="240" value="<?= e($v('subtitle')) ?>" placeholder="一句话卖点">
            </div>
        </div>

        <div class="form-row">
            <label>商品详情</label>
            <div class="form-control">
                <textarea name="description" rows="7" placeholder="支持换行，前台按纯文本展示"><?= e($v('description')) ?></textarea>
            </div>
        </div>

        <div class="form-row">
            <label>价格（元）<em>*</em></label>
            <div class="form-control">
                <div class="grid2">
                    <div>
                        <input type="text" name="price" required value="<?= e($v('price', '0.00')) ?>">
                        <small>售价，填 0 表示免费领取。</small>
                    </div>
                    <div>
                        <input type="text" name="original_price" value="<?= e($v('original_price', '0.00')) ?>">
                        <small>划线价，仅展示用。</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-row">
            <label>封面 / 规格 / 标签</label>
            <div class="form-control">
                <input type="text" name="cover" value="<?= e($v('cover')) ?>" placeholder="封面图地址（可留空）">
                <input type="text" name="spec" value="<?= e($v('spec')) ?>" placeholder="规格，如 1核1G / 10M带宽" style="margin-top:8px">
                <input type="text" name="tags" value="<?= e($v('tags')) ?>" placeholder="标签，逗号分隔" style="margin-top:8px">
            </div>
        </div>

        <div class="form-row">
            <label>所属分类</label>
            <div class="form-control">
                <select name="category_id">
                    <option value="0">未分类</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"<?= (string)$v('category_id', '0') === (string)$c['id'] ? ' selected' : '' ?>>
                            <?= e($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <label>交付方式 <em>*</em></label>
            <div class="form-control radio-group">
                <?php foreach (\App\Models\Product::DELIVER_TEXT as $m => $label): ?>
                    <label class="radio">
                        <input type="radio" name="deliver_mode" value="<?= $m ?>" class="deliver-mode"
                               <?= $mode === $m ? 'checked' : '' ?>>
                        <span><?= e($label) ?><?= $m === \App\Models\Product::DELIVER_MNBT ? '（对接 MNBT 上游，支付后实时开通，适合主机分销）' : '' ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div id="mnbtBox" class="mnbt-box" style="<?= $mode === \App\Models\Product::DELIVER_MNBT ? '' : 'display:none' ?>">
            <div class="form-row">
                <label>开通节点</label>
                <div class="form-control">
                    <select name="mnbt_node_id">
                        <option value="0"<?= (int)$v('mnbt_node_id', '0') === 0 ? ' selected' : '' ?>>自动选择（排序第一的启用节点）</option>
                        <?php foreach ($mnbtNodes as $nid => $nlabel): ?>
                            <option value="<?= (int)$nid ?>"<?= (int)$v('mnbt_node_id', '0') === (int)$nid ? ' selected' : '' ?>><?= e($nlabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small>支付成功后在该宝塔节点开通主机；可到「系统设置 → MNBT 对接」新增或管理多个宝塔。</small>
                    <?php if (!$mnbtNodeTableReady): ?>
                        <small class="text-danger">数据库尚未升级：请先访问 install.php 进入升级模式，补全宝塔节点表与字段。</small>
                    <?php elseif (!$mnbtNodes): ?>
                        <small style="color:#d46b08">尚未添加宝塔节点，将使用系统设置中的旧版默认宝塔配置。</small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-row">
                <label>主机账号前缀</label>
                <div class="form-control">
                    <input type="text" name="mnbt_prefix" maxlength="12" value="<?= e($v('mnbt_prefix', $mnbtDefaultPrefix)) ?>">
                    <small>仅字母 / 数字 / 下划线，必须以字母开头；订单号后缀会自动拼接保证唯一。</small>
                </div>
            </div>

            <div class="form-row">
                <label>MNBT 规格 <em>*</em></label>
                <div class="form-control">
                    <div class="grid2">
                        <div><input type="number" name="mnbt_webdx" min="0" value="<?= (int)$v('mnbt_webdx', '1024') ?>" placeholder="网页空间 MB"><small>网页空间（MB），必须大于 0</small></div>
                        <div><input type="number" name="mnbt_sqldx" min="0" value="<?= (int)$v('mnbt_sqldx', '200') ?>" placeholder="数据库 MB"><small>数据库空间（MB）</small></div>
                    </div>
                    <div class="grid2" style="margin-top:8px">
                        <div><input type="number" name="mnbt_sizemax" min="0" value="<?= (int)$v('mnbt_sizemax', '50') ?>" placeholder="月流量 GB"><small>月流量（GB）</small></div>
                        <div><input type="number" name="mnbt_ymbds" min="0" value="<?= (int)$v('mnbt_ymbds', '5') ?>" placeholder="绑定域名数"><small>最多绑定域名数</small></div>
                    </div>
                    <select name="mnbt_type" style="margin-top:8px">
                        <option value="2"<?= (string)$v('mnbt_type', '2') === '2' ? ' selected' : '' ?>>产品类型：主机</option>
                        <option value="1"<?= (string)$v('mnbt_type', '2') === '1' ? ' selected' : '' ?>>产品类型：CDN</option>
                    </select>
                </div>
            </div>

            <?php if (!$mnbtReady): ?>
                <div class="flash flash-warning" style="margin:0 22px 16px;">
                    MNBT 接口尚未配置或未启用。选择「MNBT 实时开通」前，请先到
                    <a href="<?= url('admin/setting/index', ['tab' => 'mnbt']) ?>">系统设置 → MNBT 对接</a> 完成配置并测试连接。
                </div>
            <?php endif; ?>
        </div>

        <div class="form-row">
            <label>库存模式</label>
            <div class="form-control radio-group">
                <label class="radio"><input type="radio" name="stock_mode" value="1" <?= (string)$v('stock_mode', '1') !== '0' ? 'checked' : '' ?>><span>使用库存池（预录面板信息）</span></label>
                <label class="radio"><input type="radio" name="stock_mode" value="0" <?= (string)$v('stock_mode', '1') === '0' ? 'checked' : '' ?>><span>不限量（无需库存）</span></label>
            </div>
        </div>

        <div class="form-row">
            <label>有效期</label>
            <div class="form-control">
                <div class="grid2">
                    <div><input type="number" name="duration_value" min="0" max="999" value="<?= (int)$v('duration_value', '0') ?>"><small>0 = 永久有效</small></div>
                    <div>
                        <select name="duration_unit">
                            <?php foreach (\App\Models\Product::DURATION_UNIT_TEXT as $u => $t): ?>
                                <option value="<?= $u ?>"<?= $v('duration_unit', 'month') === $u ? ' selected' : '' ?>><?= e($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small>与有效期数值组合，如 1 个月</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-row">
            <label>每人限购</label>
            <div class="form-control">
                <input type="number" name="limit_per_user" min="0" max="9999" value="<?= (int)$v('limit_per_user', '0') ?>">
                <small>0 = 不限购；按「已支付 + 已发货」订单计数。</small>
            </div>
        </div>

        <div class="form-row">
            <label>排序 / 虚标销量</label>
            <div class="form-control">
                <div class="grid2">
                    <div><input type="number" name="sort" value="<?= (int)$v('sort', '0') ?>"><small>越大越靠前</small></div>
                    <div><input type="number" name="sales" min="0" value="<?= (int)$v('sales', '0') ?>"><small>前台展示的基础销量</small></div>
                </div>
            </div>
        </div>

        <div class="form-row">
            <label>状态</label>
            <div class="form-control radio-group">
                <label class="radio"><input type="radio" name="status" value="1" <?= (string)$v('status', '1') !== '0' ? 'checked' : '' ?>><span>上架</span></label>
                <label class="radio"><input type="radio" name="status" value="0" <?= (string)$v('status', '1') === '0' ? 'checked' : '' ?>><span>下架</span></label>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">保存商品</button>
            <a class="btn btn-ghost" href="<?= url('admin/product/list') ?>">取消</a>
        </div>
    </form>
</div>

<script>
(function () {
    var box = document.getElementById('mnbtBox');
    var modes = document.querySelectorAll('.deliver-mode');
    function sync() {
        var val = '';
        modes.forEach(function (r) { if (r.checked) val = r.value; });
        box.style.display = val === '2' ? '' : 'none';
    }
    modes.forEach(function (r) { r.addEventListener('change', sync); });
    sync();
})();
</script>
