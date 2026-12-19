<?php

namespace App\Controllers;

use App\Auth;
use App\Cus\CusClient;
use App\Cus\CusException;
use App\Database;
use App\Mail\MailService;
use App\Models\Order;
use App\Models\Setting;

/**
 * 支付：CUS 积分支付 / 演示支付
 *
 * 积分支付为服务端主动扣减：
 *   用户确认 → 管理 API Token 扣减 cus_uid 对应积分 → 本地订单置为已支付并发货
 */
class PayController extends BaseController
{
    /**
     * CUS 积分支付
     *
     * 防重复扣减：同一订单用 MySQL 命名锁串行化，并在锁内重新检查订单状态。
     */
    public function pointsPay(): void
    {
        Auth::requireUser();
        $this->requirePost();

        $id    = (int)input('id');
        $user  = Auth::user();
        $order = Order::findForUser($id, (int)$user['id']);

        if (!$order) {
            flash_set('danger', '订单不存在');
            redirect(url('order/list'));
        }
        if ((int)$order['status'] !== Order::STATUS_PENDING) {
            flash_set('warning', '该订单已支付或已关闭');
            redirect(url('order/detail', ['id' => $id]));
        }
        if (in_array((string)$order['pay_channel'], ['balance', 'free'], true)) {
            redirect(url('order/detail', ['id' => $id]));
        }
        if (!CusClient::pointsReady()) {
            flash_set('danger', '站点尚未开通 CUS 积分支付，请联系管理员');
            redirect(url('order/pay', ['id' => $id]));
        }

        $token = Auth::cusToken();
        if ($token === '') {
            flash_set('danger', 'CUS 登录授权已过期，请退出登录后重新授权再支付');
            redirect(url('order/pay', ['id' => $id]));
        }

        $uid    = trim((string)($user['cus_uid'] ?? ''));
        $amount = money($order['pay_amount']);
        $points = CusClient::pointsForAmount($amount);
        if ($uid === '' || $points <= 0) {
            flash_set('danger', '订单信息异常，无法使用积分支付');
            redirect(url('order/pay', ['id' => $id]));
        }

        // 先查一次积分，余额不足直接返回，避免无效扣减请求
        try {
            $balance = CusClient::readPoints($token);
            if ($balance < $points) {
                flash_set('danger', '积分不足：本单需要 ' . $points . ' 积分，当前仅有 ' . $balance . ' 积分');
                redirect(url('order/pay', ['id' => $id]));
            }
        } catch (\Throwable $e) {
            flash_set('danger', '积分查询失败：' . $e->getMessage());
            redirect(url('order/pay', ['id' => $id]));
        }

        $db     = Database::instance();
        $lock   = 'ly_points_pay_' . $id;
        $locked = (int)$db->value('SELECT GET_LOCK(?, 5)', [$lock]) === 1;
        if (!$locked) {
            flash_set('warning', '支付处理中，请稍候再试');
            redirect(url('order/pay', ['id' => $id]));
        }

        $flashType = 'success';
        $flashMsg  = '';
        $deducted  = false;
        $refunded  = false;

        try {
            // 锁内重新读取，防止双击 / 并发重复扣积分
            $fresh = Order::find($id);
            if (!$fresh || (int)$fresh['status'] !== Order::STATUS_PENDING) {
                $flashType = 'warning';
                $flashMsg  = '订单已支付，无需重复付款';
            } else {
                $result   = CusClient::deductPoints($uid, $points, '晴云订单支付 ' . $fresh['order_no'], $fresh['order_no']);
                $deducted = true;

                try {
                    $tradeNo = 'CUS' . (int)($result['log_id'] ?? 0) . '-' . $fresh['order_no'];
                    $done    = Order::markPaid($id, $tradeNo, json_encode([
                        'source'  => 'cus_points',
                        'points'  => $points,
                        'balance' => $result['balance'] ?? null,
                        'log_id'  => $result['log_id'] ?? null,
                    ], JSON_UNESCAPED_UNICODE));
                } catch (\Throwable $e) {
                    // 扣积分成功但发货失败：订单仍未支付时原路退回积分
                    $check = Order::find($id);
                    if ($check && (int)$check['status'] === Order::STATUS_PENDING) {
                        try {
                            CusClient::refundPoints($uid, $points, '订单发货失败退还 ' . $fresh['order_no'], $fresh['order_no'] . '-R');
                            $refunded = true;
                        } catch (\Throwable $re) {
                            log_write('points_refund_failed', '积分退还失败：' . $re->getMessage(), ['order_id' => $id]);
                        }
                    }
                    throw $e;
                }

                if ($done) {
                    MailService::sendDelivery($id);
                }
                log_write('points_pay_ok', '积分支付成功：' . $fresh['order_no'], [
                    'order_id' => $id,
                    'points'   => $points,
                    'balance'  => $result['balance'] ?? null,
                ]);
                $flashMsg = '积分支付成功，已扣除 ' . $points . ' 积分，面板信息已分配。';
            }
        } catch (CusException $e) {
            $flashType = 'danger';
            if ($e->getBizCode() === 3002) {
                $flashMsg = '积分不足，支付失败：' . $e->getMessage();
            } elseif ($e->getBizCode() === 1005) {
                $flashType = 'warning';
                $flashMsg  = '操作过于频繁，请稍后再试';
            } else {
                $flashMsg = '积分支付失败：' . $e->getMessage();
            }
            log_write('points_pay_error', $flashMsg, ['order_id' => $id, 'points' => $points]);
        } catch (\Throwable $e) {
            $flashType = 'danger';
            $flashMsg  = $deducted
                ? ($refunded ? '发货失败，已自动退回 ' . $points . ' 积分，请稍后重试' : '发货失败，积分可能未退回，请联系客服处理')
                : '积分支付失败：' . $e->getMessage();
            log_write('points_pay_error', $flashMsg, ['order_id' => $id]);
        } finally {
            $db->value('SELECT RELEASE_LOCK(?)', [$lock]);
        }

        flash_set($flashType, $flashMsg !== '' ? $flashMsg : '支付处理完成');
        redirect(url('order/detail', ['id' => $id]));
    }

    /**
     * 演示支付（无外网回调时使用）
     * 仅在后台开启「演示支付」开关后可用，用于完整演示下单 → 发货链路
     */
    public function demoPay(): void
    {
        if (!Setting::demoPayEnabled()) {
            flash_set('danger', '演示支付功能已关闭');
            redirect(url('home/index'));
        }

        $orderNo = (string)input('out_trade_no');
        $order   = Order::findByNo($orderNo);
        if (!$order) {
            flash_set('danger', '订单不存在');
            redirect(url('order/list'));
        }

        if ((int)$order['status'] !== Order::STATUS_PENDING) {
            redirect(url('order/detail', ['id' => (int)$order['id']]));
        }
        if ((string)$order['pay_channel'] === 'balance') {
            flash_set('warning', '该订单已通过余额支付完成');
            redirect(url('order/detail', ['id' => (int)$order['id']]));
        }

        $tradeNo = 'DEMO' . date('YmdHis') . random_int(1000, 9999);
        $done = Order::markPaid((int)$order['id'], $tradeNo, '{"demo":true}');
        log_write('demo_pay', '演示支付完成：' . $order['order_no'], ['trade_no' => $tradeNo]);

        if ($done) {
            MailService::sendDelivery((int)$order['id']);
        }

        flash_set('success', '【演示模式】已模拟支付成功，系统已自动发货！');
        redirect(url('order/detail', ['id' => (int)$order['id']]));
    }
}
