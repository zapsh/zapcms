<?php

namespace zapcms\controllers;

use zapcms\helpers\Database;
use zapcms\controllers\AdminController;
use zapcms\models\AdminLog;
use zapcms\services\Crypto;
use zapcms\services\Locale;
use zapcms\services\Mailer;
use zapcms\services\Option;
use zapcms\services\SlugHelper;
use zapcms\services\storage\Secret;
use zapcms\support\SysInfo;
use zap\http\Request;
use zap\http\Response;
use zap\view\View;
use zap\facades\Url;

class SystemController extends AdminController
{
    protected string $permKey = 'admin_menu_4';
    function settings(){
        // 基础设置同时管理：站点信息（website.*）、文件上传（upload.*）、邮件（mail.*）、短信（sms.*）
        $keyPrefix = ['website\.', 'upload\.', 'mail\.', 'sms\.'];
        $scopeDefs = self::settingsScopeDefinitions();
        if(Request::isPost()){
            $this->requirePerm('edit');
            $scope = trim((string)Request::post('scope', ''));
            if ($scope !== '' && !isset($scopeDefs[$scope])) {
                Response::json(['code' => 1, 'msg' => '未知的设置分组']);
                return;
            }
            $sections = $scope !== '' ? $scopeDefs[$scope]['sections'] : ['options', 'server', 'cache'];
            if ($scope !== '') {
                $allowedOptionKeys = $scopeDefs[$scope]['options'];
            } else {
                $allowedOptionKeys = [];
                foreach ($scopeDefs as $def) {
                    $allowedOptionKeys = array_merge($allowedOptionKeys, $def['options']);
                }
            }

            // 1. 过滤并校验 options（先完成全部校验，再统一写库，避免半截保存）
            $rawOptions = Request::post('options', []);
            $options = [];
            foreach ((is_array($rawOptions) ? $rawOptions : []) as $key => $value) {
                if (in_array($key, $allowedOptionKeys, true) && is_scalar($value) && $key !== 'website.smtp_pass') {
                    $options[$key] = (string)$value;
                }
            }
            [$options, $optErr] = self::normalizeSettingsOptions($options);
            if ($optErr !== null) {
                Response::json(['code' => 1, 'msg' => $optErr]);
                return;
            }

            // 2. 服务器设置（含后台前缀保留词/格式校验）
            $rawServer = Request::post('server', []);
            $serverInput = is_array($rawServer) ? $rawServer : [];
            $adminPrefixChanged = false;
            $newPrefix = '';
            if (in_array('server', $sections, true) && array_key_exists('admin_prefix', $serverInput)) {
                $newPrefix = trim(ltrim(trim((string)$serverInput['admin_prefix']), '/'));
                if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_-]{0,31}$/', $newPrefix)) {
                    Response::json(['code' => 1, 'msg' => '后台路径前缀须以字母或数字开头，由 1-32 位字母、数字、短横线(-)或下划线(_)组成']);
                    return;
                }
                $reserved = ['api', 'install', 'index.php', 'assets', 'static', 'storage', 'vendor', 'themes'];
                if (in_array(strtolower($newPrefix), $reserved, true)) {
                    Response::json(['code' => 1, 'msg' => '后台路径前缀「' . $newPrefix . '」与系统内置路径冲突，请换一个前缀']);
                    return;
                }
                $serverInput['admin_prefix'] = $newPrefix;
                $oldPrefix = trim((string)option('server.admin_prefix', 'z-admin'), '/');
                $adminPrefixChanged = ($newPrefix !== $oldPrefix);
            }

