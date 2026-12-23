<?php
require_once APP_ROOT . '/app/Views/layouts/header.php';
?>
<style>
.role-form-page { padding: 1.1rem 1.1rem 2.4rem; }
.role-form-page * { box-sizing: border-box; }
.rf-hero { position: relative; isolation: isolate; overflow: hidden; border-radius: 22px; padding: clamp(1.25rem,2vw + .8rem,1.9rem); margin-bottom: 1rem; color: #effaf5; background: linear-gradient(120deg, #093f37 0%, #0d6658 62%, #147b6a 100%); box-shadow: 0 18px 40px rgba(9,63,55,.20); display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap; }
.rf-hero::after { content:''; position:absolute; inset:0; z-index:-1; opacity:.4; background-image: radial-gradient(circle at 92% 18%, rgba(255,255,255,.22) 0 2px, transparent 3px); background-size:18px 18px; }
.rf-hero .eyebrow { display:inline-flex; align-items:center; gap:.5rem; color:#c6eadf; font-size:.74rem; font-weight:800; margin-bottom:.55rem; letter-spacing:.02em; }
.rf-hero .eyebrow i { color:#f3ca78; }
.rf-hero h1 { color:#fff; font-weight:900; font-size:clamp(1.45rem,2vw + .7rem,2.1rem); margin:0 0 .45rem; line-height:1.25; }
.rf-hero h1 .accent { color:#f3ca78; }
.rf-hero p { color:rgba(255,255,255,.8); margin:0; font-size:.92rem; line-height:1.9; max-width:46rem; }
.rf-back { display:inline-flex; align-items:center; gap:.5rem; color:#fff; text-decoration:none; border:1px solid rgba(255,255,255,.28); background:rgba(255,255,255,.08); padding:.68rem 1rem; border-radius:12px; font-weight:700; }
.rf-back:hover { background:rgba(255,255,255,.14); color:#fff; }

.rf-wrap { width: 100%; }
.rf-panel { background:#fff; border:1px solid #e3ece8; border-radius:20px; box-shadow:0 10px 28px rgba(22,48,43,.06); overflow:hidden; }
.rf-panel__head { padding:1.1rem 1.35rem; border-bottom:1px solid #edf3f0; background:linear-gradient(180deg,#ffffff,#fbfdfc); display:flex; align-items:center; gap:.75rem; }
.rf-panel__icon { width:42px; height:42px; border-radius:13px; display:grid; place-items:center; background:#eef7f4; color:#0d5e52; flex:0 0 auto; }
.rf-panel__title { color:#16302b; font-weight:800; font-size:1.02rem; margin:0; }
.rf-panel__sub { color:#6f817b; font-size:.78rem; margin-top:.25rem; display:block; }

.rf-body { padding:1.4rem 1.35rem; }
.rf-grid { display:grid; grid-template-columns:1fr; gap:1.15rem; }
.rf-field label { display:block; margin-bottom:.55rem; color:#17332d; font-size:.84rem; font-weight:800; }
.rf-field .req { color:#dc2626; }
.rf-input-wrap { position:relative; }
.rf-input-wrap > .ico { position:absolute; right:1rem; top:50%; transform:translateY(-50%); color:#7b8d87; font-size:.92rem; pointer-events:none; }
.rf-input { width:100%; min-height:50px; border-radius:14px; border:1px solid #d5e4de; background:#fcfefd; color:#16302b; padding:.8rem 1rem; font-size:.93rem; line-height:1.4; transition:border-color .18s, box-shadow .18s, background .18s; outline:none; }
.rf-input.has-ico { padding-right:2.8rem; }
.rf-input:hover { border-color:#9fc7bc; background:#fff; }
.rf-input:focus { border-color:#0d5e52; background:#fff; box-shadow:0 0 0 .22rem rgba(13,94,82,.10); }
.rf-input::placeholder { color:#9aa8a3; }
.rf-note { margin-top:.55rem; color:#6f7f79; font-size:.77rem; line-height:1.75; }
.rf-note i { color:#0d5e52; margin-left:4px; }
.rf-example { display:inline-block; margin-top:.35rem; padding:.2rem .55rem; border-radius:8px; background:#f3f8f6; border:1px solid #e5eeea; color:#45605a; font-size:.74rem; direction:ltr; }

.rf-info { margin-top:1.2rem; padding:.9rem 1rem; border-radius:14px; background:#f8fbfa; border:1px solid #e6efeb; color:#5f716b; font-size:.79rem; line-height:1.8; display:flex; gap:.7rem; align-items:flex-start; }
.rf-info i { color:#c8943f; margin-top:.15rem; }

.rf-actions { padding:1.1rem 1.35rem; display:flex; gap:.75rem; flex-wrap:wrap; align-items:center; justify-content:space-between; background:linear-gradient(180deg,#fbfdfc,#f7fbf9); border-top:1px solid #edf3f0; }
.rf-actions__left { display:flex; gap:.75rem; flex-wrap:wrap; align-items:center; }
.rf-btn-primary { display:inline-flex; align-items:center; gap:.6rem; background:linear-gradient(90deg,#0d5e52,#147b6a); color:#fff; border:0; border-radius:14px; padding:.86rem 1.45rem; font-weight:800; cursor:pointer; box-shadow:0 12px 24px rgba(13,94,82,.20); font-size:.93rem; min-width:150px; justify-content:center; }
.rf-btn-primary:hover { filter:brightness(1.03); transform:translateY(-1px); }
.rf-btn-secondary { display:inline-flex; align-items:center; gap:.5rem; padding:.84rem 1.1rem; border-radius:14px; border:1px solid #d6e3dd; background:#fff; color:#16302b; text-decoration:none; font-weight:700; min-width:110px; justify-content:center; }
.rf-btn-secondary:hover { background:#f8fbfa; color:#16302b; }
.rf-actions__hint { color:#6f817b; font-size:.77rem; }
</style>

<div class="role-form-page">
    <div class="rf-hero">
        <div>
            <div class="eyebrow"><i class="fas fa-shield-alt"></i> إدارة الوصول والصلاحيات</div>
            <h1>إضافة <span class="accent">دور جديد</span></h1>
            <p>إنشاء دور جديد لتجميع الصلاحيات ومنحها للمستخدمين بشكل منظم وواضح.</p>
        </div>
        <a href="<?php echo APP_URL; ?>/admin/roles" class="rf-back"><i class="fas fa-arrow-right"></i> رجوع للأدوار</a>
    </div>

    <div class="rf-wrap">
        <div class="rf-panel">
            <div class="rf-panel__head">
                <div class="rf-panel__icon"><i class="fas fa-user-tag"></i></div>
                <div>
                    <div class="rf-panel__title">بيانات الدور</div>
                    <span class="rf-panel__sub">أدخل اسم الدور ووصفه، ثم يمكنك ضبط الصلاحيات بعد الحفظ.</span>
                </div>
            </div>

            <form action="<?php echo APP_URL; ?>/admin/roles" method="POST">
                <?= csrf_field() ?>
                <div class="rf-body">
                    <div class="rf-grid">
                        <div class="rf-field">
                            <label for="name">اسم الدور <span class="req">*</span></label>
                            <div class="rf-input-wrap">
                                <i class="fas fa-tag ico"></i>
                                <input type="text" id="name" name="name" class="rf-input has-ico" required pattern="[A-Za-z_]+" title="استخدم أحرف إنجليزية وشرطة سفلية فقط." placeholder="مثال: Supervisor" autocomplete="off">
                            </div>
                            <div class="rf-note"><i class="fas fa-info-circle"></i> استخدم اسمًا تقنيًا واضحًا باللغة الإنجليزية (أحرف وشرطة سفلية فقط).
                                <br><span class="rf-example">Supervisor</span> <span class="rf-example">DataEntry</span> <span class="rf-example">Accountant</span>
                            </div>
                        </div>

                        <div class="rf-field">
                            <label for="description">وصف الدور <span class="req">*</span></label>
                            <div class="rf-input-wrap">
                                <i class="fas fa-align-right ico"></i>
                                <input type="text" id="description" name="description" class="rf-input has-ico" required placeholder="مثال: مشرف قسم يطّلع على تقييمات فريقه" autocomplete="off">
                            </div>
                            <div class="rf-note"><i class="fas fa-info-circle"></i> اكتب وصفًا قصيرًا يوضح مسؤولية هذا الدور لمن يراه في الإدارة.</div>
                        </div>
                    </div>

                    <div class="rf-info">
                        <i class="fas fa-lightbulb"></i>
                        <div>بعد حفظ الدور ستتمكن من تحديد صلاحياته من صفحة <strong>إدارة الأدوار والصلاحيات</strong>.</div>
                    </div>
                </div>

                <div class="rf-actions">
                    <div class="rf-actions__left">
                        <button type="submit" class="rf-btn-primary"><i class="fas fa-save"></i> حفظ الدور</button>
                        <a href="<?php echo APP_URL; ?>/admin/roles" class="rf-btn-secondary">إلغاء</a>
                    </div>
                    <div class="rf-actions__hint">يمكن تعديل الصلاحيات بعد الإنشاء.</div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once APP_ROOT . '/app/Views/layouts/footer.php';
?>