<?php
/*
 * Copyright (c) 2025.  ZAP.CN  - ZAP CMS - All Rights Reserved
 * @author Allen
 * @email zapcms@zap.cn
 * @date 2025/5/6 15:25
 * @lastModified 2025/5/6 15:25
 *
 */

namespace zapcms\support;

use zap\DB;
use zap\util\Fmt;

class SysInfo
{
    /**
     * 获取全部数据表名
     *
     * 统一返回「纯表名字符串数组」，无论哪种数据库驱动都一致，
     * 避免调用方再去判断是数组还是标量。
     *
     * @return string[]
     */
    public static function getDatabaseTableNames(): array
    {
        if (DB::connection()->driver === 'sqlite') {
            $tables = DB::select(
                "SELECT name FROM sqlite_master WHERE type ='table' AND name NOT LIKE 'sqlite_%'",
                [],
                FETCH_COLUMN
            );
        } else {
            $tables = DB::select("SHOW TABLES", [], FETCH_COLUMN);
        }

        return array_values(array_filter(array_map('strval', (array) $tables)));
    }

    /**
     * 采集服务器信息页所需的全部运行环境数据。
     *
     * @return array<string, mixed>
     */
    public static function collect(): array
    {
        $database = self::databaseInfo();
        $cache    = self::cacheInfo();
        $disk     = self::diskUsage();
        $memory   = self::memoryUsage();

        return [
            'cms'        => self::cmsInfo(),
            'overview'   => self::overviewInfo($database, $cache, $disk),
            'server'     => self::serverItems(),
            'disk'       => $disk,
            'php'        => self::phpItems($memory),
            'memory'     => $memory,
            'php_ext'    => self::phpExtensionSupport(),
            'database'   => $database,
            'cache'      => $cache,
            'extensions' => self::loadedExtensions(),
        ];
    }

    /**
     * 相对项目根目录的路径显示（用于数据库文件等）。
     */
    public static function relativePath(string $path): string
    {
        $normPath = str_replace('\\', '/', $path);
        $normBase = rtrim(str_replace('\\', '/', (string) base_path()), '/');

        if ($normBase !== '' && stripos($normPath, $normBase . '/') === 0) {
            return substr($normPath, strlen($normBase) + 1);
        }

        return $path;
    }

    /**
     * @return array{version: string, release_date: string}
     */
    private static function cmsInfo(): array
    {
        return [
            'version'      => defined('ZAP_CMS_VERSION') ? ZAP_CMS_VERSION : '',
            'release_date' => defined('ZAP_CMS_RELEASE_DATE') ? ZAP_CMS_RELEASE_DATE : '',
        ];
    }

