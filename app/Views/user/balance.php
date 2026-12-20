<?php
/**
 * 我的余额
 * @var string $balance
 * @var array  $logs
 * @var int    $logTotal
 * @var int    $page
 * @var array  $balanceStats
 * @var bool   $redeemEnabled
 */
$typeMap = [
    'redeem'  => ['兑换码充值', 'in'],
    'admin'   => ['管理员调整', 'in'],
    'consume' => ['余额消费',   'out'],
    'refund'  => ['订单退还',   'in'],
    'checkin' => ['每日签到',   'in'],
    'exchange' => ['积分兑换',  'in'],
];
$checkin    = $checkin ?? ['enabled' => false, 'checked' => false, 'reward' => 10, 'streak' => 0, 'days' => 0, 'total' => 0, 'adminReady' => false];
$profileUser  = $profileUser ?? $__auth_user;
$profileReady = $profileReady ?? false;
$profileError = $profileError ?? '';
$cusPoints    = $cusPoints ?? null;
$cusHome      = $cusHome ?? 'https://cus.lonzrl.top';
$totalPages = $perPage > 0 ? (int)ceil($logTotal / $perPage) : 1;
?>
<div class="wrap breadcrumb">
    <a href="<?= url('home/index') ?>">首页</a><span>/</span>
    <a href="<?= url('order/list') ?>">我的订单</a><span>/</span><em>个人中心</em>
</div>

