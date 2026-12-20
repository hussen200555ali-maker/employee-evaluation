<?php
use App\Core\Auth;

// DIR-UAT-FIXES-PHASE2/3.1: ضمان أن الاسم المعروض في الشريط الجانبي محدَّث من DB.
Auth::refreshUser();

// المسار الحالي (بدون استعلام) بعد إزالة بادئة APP_URL — لاستخدامه في تحديد الرابط النشط.
$__currentRaw = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$__basePath = parse_url(APP_URL, PHP_URL_PATH) ?: '';
if ($__basePath !== '' && strpos($__currentRaw, $__basePath) === 0) {
    $__currentRaw = substr($__currentRaw, strlen($__basePath));
}
$__current = '/' . trim($__currentRaw, '/');

$__isActive = static function (string $path) use ($__current): bool {
    $p = '/' . trim($path, '/');
    if ($p === $__current) {
        return true;
    }
    // عدّ الرابط نشطاً أيضاً داخل صفحاته الفرعية (مثال: /employees/create).
    return $p !== '/' && strpos($__current, $p . '/') === 0;
};

// شارة حقيقية: عدد التقييمات قيد المراجعة (تُعرض لمن يملك صلاحية إدارة التقييمات).
$__pendingEvals = null;
if (Auth::check() && Auth::userHasPermission('reports.view.all')) {
    try {
        $__db = \App\Core\Database::getInstance();
        $__db->query("SELECT COUNT(*) FROM evaluations WHERE status = :st");
        $__db->bind(':st', 'pending_review');
        $__pendingEvals = (int)$__db->fetchColumn();
    } catch (\Throwable $e) {
        $__pendingEvals = null;
    }
}

