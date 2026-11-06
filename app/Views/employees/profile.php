<?php
require_once APP_ROOT . '/app/Views/layouts/header.php';

$valueOrDash = static function ($value): string {
    return ($value === null || $value === '') ? '—' : htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
$typeLabels = [
    'overall' => 'المتوسط العام',
    'annual' => 'التقييم السنوي',
    'periodic' => 'التقييم الدوري',
    'course' => 'تقييمات الدورات',
    'workshop' => 'تقييمات الورش',
];

// ألوان التقدير حسب القيمة
$gradeColor = static function (?float $value, float $max = 100): string {
    if ($value === null) {
        return '#9aa7a1';
    }
    $ratio = $value / $max;
    if ($ratio >= 0.9) return '#1e8e5a';   // ممتاز - أخضر
    if ($ratio >= 0.8) return '#2ea043';   // جيد جداً
    if ($ratio >= 0.7) return '#3fb682';   // جيد
    if ($ratio >= 0.6) return '#c8943f';   // مقبول - ذهبي
    return '#c3534d';                      // ضعيف - أحمر
};
?>
<style>
    /* ============================================================
       صفحة الملف الشخصي للموظف — تصميم احترافي وهوية الموقع
       ============================================================ */
    :root {
        --profile-ink: #16302b;
        --profile-soft: #4e625d;
        --profile-brand: #0d5e52;
        --profile-brand-deep: #093f37;
        --profile-gold: #c8943f;
        --profile-gold-soft: #f7ecd9;
        --profile-surface: #ffffff;
        --profile-canvas: #f4f7f5;
        --profile-line: #dce7e2;
        --profile-radius: 18px;
        --profile-shadow: 0 12px 32px rgba(22, 48, 43, .07);
        --profile-shadow-hover: 0 18px 42px rgba(22, 48, 43, .12);
    }

    .profile-page {
        min-height: 88vh;
    }

    /* تدرج خلفية ناعم للصفحة */
    .profile-page::before {
        content: '';
        position: fixed;
        inset: 0;
        pointer-events: none;
        background:
            radial-gradient(circle at 10% 10%, rgba(13, 94, 82, .06), transparent 28rem),
            radial-gradient(circle at 95% 90%, rgba(200, 148, 63, .05), transparent 26rem);
        z-index: -1;
    }

    /* ===== رأس الصفحة البطل (Hero) ===== */
    .profile-hero {
        position: relative;
        isolation: isolate;
        border-radius: var(--profile-radius);
        padding: clamp(2rem, 5vw, 4rem);
        color: #fff;
        background: linear-gradient(135deg, #0a3d32 0%, #0d5e52 55%, #127063 100%);
        box-shadow: var(--profile-shadow);
        overflow: hidden;
        margin-bottom: 2rem;
        border: 1px solid rgba(255,255,255,.12);
        direction: rtl;
        text-align: right;
    }

    .profile-hero::after {
        content: '';
        position: absolute;
        inset: 0;
        z-index: 0;
        opacity: .55;
        background-image:
            linear-gradient(135deg, transparent 0 48%, rgba(255,255,255,.07) 48% 52%, transparent 52%),
            radial-gradient(circle at 88% 75%, rgba(217,164,65,.35) 0 2px, transparent 3px);
        background-size: auto, 20px 20px;
    }

    .profile-hero-badge {
        position: absolute;
        top: 1.2rem;
        right: 1.4rem;
        z-index: 2;
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        padding: .45rem .9rem;
        border-radius: 999px;
        background: rgba(255,255,255,.14);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255,255,255,.25);
        color: #ffe8a8;
        font-size: .78rem;
        font-weight: 800;
        letter-spacing: .03em;
        box-shadow: 0 4px 12px rgba(0,0,0,.15);
    }

    .profile-hero-badge i { color: #f5cb7a; font-size: .85rem; }

    .profile-hero__meta {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        gap: 1.6rem;
        margin-bottom: 1.1rem;
        flex-wrap: wrap;
    }

    .profile-avatar-wrap {
        position: relative;
        flex: 0 0 auto;
    }

    .profile-avatar {
        width: 7.5rem;
        height: 7.5rem;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid rgba(255,255,255,.35);
        box-shadow: 0 8px 24px rgba(0,0,0,.25);
        background: #fff;
    }

    .profile-status-dot {
        position: absolute;
        bottom: .15rem;
        left: .15rem;
        width: 1.35rem;
        height: 1.35rem;
        border-radius: 50%;
        border: 3px solid #fff;
        box-shadow: 0 2px 6px rgba(0,0,0,.2);
    }
    .profile-status-dot--active { background: #22c55e; box-shadow: 0 0 0 0 rgba(34,197,94,.6), 0 2px 6px rgba(0,0,0,.2); }
    .profile-status-dot--inactive { background: #94a3b8; }

    .profile-hero__info h1 {
        font-size: clamp(1.7rem, 3vw, 2.5rem);
        font-weight: 800;
        letter-spacing: -.02em;
        margin: 0 0 .25rem;
        color: #fff;
    }

    .profile-hero__info .emp-code {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        padding: .28rem .75rem;
        border-radius: 999px;
        background: rgba(255,255,255,.16);
        border: 1px solid rgba(255,255,255,.3);
        color: #d8f3ea;
        font-size: .82rem;
        font-weight: 800;
        margin-bottom: .5rem;
    }
    .profile-hero__info .emp-code i { color: #f5cb7a; }

    .profile-hero__info .job-line {
        color: rgba(255,255,255,.82);
        font-size: 1.05rem;
        font-weight: 600;
        margin: 0 0 .18rem;
    }
    .profile-hero__info .org-line {
        color: rgba(255,255,255,.68);
        font-size: .9rem;
        margin: 0;
        display: flex;
        gap: .5rem;
        flex-wrap: wrap;
    }
    .profile-hero__info .org-line span {
        padding: .1rem .5rem;
        border-radius: 6px;
        background: rgba(255,255,255,.1);
        font-size: .82rem;
    }

    .profile-hero__actions {
        position: relative;
        z-index: 2;
        display: flex;
        flex-wrap: wrap;
        gap: .65rem;
        margin-top: 1.2rem;
    }

    /* ===== بطاقات المؤشرات (Metrics) ===== */
    .profile-metrics {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .metric-card {
        position: relative;
        isolation: isolate;
        border: 1px solid var(--profile-line);
        border-radius: var(--profile-radius);
        background: var(--profile-surface);
        box-shadow: var(--profile-shadow);
        padding: 1.25rem 1rem;
        overflow: hidden;
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        direction: rtl;
        text-align: right;
    }
    .metric-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--profile-shadow-hover);
        border-color: #bcd6cd;
    }
    .metric-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 4px;
        border-radius: var(--profile-radius) var(--profile-radius) 0 0;
        background: linear-gradient(90deg, var(--profile-brand), var(--profile-gold));
        opacity: .9;
    }
    .metric-card__icon {
        width: 3rem; height: 3rem;
        display: grid; place-items: center;
        border-radius: 11px;
        background: var(--profile-brand-soft);
        color: var(--profile-brand);
        font-size: 1.25rem;
        margin-bottom: .75rem;
        flex: 0 0 auto;
        box-shadow: 0 4px 10px rgba(13,94,82,.15);
    }
    .metric-card__icon--gold { background: var(--profile-gold-soft); color: #926619; box-shadow: 0 4px 10px rgba(200,148,63,.18); }
    .metric-card__icon--blue { background: #e4edf8; color: #2d639a; box-shadow: 0 4px 10px rgba(45,99,154,.18); }
    .metric-card__icon--violet { background: #eee8fa; color: #765ba0; box-shadow: 0 4px 10px rgba(118,91,160,.18); }

    .metric-card__value {
        font-size: 1.75rem;
        font-weight: 800;
        color: var(--profile-ink);
        line-height: 1.2;
        margin: 0 0 .2rem;
    }
    .metric-card__value small {
        font-size: .72rem;
        color: #84958f;
        font-weight: 700;
    }
    .metric-card__label {
        color: var(--profile-soft);
        font-size: .78rem;
        font-weight: 800;
        letter-spacing: .02em;
        text-transform: uppercase;
        margin: 0;
    }
    .metric-card__footer {
        margin-top: .75rem;
        font-size: .76rem;
        color: #71817c;
        display: flex;
        align-items: center;
        gap: .35rem;
    }

    /* ===== علامات التبويب ===== */
    .profile-tabs {
        border-bottom: 2px solid var(--profile-line);
        margin-bottom: 1.5rem;
    }
    .profile-tabs .nav-link {
        border: 0;
        color: #698079;
        font-weight: 800;
        font-size: .9rem;
        border-radius: 0;
        padding: .85rem 1.25rem;
        margin-right: .3rem;
        position: relative;
        transition: all .25s ease;
    }
    .profile-tabs .nav-link i { margin-left: .5rem; font-size: .9rem; opacity: .85; }
    .profile-tabs .nav-link:hover { color: var(--profile-brand); background: rgba(13,94,82,.04); }
    .profile-tabs .nav-link.active {
        color: var(--profile-brand);
        background: #eef7f3;
        border-bottom: 3px solid var(--profile-brand);
        margin-bottom: -2px;
    }
    .profile-tabs .nav-link.active i { opacity: 1; }

    /* ===== توجيه RTL صريح لجميع عناصر الصفحة ===== */
    .profile-page,
    .profile-page * {
        direction: rtl;
        text-align: right;
        unicode-bidi: embed;
    }
    .profile-page .text-center {
        text-align: center !important;
    }

    /* ===== البطاقات والمحتوى ===== */
    .profile-card {
        border: 1px solid var(--profile-line);
        border-radius: var(--profile-radius);
        background: var(--profile-surface);
        box-shadow: var(--profile-shadow);
        overflow: hidden;
        margin-bottom: 1.75rem;
        transition: box-shadow .2s ease;
        direction: rtl;
        text-align: right;
    }
    .profile-card:hover { box-shadow: var(--profile-shadow-hover); }

    .profile-card-header {
        background: linear-gradient(180deg, #fff, #fbfdfc);
        border-bottom: 1px solid var(--profile-line);
        padding: .95rem 1.25rem;
        display: flex;
        align-items: center;
        gap: .7rem;
    }
    .profile-card-header h3 {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--profile-ink);
        letter-spacing: -.01em;
    }
    .profile-card-header h3 i { color: var(--profile-brand); }

    .profile-card-body { padding: 1.25rem 1.25rem 1.1rem; }

    /* قائمة البيانات التعريفية */
    .profile-meta-list { display: grid; gap: .62rem; }
    .profile-meta-item {
        display: grid;
        grid-template-columns: 9rem 1fr;
        gap: .75rem 1rem;
        align-items: center;
        padding: .62rem .9rem;
        border: 1px solid #f0f5f2;
        border-radius: 11px;
        background: #fcfdfc;
        transition: background .15s ease, border-color .15s ease;
        direction: rtl;
        text-align: right;
    }
    .profile-meta-item:hover { background: #f3f9f6; border-color: #dde7e2; }
    .profile-meta-label {
        color: #6f817b;
        font-size: .82rem;
        font-weight: 800;
        letter-spacing: .01em;
        text-transform: uppercase;
        display: flex;
        align-items: center;
        gap: .45rem;
    }
    .profile-meta-label i { color: #a8cdbf; font-size: .82rem; width: 1.2rem; text-align: center; }
    .profile-meta-value {
        color: var(--profile-ink);
        font-size: .92rem;
        font-weight: 700;
        word-break: break-word;
    }
    .profile-meta-value--muted { color: #74847f; font-weight: 600; }
    .profile-meta-value .badge {
        font-size: .78rem;
        padding: .28rem .6rem;
        font-weight: 800;
    }

    .profile-section-title {
        display: flex;
        align-items: center;
        gap: .55rem;
        margin: 1.5rem 0 1rem;
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--profile-ink);
    }
    .profile-section-title::before {
        content: '';
        width: .32rem;
        height: 1.45rem;
        border-radius: 99px;
        background: var(--profile-brand);
    }

    /* ===== جدول التقييمات ===== */
    .evaluations-table {
        border: 1px solid var(--profile-line);
        border-radius: 14px;
        background: #fff;
        overflow: hidden;
        box-shadow: var(--profile-shadow);
        direction: rtl;
        text-align: right;
    }
    .evaluations-table thead {
        background: #f0f6f3;
    }
    .evaluations-table th {
        color: #36514a;
        font-size: .78rem;
        font-weight: 800;
        letter-spacing: .015em;
        border-bottom: 1px solid var(--profile-line);
        padding: .85rem 1rem;
        white-space: nowrap;
    }
    .evaluations-table td {
        color: #41534e;
        font-size: .87rem;
        border-color: #edf2ef;
        vertical-align: middle;
        padding: .85rem 1rem;
    }
    .evaluations-table tbody tr {
        transition: background .15s ease, transform .15s ease;
    }
    .evaluations-table tbody tr:hover { background: #f5faf7; }
    .evaluations-table .grade-badge {
        font-weight: 800;
        padding: .35rem .75rem;
        border-radius: 999px;
        font-size: .82rem;
        display: inline-flex;
        align-items: center;
        gap: .4rem;
    }
    .evaluations-table .grade-badge i { font-size: .75rem; }

    .empty-state {
        text-align: center;
        padding: 4rem 1rem;
        border: 2px dashed #b7d6ca;
        border-radius: var(--profile-radius);
        background: rgba(255,255,255,.5);
        margin-bottom: 1rem;
    }
    .empty-state i {
        color: #8dbfac;
        font-size: 3rem;
        margin-bottom: .9rem;
        display: block;
    }
    .empty-state h3 {
        margin: 0 0 .5rem;
        color: var(--profile-ink);
        font-weight: 800;
        font-size: 1.25rem;
    }
    .empty-state p { color: #71817c; margin: 0; font-size: .92rem; }

    /* ===== بطاقات المتوسطات ===== */
    .averages-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 1rem;
        margin-bottom: 1.75rem;
    }
    .average-card {
        border: 1px solid var(--profile-line);
        border-radius: 15px;
        background: var(--profile-surface);
        box-shadow: var(--profile-shadow);
        padding: 1.15rem 1rem;
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        direction: rtl;
        text-align: right;
    }
    .average-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--profile-shadow-hover);
        border-color: #bcd6cd;
    }
    .average-card__label {
        color: var(--profile-soft);
        font-size: .78rem;
        font-weight: 800;
        letter-spacing: .02em;
        text-transform: uppercase;
        margin: 0 0 .4rem;
    }
    .average-card__value {
        font-size: 1.8rem;
        font-weight: 900;
        color: var(--profile-ink);
        line-height: 1.15;
        margin: 0 0 .2rem;
    }
    .average-card__value .max { font-size: .85rem; font-weight: 700; color: #84958f; }
    .average-card__label-badge {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        padding: .25rem .6rem;
        border-radius: 999px;
        background: var(--profile-brand-soft);
        color: var(--profile-brand-deep);
        font-size: .76rem;
        font-weight: 800;
        margin-bottom: .6rem;
    }
    .average-card__meta {
        margin-top: auto;
        font-size: .76rem;
        color: #71817c;
        display: flex;
        align-items: center;
        gap: .35rem;
    }

    /* ===== التقارير المحفوظة ===== */
    .saved-reports-table td .action-group {
        display: flex;
        gap: .45rem;
        flex-wrap: wrap;
        justify-content: center;
    }
    .saved-reports-table td .btn-sm { padding: .35rem .7rem; font-size: .78rem; font-weight: 800; }

    /* ===== الإجراءات ===== */
    .actions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr));
        gap: 1rem;
    }
    .action-card {
        border: 1px solid var(--profile-line);
        border-radius: 15px;
        background: var(--profile-surface);
        box-shadow: var(--profile-shadow);
        padding: 1.6rem 1.25rem;
        text-align: center;
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: .85rem;
        direction: rtl;
    }
    .action-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--profile-shadow-hover);
        border-color: #bcd6cd;
    }
    .action-card__icon {
        width: 3.6rem; height: 3.6rem;
        display: grid; place-items: center;
        border-radius: 12px;
        background: var(--profile-brand-soft);
        color: var(--profile-brand);
        font-size: 1.4rem;
        box-shadow: 0 6px 14px rgba(13,94,82,.16);
    }
    .action-card__icon--gold { background: var(--profile-gold-soft); color: #926619; box-shadow: 0 6px 14px rgba(200,148,63,.18); }
    .action-card__icon--blue { background: #e4edf8; color: #2d639a; box-shadow: 0 6px 14px rgba(45,99,154,.18); }
    .action-card__title {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--profile-ink);
    }
    .action-card__desc {
        margin: 0;
        font-size: .82rem;
        color: #71817c;
        line-height: 1.6;
    }

    .btn-profile-primary {
        background: var(--profile-brand);
        border-color: var(--profile-brand);
        color: #fff;
        border-radius: 10px;
        font-weight: 800;
        padding: .75rem 1.5rem;
        transition: all .2s ease;
        display: inline-flex;
        align-items: center;
        gap: .5rem;
    }
    .btn-profile-primary:hover {
        background: var(--profile-brand-deep);
        border-color: var(--profile-brand-deep);
        color: #fff;
        transform: translateY(-1px);
        box-shadow: 0 8px 18px rgba(13,94,82,.2);
    }

    /* رسم بياني */
    .chart-wrap {
        border: 1px solid var(--profile-line);
        border-radius: 15px;
        background: #fff;
        box-shadow: var(--profile-shadow);
        padding: 1.1rem;
        margin-bottom: 1.75rem;
        position: relative;
        height: 260px;
    }

    /* تنبيهات */
    .profile-alert {
        border: 0;
        border-radius: 12px;
        box-shadow: var(--profile-shadow);
        padding: 1rem 1.25rem;
        margin-bottom: 1.5rem;
    }
    .profile-alert-info { background: #eaf3f8; border-right: 4px solid #4286b0; color: #286187; }
    .profile-alert-warning { background: #fff7e6; border-right: 4px solid #c8943f; color: #8a621e; }

    @media (max-width: 1199.98px) {
        .averages-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    @media (max-width: 767.98px) {
        .profile-hero__meta { flex-direction: column; align-items: flex-start; gap: 1rem; }
        .profile-avatar-wrap { align-self: center; }
        .profile-hero-badge { position: static; margin-bottom: .8rem; align-self: flex-start; }
        .profile-meta-list { grid-template-columns: 1fr; }
        .chart-wrap { height: 220px; }
        .averages-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 575.98px) {
        .container { padding-inline: 1rem; }
        .profile-hero { padding: clamp(1.4rem, 4vw, 2.5rem); }
        .profile-hero__info h1 { font-size: 1.6rem; }
        .metric-card { padding: 1rem .9rem; }
        .metric-card__value { font-size: 1.45rem; }
        .averages-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="profile-page dir-rtl" dir="rtl">
    <!-- ===== رأس الصفحة البطل ===== -->
    <section class="profile-hero">
        <span class="profile-hero-badge">
            <i class="fas fa-user-tag"></i>
            <?= $employee->is_active ? 'نشط حالياً' : 'غير نشط' ?>
        </span>

        <div class="profile-hero__meta">
            <div class="profile-avatar-wrap">
                <img src="<?= APP_URL ?>/public/images/avatar-default.svg" alt="صورة الموظف" class="profile-avatar">
                <span class="profile-status-dot profile-status-dot--<?= $employee->is_active ? 'active' : 'inactive' ?>" title="<?= $employee->is_active ? 'نشط' : 'غير نشط' ?>"></span>
            </div>

            <div class="profile-hero__info">
                <div class="emp-code"><i class="fas fa-id-card"></i> الرقم الوظيفي: <?= $valueOrDash($employee->emp_code) ?></div>
                <h1><?= $valueOrDash($employee->full_name) ?></h1>
                <p class="job-line"><?= $valueOrDash($employee->position_title) ?></p>
                <p class="org-line">
                    <span><?= $valueOrDash($employee->department_name) ?></span>
                    <span><?= $valueOrDash($employee->branch_name) ?></span>
                </p>
            </div>
        </div>

        <div class="profile-hero__actions">
            <a href="<?= APP_URL ?>/employees" class="btn btn-outline-light btn-sm">
                <i class="fas fa-arrow-left me-1"></i> العودة إلى الموظفين
            </a>
            <?php if (App\Core\Auth::userHasPermission('employees.edit')): ?>
                <a href="<?= APP_URL ?>/employees/<?= (int)$employee->id ?>/edit" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-user-edit me-1"></i> تعديل البيانات
                </a>
            <?php endif; ?>
            <?php if (App\Core\Auth::userHasPermission('evaluations.create')): ?>
                <a href="<?= APP_URL ?>/evaluations/create?employee_id=<?= (int)$employee->id ?>" class="btn btn-profile-primary">
                    <i class="fas fa-plus me-1"></i> بدء تقييم جديد
                </a>
            <?php endif; ?>
        </div>
    </section>

    <!-- ===== بطاقات المؤشرات ===== -->
    <div class="profile-metrics">
        <?php $averages = $report['averages']['overall'] ?? []; $overallAvg = $averages['average'] ?? null; ?>
        <div class="metric-card">
            <div class="metric-card__icon"><i class="fas fa-chart-line"></i></div>
            <div class="metric-card__value"><?= $overallAvg === null ? '—' : number_format((float)$overallAvg, 2) ?><small> / 100</small></div>
            <p class="metric-card__label">المتوسط العام</p>
            <div class="metric-card__footer">
                <i class="fas fa-star"></i>
                <span><?= $valueOrDash($averages['grade_label'] ?? null) ?></span>
            </div>
        </div>

        <?php $records = $report['records'] ?? []; ?>
        <div class="metric-card">
            <div class="metric-card__icon metric-card__icon--gold"><i class="fas fa-clipboard-list"></i></div>
            <div class="metric-card__value"><?= count($records) ?></div>
            <p class="metric-card__label">عدد التقييمات</p>
            <div class="metric-card__footer">
                <i class="fas fa-users"></i>
                <span><?= (int)($report['grading_scale_available'] ? 1 : 0) ?> قالب معتمد</span>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-card__icon metric-card__icon--blue"><i class="fas fa-clock"></i></div>
            <div class="metric-card__value">
                <?php if (!empty($records)): ?>
                    <?= $valueOrDash($records[0]->evaluation_date ?? null) ?>
                <?php else: ?>—<?php endif; ?>
            </div>
            <p class="metric-card__label">آخر تقييم</p>
            <div class="metric-card__footer">
                <i class="fas fa-calendar-alt"></i>
                <span><?= $valueOrDash($employee->join_date) ?></span>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-card__icon metric-card__icon--violet"><i class="fas fa-building"></i></div>
            <div class="metric-card__value">
                <span class="badge" style="background:<?= $employee->is_active ? '#22c55e' : '#94a3b8' ?>; color:#fff;">
                    <?= $employee->is_active ? 'نشط' : 'غير نشط' ?>
                </span>
            </div>
            <p class="metric-card__label">الحالة الوظيفية</p>
            <div class="metric-card__footer">
                <i class="fas fa-sitemap"></i>
                <span><?= $valueOrDash($employee->branch_name) ?></span>
            </div>
        </div>
    </div>

    <!-- == علامات التبويب == -->
    <ul class="nav profile-tabs mb-4" id="employee-profile-tabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="profile-data-tab" data-bs-toggle="tab" data-bs-target="#profile-data" type="button" role="tab" aria-controls="profile-data" aria-selected="true">
                <i class="fas fa-id-card"></i> البيانات الوظيفية
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="profile-evaluations-tab" data-bs-toggle="tab" data-bs-target="#profile-evaluations" type="button" role="tab" aria-controls="profile-evaluations" aria-selected="false">
                <i class="fas fa-chart-line"></i> التقييمات
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="profile-reports-tab" data-bs-toggle="tab" data-bs-target="#profile-reports" type="button" role="tab" aria-controls="profile-reports" aria-selected="false">
                <i class="fas fa-file-alt"></i> التقارير
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="profile-actions-tab" data-bs-toggle="tab" data-bs-target="#profile-actions" type="button" role="tab" aria-controls="profile-actions" aria-selected="false">
                <i class="fas fa-cogs"></i> الإجراءات
            </button>
        </li>
    </ul>

    <div class="tab-content" id="employee-profile-content">

        <!-- ===== التبويب 1: البيانات الوظيفية ===== -->
        <section class="tab-pane fade show active" id="profile-data" role="tabpanel" aria-labelledby="profile-data-tab" tabindex="0">
            <div class="profile-card">
                <div class="profile-card-header">
                    <i class="fas fa-user"></i>
                    <h3>المعلومات الشخصية</h3>
                </div>
                <div class="profile-card-body">
                    <div class="profile-meta-list">
                        <div class="profile-meta-item">
                            <span class="profile-meta-label"><i class="fas fa-user"></i> الاسم الكامل</span>
                            <span class="profile-meta-value"><?= $valueOrDash($employee->full_name) ?></span>
                        </div>
                        <div class="profile-meta-item">
                            <span class="profile-meta-label"><i class="fas fa-signature"></i> اللقب</span>
                            <span class="profile-meta-value"><?= $valueOrDash($employee->nickname) ?></span>
                        </div>
                        <div class="profile-meta-item">
                            <span class="profile-meta-label"><i class="fas fa-envelope"></i> البريد الإلكتروني</span>
                            <span class="profile-meta-value"><?= $valueOrDash($employee->personal_email) ?></span>
                        </div>
                        <div class="profile-meta-item">
                            <span class="profile-meta-label"><i class="fas fa-phone"></i> الهاتف</span>
                            <span class="profile-meta-value"><?= $valueOrDash($employee->phone) ?></span>
                        </div>
                        <div class="profile-meta-item">
                            <span class="profile-meta-label"><i class="fas fa-calendar"></i> تاريخ الالتحاق</span>
                            <span class="profile-meta-value"><?= $valueOrDash($employee->join_date) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="profile-card">
                <div class="profile-card-header">
                    <i class="fas fa-briefcase"></i>
                    <h3>المعلومات الوظيفية</h3>
                </div>
                <div class="profile-card-body">
                    <div class="profile-meta-list">
                        <div class="profile-meta-item">
                            <span class="profile-meta-label"><i class="fas fa-id-card"></i> الرقم الوظيفي</span>
                            <span class="profile-meta-value"><?= $valueOrDash($employee->emp_code) ?></span>
                        </div>
                        <div class="profile-meta-item">
                            <span class="profile-meta-label"><i class="fas fa-building"></i> الفرع</span>
                            <span class="profile-meta-value"><?= $valueOrDash($employee->branch_name) ?></span>
                        </div>
                        <div class="profile-meta-item">
                            <span class="profile-meta-label"><i class="fas fa-layer-group"></i> القسم</span>
                            <span class="profile-meta-value"><?= $valueOrDash($employee->department_name) ?></span>
                        </div>
                        <div class="profile-meta-item">
                            <span class="profile-meta-label"><i class="fas fa-user-tie"></i> المنصب</span>
                            <span class="profile-meta-value"><?= $valueOrDash($employee->position_title) ?></span>
                        </div>
                        <div class="profile-meta-item">
                            <span class="profile-meta-label"><i class="fas fa-user-check"></i> المدير المباشر</span>
                            <span class="profile-meta-value"><?= $valueOrDash($employee->manager_name) ?></span>
                        </div>
                        <div class="profile-meta-item">
                            <span class="profile-meta-label"><i class="fas fa-circle" style="color:<?= $employee->is_active ? '#22c55e' : '#94a3b8' ?>;"></i> الحالة</span>
                            <span class="profile-meta-value">
                                <span class="badge" style="background:<?= $employee->is_active ? '#22c55e' : '#94a3b8' ?>; color:#fff;">
                                    <?= $employee->is_active ? 'نشط' : 'غير نشط' ?>
                                </span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== التبويب 2: التقييمات ===== -->
        <section class="tab-pane fade" id="profile-evaluations" role="tabpanel" aria-labelledby="profile-evaluations-tab" tabindex="0">
            <div class="profile-card">
                <div class="profile-card-header">
                    <i class="fas fa-clipboard-check"></i>
                    <h3>سجل التقييمات المعتمدة والمكتملة</h3>
                </div>
                <div class="profile-card-body">
                    <?php if ($report['records'] === []): ?>
                        <div class="empty-state">
                            <i class="fas fa-clipboard"></i>
                            <h3>لا توجد تقييمات بعد</h3>
                            <p>لا يوجد أي سجل تقييمات معتمدة أو مكتملة لهذا الموظف حتى الآن.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive evaluations-table">
                            <table class="table table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>التاريخ</th>
                                        <th>النوع</th>
                                        <th>القالب</th>
                                        <th>الدرجة</th>
                                        <th>التقدير</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($report['records'] as $record): ?>
                                    <?php
                                        $gv = $record->grade_value ?? null;
                                        $max = $report['grading_scale_max_value'] ?? 100;
                                        $color = $gradeColor($gv, (float)$max);
                                        $label = $valueOrDash($record->grade_label);
                                    ?>
                                    <tr>
                                        <td><?= $valueOrDash($record->evaluation_date) ?></td>
                                        <td><?= $valueOrDash($record->evaluation_type_label) ?></td>
                                        <td><?= $valueOrDash($record->template_name) ?></td>
                                        <td>
                                            <span class="grade-badge" style="color:<?= $color ?>; border:1px solid <?= $color ?>;">
                                                <i class="fas fa-percentage"></i>
                                                <?= $gv === null ? '—' : number_format((float)$gv, 2) ?>
                                                <span style="font-size:.7rem; opacity:.8;">/ <?= number_format((float)$max, 2) ?></span>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge" style="background:<?= $color ?>20; color:<?= $color ?>; border:1px solid <?= $color ?>40;">
                                                <?= $label === '—' ? 'لا يوجد' : $label ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- ===== التبويب 3: التقارير ===== -->
        <section class="tab-pane fade" id="profile-reports" role="tabpanel" aria-labelledby="profile-reports-tab" tabindex="0">
            <p class="text-muted" style="font-size:.85rem;">
                المتوسطات تُحسب من الدرجات الرقمية للتقييمات المعتمدة أو المكتملة المرتبطة مباشرة بالموظف (من 100).
            </p>

            <form method="post" action="<?= APP_URL ?>/employees/profile/<?= (int)$employee->id ?>/reports" class="mb-4">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn btn-profile-primary">
                    <i class="fas fa-save me-1"></i> إنشاء التقرير وحفظ نسخة ثابتة
                </button>
            </form>

            <div class="averages-grid">
                <?php foreach ($typeLabels as $type => $label): ?>
                    <?php $summary = $report['averages'][$type] ?? []; ?>
                    <div class="average-card">
                        <span class="average-card__label-badge">
                            <i class="fas fa-chart-pie"></i>
                            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <div class="average-card__value">
                            <?= $summary['average'] === null ? '—' : number_format((float)$summary['average'], 2) ?>
                            <span class="max"> / 100</span>
                        </div>
                        <div class="average-card__meta">
                            <i class="fas fa-clipboard"></i>
                            <span><?= (int)$summary['scored_count'] ?> من <?= (int)$summary['evaluation_count'] ?> تقييم</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (!$report['grading_scale_available']): ?>
                <div class="profile-alert profile-alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    سلم التقدير الخماسي غير متاح؛ لا يمكن تحويل الدرجات العددية إلى تقديرات معيارية.
                </div>
            <?php endif; ?>

            <!-- رسم بياني للمتوسط حسب السنة -->
            <?php $yearly = $report['yearly'] ?? []; ?>
            <?php if ($yearly !== []): ?>
                <div class="profile-section-title">
                    <i class="fas fa-chart-area"></i> تطور التقييم السنوي
                </div>
                <div class="chart-wrap">
                    <canvas id="profileYearlyChart"></canvas>
                </div>
            <?php endif; ?>

            <div class="profile-card">
                <div class="profile-card-header">
                    <i class="fas fa-folder-open"></i>
                    <h3>سجل التقارير المحفوظة</h3>
                </div>
                <div class="profile-card-body">
                    <?php if ($reportSnapshots === []): ?>
                        <div class="empty-state">
                            <i class="fas fa-folder"></i>
                            <h3>لا توجد تقارير محفوظة</h3>
                            <p>لم تُحفظ أي تقارير لهذا الموظف بعد.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive saved-reports-table">
                            <table class="table table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>رقم التقرير</th>
                                        <th>تاريخ الإنشاء</th>
                                        <th>أنشأه</th>
                                        <th>التصدير</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($reportSnapshots as $savedReport): ?>
                                    <?php $reportUrl = APP_URL . '/employees/profile/' . (int)$employee->id . '/reports/' . (int)$savedReport->id; ?>
                                    <tr>
                                        <td><?= htmlspecialchars($savedReport->report_number, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($savedReport->created_at, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($savedReport->created_by_username, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <div class="action-group">
                                                <a class="btn btn-sm btn-outline-primary" href="<?= $reportUrl ?>">
                                                    <i class="fas fa-eye me-1"></i> عرض
                                                </a>
                                                <a class="btn btn-sm btn-outline-secondary" href="<?= $reportUrl ?>/export/pdf">
                                                    <i class="fas fa-file-pdf me-1"></i> PDF
                                                </a>
                                                <a class="btn btn-sm btn-outline-secondary" href="<?= $reportUrl ?>/export/xlsx">
                                                    <i class="fas fa-file-excel me-1"></i> Excel
                                                </a>
                                                <a class="btn btn-sm btn-outline-secondary" href="<?= $reportUrl ?>/export/docx">
                                                    <i class="fas fa-file-word me-1"></i> Word
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- ===== التبويب 4: الإجراءات ===== -->
        <section class="tab-pane fade" id="profile-actions" role="tabpanel" aria-labelledby="profile-actions-tab" tabindex="0">
            <div class="profile-card">
                <div class="profile-card-header">
                    <i class="fas fa-cogs"></i>
                    <h3>الإجراءات المتاحة</h3>
                </div>
                <div class="profile-card-body">
                    <div class="actions-grid">
                        <?php if (App\Core\Auth::userHasPermission('evaluations.create')): ?>
                            <div class="action-card">
                                <div class="action-card__icon"><i class="fas fa-plus-circle"></i></div>
                                <h4 class="action-card__title">بدء تقييم جديد</h4>
                                <p class="action-card__desc">إنشاء تقييم أداء جديد للموظف باستخدام أحد القوالب المعتمدة.</p>
                                <a href="<?= APP_URL ?>/evaluations/create?employee_id=<?= (int)$employee->id ?>" class="btn btn-profile-primary mt-auto">
                                    ابدأ الآن <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if (App\Core\Auth::userHasPermission('employees.edit')): ?>
                            <div class="action-card">
                                <div class="action-card__icon action-card__icon--gold"><i class="fas fa-user-edit"></i></div>
                                <h4 class="action-card__title">تعديل بيانات الموظف</h4>
                                <p class="action-card__desc">تعديل المعلومات الشخصية والوظيفية للموظف مثل المنصب والقسم والفرع.</p>
                                <a href="<?= APP_URL ?>/employees/<?= (int)$employee->id ?>/edit" class="btn btn-profile-primary mt-auto">
                                    تعديل <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        <?php endif; ?>

                        <div class="action-card">
                            <div class="action-card__icon action-card__icon--blue"><i class="fas fa-arrow-left"></i></div>
                            <h4 class="action-card__title">العودة إلى قائمة الموظفين</h4>
                            <p class="action-card__desc">العودة إلى صفحة عرض جميع الموظفين في النظام.</p>
                            <a href="<?= APP_URL ?>/employees" class="btn btn-profile-primary mt-auto">
                                العودة <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>

                    <?php if (!App\Core\Auth::userHasPermission('evaluations.create') && !App\Core\Auth::userHasPermission('employees.edit')): ?>
                        <div class="alert alert-info text-center py-4">
                            <i class="fas fa-info-circle me-2"></i>
                            لا توجد إجراءات إضافية متاحة لحسابك حالياً.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

    </div>
</div>

<script>
    // رسم بياني لتطور التقييم السنوي
    document.addEventListener('DOMContentLoaded', function () {
        var ctx = document.getElementById('profileYearlyChart');
        if (!ctx) return;

        var yearly = <?= json_encode($report['yearly'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
        var labels = yearly.map(function (y) { return y.year; });
        var values = yearly.map(function (y) { return y.average === null ? 0 : parseFloat(y.average); });

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'المتوسط السنوي (من 100)',
                    data: values,
                    borderColor: '#0d5e52',
                    backgroundColor: 'rgba(13, 94, 82, 0.12)',
                    borderWidth: 3,
                    pointBackgroundColor: '#c8943f',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    fill: true,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(22, 48, 43, 0.9)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function (ctx) { return ctx.parsed.y.toFixed(2) + ' / 100'; }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: { stepSize: 20, color: '#6f817b', font: { weight: '700' } },
                        grid: { color: '#f0f6f3', borderDash: [4, 4] }
                    },
                    x: {
                        ticks: { color: '#6f817b', font: { weight: '700' } },
                        grid: { display: false }
                    }
                }
            }
        });
    });
</script>

<?php require_once APP_ROOT . '/app/Views/layouts/footer.php'; ?>