<?php
/**
 * 积分兑换余额
 * @var string     $balance
 * @var int|null   $cusPoints
 * @var string     $rate
 * @var string     $error
 * @var int        $minPoints
 */
$cusPoints = $cusPoints ?? null;
$rate      = $rate ?? '100';
$error     = $error ?? '';
$minPoints = $minPoints ?? 100;
$maxPoints = $cusPoints === null ? null : max(0, (int)$cusPoints);
?>
<div class="wrap breadcrumb">
    <a href="<?= url('home/index') ?>">首页</a><span>/</span>
    <a href="<?= url('user/balance') ?>">个人中心</a><span>/</span><em>积分兑换</em>
</div>

<div class="wrap exchange-page">
    <div class="page-head">
        <div>
            <h1>积分兑换余额</h1>
            <p>将 CUS 积分兑换为本站余额，余额可直接用于下单支付。</p>
        </div>
        <a class="btn btn-outline" href="<?= url('user/balance') ?>">返回个人中心</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="flash flash-warning"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="exchange-grid">
        <div class="panel">
            <h2 class="panel-title">兑换</h2>

            <div class="exchange-stats">
                <div>
                    <span>可用积分</span>
                    <b><?= $cusPoints === null ? '—' : (int)$cusPoints ?></b>
                </div>
                <div>
                    <span>当前余额</span>
                    <b>¥<?= money($balance) ?></b>
                </div>
                <div>
                    <span>兑换比例</span>
                    <b>1 元 = <?= e($rate) ?> 积分</b>
                </div>
            </div>

            <form method="post" action="<?= url('user/exchange') ?>" class="exchange-form">
                <?= \App\Auth::csrfField() ?>
                <label for="pointsInput">兑换积分</label>
                <div class="exchange-input">
                    <input type="number" id="pointsInput" name="points" min="<?= (int)$minPoints ?>"
                           max="<?= $maxPoints ?? 10000000 ?>" step="1" required
                           value="<?= (int)$minPoints ?>" <?= $error !== '' ? 'disabled' : '' ?>>
                    <span>积分</span>
                </div>
                <div class="exchange-quick">
                    <?php foreach ([1, 2, 5, 10] as $yuan): ?>
                        <?php $p = (int)ceil((float)$rate * $yuan); ?>
                        <button type="button" data-points="<?= $p ?>"><?= $yuan ?> 元</button>
                    <?php endforeach; ?>
                    <?php if ($maxPoints !== null && $maxPoints >= $minPoints): ?>
                        <button type="button" data-points="<?= $maxPoints ?>">全部</button>
                    <?php endif; ?>
                </div>
                <p class="exchange-preview">预计到账：<b id="previewAmount">¥0.00</b></p>
                <button class="btn btn-primary btn-lg btn-block" type="submit"
                        <?= ($error !== '' || $cusPoints === null || $cusPoints < $minPoints) ? 'disabled' : '' ?>>
                    确认兑换
                </button>
                <p class="exchange-tip">单次最低 <?= (int)$minPoints ?> 积分；兑换成功后积分立即扣除，余额即时到账，不可撤销。</p>
            </form>
        </div>

        <aside class="panel exchange-help">
            <h2 class="panel-title">说明</h2>
            <ol>
                <li>每日签到可获得 CUS 积分。</li>
                <li>积分按 <b>1 元 = <?= e($rate) ?> 积分</b> 兑换为本站余额。</li>
                <li>兑换后的余额仅用于本站订单支付，不支持提现。</li>
                <li>下单时选择余额支付，余额不足请先兑换。</li>
            </ol>
            <a class="btn btn-outline btn-block" href="<?= url('user/balance') ?>">去签到赚积分</a>
        </aside>
    </div>
</div>

<script>
(function () {
    var rate = <?= json_encode((float)$rate) ?>;
    var input = document.getElementById('pointsInput');
    var out = document.getElementById('previewAmount');
    if (!input || !out) return;
    function sync() {
        var n = parseInt(input.value || '0', 10) || 0;
        out.textContent = '¥' + (rate > 0 ? (n / rate).toFixed(2) : '0.00');
    }
    input.addEventListener('input', sync);
    document.querySelectorAll('[data-points]').forEach(function (b) {
        b.addEventListener('click', function () {
            input.value = b.getAttribute('data-points');
            sync();
        });
    });
    sync();
})();
</script>
