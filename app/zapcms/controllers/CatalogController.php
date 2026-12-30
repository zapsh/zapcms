<?php

namespace zapcms\controllers;

use zapcms\controllers\AdminController;
use zapcms\models\AdminLog;
use zapcms\services\Catalog;
use zapcms\services\Locale;
use zapcms\services\MenuItem;
use zapcms\services\NodeMeta;
use zapcms\services\NodeType;
use zapcms\services\SlugHelper;
use zapcms\services\Translator;
use zap\DB;
use zap\http\Request;
use zap\http\Response;
use zap\view\View;

/*
 * 栏目
 */
class CatalogController extends AdminController
{
    /** 模块权限键：「栏目」菜单（admin_menu.id=22），extras 子项：view/add/edit/delete */
    protected string $permKey = 'admin_menu_22';

    function index(){
        $this->requirePerm('view', '查看');
        $rbac = app()->rbac;
        $data = [];
        $menu = Catalog::instance();
        $data['menu'] = $menu;
        $data['catalog_count'] = DB::table('node')->where('node_type', 'category')->count();
        $data['can_add'] = $rbac->isSuperAdmin() || $rbac->check($this->permKey, 'add');
        $data['can_edit'] = $rbac->isSuperAdmin() || $rbac->check($this->permKey, 'edit');
        $data['can_delete'] = $rbac->isSuperAdmin() || $rbac->check($this->permKey, 'delete');
        $page_title = '栏目管理';
        $breadcrumbs = [
            ['title' => '控制台', 'url' => url_action('Index')],
            ['title' => '内容管理', 'url' => url_action('Node')],
            ['title' => '栏目管理'],
        ];
        $data['page_title'] = $page_title;
        $data['page_subtitle'] = '维护栏目层级、名称与排序，点击右侧图标编辑详细设置';
        $data['breadcrumbs'] = $breadcrumbs;
        View::render("catalog.index",$data);
    }

