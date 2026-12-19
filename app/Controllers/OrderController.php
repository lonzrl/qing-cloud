<?php

namespace App\Controllers;

use App\Auth;
use App\Cus\CusClient;
use App\Mail\MailService;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;

/**
 * 订单：下单 / 支付（CUS 积分）/ 查看
 */
class OrderController extends BaseController
{
    /**
     * 当前可用的支付通道：CUS 积分支付 + 捐赠扫码（可选）
     *
     * @return string[]
     */
    private function allowedChannels(): array
    {
        $allowed = ['points'];
        if (Setting::donateReady()) {
            $allowed[] = 'donate';
        }
        return $allowed;
    }

    /** 下单 */
    public function create(): void
    {
        Auth::requireUser();
        $this->requirePost();

        $productId = (int)input('product_id');
        $channel   = input('pay_channel', 'points');
        $allowed   = $this->allowedChannels();
        if (!in_array($channel, $allowed, true)) {
            $channel = $allowed[0];
        }
        $useBalance = input('use_balance', '0') === '1';
        $userCouponId = (int)input('user_coupon_id', 0);

        $product = Product::find($productId);
        if (!$product || (int)$product['status'] !== 1) {
            flash_set('danger', '商品不存在或已下架');
            redirect(url('home/index'));
        }

        $user = Auth::user();

        try {
            $order = Order::createWithStock($user, $product, $channel, $useBalance, $userCouponId ?: null);
        } catch (\RuntimeException $e) {
            flash_set('danger', $e->getMessage());
            redirect(url('product/show', ['id' => $productId]));
        }

        log_write('order_create', '创建订单 ' . $order['order_no'], [
            'order_id'        => $order['id'],
            'amount'          => $order['amount'],
            'coupon_discount' => $order['coupon_discount'],
            'pay_amount'      => $order['pay_amount'],
            'balance_paid'    => $order['balance_paid'],
        ]);

        // 纯余额 / 0 元免费单：下单已完成结算，直接进详情页看面板，并异步发发货通知
        if (in_array((string)$order['pay_channel'], ['balance', 'free'], true)) {
            flash_set('success', (string)$order['pay_channel'] === 'free'
                ? '免费领取成功！面板登录信息已自动分配，请查收。'
                : '余额支付成功！面板登录信息已自动分配，请查收。');
            MailService::sendDelivery((int)$order['id']);
            redirect(url('order/detail', ['id' => $order['id']]));
        }

        redirect(url('order/pay', ['id' => $order['id']]));
    }

    /** 支付页：CUS 积分支付 / 捐赠扫码 */
    public function pay(): void
    {
        order_auto_close(); // 用户回到支付页时清理超时订单
        Auth::requireUser();
        $id = (int)input('id');
        $user = Auth::user();
        $order = Order::findForUser($id, (int)$user['id']);

        if (!$order) {
            flash_set('danger', '订单不存在');
            redirect(url('order/list'));
        }

        if ((int)$order['status'] !== Order::STATUS_PENDING) {
            redirect(url('order/detail', ['id' => $id]));
        }

        if (in_array((string)$order['pay_channel'], ['balance', 'free'], true)) {
            redirect(url('order/detail', ['id' => $id]));
        }

        $payAmount = money($order['pay_amount']);
        if (bccomp($payAmount, '0.01', 2) < 0) {
            flash_set('warning', '该订单无需在线支付');
            redirect(url('order/detail', ['id' => $id]));
        }

        $allowed = $this->allowedChannels();
        $channel = (string)$order['pay_channel'];
        if (!in_array($channel, $allowed, true)) {
            $channel = $allowed[0];
            \App\Database::instance()->update('ly_orders', ['pay_channel' => $channel], 'id=?', [$id]);
        }
        if (input('channel') !== '') {
            $c = input('channel');
            if (in_array($c, $allowed, true) && $c !== $channel) {
                $channel = $c;
                \App\Database::instance()->update('ly_orders', ['pay_channel' => $channel], 'id=?', [$id]);
            }
        }

        // ---------- 捐赠扫码：无回调，展示收款码 + 人工核验 ----------
        if ($channel === 'donate') {
            $this->view('home/pay', [
                'order'          => $order,
                'channel'        => 'donate',
                'error'          => '',
                'demoEnabled'    => Setting::demoPayEnabled(),
                'donateQrAli'    => Setting::donateQr('ali'),
                'donateQrWechat' => Setting::donateQr('wechat'),
                'donateDesc'     => Setting::donateDesc(),
                'title'          => '订单支付 - ' . Setting::get('site_name'),
            ]);
            return;
        }

        // ---------- CUS 积分支付 ----------
        $pointsRequired = CusClient::pointsForAmount($payAmount);
        $pointsBalance  = null;
        $error          = '';
        $token          = Auth::cusToken();

        if (!CusClient::pointsReady()) {
            $error = '站点尚未开通 CUS 积分支付，请联系管理员完成「系统设置 → CUS 用户系统 → 积分支付」配置。';
        } elseif ($token === '') {
            $error = 'CUS 登录授权已过期，请退出登录后重新授权，再回来支付。';
        } else {
            try {
                $pointsBalance = CusClient::readPoints($token);
            } catch (\Throwable $e) {
                $error = '积分查询失败：' . $e->getMessage();
            }
        }

        $this->view('home/pay', [
            'order'          => $order,
            'channel'        => 'points',
            'pointsRequired' => $pointsRequired,
            'pointsBalance'  => $pointsBalance,
            'pointsPerYuan'  => CusClient::pointsPerYuan(),
            'pointsReady'    => CusClient::pointsReady(),
            'error'          => $error,
            'demoEnabled'    => Setting::demoPayEnabled(),
            'title'          => '订单支付 - ' . Setting::get('site_name'),
        ]);
    }

