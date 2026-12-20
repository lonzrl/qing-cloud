<?php

namespace App\Cus;

use App\Models\Setting;

/**
 * CUS 统一用户系统客户端（LZR Unified ID System v1.x）
 *
 * 账号直连模式（不使用 OAuth2）：
 *   1. auth_register / auth_login 注册登录，拿到 session_token
 *   2. 之后所有用户接口走 Authorization: Bearer <session_token>
 *   3. session_verify 校验会话，user_info 读取资料
 *   4. 积分扣减使用管理 API Token（points:write）
 *
 * 文档：https://cus.lonzrl.top/docs/02-api.md
 */
class CusClient
{
    private const DEFAULT_BASE = 'https://cus.lonzrl.top';
    private const TIMEOUT      = 8;

    /** 元信息缓存（同请求内只查一次） */
    private static ?array $metaCache = null;

    /** 读取配置（后台「系统设置 → CUS 用户系统」） */
    public static function config(): array
    {
        return [
            'enabled'         => (string)Setting::get('cus_switch', '1') === '1',
            'base'            => rtrim(trim((string)Setting::get('cus_app_url', self::DEFAULT_BASE)), '/'),
            'register_enabled' => (string)Setting::get('cus_register_switch', '1') === '1',
            'admin_token'     => trim((string)Setting::get('cus_admin_token', '')),
            'points_enabled'  => (string)Setting::get('cus_points_switch', '1') === '1',
            'points_per_yuan' => self::normalizeRatio((string)Setting::get('cus_points_per_yuan', '100')),
        ];
    }

    /** 账号直连是否可用（只需启用 + 站点地址） */
    public static function configured(): bool
    {
        $c = self::config();
        return $c['enabled'] && $c['base'] !== '';
    }

    public static function registerEnabled(): bool
    {
        return self::config()['register_enabled'];
    }

    /** 积分支付是否启用 */
    public static function pointsEnabled(): bool
    {
        return self::config()['points_enabled'];
    }

    /** 积分支付是否可用（启用 + 管理 API Token + 支付比例） */
    public static function pointsReady(): bool
    {
        $c = self::config();
        return $c['enabled']
            && $c['points_enabled']
            && $c['base'] !== ''
            && $c['admin_token'] !== ''
            && bccomp($c['points_per_yuan'], '0', 2) > 0;
    }

    /** 积分兑换比例：多少积分 = 1 元 */
    public static function pointsPerYuan(): string
    {
        return self::config()['points_per_yuan'];
    }

    /** 金额换算所需积分（向上取整，最低 1 分） */
    public static function pointsForAmount(string $amount): int
    {
        $ratio = self::pointsPerYuan();
        if (bccomp($ratio, '0', 2) <= 0) {
            return 0;
        }
        $points = bcmul(number_format((float)$amount, 2, '.', ''), $ratio, 2);
        return max(1, (int)ceil((float)$points));
    }

    /** CUS 站点元信息（含 captcha_enabled） */
    public static function meta(): array
    {
        if (self::$metaCache !== null) {
            return self::$metaCache;
        }
        try {
            $res = self::get('/api/meta.php');
            self::$metaCache = (array)($res['data'] ?? []);
        } catch (\Throwable $e) {
            self::$metaCache = [];
        }
        return self::$metaCache;
    }

    /** 是否开启图形验证码（meta 拉取失败时按开启处理，避免漏传导致 2005） */
    public static function captchaEnabled(): bool
    {
        $meta = self::meta();
        if (!array_key_exists('captcha_enabled', $meta)) {
            return true;
        }
        return !empty($meta['captcha_enabled']);
    }

    /**
     * 获取图形验证码
     * @return array{id:string,image:string,expires_in:int}
     */
    public static function captcha(): array
    {
        $res = self::get('/api/captcha.php');
        $d   = (array)($res['data'] ?? []);
        if (empty($d['id']) || empty($d['image'])) {
            throw new CusException('验证码获取失败');
        }
        return [
            'id'         => (string)$d['id'],
            'image'      => (string)$d['image'],
            'expires_in' => (int)($d['expires_in'] ?? 300),
        ];
    }

    /**
     * 注册 CUS 账号
     *
     * @return array{msg:string,need_verify:bool,user:array}
     */
    public static function register(string $email, string $password, string $nickname, string $captchaId = '', string $captcha = ''): array
    {
        $body = [
            'email'    => $email,
            'password' => $password,
            'nickname' => $nickname,
        ];
        if ($captchaId !== '' && $captcha !== '') {
            $body['captcha_id'] = $captchaId;
            $body['captcha']    = $captcha;
        }
        $res  = self::post('/api/auth_register.php', $body);
        $data = (array)($res['data'] ?? []);
        return [
            'msg'         => (string)($res['msg'] ?? '注册成功'),
            'need_verify' => (bool)($data['need_verify'] ?? true),
            'user'        => (array)($data['user'] ?? []),
        ];
    }

