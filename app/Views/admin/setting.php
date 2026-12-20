<?php
/**
 * 后台系统设置
 * @var array  $settings
 * @var bool   $pointsReady
 * @var bool   $smtpReady
 * @var bool   $mnbtReady
 * @var bool   $donateReady
 * @var bool   $cusReady
 */
$tab = (string)($_GET['tab'] ?? 'site');
$tabs = [
    'site'    => '站点设置',
    'cus'     => 'CUS 用户系统',
    'checkin' => '签到设置',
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
$mnbtNodes = $mnbtNodes ?? [];
$mnbtEditNode = $mnbtEditNode ?? null;
$mnbtNodeTableReady = $mnbtNodeTableReady ?? true;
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
        <div class="form-row"><label>ICP 备案号</label><div class="form-control"><input type="text" name="site_icp" value="<?= e($s('site_icp')) ?>" placeholder="如：京ICP备2026000000号"><small>选填，填写后显示在页脚并链接到工信部备案系统。</small></div></div>
        <div class="form-row"><label>公安联网备案号</label><div class="form-control"><input type="text" name="site_police" value="<?= e($s('site_police')) ?>" placeholder="如：京公网安备 11010502030123号"><small>选填，填写后显示在页脚并链接到全国互联网安全管理服务平台。</small></div></div>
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
            <?= $cusReady ? 'CUS 账号直连已就绪（注册 / 登录 / 会话校验）。' : 'CUS 尚未配置：请填写站点地址并开启 CUS 登录。' ?>
            用户注册、登录、找回密码全部由 <a href="https://cus.lonzrl.top" target="_blank" rel="noopener">CUS 统一用户系统</a> 完成。
        </div>
        <div class="form-row"><label>启用 CUS 登录</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="cus_switch" value="1" <?= $s('cus_switch', '1') === '1' ? 'checked' : '' ?>><span>开启</span></label>
            <label class="radio"><input type="radio" name="cus_switch" value="0" <?= $s('cus_switch', '1') !== '1' ? 'checked' : '' ?>><span>关闭（关闭后前台无法登录）</span></label>
        </div></div>
        <div class="form-row"><label>CUS 站点地址</label><div class="form-control"><input type="text" name="cus_app_url" value="<?= e($s('cus_app_url', 'https://cus.lonzrl.top')) ?>" placeholder="https://cus.lonzrl.top"><small>不要带结尾斜杠；生产环境务必使用 https://。</small></div></div>
        <div class="form-row"><label>开放注册</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="cus_register_switch" value="1" <?= $s('cus_register_switch', '1') === '1' ? 'checked' : '' ?>><span>允许前台注册 CUS 账号</span></label>
            <label class="radio"><input type="radio" name="cus_register_switch" value="0" <?= $s('cus_register_switch', '1') !== '1' ? 'checked' : '' ?>><span>关闭注册（仅允许已有账号登录）</span></label>
        </div></div>
        <div class="form-row"><label>启用积分功能（签到 / 兑换）</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="cus_points_switch" value="1" <?= $s('cus_points_switch', '1') === '1' ? 'checked' : '' ?>><span>开启（签到发积分、积分可兑换余额）</span></label>
            <label class="radio"><input type="radio" name="cus_points_switch" value="0" <?= $s('cus_points_switch', '1') !== '1' ? 'checked' : '' ?>><span>关闭</span></label>
        </div></div>
        <div class="form-row"><label>积分兑换比例</label><div class="form-control">
            <input type="text" name="cus_points_per_yuan" value="<?= e($s('cus_points_per_yuan', '100')) ?>" style="max-width:160px">
            <small>多少积分抵扣 1 元，例如 100 表示 ¥1 = 100 积分；订单按金额向上取整扣积分。</small>
        </div></div>
        <div class="form-row"><label>管理 API Token</label><div class="form-control">
            <input type="text" name="cus_admin_token" value="" placeholder="<?= $s('cus_admin_token') !== '' ? '已设置，留空不修改' : 'cus_xxxxxxxx（CUS 后台 API Token）' ?>">
            <small>仅用于服务端扣减积分，需包含 <b>points:write</b>，不会暴露给前端。</small>
        </div></div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">保存设置</button>
            <button class="btn btn-ghost" type="button" id="btnTestCus">测试登录连接</button>
            <button class="btn btn-ghost" type="button" id="btnTestCusPoints">测试积分接口</button>
        </div>
        <div class="test-result" id="cusTestResult"></div>
        <div class="test-result" id="cusPointsTestResult"></div>
    </form>

    <?php elseif ($tab === 'checkin'): ?>
    <form method="post" action="<?= url('admin/setting/save') ?>" class="form-horizontal">
        <?= $csrf ?><input type="hidden" name="group" value="checkin">
        <div class="form-row"><label>启用每日签到</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="checkin_enabled" value="1" <?= $s('checkin_enabled', '1') === '1' ? 'checked' : '' ?>><span>开启</span></label>
            <label class="radio"><input type="radio" name="checkin_enabled" value="0" <?= $s('checkin_enabled', '1') !== '1' ? 'checked' : '' ?>><span>关闭</span></label>
        </div></div>
        <div class="form-row"><label>单次签到奖励（积分）</label><div class="form-control"><input type="number" name="checkin_reward_points" min="1" max="100000" value="<?= e($s('checkin_reward_points', '10')) ?>"><small>通过 CUS 管理 API 直接发放到用户积分账户；积分需兑换为余额后才能下单。</small></div></div>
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
            <?= $mnbtReady ? 'MNBT 接口已就绪，MNBT 商品可在支付后自动开通主机。' : 'MNBT 未配置完整；配置接口与宝塔节点后即可对接上游实现主机分销自动开通。' ?>
        </div>
        <div class="form-row"><label>启用 MNBT</label><div class="form-control radio-group">
            <label class="radio"><input type="radio" name="mnbt_switch" value="1" <?= $s('mnbt_switch', '0') === '1' ? 'checked' : '' ?>><span>开启</span></label>
            <label class="radio"><input type="radio" name="mnbt_switch" value="0" <?= $s('mnbt_switch', '0') !== '1' ? 'checked' : '' ?>><span>关闭</span></label>
        </div></div>
        <div class="form-row"><label>接口地址</label><div class="form-control"><input type="text" name="mnbt_api_url" value="<?= e($s('mnbt_api_url')) ?>" placeholder="https://mnbt.example.com"><small>填写 MNBT 站点根地址即可，系统会自动拼接 /api/api.php。</small></div></div>
        <div class="form-row"><label>API 密钥 mn_key</label><div class="form-control"><input type="text" name="mnbt_key" value="" placeholder="<?= $s('mnbt_key') !== '' ? '已设置，留空不修改' : '请输入 API 密钥' ?>"><small>MNBT 系统设置中的全局 API 密钥，所有宝塔节点共用。</small></div></div>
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

    <div class="node-block">
        <div class="node-block-head">
            <div>
                <h4>宝塔节点</h4>
                <p>一个 MNBT 站点可绑定多个宝塔；每个节点填写宝塔编号 mn_bh 与调用密钥 mn_keye，商品编辑时可选择开通到哪个节点。</p>
            </div>
        </div>

        <?php if (!$mnbtNodeTableReady): ?>
            <div class="flash flash-danger" style="margin:0 22px 16px;">
                数据库尚未升级：请先访问 <b>install.php</b> 进入升级模式，系统会自动创建宝塔节点表并补全商品 / 订单字段。
            </div>
        <?php endif; ?>

        <div class="table-wrap" style="padding:0 22px">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>节点名称</th>
                        <th>宝塔编号 mn_bh</th>
                        <th>调用密钥</th>
                        <th>状态</th>
                        <th>排序</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$mnbtNodes): ?>
                    <tr><td colspan="6" class="table-empty">尚未添加宝塔节点</td></tr>
                <?php else: foreach ($mnbtNodes as $n):
                    $nid = (int)$n['id'];
                    $isLegacy = \App\Models\MnbtNode::isLegacy($n);
                ?>
                    <tr>
                        <td><b><?= e($n['name'] !== '' ? $n['name'] : ('宝塔 #' . $nid)) ?></b><?= $isLegacy ? ' <span class="badge badge-info">旧版配置</span>' : '' ?></td>
                        <td class="mono"><?= e($n['mn_bh']) ?></td>
                        <td><?= trim((string)$n['mn_keye']) !== '' ? '<span class="badge badge-ok">已设置</span>' : '<span class="badge badge-danger">未设置</span>' ?></td>
                        <td><?= (int)($n['status'] ?? 1) === 1 ? '<span class="badge badge-ok">启用</span>' : '<span class="badge">停用</span>' ?></td>
                        <td class="mono"><?= (int)($n['sort'] ?? 0) ?></td>
                        <td>
                            <?php if (!$isLegacy): ?>
                                <a class="btn btn-sm btn-ghost" href="<?= url('admin/setting/index', ['tab' => 'mnbt', 'edit' => $nid]) ?>">编辑</a>
                                <button type="button" class="btn btn-sm btn-ghost js-node-test" data-id="<?= $nid ?>">测试</button>
                                <form method="post" action="<?= url('admin/setting/mnbtNodeDelete') ?>" style="display:inline" onsubmit="return confirm('确定删除该宝塔节点？使用该节点的商品将回落到自动选择。')">
                                    <?= $csrf ?><input type="hidden" name="id" value="<?= $nid ?>">
                                    <button class="btn btn-sm btn-ghost text-danger" type="submit">删除</button>
                                </form>
                            <?php else: ?>
                                <span class="muted">保存为节点后可编辑</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($mnbtNodeTableReady): ?>
        <form method="post" action="<?= url('admin/setting/mnbtNodeSave') ?>" class="form-horizontal node-form">
            <?= $csrf ?>
            <input type="hidden" name="id" value="<?= $mnbtEditNode ? (int)$mnbtEditNode['id'] : 0 ?>">
            <div class="node-form-head"><?= $mnbtEditNode ? '编辑节点 #' . (int)$mnbtEditNode['id'] : '添加宝塔节点' ?></div>
            <div class="form-row"><label>节点名称</label><div class="form-control">
                <input type="text" name="name" maxlength="80" value="<?= e($mnbtEditNode['name'] ?? '') ?>" placeholder="例如：香港宝塔 / 默认宝塔">
            </div></div>
            <div class="form-row"><label>宝塔编号 mn_bh <em>*</em></label><div class="form-control">
                <input type="text" name="mn_bh" maxlength="64" value="<?= e($mnbtEditNode['mn_bh'] ?? '') ?>" placeholder="MNBT 后台宝塔列表中查看">
            </div></div>
            <div class="form-row"><label>调用密钥 mn_keye</label><div class="form-control">
                <input type="text" name="mn_keye" maxlength="255" value="" placeholder="<?= $mnbtEditNode && trim((string)($mnbtEditNode['mn_keye'] ?? '')) !== '' ? '已设置，留空不修改' : '请输入该宝塔的调用密钥' ?>">
                <small>每个宝塔有独立的调用密钥；编辑时留空表示不修改。</small>
            </div></div>
            <div class="form-row"><label>状态 / 排序</label><div class="form-control radio-group" style="align-items:center">
                <label class="radio"><input type="radio" name="status" value="1" <?= (int)($mnbtEditNode['status'] ?? 1) === 1 ? 'checked' : '' ?>><span>启用</span></label>
                <label class="radio"><input type="radio" name="status" value="0" <?= (int)($mnbtEditNode['status'] ?? 1) === 0 ? 'checked' : '' ?>><span>停用</span></label>
                <input type="number" name="sort" min="0" max="99999" value="<?= (int)($mnbtEditNode['sort'] ?? 0) ?>" style="width:110px;margin-left:12px" title="排序，越大越靠前">
                <small style="margin:0 0 0 8px">排序越大越靠前，自动选择时使用第一个启用节点。</small>
            </div></div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit"><?= $mnbtEditNode ? '保存节点' : '添加节点' ?></button>
                <button class="btn btn-ghost" type="button" id="btnTestNode">测试连接</button>
                <?php if ($mnbtEditNode): ?>
                    <a class="btn btn-ghost" href="<?= url('admin/setting/index', ['tab' => 'mnbt']) ?>">取消编辑</a>
                <?php endif; ?>
            </div>
            <div class="test-result" id="nodeTestResult"></div>
        </form>
        <?php endif; ?>
    </div>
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
.node-block{border-top:1px solid #eef0f4;margin-top:6px;padding-top:18px}
.node-block-head{padding:0 22px 12px}
.node-block-head h4{font-size:15px;margin:0 0 6px;color:#1d2129}
.node-block-head p{margin:0;color:#86909c;font-size:12.5px;line-height:1.7}
.node-block .data-table{font-size:13px}
.node-block .data-table td{vertical-align:middle}
.node-block .data-table .btn-sm{padding:4px 10px;font-size:12px}
.node-form{border-top:1px dashed #e5e6eb;margin-top:16px;padding-top:4px}
.node-form-head{padding:14px 22px 0;font-size:14px;font-weight:600;color:#1d2129}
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

    var cusPointsBtn = document.getElementById('btnTestCusPoints');
    if (cusPointsBtn) cusPointsBtn.addEventListener('click', function () {
        call('<?= url('admin/setting/testCusPoints') ?>', { _token: csrf }, document.getElementById('cusPointsTestResult'));
    });

    var mnbtBtn = document.getElementById('btnTestMnbt');
    if (mnbtBtn) mnbtBtn.addEventListener('click', function () {
        var form = mnbtBtn.closest('form');
        var params = { _token: csrf };
        ['mnbt_api_url','mnbt_key','mnbt_vs','mnbt_timeout','mnbt_connect_timeout'].forEach(function (n) {
            var el = form.querySelector('[name=' + n + ']');
            if (el) params[n] = el.value;
        });
        call('<?= url('admin/setting/testMnbt') ?>', params, document.getElementById('mnbtTestResult'));
    });

    var nodeForm = document.querySelector('.node-form');
    var nodeTestBtn = document.getElementById('btnTestNode');
    if (nodeTestBtn && nodeForm) nodeTestBtn.addEventListener('click', function () {
        var params = { _token: csrf };
        ['id','mn_bh','mn_keye'].forEach(function (n) {
            var el = nodeForm.querySelector('[name=' + n + ']');
            if (el) params[n === 'id' ? 'node_id' : n] = el.value;
        });
        // 节点表单测试时沿用全局表单里尚未保存的接口地址 / API 密钥
        ['mnbt_api_url','mnbt_key','mnbt_vs'].forEach(function (n) {
            var el = document.querySelector('.form-horizontal [name=' + n + ']');
            if (el) params[n] = el.value;
        });
        call('<?= url('admin/setting/testMnbt') ?>', params, document.getElementById('nodeTestResult'));
    });

    var nodeBox = document.getElementById('mnbtTestResult');
    Array.prototype.forEach.call(document.querySelectorAll('.js-node-test'), function (btn) {
        btn.addEventListener('click', function () {
            call('<?= url('admin/setting/testMnbt') ?>', { _token: csrf, node_id: btn.getAttribute('data-id') }, nodeBox);
            if (nodeBox) nodeBox.scrollIntoView({ block: 'nearest' });
        });
    });

    var mailBtn = document.getElementById('btnTestMail');
    if (mailBtn) mailBtn.addEventListener('click', function () {
        var to = (document.getElementById('mailTestTo').value || '').trim();
        if (!to) { alert('请先填写测试收件邮箱'); return; }
        call('<?= url('admin/setting/testMail') ?>', { _token: csrf, to: to }, document.getElementById('mailTestResult'));
    });
})();
</script>