    /**
     * 捐赠支付：用户声明已完成付款（1.7.9）
     *
     * 无支付回调，买家扫码付款后主动声明；订单仍保持待支付，
     * 由管理员在后台核实到账后走 markPaid 自动发货。
     */
    public function claimDonate(): void
    {
        Auth::requireUser();
        $this->requirePost();

        $id   = (int)input('id');
        $user = Auth::user();
        $order = Order::findForUser($id, (int)$user['id']);
        if (!$order) {
            flash_set('danger', '订单不存在');
            redirect(url('order/list'));
        }
        if ((string)$order['pay_channel'] !== 'donate' || (int)$order['status'] !== Order::STATUS_PENDING) {
            flash_set('warning', '该订单无需声明付款');
            redirect(url('order/detail', ['id' => $id]));
        }

        Order::claimDonate($id, (int)$user['id']);
        log_write('donate_claim', '买家声明已完成付款 ' . $order['order_no'], [
            'order_id'  => (int)$order['id'],
            'pay_amount' => $order['pay_amount'],
        ]);
        flash_set('success', '已收到您的付款声明，管理员核实到账后将自动发货，请留意订单状态与邮件通知。');
        redirect(url('order/detail', ['id' => $id]));
    }

    /** 支付状态查询（积分支付为同步扣减，这里只返回本地状态） */
    public function queryStatus(): void
    {
        Auth::requireUser();
        $id = (int)input('id');
        $user = Auth::user();
        $order = Order::findForUser($id, (int)$user['id']);
        if (!$order) {
            $this->jsonError('订单不存在', 404);
        }

        $this->jsonOk([
            'status'    => (int)$order['status'],
            'delivered' => (int)$order['status'] >= Order::STATUS_DELIVERED,
        ]);
    }

    /** 订单详情（含面板信息） */
    public function detail(): void
    {
        Auth::requireUser();
        $id = (int)input('id');
        $user = Auth::user();
        $order = Order::findForUser($id, (int)$user['id']);

        if (!$order) {
            flash_set('danger', '订单不存在');
            redirect(url('order/list'));
        }

        $panel = null;
        if ((int)$order['status'] >= Order::STATUS_PAID) {
            $panel = Order::panel((int)$order['id']);
        }

        $isMnbt = Order::isMnbtOrder($order);
        $product = Product::find((int)$order['product_id']);

        // 一键登录入口：仅在「已开通成功」时才给出，避免把开通中/失败订单
        // 引到 MNBT 登录页（那里只会提示账号不存在，徒增困惑）
        $mnbtLoginReady = $isMnbt
            && (int)$order['deliver_status'] === Order::DELIVER_DONE
            && $panel !== null
            && Order::mnbtLoginTarget((int)$order['id'], (int)$user['id']) !== null;

        $this->view('order/detail', [
            'order'          => $order,
            'panel'          => $panel,
            'product'        => $product,
            'isMnbt'         => $isMnbt,
            'mnbtLoginReady' => $mnbtLoginReady,
            'deliverText'    => Order::DELIVER_STATUS_TEXT[(int)$order['deliver_status']] ?? '—',
            'title'          => '订单详情 - ' . Setting::get('site_name'),
        ]);
    }

    /** 面板信息直达 */
    public function panel(): void
    {
        Auth::requireUser();
        $id = (int)input('id');
        $user = Auth::user();
        $order = Order::findForUser($id, (int)$user['id']);
        if (!$order) {
            flash_set('danger', '订单不存在');
            redirect(url('order/list'));
        }
        redirect(url('order/detail', ['id' => $id]) . '#panel');
    }

    /**
     * MNBT 主机面板一键登录（安全中转）
     *
     * 为什么不直接把 MNBT 直链渲染到页面上：
     * MNBT 的一键登录地址形如
     *   {站点}/user/idcdl.php?gn=logine&username=x&password=y
     * 密码是明文 query 参数。若直接写进页面，会残留于：
     *   · 浏览器历史记录 / 前进后退栈
     *   · 页面源码（Ctrl+U 可见）
     *   · 截图、录屏、客服工单
     *   · 第三方脚本与浏览器插件可读的 DOM
     * 因此这里做服务端 302：页面只出现本站地址（不含密码），
     * 密码仅在「点击 → 服务端 → MNBT」这一跳中短暂存在于 Location 头。
     */
    public function mnbtLogin(): void
    {
        Auth::requireUser();
        $id   = (int)input('id');
        $user = Auth::user();

        $target = Order::mnbtLoginTarget($id, (int)$user['id']);
        if ($target === null) {
            flash_set('warning', '该订单暂无可用的主机面板，可能尚在开通中或开通失败。');
            redirect(url('order/detail', ['id' => $id]));
        }

        log_write('mnbt_oneclick_login', '用户一键登录 MNBT 面板', [
            'order_id' => $id,
            'user_id'  => (int)$user['id'],
            'username' => $target['username'],
        ]);

        header('Location: ' . $target['url'], true, 302);
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Referrer-Policy: no-referrer');
        exit;
    }

    /** 我的订单 */
    public function listing(): void
    {
        order_auto_close(); // 顺带清理超时未支付订单
        Auth::requireUser();
        $user = Auth::user();
        $page = max(1, (int)input('page', 1));
        $result = Order::forUser((int)$user['id'], $page, 10);

        $this->view('order/list', [
            'orders' => $result['rows'],
            'total'  => $result['total'],
            'page'   => $page,
            'perPage' => 10,
            'title'  => '我的订单 - ' . Setting::get('site_name'),
        ]);
    }
}