$__user = Auth::user();
$__displayName = $__user->full_name ?? ($__user->username ?? 'مستخدم');
$__roleLabel = $__user->role_name ?? '';
$__avatarLetter = mb_substr(trim((string)$__displayName) !== '' ? (string)$__displayName : 'م', 0, 1, 'UTF-8');
?>
<aside class="app-sidebar" id="appSidebar" aria-label="القائمة الرئيسية">

    <!-- بطاقة المستخدم -->
    <?php if (Auth::check()): ?>
    <a class="sidebar-profile sidebar-profile--link<?php echo $__isActive('/profile') ? ' sidebar-profile--active' : ''; ?>" href="<?php echo APP_URL; ?>/profile" aria-label="فتح صفحة حسابي" title="حسابي">
        <div class="sidebar-avatar" aria-hidden="true"><?php echo htmlspecialchars($__avatarLetter, ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="sidebar-profile-info">
            <span class="sidebar-profile-name"><?php echo htmlspecialchars($__displayName, ENT_QUOTES, 'UTF-8'); ?></span>
            <?php if ($__roleLabel !== ''): ?>
            <span class="sidebar-profile-role"><?php echo htmlspecialchars($__roleLabel, ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
        </div>
    </a>

    <!-- البحث السريع -->
    <div class="sidebar-search">
        <i class="fas fa-search"></i>
        <input type="text" id="sidebarSearch" placeholder="بحث سريع..." aria-label="بحث سريع" autocomplete="off">
    </div>
    <?php endif; ?>

    <nav class="sidebar-nav-wrap">
        <ul class="sidebar-nav">

            <?php if (Auth::check()): ?>

            <!-- ================= الرئيسية ================= -->
            <li>
                <a class="sidebar-link <?php echo $__isActive('/dashboard') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/dashboard">
                    <i class="fas fa-tachometer-alt"></i> لوحة التحكم
                </a>
            </li>

            <!-- ================= الموارد البشرية (L1) ================= -->
            <?php if (Auth::userHasPermission('employees.view') || Auth::userHasPermission('positions.manage') || Auth::userHasPermission('branches.view') || Auth::userHasPermission('departments.view')): ?>
            <li class="sidebar-category <?php echo ($__isActive('/employees') || $__isActive('/branches') || $__isActive('/departments')) ? 'open' : ''; ?>">
                <button type="button" class="sidebar-category-toggle" aria-expanded="false">
                    <span class="sidebar-category-label"><i class="fas fa-layer-group sidebar-cat-ico"></i> الموارد البشرية</span>
                    <i class="fas fa-chevron-down sidebar-caret"></i>
                </button>
                <ul class="sidebar-category-body">

                    <!-- L2: الموظفون -->
                    <?php if (Auth::userHasPermission('employees.view') || Auth::userHasPermission('positions.manage') || Auth::userHasPermission('employees.create')): ?>
                    <li class="sidebar-group <?php echo ($__isActive('/employees')) ? 'open' : ''; ?>">
                        <button type="button" class="sidebar-group-toggle" aria-expanded="false">
                            <span class="sidebar-group-label"><i class="fas fa-users sidebar-ico"></i> الموظفون</span>
                            <i class="fas fa-chevron-down sidebar-caret"></i>
                        </button>
                        <ul class="sidebar-subnav">
                            <?php if (Auth::userHasPermission('employees.view')): ?>
                            <li><a class="sidebar-sublink <?php echo $__isActive('/employees') && !$__isActive('/employees/positions') && !$__isActive('/employees/create') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/employees"><i class="fas fa-list-ul fa-fw me-2"></i> عرض قائمة الموظفين</a></li>
                            <?php endif; ?>
                            <?php if (Auth::userHasPermission('positions.manage')): ?>
                            <li><a class="sidebar-sublink <?php echo $__isActive('/employees/positions') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/employees/positions"><i class="fas fa-user-tie fa-fw me-2"></i> إدارة المناصب الوظيفية</a></li>
                            <?php endif; ?>
                            <?php if (Auth::userHasPermission('employees.create')): ?>
                            <li><a class="sidebar-sublink <?php echo $__isActive('/employees/create') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/employees/create"><i class="fas fa-user-plus fa-fw me-2"></i> إضافة موظف جديد</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <?php endif; ?>

                    <!-- L2: الهيكل التنظيمي -->
                    <?php if (Auth::userHasPermission('branches.view') || Auth::userHasPermission('departments.view')): ?>
                    <li class="sidebar-group <?php echo ($__isActive('/branches') || $__isActive('/departments')) ? 'open' : ''; ?>">
                        <button type="button" class="sidebar-group-toggle" aria-expanded="false">
                            <span class="sidebar-group-label"><i class="fas fa-network-wired sidebar-ico"></i> الهيكل التنظيمي</span>
                            <i class="fas fa-chevron-down sidebar-caret"></i>
                        </button>
                        <ul class="sidebar-subnav">
                            <?php if (Auth::userHasPermission('branches.view')): ?>
                            <li><a class="sidebar-sublink <?php echo $__isActive('/branches') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/branches"><i class="fas fa-building fa-fw me-2"></i> إدارة الفروع</a></li>
                            <?php endif; ?>
                            <?php if (Auth::userHasPermission('departments.view')): ?>
                            <li><a class="sidebar-sublink <?php echo $__isActive('/departments') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/departments"><i class="fas fa-sitemap fa-fw me-2"></i> إدارة الأقسام</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <?php endif; ?>

                </ul>
            </li>
            <?php endif; ?>

            <!-- ================= التقييمات (CD-040.4) ================= -->
            <?php if (Auth::userHasPermission('evaluations.create') || Auth::userHasPermission('evaluations.fill') || Auth::userHasPermission('evaluations.export') || Auth::userHasPermission('reports.view.all')): ?>
            <li class="sidebar-category <?php echo ($__isActive('/evaluations') || $__isActive('/evaluations/create')) ? 'open' : ''; ?>">
                <button type="button" class="sidebar-category-toggle" aria-expanded="false">
                    <span class="sidebar-category-label"><i class="fas fa-clipboard-check sidebar-cat-ico"></i> التقييمات</span>
                    <i class="fas fa-chevron-down sidebar-caret"></i>
                </button>
                <ul class="sidebar-category-body">
                    <?php if (Auth::userHasPermission('evaluations.create')): ?>
                    <li><a class="sidebar-sublink <?php echo $__isActive('/evaluations/create') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/evaluations/create"><i class="fas fa-pen-square fa-fw me-2"></i> التقييم الفردي</a></li>
                    <li><a class="sidebar-sublink <?php echo $__isActive('/evaluations/bulk-create') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/evaluations/bulk-create"><i class="fas fa-table fa-fw me-2"></i> التقييم الجماعي</a></li>
                    <?php endif; ?>
                    <?php if (Auth::userHasPermission('evaluations.fill') || Auth::userHasPermission('evaluations.export')): ?>
                    <li><a class="sidebar-sublink <?php echo $__isActive('/evaluations/excel') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/evaluations/excel/import"><i class="fas fa-file-excel fa-fw me-2"></i> استيراد وتصدير Excel</a></li>
                    <?php endif; ?>
                    <?php if (Auth::userHasPermission('reports.view.all')): ?>
                    <li><a class="sidebar-sublink <?php echo $__isActive('/evaluations') && !$__isActive('/evaluations/create') && !$__isActive('/evaluations/bulk-create') && !$__isActive('/evaluations/excel') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/evaluations"><i class="fas fa-folder-open fa-fw me-2"></i> ملفات أداء الموظفين<?php if ($__pendingEvals !== null && $__pendingEvals > 0): ?> <span class="badge bg-warning text-dark ms-1"><?php echo $__pendingEvals; ?></span><?php endif; ?></a></li>
                    <?php endif; ?>
                </ul>
            </li>
            <?php endif; ?>

            <!-- CD-034: ARCHIVED — التقييم والتدريب معلّقان، سيعاد بناؤهما في CD-035+
            <?php if (Auth::userHasPermission('evaluations.create') || Auth::userHasPermission('evaluations.fill') || Auth::userHasPermission('reports.view.all') || Auth::userHasPermission('training.view') || Auth::userHasPermission('units.create') || Auth::userHasPermission('units.manage')): ?>
            <li class="sidebar-category <?php echo ($__isActive('/evaluations') || $__isActive('/units') || $__isActive('/schedules') || $__isActive('/flexible') || $__isActive('/training') || $__isActive('/courses') || $__isActive('/workshops')) ? 'open' : ''; ?>">
                <button type="button" class="sidebar-category-toggle" aria-expanded="false">
                    <span class="sidebar-category-label"><i class="fas fa-layer-group sidebar-cat-ico"></i> التقييم والتدريب</span>
                    <i class="fas fa-chevron-down sidebar-caret"></i>
                </button>
                <ul class="sidebar-category-body">

                    <li class="sidebar-group">
                        <button type="button" class="sidebar-group-toggle" aria-expanded="false">
                            <span class="sidebar-group-label"><i class="fas fa-clipboard-check sidebar-ico"></i> التقييمات</span>
                            <i class="fas fa-chevron-down sidebar-caret"></i>
                        </button>
                        <ul class="sidebar-subnav">
                            <li class="sidebar-subheader">التقييم الفردي</li>
                            <li><a class="sidebar-sublink" href="#"><i class="fas fa-play-circle fa-fw me-2"></i> إنشاء تقييم فردي</a></li>
                            <li><a class="sidebar-sublink" href="#"><i class="fas fa-file-excel fa-fw me-2"></i> استيراد تقييم من Excel</a></li>
                            <li><a class="sidebar-sublink" href="#"><i class="fas fa-folder-open fa-fw me-2"></i> إدارة التقييمات</a></li>

                            <li class="sidebar-subheader">التقييم المؤسسي</li>
                            <li><a class="sidebar-sublink" href="#"><i class="fas fa-building fa-fw me-2"></i> تقييم وحدة تنظيمية</a></li>
                            <li><a class="sidebar-sublink" href="#"><i class="fas fa-calendar-alt fa-fw me-2"></i> الجداول الزمنية للوحدات</a></li>

                            <li class="sidebar-subheader">تقييمات مرنة</li>
                            <li><a class="sidebar-sublink" href="#"><i class="fas fa-chalkboard-teacher fa-fw me-2"></i> تقييم دورة تدريبية</a></li>
                            <li><a class="sidebar-sublink" href="#"><i class="fas fa-tools fa-fw me-2"></i> تقييم ورشة عمل</a></li>
                            <li><a class="sidebar-sublink" href="#"><i class="fas fa-user-graduate fa-fw me-2"></i> تقييم موظف في دورة</a></li>
                            <li><a class="sidebar-sublink" href="#"><i class="fas fa-user-cog fa-fw me-2"></i> تقييم موظف في ورشة</a></li>
                        </ul>
                    </li>

                    <li>
                        <a class="sidebar-link" href="#"><i class="fas fa-chalkboard-teacher fa-fw"></i> 📚 إدارة الدورات</a>
                    </li>
                    <li>
                        <a class="sidebar-link" href="#"><i class="fas fa-tools fa-fw"></i> 🏆 إدارة الورش</a>
                    </li>

                    <li>
                        <a class="sidebar-link" href="#"><i class="fas fa-layer-group fa-fw"></i> التقييم الجماعي</a>
                    </li>

                </ul>
            </li>
            <?php endif; ?> -->
            <!-- CD-034: END ARCHIVED -->

            <?php if (Auth::userHasPermission('training.view') || Auth::userHasPermission('training.manage')): ?>
            <li class="sidebar-category">
                <span class="sidebar-category-title">التدريب (CD-036)</span>
                <a class="sidebar-link <?php echo $__isActive('/training/programs') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/training/programs"><i class="fas fa-list fa-fw"></i> 📋 سجل البرامج</a>
                <a class="sidebar-link <?php echo $__isActive('/training/catalogs') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/training/catalogs"><i class="fas fa-folder-open fa-fw"></i> 📚 كتالوج التصنيفات</a>
            </li>
            <?php endif; ?>

            <?php if (Auth::userHasPermission('employees.profile')): ?>
            <li class="sidebar-category <?php echo ($__isActive('/reports/create') || $__isActive('/reports/archive')) ? 'open' : ''; ?>">
                <button type="button" class="sidebar-category-toggle" aria-expanded="false">
                    <span class="sidebar-category-label"><i class="fas fa-file-alt sidebar-cat-ico"></i> التقارير</span>
                    <i class="fas fa-chevron-down sidebar-caret"></i>
                </button>
                <ul class="sidebar-category-body">
                    <li><a class="sidebar-sublink <?php echo $__isActive('/reports/create') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/reports/create"><i class="fas fa-file-signature fa-fw me-2"></i> إنشاء تقرير موظف</a></li>
                    <li><a class="sidebar-sublink <?php echo $__isActive('/reports/archive') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/reports/archive"><i class="fas fa-archive fa-fw me-2"></i> سجل التقارير</a></li>
                </ul>
            </li>
            <?php endif; ?>

            <!-- ================= الإدارة والنظام (L1) ================= -->
            <?php if (Auth::isAdmin() || Auth::userHasPermission('templates.manage') || Auth::userHasPermission('settings.manage') || Auth::userHasPermission('backup.manage') || Auth::userHasPermission('grading_scales.manage') || Auth::userHasPermission('users.view') || Auth::userHasPermission('roles.manage')): ?>
            <li class="sidebar-category <?php echo ($__isActive('/templates') || $__isActive('/builder') || $__isActive('/settings') || $__isActive('/grading-scales') || $__isActive('/backup') || $__isActive('/admin/users') || $__isActive('/admin/roles') || $__isActive('/profile')) ? 'open' : ''; ?>">
                <button type="button" class="sidebar-category-toggle" aria-expanded="false">
                    <span class="sidebar-category-label"><i class="fas fa-layer-group sidebar-cat-ico"></i> الإدارة والنظام</span>
                    <i class="fas fa-chevron-down sidebar-caret"></i>
                </button>
                <ul class="sidebar-category-body">

                    <!-- L2: الإعدادات -->
                    <?php if (Auth::isAdmin() || Auth::userHasPermission('templates.manage') || Auth::userHasPermission('settings.manage') || Auth::userHasPermission('grading_scales.manage') || Auth::userHasPermission('backup.manage')): ?>
                    <li class="sidebar-group <?php echo ($__isActive('/templates') || $__isActive('/builder') || $__isActive('/settings/rating') || $__isActive('/backup')) ? 'open' : ''; ?>">
                        <button type="button" class="sidebar-group-toggle" aria-expanded="false">
                            <span class="sidebar-group-label"><i class="fas fa-cogs sidebar-ico"></i> الإعدادات</span>
                            <i class="fas fa-chevron-down sidebar-caret"></i>
                        </button>
                        <ul class="sidebar-subnav">
                            <?php if (Auth::userHasPermission('templates.manage')): ?>
                            <li><a class="sidebar-sublink <?php echo $__isActive('/templates') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/templates"><i class="fas fa-drafting-compass fa-fw me-2"></i> القوالب</a></li>
                            <li><a class="sidebar-sublink <?php echo $__isActive('/builder/create') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/builder/create"><i class="fas fa-plus-circle fa-fw me-2"></i> إنشاء قالب جديد</a></li>
                            <?php endif; ?>
                            <!-- DIR-RATING-SETTINGS-AUDIT-V1.0: تم أرشفة "إعدادات التصنيف"؛ المصدر الفعلي هو /grading-scales. -->

                            <?php if (Auth::userHasPermission('grading_scales.manage')): ?>
                            <li><a class="sidebar-sublink <?php echo $__isActive('/grading-scales') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/grading-scales"><i class="fas fa-star fa-fw me-2"></i> سلم التقديرات</a></li>
                            <?php endif; ?>
                            <?php if (Auth::userHasPermission('backup.manage')): ?>
                            <li><a class="sidebar-sublink <?php echo $__isActive('/backup') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/backup/dashboard"><i class="fas fa-database fa-fw me-2"></i> النسخ الاحتياطي</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <?php endif; ?>

                    <!-- L2 مباشر: المستخدمون -->
                    <?php if (Auth::isAdmin() || Auth::userHasPermission('users.view')): ?>
                    <li>
                        <a class="sidebar-link <?php echo $__isActive('/admin/users') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/admin/users">
                            <i class="fas fa-user-shield"></i> المستخدمون
                        </a>
                    </li>
                    <?php endif; ?>

                    <!-- L2 مباشر: الأدوار -->
                    <?php if (Auth::isAdmin() || Auth::userHasPermission('roles.manage')): ?>
                    <li>
                        <a class="sidebar-link <?php echo $__isActive('/admin/roles') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/admin/roles">
                            <i class="fas fa-user-tag"></i> الأدوار
                        </a>
                    </li>
                    <?php endif; ?>

                    <!-- PROFILE-V1.0 — حسابي (تحت الأدوار وبنفس مستواه) -->
                    <li>
                        <a class="sidebar-link <?php echo $__isActive('/profile') ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/profile">
                            <i class="fas fa-user-circle"></i> حسابي
                        </a>
                    </li>

                </ul>
            </li>
            <?php endif; ?>

            <?php endif; // Auth::check ?>

        </ul>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-status">
            <span class="sidebar-status-dot" aria-hidden="true"></span>
            <span>متصل</span>
            <span class="sidebar-status-time"><?php echo date('H:i'); ?></span>
        </div>
        <?php if (Auth::check()): ?>
        <form method="POST" action="<?php echo APP_URL; ?>/logout" class="m-0">
            <?php echo csrf_field(); ?>
            <button type="submit" class="sidebar-logout">
                <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
            </button>
        </form>
        <?php endif; ?>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