    /**
     * 账号密码登录，返回 session_token
     *
     * @return array{token:string,expires_in:int,user:array}
     */
    public static function login(string $account, string $password, string $captchaId = '', string $captcha = ''): array
    {
        $body = [
            'account'  => $account,
            'password' => $password,
        ];
        if ($captchaId !== '' && $captcha !== '') {
            $body['captcha_id'] = $captchaId;
            $body['captcha']    = $captcha;
        }
        $res  = self::post('/api/auth_login.php', $body);
        $data = (array)($res['data'] ?? []);
        $token = (string)($data['token'] ?? '');
        if ($token === '') {
            throw new CusException('CUS 未返回 session_token');
        }
        return [
            'token'      => $token,
            'expires_in' => (int)($data['expires_in'] ?? 2592000),
            'user'       => (array)($data['user'] ?? []),
        ];
    }

    /** 校验会话（无效返回 null，不抛异常） */
    public static function verifySession(string $token): ?array
    {
        if ($token === '') {
            return null;
        }
        try {
            $res = self::get('/api/session_verify.php', [], $token);
            if (($res['code'] ?? -1) === 0 && !empty($res['data']['valid'])) {
                return (array)($res['data']['user'] ?? []);
            }
        } catch (\Throwable $e) {
            // 网络异常时按无效处理，由调用方决定是否重新登录
        }
        return null;
    }

    /** 退出 CUS 会话（尽力而为） */
    public static function logout(string $token): void
    {
        if ($token === '') {
            return;
        }
        try {
            self::post('/api/auth_logout.php', [], $token);
        } catch (\Throwable $e) {
            // 以本地会话销毁为准
        }
    }

    /**
     * 获取 CUS 用户资料
     * 使用 session_token 调用 /api/user_info.php
     */
    public static function userInfo(string $accessToken): array
    {
        $res = self::get('/api/user_info.php', [], $accessToken);
        return (array)($res['data'] ?? []);
    }

    /** 查询积分余额（session_token） */
    public static function readPoints(string $accessToken): int
    {
        if ($accessToken === '') {
            throw new CusException('缺少 CUS 授权，请重新登录');
        }
        $res = self::get('/api/user_points.php', [], $accessToken);
        return (int)($res['data']['points'] ?? 0);
    }

    /** 修改昵称（session_token） */
    public static function updateNickname(string $accessToken, string $nickname): array
    {
        $res = self::request('POST', self::config()['base'] . '/api/user_update.php', [
            'nickname' => $nickname,
        ], $accessToken, 'json');
        return (array)($res['data'] ?? []);
    }

    /**
     * 上传头像（session_token）
     * @return array{avatar_url:string,avatar_hash:string,expires_in:int}
     */
    public static function uploadAvatar(string $accessToken, string $filePath, string $fileName, string $mime): array
    {
        if (!is_file($filePath)) {
            throw new CusException('临时文件不存在');
        }
        if (class_exists('\CURLFile')) {
            $file = new \CURLFile($filePath, $mime, $fileName);
        } else {
            $file = '@' . $filePath . ';type=' . $mime;
        }
        $res = self::request('POST', self::config()['base'] . '/api/user_avatar.php', [
            'file' => $file,
        ], $accessToken, 'multipart');
        return (array)($res['data'] ?? []);
    }

    /**
     * 扣减积分（管理 API Token，points:write）
     *
     * @param string $uid    CUS 用户 uid
     * @param int    $points 要扣减的积分（正数，内部转为负 delta）
     * @return array{uid:string,delta:int,balance:int,log_id:int}
     * @throws CusException 3002 表示积分不足
     */
    public static function deductPoints(string $uid, int $points, string $reason, string $refId = ''): array
    {
        if ($points <= 0) {
            throw new CusException('扣减积分必须大于 0');
        }
        $c = self::config();
        if ($c['admin_token'] === '') {
            throw new CusException('未配置 CUS 管理 API Token，无法使用积分支付');
        }
        $body = [
            'uid'    => $uid,
            'delta'  => -$points,
            'reason' => mb_substr($reason, 0, 100),
        ];
        if ($refId !== '') {
            $body['ref_id'] = mb_substr($refId, 0, 64);
        }
        $res = self::post('/api/admin_user_points.php', $body, $c['admin_token']);
        return (array)($res['data'] ?? []);
    }

    /** 管理 API 是否可用（启用 + 站点地址 + 管理 Token） */
    public static function adminReady(): bool
    {
        $c = self::config();
        return $c['enabled'] && $c['base'] !== '' && $c['admin_token'] !== '';
    }

