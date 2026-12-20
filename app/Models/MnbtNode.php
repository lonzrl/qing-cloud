<?php

namespace App\Models;

use App\Database;
use App\Mnbt\MnbtClient;

/**
 * MNBT 宝塔节点
 *
 * 一个 MNBT 站点（接口地址 + mn_key）下可以挂多个宝塔，
 * 每个宝塔用 mn_bh + mn_keye 区分。商品可选择开通到哪个节点。
 *
 * 兼容旧版单宝塔配置：
 *   · 节点表为空且 ly_settings 中仍保存着 mnbt_bh / mnbt_keye 时，
 *     自动把旧配置视为「默认宝塔」节点（id=0），无需先跑升级脚本即可继续开通；
 *   · 节点表有数据后，id=0 表示「排序第一的启用节点」。
 */
class MnbtNode
{
    private const TABLE = 'ly_mnbt_nodes';

    /** 旧的单宝塔配置构造出的虚拟节点 */
    public const LEGACY_ID = 0;

    /** @var array<string,bool> 表/字段存在性缓存 */
    private static array $schemaCache = [];

    // ------------------------------------------------------------------
    //  表结构探测（升级脚本未执行时优雅降级）
    // ------------------------------------------------------------------

    public static function tableExists(): bool
    {
        $key = self::TABLE;
        if (array_key_exists($key, self::$schemaCache)) {
            return self::$schemaCache[$key];
        }
        try {
            $n = (int)Database::instance()->value(
                'SELECT COUNT(*) FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                [self::TABLE]
            );
            return self::$schemaCache[$key] = $n > 0;
        } catch (\Throwable $e) {
            return self::$schemaCache[$key] = false;
        }
    }

    /** 字段是否存在（商品/订单新增字段在升级前可能缺失） */
    public static function columnExists(string $table, string $column): bool
    {
        $key = $table . '.' . $column;
        if (array_key_exists($key, self::$schemaCache)) {
            return self::$schemaCache[$key];
        }
        try {
            $n = (int)Database::instance()->value(
                'SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                [$table, $column]
            );
            return self::$schemaCache[$key] = $n > 0;
        } catch (\Throwable $e) {
            return self::$schemaCache[$key] = false;
        }
    }

    // ------------------------------------------------------------------
    //  读取
    // ------------------------------------------------------------------

    /**
     * 节点列表
     *
     * @param bool $onlyEnabled 仅启用节点
     * @return array<int,array<string,mixed>>
     */
    public static function all(bool $onlyEnabled = true): array
    {
        $rows = [];
        if (self::tableExists()) {
            try {
                $rows = Database::instance()->select(
                    'SELECT * FROM `' . self::TABLE . '` ORDER BY `sort` DESC, `id` ASC'
                );
            } catch (\Throwable $e) {
                $rows = [];
            }
        }
        if ($rows) {
            if ($onlyEnabled) {
                $rows = array_values(array_filter($rows, static function (array $r): bool {
                    return (int)($r['status'] ?? 0) === 1;
                }));
            }
            return $rows;
        }

        // 节点表为空：回落到旧版单宝塔配置
        $legacy = self::legacyNode();
        return $legacy === null ? [] : [$legacy];
    }

    /** 旧版单宝塔配置（配置不完整时返回 null） */
    public static function legacyNode(): ?array
    {
        $c = Setting::mnbt();
        if (trim($c['mn_bh']) === '' || trim($c['mn_keye']) === '') {
            return null;
        }
        return [
            'id'        => self::LEGACY_ID,
            'name'      => '默认宝塔',
            'mn_bh'     => $c['mn_bh'],
            'mn_keye'   => $c['mn_keye'],
            'status'    => 1,
            'sort'      => 0,
            'is_legacy' => true,
        ];
    }

    /**
     * 查找节点
     *
     * id>0：按主键查找；id=0：旧版默认节点或排序第一的启用节点。
     */
    public static function find(int $id): ?array
    {
        if ($id > 0) {
            if (!self::tableExists()) {
                return null;
            }
            try {
                return Database::instance()->first(
                    'SELECT * FROM `' . self::TABLE . '` WHERE `id`=? LIMIT 1',
                    [$id]
                ) ?: null;
            } catch (\Throwable $e) {
                return null;
            }
        }

        $rows = self::all(true);
        return $rows[0] ?? null;
    }

    /**
     * 商品表单下拉选项
     *
     * @return array<int,string> id => 显示名
     */
    public static function options(): array
    {
        $out = [];
        foreach (self::all(true) as $n) {
            $id = (int)$n['id'];
            if ($id <= 0) {
                continue; // 旧版默认节点由「自动选择」覆盖
            }
            $name = trim((string)$n['name']);
            $bh   = trim((string)$n['mn_bh']);
            $out[$id] = ($name !== '' ? $name : '宝塔 #' . $id) . ($bh !== '' ? '（' . $bh . '）' : '');
        }
        return $out;
    }

    /** 是否为「自动选择」的占位节点 */
    public static function isLegacy(array $node): bool
    {
        return !empty($node['is_legacy']) || (int)($node['id'] ?? 0) === self::LEGACY_ID;
    }

