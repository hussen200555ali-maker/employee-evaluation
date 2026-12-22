<?php
require_once APP_ROOT . '/app/Views/layouts/header.php';
$user = $data['user'];
$employees = $data['employees'] ?? [];
$isAdminUser = ($user->role_name ?? '') === 'Admin';
$isActive = ($user->status ?? '') === 'active';
$selectedEmployeeId = (string)($user->employee_id ?? '');
$selectedEmployeeName = '';
foreach ($employees as $emp) { if ((string)$emp->id === $selectedEmployeeId) { $selectedEmployeeName = $emp->full_name; break; } }
?>
<style>
.user-form-page { padding: 1.1rem 1.1rem 2.2rem; }
.user-form-page * { box-sizing: border-box; }
.uf-hero { position: relative; isolation: isolate; overflow: hidden; border-radius: 20px; padding: clamp(1.2rem,2vw + .8rem,1.8rem); margin-bottom: 1.1rem; color: #effaf5; background: linear-gradient(120deg, #093f37 0%, #0d6658 64%, #147b6a 100%); box-shadow: 0 18px 40px rgba(9,63,55,.20); display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap; }
.uf-hero::after { content:''; position:absolute; inset:0; z-index:-1; opacity:.4; background-image: radial-gradient(circle at 92% 18%, rgba(255,255,255,.22) 0 2px, transparent 3px); background-size:18px 18px; }
.uf-hero .eyebrow { display:inline-flex; align-items:center; gap:.5rem; color:#c6eadf; font-size:.74rem; font-weight:800; margin-bottom:.55rem; }
.uf-hero .eyebrow i { color:#f3ca78; }
.uf-hero h1 { color:#fff; font-weight:900; font-size:clamp(1.4rem,2vw + .7rem,2rem); margin:0 0 .45rem; line-height:1.25; }
.uf-hero h1 .accent { color:#f3ca78; }
.uf-hero p { color:rgba(255,255,255,.78); margin:0; font-size:.9rem; line-height:1.8; max-width:42rem; }
.uf-back { display:inline-flex; align-items:center; gap:.5rem; color:#fff; text-decoration:none; border:1px solid rgba(255,255,255,.28); background:rgba(255,255,255,.08); padding:.62rem .95rem; border-radius:12px; font-weight:700; }
.uf-back:hover { background:rgba(255,255,255,.14); color:#fff; }
.uf-badges { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:1rem; }
.uf-badge { display:inline-flex; align-items:center; gap:.4rem; padding:6px 10px; border-radius:999px; font-size:.78rem; font-weight:700; border:1px solid transparent; }
.uf-badge--ok { background:#dcfce7; color:#166534; border-color:#86efac; }
.uf-badge--off { background:#fee2e2; color:#991b1b; border-color:#fca5a5; }
.uf-badge--role { background:#eef2ff; color:#3730a3; border-color:#c7d2fe; }
.uf-badge--warn { background:#fff7ed; color:#9a3412; border-color:#fed7aa; }
.uf-badge--gold { background:#fef3c7; color:#92400e; border-color:#fcd34d; }
.uf-panel { background:#fff; border:1px solid #e2eee8; border-radius:18px; box-shadow:0 6px 22px rgba(22,48,43,.06); overflow:visible; }
.uf-panel__head { padding:1rem 1.2rem; border-bottom:1px solid #eef4f0; background:linear-gradient(180deg,#fff,#fbfdfc); border-radius:18px 18px 0 0; }
.uf-panel__title { color:#16302b; font-weight:800; font-size:1rem; display:flex; align-items:center; gap:.55rem; }
.uf-panel__title i { color:#c8943f; }
.uf-panel__sub { color:#6f817b; font-size:.78rem; margin-top:.25rem; display:block; }
.uf-section { padding:1.1rem 1.2rem; border-bottom:1px solid #eef4f0; }
.uf-section:last-of-type { border-bottom:0; }
.uf-section h4 { margin:0 0 1rem; color:#16302b; font-size:1rem; font-weight:800; display:flex; align-items:center; gap:.55rem; padding-bottom:.75rem; border-bottom:1px dashed #e6eeea; }
.uf-section h4 i { color:#0d5e52; width:1rem; text-align:center; }
.uf-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:1rem 1.1rem; }
@media (max-width: 800px){ .uf-grid{ grid-template-columns:1fr; } }
.uf-field label { display:block; margin-bottom:.45rem; color:#16302b; font-size:.86rem; font-weight:700; }
.uf-field .req { color:#dc2626; }
.uf-input, .uf-select { width:100%; min-height:46px; border-radius:12px; border:1px solid #d7e5df; background:#fbfefd; color:#16302b; padding:.7rem .9rem; font-size:.92rem; transition:border-color .18s, box-shadow .18s, background .18s; outline:none; }
.uf-input:focus, .uf-select:focus { border-color:#0d5e52; background:#fff; box-shadow:0 0 0 .2rem rgba(13,94,82,.12); }
.uf-input::placeholder { color:#9aa8a3; }
.uf-note { margin-top:.45rem; color:#6f7f79; font-size:.78rem; line-height:1.7; }
.uf-meta { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:10px; }
.uf-meta__item { background:#f8fbf9; border:1px solid #e7efeb; border-radius:12px; padding:.75rem .9rem; }
.uf-meta__label { color:#6f817b; font-size:.75rem; margin-bottom:.25rem; }
.uf-meta__value { color:#16302b; font-weight:700; font-size:.9rem; }
.uf-actions { padding:1rem 1.2rem; display:flex; gap:.75rem; flex-wrap:wrap; align-items:center; background:#fbfdfc; border-top:1px solid #eef4f0; border-radius:0 0 18px 18px; }
.uf-btn-primary { display:inline-flex; align-items:center; gap:.55rem; background:linear-gradient(90deg,#0d5e52,#147b6a); color:#fff; border:0; border-radius:12px; padding:.78rem 1.15rem; font-weight:800; cursor:pointer; box-shadow:0 10px 22px rgba(13,94,82,.18); }
.uf-btn-secondary { display:inline-flex; align-items:center; gap:.5rem; padding:.76rem 1rem; border-radius:12px; border:1px solid #d6e3dd; background:#fff; color:#16302b; text-decoration:none; font-weight:700; }
.uf-protect { margin-bottom:1rem; padding:.8rem 1rem; border-radius:12px; background:#fff8e7; border:1px solid #f3d58a; color:#7a5a12; font-size:.85rem; }
/* employee picker */
.emp-picker { position:relative; z-index:40; }
.emp-picker__control { position:relative; }
.emp-picker__control i.fa-search { position:absolute; right:.9rem; top:50%; transform:translateY(-50%); color:#7b8a85; pointer-events:none; }
.emp-picker__input { padding-right:2.3rem !important; padding-left:2.4rem !important; }
.emp-picker__clear { position:absolute; left:.55rem; top:50%; transform:translateY(-50%); border:0; background:#f3f6f5; color:#6b7280; width:28px; height:28px; border-radius:8px; cursor:pointer; display:none; align-items:center; justify-content:center; }
.emp-picker__clear:hover { background:#fee2e2; color:#b91c1c; }
.emp-picker__meta { margin-top:.45rem; display:flex; justify-content:space-between; gap:.75rem; flex-wrap:wrap; }
.emp-picker__selected { font-size:.78rem; color:#0d5e52; font-weight:700; }
.emp-picker__count { font-size:.76rem; color:#6f7f79; }
.emp-picker__list { display:none; position:absolute; z-index:999; bottom:calc(100% + 6px); right:0; left:0; background:#fff; border:1px solid #d7e5df; border-radius:14px; box-shadow:0 16px 34px rgba(22,48,43,.12); max-height:280px; overflow:auto; padding:6px; }
.emp-picker__list.open { display:block; }
.emp-picker__item { padding:.7rem .75rem; border-radius:10px; cursor:pointer; display:flex; align-items:center; justify-content:space-between; gap:10px; }
.emp-picker__item:hover, .emp-picker__item.active { background:#f3f9f7; }
.emp-picker__name { color:#16302b; font-size:.88rem; font-weight:600; }
.emp-picker__id { color:#7b8a85; font-size:.74rem; }
.emp-picker__empty { padding:.9rem; color:#6f7f79; font-size:.84rem; text-align:center; }
.emp-picker__hint { margin-top:.45rem; color:#6f7f79; font-size:.78rem; line-height:1.7; }
</style>

<div class="user-form-page">
    <div class="uf-hero">
        <div>
            <div class="eyebrow"><i class="fas fa-shield-alt"></i> إدارة الوصول والصلاحيات</div>
            <h1>تعديل <span class="accent">مستخدم</span></h1>
            <p>تحديث بيانات الحساب والربط الوظيفي، مع إمكانية تغيير كلمة المرور عند الحاجة.</p>
        </div>
        <a href="<?php echo APP_URL; ?>/admin/users" class="uf-back"><i class="fas fa-arrow-right"></i> رجوع لقائمة المستخدمين</a>
    </div>

    <div class="uf-badges">
        <span class="uf-badge <?php echo $isActive ? 'uf-badge--ok' : 'uf-badge--off'; ?>"><i class="fas <?php echo $isActive ? 'fa-check-circle' : 'fa-ban'; ?>"></i> الحالة: <?php echo $isActive ? 'نشط' : 'معلّق'; ?></span>
        <span class="uf-badge uf-badge--role"><i class="fas fa-user-tag"></i> الدور: <?php echo htmlspecialchars($user->role_name ?? 'بدون دور'); ?></span>
        <?php if (!empty($user->must_change_password)): ?>
            <span class="uf-badge uf-badge--warn"><i class="fas fa-key"></i> يلزم تغيير كلمة المرور</span>
        <?php endif; ?>
        <?php if ($isAdminUser): ?>
            <span class="uf-badge uf-badge--gold"><i class="fas fa-crown"></i> حساب Admin نظامي (محمي)</span>
        <?php endif; ?>
    </div>

    <?php if ($isAdminUser): ?>
        <div class="uf-protect"><i class="fas fa-shield-alt"></i> هذا الحساب محمي. إجراءات إدارة حسابات Admin النظامية مقصورة على مدير النظام (Super Admin).</div>
    <?php endif; ?>

    <div class="uf-panel">
        <div class="uf-panel__head">
            <div class="uf-panel__title"><i class="fas fa-user-edit"></i> <?php echo htmlspecialchars($user->username); ?></div>
            <span class="uf-panel__sub">تعديل بيانات الحساب الأساسية وإعدادات الأمان</span>
        </div>

        <form action="<?php echo APP_URL; ?>/admin/users/update" method="POST" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?php echo (int)$user->id; ?>">

            <div class="uf-section">
                <h4><i class="fas fa-user-circle"></i> بيانات الحساب</h4>
                <div class="uf-grid">
                    <div class="uf-field">
                        <label for="username">اسم المستخدم <span class="req">*</span></label>
                        <input type="text" id="username" name="username" class="uf-input" autocomplete="username" value="<?php echo htmlspecialchars($user->username); ?>" required>
                    </div>
                    <div class="uf-field">
                        <label for="email">البريد الإلكتروني <span class="req">*</span></label>
                        <input type="email" id="email" name="email" class="uf-input" autocomplete="email" value="<?php echo htmlspecialchars($user->email); ?>" required>
                    </div>
                </div>
            </div>

            <div class="uf-section">
                <h4><i class="fas fa-key"></i> تغيير كلمة المرور (اختياري)</h4>
                <p class="uf-note" style="margin-top:0;margin-bottom:.85rem;">اترك الحقلين فارغين إذا لم ترغب بتغيير كلمة المرور. عند تغييرها إداريًا سيتم إلزام المستخدم بتغييرها عند الدخول التالي، وسيتم إنهاء جلساته النشطة.</p>
                <div class="uf-grid">
                    <div class="uf-field">
                        <label for="password">كلمة المرور الجديدة</label>
                        <input type="password" id="password" name="password" class="uf-input" autocomplete="new-password" placeholder="اتركه فارغًا دون تغيير">
                    </div>
                    <div class="uf-field">
                        <label for="password_confirm">تأكيد كلمة المرور الجديدة</label>
                        <input type="password" id="password_confirm" name="password_confirm" class="uf-input" autocomplete="new-password" placeholder="أعد إدخال كلمة المرور الجديدة">
                    </div>
                </div>
            </div>

            <div class="uf-section">
                <h4><i class="fas fa-briefcase"></i> الربط الوظيفي</h4>
                <div class="uf-grid">
                    <div class="uf-field" style="grid-column: 1 / -1;">
                        <label for="employee_search">ربط بموظف (اختياري)</label>
                        <div class="emp-picker" id="employee-picker">
                            <input type="hidden" name="employee_id" id="employee_id" value="<?php echo htmlspecialchars($selectedEmployeeId); ?>">
                            <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:10px;position:relative;z-index:41;">
                                <div>
                                    <label for="employee_branch_filter" style="font-size:.78rem;color:#5f706a;margin-bottom:.35rem;">تصفية حسب الفرع</label>
                                    <select id="employee_branch_filter" class="uf-select"><option value="">كل الفروع</option></select>
                                </div>
                                <div>
                                    <label for="employee_dept_filter" style="font-size:.78rem;color:#5f706a;margin-bottom:.35rem;">تصفية حسب القسم</label>
                                    <select id="employee_dept_filter" class="uf-select"><option value="">كل الأقسام</option></select>
                                </div>
                            </div>
                            <div class="emp-picker__control">
                                <i class="fas fa-search"></i>
                                <input type="text" id="employee_search" class="uf-input emp-picker__input" autocomplete="off" placeholder="ابحث باسم الموظف أو الرقم..." value="<?php echo htmlspecialchars($selectedEmployeeName); ?>">
                                <button type="button" class="emp-picker__clear" id="employee_clear" title="إزالة الربط" aria-label="إزالة الربط"><i class="fas fa-times"></i></button>
                            </div>
                            <div class="emp-picker__meta">
                                <span class="emp-picker__selected" id="employee_selected"><?php echo $selectedEmployeeName !== '' ? ('المحدد: ' . htmlspecialchars($selectedEmployeeName)) : 'بدون ربط (حساب نظام)'; ?></span>
                                <span class="emp-picker__count" id="employee_count"></span>
                            </div>
                            <div class="emp-picker__list" id="employee_list" role="listbox" aria-label="قائمة الموظفين"></div>
                            <div class="emp-picker__hint">صفِّ حسب الفرع/القسم ثم ابحث بالاسم لتضييق النتائج. يتم عرض الموظفين غير المرتبطين بحسابات أخرى، بالإضافة إلى الموظف المرتبط بهذا الحساب حاليًا (إن وجد).</div>
                                <div style="margin-top:.85rem;">
                                    <button type="button" id="emp-quick-toggle" class="uf-btn-secondary" style="padding:.55rem .85rem;font-size:.8rem;min-width:auto;">
                                        <i class="fas fa-user-plus" style="color:#0d5e52;"></i> موظف غير موجود؟ إضافة سريعة
                                    </button>
                                </div>

                                <div id="emp-quick-box" style="display:none;margin-top:.9rem;padding:1rem;border:1px solid #dbe9e4;border-radius:16px;background:linear-gradient(180deg,#fbfefd,#f6faf8);">
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;margin-bottom:.85rem;">
                                        <div style="font-weight:800;color:#16302b;font-size:.9rem;"><i class="fas fa-user-plus" style="color:#c8943f;margin-left:6px;"></i>إضافة موظف سريع وربطه بالحساب</div>
                                        <span style="font-size:.74rem;color:#6f7f79;">يمكن استكمال بياناته لاحقًا من شاشة الموظفين</span>
                                    </div>
                                    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 12px;">
                                        <div>
                                            <label for="qa_emp_name" style="font-size:.77rem;color:#5f706a;margin-bottom:.35rem;font-weight:700;display:block;">الاسم الكامل <span style="font-weight:600;color:#8a9691;">(اختياري)</span></label>
                                            <input type="text" id="qa_emp_name" class="uf-input" placeholder="مثال: أحمد محمد أحمد" autocomplete="off">
                                        </div>
                                        <div>
                                            <label for="qa_emp_code" style="font-size:.77rem;color:#5f706a;margin-bottom:.35rem;font-weight:700;display:block;">الرقم الوظيفي <span style="font-weight:600;color:#8a9691;">(اختياري)</span></label>
                                            <input type="text" id="qa_emp_code" class="uf-input" placeholder="مثال: 10045" autocomplete="off">
                                        </div>
                                        <div>
                                            <label for="qa_emp_branch" style="font-size:.77rem;color:#5f706a;margin-bottom:.35rem;font-weight:700;display:block;">الفرع</label>
                                            <select id="qa_emp_branch" class="uf-select">
                                                <option value="">-- اختر الفرع (اختياري) --</option>
                                                <?php foreach (($branches ?? []) as $b): ?>
                                                    <option value="<?php echo (int)$b->id; ?>"><?php echo htmlspecialchars($b->name ?? ''); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="qa_emp_dept" style="font-size:.77rem;color:#5f706a;margin-bottom:.35rem;font-weight:700;display:block;">القسم</label>
                                            <select id="qa_emp_dept" class="uf-select" disabled><option value="">-- اختر الفرع أولاً --</option></select>
                                        </div>
                                        <div style="grid-column:1 / -1;">
                                            <label for="qa_emp_position" style="font-size:.77rem;color:#5f706a;margin-bottom:.35rem;font-weight:700;display:block;">المنصب <span style="font-weight:600;color:#8a9691;">(اختياري)</span></label>
                                            <select id="qa_emp_position" class="uf-select" disabled><option value="">-- بدون منصب --</option></select>
                                        </div>
                                    </div>
                                    <div id="qa_emp_msg" style="display:none;margin-top:.75rem;padding:.75rem .9rem;border-radius:12px;font-size:.8rem;line-height:1.7;"></div>
                                    <div id="qa_emp_use_existing_wrap" style="display:none;margin-top:.6rem;">
                                        <button type="button" id="qa_emp_use_existing" class="uf-btn-secondary" style="padding:.5rem .8rem;font-size:.78rem;min-width:auto;">
                                            <i class="fas fa-link" style="color:#0d5e52;"></i> استخدام الموظف الموجود وربطه
                                        </button>
                                    </div>
                                    <div style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;margin-top:.9rem;">
                                        <button type="button" id="qa_emp_save" class="uf-btn-primary" style="padding:.7rem 1rem;min-width:auto;font-size:.84rem;"><i class="fas fa-save"></i> حفظ الموظف وربطه</button>
                                        <button type="button" id="qa_emp_cancel" class="uf-btn-secondary" style="padding:.68rem .9rem;min-width:auto;font-size:.84rem;">إلغاء</button>
                                        <span style="color:#6f7f79;font-size:.75rem;">مطلوب: الاسم الكامل أو الرقم الوظيفي (أحدهما على الأقل).</span>
                                    </div>
                                </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="uf-section">
                <h4><i class="fas fa-user-shield"></i> الصلاحية والربط الوظيفي</h4>
                <div class="uf-grid">
                    <div class="uf-field">
                        <label for="role_id">الدور <span class="req">*</span></label>
                        <select id="role_id" name="role_id" class="uf-select" required>
                            <option value="">-- اختر دور المستخدم --</option>
                            <?php foreach (($roles ?? []) as $role): ?>
                                <?php
                                    $isAdminRole = (($role->name ?? '') === 'Admin' && (int)($role->is_system_role ?? 0) === 1);
                                    $selectedRole = ((string)($user->role_id ?? '') === (string)$role->id);
                                ?>
                                <option value="<?php echo (int)$role->id; ?>" data-admin-role="<?php echo $isAdminRole ? '1' : '0'; ?>" <?php echo $selectedRole ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($role->name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="admin-role-note" class="uf-alert" style="<?php echo (($user->role_name ?? '') === 'Admin') ? 'display:block;' : 'display:none;'; ?>"><i class="fas fa-shield-alt"></i> دور <strong>Admin</strong> النظامي محمي: تعيينه/سحبه مسموح فقط لمدير النظام (Super Admin).</div>
                        <div class="uf-note">تغيير الدور يحدّث صلاحيات المستخدم وقد يطلب منه تسجيل الدخول مرة أخرى (إبطال الجلسات النشطة عند تغيير الصلاحيات).</div>
                    </div>

                    <div class="uf-field">
                        <label>ملاحظة</label>
                        <div class="uf-input" style="display:flex;align-items:center;gap:.6rem;background:#f8fbfa;color:#5f716b;min-height:50px;">
                            <i class="fas fa-info-circle" style="color:#0d5e52;"></i>
                            <span style="font-size:.84rem;">يمكن تعديل الدور وربط الموظف من هذه الصفحة مباشرة. اترك ربط الموظف فارغًا إذا كان الحساب إداريًا بحتًا.</span>
                        </div>
                    </div>

                    <div class="uf-field" style="grid-column: 1 / -1;">
                        <label for="employee_search">ربط بموظف (اختياري)</label>
                        <div class="emp-picker" id="employee-picker">
                            <input type="hidden" name="employee_id" id="employee_id" value="<?php echo htmlspecialchars($selectedEmployeeId); ?>">
                            <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:10px;position:relative;z-index:41;">
                                <div>
                                    <label for="employee_branch_filter" style="font-size:.78rem;color:#5f706a;margin-bottom:.35rem;">تصفية حسب الفرع</label>
                                    <select id="employee_branch_filter" class="uf-select"><option value="">كل الفروع</option></select>
                                </div>
                                <div>
                                    <label for="employee_dept_filter" style="font-size:.78rem;color:#5f706a;margin-bottom:.35rem;">تصفية حسب القسم</label>
                                    <select id="employee_dept_filter" class="uf-select"><option value="">كل الأقسام</option></select>
                                </div>
                            </div>
                            <div class="emp-picker__control">
                                <i class="fas fa-search"></i>
                                <input type="text" id="employee_search" class="uf-input emp-picker__input" autocomplete="off" placeholder="ابحث باسم الموظف أو الرقم الوظيفي..." value="<?php echo htmlspecialchars($selectedEmployeeName); ?>">
                                <button type="button" id="employee_clear" class="emp-picker__clear" title="إلغاء الربط" <?php echo $selectedEmployeeId === '' ? 'style="display:none;"' : ''; ?>>
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div class="emp-picker__meta">
                                <span id="employee_selected" class="emp-picker__selected"><?php echo $selectedEmployeeId !== '' ? ('المحدد: ' . htmlspecialchars($selectedEmployeeName)) : 'لا يوجد موظف مرتبط (حساب نظامي)'; ?></span>
                                <span class="emp-picker__count" id="employee_count"></span>
                            </div>
                            <div class="emp-picker__list" id="employee_list" role="listbox" aria-label="قائمة الموظفين"></div>
                            <div class="emp-picker__hint">صفِّ حسب الفرع ثم القسم، ثم ابحث بالاسم للوصول السريع. اتركه فارغًا لإنشاء/إبقاء حساب نظام غير مرتبط بموظف.</div>

                            <div style="margin-top:.85rem;">
                                <button type="button" id="emp-quick-toggle" class="uf-btn-secondary" style="padding:.55rem .85rem;font-size:.8rem;min-width:auto;">
                                    <i class="fas fa-user-plus" style="color:#0d5e52;"></i> موظف غير موجود؟ إضافة سريعة
                                </button>
                            </div>

                            <div id="emp-quick-box" style="display:none;margin-top:.9rem;padding:1rem;border:1px solid #dbe9e4;border-radius:16px;background:linear-gradient(180deg,#fbfefd,#f6faf8);">
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;margin-bottom:.85rem;">
                                    <div style="font-weight:800;color:#16302b;font-size:.9rem;"><i class="fas fa-user-plus" style="color:#c8943f;margin-left:6px;"></i>إضافة موظف سريع وربطه بالحساب</div>
                                    <span style="font-size:.74rem;color:#6f7f79;">يمكن استكمال بياناته لاحقًا من شاشة الموظفين</span>
                                </div>
                                <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 12px;">
                                    <div>
                                        <label for="qa_emp_name" style="font-size:.77rem;color:#5f706a;margin-bottom:.35rem;font-weight:700;display:block;">الاسم الكامل <span style="font-weight:600;color:#8a9691;">(اختياري)</span></label>
                                        <input type="text" id="qa_emp_name" class="uf-input" placeholder="مثال: أحمد محمد أحمد" autocomplete="off">
                                    </div>
                                    <div>
                                        <label for="qa_emp_code" style="font-size:.77rem;color:#5f706a;margin-bottom:.35rem;font-weight:700;display:block;">الرقم الوظيفي <span style="font-weight:600;color:#8a9691;">(اختياري)</span></label>
                                        <input type="text" id="qa_emp_code" class="uf-input" placeholder="مثال: 10045" autocomplete="off">
                                    </div>
                                    <div>
                                        <label for="qa_emp_branch" style="font-size:.77rem;color:#5f706a;margin-bottom:.35rem;font-weight:700;display:block;">الفرع</label>
                                        <select id="qa_emp_branch" class="uf-select">
                                            <option value="">-- اختر الفرع (اختياري) --</option>
                                            <?php foreach (($branches ?? []) as $b): ?>
                                                <option value="<?php echo (int)$b->id; ?>"><?php echo htmlspecialchars($b->name ?? ''); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="qa_emp_dept" style="font-size:.77rem;color:#5f706a;margin-bottom:.35rem;font-weight:700;display:block;">القسم</label>
                                        <select id="qa_emp_dept" class="uf-select" disabled><option value="">-- اختر الفرع أولاً --</option></select>
                                    </div>
                                    <div style="grid-column:1 / -1;">
                                        <label for="qa_emp_position" style="font-size:.77rem;color:#5f706a;margin-bottom:.35rem;font-weight:700;display:block;">المنصب <span style="font-weight:600;color:#8a9691;">(اختياري)</span></label>
                                        <select id="qa_emp_position" class="uf-select" disabled><option value="">-- بدون منصب --</option></select>
                                    </div>
                                </div>
                                <div id="qa_emp_msg" style="display:none;margin-top:.75rem;padding:.75rem .9rem;border-radius:12px;font-size:.8rem;line-height:1.7;"></div>
                                <div id="qa_emp_use_existing_wrap" style="display:none;margin-top:.6rem;">
                                    <button type="button" id="qa_emp_use_existing" class="uf-btn-secondary" style="padding:.5rem .8rem;font-size:.78rem;min-width:auto;">
                                        <i class="fas fa-link" style="color:#0d5e52;"></i> استخدام الموظف الموجود وربطه
                                    </button>
                                </div>
                                <div style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;margin-top:.9rem;">
                                    <button type="button" id="qa_emp_save" class="uf-btn-primary" style="padding:.7rem 1rem;min-width:auto;font-size:.84rem;"><i class="fas fa-save"></i> حفظ الموظف وربطه</button>
                                    <button type="button" id="qa_emp_cancel" class="uf-btn-secondary" style="padding:.68rem .9rem;min-width:auto;font-size:.84rem;">إلغاء</button>
                                    <span style="color:#6f7f79;font-size:.75rem;">مطلوب: الاسم الكامل أو الرقم الوظيفي (أحدهما على الأقل).</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
<div class="uf-actions">
                <button type="submit" class="uf-btn-primary"><i class="fas fa-save"></i> حفظ التعديلات</button>
                <a href="<?php echo APP_URL; ?>/admin/users" class="uf-btn-secondary">إلغاء</a>
            </div>
        </form>
    </div>
</div>

<script>
(function(){
  var employees = <?php echo json_encode(array_map(function($e){ return ['id'=>(int)$e->id,'name'=>(string)($e->full_name ?? ''),'code'=>(string)($e->emp_code ?? ''),'branchId'=>(int)($e->branch_id ?? 0),'branch'=>(string)($e->branch_name ?? ''),'deptId'=>(int)($e->department_id ?? 0),'dept'=>(string)($e->department_name ?? '')]; }, $employees), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
  var hidden = document.getElementById('employee_id');
  var search = document.getElementById('employee_search');
  var list = document.getElementById('employee_list');
  var clearBtn = document.getElementById('employee_clear');
  var selected = document.getElementById('employee_selected');
  var count = document.getElementById('employee_count');
  var branchFilter = document.getElementById('employee_branch_filter');
  var deptFilter = document.getElementById('employee_dept_filter');
  if(!hidden || !search || !list) return;
  function normalize(s){
    s = (s||'').toString().toLowerCase().trim();
    // Arabic normalization (match EmployeeMatcher behavior for search UX)
    s = s.replace(/[\u064B-\u065F\u0670\u0640]/g, ''); // tashkeel/tatweel
    s = s.replace(/[\u0622\u0623\u0625\u0671]/g, '\u0627'); // آأإٱ -> ا
    s = s.replace(/\u0629/g, '\u0647'); // ة -> ه
    s = s.replace(/\u0649/g, '\u064A'); // ى -> ي
    s = s.replace(/[\u0624]/g, '\u0648'); // ؤ -> و
    s = s.replace(/[\u0626]/g, '\u064A'); // ئ -> ي
    s = s.replace(/[\s\u200f\u200e]+/g, ' ').trim();
    return s;
  }
  function currentName(){ var id = parseInt(hidden.value||'0',10); for(var i=0;i<employees.length;i++){ if(employees[i].id===id) return employees[i].name; } return ''; }
  function fillSelect(sel, items, allLabel){ if(!sel) return; var keep = sel.value; sel.innerHTML=''; var opt0=document.createElement('option'); opt0.value=''; opt0.textContent=allLabel; sel.appendChild(opt0); items.forEach(function(it){ var o=document.createElement('option'); o.value=String(it.id); o.textContent=it.name; sel.appendChild(o); }); if(keep && Array.prototype.some.call(sel.options, function(o){ return o.value===keep; })) sel.value = keep; }
  function buildFilters(){
    var bmap={}; employees.forEach(function(e){ if(e.branchId && e.branch) bmap[e.branchId]=e.branch; });
    var bsel = branchFilter ? branchFilter.value : '';
    var branches = Object.keys(bmap).map(function(k){ return {id:k,name:bmap[k]}; }).sort(function(a,b){ return a.name.localeCompare(b.name,'ar'); });
    var depts = []; var dkeys = {};
    if (bsel) {
      employees.forEach(function(e){ if(!e.deptId || !e.dept) return; if(String(e.branchId) !== String(bsel)) return; if(dkeys[e.deptId]) return; dkeys[e.deptId]=true; depts.push({id:e.deptId,name:e.dept}); });
      depts.sort(function(a,b){ return a.name.localeCompare(b.name,'ar'); });
    }
    fillSelect(branchFilter, branches, 'كل الفروع');
    fillSelect(deptFilter, depts, bsel ? 'كل الأقسام' : 'اختر الفرع أولاً');
    if (deptFilter) { if (!bsel) { deptFilter.value=''; deptFilter.disabled=true; } else { deptFilter.disabled=false; } }
  }
  function render(filter){
    var q = normalize(filter); var bsel = branchFilter ? branchFilter.value : ''; var dsel = deptFilter ? deptFilter.value : ''; var items = [];
    for(var i=0;i<employees.length;i++){ var e=employees[i]; if(bsel && String(e.branchId)!==String(bsel)) continue; if(dsel && String(e.deptId)!==String(dsel)) continue; var hay=normalize(e.name+' '+(e.code||'')+' '+(e.branch||'')+' '+(e.dept||'')); if(q && hay.indexOf(q)===-1) continue; items.push(e); if(items.length>=30) break; }
    list.innerHTML='';
    if(items.length===0){ var empty=document.createElement('div'); empty.className='emp-picker__empty'; empty.textContent=(q||bsel||dsel)?'لا توجد نتائج مطابقة.':'لا يوجد موظفون متاحون للربط.'; list.appendChild(empty); }
    else { items.forEach(function(e){ var row=document.createElement('div'); row.className='emp-picker__item'; row.setAttribute('role','option'); var meta=[e.code?('#'+e.code):null,e.branch||null,e.dept||null].filter(Boolean).join(' · '); row.innerHTML='<span class="emp-picker__name"></span><span class="emp-picker__id"></span>'; row.querySelector('.emp-picker__name').textContent=e.name; row.querySelector('.emp-picker__id').textContent=meta||('#'+e.id); row.addEventListener('mousedown', function(ev){ ev.preventDefault(); pick(e.id,e.name); }); list.appendChild(row); }); }
    count.textContent = (q||bsel||dsel) ? (items.length >= 30 ? 'عرض أول 30 نتيجة' : (items.length + ' نتيجة')) : (employees.length + ' موظف متاح');
  }
  function pick(id,name){ hidden.value=String(id); search.value=name; selected.textContent='المحدد: '+name; clearBtn.style.display='inline-flex'; list.classList.remove('open'); }
  function clearPick(){ hidden.value=''; search.value=''; selected.textContent='بدون ربط (حساب نظام)'; clearBtn.style.display='none'; render(''); }
  search.addEventListener('focus', function(){ render(search.value); list.classList.add('open'); });
  search.addEventListener('input', function(){ if(hidden.value){ hidden.value=''; selected.textContent='بدون ربط (حساب نظام)'; clearBtn.style.display='none'; } render(search.value); list.classList.add('open'); });
  search.addEventListener('blur', function(){ setTimeout(function(){ list.classList.remove('open'); var name=currentName(); if(name){ search.value=name; selected.textContent='المحدد: '+name; clearBtn.style.display='inline-flex'; } }, 150); });
  clearBtn.addEventListener('click', function(){ clearPick(); search.focus(); });
  if(branchFilter){ branchFilter.addEventListener('change', function(){ if(deptFilter) deptFilter.value=''; buildFilters(); render(search.value); list.classList.add('open'); search.focus(); }); }
  if(deptFilter){ deptFilter.addEventListener('change', function(){ render(search.value); list.classList.add('open'); search.focus(); }); }
  buildFilters();
  var initName = currentName(); if(initName){ search.value=initName; selected.textContent='المحدد: '+initName; clearBtn.style.display='inline-flex'; }
  render('');

  // Admin role hint (UI only; server-side enforcement remains authoritative)
  var roleSel = document.getElementById('role_id');
  var adminRoleNote = document.getElementById('admin-role-note');
  function syncAdminRoleNote(){
    if(!roleSel || !adminRoleNote) return;
    var opt = roleSel.options[roleSel.selectedIndex];
    var isAdminRole = !!(opt && opt.getAttribute('data-admin-role') === '1');
    adminRoleNote.style.display = isAdminRole ? 'block' : 'none';
  }
  if(roleSel){ roleSel.addEventListener('change', syncAdminRoleNote); syncAdminRoleNote(); }

  // Quick-add employee (link to this user form)
  var qaToggle = document.getElementById('emp-quick-toggle');
  var qaBox = document.getElementById('emp-quick-box');
  var qaCancel = document.getElementById('qa_emp_cancel');
  var qaSave = document.getElementById('qa_emp_save');
  var qaMsg = document.getElementById('qa_emp_msg');
  var qaUseWrap = document.getElementById('qa_emp_use_existing_wrap');
  var qaUseBtn = document.getElementById('qa_emp_use_existing');
  var qaName = document.getElementById('qa_emp_name');
  var qaCode = document.getElementById('qa_emp_code');
  var qaBranch = document.getElementById('qa_emp_branch');
  var qaDept = document.getElementById('qa_emp_dept');
  var qaPos = document.getElementById('qa_emp_position');
  var qaExisting = null;
  var qaPositionsLoaded = false;

  function qaShowMsg(text, type){
    if(!qaMsg) return;
    qaMsg.style.display='block';
    qaMsg.style.background = type==='success' ? '#ecfdf5' : (type==='warn' ? '#fff8e7' : '#fef2f2');
    qaMsg.style.border = '1px solid ' + (type==='success' ? '#bbf7d0' : (type==='warn' ? '#f3d58a' : '#fecaca'));
    qaMsg.style.color = type==='success' ? '#166534' : (type==='warn' ? '#7a5a12' : '#991b1b');
    qaMsg.textContent = text;
  }
  function qaClearMsg(){ if(qaMsg){ qaMsg.style.display='none'; qaMsg.textContent=''; } if(qaUseWrap){ qaUseWrap.style.display='none'; } qaExisting=null; }
  function qaResetFields(){
    if(qaName) qaName.value=''; if(qaCode) qaCode.value=''; if(qaBranch) qaBranch.value='';
    if(qaDept){ qaDept.innerHTML='<option value="">-- اختر الفرع أولاً --</option>'; qaDept.value=''; qaDept.disabled=true; }
    if(qaPos){ qaPos.value=''; }
    qaClearMsg();
  }
  function qaLoadDepts(branchId){
    if(!qaDept) return;
    qaDept.innerHTML = '<option value="">جاري التحميل...</option>';
    qaDept.disabled = true;
    if(!branchId){ qaDept.innerHTML='<option value="">-- اختر الفرع أولاً --</option>'; return; }
    fetch('<?php echo APP_URL; ?>/api/departments/by-branch/' + encodeURIComponent(branchId))
      .then(function(r){ return r.json(); })
      .then(function(rows){
        qaDept.innerHTML = '<option value="">-- بدون قسم --</option>';
        (rows||[]).forEach(function(d){ var o=document.createElement('option'); o.value=String(d.id); o.textContent=d.name||('قسم #'+d.id); qaDept.appendChild(o); });
        qaDept.disabled = false;
      }).catch(function(){ qaDept.innerHTML='<option value="">-- تعذر تحميل الأقسام --</option>'; qaDept.disabled=true; });
  }
  function qaLoadPositions(){
    if(qaPositionsLoaded || !qaPos) return;
    fetch('<?php echo APP_URL; ?>/api/positions')
      .then(function(r){ return r.json(); })
      .then(function(rows){
        qaPos.innerHTML = '<option value="">-- بدون منصب --</option>';
        (rows||[]).forEach(function(p){ var o=document.createElement('option'); o.value=String(p.id); o.textContent=p.title||('منصب #'+p.id); qaPos.appendChild(o); });
        qaPos.disabled = false; qaPositionsLoaded = true;
      }).catch(function(){ qaPos.innerHTML='<option value="">-- تعذر تحميل المناصب --</option>'; qaPos.disabled=true; });
  }
  function qaAddToPicker(emp, doPick){
    if(!emp || !emp.id) return;
    var id = parseInt(emp.id,10);
    var exists = false;
    for(var i=0;i<employees.length;i++){ if(parseInt(employees[i].id,10)===id){ exists=true; break; } }
    if(!exists){ employees.push({ id:id, name:String(emp.full_name||''), code:String(emp.emp_code||''), branchId:parseInt(emp.branch_id||0,10), branch:String(emp.branch_name||''), deptId:parseInt(emp.department_id||0,10), dept:String(emp.department_name||'') }); buildFilters(); }
    if(doPick){ pick(id, String(emp.full_name||('موظف #'+id))); render(search.value); }
  }
  if(qaToggle && qaBox){ qaToggle.addEventListener('click', function(){ var open = qaBox.style.display !== 'none'; qaBox.style.display = open ? 'none' : 'block'; if(!open){ qaLoadPositions(); if(qaName) qaName.focus(); } }); }
  if(qaCancel){ qaCancel.addEventListener('click', function(){ qaResetFields(); if(qaBox) qaBox.style.display='none'; }); }
  if(qaBranch){ qaBranch.addEventListener('change', function(){ qaLoadDepts(qaBranch.value); }); }
  if(qaUseBtn){ qaUseBtn.addEventListener('click', function(){ if(qaExisting){ qaAddToPicker(qaExisting,true); qaShowMsg('تم اختيار الموظف الموجود وربطه بالنموذج. اضغط "حفظ التعديلات" لاعتماد الربط.', 'success'); if(qaUseWrap) qaUseWrap.style.display='none'; } }); }
  if(qaSave){
    qaSave.addEventListener('click', function(){
      qaClearMsg();
      var name = (qaName ? qaName.value : '').trim();
      var code = (qaCode ? qaCode.value : '').trim();
      if(!name && !code){ qaShowMsg('يرجى إدخال الاسم الكامل أو الرقم الوظيفي على الأقل.', 'error'); if(qaName) qaName.focus(); return; }
      var fd = new FormData();
      fd.append('full_name', name); fd.append('emp_code', code);
      fd.append('branch_id', qaBranch ? qaBranch.value : ''); fd.append('department_id', qaDept ? qaDept.value : ''); fd.append('position_id', qaPos ? qaPos.value : '');
      var csrf = document.querySelector('input[name="_token"]'); if(csrf) fd.append('_token', csrf.value);
      qaSave.disabled = true; qaSave.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جارٍ الحفظ...';
      fetch('<?php echo APP_URL; ?>/api/employees/quick-add', { method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'} })
        .then(function(r){ return r.json().catch(function(){ return {}; }).then(function(res){ return {ok:r.ok,status:r.status,res:res||{}}; }); })
        .then(function(x){
          var res = x.res || {};
          if(x.ok && res.success && res.employee){ qaAddToPicker(res.employee, true); qaShowMsg('تم إنشاء الموظف وربطه بالنموذج بنجاح. اضغط "حفظ التعديلات" لاعتماد الربط.', 'success'); if(qaName) qaName.value=''; if(qaCode) qaCode.value=''; return; }
          var msg = res.error || res.message || 'تعذر إضافة الموظف. حاول مرة أخرى.';
          qaShowMsg(msg, 'error');
          if(res.existing && res.existing.id){ qaExisting = res.existing; if(qaUseWrap) qaUseWrap.style.display='block'; }
        })
        .catch(function(){ qaShowMsg('حدث خطأ في الاتصال أثناء إضافة الموظف. حاول مرة أخرى.', 'error'); })
        .finally(function(){ qaSave.disabled=false; qaSave.innerHTML='<i class="fas fa-save"></i> حفظ الموظف وربطه'; });
    });
  }
})();
</script>
<?php require_once APP_ROOT . '/app/Views/layouts/footer.php'; ?>