            // 3. 缓存设置参数校验
            $rawCache = Request::post('cache', []);
            $cacheInput = is_array($rawCache) ? $rawCache : [];
            if (in_array('cache', $sections, true)) {
                if (isset($cacheInput['redis_port']) && filter_var($cacheInput['redis_port'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) === false) {
                    Response::json(['code' => 1, 'msg' => 'Redis 端口必须是 1-65535 的整数']);
                    return;
                }
                if (isset($cacheInput['redis_database']) && filter_var($cacheInput['redis_database'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 15]]) === false) {
                    Response::json(['code' => 1, 'msg' => 'Redis 数据库索引须为 0-15 的整数']);
                    return;
                }
                if (isset($cacheInput['ttl']) && filter_var($cacheInput['ttl'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
                    Response::json(['code' => 1, 'msg' => '缓存过期时间须为不小于 0 的整数']);
                    return;
                }
            }

            // 4. 敏感值按分组隔离；未配置 app_key 时拒绝任何非空写入并明确报错（不再静默成功）
            $allowedGroups = $scope !== '' ? $scopeDefs[$scope]['secret_groups'] : array_keys(self::secretGroups());
            $allGroupsMap = self::secretGroups();
            $allowedSecretFields = [];
            foreach ($allowedGroups as $g) {
                $allowedSecretFields = array_merge($allowedSecretFields, $allGroupsMap[$g] ?? []);
            }
            $rawSecrets = Request::post('secrets', []);
            $secretsInput = [];
            foreach ((is_array($rawSecrets) ? $rawSecrets : []) as $field => $value) {
                if (is_string($field) && in_array($field, $allowedSecretFields, true) && is_scalar($value)) {
                    $secretsInput[$field] = (string)$value;
                }
            }
            $rawClear = Request::post('secrets_clear', []);
            $clearInput = [];
            foreach ((is_array($rawClear) ? $rawClear : []) as $g) {
                if (is_string($g) && in_array($g, $allowedGroups, true)) {
                    $clearInput[$g] = $g;
                }
            }
            $clearInput = array_values($clearInput);

            $hasSecretChange = !empty($clearInput);
            foreach ($secretsInput as $val) {
                if (trim($val) !== '') {
                    $hasSecretChange = true;
                }
                if (mb_strlen(trim($val)) > 1024) {
                    Response::json(['code' => 1, 'msg' => '单个密钥长度不能超过 1024 字符']);
                    return;
                }
            }
            if ($hasSecretChange && !Crypto::available()) {
                Response::json(['code' => 1, 'msg' => '未配置 app_key，无法加密保存或清除密钥，请先配置 config/app_key 后重试（本次未保存任何修改）']);
                return;
            }

            // 5. 按分组写入
            if (in_array('options', $sections, true)) {
                foreach ($options as $key => $value) {
                    Option::upsert($key, $value, null, 1);
                }
            }
            if (in_array('server', $sections, true)) {
                $this->saveServerOptions($serverInput);
            }
            if (in_array('cache', $sections, true)) {
                $this->saveCacheOptions($cacheInput);
            }
            $this->saveSecrets($secretsInput, $clearInput);

            // 清除相关配置缓存（含 mail/sms 分组缓存），使新设置立即生效
            foreach (['_opts_server', '_opts_cache', '_opts_website', '_opts_upload', '_opts_mail', '_opts_sms'] as $cacheKey) {
                \zap\facades\Cache::delete($cacheKey);
            }
            // 存储参数可能变化，丢弃已缓存的驱动实例
            \zapcms\services\storage\StorageManager::forget();

            $scopeTitles = [
                'general' => '站点设置', 'third-party' => '统计与嵌入代码', 'smtp' => '邮件设置',
                'sms' => '短信设置', 'upload' => '文件上传', 'server' => '系统设置', 'cache' => '缓存设置',
            ];
            $scopeTitle = $scopeTitles[$scope] ?? '全部设置';
            AdminLog::info(AdminLog::CATEGORY_SYSTEM, '保存系统设置', $scopeTitle . ' 已更新');

            $respData = ['scope' => $scope];
            $respMsg = '保存成功';
            if ($adminPrefixChanged) {
                $respMsg = '保存成功，后台访问地址前缀已变更';
                $respData['admin_prefix_changed'] = true;
                $respData['admin_prefix'] = $newPrefix;
                $respData['new_admin_url'] = rtrim((string)base_url(), '/') . '/' . $newPrefix . '/system/settings';
            }
            Response::json(['code' => 0, 'msg' => $respMsg, 'data' => $respData]);
            return;
        }
        $data = [
            'can_edit' => $this->checkPermFor('admin_menu_4', 'edit'),
            'page_title' => '基础设置',
            'page_subtitle' => '配置站点信息、上传存储、邮件短信服务与运行参数',
            'breadcrumbs' => [
                ['title' => '控制台', 'url' => Url::action('Index')],
                ['title' => '基础设置'],
            ],
            'crypto_available' => Crypto::available(),
            'secrets_configured' => self::secretsConfigured(),
            'options'=> Option::getArray($keyPrefix,'REGEXP'),
            // 服务器设置当前值（保存在 options 表 server.*）
            'server' => [
                'log' => (bool)option('server.log', true),
                'debug' => (bool)option('server.debug', false),
                'maintenance' => (bool)option('server.maintenance', false),
                'admin_prefix' => option('server.admin_prefix', 'z-admin'),
            ],
            // 缓存设置当前值（保存在 options 表 cache.*，未设置时取运行时默认值）
            'cache' => [
                'status' => option('cache.status', config('cache.status', 'disabled')),
                'default' => option('cache.default', config('cache.default', 'file')),
                'ttl' => option('cache.ttl', config('cache.ttl', 0)),
                'redis_host' => option('cache.redis_host', config('cache.redis.host', '127.0.0.1')),
                'redis_port' => option('cache.redis_port', config('cache.redis.port', 6379)),
                'redis_database' => option('cache.redis_database', config('cache.redis.database', 0)),
            ],
        ];
        View::render("system.settings",$data);
    }

    /**
     * 基础设置各标签页（scope）允许的 options 键、敏感密钥分组与写入分区。
     */
    private static function settingsScopeDefinitions(): array
    {
        return [
            'general' => [
                'options' => [
                    'website.title', 'website.slogan', 'website.url', 'website.keywords',
                    'website.description', 'website.icp', 'website.copyright', 'website.address',
                    'website.tel', 'website.email', 'website.market_api',
                    'website.logo', 'website.favicon',
                ],
                'secret_groups' => [],
                'sections' => ['options'],
            ],
            'third-party' => [
                'options' => ['website.head_script', 'website.foot_script'],
                'secret_groups' => [],
                'sections' => ['options'],
            ],
            'smtp' => [
                'options' => [
                    'mail.default', 'mail.failover', 'website.smtp_host', 'website.smtp_port',
                    'website.smtp_encryption', 'website.smtp_user', 'website.smtp_from',
                    'website.smtp_from_name', 'mail.sendgrid_from', 'mail.mailgun_domain',
                    'mail.mailgun_region', 'mail.mailgun_from', 'mail.resend_from',
                    'mail.tencent_from', 'mail.tencent_region', 'mail.aliyun_from', 'mail.aliyun_tag',
                ],
                'secret_groups' => ['mail_smtp', 'mail_sendgrid', 'mail_mailgun', 'mail_resend', 'mail_tencent', 'mail_aliyun'],
                'sections' => ['options'],
            ],
            'sms' => [
                'options' => [
                    'sms.default', 'sms.failover', 'sms.tencent_app_id', 'sms.tencent_sign',
                    'sms.tencent_region', 'sms.aliyun_sign',
                ],
                'secret_groups' => ['sms_tencent', 'sms_aliyun'],
                'sections' => ['options'],
            ],
            'upload' => [
                'options' => [
                    'upload.extensions', 'upload.max_size', 'upload.name_rule', 'upload.url_mode',
                    'upload.storage_mode', 'upload.cloud_driver', 'upload.public_base',
                    'upload.oss_bucket', 'upload.oss_endpoint', 'upload.oss_base_url', 'upload.oss_prefix',
                    'upload.cos_bucket', 'upload.cos_region', 'upload.cos_base_url', 'upload.cos_prefix', 'upload.cos_thumb',
                    'upload.r2_account_id', 'upload.r2_bucket', 'upload.r2_base_url', 'upload.r2_prefix', 'upload.r2_thumb',
                ],
                'secret_groups' => ['oss', 'cos', 'r2'],
                'sections' => ['options'],
            ],
            'server' => [
                'options' => [],
                'secret_groups' => [],
                'sections' => ['server'],
            ],
            'cache' => [
                'options' => [],
                'secret_groups' => ['cache'],
                'sections' => ['cache'],
            ],
        ];
    }

