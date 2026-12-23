<?php
require_once APP_ROOT . '/app/Views/layouts/header.php';

$filters = $filters ?? ['q' => '', 'status' => '', 'role_id' => 0];
$pagination = $pagination ?? ['page' => 1, 'per_page' => 20, 'total' => count($users ?? []), 'total_pages' => 1];
$summary = $summary ?? ['total' => 0, 'active' => 0, 'suspended' => 0, 'admins_active' => 0];
$currentUserId = \App\Core\Auth::id();
$currentIsAdmin = \App\Core\Auth::isAdmin();

function users_page_url(array $overrides = []): string {
    $params = $_GET ?? [];
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    unset($params['url']); // front controller param
    unset($params['ajax']);
    $qs = http_build_query($params);
    return APP_URL . '/admin/users' . ($qs ? ('?' . $qs) : '');
}
?>

<style>
.users-page { padding: 1.1rem 1.1rem 2.2rem; }
.users-page * { box-sizing: border-box; }
.users-hero {
    position: relative; isolation: isolate; overflow: hidden;
    border-radius: 20px; padding: clamp(1.4rem, 2.4vw + 1rem, 2.2rem);
    margin-bottom: 1.1rem; color: #effaf5;
    background: linear-gradient(120deg, #093f37 0%, #0d6658 64%, #147b6a 100%);
    box-shadow: 0 18px 40px rgba(9,63,55,.22);
    display: flex; align-items: center; justify-content: space-between; gap: 1.4rem; flex-wrap: wrap;
}
.users-hero::after {
    content: ''; position: absolute; inset: 0; z-index: -1; opacity: .42;
    background-image: radial-gradient(circle at 92% 18%, rgba(255,255,255,.22) 0 2px, transparent 3px);
    background-size: 18px 18px;
}
.users-hero::before {
    content: ''; position: absolute; z-index: -1; top: -30%; left: -8%; width: 18rem; height: 18rem;
    border-radius: 50%; background: radial-gradient(circle, rgba(200,148,63,.22), transparent 65%); filter: blur(20px);
}
.users-hero__left { flex: 1 1 22rem; min-width: 17rem; }
.users-hero .eyebrow {
    display: inline-flex; align-items: center; gap: .5rem;
    color: #c6eadf; font-size: .74rem; font-weight: 800; letter-spacing: .08em;
    margin-bottom: .65rem;
}
.users-hero .eyebrow i { color: #f3ca78; font-size: .95rem; }
.users-hero h1 {
    color: #fff; font-weight: 900; letter-spacing: -.02em;
    font-size: clamp(1.55rem, 2.2vw + .8rem, 2.3rem);
    line-height: 1.25; margin: 0 0 .6rem;
}
.users-hero h1 .accent { color: #f3ca78; }
.users-hero p { color: rgba(255,255,255,.78); max-width: 40rem; font-size: .92rem; line-height: 1.8; margin: 0 0 1rem; }
.users-hero__cta {
    display: inline-flex; align-items: center; gap: .55rem;
    background: linear-gradient(90deg, #f3ca78, #c8943f);
    color: #3a2a06; font-weight: 800; border-radius: 12px; padding: .72rem 1.1rem;
    text-decoration: none; border: 0; cursor: pointer; box-shadow: 0 12px 28px rgba(200,148,63,.32);
    transition: transform .18s ease; font-family: inherit; font-size: .9rem;
}
.users-hero__cta:hover { transform: translateY(-2px); color:#3a2a06; }
.users-hero__stats { display: flex; gap: .65rem; flex-wrap: wrap; flex: 0 0 auto; }
.uh-stat {
    min-width: 6.8rem; padding: .85rem .9rem; border-radius: 16px;
    border: 1px solid rgba(255,255,255,.18); background: rgba(255,255,255,.10);
    backdrop-filter: blur(10px);
}
.uh-stat i { color: #f3ca78; font-size: .8rem; display: block; margin-bottom: .35rem; }
.uh-stat strong { display: block; color: #fff; font-weight: 900; font-size: 1.55rem; line-height: 1; letter-spacing: -.02em; }
.uh-stat span { font-size: .7rem; color: rgba(255,255,255,.72); display: block; margin-top: .35rem; }
.uh-stat--mint i { color: #8ce3c1; }
.uh-stat--rose i { color: #fca5a5; }
.users-panel {
    background: #fff; border: 1px solid #e2eee8; border-radius: 18px;
    box-shadow: 0 6px 22px rgba(22,48,43,.06); overflow: hidden;
}
.users-panel__header {
    display:flex; align-items:center; justify-content:space-between; gap:1rem;
    padding:.85rem 1.1rem; border-bottom:1px solid #eef4f0; background:linear-gradient(180deg,#fff,#fbfdfc);
}
.users-panel__title { color:#16302b; font-weight:800; font-size:.98rem; display:flex; align-items:center; gap:.5rem; }
.users-panel__title i { color:#c8943f; }
.users-panel__sub { font-size:.74rem; color:#6f817b; display:block; margin-top:.2rem; font-weight:600; }
.users-counter { display:inline-flex; align-items:center; gap:.55rem; background:#f4f9f6; border:1px solid #e2eee8; border-radius:999px; padding:.35rem .8rem; font-size:.74rem; font-weight:800; color:#0d5e52; }
.users-counter strong { color:#093f37; font-weight:900; }
.users-filter { padding: .9rem 1rem; border-bottom:1px solid #eef4f0; background:#fbfdfc; }
.users-filter__grid { display:grid; grid-template-columns:minmax(220px,2fr) minmax(150px,1fr) minmax(150px,1fr) auto; gap:10px; align-items:end; }
@media (max-width: 900px){ .users-filter__grid { grid-template-columns:1fr; } .users-hero__stats{width:100%;} }
</style>

<div class="users-page">
    <div class="users-hero">
        <div class="users-hero__left">
            <div class="eyebrow"><i class="fas fa-shield-alt"></i> إدارة الوصول والصلاحيات</div>
            <h1>إدارة <span class="accent">المستخدمين</span></h1>
            <p>إدارة حسابات الدخول والأدوار والحالة التشغيلية للمستخدمين ضمن هوية نظام الأداء المؤسسي، مع ضوابط أمان لحماية حسابات المدير.</p>
            <a href="<?php echo APP_URL; ?>/admin/users/create" class="users-hero__cta">
                <i class="fas fa-user-plus"></i> إضافة مستخدم جديد
            </a>
        </div>
        <div class="users-hero__stats">
            <div class="uh-stat">
                <i class="fas fa-users"></i>
                <strong><?php echo (int)$summary['total']; ?></strong>
                <span>إجمالي المستخدمين</span>
            </div>
            <div class="uh-stat uh-stat--mint">
                <i class="fas fa-user-check"></i>
                <strong><?php echo (int)$summary['active']; ?></strong>
                <span>نشط</span>
            </div>
            <div class="uh-stat uh-stat--rose">
                <i class="fas fa-user-slash"></i>
                <strong><?php echo (int)$summary['suspended']; ?></strong>
                <span>معلّق</span>
            </div>
            <div class="uh-stat">
                <i class="fas fa-crown"></i>
                <strong><?php echo (int)$summary['admins_active']; ?></strong>
                <span>مدراء نشطون</span>
            </div>
        </div>
    </div>

    <div class="users-panel">
        <div class="users-panel__header">
            <div>
                <div class="users-panel__title"><i class="fas fa-users-cog"></i> قائمة المستخدمين</div>
                <span class="users-panel__sub">عرض الصلاحيات والأدوار وحالة كل حساب</span>
            </div>
            <div class="users-counter">
                <span>المعروض</span>
                <strong id="users-visible-count"><?php echo count($users ?? []); ?></strong>
                <span>من <?php echo (int)$pagination['total']; ?></span>
            </div>
        </div>

        <form method="GET" action="<?php echo APP_URL; ?>/admin/users" class="users-filter" id="users-filter-form">
            <div class="users-filter__grid">
                <div>
                    <label class="form-label" for="users-q">بحث</label>
                    <input id="users-q" type="text" name="q" class="form-control" value="<?php echo htmlspecialchars((string)($filters['q'] ?? '')); ?>" placeholder="ابحث بالاسم أو البريد أو اسم الموظف..." autocomplete="off">
                </div>
                <div>
                    <label class="form-label" for="users-status">الحالة</label>
                    <select id="users-status" name="status" class="form-select">
                        <option value="">كل الحالات</option>
                        <option value="active" <?php echo (($filters['status'] ?? '') === 'active') ? 'selected' : ''; ?>>نشط</option>
                        <option value="suspended" <?php echo (($filters['status'] ?? '') === 'suspended') ? 'selected' : ''; ?>>معلّق</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="users-role">الدور</label>
                    <select id="users-role" name="role_id" class="form-select">
                        <option value="0">كل الأدوار</option>
                        <?php foreach (($roles ?? []) as $role): ?>
                            <option value="<?php echo (int)$role->id; ?>" <?php echo ((int)($filters['role_id'] ?? 0) === (int)$role->id) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($role->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> بحث</button>
                    <a href="<?php echo APP_URL; ?>/admin/users" class="btn btn-secondary" id="users-clear-btn">مسح</a>
                </div>
            </div>
        </form>

        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin:0;padding:10px 14px;color:#6b7280;font-size:.85rem;flex-wrap:wrap;">
            <?php if (($filters['q'] ?? '') !== '' || ($filters['status'] ?? '') !== '' || (int)($filters['role_id'] ?? 0) > 0): ?>
            <div><span style="color:#92400e;font-weight:700;">يوجد فلتر نشط</span></div>
            <?php else: ?>
            <div></div>
            <?php endif; ?>
            <div id="users-live-status" style="font-size:.8rem;color:#0d5e52;display:none;">جاري التحديث...</div>
        </div>

<div id="users-live-region">
<div class="table-responsive">
    <table class="data-table">
        <thead>
            <tr>
                <th>المستخدم</th>
                <th>الموظف المرتبط</th>
                <th>الدور</th>
                <th>الحالة</th>
                <th>آخر دخول</th>
                <th>الإجراءات</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($users)): ?>
                <?php foreach ($users as $user): ?>
                    <?php
                        $isSelf = ((int)$user->id === (int)$currentUserId);
                        $roleName = (string)($user->role_name ?? '');
                        $isAdminUser = ($roleName === 'Admin');
                        $status = (string)($user->status ?? '');
                        $statusLabel = $status === 'active' ? 'نشط' : ($status === 'suspended' ? 'معلّق' : $status);
                        $statusStyle = $status === 'active'
                            ? 'background:#dcfce7;color:#166534;border:1px solid #86efac;'
                            : 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;';
                        $roleStyle = $isAdminUser
                            ? 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d;'
                            : 'background:#eef2ff;color:#3730a3;border:1px solid #c7d2fe;';
                    ?>
                    <tr>
                        <td>
                            <div style="font-weight:700;"><?php echo htmlspecialchars($user->username); ?></div>
                            <div style="color:#6b7280;font-size:.85rem;direction:ltr;text-align:right;"><?php echo htmlspecialchars($user->email); ?></div>
                            <?php if ($isSelf): ?>
                                <span style="display:inline-block;margin-top:4px;font-size:.75rem;padding:2px 8px;border-radius:999px;background:#e0f2fe;color:#075985;">حسابك الحالي</span>
                            <?php endif; ?>
                            <?php if (!empty($user->must_change_password)): ?>
                                <span style="display:inline-block;margin-top:4px;font-size:.75rem;padding:2px 8px;border-radius:999px;background:#fff7ed;color:#9a3412;border:1px solid #fed7aa;">يلزم تغيير كلمة المرور</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($user->employee_name ?? '—'); ?></td>
                        <td>
                            <span style="display:inline-block;padding:4px 10px;border-radius:999px;font-size:.82rem;font-weight:600;<?php echo $roleStyle; ?>">
                                <?php echo htmlspecialchars($roleName !== '' ? $roleName : 'بدون دور'); ?>
                            </span>
                        </td>
                        <td>
                            <span style="display:inline-block;padding:4px 10px;border-radius:999px;font-size:.82rem;font-weight:700;<?php echo $statusStyle; ?>">
                                <?php echo htmlspecialchars($statusLabel); ?>
                            </span>
                        </td>
                        <td style="white-space:nowrap;">
                            <?php if (!empty($user->last_login_at)): ?>
                                <span title="<?php echo htmlspecialchars($user->last_login_at); ?>"><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($user->last_login_at))); ?></span>
                            <?php else: ?>
                                <span style="color:#9ca3af;">لم يسجل دخولًا بعد</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-buttons" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                <a href="<?php echo APP_URL; ?>/admin/users/edit/<?php echo (int)$user->id; ?>" class="btn-action btn-edit" title="تعديل بيانات المستخدم">
                                    <i class="fas fa-pencil-alt"></i>
                                </a>
                                <button class="btn-action btn-edit js-edit-user-role"
                                        data-user-id="<?php echo (int)$user->id; ?>"
                                        data-username="<?php echo htmlspecialchars($user->username); ?>"
                                        data-current-role-id="<?php echo (int)($user->role_id ?? 0); ?>"
                                        title="تغيير الدور">
                                    <i class="fas fa-user-tag"></i>
                                </button>
                                <button class="btn-action btn-warning js-reset-password"
                                        data-user-id="<?php echo (int)$user->id; ?>"
                                        data-username="<?php echo htmlspecialchars($user->username); ?>"
                                        title="إعادة تعيين كلمة المرور">
                                    <i class="fas fa-key"></i>
                                </button>
                                <button class="btn-action btn-view js-force-logout"
                                        data-user-id="<?php echo (int)$user->id; ?>"
                                        data-username="<?php echo htmlspecialchars($user->username); ?>"
                                        title="إنهاء الجلسات (Force logout)">
                                    <i class="fas fa-sign-out-alt"></i>
                                </button>
                                <?php if ($status === 'active'): ?>
                                    <button class="btn-action btn-delete js-toggle-status"
                                            data-user-id="<?php echo (int)$user->id; ?>"
                                            data-username="<?php echo htmlspecialchars($user->username); ?>"
                                            title="تعليق المستخدم">
                                        <i class="fas fa-user-slash"></i>
                                    </button>
                                <?php else: ?>
                                    <button class="btn-action btn-view js-toggle-status"
                                            data-user-id="<?php echo (int)$user->id; ?>"
                                            data-username="<?php echo htmlspecialchars($user->username); ?>"
                                            title="تفعيل المستخدم">
                                        <i class="fas fa-user-check"></i>
                                    </button>
                                <?php endif; ?>
                                <button class="btn-action btn-danger js-delete-user"
                                        data-user-id="<?php echo (int)$user->id; ?>"
                                        data-username="<?php echo htmlspecialchars($user->username); ?>"
                                        title="حذف المستخدم">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                            <?php if ($isAdminUser && !$currentIsAdmin): ?>
                                <div style="margin-top:4px;font-size:.75rem;color:#92400e;">حساب مدير نظام (مقيّد)</div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center;padding:24px;color:#6b7280;">
                        لا توجد نتائج مطابقة.
                        <a href="<?php echo APP_URL; ?>/admin/users" style="margin-right:8px;">مسح الفلاتر</a>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if (($pagination['total_pages'] ?? 1) > 1): ?>
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:14px;flex-wrap:wrap;border-top:1px solid #eef4f0;">
        <div style="color:#6b7280;font-size:.9rem;">صفحة <?php echo (int)$pagination['page']; ?> من <?php echo (int)$pagination['total_pages']; ?></div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <?php $p = (int)$pagination['page']; $tp = (int)$pagination['total_pages']; ?>
            <a class="btn btn-secondary <?php echo $p <= 1 ? 'disabled' : ''; ?>" href="<?php echo $p > 1 ? htmlspecialchars(users_page_url(['page' => $p - 1])) : '#'; ?>">السابق</a>
            <?php for ($i = max(1, $p - 2); $i <= min($tp, $p + 2); $i++): ?>
                <a class="btn <?php echo $i === $p ? 'btn-primary' : 'btn-secondary'; ?>" href="<?php echo htmlspecialchars(users_page_url(['page' => $i])); ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
            <a class="btn btn-secondary <?php echo $p >= $tp ? 'disabled' : ''; ?>" href="<?php echo $p < $tp ? htmlspecialchars(users_page_url(['page' => $p + 1])) : '#'; ?>">التالي</a>
        </div>
    </div>
<?php endif; ?>
</div><!-- /#users-live-region -->
    </div><!-- /.users-panel -->
</div><!-- /.users-page -->

<div class="modal fade" id="editUserRoleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?php echo APP_URL; ?>/admin/users/update-role" method="POST" id="editUserRoleForm">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">تغيير دور المستخدم: <span id="username-placeholder"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="user_id" id="edit-user-id">
                    <div class="form-group">
                        <label for="edit-role-id" class="form-label">الدور الجديد</label>
                        <select class="form-select" id="edit-role-id" name="role_id" required>
                            <option value="">-- اختر دورًا --</option>
                            <?php foreach (($roles ?? []) as $role): ?>
                                <option value="<?php echo (int)$role->id; ?>"><?php echo htmlspecialchars($role->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="margin-top:10px;color:#6b7280;font-size:.85rem;">
                        ملاحظة: إسناد/سحب دور Admin النظامي مقصور على مدير النظام (Super Admin).
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary">حفظ التغيير</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('users-filter-form');
    var region = document.getElementById('users-live-region');
    var statusEl = document.getElementById('users-live-status');
    var qInput = document.getElementById('users-q');
    if (!form || !region) return;

    var timer = null;
    var inflight = null;

    function setBusy(busy) {
        if (!statusEl) return;
        statusEl.style.display = busy ? 'inline' : 'none';
        statusEl.textContent = busy ? 'جاري التحديث...' : '';
    }

    function buildUrl(pageReset) {
        var params = new URLSearchParams(new FormData(form));
        if (pageReset) params.set('page', '1');
        // remove empty/defaults
        if (!params.get('q')) params.delete('q');
        if (!params.get('status')) params.delete('status');
        if (params.get('role_id') === '0') params.delete('role_id');
        params.delete('url');
        params.delete('ajax');
        var qs = params.toString();
        return form.action + (qs ? ('?' + qs) : '');
    }

    function swapFromHtml(html, url) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var fresh = doc.getElementById('users-live-region');
        if (!fresh) { window.location.href = url; return; }
        region.innerHTML = fresh.innerHTML;
        // update visible counter
        var freshCount = doc.getElementById('users-visible-count');
        var curCount = document.getElementById('users-visible-count');
        if (freshCount && curCount) curCount.textContent = freshCount.textContent;
        // update total shown in counter (text node "من X") - rebuild header counter simply
        var freshCounter = doc.querySelector('.users-counter');
        var curCounter = document.querySelector('.users-counter');
        if (freshCounter && curCounter) curCounter.innerHTML = freshCounter.innerHTML;
        // update active filter badge area
        var freshBadge = doc.querySelector('.users-panel__header') ? null : null;
        // update the "يوجد فلتر نشط" line
        var freshFilterNote = doc.querySelector('#users-live-status') ? doc.querySelector('#users-live-status').parentElement : null;
        var curFilterNote = statusEl ? statusEl.parentElement : null;
        if (freshFilterNote && curFilterNote) {
            // preserve statusEl
            var busy = statusEl.style.display;
            curFilterNote.innerHTML = freshFilterNote.innerHTML;
            statusEl = document.getElementById('users-live-status');
            if (statusEl) { statusEl.style.display = busy; }
        }
        if (window.history && window.history.pushState) {
            window.history.pushState({usersLive: true}, '', url);
        }
        bindPagination();
        // re-bind action buttons handlers by triggering a lightweight event (main.js binds on DOMContentLoaded only).
        // For dynamically replaced rows, delegate from document (main.js uses direct querySelectorAll on load).
        // So we re-run binding for replaced region by dispatching a custom event handled below.
        document.dispatchEvent(new CustomEvent('users:live-updated'));
    }

    function load(url, pageReset) {
        if (inflight && inflight.abort) inflight.abort();
        var controller = new AbortController();
        inflight = controller;
        setBusy(true);
        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
            signal: controller.signal,
            credentials: 'same-origin'
        }).then(function (r) { return r.text(); })
          .then(function (html) { swapFromHtml(html, url); })
          .catch(function (e) { if (e && e.name === 'AbortError') return; console.error(e); window.location.href = url; })
          .finally(function () { if (inflight === controller) { inflight = null; setBusy(false); } });
    }

    function bindPagination() {
        region.querySelectorAll('a.btn').forEach(function (a) {
            if (a.__usersLiveBound) return;
            a.__usersLiveBound = true;
            a.addEventListener('click', function (e) {
                if (a.classList.contains('disabled')) { e.preventDefault(); return; }
                var href = a.getAttribute('href');
                if (!href || href === '#') return;
                e.preventDefault();
                load(href, false);
            });
        });
    }

    form.addEventListener('submit', function (e) { e.preventDefault(); load(buildUrl(true), true); });
    form.querySelectorAll('select').forEach(function (sel) {
        sel.addEventListener('change', function () { load(buildUrl(true), true); });
    });
    if (qInput) {
        qInput.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () { load(buildUrl(true), true); }, 350);
        });
    }
    var clearBtn = document.getElementById('users-clear-btn');
    if (clearBtn) {
        clearBtn.addEventListener('click', function (e) {
            e.preventDefault();
            form.reset();
            if (qInput) qInput.value = '';
            var st = document.getElementById('users-status'); if (st) st.value = '';
            var rl = document.getElementById('users-role'); if (rl) rl.value = '0';
            load(form.action, true);
        });
    }

    window.addEventListener('popstate', function () { load(window.location.href, false); });
    bindPagination();
})();
</script>

<?php
require_once APP_ROOT . '/app/Views/layouts/footer.php';
?>