<div class="wrap balance-page">

    <!-- 个人资料（CUS 统一用户系统） -->
    <div class="bal-card profile-card">
        <div class="profile-main">
            <div class="profile-avatar">
                <?php if (!empty($profileUser['avatar'])): ?>
                    <img src="<?= e($profileUser['avatar']) ?>" alt="头像" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                    <span class="avatar-fallback" style="display:none"><?= e(mb_substr(\App\Models\User::displayName($profileUser), 0, 1)) ?></span>
                <?php else: ?>
                    <span class="avatar-fallback"><?= e(mb_substr(\App\Models\User::displayName($profileUser), 0, 1)) ?></span>
                <?php endif; ?>
            </div>
            <div class="profile-info">
                <h2><?= e(\App\Models\User::displayName($profileUser)) ?></h2>
                <p class="profile-uid">
                    UID：<span class="mono" id="cusUid"><?= e($profileUser['cus_uid'] ?? '') ?></span>
                    <?php if (!empty($profileUser['cus_uid'])): ?>
                        <button type="button" class="btn btn-sm btn-ghost" id="copyUid">复制</button>
                    <?php endif; ?>
                </p>
                <p class="profile-meta">
                    CUS 积分：<b><?= $cusPoints === null ? '—' : (int)$cusPoints ?></b>
                    <a href="#checkin">本地签到赚积分 →</a>
                </p>
                <p class="profile-wallet">本站余额：<b>¥<?= money($balance) ?></b></p>
            </div>
        </div>

        <?php if ($profileError !== ''): ?>
            <div class="flash flash-warning" style="margin:0 0 14px"><?= e($profileError) ?></div>
        <?php endif; ?>

        <div class="profile-forms">
            <form method="post" action="<?= url('user/profile') ?>" class="profile-form">
                <?= \App\Auth::csrfField() ?>
                <label>昵称</label>
                <div class="profile-form-row">
                    <input type="text" name="nickname" maxlength="20" required
                           value="<?= e($profileUser['nickname'] ?? '') ?>"
                           placeholder="1 ~ 20 个字符" <?= $profileReady ? '' : 'disabled' ?>>
                    <button class="btn btn-primary" type="submit" <?= $profileReady ? '' : 'disabled' ?>>保存昵称</button>
                </div>
                <small>昵称同步到 CUS 统一账号，全站通用。</small>
            </form>

            <form method="post" action="<?= url('user/avatar') ?>" enctype="multipart/form-data" class="profile-form">
                <?= \App\Auth::csrfField() ?>
                <label>头像</label>
                <div class="profile-form-row">
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required <?= $profileReady ? '' : 'disabled' ?>>
                    <button class="btn btn-primary" type="submit" <?= $profileReady ? '' : 'disabled' ?>>上传头像</button>
                </div>
                <small>JPG / PNG / WebP，≤5MB；CUS 会自动裁剪为 512×512。</small>
            </form>
        </div>
    </div>

    <!-- 积分兑换入口 -->
    <div class="bal-card points-entry-card">
        <div>
            <h2>积分兑换余额</h2>
            <p class="points-entry-sub">CUS 积分 <b><?= $cusPoints === null ? '—' : (int)$cusPoints ?></b> · 当前余额 <b>¥<?= money($balance) ?></b> · 1 元 = <?= e(\App\Cus\CusClient::pointsPerYuan()) ?> 积分</p>
        </div>
        <div class="points-entry-actions">
            <a class="btn btn-outline" href="#checkin">去签到</a>
            <a class="btn btn-primary" href="<?= url('user/exchange') ?>">去兑换</a>
        </div>
    </div>

    <!-- 余额总览 -->
    <div class="bal-hero">
        <div class="bal-hero-main">
            <span class="bal-label">账户可用余额</span>
            <div class="bal-amount"><i>¥</i><?= money($balance) ?></div>
            <p class="bal-tip">余额可用于下单支付订单金额，余额充足时即时自动发货。</p>
        </div>
        <div class="bal-hero-stats">
            <div class="bh-stat">
                <span>累计充值</span>
                <b>¥<?= money($balanceStats['recharged_total']) ?></b>
            </div>
            <div class="bh-stat">
                <span>累计消费</span>
                <b>¥<?= money($balanceStats['consumed_total']) ?></b>
            </div>
            <div class="bh-stat">
                <span>累计退还</span>
                <b>¥<?= money($balanceStats['refunded_total']) ?></b>
            </div>
        </div>
    </div>

    <!-- 每日签到 -->
    <div class="bal-card" id="checkin">
        <div class="bal-card-head">
            <h2>每日签到</h2>
            <span class="bal-card-note">
                连续签到 <b><?= (int)$checkin['streak'] ?></b> 天 · 累计 <?= (int)$checkin['days'] ?> 天
                · 累计 <?= (int)$checkin['total'] ?> 积分
            </span>
        </div>

        <?php if ($checkin['enabled']): ?>
            <div class="checkin-row">
                <div class="checkin-info">
                    <p class="checkin-title">每天签到可领取 <b><?= (int)$checkin['reward'] ?> 积分</b></p>
                    <p class="checkin-sub">积分通过 CUS 管理接口发放到你的积分账户，可在 <a href="<?= url('user/exchange') ?>">积分兑换</a> 换成本站余额后支付订单。每日 00:00 重置。</p>
                </div>
                <button type="button" class="btn btn-primary" id="checkinBtn"
                        <?= $checkin['checked'] ? 'disabled' : '' ?>>
                    <?= $checkin['checked'] ? '今日已签到' : '立即签到' ?>
                </button>
            </div>
            <div class="redeem-result" id="checkinResult" hidden></div>
        <?php else: ?>
            <div class="flash flash-warning">签到功能当前已关闭。</div>
        <?php endif; ?>
    </div>

    <!-- 兑换码 -->
    <div class="bal-card">
        <div class="bal-card-head">
            <h2>兑换码充值</h2>
            <span class="bal-card-note">输入兑换码即可将面额充入账户余额</span>
        </div>

        <?php if ($redeemEnabled): ?>
            <form class="redeem-form" id="redeemForm" autocomplete="off">
                <input type="hidden" name="_token" value="<?= e($__csrf) ?>">
                <input type="text" name="code" id="redeemCode" class="redeem-input"
                       placeholder="请输入兑换码，如 LY7K9M2X4TP9Q8"
                       maxlength="20" spellcheck="false" autocapitalize="characters">
                <button type="submit" class="btn btn-primary" id="redeemBtn">立即兑换</button>
            </form>
            <div class="redeem-result" id="redeemResult" hidden></div>
            <p class="redeem-help">
                兑换码不区分大小写，共 14 位（以 <b>LY</b> 开头）。
                兑换成功后余额立即到账，可在下方明细中查看记录。
            </p>
        <?php else: ?>
            <div class="flash flash-warning">兑换功能当前已关闭，如需充值请联系客服。</div>
        <?php endif; ?>
    </div>

    <!-- 余额明细 -->
    <div class="bal-card">
        <div class="bal-card-head">
            <h2>余额明细</h2>
            <span class="bal-card-note">共 <?= (int)$logTotal ?> 条记录</span>
        </div>

        <?php if (empty($logs)): ?>
            <div class="bal-empty">
                <div class="bal-empty-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 8v11a2 2 0 01-2 2H5a2 2 0 01-2-2V8M2 8h20l-2-4H4L2 8zM10 12h4"/></svg>
                </div>
                <p>暂无余额变动记录</p>
                <span>使用兑换码充值后，记录会出现在这里</span>
            </div>
        <?php else: ?>
            <div class="bal-table-wrap">
                <table class="bal-table">
                    <thead>
                        <tr>
                            <th>时间</th>
                            <th>类型</th>
                            <th>说明</th>
                            <th class="ta-r">变动金额</th>
                            <th class="ta-r">变动后余额</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($logs as $log):
                        $t = $typeMap[$log['type']] ?? [$log['type'], 'in'];
                        $isIn = $t[1] === 'in';
                    ?>
                        <tr>
                            <td class="bal-time"><?= e($log['created_at']) ?></td>
                            <td>
                                <span class="bal-tag bal-tag-<?= $isIn ? 'in' : 'out' ?>">
                                    <?= e($t[0]) ?>
                                </span>
                            </td>
                            <td class="bal-remark"><?= e($log['remark'] ?: '—') ?></td>
                            <td class="ta-r <?= $isIn ? 'txt-in' : 'txt-out' ?>">
                                <?= $isIn ? '+' : '' ?><?= money($log['change']) ?>
                            </td>
                            <td class="ta-r bal-after">¥<?= money($log['after']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
            <div class="bal-pager">
                <?php if ($page > 1): ?>
                    <a class="btn btn-ghost btn-sm" href="<?= url('user/balance', ['page' => $page - 1]) ?>">上一页</a>
                <?php else: ?>
                    <span class="btn btn-ghost btn-sm disabled">上一页</span>
                <?php endif; ?>

                <span class="bal-pager-info">第 <?= (int)$page ?> / <?= $totalPages ?> 页</span>

                <?php if ($page < $totalPages): ?>
                    <a class="btn btn-ghost btn-sm" href="<?= url('user/balance', ['page' => $page + 1]) ?>">下一页</a>
                <?php else: ?>
                    <span class="btn btn-ghost btn-sm disabled">下一页</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="bal-actions">
        <a class="btn btn-ghost" href="<?= url('order/list') ?>">我的订单</a>
        <a class="btn btn-ghost" href="<?= url('product/list') ?>">去购物</a>
    </div>
</div>

<?php if ($redeemEnabled): ?>
<script>
(function () {
    var form   = document.getElementById('redeemForm');
    if (!form) return;
    var input  = document.getElementById('redeemCode');
    var btn    = document.getElementById('redeemBtn');
    var result = document.getElementById('redeemResult');

    function show(type, msg) {
        result.hidden = false;
        result.className = 'redeem-result flash flash-' + type;
        result.textContent = msg;
    }

    function refreshBalance(newBalance) {
        var el = document.querySelector('.bal-amount');
        if (el && newBalance) { el.innerHTML = '<i>¥</i>' + newBalance; }
        // 同步顶栏余额徽标
        document.querySelectorAll('[data-balance-slot]').forEach(function (n) {
            n.textContent = '¥' + newBalance;
        });
    }

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var code = (input.value || '').trim().toUpperCase();
        if (!code) { show('warning', '请输入兑换码'); return; }

        btn.disabled = true;
        btn.textContent = '兑换中...';

        var body = new URLSearchParams();
        body.append('_token', form.querySelector('[name=_token]').value);
        body.append('code', code);

        fetch('<?= url('user/redeem') ?>', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        })
        .then(function (r) { return r.json().then(function (d) { return { status: r.status, data: d }; }); })
        .then(function (res) {
            if (res.data && res.data.code === 0) {
                show('success', res.data.msg + '（当前余额 ¥' + res.data.balance + '）');
                input.value = '';
                refreshBalance(res.data.balance);
                setTimeout(function () { location.reload(); }, 1400);
            } else {
                show('danger', (res.data && res.data.msg) || '兑换失败，请稍后重试');
            }
        })
        .catch(function () { show('danger', '网络异常，请稍后重试'); })
        .finally(function () {
            btn.disabled = false;
            btn.textContent = '立即兑换';
        });
    });

    // 输入自动转大写
    input.addEventListener('input', function () {
        var p = input.selectionStart;
        input.value = input.value.toUpperCase();
        input.setSelectionRange(p, p);
    });
})();
</script>
<?php endif; ?>

