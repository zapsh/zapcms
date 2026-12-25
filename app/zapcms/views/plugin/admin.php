<?php
/*
 * 插件后台宿主页（插件配置/管理入口）
 */
IS_AJAX !== true && $this->layout('layouts/common');

use zap\facades\Url;

$plugin    = $plugin ?? ['name' => '', 'title' => '', 'type' => ''];
$pages     = $pages ?? [];
$activeKey = $activeKey ?? '';
$content   = $content ?? '';
$typeText  = ($plugin['type'] ?? '') === 'plugin' ? '插件' : '模块';
?>
<style>
.app-main > .app-content-header { padding: 1rem 1rem .75rem !important; border-bottom: 0 !important; margin-bottom: 0 !important; background: transparent !important; }
.app-main > .app-content-header h1 { font-weight: 600; font-size: 1.12rem !important; color: var(--bs-emphasis-color); }
.app-main > .app-content-header .page-subtitle { font-size: .8rem; color: var(--bs-secondary-color); }
.app-main > .app-content-header .breadcrumb { font-size: .78rem; margin-bottom: 0; }
.app-main > .app-content-header .breadcrumb a { color: var(--bs-secondary-color); text-decoration: none; }
.app-main > .app-content-header .breadcrumb a:hover { color: #0d6efd; }
.app-main > .app-content-header .breadcrumb-item.active { color: var(--bs-secondary-color); }
#zContent { padding-top: 0 !important; padding-left: 1rem !important; padding-right: 1rem !important; }

.padmin-bar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .6rem; margin-bottom: .85rem; }
.padmin-meta { display: flex; align-items: center; gap: .5rem; font-size: .8rem; color: var(--bs-secondary-color); }
.padmin-pill { background: rgba(13,110,253,.09); color: #0d6efd; font-size: .72rem; font-weight: 600; padding: .15rem .55rem; border-radius: 999px; }
.padmin-nav.card { border: 1px solid var(--bs-border-color); border-radius: .85rem; background: var(--bs-body-bg); box-shadow: 0 2px 8px rgba(15,23,42,.03); overflow: hidden; }
.padmin-nav-head { padding: .75rem .9rem; font-size: .78rem; font-weight: 600; color: var(--bs-secondary-color); border-bottom: 1px solid var(--bs-border-color); }
.padmin-nav-list { padding: .45rem; display: flex; flex-direction: column; gap: .2rem; }
.padmin-nav-link { display: flex; align-items: center; gap: .55rem; padding: .55rem .75rem; border-radius: .55rem; color: var(--bs-body-color); font-size: .84rem; text-decoration: none; transition: background .15s ease, color .15s ease; }
.padmin-nav-link i { width: 16px; text-align: center; font-size: .8rem; color: var(--bs-secondary-color); }
.padmin-nav-link:hover { background: rgba(13,110,253,.06); color: #0d6efd; }
.padmin-nav-link.active { background: rgba(13,110,253,.1); color: #0d6efd; font-weight: 600; }
.padmin-nav-link.active i { color: #0d6efd; }

.padmin-card.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; background: var(--bs-body-bg); box-shadow: 0 2px 10px rgba(15,23,42,.03); }
</style>

<div class="padmin-bar">
    <div class="padmin-meta">
        <span class="padmin-pill"><?php echo $typeText; ?></span>
        <?php if (!empty($plugin['name'])): ?>
        <code><?php echo htmlspecialchars($plugin['name']); ?></code>
        <?php endif; ?>
    </div>
    <a href="<?php echo Url::action('Plugin@index'); ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
        <i class="fa fa-arrow-left me-1"></i>返回插件列表
    </a>
</div>

<div class="row g-3">
    <?php if (count($pages) > 1): ?>
    <div class="col-lg-3 col-md-4">
        <div class="padmin-nav card">
            <div class="padmin-nav-head">配置导航</div>
            <div class="padmin-nav-list">
                <?php foreach ($pages as $p): ?>
                    <?php
                    $isActive = $p['key'] === $activeKey;
                    if (!empty($p['url'])) {
                        $href   = htmlspecialchars($p['url']);
                        $target = ' target="_blank" rel="noopener"';
                    } else {
                        $href   = url_action('Plugin@settings', ['plugin' => $plugin['name'], 'page' => $p['key']]);
                        $target = '';
                    }
                    ?>
                    <a href="<?= $href ?>"<?= $target ?> class="padmin-nav-link <?= $isActive ? 'active' : '' ?>">
                        <i class="<?= htmlspecialchars($p['icon']) ?>"></i>
                        <span><?= htmlspecialchars($p['title']) ?></span>
                        <?php if (!empty($p['url'])): ?>
                            <i class="fa fa-arrow-up-right-from-square ms-auto small opacity-50" style="width:auto;"></i>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-9 col-md-8">
    <?php else: ?>
    <div class="col-12">
    <?php endif; ?>
        <div class="card padmin-card">
            <div class="card-body p-3 p-md-4">
                <?= $content ?>
            </div>
        </div>
    </div>
</div>
