<?php

namespace App\Models;

use App\Database;

/**
 * 用户模型（CUS 统一用户系统）
 *
 * 本系统不再保存密码，用户身份完全由 CUS（cus.lonzrl.top）托管：
 *   - ly_users.cus_uid  ：CUS 用户唯一标识（uid）
 *   - ly_users.email    ：来自 CUS 的邮箱（可能为空，唯一索引允许多个 NULL）
 *   - ly_users.balance  ：本站余额（兑换码 / 签到 / 后台调账）
 */
class User
{
    public static function find(int $id): ?array
    {
        return Database::instance()->first('SELECT * FROM ly_users WHERE id=? LIMIT 1', [$id]) ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        if ($email === '') {
            return null;
        }
        return Database::instance()->first('SELECT * FROM ly_users WHERE email=? LIMIT 1', [$email]) ?: null;
    }

    public static function findByCusUid(string $cusUid): ?array
    {
        if ($cusUid === '') {
            return null;
        }
        return Database::instance()->first('SELECT * FROM ly_users WHERE cus_uid=? LIMIT 1', [$cusUid]) ?: null;
    }

    /**
     * 根据 CUS 用户资料创建或更新本站用户
     *
     * 兼容三种情况：
     *   1) 已有 cus_uid → 同步昵称 / 头像 / 邮箱
     *   2) 没有 cus_uid 但有同邮箱的历史用户 → 绑定 cus_uid（平滑迁移）
     *   3) 全新用户 → 创建，余额从 0 开始
     *
     * @param array $info CUS /api/user_info.php 或 /api/auth_oauth_userinfo.php 返回的 data
     * @return int 本站用户 ID
     * @throws \RuntimeException CUS 返回的数据缺少 uid
     */
    public static function upsertFromCus(array $info): int
    {
        $cusUid = trim((string)($info['uid'] ?? ''));
        if ($cusUid === '') {
            throw new \RuntimeException('CUS 未返回用户 uid，无法建立本地账号');
        }

        $email    = isset($info['email']) && filter_var($info['email'], FILTER_VALIDATE_EMAIL)
            ? strtolower((string)$info['email'])
            : null;
        $nickname = trim((string)($info['nickname'] ?? ''));
        if ($nickname === '') {
            $nickname = trim((string)($info['username'] ?? ''));
        }
        if ($nickname === '') {
            $nickname = '晴云用户';
        }
        $avatar   = trim((string)($info['avatar'] ?? ''));
        $username = trim((string)($info['username'] ?? ''));

        $db  = Database::instance();
        $row = self::findByCusUid($cusUid);

        // 历史兼容：老站点按邮箱注册的用户，首次 CUS 登录时绑定
        if (!$row && $email !== null) {
            $row = self::findByEmail($email);
        }

        if ($row) {
            $update = [
                'cus_uid'      => $cusUid,
                'cus_username' => mb_substr($username, 0, 60),
                'nickname'     => mb_substr($nickname, 0, 60),
                'avatar'       => mb_substr($avatar, 0, 255),
            ];
            if ($email !== null) {
                $update['email'] = $email;
            }
            $db->update('ly_users', $update, 'id=?', [(int)$row['id']]);
            return (int)$row['id'];
        }

        try {
            return $db->insert('ly_users', [
                'cus_uid'      => $cusUid,
                'cus_username' => mb_substr($username, 0, 60),
                'email'        => $email,
                'nickname'     => mb_substr($nickname, 0, 60),
                'avatar'       => mb_substr($avatar, 0, 255),
                'balance'      => '0.00',
                'status'       => 1,
            ]);
        } catch (\PDOException $e) {
            // 并发首登：另一请求已创建，回查即可
            $row = self::findByCusUid($cusUid);
            if ($row) {
                return (int)$row['id'];
            }
            throw $e;
        }
    }

    /** 展示名：昵称 → 邮箱 → CUS uid */
    public static function displayName(?array $user): string
    {
        if (!$user) {
            return '用户';
        }
        $name = trim((string)($user['nickname'] ?? ''));
        if ($name === '') {
            $name = trim((string)($user['email'] ?? ''));
        }
        if ($name === '') {
            $name = trim((string)($user['cus_uid'] ?? ''));
        }
        return $name !== '' ? $name : ('用户#' . (int)($user['id'] ?? 0));
    }

    public static function paginate(int $page, int $perPage, string $keyword = ''): array
    {
        $db = Database::instance();
        $where = '1=1';
        $params = [];
        if ($keyword !== '') {
            $where .= ' AND (u.email LIKE ? OR u.nickname LIKE ? OR u.cus_uid LIKE ? OR u.cus_username LIKE ?)';
            $kw = '%' . $keyword . '%';
            $params = array_merge($params, [$kw, $kw, $kw, $kw]);
        }
        $total = (int)$db->value('SELECT COUNT(*) FROM ly_users u WHERE ' . $where, $params);
        $offset = max(0, ($page - 1) * $perPage);
        $rows = $db->select(
            'SELECT u.*, (SELECT COUNT(*) FROM ly_orders o WHERE o.user_id=u.id) AS order_count,
                    (SELECT IFNULL(SUM(o2.amount),0) FROM ly_orders o2 WHERE o2.user_id=u.id AND o2.status IN (1,2)) AS total_paid
             FROM ly_users u WHERE ' . $where . ' ORDER BY u.id DESC LIMIT ' . (int)$offset . ',' . (int)$perPage,
            $params
        );
        return ['total' => $total, 'rows' => $rows];
    }

    /**
     * 读取用户余额（两位小数字符串）
     * 直接查库不读缓存，避免同请求内刚变动过却读到旧值
     */
    public static function balanceOf(int $id): string
    {
        $v = Database::instance()->value('SELECT balance FROM ly_users WHERE id=? LIMIT 1', [$id]);
        return \App\Models\BalanceLog::normalize($v);
    }

    /**
     * 失效 Auth::user() 的静态缓存
     */
    public static function flushCache(): void
    {
        \App\Auth::flushUserCache();
    }

    public static function updateLastLogin(int $id): void
    {
        Database::instance()->update('ly_users', [
            'last_login_ip' => client_ip(),
            'last_login_at' => date('Y-m-d H:i:s'),
        ], 'id=?', [$id]);
    }

    public static function toggleStatus(int $id): int
    {
        $db = Database::instance();
        $u = self::find($id);
        if (!$u) {
            return 0;
        }
        $new = (int)$u['status'] === 1 ? 0 : 1;
        $db->update('ly_users', ['status' => $new], 'id=?', [$id]);
        return $new;
    }

    public static function count(): int
    {
        return (int)Database::instance()->value('SELECT COUNT(*) FROM ly_users');
    }
}
