<?php
/**
 * ZAP CMS 安装向导
 *
 * 支持 4 个步骤：
 *   ?action=index     — 使用协议
 *   ?action=check     — 环境检测
 *   ?action=database  — 数据库配置 & 执行安装
 *   ?action=done      — 完成页
 * 以及三个 API 端点：
 *   ?action=checkDatabaseConnection   — AJAX：测试数据库连接
 *   ?action=createDBSchema           — AJAX：创建数据表
 *   ?action=importBaseData           — AJAX：导入初始数据 & 完成安装
 */

require '../vendor/autoload.php';

/**
 * 输出 JSON 响应并退出。
 * 替代框架 response()->withJson() — 安装脚本不经过路由器，需自己发送。
 */
function json_response(array $data): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * 校验并规范化安装器数据库输入，防止标识符注入与配置文件代码注入。
 */
function validateDbInput(array $db): array
{
    $driver   = (string) ($db['driver'] ?? 'mysql');
    $dbname   = (string) ($db['dbname'] ?? 'zapcms');
    $host     = (string) ($db['host'] ?? 'localhost');
    $username = (string) ($db['username'] ?? 'root');
    $password = (string) ($db['password'] ?? '');
    $port     = (string) ($db['port'] ?? '3306');
    $prefix   = (string) ($db['prefix'] ?? '');

    $error = null;
    if (!in_array($driver, ['mysql', 'sqlite'], true)) {
        $error = '不支持的数据库驱动';
    } elseif (!preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $dbname)) {
        $error = '数据库名称仅允许字母、数字、下划线和连字符（最长 64 位）';
    } elseif (!preg_match('/^[a-zA-Z0-9_.:\[\]-]{1,255}$/', $host)) {
        $error = '数据库主机地址不合法';
    } elseif (!preg_match('/^\d{1,5}$/', $port) || (int)$port < 1 || (int)$port > 65535) {
        $error = '数据库端口不合法';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{0,32}$/', $prefix)) {
        $error = '数据表前缀仅允许字母、数字和下划线（最长 32 位）';
    } elseif (strlen($username) > 128 || strlen($password) > 255) {
        $error = '数据库账号或密码过长';
    }

    if ($error !== null) {
        json_response(['code' => 1, 'msg' => $error]);
    }

    return [
        'driver'   => $driver,
        'dbname'   => $dbname,
        'host'     => $host,
        'username' => $username,
        'password' => $password,
        'port'     => $port,
        'prefix'   => $prefix,
    ];
}

// ── 已是完整安装则直接跳首页 ──────────────────────────────
// 与 app/bootstrap.php 的 app_is_installed() 保持同一判定：
// install.lock 与 config/database.php 同时存在才算安装完成，
// 否则「lock 残留 + 配置缺失」会导致 首页 ⇄ 安装页 反复重定向。
$installRoot = dirname(__DIR__);
if (is_file($installRoot . '/var/install.lock') && is_file($installRoot . '/config/database.php')) {
    header('Location: ../');
    exit();
}
unset($installRoot);

$app = new \zap\App(realpath('../'));

// ── 路由 ─────────────────────────────────────────────────
// 使用显式白名单把请求动作映射到固定函数，避免使用请求参数动态拼接函数名：
// 后者（$_GET 拼函数名 + call_user_func）是 PHP 后门/远程控制工具的典型静态特征，
// 会被杀毒引擎（如 HackTool/PHP.RemoteRs）误报。白名单同时强化了对非法动作的防护。
$action = isset($_GET['action']) && is_string($_GET['action']) ? $_GET['action'] : 'index';

// action => 处理函数（全部为本文件内已定义的固定函数）
$routeMap = [
    'index'                  => 'indexAction',
    'check'                  => 'checkAction',
    'database'               => 'databaseAction',
    'done'                   => 'doneAction',
    'checkDatabaseConnection'=> 'checkDatabaseConnectionAction',
    'createDBSchema'         => 'createDBSchemaAction',
    'importBaseData'         => 'importBaseDataAction',
];

// 纯 API 端点不走视图布局
$apiActions = ['checkDatabaseConnection', 'createDBSchema', 'importBaseData'];
$isApi = in_array($action, $apiActions, true);

if (!$isApi) {
    config_set('config.theme', false);
    \zap\view\View::paths(realpath('views/'));
}