<?php if (!empty($checkin['enabled'])): ?>
<style>
.checkin-row{display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap}
.checkin-title{margin:0 0 6px;font-size:15px}
.checkin-sub{margin:0;color:#8c8c8c;font-size:13px}
</style>
<script>
(function () {
    var btn = document.getElementById('checkinBtn');
    if (!btn) return;
    var result = document.getElementById('checkinResult');

    function show(type, msg) {
        result.hidden = false;
        result.className = 'redeem-result flash flash-' + type;
        result.textContent = msg;
    }

    btn.addEventListener('click', function () {
        btn.disabled = true;
        var body = new URLSearchParams();
        body.append('_token', '<?= e($__csrf) ?>');

        fetch('<?= url('user/checkin') ?>', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        })
        .then(function (r) { return r.json().then(function (d) { return { status: r.status, data: d }; }); })
        .then(function (res) {
            if (res.data && res.data.code === 0) {
                show('success', res.data.msg + (res.data.cus_points !== null ? '（当前积分 ' + res.data.cus_points + '）' : ''));
                btn.textContent = '今日已签到';
                setTimeout(function () { location.reload(); }, 1200);
            } else {
                show('danger', (res.data && res.data.msg) || '签到失败，请稍后重试');
                btn.disabled = false;
            }
        })
        .catch(function () {
            show('danger', '网络异常，请稍后重试');
            btn.disabled = false;
        });
    });
})();
</script>
<?php endif; ?>

