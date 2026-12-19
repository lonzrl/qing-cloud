<?php
/**
 * 用户登录（CUS 统一用户系统）
 * @var bool   $cusReady
 * @var string $error
 */
$error    = $error ?? '';
$cusReady = $cusReady ?? false;
?>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-head">
            <h1>登录 <?= e($siteName) ?></h1>
            <p>本站已接入 <b>CUS 统一用户系统</b>，注册、登录与找回密码均由通行证完成</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="flash flash-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($cusReady): ?>
            <a class="btn btn-primary btn-block btn-lg" href="<?= url('auth/login') ?>">使用 CUS 账号登录</a>
            <p class="auth-tip" style="margin-top:16px;color:#8c8c8c;font-size:13px;line-height:1.8;">
                点击后跳转到 CUS 授权页，同意授权即可自动返回本站并完成登录。<br>
                首次登录会自动创建本站账号，余额与优惠券从 0 开始。
            </p>
        <?php else: ?>
            <div class="flash flash-warning">
                CUS 统一用户系统尚未配置，暂时无法登录。<br>
                管理员请前往 <b>后台 → 系统设置 → CUS 用户系统</b> 填写站点地址、client_id 与 client_secret。
            </div>
        <?php endif; ?>

        <div class="auth-foot">
            <a href="<?= url('home/index') ?>">返回首页</a>
        </div>
    </div>
</div>
