<?php

namespace App\Cus;

use App\Models\Setting;

/**
 * CUS 统一用户系统客户端（LZR Unified ID System v1.x）
 *
 * 负责三类能力：
 *   1. OAuth2 授权码登录（用户身份）
 *   2. 用户资料读写（昵称 / 头像，需要 user:write）
 *   3. 积分查询与扣减（扣减使用管理 API Token，需 points:write）
 *
 * 文档：https://cus.lonzrl.top/docs/02-api.md
 */
class CusClient
{
    private const DEFAULT_BASE  = 'https://cus.lonzrl.top';
    private const DEFAULT_SCOPE = 'user:read user:email user:write points:read';
    private const TIMEOUT       = 8;

    /** 读取配置（后台「系统设置 → CUS 用户系统」） */
    public static function config(): array
    {
        return [
            'enabled'         => (string)Setting::get('cus_switch', '1') === '1',
            'base'            => rtrim(trim((string)Setting::get('cus_app_url', self::DEFAULT_BASE)), '/'),
            'client_id'       => trim((string)Setting::get('cus_client_id', '')),
            'client_secret'   => trim((string)Setting::get('cus_client_secret', '')),
            'scope'           => trim((string)Setting::get('cus_scope', self::DEFAULT_SCOPE)) ?: self::DEFAULT_SCOPE,
            'admin_token'     => trim((string)Setting::get('cus_admin_token', '')),
            'points_enabled'  => (string)Setting::get('cus_points_switch', '1') === '1',
            'points_per_yuan' => self::normalizeRatio((string)Setting::get('cus_points_per_yuan', '100')),
        ];
    }

    /** 登录配置是否完整 */
    public static function configured(): bool
    {
        $c = self::config();
        return $c['enabled'] && $c['base'] !== '' && $c['client_id'] !== '' && $c['client_secret'] !== '';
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

    /** 回调地址（必须与 CUS 后台登记的 redirect_uri 完全一致） */
    public static function redirectUri(): string
    {
        return base_url('index.php?r=auth/callback');
    }

    /** 生成授权跳转地址 */
    public static function authorizeUrl(string $state): string
    {
        $c = self::config();
        $query = http_build_query([
            'response_type' => 'code',
            'client_id'     => $c['client_id'],
            'redirect_uri'  => self::redirectUri(),
            'scope'         => $c['scope'],
            'state'         => $state,
        ]);
        return $c['base'] . '/oauth/authorize.php?' . $query;
    }

    /**
     * 用授权码换取 access_token
     * @return array{access_token:string,expires_in:int,scope:string}
     */
    public static function exchangeCode(string $code): array
    {
        $c = self::config();
        $res = self::post('/api/auth_oauth_token.php', [
            'grant_type'    => 'authorization_code',
            'code'          => $code,
            'redirect_uri'  => self::redirectUri(),
            'client_id'     => $c['client_id'],
            'client_secret' => $c['client_secret'],
        ]);
        $data  = (array)($res['data'] ?? []);
        $token = (string)($data['access_token'] ?? '');
        if ($token === '') {
            throw new CusException('CUS 未返回 access_token');
        }
        return [
            'access_token' => $token,
            'expires_in'   => (int)($data['expires_in'] ?? 2592000),
            'scope'        => (string)($data['scope'] ?? ''),
        ];
    }

    /**
     * 获取 CUS 用户资料
     * 优先 /api/user_info.php，失败回退 OAuth userinfo
     */
    public static function userInfo(string $accessToken): array
    {
        try {
            $res = self::get('/api/user_info.php', [], $accessToken);
            if (!empty($res['data']['uid'])) {
                return $res['data'];
            }
        } catch (\Throwable $e) {
            // 回退到 OAuth userinfo
        }

        $res = self::get('/api/auth_oauth_userinfo.php', [], $accessToken);
        return (array)($res['data'] ?? []);
    }

    /** 查询积分余额（OAuth points:read） */
    public static function readPoints(string $accessToken): int
    {
        if ($accessToken === '') {
            throw new CusException('缺少 CUS 授权，请重新登录');
        }
        $res = self::get('/api/user_points.php', [], $accessToken);
        return (int)($res['data']['points'] ?? 0);
    }

    /** 修改昵称（OAuth user:write） */
    public static function updateNickname(string $accessToken, string $nickname): array
    {
        $res = self::request('POST', self::config()['base'] . '/api/user_update.php', [
            'nickname' => $nickname,
        ], $accessToken, 'json');
        return (array)($res['data'] ?? []);
    }

    /**
     * 上传头像（OAuth user:write）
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

    /** 撤销 OAuth Token（尽力而为） */
    public static function revoke(string $token): void
    {
        if ($token === '') {
            return;
        }
        $c = self::config();
        try {
            self::post('/api/auth_oauth_revoke.php', [
                'token'         => $token,
                'client_id'     => $c['client_id'],
                'client_secret' => $c['client_secret'],
            ]);
        } catch (\Throwable $e) {
            // 忽略：以本地会话销毁为准
        }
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
