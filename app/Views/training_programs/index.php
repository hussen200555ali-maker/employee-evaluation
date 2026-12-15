<?php
/* CD-036.3 : training_programs/index.php — Programs Registry
 * 2026-12-15: premium-clean redesign (v2) — calm enterprise SaaS look.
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
        return ['غير محددة', 'st-unknown', 'fas fa-question-circle'];
    }
    if ($end < $today)   { return ['منتهية', 'st-done', 'fas fa-check-circle']; }
    if ($start > $today) { return ['قادمة', 'st-upcoming', 'fas fa-clock']; }
    return ['جارية', 'st-active', 'fas fa-play-circle'];
};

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
.tp{
  --ink:#0f2a26; --ink2:#1f3e39; --teal:#0d6a5a; --teal-soft:#edf7f4; --gold:#c8923f; --gold-soft:#fbf4e8;
  --bg:#f6f8f7; --surface:#ffffff; --line:#e6ecea; --line2:#d9e4e1; --muted:#6f807c;
  --danger:#b45445; --danger-soft:#fbefed;
  --r:14px; --rsm:10px;
  --shadow:0 1px 2px rgba(15,42,38,.04), 0 6px 16px rgba(15,42,38,.03);
  color:var(--ink); margin:0 0 28px;
}
.tp *{box-sizing:border-box;}
.tp a{text-decoration:none;}
.tp button,.tp input,.tp select{font-family:'Cairo',sans-serif;}
.tp :focus-visible{outline:3px solid rgba(200,146,63,.35);outline-offset:2px;}

/* Page head */
.tp-head{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin:4px 0 22px;flex-wrap:wrap;}
.tp-breadcrumb{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--muted);margin-bottom:8px;}
.tp-breadcrumb i{font-size:9px;color:#9aa8a5;}
.tp-breadcrumb span:last-child{color:var(--ink);font-weight:700;}
.tp-title{margin:0;font-size:28px;line-height:1.25;font-weight:900;color:var(--ink);letter-spacing:-.2px;}
.tp-subtitle{margin:8px 0 0;font-size:13px;color:var(--muted);line-height:1.8;}
.tp-head-actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center;padding-top:6px;}
.tp-btn{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:10px;border:1px solid transparent;
  font-size:13px;font-weight:800;cursor:pointer;transition:all .18s ease;white-space:nowrap;line-height:1.4;}
