<?php
/**
 * 收银台：余额支付（兼容历史待支付订单）
 * @var array  $order
 * @var string $payAmount
 * @var string $balance
 * @var bool   $enough
 * @var string $pointsRate
 */
$payAmount  = $payAmount ?? money($order['pay_amount']);
$balance    = $balance ?? '0.00';
$enough     = $enough ?? false;
$pointsRate = $pointsRate ?? '100';
?>
<div class="wrap breadcrumb">
    <a href="<?= url('home/index') ?>">首页</a><span>/</span>
    <a href="<?= url('order/list') ?>">我的订单</a><span>/</span><em>订单支付</em>
</div>

<div class="wrap pay-page">
    <div class="pay-card">
        <div class="pay-head">
            <h1>订单支付</h1>
            <span class="order-no">订单号：<?= e($order['order_no']) ?></span>
        </div>

        <div class="pay-amount">
            <span class="label">应付金额</span>
            <span class="value"><i>¥</i><?= money($payAmount) ?></span>
        </div>

        <div class="pay-info">
            <div><span>商品名称</span><b><?= e($order['product_name']) ?></b></div>
            <div><span>支付方式</span><b>余额支付</b></div>
            <div><span>当前余额</span><b>¥<?= money($balance) ?></b></div>
        </div>

        <?php if (!$enough): ?>
            <div class="flash flash-warning" style="margin:18px 0">
                余额不足：还差 ¥<?= money(bcsub($payAmount, $balance, 2)) ?>。
                请先在个人中心用 CUS 积分兑换余额（1 元 = <?= e($pointsRate) ?> 积分）。
            </div>
            <a class="btn btn-primary btn-lg btn-block" href="<?= url('user/exchange') ?>">去积分兑换余额</a>
        <?php else: ?>
            <form method="post" action="<?= url('pay/balance') ?>" style="margin-top:18px">
                <?= \App\Auth::csrfField() ?>
                <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                <button class="btn btn-primary btn-lg btn-block" type="submit">确认余额支付 ¥<?= money($payAmount) ?></button>
            </form>
            <p class="pay-tip">支付成功后自动分配面板信息，余额扣款不可撤销。</p>
        <?php endif; ?>

        <div class="pay-footer">
            <a href="<?= url('order/detail', ['id' => (int)$order['id']]) ?>">查看订单详情</a>
            <a href="<?= url('order/list') ?>">返回我的订单</a>
        </div>
    </div>
</div>

<style>
.pay-tip{margin-top:12px;color:#86909c;font-size:12px;text-align:center}
</style>
