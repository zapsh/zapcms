<?php

use zap\DB;
use zap\db\Schema;

/**
 * ZapCMS 3.0 基线迁移（取代全部 2.x 历史迁移）。
 *
 * - 全新安装：CreateTables.php 已按 3.0 结构建表，CreateBaseData.php 写入本条迁移记录，
 *   因此 `php console zapcms:Migrate` 无待执行项。
 * - 存量升级：2.x 站点执行 `php console zapcms:Migrate`（或后台系统更新）时，
 *   本迁移补齐 3.0 统一分类法索引与菜单语义图标，不覆盖业务数据。
 */
return new class extends \zapcms\database\Migration {
    /** 3.0 索引定义：[表, 索引名, 列, 是否唯一] */
    private function indexes(): array
    {
        return [
            ['node', 'idx_slug_unique', ['slug'], true],
            ['node_meta', 'idx_object_meta', ['object_id', 'meta_name'], false],
            ['node_relation', 'idx_node_id', ['node_id', 'catalog_id'], false],
            ['translations', 'idx_type_locale_slug', ['object_type', 'locale', 'slug'], false],
        ];
    }

    private function hasIndex(string $table, string $index): bool
    {
        $pdo = DB::getPDO();
        $quoted = $pdo->quoteTable($table);
        $rows = $pdo->driver === 'sqlite'
            ? $pdo->query('PRAGMA index_list(' . $quoted . ')')->fetchAll()
            : $pdo->query('SHOW INDEX FROM ' . $quoted)->fetchAll();

        foreach ($rows as $row) {
            $name = is_object($row)
                ? ($row->name ?? $row->Key_name ?? null)
                : ($row['name'] ?? $row['Key_name'] ?? null);
            if (strcasecmp((string) $name, $index) === 0) {
                return true;
            }
        }

        return false;
    }

    private function addIndex(string $table, string $index, array $columns, bool $unique): void
    {
        $pdo = DB::getPDO();
        $quoted = $pdo->quoteTable($table);
        $cols = implode(', ', array_map([$pdo, 'quoteColumn'], $columns));
        $u = $unique ? 'UNIQUE ' : '';

        if ($pdo->driver === 'sqlite') {
            $pdo->rawExec("CREATE {$u}INDEX {$pdo->quoteColumn($index)} ON {$quoted} ({$cols})");
        } else {
            $pdo->rawExec("ALTER TABLE {$quoted} ADD {$u}INDEX {$pdo->quoteColumn($index)} ({$cols})");
        }
    }

    private function dropIndex(string $table, string $index): void
    {
        $pdo = DB::getPDO();
        $quoted = $pdo->quoteTable($table);
        $idx = $pdo->quoteColumn($index);

        if ($pdo->driver === 'sqlite') {
            $pdo->rawExec("DROP INDEX {$idx}");
        } else {
            $pdo->rawExec("ALTER TABLE {$quoted} DROP INDEX {$idx}");
        }
    }

    public function up(): void
    {
        // 1) 补齐旧版可能缺失的 is_top 字段（2.x 早期迁移遗留）
        if (Schema::hasTable('node') && !Schema::hasColumn('node', 'is_top')) {
            $pdo = DB::getPDO();
            $type = $pdo->driver === 'sqlite' ? 'INTEGER' : 'INT(11)';
            $pdo->rawExec('ALTER TABLE ' . $pdo->quoteTable('node')
                . ' ADD COLUMN ' . $pdo->quoteColumn('is_top') . " {$type} NOT NULL DEFAULT 0");
        }

        // 2) node.slug 由普通索引升级为唯一索引
        if (Schema::hasTable('node') && $this->hasIndex('node', 'idx_slug')) {
            $this->dropIndex('node', 'idx_slug');
        }

        // 3) 统一分类法查询索引
        foreach ($this->indexes() as [$table, $name, $columns, $unique]) {
            if (Schema::hasTable($table) && !$this->hasIndex($table, $name)) {
                $this->addIndex($table, $name, $columns, $unique);
            }
        }

        // 4) 将 2.x 种子菜单遗留的占位图标替换为 3.0 语义图标（不覆盖管理员自定义）
        if (Schema::hasTable('admin_menu')) {
            $map = [
                4  => ['new' => 'fa-solid fa-sliders',    'old' => ['fa-solid fa-angle-right', 'fa-solid fa-chevron-right']],
                5  => ['new' => 'fa-solid fa-list-ul',    'old' => ['fa-solid fa-angle-right', 'fa-solid fa-chevron-right']],
                7  => ['new' => 'fa-solid fa-paintbrush', 'old' => ['fa-solid fa-angle-right', 'fa-solid fa-chevron-right']],
                8  => ['new' => 'fa-solid fa-users',      'old' => ['fa-solid fa-angle-right', 'fa-solid fa-chevron-right']],
                15 => ['new' => 'fa-solid fa-at',         'old' => ['fa-solid fa-angle-right', 'fa-solid fa-chevron-right']],
                21 => ['new' => 'fa-solid fa-newspaper',  'old' => ['fa fa-cube']],
            ];
            foreach ($map as $id => $item) {
                $row = DB::table('admin_menu')->where('id', $id)->fetch(FETCH_ASSOC);
                if ($row && in_array((string) ($row['icon'] ?? ''), $item['old'], true)) {
                    DB::table('admin_menu')->where('id', $id)->update(['icon' => $item['new']]);
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes() as [$table, $name]) {
            if (Schema::hasTable($table) && $this->hasIndex($table, $name)) {
                $this->dropIndex($table, $name);
            }
        }

        if (Schema::hasTable('node') && !$this->hasIndex('node', 'idx_slug')) {
            $this->addIndex('node', 'idx_slug', ['slug'], false);
        }
    }
};
