<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>ZAP CMS - 登录</title>

    <script>
        (function () {
            var mode = 'light';
            try { mode = localStorage.getItem('zap-theme') || 'light'; } catch (e) {}
            if (mode !== 'light' && mode !== 'dark' && mode !== 'auto') { mode = 'light'; }
            var theme = mode === 'auto'
                ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
                : mode;
            document.documentElement.setAttribute('data-bs-theme', theme);
            document.documentElement.setAttribute('data-zap-theme', mode);
        })();
    </script>

    <link rel="stylesheet" href="<?php echo \zapcms\support\Vite::css('zap-admin'); ?>">
    <script src="<?php echo base_url();?>/assets/jquery/jquery-3.6.4.min.js"></script>
    <link href="<?php echo base_url();?>/assets/fontawesome/6.4.2/css/all.css" rel="stylesheet">
    <style>
        :root {
            --auth-bg: #f3f6fb;
            --auth-glow-1: rgba(13, 110, 253, .13);
            --auth-glow-2: rgba(99, 102, 241, .10);
            --auth-grid: rgba(15, 23, 42, .035);
        }
        [data-bs-theme="dark"] {
            --auth-bg: #0d1524;
            --auth-glow-1: rgba(37, 99, 235, .2);
            --auth-glow-2: rgba(99, 102, 241, .14);
            --auth-grid: rgba(255, 255, 255, .03);
        }
        html, body { height: 100%; }
        body.auth-page {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 1.25rem;
            background-color: var(--auth-bg);
            background-image:
                radial-gradient(ellipse 50% 40% at 12% 10%, var(--auth-glow-1), transparent 70%),
                radial-gradient(ellipse 45% 40% at 88% 90%, var(--auth-glow-2), transparent 70%),
                linear-gradient(var(--auth-grid) 1px, transparent 1px),
                linear-gradient(90deg, var(--auth-grid) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 40px 40px, 40px 40px;
            color: var(--bs-body-color);
            position: relative;
            overflow-x: hidden;
        }
        .auth-theme-toggle {
            position: fixed; top: 1.25rem; right: 1.25rem; z-index: 10;
            width: 40px; height: 40px; border-radius: 50%;
            border: 1px solid var(--bs-border-color);
            background: var(--bs-body-bg); color: var(--bs-secondary-color);
            display: inline-flex; align-items: center; justify-content: center;
            box-shadow: 0 4px 12px rgba(15, 23, 42, .06);
            cursor: pointer; transition: all .18s ease;
        }
        .auth-theme-toggle:hover { color: #0d6efd; border-color: rgba(13, 110, 253, .4); transform: translateY(-1px); }

        .auth-shell {
            width: 100%; max-width: 920px; min-height: 540px;
            display: grid; grid-template-columns: 390px minmax(0, 1fr);
            background: var(--bs-body-bg);
            border: 1px solid var(--bs-border-color);
            border-radius: 1.5rem;
            box-shadow: 0 24px 64px -16px rgba(15, 23, 42, .14), 0 4px 16px rgba(15, 23, 42, .04);
            overflow: hidden;
            position: relative;
        }
        [data-bs-theme="dark"] .auth-shell { box-shadow: 0 24px 64px -16px rgba(0, 0, 0, .55), 0 4px 16px rgba(0, 0, 0, .3); }

        .auth-brand {
            position: relative; overflow: hidden;
            padding: 2.75rem 2.5rem 2.25rem;
            display: flex; flex-direction: column; justify-content: space-between;
            background: linear-gradient(150deg, #0d6efd 0%, #1d4ed8 52%, #1e3a8a 100%);
            color: #fff;
        }
        .auth-brand::before, .auth-brand::after {
            content: ''; position: absolute; border-radius: 50%; pointer-events: none;
        }
        .auth-brand::before {
            width: 320px; height: 320px; right: -120px; top: -110px;
            background: radial-gradient(circle, rgba(255,255,255,.22), rgba(255,255,255,0) 70%);
        }
        .auth-brand::after {
            width: 380px; height: 380px; left: -150px; bottom: -170px;
            background: radial-gradient(circle, rgba(56, 189, 248, .28), rgba(56, 189, 248, 0) 70%);
        }
        .auth-brand-inner { position: relative; z-index: 1; }
        .auth-brand-logo { height: 44px; width: auto; display: block; margin-bottom: 2.25rem; }
        .auth-brand-badge {
            display: inline-flex; align-items: center; gap: .4rem;
            padding: .26rem .7rem; border-radius: 999px;
            background: rgba(255, 255, 255, .14); border: 1px solid rgba(255, 255, 255, .2);
            font-size: .74rem; font-weight: 500; letter-spacing: .03em; margin-bottom: 1.15rem;
        }
        .auth-brand h2 { font-size: 1.65rem; font-weight: 600; line-height: 1.35; margin: 0 0 .65rem; color: #fff; }
        .auth-brand-desc { font-size: .88rem; line-height: 1.7; color: rgba(255, 255, 255, .8); margin: 0; }
        .auth-features { list-style: none; padding: 0; margin: 2.25rem 0 0; display: flex; flex-direction: column; gap: 1.15rem; }
        .auth-features li { display: flex; align-items: center; gap: .85rem; }
        .auth-feat-icon {
            width: 38px; height: 38px; border-radius: .7rem; flex-shrink: 0;
            background: rgba(255, 255, 255, .14); border: 1px solid rgba(255, 255, 255, .18);
            display: inline-flex; align-items: center; justify-content: center; font-size: .92rem; color: #fff;
        }
        .auth-feat-text strong { display: block; font-size: .88rem; font-weight: 600; color: #fff; margin-bottom: .1rem; }
        .auth-feat-text span { font-size: .77rem; color: rgba(255, 255, 255, .75); }
        .auth-brand-foot { position: relative; z-index: 1; font-size: .76rem; color: rgba(255, 255, 255, .65); margin-top: 2rem; }

        .auth-form-pane {
            padding: 3rem 3.25rem 2.25rem;
            display: flex; flex-direction: column; justify-content: center;
            background: var(--bs-body-bg);
        }
        .auth-mobile-logo { display: none; margin-bottom: 1.5rem; }
        .auth-mobile-logo img { height: 40px; width: auto; }
        [data-bs-theme="dark"] .auth-mobile-logo { width: fit-content; background: rgba(255, 255, 255, .94); padding: .35rem .75rem; border-radius: .6rem; }
        .auth-welcome { font-size: 1.55rem; font-weight: 600; color: var(--bs-emphasis-color); margin: 0 0 .4rem; }
        .auth-subtitle { font-size: .88rem; color: var(--bs-secondary-color); margin: 0 0 1.6rem; }

        .auth-alert {
            display: none; align-items: flex-start; gap: .6rem;
            padding: .7rem .9rem; margin-bottom: 1.2rem;
            border-radius: .7rem; border: 1px solid transparent;
            font-size: .83rem; line-height: 1.55;
        }
        .auth-alert.is-visible { display: flex; animation: authFadeIn .2s ease; }
        .auth-alert i { margin-top: .16rem; flex-shrink: 0; }
        .auth-alert.is-danger { background: rgba(220, 53, 69, .08); border-color: rgba(220, 53, 69, .2); color: #c92c3a; }
        .auth-alert.is-warning { background: rgba(217, 119, 6, .1); border-color: rgba(217, 119, 6, .24); color: #b45309; }
        .auth-alert.is-success { background: rgba(25, 135, 84, .09); border-color: rgba(25, 135, 84, .22); color: #157347; }
        .auth-alert.is-info { background: rgba(13, 110, 253, .08); border-color: rgba(13, 110, 253, .2); color: #0b5ed7; }
        [data-bs-theme="dark"] .auth-alert.is-danger { color: #f28b93; }
        [data-bs-theme="dark"] .auth-alert.is-warning { color: #fbbf24; }
        [data-bs-theme="dark"] .auth-alert.is-success { color: #4ade80; }
        [data-bs-theme="dark"] .auth-alert.is-info { color: #60a5fa; }
        @keyframes authFadeIn { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }

        .auth-label { display: block; font-size: .85rem; font-weight: 600; color: var(--bs-body-color); margin-bottom: .45rem; }
        .auth-field {
            display: flex; align-items: center; height: 48px;
            border: 1px solid var(--bs-border-color); border-radius: .75rem;
            background: var(--bs-body-bg); transition: border-color .18s ease, box-shadow .18s ease;
            margin-bottom: 1.15rem;
        }
        .auth-field:focus-within { border-color: #0d6efd; box-shadow: 0 0 0 .22rem rgba(13, 110, 253, .13); }
        .auth-field-icon { width: 42px; flex-shrink: 0; text-align: center; color: var(--bs-secondary-color); font-size: .95rem; transition: color .18s ease; }
        .auth-field:focus-within .auth-field-icon { color: #0d6efd; }
        .auth-field .form-control {
            flex: 1 1 auto; min-width: 0; height: 100%; border: 0 !important; box-shadow: none !important;
            background: transparent !important; color: var(--bs-body-color) !important;
            font-size: .93rem; padding: 0 .5rem 0 0;
        }
        .auth-field .form-control:focus { background: transparent !important; }
        .auth-toggle-pw {
            width: 44px; height: 100%; flex-shrink: 0; border: 0; background: transparent;
            color: var(--bs-secondary-color); font-size: .95rem; cursor: pointer; border-radius: 0 .75rem .75rem 0;
        }
        .auth-toggle-pw:hover { color: #0d6efd; }

        .btn-auth-login {
            width: 100%; height: 48px; border-radius: .75rem; border: 0;
            background: linear-gradient(135deg, #0d6efd 0%, #2563eb 100%);
            color: #fff; font-size: .96rem; font-weight: 600; letter-spacing: .04em;
            display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
            box-shadow: 0 10px 22px -8px rgba(13, 110, 253, .55);
            transition: transform .15s ease, box-shadow .15s ease, filter .15s ease;
        }
        .btn-auth-login:hover:not(:disabled) { filter: brightness(1.05); transform: translateY(-1px); box-shadow: 0 14px 26px -8px rgba(13, 110, 253, .6); }
        .btn-auth-login:active:not(:disabled) { transform: translateY(0); }
        .btn-auth-login:disabled { opacity: .78; cursor: not-allowed; }

        .auth-home-link {
            display: inline-flex; align-items: center; gap: .4rem; margin-top: 1.5rem;
            font-size: .85rem; color: var(--bs-secondary-color); text-decoration: none; transition: color .15s ease;
        }
        .auth-home-link:hover { color: #0d6efd; }
        .auth-copyright { margin-top: .9rem; font-size: .76rem; color: var(--bs-secondary-color); text-align: center; }

        @media (max-width: 991.98px) {
            body.auth-page { padding: 1.5rem 1rem; }
            .auth-shell { grid-template-columns: minmax(0, 1fr); max-width: 460px; min-height: auto; }
            .auth-brand { display: none; }
            .auth-mobile-logo { display: block; }
            .auth-form-pane { padding: 2rem 1.75rem 1.75rem; }
        }
    </style>
</head>
<body class="auth-page">

    <button type="button" class="auth-theme-toggle" id="themeToggle" title="切换深浅色主题" aria-label="切换深浅色主题">
        <i class="fa-solid fa-moon" id="themeToggleIcon"></i>
    </button>

    <?php
    $flashAll = session()->flash();
    $flashVariant = [
        'error'   => 'danger',
        'danger'  => 'danger',
        'warning' => 'warning',
        'success' => 'success',
        'info'    => 'info',
    ];
    $loginFlashMessages = [];
    if (!empty($flashAll)) {
        foreach ($flashAll as $flashKey => $flashMsg) {
            if ($flashKey === '__old__') { continue; }
            $variant = $flashKey === '_validation_errors'
                ? 'danger'
                : ($flashVariant[$flashKey] ?? 'info');
            if (is_array($flashMsg)) {
                $parts = [];
                array_walk_recursive($flashMsg, function ($v) use (&$parts) {
                    $parts[] = (string) $v;
                });
                $text = implode('；', $parts);
            } else {
                $text = (string) $flashMsg;
            }
            if (trim($text) === '') { continue; }
            $loginFlashMessages[] = ['variant' => $variant, 'text' => $text];
        }
    }
    $cmsVersion = defined('ZAP_CMS_VERSION') ? ZAP_CMS_VERSION : '';
    ?>

    <main class="auth-shell">
        <aside class="auth-brand">
            <div class="auth-brand-inner">
                <img src="<?php echo base_url();?>/assets/admin/img/zap_logo_white.svg" alt="ZAP CMS" class="auth-brand-logo">
                <span class="auth-brand-badge"><i class="fa-solid fa-bolt"></i> ZAP CMS 后台管理</span>
                <h2>简单高效的<br>建站系统</h2>
                <p class="auth-brand-desc">专注内容、设计与扩展的一站式内容管理平台，让站点搭建与日常运营更轻松。</p>
                <ul class="auth-features">
                    <li>
                        <span class="auth-feat-icon"><i class="fa-solid fa-layer-group"></i></span>
                        <div class="auth-feat-text">
                            <strong>灵活内容模型</strong>
                            <span>栏目、页面、媒体库与多维字段管理</span>
                        </div>
                    </li>
                    <li>
                        <span class="auth-feat-icon"><i class="fa-solid fa-puzzle-piece"></i></span>
                        <div class="auth-feat-text">
                            <strong>主题与插件生态</strong>
                            <span>丰富主题外观与模块化插件扩展能力</span>
                        </div>
                    </li>
                    <li>
                        <span class="auth-feat-icon"><i class="fa-solid fa-shield-halved"></i></span>
                        <div class="auth-feat-text">
                            <strong>安全权限体系</strong>
                            <span>细粒度角色权限控制与登录暴力破解防护</span>
                        </div>
                    </li>
                </ul>
            </div>
            <?php if ($cmsVersion !== ''): ?>
            <div class="auth-brand-foot">Version <?php echo htmlspecialchars($cmsVersion, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
        </aside>

        <section class="auth-form-pane">
            <div class="auth-mobile-logo">
                <img src="<?php echo base_url();?>/assets/admin/img/zap_logo_green.svg" alt="ZAP CMS">
            </div>
            <h1 class="auth-welcome">欢迎回来</h1>
            <p class="auth-subtitle">请使用管理员账号登录 ZapCMS 控制台</p>

            <div id="loginAlert" class="auth-alert" role="alert" aria-live="polite"></div>

            <form id="loginForm" action="" method="post" autocomplete="off" novalidate>
                <input type="hidden" name="token" value="<?php echo csrf_token();?>">

                <label class="auth-label" for="user_login">用户名</label>
                <div class="auth-field">
                    <span class="auth-field-icon"><i class="fa-regular fa-user"></i></span>
                    <input type="text"
                           name="user_login"
                           id="user_login"
                           class="form-control"
                           placeholder="请输入管理员用户名"
                           required
                           autofocus
                           autocomplete="username"
                           aria-label="用户名">
                </div>

                <label class="auth-label" for="user_pass">密码</label>
                <div class="auth-field">
                    <span class="auth-field-icon"><i class="fa-solid fa-lock"></i></span>
                    <input type="password"
                           name="user_pass"
                           id="user_pass"
                           class="form-control"
                           placeholder="请输入登录密码"
                           required
                           autocomplete="current-password"
                           aria-label="密码">
                    <button class="auth-toggle-pw" type="button" id="togglePassword" title="显示密码" aria-label="显示密码">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>

                <button type="submit" class="btn-auth-login mt-2" id="btn-login">
                    <i class="fa-solid fa-right-to-bracket"></i><span>登 录</span>
                </button>
            </form>

            <div class="text-center">
                <a href="<?php echo base_url('/');?>" class="auth-home-link">
                    <i class="fa-solid fa-arrow-left"></i><span>返回网站首页</span>
                </a>
            </div>
            <div class="auth-copyright">&copy; <?php echo date('Y'); ?> ZapCMS</div>
        </section>
    </main>

    <script src="<?php echo \zapcms\support\Vite::js('bootstrap.bundle'); ?>"></script>
    <script src="<?php echo base_url();?>/assets/admin/js/admin.js?v=<?php echo (int) @filemtime(APP_ROOT . '/assets/admin/js/admin.js'); ?>"></script>

    <script>
        (function ($) {
            'use strict';
            var loginUrl = <?php echo json_encode(url_action('Auth@signIn')); ?>;
            var indexUrl = <?php echo json_encode(url_action('Index')); ?>;
            var loginFlashMessages = <?php
                $loginFlashJson = json_encode($loginFlashMessages, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
                echo $loginFlashJson !== false ? $loginFlashJson : '[]';
            ?>;
            var submitting = false;
            var loginBtnHtml = '<i class="fa-solid fa-right-to-bracket"></i><span>登 录</span>';

            function showFeedback(msg, variant) {
                var iconMap = {
                    danger: 'fa-solid fa-circle-exclamation',
                    warning: 'fa-solid fa-triangle-exclamation',
                    success: 'fa-solid fa-circle-check',
                    info: 'fa-solid fa-circle-info'
                };
                var v = iconMap[variant] ? variant : 'info';
                var $box = $('#loginAlert');
                $box.removeClass('is-danger is-warning is-success is-info is-visible')
                    .addClass('is-' + v)
                    .empty()
                    .append($('<i>').addClass(iconMap[v]))
                    .append($('<span>').text(msg == null ? '' : String(msg)))
                    .addClass('is-visible');
            }

            function hideFeedback() {
                $('#loginAlert').removeClass('is-visible').empty();
            }

            function syncThemeIcon() {
                var cur = document.documentElement.getAttribute('data-bs-theme') || 'light';
                $('#themeToggleIcon').toggleClass('fa-moon', cur !== 'dark').toggleClass('fa-sun', cur === 'dark');
            }

            $(function () {
                syncThemeIcon();

                if (loginFlashMessages.length) {
                    var allText = loginFlashMessages.map(function (m) { return m.text; }).join('；');
                    showFeedback(allText, loginFlashMessages[0].variant);
                }

                $('#themeToggle').on('click', function () {
                    var cur = document.documentElement.getAttribute('data-bs-theme') || 'light';
                    var next = cur === 'dark' ? 'light' : 'dark';
                    document.documentElement.setAttribute('data-bs-theme', next);
                    try { localStorage.setItem('zap-theme', next); } catch (e) {}
                    syncThemeIcon();
                });

                $('#togglePassword').on('click', function () {
                    var $input = $('#user_pass');
                    var isPassword = $input.attr('type') === 'password';
                    $input.attr('type', isPassword ? 'text' : 'password');
                    $(this).find('i')
                        .toggleClass('fa-eye', !isPassword)
                        .toggleClass('fa-eye-slash', isPassword);
                    $(this).attr('title', isPassword ? '隐藏密码' : '显示密码')
                        .attr('aria-label', isPassword ? '隐藏密码' : '显示密码');
                    $input.trigger('focus');
                });

                $('#user_login, #user_pass').on('input', function () {
                    if ($('#loginAlert').hasClass('is-visible') && !submitting) {
                        hideFeedback();
                    }
                });

                $('#loginForm').on('submit', function (e) {
                    e.preventDefault();
                    if (submitting) { return; }
                    var username = $.trim($('#user_login').val());
                    var password = String($('#user_pass').val() || '');
                    var token    = $('input[name="token"]').val();

                    if (username === '') {
                        showFeedback('请输入管理员用户名', 'danger');
                        $('#user_login').trigger('focus');
                        return;
                    }
                    if (password === '') {
                        showFeedback('请输入登录密码', 'danger');
                        $('#user_pass').trigger('focus');
                        return;
                    }
                    loginSystem(username, password, token);
                });
            });

            function loginSystem(username, password, token) {
                if (submitting) { return; }
                submitting = true;

                var $btn = $('#btn-login');
                $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span><span>正在验证登录…</span>');
                hideFeedback();

                $.ajax({
                    url: loginUrl,
                    data: {user_login: username, user_pass: password, token: token},
                    dataType: 'json',
                    method: 'POST',
                    timeout: 15000
                }).done(function (ret) {
                    if (ret && Number(ret.code) === 0) {
                        showFeedback(ret.msg || '登录成功，正在进入控制台…', 'success');
                        setTimeout(function () {
                            window.location.href = ret.redirect_to || (ret.data && ret.data.redirect) || indexUrl;
                        }, 450);
                    } else {
                        showFeedback((ret && ret.msg) || '登录失败，请稍后重试', 'danger');
                        if (ret && ret.token) {
                            $('input[name="token"]').val(ret.token);
                        }
                        submitting = false;
                        $btn.prop('disabled', false).html(loginBtnHtml);
                        $('#user_pass').trigger('select');
                    }
                }).fail(function (xhr) {
                    var msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg)
                        ? xhr.responseJSON.msg
                        : (xhr.status === 419 || xhr.status === 403 ? '页面安全令牌已过期，请刷新页面后重试' : '登录请求失败，请检查网络后重试');
                    showFeedback(msg, 'danger');
                    submitting = false;
                    $btn.prop('disabled', false).html(loginBtnHtml);
                    if (xhr.status === 419) {
                        setTimeout(function () { window.location.reload(); }, 1200);
                    }
                });
            }
        })(jQuery);
    </script>
</body>
</html>