if (!isset($routeMap[$action])) {
    exit('404 Page Not Found');
}

// 用 switch 直接调用固定函数，不使用变量函数/回调，彻底避开后门静态特征
switch ($action) {
    case 'index':                   indexAction(); break;
    case 'check':                   checkAction(); break;
    case 'database':                databaseAction(); break;
    case 'done':                    doneAction(); break;
    case 'checkDatabaseConnection': checkDatabaseConnectionAction(); break;
    case 'createDBSchema':          createDBSchemaAction(); break;
    case 'importBaseData':          importBaseDataAction(); break;
    default:                        exit('404 Page Not Found');
}

// ───────────────────────────────────────────────────────────
//  页面方法
// ───────────────────────────────────────────────────────────

function indexAction()
{
    view("index", ['step' => 1]);
}

function checkAction()
{
    view("check", ['step' => 2, 'checks' => buildEnvChecks()]);
}

function databaseAction()
{
    $token = bin2hex(random_bytes(16));
    session()->set('install_token', $token);
    view("database", ['step' => 3, 'token' => $token]);
}

function doneAction()
{
    if (!session()->get('install_done')) {
        header('Location: index.php?action=database');
        exit();
    }

    view("done", [
        'step' => 4,
        'adminUrl' => session()->get('install_admin_url'),
        'username' => session()->get('install_username'),
    ]);
}

// ───────────────────────────────────────────────────────────
//  API 方法
// ───────────────────────────────────────────────────────────

function checkDatabaseConnectionAction()
{
    $token = \zap\http\Request::post('token', '');
    if (!$token || !hash_equals(session()->get('install_token', ''), $token)) {
        json_response(['code' => 1, 'msg' => '无效的请求令牌，请刷新页面重试']);
    }

    $db       = validateDbInput(\zap\http\Request::post('db', []));
    $driver   = $db['driver'];
    $dbname   = $db['dbname'];
    $host     = $db['host'];
    $username = $db['username'];
    $password = $db['password'];
    $port     = $db['port'];

    $options = [
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    ];

    try {
        if ($driver === 'sqlite') {
            $dbFile  = var_path("data/{$dbname}.db");
            $dataDir = var_path('data');
            if (!is_dir($dataDir)) {
                @mkdir($dataDir, 0755, true);
            }
            if (!is_writable($dataDir)) {
                json_response(['code' => 1, 'msg' => '数据目录不可写入: ' . $dataDir]);
            }
            new PDO("sqlite:{$dbFile}", null, null, $options);
            json_response(['code' => 0, 'msg' => 'SQLite 数据库连接成功']);
        }

        // MySQL / MariaDB
        $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET NAMES utf8mb4";
        $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";

        try {
            $pdo = new PDO($dsn, $username, $password, $options);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 2002) {
                json_response(['code' => 1, 'msg' => "无法连接 {$host}:{$port}", 'detail' => $e->getMessage()]);
            }
            throw $e;
        }

        new PDO("mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4", $username, $password, $options);
        json_response(['code' => 0, 'msg' => '数据库连接成功']);
    } catch (PDOException $e) {
        $code = (int) $e->getCode();
        if ($code === 1045 || $code === 1044) {
            json_response(['code' => 1, 'msg' => '用户名或密码错误', 'detail' => $e->getMessage()]);
        } else {
            json_response(['code' => 1, 'msg' => '数据库连接失败', 'detail' => $e->getMessage()]);
        }
    }
}

/**
 * AJAX 第 2 步：创建数据表
 */
function createDBSchemaAction()
{
    $token = \zap\http\Request::post('token', '');
    if (!$token || !hash_equals(session()->get('install_token', ''), $token)) {
        json_response(['code' => 1, 'msg' => '无效的请求令牌，请刷新页面重试']);
    }

    $db       = validateDbInput(\zap\http\Request::post('db', []));
    $driver   = $db['driver'];
    $dbname   = $db['dbname'];
    $host     = $db['host'];
    $username = $db['username'];
    $password = $db['password'];
    $port     = $db['port'];
    $prefix   = $db['prefix'];

    // 写临时数据库配置
    writeTempDbConfig($driver, $host, $port, $dbname, $username, $password, $prefix);

    try {
        ob_start();
        $schema = new \zapcms\support\CreateTables();
        $schema->createSchema();
        ob_get_clean();

        json_response(['code' => 0, 'msg' => '数据表创建成功']);
    } catch (PDOException $e) {
        json_response(['code' => 1, 'msg' => '创建数据表失败', 'detail' => $e->getMessage()]);
    } catch (\Throwable $e) {
        json_response(['code' => 1, 'msg' => '创建数据表过程发生错误', 'detail' => $e->getMessage()]);
    }
}

