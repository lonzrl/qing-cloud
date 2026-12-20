<?php

namespace App\Controllers\admin;

use App\Auth;
use App\Controllers\BaseController;
use App\Models\Setting;

/**
 * 后台系统设置（站点 / CUS 用户与积分 / 签到 / 捐赠 / 邮件 / MNBT）
 */
class SettingController extends BaseController
{
    private const ALLOWED_KEYS = [
        'site_name', 'site_subtitle', 'site_keywords', 'site_description',
        'site_icp', 'site_police', 'site_contact_qq', 'site_contact_tg', 'site_notice', 'site_announce',
        'order_expire_min',
        'demo_pay_enabled',
        'donate_desc',
        'smtp_enabled', 'smtp_host', 'smtp_port', 'smtp_encryption',
        'smtp_username', 'smtp_password', 'smtp_from_email', 'smtp_from_name', 'smtp_timeout',
        'cus_switch', 'cus_app_url', 'cus_register_switch',
        'cus_admin_token', 'cus_points_switch', 'cus_points_per_yuan',
        'checkin_enabled', 'checkin_reward_points',
        'mnbt_switch', 'mnbt_api_url', 'mnbt_bh', 'mnbt_key', 'mnbt_keye', 'mnbt_vs',
        'mnbt_timeout', 'mnbt_connect_timeout', 'mnbt_max_retry', 'mnbt_default_prefix',
    ];

    /** 表单开关字段按「表单归属」处理：每个页签只管自己的开关，
     *  未提交时补 0，避免越界改写其它页签的配置。 */
    private const GROUP_SWITCHES = [
        'mail'    => ['smtp_enabled'],
        'cus'     => ['cus_switch', 'cus_register_switch', 'cus_points_switch'],
        'checkin' => ['checkin_enabled'],
        'mnbt'    => ['mnbt_switch'],
        'donate'  => ['donate_enabled'],
    ];

    /** 留空表示「不修改」的密钥类字段（按表单分组） */
    private const SECRET_FIELDS = [
        'mail' => ['smtp_password'],
        'mnbt' => ['mnbt_key', 'mnbt_keye'],
        'cus'  => ['cus_admin_token'],
    ];

    public function index(): void
    {
        Auth::requireAdmin();

        // 旧版单宝塔配置自动转为节点（仅节点表为空时执行一次）
        \App\Models\MnbtNode::migrateLegacy();

        $editId = (int)($_GET['edit'] ?? 0);

        $this->adminView('admin/setting', [
            'settings'      => Setting::all(),
            'smtpReady'     => Setting::smtpConfigured(),
            'mnbtReady'     => Setting::mnbtConfigured(),
            'mnbtNodes'     => \App\Models\MnbtNode::all(false),
            'mnbtEditNode'  => $editId > 0 ? \App\Models\MnbtNode::find($editId) : null,
            'mnbtNodeTableReady' => \App\Models\MnbtNode::tableExists(),
            'donateReady'   => Setting::donateReady(),
            'cusReady'      => \App\Cus\CusClient::configured(),
            'pointsReady'   => \App\Cus\CusClient::pointsReady(),
            'title'         => '系统设置',
        ]);
    }

