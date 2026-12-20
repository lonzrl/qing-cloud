<?php

namespace App\Models;

use App\Cus\CusClient;
use App\Database;

/**
 * 每日签到（CUS 积分奖励）
 *
 * 每个自然日（Asia/Shanghai）每人一次，奖励通过 CUS 管理 API
 * 直接发放到用户的 CUS 积分账户；本站 ly_checkins 只记录签到事实与积分数量。
 * 积分需在「积分兑换」页面兑换成本站余额后才能用于下单。
 */
class Checkin
{
    /** 旧版余额流水类型（保留兼容旧数据） */
    public const TYPE = 'checkin';

    public static function enabled(): bool
    {
        return (string)Setting::get('checkin_enabled', '1') === '1';
    }

    /** 单次签到奖励积分（整数，最低 1） */
    public static function rewardPoints(): int
    {
        $r = (int)Setting::get('checkin_reward_points', '10');
        return $r > 0 ? $r : 10;
    }

    /** 旧版奖励金额（仅用于兼容展示旧记录） */
    public static function reward(): string
    {
        return BalanceLog::normalize(Setting::get('checkin_reward', '0.10'));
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
     * 签到状态汇总
     *
     * @return array{enabled:bool,checked:bool,reward:int,streak:int,days:int,total:int,adminReady:bool}
     */
    public static function info(int $userId): array
    {
        $db = Database::instance();
        return [
            'enabled'    => self::enabled(),
            'checked'    => self::hasCheckedToday($userId),
            'reward'     => self::rewardPoints(),
            'streak'     => self::streak($userId),
            'days'       => (int)$db->value('SELECT COUNT(*) FROM ly_checkins WHERE user_id=?', [$userId]),
            'total'      => (int)$db->value('SELECT IFNULL(SUM(points),0) FROM ly_checkins WHERE user_id=?', [$userId]),
            'adminReady' => CusClient::adminReady(),
        ];
    }

    /**
     * 执行签到：先占位再调 CUS，CUS 失败则回滚占位
     *
     * @return array{ok:bool,msg:string,points:int,cusPoints:?int,streak:int}
     */
    public static function checkin(int $userId): array
    {
        if (!self::enabled()) {
            return ['ok' => false, 'msg' => '签到功能已关闭', 'points' => 0, 'cusPoints' => null, 'streak' => 0];
        }
        if ($userId <= 0) {
            return ['ok' => false, 'msg' => '请先登录', 'points' => 0, 'cusPoints' => null, 'streak' => 0];
        }
        if (!CusClient::adminReady()) {
            return ['ok' => false, 'msg' => '管理员尚未配置 CUS 管理 API Token，暂时无法发放积分', 'points' => 0, 'cusPoints' => null, 'streak' => 0];
        }

        $user = User::find($userId);
        $cusUid = trim((string)($user['cus_uid'] ?? ''));
        if ($cusUid === '') {
            return ['ok' => false, 'msg' => '当前账号未绑定 CUS，请重新登录后再签到', 'points' => 0, 'cusPoints' => null, 'streak' => 0];
        }

        $db     = Database::instance();
        $points = self::rewardPoints();

        try {
            $db->insert('ly_checkins', [
                'user_id'      => $userId,
                'checkin_date' => self::today(),
                'reward'       => '0.00',
                'points'       => $points,
            ]);
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getMessage(), '1062')) {
                return ['ok' => false, 'msg' => '今天已经签到过了，明天再来吧', 'points' => 0, 'cusPoints' => null, 'streak' => self::streak($userId)];
            }
            throw $e;
        }

        try {
            $res = CusClient::addPoints($cusUid, $points, '晴云每日签到奖励', 'checkin-' . self::today() . '-' . $cusUid);
        } catch (\Throwable $e) {
            // 发放失败：删除占位，允许用户稍后重试
            $db->delete('ly_checkins', 'user_id=? AND checkin_date=?', [$userId, self::today()]);
            log_write('checkin_failed', '签到发积分失败：' . $e->getMessage(), ['user_id' => $userId, 'points' => $points]);
            return ['ok' => false, 'msg' => '积分发放失败：' . $e->getMessage(), 'points' => 0, 'cusPoints' => null, 'streak' => self::streak($userId)];
        }

        log_write('checkin', '每日签到 +' . $points . ' 积分', ['user_id' => $userId, 'points' => $points]);

        return [
            'ok'        => true,
            'msg'       => '签到成功，+' . $points . ' 积分已到账',
            'points'    => $points,
            'cusPoints' => isset($res['balance']) ? (int)$res['balance'] : null,
            'streak'    => self::streak($userId),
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
