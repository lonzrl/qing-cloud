<?php

namespace App\Models;

use App\Database;

/**
 * 每日签到
 *
 * 规则：每个自然日（Asia/Shanghai）每人一次，奖励固定金额进入账户余额，
 * 所有入账都走 BalanceLog，保证余额流水可审计。连续签到天数只做展示，
 * 不叠加额外奖励（奖励金额由后台「签到设置」统一配置）。
 */
class Checkin
{
    /** 余额流水类型 */
    public const TYPE = 'checkin';

    public static function enabled(): bool
    {
        return (string)Setting::get('checkin_enabled', '1') === '1';
    }

    /** 单次签到奖励（元），非法配置回落 0.10，最低 0.01 */
    public static function reward(): string
    {
        $r = BalanceLog::normalize(Setting::get('checkin_reward', '0.10'));
        if (bccomp($r, '0.01', BalanceLog::SCALE) < 0) {
            $r = '0.10';
        }
        return $r;
    }

    public static function today(): string
    {
        return date('Y-m-d');
    }

    public static function hasCheckedToday(int $userId): bool
    {
        return (bool)Database::instance()->first(
            'SELECT id FROM ly_checkins WHERE user_id=? AND checkin_date=? LIMIT 1',
            [$userId, self::today()]
        );
    }

    /**
     * 签到状态汇总（前台余额页展示）
     *
     * @return array{enabled:bool,checked:bool,reward:string,streak:int,days:int,total:string}
     */
    public static function info(int $userId): array
    {
        $db = Database::instance();
        return [
            'enabled' => self::enabled(),
            'checked' => self::hasCheckedToday($userId),
            'reward'  => self::reward(),
            'streak'  => self::streak($userId),
            'days'    => (int)$db->value('SELECT COUNT(*) FROM ly_checkins WHERE user_id=?', [$userId]),
            'total'   => BalanceLog::normalize($db->value('SELECT IFNULL(SUM(reward),0) FROM ly_checkins WHERE user_id=?', [$userId])),
        ];
    }

    /**
     * 执行签到
     *
     * @return array{ok:bool,msg:string,reward:string,balance:string,streak:int}
     */
    public static function checkin(int $userId): array
    {
        if (!self::enabled()) {
            return ['ok' => false, 'msg' => '签到功能已关闭', 'reward' => '0.00', 'balance' => User::balanceOf($userId), 'streak' => 0];
        }
        if ($userId <= 0) {
            return ['ok' => false, 'msg' => '请先登录', 'reward' => '0.00', 'balance' => '0.00', 'streak' => 0];
        }

        $db     = Database::instance();
        $reward = self::reward();

        try {
            $result = $db->transaction(function () use ($db, $userId, $reward) {
                // 唯一键（user_id, checkin_date）兜底并发重复签到
                $db->insert('ly_checkins', [
                    'user_id'      => $userId,
                    'checkin_date' => self::today(),
                    'reward'       => $reward,
                ]);
                $balance = BalanceLog::credit($userId, $reward, self::TYPE, 0, '每日签到奖励');
                return ['balance' => $balance];
            });
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getMessage(), '1062')) {
                return ['ok' => false, 'msg' => '今天已经签到过了，明天再来吧', 'reward' => '0.00', 'balance' => User::balanceOf($userId), 'streak' => self::streak($userId)];
            }
            throw $e;
        }

        return [
            'ok'      => true,
            'msg'     => '签到成功，奖励已存入余额',
            'reward'  => $reward,
            'balance' => $result['balance'],
            'streak'  => self::streak($userId),
        ];
    }

    /** 连续签到天数（含今天；今天未签则从昨天起算） */
    public static function streak(int $userId): int
    {
        $rows = Database::instance()->select(
            'SELECT checkin_date FROM ly_checkins WHERE user_id=? ORDER BY checkin_date DESC LIMIT 60',
            [$userId]
        );
        if (!$rows) {
            return 0;
        }

        $dates = array_column($rows, 'checkin_date');
        $today = self::today();
        $cursor = $dates[0] === $today ? $today : date('Y-m-d', strtotime($today . ' -1 day'));
        if ($dates[0] !== $today && $dates[0] !== $cursor) {
            return 0;
        }

        $n = 0;
        foreach ($dates as $d) {
            if ($d !== $cursor) {
                break;
            }
            $n++;
            $cursor = date('Y-m-d', strtotime($cursor . ' -1 day'));
        }
        return $n;
    }
}