    public function save(): void
    {
        Auth::requireAdmin();
        $this->requirePost();

        $group = (string)input('group', 'all');
        $data  = [];

        foreach (self::ALLOWED_KEYS as $k) {
            if (!array_key_exists($k, $_POST)) {
                continue;
            }
            $v = $_POST[$k];
            $v = is_string($v) ? trim($v) : $v;
            $data[$k] = $v;
        }

        // 开关型字段：仅处理「当前提交表单」自己的开关，未勾选时补 0
        $groupSwitches = self::GROUP_SWITCHES[$group] ?? [];
        foreach ($groupSwitches as $k) {
            $data[$k] = array_key_exists($k, $_POST) ? (string)$_POST[$k] : '0';
            $data[$k] = $data[$k] === '1' ? '1' : '0';
        }

        if ($group === 'mail') {
            // SMTP 密码留空表示"不修改"，避免误清空已保存的授权码
            if (array_key_exists('smtp_password', $data) && $data['smtp_password'] === '') {
                unset($data['smtp_password']);
            }
        }

        // ---------- 密钥类字段：留空 = 不修改 ----------
        foreach ((self::SECRET_FIELDS[$group] ?? []) as $sk) {
            if (array_key_exists($sk, $data) && $data[$sk] === '') {
                unset($data[$sk]);
            }
        }

        // ---------- SMTP 字段校验 ----------
        if (isset($data['smtp_encryption']) && !in_array($data['smtp_encryption'], ['ssl', 'tls', 'none'], true)) {
            $data['smtp_encryption'] = 'ssl';
        }
        if (isset($data['smtp_port'])) {
            $p = (int)$data['smtp_port'];
            $data['smtp_port'] = ($p > 0 && $p < 65536) ? (string)$p : '465';
        }
        if (isset($data['smtp_timeout'])) {
            $t = (int)$data['smtp_timeout'];
            $data['smtp_timeout'] = ($t >= 5 && $t <= 60) ? (string)$t : '15';
        }
        if (isset($data['smtp_from_email']) && $data['smtp_from_email'] !== ''
            && filter_var($data['smtp_from_email'], FILTER_VALIDATE_EMAIL) === false) {
            flash_set('danger', '发件人邮箱格式不正确');
            redirect(url('admin/setting/index', ['tab' => 'mail']));
        }
        // ---------- MNBT 字段规范化 ----------
        if (isset($data['mnbt_api_url'])) {
            $u = trim((string)$data['mnbt_api_url']);
            // 允许用户直接粘贴到 api/api.php，统一裁到站点根，避免拼出双路径
            if ($u !== '') {
                $u = preg_replace('#/api/api\.php.*$#i', '', $u);
                $u = rtrim($u, '/');
                if (!preg_match('#^https?://#i', $u)) {
                    $u = 'http://' . $u;
                }
            }
            $data['mnbt_api_url'] = $u;
        }
        if (isset($data['mnbt_vs'])) {
            $vs = preg_replace('/\D/', '', (string)$data['mnbt_vs']);
            $data['mnbt_vs'] = $vs === '' ? '16' : $vs;
        }
        if (isset($data['mnbt_timeout'])) {
            $t = (int)$data['mnbt_timeout'];
            $data['mnbt_timeout'] = (string)(($t >= 5 && $t <= 60) ? $t : 15);
        }
        if (isset($data['mnbt_connect_timeout'])) {
            $t = (int)$data['mnbt_connect_timeout'];
            $data['mnbt_connect_timeout'] = (string)(($t >= 3 && $t <= 30) ? $t : 10);
        }
        if (isset($data['mnbt_max_retry'])) {
            $t = (int)$data['mnbt_max_retry'];
            $data['mnbt_max_retry'] = (string)(($t >= 0 && $t <= 10) ? $t : 2);
        }
        if (isset($data['mnbt_default_prefix'])) {
            // 前缀仅允许字母/数字/下划线，且必须以字母开头（MNBT 账号首字符为字母更稳妥）
            $pfx = preg_replace('/[^A-Za-z0-9_]/', '', (string)$data['mnbt_default_prefix']);
            $pfx = ltrim($pfx, '0123456789_');
            $data['mnbt_default_prefix'] = mb_substr($pfx !== '' ? $pfx : 'ly', 0, 12);
        }
        if ($group === 'mnbt' && isset($data['mnbt_switch']) && $data['mnbt_switch'] === '1') {
            // 开启但关键项缺失：明确提醒，避免商品配好了却开不出来
            $apiUrl = trim((string)($data['mnbt_api_url'] ?? Setting::get('mnbt_api_url', '')));
            $apiKey = trim((string)($data['mnbt_key'] ?? Setting::get('mnbt_key', '')));
            if ($apiUrl === '' || $apiKey === '') {
                flash_set('warning', 'MNBT 已开启，但接口地址 / API 密钥尚未填写完整，'
                    . '此时商品无法自动开通主机。请补齐后点击「测试连接」确认可用。');
            } elseif (!\App\Models\MnbtNode::hasUsableNode()) {
                flash_set('warning', 'MNBT 已开启，但还没有可用的宝塔节点。'
                    . '请在下方的「宝塔节点」中添加 mn_bh 与调用密钥，再为商品选择开通节点。');
            }
        }

        // ---------- CUS 用户系统字段规范化 ----------
        if (isset($data['cus_app_url'])) {
            $u = trim((string)$data['cus_app_url']);
            if ($u !== '' && !preg_match('#^https?://#i', $u)) {
                $u = 'https://' . $u;
            }
            $data['cus_app_url'] = rtrim($u, '/');
        }
        if (isset($data['cus_admin_token'])) {
            $data['cus_admin_token'] = trim((string)$data['cus_admin_token']);
        }
        if (isset($data['cus_points_per_yuan'])) {
            $ratio = trim((string)$data['cus_points_per_yuan']);
            $data['cus_points_per_yuan'] = (is_numeric($ratio) && (float)$ratio > 0)
                ? rtrim(rtrim(number_format((float)$ratio, 2, '.', ''), '0'), '.')
                : '100';
        }
        if ($group === 'cus' && isset($data['cus_switch']) && $data['cus_switch'] === '1') {
            $base = trim((string)($data['cus_app_url'] ?? Setting::get('cus_app_url', '')));
            if ($base === '') {
                flash_set('warning', 'CUS 登录已开启，但站点地址为空，前台将无法登录。');
            }
        }
        if ($group === 'cus' && isset($data['cus_points_switch']) && $data['cus_points_switch'] === '1') {
            $token = $data['cus_admin_token'] ?? (string)Setting::get('cus_admin_token', '');
            if (trim($token) === '') {
                flash_set('warning', '积分功能已开启，但 CUS 管理 API Token 尚未填写，签到与积分兑换将不可用。'
                    . '请到 CUS 后台「API Token」页创建带 points:write 权限的 Token。');
            }
        }
        // ---------- 签到字段规范化 ----------
        if (isset($data['checkin_reward_points'])) {
            $p = (int)$data['checkin_reward_points'];
            $data['checkin_reward_points'] = (string)($p > 0 && $p <= 100000 ? $p : 10);
        }

        Setting::setMany($data);
        log_write('admin_setting_save', '更新系统设置（' . $group . '）', array_keys($data));
        flash_set('success', '设置已保存');

        $tabs = ['site', 'mail', 'mnbt', 'cus', 'checkin', 'donate'];
        $tab  = in_array($group, $tabs, true) ? $group : 'site';
        redirect(url('admin/setting/index', ['tab' => $tab]));
    }