.tp-btn:hover{transform:translateY(-1px);}
.tp-btn-primary{background:var(--ink);color:#fff;box-shadow:0 4px 12px rgba(15,42,38,.14);}
.tp-btn-primary:hover{background:#163a35;color:#fff;}
.tp-btn-secondary{background:var(--surface);color:var(--ink);border-color:var(--line2);}
.tp-btn-secondary:hover{border-color:#b8cbc6;background:#fafcfb;}
.tp-btn-soft{background:#f4f7f6;color:var(--ink2);border-color:var(--line);}
.tp-btn-soft:hover{background:#edf2f0;}

/* KPI */
.tp-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:20px;}
.tp-kpi{background:var(--surface);border:1px solid var(--line);border-radius:var(--r);padding:18px 18px 16px;
  box-shadow:var(--shadow);position:relative;overflow:hidden;}
.tp-kpi::before{content:"";position:absolute;top:0;right:18px;left:18px;height:3px;border-radius:0 0 3px 3px;background:#d7e3df;}
.tp-kpi.is-total::before{background:var(--ink);}
.tp-kpi.is-course::before{background:var(--teal);}
.tp-kpi.is-workshop::before{background:var(--gold);}
.tp-kpi.is-active::before{background:#4a8fb3;}
.tp-kpi-top{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:14px;}
.tp-kpi-label{font-size:12px;font-weight:800;color:var(--muted);}
.tp-kpi-icon{width:40px;height:40px;border-radius:12px;display:inline-flex;align-items:center;justify-content:center;font-size:16px;flex:0 0 auto;}
.is-total .tp-kpi-icon{background:#eef3f1;color:var(--ink);}
.is-course .tp-kpi-icon{background:var(--teal-soft);color:var(--teal);}
.is-workshop .tp-kpi-icon{background:var(--gold-soft);color:#a86f1a;}
.is-active .tp-kpi-icon{background:#eef5f9;color:#3f7ea2;}
.tp-kpi-value{font-size:30px;line-height:1;font-weight:900;color:var(--ink);margin-bottom:6px;}
.tp-kpi-note{font-size:11px;color:#8a9794;}

/* Surface */
.tp-surface{background:var(--surface);border:1px solid var(--line);border-radius:var(--r);box-shadow:var(--shadow);}
.tp-surface-pad{padding:20px;}
.tp-surface-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px;}
.tp-surface-title{font-size:14px;font-weight:900;color:var(--ink);display:inline-flex;align-items:center;gap:9px;}
.tp-surface-title i{color:var(--teal);font-size:13px;}
.tp-surface-title small{font-size:11px;color:var(--muted);font-weight:600;}

/* Filters */
.tp-filters{display:grid;grid-template-columns:minmax(220px,1.4fr) repeat(4,minmax(130px,1fr)) auto;gap:12px;align-items:end;}
.tp-field{display:flex;flex-direction:column;min-width:0;}
.tp-label{font-size:11px;font-weight:800;color:var(--ink2);margin-bottom:6px;}
.tp-label i{color:#8fa09c;margin-left:4px;font-size:10px;}
.tp-input{width:100%;min-height:42px;padding:9px 12px;border-radius:10px;border:1px solid var(--line2);background:#fbfcfc;
  color:var(--ink);font-size:13px;transition:border-color .15s,box-shadow .15s,background .15s;}
.tp-input:hover{background:#fff;border-color:#c8d7d3;}
.tp-input:focus{outline:none;background:#fff;border-color:#8fbdb1;box-shadow:0 0 0 4px rgba(13,106,90,.08);}
.tp-chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px;padding-top:14px;border-top:1px dashed var(--line);}
.tp-chips-label{font-size:11px;color:var(--muted);font-weight:700;display:inline-flex;align-items:center;gap:6px;margin-left:4px;}
.tp-chip{display:inline-flex;align-items:center;gap:8px;padding:6px 10px;border-radius:999px;background:#f3f8f6;
  border:1px solid #dbe8e4;color:var(--ink2);font-size:11px;font-weight:700;transition:all .15s;}
.tp-chip:hover{background:#eaf3f0;border-color:#bfd5ce;}
.tp-chip i{font-size:9px;color:var(--teal);}

/* Tabs row */
.tp-tabs-row{display:flex;justify-content:space-between;align-items:center;gap:14px;margin:18px 0 14px;flex-wrap:wrap;}
.tp-segment{display:inline-flex;gap:4px;padding:4px;background:#eef2f1;border:1px solid var(--line);border-radius:12px;}
.tp-seg{display:inline-flex;align-items:center;gap:8px;padding:9px 14px;border-radius:9px;color:#5f726e;font-size:12px;
  font-weight:800;transition:all .16s ease;white-space:nowrap;}
.tp-seg:hover{color:var(--ink);background:rgba(255,255,255,.7);}
.tp-seg.active{background:#fff;color:var(--ink);box-shadow:0 1px 3px rgba(15,42,38,.08);}
.tp-seg-count{min-width:22px;height:20px;padding:0 7px;border-radius:999px;background:rgba(15,42,38,.07);
  display:inline-flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;color:inherit;}
.tp-seg.active.is-course .tp-seg-count{background:#dcefeb;color:var(--teal);}
.tp-seg.active.is-workshop .tp-seg-count{background:#f6e7ca;color:#9b6618;}
.tp-seg.active.is-all .tp-seg-count{background:#e6ecea;color:var(--ink);}
.tp-tabs-meta{font-size:12px;color:var(--muted);}

/* Results bar */
.tp-results{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:16px;}
.tp-summary{font-size:12px;color:var(--muted);display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.tp-summary strong{color:var(--ink);font-weight:900;}
.tp-dot{width:4px;height:4px;border-radius:50%;background:#c4d0cc;display:inline-block;}
.tp-filter-on{color:#9b6618;font-weight:800;display:inline-flex;align-items:center;gap:6px;}
.tp-tools{display:flex;align-items:center;gap:14px;flex-wrap:wrap;}
.tp-pagesize{display:inline-flex;align-items:center;gap:6px;font-size:11px;color:var(--muted);font-weight:700;}
.tp-pagesize a{min-width:28px;height:28px;padding:0 8px;border-radius:8px;border:1px solid var(--line);background:#fff;
  color:var(--ink2);display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;}
.tp-pagesize a:hover{border-color:#bfd5ce;}
.tp-pagesize a.active{background:var(--ink);border-color:var(--ink);color:#fff;}
.tp-viewtoggle{display:inline-flex;gap:2px;padding:3px;background:#f1f4f3;border:1px solid var(--line);border-radius:10px;}
.tp-viewbtn{display:inline-flex;align-items:center;gap:7px;padding:7px 12px;border-radius:8px;font-size:11px;font-weight:800;color:#647673;}
.tp-viewbtn:hover{color:var(--ink);}
.tp-viewbtn.active{background:#fff;color:var(--ink);box-shadow:0 1px 2px rgba(15,42,38,.08);}

/* Cards */
.tp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:18px;}
.tp-card{background:var(--surface);border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow);
  padding:20px;display:flex;flex-direction:column;transition:transform .18s ease, box-shadow .18s ease, border-color .18s ease;
  position:relative;overflow:hidden;}
.tp-card:hover{transform:translateY(-3px);box-shadow:0 10px 28px rgba(15,42,38,.08);border-color:#ccd9d5;}
.tp-card-topline{position:absolute;top:0;right:0;left:0;height:3px;background:var(--teal);}
.tp-card.is-workshop .tp-card-topline{background:var(--gold);}
.tp-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:16px;}
.tp-card-id{display:flex;align-items:center;gap:12px;min-width:0;}
.tp-card-icon{width:44px;height:44px;border-radius:13px;display:inline-flex;align-items:center;justify-content:center;font-size:17px;flex:0 0 auto;}
.tp-card.is-course .tp-card-icon{background:var(--teal-soft);color:var(--teal);}
.tp-card.is-workshop .tp-card-icon{background:var(--gold-soft);color:#b0741e;}
.tp-card-type{font-size:11px;font-weight:800;color:var(--muted);margin-bottom:2px;}
.tp-card-title{margin:0;font-size:16px;line-height:1.55;font-weight:900;color:var(--ink);word-break:break-word;}
.tp-badge{display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:999px;font-size:10px;font-weight:800;border:1px solid;white-space:nowrap;flex:0 0 auto;}
.st-active{background:#edf8f4;color:#15705e;border-color:#cde6dc;}
.st-upcoming{background:#f2f7fb;color:#3f78a3;border-color:#d7e7f2;}
.st-done{background:#f5f7f6;color:#687a76;border-color:#dde5e3;}
.st-unknown{background:#f7f8f8;color:#7a8684;border-color:#e4e8e7;}
.tp-card-catalog{font-size:12px;color:var(--muted);margin:-4px 0 14px;display:flex;align-items:center;gap:7px;min-height:18px;}
.tp-card-catalog i{font-size:10px;color:#9aaba7;}
.tp-meta{background:#f8fafa;border:1px solid #edf1f0;border-radius:12px;padding:12px 13px;display:flex;flex-direction:column;gap:10px;margin-bottom:14px;}
.tp-meta-row{display:flex;align-items:flex-start;gap:10px;font-size:12px;color:#506360;line-height:1.7;}
.tp-meta-row i{width:14px;text-align:center;color:#7f9691;margin-top:3px;flex:0 0 auto;font-size:11px;}
.tp-meta-row strong{color:var(--ink2);font-weight:700;}
.tp-progress{margin-top:auto;padding-top:2px;}
.tp-progress-top{display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:11px;color:var(--muted);margin-bottom:8px;}
.tp-progress-top span:last-child{font-weight:800;color:var(--ink2);}
.tp-track{height:6px;background:#edf1f0;border-radius:999px;overflow:hidden;}
.tp-fill{height:100%;border-radius:999px;background:linear-gradient(90deg,#2b8f7d,var(--teal));}
.is-workshop .tp-fill{background:linear-gradient(90deg,#dfb067,var(--gold));}
.tp-card-actions{display:flex;align-items:center;gap:8px;margin-top:16px;padding-top:14px;border-top:1px solid #edf1ef;flex-wrap:wrap;}
.tp-act{display:inline-flex;align-items:center;gap:7px;padding:8px 11px;border-radius:9px;border:1px solid var(--line);
  background:#fff;color:var(--ink2);font-size:11px;font-weight:800;cursor:pointer;transition:all .15s;}
.tp-act:hover{background:#f7faf9;border-color:#bfd3cd;color:var(--ink);}
.tp-act-danger{color:var(--danger);}
.tp-act-danger:hover{background:var(--danger-soft);border-color:#ebcdc8;color:#a34739;}
.tp-act.is-disabled,.tp-act:disabled{opacity:.45;cursor:not-allowed;pointer-events:none;}
.tp-del-form{display:inline-flex;margin:0;}

/* Table */
.tp-table-wrap{padding:0;}
.table-responsive{overflow-x:auto;}
.tp-table{width:100%;border-collapse:separate;border-spacing:0;min-width:980px;}
.tp-table th{padding:14px 16px;text-align:right;font-size:11px;font-weight:800;color:#5f726e;background:#f7f9f8;
  border-bottom:1px solid var(--line);white-space:nowrap;}
.tp-table th:first-child{border-top-right-radius:13px;}
.tp-table th:last-child{border-top-left-radius:13px;}
.tp-table td{padding:14px 16px;font-size:12px;color:var(--ink2);border-bottom:1px solid #edf1f0;vertical-align:middle;background:#fff;}
.tp-table tbody tr:hover td{background:#fbfdfc;}
.tp-table tbody tr:last-child td{border-bottom:none;}
.tp-sort{color:inherit;display:inline-flex;align-items:center;gap:7px;}
.tp-sort:hover{color:var(--teal);}
.tp-sort i{font-size:10px;color:#a8b6b3;}
.tp-sort.is-active{color:var(--teal);}
.tp-sort.is-active i{color:var(--teal);}
.tp-name{font-weight:800;color:var(--ink);margin-bottom:3px;}
.tp-name-sub{font-size:10px;color:var(--muted);}
.tp-table-badge{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:999px;font-size:10px;font-weight:800;border:1px solid;}
.tb-course{background:var(--teal-soft);color:var(--teal);border-color:#cfe5df;}
.tb-workshop{background:var(--gold-soft);color:#a86f1a;border-color:#f0dfbf;}
.tp-row-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}

/* Empty + pager */
.tp-empty{padding:54px 24px;text-align:center;}
.tp-empty-icon{width:72px;height:72px;border-radius:20px;margin:0 auto 16px;background:#f3f7f6;border:1px solid var(--line);
  color:#7f9691;display:flex;align-items:center;justify-content:center;font-size:28px;}
.tp-empty h3{margin:0;font-size:18px;font-weight:900;color:var(--ink);}
.tp-empty p{margin:8px auto 18px;font-size:13px;color:var(--muted);max-width:420px;line-height:1.8;}
.tp-empty-actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;}
.tp-pager{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-top:18px;padding:14px 4px 0;}
.tp-pager-info{font-size:12px;color:var(--muted);}
.tp-pager-info strong{color:var(--ink);font-weight:900;}
.tp-pager-links{display:flex;align-items:center;gap:6px;flex-wrap:wrap;}
.tp-page{min-width:34px;height:34px;padding:0 10px;border-radius:9px;border:1px solid var(--line);background:#fff;color:var(--ink2);
  display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;transition:all .15s;}
.tp-page:hover{border-color:#bfd3cd;background:#f8fbfa;}
.tp-page.active{background:var(--ink);border-color:var(--ink);color:#fff;}
.tp-page.disabled{opacity:.45;pointer-events:none;}
.tp-swal{font-family:'Cairo',sans-serif!important;}

@media (max-width:1200px){.tp-filters{grid-template-columns:repeat(3,minmax(0,1fr));}}
@media (max-width:900px){.tp-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}.tp-filters{grid-template-columns:repeat(2,minmax(0,1fr));}}
@media (max-width:640px){
  .tp-title{font-size:24px;}
  .tp-kpis{grid-template-columns:1fr;}
  .tp-filters{grid-template-columns:1fr;}
  .tp-head-actions{width:100%;}
  .tp-head-actions .tp-btn{flex:1;justify-content:center;}
  .tp-tabs-row{flex-direction:column;align-items:stretch;}
  .tp-segment{width:100%;overflow:auto;}
  .tp-pager{flex-direction:column;align-items:flex-start;}
}
@media (prefers-reduced-motion:reduce){.tp *{transition:none!important;animation:none!important;}}
</style>

<div class="tp">
  <!-- 1) Header -->
  <div class="tp-head">
    <div>
      <div class="tp-breadcrumb" aria-label="مسار الصفحة">
        <span>الرئيسية</span><i class="fas fa-chevron-left"></i><span>التدريب</span><i class="fas fa-chevron-left"></i><span>سجل البرامج</span>
      </div>
      <h1 class="tp-title">سجل البرامج التدريبية</h1>
      <p class="tp-subtitle">تابع الدورات وورش العمل، حالة التنفيذ، والمشاركين من مكان واحد.</p>
    </div>
    <?php if ($canManage): ?>
      <div class="tp-head-actions">
        <?php if ($activeType === 'course'): ?>
          <a class="tp-btn tp-btn-primary" href="<?php echo APP_URL; ?>/training/programs/create/course"><i class="fas fa-plus"></i> دورة جديدة</a>
        <?php elseif ($activeType === 'workshop'): ?>
          <a class="tp-btn tp-btn-primary" href="<?php echo APP_URL; ?>/training/programs/create/workshop"><i class="fas fa-plus"></i> ورشة جديدة</a>
        <?php else: ?>
          <a class="tp-btn tp-btn-primary" href="<?php echo APP_URL; ?>/training/programs/create/course"><i class="fas fa-plus"></i> دورة جديدة</a>
          <a class="tp-btn tp-btn-secondary" href="<?php echo APP_URL; ?>/training/programs/create/workshop"><i class="fas fa-plus"></i> ورشة جديدة</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- 2) KPIs -->
  <section class="tp-kpis" aria-label="مؤشرات البرامج">
    <div class="tp-kpi is-total">
      <div class="tp-kpi-top">
        <span class="tp-kpi-label">إجمالي البرامج</span>
        <span class="tp-kpi-icon"><i class="fas fa-layer-group"></i></span>
      </div>
      <div class="tp-kpi-value"><?php echo $allCount; ?></div>
      <div class="tp-kpi-note">كل الدورات والورش المسجّلة</div>
    </div>
    <div class="tp-kpi is-course">
      <div class="tp-kpi-top">
        <span class="tp-kpi-label">الدورات التدريبية</span>
        <span class="tp-kpi-icon"><i class="fas fa-book-open"></i></span>
      </div>
      <div class="tp-kpi-value"><?php echo $courseCount; ?></div>
      <div class="tp-kpi-note">برامج تعليمية منظّمة</div>
    </div>
    <div class="tp-kpi is-workshop">
      <div class="tp-kpi-top">
        <span class="tp-kpi-label">ورش العمل</span>
        <span class="tp-kpi-icon"><i class="fas fa-trophy"></i></span>
      </div>
      <div class="tp-kpi-value"><?php echo $workshopCount; ?></div>
      <div class="tp-kpi-note">جلسات تطبيقية مكثّفة</div>
    </div>
    <div class="tp-kpi is-active">
      <div class="tp-kpi-top">
        <span class="tp-kpi-label">جارية حاليًا</span>
        <span class="tp-kpi-icon"><i class="fas fa-bolt"></i></span>
      </div>
      <div class="tp-kpi-value"><?php echo $activeCount; ?></div>
      <div class="tp-kpi-note">المشاركون في النتائج: <?php echo $participants; ?></div>
    </div>
  </section>

  <!-- 3) Filters (before tabs) -->
  <section class="tp-surface tp-surface-pad" aria-labelledby="tpFiltersTitle">
    <div class="tp-surface-head">
      <span class="tp-surface-title" id="tpFiltersTitle"><i class="fas fa-sliders-h"></i> تصفية النتائج <small>تُطبَّق على كل الوجهات</small></span>
      <?php if ($hasFilters): ?>
        <a class="tp-btn tp-btn-soft" href="<?php echo htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-undo"></i> إعادة تعيين</a>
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

      <div class="tp-field">
        <label class="tp-label" for="tpSearch"><i class="fas fa-search"></i>بحث</label>
        <input class="tp-input" id="tpSearch" type="text" name="search" value="<?php echo htmlspecialchars($filters['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="ابحث باسم البرنامج أو التصنيف...">
      </div>
      <div class="tp-field">
        <label class="tp-label" for="tpBranch"><i class="fas fa-building"></i>الفرع</label>
        <select class="tp-input" id="tpBranch" name="branch_id">
          <option value="">كل الفروع</option>
          <?php foreach ($branches as $b): ?>
            <option value="<?php echo (int)$b->id; ?>" <?php echo ((int)($filters['branch_id'] ?? 0) === (int)$b->id) ? 'selected' : ''; ?>><?php echo htmlspecialchars($b->name, ENT_QUOTES, 'UTF-8'); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="tp-field">
        <label class="tp-label" for="tpDept"><i class="fas fa-sitemap"></i>القسم</label>
        <select class="tp-input" id="tpDept" name="department_id">
          <option value="">كل الأقسام</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?php echo (int)$d->id; ?>" <?php echo ((int)($filters['department_id'] ?? 0) === (int)$d->id) ? 'selected' : ''; ?>><?php echo htmlspecialchars($d->name, ENT_QUOTES, 'UTF-8'); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="tp-field">
        <label class="tp-label" for="tpFrom"><i class="fas fa-calendar-alt"></i>من تاريخ</label>
        <input class="tp-input" id="tpFrom" type="date" name="from_date" value="<?php echo htmlspecialchars($filters['from_date'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
      </div>
      <div class="tp-field">
        <label class="tp-label" for="tpTo"><i class="fas fa-calendar-alt"></i>إلى تاريخ</label>
        <input class="tp-input" id="tpTo" type="date" name="to_date" value="<?php echo htmlspecialchars($filters['to_date'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
      </div>
      <div class="tp-field">
        <button type="submit" class="tp-btn tp-btn-primary" style="width:100%;justify-content:center"><i class="fas fa-search"></i> تطبيق</button>
      </div>
    </form>

    <?php if ($activeChips): ?>
      <div class="tp-chips" aria-label="الفلاتر النشطة">
        <span class="tp-chips-label"><i class="fas fa-filter"></i> فلاتر نشطة:</span>
        <?php foreach ($activeChips as $chip): ?>
          <a class="tp-chip" href="<?php echo htmlspecialchars($tpUrl([], [$chip['key'], 'page']), ENT_QUOTES, 'UTF-8'); ?>" title="إزالة هذا الفلتر">
            <?php echo htmlspecialchars($chip['label'], ENT_QUOTES, 'UTF-8'); ?> <i class="fas fa-times"></i>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- 4) Tabs (after filters) -->
  <div class="tp-tabs-row">
    <nav class="tp-segment" aria-label="وجهات نوع البرنامج">
      <?php foreach ($typeTabs as $key => $tab): $isActive = $activeType === $key; ?>
        <a class="tp-seg <?php echo $isActive ? 'active' : ''; ?> <?php echo $key === 'all' ? 'is-all' : ($key === 'course' ? 'is-course' : 'is-workshop'); ?>"
           href="<?php echo htmlspecialchars($tpUrl(['type' => $key === 'all' ? null : $key], ['page']), ENT_QUOTES, 'UTF-8'); ?>"
           <?php echo $isActive ? 'aria-current="page"' : ''; ?>>
          <i class="<?php echo $tab[1]; ?>"></i>
          <span><?php echo $tab[0]; ?></span>
          <span class="tp-seg-count"><?php echo $tabCounts[$key]; ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="tp-tabs-meta">
      <?php if ($activeType !== 'all'): ?>
        عرض <strong style="color:var(--ink)"><?php echo $typeTabs[$activeType][0]; ?></strong> فقط
      <?php else: ?>
        عرض كل الأنواع
      <?php endif; ?>
    </div>
  </div>

  <!-- 5) Results bar -->
  <div class="tp-results">
    <div class="tp-summary">
      <span>عرض <strong><?php echo $shownFrom; ?>–<?php echo $shownTo; ?></strong> من <strong><?php echo $pgTotal; ?></strong> <?php echo $typeNames[$activeType]; ?></span>
      <?php if ($activeType === 'all'): ?>
        <span class="tp-dot"></span><span><strong><?php echo $courseCount; ?></strong> دورة</span>
        <span class="tp-dot"></span><span><strong><?php echo $workshopCount; ?></strong> ورشة</span>
      <?php endif; ?>
      <?php if ($hasFilters): ?>
        <span class="tp-dot"></span><span class="tp-filter-on"><i class="fas fa-filter"></i> الفلاتر مفعّلة</span>
      <?php endif; ?>
    </div>
    <div class="tp-tools">
      <div class="tp-pagesize">
        <span>لكل صفحة</span>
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

  <!-- 6) Content -->
  <?php if (!$programs): ?>
    <section class="tp-surface tp-empty">
      <div class="tp-empty-icon"><i class="fas fa-inbox"></i></div>
      <h3><?php echo htmlspecialchars($emptyTitle, ENT_QUOTES, 'UTF-8'); ?></h3>
      <p><?php echo htmlspecialchars($emptyHint, ENT_QUOTES, 'UTF-8'); ?></p>
      <div class="tp-empty-actions">
        <?php if ($hasFilters): ?>
          <a class="tp-btn tp-btn-secondary" href="<?php echo htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-undo"></i> إزالة الفلاتر</a>
        <?php endif; ?>
        <?php if ($canManage): ?>
          <a class="tp-btn tp-btn-primary" href="<?php echo APP_URL; ?>/training/programs/create/<?php echo $activeType === 'workshop' ? 'workshop' : 'course'; ?>"><i class="fas fa-plus"></i> إنشاء <?php echo $activeType === 'workshop' ? 'ورشة' : 'دورة'; ?></a>
        <?php endif; ?>
      </div>
    </section>

  <?php elseif ($viewMode === 'cards'): ?>
    <div class="tp-grid">
      <?php foreach ($programs as $i => $p): ?>
        <?php
          $isWorkshop = ($p->type === 'workshop');
          $typeLabel  = $isWorkshop ? 'ورشة عمل' : 'دورة تدريبية';
          $typeIcon   = $isWorkshop ? 'fas fa-trophy' : 'fas fa-book-open';
          [$statusLabel, $statusClass, $statusIcon] = $programStatus($p);
          [$duration, $pct] = $programProgress($p);
          $pc  = (int)($p->participant_count ?? 0);
          $pid = (int)$p->id;
          $title = htmlspecialchars($p->title, ENT_QUOTES, 'UTF-8');
          $dept  = !empty($p->department_name) ? ' — ' . htmlspecialchars($p->department_name, ENT_QUOTES, 'UTF-8') : '';
          $catalog = htmlspecialchars($p->catalog_name ?? 'بدون تصنيف', ENT_QUOTES, 'UTF-8');
        ?>
        <article class="tp-card <?php echo $isWorkshop ? 'is-workshop' : 'is-course'; ?>">
          <div class="tp-card-topline"></div>
          <div class="tp-card-head">
            <div class="tp-card-id">
              <span class="tp-card-icon"><i class="<?php echo $typeIcon; ?>"></i></span>
              <div style="min-width:0">
                <div class="tp-card-type"><?php echo $typeLabel; ?></div>
                <h3 class="tp-card-title"><?php echo $title; ?></h3>
              </div>
            </div>
            <span class="tp-badge <?php echo $statusClass; ?>"><i class="<?php echo $statusIcon; ?>"></i> <?php echo $statusLabel; ?></span>
          </div>

          <div class="tp-card-catalog"><i class="fas fa-tag"></i> <?php echo $catalog; ?></div>

          <div class="tp-meta">
            <div class="tp-meta-row">
              <i class="fas fa-building"></i>
              <span><strong>الجهة:</strong> <?php echo htmlspecialchars($p->branch_name ?? '—', ENT_QUOTES, 'UTF-8') . $dept; ?></span>
            </div>
            <div class="tp-meta-row">
              <i class="fas fa-calendar-alt"></i>
              <span><strong>الفترة:</strong> <?php echo $formatArabicDate($p->start_date ?? ''); ?> — <?php echo $formatArabicDate($p->end_date ?? ''); ?></span>
            </div>
            <div class="tp-meta-row">
              <i class="fas fa-users"></i>
              <span><strong>المقيّمون:</strong> <?php echo $pc; ?> مشارك</span>
            </div>
          </div>

          <div class="tp-progress">
            <div class="tp-progress-top">
              <span>مدة البرنامج: <?php echo $duration; ?></span>
              <span><?php echo $pct; ?>%</span>
            </div>
            <div class="tp-track"><div class="tp-fill" style="width:<?php echo $pct; ?>%"></div></div>
          </div>

          <div class="tp-card-actions">
            <a class="tp-act" href="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>" aria-label="عرض <?php echo $title; ?>"><i class="fas fa-eye"></i> عرض</a>
            <?php if ($canManage): ?>
              <a class="tp-act" href="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>/edit" aria-label="تعديل <?php echo $title; ?>"><i class="fas fa-pen"></i> تعديل</a>
              <?php if ($pc > 0): ?>
                <button type="button" class="tp-act tp-act-danger is-disabled" disabled title="لا يمكن الحذف: للمشاركين تقييمات"><i class="fas fa-trash-alt"></i> حذف</button>
              <?php else: ?>
                <form method="POST" class="tp-del-form" action="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>/delete" data-confirm="حذف البرنامج «<?php echo $title; ?>»؟ لا يمكن التراجع.">
                  <?php echo csrf_field(); ?>
                  <button type="submit" class="tp-act tp-act-danger" aria-label="حذف <?php echo $title; ?>"><i class="fas fa-trash-alt"></i> حذف</button>
                </form>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

  <?php else: ?>
    <section class="tp-surface tp-table-wrap">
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
                $typeLabel  = $isWorkshop ? 'ورشة' : 'دورة';
                $typeClass  = $isWorkshop ? 'tb-workshop' : 'tb-course';
                $typeIcon   = $isWorkshop ? 'fas fa-trophy' : 'fas fa-book-open';
                [$statusLabel, $statusClass, $statusIcon] = $programStatus($p);
                $pc  = (int)($p->participant_count ?? 0);
                $pid = (int)$p->id;
                $title = htmlspecialchars($p->title, ENT_QUOTES, 'UTF-8');
                $dept  = !empty($p->department_name) ? ' — ' . htmlspecialchars($p->department_name, ENT_QUOTES, 'UTF-8') : '';
              ?>
              <tr>
                <td><?php echo $rowStart + $i; ?></td>
                <td><span class="tp-table-badge <?php echo $typeClass; ?>"><i class="<?php echo $typeIcon; ?>"></i> <?php echo $typeLabel; ?></span></td>
                <td><span class="tp-badge <?php echo $statusClass; ?>"><i class="<?php echo $statusIcon; ?>"></i> <?php echo $statusLabel; ?></span></td>
                <td>
                  <div class="tp-name"><?php echo $title; ?></div>
                  <div class="tp-name-sub"><?php echo htmlspecialchars($p->catalog_name ?? '—', ENT_QUOTES, 'UTF-8'); ?></div>
                </td>
                <td><?php echo htmlspecialchars($p->branch_name ?? '—', ENT_QUOTES, 'UTF-8') . $dept; ?></td>
                <td><?php echo $formatArabicDate($p->start_date ?? ''); ?></td>
                <td><?php echo $formatArabicDate($p->end_date ?? ''); ?></td>
                <td><?php echo $pc; ?></td>
                <td>
                  <div class="tp-row-actions">
                    <a class="tp-act" href="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>" aria-label="عرض <?php echo $title; ?>"><i class="fas fa-eye"></i> عرض</a>
                    <?php if ($canManage): ?>
                      <a class="tp-act" href="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>/edit" aria-label="تعديل <?php echo $title; ?>"><i class="fas fa-pen"></i> تعديل</a>
                      <?php if ($pc > 0): ?>
                        <button type="button" class="tp-act tp-act-danger is-disabled" disabled title="لا يمكن الحذف: للمشاركين تقييمات"><i class="fas fa-trash-alt"></i></button>
                      <?php else: ?>
                        <form method="POST" class="tp-del-form" action="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>/delete" data-confirm="حذف البرنامج «<?php echo $title; ?>»؟ لا يمكن التراجع.">
                          <?php echo csrf_field(); ?>
                          <button type="submit" class="tp-act tp-act-danger" aria-label="حذف <?php echo $title; ?>"><i class="fas fa-trash-alt"></i></button>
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

  <!-- 7) Pagination -->
  <?php if ($pgTotal > 0): ?>
    <div class="tp-pager">
      <div class="tp-pager-info">الصفحة <strong><?php echo $pgPage; ?></strong> من <strong><?php echo $pgPages; ?></strong> · إجمالي <strong><?php echo $pgTotal; ?></strong> نتيجة</div>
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
    confirmButtonColor: '#b45445',
    cancelButtonColor: '#6f807c',
    reverseButtons: true,
    customClass: { popup: 'tp-swal' }
  }).then(function (result) {
    if (result.isConfirmed) { form.submit(); }
  });
});
</script>

<?php require_once APP_ROOT . '/app/Views/layouts/footer.php'; ?>
