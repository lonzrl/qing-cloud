<?php

namespace App\Cus;

use App\Models\Setting;

/**
 * CUS 统一用户系统客户端（LZR Unified ID System v1.x）
 *
 * 采用 OAuth2 授权码模式 + 用户信息接口：
 *   1. 浏览器 302 到 {CUS}/oauth/authorize.php
 *   2. 用户授权后回调本站 auth/callback，带 code / state
 *   3. 服务端用 code 换 access_token，再取用户资料
 *   4. 本地建立 ly_users 映射并写入会话
 *
 * 文档：https://cus.lonzrl.top/docs/02-api.md
 */
class CusClient
{
    private const DEFAULT_BASE  = 'https://cus.lonzrl.top';
    private const DEFAULT_SCOPE = 'user:read user:email';
    private const TIMEOUT       = 8;

    /** 读取配置（后台「系统设置 → CUS 用户系统」） */
    public static function config(): array
    {
        return [
            'enabled'       => (string)Setting::get('cus_switch', '1') === '1',
            'base'          => rtrim(trim((string)Setting::get('cus_app_url', self::DEFAULT_BASE)), '/'),
            'client_id'     => trim((string)Setting::get('cus_client_id', '')),
            'client_secret' => trim((string)Setting::get('cus_client_secret', '')),
            'scope'         => trim((string)Setting::get('cus_scope', self::DEFAULT_SCOPE)) ?: self::DEFAULT_SCOPE,
        ];
    }

    /** 配置是否完整（开关 + 站点地址 + client_id/client_secret） */
    public static function configured(): bool
    {
        $c = self::config();
        return $c['enabled']
            && $c['base'] !== ''
            && $c['client_id'] !== ''
            && $c['client_secret'] !== '';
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

    /** 用授权码换取 access_token */
    public static function exchangeCode(string $code): string
    {
        $c = self::config();
        $res = self::post('/api/auth_oauth_token.php', [
            'grant_type'    => 'authorization_code',
            'code'          => $code,
            'redirect_uri'  => self::redirectUri(),
            'client_id'     => $c['client_id'],
            'client_secret' => $c['client_secret'],
        ]);
        $token = (string)($res['data']['access_token'] ?? '');
        if ($token === '') {
            throw new \RuntimeException('CUS 未返回 access_token');
        }
        return $token;
    }

    /**
     * 获取 CUS 用户资料
     *
     * 优先 /api/user_info.php（字段最全，会话/OAuth 均可），
     * 失败再回退 /api/auth_oauth_userinfo.php（OAuth 专用）。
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

    /** 撤销 OAuth Token（退出登录时尽力而为，失败不影响本地退出） */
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
            throw new \RuntimeException('CUS 健康检查未通过');
        }
        return [
            'version' => (string)($data['version'] ?? '未知'),
            'time'    => (string)($data['time'] ?? ''),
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
        $c = self::config();
        return self::request('POST', $c['base'] . $path, $body, $bearer);
    }

    /**
     * @return array 解析后的 JSON（含 code/msg/data）
     * @throws \RuntimeException 网络错误或业务 code != 0
     */
    private static function request(string $method, string $url, array $body = [], string $bearer = ''): array
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('服务器未安装 cURL 扩展');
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
            CURLOPT_HTTPHEADER     => $headers,
        ];

        if ($method === 'POST') {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = http_build_query($body);
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            $opts[CURLOPT_HTTPHEADER] = $headers;
        }

        curl_setopt_array($ch, $opts);
        $raw  = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new \RuntimeException('CUS 请求失败：' . ($err !== '' ? $err : '网络不可达'));
        }
        if ($code === 301 || $code === 302 || $code === 307 || $code === 308) {
            throw new \RuntimeException('CUS 返回 HTTP ' . $code . ' 重定向，请检查 cus_app_url 是否使用 https://');
        }

        $json = json_decode((string)$raw, true);
        if (!is_array($json)) {
            throw new \RuntimeException('CUS 返回格式异常（HTTP ' . $code . '）');
        }

        $bizCode = (int)($json['code'] ?? -1);
        if ($bizCode !== 0) {
            $msg = (string)($json['msg'] ?? '未知错误');
            throw new \RuntimeException('CUS 错误 ' . $bizCode . '：' . $msg);
        }

        return $json;
    }
}