    /**
     * 增加积分（签到 / 补偿，管理 API Token）
     *
     * @return array{uid:string,delta:int,balance:int,log_id:int}
     */
    public static function addPoints(string $uid, int $points, string $reason, string $refId = ''): array
    {
        if ($points <= 0 || $uid === '') {
            throw new CusException('增加积分参数不合法');
        }
        $c = self::config();
        if ($c['admin_token'] === '') {
            throw new CusException('未配置 CUS 管理 API Token');
        }
        $body = [
            'uid'    => $uid,
            'delta'  => $points,
            'reason' => mb_substr($reason, 0, 100),
        ];
        if ($refId !== '') {
            $body['ref_id'] = mb_substr($refId, 0, 64);
        }
        $res = self::post('/api/admin_user_points.php', $body, $c['admin_token']);
        return (array)($res['data'] ?? []);
    }

    /** 退还积分（发货失败补偿） */
    public static function refundPoints(string $uid, int $points, string $reason, string $refId = ''): array
    {
        if ($points <= 0) {
            return [];
        }
        $c = self::config();
        if ($c['admin_token'] === '') {
            throw new CusException('未配置 CUS 管理 API Token，无法退还积分');
        }
        $body = [
            'uid'    => $uid,
            'delta'  => $points,
            'reason' => mb_substr($reason, 0, 100),
        ];
        if ($refId !== '') {
            $body['ref_id'] = mb_substr($refId, 0, 64);
        }
        $res = self::post('/api/admin_user_points.php', $body, $c['admin_token']);
        return (array)($res['data'] ?? []);
    }

    /**
     * 测试 CUS 连通性（后台「测试连接」）
     * @return array{version:string,time:string}
     */
    public static function testConnection(): array
    {
        $res = self::get('/api/health.php');
        $data = (array)($res['data'] ?? []);
        if (($data['status'] ?? '') !== 'ok') {
            throw new CusException('CUS 健康检查未通过');
        }
        return [
            'version' => (string)($data['version'] ?? '未知'),
            'time'    => (string)($data['time'] ?? ''),
        ];
    }

    /** 测试管理 API Token */
    public static function testAdminToken(): array
    {
        $c = self::config();
        if ($c['admin_token'] === '') {
            throw new CusException('未填写管理 API Token');
        }
        // 用一次轻量查询验证 Token 与 scope
        $res = self::get('/api/admin_user_list.php', ['limit' => 1], $c['admin_token']);
        return [
            'total' => (int)($res['data']['total'] ?? 0),
        ];
    }

    // ==================== HTTP ====================

    private static function get(string $path, array $query = [], string $bearer = ''): array
    {
        $c = self::config();
        $url = $c['base'] . $path;
        if ($query) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }
        return self::request('GET', $url, [], $bearer);
    }

    private static function post(string $path, array $body, string $bearer = ''): array
    {
        return self::request('POST', self::config()['base'] . $path, $body, $bearer);
    }

    private static function normalizeRatio(string $raw): string
    {
        $v = trim($raw);
        if ($v === '' || !is_numeric($v)) {
            return '100';
        }
        $v = number_format((float)$v, 2, '.', '');
        if (bccomp($v, '0.01', 2) < 0) {
            return '100';
        }
        return rtrim(rtrim($v, '0'), '.') ?: '100';
    }

    /**
     * 统一 HTTP 请求
     *
     * @param string $format form|json|multipart
     * @return array 解析后的 JSON（含 code/msg/data）
     * @throws CusException
     */
    private static function request(string $method, string $url, array $body = [], string $bearer = '', string $format = 'form'): array
    {
        if (!function_exists('curl_init')) {
            throw new CusException('服务器未安装 cURL 扩展');
        }

        $ch = curl_init($url);
        $headers = ['Accept: application/json'];
        if ($bearer !== '') {
            $headers[] = 'Authorization: Bearer ' . $bearer;
        }

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => self::TIMEOUT,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];

        if ($method === 'POST') {
            $opts[CURLOPT_POST] = true;
            if ($format === 'json') {
                $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
                $headers[] = 'Content-Type: application/json';
            } elseif ($format === 'multipart') {
                $opts[CURLOPT_POSTFIELDS] = $body;
            } else {
                $opts[CURLOPT_POSTFIELDS] = http_build_query($body);
                $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            }
        }
        $opts[CURLOPT_HTTPHEADER] = $headers;

        curl_setopt_array($ch, $opts);
        $raw  = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new CusException('CUS 请求失败：' . ($err !== '' ? $err : '网络不可达'));
        }
        if (in_array($code, [301, 302, 307, 308], true)) {
            throw new CusException('CUS 返回 HTTP ' . $code . ' 重定向，请检查 cus_app_url 是否使用 https://');
        }

        $json = json_decode((string)$raw, true);
        if (!is_array($json)) {
            throw new CusException('CUS 返回格式异常（HTTP ' . $code . '）');
        }

        $bizCode = (int)($json['code'] ?? -1);
        if ($bizCode !== 0) {
            throw new CusException('CUS 错误 ' . $bizCode . '：' . (string)($json['msg'] ?? '未知错误'), $bizCode);
        }

        return $json;
    }
}
