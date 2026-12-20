<?php

namespace App\Models;

use App\Database;

/**
 * 工单
 *
 * 状态：0 待处理（用户最新回复/新建），1 已回复（管理员最新回复），2 已关闭
 */
class Ticket
{
    public const STATUS_PENDING  = 0;
    public const STATUS_REPLIED  = 1;
    public const STATUS_CLOSED   = 2;

    public static function categories(): array
    {
        return [
            'product'   => '商品咨询',
            'billing'   => '账单支付',
            'technical' => '技术问题',
            'other'     => '其他',
        ];
    }

    public static function categoryText(string $key): string
    {
        return self::categories()[$key] ?? '其他';
    }

    public static function statusText(int $status): string
    {
        return [0 => '待处理', 1 => '已回复', 2 => '已关闭'][$status] ?? '未知';
    }

    public static function create(int $userId, string $subject, string $category, string $content): int
    {
        $db = Database::instance();
        return $db->transaction(function () use ($db, $userId, $subject, $category, $content) {
            $id = $db->insert('ly_tickets', [
                'user_id'       => $userId,
                'subject'       => $subject,
                'category'      => $category,
                'status'        => self::STATUS_PENDING,
                'last_reply_by' => 'user',
                'last_reply_at' => date('Y-m-d H:i:s'),
            ]);
            $db->insert('ly_ticket_replies', [
                'ticket_id' => $id,
                'user_id'   => $userId,
                'is_admin'  => 0,
                'content'   => $content,
            ]);
            return $id;
        });
    }

    /** 用户工单分页 */
    public static function paginateForUser(int $userId, int $page = 1, int $perPage = 15): array
    {
        $db = Database::instance();
        $total = (int)$db->value('SELECT COUNT(*) FROM ly_tickets WHERE user_id=?', [$userId]);
        $page  = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $rows = $db->select(
            "SELECT * FROM ly_tickets WHERE user_id=? ORDER BY updated_at DESC, id DESC LIMIT {$perPage} OFFSET {$offset}",
            [$userId]
        );
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public static function findForUser(int $id, int $userId): ?array
    {
        return Database::instance()->first('SELECT * FROM ly_tickets WHERE id=? AND user_id=? LIMIT 1', [$id, $userId]);
    }

    public static function find(int $id): ?array
    {
        return Database::instance()->first('SELECT * FROM ly_tickets WHERE id=? LIMIT 1', [$id]);
    }

    public static function replies(int $ticketId): array
    {
        return Database::instance()->select(
            'SELECT * FROM ly_ticket_replies WHERE ticket_id=? ORDER BY id ASC',
            [$ticketId]
        );
    }

    /** 追加回复并更新工单状态 */
    public static function reply(array $ticket, int $actorId, bool $isAdmin, string $content): void
    {
        $db = Database::instance();
        $db->transaction(function () use ($db, $ticket, $actorId, $isAdmin, $content) {
            $db->insert('ly_ticket_replies', [
                'ticket_id' => (int)$ticket['id'],
                'user_id'   => $actorId,
                'is_admin'  => $isAdmin ? 1 : 0,
                'content'   => $content,
            ]);
            $db->update('ly_tickets', [
                'status'        => $isAdmin ? self::STATUS_REPLIED : self::STATUS_PENDING,
                'last_reply_by' => $isAdmin ? 'admin' : 'user',
                'last_reply_at' => date('Y-m-d H:i:s'),
            ], 'id=?', [(int)$ticket['id']]);
        });
    }

    public static function setStatus(int $ticketId, int $status): void
    {
        Database::instance()->update('ly_tickets', ['status' => $status], 'id=?', [$ticketId]);
    }

    /** 后台工单分页 */
    public static function paginateAdmin(int $page = 1, int $perPage = 20, string $status = '', string $keyword = ''): array
    {
        $db = Database::instance();
        $where = [];
        $params = [];
        if ($status !== '' && ctype_digit($status)) {
            $where[] = 't.status=?';
            $params[] = (int)$status;
        }
        if ($keyword !== '') {
            $where[] = '(t.subject LIKE ? OR u.nickname LIKE ? OR u.email LIKE ? OR u.cus_uid LIKE ?)';
            $like = '%' . $keyword . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $w = $where ? (' WHERE ' . implode(' AND ', $where)) : '';
        $total = (int)$db->value(
            'SELECT COUNT(*) FROM ly_tickets t LEFT JOIN ly_users u ON u.id=t.user_id' . $w,
            $params
        );
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $rows = $db->select(
            'SELECT t.*, u.nickname, u.email, u.cus_uid
             FROM ly_tickets t LEFT JOIN ly_users u ON u.id=t.user_id' . $w . "
             ORDER BY (t.status=0) DESC, t.updated_at DESC, t.id DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    /** 各状态数量（后台统计） */
    public static function statusCounts(): array
    {
        $db = Database::instance();
        return [
            'all'      => (int)$db->value('SELECT COUNT(*) FROM ly_tickets'),
            'pending'  => (int)$db->value('SELECT COUNT(*) FROM ly_tickets WHERE status=0'),
            'replied'  => (int)$db->value('SELECT COUNT(*) FROM ly_tickets WHERE status=1'),
            'closed'   => (int)$db->value('SELECT COUNT(*) FROM ly_tickets WHERE status=2'),
        ];
    }
}
