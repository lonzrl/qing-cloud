<?php
/**
 * 收银台：CUS 积分支付 / 捐赠扫码 / 演示支付
 * @var array $order
 * @var string $channel
 * @var int|null $pointsRequired
 * @var int|null $pointsBalance
 * @var string $pointsPerYuan
 * @var bool $pointsReady
 * @var string $error
 * @var bool $demoEnabled
 * @var string $donateQrAli
 * @var string $donateQrWechat
 * @var string $donateDesc
 */
$isDonate = $channel === 'donate';
$pointsRequired = (int)($pointsRequired ?? 0);
$pointsBalance  = $pointsBalance === null ? null : (int)$pointsBalance;
$insufficient   = $pointsBalance !== null && $pointsBalance < $pointsRequired;

$switches = [['points', 'CUS 积分支付']];
if (\App\Models\Setting::donateReady()) {
    $switches[] = ['donate', '捐赠扫码'];
}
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
            <span class="value"><i>¥</i><?= money($order['amount']) ?></span>
        </div>

        <div class="pay-info">
            <div><span>商品名称</span><b><?= e($order['product_name']) ?></b></div>
            <div><span>支付方式</span><b><?= $isDonate ? '捐赠扫码（人工核验）' : 'CUS 积分支付' ?></b></div>
            <div><span>订单状态</span>
                <b class="status-<?= status_class((int)$order['status']) ?>"><?= status_text((int)$order['status']) ?></b>
            </div>
        </div>

        <?php if (count($switches) > 1): ?>
        <div class="pay-channel-switch">
            <?php foreach ($switches as [$c, $label]): ?>
                <a class="<?= $c === $channel ? 'on' : '' ?>" href="<?= url('order/pay', ['id' => (int)$order['id'], 'channel' => $c]) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="flash flash-danger" style="margin:18px 0"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if (!$isDonate): ?>
        <div class="points-pay-area">
            <div class="points-pay-head">
                <div>
                    <span class="points-pay-label">本单需支付积分</span>
                    <div class="points-pay-value"><?= $pointsRequired ?> <small>积分</small></div>
                </div>
                <div class="points-pay-balance">
                    <span>我的积分</span>
                    <b><?= $pointsBalance === null ? '—' : $pointsBalance ?></b>
                </div>
            </div>

            <p class="points-pay-rate">
                兑换比例：<b>1 元 = <?= e($pointsPerYuan) ?> 积分</b>
                <?php if ($pointsBalance !== null): ?>
                    ，支付后剩余约 <b><?= max(0, $pointsBalance - $pointsRequired) ?></b> 积分
                <?php endif; ?>
            </p>

            <?php if ($insufficient): ?>
                <div class="flash flash-warning" style="margin:14px 0">
                    积分不足：还差 <?= $pointsRequired - $pointsBalance ?> 积分。请先到 CUS 获取积分后再来支付。
                </div>
            <?php endif; ?>

            <form method="post" action="<?= url('pay/points') ?>" class="points-pay-form">
                <?= \App\Auth::csrfField() ?>
                <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                <button class="btn btn-primary btn-lg" type="submit"
                        <?= ($error !== '' || !$pointsReady || $pointsBalance === null || $insufficient) ? 'disabled' : '' ?>>
                    确认支付 <?= $pointsRequired ?> 积分
                </button>
            </form>

            <p class="points-pay-tip">
                点击支付后将从你的 CUS 积分账户扣除，<b>扣除成功即自动发货且不可撤销</b>。
                如积分不足，请前往 CUS 用户中心获取积分后刷新本页。
            </p>
        </div>
        <?php endif; ?>

        <?php if ($isDonate): ?>
            <div class="qr-area donate-pay-area">
                <?php if (trim((string)($donateDesc ?? '')) !== ''): ?>
                <p class="dm-desc" style="margin-bottom:14px"><?= nl2br(e($donateDesc)) ?></p>
                <?php endif; ?>
                <div class="dm-qr-grid">
                    <?php if (!empty($donateQrAli)): ?>
                    <figure class="dm-qr">
                        <img src="<?= e(base_url($donateQrAli)) ?>" alt="支付宝收款码">
                        <figcaption>支付宝</figcaption>
                    </figure>
                    <?php endif; ?>
                    <?php if (!empty($donateQrWechat)): ?>
                    <figure class="dm-qr">
                        <img src="<?= e(base_url($donateQrWechat)) ?>" alt="微信收款码">
                        <figcaption>微信</figcaption>
                    </figure>
                    <?php endif; ?>
                </div>
                <p class="qr-tip">请使用支付宝 / 微信「扫一扫」识别上方收款码，按订单金额 <b>¥<?= money($order['amount']) ?></b> 付款</p>
                <p class="qr-tip-m">手机付款：长按或截图保存收款码，打开对应 App「扫一扫」从相册识别付款。</p>

                <?php if ((int)($order['user_claimed'] ?? 0) === 1): ?>
                <div class="donate-claimed">
                    <b>✓ 已提交付款声明</b>
                    <?php if (!empty($order['claim_at'])): ?><span><?= e($order['claim_at']) ?></span><?php endif; ?>
                    <p>管理员核实到账后将自动发货，请留意订单状态与邮件通知。</p>
                </div>
                <?php else: ?>
                <form method="post" action="<?= url('order/claimDonate') ?>" style="margin-top:14px">
                    <?= \App\Auth::csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                    <button class="btn btn-primary btn-lg" type="submit">我已完成付款</button>
                </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($demoEnabled && !$isDonate): ?>
        <div class="demo-pay-box">
            <div class="demo-title">演示模式</div>
            <p>当前为演示环境，可点击下方按钮模拟「支付成功」，用于完整验证
               <strong>下单 → 支付 → 自动发货 → 查看面板信息</strong> 全流程。</p>
            <a class="btn btn-warn" href="<?= url('pay/demo', ['out_trade_no' => $order['order_no']]) ?>">
                模拟支付成功（仅演示用）
            </a>
        </div>
        <?php endif; ?>

        <div class="pay-footer">
            <a href="<?= url('order/detail', ['id' => (int)$order['id']]) ?>">查看订单详情</a>
            <a href="<?= url('order/list') ?>">返回我的订单</a>
        </div>
    </div>
</div>

<style>
.points-pay-area{padding:22px 0 4px}
.points-pay-head{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;flex-wrap:wrap}
.points-pay-label{color:#86909c;font-size:13px}
.points-pay-value{font-size:34px;font-weight:700;color:#1668dc;line-height:1.2}
.points-pay-value small{font-size:14px;font-weight:400;color:#86909c}
.points-pay-balance{text-align:right;color:#86909c;font-size:13px}
.points-pay-balance b{display:block;font-size:20px;color:#1d2129;margin-top:4px}
.points-pay-rate{margin:10px 0 0;color:#4e5969;font-size:13px}
.points-pay-form{margin-top:18px}
.points-pay-form .btn[disabled]{opacity:.55;cursor:not-allowed}
.points-pay-tip{margin-top:14px;color:#86909c;font-size:12px;line-height:1.8}
</style>
