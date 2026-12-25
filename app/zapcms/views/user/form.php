<?php
/**
 * 用户编辑表单（Modal 片段）
 */
$isNewUser = (int)($user['id'] ?? 0) === 0;
?>
<style>
.u-form-box .form-control, .u-form-box .form-select { border-color: var(--bs-border-color); background-color: var(--bs-body-bg); color: var(--bs-body-color); border-radius: .55rem; }
.u-form-box .form-control:focus, .u-form-box .form-select:focus { border-color: #86b7fe; box-shadow: 0 0 0 .2rem rgba(13,110,253,.1); }
.u-form-box .input-group-text { border-color: var(--bs-border-color); background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); border-radius: .55rem 0 0 .55rem; }
.u-form-box .input-group .form-control { border-top-left-radius: 0; border-bottom-left-radius: 0; }
.u-form-label { font-size: .84rem; font-weight: 600; color: var(--bs-emphasis-color); }
.u-role-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .55rem; }
.u-role-option { position: relative; }
.u-role-option > .form-check-input { position: absolute; top: .75rem; right: .75rem; z-index: 1; }
.u-role-box { display: block; padding: .65rem 2rem .65rem .8rem; border: 1px solid var(--bs-border-color); border-radius: .65rem; background: var(--bs-body-bg); cursor: pointer; transition: all .15s ease; }
.u-role-box:hover { border-color: rgba(13,110,253,.35); }
.u-role-option > .form-check-input:checked + .u-role-box { border-color: rgba(13,110,253,.45); background: rgba(13,110,253,.06); box-shadow: 0 0 0 .15rem rgba(13,110,253,.06); }
.u-role-name { display: block; font-size: .85rem; font-weight: 600; color: var(--bs-body-color); }
.u-role-desc { display: block; font-size: .74rem; color: var(--bs-secondary-color); margin-top: .15rem; line-height: 1.35; }
@media (max-width: 575.98px) { .u-role-grid { grid-template-columns: 1fr; } }
</style>

<form id="userForm" class="u-form-box" onsubmit="return false;">
    <input type="hidden" name="admin_id" value="<?php echo e($user['id'] ?? 0); ?>" />
    <div class="row g-3">
        <div class="col-sm-6">
            <label for="data_username" class="form-label u-form-label">用户名 <span class="text-danger">*</span></label>
            <div class="input-group">
                <span class="input-group-text"><i class="fa fa-user"></i></span>
                <input type="text" class="form-control" id="data_username" name="data[username]"
                       value="<?php echo e($user['username'] ?? ''); ?>"
                       placeholder="3~20位用户名" maxlength="20" required>
            </div>
            <small class="um-field-hint text-muted">长度 3~20 位，不可与现有用户重复</small>
        </div>
        <div class="col-sm-6">
            <label for="data_full_name" class="form-label u-form-label">姓名</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fa fa-id-card"></i></span>
                <input type="text" class="form-control" id="data_full_name" name="data[full_name]"
                       value="<?php echo e($user['full_name'] ?? ''); ?>" placeholder="真实姓名">
            </div>
        </div>
        <div class="col-sm-6">
            <label for="data_email" class="form-label u-form-label">邮箱</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fa fa-envelope"></i></span>
                <input type="email" class="form-control" id="data_email" name="data[email]"
                       value="<?php echo e($user['email'] ?? ''); ?>" placeholder="邮箱地址">
            </div>
        </div>
        <div class="col-sm-6">
            <label for="data_phone_number" class="form-label u-form-label">手机号码</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fa fa-phone"></i></span>
                <input type="text" class="form-control" id="data_phone_number" name="data[phone_number]"
                       value="<?php echo e($user['phone_number'] ?? ''); ?>" placeholder="手机号码">
            </div>
        </div>
        <div class="col-sm-6">
            <label for="data_password" class="form-label u-form-label">登录密码
                <?php if ($isNewUser): ?><span class="text-danger">*</span><?php endif; ?>
            </label>
            <div class="input-group">
                <span class="input-group-text"><i class="fa fa-lock"></i></span>
                <input type="password" class="form-control" id="data_password" name="data[password]"
                       value="" placeholder="<?php echo $isNewUser ? '至少 6 个字符' : '编辑时留空表示不修改密码'; ?>" autocomplete="new-password">
            </div>
            <small class="text-muted">至少 6 个字符<?php echo $isNewUser ? '，新增用户必填' : '；编辑时留空表示不修改密码'; ?></small>
        </div>
        <div class="col-sm-6">
            <label for="data_new_password" class="form-label u-form-label">确认密码</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fa fa-lock"></i></span>
                <input type="password" class="form-control" id="data_new_password" name="data[new_password]"
                       value="" placeholder="再次输入密码" autocomplete="new-password">
            </div>
            <small class="text-muted">填写密码时需与上方密码保持一致</small>
        </div>

        <div class="col-12">
            <label class="form-label u-form-label">分配角色</label>
            <div class="p-3 rounded-3 border" style="border-color: var(--bs-border-color) !important; background: var(--bs-tertiary-bg);">
                <?php if (empty($roles)): ?>
                    <span class="text-muted small">暂无可用角色</span>
                <?php else: ?>
                <div class="u-role-grid">
                    <?php foreach ($roles as $row):
                        $rid = (int)$row['role_id'];
                        $roleInputId = 'roles_' . $rid;
                    ?>
                    <div class="u-role-option">
                        <input class="form-check-input" type="checkbox" name="user_roles[]"
                               value="<?php echo $rid; ?>" id="<?php echo e($roleInputId); ?>"
                               <?php echo in_array($rid, array_map('intval', $user_roles ?? []), true) ? 'checked' : ''; ?>>
                        <label class="u-role-box" for="<?php echo e($roleInputId); ?>">
                            <span class="u-role-name"><?php echo e($row['name']); ?></span>
                            <?php if (!empty($row['description'])): ?>
                            <span class="u-role-desc"><?php echo e($row['description']); ?></span>
                            <?php endif; ?>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-sm-6">
            <label for="data_status" class="form-label u-form-label">账号状态</label>
            <select class="form-select" id="data_status" name="data[status]">
                <?php foreach (\zapcms\models\Admin::getStatus() as $key => $title): ?>
                <option value="<?php echo e($key); ?>" <?php echo $key === ($user['status'] ?? '') ? 'selected' : ''; ?>>
                    <?php echo e($title); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</form>
