<?php
use zap\facades\Url;
use zapcms\services\AdminMenu;

$iconValue = (string) ($menu['icon'] ?? '') ?: 'fa fa-circle-notch';
$linkType = (string) ($menu['link_type'] ?? 'action');
$linkTarget = (string) ($menu['link_target'] ?? '_self');
$showPosRaw = (string) ($menu['show_position'] ?? '1,2');
$showPosArr = array_filter(explode(',', $showPosRaw), static fn($v) => $v !== '');
$selfId = (int) ($menu['id'] ?? 0);
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

// 英文菜单语言包（与 Language::load 的搜索路径合并顺序一致：后注册路径覆盖前者）
$enMenuMessages = [];
foreach (\zap\i18n\Language::getPaths() as $langDir) {
    $packFile = rtrim((string) $langDir, '/\\') . '/en/menu.php';
    if (is_file($packFile)) {
        $pack = include $packFile;
        if (is_array($pack)) {
            $enMenuMessages = array_merge($enMenuMessages, $pack);
        }
    }
}

// 浏览器当前后台页面的匹配对象（controller 或 controller/method，小写、index 省略）。
// 表单通过 AJAX 子请求 /admin-menu/form 渲染，需从 Referer 路径还原用户所在页面而非接口路径。
$currentAction = 'admin-menu';
try {
    $refPath = (string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH);
    $refPath = trim((string) preg_replace('/\.html$/i', '', $refPath), '/');
    $prefixPath = trim((string) parse_url(Url::action('Index'), PHP_URL_PATH), '/');
    if ($refPath !== '' && $prefixPath !== '' && ($refPath === $prefixPath || str_starts_with($refPath, $prefixPath . '/'))) {
        $rest = trim(substr($refPath, strlen($prefixPath)), '/');
        $rest = (string) preg_replace('#/index$#', '', $rest);
        if ($rest !== '') {
            $currentAction = strtolower($rest);
        }
    }
} catch (\Throwable $e) {
    $currentAction = 'admin-menu';
}
?>
<style>
#adminMenu .am-label { font-weight: 500; font-size: .82rem; color: var(--bs-body-color); margin-bottom: .4rem; }
#adminMenu .am-label::before {
    content: '';
    display: inline-block;
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: #0d6efd;
    vertical-align: middle;
    margin-right: .45rem;
    margin-top: -.1rem;
}
#adminMenu .am-label-row { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .4rem; }
#adminMenu .am-label-row .form-label { margin-bottom: 0; }
#adminMenu .am-mini-btn { border: 0; background: transparent; color: #0d6efd; font-size: .74rem; padding: .05rem .3rem; border-radius: .35rem; cursor: pointer; line-height: 1.4; }
#adminMenu .am-mini-btn:hover { background: rgba(13,110,253,.08); }
#adminMenu .am-form-input,
#adminMenu .form-control, #adminMenu .form-select {
    border-color: var(--bs-border-color);
    background-color: var(--bs-body-bg);
    color: var(--bs-body-color);
    border-radius: .5rem !important;
    font-size: .85rem;
}
#adminMenu .form-control:focus, #adminMenu .form-select:focus {
    border-color: rgba(13,110,253,.6);
    box-shadow: 0 0 0 .18rem rgba(13,110,253,.1);
}
#adminMenu .am-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: .82rem; }
#adminMenu .am-icon-group .form-control { border-top-right-radius: 0 !important; border-bottom-right-radius: 0 !important; }
#adminMenu .icon-preview-btn {
    border-top-right-radius: .5rem !important;
    border-bottom-right-radius: .5rem !important;
    border-color: var(--bs-border-color);
    background: var(--bs-tertiary-bg);
    color: #0d6efd;
    min-width: 92px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: .35rem;
    font-size: .8rem;
}
#adminMenu .icon-preview-btn:hover { background: rgba(13,110,253,.09); border-color: rgba(13,110,253,.4); color: #0d6efd; }
#adminMenu .form-text { color: var(--bs-secondary-color); font-size: .74rem; line-height: 1.5; }
#adminMenu .form-text.am-hint-warn { color: #b45309; }
#adminMenu .am-sec {
    display: flex; align-items: center; gap: .45rem;
    margin-top: .15rem; padding-top: .8rem;
    border-top: 1px solid var(--bs-border-color);
    font-size: .8rem; font-weight: 600; color: var(--bs-emphasis-color);
}
#adminMenu .am-sec > i { color: #0d6efd; font-size: .75rem; }
#adminMenu .am-sec-hint { margin-left: auto; font-size: .71rem; font-weight: 400; color: var(--bs-secondary-color); }

