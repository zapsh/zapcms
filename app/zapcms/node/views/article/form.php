<?php

use zapcms\support\Asset;

Asset::library('summernote');
Asset::library('datetimepicker');
Asset::library('jqueryvalidation');
register_scripts(base_url('/assets/plugins/zapuploader.js'));

!IS_AJAX && $this->extend('layouts/common');

$this->view->page_title = !empty($sub_title) ? $sub_title : ($title ?? '编辑文章');

/**
 * @var \zapcms\models\Node $node
 * @var array $catalogList
 * @var array $node_relations
 * @var string $_controller
 */

$defaultNewTitle = '新建文章';
include __DIR__ . '/../_form_bootstrap.php';

$allMetaFields = \zapcms\services\NodeType::getFields('article');
$previewActionLabel = '预览文章';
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
                                    <label for="node_title" class="form-label fw-semibold">标题 <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control zap-title-input" name="node[title]" id="node_title"
                                           placeholder="请输入文章标题" required value="<?= e($node->title) ?>" autocomplete="off">
                                </div>
                                <div class="mb-3">
                                    <label for="node_slug" class="form-label fw-semibold">URL 别名 <span class="text-muted fw-normal small">(slug)</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text zap-slug-host" title="<?= e($siteRoot) ?>"><?= e($hostLabel) ?></span>
                                        <input type="text" class="form-control form-control-sm font-monospace" name="node[slug]"
                                               id="node_slug" placeholder="留空将根据标题自动生成" value="<?= e($node->slug) ?>" autocomplete="off">
                                        <button class="btn btn-outline-secondary btn-sm text-nowrap" type="button" onclick="generateSlug()"
                                                title="根据标题自动生成 URL 别名"><i class="fa fa-magic me-1"></i>生成</button>
                                    </div>
                                    <div id="slug_preview" class="zap-slug-preview">
                                        <i class="fa fa-link"></i>
                                        <a id="slugPreviewLink" href="<?= e($previewAbsUrl) ?>" target="_blank" rel="noopener"></a>
                                        <button type="button" class="zap-copy-slug" id="slugCopyBtn" title="复制链接" aria-label="复制链接">
                                            <i class="fa fa-copy"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="mb-1">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <label for="node_content" class="form-label fw-semibold mb-0">正文内容</label>
                                    </div>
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
                </div>

                <aside class="zap-editor-side">
                    <?php
                    $openSideCard('zapSideCatTag', 'fa-folder-tree', '分类与标签', true);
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
                    $mainImageLabel = '文章主图';
                    $galleryEnabled = true;
                    $mainImageHint = '文章封面，将显示在列表与详情页';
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

<?php include __DIR__ . '/../_form_styles.php'; ?>
<?php $formJsConfig = ['hasMetaPicker' => true, 'titleMsg' => '请填写文章标题']; include __DIR__ . '/../_form_scripts.php'; ?>
<?php
\zapcms\services\Editor::instance()->create('.summernote', [
    'image_upload' => 'zapSendFile',
    'upload_url' => url_action('Upload@image'),
    'on_change' => 'function(){ if(typeof updateContentCount === "function"){ updateContentCount(); } if(typeof zapMarkContentDirty === "function"){ zapMarkContentDirty(); } }'
]);