    /**
     * 规范化并校验提交的 options；返回 [规范化后的数组, 错误信息(null 表示通过)]。
     */
    private static function normalizeSettingsOptions(array $options): array
    {
        $err = static fn(string $m) => [null, $m];
        $httpUrl = static function (string $url): bool {
            return preg_match('#^https?://#i', $url) === 1 && filter_var($url, FILTER_VALIDATE_URL) !== false;
        };
        $lengthChecks = [
            'website.slogan' => [100, '网站副标题不能超过 100 字'],
            'website.icp' => [100, 'ICP 备案信息不能超过 100 字'],
            'website.copyright' => [200, '版权信息不能超过 200 字'],
            'website.address' => [200, '公司地址不能超过 200 字'],
            'website.tel' => [50, '联系电话不能超过 50 字'],
        ];
        foreach ($lengthChecks as $key => [$max, $msg]) {
            if (isset($options[$key])) {
                $options[$key] = trim($options[$key]);
                if (mb_strlen($options[$key]) > $max) {
                    return $err($msg);
                }
            }
        }
        if (isset($options['website.title'])) {
            $options['website.title'] = trim($options['website.title']);
            if ($options['website.title'] === '') {
                return $err('站点名称不能为空');
            }
            if (mb_strlen($options['website.title']) > 100) {
                return $err('站点名称不能超过 100 字');
            }
        }
        if (isset($options['website.url'])) {
            $siteUrl = trim($options['website.url']);
            if ($siteUrl !== '') {
                if (!$httpUrl($siteUrl) || mb_strlen($siteUrl) > 255) {
                    return $err('网站网址必须是完整的 http:// 或 https:// 地址，例如 https://example.com');
                }
                $options['website.url'] = rtrim($siteUrl, '/');
            } else {
                $options['website.url'] = '';
            }
        }
        if (isset($options['website.keywords'])) {
            $parts = array_filter(array_map('trim', explode(',', str_replace('，', ',', $options['website.keywords']))), static fn($v) => $v !== '');
            $parts = array_values(array_unique($parts));
            $joined = implode(',', $parts);
            if (mb_strlen($joined) > 200) {
                return $err('网站关键词合计不能超过 200 字');
            }
            $options['website.keywords'] = $joined;
        }
        if (isset($options['website.description'])) {
            $options['website.description'] = trim($options['website.description']);
            if (mb_strlen($options['website.description']) > 200) {
                return $err('网站简介不能超过 200 字');
            }
        }
        if (isset($options['website.email'])) {
            $options['website.email'] = trim($options['website.email']);
            if ($options['website.email'] !== '' && filter_var($options['website.email'], FILTER_VALIDATE_EMAIL) === false) {
                return $err('联系邮箱格式不正确，请输入有效的邮箱地址');
            }
        }
        foreach (['website.logo' => '网站 Logo', 'website.favicon' => '网站图标（ICO）'] as $imgKey => $imgLabel) {
            if (!array_key_exists($imgKey, $options)) {
                continue;
            }
            $imgVal = trim($options[$imgKey]);
            if (mb_strlen($imgVal) > 500) {
                return $err($imgLabel . '地址长度不能超过 500 字符');
            }
            if ($imgVal !== '') {
                $isLocalPath = str_starts_with($imgVal, '/') && !str_starts_with($imgVal, '//')
                    && preg_match('/[\x00-\x20<>"\\\\]/', $imgVal) !== 1;
                if (!$isLocalPath && !$httpUrl($imgVal)) {
                    return $err($imgLabel . '须为站内路径（如 /storage/images/logo.png）或完整的 http://、https:// 地址');
                }
            }
            $options[$imgKey] = $imgVal;
        }
        if (isset($options['website.market_api'])) {
            $api = trim($options['website.market_api']);
            if ($api !== '') {
                if (!$httpUrl($api) || mb_strlen($api) > 255) {
                    return $err('插件市场数据源必须是完整的 http:// 或 https:// 地址');
                }
                $options['website.market_api'] = rtrim($api, '/');
            } else {
                $options['website.market_api'] = '';
            }
        }
        if (isset($options['website.smtp_port']) && $options['website.smtp_port'] !== '') {
            if (filter_var($options['website.smtp_port'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) === false) {
                return $err('SMTP 端口必须是 1-65535 的整数');
            }
        }
        if (isset($options['upload.max_size']) && $options['upload.max_size'] !== '') {
            if (filter_var($options['upload.max_size'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10240]]) === false) {
                return $err('单个文件大小上限须为 1-10240 之间的整数（MB）');
            }
        }
        foreach (['head_script' => '顶部代码', 'foot_script' => '底部代码'] as $field => $label) {
            $key = 'website.' . $field;
            if (isset($options[$key]) && mb_strlen($options[$key]) > 100000) {
                return $err($label . '内容过长（最多 10 万字符）');
            }
        }

        // 邮件/短信默认与备用服务商白名单、去重、剔除与默认项重复
        $mailProviders = ['smtp', 'sendgrid', 'mailgun', 'resend', 'tencent', 'aliyun'];
        $smsProviders = ['tencent', 'aliyun'];
        if (isset($options['mail.default']) && !in_array($options['mail.default'], $mailProviders, true)) {
            return $err('无效的默认邮件服务商');
        }
        if (isset($options['sms.default']) && !in_array($options['sms.default'], $smsProviders, true)) {
            return $err('无效的默认短信服务商');
        }
        foreach ([['mail.failover', 'mail.default', $mailProviders, 'smtp'], ['sms.failover', 'sms.default', $smsProviders, 'tencent']] as [$foKey, $defKey, $whitelist, $fallbackDef]) {
            if (isset($options[$foKey])) {
                $def = $options[$defKey] ?? (string)option($defKey, $fallbackDef);
                $rawList = is_array($options[$foKey]) ? $options[$foKey] : explode(',', str_replace('，', ',', (string)$options[$foKey]));
                $clean = [];
                foreach ($rawList as $item) {
                    $item = trim((string)$item);
                    if ($item !== '' && in_array($item, $whitelist, true) && $item !== $def && !in_array($item, $clean, true)) {
                        $clean[] = $item;
                    }
                }
                $options[$foKey] = implode(',', $clean);
            }
        }

        return [$options, null];
    }