/* 侧边栏实时预览条 */
#adminMenu .am-pv-wrap { background: #1e2530; border-radius: .7rem; padding: .55rem .8rem; display: flex; align-items: center; gap: .7rem; color: #fff; }
#adminMenu .am-pv-label { font-size: .71rem; color: rgba(255,255,255,.46); flex: 0 0 auto; padding-right: .7rem; border-right: 1px solid rgba(255,255,255,.1); }
#adminMenu .am-pv-stage { flex: 1 1 auto; min-width: 0; }
#adminMenu .am-pv-item {
    display: inline-flex; align-items: center; gap: .5rem; max-width: 100%;
    padding: .36rem .7rem; border-radius: .55rem; font-size: .84rem; line-height: 1.2;
    background: rgba(255,255,255,.06); color: rgba(255,255,255,.9);
    transition: background .15s ease, color .15s ease;
}
#adminMenu .am-pv-item.is-active { background: linear-gradient(90deg,#2563eb 0%,#3b82f6 100%); color: #fff; box-shadow: 0 3px 10px rgba(37,99,235,.3); }
#adminMenu .am-pv-icon { width: 16px; flex: 0 0 16px; text-align: center; font-size: .88rem; color: rgba(255,255,255,.72); }
#adminMenu .am-pv-item.is-active .am-pv-icon { color: #fff; }
#adminMenu .am-pv-title { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 230px; }
#adminMenu .am-pv-tag { font-size: .64rem; padding: .06rem .34rem; border-radius: .3rem; background: rgba(255,255,255,.14); color: rgba(255,255,255,.88); }
#adminMenu .am-pv-arrow { font-size: .66rem; opacity: .65; margin-left: .1rem; }
#adminMenu .am-pv-mode { display: inline-flex; align-items: center; gap: .3rem; font-size: .72rem; color: rgba(255,255,255,.7); cursor: pointer; user-select: none; margin: 0; flex: 0 0 auto; }
#adminMenu .am-pv-mode input { margin: 0; width: 13px; height: 13px; cursor: pointer; }

/* 选中规则测试器 */
#adminMenu .am-rule-tester {
    margin-top: .45rem; display: flex; align-items: center; gap: .5rem;
    background: var(--bs-tertiary-bg); border: 1px solid var(--bs-border-color);
    border-radius: .55rem; padding: .3rem .45rem .3rem .65rem;
}
#adminMenu .am-rt-label { font-size: .73rem; color: var(--bs-secondary-color); white-space: nowrap; flex: 0 0 auto; }
#adminMenu #ruleTestInput {
    flex: 1 1 auto; min-width: 60px; border: 0; background: transparent;
    color: var(--bs-body-color); font-size: .8rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    outline: none; padding: .22rem .15rem;
}
#adminMenu .am-rt-now {
    border: 1px solid var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-secondary-color);
    font-size: .7rem; border-radius: .4rem; padding: .12rem .45rem; cursor: pointer; white-space: nowrap; flex: 0 0 auto;
}
#adminMenu .am-rt-now:hover { color: #0d6efd; border-color: rgba(13,110,253,.4); }
#adminMenu .am-rt-badge { font-size: .71rem; font-weight: 600; border-radius: 999px; padding: .17rem .6rem; white-space: nowrap; flex: 0 0 auto; }
#adminMenu .am-rt-badge.is-ok { background: rgba(16,185,129,.14); color: #059669; }
#adminMenu .am-rt-badge.is-no { background: rgba(100,116,139,.14); color: #64748b; }
#adminMenu .am-rt-badge.is-err { background: rgba(220,53,69,.13); color: #dc3545; }
#adminMenu .am-rt-badge.is-empty { background: rgba(100,116,139,.1); color: var(--bs-secondary-color); font-weight: 400; }
#adminMenu .am-rule-warn { display: none; margin-top: .3rem; font-size: .73rem; color: #b45309; line-height: 1.45; }

