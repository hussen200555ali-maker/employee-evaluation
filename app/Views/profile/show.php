<?php
require_once APP_ROOT . '/app/Views/layouts/header.php';

$e = static function ($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$valueOrDash = static function ($value) use ($e): string {
    return ($value === null || trim((string)$value) === '') ? '—' : $e($value);
};
$formatDate = static function ($value) {
    $ts = strtotime((string)$value);
    return $ts ? date('Y-m-d H:i', $ts) : null;
};
$relTime = static function ($value): string {
    $ts = strtotime((string)$value);
    if ($ts === false) {
        return '—';
    }
    $diff = max(0, time() - $ts);
    if ($diff < 60) return 'الآن';
    if ($diff < 3600) return 'منذ ' . (int)floor($diff / 60) . ' د';
    if ($diff < 86400) return 'منذ ' . (int)floor($diff / 3600) . ' س';
    if ($diff < 604800) return 'منذ ' . (int)floor($diff / 86400) . ' أيام';
    return date('Y-m-d', $ts);
};

$hasEmployee = !empty($employee);
$createdAt = $formatDate($account->created_at ?? null);
$lastLoginAt = $formatDate($account->last_login_at ?? null);
$passwordChangedAt = $formatDate($lastPasswordChange);
?>
<style>
/* PROFILE-V1.0 — تعديلات موضعية ببادئة up- تحافظ على هوية التيل/الذهب */
.up-profile { max-width: 1180px; margin: 0 auto; padding-bottom: 2rem; }
.up-profile a:focus-visible, .up-profile button:focus-visible {
    outline: 3px solid rgba(200,148,63,.55); outline-offset: 2px; border-radius: 10px;
}
.up-hero__identity { display: flex; align-items: center; gap: 1rem; min-width: 0; }
.up-avatar {
    width: 66px; height: 66px; border-radius: 20px; flex: 0 0 auto;
    display: grid; place-items: center; background: linear-gradient(145deg,#147b6a,#093f37);
    border: 2px solid #f3ca78; color: #fff; font-size: 1.7rem; font-weight: 900;
    box-shadow: 0 10px 24px rgba(3,34,29,.3);
}
.up-hero h1 { margin: 0 0 .2rem; }
.up-hero__meta { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .85rem; }
.up-hero__meta .app-chip {
    background: rgba(255,255,255,.12); border-color: rgba(255,255,255,.26); color: #fff;
}
.up-hero__meta .up-ltr { color: #fff; }
.up-hero__stats { width: auto; }
.up-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; margin-bottom: 1rem; }
.up-card { margin-bottom: 0; min-width: 0; }
.up-card__body { padding: 1rem 1.15rem 1.15rem; }
.up-kv {
    display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem;
    padding: .62rem 0; border-bottom: 1px dashed #e7f0eb;
}
.up-kv:last-child { border-bottom: 0; padding-bottom: 0; }
.up-kv__label { flex: 0 0 8.4rem; color: #6f817b; font-size: .78rem; font-weight: 800; line-height: 1.7; }
.up-kv__value { min-width: 0; overflow-wrap: anywhere; color: #16302b; font-size: .9rem; font-weight: 700; line-height: 1.7; }
.up-kv__value .app-chip { margin: .1rem .2rem .1rem 0; }
.up-ltr { direction: ltr; unicode-bidi: isolate; display: inline-block; text-align: left; font-variant-numeric: tabular-nums; }
.up-muted { color: #6f817b; font-size: .82rem; font-weight: 600; }
.up-readonly {
    display: flex; align-items: flex-start; gap: .55rem; margin-top: .9rem;
    padding: .7rem .85rem; background: #f8fbf9; border: 1px solid #e2eee8;
    border-radius: 12px; color: #52665f; font-size: .78rem; line-height: 1.7;
}
.up-readonly i { color: #c8943f; margin-top: .2rem; }
.up-note { margin: .8rem 0 0; color: #6f817b; font-size: .76rem; line-height: 1.7; }
.up-activity { list-style: none; margin: 0; padding: .35rem 1.15rem 1rem; }
.up-activity__item { display: flex; align-items: flex-start; gap: .75rem; padding: .72rem 0; border-bottom: 1px dashed #e7f0eb; }
.up-activity__item:last-child { border-bottom: 0; }
.up-activity__icon {
    width: 2.25rem; height: 2.25rem; border-radius: 12px; flex: 0 0 auto;
    display: grid; place-items: center; background: #f1f8f4; color: #0d5e52; font-size: .85rem;
}
.up-activity__icon--gold { background: #fdf6e8; color: #8d5e0c; }
.up-activity__icon--blue { background: #eff6ff; color: #1858a2; }
.up-activity__icon--red { background: #fef2f2; color: #991b1b; }
.up-activity__body { min-width: 0; }
.up-activity__label { display: block; color: #16302b; font-size: .86rem; font-weight: 800; }
.up-activity__time { display: block; color: #6f817b; font-size: .73rem; margin-top: .2rem; }
.up-quick__grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; padding: 1rem 1.15rem 1.15rem; }
.up-quick__grid .app-btn-ghost { justify-content: center; width: 100%; }
@media (max-width: 900px) {
    .up-grid { grid-template-columns: 1fr; }
    .up-quick__grid { grid-template-columns: 1fr; }
}
@media (max-width: 560px) {
    .up-hero__identity { align-items: flex-start; }
    .up-avatar { width: 56px; height: 56px; border-radius: 17px; font-size: 1.35rem; }
    .up-hero__stats { width: 100%; }
    .up-stat { flex: 1 1 45%; }
    .up-kv { flex-direction: column; gap: .2rem; }
    .up-kv__label { flex: auto; }
    .up-kv__value { text-align: start; }
}
</style>

<main class="container up-profile" aria-labelledby="upTitle">
    <section class="app-hero up-hero">
        <div class="app-hero__left">
            <div class="app-eyebrow"><i class="fas fa-user-circle"></i> مساحة المستخدم</div>
            <div class="up-hero__identity">
                <div class="up-avatar" aria-hidden="true"><?= $e($avatarInitial) ?></div>
                <div>
                    <h1 id="upTitle">حسابي</h1>
                    <p style="margin:0">ملخص بيانات حسابك والارتباط الوظيفي المرتبط به — للعرض فقط.</p>
                </div>
            </div>
            <div class="up-hero__meta">
                <span class="app-chip app-chip--mint"><i class="fas fa-check-circle"></i> <?= $e($statusLabel) ?></span>
                <?php if ($lastLoginAt !== null): ?>
                    <span class="app-chip app-chip--blue"><i class="fas fa-clock"></i> آخر دخول: <span class="up-ltr" dir="ltr"><?= $e($lastLoginAt) ?></span></span>
                <?php endif; ?>
                <span class="app-chip app-chip--gold"><i class="fas fa-user-tag"></i> <?= count($roles) ?> <?= count($roles) === 1 ? 'دور' : 'أدوار' ?></span>
            </div>
        </div>
        <div class="app-hero__stats up-hero__stats" aria-label="ملخص الحساب">
            <div class="app-stat"><i class="fas fa-id-badge"></i><strong><?= $hasEmployee ? 'مرتبط' : 'غير مرتبط' ?></strong><span>الارتباط الوظيفي</span></div>
            <div class="app-stat"><i class="fas fa-shield-alt"></i><strong>للقراءة</strong><span>نوع هذه الصفحة</span></div>
        </div>
    </section>

    <?php if ($queryError): ?>
        <div class="alert-message warning" role="status">
            <i class="fas fa-triangle-exclamation"></i> تعذّر تحميل بعض تفاصيل الحساب مؤقتاً. البيانات المعروضة أدناه محدودة؛ يرجى تحديث الصفحة أو مراجعة مسؤول النظام.
        </div>
    <?php endif; ?>

    <div class="up-grid">
        <!-- معلومات الحساب -->
        <section class="app-card up-card" aria-labelledby="upAccountTitle">
            <div class="app-card__header">
                <h2 class="app-card__title" id="upAccountTitle"><i class="fas fa-id-card"></i> معلومات الحساب</h2>
                <span class="app-count"><i class="fas fa-lock"></i> للقراءة فقط</span>
            </div>
            <div class="up-card__body">
                <div class="up-kv"><span class="up-kv__label">الاسم الظاهر</span><span class="up-kv__value"><?= $e($displayName) ?></span></div>
                <div class="up-kv"><span class="up-kv__label">اسم المستخدم</span><span class="up-kv__value"><span class="up-ltr" dir="ltr"><?= $valueOrDash($account->username ?? null) ?></span></span></div>
                <div class="up-kv"><span class="up-kv__label">البريد الإلكتروني</span><span class="up-kv__value"><span class="up-ltr" dir="ltr"><?= $valueOrDash($account->email ?? null) ?></span></span></div>
                <div class="up-kv">
                    <span class="up-kv__label">الدور / الأدوار</span>
                    <span class="up-kv__value">
                        <?php if ($roles !== []): ?>
                            <?php foreach ($roles as $role): ?>
                                <span class="app-chip app-chip--mint"><i class="fas fa-user-tag"></i> <?= $e($role) ?></span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="up-muted">لم يُحدد دور لهذا الحساب</span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="up-kv"><span class="up-kv__label">حالة الحساب</span><span class="up-kv__value"><span class="app-chip app-chip--mint"><?= $e($statusLabel) ?></span></span></div>
                <div class="up-kv"><span class="up-kv__label">تاريخ الإنشاء</span><span class="up-kv__value"><?= $createdAt !== null ? '<span class="up-ltr" dir="ltr">' . $e($createdAt) . '</span>' : '—' ?></span></div>
                <div class="up-kv"><span class="up-kv__label">آخر دخول</span><span class="up-kv__value"><?= $lastLoginAt !== null ? '<span class="up-ltr" dir="ltr">' . $e($lastLoginAt) . '</span>' : 'لا يوجد تسجيل دخول مسجّل' ?></span></div>
                <div class="up-readonly"><i class="fas fa-info-circle" aria-hidden="true"></i> بيانات هذه الصفحة للعرض فقط. تحديث البريد الإلكتروني أو اسم المستخدم أو ربط الموظف يتم عبر مسؤول النظام.</div>
            </div>
        </section>

        <!-- الارتباط الوظيفي -->
        <section class="app-card up-card" aria-labelledby="upJobTitle">
            <div class="app-card__header">
                <h2 class="app-card__title" id="upJobTitle"><i class="fas fa-briefcase"></i> الارتباط الوظيفي</h2>
                <span class="app-count"><?= $hasEmployee ? 'موظف مرتبط' : 'غير مرتبط' ?></span>
            </div>
            <?php if ($hasEmployee): ?>
                <div class="up-card__body">
                    <div class="up-kv"><span class="up-kv__label">اسم الموظف</span><span class="up-kv__value"><?= $valueOrDash($employee->full_name ?? null) ?></span></div>
                    <div class="up-kv"><span class="up-kv__label">الرقم الوظيفي</span><span class="up-kv__value"><span class="up-ltr" dir="ltr"><?= $valueOrDash($employee->emp_code ?? null) ?></span></span></div>
                    <div class="up-kv"><span class="up-kv__label">المسمى الوظيفي</span><span class="up-kv__value"><?= $valueOrDash($employee->position_title ?? null) ?></span></div>
                    <div class="up-kv"><span class="up-kv__label">القسم</span><span class="up-kv__value"><?= $valueOrDash($employee->department_name ?? null) ?></span></div>
                    <div class="up-kv"><span class="up-kv__label">الفرع</span><span class="up-kv__value"><?= $valueOrDash($employee->branch_name ?? null) ?></span></div>
                    <?php if (isset($employee->is_active) && (int)$employee->is_active === 0): ?>
                        <div class="up-kv"><span class="up-kv__label">حالة السجل</span><span class="up-kv__value"><span class="app-chip app-chip--gold">سجل موظف غير نشط</span></span></div>
                    <?php endif; ?>
                    <p class="up-note">تُعرض بيانات موظفك فقط، ولا تتضمن تقييمات أداء أو تقارير أو بيانات زملاء.</p>
                </div>
            <?php else: ?>
                <div class="app-empty" role="status">
                    <i class="fas fa-unlink" aria-hidden="true"></i>
                    <h3>لا يوجد ارتباط وظيفي</h3>
                    <p>هذا الحساب غير مرتبط بسجل موظف. تظهر البيانات الوظيفية بعد ربطه من الإدارة.</p>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="up-grid">
        <!-- الأمان -->
        <section class="app-card up-card" aria-labelledby="upSecurityTitle">
            <div class="app-card__header">
                <h2 class="app-card__title" id="upSecurityTitle"><i class="fas fa-shield-alt"></i> أمان الحساب</h2>
                <span class="app-count"><i class="fas fa-key"></i> مسار منفصل</span>
            </div>
            <div class="up-card__body">
                <p class="up-muted" style="margin:0 0 .3rem; line-height:1.8">
                    كلمة المرور محفوظة ولا تُعرض في هذه الصفحة. يمكنك تغييرها من صفحة «تغيير كلمة المرور» دون تعديل أي بيانات أخرى في حسابك.
                </p>
                <?php if ($passwordChangedAt !== null): ?>
                    <div class="up-kv"><span class="up-kv__label">آخر تغيير</span><span class="up-kv__value"><span class="up-ltr" dir="ltr"><?= $e($passwordChangedAt) ?></span></span></div>
                <?php endif; ?>
                <a class="app-btn-gold" href="<?= $e(APP_URL) ?>/change-password"><i class="fas fa-key"></i> تغيير كلمة المرور</a>
                <p class="up-note">تظهر قواعد كلمة المرور داخل صفحة تغيير كلمة المرور.</p>
            </div>
        </section>

        <!-- النشاط الأخير -->
        <section class="app-card up-card" aria-labelledby="upActivityTitle">
            <div class="app-card__header">
                <h2 class="app-card__title" id="upActivityTitle"><i class="fas fa-history"></i> النشاط الأخير</h2>
                <span class="app-count"><?= count($activity) ?> أحداث مختارة</span>
            </div>
            <?php if ($activity === []): ?>
                <div class="app-empty" role="status">
                    <i class="fas fa-clock" aria-hidden="true"></i>
                    <h3>لا توجد أحداث حديثة</h3>
                    <p>لا توجد أحداث مسموحة لعرضها لحسابك حالياً.</p>
                </div>
            <?php else: ?>
                <ul class="up-activity">
                    <?php foreach ($activity as $item):
                        $meta = $activityLabels[$item->action] ?? ['label' => 'حدث متعلق بالحساب', 'icon' => 'fa-info-circle', 'tone' => 'blue'];
                    ?>
                        <li class="up-activity__item">
                            <span class="up-activity__icon up-activity__icon--<?= $e($meta['tone']) ?>" aria-hidden="true"><i class="fas <?= $e($meta['icon']) ?>"></i></span>
                            <span class="up-activity__body">
                                <span class="up-activity__label"><?= $e($meta['label']) ?></span>
                                <span class="up-activity__time"><i class="fas fa-clock"></i> <span dir="ltr"><?= $e($relTime($item->created_at)) ?></span></span>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="up-note" style="padding:0 1.15rem 1rem">أحداث مختصرة تخص حسابك فقط، دون تفاصيل فنية أو عناوين اتصال.</p>
            <?php endif; ?>
        </section>
    </div>

    <!-- روابط سريعة -->
    <section class="app-card up-card" aria-labelledby="upQuickTitle">
        <div class="app-card__header">
            <h2 class="app-card__title" id="upQuickTitle"><i class="fas fa-bolt"></i> روابط سريعة</h2>
            <span class="app-count">مسارات موجودة</span>
        </div>
        <div class="up-quick__grid">
            <a class="app-btn-ghost" href="<?= $e(APP_URL) ?>/dashboard"><i class="fas fa-tachometer-alt"></i> لوحة التحكم</a>
            <a class="app-btn-ghost" href="<?= $e(APP_URL) ?>/notifications"><i class="fas fa-bell"></i> الإشعارات</a>
            <a class="app-btn-ghost" href="<?= $e(APP_URL) ?>/change-password"><i class="fas fa-key"></i> تغيير كلمة المرور</a>
        </div>
    </section>
</main>

<?php require_once APP_ROOT . '/app/Views/layouts/footer.php'; ?>