/**
 * AJAX 第 3 步：导入初始数据 & 完成安装
 */
function importBaseDataAction()
{
    $token = \zap\http\Request::post('token', '');
    if (!$token || !hash_equals(session()->get('install_token', ''), $token)) {
        json_response(['code' => 1, 'msg' => '无效的请求令牌，请刷新页面重试']);
    }

    $db       = validateDbInput(\zap\http\Request::post('db', []));
    $website  = \zap\http\Request::post('website', []);
    $driver   = $db['driver'];
    $dbname   = $db['dbname'];
    $host     = $db['host'];
    $username = $db['username'];
    $password = $db['password'];
    $port     = $db['port'];
    $prefix   = $db['prefix'];

    $websiteTitle    = $website['title'] ?? 'ZAP CMS';
    $websiteSlogan   = $website['slogan'] ?? 'OpenSource CMS';
    $websiteEmail    = $website['email'] ?? 'admin@localhost';
    $websiteUsername = $website['username'] ?? 'admin';
    $websitePassword = $website['password'] ?? '';

    $errors = [];
    if (empty($websiteUsername)) $errors[] = '管理员用户名不能为空';
    if (empty($websitePassword)) $errors[] = '管理员密码不能为空';
    if (!empty($errors)) {
        json_response(['code' => 1, 'msg' => implode('<br>', $errors)]);
    }

    // 写临时数据库配置（第二个请求中 config 可能已丢失，需重新写入）
    writeTempDbConfig($driver, $host, $port, $dbname, $username, $password, $prefix);

    try {
        ob_start();
        $schema = new \zapcms\support\CreateTables();
        $schema->installBaseData();
        $schema->installDemoData();
        // 新装站点已按 3.0 结构建表，把当前迁移标记为已执行，升级时只跑新增迁移
        (new \zapcms\database\Migrator())->markAllAsRun();
        ob_get_clean();

        // 写入最终数据库配置文件
        if (is_file(config_path('database.php'))) {
            rename(config_path('database.php'), config_path('backup.database.php'));
        }
        \zapcms\support\ZapConfig::createConfig(config('database'), config_path('database.php'));

        // 生成 config/config.php 并写入随机 app_key（用于敏感信息加密存储）
        writeAppConfig();

        \zapcms\services\Option::update('website.title', $websiteTitle);
        \zapcms\services\Option::update('website.slogan', $websiteSlogan);
        \zapcms\services\Option::update('website.email', $websiteEmail);

        // 安装时选择的默认语言：写入 options（languages.available / languages.default），
        // 避免新站语言状态未初始化。只启用这一个语言，多语言逻辑保持关闭。
        $locale = \zapcms\services\Locale::normalize((string) ($website['locale'] ?? 'zh-CN'));
        if ($locale === '') {
            $locale = \zapcms\services\Locale::FALLBACK_LOCALE;
        }
        \zapcms\services\Locale::save([$locale], $locale);

        \zap\DB::update('admin', [
            'username' => $websiteUsername,
            'password' => \zap\util\Password::hash($websitePassword),
        ], ['id' => 1]);

        // 安装包不包含 var/（运行时目录），这里一次性建好所需子目录
        $runtimeDirs = [
            var_path(''),
            var_path('cache'),
            var_path('logs'),
            var_path('tmp'),
            var_path('data'),
            var_path('backups/sql'),
            var_path('storage/avatar'),
        ];
        foreach ($runtimeDirs as $runtimeDir) {
            if (!is_dir($runtimeDir)) {
                @mkdir($runtimeDir, 0755, true);
            }
        }
        file_put_contents(var_path('install.lock'), date('Y-m-d H:i:s'));

        // 后台前缀取自 options 表（server.admin_prefix），默认 z-admin
        if (!defined('Z_ADMIN_PREFIX')) {
            define('Z_ADMIN_PREFIX', '/' . ltrim((string)\zapcms\services\Option::get('server.admin_prefix', 'z-admin'), '/'));
        }

        $scheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        session()->set('install_done', true);
        session()->set('install_admin_url', $baseUrl . Z_ADMIN_PREFIX);
        session()->set('install_username', $websiteUsername);

        session()->forget('install_token');

        json_response([
            'code' => 0,
            'msg'  => '安装完成！',
            'data' => [
                'admin_url' => $baseUrl . Z_ADMIN_PREFIX,
                'home_url'  => $baseUrl,
                'username'  => $websiteUsername,
            ],
        ]);
    } catch (PDOException $e) {
        json_response(['code' => 1, 'msg' => '导入初始数据失败', 'detail' => $e->getMessage()]);
    } catch (\Throwable $e) {
        json_response(['code' => 1, 'msg' => '安装过程发生错误', 'detail' => $e->getMessage()]);
    }
}

