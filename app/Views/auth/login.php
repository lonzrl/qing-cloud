<?php
/**
 * 用户登录（CUS 账号直连）
 * @var bool        $cusReady
 * @var bool        $registerEnabled
 * @var string      $error
 * @var string      $account
 * @var array|null  $captcha
 * @var string      $captchaError
 */
$error          = $error ?? '';
$account        = $account ?? '';
$captcha        = $captcha ?? null;
$captchaError   = $captchaError ?? '';
$cusReady       = $cusReady ?? false;
$registerEnabled = $registerEnabled ?? true;
$cusHome        = \App\Cus\CusClient::config()['base'];
?>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-head">
            <h1>登录 <?= e($siteName) ?></h1>
            <p>使用 <b>CUS 统一通行证</b> 账号登录，全站通用</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="flash flash-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($cusReady): ?>
        <form method="post" action="<?= url('auth/login') ?>" class="auth-form">
            <?= \App\Auth::csrfField() ?>
            <label>邮箱 / 用户名</label>
            <input type="text" name="account" value="<?= e($account) ?>" required autocomplete="username" placeholder="CUS 邮箱或用户名">

            <label>密码</label>
            <input type="password" name="password" required autocomplete="current-password" placeholder="CUS 登录密码">

            <?php if ($captcha !== null): ?>
                <label>图形验证码</label>
                <div class="captcha-row">
                    <input type="text" name="captcha" required maxlength="10" autocomplete="off" placeholder="请输入图中字符">
                    <input type="hidden" name="captcha_id" value="<?= e($captcha['id']) ?>">
                    <img src="<?= e($captcha['image']) ?>" alt="验证码" title="点击刷新"
                         onclick="location.reload()">
                </div>
            <?php elseif ($captchaError !== ''): ?>
                <div class="flash flash-warning" style="margin:0 0 12px"><?= e($captchaError) ?></div>
            <?php endif; ?>

            <button class="btn btn-primary btn-block btn-lg" type="submit">登录</button>
        </form>

        <div class="auth-links">
            <?php if ($registerEnabled): ?>
                <a href="<?= url('auth/register') ?>">注册 CUS 账号</a>
            <?php endif; ?>
            <a href="<?= e($cusHome) ?>" target="_blank" rel="noopener">找回密码 / CUS 用户中心</a>
        </div>
        <?php else: ?>
            <div class="flash flash-warning">
                CUS 统一用户系统尚未配置，暂时无法登录。<br>
                管理员请前往 <b>后台 → 系统设置 → CUS 用户系统</b> 填写站点地址。
            </div>
        <?php endif; ?>

        <div class="auth-foot">
            <a href="<?= url('home/index') ?>">返回首页</a>
        </div>
    </div>
</div>

<style>
.auth-form{display:flex;flex-direction:column;gap:8px;margin-top:6px}
.auth-form label{font-size:13px;color:#4e5969;margin-top:8px}
.auth-form input[type=text],.auth-form input[type=password]{width:100%;padding:11px 12px;border:1px solid #d9dde5;border-radius:8px;font-size:14px;background:#fff}
.auth-form input:focus{border-color:#1668dc;outline:none;box-shadow:0 0 0 3px rgba(22,104,220,.12)}
.auth-form .btn{margin-top:16px}
.captcha-row{display:flex;gap:10px;align-items:center}
.captcha-row input{flex:1}
.captcha-row img{height:42px;border-radius:6px;cursor:pointer;border:1px solid #e5e6eb}
.auth-links{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:16px;font-size:13px}
.auth-links a{color:#1668dc}
</style>
