<?php

namespace App\Controllers;

use App\Auth;
use App\Cus\CusClient;
use App\Models\Setting;
use App\Models\User;

/**
 * 前台用户认证：CUS 统一用户系统（OAuth2 授权码）
 *
 * 本站不保存密码、不发送验证码；登录 / 注册 / 找回密码全部由 CUS 完成，
 * 本站只维护「CUS uid → 本地用户」的映射与余额。
 */
class AuthController extends BaseController
{
    /** 授权 state 有效期（秒） */
    private const STATE_TTL = 600;

    /**
     * 发起登录：302 到 CUS 授权页
     * 未配置或刚失败时展示说明页，避免死循环跳转
     */
    public function login(): void
    {
        if (Auth::check()) {
            redirect(url('order/list'));
        }

        if (!CusClient::configured()) {
            $this->view('auth/login', [
                'title'    => '用户登录 - ' . Setting::get('site_name'),
                'cusReady' => false,
                'error'    => '',
            ]);
            return;
        }

        $state = bin2hex(random_bytes(16));
        $_SESSION['_cus_state']    = $state;
        $_SESSION['_cus_state_at'] = time();

        log_write('cus_login_start', '跳转 CUS 授权登录');
        redirect(CusClient::authorizeUrl($state));
    }

    /**
     * CUS 授权回调：校验 state → 换 token → 取资料 → 建立本地会话
     */
    public function callback(): void
    {
        if (Auth::check()) {
            redirect(url('order/list'));
        }

        $error   = '';
        $errCode = trim((string)input('error'));
        if ($errCode !== '') {
            $desc = trim((string)input('error_description'));
            $error = 'CUS 授权未完成：' . ($desc !== '' ? $desc : $errCode);
            log_write('cus_login_denied', $error);
            $this->renderLoginError($error);
            return;
        }

        $state = trim((string)input('state'));
        $saved = (string)($_SESSION['_cus_state'] ?? '');
        $savedAt = (int)($_SESSION['_cus_state_at'] ?? 0);
        unset($_SESSION['_cus_state'], $_SESSION['_cus_state_at']);

        if ($saved === '' || $state === '' || !hash_equals($saved, $state) || (time() - $savedAt) > self::STATE_TTL) {
            log_write('cus_login_bad_state', 'CUS 回调 state 校验失败');
            $this->renderLoginError('登录会话已过期或来源不可信，请重新发起登录');
            return;
        }

        $code = trim((string)input('code'));
        if ($code === '') {
            $this->renderLoginError('CUS 未返回授权码，请重新登录');
            return;
        }

        try {
            $tokenData = CusClient::exchangeCode($code);
            $token     = $tokenData['access_token'];
            $info      = CusClient::userInfo($token);
            $uid       = User::upsertFromCus($info);
        } catch (\Throwable $e) {
            log_write('cus_login_failed', 'CUS 登录失败：' . $e->getMessage());
            $this->renderLoginError('登录失败：' . $e->getMessage());
            return;
        }

        $user = User::find($uid);
        if (!$user || (int)$user['status'] !== 1) {
            log_write('cus_login_disabled', '本地账号已被禁用', ['user_id' => $uid]);
            $this->renderLoginError('该账号已被本站禁用，请联系客服');
            return;
        }

        Auth::loginUser($uid);
        Auth::setCusToken($token, (int)$tokenData['expires_in']);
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

    public function logout(): void
    {
        Auth::logoutUser();
        flash_set('success', '您已安全退出');
        redirect(url('home/index'));
    }

    /** 渲染登录说明页（失败态） */
    private function renderLoginError(string $error): void
    {
        $this->view('auth/login', [
            'title'    => '用户登录 - ' . Setting::get('site_name'),
            'cusReady' => CusClient::configured(),
            'error'    => $error,
        ]);
    }
}