#adminMenu .am-i18n-status { font-size: .75rem; margin-top: .32rem; line-height: 1.4; }
#adminMenu .am-i18n-status.is-ok { color: #059669; }
#adminMenu .am-i18n-status.is-warn { color: #d97706; }
#adminMenu .am-i18n-status.is-muted { color: var(--bs-secondary-color); }
#adminMenu .am-pos-group { display: flex; flex-wrap: wrap; gap: .5rem; padding-top: .2rem; }
#adminMenu .am-pos-chip {
    display: inline-flex; align-items: center; gap: .4rem;
    padding: .38rem .75rem; border: 1px solid var(--bs-border-color); border-radius: 999px;
    font-size: .8rem; cursor: pointer; color: var(--bs-body-color); background: var(--bs-body-bg); user-select: none;
}
#adminMenu .am-pos-chip:has(input:checked) { border-color: rgba(13,110,253,.45); background: rgba(13,110,253,.08); color: #0d6efd; }
#adminMenu .am-pos-chip input { margin: 0; }

@media (max-width: 767.98px) {
    #adminMenu .am-pv-label { display: none; }
    #adminMenu .am-pv-title { max-width: 130px; }
    #adminMenu .am-rt-label { display: none; }
}
</style>
<form class="row g-3 am-menu-form" autocomplete="off">
    <input name="menu_id" value="<?php echo e($menu['id'] ?? ''); ?>" type="hidden"/>
    <input name="zap_data[show_position_submitted]" value="1" type="hidden"/>

    <!-- 侧边栏实时预览 -->
    <div class="col-12">
        <div class="am-pv-wrap">
            <span class="am-pv-label">侧边栏预览</span>
            <div class="am-pv-stage">
                <div class="am-pv-item is-active" id="amPvItem">
                    <i class="<?php echo e($iconValue); ?> am-pv-icon" id="amPvIcon"></i>
                    <span class="am-pv-title" id="amPvTitle"><?php echo e($menu['title'] ?? ''); ?></span>
                    <span class="am-pv-tag" id="amPvTag" style="display:none;">分组</span>
                    <i class="fa-solid fa-angle-left am-pv-arrow" id="amPvArrow" style="display:none;"></i>
                </div>
            </div>
            <label class="am-pv-mode" title="切换预览高亮与普通状态"><input type="checkbox" id="amPvActive" checked/>高亮态</label>
        </div>
    </div>

    <!-- 基础信息 -->
    <div class="col-12 am-sec"><i class="fa-regular fa-circle-dot"></i>基础信息<span class="am-sec-hint">名称与图标同步影响上方实时预览</span></div>
    <div class="col-md-6">
        <label for="data_title" class="form-label am-label">菜单名称 <span class="text-danger">*</span></label>
        <input type="text" class="form-control" name="zap_data[title]" id="data_title"
               maxlength="60" value="<?php echo e($menu['title'] ?? ''); ?>" placeholder="左侧导航显示的菜单名称" autofocus/>
    </div>
    <div class="col-md-6">
        <label for="data_icon" class="form-label am-label">菜单图标</label>
        <div class="input-group am-icon-group">
            <input type="text" class="form-control" placeholder="图标类名，如 fa-solid fa-house"
                   name="zap_data[icon]" id="data_icon" maxlength="80"
                   value="<?php echo e($iconValue); ?>"/>
            <button type="button" class="btn icon-preview-btn" id="preview-icon-btn" title="从图标库中选择">
                <i class="<?php echo e($iconValue); ?>" id="preview-icon-i"></i><span>选择</span>
            </button>
        </div>
        <div class="form-text">可直接输入类名，或点右侧按钮从图标库挑选</div>
    </div>
    <div class="col-md-6">
        <label for="data_pid" class="form-label am-label">上级菜单</label>
        <select name="zap_data[pid]" id="data_pid" class="form-select">
            <option value="0">— 顶级菜单 —</option>
            <?php
            $selectedPid = isset($parent['id']) ? intval($parent['id']) : intval($menu['pid'] ?? 0);
            $menuPath = (string) ($menu['path'] ?? '');
            AdminMenu::instance()->forEachAll(function ($row) use ($menuPath, $selectedPid, $selfId) {
                $lv = max(0, intval($row['level']) - 1);
                $prefix = $lv > 0 ? str_repeat('　', $lv) . '└ ' : '';
                $rowId = (int) $row['id'];
                $isSelf = $selfId > 0 && $rowId === $selfId;
                $isDesc = !$isSelf && $menuPath !== '' && \zap\util\Str::startsWith((string) $row['path'], $menuPath);
                $disabled = $isSelf || $isDesc;
                $suffix = $isSelf ? '（当前菜单，不可选）' : ($isDesc ? '（子菜单，不可选）' : '');
                ?>
                <option value="<?php echo $rowId; ?>"
                    <?php echo $selectedPid === $rowId ? 'selected' : ''; ?>
                    <?php echo $disabled ? 'disabled' : ''; ?>>
                    <?php echo e($prefix . $row['title'] . $suffix); ?>
                </option>
                <?php
            });
            ?>
        </select>
        <div class="form-text" id="pid_change_tip" style="display:none;color:#b45309;">调整后，该菜单及其所有子菜单的层级归属会一并更新</div>
    </div>
    <div class="col-md-6">
        <label for="data_sort_order" class="form-label am-label">排序值</label>
        <input type="number" class="form-control" name="zap_data[sort_order]" id="data_sort_order"
               value="<?php echo e($menu['sort_order'] ?? 0); ?>"/>
        <div class="form-text">同一上级下数值越小越靠前</div>
    </div>

    <!-- 链接与选中规则 -->
    <div class="col-12 am-sec"><i class="fa-solid fa-link"></i>链接与选中规则<span class="am-sec-hint">决定跳转地址、菜单高亮与路由权限</span></div>
    <div class="col-md-6">
        <label for="data_link_type" class="form-label am-label">链接类型</label>
        <select name="zap_data[link_type]" class="form-select" id="data_link_type">
            <option value="action" <?php echo $linkType === 'action' ? 'selected' : ''; ?>>Action（控制器@方法）</option>
            <option value="route" <?php echo $linkType === 'route' ? 'selected' : ''; ?>>Route（路由别名）</option>
            <option value="link" <?php echo $linkType === 'link' ? 'selected' : ''; ?>>Link（自定义链接）</option>
        </select>
    </div>
    <div class="col-md-6">
        <label for="data_link_target" class="form-label am-label">打开方式</label>
        <select name="zap_data[link_target]" class="form-select" id="data_link_target">
            <option value="_self" <?php echo $linkTarget === '_self' ? 'selected' : ''; ?>>当前窗口（_self）</option>
            <option value="_blank" <?php echo $linkTarget === '_blank' ? 'selected' : ''; ?>>新标签页（_blank）</option>
            <option value="_top" <?php echo $linkTarget === '_top' ? 'selected' : ''; ?>>顶层窗口（_top）</option>
        </select>
    </div>
    <div class="col-12">
        <div class="am-label-row">
            <label for="data_link_to" class="form-label am-label">链接地址</label>
            <button type="button" class="am-mini-btn" id="clearLinkBtn" title="清空链接地址，将菜单作为纯分组目录">
                <i class="fa-regular fa-folder me-1"></i>设为纯分组（清空链接）
            </button>
        </div>
        <input type="text" class="form-control am-mono" name="zap_data[link_to]" id="data_link_to"
               maxlength="255" value="<?php echo e($menu['link_to'] ?? ''); ?>" placeholder="例：System@settings"/>
        <div class="form-text" id="link_to_help"></div>
    </div>
    <div class="col-12">
        <div class="am-label-row">
            <label for="data_active_rule" class="form-label am-label">选中规则</label>
            <button type="button" class="am-mini-btn" id="genRuleBtn" title="根据当前链接类型与链接地址自动推导规则">
                <i class="fa-solid fa-wand-magic-sparkles me-1"></i>根据链接生成
            </button>
        </div>
        <input type="text" class="form-control am-mono" name="zap_data[active_rule]" id="data_active_rule"
               maxlength="255" value="<?php echo e($menu['active_rule'] ?? ''); ?>" placeholder="例：(catalog[/.]?.*)"/>
        <div class="am-rule-tester">
            <span class="am-rt-label">规则测试</span>
            <input type="text" id="ruleTestInput" placeholder="输入测试对象，如 catalog/edit" autocomplete="off"/>
            <button type="button" class="am-rt-now" id="ruleTestCurrentBtn" title="填入当前后台页面进行测试">当前页</button>
            <span class="am-rt-badge is-empty" id="ruleTestBadge">—</span>
        </div>
        <div class="am-rule-warn" id="ruleUrlWarn">检测到规则以 / 或 http 开头：侧边栏会按 URL 路径处理，但 RBAC 权限匹配仍按正则处理，建议改为不带前导斜杠的规则。</div>
        <div class="form-text mt-1">匹配小写「控制器」或「控制器/方法」（如 <code>catalog</code>、<code>system/settings</code>，index 省略），首尾自动包 <code>^…$</code> 且忽略大小写，无需手写分隔符。留空时不参与 RBAC 权限映射，侧边栏改按链接地址兜底高亮。</div>
    </div>

    <!-- 多语言与显示位置 -->
    <div class="col-12 am-sec"><i class="fa-solid fa-language"></i>多语言与显示位置</div>
    <div class="col-md-6">
        <label for="data_i18n_key" class="form-label am-label">翻译 Key（可选）</label>
        <input type="text" class="form-control am-mono" name="zap_data[i18n_key]" id="data_i18n_key"
               maxlength="64" value="<?php echo e($menu['i18n_key'] ?? ''); ?>" placeholder="如 media"/>
        <div class="am-i18n-status is-muted" id="i18nStatus">留空时所有语言均显示上方菜单名称</div>
        <div class="form-text">对应 <code>app/zapcms/languages/en/menu.php</code> 键名（命名空间 <code>menu.</code>），仅字母、数字与下划线</div>
    </div>
    <div class="col-md-6">
        <label class="form-label am-label">显示位置</label>
        <div class="am-pos-group">
            <label class="am-pos-chip">
                <input type="checkbox" class="form-check-input" name="zap_data[show_position][]" value="1"
                       <?php echo in_array('1', $showPosArr, true) ? 'checked' : ''; ?>/>顶部导航
            </label>
            <label class="am-pos-chip">
                <input type="checkbox" class="form-check-input" name="zap_data[show_position][]" value="2"
                       <?php echo in_array('2', $showPosArr, true) ? 'checked' : ''; ?>/>左侧导航
            </label>
        </div>
        <div class="form-text" id="pos_help">勾选菜单出现的导航区域；未勾选则不在对应位置显示</div>
    </div>
