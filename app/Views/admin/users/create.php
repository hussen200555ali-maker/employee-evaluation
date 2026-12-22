<?php
require_once APP_ROOT . '/app/Views/layouts/header.php';
$old = $data['old'] ?? [];
$roles = $data['roles'] ?? [];
$employees = $data['employees'] ?? [];
$selectedEmployeeId = (string)($old['employee_id'] ?? '');
$selectedEmployeeName = '';
foreach ($employees as $emp) { if ((string)$emp->id === $selectedEmployeeId) { $selectedEmployeeName = $emp->full_name; break; } }
?>
<style>
.user-form-page { padding: 1.1rem 1.1rem 2.5rem; }
.user-form-page * { box-sizing: border-box; }
.uf-hero { position: relative; isolation: isolate; overflow: hidden; border-radius: 22px; padding: clamp(1.25rem,2vw + .8rem,1.9rem); margin-bottom: 1rem; color: #effaf5; background: linear-gradient(120deg, #093f37 0%, #0d6658 62%, #147b6a 100%); box-shadow: 0 18px 40px rgba(9,63,55,.20); display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap; }
.uf-hero::after { content:''; position:absolute; inset:0; z-index:-1; opacity:.4; background-image: radial-gradient(circle at 92% 18%, rgba(255,255,255,.22) 0 2px, transparent 3px); background-size:18px 18px; }
.uf-hero .eyebrow { display:inline-flex; align-items:center; gap:.5rem; color:#c6eadf; font-size:.74rem; font-weight:800; margin-bottom:.55rem; letter-spacing:.02em; }
.uf-hero .eyebrow i { color:#f3ca78; }
.uf-hero h1 { color:#fff; font-weight:900; font-size:clamp(1.45rem,2vw + .7rem,2.1rem); margin:0 0 .45rem; line-height:1.25; }
.uf-hero h1 .accent { color:#f3ca78; }
.uf-hero p { color:rgba(255,255,255,.8); margin:0; font-size:.92rem; line-height:1.9; max-width:46rem; }
.uf-back { display:inline-flex; align-items:center; gap:.5rem; color:#fff; text-decoration:none; border:1px solid rgba(255,255,255,.28); background:rgba(255,255,255,.08); padding:.68rem 1rem; border-radius:12px; font-weight:700; }
.uf-back:hover { background:rgba(255,255,255,.14); color:#fff; }

.uf-wrap { max-width: 1120px; }
.uf-topbar { display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; margin-bottom:1rem; }
.uf-topbar__hint { color:#6f817b; font-size:.8rem; }
.uf-topbar__hint span { color:#dc2626; font-weight:700; }

.uf-panel { background:#fff; border:1px solid #e3ece8; border-radius:20px; box-shadow:0 10px 28px rgba(22,48,43,.06); overflow:visible; }
.uf-panel__head { padding:1.1rem 1.35rem; border-bottom:1px solid #edf3f0; background:linear-gradient(180deg,#ffffff,#fbfdfc); border-radius:20px 20px 0 0; display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; }
.uf-panel__title { color:#16302b; font-weight:800; font-size:1.02rem; display:flex; align-items:center; gap:.65rem; }
.uf-panel__title .icon { width:40px; height:40px; border-radius:12px; display:grid; place-items:center; background:#eef7f4; color:#0d5e52; }
.uf-panel__sub { color:#6f817b; font-size:.78rem; margin-top:.25rem; display:block; }
.uf-chip { display:inline-flex; align-items:center; gap:.45rem; padding:.45rem .75rem; border-radius:999px; background:#f6faf8; border:1px solid #e3ece8; color:#5f716b; font-size:.75rem; font-weight:700; }

.uf-section { padding:1.35rem; border-bottom:1px solid #eef3f0; }
.uf-section:last-of-type { border-bottom:0; }
.uf-section__head { display:grid; grid-template-columns:40px minmax(0,1fr); gap:.85rem; align-items:start; margin-bottom:1.1rem; }
.uf-section__num { width:34px; height:34px; border-radius:11px; background:linear-gradient(135deg,#0d5e52,#147b6a); color:#fff; font-size:.8rem; font-weight:800; display:grid; place-items:center; box-shadow:0 6px 14px rgba(13,94,82,.18); }
.uf-section h4 { margin:0; color:#16302b; font-size:1rem; font-weight:800; line-height:1.4; }
.uf-section .sub { margin:.25rem 0 0; color:#6f817b; font-size:.79rem; line-height:1.75; }

.uf-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:1.1rem 1.25rem; }
.uf-grid--single { grid-template-columns:minmax(0,1fr); }
@media (max-width: 860px){ .uf-grid{ grid-template-columns:1fr; } }
.uf-field { min-width:0; }
.uf-field--full { grid-column:1 / -1; }
.uf-field label { display:flex; align-items:center; gap:.35rem; margin-bottom:.55rem; color:#17332d; font-size:.84rem; font-weight:800; }
.uf-field .req { color:#dc2626; }
.uf-label-hint { color:#7a8a85; font-weight:600; font-size:.75rem; }

.uf-input-wrap { position:relative; }
.uf-input-wrap > .ico { position:absolute; right:1rem; top:50%; transform:translateY(-50%); color:#7b8d87; font-size:.92rem; pointer-events:none; }
.uf-input, .uf-select { width:100%; min-height:50px; border-radius:14px; border:1px solid #d5e4de; background:#fcfefd; color:#16302b; padding:.8rem 1rem; font-size:.93rem; line-height:1.4; transition:border-color .18s, box-shadow .18s, background .18s; outline:none; }
.uf-input.has-ico { padding-right:2.8rem; }
.uf-input.has-toggle { padding-left:3rem; }
.uf-input:hover, .uf-select:hover { border-color:#9fc7bc; background:#fff; }
.uf-input:focus, .uf-select:focus { border-color:#0d5e52; background:#fff; box-shadow:0 0 0 .22rem rgba(13,94,82,.10); }
.uf-input::placeholder { color:#9aa8a3; }
.uf-select { appearance:auto; cursor:pointer; }

.uf-toggle-pass { position:absolute; left:.65rem; top:50%; transform:translateY(-50%); width:34px; height:34px; border:0; border-radius:10px; background:transparent; color:#6f817b; cursor:pointer; display:grid; place-items:center; }
.uf-toggle-pass:hover { background:#f3f8f6; color:#0d5e52; }

.uf-note { margin-top:.55rem; color:#6f7f79; font-size:.77rem; line-height:1.75; }
.uf-note i { color:#0d5e52; margin-left:4px; }
.uf-alert { display:none; margin-top:.85rem; padding:.85rem 1rem; border-radius:14px; background:#fff8e7; border:1px solid #f3d58a; color:#7a5a12; font-size:.84rem; line-height:1.75; }
.uf-alert i { color:#c8943f; margin-left:4px; }

.uf-divider-label { grid-column:1 / -1; margin-top:.2rem; padding-top:.2rem; color:#5f716b; font-size:.76rem; font-weight:700; }

.uf-actions { padding:1.15rem 1.35rem; display:flex; gap:.8rem; flex-wrap:wrap; align-items:center; justify-content:space-between; background:linear-gradient(180deg,#fbfdfc,#f7fbf9); border-top:1px solid #edf3f0; border-radius:0 0 20px 20px; }
.uf-actions__left { display:flex; gap:.75rem; flex-wrap:wrap; align-items:center; }
.uf-btn-primary { display:inline-flex; align-items:center; gap:.6rem; background:linear-gradient(90deg,#0d5e52,#147b6a); color:#fff; border:0; border-radius:14px; padding:.86rem 1.45rem; font-weight:800; cursor:pointer; box-shadow:0 12px 24px rgba(13,94,82,.20); font-size:.93rem; min-width:170px; justify-content:center; }
.uf-btn-primary:hover { filter:brightness(1.03); transform:translateY(-1px); }
.uf-btn-secondary { display:inline-flex; align-items:center; gap:.5rem; padding:.84rem 1.1rem; border-radius:14px; border:1px solid #d6e3dd; background:#fff; color:#16302b; text-decoration:none; font-weight:700; min-width:110px; justify-content:center; }
.uf-btn-secondary:hover { background:#f8fbfa; color:#16302b; }
.uf-actions__hint { color:#6f817b; font-size:.77rem; display:flex; align-items:center; gap:.45rem; }
.uf-actions__hint i { color:#c8943f; }

/* employee picker */
.emp-picker { position:relative; z-index:40; }
.emp-picker__filters { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:1rem 1.25rem; margin-bottom:1rem; position:relative; z-index:41; }
@media (max-width: 860px){ .emp-picker__filters{ grid-template-columns:1fr; } }
.emp-picker__control { position:relative; }
.emp-picker__control i.fa-search { position:absolute; right:1rem; top:50%; transform:translateY(-50%); color:#7b8a85; pointer-events:none; }
.emp-picker__input { padding-right:2.8rem !important; padding-left:2.8rem !important; }
.emp-picker__clear { position:absolute; left:.65rem; top:50%; transform:translateY(-50%); border:0; background:#f3f6f5; color:#6b7280; width:32px; height:32px; border-radius:10px; cursor:pointer; display:none; align-items:center; justify-content:center; }
.emp-picker__clear:hover { background:#fee2e2; color:#b91c1c; }
.emp-picker__meta { margin-top:.6rem; display:flex; justify-content:space-between; gap:.75rem; flex-wrap:wrap; align-items:center; }
.emp-picker__selected { font-size:.78rem; color:#0d5e52; font-weight:700; display:inline-flex; align-items:center; gap:.45rem; }
.emp-picker__selected::before { content:''; width:7px; height:7px; border-radius:50%; background:#10a37a; display:inline-block; }
.emp-picker__count { font-size:.76rem; color:#6f7f79; }
.emp-picker__list { display:none; position:absolute; z-index:999; bottom:calc(100% + 8px); right:0; left:0; background:#fff; border:1px solid #d7e5df; border-radius:16px; box-shadow:0 18px 40px rgba(22,48,43,.14); max-height:320px; overflow:auto; padding:6px; }
.emp-picker__list.open { display:block; }
.emp-picker__item { padding:.8rem .85rem; border-radius:12px; cursor:pointer; display:flex; align-items:center; justify-content:space-between; gap:10px; transition:background .15s; }
.emp-picker__item:hover, .emp-picker__item.active { background:#f2f8f6; }
.emp-picker__name { color:#16302b; font-size:.89rem; font-weight:700; }
.emp-picker__id { color:#7b8a85; font-size:.73rem; white-space:nowrap; }
.emp-picker__empty { padding:1.1rem; color:#6f7f79; font-size:.84rem; text-align:center; }
.emp-picker__hint { margin-top:.55rem; color:#6f7f79; font-size:.77rem; line-height:1.75; }
</style>

<div class="user-form-page">
    <div class="uf-hero">
        <div>
            <div class="eyebrow"><i class="fas fa-shield-alt"></i> إدارة الوصول والصلاحيات</div>
            <h1>إضافة <span class="accent">مستخدم جديد</span></h1>
            <p>إنشاء حساب دخول جديد ضمن منظومة الأداء، مع تحديد الدور المناسب وربط الحساب بالموظف عند الحاجة.</p>
        </div>
        <a href="<?php echo APP_URL; ?>/admin/users" class="uf-back"><i class="fas fa-arrow-right"></i> رجوع للقائمة</a>
    </div>

    <div class="uf-wrap">
        <div class="uf-topbar">
            <div class="uf-topbar__hint">الحقول المميزة بـ <span>*</span> مطلوبة.</div>
            <div class="uf-chip"><i class="fas fa-shield-alt" style="color:#c8943f;"></i> نموذج آمن ومتحكم بالصلاحيات</div>
        </div>

        <div class="uf-panel">
            <div class="uf-panel__head">
                <div>
                    <div class="uf-panel__title"><span class="icon"><i class="fas fa-user-plus"></i></span> بيانات المستخدم الجديد</div>
                    <span class="uf-panel__sub">أدخل المعلومات الأساسية بشكل واضح، ثم احفظ الحساب ليصبح جاهزًا للاستخدام.</span>
                </div>
            </div>

            <form action="<?php echo APP_URL; ?>/admin/users" method="POST" autocomplete="off" id="createUserForm">
                <?= csrf_field() ?>

                <div class="uf-section">
                    <div class="uf-section__head">
                        <div class="uf-section__num">1</div>
                        <div>
                            <h4>بيانات الحساب</h4>
                            <p class="sub">معلومات الدخول الأساسية التي سيستخدمها المستخدم للوصول إلى النظام.</p>
                        </div>
                    </div>
                    <div class="uf-grid">
                        <div class="uf-field">
                            <label for="username">اسم المستخدم <span class="req">*</span></label>
                            <div class="uf-input-wrap">
                                <i class="fas fa-user ico"></i>
                                <input type="text" id="username" name="username" class="uf-input has-ico" autocomplete="username" value="<?php echo htmlspecialchars($old['username'] ?? ''); ?>" required placeholder="مثال: ahmed.ali">
                            </div>
                            <div class="uf-note">استخدم اسمًا واضحًا وسهل التمييز داخل النظام.</div>
                        </div>
                        <div class="uf-field">
                            <label for="email">البريد الإلكتروني <span class="req">*</span></label>
                            <div class="uf-input-wrap">
                                <i class="fas fa-envelope ico"></i>
                                <input type="email" id="email" name="email" class="uf-input has-ico" autocomplete="email" value="<?php echo htmlspecialchars($old['email'] ?? ''); ?>" required placeholder="name@example.com">
                            </div>
                            <div class="uf-note">يُستخدم للتواصل واسترجاع/إدارة الحساب حسب سياسة النظام.</div>
                        </div>
                    </div>
                </div>

                <div class="uf-section">
                    <div class="uf-section__head">
                        <div class="uf-section__num">2</div>
                        <div>
                            <h4>كلمة المرور</h4>
                            <p class="sub">عيّن كلمة مرور أولية قوية، ثم أكدها للتجنب أخطاء الإدخال.</p>
                        </div>
                    </div>
                    <div class="uf-grid">
                        <div class="uf-field">
                            <label for="password">كلمة المرور <span class="req">*</span></label>
                            <div class="uf-input-wrap">
                                <i class="fas fa-lock ico"></i>
                                <input type="password" id="password" name="password" class="uf-input has-ico has-toggle" autocomplete="new-password" required placeholder="أدخل كلمة مرور قوية">
                                <button type="button" class="uf-toggle-pass" data-target="password" aria-label="إظهار/إخفاء كلمة المرور"><i class="fas fa-eye"></i></button>
                            </div>
                            <div class="uf-note"><i class="fas fa-info-circle"></i> 8 أحرف على الأقل، مع تنوع أحرف، وتجنب الكلمات الشائعة أو المُعادة.</div>
                        </div>
                        <div class="uf-field">
                            <label for="password_confirm">تأكيد كلمة المرور <span class="req">*</span></label>
                            <div class="uf-input-wrap">
                                <i class="fas fa-check-double ico"></i>
                                <input type="password" id="password_confirm" name="password_confirm" class="uf-input has-ico has-toggle" autocomplete="new-password" required placeholder="أعد إدخال كلمة المرور">
                                <button type="button" class="uf-toggle-pass" data-target="password_confirm" aria-label="إظهار/إخفاء تأكيد كلمة المرور"><i class="fas fa-eye"></i></button>
                            </div>
                            <div class="uf-note">يجب أن تطابق كلمة المرور المدخلة أعلاه.</div>
                        </div>
                    </div>
                </div>

                <div class="uf-section">
                    <div class="uf-section__head">
                        <div class="uf-section__num">3</div>
                        <div>
                            <h4>الصلاحية والربط الوظيفي</h4>
                            <p class="sub">حدد دور المستخدم داخل النظام، ثم اربطه بموظف إذا كان الحساب يمثل موظفًا محددًا.</p>
                        </div>
                    </div>
                    <div class="uf-grid">
                        <div class="uf-field">
                            <label for="role_id">الدور <span class="req">*</span></label>
                            <select id="role_id" name="role_id" class="uf-select" required>
                                <option value="">-- اختر الدور المناسب --</option>
                                <?php foreach ($roles as $role): ?>
                                    <?php $isAdminRole = (($role->name ?? '') === 'Admin' && (int)($role->is_system_role ?? 0) === 1); ?>
                                    <option value="<?php echo (int)$role->id; ?>" data-admin-role="<?php echo $isAdminRole ? '1' : '0'; ?>" <?php if ((string)($old['role_id'] ?? '') === (string)$role->id) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($role->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div id="admin-role-note" class="uf-alert"><i class="fas fa-shield-alt"></i> إسناد دور <strong>Admin</strong> النظامي متاح لمدير النظام (Super Admin) فقط.</div>
                            <div class="uf-note">اختر أقل صلاحية تلبي حاجة المستخدم (مبدأ الحد الأدنى من الصلاحيات).</div>
                        </div>

                        <div class="uf-field">
                            <label>نوع الحساب <span class="uf-label-hint">(توضيح)</span></label>
                            <div class="uf-input" style="display:flex;align-items:center;gap:.6rem;background:#f8fbfa;color:#5f716b;min-height:50px;">
                                <i class="fas fa-info-circle" style="color:#0d5e52;"></i>
                                <span style="font-size:.84rem;">حساب مرتبط بموظف أو حساب نظام مستقل حسب الاختيار أدناه.</span>
                            </div>
                        </div>

                        <div class="uf-field uf-field--full">
                            <label for="employee_search">ربط بموظف <span class="uf-label-hint">(اختياري)</span></label>
                            <div class="emp-picker" id="employee-picker">
                                <input type="hidden" name="employee_id" id="employee_id" value="<?php echo htmlspecialchars($selectedEmployeeId); ?>">
                                <div class="emp-picker__filters">
                                    <div>
                                        <label for="employee_branch_filter" style="font-size:.77rem;color:#5f706a;margin-bottom:.4rem;font-weight:700;display:block;">الفرع</label>
                                        <select id="employee_branch_filter" class="uf-select"><option value="">كل الفروع</option></select>
                                    </div>
                                    <div>
                                        <label for="employee_dept_filter" style="font-size:.77rem;color:#5f706a;margin-bottom:.4rem;font-weight:700;display:block;">القسم</label>
                                        <select id="employee_dept_filter" class="uf-select" disabled><option value="">اختر الفرع أولاً</option></select>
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
                                <div class="emp-picker__hint">صفِّ حسب الفرع ثم القسم، ثم ابحث بالاسم للوصول السريع. اتركه فارغًا لإنشاء حساب نظام غير مرتبط بموظف.</div>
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
                    <div class="uf-actions__left">
                        <button type="submit" class="uf-btn-primary"><i class="fas fa-save"></i> حفظ المستخدم</button>
                        <a href="<?php echo APP_URL; ?>/admin/users" class="uf-btn-secondary">إلغاء</a>
                    </div>
                    <div class="uf-actions__hint"><i class="fas fa-lock"></i> يتم الحفظ وفق صلاحياتك الحالية وسياسات الأمان.</div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function(){
  var role = document.getElementById('role_id');
  var note = document.getElementById('admin-role-note');
  if(role && note){
    function syncRole(){ var opt = role.options[role.selectedIndex]; note.style.display = (opt && opt.dataset.adminRole === '1') ? 'block' : 'none'; }
    role.addEventListener('change', syncRole); syncRole();
  }

  document.querySelectorAll('.uf-toggle-pass').forEach(function(btn){
    btn.addEventListener('click', function(){
      var input = document.getElementById(btn.getAttribute('data-target'));
      if(!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.innerHTML = show ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
    });
  });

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
  function fillSelect(sel, items, allLabel){
    if(!sel) return;
    var keep = sel.value;
    sel.innerHTML = '';
    var opt0 = document.createElement('option'); opt0.value=''; opt0.textContent=allLabel; sel.appendChild(opt0);
    items.forEach(function(it){ var o=document.createElement('option'); o.value=String(it.id); o.textContent=it.name; sel.appendChild(o); });
    if(keep && Array.prototype.some.call(sel.options, function(o){ return o.value===keep; })) sel.value = keep;
  }
  function buildFilters(){
    var bmap={};
    employees.forEach(function(e){ if(e.branchId && e.branch) bmap[e.branchId]=e.branch; });
    var bsel = branchFilter ? branchFilter.value : '';
    var branches = Object.keys(bmap).map(function(k){ return {id:k,name:bmap[k]}; }).sort(function(a,b){ return a.name.localeCompare(b.name,'ar'); });
    var depts = [];
    var dkeys = {};
    if (bsel) {
      employees.forEach(function(e){
        if(!e.deptId || !e.dept) return;
        if(String(e.branchId) !== String(bsel)) return;
        if(dkeys[e.deptId]) return;
        dkeys[e.deptId]=true; depts.push({id:e.deptId,name:e.dept});
      });
      depts.sort(function(a,b){ return a.name.localeCompare(b.name,'ar'); });
    }
    fillSelect(branchFilter, branches, 'كل الفروع');
    fillSelect(deptFilter, depts, bsel ? 'كل الأقسام' : 'اختر الفرع أولاً');
    if (deptFilter) {
      if (!bsel) { deptFilter.value = ''; deptFilter.disabled = true; }
      else { deptFilter.disabled = false; }
    }
  }
  function render(filter){
    var q = normalize(filter);
    var bsel = branchFilter ? branchFilter.value : '';
    var dsel = deptFilter ? deptFilter.value : '';
    var items = [];
    for(var i=0;i<employees.length;i++){
      var e = employees[i];
      if(bsel && String(e.branchId) !== String(bsel)) continue;
      if(dsel && String(e.deptId) !== String(dsel)) continue;
      var hay = normalize(e.name + ' ' + (e.code||'') + ' ' + (e.branch||'') + ' ' + (e.dept||''));
      if(q && hay.indexOf(q) === -1) continue;
      items.push(e);
      if(items.length >= 30) break;
    }
    list.innerHTML = '';
    if(items.length === 0){
      var empty = document.createElement('div'); empty.className='emp-picker__empty'; empty.textContent = (q||bsel||dsel) ? 'لا توجد نتائج مطابقة.' : 'لا يوجد موظفون متاحون للربط.'; list.appendChild(empty);
    } else {
      items.forEach(function(e){
        var row = document.createElement('div'); row.className='emp-picker__item'; row.setAttribute('role','option');
        var meta = [e.code?('#'+e.code):null, e.branch||null, e.dept||null].filter(Boolean).join(' · ');
        row.innerHTML = '<span class="emp-picker__name"></span><span class="emp-picker__id"></span>';
        row.querySelector('.emp-picker__name').textContent = e.name;
        row.querySelector('.emp-picker__id').textContent = meta || ('#'+e.id);
        row.addEventListener('mousedown', function(ev){ ev.preventDefault(); pick(e.id, e.name); });
        list.appendChild(row);
      });
    }
    count.textContent = (q||bsel||dsel) ? (items.length >= 30 ? 'عرض أول 30 نتيجة' : (items.length + ' نتيجة')) : (employees.length + ' موظف متاح');
  }
  function pick(id, name){ hidden.value = String(id); search.value = name; selected.textContent = 'المحدد: ' + name; clearBtn.style.display='inline-flex'; list.classList.remove('open'); }
  function clearPick(){ hidden.value=''; search.value=''; selected.textContent='بدون ربط (حساب نظام)'; clearBtn.style.display='none'; render(''); }
  search.addEventListener('focus', function(){ render(search.value); list.classList.add('open'); });
  search.addEventListener('input', function(){ if(hidden.value){ hidden.value=''; selected.textContent='بدون ربط (حساب نظام)'; clearBtn.style.display='none'; } render(search.value); list.classList.add('open'); });
  search.addEventListener('blur', function(){ setTimeout(function(){ list.classList.remove('open'); var name=currentName(); if(name){ search.value=name; selected.textContent='المحدد: '+name; clearBtn.style.display='inline-flex'; } }, 150); });
  clearBtn.addEventListener('click', function(){ clearPick(); search.focus(); });
  if(branchFilter){ branchFilter.addEventListener('change', function(){ if(deptFilter) deptFilter.value=''; buildFilters(); render(search.value); list.classList.add('open'); search.focus(); }); }
  if(deptFilter){ deptFilter.addEventListener('change', function(){ render(search.value); list.classList.add('open'); search.focus(); }); }
  buildFilters();
  var initName = currentName();
  if(initName){ search.value = initName; selected.textContent='المحدد: '+initName; clearBtn.style.display='inline-flex'; }
  render('');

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
    if(!exists){
      employees.push({
        id:id,
        name:String(emp.full_name||''),
        code:String(emp.emp_code||''),
        branchId:parseInt(emp.branch_id||0,10),
        branch:String(emp.branch_name||''),
        deptId:parseInt(emp.department_id||0,10),
        dept:String(emp.department_name||'')
      });
      buildFilters();
    }
    if(doPick){
      pick(id, String(emp.full_name||('موظف #'+id)));
      if(branchFilter && emp.branch_id){ /* keep current filter; no force */ }
      render(search.value);
    }
  }

  if(qaToggle && qaBox){
    qaToggle.addEventListener('click', function(){
      var open = qaBox.style.display !== 'none';
      qaBox.style.display = open ? 'none' : 'block';
      if(!open){ qaLoadPositions(); if(qaName) qaName.focus(); }
    });
  }
  if(qaCancel){ qaCancel.addEventListener('click', function(){ qaResetFields(); if(qaBox) qaBox.style.display='none'; }); }
  if(qaBranch){ qaBranch.addEventListener('change', function(){ qaLoadDepts(qaBranch.value); }); }
  if(qaUseBtn){ qaUseBtn.addEventListener('click', function(){ if(qaExisting){ qaAddToPicker(qaExisting,true); qaShowMsg('تم اختيار الموظف الموجود وربطه بالنموذج. اضغط "حفظ المستخدم" لإتمام العملية.', 'success'); if(qaUseWrap) qaUseWrap.style.display='none'; } }); }

  if(qaSave){
    qaSave.addEventListener('click', function(){
      qaClearMsg();
      var name = (qaName ? qaName.value : '').trim();
      var code = (qaCode ? qaCode.value : '').trim();
      if(!name && !code){ qaShowMsg('يرجى إدخال الاسم الكامل أو الرقم الوظيفي على الأقل.', 'error'); if(qaName) qaName.focus(); return; }
      var fd = new FormData();
      fd.append('full_name', name);
      fd.append('emp_code', code);
      fd.append('branch_id', qaBranch ? qaBranch.value : '');
      fd.append('department_id', qaDept ? qaDept.value : '');
      fd.append('position_id', qaPos ? qaPos.value : '');
      var csrf = document.querySelector('input[name="_token"]');
      if(csrf) fd.append('_token', csrf.value);
      qaSave.disabled = true; qaSave.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جارٍ الحفظ...';
      fetch('<?php echo APP_URL; ?>/api/employees/quick-add', { method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'} })
        .then(function(r){ return r.json().catch(function(){ return {}; }).then(function(res){ return {ok:r.ok,status:r.status,res:res||{}}; }); })
        .then(function(x){
          var res = x.res || {};
          if(x.ok && res.success && res.employee){
            qaAddToPicker(res.employee, true);
            qaShowMsg('تم إنشاء الموظف وربطه بالنموذج بنجاح. اضغط "حفظ المستخدم" لاعتماد الربط.', 'success');
            if(qaName) qaName.value=''; if(qaCode) qaCode.value='';
            return;
          }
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