<?php
/**
 * 安全相关配置示例
 *
 * 使用方式：复制为 config/security.php 后按需修改。
 * 说明：security.php 属于本地配置，已加入 .gitignore，不会随代码分发。
 */

return [

    /*
     * CSRF 校验模式：
     *   enforce — 校验失败直接拒绝请求（403），生产环境请始终使用该值
     *   log     — 仅记录到 PHP error_log，用于上线前的灰度观察，
     *             可通过日志快速发现没有携带 Token 的表单/接口
     */
    'csrf_mode' => 'enforce',

    /*
     * CSRF 豁免路由：这些后台路由不做 CSRF 校验（不推荐配置）。
     * 格式：controller@method，均使用 URL 中的 kebab-case 写法。
     * 例如 'update@download' 对应 /z-admin/update/download
     */
    'csrf_exempt' => [
        // 'update@download',
    ],

    /*
     * 允许下载更新包/插件的主机白名单（小写主机名，不含端口）。
     * 默认只允许官方镜像 mirrors.zap.cn；使用自建镜像时把主机名加到这里，
     * 否则后台设置的更新源会被拒绝（更新包会被解压覆盖站点代码，必须限制来源）。
     */
    'allowed_update_hosts' => [
        // 'mirror.example.com',
    ],

    /*
     * 插件市场下载源主机白名单（小写主机名，不含端口）。
     * 自建 zapsite 包管理市场及其对象存储域名需在此放行。
     */
    'allowed_market_hosts' => [
        // 'market.example.com',
    ],

    /*
     * 更新包下载时 SSL 校验失败是否允许降级重试（默认 false）。
     * 降级会使更新包面临中间人替换风险，仅当 PHP 环境缺少 CA 根证书时临时开启。
     */
    'update_insecure_fallback' => false,

];
