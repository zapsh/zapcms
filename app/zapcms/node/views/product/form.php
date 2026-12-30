<?php

use zapcms\support\Asset;

Asset::library('summernote');
Asset::library('datetimepicker');
Asset::library('jqueryvalidation');
register_scripts(base_url('/assets/plugins/zapuploader.js'));

!IS_AJAX && $this->extend('layouts/common');

$this->view->page_title = !empty($sub_title) ? $sub_title : ($title ?? '编辑产品');

/**
 * @var \zapcms\models\Node $node
 * @var array $catalogList
 * @var array $node_relations
 * @var string $_controller
 */

$defaultNewTitle = '新建产品';
include __DIR__ . '/../_form_bootstrap.php';

$fieldModel = ($_controller ?? '') === 'product' ? 'product' : (string)($node_type ?? 'product');
if ($fieldModel === 'default' || $fieldModel === '') {
    $fieldModel = 'product';
}
$allMetaFields = \zapcms\services\NodeType::getFields($fieldModel);
$productFieldMap = [];
foreach ($allMetaFields as $mf) {
    $productFieldMap[$mf['field_name']] = $mf;
}
// 显式保存过 _meta_fields 则按其过滤；从未保存过时默认展示全部模型字段（兼容产品原行为）
$savedSelectedRaw = $node->get_node_meta('_meta_fields');
$savedSelected = ($savedSelectedRaw !== '' && $savedSelectedRaw !== null) ? json_decode((string)$savedSelectedRaw, true) : null;
$selectedNames = is_array($savedSelected) ? array_values($savedSelected) : array_keys($productFieldMap);
$productExtraTabs = trim((string) apply_filters('product_form_tabs', '', $node, $_controller));
$productExtraPanes = trim((string) apply_filters('product_form_tab_panes', '', $node, $_controller));
$previewActionLabel = '预览产品';
?>
<form id="zapForm" method="post">
    <input type="hidden" value="<?= e($node->id) ?>" name="node_id" id="node_id">
    <input type="hidden" id="node_author_id" name="node[author_id]" value="<?= (int)($node->author_id ?: \zapcms\services\Auth::user('id')) ?>">

    <div class="card zap-editor-card">
        <div class="card-header">
            <?php include __DIR__ . '/../_form_topbar.php'; ?>
        </div>
        <div class="card-body">
            <div class="zap-editor-layout">
                <div class="zap-editor-main">
                    <div id="tab1">
                        <?= $this->partial('_translations', ['translations' => $translations ?? [], 'node' => $node ?? null, 'mode' => 'main_tabs']) ?>
                        <div class="tab-content" id="zapMainLangContent">
                            <div class="tab-pane fade show active" id="zap-lang-default" role="tabpanel">
                                <div class="mb-3">
                                    <label for="node_title" class="form-label fw-semibold">产品名称 <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control zap-title-input" name="node[title]" id="node_title"
                                           placeholder="请输入产品名称" required value="<?= e($node->title) ?>" autocomplete="off">
                                </div>
                                <div class="mb-3">
                                    <label for="node_slug" class="form-label fw-semibold">URL 别名 <span class="text-muted fw-normal small">(slug)</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text zap-slug-host" title="<?= e($siteRoot) ?>"><?= e($hostLabel) ?></span>
                                        <input type="text" class="form-control form-control-sm font-monospace" name="node[slug]"
                                               id="node_slug" placeholder="留空将根据名称自动生成" value="<?= e($node->slug) ?>" autocomplete="off">
                                        <button class="btn btn-outline-secondary btn-sm text-nowrap" type="button" onclick="generateSlug()"
                                                title="根据名称自动生成 URL 别名"><i class="fa fa-magic me-1"></i>生成</button>
                                    </div>
                                    <div id="slug_preview" class="zap-slug-preview">
                                        <i class="fa fa-link"></i>
                                        <a id="slugPreviewLink" href="<?= e($previewAbsUrl) ?>" target="_blank" rel="noopener"></a>
                                        <button type="button" class="zap-copy-slug" id="slugCopyBtn" title="复制链接" aria-label="复制链接">
                                            <i class="fa fa-copy"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="node_excerpt" class="form-label fw-semibold">产品简介</label>
                                    <textarea class="form-control form-control-sm" name="node[excerpt]" id="node_excerpt" rows="3"
                                              placeholder="产品简介或核心卖点，列表页展示"><?= e($node->excerpt) ?></textarea>
                                </div>
                                <div class="mb-1">
                                    <label for="node_content" class="form-label fw-semibold">产品详情</label>
                                    <textarea name="node[content]" id="node_content" class="form-control summernote"><?= e($node->content) ?></textarea>
                                </div>
                                <div id="zapEditorMeta" class="d-none">
                                    <div class="dropdown">
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none"
                                                id="zapOutlineBtn" data-bs-toggle="dropdown" aria-expanded="false"
                                                title="正文大纲"><i class="fa fa-list me-1"></i>大纲</button>
                                        <ul class="dropdown-menu dropdown-menu-end zap-outline-menu" id="zapOutlineMenu">
                                            <li><span class="dropdown-item-text text-muted small">暂无标题（用 H2/H3 生成）</span></li>
                                        </ul>
                                    </div>
                                    <span class="text-muted small text-nowrap" id="zapContentCount">0 字</span>
                                </div>
                            </div>
                            <?= $this->partial('_translations', ['translations' => $translations ?? [], 'node' => $node ?? null, 'mode' => 'main_panes']) ?>
                        </div>
                    </div>
                    <?php if ($productExtraTabs !== '' || $productExtraPanes !== ''): ?>
                        <div class="mt-4 pt-3 border-top product-extra-panels">
                            <?php if ($productExtraTabs !== ''): ?>
                                <ul class="nav nav-tabs mb-3" role="tablist"><?= $productExtraTabs ?></ul>
                            <?php endif; ?>
                            <div class="tab-content"><?= $productExtraPanes ?></div>
                        </div>
                    <?php endif; ?>
                </div>

                <aside class="zap-editor-side">
                    <?php
                    $openSideCard('zapSideCatTag', 'fa-folder-tree', '分类与标签', true);
                    $catalogFilterLabel = '产品分类';
                    include __DIR__ . '/../_form_field_catalog.php';
                    echo '<hr class="my-3">';
                    include __DIR__ . '/../_form_field_tags.php';
                    $closeSideCard();

                    $openSideCard('zapSidePublish', 'fa-sliders', '发布设置', true);
                    $showIsTop = true;
                    include __DIR__ . '/../_form_field_attr.php';
                    $closeSideCard();

                    $openSideCard('zapSideMeta', 'fa-list-alt', '自定义字段', true);
                    include __DIR__ . '/../_form_field_meta.php';
                    $closeSideCard();

                    $openSideCard('zapSideImage', 'fa-image', '图片', true);
                    $mainImageLabel = '产品主图';
                    $galleryEnabled = true;
                    $mainImageHint = '产品封面，将显示在列表与详情页';
                    include __DIR__ . '/../_form_field_images.php';
                    $closeSideCard();

                    $openSideCard('zapSideSeo', 'fa-search', 'SEO 设置', false);
                    include __DIR__ . '/../_form_field_seo.php';
                    $closeSideCard();
                    ?>
                </aside>
            </div>
        </div>
        <?php include __DIR__ . '/../_form_footer.php'; ?>
    </div>
</form>

<style>
.product-extra-panels .nav-tabs .nav-link { font-size: .84rem; }
</style>
<?php include __DIR__ . '/../_form_styles.php'; ?>
<?php $formJsConfig = ['hasMetaPicker' => true, 'titleMsg' => '请填写产品名称']; include __DIR__ . '/../_form_scripts.php'; ?>
<?php
\zapcms\services\Editor::instance()->create('.summernote', [
    'image_upload' => 'zapSendFile',
    'upload_url' => url_action('Upload@image'),
    'on_change' => 'function(){ if(typeof updateContentCount === "function"){ updateContentCount(); } if(typeof zapMarkContentDirty === "function"){ zapMarkContentDirty(); } }'
]);