<style>
.profile-card{padding:22px}
.profile-main{display:flex;gap:18px;align-items:center;flex-wrap:wrap}
.profile-avatar{width:84px;height:84px;border-radius:50%;overflow:hidden;flex:0 0 84px;background:#eef4ff;display:flex;align-items:center;justify-content:center}
.profile-avatar img{width:100%;height:100%;object-fit:cover}
.avatar-fallback{display:flex;align-items:center;justify-content:center;width:100%;height:100%;font-size:30px;font-weight:700;color:#1668dc}
.profile-info h2{margin:0 0 8px;font-size:20px}
.profile-uid{margin:0 0 8px;color:#4e5969;font-size:13px;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.profile-meta{margin:0 0 6px;color:#86909c;font-size:13px}
.profile-meta a{color:#1668dc;margin-left:8px}
.profile-wallet{margin:0;color:#4e5969;font-size:13px}
.profile-forms{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:18px;padding-top:18px;border-top:1px dashed #e5e6eb}
.profile-form label{display:block;font-size:13px;color:#4e5969;margin-bottom:8px}
.profile-form-row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.profile-form-row input[type=text],.profile-form-row input[type=file]{flex:1;min-width:160px;padding:8px 10px;border:1px solid #d9dde5;border-radius:8px;font-size:13px}
.profile-form small{display:block;color:#86909c;font-size:12px;margin-top:6px}
@media(max-width:760px){.profile-forms{grid-template-columns:1fr}}
</style>
<script>
(function () {
    var btn = document.getElementById('copyUid');
    var el  = document.getElementById('cusUid');
    if (!btn || !el) return;
    btn.addEventListener('click', function () {
        var text = el.textContent.trim();
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(function () { btn.textContent = '已复制'; });
        } else {
            var r = document.createRange();
            r.selectNodeContents(el);
            var sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(r);
            document.execCommand('copy');
            btn.textContent = '已复制';
        }
    });
})();
</script>
