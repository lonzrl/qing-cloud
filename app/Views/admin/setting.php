<?php
/**
 * 后台系统设置
 * @var array  $settings
 * @var bool   $alipayReady
 * @var bool   $yipayReady
 * @var bool   $smtpReady
 * @var bool   $mnbtReady
 * @var bool   $donateReady
 * @var bool   $cusReady
 * @var string $cusCallback
 * @var string $suggestNotify
 * @var string $suggestReturn
 * @var string $yipaySuggestNotify
 * @var string $yipaySuggestReturn
 */
$tab = (string)($_GET['tab'] ?? 'site');
$tabs = [
    'site'    => '站点设置',
    'cus'     => 'CUS 用户系统',
    'checkin' => '签到设置',
    'alipay'  => '支付宝',
    'yipay'   => '易支付',
    'donate'  => '捐赠收款',
    'mail'    => '邮件服务',
    'mnbt'    => 'MNBT 对接',
];
if (!isset($tabs[$tab])) {
    $tab = 'site';
}
$s = function (string $k, string $d = '') use ($settings): string {
    return (string)($settings[$k] ?? $d);
};
$csrf = \App\Auth::csrfField();
?>
<div class="card">
    <div class="card-head"><h3>系统设置</h3></div>

    <div class="tabs">
        <?php foreach ($tabs as $k => $label): ?>
            <a class="tab<?= $tab === $k ? ' active' : '' ?>" href="<?= url('admin/setting/index', ['tab' => $k]) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if ($tab === 'site'): ?>
    <form method="post" action="<?= url('admin/setting/save') ?>" class="form-horizontal">
        <?= $csrf ?><input type="hidden" name="group" value="site">
        <div class="form-row"><label>站点名称</label><div class="form-control"><input type="text" name="site_name" value="<?= e($s('site_name', '晴云')) ?>"></div></div>
        <div class="form-row"><label>副标题</label><div class="form-control"><input type="text" name="site_subtitle" value="<?= e($s('site_subtitle')) ?>"></div></div>
        <div class="form-row"><label>关键词</label><div class="form-control"><input type="text" name="site_keywords" value="<?= e($s('site_keywords')) ?>"></div></div>
        <div class="form-row"><label>站点描述</label><div class="form-control"><textarea name="site_description" rows="3"><?= e($s('site_description')) ?></textarea></div></div>
        <div class="form-row"><label>ICP 备案号</label><div class="form-control"><input type="text" name="site_icp" value="<?= e($s('site_icp')) ?>"></div></div>
        <div class="form-row"><label>客服 QQ / Telegram</label><div class="form-control">
            <input type="text" name="site_contact_qq" value="<?= e($s('site_contact_qq')) ?>" placeholder="QQ">
            <input type="text" name="site_contact_tg" value="<?= e($s('site_contact_tg')) ?>" placeholder="Telegram" style="margin-top:8px">
        </div></div>
        <div class="form-row"><label>商品页提示</label><div class="form-control"><textarea name="site_notice" rows="3"><?= e($s('site_notice')) ?></textarea></div></div>
        <div class="form-row"><label>弹窗公告</label><div class="form-control"><textarea name="site_announce" rows="3"><?= e($s('site_announce')) ?></textarea><small>留空不弹窗；修改后访客会重新看到一次。</small></div></div>
        <div class="form-row"><label>订单超时（分钟）</label><div class="form-control"><input type="number" name="order_expire_min" min="1" value="<?= e($s('order_expire_min', '5')) ?>"><small>超时未支付自动关闭并释放库存。</small></div></div>
        <div class="form-row"><label>演示支付</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="demo_pay_enabled" value="1" <?= $s('demo_pay_enabled', '1') !== '0' ? 'checked' : '' ?>><span>开启（支付页显示模拟支付按钮，仅测试用）</span></label>
            <label class="radio"><input type="radio" name="demo_pay_enabled" value="0" <?= $s('demo_pay_enabled', '1') === '0' ? 'checked' : '' ?>><span>关闭（生产环境建议关闭）</span></label>
        </div></div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">保存设置</button></div>
    </form>

    <?php elseif ($tab === 'cus'): ?>
    <form method="post" action="<?= url('admin/setting/save') ?>" class="form-horizontal">
        <?= $csrf ?><input type="hidden" name="group" value="cus">
        <div class="flash <?= $cusReady ? 'flash-success' : 'flash-warning' ?>" style="margin:0 22px 16px;">
            <?= $cusReady ? 'CUS 登录已就绪。' : 'CUS 尚未配置完整：请填写站点地址、client_id、client_secret。' ?>
            用户注册、登录、找回密码全部由 <a href="https://cus.lonzrl.top" target="_blank" rel="noopener">CUS 统一用户系统</a> 完成。
        </div>
        <div class="form-row"><label>启用 CUS 登录</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="cus_switch" value="1" <?= $s('cus_switch', '1') === '1' ? 'checked' : '' ?>><span>开启</span></label>
            <label class="radio"><input type="radio" name="cus_switch" value="0" <?= $s('cus_switch', '1') !== '1' ? 'checked' : '' ?>><span>关闭（关闭后前台无法登录）</span></label>
        </div></div>
        <div class="form-row"><label>CUS 站点地址</label><div class="form-control"><input type="text" name="cus_app_url" value="<?= e($s('cus_app_url', 'https://cus.lonzrl.top')) ?>" placeholder="https://cus.lonzrl.top"><small>不要带结尾斜杠；生产环境务必使用 https://。</small></div></div>
        <div class="form-row"><label>client_id</label><div class="form-control"><input type="text" name="cus_client_id" value="<?= e($s('cus_client_id')) ?>"><small>在 CUS 后台「OAuth 应用」中创建后获得。</small></div></div>
        <div class="form-row"><label>client_secret</label><div class="form-control"><input type="text" name="cus_client_secret" value="" placeholder="<?= $s('cus_client_secret') !== '' ? '已设置，留空不修改' : '请输入 client_secret' ?>"><small>留空表示不修改已保存的密钥。</small></div></div>
        <div class="form-row"><label>授权 scope</label><div class="form-control"><input type="text" name="cus_scope" value="<?= e($s('cus_scope', 'user:read user:email')) ?>"><small>建议：user:read user:email（需要邮箱发信时务必包含 user:email）。</small></div></div>
        <div class="form-row"><label>回调地址</label><div class="form-control">
            <input type="text" readonly value="<?= e($cusCallback) ?>" onclick="this.select()">
            <small>请把该地址完整登记到 CUS 的 OAuth 应用 redirect_uri 白名单（必须完全一致）。</small>
        </div></div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">保存设置</button>
            <button class="btn btn-ghost" type="button" id="btnTestCus">测试连接</button>
        </div>
        <div class="test-result" id="cusTestResult"></div>
    </form>

    <?php elseif ($tab === 'checkin'): ?>
    <form method="post" action="<?= url('admin/setting/save') ?>" class="form-horizontal">
        <?= $csrf ?><input type="hidden" name="group" value="checkin">
        <div class="form-row"><label>启用每日签到</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="checkin_enabled" value="1" <?= $s('checkin_enabled', '1') === '1' ? 'checked' : '' ?>><span>开启</span></label>
            <label class="radio"><input type="radio" name="checkin_enabled" value="0" <?= $s('checkin_enabled', '1') !== '1' ? 'checked' : '' ?>><span>关闭</span></label>
        </div></div>
        <div class="form-row"><label>单次签到奖励（元）</label><div class="form-control"><input type="text" name="checkin_reward" value="<?= e($s('checkin_reward', '0.10')) ?>"><small>奖励直接进入账户余额并写余额流水；建议 0.01 ~ 5.00。</small></div></div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">保存设置</button></div>
    </form>

    <?php elseif ($tab === 'alipay'): ?>
    <form method="post" action="<?= url('admin/setting/save') ?>" class="form-horizontal">
        <?= $csrf ?><input type="hidden" name="group" value="alipay">
        <div class="flash <?= $alipayReady ? 'flash-success' : 'flash-warning' ?>" style="margin:0 22px 16px;">
            <?= $alipayReady ? '支付宝接口已配置。' : '支付宝接口未配置；可只使用易支付 / 捐赠通道。' ?>
        </div>
        <div class="form-row"><label>支付模式</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="alipay_mode" value="qr" <?= $s('alipay_mode', 'qr') !== 'page' ? 'checked' : '' ?>><span>当面付（扫码）</span></label>
            <label class="radio"><input type="radio" name="alipay_mode" value="page" <?= $s('alipay_mode', 'qr') === 'page' ? 'checked' : '' ?>><span>电脑网站支付（跳转）</span></label>
        </div></div>
        <div class="form-row"><label>APPID</label><div class="form-control"><input type="text" name="alipay_app_id" value="<?= e($s('alipay_app_id')) ?>"></div></div>
        <div class="form-row"><label>应用私钥</label><div class="form-control"><textarea name="alipay_private_key" rows="4" placeholder="留空不修改"><?= e($s('alipay_private_key')) ?></textarea></div></div>
        <div class="form-row"><label>支付宝公钥</label><div class="form-control"><textarea name="alipay_public_key" rows="4" placeholder="留空不修改"><?= e($s('alipay_public_key')) ?></textarea></div></div>
        <div class="form-row"><label>网关</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="alipay_gateway" value="sandbox" <?= $s('alipay_gateway', 'sandbox') !== 'prod' ? 'checked' : '' ?>><span>沙箱</span></label>
            <label class="radio"><input type="radio" name="alipay_gateway" value="prod" <?= $s('alipay_gateway', 'sandbox') === 'prod' ? 'checked' : '' ?>><span>生产</span></label>
        </div></div>
        <div class="form-row"><label>异步通知地址</label><div class="form-control"><input type="text" name="alipay_notify_url" value="<?= e($s('alipay_notify_url')) ?>" placeholder="<?= e($suggestNotify) ?>"><small>留空自动使用：<?= e($suggestNotify) ?></small></div></div>
        <div class="form-row"><label>同步返回地址</label><div class="form-control"><input type="text" name="alipay_return_url" value="<?= e($s('alipay_return_url')) ?>" placeholder="<?= e($suggestReturn) ?>"><small>留空自动使用：<?= e($suggestReturn) ?></small></div></div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">保存设置</button>
            <button class="btn btn-ghost" type="button" id="btnTestAlipay">测试接口</button>
        </div>
        <div class="test-result" id="alipayTestResult"></div>
    </form>

    <?php elseif ($tab === 'yipay'): ?>
    <form method="post" action="<?= url('admin/setting/save') ?>" class="form-horizontal">
        <?= $csrf ?><input type="hidden" name="group" value="yipay">
        <div class="flash <?= $yipayReady ? 'flash-success' : 'flash-warning' ?>" style="margin:0 22px 16px;">
            <?= $yipayReady ? '易支付已启用。' : '易支付未启用。' ?>
        </div>
        <div class="form-row"><label>启用易支付</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="yipay_switch" value="1" <?= $s('yipay_switch', '0') === '1' ? 'checked' : '' ?>><span>开启</span></label>
            <label class="radio"><input type="radio" name="yipay_switch" value="0" <?= $s('yipay_switch', '0') !== '1' ? 'checked' : '' ?>><span>关闭</span></label>
        </div></div>
        <div class="form-row"><label>接口地址</label><div class="form-control"><input type="text" name="yipay_api_url" value="<?= e($s('yipay_api_url')) ?>" placeholder="https://pay.example.com/"></div></div>
        <div class="form-row"><label>商户 PID</label><div class="form-control"><input type="text" name="yipay_pid" value="<?= e($s('yipay_pid')) ?>"></div></div>
        <div class="form-row"><label>商户密钥</label><div class="form-control"><input type="text" name="yipay_key" value="" placeholder="<?= $s('yipay_key') !== '' ? '已设置，留空不修改' : '请输入商户密钥' ?>"></div></div>
        <div class="form-row"><label>提交模式</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="yipay_mode" value="jump" <?= $s('yipay_mode', 'jump') !== 'api' ? 'checked' : '' ?>><span>跳转收银台</span></label>
            <label class="radio"><input type="radio" name="yipay_mode" value="api" <?= $s('yipay_mode', 'jump') === 'api' ? 'checked' : '' ?>><span>API 取码（站内展示二维码）</span></label>
        </div></div>
        <div class="form-row"><label>启用通道</label><div class="form-control radio-group">
            <?php
            $chs = array_map('trim', explode(',', $s('yipay_channels', 'alipay,wxpay')));
            foreach (['alipay' => '支付宝', 'wxpay' => '微信', 'qqpay' => 'QQ 钱包'] as $ck => $cl):
            ?>
                <label class="radio"><input type="checkbox" name="yipay_channels[]" value="<?= $ck ?>" <?= in_array($ck, $chs, true) ? 'checked' : '' ?>><span><?= $cl ?></span></label>
            <?php endforeach; ?>
        </div></div>
        <div class="form-row"><label>通知/返回地址</label><div class="form-control">
            <input type="text" name="yipay_notify_url" value="<?= e($s('yipay_notify_url')) ?>" placeholder="<?= e($yipaySuggestNotify) ?>">
            <input type="text" name="yipay_return_url" value="<?= e($s('yipay_return_url')) ?>" placeholder="<?= e($yipaySuggestReturn) ?>" style="margin-top:8px">
        </div></div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">保存设置</button></div>
    </form>

    <?php elseif ($tab === 'donate'): ?>
    <form method="post" action="<?= url('admin/setting/save') ?>" class="form-horizontal">
        <?= $csrf ?><input type="hidden" name="group" value="donate">
        <div class="form-row"><label>启用捐赠通道</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="donate_enabled" value="1" <?= $s('donate_enabled', '0') === '1' ? 'checked' : '' ?>><span>开启（需至少上传一张收款码）</span></label>
            <label class="radio"><input type="radio" name="donate_enabled" value="0" <?= $s('donate_enabled', '0') !== '1' ? 'checked' : '' ?>><span>关闭</span></label>
        </div></div>
        <div class="form-row"><label>支付说明</label><div class="form-control"><textarea name="donate_desc" rows="3"><?= e($s('donate_desc')) ?></textarea></div></div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">保存设置</button>
            <span class="c-muted"><?= $donateReady ? '通道已就绪' : '未就绪（需开启并上传收款码）' ?></span>
        </div>
    </form>

    <div class="donate-upload" style="padding:0 22px 22px;">
        <?php foreach (['ali' => ['支付宝收款码', 'qr_ali'], 'wechat' => ['微信收款码', 'qr_wechat']] as $which => $info): ?>
            <?php $path = \App\Models\Setting::donateQr($which); ?>
            <div class="donate-item" style="margin-top:16px;padding-top:16px;border-top:1px dashed #e5e6eb;">
                <b><?= $info[0] ?></b>
                <?php if ($path !== ''): ?>
                    <div style="margin:8px 0;"><img src="<?= e(base_url($path)) ?>" alt="<?= e($info[0]) ?>" style="max-width:160px;border-radius:8px;"></div>
                    <form method="post" action="<?= url('admin/setting/removeDonate') ?>" class="inline js-confirm" data-confirm="确认移除该收款码？">
                        <?= $csrf ?>
                        <input type="hidden" name="which" value="<?= $which ?>">
                        <button class="btn btn-sm btn-danger" type="submit">移除</button>
                    </form>
                <?php endif; ?>
                <form method="post" action="<?= url('admin/setting/uploadDonate') ?>" enctype="multipart/form-data" style="margin-top:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                    <?= $csrf ?>
                    <input type="hidden" name="which" value="<?= $which ?>">
                    <input type="file" name="<?= $info[1] ?>" accept="image/jpeg,image/png,image/webp" required>
                    <button class="btn btn-sm btn-ghost" type="submit">上传</button>
                    <small class="c-muted">JPG / PNG / WebP，≤2MB，≥50×50</small>
                </form>
            </div>
        <?php endforeach; ?>
    </div>

    <?php elseif ($tab === 'mail'): ?>
    <form method="post" action="<?= url('admin/setting/save') ?>" class="form-horizontal">
        <?= $csrf ?><input type="hidden" name="group" value="mail">
        <div class="flash <?= $smtpReady ? 'flash-success' : 'flash-warning' ?>" style="margin:0 22px 16px;">
            <?= $smtpReady ? '邮件服务已就绪。' : '邮件服务未配置；发货通知与到期提醒将不会发送（不影响下单与发货）。' ?>
        </div>
        <div class="form-row"><label>启用邮件服务</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="smtp_enabled" value="1" <?= $s('smtp_enabled', '0') === '1' ? 'checked' : '' ?>><span>开启</span></label>
            <label class="radio"><input type="radio" name="smtp_enabled" value="0" <?= $s('smtp_enabled', '0') !== '1' ? 'checked' : '' ?>><span>关闭</span></label>
        </div></div>
        <div class="form-row"><label>SMTP 服务器</label><div class="form-control"><input type="text" name="smtp_host" value="<?= e($s('smtp_host')) ?>" placeholder="smtp.qq.com"></div></div>
        <div class="form-row"><label>端口 / 加密</label><div class="form-control">
            <input type="number" name="smtp_port" value="<?= e($s('smtp_port', '465')) ?>" style="width:120px">
            <select name="smtp_encryption" style="width:120px;margin-left:8px">
                <?php foreach (['ssl' => 'SSL', 'tls' => 'TLS', 'none' => '无'] as $ek => $el): ?>
                    <option value="<?= $ek ?>"<?= $s('smtp_encryption', 'ssl') === $ek ? ' selected' : '' ?>><?= $el ?></option>
                <?php endforeach; ?>
            </select>
        </div></div>
        <div class="form-row"><label>账号</label><div class="form-control"><input type="text" name="smtp_username" value="<?= e($s('smtp_username')) ?>"></div></div>
        <div class="form-row"><label>授权码</label><div class="form-control"><input type="text" name="smtp_password" value="" placeholder="<?= $s('smtp_password') !== '' ? '已设置，留空不修改' : '请输入 SMTP 授权码' ?>"></div></div>
        <div class="form-row"><label>发件邮箱 / 名称</label><div class="form-control">
            <input type="text" name="smtp_from_email" value="<?= e($s('smtp_from_email')) ?>" placeholder="noreply@example.com">
            <input type="text" name="smtp_from_name" value="<?= e($s('smtp_from_name', $s('site_name', '晴云'))) ?>" placeholder="晴云" style="margin-top:8px">
        </div></div>
        <div class="form-row"><label>超时（秒）</label><div class="form-control"><input type="number" name="smtp_timeout" min="5" max="60" value="<?= e($s('smtp_timeout', '15')) ?>"></div></div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">保存设置</button>
            <button class="btn btn-ghost" type="button" id="btnTestMail">发送测试邮件</button>
        </div>
        <div class="test-result" id="mailTestResult"></div>
        <div class="form-row" style="padding:0 22px 18px;">
            <label>测试收件人</label>
            <div class="form-control"><input type="email" id="mailTestTo" placeholder="you@example.com"></div>
        </div>
    </form>

    <?php elseif ($tab === 'mnbt'): ?>
    <form method="post" action="<?= url('admin/setting/save') ?>" class="form-horizontal">
        <?= $csrf ?><input type="hidden" name="group" value="mnbt">
        <div class="flash <?= $mnbtReady ? 'flash-success' : 'flash-warning' ?>" style="margin:0 22px 16px;">
            <?= $mnbtReady ? 'MNBT 接口已就绪，MNBT 商品可在支付后自动开通主机。' : 'MNBT 未配置完整；配置后即可对接上游实现主机分销自动开通。' ?>
        </div>
        <div class="form-row"><label>启用 MNBT</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="mnbt_switch" value="1" <?= $s('mnbt_switch', '0') === '1' ? 'checked' : '' ?>><span>开启</span></label>
            <label class="radio"><input type="radio" name="mnbt_switch" value="0" <?= $s('mnbt_switch', '0') !== '1' ? 'checked' : '' ?>><span>关闭</span></label>
        </div></div>
        <div class="form-row"><label>接口地址</label><div class="form-control"><input type="text" name="mnbt_api_url" value="<?= e($s('mnbt_api_url')) ?>" placeholder="https://mnbt.example.com"><small>填写站点根地址即可，系统会自动拼接 /api/api.php。</small></div></div>
        <div class="form-row"><label>宝塔编号 mn_bh</label><div class="form-control"><input type="text" name="mnbt_bh" value="<?= e($s('mnbt_bh')) ?>"></div></div>
        <div class="form-row"><label>API 密钥 mn_key</label><div class="form-control"><input type="text" name="mnbt_key" value="" placeholder="<?= $s('mnbt_key') !== '' ? '已设置，留空不修改' : '请输入 API 密钥' ?>"></div></div>
        <div class="form-row"><label>调用密钥 mn_keye</label><div class="form-control"><input type="text" name="mnbt_keye" value="" placeholder="<?= $s('mnbt_keye') !== '' ? '已设置，留空不修改' : '请输入调用密钥' ?>"></div></div>
        <div class="form-row"><label>接口版本 mn_vs</label><div class="form-control"><input type="text" name="mnbt_vs" value="<?= e($s('mnbt_vs', '16')) ?>"><small>不填版本号时一般为 16；若上游版本为 1.82 请填 182。</small></div></div>
        <div class="form-row"><label>超时 / 重试</label><div class="form-control">
            <input type="number" name="mnbt_timeout" min="5" max="60" value="<?= e($s('mnbt_timeout', '15')) ?>" style="width:110px" title="请求超时">
            <input type="number" name="mnbt_connect_timeout" min="3" max="30" value="<?= e($s('mnbt_connect_timeout', '10')) ?>" style="width:110px;margin-left:8px" title="连接超时">
            <input type="number" name="mnbt_max_retry" min="0" max="10" value="<?= e($s('mnbt_max_retry', '2')) ?>" style="width:110px;margin-left:8px" title="失败重试次数">
            <small>依次为：请求超时（5~60s）、连接超时（3~30s）、失败重试次数（0~10）。</small>
        </div></div>
        <div class="form-row"><label>默认账号前缀</label><div class="form-control"><input type="text" name="mnbt_default_prefix" value="<?= e($s('mnbt_default_prefix', 'ly')) ?>"><small>商品未单独填写前缀时使用；仅字母 / 数字 / 下划线。</small></div></div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">保存设置</button>
            <button class="btn btn-ghost" type="button" id="btnTestMnbt">测试连接</button>
        </div>
        <div class="test-result" id="mnbtTestResult"></div>
    </form>
    <?php endif; ?>
