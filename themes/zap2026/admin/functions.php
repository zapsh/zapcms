<?php
defined('IN_ZAPCMS_ADMIN') or die('No permission');

/**
 * zap2026 主题后台专用函数（由 Bootstrap::initAdminEnv 自动加载；admin/settings.php 亦会 require_once 兜底）。
 */

if (!function_exists('zap2026_admin_clear_cache')) {
    function zap2026_admin_clear_cache(): void
    {
        foreach (['options_zap2026_home', 'options_zap2026'] as $key) {
            if (app()->has($key)) {
                app()->delete($key);
            }
        }
        foreach (['_opts_zap2026_home', '_opts_zap2026', '_opts_' . md5(serialize(['zap2026_home']))] as $cacheKey) {
            try { \zap\facades\Cache::delete($cacheKey); } catch (\Throwable $e) {}
        }
    }
}

if (!function_exists('zap2026_admin_icon_normalize')) {
    /**
     * 规范化为前台 FA4.7 可用类名（兼容误填的 fa-solid 前缀与常见 FA6 新别名）。
     */
    function zap2026_admin_icon_normalize(string $icon): string
    {
        $clean = trim(preg_replace('/[^a-zA-Z0-9 _-]/', '', $icon));
        $clean = (string) preg_replace('/\s+/', ' ', $clean);
        if ($clean === '') return '';
        $clean = (string) preg_replace('/^(?:fa-solid|fa-regular|fa-brands|fa-light)\s+/i', 'fa ', $clean);
        if (stripos($clean, 'fa-') === 0) $clean = 'fa ' . $clean;
        $aliases = [
            'fa-gear' => 'fa-cog', 'fa-gears' => 'fa-cogs', 'fa-house' => 'fa-home',
            'fa-tv' => 'fa-television', 'fa-shield-halved' => 'fa-shield',
            'fa-lightbulb' => 'fa-lightbulb-o', 'fa-clock' => 'fa-clock-o',
            'fa-money-bill' => 'fa-money', 'fa-pen' => 'fa-pencil', 'fa-image' => 'fa-picture-o',
            'fa-magnifying-glass' => 'fa-search',
        ];
        return mb_substr(strtr($clean, $aliases), 0, 80);
    }
}

if (!function_exists('zap2026_admin_safe_url')) {
    function zap2026_admin_safe_url(string $url): string
    {
        $url = trim($url);
        if ($url === '') return '';
        if (preg_match('/^(?:javascript|vbscript|data)\s*:/i', $url)) return '';
        return mb_substr($url, 0, 255);
    }
}

if (!function_exists('zap2026_admin_cat_options')) {
    /**
     * 按树形 DFS 顺序返回指定模型分类选项 [['id' => int, 'title' => 缩进标题]]，孤儿节点兜底排尾。
     */
    function zap2026_admin_cat_options(string $mimeType): array
    {
        try {
            $rows = \zap\DB::table('node')->select('id', 'parent_id', 'title')
                ->where('node_type', 'category')->where('mime_type', $mimeType)
                ->orderBy('sort_order ASC, id ASC')->get(FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
        $byParent = [];
        $byId = [];
        foreach ($rows as $r) {
            $id = (int) $r['id'];
            $pid = (int) ($r['parent_id'] ?? 0);
            $byParent[$pid][] = $id;
            $byId[$id] = ['title' => (string) $r['title']];
        }
        $out = [];
        $walk = static function (int $pid, int $depth) use (&$walk, &$out, $byParent, $byId): void {
            foreach ($byParent[$pid] ?? [] as $id) {
                $out[] = ['id' => $id, 'title' => str_repeat('　', $depth) . $byId[$id]['title']];
                $walk($id, $depth + 1);
            }
        };
        $walk(0, 0);
        foreach ($byId as $id => $row) {
            $exists = false;
            foreach ($out as $item) { if ($item['id'] === $id) { $exists = true; break; } }
            if (!$exists) $out[] = ['id' => $id, 'title' => $row['title']];
        }
        return $out;
    }
}

if (!function_exists('zap2026_admin_sync_option_keys')) {
    /**
     * 同步归属键列表（zap2026.option_keys）：Theme::ownedOptionKeys() 优先读该字段，
     * 新增键若不并入，Theme::getOptions()/saveOptions() 会忽略它们。
     */
    function zap2026_admin_sync_option_keys(array $extraKeys = []): void
    {
        $keys = [];
        $stored = \zapcms\services\Option::get('zap2026.option_keys');
        if ($stored !== null) {
            $decoded = is_array($stored) ? $stored : @json_decode((string) $stored, true);
            if (is_array($decoded)) $keys = $decoded;
        }
        $themeInfo = is_file(themes_path('zap2026/theme.json')) ? (json_decode((string) file_get_contents(themes_path('zap2026/theme.json')), true) ?: []) : [];
        $keys = array_merge($keys, array_keys($themeInfo['options'] ?? []), $extraKeys);
        $keys = array_values(array_unique(array_filter(array_map('strval', $keys), static function (string $k): bool {
            return str_starts_with($k, 'zap2026');
        })));
        \zapcms\services\Option::upsert('zap2026.option_keys', json_encode($keys, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
