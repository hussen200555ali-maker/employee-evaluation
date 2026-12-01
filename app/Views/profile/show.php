<?php
require_once APP_ROOT . '/app/Views/layouts/header.php';

$e = static function ($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$valueOrDash = static function ($value) use ($e): string {
    return ($value === null || trim((string)$value) === '') ? '—' : $e($value);
};
$arabicMonths = [
    1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 5 => 'مايو', 6 => 'يونيو',
    7 => 'يوليو', 8 => 'أغسطس', 9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
];
// عرض فقط: تاريخ ميلادي بأسماء الأشهر العربية وأرقام لاتينية، بتوقيت النظام (Asia/Riyadh).
$formatDate = static function ($value) use ($arabicMonths) {
    $ts = strtotime((string)$value);
    if ($ts === false) {
        return null;
    }
    $suffix = (int)date('G', $ts) < 12 ? 'ص' : 'م';
    return date('j', $ts) . ' ' . $arabicMonths[(int)date('n', $ts)] . ' ' . date('Y', $ts)
        . '، ' . date('g:i', $ts) . ' ' . $suffix;
};
$plural = static function (int $n, string $one, string $two, string $few, string $many): string {
    if ($n === 1) return $one;
    if ($n === 2) return $two;
    if ($n >= 3 && $n <= 10) return $few;
    return $many;
};
// النص المرئي نسبي، والتاريخ الكامل يظهر في title (tooltip) عند توفره.
$relTime = static function ($value) use ($plural): string {
    $ts = strtotime((string)$value);
    if ($ts === false) {
        return '—';
    }
    $diff = max(0, time() - $ts);
    if ($diff < 60) return 'الآن';
    if ($diff < 3600) {
        $n = (int)floor($diff / 60);
        return 'منذ ' . $plural($n, 'دقيقة', 'دقيقتين', $n . ' دقائق', $n . ' دقيقة');
    }
    if ($diff < 86400) {
        $n = (int)floor($diff / 3600);
        return 'منذ ' . $plural($n, 'ساعة', 'ساعتين', $n . ' ساعات', $n . ' ساعة');
    }
    $n = (int)floor($diff / 86400);
    return 'منذ ' . $plural($n, 'يوم', 'يومين', $n . ' أيام', $n . ' يومًا');
};

// ترجمة أسماء الأدوار للعرض فقط — لا تغيّر الدور المسجل ولا صلاحياته.
$roleLabelMap = [
    'admin'    => 'مدير النظام',
    'hr'       => 'الموارد البشرية',
    'manager'  => 'مدير',
    'staff'    => 'موظف',
    'employee' => 'موظف',
    'viewer'   => 'مطّلع',
    'auditor'  => 'مراجع',
];
$roleLabel = static function (string $name) use ($roleLabelMap): string {
    $key = mb_strtolower(trim($name), 'UTF-8');
    return $roleLabelMap[$key] ?? trim($name);
};

$hasEmployee = !empty($employee);
$createdAt = $formatDate($account->created_at ?? null);
$lastLoginAt = $formatDate($account->last_login_at ?? null);
$passwordChangedAt = $formatDate($lastPasswordChange);
?>
<style>
/* PROFILE-UI-POLISH — تصميم مؤسسي متناسق، محافظ على الهوية الداكنة */
.up-profile {
    --up-ink: #16302b;
    --up-muted: #647872;
    --up-muted-2: #7a8d87;
    --up-line: #e6eeea;
    --up-line-soft: #edf3f0;
    --up-surface: #ffffff;
    --up-surface-soft: #f8fbfa;
    --up-teal: #0d6658;
    --up-teal-deep: #093f37;
    --up-gold: #c8943f;
    --up-radius: 18px;
    --up-radius-sm: 12px;
    max-width: 1180px;
    margin: 0 auto;
    padding-bottom: 2.5rem;
}
.up-profile a:focus-visible, .up-profile button:focus-visible {
    outline: 3px solid rgba(200,148,63,.55);
    outline-offset: 2px;
    border-radius: 10px;
}

/* الهيرو: هوية داكنة كما هي مع ضبط إيقاع */
.up-hero__identity { display: flex; align-items: center; gap: 1.1rem; min-width: 0; }
.up-avatar {
    width: 68px; height: 68px; border-radius: 20px; flex: 0 0 auto;
    display: grid; place-items: center;
    background: linear-gradient(145deg, #147b6a, #093f37);
    border: 2px solid #f3ca78; color: #fff;
    font-size: 1.75rem; font-weight: 900;
    box-shadow: 0 10px 24px rgba(3,34,29,.28);
}
.up-hero h1 { margin: 0 0 .25rem; letter-spacing: -.01em; }
.up-hero__meta { display: flex; flex-wrap: wrap; gap: .55rem; margin-top: .9rem; }
.up-hero__meta .app-chip {
    background: rgba(255,255,255,.1);
    border-color: rgba(255,255,255,.22);
    color: #fff;
    backdrop-filter: blur(4px);
}
.up-hero__meta .up-ltr { color: #fff; }
.up-hero__stats { width: auto; gap: .7rem; }
.up-profile .app-stat {
    border-radius: 14px;
    border-color: rgba(255,255,255,.16);
    background: rgba(255,255,255,.08);
}

/* شبكة البطاقات */
.up-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.25rem;
    margin-bottom: 1.25rem;
}

/* البطاقة المؤسسية */
.up-card {
    margin-bottom: 0; min-width: 0;
    background: var(--up-surface);
    border: 1px solid var(--up-line);
    border-radius: var(--up-radius);
    box-shadow: 0 2px 8px rgba(22,48,43,.04), 0 1px 2px rgba(22,48,43,.02);
    transition: box-shadow .25s ease, border-color .25s ease;
    overflow: hidden;
}
.up-card:hover {
    box-shadow: 0 12px 32px rgba(22,48,43,.08), 0 2px 6px rgba(22,48,43,.04);
    border-color: #d5e3dc;
}
.up-card--account { border-top: 3px solid #0d6658; }
.up-card--job { border-top: 3px solid #c8943f; }
.up-card--security { border-top: 3px solid #176A56; }
.up-card--activity { border-top: 3px solid #147b6a; }
.up-card--quick { border-top: 3px solid #0d6658; }
.up-profile .app-card__header {
    padding: 1.1rem 1.35rem;
    background: linear-gradient(180deg, #ffffff 0%, #fbfdfc 100%);
    border-bottom: 1px solid var(--up-line-soft);
    align-items: center;
}
.up-profile .app-card__title {
    font-size: 1.02rem;
    font-weight: 800;
    color: var(--up-ink);
    gap: .7rem;
    letter-spacing: -.01em;
}
.up-profile .app-card__title i {
    width: 36px; height: 36px;
    border-radius: 11px;
    display: inline-grid; place-items: center; flex: 0 0 auto;
    background: linear-gradient(180deg, #edf6f2 0%, #e4f0eb 100%);
    color: var(--up-teal);
    font-size: .92rem;
    border: 1px solid #dceae4;
}
.up-profile .app-count {
    background: #f7faf9;
    border: 1px solid #e1ebe6;
    color: #566d67;
    font-size: 13px;
    font-weight: 700;
    padding: .4rem .85rem;
}
.up-card__body { padding: 1.25rem 1.35rem 1.35rem; }

/* صفوف المعلومات */
.up-kv {
    display: flex; align-items: flex-start; justify-content: space-between; gap: 1.25rem;
    padding: .8rem 0;
    border-bottom: 1px solid var(--up-line-soft);
}
.up-kv:last-child { border-bottom: 0; padding-bottom: 0; }
.up-kv__label {
    flex: 0 0 9rem;
    color: var(--up-muted);
    font-size: 13px;
    font-weight: 700;
    line-height: 1.7;
}
.up-kv__value {
    min-width: 0; overflow-wrap: anywhere;
    color: var(--up-ink);
    font-size: .92rem;
    font-weight: 700;
    line-height: 1.7;
}
.up-kv__value .app-chip { margin: .1rem .2rem .1rem 0; }

/* الارتباط الوظيفي: خلايا معلومات */
.up-job-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: .85rem;
}
.up-job-grid .up-kv {
    flex-direction: column; gap: .35rem;
    padding: .95rem 1rem;
    border: 1px solid var(--up-line);
    border-radius: 14px;
    background: linear-gradient(180deg, #ffffff 0%, #fbfdfc 100%);
    transition: border-color .2s ease, background-color .2s ease;
}
.up-job-grid .up-kv:hover { border-color: #cfe0d8; background: #fdfefe; }
.up-job-grid .up-kv__label {
    flex: 0 0 auto;
    font-size: 13px;
    color: var(--up-muted);
    font-weight: 700;
    display: inline-flex; align-items: center; gap: .45rem;
}
.up-job-grid .up-kv__label i { color: #0d6658; font-size: .82rem; width: 1rem; text-align: center; }
.up-job-grid .up-kv__value { font-size: .95rem; color: var(--up-ink); font-weight: 700; }
.up-job-grid .up-kv--wide { grid-column: 1 / -1; }
.up-job-grid .up-kv--person { background: linear-gradient(180deg, #ffffff 0%, #f9fcfb 100%); }
.up-job-grid .up-kv--org { background: linear-gradient(180deg, #fbfefd 0%, #f6faf8 100%); }
.up-job-grid .up-kv--wide .up-kv__value { font-size: 1rem; }

.up-ltr { direction: ltr; unicode-bidi: isolate; display: inline-block; text-align: left; font-variant-numeric: tabular-nums; }
.up-date { unicode-bidi: plaintext; }
.up-muted { color: var(--up-muted); font-size: 13px; font-weight: 600; }

/* ملاحظة للقراءة فقط */
.up-readonly {
    display: flex; align-items: flex-start; gap: .65rem;
    margin-top: .6rem;
    padding: .85rem 1rem;
    background: #f7fbf9;
    border: 1px solid #dfeae5;
    border-inline-start: 4px solid var(--up-teal);
    border-radius: 10px;
    color: #516762;
    font-size: 13px; line-height: 1.8;
}
.up-readonly i { color: var(--up-teal); margin-top: .2rem; font-size: .95rem; }
.up-note { margin: .85rem 0 0; color: var(--up-muted); font-size: 13px; line-height: 1.7; }

/* أمان الحساب */
.up-card--security .up-card__body { display: flex; flex-direction: column; gap: 1rem; }
.up-security-banner {
    display: flex; gap: .9rem; align-items: flex-start;
    padding: 1rem 1rem;
    background: linear-gradient(180deg, #f7fbf9 0%, #f2f8f5 100%);
    border: 1px solid #dceae4;
    border-radius: 14px;
}
.up-security-banner__icon {
    width: 44px; height: 44px; border-radius: 12px; flex: 0 0 auto;
    display: grid; place-items: center;
    background: #e8f3ef; color: #0d6658; font-size: 1.1rem;
    border: 1px solid #cfe0d8;
}
.up-security-banner__title { display: block; color: #16302b; font-size: .95rem; font-weight: 800; margin-bottom: .25rem; }
.up-security-banner__text { margin: 0; color: #5f726c; font-size: 13px; line-height: 1.8; }
.up-security-meta {
    display: flex; align-items: center; justify-content: space-between; gap: .75rem;
    padding: .85rem 1rem;
    background: #fbfdfc; border: 1px solid #e6eeea; border-radius: 12px;
}
.up-security-meta__label { color: #5f726c; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: .45rem; }
.up-security-meta__label i { color: #c8943f; }
.up-security-meta__value { color: #16302b; font-size: .9rem; font-weight: 700; }
.up-security-action {
    display: flex; flex-direction: column; align-items: flex-start; gap: .75rem;
    padding-top: .85rem; margin-top: .1rem;
    border-top: 1px solid #e7eeea;
}
.up-card--security .up-btn-security { align-self: flex-start; margin-top: 0; }
.up-security-action .up-readonly { margin-top: 0; width: 100%; }

/* النشاط */
.up-activity { list-style: none; margin: 0; padding: .25rem 1.35rem 1rem; position: relative; }
.up-activity::before {
    content: ''; position: absolute;
    top: 1rem; bottom: 1.8rem;
    inset-inline-start: calc(1.35rem + 1.2rem - 1px);
    width: 2px; background: linear-gradient(180deg, #dceae4 0%, #e9f1ed 100%);
    border-radius: 2px;
}
.up-activity__item {
    display: flex; align-items: flex-start; gap: .85rem;
    padding: .85rem 0;
    border-bottom: 1px solid var(--up-line-soft);
    position: relative;
}
.up-activity__item:last-child { border-bottom: 0; padding-bottom: .25rem; }
.up-activity__icon {
    width: 2.4rem; height: 2.4rem; border-radius: 12px; flex: 0 0 auto;
    display: grid; place-items: center;
    background: #f1f8f4; color: var(--up-teal);
    font-size: .88rem; border: 1px solid #e3eee8;
    position: relative; z-index: 1;
}
.up-activity__icon--gold { background: #fdf6e8; color: #8d5e0c; border-color: #f0e3c8; }
.up-activity__icon--blue { background: #eff6ff; color: #1858a2; border-color: #dbeafe; }
.up-activity__icon--red { background: #fef2f2; color: #991b1b; border-color: #fee2e2; }
.up-activity__body { min-width: 0; flex: 1; }
.up-activity__label { display: block; color: var(--up-ink); font-size: .88rem; font-weight: 700; line-height: 1.5; }
.up-activity__time { display: block; color: var(--up-muted); font-size: 13px; margin-top: .25rem; }

/* روابط سريعة */
.up-quick__grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .85rem; padding: 1.15rem 1.35rem 1.35rem; }
.up-quick__link {
    display: flex; align-items: center; gap: .85rem;
    padding: 1rem 1rem;
    border: 1px solid #dfe9e4; border-radius: 14px;
    background: linear-gradient(180deg, #ffffff 0%, #fbfdfc 100%);
    text-decoration: none; color: inherit;
    transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
}
.up-quick__link:hover { border-color: #c8943f; box-shadow: 0 8px 22px rgba(22,48,43,.07); transform: translateY(-1px); }
.up-quick__icon {
    width: 44px; height: 44px; border-radius: 12px; flex: 0 0 auto;
    display: grid; place-items: center;
    background: #edf5f2; color: #0d6658; font-size: 1rem;
    border: 1px solid #dceae4;
}
.up-quick__icon--gold { background: #fdf6e8; color: #9a6700; border-color: #efe0bf; }
.up-quick__icon--teal { background: #e8f5f1; color: #176A56; border-color: #cfe2da; }
.up-quick__text { display: flex; flex-direction: column; gap: .15rem; min-width: 0; flex: 1; }
.up-quick__text strong { color: #16302b; font-size: .92rem; font-weight: 800; line-height: 1.4; }
.up-quick__text small { color: #647872; font-size: 13px; line-height: 1.5; }
.up-quick__arrow { color: #9aaca6; font-size: .8rem; flex: 0 0 auto; }

/* أحجام النصوص الثانوية: 13px كمبيوتر، 12px هاتف */
.up-profile .app-eyebrow { font-size: 13px; }
.up-profile .app-chip { font-size: 13px; }
.up-profile .app-count { font-size: 13px; }
.up-profile .app-stat span { font-size: 13px; }
.up-profile .app-empty p { font-size: 13px; }
.up-profile .app-empty { margin: 1.15rem 1.35rem 1.35rem; border-radius: 14px; }

/* زر تغيير كلمة المرور: الألوان المطلوبة مع تحسين المظهر */
.up-profile .up-btn-security {
    background: #176A56; color: #fff;
    padding: .82rem 1.6rem;
    min-height: 48px;
    min-width: 220px;
    justify-content: center;
    border-radius: 12px;
    font-size: .92rem;
    font-weight: 800;
    letter-spacing: .01em;
    box-shadow: 0 10px 22px rgba(23,106,86,.28);
}
.up-profile .up-btn-security:hover { background: #105744; color: #fff; filter: none; box-shadow: 0 12px 26px rgba(16,87,68,.3); }
.up-profile .up-btn-security:active { background: #0C493A; color: #fff; box-shadow: 0 4px 12px rgba(12,73,58,.24); }
.up-profile .up-btn-security:focus-visible { outline: 3px solid #D8C36A; outline-offset: 2px; }

@media (max-width: 900px) {
    .up-grid { grid-template-columns: 1fr; gap: 1rem; }
    .up-quick__grid { grid-template-columns: 1fr; }
}
@media (max-width: 560px) {
    .up-profile { padding-bottom: 2rem; }
    .up-hero__identity { align-items: flex-start; }
    .up-avatar { width: 58px; height: 58px; border-radius: 18px; font-size: 1.45rem; }
    .up-hero__stats { width: 100%; gap: .55rem; }
    .up-stat { flex: 1 1 45%; min-width: 0; }
    .up-profile .app-card__header { padding: .95rem 1rem; }
    .up-card__body { padding: 1rem; }
    .up-kv { flex-direction: column; gap: .25rem; padding: .7rem 0; }
    .up-kv__label { flex: auto; }
    .up-kv__value { text-align: start; }
    .up-job-grid { grid-template-columns: 1fr; gap: .65rem; }
    .up-job-grid .up-kv { padding: .85rem .9rem; }
    .up-activity { padding: .25rem 1rem 1rem; }
    .up-activity::before { inset-inline-start: calc(1rem + 1.2rem - 1px); bottom: 1.5rem; }
    .up-quick__grid { padding: 1rem; gap: .65rem; }
    .up-profile .app-empty { margin: 1rem; }
    .up-security-banner { flex-direction: column; gap: .7rem; }
    .up-security-meta { flex-direction: column; align-items: flex-start; gap: .35rem; }
    .up-security-action { gap: .7rem; }
    .up-profile .app-eyebrow,
    .up-profile .app-chip,
    .up-profile .app-count,
    .up-profile .app-stat span,
    .up-profile .app-empty p,
    .up-profile .up-kv__label,
    .up-profile .up-muted,
    .up-profile .up-readonly,
    .up-profile .up-note,
    .up-profile .up-activity__time,
    .up-profile .up-security-banner__text,
    .up-profile .up-security-meta__label,
    .up-profile .up-quick__text small { font-size: 12px; }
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
                    <span class="app-chip app-chip--blue"><i class="fas fa-clock"></i> آخر دخول: <span class="up-date"><?= $e($lastLoginAt) ?></span></span>
                <?php endif; ?>
                <span class="app-chip app-chip--gold"><i class="fas fa-user-tag"></i> <?= count($roles) === 0 ? 'لا أدوار' : (count($roles) === 1 ? 'دور واحد' : $e((string)count($roles)) . ' أدوار') ?></span>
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
        <section class="app-card up-card up-card--account" aria-labelledby="upAccountTitle">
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
                                <span class="app-chip app-chip--mint"><i class="fas fa-user-tag"></i> <?= $e($roleLabel((string)$role)) ?></span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="up-muted">لم يُحدد دور لهذا الحساب</span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="up-kv"><span class="up-kv__label">حالة الحساب</span><span class="up-kv__value"><span class="app-chip app-chip--mint"><?= $e($statusLabel) ?></span></span></div>
                <div class="up-kv"><span class="up-kv__label">تاريخ الإنشاء</span><span class="up-kv__value"><?= $createdAt !== null ? '<span class="up-date">' . $e($createdAt) . '</span>' : '—' ?></span></div>
                <div class="up-kv"><span class="up-kv__label">آخر دخول</span><span class="up-kv__value"><?= $lastLoginAt !== null ? '<span class="up-date">' . $e($lastLoginAt) . '</span>' : 'لا يوجد تسجيل دخول مسجّل' ?></span></div>
                <div class="up-readonly"><i class="fas fa-info-circle" aria-hidden="true"></i> بيانات هذه الصفحة للعرض فقط. تحديث البريد الإلكتروني أو اسم المستخدم أو ربط الموظف يتم عبر مسؤول النظام.</div>
            </div>
        </section>

        <!-- الارتباط الوظيفي -->
        <section class="app-card up-card up-card--job" aria-labelledby="upJobTitle">
            <div class="app-card__header">
                <h2 class="app-card__title" id="upJobTitle"><i class="fas fa-briefcase"></i> الارتباط الوظيفي</h2>
                <span class="app-count"><?= $hasEmployee ? 'موظف مرتبط' : 'غير مرتبط' ?></span>
            </div>
            <?php if ($hasEmployee): ?>
                <div class="up-card__body">
                    <div class="up-job-grid">
                        <div class="up-kv up-kv--person"><span class="up-kv__label"><i class="fas fa-user" aria-hidden="true"></i> اسم الموظف</span><span class="up-kv__value"><?= $valueOrDash($employee->full_name ?? null) ?></span></div>
                        <div class="up-kv up-kv--person"><span class="up-kv__label"><i class="fas fa-id-badge" aria-hidden="true"></i> الرقم الوظيفي</span><span class="up-kv__value"><span class="up-ltr" dir="ltr"><?= $valueOrDash($employee->emp_code ?? null) ?></span></span></div>
                        <div class="up-kv up-kv--wide"><span class="up-kv__label"><i class="fas fa-briefcase" aria-hidden="true"></i> المسمى الوظيفي</span><span class="up-kv__value"><?= $valueOrDash($employee->position_title ?? null) ?></span></div>
                        <div class="up-kv up-kv--org"><span class="up-kv__label"><i class="fas fa-code-branch" aria-hidden="true"></i> الفرع</span><span class="up-kv__value"><?= $valueOrDash($employee->branch_name ?? null) ?></span></div>
                        <div class="up-kv up-kv--org"><span class="up-kv__label"><i class="fas fa-sitemap" aria-hidden="true"></i> القسم</span><span class="up-kv__value"><?= $valueOrDash($employee->department_name ?? null) ?></span></div>
                        <?php if (isset($employee->is_active) && (int)$employee->is_active === 0): ?>
                            <div class="up-kv up-kv--wide"><span class="up-kv__label"><i class="fas fa-circle-info" aria-hidden="true"></i> حالة السجل</span><span class="up-kv__value"><span class="app-chip app-chip--gold">سجل موظف غير نشط</span></span></div>
                        <?php endif; ?>
                    </div>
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
        <section class="app-card up-card up-card--security" aria-labelledby="upSecurityTitle">
            <div class="app-card__header">
                <h2 class="app-card__title" id="upSecurityTitle"><i class="fas fa-shield-alt"></i> أمان الحساب</h2>
                <span class="app-count"><i class="fas fa-key"></i> مسار منفصل</span>
            </div>
            <div class="up-card__body">
                <div class="up-security-banner">
                    <div class="up-security-banner__icon" aria-hidden="true"><i class="fas fa-shield-alt"></i></div>
                    <div class="up-security-banner__content">
                        <strong class="up-security-banner__title">حماية حسابك</strong>
                        <p class="up-security-banner__text">كلمة المرور محفوظة ولا تُعرض في هذه الصفحة. يمكنك تغييرها من صفحة «تغيير كلمة المرور» دون تعديل أي بيانات أخرى في حسابك.</p>
                    </div>
                </div>
                <?php if ($passwordChangedAt !== null): ?>
                    <div class="up-security-meta">
                        <span class="up-security-meta__label"><i class="fas fa-clock" aria-hidden="true"></i> آخر تغيير لكلمة المرور</span>
                        <span class="up-security-meta__value up-date"><?= $e($passwordChangedAt) ?></span>
                    </div>
                <?php endif; ?>
                <div class="up-security-action">
                    <a class="app-btn-gold up-btn-security" href="<?= $e(APP_URL) ?>/change-password"><i class="fas fa-key"></i> تغيير كلمة المرور</a>
                    <div class="up-readonly"><i class="fas fa-info-circle" aria-hidden="true"></i> تظهر قواعد كلمة المرور داخل صفحة تغيير كلمة المرور.</div>
                </div>
            </div>
        </section>

        <!-- النشاط الأخير -->
        <section class="app-card up-card up-card--activity" aria-labelledby="upActivityTitle">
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
                        $itemDate = $formatDate($item->created_at ?? null);
                    ?>
                        <li class="up-activity__item">
                            <span class="up-activity__icon up-activity__icon--<?= $e($meta['tone']) ?>" aria-hidden="true"><i class="fas <?= $e($meta['icon']) ?>"></i></span>
                            <span class="up-activity__body">
                                <span class="up-activity__label"><?= $e($meta['label']) ?></span>
                                <span class="up-activity__time"<?= $itemDate !== null ? ' title="' . $e($itemDate) . '"' : '' ?>><i class="fas fa-clock"></i> <?= $e($relTime($item->created_at ?? null)) ?></span>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="up-note" style="padding:0 1.15rem 1rem">أحداث مختصرة تخص حسابك فقط، دون تفاصيل فنية أو عناوين اتصال.</p>
            <?php endif; ?>
        </section>
    </div>

    <!-- روابط سريعة -->
    <section class="app-card up-card up-card--quick" aria-labelledby="upQuickTitle">
        <div class="app-card__header">
            <h2 class="app-card__title" id="upQuickTitle"><i class="fas fa-bolt"></i> روابط سريعة</h2>
            <span class="app-count">مسارات موجودة</span>
        </div>
        <div class="up-quick__grid">
            <a class="up-quick__link" href="<?= $e(APP_URL) ?>/dashboard">
                <span class="up-quick__icon" aria-hidden="true"><i class="fas fa-tachometer-alt"></i></span>
                <span class="up-quick__text"><strong>لوحة التحكم</strong><small>العودة إلى نظرة عامة على عملك</small></span>
                <i class="fas fa-chevron-left up-quick__arrow" aria-hidden="true"></i>
            </a>
            <a class="up-quick__link" href="<?= $e(APP_URL) ?>/notifications">
                <span class="up-quick__icon up-quick__icon--gold" aria-hidden="true"><i class="fas fa-bell"></i></span>
                <span class="up-quick__text"><strong>الإشعارات</strong><small>اطّلع على آخر التنبيهات والتحديثات</small></span>
                <i class="fas fa-chevron-left up-quick__arrow" aria-hidden="true"></i>
            </a>
            <a class="up-quick__link" href="<?= $e(APP_URL) ?>/change-password">
                <span class="up-quick__icon up-quick__icon--teal" aria-hidden="true"><i class="fas fa-key"></i></span>
                <span class="up-quick__text"><strong>تغيير كلمة المرور</strong><small>حدّث كلمة المرور عبر المسار الآمن</small></span>
                <i class="fas fa-chevron-left up-quick__arrow" aria-hidden="true"></i>
            </a>
        </div>
    </section>
</main>

<?php require_once APP_ROOT . '/app/Views/layouts/footer.php'; ?>
