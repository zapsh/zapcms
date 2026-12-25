<?php

namespace zapcms\controllers;

use zapcms\controllers\AdminController;
use zapcms\auth\RBAC;
use zapcms\models\AdminLog;
use zapcms\services\AdminMenu;
use zap\DB;
use zap\facades\Url;
use zap\http\Request;
use zap\http\Response;
use zap\view\View;

/*
 * 栏目
 */
class AdminMenuController extends AdminController
{
    /** 后台菜单直接决定 RBAC 路由映射，写操作仅允许超管 */
    protected string $permKey = 'admin_menu_5';

    function index(){
        $data = [];
        $data['menu'] = AdminMenu::instance();
        $data['is_super_admin'] = app()->rbac->isSuperAdmin();
        $data['page_title'] = '系统菜单设置';
        $data['page_subtitle'] = '维护后台左侧菜单结构、图标、链接与权限匹配规则';
        $data['breadcrumbs'] = [
            ['title' => '控制台', 'url' => Url::action('Index')],
            ['title' => '系统菜单设置'],
        ];
        View::render("admin_menu.index",$data);
    }

    public function save()
    {
        $this->requireSuperAdmin();
        $catalog = Request::post('admin_menu',[]);
        $allowed = ['title', 'pid', 'path', 'level', 'icon', 'link_to', 'link_target', 'link_type',
            'active_rule', 'show_position', 'sort_order', 'i18n_key', 'updated_at'];
        foreach ($catalog as $id=>$row){
            if (!is_array($row)) {
                continue;
            }
            $data = array_intersect_key($row, array_flip($allowed));
            if (empty($data)) {
                continue;
            }
            DB::update('admin_menu', $data, ['id' => (int)$id]);
        }
        // 菜单变动 → 失效 active_rule 映射缓存（guard 路由鉴权依赖）
        RBAC::invalidateMenuRules();
        Response::json(['code'=>0,'msg'=>'保存成功']);
    }

    public function saveAdminMenu(){
        if(Request::isPost()){
            $this->requireSuperAdmin();
            $data = Request::post('zap_data',[]);
            $menu_id = intval(Request::post('menu_id'));
            $data['icon'] = $data['icon'] ?? 'fa fa-circle-notch';
            $data['show_position'] = join(',', $data['show_position'] ?? []);

            // 校验：菜单名称必填
            if (empty(trim((string)($data['title'] ?? '')))) {
                Response::json(['code' => 1, 'msg' => '请填写菜单名称']);
                return;
            }

            // 校验：上级菜单合法性
            $pid = intval($data['pid'] ?? 0);
            if ($pid > 0) {
                if ($menu_id && $pid === $menu_id) {
                    Response::json(['code' => 1, 'msg' => '上级菜单不能选择自身']);
                    return;
                }
                $parent = AdminMenu::instance()->get($pid);
                if (empty($parent)) {
                    Response::json(['code' => 1, 'msg' => '所选上级菜单不存在']);
                    return;
                }
                if ($menu_id) {
                    $me = AdminMenu::instance()->get($menu_id);
                    if ($me && \zap\util\Str::startsWith($parent['path'], $me['path'])) {
                        Response::json(['code' => 1, 'msg' => '上级菜单不能是自身的子菜单']);
                        return;
                    }
                }
            }

            if($menu_id){
                AdminMenu::instance()->update($data,$menu_id);
            }else{
                // add() 只接收 $data，父级 id 由 $data['pid'] 提供
                AdminMenu::instance()->add($data);
            }

            AdminLog::info(
                AdminLog::CATEGORY_SYSTEM,
                $menu_id ? '编辑后台菜单' : '新增后台菜单',
                '菜单：' . ($data['title'] ?? '') . ($menu_id ? ' #' . $menu_id : '')
            );

            // 菜单变动 → 失效 active_rule 映射缓存（guard 路由鉴权依赖）
            RBAC::invalidateMenuRules();
            Response::json(['code'=>0,'msg'=>'保存成功']);
        }
    }

    public function remove()
    {
        $this->requireSuperAdmin();
        $catalog = Request::post('admin_menu',[]);
        $menu = AdminMenu::instance();
        foreach ($catalog as $id=>$row){
            $menu->remove($id);
        }
        AdminLog::info(AdminLog::CATEGORY_SYSTEM, '删除后台菜单', '共 ' . count($catalog) . ' 个菜单');
        // 菜单变动 → 失效 active_rule 映射缓存（guard 路由鉴权依赖）
        RBAC::invalidateMenuRules();
        Response::json(['code'=>0,'msg'=>'系统菜单删除成功']);
    }

    public function form()
    {
        $this->requireSuperAdmin();

        $data['pid'] = intval(Request::get('pid',0));
        $data['id'] = intval(Request::get('id',0));
        if($data['pid']){
            $data['parent'] = AdminMenu::instance()->get($data['pid']);
        }
        if($data['id']){
            $data['menu'] = AdminMenu::instance()->get($data['id']);
        }

        $data['menu'] = $data['menu'] ?? [];
        View::render('admin_menu.form',$data);
    }

}