</form>
<script>
(function ($) {
    'use strict';

    var $modal = $('#adminMenu');
    var enMessages = <?php echo json_encode($enMenuMessages, JSON_UNESCAPED_UNICODE | $jsonFlags); ?>;
    var currentAction = <?php echo json_encode($currentAction, $jsonFlags); ?>;
    var initialPid = String($modal.find('#data_pid').val() || '0');
    var ruleTestManual = false;
    var autoTarget = null; // null 跟随类型联动；'__manual__' 表示用户已手动指定打开方式
    var initialSnapshot = '';

    var helps = {
        action: '控制器动作，例：System@settings（控制器@方法）或 Catalog（控制器默认 index）',
        route: '路由别名，例：admin/dashboard',
        link: '完整 URL 或站点相对路径，例：https://example.com 或 /about'
    };

    function iconClassOf(raw) {
        var v = $.trim(String(raw || ''));
        if (!v) { return 'fa fa-circle-notch'; }
        if (/\b(fa|fas|far|fab|fa-solid|fa-regular|fa-brands)\b/.test(v) && /fa-[\w-]+/.test(v)) {
            return v;
        }
        if (v.indexOf('fa-') === 0) { return 'fa ' + v; }
        return 'fa fa-' + v;
    }

    function kebab(s) {
        return String(s || '').trim()
            .replace(/([a-z0-9])([A-Z])/g, '$1-$2')
            .replace(/[\s_]+/g, '-')
            .replace(/-+/g, '-')
            .toLowerCase();
    }

    function pregQuote(s) {
        return String(s).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function adminPrefixSeg() {
        return (location.pathname || '').replace(/^\/+|\/+$/g, '').split('/')[0] || '';
    }

    function normalizeSubject(raw) {
        var s = $.trim(String(raw || '')).toLowerCase();
        if (!s) { return ''; }
        if (s.indexOf('http://') === 0 || s.indexOf('https://') === 0 || s.charAt(0) === '/') {
            try {
                s = new URL(s, location.origin).pathname;
            } catch (e) {
                s = s.split('?')[0];
            }
            s = s.replace(/^\/+/, '').replace(/\.html$/i, '');
            var ap = adminPrefixSeg().toLowerCase();
            if (ap && (s === ap || s.indexOf(ap + '/') === 0)) {
                s = s.substring(ap.length + 1).replace(/^\/+/, '');
            }
        }
        return s;
    }

    function sampleFromLink() {
        var type = String($modal.find('#data_link_type').val() || 'action');
        var link = $.trim(String($modal.find('#data_link_to').val() || ''));
        if (!link) { return ''; }
        if (type === 'action') {
            var parts = link.split('@');
            var c = kebab(parts[0]);
            var mth = kebab(parts[1] || '');
            if (!c) { return ''; }
            return mth && mth !== 'index' ? c + '/' + mth : c;
        }
        if (type === 'link') {
            return normalizeSubject(link);
        }
        return link.replace(/^\//, '').toLowerCase();
    }

    function syncIconUI() {
        var raw = String($modal.find('#data_icon').val() || '');
        var cls = iconClassOf(raw);
        $modal.find('#preview-icon-i').attr('class', cls);
        $modal.find('#amPvIcon').attr('class', cls + ' am-pv-icon');
        $('#adminMenu .modal-header .am-modal-ico i').attr('class', cls);
    }

    function syncPreview() {
        var title = $.trim(String($modal.find('#data_title').val() || ''));
        var linkTo = $.trim(String($modal.find('#data_link_to').val() || ''));
        var isGroup = linkTo === '';
        $modal.find('#amPvTitle').text(title || '未命名菜单');
        $modal.find('#amPvTag').css('display', isGroup ? 'inline-block' : 'none');
        $modal.find('#amPvArrow').css('display', isGroup ? 'inline-block' : 'none');
        $modal.find('#amPvItem').toggleClass('is-active', $modal.find('#amPvActive').is(':checked'));
    }

    function syncLinkHelp() {
        var type = String($modal.find('#data_link_type').val() || 'action');
        var linkTo = $.trim(String($modal.find('#data_link_to').val() || ''));
        $modal.find('#data_link_to').attr('placeholder', helps[type] || '');
        var $help = $modal.find('#link_to_help');
        if (linkTo === '') {
            $help.text('当前链接为空：保存后作为纯分组目录，点击展开子菜单而不跳转页面').addClass('am-hint-warn');
        } else {
            $help.text(helps[type] || '').removeClass('am-hint-warn');
        }
        $modal.find('#clearLinkBtn').prop('disabled', linkTo === '');
        syncPreview();
    }

    function runRuleTest() {
        var rule = $.trim(String($modal.find('#data_active_rule').val() || ''));
        var subject = normalizeSubject($modal.find('#ruleTestInput').val());
        var $badge = $modal.find('#ruleTestBadge');
        $modal.find('#ruleUrlWarn').toggle(rule !== '' && (rule.indexOf('/') === 0 || /^http/i.test(rule)));
        if (!rule) {
            $badge.attr('class', 'am-rt-badge is-empty').text('规则留空').attr('title', '留空时不参与 RBAC 菜单权限映射');
            return;
        }
        var re;
        try {
            re = new RegExp('^' + rule + '$', 'i');
        } catch (e) {
            $badge.attr('class', 'am-rt-badge is-err').text('正则语法错误').attr('title', '规则无法编译为正则表达式：' + (e.message || ''));
            return;
        }
        if (!subject) {
            $badge.attr('class', 'am-rt-badge is-no').text('请输入测试对象').attr('title', '');
            return;
        }
        var ok = re.test(subject);
        $badge.attr('class', 'am-rt-badge ' + (ok ? 'is-ok' : 'is-no'))
            .text(ok ? '✓ 匹配' : '不匹配')
            .attr('title', '匹配对象：' + subject + '\n匹配表达式：#' + '^' + rule + '$' + '#i');
    }

    function syncI18n() {
        var key = $.trim(String($modal.find('#data_i18n_key').val() || ''));
        var title = $.trim(String($modal.find('#data_title').val() || '')) || '菜单名称';
        var $st = $modal.find('#i18nStatus');
        if (key === '') {
            $st.attr('class', 'am-i18n-status is-muted').text('留空时所有语言均显示上方菜单名称');
            return;
        }
        if (Object.prototype.hasOwnProperty.call(enMessages, key) && String(enMessages[key] || '') !== '') {
            $st.attr('class', 'am-i18n-status is-ok').text('英文环境显示：' + enMessages[key]);
        } else {
            $st.attr('class', 'am-i18n-status is-warn').text('未找到键 menu.' + key + '，将回退显示「' + title + '」');
        }
    }

    function syncPosHelp() {
        var $checked = $modal.find('input[name="zap_data[show_position][]"]:checked');
        var $help = $modal.find('#pos_help');
        if ($checked.length === 0) {
            $help.text('当前未勾选任何位置，菜单不会显示在顶部或左侧导航中').addClass('am-hint-warn');
        } else {
            $help.text('勾选菜单出现的导航区域；未勾选则不在对应位置显示').removeClass('am-hint-warn');
        }
    }

    function updateDirty() {
        var dirty = $modal.find('form.am-menu-form').serialize() !== initialSnapshot;
        $modal.data('amIsDirty', dirty);
        $('#adminMenuDirtyTag').toggle(dirty);
    }

    $(document).off('.amForm')
        .on('click.amForm', '#adminMenu #preview-icon-btn', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (typeof window.ZapFaIcons === 'function') {
                window.ZapFaIcons(['#preview-icon-i', '#data_icon'], function (targets, cls) {
                    if (cls) {
                        $modal.find('#data_icon').val(cls);
                    }
                    syncIconUI();
                    updateDirty();
                });
            } else {
                ZapToast.alert('图标选择组件未加载', {bgColor: bgWarning, position: Toast_Pos_Center});
            }
        })
        .on('input.amForm', '#adminMenu #data_icon', syncIconUI)
        .on('input.amForm', '#adminMenu #data_title', function () {
            $modal.find('#data_title').removeClass('is-invalid');
            syncPreview();
            syncI18n();
        })
        .on('input.amForm change.amForm', '#adminMenu #amPvActive', function (e) {
            // 预览状态开关只影响预览，不写入表单脏状态
            e.stopPropagation();
            syncPreview();
        })
        .on('change.amForm', '#adminMenu #data_pid', function () {
            $modal.find('#pid_change_tip').toggle(String($(this).val() || '0') !== initialPid);
        })
        .on('change.amForm', '#adminMenu #data_link_type', function () {
            if (autoTarget !== '__manual__') {
                var t = $(this).val() === 'link' ? '_blank' : '_self';
                $modal.find('#data_link_target').val(t);
                autoTarget = t;
            }
            if (!ruleTestManual) {
                var s = sampleFromLink();
                if (s) { $modal.find('#ruleTestInput').val(s); }
            }
            syncLinkHelp();
            runRuleTest();
        })
        .on('change.amForm', '#adminMenu #data_link_target', function (e) {
            if (e.originalEvent) { autoTarget = '__manual__'; }
        })
        .on('input.amForm', '#adminMenu #data_link_to', function () {
            if (!ruleTestManual) {
                $modal.find('#ruleTestInput').val(sampleFromLink());
            }
            syncLinkHelp();
            runRuleTest();
        })
        .on('click.amForm', '#adminMenu #clearLinkBtn', function (e) {
            e.preventDefault();
            $modal.find('#data_link_to').val('');
            if (!ruleTestManual) { $modal.find('#ruleTestInput').val(''); }
            syncLinkHelp();
            runRuleTest();
            updateDirty();
        })
        .on('click.amForm', '#adminMenu #genRuleBtn', function (e) {
            e.preventDefault();
            var type = String($modal.find('#data_link_type').val() || 'action');
            var link = $.trim(String($modal.find('#data_link_to').val() || ''));
            if (!link) {
                ZapToast.alert('链接地址为空（纯分组目录），建议选中规则留空', {bgColor: bgInfo, position: Toast_Pos_Center});
                return;
            }
            var rule = '';
            if (type === 'action') {
                var parts = link.split('@');
                var ctrl = kebab(parts[0]);
                var mth = kebab(parts[1] || '');
                if (!ctrl) {
                    ZapToast.alert('无法从链接地址识别控制器名称', {bgColor: bgWarning, position: Toast_Pos_Center});
                    return;
                }
                var base = pregQuote(ctrl);
                if (mth && mth !== 'index') { base += '/' + pregQuote(mth); }
                rule = '(' + base + '[/.]?.*)';
            } else {
                var path = sampleFromLink().replace(/^\//, '');
                if (!path || /^https?:/i.test(link)) {
                    ZapToast.alert('外部链接或非后台链接无法自动推导权限规则，请手动填写或留空', {bgColor: bgInfo, position: Toast_Pos_Center});
                    return;
                }
                rule = '(' + pregQuote(path) + '[/.]?.*)';
            }
            $modal.find('#data_active_rule').val(rule).removeClass('is-invalid');
            if (sampleFromLink()) {
                $modal.find('#ruleTestInput').val(sampleFromLink());
                ruleTestManual = true;
            }
            runRuleTest();
            updateDirty();
            ZapToast.alert('已按链接生成选中规则，确认无误后点击保存', {bgColor: bgSuccess, position: Toast_Pos_Center});
        })
        .on('input.amForm', '#adminMenu #data_active_rule', function () {
            $modal.find('#data_active_rule').removeClass('is-invalid');
            runRuleTest();
        })
        .on('input.amForm', '#adminMenu #ruleTestInput', function () {
            ruleTestManual = true;
            runRuleTest();
        })
        .on('click.amForm', '#adminMenu #ruleTestCurrentBtn', function (e) {
            e.preventDefault();
            ruleTestManual = true;
            $modal.find('#ruleTestInput').val(currentAction);
            runRuleTest();
        })
        .on('input.amForm', '#adminMenu #data_i18n_key', function () {
            $modal.find('#data_i18n_key').removeClass('is-invalid');
            syncI18n();
        })
        .on('input.amForm change.amForm', '#adminMenu form.am-menu-form input, #adminMenu form.am-menu-form select', function (e) {
            if ($(e.target).is('#amPvActive')) { return; }
            updateDirty();
        })
        .on('change.amForm', '#adminMenu input[name="zap_data[show_position][]"]', syncPosHelp)
        .on('submit.amForm', '#adminMenu form.am-menu-form', function (e) {
            e.preventDefault();
        });

    // 初始化展示（均不改动表单值，保证基线快照准确）
    syncIconUI();
    syncLinkHelp();
    $modal.find('#ruleTestInput').val(sampleFromLink() || currentAction);
    runRuleTest();
    syncI18n();
    syncPosHelp();
    initialSnapshot = $modal.find('form.am-menu-form').serialize();
    $modal.data('amIsDirty', false);
})(jQuery);
</script>