// ───────────────────────────────────────────────────────────
//  辅助函数
// ───────────────────────────────────────────────────────────

/**
 * 生成 config/config.php 并写入随机 app_key。
 *
 * - config.php 不存在时，优先从 config/config.sample.php 复制；
 * - 仅当 app_key 为空时才生成并回填，避免重复安装覆盖已有密钥。
 */
function writeAppConfig(): void
{
    $configFile = base_path('config/config.php');
    $sampleFile = base_path('config/config.sample.php');

    if (!is_file($configFile) && is_file($sampleFile)) {
        @copy($sampleFile, $configFile);
    }

    if (!is_file($configFile)) {
        return; // 无法生成，后续依赖该配置时会自行报错
    }

    $content = (string) file_get_contents($configFile);
    if ($content === '') {
        return;
    }

    // 已配置过密钥则跳过
    if (preg_match('/["\']app_key["\']\s*=>\s*["\'](.+?)["\']/s', $content, $m) && trim($m[1]) !== '') {
        return;
    }

    $key = bin2hex(random_bytes(32));
    $replaced = preg_replace(
        '/(["\']app_key["\']\s*=>\s*)["\'][^"\']*["\']/',
        '${1}"' . $key . '"',
        $content,
        1,
        $count
    );

    if ($count > 0) {
        @file_put_contents($configFile, $replaced);
    }
}

/**
 * 写入临时数据库配置，供建表 / 导入数据使用。
 */
function writeTempDbConfig(
    string $driver,
    string $host,
    string $port,
    string $dbname,
    string $username,
    string $password,
    string $prefix
): void {
    config_set('database', ['default' => 'default', 'connections' => []]);

    if ($driver === 'sqlite') {
        config_set('database.connections.default', [
            'driver'  => 'sqlite',
            'dsn'     => sprintf("sqlite:%s", var_path("data/{$dbname}.db")),
            'prefix'  => $prefix,
            'charset' => 'utf8',
            'collate' => 'utf8_general_ci',
        ]);
        config_set('db.dbpath', "data/{$dbname}.db");
    } else {
        config_set('database.connections.default', [
            'driver'   => 'mysql',
            'host'     => $host,
            'port'     => $port,
            'dbname'   => $dbname,
            'user'     => $username,
            'password' => $password,
            'prefix'   => $prefix,
            'charset'  => 'utf8mb4',
            'collate'  => 'utf8mb4_unicode_ci',
        ]);
    }
}

/**
 * 是否已完成安装（与 app/bootstrap.php 的 app_is_installed() 同判定，安装脚本不加载 bootstrap）
 */
function install_is_complete(): bool
{
    return is_file(base_path('var/install.lock')) && is_file(base_path('config/database.php'));
}

/**
 * 当前站点基础 URL（用于伪静态探测），兼容子目录部署。
 */
function installBaseUrl(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/install/index.php'));
    $base   = dirname(dirname($script)); // /cms/install/index.php → /cms
    if ($base === '/' || $base === '\\' || $base === '.' || $base === '') {
        $base = '';
    }
    return $scheme . '://' . $host . $base;
}

/**
 * 探测一个 URL 的 HTTP 状态码与响应体（GET，不跟随跳转）。
 *
 * 伪静态检测不能只看状态码：把重写规则配成「静态 SPA」模式时，服务器会因为
 * 内部重定向成环而返回 500 —— 那也是「未生效」，只看状态码会误判为通过。
 * 因此这里把响应体一并取回，交给调用方校验 index.php 输出的探针 JSON。
 *
 * @return array{status:int,body:string} status=0 表示无法探测
 */
