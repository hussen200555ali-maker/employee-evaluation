<?php
/* CD-036.3 : training_programs/index.php — Programs Registry (CRUD + filters)
 * 2026-12-15: unified registry with type facets + professional polish.
 * Layout order: header → filters → facets → results toolbar → table → pagination.
 */
require_once APP_ROOT . '/app/Views/layouts/header.php';
require_once APP_ROOT . '/app/Views/layouts/_flash_messages.php';

$programs    = $programs ?? [];
$filters     = $filters ?? [];
$branches    = $branches ?? [];
$departments = $departments ?? [];
$typeCounts  = $typeCounts ?? ['all' => count($programs), 'course' => 0, 'workshop' => 0];
$pagination  = $pagination ?? [];
$sort        = $sort ?? ['column' => 'start_date', 'dir' => 'desc'];

$activeType = in_array(($filters['type'] ?? ''), ['course', 'workshop'], true) ? $filters['type'] : 'all';
$hasFilters = trim((string)($filters['search'] ?? '')) !== ''
    || !empty($filters['branch_id'])
    || !empty($filters['department_id'])
    || trim((string)($filters['from_date'] ?? '')) !== ''
    || trim((string)($filters['to_date'] ?? '')) !== '';

$basePath  = isset($_SERVER['REQUEST_URI']) ? strtok($_SERVER['REQUEST_URI'], '?') : '';
$canManage = App\Core\Auth::userHasPermission('training.manage');

$courseCount   = (int)($typeCounts['course'] ?? 0);
$workshopCount = (int)($typeCounts['workshop'] ?? 0);
$allCount      = (int)($typeCounts['all'] ?? ($courseCount + $workshopCount));

$typeTabs  = [
    'all'      => ['الكل',    'fas fa-layer-group'],
    'course'   => ['الدورات', 'fas fa-book-open'],
    'workshop' => ['الورش',   'fas fa-trophy'],
];
$tabCounts = ['all' => $allCount, 'course' => $courseCount, 'workshop' => $workshopCount];
$typeNames = ['all' => 'برامج', 'course' => 'دورات', 'workshop' => 'ورش'];

$pgPage = max(1, (int)($pagination['page'] ?? 1));
$pgPer  = (int)($pagination['per_page'] ?? 20);
$pgPer  = in_array($pgPer, [10, 20, 50], true) ? $pgPer : 20;
$pgTotal = (int)($pagination['total'] ?? count($programs));
$pgPages = max(1, (int)($pagination['total_pages'] ?? max(1, (int)ceil($pgTotal / $pgPer))));

$sortColumn = (string)($sort['column'] ?? 'start_date');
$sortDir    = (($sort['dir'] ?? '') === 'asc') ? 'asc' : 'desc';

/** Single URL builder: every link keeps filters, facet, sort and page size. */
$tpUrl = function (array $overrides = [], array $drop = []) use ($basePath, $filters, $pgPage, $pgPer, $sortColumn, $sortDir): string {
    $params = [
        'sort'     => $sortColumn,
        'dir'      => $sortDir,
        'per_page' => $pgPer,
        'page'     => $pgPage,
    ];
    foreach (['search', 'branch_id', 'department_id', 'from_date', 'to_date', 'type'] as $key) {
        $value = $filters[$key] ?? '';
        if ($value !== '' && $value !== null) { $params[$key] = $value; }
    }
    foreach ($drop as $key) { unset($params[$key]); }
    foreach ($overrides as $key => $value) {
        if ($value === null || $value === '') { unset($params[$key]); }
        else { $params[$key] = $value; }
    }
    return $basePath . ($params ? '?' . http_build_query($params) : '');
};

$branchNames = [];
foreach ($branches as $b) { $branchNames[(int)$b->id] = (string)$b->name; }
$departmentNames = [];
foreach ($departments as $d) { $departmentNames[(int)$d->id] = (string)$d->name; }

