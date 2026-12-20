<?php

namespace App\Controllers;

use App\Auth;
use App\Database;
use App\Mail\MailService;
use App\Models\BalanceLog;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;

/**
 * 支付：本站余额支付 / 演示支付
 *
 * 新订单在下单时即完成余额结算；本控制器主要处理历史待支付订单，
 * 以及管理员的演示支付。
 */
class PayController extends BaseController
{
    /** 余额支付待支付订单 */
    public function balancePay(): void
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

        $amount = money($order['pay_amount']);
        if (bccomp($amount, '0.01', 2) < 0) {
            flash_set('warning', '该订单无需支付');
            redirect(url('order/detail', ['id' => $id]));
        }

        $db     = Database::instance();
        $lock   = 'ly_balpay_' . $id;
        $locked = (int)$db->value('SELECT GET_LOCK(?, 5)', [$lock]) === 1;
        if (!$locked) {
            flash_set('warning', '支付处理中，请稍候再试');
            redirect(url('order/pay', ['id' => $id]));
        }

        $flashType = 'success';
        $flashMsg  = '';
        $debited   = false;
        $refunded  = false;

        try {
            $fresh = Order::find($id);
            if (!$fresh || (int)$fresh['status'] !== Order::STATUS_PENDING) {
                $flashType = 'warning';
                $flashMsg  = '订单已支付，无需重复付款';
            } else {
                $balance = User::balanceOf((int)$user['id']);
                if (bccomp($balance, $amount, 2) < 0) {
                    $flashType = 'danger';
                    $flashMsg  = '余额不足：应付 ¥' . $amount . '，当前余额 ¥' . $balance . '，请先使用积分兑换余额';
                } else {
                    $debited = BalanceLog::debit((int)$user['id'], $amount, 'consume', $id, '订单支付 ' . $fresh['order_no']);
                    if (!$debited) {
                        $flashType = 'danger';
                        $flashMsg  = '余额扣款失败，请稍后重试';
                    } else {
                        try {
                            $tradeNo = 'BAL' . date('YmdHis') . random_int(1000, 9999);
                            $done = Order::markPaid($id, $tradeNo, json_encode(['source' => 'balance'], JSON_UNESCAPED_UNICODE));
                            if ($done) {
                                MailService::sendDelivery($id);
                            }
                            $flashMsg = '余额支付成功，面板信息已分配。';
                            log_write('balance_pay_ok', '余额支付成功：' . $fresh['order_no'], ['order_id' => $id, 'amount' => $amount]);
                        } catch (\Throwable $e) {
                            $check = Order::find($id);
                            if ($check && (int)$check['status'] === Order::STATUS_PENDING) {
                                try {
                                    BalanceLog::credit((int)$user['id'], $amount, 'refund', $id, '订单支付失败退款 ' . $fresh['order_no']);
                                    $refunded = true;
                                } catch (\Throwable $re) {
                                    log_write('balance_refund_failed', '余额退款失败：' . $re->getMessage(), ['order_id' => $id]);
                                }
                            }
                            throw $e;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            $flashType = 'danger';
            $flashMsg  = $debited
                ? ($refunded ? '支付失败，余额已退回，请稍后重试' : '支付失败，余额可能未退回，请联系客服')
                : '支付失败：' . $e->getMessage();
            log_write('balance_pay_error', $flashMsg, ['order_id' => $id]);
        } finally {
            $db->value('SELECT RELEASE_LOCK(?)', [$lock]);
        }

        flash_set($flashType, $flashMsg);
        redirect(url('order/detail', ['id' => $id]));
    }

    /** 演示支付（仅后台开启演示开关时可用） */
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