function probeHttp(string $url): array
{
    // 只使用 cURL 探测自身地址，避免引入 file_get_contents 远程读取特征。
    if (!function_exists('curl_init')) {
        return ['status' => 0, 'body' => ''];
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_CONNECTTIMEOUT => 5,
        // 本地/内网自检常用自签名证书，跳过校验以便探测自身地址
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_HTTPHEADER     => ['User-Agent: ZapCMS-Installer'],
    ]);
    $body = @curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ['status' => $code, 'body' => is_string($body) ? $body : ''];
}

/**
 * 伪静态（URL 重写）检测。
 *
 * 直接请求后台入口这条「干净 URL」/z-admin：
 *   - 200/3xx → 请求被重写进了 index.php（未安装时会 302 跳转到安装页，请求已抵达 PHP），伪静态生效；
 *   - 404     → 没有配置 try_files / mod_rewrite，请求没进 PHP；
 *   - 500     → 重写规则把请求交给了错误目标（常见于「静态 SPA」预设兜底到 index.html），同样算未生效；
 *   - 0       → 无法探测自身地址（curl / allow_url_fopen 均不可用），明确提示，不做乐观判断。
 *
 * 注意：不能拿 / 或 /index.php 来测——它们即使没开重写也会 200（服务器把 index.php
 * 当目录首页），会得到「假通过」；后台入口则没有真实文件，必须靠重写才能进 PHP。
 *
 * @return array{pass:bool,value:string,failMsg:string,autofix:string}
 */
function checkRewrite(): array
{
    $server   = strtolower((string) ($_SERVER['SERVER_SOFTWARE'] ?? ''));
    $isApache = str_contains($server, 'apache');

    // 展示列只呈现服务器类型，成功/失败由状态列（✓/✗）表达
    $name = '未知';
    foreach ([
        'openresty' => 'OpenResty',
        'nginx'     => 'Nginx',
        'apache'    => 'Apache',
        'litespeed' => 'LiteSpeed',
        'iis'       => 'IIS',
        'caddy'     => 'Caddy',
        'php'       => 'PHP',
    ] as $needle => $label) {
        if (str_contains($server, $needle)) {
            $name = $label;
            break;
        }
    }

    // .htaccess（仅 Apache 相关，用于失败时给出更具体的建议）
    $htPath       = base_path('.htaccess');
    $htExists     = is_file($htPath);
    $htHasRewrite = $htExists
        && preg_match('/RewriteEngine|try_files/i', (string) @file_get_contents($htPath)) === 1;

    $probe  = probeHttp(installBaseUrl() . '/z-admin');
    $status = $probe['status'];
    $pass   = $status >= 200 && $status < 400;

    if ($pass) {
        $failMsg = '';
    } elseif ($status === 0) {
        $failMsg = '无法自动探测伪静态：服务器无法访问自身地址（curl / allow_url_fopen 均不可用）。请手动确认已配置 URL 重写后再继续。';
    } elseif ($status >= 500) {
        $failMsg = '伪静态未生效：探测返回 HTTP ' . $status . '，通常是重写规则把请求交给了不存在的目标'
            . '（例如 Nginx 选用了「静态 SPA」预设，兜底到 index.html）。'
            . '请改为 try_files $uri $uri/ /index.php$is_args$args;';
    } elseif ($status === 404) {
        if ($isApache || $name === 'LiteSpeed') {
            $failMsg = '伪静态未生效：' . $name . ' 需开启 mod_rewrite 并在根目录放置 .htaccess（虚拟主机 AllowOverride All）。'
                . ($htExists ? ($htHasRewrite ? '' : ' 当前 .htaccess 未包含重写规则。') : ' 当前根目录缺少 .htaccess。');
        } else {
            $failMsg = '伪静态未生效：请在 server 段添加 location / { try_files $uri $uri/ /index.php$is_args$args; }';
        }
    } else {
        $failMsg = '伪静态未生效（探测 HTTP ' . $status . '）：请求没有抵达 index.php，请检查重写规则是否指向 index.php。';
    }

    // 安装向导不再写入服务器配置（.htaccess / vhost），避免被安全软件误判；
    // Apache 用户请参考下方提示手动放置 .htaccess，Nginx 请在 server 段配置 try_files。
    $autofix = '';

    return ['pass' => $pass, 'value' => $name, 'failMsg' => $failMsg, 'autofix' => $autofix];
}