    /**
     * 各敏感字段分组（group => 字段列表，键名即 Secret 存储名）。
     * group 用于后台「清除」勾选；字段名统一加命名空间前缀。
     */
    private static function secretGroups(): array
    {
        return [
            'oss'   => ['storage.oss.access_key_id', 'storage.oss.access_key_secret', 'storage.oss.security_token'],
            'cos'   => ['storage.cos.secret_id', 'storage.cos.secret_key'],
            'r2'    => ['storage.r2.access_key_id', 'storage.r2.secret_access_key'],
            'mail_smtp'     => ['mail.smtp_pass'],
            'mail_sendgrid' => ['mail.sendgrid_key'],
            'mail_mailgun'  => ['mail.mailgun_key'],
            'mail_resend'   => ['mail.resend_key'],
            'mail_tencent'  => ['mail.tencent_secret_id', 'mail.tencent_secret_key'],
            'mail_aliyun'   => ['mail.aliyun_access_key', 'mail.aliyun_access_secret'],
            'sms_tencent'   => ['sms.tencent_secret_id', 'sms.tencent_secret_key'],
            'sms_aliyun'    => ['sms.aliyun_access_key', 'sms.aliyun_access_secret'],
            'cache' => ['cache.redis_password'],
            'slug'  => ['slug.baidu_key'],
        ];
    }

    /**
     * 保存敏感值：非空值加密后写入 options（secret.*，autoload=0）；
     * 留空表示保留原值；secrets_clear 指定的分组清空其已存密钥。
     */
    private function saveSecrets(array $secrets, array $clear): void
    {
        if (!Crypto::available()) {
            return;
        }

        $groups = self::secretGroups();
        foreach ($clear as $group) {
            foreach ($groups[$group] ?? [] as $field) {
                Secret::remove($field);
            }
        }

        foreach ($groups as $list) {
            foreach ($list as $field) {
                $value = trim((string) ($secrets[$field] ?? ''));
                if ($value === '') {
                    continue; // 留空 = 保留原值
                }
                Secret::set($field, $value);
            }
        }

        // 存储密钥变化，丢弃已缓存的驱动实例
        \zapcms\services\storage\StorageManager::forget();
    }

    /** 后台显示用的「是否已配置」标记（平铺 field => bool） */
    private static function secretsConfigured(): array
    {
        $result = [];
        foreach (self::secretGroups() as $list) {
            foreach ($list as $field) {
                $result[$field] = Secret::configured($field);
            }
        }
        return $result;
    }

    /**
     * 将服务器开关（maintenance / log / debug / admin_prefix）保存到 options 表（server.*）
     */
    private function saveServerOptions(array $server): void
    {
        $map = [
            'maintenance'  => 'bool',
            'log'          => 'bool',
            'debug'        => 'bool',
            'admin_prefix' => 'prefix',
        ];
        foreach ($map as $key => $type) {
            if (!array_key_exists($key, $server)) {
                continue;
            }
            $optionName = 'server.' . $key;
            $value = (string)$server[$key];
            if ($type === 'bool') {
                $value = !empty($value) ? '1' : '0';
            } else {
                $value = trim(preg_replace('/[^a-zA-Z0-9_-]/', '', $value) ?: 'z-admin', '-_');
                $value = $value !== '' ? $value : 'z-admin';
            }
            Option::upsert($optionName, $value, 0, 1);
            // 清除单个 option 缓存
            \zap\facades\Cache::delete($optionName);
        }
    }

    /**
     * 将缓存设置（status / default / ttl / redis_*）保存到 options 表（cache.*）
     *
     * 保存后必须让启动配置快照失效，否则下一个请求仍按旧配置创建缓存驱动。
     */
    private function saveCacheOptions(array $cache): void
    {
        $map = [
            'status'         => ['enum', ['disabled', 'enabled']],
            'default'        => ['enum', ['file', 'redis']],
            'ttl'            => ['int'],
            'redis_host'     => ['string'],
            'redis_port'     => ['int'],
            // redis_password 改走加密存储（secret.cache.redis_password），不在 cache.* 落明文
            'redis_database' => ['int'],
        ];
        foreach ($map as $key => $rule) {
            if (!array_key_exists($key, $cache)) {
                continue;
            }
            $optionName = 'cache.' . $key;
            $value = (string)$cache[$key];
            switch ($rule[0]) {
                case 'enum':
                    $value = in_array($value, $rule[1], true) ? $value : $rule[1][0];
                    break;
                case 'int':
                    $value = (string)max(0, (int)$value);
                    break;
                default:
                    $value = trim($value);
            }
            Option::upsert($optionName, $value, 0, 1);
            // 清除单个 option 缓存
            \zap\facades\Cache::delete($optionName);
        }
        // 启动配置快照失效：下次请求重新从 options 表构建缓存驱动配置
        app_cache_config_forget();
    }

    /**
     * 日志查看：系统日志 / 审计日志两个 tab。
     * 点击 tab 会切换 URL（?tab=file|audit）并整页渲染对应内容。
     */
    public function logs()
    {
        $tab = strtolower((string)req()->get('tab', 'audit'));
        if (!in_array($tab, ['file', 'audit'], true)) {
            $tab = 'audit';
        }
        $isAudit = $tab === 'audit';

        $viewer = new \zapcms\services\LogViewer();

        \view('system.logs', [
            'page_title'    => $isAudit ? '审计日志' : '日志查看',
            'page_subtitle' => $isAudit
                ? '后台操作审计记录，可按级别 / 分类 / 关键字筛选'
                : '系统运行日志文件，可按级别 / 关键字筛选',
            'breadcrumbs'   => [
                ['title' => '控制台', 'url' => \zap\facades\Url::action('Index')],
                ['title' => $isAudit ? '审计日志' : '日志查看'],
            ],
            'active_tab' => $tab,
            'tab_urls'   => [
                'file'  => \zap\facades\Url::action('System@logs', ['tab' => 'file']),
                'audit' => \zap\facades\Url::action('System@logs', ['tab' => 'audit']),
            ],
            'log_files'  => $viewer->files(),
            'log_dir'    => $viewer->directory(),
            'categories' => ['auth', 'user', 'content', 'system', 'security'],
            'can_edit'   => $this->checkPermFor('admin_menu_20', 'edit'),
        ]);
    }