</div>

<style>
.tabs{display:flex;flex-wrap:wrap;gap:8px;padding:0 22px 18px;border-bottom:1px solid #eef0f4;margin-bottom:18px}
.tab{padding:7px 14px;border-radius:8px;background:#f2f4f8;color:#4e5969;font-size:13px;text-decoration:none}
.tab.active{background:#1668dc;color:#fff}
.form-horizontal .form-row{display:flex;gap:18px;padding:12px 22px;align-items:flex-start}
.form-horizontal .form-row>label{width:150px;flex:0 0 150px;color:#4e5969;font-size:13px;padding-top:9px}
.form-horizontal .form-control{flex:1;min-width:0}
.form-horizontal .form-control input[type=text],.form-horizontal .form-control input[type=password],.form-horizontal .form-control input[type=number],.form-horizontal .form-control input[type=email],.form-horizontal .form-control textarea,.form-horizontal .form-control select{width:100%;max-width:560px;padding:9px 11px;border:1px solid #d9dde5;border-radius:8px;font-size:14px;box-sizing:border-box}
.form-horizontal .form-control small{display:block;color:#86909c;font-size:12px;margin-top:6px;line-height:1.7}
.form-horizontal .radio-group{display:flex;gap:18px;flex-wrap:wrap;padding-top:6px}
.form-horizontal .radio{display:flex;align-items:center;gap:6px;font-size:13px;color:#4e5969}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.form-actions{padding:18px 22px;display:flex;gap:10px;align-items:center}
.test-result{margin:0 22px 18px;display:none;font-size:13px;padding:10px 12px;border-radius:8px}
.test-result.show{display:block}
.mnbt-box{background:#f8fafc;border-top:1px dashed #e5e6eb;border-bottom:1px dashed #e5e6eb;margin-bottom:8px}
.ops-details{display:inline-block;margin-top:6px}
.ops-form{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
.ops-form input{padding:6px 8px;border:1px solid #d9dde5;border-radius:6px;font-size:12px;width:130px}
@media(max-width:768px){
  .form-horizontal .form-row{flex-direction:column;gap:6px}
  .form-horizontal .form-row>label{width:auto;flex:none;padding-top:0}
  .grid2{grid-template-columns:1fr}
}
</style>

<script>
(function () {
    function call(url, params, box, okSuffix) {
        box.className = 'test-result show';
        box.textContent = '请求中...';
        var body = new URLSearchParams();
        if (params) { Object.keys(params).forEach(function (k) { body.append(k, params[k]); }); }
        fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            box.className = 'test-result show ' + (d.code === 0 ? 'flash-success' : 'flash-danger');
            box.textContent = d.msg || (d.code === 0 ? '成功' : '失败');
        })
        .catch(function () {
            box.className = 'test-result show flash-danger';
            box.textContent = '请求失败，请检查网络或服务器 cURL 扩展';
        });
    }

    var csrf = '<?= \App\Auth::csrfToken() ?>';

    var cusBtn = document.getElementById('btnTestCus');
    if (cusBtn) cusBtn.addEventListener('click', function () {
        call('<?= url('admin/setting/testCus') ?>', { _token: csrf }, document.getElementById('cusTestResult'));
    });

    var alipayBtn = document.getElementById('btnTestAlipay');
    if (alipayBtn) alipayBtn.addEventListener('click', function () {
        call('<?= url('admin/setting/test') ?>', { _token: csrf }, document.getElementById('alipayTestResult'));
    });

    var mnbtBtn = document.getElementById('btnTestMnbt');
    if (mnbtBtn) mnbtBtn.addEventListener('click', function () {
        var form = mnbtBtn.closest('form');
        var params = { _token: csrf };
        ['mnbt_api_url','mnbt_bh','mnbt_key','mnbt_keye','mnbt_vs','mnbt_timeout','mnbt_connect_timeout'].forEach(function (n) {
            var el = form.querySelector('[name=' + n + ']');
            if (el) params[n] = el.value;
        });
        call('<?= url('admin/setting/testMnbt') ?>', params, document.getElementById('mnbtTestResult'));
    });

    var mailBtn = document.getElementById('btnTestMail');
    if (mailBtn) mailBtn.addEventListener('click', function () {
        var to = (document.getElementById('mailTestTo').value || '').trim();
        if (!to) { alert('请先填写测试收件邮箱'); return; }
        call('<?= url('admin/setting/testMail') ?>', { _token: csrf, to: to }, document.getElementById('mailTestResult'));
    });
})();
</script>