    /**
     * @param array<string, mixed> $database
     * @param array<string, mixed> $cache
     * @param array<string, mixed> $disk
     * @return array<string, mixed>
     */
    private static function overviewInfo(array $database, array $cache, array $disk): array
    {
        $dbLabel = strtoupper((string) ($database['driver'] ?? '未知'));
        if (!empty($database['version'])) {
            $dbLabel .= ' ' . $database['version'];
        }

        return [
            'php_version'  => PHP_VERSION,
            'php_sapi'     => PHP_SAPI,
            'db_label'     => $dbLabel,
            'db_tables'    => (int) ($database['table_count'] ?? 0),
            'db_size'      => (string) ($database['size'] ?? ''),
            'cache_driver' => $cache['driver'],
            'cache_status' => $cache['status'],
            'cache_ok'     => $cache['status'] === 'enabled',
            'disk_ok'      => !empty($disk['available']),
            'disk_percent' => $disk['percent'] ?? null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function serverItems(): array
    {
        $hostName = gethostname() ?: php_uname('n');
        $serverAddr = (string) ($_SERVER['SERVER_ADDR'] ?? '');
        if ($serverAddr === '' && $hostName !== '') {
            $resolved = gethostbyname($hostName);
            if ($resolved !== $hostName) {
                $serverAddr = $resolved;
            }
        }
        $serverPort = (string) ($_SERVER['SERVER_PORT'] ?? '');
        $address = $serverAddr . ($serverPort !== '' ? ':' . $serverPort : '');

        $timezone = date_default_timezone_get();
        $os = trim(php_uname('s') . ' ' . php_uname('r'));

        return [
            ['label' => 'ZapCMS', 'icon' => 'fa-cube', 'kind' => 'pill', 'value' => 'v' . ZAP_CMS_VERSION . '-' . ZAP_CMS_RELEASE_DATE],
            ['label' => '主机系统', 'icon' => 'fa-desktop', 'kind' => 'text', 'value' => $os, 'title' => php_uname()],
            ['label' => '系统架构', 'icon' => 'fa-microchip', 'kind' => 'text', 'value' => php_uname('m')],
            ['label' => '主机名称', 'icon' => 'fa-server', 'kind' => 'text', 'value' => $hostName ?: '—'],
            ['label' => '主机地址', 'icon' => 'fa-network-wired', 'kind' => 'text', 'value' => $address !== '' ? $address : '—'],
            ['label' => 'WEB 软件', 'icon' => 'fa-window-restore', 'kind' => 'text', 'value' => (string) ($_SERVER['SERVER_SOFTWARE'] ?? '—'), 'title' => (string) ($_SERVER['SERVER_SOFTWARE'] ?? '')],
            ['label' => '访问域名', 'icon' => 'fa-globe', 'kind' => 'text', 'value' => (string) ($_SERVER['HTTP_HOST'] ?? '—')],
            ['label' => '服务器时间', 'icon' => 'fa-clock', 'kind' => 'text', 'value' => date('Y-m-d H:i:s') . ' · ' . $timezone],
        ];
    }

    /**
     * @param array<string, mixed> $memory
     * @return array<int, array<string, mixed>>
     */
    private static function phpItems(array $memory): array
    {
        $maxExec = (string) ini_get('max_execution_time');
        $maxExecText = ($maxExec === '' || (int) $maxExec <= 0) ? '不限制' : $maxExec . ' 秒';
        $uploadsOn = (bool) ini_get('file_uploads');

        return [
            ['label' => 'PHP 版本', 'icon' => 'fa-code', 'kind' => 'pill', 'value' => PHP_VERSION],
            ['label' => '运行模式', 'icon' => 'fa-terminal', 'kind' => 'text', 'value' => PHP_SAPI],
            ['label' => '最大执行时间', 'icon' => 'fa-hourglass-half', 'kind' => 'text', 'value' => $maxExecText],
            ['label' => '分配内存限制', 'icon' => 'fa-memory', 'kind' => 'text', 'value' => (string) ini_get('memory_limit')],
            [
                'label'   => '当前内存占用',
                'icon'    => 'fa-chart-simple',
                'kind'    => 'progress',
                'percent' => $memory['percent'],
                'value'   => $memory['usage_human'] . ' / ' . $memory['limit_text'],
                'sub'     => '峰值 ' . $memory['peak_human'],
            ],
            ['label' => '允许上传文件', 'icon' => 'fa-upload', 'kind' => 'status', 'state' => $uploadsOn ? 'ok' : 'no', 'value' => $uploadsOn ? '已开启' : '未开启'],
            ['label' => '文件上传限制', 'icon' => 'fa-file-arrow-up', 'kind' => 'text', 'value' => (string) ini_get('upload_max_filesize')],
            ['label' => '表单提交限制', 'icon' => 'fa-paper-plane', 'kind' => 'text', 'value' => (string) ini_get('post_max_size')],
            ['label' => '最大提交数量', 'icon' => 'fa-copy', 'kind' => 'text', 'value' => (string) ini_get('max_file_uploads')],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function memoryUsage(): array
    {
        $limitRaw = (string) ini_get('memory_limit');
        $limitBytes = self::parseIniBytes($limitRaw);
        $usage = memory_get_usage(true);
        $peak = memory_get_peak_usage(true);

        return [
            'usage_bytes'   => $usage,
            'peak_bytes'    => $peak,
            'limit_bytes'   => $limitBytes,
            'usage_human'   => Fmt::ByteToHuman($usage),
            'peak_human'    => Fmt::ByteToHuman($peak),
            'limit_text'    => $limitBytes > 0 ? Fmt::ByteToHuman($limitBytes) : '不限制',
            'percent'       => $limitBytes > 0 ? round(min(100, $usage / $limitBytes * 100), 1) : null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function phpExtensionSupport(): array
    {
        $gd = '';
        if (function_exists('gd_info')) {
            $info = gd_info();
            $gd = (string) ($info['GD Version'] ?? '已安装');
        }

        $openssl = defined('OPENSSL_VERSION_TEXT') ? (string) OPENSSL_VERSION_TEXT : '';
        $opensslShort = '';
        if ($openssl !== '' && preg_match('/OpenSSL\s+([0-9][^\s]*)/i', $openssl, $m)) {
            $opensslShort = $m[1];
        }

        $curlOk = function_exists('curl_init');

        return [
            ['name' => 'GD', 'icon' => 'fa-image', 'state' => $gd !== '' ? 'ok' : 'no', 'value' => $gd !== '' ? $gd : '不支持', 'title' => $gd],
            ['name' => 'cURL', 'icon' => 'fa-rotate', 'state' => $curlOk ? 'ok' : 'no', 'value' => $curlOk ? '支持' : '不支持', 'title' => $curlOk ? 'cURL 扩展可用' : 'cURL 扩展不可用'],
            ['name' => 'OpenSSL', 'icon' => 'fa-shield-halved', 'state' => $openssl !== '' ? 'ok' : 'no', 'value' => $openssl !== '' ? ($opensslShort !== '' ? $opensslShort : '支持') : '不支持', 'title' => $openssl],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function diskUsage(): array
    {
        $total = @disk_total_space((string) base_path());
        $free = @disk_free_space((string) base_path());

        if ($total === false || $free === false || $total <= 0) {
            return ['available' => false];
        }

        $total = (int) $total;
        $free = (int) $free;
        $used = max(0, $total - $free);
        $percent = round($used / $total * 100, 1);

        return [
            'available'   => true,
            'total_bytes' => $total,
            'free_bytes'  => $free,
            'used_bytes'  => $used,
            'total_human' => Fmt::ByteToHuman($total),
            'free_human'  => Fmt::ByteToHuman($free),
            'used_human'  => Fmt::ByteToHuman($used),
            'percent'     => $percent,
            'state'       => $percent >= 90 ? 'danger' : ($percent >= 75 ? 'warn' : 'ok'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function databaseInfo(): array
    {
        $driver = '未知';
        try {
            $driver = (string) DB::connection()->driver;
        } catch (\Throwable $e) {
            $driver = '未知';
        }

        $connName = (string) config('database.default', 'default');
        $dbVersion = self::databaseVersion($driver);
        $dbName = '';
        $dbSize = '';
        $fullPath = '';

        if ($driver === 'sqlite') {
            $dsn = (string) config("database.connections.{$connName}.dsn", '');
            $fullPath = str_replace('sqlite:', '', $dsn);
            if ($fullPath !== '' && is_file($fullPath)) {
                $dbName = self::relativePath($fullPath);
                $size = @filesize($fullPath);
                if ($size !== false) {
                    $dbSize = Fmt::ByteToHuman((int) $size);
                }
            } elseif ($fullPath !== '') {
                $dbName = self::relativePath($fullPath);
            }
        } elseif ($driver === 'mysql' || $driver === 'mariadb') {
            $dbName = (string) config("database.connections.{$connName}.dbname", '');
            $host = (string) config("database.connections.{$connName}.host", '');
            if ($host !== '') {
                $dbName .= '@' . $host;
            }
            try {
                $rows = DB::select(
                    "SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb FROM information_schema.tables WHERE table_schema = :dbname GROUP BY table_schema",
                    ['dbname' => (string) config("database.connections.{$connName}.dbname", '')]
                );
                if (!empty($rows) && isset($rows[0]['size_mb'])) {
                    $dbSize = $rows[0]['size_mb'] . ' MB';
                }
            } catch (\Throwable $e) {
                $dbSize = '';
            }
        } elseif ($driver === 'pgsql') {
            $dbName = (string) config("database.connections.{$connName}.dbname", '');
        }

        $tableCount = 0;
        try {
            $tableCount = count(self::getDatabaseTableNames());
        } catch (\Throwable $e) {
            $tableCount = 0;
        }

        return [
            'driver'       => $driver,
            'version'      => $dbVersion,
            'name'         => $dbName,
            'name_title'   => $fullPath,
            'size'         => $dbSize,
            'table_count'  => $tableCount,
            'pdo_drivers'  => implode(' / ', \PDO::getAvailableDrivers()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function cacheInfo(): array
    {
        $opcacheStatus = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
        $opcacheEnabled = is_array($opcacheStatus) && !empty($opcacheStatus['opcache_enabled']);
        $opcacheVersion = is_array($opcacheStatus) ? (string) ($opcacheStatus['version']['version'] ?? '') : '';
        $opcacheLoaded = function_exists('opcache_get_configuration') || extension_loaded('Zend OPcache');

        $modules = [
            [
                'name' => 'APC',
                'state' => extension_loaded('apc') ? 'ok' : 'no',
                'label' => extension_loaded('apc') ? '已安装' : '未安装',
                'detail' => extension_loaded('apc') ? (string) phpversion('apc') : '',
            ],
            [
                'name' => 'APCu',
                'state' => extension_loaded('apcu') ? 'ok' : 'no',
                'label' => extension_loaded('apcu') ? '已安装' : '未安装',
                'detail' => extension_loaded('apcu') ? (string) phpversion('apcu') : '',
            ],
            [
                'name' => 'OPcache',
                'state' => $opcacheLoaded ? ($opcacheEnabled ? 'ok' : 'warn') : 'no',
                'label' => $opcacheLoaded ? ($opcacheEnabled ? '已启用' : '未启用') : '未安装',
                'detail' => $opcacheLoaded && $opcacheEnabled ? $opcacheVersion : '',
            ],
            [
                'name' => 'Memcache',
                'state' => class_exists('Memcache') ? 'ok' : 'no',
                'label' => class_exists('Memcache') ? '已安装' : '未安装',
                'detail' => class_exists('Memcache') ? (string) phpversion('memcache') : '',
            ],
            [
                'name' => 'Memcached',
                'state' => class_exists('Memcached') ? 'ok' : 'no',
                'label' => class_exists('Memcached') ? '已安装' : '未安装',
                'detail' => class_exists('Memcached') ? (string) phpversion('memcached') : '',
            ],
            [
                'name' => 'Redis',
                'state' => class_exists('Redis') ? 'ok' : 'no',
                'label' => class_exists('Redis') ? '已安装' : '未安装',
                'detail' => class_exists('Redis') ? (string) phpversion('redis') : '',
            ],
        ];

        return [
            'modules' => $modules,
            'driver'  => (string) config('cache.default', 'file'),
            'status'  => (string) config('cache.status', 'disabled'),
        ];
    }

    /**
     * @return string[]
     */
    private static function loadedExtensions(): array
    {
        $extensions = array_values(array_unique(array_map('strval', get_loaded_extensions())));
        natcasesort($extensions);

        return array_values($extensions);
    }

    private static function databaseVersion(string $driver): string
    {
        try {
            if ($driver === 'sqlite') {
                $rows = DB::select('SELECT sqlite_version() AS v');
                return (string) ($rows[0]['v'] ?? '');
            }
            if ($driver === 'mysql' || $driver === 'mariadb') {
                $rows = DB::select('SELECT VERSION() AS v');
                return (string) ($rows[0]['v'] ?? '');
            }
            if ($driver === 'pgsql') {
                $rows = DB::select('SELECT version() AS v');
                return (string) ($rows[0]['v'] ?? '');
            }
        } catch (\Throwable $e) {
            return '';
        }

        return '';
    }

    private static function parseIniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return -1;
        }

        $unit = strtolower(substr($value, -1));
        $num = (float) $value;

        return match ($unit) {
            'g' => (int) round($num * 1024 * 1024 * 1024),
            'm' => (int) round($num * 1024 * 1024),
            'k' => (int) round($num * 1024),
            default => (int) $num,
        };
    }
}
