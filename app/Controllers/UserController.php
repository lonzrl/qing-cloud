<?php

namespace App\Controllers;

use App\Auth;
use App\Cus\CusClient;
use App\Database;
use App\Models\BalanceLog;
use App\Models\Checkin;
use App\Models\Order;
use App\Models\Product;
use App\Models\RedeemCode;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserCoupon;

/**
 * 前台用户中心：余额、兑换码与优惠券
 */
class UserController extends BaseController
{
    /** 兑换码提交限流：次数 / 窗口秒数 */
    private const REDEEM_MAX    = 10;
    private const REDEEM_WINDOW = 3600;

    /** 领券限流：次数 / 窗口秒数 */
    private const CLAIM_MAX    = 20;
    private const CLAIM_WINDOW = 3600;

    /** 余额明细每页条数 */
    private const LOG_PER_PAGE = 15;

    /** 我的券包每页条数 */
    private const COUPON_PER_PAGE = 12;

    /** 领券中心每页条数 */
    private const COUPON_CLAIM_PER_PAGE = 12;

    /**
     * 我的余额页
     */
    public function balance(): void
    {
        Auth::requireUser();
        $user = Auth::user();
        $userId = (int)$user['id'];

        $page = max(1, (int)input('page', 1));

        // 直接查库取实时余额，避免依赖可能过期的会话缓存
        $balance  = User::balanceOf($userId);
        $logPage  = BalanceLog::forUser($userId, $page, self::LOG_PER_PAGE);
        $stats    = BalanceLog::statsForUser($userId);

        // 刷新 CUS 资料（头像签名 7 天过期，进入个人中心时续期）
        $token         = Auth::cusToken();
        $profileReady  = false;
        $cusPoints     = null;
        $profileError  = '';
        if ($token !== '') {
            try {
                $info = CusClient::userInfo($token);
                if (!empty($info['uid'])) {
                    User::upsertFromCus($info);
                    Auth::flushUserCache();
                    $user        = User::find($userId) ?: $user;
                    $profileReady = true;
                }
            } catch (\Throwable $e) {
                $profileError = 'CUS 资料同步失败：' . $e->getMessage();
            }

            try {
                $cusPoints = CusClient::readPoints($token);
            } catch (\Throwable $e) {
                if ($profileError === '') {
                    $profileError = '积分读取失败：' . $e->getMessage();
                }
            }
        } else {
            $profileError = 'CUS 登录已过期，请重新登录后才能修改头像与昵称。';
        }

        $this->view('user/balance', [
            'balance'      => $balance,
            'logs'         => $logPage['rows'],
            'logTotal'     => $logPage['total'],
            'page'         => $page,
            'perPage'      => self::LOG_PER_PAGE,
            'balanceStats' => $stats,
            'redeemEnabled' => Setting::redeemEnabled(),
            'minRedeem'    => Setting::redeemMinAmount(),
            'maxRedeem'    => Setting::redeemMaxAmount(),
            'checkin'      => Checkin::info($userId),
            'profileUser'  => $user,
            'profileReady' => $profileReady,
            'profileError' => $profileError,
            'cusPoints'    => $cusPoints,
            'cusHome'      => CusClient::config()['base'],
            'title'        => '个人中心 - ' . Setting::get('site_name'),
        ]);
    }

    /** 积分兑换余额（GET 展示 / POST 提交） */
    public function exchange(): void
    {
        Auth::requireUser();
        $userId = Auth::userId();

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->doExchange($userId);
            return;
        }

        $token      = Auth::cusToken();
        $cusPoints  = null;
        $error      = '';
        if ($token === '') {
            $error = 'CUS 登录已过期，请重新登录后再兑换。';
        } elseif (!CusClient::adminReady()) {
            $error = '管理员尚未配置 CUS 管理 API Token，暂时无法兑换。';
        } else {
            try {
                $cusPoints = CusClient::readPoints($token);
            } catch (\Throwable $e) {
                $error = '积分读取失败：' . $e->getMessage();
            }
        }

