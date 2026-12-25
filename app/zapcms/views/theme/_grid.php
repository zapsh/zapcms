<?php
/**
 * 主题卡片网格片段
 *
 * 单独抽出便于「启用主题 / 删除主题」后由服务端重新渲染、前端局部替换（无需整页刷新）。
 * 卡片样式内聚在本片段中，局部替换 #themeGrid 时样式同步更新。
 *
 * @var array $themes
 * @var array $website_options
 * @var bool  $can_edit
 * @var bool  $can_delete
 */
$currentTheme = $website_options['website.theme'] ?? '';
$canEdit   = $can_edit ?? false;
$canDelete = $can_delete ?? false;
?>
<style>
.theme-col .theme-card {
    position: relative;
    display: flex;
    flex-direction: column;
    height: 100%;
    border: 1px solid var(--bs-border-color);
    border-radius: 1rem;
    background: var(--bs-body-bg);
    box-shadow: 0 2px 10px rgba(15, 23, 42, .03);
    overflow: hidden;
    transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
}
.theme-col .theme-card:hover {
    transform: translateY(-3px);
    border-color: rgba(13, 110, 253, .35);
    box-shadow: 0 10px 26px rgba(15, 23, 42, .08);
}
.theme-col .theme-card.is-current {
    border-color: rgba(13, 110, 253, .42);
    box-shadow: 0 6px 20px rgba(13, 110, 253, .08);
}
.theme-shot {
    position: relative;
    display: block;
    aspect-ratio: 16 / 10;
    background: linear-gradient(135deg, rgba(13, 110, 253, .08), rgba(99, 102, 241, .06));
    overflow: hidden;
}
.theme-shot img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform .35s ease;
}
.theme-col .theme-card:hover .theme-shot img { transform: scale(1.03); }
.theme-current-pill {
    position: absolute;
    top: .7rem;
    left: .7rem;
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    padding: .22rem .65rem;
    border-radius: 999px;
    background: rgba(255, 255, 255, .95);
    color: #1d4ed8;
    font-size: .73rem;
    font-weight: 600;
    box-shadow: 0 2px 8px rgba(15, 23, 42, .12);
}
.theme-current-pill::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #0d6efd;
}
.theme-del-btn {
    position: absolute;
    top: .65rem;
    right: .65rem;
    width: 30px;
    height: 30px;
    border: 0;
    border-radius: 50%;
    background: rgba(255, 255, 255, .94);
    color: #dc3545;
    font-size: .76rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(15, 23, 42, .12);
    transition: background-color .15s ease, color .15s ease, transform .15s ease;
    opacity: 0;
}
.theme-card:hover .theme-del-btn,
.theme-del-btn:focus-visible { opacity: 1; }
.theme-del-btn:hover { background: #dc3545; color: #fff; transform: scale(1.06); }
@media (hover: none) { .theme-del-btn { opacity: 1; } }
.theme-card-body { padding: .95rem 1rem .85rem; display: flex; flex-direction: column; flex: 1; }
.theme-card-title { font-size: .94rem; font-weight: 600; color: var(--bs-emphasis-color); }
.theme-ver {
    font-family: var(--bs-font-monospace);
    font-size: .7rem;
    padding: .1rem .42rem;
    border-radius: .38rem;
    background: var(--bs-tertiary-bg);
    color: var(--bs-secondary-color);
    flex-shrink: 0;
}
.theme-desc {
    font-size: .8rem;
    line-height: 1.5;
    color: var(--bs-secondary-color);
    margin: .4rem 0 .85rem;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    min-height: 2.4em;
}
.theme-card-foot {
    display: flex;
    align-items: center;
    gap: .45rem;
    padding-top: .65rem;
    border-top: 1px dashed var(--bs-border-color);
    margin-top: auto;
}
.theme-btn { font-size: .78rem; font-weight: 500; }
.theme-icon-btn {
    width: 32px;
    height: 30px;
    padding: 0;
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
</style>

<?php if (empty($themes)): ?>
<div class="card border rounded-4 shadow-none py-5 text-center text-muted">
    <i class="fa fa-palette fa-2x mb-2 opacity-25"></i>
    <div>未检测到可用主题，请前往主题市场安装。</div>
</div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($themes as $theme): ?>
    <?php
        $dirname = (string) ($theme['dirname'] ?? $theme['name'] ?? '');
        $isCurrent = $currentTheme === $dirname;
        $intro = trim((string) ($theme['content'] ?? ''));
        if ($intro === '') {
            $intro = (string) ($theme['description'] ?? '');
        }
        $intro = trim(preg_replace('/\s+/u', ' ', strip_tags($intro)));
        if ($intro === '') {
            $intro = '该主题暂未提供详细介绍。';
        }
        $searchText = mb_strtolower(($theme['title'] ?? '') . ' ' . $dirname . ' ' . $intro, 'UTF-8');
        $previewUrl = base_url('/') . '?preview_theme=' . rawurlencode($dirname);
    ?>
    <div class="col-12 col-sm-6 col-xl-4 theme-col" data-theme-search="<?php echo e($searchText); ?>">
        <div class="theme-card <?php echo $isCurrent ? 'is-current' : ''; ?>">
            <a href="<?php echo e($isCurrent ? url_action('Theme@settings') : $previewUrl); ?>" <?php echo $isCurrent ? '' : 'target="_blank" rel="noopener"'; ?> class="theme-shot" title="<?php echo e($theme['title'] ?? ''); ?>">
                <img src="<?php echo base_url("/themes/{$theme['name']}/{$theme['screenshot']}"); ?>"
                     alt="<?php echo e($theme['title'] ?? ''); ?>" loading="lazy">
            </a>
            <?php if ($isCurrent): ?>
            <span class="theme-current-pill">当前使用</span>
            <?php elseif ($canDelete): ?>
            <button type="button" class="theme-del-btn theme-delete-btn" title="删除主题"
                    data-theme="<?php echo e($dirname); ?>" data-title="<?php echo e($theme['title'] ?? $dirname); ?>">
                <i class="fa fa-trash"></i>
            </button>
            <?php endif; ?>

            <div class="theme-card-body">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <span class="theme-card-title text-truncate" title="<?php echo e($theme['title'] ?? ''); ?>"><?php echo e($theme['title'] ?? ''); ?></span>
                    <span class="theme-ver">v<?php echo e($theme['version'] ?? '1.0.0'); ?></span>
                </div>
                <p class="theme-desc" title="<?php echo e($intro); ?>"><?php echo e($intro); ?></p>

                <div class="theme-card-foot">
                    <?php if ($isCurrent): ?>
                        <?php if ($canEdit): ?>
                        <a href="<?php echo url_action('Theme@settings'); ?>" class="btn btn-primary btn-sm rounded-pill flex-fill theme-btn">
                            <i class="fa fa-sliders-h me-1"></i>主题设置
                        </a>
                        <?php else: ?>
                        <span class="small text-primary flex-fill"><i class="fa fa-check-circle me-1"></i>正在使用此主题</span>
                        <?php endif; ?>
                        <a href="<?php echo e(base_url('/')); ?>" target="_blank" rel="noopener"
                           class="btn btn-outline-secondary btn-sm rounded-pill theme-icon-btn" title="打开网站首页">
                            <i class="fa fa-arrow-up-right-from-square"></i>
                        </a>
                    <?php else: ?>
                        <a class="btn btn-outline-secondary btn-sm rounded-pill flex-fill theme-btn"
                           target="_blank" rel="noopener" href="<?php echo e($previewUrl); ?>">
                            <i class="fa fa-eye me-1"></i>预览
                        </a>
                        <?php if (!empty($theme['preview_url'])): ?>
                        <a class="btn btn-outline-secondary btn-sm rounded-pill theme-icon-btn"
                           target="_blank" rel="noopener" href="<?php echo e($theme['preview_url']); ?>" title="在线演示">
                            <i class="fa fa-arrow-up-right-from-square"></i>
                        </a>
                        <?php endif; ?>
                        <?php if ($canEdit): ?>
                        <button type="button" class="btn btn-primary btn-sm rounded-pill flex-fill theme-btn theme-activate-btn"
                                data-theme="<?php echo e($dirname); ?>" data-title="<?php echo e($theme['title'] ?? $dirname); ?>">
                            <i class="fa fa-check me-1"></i>启用
                        </button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