    /** 节点显示名 */
    public static function label(int $id): string
    {
        $node = self::find($id);
        if ($node === null) {
            return $id > 0 ? '节点 #' . $id . '（不存在）' : '未配置';
        }
        $name = trim((string)$node['name']);
        return $name !== '' ? $name : '宝塔 #' . (int)$node['id'];
    }

    // ------------------------------------------------------------------
    //  客户端与可用性
    // ------------------------------------------------------------------

    /**
     * 生成指定节点的 MnbtClient
     *
     * 节点只覆盖 mn_bh / mn_keye；接口地址、mn_key、版本与超时沿用全局设置。
     *
     * @throws \RuntimeException 节点不存在、已停用或配置不完整
     */
    public static function client(int $id = 0): MnbtClient
    {
        $node = self::find($id);
        if ($node === null) {
            throw new \RuntimeException($id > 0 ? 'MNBT 节点不存在或已被删除' : '尚未配置任何 MNBT 宝塔节点');
        }
        if ((int)($node['status'] ?? 1) !== 1) {
            throw new \RuntimeException('MNBT 节点「' . self::label((int)$node['id']) . '」已停用');
        }

        $g = Setting::mnbt();
        $cfg = [
            'switch'          => true,
            'api_url'         => $g['api_url'],
            'mn_bh'           => (string)$node['mn_bh'],
            'mn_key'          => $g['mn_key'],
            'mn_keye'         => (string)$node['mn_keye'],
            'mn_vs'           => $g['mn_vs'],
            'timeout'         => $g['timeout'],
            'connect_timeout' => $g['connect_timeout'],
            'max_retry'       => $g['max_retry'],
            'default_prefix'  => $g['default_prefix'],
        ];

        $client = new MnbtClient($cfg);
        if (!$client->ready()) {
            throw new \RuntimeException(
                'MNBT 配置不完整：' . implode('、', $client->missingFields())
            );
        }
        return $client;
    }

    /** 指定节点是否可用（开关打开 + 连接参数齐全） */
    public static function ready(int $id = 0): bool
    {
        if (!Setting::mnbt()['switch']) {
            return false;
        }
        try {
            self::client($id);
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** 是否存在可用于开通的节点（不检查总开关） */
    public static function hasUsableNode(): bool
    {
        foreach (self::all(true) as $node) {
            if (trim((string)$node['mn_bh']) !== '' && trim((string)$node['mn_keye']) !== '') {
                return true;
            }
        }
        return false;
    }

    // ------------------------------------------------------------------
    //  写入
    // ------------------------------------------------------------------

    /** 新增节点（调用前需确认表已存在） */
    public static function create(array $data): int
    {
        return Database::instance()->insert(self::TABLE, self::normalize($data));
    }

    /** 更新节点；mn_keye 留空表示不修改 */
    public static function update(int $id, array $data): void
    {
        $data = self::normalize($data);
        if (($data['mn_keye'] ?? '') === '') {
            unset($data['mn_keye']);
        }
        if (!$data) {
            return;
        }
        Database::instance()->update(self::TABLE, $data, 'id=?', [$id]);
    }

    public static function delete(int $id): void
    {
        if ($id <= 0 || !self::tableExists()) {
            return;
        }
        Database::instance()->delete(self::TABLE, 'id=?', [$id]);
    }

    /** 字段规范化 */
    private static function normalize(array $data): array
    {
        $out = [];
        if (array_key_exists('name', $data)) {
            $name = trim((string)$data['name']);
            $out['name'] = mb_substr($name !== '' ? $name : '宝塔节点', 0, 80);
        }
        if (array_key_exists('mn_bh', $data)) {
            $out['mn_bh'] = mb_substr(trim((string)$data['mn_bh']), 0, 64);
        }
        if (array_key_exists('mn_keye', $data)) {
            $out['mn_keye'] = mb_substr(trim((string)$data['mn_keye']), 0, 255);
        }
        if (array_key_exists('status', $data)) {
            $out['status'] = (int)$data['status'] === 0 ? 0 : 1;
        }
        if (array_key_exists('sort', $data)) {
            $out['sort'] = max(0, min(99999, (int)$data['sort']));
        }
        return $out;
    }

    /**
     * 把旧版单宝塔配置迁移为一个节点（表为空时执行一次）
     *
     * 旧 settings 保留不删，便于回滚；节点表有数据后旧字段不再生效。
     */
    public static function migrateLegacy(): void
    {
        if (!self::tableExists()) {
            return;
        }
        try {
            $count = (int)Database::instance()->value('SELECT COUNT(*) FROM `' . self::TABLE . '`');
            if ($count > 0) {
                return;
            }
            $legacy = self::legacyNode();
            if ($legacy === null) {
                return;
            }
            self::create([
                'name'    => '默认宝塔',
                'mn_bh'   => (string)$legacy['mn_bh'],
                'mn_keye' => (string)$legacy['mn_keye'],
                'status'  => 1,
                'sort'    => 0,
            ]);
        } catch (\Throwable $e) {
            // 迁移失败不阻断后台
        }
    }
}
