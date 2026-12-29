<?php

use zap\DB;

/**
 * 将早期种子菜单遗留的「右箭头」占位图标替换为语义图标。
 *
 * 仅当数据库中的图标仍是旧占位值（或 bare fa-cube 等原始默认值）时才更新，
 * 不覆盖管理员已手动自定义的图标；可重复执行。
 *
 * 运行：php console zapcms:Migrate
 */
return new class extends \zapcms\database\Migration {
    private function map(): array
    {
        return [
            4  => ['new' => 'fa-solid fa-sliders',    'revert' => 'fa-solid fa-angle-right',  'old' => ['fa-solid fa-angle-right', 'fa-solid fa-chevron-right']],
            5  => ['new' => 'fa-solid fa-list-ul',    'revert' => 'fa-solid fa-angle-right',  'old' => ['fa-solid fa-angle-right', 'fa-solid fa-chevron-right']],
            7  => ['new' => 'fa-solid fa-paintbrush', 'revert' => 'fa-solid fa-angle-right',  'old' => ['fa-solid fa-angle-right', 'fa-solid fa-chevron-right']],
            8  => ['new' => 'fa-solid fa-users',      'revert' => 'fa-solid fa-chevron-right', 'old' => ['fa-solid fa-angle-right', 'fa-solid fa-chevron-right']],
            15 => ['new' => 'fa-solid fa-at',         'revert' => 'fa-solid fa-chevron-right', 'old' => ['fa-solid fa-angle-right', 'fa-solid fa-chevron-right']],
            21 => ['new' => 'fa-solid fa-newspaper',  'revert' => 'fa fa-cube',               'old' => ['fa fa-cube']],
        ];
    }

    public function up(): void
    {
        foreach ($this->map() as $id => $item) {
            $row = DB::table('admin_menu')->where('id', $id)->fetch(FETCH_ASSOC);
            if ($row && in_array((string) ($row['icon'] ?? ''), $item['old'], true)) {
                DB::table('admin_menu')->where('id', $id)->update(['icon' => $item['new']]);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->map() as $id => $item) {
            $row = DB::table('admin_menu')->where('id', $id)->fetch(FETCH_ASSOC);
            if ($row && (string) ($row['icon'] ?? '') === $item['new']) {
                DB::table('admin_menu')->where('id', $id)->update(['icon' => $item['revert']]);
            }
        }
    }
};
