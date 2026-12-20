<?php

namespace App\Controllers;

use App\Auth;
use App\Cus\CusClient;
use App\Cus\CusException;
use App\Models\Setting;
use App\Models\User;

/**
 * 前台用户认证：CUS 统一用户系统（账号直连）
 *
 * 不使用 OAuth2 跳转授权，而是直接调用：
 *   auth_register / auth_login / session_verify / user_info / auth_logout
 * 登录成功后保存 session_token，后续用户接口统一走 Authorization: Bearer。
 */
class AuthController extends BaseController
{
    /** 登录页（GET 展示 / POST 提交） */
    public function login(): void
    {
        if (Auth::check()) {
            redirect(url('order/list'));
        }

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->doLogin();
            return;
        }

        $this->renderLogin();
    }

    /** 注册页（GET 展示 / POST 提交） */
    public function register(): void
    {
        if (Auth::check()) {
            redirect(url('order/list'));
        }

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->doRegister();
            return;
        }

        $this->renderRegister();
    }

    public function logout(): void
    {
        $token = Auth::cusToken();
        if ($token !== '') {
            CusClient::logout($token);
        }
        Auth::logoutUser();
        flash_set('success', '您已安全退出');
        redirect(url('home/index'));
    }

    // ==================== 登录 ====================

    private function doLogin(): void
    {
        $this->requirePost();

        if (!CusClient::configured()) {
            $this->renderLogin('CUS 统一用户系统尚未配置，请联系管理员', (string)input('account'));
            return;
        }

        $account  = trim((string)input('account'));
        $password = (string)($_POST['password'] ?? '');
        if ($account === '' || $password === '') {
            $this->renderLogin('请输入账号和密码', $account);
            return;
        }

        try {
            $result = CusClient::login(
                $account,
                $password,
                (string)input('captcha_id'),
                (string)input('captcha')
            );

            $token = $result['token'];
            $info  = $result['user'];

            // session_verify 拿到权威用户信息（同时确认 token 可用）
            $verified = CusClient::verifySession($token);
            if ($verified !== null) {
                $info = $verified;
            }
            if (empty($info['uid'])) {
                $info = CusClient::userInfo($token);
            }
            if (empty($info['uid'])) {
                throw new CusException('CUS 未返回用户信息');
            }

            $uid  = User::upsertFromCus($info);
            $user = User::find($uid);
        } catch (CusException $e) {
            log_write('cus_login_failed', 'CUS 登录失败：' . $e->getMessage(), ['code' => $e->getBizCode()]);
            $this->renderLogin($this->loginErrorText($e), $account);
            return;
        } catch (\Throwable $e) {
            log_write('cus_login_failed', 'CUS 登录异常：' . $e->getMessage());
            $this->renderLogin('登录失败：' . $e->getMessage(), $account);
            return;
        }

        if (!$user || (int)$user['status'] !== 1) {
            CusClient::logout($token);
            log_write('cus_login_disabled', '本地账号已被禁用', ['user_id' => $uid]);
            $this->renderLogin('该账号已被本站禁用，请联系客服', $account);
            return;
        }

        Auth::loginUser($uid);
        Auth::setCusToken($token, (int)$result['expires_in']);
        User::updateLastLogin($uid);
        log_write('user_login', '用户通过 CUS 登录：' . User::displayName($user), [
            'uid'     => $uid,
            'cus_uid' => (string)$user['cus_uid'],
        ]);

        $intended = (string)($_SESSION['_intended'] ?? '');
        unset($_SESSION['_intended']);
        flash_set('success', '登录成功，欢迎回来！');
        redirect($intended !== '' ? $intended : url('order/list'));
    }

    private function loginErrorText(CusException $e): string
    {
        switch ($e->getBizCode()) {
            case 2001: return '账号或密码错误';
            case 2002: return '该 CUS 账号已被封禁：' . $e->getMessage();
            case 2003: return '邮箱尚未验证，请先到邮箱完成验证后再登录';
            case 2004: return '密码错误次数过多，账号已临时锁定，请稍后再试';
            case 2005: return '图形验证码错误或已过期，请重试';
            case 1005: return '操作过于频繁，请稍后再试';
            default:   return '登录失败：' . $e->getMessage();
        }
    }

    // ==================== 注册 ====================

    private function doRegister(): void
    {
        $this->requirePost();

        if (!CusClient::configured()) {
            $this->renderRegister('CUS 统一用户系统尚未配置，请联系管理员');
            return;
        }
        if (!CusClient::registerEnabled()) {
            $this->renderRegister('本站暂未开放注册');
            return;
        }

        $email    = trim((string)input('email'));
        $nickname = trim((string)input('nickname'));
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['password_confirm'] ?? '');

        $error = '';
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $error = '请输入正确的邮箱地址';
        } elseif (mb_strlen($nickname) < 1 || mb_strlen($nickname) > 20) {
            $error = '昵称长度需为 1 ~ 20 个字符';
        } elseif (strlen($password) < 8 || strlen($password) > 128
            || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $error = '密码需 8 ~ 128 位，且同时包含字母和数字';
        } elseif ($password !== $confirm) {
            $error = '两次输入的密码不一致';
        }
        if ($error !== '') {
            $this->renderRegister($error, $email, $nickname);
            return;
        }

        try {
            $r = CusClient::register(
                $email,
                $password,
                $nickname,
                (string)input('captcha_id'),
                (string)input('captcha')
            );
            log_write('cus_register', 'CUS 注册成功：' . $email);
            $msg = $r['need_verify']
                ? '注册成功！验证邮件已发送到 ' . $email . '，请完成邮箱验证后登录（24 小时内有效）。'
                : '注册成功，请使用新账号登录。';
            flash_set('success', $msg);
            redirect(url('auth/login'));
        } catch (CusException $e) {
            log_write('cus_register_failed', 'CUS 注册失败：' . $e->getMessage(), ['code' => $e->getBizCode()]);
            $map = [
                2006 => '该邮箱已注册，请直接登录或找回密码',
                2005 => '图形验证码错误或已过期，请重试',
                1005 => '操作过于频繁，请稍后再试',
            ];
            $this->renderRegister($map[$e->getBizCode()] ?? ('注册失败：' . $e->getMessage()), $email, $nickname);
        } catch (\Throwable $e) {
            log_write('cus_register_failed', 'CUS 注册异常：' . $e->getMessage());
            $this->renderRegister('注册失败：' . $e->getMessage(), $email, $nickname);
        }
    }

    // ==================== 渲染 ====================

    private function renderLogin(string $error = '', string $account = ''): void
    {
        [$captcha, $captchaError] = $this->fetchCaptcha();

        $this->view('auth/login', [
            'title'          => '用户登录 - ' . Setting::get('site_name'),
            'cusReady'       => CusClient::configured(),
            'registerEnabled' => CusClient::registerEnabled(),
            'error'          => $error,
            'account'        => $account,
            'captcha'        => $captcha,
            'captchaError'   => $captchaError,
        ]);
    }

    private function renderRegister(string $error = '', string $email = '', string $nickname = ''): void
    {
        [$captcha, $captchaError] = $this->fetchCaptcha();

        $this->view('auth/register', [
            'title'          => '注册账号 - ' . Setting::get('site_name'),
            'cusReady'       => CusClient::configured(),
            'registerEnabled' => CusClient::registerEnabled(),
            'error'          => $error,
            'email'          => $email,
            'nickname'       => $nickname,
            'captcha'        => $captcha,
            'captchaError'   => $captchaError,
        ]);
    }

    /**
     * 按需获取图形验证码
     * @return array{0:?array,1:string}
     */
    private function fetchCaptcha(): array
    {
        if (!CusClient::configured() || !CusClient::captchaEnabled()) {
            return [null, ''];
        }
        try {
            return [CusClient::captcha(), ''];
        } catch (\Throwable $e) {
            return [null, '验证码加载失败，请刷新页面重试'];
        }
    }
}