    /**
     * 上传捐赠收款码（1.7.9）
     *
     * which=ali（支付宝）/ wechat（微信）；图片落 uploads/donate/，
     * 路径写 setting（donate_qr_ali_path / donate_qr_wechat_path），旧图自动清理。
     */
    public function uploadDonate(): void
    {
        Auth::requireAdmin();
        $this->requirePost();

        $which = (string)input('which');
        if (!in_array($which, ['ali', 'wechat'], true)) {
            flash_set('danger', '参数错误');
            redirect(url('admin/setting/index', ['tab' => 'donate']));
        }

        $field  = $which === 'wechat' ? 'qr_wechat' : 'qr_ali';
        $label  = $which === 'wechat' ? '微信' : '支付宝';
        $file   = $_FILES[$field] ?? null;

        if (!$file || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            flash_set('danger', '请选择要上传的' . $label . '收款码图片');
            redirect(url('admin/setting/index', ['tab' => 'donate']));
        }
        if ((int)$file['size'] > 2 * 1024 * 1024) {
            flash_set('danger', '图片不能超过 2MB');
            redirect(url('admin/setting/index', ['tab' => 'donate']));
        }

        $allowExt = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowExt, true)) {
            flash_set('danger', '仅支持 JPG / PNG / WebP 格式');
            redirect(url('admin/setting/index', ['tab' => 'donate']));
        }

        // 真实图片校验（防止伪造扩展名的非图片文件落库）
        $info = @getimagesize((string)$file['tmp_name']);
        if ($info === false || empty($info[0]) || empty($info[1])) {
            flash_set('danger', '文件不是有效的图片，请重新选择');
            redirect(url('admin/setting/index', ['tab' => 'donate']));
        }
        if ((int)$info[0] < 50 || (int)$info[1] < 50) {
            flash_set('danger', '图片尺寸过小（至少 50×50），请上传完整的收款码');
            redirect(url('admin/setting/index', ['tab' => 'donate']));
        }

        $dir = LY_ROOT . '/uploads/donate';
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            flash_set('danger', '无法创建上传目录 uploads/donate，请检查目录权限');
            redirect(url('admin/setting/index', ['tab' => 'donate']));
        }

        // 文件名完全随机，不采用用户输入；扩展名取白名单内的原始值（便于浏览器识别 MIME）
        $name = 'qr_' . $which . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dest = $dir . '/' . $name;
        if (!move_uploaded_file((string)$file['tmp_name'], $dest)) {
            flash_set('danger', '保存图片失败，请检查 uploads/donate 目录是否可写');
            redirect(url('admin/setting/index', ['tab' => 'donate']));
        }
        @chmod($dest, 0644);

        // 旧图清理 + 写配置
        $key = $which === 'wechat' ? 'donate_qr_wechat_path' : 'donate_qr_ali_path';
        $old = trim((string)Setting::get($key, ''));
        if ($old !== '' && !str_contains($old, '..') && is_file(LY_ROOT . '/' . ltrim($old, '/'))) {
            @unlink(LY_ROOT . '/' . ltrim($old, '/'));
        }
        Setting::set($key, 'uploads/donate/' . $name);

        log_write('donate_upload', '上传' . $label . '收款码 ' . $name, ['size' => (int)$file['size']]);
        flash_set('success', $label . '收款码已更新，前台即时生效');
        redirect(url('admin/setting/index', ['tab' => 'donate']));
    }

    /** 移除捐赠收款码 */
    public function removeDonate(): void
    {
        Auth::requireAdmin();
        $this->requirePost();

        $which = (string)input('which');
        if (!in_array($which, ['ali', 'wechat'], true)) {
            flash_set('danger', '参数错误');
            redirect(url('admin/setting/index', ['tab' => 'donate']));
        }

        $key = $which === 'wechat' ? 'donate_qr_wechat_path' : 'donate_qr_ali_path';
        $old = trim((string)Setting::get($key, ''));
        if ($old !== '' && !str_contains($old, '..') && is_file(LY_ROOT . '/' . ltrim($old, '/'))) {
            @unlink(LY_ROOT . '/' . ltrim($old, '/'));
        }
        Setting::set($key, '');

        log_write('donate_remove', '移除收款码 ' . ($which === 'wechat' ? '微信' : '支付宝'));
        flash_set('success', '收款码已移除');
        redirect(url('admin/setting/index', ['tab' => 'donate']));
    }

    /**
     * 合并「表单当前值」与「已保存配置」，得到测试连接实际使用的配置
     *
     * 规则：POST 未出现或为空串 → 沿用已保存值（密钥输入框留空 = 不修改）；
     *       POST 有值 → 规范化后覆盖（api_url 裁剪、mn_vs 去非数字、超时钳制）。
     *
     * @param array $saved Setting::mnbt() 结构
     * @param array $post  表单片段
     */
    public static function mergeMnbtFormConfig(array $saved, array $post): array
    {
        $cfg = $saved;

        // 与保存逻辑保持一致：裁掉 /api/api.php 后缀、补协议
        $normUrl = static function (string $u): string {
            $u = preg_replace('#/api/api\.php.*$#i', '', $u);
            $u = rtrim($u, '/');
            if ($u !== '' && !preg_match('#^https?://#i', $u)) {
                $u = 'http://' . $u;
            }
            return $u;
        };
        // mn_vs：仅保留数字（1.82 → 182）；无数字回落已保存值
        $normVs = static function (string $v) use ($saved): string {
            $d = preg_replace('/\D/', '', $v);
            return $d === '' ? (string)($saved['mn_vs'] ?? '16') : $d;
        };
        $clamp = static function (int $min, int $max) {
            return static function (string $v) use ($min, $max): int {
                return max($min, min($max, (int)$v));
            };
        };

        $take = static function (string $postKey, string $cfgKey, ?callable $norm = null) use ($post, &$cfg): void {
            if (!array_key_exists($postKey, $post)) {
                return;
            }
            $v = trim((string)$post[$postKey]);
            if ($v === '') {
                return;
            }
            $cfg[$cfgKey] = $norm ? $norm($v) : $v;
        };

        $take('mnbt_api_url', 'api_url', $normUrl);
        $take('mnbt_bh', 'mn_bh');
        $take('mnbt_key', 'mn_key');
        $take('mnbt_keye', 'mn_keye');
        $take('mnbt_vs', 'mn_vs', $normVs);
        $take('mnbt_timeout', 'timeout', $clamp(5, 60));
        $take('mnbt_connect_timeout', 'connect_timeout', $clamp(3, 30));

        return $cfg;
    }

    /**
     * 保存宝塔节点（新增 / 编辑）
     */
    public function mnbtNodeSave(): void
    {
        Auth::requireAdmin();
        $this->requirePost();

        if (!\App\Models\MnbtNode::tableExists()) {
            flash_set('danger', '数据库尚未升级：请先访问 install.php 进入升级模式，补全宝塔节点表与字段。');
            redirect(url('admin/setting/index', ['tab' => 'mnbt']));
        }

        $id   = (int)input('id');
        $bh   = trim((string)input('mn_bh'));
        $keye = trim((string)input('mn_keye'));

        if ($bh === '') {
            flash_set('danger', '宝塔编号 mn_bh 不能为空');
            redirect(url('admin/setting/index', ['tab' => 'mnbt', 'edit' => $id]));
        }
        if ($id <= 0 && $keye === '') {
            flash_set('danger', '宝塔调用密钥 mn_keye 不能为空');
            redirect(url('admin/setting/index', ['tab' => 'mnbt']));
        }
        if ($id > 0 && !\App\Models\MnbtNode::find($id)) {
            flash_set('danger', '节点不存在或已被删除');
            redirect(url('admin/setting/index', ['tab' => 'mnbt']));
        }

        $data = [
            'name'    => (string)input('name'),
            'mn_bh'   => $bh,
            'mn_keye' => $keye,
            'status'  => (int)input('status', 1) === 0 ? 0 : 1,
            'sort'    => (int)input('sort', 0),
        ];

        if ($id > 0) {
            \App\Models\MnbtNode::update($id, $data);
            log_write('mnbt_node_save', '更新 MNBT 宝塔节点 #' . $id, ['mn_bh' => $bh]);
            flash_set('success', '节点已更新');
        } else {
            $id = \App\Models\MnbtNode::create($data);
            log_write('mnbt_node_save', '新增 MNBT 宝塔节点 #' . $id, ['mn_bh' => $bh]);
            flash_set('success', '节点已添加，可在商品编辑页选择该节点');
        }

        redirect(url('admin/setting/index', ['tab' => 'mnbt']));
    }

    /** 删除宝塔节点 */
    public function mnbtNodeDelete(): void
    {
        Auth::requireAdmin();
        $this->requirePost();

        $id = (int)input('id');
        if ($id > 0) {
            \App\Models\MnbtNode::delete($id);
            log_write('mnbt_node_delete', '删除 MNBT 宝塔节点 #' . $id);
            flash_set('success', '节点已删除；已使用该节点的商品会回落到自动选择');
        }
        redirect(url('admin/setting/index', ['tab' => 'mnbt']));
    }

    /**
     * 测试 MNBT 接口连通性
     * 支持三种场景：
     *   · 传 node_id：测试已保存的宝塔节点；
     *   · 传 mn_bh + mn_keye：测试节点表单里尚未保存的配置；
     *   · 都不传：测试「自动选择」节点（或旧版单宝塔配置）。
     * 表单里的接口地址 / API 密钥 / 版本可直接覆盖已保存值（无需先保存）。
     */
    public function testMnbt(): void
    {
        Auth::requireAdmin();
        $this->requirePost();

        $base = Setting::mnbt();
        $nodeId = (int)input('node_id', 0);
        $bh     = trim((string)input('mn_bh'));
        $keye   = trim((string)input('mn_keye'));

        $node = null;
        if ($nodeId > 0) {
            $node = \App\Models\MnbtNode::find($nodeId);
            if ($node === null) {
                $this->jsonError('节点不存在或已被删除');
            }
        } elseif ($bh === '' && $keye === '') {
            // 全局「测试连接」：优先测第一个启用节点
            $node = \App\Models\MnbtNode::find(0);
        }
        if ($node !== null) {
            $base['mn_bh']   = (string)$node['mn_bh'];
            $base['mn_keye'] = (string)$node['mn_keye'];
        }
        if ($bh !== '') {
            $base['mn_bh'] = $bh;
        }
        if ($keye !== '') {
            $base['mn_keye'] = $keye;
        }

        $cfg = self::mergeMnbtFormConfig($base, [
            'mnbt_api_url'         => (string)input('mnbt_api_url'),
            'mnbt_bh'              => '',
            'mnbt_key'             => (string)input('mnbt_key'),
            'mnbt_keye'            => '',
            'mnbt_vs'              => (string)input('mnbt_vs'),
            'mnbt_timeout'         => (string)input('mnbt_timeout'),
            'mnbt_connect_timeout' => (string)input('mnbt_connect_timeout'),
        ]);

        $missing = [];
        foreach (['api_url' => '接口地址', 'mn_bh' => '宝塔编号', 'mn_key' => 'API 密钥', 'mn_keye' => '宝塔调用密钥'] as $k => $label) {
            if (trim((string)$cfg[$k]) === '') {
                $missing[] = $label;
            }
        }
        if ($missing) {
            $this->jsonError('请先完整填写：' . implode('、', $missing));
        }

        try {
            $client = new \App\Mnbt\MnbtClient($cfg);
            $r = $client->testConnection();
            $this->jsonOk(['msg' => '连接成功：' . ($r['msg'] ?: 'MNBT 接口可用，密钥校验通过')]);
        } catch (\Throwable $e) {
            $this->jsonError('测试失败：' . $e->getMessage());
        }
    }

    /** 测试 CUS 连通性 */
    public function testCus(): void
    {
        Auth::requireAdmin();
        $this->requirePost();

        if (!\App\Cus\CusClient::configured()) {
            $this->jsonError('请先填写 CUS 站点地址并开启 CUS 登录');
        }

        try {
            $r = \App\Cus\CusClient::testConnection();
            $this->jsonOk(['msg' => '连接成功：CUS v' . $r['version'] . '（' . $r['time'] . '）']);
        } catch (\Throwable $e) {
            $this->jsonError('测试失败：' . $e->getMessage());
        }
    }

    /** 测试 SMTP 发信 */
    public function testMail(): void
    {
        Auth::requireAdmin();
        $this->requirePost();

        if (!Setting::smtpConfigured()) {
            $this->jsonError('请先完整填写 SMTP 配置（服务器、账号、授权码、发件人邮箱）并开启邮件服务');
        }

        $to = trim((string)input('to'));
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            $this->jsonError('请输入有效的收件邮箱');
        }

        // 注意：这里用当前已保存的配置发信。
        // 用户若刚修改表单未保存，请先点「保存设置」再测试。
        $ok = \App\Mail\MailService::sendTest($to);

        if ($ok) {
            $this->jsonOk(['msg' => '测试邮件已发送至 ' . $to . '，请查收收件箱与垃圾箱']);
        } else {
            $this->jsonError('发送失败：' . (\App\Mail\MailService::lastError() ?: '请检查 SMTP 配置'));
        }
    }

    /** 测试 CUS 管理 API Token（积分读写权限） */
    public function testCusPoints(): void
    {
        Auth::requireAdmin();
        $this->requirePost();

        if (trim((string)Setting::get('cus_admin_token', '')) === '') {
            $this->jsonError('请先填写 CUS 管理 API Token');
        }

        try {
            $r = \App\Cus\CusClient::testAdminToken();
            $this->jsonOk(['msg' => '管理 API 连通正常，可读取用户列表（共 ' . $r['total'] . ' 人）']);
        } catch (\Throwable $e) {
            $this->jsonError('测试失败：' . $e->getMessage());
        }
    }
}
