<?php
/* CD-036.3 : training_programs/index.php — Programs Registry
 * 2026-12-15: full visual redesign — KPI header, program cards + table view.
 * State (filters, facet, sort, page size, page, view) stays in the URL.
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
$stats       = $stats ?? ['active' => 0, 'participants' => 0];
$viewMode    = (($viewMode ?? 'cards') === 'table') ? 'table' : 'cards';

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
$activeCount   = (int)($stats['active'] ?? 0);
$participants  = (int)($stats['participants'] ?? 0);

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

/** Every UI link preserves the complete view state. */
$tpUrl = function (array $overrides = [], array $drop = []) use ($basePath, $filters, $pgPage, $pgPer, $sortColumn, $sortDir, $viewMode): string {
    $params = [
        'sort'     => $sortColumn,
        'dir'      => $sortDir,
        'per_page' => $pgPer,
        'page'     => $pgPage,
        'view'     => $viewMode,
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

$arMonths = [1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 5 => 'مايو', 6 => 'يونيو',
             7 => 'يوليو', 8 => 'أغسطس', 9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'];
$today = date('Y-m-d');
$nowTs = time();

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
        return ['غير محددة', 'tp-st-unknown', 'fas fa-question-circle'];
    }
    if ($end < $today)   { return ['منتهية', 'tp-st-done', 'fas fa-check-circle']; }
    if ($start > $today) { return ['قادمة', 'tp-st-upcoming', 'fas fa-clock']; }
    return ['جارية', 'tp-st-active', 'fas fa-play-circle'];
};

/** Duration text + elapsed percentage for the card progress line. */
$programProgress = function ($p) use ($nowTs): array {
    $s = strtotime(trim((string)($p->start_date ?? '')));
    $e = strtotime(trim((string)($p->end_date ?? '')));
    if ($s === false || $e === false || $e < $s) { return ['—', 0]; }
    $days = max(1, (int)round(($e - $s) / 86400) + 1);
    $pct  = (int)round((($nowTs - $s) / max(1, $e - $s)) * 100);
    $pct  = max(0, min(100, $pct));
    return [$days . ' يوم', $pct];
};

$columns = [
    '#'              => null,
    'النوع'          => 'type',
    'الحالة'         => null,
    'اسم البرنامج'   => 'title',
    'الجهة المنفّذة' => 'branch',
    'البدء'          => 'start_date',
    'الانتهاء'       => 'end_date',
    'المقيّمون'      => null,
    'إجراءات'        => null,
];

$shownFrom = $pgTotal ? (($pgPage - 1) * $pgPer + 1) : 0;
$shownTo   = min($pgPage * $pgPer, $pgTotal);
$rowStart  = $shownFrom;

$emptyTitle = $hasFilters
    ? 'لا توجد ' . $typeNames[$activeType] . ' مطابقة للفلاتر'
    : ($activeType === 'all' ? 'لم يُنشأ أي برنامج بعد' : 'لا توجد ' . $typeNames[$activeType] . ' بعد');
$emptyHint = $hasFilters
    ? 'جرّب توسيع البحث أو إزالة بعض الفلاتر للعودة إلى النتائج.'
    : 'أنشئ أول برنامج في هذه الوجهة وابدأ بتتبعه من هنا.';
?>
<style>
.tp-root{
  --ink:#0c2823; --teal:#0d5e52; --teal2:#13816e; --gold:#c8943f; --gold2:#e2b465;
  --bg:#f4f7f5; --line:#e3e9e6; --muted:#6b7c77; --soft:#f7faf8; --danger:#a14b3b;
  --r-sm:10px; --r-md:14px; --r-lg:18px; --r-xl:24px;
  --sh-sm:0 1px 2px rgba(12,40,35,.05);
  --sh-md:0 4px 14px rgba(12,40,35,.07);
  --sh-lg:0 14px 34px rgba(12,40,35,.11);
  color:var(--ink); padding-bottom:26px;
}
.tp-root *{box-sizing:border-box;}
.tp-root a{text-decoration:none;}
.tp-root button, .tp-root input, .tp-root select{font-family:'Cairo',sans-serif;}

/* Hero */
.tp-hero{position:relative;overflow:hidden;border-radius:var(--r-xl);padding:24px 28px;margin-bottom:20px;color:#fff;
  background:linear-gradient(115deg,#0c2823 0%,#0d5e52 58%,#127260 100%);box-shadow:var(--sh-lg);}
.tp-hero::before{content:"";position:absolute;width:340px;height:340px;border-radius:50%;left:-90px;top:-180px;
  background:radial-gradient(circle,rgba(226,180,101,.30),transparent 68%);}
.tp-hero::after{content:"";position:absolute;width:260px;height:260px;border-radius:50%;left:38%;bottom:-190px;
  background:radial-gradient(circle,rgba(255,255,255,.13),transparent 70%);}
.tp-hero > *{position:relative;z-index:1;}
.tp-crumb{display:flex;gap:9px;align-items:center;font-size:12px;color:rgba(255,255,255,.72);margin-bottom:12px;}
.tp-crumb i{font-size:10px;opacity:.7;}
.tp-hero-row{display:flex;justify-content:space-between;align-items:flex-end;gap:18px;flex-wrap:wrap;}
.tp-hero h1{margin:0;font-size:25px;font-weight:900;letter-spacing:-.3px;display:flex;align-items:center;gap:11px;}
.tp-hero h1 .tp-hero-mark{width:42px;height:42px;border-radius:13px;display:inline-flex;align-items:center;justify-content:center;
  background:linear-gradient(145deg,var(--gold2),var(--gold));color:var(--ink);box-shadow:0 6px 16px rgba(0,0,0,.2);}
.tp-hero p{margin:7px 0 0;font-size:13px;color:rgba(255,255,255,.78);}
.tp-hero-actions{display:flex;gap:9px;flex-wrap:wrap;}
.tp-hbtn{padding:10px 16px;border-radius:11px;font-weight:800;font-size:13px;display:inline-flex;align-items:center;gap:8px;
  transition:transform .18s ease,box-shadow .18s ease,background .18s ease;border:1px solid transparent;}
.tp-hbtn:hover{transform:translateY(-2px);}
.tp-hbtn-gold{background:linear-gradient(145deg,var(--gold2),var(--gold));color:var(--ink);box-shadow:0 6px 16px rgba(0,0,0,.18);}
.tp-hbtn-ghost{background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.35);}
.tp-hbtn-ghost:hover{background:rgba(255,255,255,.2);}

/* KPI cards */
.tp-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:20px;}
.tp-kpi{position:relative;overflow:hidden;border-radius:var(--r-lg);padding:18px 18px 16px;color:#fff;min-height:126px;
  box-shadow:var(--sh-md);animation:tpIn .4s ease both;}
.tp-kpi::after{content:"";position:absolute;width:130px;height:130px;border-radius:50%;left:-38px;bottom:-78px;
  background:rgba(255,255,255,.10);}
.tp-kpi-1{background:linear-gradient(140deg,#12352f,#0c2823);animation-delay:.02s;}
.tp-kpi-2{background:linear-gradient(140deg,#13816e,#0d5e52);animation-delay:.06s;}
.tp-kpi-3{background:linear-gradient(140deg,#e2b465,#c8943f);color:#0c2823;animation-delay:.10s;}
.tp-kpi-4{background:linear-gradient(140deg,#2f6f9e,#1d4e73);animation-delay:.14s;}
.tp-kpi-head{display:flex;justify-content:space-between;align-items:center;gap:10px;}
.tp-kpi-label{font-size:12px;font-weight:800;opacity:.92;}
.tp-kpi-icon{width:36px;height:36px;border-radius:11px;display:inline-flex;align-items:center;justify-content:center;
  background:rgba(255,255,255,.16);font-size:15px;}
.tp-kpi-3 .tp-kpi-icon{background:rgba(12,40,35,.12);}
.tp-kpi-value{font-size:32px;font-weight:900;line-height:1.1;margin:10px 0 3px;}
.tp-kpi-foot{font-size:11px;opacity:.8;}

/* Panels */
.tp-panel{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);box-shadow:var(--sh-sm);}
.tp-panel-pad{padding:18px 20px;}
.tp-panel-head{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;}
.tp-panel-title{font-size:14px;font-weight:900;display:inline-flex;align-items:center;gap:9px;color:var(--ink);}
.tp-panel-title i{color:var(--teal);}
.tp-panel-title small{font-weight:600;color:var(--muted);font-size:11px;}
.tp-label{font-weight:800;color:var(--ink);font-size:11px;margin-bottom:5px;display:block;}
.tp-input{width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:var(--r-sm);font-size:13px;
  min-height:42px;background:var(--soft);color:var(--ink);transition:border-color .15s,box-shadow .15s,background .15s;}
.tp-input:hover{background:#fff;}
.tp-input:focus{border-color:var(--teal);box-shadow:0 0 0 3px rgba(13,94,82,.12);outline:none;background:#fff;}
.tp-filters{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;}
.tp-ff{display:flex;flex-direction:column;}
.tp-btn{padding:9px 15px;border-radius:var(--r-sm);font-weight:800;cursor:pointer;border:1.5px solid transparent;
  text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:7px;font-size:12px;
  line-height:1.4;transition:transform .16s ease,box-shadow .16s ease,background .16s ease;}
.tp-btn:hover{transform:translateY(-1px);}
.tp-btn-gold{background:linear-gradient(145deg,var(--gold2),var(--gold));color:var(--ink);box-shadow:0 4px 12px rgba(200,148,63,.28);}
.tp-btn-outline{background:#fff;color:var(--ink);border-color:var(--line);}
.tp-btn-outline:hover{border-color:var(--teal);box-shadow:var(--sh-sm);}
.tp-btn-quiet{background:var(--soft);color:var(--ink);border-color:var(--line);}
.tp-chips{display:flex;gap:7px;flex-wrap:wrap;margin-top:14px;padding-top:13px;border-top:1px dashed var(--line);}
.tp-chip{display:inline-flex;align-items:center;gap:7px;padding:5px 10px;border-radius:999px;background:#eef6f2;
  border:1px solid #d8e7e0;color:var(--ink);font-size:11px;font-weight:800;transition:background .15s;}
.tp-chip:hover{background:#dfeee7;}
.tp-chip i{font-size:10px;color:var(--teal);}

/* Facet segment */
.tp-segment{display:inline-flex;gap:5px;padding:6px;background:#eaf0ec;border:1px solid var(--line);
  border-radius:15px;margin:18px 0 14px;flex-wrap:wrap;}
.tp-seg{display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:11px;color:#45635c;
  font-weight:800;font-size:12px;transition:all .18s ease;white-space:nowrap;}
.tp-seg:hover{background:#fff;color:var(--teal);}
.tp-seg.active{background:#fff;color:var(--ink);box-shadow:var(--sh-sm);}
.tp-seg.active.tp-seg-course{box-shadow:inset 0 -3px 0 var(--teal),var(--sh-sm);color:#065f46;}
.tp-seg.active.tp-seg-workshop{box-shadow:inset 0 -3px 0 var(--gold),var(--sh-sm);color:#8a5e13;}
.tp-seg-count{min-width:22px;height:20px;padding:0 6px;border-radius:999px;background:rgba(12,40,35,.08);
  display:inline-flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;}
.tp-seg.active.tp-seg-course .tp-seg-count{background:#d8f3e6;color:#065f46;}
.tp-seg.active.tp-seg-workshop .tp-seg-count{background:#fbe7c2;color:#8a5e13;}

/* Results bar */
.tp-results{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:14px;}
.tp-summary{font-size:12px;color:var(--muted);}
.tp-summary strong{color:var(--ink);font-weight:900;}
.tp-summary .tp-on{color:#8a5e13;font-weight:800;}
.tp-tools{display:flex;gap:12px;align-items:center;flex-wrap:wrap;}
.tp-viewtoggle{display:inline-flex;padding:4px;background:#eaf0ec;border-radius:11px;border:1px solid var(--line);gap:3px;}
.tp-viewbtn{padding:6px 11px;border-radius:8px;font-size:11px;font-weight:800;color:#45635c;display:inline-flex;align-items:center;gap:6px;
  transition:all .15s;}
.tp-viewbtn:hover{color:var(--teal);}
.tp-viewbtn.active{background:#fff;color:var(--ink);box-shadow:var(--sh-sm);}
.tp-pagesize{display:inline-flex;align-items:center;gap:6px;font-size:11px;color:var(--muted);}
.tp-pagesize a{padding:4px 9px;border-radius:7px;border:1px solid var(--line);color:var(--ink);font-weight:800;font-size:11px;}
.tp-pagesize a.active{background:var(--ink);border-color:var(--ink);color:#fff;}

/* Program cards */
.tp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(285px,1fr));gap:16px;}
.tp-card{position:relative;overflow:hidden;background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);
  padding:18px;box-shadow:var(--sh-sm);transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease;
  animation:tpIn .38s ease both;}
.tp-card:hover{transform:translateY(-4px);box-shadow:var(--sh-lg);border-color:#cddcd6;}
.tp-card::before{content:"";position:absolute;inset:0 0 auto 0;height:4px;background:var(--teal);}
.tp-card.tp-card-workshop::before{background:linear-gradient(90deg,var(--gold2),var(--gold));}
.tp-card.tp-card-course::before{background:linear-gradient(90deg,var(--teal2),var(--teal));}
.tp-card-top{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:12px;}
.tp-card-icon{width:44px;height:44px;border-radius:14px;display:inline-flex;align-items:center;justify-content:center;font-size:18px;
  background:#e8f6f0;color:var(--teal);box-shadow:inset 0 0 0 1px #d2ebe1;}
.tp-card-workshop .tp-card-icon{background:#fdf2dd;color:#9a6a12;box-shadow:inset 0 0 0 1px #f3dfb7;}
.tp-card-badges{display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;}
.tp-badge{padding:4px 9px;border-radius:999px;font-size:10px;font-weight:900;border:1px solid;display:inline-flex;align-items:center;gap:5px;}
.tp-badge-course{background:#ecfdf5;color:#065f46;border-color:#a7f3d0;}
.tp-badge-workshop{background:#fff7ed;color:#9a3412;border-color:#fed7aa;}
.tp-st-active{background:#ecfdf5;color:#065f46;border-color:#a7f3d0;}
.tp-st-upcoming{background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe;}
.tp-st-done{background:#f3f4f6;color:#4b5563;border-color:#d1d5db;}
.tp-st-unknown{background:var(--soft);color:var(--muted);border-color:var(--line);}
.tp-card h3{margin:0 0 3px;font-size:15px;font-weight:900;color:var(--ink);line-height:1.45;}
.tp-catalog{font-size:11px;color:var(--muted);margin:0 0 14px;min-height:16px;}
.tp-card-meta{display:flex;flex-direction:column;gap:8px;margin-bottom:14px;}
.tp-meta-row{display:flex;align-items:flex-start;gap:9px;font-size:11.5px;color:#42605a;line-height:1.5;}
.tp-meta-row i{width:16px;text-align:center;color:var(--teal);margin-top:2px;}
.tp-card-workshop .tp-meta-row i{color:var(--gold);}
.tp-progress{margin-bottom:16px;}
.tp-progress-label{display:flex;justify-content:space-between;font-size:10px;color:var(--muted);font-weight:800;margin-bottom:6px;}
.tp-progress-track{height:5px;border-radius:999px;background:#eef2f0;overflow:hidden;}
.tp-progress-fill{height:100%;border-radius:999px;background:linear-gradient(90deg,var(--teal2),var(--teal));transition:width .4s ease;}
.tp-card-workshop .tp-progress-fill{background:linear-gradient(90deg,var(--gold2),var(--gold));}
.tp-card-actions{display:flex;gap:7px;flex-wrap:wrap;padding-top:13px;border-top:1px solid var(--line);}
.tp-action{padding:7px 10px;border-radius:9px;border:1px solid var(--line);background:#fff;color:var(--ink);font-size:11px;
  font-weight:800;display:inline-flex;align-items:center;gap:6px;cursor:pointer;transition:all .15s;}
.tp-action:hover{background:#f2f7f4;border-color:var(--teal);transform:translateY(-1px);}
.tp-action-danger{color:var(--danger);border-color:#e8c8c1;}
.tp-action-danger:hover{background:#fbefec;border-color:var(--danger);}
.tp-action.is-disabled{opacity:.45;pointer-events:none;}
.tp-del-form{display:inline-flex;margin:0;}

/* Table */
.tp-table-wrap{padding:6px 18px 18px;}
.table-responsive{overflow-x:auto;}
.tp-table{width:100%;border-collapse:separate;border-spacing:0;margin-top:8px;}
.tp-table th{background:var(--ink);color:#fff;padding:11px 13px;text-align:right;font-size:11px;white-space:nowrap;}
.tp-table th:first-child{border-radius:var(--r-sm) 0 0 var(--r-sm);}
.tp-table th:last-child{border-radius:0 var(--r-sm) var(--r-sm) 0;}
.tp-table td{padding:11px 13px;border-bottom:1px solid var(--line);font-size:12px;vertical-align:middle;}
.tp-table tbody tr:nth-child(even) td{background:var(--soft);}
.tp-table tbody tr:hover td{background:#eef6f2;}
.tp-sort{color:inherit;display:inline-flex;align-items:center;gap:6px;}
.tp-sort:hover{color:var(--gold2);}
.tp-sort i{font-size:10px;opacity:.85;}
.tp-sort.is-active{color:var(--gold2);}
.tp-title-cell{font-weight:900;color:var(--ink);}
.tp-sub{display:block;font-size:10px;color:var(--muted);font-weight:600;margin-top:2px;}

/* Empty + pager */
.tp-empty{text-align:center;padding:54px 20px;}
.tp-empty-icon{width:76px;height:76px;border-radius:24px;margin:0 auto 16px;display:flex;align-items:center;justify-content:center;
  font-size:30px;color:var(--teal);background:linear-gradient(145deg,#e6f4ee,#f7faf8);box-shadow:var(--sh-md);}
.tp-empty h3{margin:0 0 6px;font-size:16px;font-weight:900;}
.tp-empty p{margin:0 0 18px;font-size:12px;color:var(--muted);}
.tp-empty-actions{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;}
.tp-pager{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-top:18px;
  padding:14px 18px;border-top:1px solid var(--line);}
.tp-pager-info{font-size:11px;color:var(--muted);}
.tp-pager-links{display:flex;gap:5px;flex-wrap:wrap;}
.tp-page{min-width:32px;height:32px;padding:0 8px;display:inline-flex;align-items:center;justify-content:center;border-radius:9px;
  border:1px solid var(--line);background:#fff;color:var(--ink);font-size:11px;font-weight:900;transition:all .15s;}
.tp-page:hover{background:#f2f7f4;border-color:var(--teal);}
.tp-page.active{background:var(--ink);border-color:var(--ink);color:#fff;}
.tp-page.disabled{opacity:.4;pointer-events:none;}
.tp-swal{font-family:'Cairo',sans-serif!important;}
.tp-root :focus-visible{outline:3px solid rgba(200,148,63,.55);outline-offset:2px;}
@keyframes tpIn{from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:none;}}
@media(max-width:960px){.tp-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}}
@media(max-width:700px){
  .tp-hero{padding:20px;}
  .tp-hero h1{font-size:20px;}
  .tp-kpis{grid-template-columns:1fr 1fr;gap:10px;}
  .tp-kpi{min-height:110px;padding:14px;}
  .tp-kpi-value{font-size:25px;}
  .tp-filters{flex-direction:column;align-items:stretch;}
  .tp-ff{width:100%;}
  .tp-segment{width:100%;justify-content:space-between;}
  .tp-seg{padding:8px 11px;font-size:11px;}
  .tp-grid{grid-template-columns:1fr;}
  .tp-pager{justify-content:center;}
}
@media(prefers-reduced-motion:reduce){.tp-root *{animation:none!important;transition:none!important;}}
</style>

<div class="tp-root">
<header class="tp-hero">
    <div class="tp-crumb"><span>الرئيسية</span><i class="fas fa-chevron-left"></i><span>التدريب</span><i class="fas fa-chevron-left"></i><span>البرامج</span></div>
    <div class="tp-hero-row">
        <div>
            <h1><span class="tp-hero-mark"><i class="fas fa-list-check"></i></span> سجل البرامج التدريبية</h1>
            <p>دورات وورش العمل في مكان واحد — تابع الحالة، المشاركين، والتنفيذ من شرطة واحدة.</p>
        </div>
        <?php if ($canManage): ?>
            <div class="tp-hero-actions">
                <?php if ($activeType === 'course'): ?>
                    <a class="tp-hbtn tp-hbtn-gold" href="<?php echo APP_URL; ?>/training/programs/create/course"><i class="fas fa-plus"></i> دورة جديدة</a>
                <?php elseif ($activeType === 'workshop'): ?>
                    <a class="tp-hbtn tp-hbtn-gold" href="<?php echo APP_URL; ?>/training/programs/create/workshop"><i class="fas fa-plus"></i> ورشة جديدة</a>
                <?php else: ?>
                    <a class="tp-hbtn tp-hbtn-gold" href="<?php echo APP_URL; ?>/training/programs/create/course"><i class="fas fa-plus"></i> دورة جديدة</a>
                    <a class="tp-hbtn tp-hbtn-ghost" href="<?php echo APP_URL; ?>/training/programs/create/workshop"><i class="fas fa-plus"></i> ورشة جديدة</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</header>

<section class="tp-kpis" aria-label="مؤشرات البرامج">
    <div class="tp-kpi tp-kpi-1">
        <div class="tp-kpi-head"><span class="tp-kpi-label">إجمالي البرامج</span><span class="tp-kpi-icon"><i class="fas fa-layer-group"></i></span></div>
        <div class="tp-kpi-value"><?php echo $allCount; ?></div>
        <div class="tp-kpi-foot">دورات وورش مسجّلة</div>
    </div>
    <div class="tp-kpi tp-kpi-2">
        <div class="tp-kpi-head"><span class="tp-kpi-label">الدورات التدريبية</span><span class="tp-kpi-icon"><i class="fas fa-book-open"></i></span></div>
        <div class="tp-kpi-value"><?php echo $courseCount; ?></div>
        <div class="tp-kpi-foot">مسارات تعليمية منظّمة</div>
    </div>
    <div class="tp-kpi tp-kpi-3">
        <div class="tp-kpi-head"><span class="tp-kpi-label">ورش العمل</span><span class="tp-kpi-icon"><i class="fas fa-trophy"></i></span></div>
        <div class="tp-kpi-value"><?php echo $workshopCount; ?></div>
        <div class="tp-kpi-foot">جلسات تطبيقية مكثّفة</div>
    </div>
    <div class="tp-kpi tp-kpi-4">
        <div class="tp-kpi-head"><span class="tp-kpi-label">جارية حاليًا</span><span class="tp-kpi-icon"><i class="fas fa-bolt"></i></span></div>
        <div class="tp-kpi-value"><?php echo $activeCount; ?></div>
        <div class="tp-kpi-foot">المشاركون: <?php echo $participants; ?></div>
    </div>
</section>

<!-- الفلاتر قبل الوجهات: العدّادات تُحسب بعد الفلاتر -->
<section class="tp-panel tp-panel-pad" aria-labelledby="tpFiltersTitle">
    <div class="tp-panel-head">
        <span class="tp-panel-title" id="tpFiltersTitle"><i class="fas fa-sliders-h"></i> الفلاتر <small>تُطبَّق على كل الوجهات</small></span>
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
        <input type="hidden" name="view" value="<?php echo htmlspecialchars($viewMode, ENT_QUOTES, 'UTF-8'); ?>">

        <div class="tp-ff" style="flex:1 1 230px;min-width:180px">
            <label class="tp-label" for="tpSearch"><i class="fas fa-search"></i> بحث</label>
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
                <a class="tp-chip" href="<?php echo htmlspecialchars($tpUrl([], [$chip['key'], 'page']), ENT_QUOTES, 'UTF-8'); ?>" title="إزالة الفلتر">
                    <?php echo htmlspecialchars($chip['label'], ENT_QUOTES, 'UTF-8'); ?> <i class="fas fa-times"></i>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<nav class="tp-segment" aria-label="وجهات نوع البرنامج">
    <?php foreach ($typeTabs as $key => $tab): ?>
        <a class="tp-seg <?php echo $key === 'all' ? 'tp-seg-all' : ($key === 'course' ? 'tp-seg-course' : 'tp-seg-workshop'); ?><?php echo $activeType === $key ? ' active' : ''; ?>"
           href="<?php echo htmlspecialchars($tpUrl(['type' => $key === 'all' ? null : $key], ['page']), ENT_QUOTES, 'UTF-8'); ?>"
           <?php echo $activeType === $key ? 'aria-current="page"' : ''; ?>>
            <i class="<?php echo $tab[1]; ?>"></i><span><?php echo $tab[0]; ?></span>
            <span class="tp-seg-count"><?php echo $tabCounts[$key]; ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<div class="tp-results">
    <div class="tp-summary">
        عرض <strong><?php echo $shownFrom; ?>–<?php echo $shownTo; ?></strong> من <strong><?php echo $pgTotal; ?></strong> <?php echo $typeNames[$activeType]; ?>
        <?php if ($activeType === 'all'): ?>&nbsp;·&nbsp; <strong><?php echo $courseCount; ?></strong> دورة · <strong><?php echo $workshopCount; ?></strong> ورشة<?php endif; ?>
        <?php if ($hasFilters): ?>&nbsp;·&nbsp; <span class="tp-on"><i class="fas fa-filter"></i> فلاتر مفعّلة</span><?php endif; ?>
    </div>
    <div class="tp-tools">
        <div class="tp-pagesize">
            <i class="fas fa-list-ol"></i>
            <?php foreach ([10, 20, 50] as $size): ?>
                <a class="<?php echo $pgPer === $size ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($tpUrl(['per_page' => $size], ['page']), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $size; ?></a>
            <?php endforeach; ?>
        </div>
        <div class="tp-viewtoggle" role="group" aria-label="نمط العرض">
            <a class="tp-viewbtn <?php echo $viewMode === 'cards' ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($tpUrl(['view' => 'cards'], ['page']), ENT_QUOTES, 'UTF-8'); ?>" <?php echo $viewMode === 'cards' ? 'aria-current="true"' : ''; ?>><i class="fas fa-th-large"></i> بطاقات</a>
            <a class="tp-viewbtn <?php echo $viewMode === 'table' ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($tpUrl(['view' => 'table'], ['page']), ENT_QUOTES, 'UTF-8'); ?>" <?php echo $viewMode === 'table' ? 'aria-current="true"' : ''; ?>><i class="fas fa-table"></i> جدول</a>
        </div>
    </div>
</div>

<?php if (!$programs): ?>
    <section class="tp-panel tp-empty">
        <div class="tp-empty-icon"><i class="fas fa-inbox"></i></div>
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
    </section>
<?php elseif ($viewMode === 'cards'): ?>
    <div class="tp-grid">
        <?php foreach ($programs as $i => $p): ?>
            <?php
                $isWorkshop = ($p->type === 'workshop');
                $typeLabel  = $isWorkshop ? 'ورشة' : 'دورة';
                $typeBadge  = $isWorkshop ? 'tp-badge-workshop' : 'tp-badge-course';
                $typeIcon   = $isWorkshop ? 'fas fa-trophy' : 'fas fa-book-open';
                [$statusLabel, $statusClass, $statusIcon] = $programStatus($p);
                [$duration, $pct] = $programProgress($p);
                $pc  = (int)($p->participant_count ?? 0);
                $pid = (int)$p->id;
                $title = htmlspecialchars($p->title, ENT_QUOTES, 'UTF-8');
                $dept  = !empty($p->department_name) ? ' — ' . htmlspecialchars($p->department_name, ENT_QUOTES, 'UTF-8') : '';
            ?>
            <article class="tp-card <?php echo $isWorkshop ? 'tp-card-workshop' : 'tp-card-course'; ?>" style="animation-delay:<?php echo min($i, 8) * 35; ?>ms">
                <div class="tp-card-top">
                    <span class="tp-card-icon"><i class="<?php echo $typeIcon; ?>"></i></span>
                    <div class="tp-card-badges">
                        <span class="tp-badge <?php echo $typeBadge; ?>"><?php echo $typeLabel; ?></span>
                        <span class="tp-badge <?php echo $statusClass; ?>"><i class="<?php echo $statusIcon; ?>"></i> <?php echo $statusLabel; ?></span>
                    </div>
                </div>
                <h3><?php echo $title; ?></h3>
                <p class="tp-catalog"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($p->catalog_name ?? '—', ENT_QUOTES, 'UTF-8'); ?></p>
                <div class="tp-card-meta">
                    <div class="tp-meta-row"><i class="fas fa-building"></i><span><?php echo htmlspecialchars($p->branch_name ?? '—', ENT_QUOTES, 'UTF-8') . $dept; ?></span></div>
                    <div class="tp-meta-row"><i class="fas fa-calendar-alt"></i><span><?php echo $formatArabicDate($p->start_date ?? ''); ?> ← <?php echo $formatArabicDate($p->end_date ?? ''); ?></span></div>
                    <div class="tp-meta-row"><i class="fas fa-users"></i><span><?php echo $pc; ?> مشارك مُقيَّم</span></div>
                </div>
                <div class="tp-progress">
                    <div class="tp-progress-label"><span>مدة البرنامج</span><span><?php echo $duration; ?> · <?php echo $pct; ?>%</span></div>
                    <div class="tp-progress-track"><div class="tp-progress-fill" style="width:<?php echo $pct; ?>%"></div></div>
                </div>
                <div class="tp-card-actions">
                    <a class="tp-action" href="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>" aria-label="عرض <?php echo $title; ?>"><i class="fas fa-eye"></i> عرض</a>
                    <?php if ($canManage): ?>
                        <a class="tp-action" href="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>/edit" aria-label="تعديل <?php echo $title; ?>"><i class="fas fa-edit"></i> تعديل</a>
                        <?php if ($pc > 0): ?>
                            <button type="button" class="tp-action tp-action-danger is-disabled" disabled title="لا يمكن الحذف: للمشاركين تقييمات"><i class="fas fa-trash"></i> حذف</button>
                        <?php else: ?>
                            <form method="POST" class="tp-del-form" action="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>/delete" data-confirm="حذف البرنامج «<?php echo $title; ?>»؟ لا يمكن التراجع.">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="tp-action tp-action-danger" aria-label="حذف <?php echo $title; ?>"><i class="fas fa-trash"></i> حذف</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <section class="tp-panel tp-table-wrap">
        <div class="table-responsive">
            <table class="tp-table">
                <caption style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)">قائمة البرامج التدريبية</caption>
                <thead>
                    <tr>
                        <?php foreach ($columns as $label => $col): ?>
                            <?php $ariaSort = ($col !== null && $sortColumn === $col) ? ($sortDir === 'asc' ? 'ascending' : 'descending') : 'none'; ?>
                            <th scope="col" aria-sort="<?php echo $ariaSort; ?>">
                                <?php if ($col === null): ?>
                                    <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                                <?php else: ?>
                                    <?php
                                        $nextDir = ($sortColumn === $col && $sortDir === 'desc') ? 'asc' : 'desc';
                                        $icon = $sortColumn === $col ? ($sortDir === 'asc' ? 'fas fa-sort-up' : 'fas fa-sort-down') : 'fas fa-sort';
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
                        $typeBadge  = $isWorkshop ? 'tp-badge-workshop' : 'tp-badge-course';
                        $typeIcon   = $isWorkshop ? 'fas fa-trophy' : 'fas fa-book-open';
                        [$statusLabel, $statusClass, $statusIcon] = $programStatus($p);
                        $pc  = (int)($p->participant_count ?? 0);
                        $pid = (int)$p->id;
                        $title = htmlspecialchars($p->title, ENT_QUOTES, 'UTF-8');
                        $dept  = !empty($p->department_name) ? ' — ' . htmlspecialchars($p->department_name, ENT_QUOTES, 'UTF-8') : '';
                    ?>
                    <tr>
                        <td><?php echo $rowStart + $i; ?></td>
                        <td><span class="tp-badge <?php echo $typeBadge; ?>"><i class="<?php echo $typeIcon; ?>"></i> <?php echo $isWorkshop ? 'ورشة' : 'دورة'; ?></span></td>
                        <td><span class="tp-badge <?php echo $statusClass; ?>"><i class="<?php echo $statusIcon; ?>"></i> <?php echo $statusLabel; ?></span></td>
                        <td class="tp-title-cell"><?php echo $title; ?><span class="tp-sub"><?php echo htmlspecialchars($p->catalog_name ?? '—', ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><?php echo htmlspecialchars($p->branch_name ?? '—', ENT_QUOTES, 'UTF-8') . $dept; ?></td>
                        <td><?php echo $formatArabicDate($p->start_date ?? ''); ?></td>
                        <td><?php echo $formatArabicDate($p->end_date ?? ''); ?></td>
                        <td><?php echo $pc; ?></td>
                        <td>
                            <div class="tp-card-actions" style="padding:0;border:0">
                                <a class="tp-action" href="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>" aria-label="عرض <?php echo $title; ?>"><i class="fas fa-eye"></i> عرض</a>
                                <?php if ($canManage): ?>
                                    <a class="tp-action" href="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>/edit" aria-label="تعديل <?php echo $title; ?>"><i class="fas fa-edit"></i> تعديل</a>
                                    <?php if ($pc > 0): ?>
                                        <button type="button" class="tp-action tp-action-danger is-disabled" disabled title="لا يمكن الحذف: للمشاركين تقييمات"><i class="fas fa-trash"></i> حذف</button>
                                    <?php else: ?>
                                        <form method="POST" class="tp-del-form" action="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>/delete" data-confirm="حذف البرنامج «<?php echo $title; ?>»؟ لا يمكن التراجع.">
                                            <?php echo csrf_field(); ?>
                                            <button type="submit" class="tp-action tp-action-danger" aria-label="حذف <?php echo $title; ?>"><i class="fas fa-trash"></i> حذف</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php if ($pgTotal > 0): ?>
    <div class="tp-pager">
        <div class="tp-pager-info">الصفحة <strong><?php echo $pgPage; ?></strong> من <strong><?php echo $pgPages; ?></strong> · إجمالي <?php echo $pgTotal; ?> نتيجة</div>
        <div class="tp-pager-links">
            <a class="tp-page <?php echo $pgPage <= 1 ? 'disabled' : ''; ?>" href="<?php echo htmlspecialchars($tpUrl(['page' => max(1, $pgPage - 1)]), ENT_QUOTES, 'UTF-8'); ?>" aria-label="الصفحة السابقة"><i class="fas fa-chevron-right"></i></a>
            <?php
                $winFrom = max(1, $pgPage - 2);
                $winTo   = min($pgPages, $pgPage + 2);
                for ($n = $winFrom; $n <= $winTo; $n++):
            ?>
                <a class="tp-page <?php echo $n === $pgPage ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($tpUrl(['page' => $n]), ENT_QUOTES, 'UTF-8'); ?>" <?php echo $n === $pgPage ? 'aria-current="page"' : ''; ?>><?php echo $n; ?></a>
            <?php endfor; ?>
            <a class="tp-page <?php echo $pgPage >= $pgPages ? 'disabled' : ''; ?>" href="<?php echo htmlspecialchars($tpUrl(['page' => min($pgPages, $pgPage + 1)]), ENT_QUOTES, 'UTF-8'); ?>" aria-label="الصفحة التالية"><i class="fas fa-chevron-left"></i></a>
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