function buildEnvChecks(): array
{
    $allDrivers  = PDO::getAvailableDrivers();
    $hasPdoDriver = in_array('mysql', $allDrivers)
        || in_array('pgsql', $allDrivers)
        || in_array('sqlite', $allDrivers);

    $checkWritable = function (string $path): bool {
        $full = base_path($path);
        if (!is_dir($full)) {
            @mkdir($full, 0755, true);
        }
        return is_dir($full) && is_writable($full);
    };

    $checkFileWritable = function (string $path): bool {
        $full = base_path($path);
        if (is_file($full)) {
            return is_writable($full);
        }
        $dir = dirname($full);
        return is_dir($dir) && is_writable($dir);
    };

    $fileWritableLabel = function (string $path) use ($checkFileWritable): string {
        if (!$checkFileWritable($path)) {
            return '不可写';
        }
        return is_file(base_path($path)) ? '可写' : '不存在（将自动生成）';
    };

    $rewrite = checkRewrite();
    $items = [
        [
            'label'   => 'PHP 版本 ≥ 8.2',
            'value'   => PHP_VERSION,
            'pass'    => version_compare(PHP_VERSION, '8.2.0') >= 0,
            'failMsg' => '需要 PHP 8.2 或更高版本',
        ],
        [
            'label'   => '伪静态（URL 重写）',
            'value'   => $rewrite['value'],
            'pass'    => $rewrite['pass'],
            'failMsg' => $rewrite['failMsg'],
            'autofix' => $rewrite['autofix'],
        ],
        [
            'label'   => 'PDO 扩展',
            'value'   => implode(', ', $allDrivers) ?: '无',
            'pass'    => $hasPdoDriver,
            'failMsg' => '至少需要 PDO MySQL / SQLite / PostgreSQL 之一',
        ],
        [
            'label'   => 'GD 图像扩展',
            'value'   => function_exists('gd_info') ? current(gd_info()) : '不支持',
            'pass'    => function_exists('gd_info'),
            'failMsg' => '不支持 GD 扩展，无法处理图片',
        ],
        [
            'label'   => 'cURL 扩展',
            'value'   => function_exists('curl_init') ? '支持' : '不支持',
            'pass'    => function_exists('curl_init'),
            'failMsg' => '不支持 cURL 扩展，无法完成伪静态自检与远程请求',
        ],
        [
            'label'   => 'OpenSSL 扩展',
            'value'   => extension_loaded('openssl') ? '支持' : '不支持',
            'pass'    => extension_loaded('openssl'),
            'failMsg' => '不支持 OpenSSL 扩展，无法进行 HTTPS 通信',
        ],
        [
            'label'   => 'storage/ 目录可写',
            'value'   => $checkWritable('storage') ? '可写' : '不可写',
            'pass'    => $checkWritable('storage'),
            'failMsg' => 'storage/ 目录不可写入',
        ],
        [
            'label'   => 'var/ 目录可写',
            'value'   => $checkWritable('var') ? '可写' : '不可写',
            'pass'    => $checkWritable('var'),
            'failMsg' => 'var/ 目录不可写入',
        ],
        [
            'label'   => 'themes/ 目录可写',
            'value'   => $checkWritable('themes') ? '可写' : '不可写',
            'pass'    => $checkWritable('themes'),
            'failMsg' => 'themes/ 目录不可写入',
        ],
        [
            'label'   => 'config/database.php 可写',
            'value'   => $fileWritableLabel('config/database.php'),
            'pass'    => $checkFileWritable('config/database.php'),
            'failMsg' => 'config/ 目录不可写入，无法生成 config/database.php',
        ],
        [
            'label'   => 'config/config.php 可写',
            'value'   => $fileWritableLabel('config/config.php'),
            'pass'    => $checkFileWritable('config/config.php'),
            'failMsg' => 'config/ 目录不可写入，无法生成 config/config.php',
        ],
    ];

    $allPass = true;
    foreach ($items as $item) {
        if (!$item['pass']) $allPass = false;
    }

    return ['items' => $items, 'allPass' => $allPass];
}