        $this->view('user/exchange', [
            'title'      => '积分兑换 - ' . Setting::get('site_name'),
            'balance'    => User::balanceOf($userId),
            'cusPoints'  => $cusPoints,
            'rate'       => CusClient::pointsPerYuan(),
            'error'      => $error,
            'minPoints'  => $this->minExchangePoints(),
        ]);
    }

    private function doExchange(int $userId): void
    {
        $this->requirePost();

        $token = Auth::cusToken();
        if ($token === '') {
            flash_set('danger', 'CUS 登录已过期，请重新登录后再兑换');
            redirect(url('user/exchange'));
        }
        if (!CusClient::adminReady()) {
            flash_set('danger', '管理员尚未配置 CUS 管理 API Token，暂时无法兑换');
            redirect(url('user/exchange'));
        }

        $user   = Auth::user();
        $cusUid = trim((string)($user['cus_uid'] ?? ''));
        if ($cusUid === '') {
            flash_set('danger', '当前账号未绑定 CUS，请重新登录');
            redirect(url('user/exchange'));
        }

        $raw    = trim((string)input('points'));
        $points = ctype_digit($raw) ? (int)$raw : 0;
        $rate   = CusClient::pointsPerYuan();
        $min    = $this->minExchangePoints();

        if ($points < $min) {
            flash_set('danger', '单次至少兑换 ' . $min . ' 积分');
            redirect(url('user/exchange'));
        }
        if (bccomp($rate, '0', 2) <= 0) {
            flash_set('danger', '积分兑换比例配置异常，请联系管理员');
            redirect(url('user/exchange'));
        }

        $amount = bcdiv((string)$points, $rate, 2);
        if (bccomp($amount, '0.01', 2) < 0) {
            flash_set('danger', '兑换金额过小，请增加积分数量');
            redirect(url('user/exchange'));
        }

        $db     = Database::instance();
        $lock   = 'ly_exchange_' . $userId;
        $locked = (int)$db->value('SELECT GET_LOCK(?, 5)', [$lock]) === 1;
        if (!$locked) {
            flash_set('warning', '兑换处理中，请稍候再试');
            redirect(url('user/exchange'));
        }

        $deducted = false;
        $refunded = false;
        $flashType = 'success';
        $flashMsg  = '';

        try {
            $balance = CusClient::readPoints($token);
            if ($balance < $points) {
                $flashType = 'danger';
                $flashMsg  = '积分不足：需要 ' . $points . ' 积分，当前仅有 ' . $balance . ' 积分';
            } else {
                $refId = 'exchange-' . $userId . '-' . time();
                CusClient::deductPoints($cusUid, $points, '晴云积分兑换余额', $refId);
                $deducted = true;

                try {
                    $newBalance = BalanceLog::credit($userId, $amount, 'exchange', 0, '积分兑换余额：' . $points . ' 积分');
                } catch (\Throwable $e) {
                    try {
                        CusClient::refundPoints($cusUid, $points, '兑换入账失败退还', $refId . '-R');
                        $refunded = true;
                    } catch (\Throwable $re) {
                        log_write('exchange_refund_failed', '兑换退款失败：' . $re->getMessage(), ['user_id' => $userId]);
                    }
                    throw $e;
                }

                Auth::flushUserCache();
                log_write('points_exchange', '积分兑换余额：' . $points . ' 积分 → ¥' . $amount, [
                    'user_id' => $userId,
                    'points'  => $points,
                    'amount'  => $amount,
                ]);
                $flashMsg = '兑换成功：' . $points . ' 积分 → ¥' . $amount . '，当前余额 ¥' . $newBalance;
            }
        } catch (\Throwable $e) {
            $flashType = 'danger';
            $flashMsg  = $deducted
                ? ($refunded ? '入账失败，积分已自动退回，请稍后重试' : '入账失败，积分可能未退回，请联系客服')
                : '兑换失败：' . $e->getMessage();
            log_write('points_exchange_error', $flashMsg, ['user_id' => $userId, 'points' => $points]);
        } finally {
            $db->value('SELECT RELEASE_LOCK(?)', [$lock]);
        }

        flash_set($flashType, $flashMsg);
        redirect(url('user/exchange'));
    }

    /** 单次最低兑换积分：按 1 元对应的积分，向上取整 */
    private function minExchangePoints(): int
    {
        $rate = CusClient::pointsPerYuan();
        return max(1, (int)ceil((float)$rate));
    }

    /** 修改昵称（CUS user:write） */
    public function updateProfile(): void
    {
        Auth::requireUser();
        $this->requirePost();

        $nickname = trim((string)input('nickname'));
        $len = mb_strlen($nickname);
        if ($len < 1 || $len > 20) {
            flash_set('danger', '昵称长度需为 1 ~ 20 个字符');
            redirect(url('user/balance'));
        }

        $token = Auth::cusToken();
        if ($token === '') {
            flash_set('danger', 'CUS 登录已过期，请重新登录');
            redirect(url('user/balance'));
        }

        try {
            $info = CusClient::updateNickname($token, $nickname);
            $newName = trim((string)($info['nickname'] ?? $nickname));
            \App\Database::instance()->update('ly_users', ['nickname' => $newName], 'id=?', [Auth::userId()]);
            Auth::flushUserCache();
            log_write('user_profile_update', '修改昵称：' . $newName, ['user_id' => Auth::userId()]);
            flash_set('success', '昵称已更新');
        } catch (\Throwable $e) {
            flash_set('danger', '昵称修改失败：' . $e->getMessage());
        }
        redirect(url('user/balance'));
    }

    /** 上传头像（CUS user:write） */
    public function updateAvatar(): void
    {
        Auth::requireUser();
        $this->requirePost();

        $token = Auth::cusToken();
        if ($token === '') {
            flash_set('danger', 'CUS 登录已过期，请重新登录');
            redirect(url('user/balance'));
        }

        if (empty($_FILES['avatar']) || !is_array($_FILES['avatar'])) {
            flash_set('danger', '请选择要上传的头像图片');
            redirect(url('user/balance'));
        }

        $f = $_FILES['avatar'];
        if ((int)$f['error'] !== UPLOAD_ERR_OK) {
            flash_set('danger', '头像上传失败（错误码 ' . (int)$f['error'] . '），请重试');
            redirect(url('user/balance'));
        }
        if ((int)$f['size'] <= 0 || (int)$f['size'] > 5 * 1024 * 1024) {
            flash_set('danger', '头像大小需在 5MB 以内');
            redirect(url('user/balance'));
        }

        $info = @getimagesize($f['tmp_name']);
        $mime = is_array($info) ? (string)($info['mime'] ?? '') : '';
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime])) {
            flash_set('danger', '头像仅支持 JPG / PNG / WebP 图片');
            redirect(url('user/balance'));
        }

        try {
            $r = CusClient::uploadAvatar($token, $f['tmp_name'], 'avatar.' . $allowed[$mime], $mime);
            $avatar = (string)($r['avatar_url'] ?? '');
            if ($avatar !== '') {
                \App\Database::instance()->update('ly_users', ['avatar' => mb_substr($avatar, 0, 500)], 'id=?', [Auth::userId()]);
                Auth::flushUserCache();
            }
            log_write('user_avatar_update', '更新头像', ['user_id' => Auth::userId()]);
            flash_set('success', '头像已更新');
        } catch (\Throwable $e) {
            flash_set('danger', '头像上传失败：' . $e->getMessage());
        }
        redirect(url('user/balance'));
    }

    /**
     * 每日签到（AJAX，返回 JSON）
     */
    public function checkin(): void
    {
        Auth::requireUser();
        $this->requirePost();

        $userId = Auth::userId();
        $result = Checkin::checkin($userId);

        if (!$result['ok']) {
            $this->jsonError($result['msg'], 422);
        }

        Auth::flushUserCache();
        log_write('checkin', '每日签到 +' . $result['points'] . ' 积分', [
            'user_id' => $userId,
            'points'  => $result['points'],
            'streak'  => $result['streak'],
        ]);

        $this->jsonOk([
            'msg'        => $result['msg'],
            'points'     => $result['points'],
            'cus_points' => $result['cusPoints'],
            'streak'     => (int)$result['streak'],
        ]);
    }

    /**
     * 兑换码兑换接口（AJAX，返回 JSON）
     *
     * 安全：登录 + CSRF + 会话级限流（10 次/小时）
     * 格式非法不消耗限流次数（在 RedeemCode 内先做格式校验）
     */
    public function redeem(): void
    {
        Auth::requireUser();
        $this->requirePost();

        if (!Setting::redeemEnabled()) {
            $this->jsonError('兑换功能已关闭，请联系管理员');
        }

        $userId  = Auth::userId();
        $rawCode = (string)input('code', '');

        // 先做格式校验：明显无效的输入直接拒绝，且不消耗限流额度
        if ($rawCode === '') {
            $this->jsonError('请输入兑换码');
        }
        if (!RedeemCode::isValidFormat($rawCode)) {
            $this->jsonError('兑换码格式不正确，请检查后重新输入');
        }

        $throttleKey = 'redeem:' . $userId;
        if (Auth::tooManyAttempts($throttleKey, self::REDEEM_MAX, self::REDEEM_WINDOW)) {
            log_write('redeem_throttled', '兑换码提交过于频繁', ['user_id' => $userId]);
            $this->jsonError('提交过于频繁，请稍后再试', 429);
        }
        Auth::hitAttempt($throttleKey);

        $result = RedeemCode::redeem($rawCode, $userId);

        if (!$result['ok']) {
            log_write('redeem_fail', '兑换失败：' . $result['msg'], ['user_id' => $userId]);
            $this->jsonError($result['msg']);
        }

        // 余额已变动，清除缓存保证后续读取是新值
        Auth::flushUserCache();

        log_write('redeem_ok', '兑换成功 ' . $result['amount'], [
            'user_id'  => $userId,
            'code_id'  => $result['code_id'],
            'amount'   => $result['amount'],
        ]);

        // 成功后清空限流计数，避免正常用户被误伤
        Auth::clearAttempt($throttleKey);

        $this->jsonOk([
            'msg'     => $result['msg'],
            'amount'  => money($result['amount']),
            'balance' => money($result['after']),
        ]);
    }

    // ==================== 优惠券 ====================

    /** 领券中心 + 我的券包 */
    public function coupons(): void
    {
        Auth::requireUser();
        $userId = Auth::userId();
        $page   = max(1, (int)input('page', 1));
        $status = input('status');

        $mine = UserCoupon::forUser($userId, null, $page, self::COUPON_PER_PAGE);

        $claimCenter = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
        if (Setting::couponClaimEnabled()) {
            $claimCenter = UserCoupon::claimable($userId, max(1, (int)input('cpage', 1)), self::COUPON_CLAIM_PER_PAGE);
        }

        $this->view('user/coupons', [
            'rows'          => $mine['rows'],
            'total'         => $mine['total'],
            'page'          => $page,
            'perPage'       => self::COUPON_PER_PAGE,
            'status'        => $status,
            'claimCenter'   => $claimCenter,
            'couponEnabled' => Setting::couponEnabled(),
            'claimEnabled'  => Setting::couponClaimEnabled(),
            'stats'         => UserCoupon::statsForUser($userId),
            'title'         => '我的优惠券 - ' . Setting::get('site_name'),
        ]);
    }

    /**
     * 自主领取优惠券（AJAX）
     *
     * 与会话级限流配合，防止刷券；真正的一致性由 UserCoupon::claim 的事务 + 行锁保证。
     */
    public function claimCoupon(): void
    {
        Auth::requireUser();
        $this->requirePost();

        if (!Setting::couponClaimEnabled()) {
            $this->jsonError('领券中心当前已关闭');
        }

        $userId   = Auth::userId();
        $couponId = (int)input('coupon_id', 0);
        if ($couponId <= 0) {
            $this->jsonError('请选择要领取的优惠券');
        }

        $throttleKey = 'coupon_claim:' . $userId;
        if (Auth::tooManyAttempts($throttleKey, self::CLAIM_MAX, self::CLAIM_WINDOW)) {
            log_write('coupon_claim_throttled', '领券过于频繁', ['user_id' => $userId]);
            $this->jsonError('领取过于频繁，请稍后再试', 429);
        }
        Auth::hitAttempt($throttleKey);

        $result = UserCoupon::claim($couponId, $userId);
        if (!$result['ok']) {
            $this->jsonError($result['msg']);
        }

        Auth::clearAttempt($throttleKey);

        $holds = UserCoupon::countForUser($couponId, $userId);
        $this->jsonOk([
            'msg'  => $result['msg'],
            'mine' => $holds,
        ]);
    }

    /**
     * 结算试算（AJAX）：某商品 + 金额下，当前用户可用的券及各自减免额
     *
     * 供商品详情页动态渲染用券下拉框；提交时服务端仍会重新校验，不信任前端结果。
     */
    public function couponQuote(): void
    {
        Auth::requireUser();
        $this->requirePost();

        if (!Setting::couponEnabled()) {
            $this->jsonOk(['list' => []]);
        }

        $userId    = Auth::userId();
        $productId = (int)input('product_id', 0);
        $amount    = BalanceLog::normalize((string)input('amount', '0'));

        $product = Product::find($productId);
        if (!$product || (int)$product['status'] !== 1) {
            $this->jsonError('商品不存在或已下架', 404);
        }
        if (bccomp($amount, '0', BalanceLog::SCALE) <= 0) {
            $this->jsonOk(['list' => []]);
        }

        // 以服务端商品价为准，避免前端传任意金额试探
        $amount = BalanceLog::normalize($product['price']);

        $list = UserCoupon::usableForProduct($userId, $productId, $amount);

        $this->jsonOk([
            'list' => array_map(static function (array $it): array {
                return [
                    'user_coupon_id' => (int)$it['user_coupon_id'],
                    'name'           => $it['name'],
                    'discount'       => money($it['discount']),
                    'describe'       => $it['describe'],
                    'expires_at'     => $it['expires_at'],
                ];
            }, $list),
        ]);
    }
}