    /**
     * 日志数据（AJAX：筛选 + 分页）
     *
     * source=file（默认）读系统日志文件；source=db 读审计日志。
     */
    public function logsData()
    {
        if (!Request::isPost()) {
            Response::json(['code' => 1, 'msg' => '非法请求']);
            return;
        }

        $source = strtolower((string)Request::post('source', 'file'));
        $page   = max(1, (int)Request::post('page', 1));
        $limit  = 100;

        try {
            $viewer = new \zapcms\services\LogViewer();

            if ($source === 'db') {
                $result = $viewer->readDb(
                    [
                        'category' => (string)Request::post('category', ''),
                        'level'    => (string)Request::post('level', ''),
                        'keyword'  => (string)Request::post('keyword', ''),
                    ],
                    $limit,
                    ($page - 1) * $limit
                );
            } else {
                $result = $viewer->read(
                    (string)Request::post('file', ''),
                    [
                        'level'   => (string)Request::post('level', ''),
                        'keyword' => (string)Request::post('keyword', ''),
                    ],
                    $limit,
                    ($page - 1) * $limit
                );
            }

            Response::json(['code' => 0, 'data' => $result]);
        } catch (\Throwable $e) {
            Response::json(['code' => 1, 'msg' => $e->getMessage()]);
        }
    }

