<?php
/**
 * 内容表单公共数据准备与侧栏卡片输出辅助（供 article/page/product/faq/default 表单引入）
 * 预期外部提供：$node、$_controller，可选 $defaultNewTitle
 */

$nodeTagTitles = \zapcms\services\Tag::getNodeTagTitles((int) $node->id);
$galleryArr = [];
$galleryRaw = $node->get_node_meta('gallery');
if ($galleryRaw !== '' && $galleryRaw !== null) {
    $decoded = json_decode((string)$galleryRaw, true);
    if (is_array($decoded)) {
        $galleryArr = array_values(array_filter($decoded, static fn($v) => is_string($v) && trim($v) !== ''));
    } else {
        $galleryArr = [(string)$galleryRaw];
    }
}
$galleryArr = array_values($galleryArr);

$nodeTitle = trim((string) $node->title) !== '' ? (string) $node->title : ($defaultNewTitle ?? '新建内容');
$siteRoot  = site_url('/');
$siteSuffix = (string) config('config.suffix', '');
$previewUrl = trim((string) $node->slug) !== ''
    ? $siteRoot . ltrim((string) $node->slug, '/') . $siteSuffix
    : $siteRoot;
$previewAbsUrl = $previewUrl;
$listParams = is_array($_GET ?? null) ? $_GET : [];
unset($listParams['id']);
$listUrl = url_action("Node@{$_controller}", $listParams);

$parsedRoot = parse_url($siteRoot);
$hostLabel = (string) ($parsedRoot['host'] ?? $siteRoot);
if (!empty($parsedRoot['port']) && !in_array((int)$parsedRoot['port'], [80, 443], true)) {
    $hostLabel .= ':' . $parsedRoot['port'];
}
$hostLabel .= '/';

$authorName = (string)(($node->author_id
    ? \zap\DB::table('admin')->select('full_name')->where('id', (int)$node->author_id)->fetchColumn()
    : '') ?: \zapcms\services\Auth::user('full_name'));
if ($authorName === '') {
    $authorName = (string)\zapcms\services\Auth::user('username');
}
$authorInitial = function_exists('mb_substr') ? mb_substr($authorName, 0, 1, 'UTF-8') : substr($authorName, 0, 1);

$imagePlaceholder = \zapcms\helpers\ThumbHelper::thumb('', 136, 136);
$mainImageVal = (string) ($node['image'] ?? '');
$mainImageThumb = $mainImageVal !== '' ? \zapcms\helpers\ThumbHelper::thumb($mainImageVal, 136, 136) : $imagePlaceholder;

$openSideCard = static function (string $id, string $icon, string $title, bool $open = true, string $extraAttr = ''): void {
    ?>
    <div class="zap-side-card" <?= $extraAttr ?>>
        <button type="button" class="zap-side-head" data-bs-toggle="collapse" data-bs-target="#<?= e($id) ?>"
                aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="<?= e($id) ?>">
            <span><i class="fa <?= e($icon) ?>"></i><?= e($title) ?></span>
            <i class="fa fa-chevron-down zap-side-chevron"></i>
        </button>
        <div class="collapse<?= $open ? ' show' : '' ?>" id="<?= e($id) ?>">
            <div class="zap-side-body">
    <?php
};
$closeSideCard = static function (): void {
    echo "</div></div></div>\n";
};
