<?php
use zap\facades\Url;

IS_AJAX !== true && $this->layout('layouts/common');

$active_tab = in_array($active_tab ?? 'account', ['account', 'security', 'activity', 'tokens'], true)
    ? $active_tab
    : 'account';
?>

<div class="row g-3">
    <div class="col-md-4 col-lg-3">
        <div class="pf-card pf-nav-card">
            <div class="pf-nav-head">账户设置</div>
            <div class="p-2">
                <a class="pf-nav-item <?php echo $active_tab === 'account' ? 'active' : ''; ?>"
                   href="<?php echo e(Url::action('User@profile', ['tab' => 'account'])); ?>">
                    <i class="fa fa-circle-user"></i><span>个人资料</span>
                </a>
                <a class="pf-nav-item <?php echo $active_tab === 'security' ? 'active' : ''; ?>"
                   href="<?php echo e(Url::action('User@profile', ['tab' => 'security'])); ?>">
                    <i class="fa fa-lock"></i><span>安全设置</span>
                </a>
                <a class="pf-nav-item <?php echo $active_tab === 'activity' ? 'active' : ''; ?>"
                   href="<?php echo e(Url::action('User@profile', ['tab' => 'activity'])); ?>">
                    <i class="fa fa-clock-rotate-left"></i><span>操作记录</span>
                </a>
                <a class="pf-nav-item <?php echo $active_tab === 'tokens' ? 'active' : ''; ?>"
                   href="<?php echo e(Url::action('User@profile', ['tab' => 'tokens'])); ?>">
                    <i class="fa fa-key"></i><span>API Token</span>
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-8 col-lg-9">
        <div class="tab-content">

            <?php if ($active_tab === 'account'): ?>
            <div class="tab-pane fade show active">
                <div class="pf-card mb-3">
                    <div class="pf-card-head">
                        <span class="pf-head-icon"><i class="fa fa-portrait"></i></span>
                        <span class="pf-card-title">头像设置</span>
                    </div>
                    <div class="pf-card-body">
                        <div class="d-flex align-items-center gap-4 flex-wrap">
                            <img src="<?php echo !empty($user['avatar_url']) ? e($user['avatar_url']) : base_url('/assets/admin/images/default-avatar.svg'); ?>"
                                 alt="头像" class="rounded-circle pf-avatar" width="88" height="88" id="avatar-preview">
                            <div class="flex-grow-1">
                                <form method="post" enctype="multipart/form-data"
                                      action="<?php echo e(Url::action('User@uploadAvatar')); ?>">
                                    <?php echo csrf_field(); ?>
                                    <div class="d-flex align-items-start gap-2 flex-wrap">
                                        <div>
                                            <input type="file" name="avatar" id="avatar-input"
                                                   accept="image/*" class="form-control form-control-sm pf-file-input">
                                            <small id="avatar-file-name" class="text-muted d-block mt-1"></small>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3">
                                            <i class="fa fa-upload me-1"></i>上传头像
                                        </button>
                                    </div>
                                </form>
                                <small class="text-muted d-block mt-2">支持 JPG / PNG / GIF / WebP 格式，文件大小不超过 2MB</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pf-card">
                    <div class="pf-card-head">
                        <span class="pf-head-icon"><i class="fa fa-id-card"></i></span>
                        <span class="pf-card-title">基本资料</span>
                    </div>
                    <div class="pf-card-body">
                        <form method="post" action="<?php echo e(Url::action('User@updateProfile')); ?>">
                            <?php echo csrf_field(); ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">用户名</label>
                                    <input type="text" class="form-control" value="<?php echo e($user['username'] ?? ''); ?>"
                                           style="background: var(--bs-tertiary-bg); color: var(--bs-secondary-color);" disabled>
                                    <small class="text-muted">用户名不可修改</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">姓名 <span class="text-danger">*</span></label>
                                    <input type="text" name="full_name" class="form-control"
                                           value="<?php echo e($user['full_name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">邮箱</label>
                                    <input type="email" name="email" class="form-control"
                                           value="<?php echo e($user['email'] ?? ''); ?>" placeholder="name@example.com">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">手机号</label>
                                    <input type="text" name="phone_number" class="form-control"
                                           value="<?php echo e($user['phone_number'] ?? ''); ?>" placeholder="手机号码">
                                </div>
                                <div class="col-12 pt-2">
                                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3">
                                        <i class="fa fa-save me-1"></i>保存资料
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($active_tab === 'security'): ?>
            <div class="tab-pane fade show active">
                <div class="pf-card">
                    <div class="pf-card-head">
                        <span class="pf-head-icon"><i class="fa fa-lock"></i></span>
                        <span class="pf-card-title">修改登录密码</span>
                    </div>
                    <div class="pf-card-body">
                        <form method="post" action="<?php echo e(Url::action('User@changePassword')); ?>">
                            <?php echo csrf_field(); ?>
                            <div class="row g-3">
                                <div class="col-md-7">
                                    <label class="form-label fw-semibold small">当前密码</label>
                                    <input type="password" name="old_password" class="form-control"
                                           placeholder="请输入当前密码" autocomplete="current-password" required>
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label fw-semibold small">新密码</label>
                                    <input type="password" name="new_password" class="form-control"
                                           placeholder="至少 6 个字符" minlength="6" autocomplete="new-password" required>
                                    <small class="text-muted">密码长度至少 6 个字符，建议混合字母、数字与符号</small>
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label fw-semibold small">确认新密码</label>
                                    <input type="password" name="confirm_password" class="form-control"
                                           placeholder="再次输入新密码" minlength="6" autocomplete="new-password" required>
                                </div>
                                <div class="col-12 pt-2">
                                    <button type="submit" class="btn btn-primary rounded-pill px-4">
                                        <i class="fa fa-key me-1"></i>更新密码
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($active_tab === 'activity'): ?>
            <div class="tab-pane fade show active">
                <div class="pf-card">
                    <div class="pf-card-head justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <span class="pf-head-icon"><i class="fa fa-clock-rotate-left"></i></span>
                            <span class="pf-card-title">操作记录</span>
                            <span class="pf-count-pill"><?php echo (int)$log_total; ?></span>
                        </div>
                        <small class="text-muted">记录当前账户的关键操作</small>
                    </div>
                    <div class="pf-card-body p-0">
                        <?php if (empty($logs)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="fa fa-inbox fs-2 mb-2 d-block"></i>
                                <p class="mb-0">暂无操作记录</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 pf-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 64px;">#</th>
                                            <th style="width: 150px;">操作</th>
                                            <th>详情</th>
                                            <th class="d-none d-md-table-cell">IP 地址</th>
                                            <th style="width: 160px;">操作时间</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($logs as $i => $log):
                                            $title = (string)($log['title'] ?? '');
                                            $tagClass = 'pf-tag-blue';
                                            if (mb_strpos($title, '登录') !== false) {
                                                $tagClass = 'pf-tag-green';
                                            } elseif (mb_strpos($title, '密码') !== false || mb_strpos($title, '越权') !== false) {
                                                $tagClass = 'pf-tag-amber';
                                            } elseif (mb_strpos($title, '删除') !== false) {
                                                $tagClass = 'pf-tag-red';
                                            } elseif (mb_strpos($title, '退出') !== false) {
                                                $tagClass = 'pf-tag-gray';
                                            }
                                        ?>
                                        <tr>
                                            <td class="text-muted small"><?php echo (($log_page - 1) * 15) + $i + 1; ?></td>
                                            <td><span class="pf-tag <?php echo $tagClass; ?>"><?php echo e($title); ?></span></td>
                                            <td class="small">
                                                <div><?php echo e(!empty($log['content']) ? $log['content'] : '-'); ?></div>
                                                <?php if (!empty($log['request_url'])): ?>
                                                    <code class="text-muted d-block text-truncate" style="font-size: .72rem; max-width: 380px;"><?php echo e($log['request_url']); ?></code>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small text-muted d-none d-md-table-cell"><?php echo e($log['ipaddress'] ?? '-'); ?></td>
                                            <td class="small text-muted"><?php echo e(date('Y-m-d H:i:s', (int)$log['request_time'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <?php if ($log_total_pages > 1): ?>
                            <div class="d-flex justify-content-center p-3 pf-pagination-wrap">
                                <nav aria-label="操作记录分页">
                                    <ul class="pagination pagination-sm mb-0 pf-pagination">
                                        <?php for ($p = 1; $p <= $log_total_pages; $p++):
                                            $url = Url::action('User@profile', ['tab' => 'activity', 'page' => $p]);
                                        ?>
                                            <li class="page-item<?php echo $p === $log_page ? ' active' : ''; ?>">
                                                <a class="page-link" href="<?php echo e($url); ?>"><?php echo (int)$p; ?></a>
                                            </li>
                                        <?php endfor; ?>
                                    </ul>
                                </nav>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($active_tab === 'tokens'): ?>
            <div class="tab-pane fade show active">
                <?php if (!empty($new_api_token)): ?>
                <div class="pf-card mb-3">
                    <div class="pf-card-body pf-token-success">
                        <div class="fw-semibold mb-2 text-success"><i class="fa fa-check me-2"></i>Token 创建成功</div>
                        <p class="text-muted small mb-2">请立即复制保存，此明文仅显示这一次，离开页面后无法再次查看。</p>
                        <div class="input-group">
                            <input type="text" class="form-control font-monospace pf-token-input" id="api-token-plaintext"
                                   value="<?php echo e($new_api_token); ?>" readonly>
                            <button class="btn btn-outline-secondary pf-token-copy" type="button" id="api-token-copy-btn">
                                <i class="fa fa-copy me-1"></i>复制
                            </button>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!($api_tokens_ready ?? false)): ?>
                    <div class="alert alert-warning rounded-4 mb-0">
                        api_tokens 表未创建，请检查数据库安装状态：<code>php console zapcms:Install</code>
                    </div>
                <?php else: ?>
                    <div class="pf-card mb-3">
                        <div class="pf-card-head">
                            <span class="pf-head-icon"><i class="fa fa-key"></i></span>
                            <span class="pf-card-title">创建 API Token</span>
                        </div>
                        <div class="pf-card-body">
                            <p class="text-muted small mb-3">
                                Token 等同于当前账户的 API 访问凭证，权限与你的账户一致。调用时放入请求头
                                <code>Authorization: Bearer &lt;token&gt;</code>，例如 <code>GET /api/admin/node/list</code>。
                            </p>
                            <form method="post" action="<?php echo e(Url::action('User@createApiToken')); ?>"
                                  class="pf-token-create-box d-flex gap-3 align-items-end flex-wrap">
                                <?php echo csrf_field(); ?>
                                <div>
                                    <label class="form-label fw-semibold small">有效期</label>
                                    <select name="ttl" class="form-select" style="min-width: 160px;">
                                        <option value="1">1 天</option>
                                        <option value="7">7 天</option>
                                        <option value="30" selected>30 天</option>
                                        <option value="0">永不过期</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary rounded-pill px-3">
                                    <i class="fa fa-key me-1"></i>创建 Token
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="pf-card">
                        <div class="pf-card-head justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <span class="pf-head-icon"><i class="fa fa-shield-halved"></i></span>
                                <span class="pf-card-title">已创建的 Token</span>
                                <span class="pf-count-pill"><?php echo count($api_tokens); ?></span>
                            </div>
                        </div>
                        <div class="pf-card-body p-0">
                            <?php if (empty($api_tokens)): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="fa fa-inbox fs-2 mb-2 d-block"></i>
                                    <p class="mb-0">暂无 Token，可在上方创建</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0 pf-table">
                                        <thead>
                                            <tr>
                                                <th>Token 标识</th>
                                                <th class="d-none d-md-table-cell">创建时间</th>
                                                <th>过期状态</th>
                                                <th class="d-none d-lg-table-cell">最近使用</th>
                                                <th class="text-end" style="width: 96px;">操作</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($api_tokens as $t): ?>
                                            <?php $exp = (int)$t['expires_at']; ?>
                                            <tr>
                                                <td><code class="pf-token-hash">#<?php echo (int)$t['id']; ?> · <?php echo e(substr($t['token_hash'], 0, 10)); ?>…</code></td>
                                                <td class="small text-muted d-none d-md-table-cell"><?php echo e(date('Y-m-d H:i', (int)$t['created_at'])); ?></td>
                                                <td>
                                                    <?php if ($exp === 0): ?>
                                                        <span class="pf-soft-pill pf-soft-blue">永不过期</span>
                                                    <?php elseif ($exp < time()): ?>
                                                        <div class="pf-soft-pill pf-soft-red">已过期</div>
                                                        <div class="small text-muted mt-1"><?php echo e(date('Y-m-d H:i', $exp)); ?></div>
                                                    <?php else: ?>
                                                        <div class="pf-soft-pill pf-soft-green">有效</div>
                                                        <div class="small text-muted mt-1"><?php echo e(date('Y-m-d', $exp)); ?> 到期</div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="small text-muted d-none d-lg-table-cell">
                                                    <?php echo !empty($t['last_used_at']) ? e(date('Y-m-d H:i', (int)$t['last_used_at'])) : '从未使用'; ?>
                                                </td>
                                                <td class="text-end">
                                                    <form method="post" action="<?php echo e(Url::action('User@revokeApiToken')); ?>"
                                                          class="revoke-token-form d-inline">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="id" value="<?php echo (int)$t['id']; ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                                                            <i class="fa fa-ban me-1"></i>吊销
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<style>
.app-main > .app-content-header { padding: 1rem 1rem .75rem !important; border-bottom: 0 !important; margin-bottom: 0 !important; background: transparent !important; }
.app-main > .app-content-header h1 { font-weight: 600; font-size: 1.12rem !important; color: var(--bs-emphasis-color); }
.app-main > .app-content-header .page-subtitle { font-size: .8rem; color: var(--bs-secondary-color); }
.app-main > .app-content-header .breadcrumb { font-size: .78rem; margin-bottom: 0; }
.app-main > .app-content-header .breadcrumb a { color: var(--bs-secondary-color); text-decoration: none; }
.app-main > .app-content-header .breadcrumb a:hover { color: #0d6efd; }
.app-main > .app-content-header .breadcrumb-item.active { color: var(--bs-secondary-color); }
#zContent { padding-top: 0 !important; padding-left: 1rem !important; padding-right: 1rem !important; }

.pf-card { border: 1px solid var(--bs-border-color); border-radius: .85rem; box-shadow: 0 2px 10px rgba(15,23,42,.035); background: var(--bs-body-bg); overflow: hidden; }
.pf-nav-card { position: sticky; top: 1rem; }
.pf-nav-head { padding: .9rem 1.1rem .6rem; font-size: .8rem; font-weight: 600; color: var(--bs-secondary-color); }
.pf-nav-item { display: flex; align-items: center; gap: .65rem; margin: .15rem 0; padding: .65rem .85rem; border-radius: .6rem; color: var(--bs-body-color); text-decoration: none; font-size: .88rem; transition: background-color .15s ease, color .15s ease; }
.pf-nav-item i { width: 18px; text-align: center; color: var(--bs-secondary-color); }
.pf-nav-item:hover { background: var(--bs-tertiary-bg); color: #0d6efd; }
.pf-nav-item.active { background: rgba(13,110,253,.1); color: #0d6efd; font-weight: 600; box-shadow: inset 3px 0 0 #0d6efd; }
.pf-nav-item.active i { color: #0d6efd; }
.pf-card-head { display: flex; align-items: center; gap: .6rem; padding: .9rem 1.15rem; border-bottom: 1px solid var(--bs-border-color); }
.pf-head-icon { width: 32px; height: 32px; border-radius: .55rem; background: rgba(13,110,253,.1); color: #0d6efd; display: inline-flex; align-items: center; justify-content: center; font-size: .92rem; flex-shrink: 0; }
.pf-card-title { font-size: .95rem; font-weight: 600; color: var(--bs-emphasis-color); }
.pf-count-pill { padding: .1rem .52rem; border-radius: 999px; background: rgba(13,110,253,.1); color: #0d6efd; font-size: .75rem; font-weight: 600; }
.pf-card-body { padding: 1.15rem; background: var(--bs-body-bg); color: var(--bs-body-color); }
.pf-card-body.p-0 { padding: 0 !important; }
.pf-card .form-control, .pf-card .form-select { border-radius: .55rem; border-color: var(--bs-border-color); background-color: var(--bs-body-bg); color: var(--bs-body-color); }
.pf-card .form-control:focus, .pf-card .form-select:focus { border-color: #86b7fe; box-shadow: 0 0 0 .2rem rgba(13,110,253,.1); }
.pf-file-input { background: var(--bs-body-bg) !important; max-width: 240px; }
.pf-avatar { object-fit: cover; border: 2px solid var(--bs-border-color); background: var(--bs-tertiary-bg); }
.pf-table { --bs-table-bg: transparent; color: var(--bs-body-color); }
.pf-table > :not(caption) > * > * { padding: .7rem .85rem; border-color: var(--bs-border-color); }
.pf-table > tbody > tr:first-child > * { border-top: 0; }
.pf-table thead th { background-color: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .8rem; font-weight: 500; border-bottom: 1px solid var(--bs-border-color); }
.pf-tag { display: inline-block; padding: .22rem .6rem; border-radius: 999px; font-size: .75rem; font-weight: 500; white-space: nowrap; }
.pf-tag-blue { background: rgba(13,110,253,.1); color: #0d6efd; }
.pf-tag-green { background: rgba(25,135,84,.1); color: #198754; }
.pf-tag-amber { background: rgba(217,119,6,.12); color: #b45309; }
.pf-tag-red { background: rgba(220,53,69,.1); color: #dc3545; }
.pf-tag-gray { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); }
.pf-pagination .page-item .page-link { border-radius: 999px; border: 0; margin: 0 .15rem; min-width: 30px; text-align: center; color: var(--bs-body-color); background: transparent; }
.pf-pagination .page-item .page-link:hover { background: var(--bs-tertiary-bg); color: #0d6efd; }
.pf-pagination .page-item.active .page-link { background: #0d6efd; color: #fff; }
.pf-token-success { border-left: 4px solid #198754; }
.pf-token-input { background: var(--bs-tertiary-bg); color: var(--bs-body-color); border-radius: 999px 0 0 999px !important; }
.pf-token-copy { border-radius: 0 999px 999px 0 !important; }
.pf-token-create-box { padding: .9rem; border-radius: .75rem; background: var(--bs-tertiary-bg); border: 1px solid var(--bs-border-color); }
.pf-token-hash { font-size: .8rem; color: var(--bs-body-color); }
.pf-soft-pill { display: inline-block; padding: .2rem .58rem; border-radius: 999px; font-size: .75rem; font-weight: 500; }
.pf-soft-blue { background: rgba(13,110,253,.1); color: #0d6efd; }
.pf-soft-green { background: rgba(25,135,84,.1); color: #198754; }
.pf-soft-red { background: rgba(220,53,69,.1); color: #dc3545; }
[data-bs-theme="dark"] .pf-nav-item.active, [data-bs-theme="dark"] .pf-count-pill, [data-bs-theme="dark"] .pf-tag-blue, [data-bs-theme="dark"] .pf-soft-blue { color: #6ea8fe; }
[data-bs-theme="dark"] .pf-tag-green, [data-bs-theme="dark"] .pf-soft-green { color: #6ee7a0; }
[data-bs-theme="dark"] .pf-tag-amber { color: #fcd34d; }
[data-bs-theme="dark"] .pf-tag-red, [data-bs-theme="dark"] .pf-soft-red { color: #f98b8b; }
</style>

<script>
(function () {
    var $avatarInput = $('#avatar-input');
    if ($avatarInput.length) {
        $avatarInput.off('change.pfAvatar').on('change.pfAvatar', function () {
            var name = (this.files && this.files[0]) ? this.files[0].name : '';
            $('#avatar-file-name').text(name ? '已选择：' + name : '');
        });
    }

    var $copyBtn = $('#api-token-copy-btn');
    if ($copyBtn.length) {
        $copyBtn.off('click.pfCopy').on('click.pfCopy', function () {
            var btn = this;
            var input = document.getElementById('api-token-plaintext');
            if (!input) { return; }
            var done = function () {
                btn.innerHTML = '<i class="fa fa-check me-1"></i>已复制';
                setTimeout(function () { btn.innerHTML = '<i class="fa fa-copy me-1"></i>复制'; }, 1500);
            };
            var fallback = function () {
                input.select();
                try { document.execCommand('copy'); } catch (e) {}
                done();
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(input.value).then(done, fallback);
            } else {
                fallback();
            }
        });
    }

    $(document).off('submit.pfRevokeToken', '.revoke-token-form')
        .on('submit.pfRevokeToken', '.revoke-token-form', function (e) {
            e.preventDefault();
            var formEl = this;
            Swal.fire({
                title: '确定吊销该 Token？',
                text: '使用它的客户端将立即失效，且此操作不可恢复。',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: '确定吊销',
                cancelButtonText: '取消',
                confirmButtonColor: '#dc3545',
                reverseButtons: true
            }).then(function (r) {
                if (r.isConfirmed) {
                    HTMLFormElement.prototype.submit.call(formEl);
                }
            });
        });
})();
</script>