    public function save()
    {
        $this->requirePerm('edit', '编辑');
        $catalog = Request::post('catalog',[]);
        if (!is_array($catalog) || empty($catalog)) {
            Response::json(['code'=>1,'msg'=>'没有需要保存的修改']);
            return;
        }

        DB::beginTransaction();
        try {
            $changed = 0;
            foreach ($catalog as $id=>$row){
                $id = (int)$id;
                if ($id <= 0 || !is_array($row)) {
                    continue;
                }
                $data = [];
                if (isset($row['title'])) {
                    $title = trim((string)$row['title']);
                    if ($title === '') {
                        throw new \RuntimeException('栏目名称不能为空');
                    }
                    $data['title'] = $title;
                }
                if (isset($row['sort_order'])) {
                    $data['sort_order'] = (int)$row['sort_order'];
                }
                if ($data) {
                    $data['update_time'] = time();
                    DB::table('node')->where('id', $id)->where('node_type', 'category')->update($data);
                    $changed++;
                }
            }
            DB::commit();
            if ($changed > 0) {
                MenuItem::instance()->clearMenuCache();
                AdminLog::info(AdminLog::CATEGORY_CONTENT, '批量保存栏目', '共 ' . $changed . ' 个栏目');
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            Response::json(['code'=>1,'msg'=>'保存失败：' . $e->getMessage()]);
            return;
        }
        Response::json(['code'=>0,'msg'=>'保存成功']);
    }

    public function saveCatalog(){
        $rawCatalog = Request::post('catalog',[]);
        if (!is_array($rawCatalog)) {
            Response::json(['code' => 1, 'msg' => '参数错误']);
            return;
        }
        $catalogId = intval(Request::post('catalog_id',0));
        $this->requirePerm($catalogId ? 'edit' : 'add', $catalogId ? '编辑' : '新增');

        $title = trim((string)($rawCatalog['title'] ?? ''));
        if ($title === '') {
            Response::json(['code' => 1, 'msg' => '请填写栏目名称']);
            return;
        }

        $listStyle = trim((string) ($rawCatalog['list_style'] ?? ''));
        $listStyleMixedMode = trim((string) ($rawCatalog['list_style_mixed_mode'] ?? 'image'));
        $listStyleMixedFeature = trim((string) ($rawCatalog['list_style_mixed_feature'] ?? 'on'));

        $catalog = array_intersect_key($rawCatalog, array_flip([
            'title', 'slug', 'pid', 'sort_order', 'node_type',
        ]));
        $catalog['title'] = $title;
        $pid = (int)($catalog['pid'] ?? 0);
        if ($catalogId > 0 && $pid === $catalogId) {
            Response::json(['code' => 1, 'msg' => '上级栏目不能选择自己']);
            return;
        }
        $catalog['slug'] = SlugHelper::generate(!empty($catalog['slug']) ? $catalog['slug'] : $catalog['title']);
        if ($catalogId > 0) {
            $catalog['update_time'] = time();
        }

        // 列表显示样式单独存 node_meta，从原始提交读取（白名单过滤前的参数）
        $listStyle = trim((string) ($rawCatalog['list_style'] ?? ''));
        $listStyleMixedMode = trim((string) ($rawCatalog['list_style_mixed_mode'] ?? 'image'));
        $listStyleMixedFeature = trim((string) ($rawCatalog['list_style_mixed_feature'] ?? 'on'));

        $menu = Catalog::instance();
        $cid = 0;
        if($catalogId){
            $menu->update($catalog,$catalogId);
            $this->saveCatalogTranslations($catalogId);
            $cid = $catalogId;
        }else{
            $newId = (int) $menu->add($catalog);
            if($newId > 0){
                $this->saveCatalogTranslations($newId);
                $cid = $newId;
            }
        }

        // 栏目列表显示样式存 node_meta（与 node 表解耦，避免写入不存在的列）
        if ($cid > 0) {
            DB::table('node_meta')->where(['object_id' => $cid, 'meta_name' => 'list_style'])->delete();
            if ($listStyle !== '') {
                DB::table('node_meta')->insert([
                    'object_id'  => $cid,
                    'meta_name'  => 'list_style',
                    'meta_value' => $listStyle,
                ]);
            }
            // 混合列表子选项：mode（image 左图右文 / text 纯文本无图）与 feature（on 首条特推 / off 无特推），始终记录以防切换样式后残留
            DB::table('node_meta')->where(['object_id' => $cid, 'meta_name' => 'list_style_mixed_mode'])->delete();
            DB::table('node_meta')->insert([
                'object_id'  => $cid,
                'meta_name'  => 'list_style_mixed_mode',
                'meta_value' => $listStyleMixedMode,
            ]);
            DB::table('node_meta')->where(['object_id' => $cid, 'meta_name' => 'list_style_mixed_feature'])->delete();
            DB::table('node_meta')->insert([
                'object_id'  => $cid,
                'meta_name'  => 'list_style_mixed_feature',
                'meta_value' => $listStyleMixedFeature,
            ]);
        }

        // 菜单归属统一在「外观 > 菜单」构建器里维护，栏目保存不再同步菜单位置；
        // 栏目标题/URL 变化可能影响菜单回退显示，清菜单缓存
        MenuItem::instance()->clearMenuCache();

        AdminLog::info(
            AdminLog::CATEGORY_CONTENT,
            $catalogId ? '编辑栏目' : '新增栏目',
            '栏目：' . ($catalog['title'] ?? '') . ($catalogId ? ' #' . $catalogId : '')
        );

        Response::json(['code'=>0,'msg'=>'保存成功']);
    }

    /**
     * 快速新建分区/栏目（内容表单内联新建，无需离开编辑页）
     *
     * POST: title（必填）、slug（可选，留空自动生成）、pid（可选，默认 0 顶级）、
     *       node_type（可选，默认 catalog；内容表单会传入当前内容模型）
     */
    public function quickCreate()
    {
        $this->requirePerm('add', '新增');
        $title = trim((string) Request::post('title', ''));
        if ($title === '') {
            Response::json(['code' => 1, 'msg' => '请填写分区名称']);
            return;
        }

        $slug = trim((string) Request::post('slug', ''));
        $slug = SlugHelper::generate($slug !== '' ? $slug : $title);
        // 分类项 slug 与内容同在 node 表且按 slug 路由，需对全表查重
        if ($slug !== '' && DB::table('node')->where('slug', $slug)->exists()) {
            $slug = $slug . '-' . time();
        }

        // 内容模型（存入分类项节点的 mime_type），留空表示不限
        $nodeType = trim((string) Request::post('node_type', ''));

        $catalog = [
            'title'      => $title,
            'slug'       => $slug,
            'node_type'  => $nodeType,
            'pid'        => intval(Request::post('pid', 0)),
            'sort_order' => intval(Request::post('sort_order', 0)),
        ];

        $newId = (int) Catalog::instance()->add($catalog);
        if ($newId <= 0) {
            Response::json(['code' => 1, 'msg' => '创建失败，请稍后重试']);
            return;
        }

        $row = Catalog::instance()->get($newId) ?: [];
        // node 表字段名是 parent_id；前端树沿用 pid
        if ($row && !isset($row['pid'])) {
            $row['pid'] = (int) ($row['parent_id'] ?? 0);
        }
        AdminLog::info(AdminLog::CATEGORY_CONTENT, '新增栏目', '栏目：' . $title . ' #' . $newId);

        Response::json([
            'code'    => 0,
            'msg'     => '创建成功',
            'catalog' => [
                'id'    => $newId,
                'title' => $title,
                'level' => (int) ($row['level'] ?? 1),
                'pid'   => (int) ($row['pid'] ?? 0),
            ],
        ]);
    }

    /**
     * 返回内容表单「分类」卡片的勾选列表 HTML（用于快速新建后原地刷新该卡片）
     *
     * GET: node_type（可选，按内容模型过滤栏目）
     */
    public function catalogOptions()
    {
        $this->requirePerm('view', '查看');
        $nodeType = trim((string) Request::get('node_type', ''));
        // 内容模型过滤在 node 上对应 mime_type
        $conditions = $nodeType !== '' ? ['mime_type' => $nodeType] : [];
        $catalogList = Catalog::instance()->getTreeArray($conditions, ['columns' => ['title', 'level']]);
        $nodeRelations = [];

        ob_start();
        include base_path('app/zapcms/node/views/_catalog_options.php');
        $html = ob_get_clean();

        Response::json(['code' => 0, 'html' => $html]);
    }

    /**
     * 保存栏目名称的其它语言译文
     *
     * 栏目同时存在 node / catalog 两条记录且 id 相同，译文统一按 node 维度存放。
     *
     * @param int $catalogId
     */
    protected function saveCatalogTranslations(int $catalogId): void
    {
        if ($catalogId <= 0 || !Locale::enabled()) {
            return;
        }

        $posted = Request::post('translation', []);
        if (!is_array($posted)) {
            return;
        }

        foreach (Locale::available() as $code) {
            if ($code === Locale::defaultLocale()) {
                continue;
            }
            $row = $posted[$code] ?? [];
            if (!is_array($row)) {
                continue;
            }
            Translator::save(Translator::TYPE_NODE, $catalogId, $code, $row);
        }
    }

    public function remove()
    {
        $this->requirePerm('delete', '删除');
        $catalog = Request::post('catalog',[]);
        $menu = Catalog::instance();
        foreach ($catalog as $id=>$row){
            $menu->remove($id);
            // 清理该栏目的多语言译文
            Translator::deleteAll(Translator::TYPE_NODE, intval($id));
        }
        AdminLog::info(AdminLog::CATEGORY_CONTENT, '删除栏目', '共 ' . count($catalog) . ' 个栏目');
        Response::json(['code'=>0,'msg'=>'分类删除成功']);
    }

    public function form()
    {
        $data['pid'] = intval(Request::get('pid',0));
        $data['cid'] = intval(Request::get('cid',0));
        $this->requirePerm($data['cid'] > 0 ? 'edit' : 'add', $data['cid'] > 0 ? '编辑' : '新增');
        if($data['pid']){
            $data['parent'] = Catalog::instance()->get($data['pid']);
        }

        $data['catalog'] = $data['cid'] == 0 ? [] : Catalog::instance()->get($data['cid']);
        // node 表存的是 parent_id，编辑表单沿用 pid；不映射会导致上级栏目回显成“无”
        if (!empty($data['catalog']) && !isset($data['catalog']['pid'])) {
            $data['catalog']['pid'] = (int) ($data['catalog']['parent_id'] ?? 0);
        }
        // 表单的「内容模型」字段名为 node_type；node 表里实际存的是 mime_type
        // （node_type 恒为 category），不映射会导致 product 栏目回显成默认的 article
        if (!empty($data['catalog'])) {
            $data['catalog']['node_type'] = (string) ($data['catalog']['mime_type'] ?? '');
        }

        // 栏目列表显示样式（node_meta），编辑时回填
        $data['list_style'] = $data['cid'] ? (NodeMeta::get((int) $data['cid'], 'list_style') ?? '') : '';
        $data['list_style_mixed_mode'] = $data['cid'] ? (NodeMeta::get((int) $data['cid'], 'list_style_mixed_mode') ?? 'image') : 'image';
        $data['list_style_mixed_feature'] = $data['cid'] ? (NodeMeta::get((int) $data['cid'], 'list_style_mixed_feature') ?? 'on') : 'on';

        // 已保存的栏目译文（locale => row）
        $data['translations'] = !empty($data['catalog']['id']) && Locale::enabled()
            ? Translator::getAll(Translator::TYPE_NODE, (int) $data['catalog']['id'])
            : [];

        View::render('catalog.form',$data);
    }

    /**
     * 父级下拉的分类搜索（AJAX）：后台栏目表单在分类上万时按需搜索，不再渲染整棵树
     *
     * @return void JSON {options:[{id,title,level,path}]}
     */
    public function options()
    {
        $this->requirePerm('view', '查看');
        $keyword     = trim((string) Request::get('keyword', ''));
        $limit       = min(100, max(1, intval(Request::get('limit', 30))));
        $excludePath = (string) Request::get('exclude_path', '');
        $nodeType    = trim((string) Request::get('node_type', ''));
        $conditions  = $nodeType !== '' ? [['mime_type', $nodeType]] : [];

        $rows = Catalog::instance()->search($keyword, $limit, $conditions, $excludePath);
        $options = [];
        foreach ($rows as $row) {
            $options[] = [
                'id'    => (int) $row['id'],
                'title' => (string) ($row['title'] ?? ''),
                'level' => (int) ($row['level'] ?? 1),
                'path'  => (string) ($row['path'] ?? ''),
            ];
        }
        Response::json(['code' => 0, 'options' => $options]);
    }

    /**
     * 栏目树懒加载：按父级取直接子节点（用于后台"栏目管理"可展开树）。
     *
     * @return void JSON {nodes:[{id,pid,title,icon,slug,link_to,node_type,node_type_title,sort_order,has_children}]}
     */
    public function children()
    {
        $this->requirePerm('view', '查看');
        $parentId = intval(Request::get('parent_id', 0));

        $rows = Catalog::instance()->getChildren($parentId);

        $nodes = [];
        foreach ($rows as $row) {
            $nodes[] = [
                'id'             => (int) $row['id'],
                'pid'            => (int) ($row['parent_id'] ?? $row['pid'] ?? 0),
                'title'          => $row['title'] ?? '',
                'icon'           => $row['icon'] ?? '',
                'slug'           => $row['slug'] ?? '',
                'node_type'      => $row['mime_type'] ?? '',
                'node_type_title'=> NodeType::getTitle($row['mime_type'] ?? ''),
                'sort_order'     => (int) ($row['sort_order'] ?? 0),
                'has_children'   => !empty($row['has_children']),
            ];
        }

        Response::json(['code' => 0, 'nodes' => $nodes, 'total' => count($nodes)]);
    }

    /**
     * 菜单构建器「链接目标」搜索：栏目 + 内容节点一次返回
     *
     * GET: keyword（为空返回初始列表，纯数字时额外按 ID 精确匹配）、node_type（可选，过滤栏目/节点模型）、limit
     * 响应: {code:0, catalogs:[{kind:'catalog',id,title,path_label}],
     *        nodes:[{kind:'node',id,title,path_label}]}
     */
    public function searchLinkTarget()
    {
        $this->requirePerm('view', '查看');
        $keyword  = trim((string) Request::get('keyword', ''));
        $nodeType = trim((string) Request::get('node_type', ''));
        $limit    = min(50, max(1, intval(Request::get('limit', 30))));

        // 栏目（含 node_type 过滤，供「单页」面板使用）；关键词为空时返回按路径排序的初始列表
        $conds = [];
        if ($nodeType !== '') {
            $conds[] = ['mime_type', $nodeType];
        }
        $catalogs = [];
        foreach (Catalog::instance()->search($keyword, $limit, $conds, '', ['node_type']) as $row) {
            $level = max(1, (int) ($row['level'] ?? 1));
            $catalogs[(int) $row['id']] = [
                'kind'       => 'catalog',
                'id'         => (int) $row['id'],
                'title'      => (string) ($row['title'] ?? ''),
                'path_label' => str_repeat('— ', $level - 1) . (string) ($row['title'] ?? ''),
            ];
        }

        // 内容节点：排除分类/标签项，按模型过滤
        $query = DB::table('node')->whereNotIn('node_type', ['category', 'tag']);
        if ($keyword !== '') {
            $query->where('title', 'LIKE', "%{$keyword}%");
        }
        if ($nodeType !== '') {
            $query->where('node_type', $nodeType);
        }
        $nodes = [];
        foreach ($query->orderBy('id', 'DESC')->limit($limit)->get(FETCH_ASSOC) ?: [] as $row) {
            $nodes[(int) $row['id']] = [
                'kind'       => 'node',
                'id'         => (int) $row['id'],
                'title'      => (string) ($row['title'] ?? ''),
                'path_label' => (string) ($row['title'] ?? ''),
            ];
        }

        // 纯数字关键词支持按 ID 精确命中（置顶且不重复）
        if ($keyword !== '' && ctype_digit($keyword)) {
            $targetId = (int) $keyword;
            $catQuery = DB::table('node')->where('id', $targetId)->where('node_type', 'category');
            if ($nodeType !== '') {
                $catQuery->where('mime_type', $nodeType);
            }
            if ($catRow = $catQuery->fetch(FETCH_ASSOC)) {
                $level = max(1, (int) ($catRow['level'] ?? 1));
                $catalogs = [$targetId => [
                    'kind'       => 'catalog',
                    'id'         => $targetId,
                    'title'      => (string) ($catRow['title'] ?? ''),
                    'path_label' => str_repeat('— ', $level - 1) . (string) ($catRow['title'] ?? ''),
                ]] + $catalogs;
            }

            $nodeQuery = DB::table('node')->where('id', $targetId)->whereNotIn('node_type', ['category', 'tag']);
            if ($nodeType !== '') {
                $nodeQuery->where('node_type', $nodeType);
            }
            if ($nodeRow = $nodeQuery->fetch(FETCH_ASSOC)) {
                $nodes = [$targetId => [
                    'kind'       => 'node',
                    'id'         => $targetId,
                    'title'      => (string) ($nodeRow['title'] ?? ''),
                    'path_label' => (string) ($nodeRow['title'] ?? ''),
                ]] + $nodes;
            }
        }

        Response::json([
            'code'     => 0,
            'catalogs' => array_values(array_slice($catalogs, 0, $limit)),
            'nodes'    => array_values(array_slice($nodes, 0, $limit)),
        ]);
    }
}