$activeChips = [];
if (trim((string)($filters['search'] ?? '')) !== '') {
    $activeChips[] = ['key' => 'search', 'label' => 'بحث: ' . trim((string)$filters['search'])];
}
if (!empty($filters['branch_id'])) {
    $bid = (int)$filters['branch_id'];
    $activeChips[] = ['key' => 'branch_id', 'label' => 'الفرع: ' . ($branchNames[$bid] ?? '#' . $bid)];
}
if (!empty($filters['department_id'])) {
    $did = (int)$filters['department_id'];
    $activeChips[] = ['key' => 'department_id', 'label' => 'القسم: ' . ($departmentNames[$did] ?? '#' . $did)];
}
if (trim((string)($filters['from_date'] ?? '')) !== '') {
    $activeChips[] = ['key' => 'from_date', 'label' => 'من: ' . trim((string)$filters['from_date'])];
}
if (trim((string)($filters['to_date'] ?? '')) !== '') {
    $activeChips[] = ['key' => 'to_date', 'label' => 'إلى: ' . trim((string)$filters['to_date'])];
}

/* Arabic dates without IntlDateFormatter, so the page also works where intl is absent. */
$arMonths = [1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 5 => 'مايو', 6 => 'يونيو',
             7 => 'يوليو', 8 => 'أغسطس', 9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'];
$today = date('Y-m-d');

$formatArabicDate = function ($value) use ($arMonths): string {
    $value = trim((string)($value ?? ''));
    if ($value === '' || $value === '0000-00-00') { return '—'; }
    $ts = strtotime($value);
    if ($ts === false) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
    return (int)date('j', $ts) . ' ' . $arMonths[(int)date('n', $ts)] . ' ' . date('Y', $ts);
};

$programStatus = function ($p) use ($today): array {
    $start = trim((string)($p->start_date ?? ''));
    $end   = trim((string)($p->end_date ?? ''));
    if ($start === '' || $end === '' || $start === '0000-00-00' || $end === '0000-00-00') {
        return ['غير محددة', 'tp-status-unknown', 'fas fa-question-circle'];
    }
    if ($end < $today)  { return ['منتهية', 'tp-status-done', 'fas fa-check-circle']; }
    if ($start > $today) { return ['قادمة', 'tp-status-upcoming', 'fas fa-clock']; }
    return ['جارية', 'tp-status-active', 'fas fa-play-circle'];
};

$columns = [
    '#'            => null,
    'النوع'        => 'type',
    'الحالة'       => null,
    'اسم البرنامج' => 'title',
    'الجهة المنفّذة' => 'branch',
    'البدء'        => 'start_date',
    'الانتهاء'     => 'end_date',
    'المقيّمون'    => null,
    'إجراءات'      => null,
];

$shownFrom = $pgTotal ? (($pgPage - 1) * $pgPer + 1) : 0;
$shownTo   = min($pgPage * $pgPer, $pgTotal);
$rowStart  = $shownFrom;

$emptyTitle = $hasFilters
    ? 'لا توجد ' . $typeNames[$activeType] . ' مطابقة للفلاتر الحالية'
    : ($activeType === 'all' ? 'لا توجد برامج بعد' : 'لا توجد ' . $typeNames[$activeType] . ' بعد');
$emptyHint = $hasFilters
    ? 'جرّب توسيع نطاق البحث أو إزالة بعض الفلاتر.'
    : 'ابدأ بإنشاء أول برنامج في هذه الوجهة.';
?>
<style>
.tp-page-header{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;}
.tp-page-header h2{margin:0;color:#0c2823;font-weight:800;font-size:20px;display:inline-flex;align-items:center;gap:9px;}
.tp-card{background:#fff;border:1px solid #e6dfcf;border-radius:14px;padding:20px 22px;margin-bottom:18px;box-shadow:0 1px 3px rgba(12,40,35,.07);}
.tp-card-head{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:14px;}
.tp-card-title{color:#0c2823;font-size:15px;font-weight:800;display:inline-flex;align-items:center;gap:8px;}
.tp-card-title small{font-weight:600;color:#8a8a8a;font-size:12px;}
.tp-label{font-weight:700;color:#0c2823;font-size:12px;margin-bottom:4px;display:block;}
.tp-input{width:100%;padding:10px 12px;border:1px solid #d4d0c8;border-radius:8px;font-family:'Cairo',sans-serif;font-size:14px;box-sizing:border-box;min-height:42px;background:#fff;color:#1a1a1a;transition:border-color .15s,box-shadow .15s;}
.tp-input:focus{border-color:#0d5e52;box-shadow:0 0 0 3px rgba(13,94,82,.12);outline:none;}
.tp-filters{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;}
.tp-ff{display:flex;flex-direction:column;}
.tp-btn{padding:9px 16px;border-radius:8px;font-weight:800;cursor:pointer;border:1.5px solid transparent;font-family:'Cairo',sans-serif;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:7px;font-size:13px;line-height:1.4;transition:all .15s ease;}
.tp-btn-gold{background:#c8943f;color:#0c2823;border-color:#c8943f;}
.tp-btn-gold:hover{background:#b9842f;color:#0c2823;}
.tp-btn-outline{background:#fff;color:#0c2823;border-color:#0c2823;}
.tp-btn-outline:hover{background:#f2f6f4;}
.tp-btn-quiet{background:#faf8f3;color:#0c2823;border-color:#e6dfcf;}
.tp-btn-quiet:hover{background:#f0ede4;}
.tp-btn-danger{background:#fff;color:#a14b3b;border-color:#e4bdb5;}
.tp-btn-danger:hover{background:#fbefec;}
.tp-chips{display:flex;gap:7px;flex-wrap:wrap;margin-top:14px;padding-top:12px;border-top:1px dashed #e6dfcf;}
.tp-chip{display:inline-flex;align-items:center;gap:7px;padding:5px 10px;border-radius:999px;background:#f2f6f4;border:1px solid #d8e5e0;color:#0c2823;font-size:12px;font-weight:700;text-decoration:none;transition:all .15s;}
.tp-chip:hover{background:#e4efea;border-color:#0d5e52;}
.tp-chip i{font-size:10px;color:#0d5e52;}
.tp-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px;padding:6px;background:#f5f3ee;border:1px solid #e6dfcf;border-radius:12px;}
.tp-tab{display:inline-flex;align-items:center;gap:8px;padding:9px 15px;border-radius:9px;border:1.5px solid transparent;background:transparent;color:#35524c;text-decoration:none;font-weight:800;font-size:13px;line-height:1;transition:all .18s ease;white-space:nowrap;}
.tp-tab:hover{background:#fff;color:#0d5e52;}
.tp-tab.active{background:#fff;color:#0c2823;box-shadow:0 2px 8px rgba(12,40,35,.1);border-color:#e6dfcf;}
.tp-tab.active.tp-tab-course{border-color:#0d5e52;color:#065f46;}
.tp-tab.active.tp-tab-workshop{border-color:#c8943f;color:#8a5e13;}
.tp-count{display:inline-flex;align-items:center;justify-content:center;min-width:23px;height:21px;padding:0 6px;border-radius:999px;background:rgba(12,40,35,.08);font-size:11px;font-weight:800;}
.tp-tab.active.tp-tab-course .tp-count{background:#d8f3e6;color:#065f46;}
.tp-tab.active.tp-tab-workshop .tp-count{background:#fbe7c2;color:#8a5e13;}
.tp-context{margin:-4px 0 12px;font-size:12px;color:#6b6b6b;}
.tp-context strong{color:#0c2823;}
.tp-toolbar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin:0 0 4px;}
.tp-summary{font-size:13px;color:#35524c;}
.tp-summary strong{color:#0c2823;}
.tp-summary .tp-filtered{color:#8a5e13;font-weight:700;}
.tp-pagesize{display:inline-flex;align-items:center;gap:7px;font-size:12px;color:#6b6b6b;}
.tp-pagesize a{padding:4px 9px;border-radius:6px;border:1px solid #e6dfcf;color:#0c2823;text-decoration:none;font-weight:700;font-size:12px;}
.tp-pagesize a.active{background:#0c2823;border-color:#0c2823;color:#fff;}
.table-responsive{overflow-x:auto;}
.tp-table{width:100%;border-collapse:collapse;margin-top:12px;}
.tp-table th{background:#0c2823;color:#fff;padding:11px 12px;text-align:right;font-size:12px;white-space:nowrap;}
.tp-table th:first-child{border-radius:8px 0 0 8px;}
.tp-table th:last-child{border-radius:0 8px 8px 0;}
.tp-table td{padding:11px 12px;border-bottom:1px solid #e6dfcf;font-size:13px;vertical-align:middle;}
.tp-table tbody tr:nth-child(even) td{background:#faf8f3;}
.tp-table tbody tr:hover td{background:#f2f7f4;}
.tp-sort{color:inherit;text-decoration:none;display:inline-flex;align-items:center;gap:6px;}
.tp-sort:hover{color:#c8943f;}
.tp-sort i{font-size:11px;opacity:.85;}
.tp-sort.is-active{color:#c8943f;}
.tp-type-badge,.tp-status-badge{display:inline-flex;align-items:center;gap:5px;padding:4px 9px;border-radius:999px;font-size:11px;font-weight:800;border:1px solid;white-space:nowrap;}
.tp-type-course{background:#ecfdf5;color:#065f46;border-color:#a7f3d0;}
.tp-type-workshop{background:#fff7ed;color:#9a3412;border-color:#fed7aa;}
.tp-status-upcoming{background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe;}
.tp-status-active{background:#ecfdf5;color:#065f46;border-color:#a7f3d0;}
.tp-status-done{background:#f3f4f6;color:#4b5563;border-color:#d1d5db;}
.tp-status-unknown{background:#faf8f3;color:#8a8a8a;border-color:#e6dfcf;}
.tp-title-cell{font-weight:700;color:#0c2823;}
.tp-sub{display:block;font-size:11px;color:#8a8a8a;font-weight:600;margin-top:2px;}
.tp-act{display:flex;gap:6px;flex-wrap:wrap;align-items:center;}
.tp-action{padding:6px 9px;border-radius:7px;border:1px solid #e6dfcf;background:#fff;color:#0c2823;text-decoration:none;font-size:11px;font-weight:800;display:inline-flex;align-items:center;gap:5px;line-height:1.2;cursor:pointer;font-family:'Cairo',sans-serif;}
.tp-action:hover{background:#f2f6f4;border-color:#0d5e52;}
.tp-action-danger{color:#a14b3b;border-color:#e4bdb5;}
.tp-action-danger:hover{background:#fbefec;border-color:#a14b3b;}
.tp-action.is-disabled{opacity:.45;cursor:not-allowed;pointer-events:none;}
.tp-delete-form{display:inline-flex;margin:0;}
.tp-empty{text-align:center;padding:24px 16px;color:#6b6b6b;}
.tp-empty i{font-size:30px;color:#c8943f;display:block;margin-bottom:8px;}
.tp-empty h3{margin:0 0 4px;font-size:15px;color:#0c2823;font-weight:800;}
.tp-empty p{margin:0 0 12px;font-size:12px;}
.tp-empty-actions{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;}
.tp-pager{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-top:16px;padding-top:14px;border-top:1px solid #e6dfcf;}
.tp-pager-info{font-size:12px;color:#6b6b6b;}
.tp-pager-links{display:flex;gap:5px;flex-wrap:wrap;align-items:center;}
.tp-page-link{min-width:32px;height:32px;padding:0 8px;display:inline-flex;align-items:center;justify-content:center;border-radius:7px;border:1px solid #e6dfcf;background:#fff;color:#0c2823;text-decoration:none;font-size:12px;font-weight:800;}
.tp-page-link:hover{background:#f2f6f4;border-color:#0d5e52;}
.tp-page-link.active{background:#0c2823;border-color:#0c2823;color:#fff;}
.tp-page-link.disabled{opacity:.4;pointer-events:none;}
.tp-swal{font-family:'Cairo',sans-serif!important;}
:focus-visible{outline:3px solid rgba(200,148,63,.55);outline-offset:2px;}
@media(max-width:700px){
  .tp-page-header{align-items:flex-start;}
  .tp-filters{flex-direction:column;align-items:stretch;}
  .tp-ff{width:100%;}
  .tp-tabs{flex-wrap:nowrap;overflow-x:auto;}
  .tp-tab{flex:0 0 auto;}
  .tp-table{font-size:12px;}
  .tp-action span{display:none;}
  .tp-pager{justify-content:center;}
}
</style>

<div class="page-header tp-page-header">
    <h2><i class="fas fa-list"></i> سجل البرامج التدريبية</h2>
    <?php if ($canManage): ?>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <?php if ($activeType === 'course'): ?>
                <a class="tp-btn tp-btn-gold" href="<?php echo APP_URL; ?>/training/programs/create/course"><i class="fas fa-plus"></i> دورة جديدة</a>
            <?php elseif ($activeType === 'workshop'): ?>
                <a class="tp-btn tp-btn-gold" href="<?php echo APP_URL; ?>/training/programs/create/workshop"><i class="fas fa-plus"></i> ورشة جديدة</a>
            <?php else: ?>
                <a class="tp-btn tp-btn-gold" href="<?php echo APP_URL; ?>/training/programs/create/course"><i class="fas fa-plus"></i> دورة جديدة</a>
                <a class="tp-btn tp-btn-outline" href="<?php echo APP_URL; ?>/training/programs/create/workshop"><i class="fas fa-plus"></i> ورشة جديدة</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- 1) الفلاتر أولًا: العدّادات في التبويبات تُحسب بعد هذه الفلاتر -->
<section class="tp-card" aria-labelledby="tpFiltersTitle">
    <div class="tp-card-head">
        <span class="tp-card-title" id="tpFiltersTitle"><i class="fas fa-sliders-h"></i> الفلاتر <small>تُطبَّق على كل الوجهات</small></span>
        <?php if ($hasFilters): ?>
            <a class="tp-btn tp-btn-quiet" href="<?php echo htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-undo"></i> تفريغ الكل</a>
        <?php endif; ?>
    </div>

    <form method="GET" action="" class="tp-filters">
        <?php if ($activeType !== 'all'): ?>
            <input type="hidden" name="type" value="<?php echo htmlspecialchars($activeType, ENT_QUOTES, 'UTF-8'); ?>">
        <?php endif; ?>
        <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sortColumn, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="dir" value="<?php echo htmlspecialchars($sortDir, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="per_page" value="<?php echo $pgPer; ?>">

        <div class="tp-ff" style="flex:1 1 220px;min-width:170px">
            <label class="tp-label" for="tpSearch"><i class="fas fa-search"></i> بحث بالاسم</label>
            <input class="tp-input" id="tpSearch" type="text" name="search" value="<?php echo htmlspecialchars($filters['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="اسم البرنامج أو التصنيف...">
        </div>
        <div class="tp-ff" style="flex:1 1 160px;min-width:130px">
            <label class="tp-label" for="tpBranch"><i class="fas fa-building"></i> الفرع</label>
            <select class="tp-input" id="tpBranch" name="branch_id">
                <option value="">الكل</option>
                <?php foreach ($branches as $b): ?>
                    <option value="<?php echo (int)$b->id; ?>" <?php echo ((int)($filters['branch_id'] ?? 0) === (int)$b->id) ? 'selected' : ''; ?>><?php echo htmlspecialchars($b->name, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="tp-ff" style="flex:1 1 160px;min-width:130px">
            <label class="tp-label" for="tpDept"><i class="fas fa-sitemap"></i> القسم</label>
            <select class="tp-input" id="tpDept" name="department_id">
                <option value="">الكل</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?php echo (int)$d->id; ?>" <?php echo ((int)($filters['department_id'] ?? 0) === (int)$d->id) ? 'selected' : ''; ?>><?php echo htmlspecialchars($d->name, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="tp-ff" style="flex:1 1 145px;min-width:120px">
            <label class="tp-label" for="tpFrom"><i class="fas fa-calendar-day"></i> من</label>
            <input class="tp-input" id="tpFrom" type="date" name="from_date" value="<?php echo htmlspecialchars($filters['from_date'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="tp-ff" style="flex:1 1 145px;min-width:120px">
            <label class="tp-label" for="tpTo"><i class="fas fa-calendar-day"></i> إلى</label>
            <input class="tp-input" id="tpTo" type="date" name="to_date" value="<?php echo htmlspecialchars($filters['to_date'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="tp-ff" style="flex:0 0 auto">
            <button type="submit" class="tp-btn tp-btn-gold"><i class="fas fa-search"></i> بحث</button>
        </div>
    </form>

    <?php if ($activeChips): ?>
        <div class="tp-chips" aria-label="الفلاتر النشطة">
            <?php foreach ($activeChips as $chip): ?>
                <a class="tp-chip" href="<?php echo htmlspecialchars($tpUrl([], [$chip['key'], 'page']), ENT_QUOTES, 'UTF-8'); ?>" title="إزالة هذا الفلتر">
                    <?php echo htmlspecialchars($chip['label'], ENT_QUOTES, 'UTF-8'); ?> <i class="fas fa-times"></i>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- 2) وجهات النوع بعد الفلاتر: العدّاد يعكس النتيجة المفلترة -->
<nav class="tp-tabs" aria-label="وجهات نوع البرنامج">
    <?php foreach ($typeTabs as $key => $tab): ?>
        <a class="tp-tab <?php echo $key === 'all' ? 'tp-tab-all' : ($key === 'course' ? 'tp-tab-course' : 'tp-tab-workshop'); ?><?php echo $activeType === $key ? ' active' : ''; ?>"
           href="<?php echo htmlspecialchars($tpUrl(['type' => $key === 'all' ? null : $key], ['page']), ENT_QUOTES, 'UTF-8'); ?>"
           <?php echo $activeType === $key ? 'aria-current="page"' : ''; ?>>
            <i class="<?php echo $tab[1]; ?>"></i>
            <span><?php echo $tab[0]; ?></span>
            <span class="tp-count"><?php echo $tabCounts[$key]; ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($activeType !== 'all'): ?>
    <div class="tp-context"><i class="fas fa-info-circle"></i> النوع الحالي: <strong><?php echo $typeTabs[$activeType][0]; ?></strong> — لتغييره استخدم الوجهات أعلاه.</div>
<?php endif; ?>

<!-- 3) شريط النتائج -->
<div class="tp-toolbar">
    <div class="tp-summary">
        عرض <strong><?php echo $shownFrom; ?>–<?php echo $shownTo; ?></strong> من <strong><?php echo $pgTotal; ?></strong> <?php echo $typeNames[$activeType]; ?>
        <?php if ($activeType === 'all'): ?>
            &nbsp;·&nbsp; <strong><?php echo $courseCount; ?></strong> دورة · <strong><?php echo $workshopCount; ?></strong> ورشة
        <?php endif; ?>
        <?php if ($hasFilters): ?>&nbsp;·&nbsp; <span class="tp-filtered"><i class="fas fa-filter"></i> فلاتر مفعّلة</span><?php endif; ?>
    </div>
    <div class="tp-pagesize">
        <i class="fas fa-list-ol"></i> لكل صفحة:
        <?php foreach ([10, 20, 50] as $size): ?>
            <a class="<?php echo $pgPer === $size ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($tpUrl(['per_page' => $size], ['page']), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $size; ?></a>
        <?php endforeach; ?>
    </div>
</div>

<!-- 4) الجدول -->
<div class="tp-card" style="padding-top:10px">
    <div class="table-responsive">
        <table class="tp-table">
            <caption style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)">قائمة البرامج التدريبية مع إمكانية الفرز</caption>
            <thead>
                <tr>
                    <?php foreach ($columns as $label => $col): ?>
                        <?php
                            $ariaSort = 'none';
                            if ($col !== null && $sortColumn === $col) {
                                $ariaSort = $sortDir === 'asc' ? 'ascending' : 'descending';
                            }
                        ?>
                        <th scope="col" aria-sort="<?php echo $ariaSort; ?>">
                            <?php if ($col === null): ?>
                                <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                            <?php else: ?>
                                <?php
                                    $nextDir = ($sortColumn === $col && $sortDir === 'desc') ? 'asc' : 'desc';
                                    $icon = $sortColumn === $col
                                        ? ($sortDir === 'asc' ? 'fas fa-sort-up' : 'fas fa-sort-down')
                                        : 'fas fa-sort';
                                ?>
                                <a class="tp-sort <?php echo $sortColumn === $col ? 'is-active' : ''; ?>" href="<?php echo htmlspecialchars($tpUrl(['sort' => $col, 'dir' => $nextDir], ['page']), ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?> <i class="<?php echo $icon; ?>"></i>
                                </a>
                            <?php endif; ?>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($programs as $i => $p): ?>
                <?php
                    $isWorkshop = ($p->type === 'workshop');
                    $typeLabel  = $isWorkshop ? 'ورشة' : 'دورة';
                    $typeClass  = $isWorkshop ? 'tp-type-workshop' : 'tp-type-course';
                    $typeIcon   = $isWorkshop ? 'fas fa-trophy' : 'fas fa-book-open';
                    [$statusLabel, $statusClass, $statusIcon] = $programStatus($p);
                    $pc  = (int)($p->participant_count ?? 0);
                    $pid = (int)$p->id;
                    $title = htmlspecialchars($p->title, ENT_QUOTES, 'UTF-8');
                    $dept  = !empty($p->department_name) ? ' — ' . htmlspecialchars($p->department_name, ENT_QUOTES, 'UTF-8') : '';
                ?>
                <tr>
                    <td><?php echo $rowStart + $i; ?></td>
                    <td><span class="tp-type-badge <?php echo $typeClass; ?>"><i class="<?php echo $typeIcon; ?>"></i> <?php echo $typeLabel; ?></span></td>
                    <td><span class="tp-status-badge <?php echo $statusClass; ?>"><i class="<?php echo $statusIcon; ?>"></i> <?php echo $statusLabel; ?></span></td>
                    <td class="tp-title-cell"><?php echo $title; ?><span class="tp-sub"><?php echo htmlspecialchars($p->catalog_name ?? '—', ENT_QUOTES, 'UTF-8'); ?></span></td>
                    <td><?php echo htmlspecialchars($p->branch_name ?? '—', ENT_QUOTES, 'UTF-8') . $dept; ?></td>
                    <td><?php echo $formatArabicDate($p->start_date ?? ''); ?></td>
                    <td><?php echo $formatArabicDate($p->end_date ?? ''); ?></td>
                    <td><?php echo $pc; ?></td>
                    <td>
                        <div class="tp-act">
                            <a class="tp-action" href="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>" aria-label="عرض <?php echo $title; ?>"><i class="fas fa-eye"></i> <span>عرض</span></a>
                            <?php if ($canManage): ?>
                                <a class="tp-action" href="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>/edit" aria-label="تعديل <?php echo $title; ?>"><i class="fas fa-edit"></i> <span>تعديل</span></a>
                                <?php if ($pc > 0): ?>
                                    <button type="button" class="tp-action tp-action-danger is-disabled" disabled title="لا يمكن الحذف: البرنامج لديه مشاركون مقيّمون"><i class="fas fa-trash"></i> <span>حذف</span></button>
                                <?php else: ?>
                                    <form method="POST" class="tp-delete-form" action="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>/delete" data-confirm="حذف البرنامج «<?php echo $title; ?>»؟ لا يمكن التراجع.">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="tp-action tp-action-danger" aria-label="حذف <?php echo $title; ?>"><i class="fas fa-trash"></i> <span>حذف</span></button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$programs): ?>
                <tr>
                    <td colspan="9">
                        <div class="tp-empty">
                            <i class="fas fa-inbox"></i>
                            <h3><?php echo htmlspecialchars($emptyTitle, ENT_QUOTES, 'UTF-8'); ?></h3>
                            <p><?php echo htmlspecialchars($emptyHint, ENT_QUOTES, 'UTF-8'); ?></p>
                            <div class="tp-empty-actions">
                                <?php if ($hasFilters): ?>
                                    <a class="tp-btn tp-btn-outline" href="<?php echo htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-undo"></i> إزالة الفلاتر</a>
                                <?php endif; ?>
                                <?php if ($canManage): ?>
                                    <a class="tp-btn tp-btn-gold" href="<?php echo APP_URL; ?>/training/programs/create/<?php echo $activeType === 'workshop' ? 'workshop' : 'course'; ?>"><i class="fas fa-plus"></i> إنشاء <?php echo $activeType === 'workshop' ? 'ورشة' : 'دورة'; ?></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pgTotal > 0): ?>
        <div class="tp-pager">
            <div class="tp-pager-info">الصفحة <strong><?php echo $pgPage; ?></strong> من <strong><?php echo $pgPages; ?></strong></div>
            <div class="tp-pager-links">
                <a class="tp-page-link <?php echo $pgPage <= 1 ? 'disabled' : ''; ?>" href="<?php echo htmlspecialchars($tpUrl(['page' => max(1, $pgPage - 1)]), ENT_QUOTES, 'UTF-8'); ?>" aria-label="الصفحة السابقة"><i class="fas fa-chevron-right"></i></a>
                <?php
                    $winFrom = max(1, $pgPage - 2);
                    $winTo   = min($pgPages, $pgPage + 2);
                    for ($n = $winFrom; $n <= $winTo; $n++):
                ?>
                    <a class="tp-page-link <?php echo $n === $pgPage ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($tpUrl(['page' => $n]), ENT_QUOTES, 'UTF-8'); ?>" <?php echo $n === $pgPage ? 'aria-current="page"' : ''; ?>><?php echo $n; ?></a>
                <?php endfor; ?>
                <a class="tp-page-link <?php echo $pgPage >= $pgPages ? 'disabled' : ''; ?>" href="<?php echo htmlspecialchars($tpUrl(['page' => min($pgPages, $pgPage + 1)]), ENT_QUOTES, 'UTF-8'); ?>" aria-label="الصفحة التالية"><i class="fas fa-chevron-left"></i></a>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('submit', function (e) {
    var form = e.target && e.target.closest ? e.target.closest('form[data-confirm]') : null;
    if (!form) { return; }
    e.preventDefault();
    if (typeof Swal === 'undefined') { form.submit(); return; }
    Swal.fire({
        title: 'تأكيد الحذف',
        text: form.getAttribute('data-confirm'),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'حذف',
        cancelButtonText: 'إلغاء',
        confirmButtonColor: '#a14b3b',
        cancelButtonColor: '#6b6b6b',
        reverseButtons: true,
        customClass: { popup: 'tp-swal' }
    }).then(function (result) {
        if (result.isConfirmed) { form.submit(); }
    });
});
</script>

<?php require_once APP_ROOT . '/app/Views/layouts/footer.php'; ?>
