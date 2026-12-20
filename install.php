<?php
/**
 * 晴云 - 安装向导
 * 访问 /install/index.php 进行安装
 */

$root = __DIR__;
$step = $_GET['step'] ?? '1';
$err  = '';
$done = false;

$configFile = $root . '/config/config.php';
$lockFile   = $root . '/install/install.lock';
$installed  = is_file($configFile) || is_file($lockFile);
$mode       = $installed ? 'upgrade' : 'install';

// ---------- 环境检测 ----------
$checks = [
    'PHP 版本 >= 7.4'        => version_compare(PHP_VERSION, '7.4.0', '>='),
    'PDO MySQL 扩展'          => extension_loaded('pdo_mysql'),
    'cURL 扩展'               => extension_loaded('curl'),
    'mbstring 扩展'           => extension_loaded('mbstring'),
    'JSON 扩展'               => extension_loaded('json'),
    'config 目录可写'          => is_writable($root . '/config') || is_writable($root),
    'uploads 目录可写'         => is_writable($root . '/uploads') || is_writable($root),
];
$allOk = !in_array(false, $checks, true);

// ---------- 执行安装 / 升级 ----------
if ($step === '2' && $allOk) {
    $dbHost = trim($_POST['db_host'] ?? '127.0.0.1');
    $dbPort = (int)($_POST['db_port'] ?? 3306);
    $dbName = trim($_POST['db_name'] ?? '');
    $dbUser = trim($_POST['db_user'] ?? '');
    $dbPass = (string)($_POST['db_pass'] ?? '');

    $adminUser = trim($_POST['admin_user'] ?? '');
    $adminPass = (string)($_POST['admin_pass'] ?? '');
    $siteName  = trim($_POST['site_name'] ?? '晴云');

    $cusAppUrl = rtrim(trim($_POST['cus_app_url'] ?? 'https://cus.lonzrl.top'), '/');
    $cusAdminToken = trim($_POST['cus_admin_token'] ?? '');
    $pointsRatio   = trim($_POST['cus_points_per_yuan'] ?? '100');
    if (!is_numeric($pointsRatio) || (float)$pointsRatio <= 0) {
        $pointsRatio = '100';
    }

    $isUpgrade = $installed;
    if ($dbName === '' || $dbUser === '') {
        $err = '请填写数据库名称与用户名';
    } else {
        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $dbHost, $dbPort),
                $dbUser,
                $dbPass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $dbName) . '` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
            $pdo->exec('USE `' . str_replace('`', '', $dbName) . '`');

            // 已有数据或已有安装锁 → 升级模式：只补全，不覆盖
            $hasData   = table_has_rows($pdo, 'ly_users');
            $isUpgrade = $installed || $hasData;
            if (!$isUpgrade && ($adminUser === '' || strlen($adminPass) < 6)) {
                throw new RuntimeException('全新安装需要填写管理员账号，密码至少 6 位');
            }

            // 导入表结构：schema 全部为 CREATE TABLE IF NOT EXISTS / INSERT IGNORE
            $sql = file_get_contents(__DIR__ . '/install/schema.sql');
            if ($sql === false) {
                throw new RuntimeException('无法读取 schema.sql');
            }
            $pdo->exec($sql);

            // 补全历史版本缺失字段
            ensure_column($pdo, 'ly_checkins', 'points', "ALTER TABLE `ly_checkins` ADD COLUMN `points` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '当次奖励积分' AFTER `reward`");
            ensure_column($pdo, 'ly_users', 'avatar', "ALTER TABLE `ly_users` ADD COLUMN `avatar` VARCHAR(500) NOT NULL DEFAULT '' COMMENT 'CUS 头像 URL'");
            ensure_column($pdo, 'ly_products', 'mnbt_node_id', "ALTER TABLE `ly_products` ADD COLUMN `mnbt_node_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'MNBT开通节点ID,0=自动选择首个启用节点' AFTER `mnbt_prefix`");
            ensure_column($pdo, 'ly_orders', 'mnbt_node_id', "ALTER TABLE `ly_orders` ADD COLUMN `mnbt_node_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'MNBT开通节点快照' AFTER `mnbt_username`");
            ensure_avatar_length($pdo);
            migrate_mnbt_nodes($pdo);

            if (!$isUpgrade) {
                // 全新安装：创建管理员并应用向导填写项
                $hash = password_hash($adminPass, PASSWORD_BCRYPT, ['cost' => 10]);
                $stmt = $pdo->prepare('INSERT INTO ly_admins (username,password,real_name,status) VALUES (?,?,?,1)
                                       ON DUPLICATE KEY UPDATE password=VALUES(password)');
                $stmt->execute([$adminUser, $hash, '超级管理员']);

                $stmt = $pdo->prepare('INSERT INTO ly_settings (`k`,`v`) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)');
                $stmt->execute(['site_name', $siteName]);
                $stmt->execute(['cus_app_url', $cusAppUrl !== '' ? $cusAppUrl : 'https://cus.lonzrl.top']);
                if ($cusAdminToken !== '') {
                    $stmt->execute(['cus_admin_token', $cusAdminToken]);
                }
                $stmt->execute(['cus_points_per_yuan', $pointsRatio]);
            } else {
                // 升级模式：只补空值，绝不覆盖已有内容
                fill_setting_if_empty($pdo, 'cus_app_url', $cusAppUrl);
                fill_setting_if_empty($pdo, 'cus_admin_token', $cusAdminToken);
                fill_setting_if_empty($pdo, 'cus_points_per_yuan', $pointsRatio);
            }

            // 配置文件：全新安装写入；升级模式只更新版本号，保留原配置
            if (!$isUpgrade) {
                if (!is_dir($root . '/config')) {
                    @mkdir($root . '/config', 0755, true);
                }
                $tpl = "<?php\n/**\n * 晴云 配置文件（由安装向导生成）\n */\n\n"
                    . "define('LY_CONFIG', [\n"
                    . "    'db' => [\n"
                    . "        'host'     => " . var_export($dbHost, true) . ",\n"
                    . "        'port'     => " . $dbPort . ",\n"
                    . "        'database' => " . var_export($dbName, true) . ",\n"
                    . "        'username' => " . var_export($dbUser, true) . ",\n"
                    . "        'password' => " . var_export($dbPass, true) . ",\n"
                    . "    ],\n"
                    . "    'base_path' => '',\n"
                    . "    'timezone'  => 'Asia/Shanghai',\n"
                    . "]);\n\n"
                    . "define('LY_TIMEZONE', 'Asia/Shanghai');\n"
                    . "define('LY_VERSION', '2.5.0');\n";

                if (file_put_contents($configFile, $tpl) === false) {
                    throw new RuntimeException('无法写入 config/config.php，请检查目录权限');
                }
            } elseif (is_file($configFile)) {
                $cfg = (string)file_get_contents($configFile);
                $cfg = preg_replace("/define\('LY_VERSION',\s*'[^']*'\);/", "define('LY_VERSION', '2.5.0');", $cfg);
                @file_put_contents($configFile, $cfg);
            }

            // 安装锁
            if (!is_dir(dirname($lockFile))) {
                @mkdir(dirname($lockFile), 0755, true);
            }
            @file_put_contents($lockFile, "installed_at=" . date('c') . "\nversion=2.5.0\n");

            $done = true;
            $step = '3';
        } catch (Throwable $e) {
            $err = ($isUpgrade ? '升级失败：' : '安装失败：') . $e->getMessage();
            $step = '2';
        }
    }
}