    /**
     * 下载日志（系统日志文件或审计日志）
     */
    public function logsDownload()
    {
        $source = strtolower((string)($_GET['source'] ?? 'file'));

        if ($source === 'db') {
            $rows = \zapcms\models\AdminLog::search([], 5000, 0)['entries'];
            $out  = "时间\t级别\t分类\t用户\t内容\n";
            foreach ($rows as $r) {
                $text = ($r['title'] ?? '')
                    . (($r['content'] ?? '') !== '' ? '：' . $r['content'] : '');
                $out .= sprintf(
                    "%s\t%s\t%s\t%s\t%s\n",
                    date('Y-m-d H:i:s', (int)($r['request_time'] ?? 0)),
                    $r['level'] ?? '',
                    $r['category'] ?? '',
                    $r['username'] ?? 'system',
                    str_replace(["\r", "\n", "\t"], ' ', $text)
                );
            }
            header('Content-Type: text/plain; charset=utf-8');
            header('Content-Disposition: attachment; filename="audit_logs_' . date('Ymd_His') . '.txt"');
            echo $out;
            exit;
        }

        $viewer = new \zapcms\services\LogViewer();
        $file   = $viewer->resolve((string)($_GET['file'] ?? ''));

        if ($file === null) {
            http_response_code(404);
            echo '<h1>日志文件不存在</h1>';
            exit;
        }

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($file) . '"');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }

    /**
     * 清空日志（指定系统日志文件或全部；source=db 时清空审计日志）
     */
    public function logsClear()
    {
        $this->requirePermFor('admin_menu_20', 'edit', '清空日志');
        if (!Request::isPost()) {
            Response::json(['code' => 1, 'msg' => '非法请求']);
            return;
        }

        $source = strtolower((string)Request::post('source', 'file'));

        try {
            if ($source === 'db') {
                $pdo   = \zap\DB::getPDO();
                $table = $pdo->quoteTable('admin_logs');
                $count = (int)$pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
                $pdo->rawExec("DELETE FROM {$table}");

                AdminLog::warning(AdminLog::CATEGORY_SECURITY, '清空审计日志', "管理员清空了 {$count} 条审计记录");
                Response::json(['code' => 0, 'msg' => "已清空 {$count} 条审计日志"]);
                return;
            }

            $viewer = new \zapcms\services\LogViewer();
            $count  = $viewer->clear((string)Request::post('file', ''));

            AdminLog::info(AdminLog::CATEGORY_SYSTEM, '清空系统日志', "已清空 {$count} 个日志文件");
            Response::json(['code' => 0, 'msg' => "已清空 {$count} 个日志文件"]);
        } catch (\Throwable $e) {
            Response::json(['code' => 1, 'msg' => $e->getMessage()]);
        }
    }

    /**
     * 缓存管理：缓存 / 模板 / 缩略图 / 日志 / 临时文件的统计与清理
     */
    public function cache()
    {
        \view('system.cache', [
            'page_title'    => '缓存管理',
            'page_subtitle' => '运行时缓存、模板、缩略图、日志与临时文件',
            'breadcrumbs'   => [
                ['title' => '控制台', 'url' => \zap\facades\Url::action('Index')],
                ['title' => '缓存管理'],
            ],
            'cache_targets' => \zapcms\services\CacheManager::targets(),
            'cache_stats'   => \zapcms\services\CacheManager::stats(),
            'cache_driver'  => \zapcms\services\CacheManager::driver(),
            'cache_enabled' => \zapcms\services\CacheManager::enabled(),
            'can_edit'      => $this->checkPermFor('admin_menu_19', 'edit'),
        ]);
    }

    /**
     * 清理缓存。
     *
     * type: cache(默认，数据+模板) / data / template / thumbs / logs / tmp / all
     */
    public function cacheClear()
    {
        if (!$this->checkPermFor('admin_menu_19', 'edit') && !$this->checkPermFor('admin_menu_4', 'edit')) {
            $this->requirePermFor('admin_menu_19', 'edit', '清理缓存');
        }
        if (!Request::isPost()) {
            Response::json(['code' => 1, 'msg' => '非法请求']);
            return;
        }

        $type = strtolower(trim((string)Request::post('type', 'cache')));
        if ($type === '') {
            $type = 'cache';
        }

        try {
            $result = \zapcms\services\CacheManager::clear($type);

            AdminLog::info(AdminLog::CATEGORY_SYSTEM, '清理缓存', '类型：' . $type);

            if (!empty($result['redis'])) {
                $msg = 'Redis 缓存已清空（仅限本应用前缀）';
            } else {
                $msg = sprintf(
                    '已清理 %d 个文件，释放 %s',
                    $result['removed'],
                    \zapcms\services\CacheManager::formatBytes($result['freed'])
                );
            }

            if (!empty($result['failed'])) {
                $msg .= sprintf('；%d 个文件被占用，已跳过', $result['failed']);
            }

            Response::json(['code' => 0, 'msg' => $msg, 'data' => $result]);
        } catch (\Throwable $e) {
            Response::json(['code' => 1, 'msg' => '清理失败: ' . $e->getMessage()]);
        }
    }

    /**
     * 发送测试邮件
     */
    public function mailTest()
    {
        $this->requirePermFor('admin_menu_4', 'edit', '发送测试邮件');
        if (!Request::isPost()) {
            Response::json(['code' => 1, 'msg' => '非法请求']);
            return;
        }

        $testEmail = Request::post('test_email', '');

        if (empty($testEmail) || !filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
            Response::json(['code' => 1, 'msg' => '请输入有效的邮箱地址']);
            return;
        }

        try {
            $siteName = option('website.title', 'ZAP CMS');
            $subject  = "[{$siteName}] SMTP 测试邮件";
            $body     = "<h3>邮件发送测试成功！</h3><p>这是一封来自 <strong>{$siteName}</strong> 的 SMTP 配置测试邮件。</p><p>如果您能收到此邮件，说明 SMTP 邮件配置正确。</p><hr><p style='color:#999;font-size:12px;'>此邮件由系统自动发送，请勿回复。</p>";

            Mailer::send($testEmail, $subject, $body);

            Response::json(['code' => 0, 'msg' => "测试邮件已发送至 {$testEmail}，请检查收件箱"]);
        } catch (\Exception $e) {
            Response::json(['code' => 1, 'msg' => '邮件发送失败: ' . $e->getMessage()]);
        }
    }

    /**
     * 发送测试短信
     */
    public function smsTest()
    {
        $this->requirePermFor('admin_menu_4', 'edit', '发送测试短信');
        if (!Request::isPost()) {
            Response::json(['code' => 1, 'msg' => '非法请求']);
            return;
        }

        $phone    = trim((string) Request::post('test_phone', ''));
        $template = trim((string) Request::post('test_template', ''));
        $params   = trim((string) Request::post('test_params', '{}'));

        if ($phone === '' || $template === '') {
            Response::json(['code' => 1, 'msg' => '请填写手机号与模板 ID']);
            return;
        }
        $paramArr = json_decode($params, true);
        if (!is_array($paramArr)) {
            Response::json(['code' => 1, 'msg' => '参数 JSON 格式不正确']);
            return;
        }

        try {
            $ok = \zapcms\services\Sms::send($phone, $template, $paramArr);
            Response::json($ok
                ? ['code' => 0, 'msg' => "测试短信已发送至 {$phone}，请查收"]
                : ['code' => 1, 'msg' => '短信发送失败，请检查服务商配置']);
        } catch (\Exception $e) {
            Response::json(['code' => 1, 'msg' => '短信发送失败: ' . $e->getMessage()]);
        }
    }

    public function sysInfo()
    {
        View::render("system.sysinfo",[
            'page_title' => '服务器信息',
            'page_subtitle' => '系统运行环境与配置详情',
            'sysinfo' => SysInfo::collect(),
            'breadcrumbs' => [
                ['title' => '控制台', 'url' => \zap\facades\Url::action('Index')],
                ['title' => '服务器信息'],
            ],
        ]);
    }

    public function database(){
        \view('system.database',[
            'page_title' => '数据库管理',
            'page_subtitle' => '查看数据库信息、备份与还原',
            'breadcrumbs' => [
                ['title' => '控制台', 'url' => \zap\facades\Url::action('Index')],
                ['title' => '数据库管理'],
            ],
            'can_edit' => $this->checkPermFor('admin_menu_14', 'edit'),
        ]);
    }

    /**
     * 备份数据库（结构 + 数据）
     */
    public function backup(){
        $this->requirePermFor('admin_menu_14', 'edit', '备份数据库');
        if (!Request::isPost()) {
            Response::json(['code'=>1,'msg'=>'非法请求']);
            return;
        }
        $result = Database::backup();
        if($result !== false){
            AdminLog::info(AdminLog::CATEGORY_SYSTEM, '数据库备份', '类型：结构 + 数据，文件：' . basename($result));
            Response::json(['code'=>0,'msg'=>'备份成功', 'file' => basename($result)]);
        }else{
            Response::json(['code'=>1,'msg'=>'备份失败']);
        }
    }

    /**
     * 仅备份数据（不含表结构）
     */
    public function backupData(){
        $this->requirePermFor('admin_menu_14', 'edit', '备份数据');
        if (!Request::isPost()) {
            Response::json(['code'=>1,'msg'=>'非法请求']);
            return;
        }
        $result = Database::backupData();
        if($result !== false){
            AdminLog::info(AdminLog::CATEGORY_SYSTEM, '数据库备份', '类型：仅数据，文件：' . basename($result));
            Response::json(['code'=>0,'msg'=>'数据备份成功', 'file' => basename($result)]);
        }else{
            Response::json(['code'=>1,'msg'=>'备份失败']);
        }
    }

    /**
     * 备份文件列表
     */
    public function backupList(){
        $rawFiles = Database::listBackups();
        // 映射字段以兼容视图（name/mtime 为视图使用的字段名）
        $files = [];
        foreach ($rawFiles as $f) {
            $files[] = [
                'name'       => $f['filename'],
                'size'       => $f['size'],
                'size_human' => $f['size_human'],
                'mtime'      => filemtime($f['file']),
                'time'       => $f['time'],
                'tables'     => $f['tables'],
                'total_rows' => $f['total_rows'],
                'compressed' => $f['compressed'],
            ];
        }

        View::render('system.backup-list', [
            'files' => $files,
            'page_title' => '备份列表',
            'page_subtitle' => '数据库备份文件管理',
            'breadcrumbs' => [
                ['title' => '控制台', 'url' => Url::action('Index')],
                ['title' => '数据库管理', 'url' => Url::action('System@database')],
                ['title' => '备份列表'],
            ],
            'can_edit' => $this->checkPermFor('admin_menu_14', 'edit'),
        ]);
    }

    /**
     * 下载备份文件
     */
    public function backupDownload($filename = null){
        $this->requirePermFor('admin_menu_14', 'edit', '下载数据库备份');
        if (empty($filename)) {
            $filename = (string) Request::get('filename', '');
        }
        if (empty($filename)) {
            Response::json(['code'=>1,'msg'=>'参数错误']);
            return;
        }
        $backupDir = var_path('backups/sql');
        $filePath = $backupDir . '/' . basename($filename);
        if (!is_file($filePath)) {
            http_response_code(404);
            echo '<h1>文件不存在</h1>';
            exit;
        }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }

    /**
     * 删除备份文件（同时清理元数据 JSON）
     */
    public function backupDelete(){
        $this->requirePermFor('admin_menu_14', 'edit', '删除备份文件');
        if (!Request::isPost()) {
            Response::json(['code'=>1,'msg'=>'非法请求']);
            return;
        }
        $filename = Request::post('filename');
        if (empty($filename)) {
            Response::json(['code'=>1,'msg'=>'参数错误']);
            return;
        }
        if (Database::deleteBackup(basename($filename))) {
            AdminLog::warning(AdminLog::CATEGORY_SYSTEM, '删除备份文件', '文件：' . basename($filename));
            Response::json(['code'=>0,'msg'=>'删除成功']);
        } else {
            Response::json(['code'=>1,'msg'=>'文件不存在或删除失败']);
        }
    }

    /**
     * 还原数据库（从备份文件）
     */
    public function backupRestore(){
        $this->requirePermFor('admin_menu_14', 'edit', '还原数据库');
        if (!Request::isPost()) {
            Response::json(['code'=>1,'msg'=>'非法请求']);
            return;
        }
        $filename = Request::post('filename');
        if (empty($filename)) {
            Response::json(['code'=>1,'msg'=>'参数错误']);
            return;
        }
        $filePath = var_path('backups/sql') . '/' . basename($filename);
        if (Database::restore($filePath)) {
            AdminLog::warning(AdminLog::CATEGORY_SECURITY, '还原数据库（整库）', '备份文件：' . basename($filename));
            Response::json(['code'=>0,'msg'=>'数据库还原成功']);
        } else {
            Response::json(['code'=>1,'msg'=>'数据库还原失败，请检查备份文件']);
        }
    }

    /**
     * 仅还原数据（跳过建表/删表语句）
     */
    public function backupRestoreData(){
        $this->requirePermFor('admin_menu_14', 'edit', '还原数据库数据');
        if (!Request::isPost()) {
            Response::json(['code'=>1,'msg'=>'非法请求']);
            return;
        }
        $filename = Request::post('filename');
        if (empty($filename)) {
            Response::json(['code'=>1,'msg'=>'参数错误']);
            return;
        }
        $filePath = var_path('backups/sql') . '/' . basename($filename);
        if (Database::restoreData($filePath)) {
            AdminLog::warning(AdminLog::CATEGORY_SECURITY, '还原数据库（仅数据）', '备份文件：' . basename($filename));
            Response::json(['code'=>0,'msg'=>'数据还原成功']);
        } else {
            Response::json(['code'=>1,'msg'=>'数据还原失败，请检查备份文件']);
        }
    }

    /**
     * Sitemap 管理页面
     */
    public function sitemap()
    {
        $siteUrl = get_site_base_url();
        $types = ['category', 'tag', 'page', 'article', 'product', 'faq'];

        $sitemaps = [];
        foreach ($types as $type) {
            $count = \zapcms\models\Node::createQuery()
                ->where('node_type', $type)
                ->where('status', 'publish')
                ->count();
            if ($count > 0) {
                $sitemaps[] = [
                    'type'   => $type,
                    'url'    => $siteUrl . '/sitemap-' . $type . '.xml',
                    'count'  => $count,
                ];
            }
        }

        $data = [
            'page_title'    => 'Sitemap',
            'page_subtitle' => 'XML 站点地图管理与查看',
            'breadcrumbs'   => [
                ['title' => '控制台', 'url' => \zap\facades\Url::action('Index')],
                ['title' => 'Sitemap'],
            ],
            'sitemap_index_url' => $siteUrl . '/sitemap.xml',
            'sitemaps' => $sitemaps,
        ];

        \view('system.sitemap', $data);
    }

    /**
     * Slug 生成设置页面
     */
    public function slugSettings()
    {
        if (Request::isPost()) {
            $this->requirePermFor('admin_menu_15', 'edit', '保存 Slug 设置');
            $options = Request::post('options', []);

            $allowedKeys = ['slug.separator', 'slug.style', 'slug.max_length', 'slug.baidu_appid'];

            foreach ($options as $key => $value) {
                if (!in_array($key, $allowedKeys, true)) {
                    continue;
                }
                // 基本校验
                if ($key === 'slug.separator') {
                    $value = in_array($value, ['-', '_'], true) ? $value : '-';
                }
                if ($key === 'slug.style') {
                    $value = in_array($value, ['default', 'pinyin', 'translate'], true) ? $value : 'default';
                }
                if ($key === 'slug.max_length') {
                    $value = max(0, (int) $value);
                }
                if ($key === 'slug.baidu_appid') {
                    $value = trim($value);
                }

                Option::upsert($key, (string) $value, 0, 1);
            }

            // 百度翻译密钥改走加密存储（secret.slug.baidu_key）
            $this->saveSecrets((array) Request::post('secrets', []), (array) Request::post('secrets_clear', []));

            AdminLog::info(AdminLog::CATEGORY_SYSTEM, '保存 Slug 设置', '生成规则：' . option('slug.style', 'default'));
            Response::json(['code' => 0, 'msg' => 'Slug 设置已保存']);
        }

        $data = [
            'page_title'     => 'Slug 生成设置',
            'page_subtitle'  => '配置 URL 别名生成规则，支持拼音和翻译',
            'breadcrumbs'    => [
                ['title' => '控制台', 'url' => Url::action('Index')],
                ['title' => 'Slug 设置'],
            ],
            'can_edit'       => $this->checkPermFor('admin_menu_15', 'edit'),
            'slug_separator'    => option('slug.separator', '-'),
            'slug_style'        => option('slug.style', 'default'),
            'slug_max_length'   => option('slug.max_length', '0'),
            'slug_baidu_appid'  => option('slug.baidu_appid', ''),
            'crypto_available'  => Crypto::available(),
            'slug_baidu_key_configured' => Secret::configured('slug.baidu_key'),
        ];

        View::render('system.slug-settings', $data);
    }

    /**
     * AJAX 接口：实时生成 Slug（用于前端表单）
     */
    public function ajaxSlug()
    {
        $title = trim(Request::get('title', Request::post('title', '')));
        if (empty($title)) {
            Response::json(['code' => 1, 'msg' => '请输入标题']);
            return;
        }

        // 支持预览时覆写配置参数
        $style     = Request::get('style', Request::post('style', null));
        $separator = Request::get('separator', Request::post('separator', null));

        // 参数校验
        if ($style !== null && !in_array($style, ['default', 'pinyin', 'translate'], true)) {
            $style = null;
        }
        if ($separator !== null && !in_array($separator, ['-', '_'], true)) {
            $separator = null;
        }

        $slug = SlugHelper::generate($title, null, $style, $separator);

        Response::json(['code' => 0, 'slug' => $slug]);
    }

    /**
     * 固定链接设置页面
     */
    public function permalink()
    {
        if (Request::isPost()) {
            $this->requirePermFor('admin_menu_12', 'edit', '保存固定链接设置');
            $structure     = Request::post('permalink_structure', '/%node_slug%/');
            $catalogPrefix = Request::post('catalog_prefix', '');

            // 基本清理（栏目前缀允许留空，表示栏目直接以 /{slug} 访问）
            if (str_contains($structure, '?')) {
                // 基础型（如 /?n=%node_id%）：保留查询串形式，仅去掉多余斜杠
                $structure = '/' . ltrim(rtrim(trim($structure), '/'), '/');
            } else {
                $structure = '/' . trim(trim($structure), '/') . '/';
            }
            $catalogPrefix = (string) preg_replace('/[^a-zA-Z0-9_-]/', '', $catalogPrefix);

            Option::update('permalink.structure', $structure, 0, 1);
            Option::update('permalink.catalog_prefix', $catalogPrefix, 0, 1);

            // 清除配置缓存
            \zap\facades\Cache::delete('permalink.structure');
            \zap\facades\Cache::delete('permalink.catalog_prefix');

            AdminLog::info(AdminLog::CATEGORY_SYSTEM, '保存固定链接设置', "结构 {$structure}，栏目前缀 " . ($catalogPrefix ?: '（空）'));
            Response::json(['code' => 0, 'msg' => '固定链接设置已保存']);
        }

        $data = [
            'page_title'    => '固定链接设置',
            'page_subtitle' => '自定义网站链接结构，优化 SEO',
            'breadcrumbs'   => [
                ['title' => '控制台', 'url' => \zap\facades\Url::action('Index')],
                ['title' => '固定链接设置'],
            ],
            'can_edit'      => $this->checkPermFor('admin_menu_12', 'edit'),
            'current_structure'     => option('permalink.structure', '/%node_slug%/'),
            'current_catalog_prefix' => option('permalink.catalog_prefix', ''),
        ];

        \view('system.permalink', $data);
    }

    /**
     * 多语言设置页面
     */
    public function languages()
    {
        if (Request::isPost()) {
            $this->requirePermFor('admin_menu_25', 'edit', '保存多语言设置');
            $locales = Request::post('locales', []);
            if (!is_array($locales) || $locales === []) {
                Response::json(['code' => 1, 'msg' => '请至少选择一个语言']);
                return;
            }

            $default = (string) Request::post('default_locale', '');
            $custom  = trim((string) Request::post('custom_locale', ''));

            $list = [];
            foreach ($locales as $code) {
                $code = Locale::normalize((string) $code);
                if ($code !== '') {
                    $list[] = $code;
                }
            }
            if ($custom !== '') {
                $list[] = Locale::normalize($custom);
            }

            if ($list === []) {
                Response::json(['code' => 1, 'msg' => '请至少选择一个语言']);
                return;
            }

            // 无译文处理策略（内容 / 栏目独立配置）：fallback = 回退默认语言 / hide = 不显示
            $nodeStrategy    = (string) Request::post('node_strategy', 'fallback');
            $catalogStrategy = (string) Request::post('catalog_strategy', 'fallback');

            Locale::save(
                $list,
                $default !== '' ? $default : null,
                $nodeStrategy === 'hide' ? 'hide' : 'fallback',
                $catalogStrategy === 'hide' ? 'hide' : 'fallback'
            );

            AdminLog::info(AdminLog::CATEGORY_SYSTEM, '保存多语言设置', '语言：' . implode(',', $list) . '，默认 ' . Locale::defaultLocale());
            Response::json([
                'code'    => 0,
                'msg'     => '多语言设置已保存',
                'default' => Locale::defaultLocale(),
            ]);
            return;
        }

        $data = [
            'page_title'    => '多语言设置',
            'page_subtitle' => '配置站点支持的语言',
            'breadcrumbs'   => [
                ['title' => '控制台', 'url' => \zap\facades\Url::action('Index')],
                ['title' => '多语言设置'],
            ],
            'can_edit'      => $this->checkPermFor('admin_menu_25', 'edit'),
            'locales'         => Locale::all(),
            'default_locale'  => Locale::defaultLocale(),
            'known_locales'   => Locale::knownCodes(),
            'enabled'          => Locale::enabled(),
            'node_strategy'    => Locale::nodeStrategy(),
            'catalog_strategy' => Locale::catalogStrategy(),
        ];

        \view('system.languages', $data);
    }

}