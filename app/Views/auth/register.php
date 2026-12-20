<?php
/**
 * 注册 CUS 账号
 * @var bool        $cusReady
 * @var bool        $registerEnabled
 * @var string      $error
 * @var string      $email
 * @var string      $nickname
 * @var array|null  $captcha
 * @var string      $captchaError
 */
$error           = $error ?? '';
$email           = $email ?? '';
$nickname        = $nickname ?? '';
$captcha         = $captcha ?? null;
$captchaError    = $captchaError ?? '';
$cusReady        = $cusReady ?? false;
$registerEnabled = $registerEnabled ?? true;
?>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-head">
            <h1>注册 CUS 账号</h1>
            <p>注册后需完成邮箱验证，即可登录 <?= e($siteName) ?></p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="flash flash-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($cusReady && $registerEnabled): ?>
        <form method="post" action="<?= url('auth/register') ?>" class="auth-form">
            <?= \App\Auth::csrfField() ?>
            <label>邮箱</label>
            <input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email" placeholder="用于接收验证邮件">

            <label>昵称</label>
            <input type="text" name="nickname" value="<?= e($nickname) ?>" required maxlength="20" autocomplete="nickname" placeholder="1 ~ 20 个字符">

            <label>密码</label>
            <input type="password" name="password" required minlength="8" maxlength="128" autocomplete="new-password" placeholder="8 位以上，需含字母和数字">

            <label>确认密码</label>
            <input type="password" name="password_confirm" required minlength="8" maxlength="128" autocomplete="new-password" placeholder="再次输入密码">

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

            <button class="btn btn-primary btn-block btn-lg" type="submit">注册</button>
        </form>

        <div class="auth-links">
            <a href="<?= url('auth/login') ?>">已有账号？去登录</a>
        </div>
        <?php elseif ($cusReady && !$registerEnabled): ?>
            <div class="flash flash-warning">本站暂未开放注册，请直接登录或联系管理员。</div>
            <div class="auth-links"><a href="<?= url('auth/login') ?>">返回登录</a></div>
        <?php else: ?>
            <div class="flash flash-warning">CUS 统一用户系统尚未配置，暂时无法注册。</div>
        <?php endif; ?>

        <div class="auth-foot">
            <a href="<?= url('home/index') ?>">返回首页</a>
        </div>
    </div>
</div>

<style>
.auth-form{display:flex;flex-direction:column;gap:8px;margin-top:6px}
.auth-form label{font-size:13px;color:#4e5969;margin-top:8px}
.auth-form input[type=text],.auth-form input[type=email],.auth-form input[type=password]{width:100%;padding:11px 12px;border:1px solid #d9dde5;border-radius:8px;font-size:14px;background:#fff}
.auth-form input:focus{border-color:#1668dc;outline:none;box-shadow:0 0 0 3px rgba(22,104,220,.12)}
.auth-form .btn{margin-top:16px}
.captcha-row{display:flex;gap:10px;align-items:center}
.captcha-row input{flex:1}
.captcha-row img{height:42px;border-radius:6px;cursor:pointer;border:1px solid #e5e6eb}
.auth-links{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:16px;font-size:13px}
.auth-links a{color:#1668dc}
</style>