/**
 * 表是否存在且有数据
 */
function table_has_rows(PDO $pdo, string $table): bool
{
    try {
        $n = $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        return (int)$n > 0;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * 字段不存在时补列
 */
function ensure_column(PDO $pdo, string $table, string $column, string $ddl): void
{
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS
                               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute([$table, $column]);
        if ((int)$stmt->fetchColumn() === 0) {
            $pdo->exec($ddl);
        }
    } catch (Throwable $e) {
        // 补列失败不阻断整体升级
    }
}

/**
 * 头像字段扩容到 500（旧库为 255，签名 URL 可能被截断）
 */
function ensure_avatar_length(PDO $pdo): void
{
    try {
        $stmt = $pdo->prepare('SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
                               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute(['ly_users', 'avatar']);
        $len = $stmt->fetchColumn();
        if ($len !== false && $len !== null && (int)$len < 500) {
            $pdo->exec("ALTER TABLE `ly_users` MODIFY `avatar` VARCHAR(500) NOT NULL DEFAULT ''");
        }
    } catch (Throwable $e) {
        // 忽略
    }
}

/**
 * 把旧版单宝塔配置迁移为「默认宝塔」节点（节点表为空时执行一次）
 * 旧 settings 保留不删，便于回滚；节点表有数据后旧字段不再生效。
 */
function migrate_mnbt_nodes(PDO $pdo): void
{
    try {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM ly_mnbt_nodes')->fetchColumn();
        if ($count > 0) {
            return;
        }
        $pick = static function (PDO $pdo, string $key): string {
            $stmt = $pdo->prepare('SELECT `v` FROM ly_settings WHERE `k`=? LIMIT 1');
            $stmt->execute([$key]);
            $v = $stmt->fetchColumn();
            return $v === false ? '' : trim((string)$v);
        };
        $bh   = $pick($pdo, 'mnbt_bh');
        $keye = $pick($pdo, 'mnbt_keye');
        if ($bh === '' || $keye === '') {
            return;
        }
        $pdo->prepare('INSERT INTO ly_mnbt_nodes (`name`,`mn_bh`,`mn_keye`,`status`,`sort`) VALUES (?,?,?,1,0)')
            ->execute(['默认宝塔', $bh, $keye]);
    } catch (Throwable $e) {
        // 迁移失败不阻断安装/升级
    }
}

/**
 * 配置为空时才写入（升级模式保留原值）
 */
function fill_setting_if_empty(PDO $pdo, string $key, string $value): void
{
    if (trim($value) === '') {
        return;
    }
    try {
        $stmt = $pdo->prepare('SELECT `v` FROM ly_settings WHERE `k`=? LIMIT 1');
        $stmt->execute([$key]);
        $cur = $stmt->fetchColumn();
        if ($cur === false) {
            $pdo->prepare('INSERT INTO ly_settings (`k`,`v`) VALUES (?,?)')->execute([$key, $value]);
        } elseif (trim((string)$cur) === '') {
            $pdo->prepare('UPDATE ly_settings SET `v`=? WHERE `k`=?')->execute([$value, $key]);
        }
    } catch (Throwable $e) {
        // 忽略
    }
}

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>安装向导 - 晴云</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:-apple-system,"PingFang SC","Microsoft YaHei",sans-serif;background:#0b1220;color:#e6edf7;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
.box{width:100%;max-width:680px;background:#131c2e;border:1px solid #22304a;border-radius:16px;padding:36px}
h1{font-size:22px;margin-bottom:6px}
h1 span{color:#3b82f6}
.sub{color:#8ba0bd;font-size:13px;margin-bottom:26px}
.steps{display:flex;gap:10px;margin-bottom:26px}
.steps div{flex:1;text-align:center;font-size:12px;padding:8px;border-radius:8px;background:#1a2540;color:#8ba0bd}
.steps div.on{background:#1d4ed8;color:#fff}
table{width:100%;border-collapse:collapse;font-size:13px;margin-bottom:16px}
td{padding:9px 12px;border-bottom:1px solid #22304a}
td:last-child{text-align:right}
.ok{color:#22c55e}.no{color:#ef4444}
label{display:block;font-size:13px;color:#8ba0bd;margin:14px 0 6px}
input{width:100%;padding:11px 13px;background:#0d1526;border:1px solid #24314b;border-radius:9px;color:#e6edf7;font-size:14px;outline:none}
input:focus{border-color:#3b82f6}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
button{width:100%;margin-top:24px;padding:13px;background:linear-gradient(135deg,#2563eb,#1d4ed8);border:0;border-radius:10px;color:#fff;font-size:15px;font-weight:600;cursor:pointer}
button:hover{filter:brightness(1.1)}
.alert{padding:12px 14px;border-radius:9px;font-size:13px;margin-bottom:18px}
.alert.err{background:#3b1218;border:1px solid #7f1d1d;color:#fca5a5}
.alert.ok{background:#0f2e1d;border:1px solid #14532d;color:#86efac}
.tip{font-size:12px;color:#6b7f9c;margin-top:8px;line-height:1.6}
a.btn{display:block;text-align:center;margin-top:24px;padding:13px;background:linear-gradient(135deg,#2563eb,#1d4ed8);border-radius:10px;color:#fff;text-decoration:none;font-weight:600}
</style>
</head>
<body>
<div class="box">
    <h1>晴<span>云</span> <?= $installed ? '升级向导' : '安装向导' ?></h1>
    <div class="sub">MNBT 主机分销 IDC 系统 · CUS 统一用户 · Nginx + PHP8.2 + MySQL5.7</div>
    <?php if ($installed): ?>
        <div class="alert ok" style="background:#0f2e1d;border-color:#14532d;color:#86efac">
            检测到安装锁，已进入 <b>升级模式</b>：仅补全缺失的数据库表 / 字段 / 配置，原有数据不会被修改或删除。
        </div>
    <?php endif; ?>

    <div class="steps">
        <div class="<?= $step === '1' ? 'on' : '' ?>">① 环境检测</div>
        <div class="<?= $step === '2' ? 'on' : '' ?>">② 配置数据库</div>
        <div class="<?= $step === '3' ? 'on' : '' ?>">③ <?= $installed ? '升级完成' : '安装完成' ?></div>
    </div>

    <?php if ($step === '1'): ?>
        <table>
            <?php foreach ($checks as $name => $pass): ?>
                <tr>
                    <td><?= h($name) ?></td>
                    <td class="<?= $pass ? 'ok' : 'no' ?>"><?= $pass ? '✔ 通过' : '✘ 不满足' ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <?php if (!$allOk): ?>
            <div class="alert err">存在未通过的检测项，请先解决后再继续安装。</div>
        <?php endif; ?>
        <form method="get" action="install.php">
            <input type="hidden" name="step" value="2">
            <button type="submit" <?= $allOk ? '' : 'disabled style="opacity:.5;cursor:not-allowed"' ?>>下一步：<?= $installed ? '配置升级' : '配置数据库' ?></button>
        </form>
    <?php elseif ($step === '2'): ?>
        <?php if ($err): ?><div class="alert err"><?= h($err) ?></div><?php endif; ?>
        <form method="post" action="install.php?step=2">
            <div class="grid2">
                <div>
                    <label>数据库地址</label>
                    <input name="db_host" value="<?= h($_POST['db_host'] ?? '127.0.0.1') ?>">
                </div>
                <div>
                    <label>数据库端口</label>
                    <input name="db_port" value="<?= h($_POST['db_port'] ?? '3306') ?>">
                </div>
            </div>
            <label>数据库名称</label>
            <input name="db_name" value="<?= h($_POST['db_name'] ?? 'lycloud') ?>">
            <div class="grid2">
                <div>
                    <label>数据库用户名</label>
                    <input name="db_user" value="<?= h($_POST['db_user'] ?? 'lycloud') ?>">
                </div>
                <div>
                    <label>数据库密码</label>
                    <input name="db_pass" value="<?= h($_POST['db_pass'] ?? '') ?>">
                </div>
            </div>

            <label>网站名称</label>
            <input name="site_name" value="<?= h($_POST['site_name'] ?? '晴云') ?>">

            <div class="grid2">
                <div>
                    <label>管理员账号</label>
                    <input name="admin_user" value="<?= h($_POST['admin_user'] ?? 'admin') ?>" <?= $installed ? '' : 'required' ?>>
                </div>
                <div>
                    <label>管理员密码（<?= $installed ? '升级不改密码，可留空' : '≥6位' ?>）</label>
                    <input name="admin_pass" type="password" value="">
                </div>
            </div>

            <label>CUS 站点地址</label>
            <input name="cus_app_url" value="<?= h($_POST['cus_app_url'] ?? 'https://cus.lonzrl.top') ?>">

            <div class="grid2">
                <div>
                    <label>CUS 管理 API Token（积分支付，可稍后填写）</label>
                    <input name="cus_admin_token" type="password" value="" autocomplete="new-password" spellcheck="false" placeholder="cus_xxxxxxxx（需 points:write 权限）">
                </div>
                <div>
                    <label>积分兑换比例（1 元 = ? 积分）</label>
                    <input name="cus_points_per_yuan" value="<?= h($_POST['cus_points_per_yuan'] ?? '100') ?>">
                </div>
            </div>
            <div class="tip">
                登录 / 注册直接调用 CUS 的 <code>auth_login</code> / <code>auth_register</code>，
                无需 OAuth 应用与 client_secret；开启图形验证码时会自动显示验证码。
                积分支付只需在 <b>CUS 后台 → API Token</b> 创建带 <code>points:write</code> 的 Token。
            </div>

            <button type="submit"><?= $installed ? '开始升级（保留原有数据）' : '开始安装' ?></button>
        </form>
    <?php else: ?>
        <div class="alert ok">
            <?= $installed ? '升级完成！缺失的表 / 字段 / 配置已补全，原有数据保持不变。' : '安装完成！数据库表结构已导入，管理员账号已创建。' ?>
        </div>
        <div class="tip">
            <strong>安全提示：</strong>安装完成后请删除 <code>install.php</code> 与 <code>install/</code> 目录，避免被他人重复执行安装。<br>
            后台地址：<code>/index.php?r=admin/auth/login</code> 或 <code>/admin</code>
        </div>
        <a class="btn" href="/index.php">进入网站首页</a>
        <a class="btn" style="background:#1e293b;margin-top:10px" href="/index.php?r=admin/auth/login">进入管理后台</a>
    <?php endif; ?>
</div>
</body>
</html>
