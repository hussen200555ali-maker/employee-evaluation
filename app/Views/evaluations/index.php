<?php require_once APP_ROOT . '/app/Views/layouts/header.php';

/* CD-043-EF: كل الفلاتر تبقى في الرابط، لذا بناء الروابط مركزي هنا. */
$efBaseParams = [];
foreach ($filters as $efKey => $efVal) {
    if ($efVal !== '' && $efVal !== null) { $efBaseParams[$efKey] = $efVal; }
}
$efUrl = function ($overrides = [], $resetPage = false) use ($efBaseParams) {
    $p = $efBaseParams;
    foreach ($overrides as $k => $v) {
        if ($v === '' || $v === null) { unset($p[$k]); } else { $p[$k] = $v; }
    }
    if ($resetPage) { $p['page'] = 1; }
    return APP_URL . '/evaluations' . (empty($p) ? '' : '?' . http_build_query($p));
};
$efSortUrl = function ($key) use ($filters, $efUrl) {
    $defaults = [
        'name' => 'ASC', 'count' => 'DESC', 'score' => 'DESC', 'last_date' => 'DESC',
        'branch_name' => 'ASC', 'department_name' => 'ASC', 'position_title' => 'ASC', 'emp_code' => 'ASC',
    ];
    $default = isset($defaults[$key]) ? $defaults[$key] : 'DESC';
    $dir = ($filters['sort'] === $key && $filters['dir'] === $default)
        ? ($default === 'ASC' ? 'DESC' : 'ASC')
        : $default;
    return $efUrl(['sort' => $key, 'dir' => $dir, 'page' => 1]);
};
$efSortIcon = function ($key) use ($filters) {
    if ($filters['sort'] !== $key) { return 'fas fa-sort'; }
    return $filters['dir'] === 'ASC' ? 'fas fa-sort-up' : 'fas fa-sort-down';
};
$efSortActive = function ($key) use ($filters) {
    return ($filters['sort'] === $key) ? ' is-active' : '';
};

$efTypeLabels = [
    'employee' => 'فردي',
    'course'   => 'دورة',
    'workshop' => 'ورشة',
    'skill'    => 'مهاري',
];
// CD-043-EF: قائمة الترتيب حلت محل فلتر الحالة في الواجهة.
$efSortOptions = [
    'last_date:DESC'      => 'الأحدث (آخر تقييم)',
    'last_date:ASC'       => 'الأقدم (آخر تقييم)',
    'name:ASC'            => 'أبجدياً (أ ← ي)',
    'name:DESC'           => 'أبجدياً (ي ← أ)',
    'count:DESC'          => 'الأكثر تقييماً',
    'count:ASC'           => 'الأقل تقييماً',
    'score:DESC'          => 'أعلى متوسط أداء',
    'score:ASC'           => 'أقل متوسط أداء',
    'branch_name:ASC'     => 'حسب الفرع',
    'department_name:ASC' => 'حسب القسم',
    'position_title:ASC'  => 'حسب المنصب',
    'emp_code:ASC'        => 'الرقم الوظيفي',
];
$efSortDefaults = [
    'name' => 'ASC', 'count' => 'DESC', 'score' => 'DESC', 'last_date' => 'DESC',
    'branch_name' => 'ASC', 'department_name' => 'ASC', 'position_title' => 'ASC', 'emp_code' => 'ASC',
];
$efActiveSort = (string)($filters['sort'] ?? '');
$efActiveDir = strtoupper((string)($filters['dir'] ?? ''));
if (isset($efSortDefaults[$efActiveSort])) {
    if ($efActiveDir !== 'ASC' && $efActiveDir !== 'DESC') { $efActiveDir = $efSortDefaults[$efActiveSort]; }
} else {
    $efActiveSort = ''; $efActiveDir = '';
}
$efCurrentSortChoice = $efActiveSort !== '' ? $efActiveSort . ':' . $efActiveDir : 'last_date:DESC';
if (!isset($efSortOptions[$efCurrentSortChoice])) { $efCurrentSortChoice = 'last_date:DESC'; }
$efCoverageLabels = ['has' => 'لديه تقييم', 'none' => 'لا يوجد تقييم'];

$efChips = [];
if ($filters['search'] !== '') {
    $efChips[] = ['label' => 'بحث: ' . $filters['search'], 'url' => $efUrl(['search' => ''], true)];
}
if (!empty($filters['branch_id'])) {
    foreach ($branches as $b) {
        if ((string)$b->id === (string)$filters['branch_id']) {
            $efChips[] = ['label' => 'الفرع: ' . $b->name, 'url' => $efUrl(['branch_id' => '', 'department_id' => ''], true)];
            break;
        }
    }
}
if (!empty($filters['department_id'])) {
    foreach ($departments as $d) {
        if ((string)$d->id === (string)$filters['department_id']) {
            $efChips[] = ['label' => 'القسم: ' . $d->name, 'url' => $efUrl(['department_id' => ''], true)];
            break;
        }
    }
}
if (!empty($filters['type'])) {
    $efChips[] = ['label' => 'النوع: ' . ($efTypeLabels[$filters['type']] ?? $filters['type']), 'url' => $efUrl(['type' => '', 'template_id' => ''], true)];
}
if (!empty($filters['template_id'])) {
    foreach ($templatesWithEvals as $t) {
        if ((string)$t->id === (string)$filters['template_id']) {
            $efChips[] = ['label' => 'القالب: ' . $t->template_name, 'url' => $efUrl(['template_id' => ''], true)];
            break;
        }
    }
}
if ($filters['date_from'] !== '') { $efChips[] = ['label' => 'من: ' . $filters['date_from'], 'url' => $efUrl(['date_from' => ''], true)]; }
if ($filters['date_to'] !== '') { $efChips[] = ['label' => 'إلى: ' . $filters['date_to'], 'url' => $efUrl(['date_to' => ''], true)]; }
if ($efActiveSort !== '') { $efChips[] = ['label' => 'الترتيب: ' . $efSortOptions[$efCurrentSortChoice], 'url' => $efUrl(['sort' => '', 'dir' => ''], true)]; }
if ($filters['score_min'] !== '') { $efChips[] = ['label' => 'درجة من: ' . $filters['score_min'], 'url' => $efUrl(['score_min' => ''], true)]; }
if ($filters['score_max'] !== '') { $efChips[] = ['label' => 'درجة إلى: ' . $filters['score_max'], 'url' => $efUrl(['score_max' => ''], true)]; }
if ($filters['coverage'] !== '') { $efChips[] = ['label' => $efCoverageLabels[$filters['coverage']] ?? $filters['coverage'], 'url' => $efUrl(['coverage' => ''], true)]; }

$efAdvancedActive = ($filters['date_from'] !== '' || $filters['date_to'] !== '' || $efActiveSort !== '' || $filters['score_min'] !== '' || $filters['score_max'] !== '' || $filters['coverage'] !== '');

$efDepartmentsData = [];
foreach ($departments as $d) {
    $efDepartmentsData[] = [
        'id' => (int)$d->id,
        'branch_id' => (int)($d->branch_id ?? 0),
        'name' => (string)$d->name,
    ];
}
$efTemplatesData = [];
foreach ($templatesWithEvals as $t) {
    $efTemplatesData[] = [
        'id' => (int)$t->id,
        'target_type' => (string)$t->target_type,
        'name' => (string)$t->template_name,
        'count' => (int)$t->eval_count,
    ];
}
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap');
:root{--brand:#0d5e52;--deep:#0c2823;--gold:#c8943f;--canvas:#f0f4f8;--card:#fff;--border:#e2e8f0;--muted:#64748b;--text:#1e293b;--shadow-sm:0 2px 8px rgba(15,42,68,.06);--shadow-md:0 8px 24px rgba(15,42,68,.10);--shadow-lg:0 16px 40px rgba(15,42,68,.14);}
*{font-family:'Tajawal',sans-serif;}

.eval-wrap{background:var(--canvas);min-height:100vh;padding:clamp(12px,2vw,24px) 0 clamp(24px,3vw,40px);position:relative;overflow:hidden;}
.eval-wrap::before{content:'';position:fixed;inset:0;pointer-events:none;background:radial-gradient(ellipse at 15% 10%,rgba(13,94,82,.05) 0%,transparent 50%),radial-gradient(ellipse at 85% 90%,rgba(200,148,63,.04) 0%,transparent 50%);z-index:0;}
.eval-container{width:min(96%,1600px);margin:0 auto;padding:0 clamp(8px,1.5vw,20px);position:relative;z-index:1;}

.page-header{background:linear-gradient(135deg,#0c2823 0%,#0d5e52 55%,#115e4b 100%);border-radius:20px;padding:clamp(24px,3vw,36px);color:#fff;position:relative;overflow:hidden;margin-bottom:28px;box-shadow:0 16px 48px rgba(12,40,35,.25),0 2px 8px rgba(0,0,0,.08);border:1px solid rgba(255,255,255,.08);backdrop-filter:blur(12px);}
.page-header::before{content:'';position:absolute;inset:0;background:radial-gradient(circle at 80% 20%,rgba(200,148,63,.12) 0%,transparent 40%),radial-gradient(circle at 20% 80%,rgba(255,255,255,.04) 0%,transparent 40%);pointer-events:none;}
.page-header::after{content:'';position:absolute;bottom:0;left:0;right:0;height:1px;background:linear-gradient(90deg,transparent,rgba(200,148,63,.4),transparent);}
.page-header-row{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;position:relative;z-index:1;}
.page-title{display:flex;align-items:center;gap:14px;margin:0;font-size:clamp(28px,3.5vw,42px);font-weight:900;color:#fff;text-shadow:0 2px 8px rgba(0,0,0,.15);}
.page-title-icon{width:60px;height:60px;border-radius:16px;background:rgba(255,255,255,.12);border:2px solid rgba(200,148,63,.3);display:flex;align-items:center;justify-content:center;color:var(--gold);font-size:24px;flex-shrink:0;box-shadow:0 4px 16px rgba(200,148,63,.2);}
.page-header-stats{display:flex;gap:clamp(16px,2vw,32px);flex-wrap:wrap;margin-top:clamp(12px,1.5vw,20px);position:relative;z-index:1;}
.page-stat{font-size:clamp(12px,1.1vw,14px);color:rgba(255,255,255,.7);display:flex;align-items:center;gap:6px;}
.page-stat i{color:var(--gold);}
.page-stat strong{color:#fff;font-weight:800;}

.btn-excel{display:inline-flex;align-items:center;gap:8px;padding:12px 26px;border-radius:12px;font-size:15px;font-weight:700;text-decoration:none;background:rgba(255,255,255,.12);color:#fff;border:2px solid rgba(255,255,255,.25);backdrop-filter:blur(4px);transition:all .3s cubic-bezier(.4,0,.2,1);position:relative;z-index:1;}
.btn-excel:hover{background:var(--gold);color:#fff;border-color:var(--gold);transform:translateY(-2px);box-shadow:0 6px 20px rgba(200,148,63,.35);}

.filters-card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:clamp(20px,2.5vw,28px);box-shadow:var(--shadow-sm);margin-bottom:18px;}
.filter-row{display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end;}
.filter-group{flex:1;min-width:180px;}
.filter-group label{display:block;font-size:13px;font-weight:700;color:var(--muted);margin-bottom:6px;}
.filter-group input,.filter-group select{width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:10px;font-size:14px;color:var(--text);background:#fff;transition:border-color .2s,box-shadow .2s;outline:none;font-family:'Tajawal',sans-serif;}
.filter-group input:focus,.filter-group select:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(13,94,82,.1);}
.btn-filter{flex-shrink:0;padding:10px 28px;background:var(--brand);color:#fff;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;transition:all .25s;display:inline-flex;align-items:center;gap:6px;font-family:'Tajawal',sans-serif;}
.btn-filter:hover{background:var(--gold);transform:translateY(-1px);box-shadow:0 4px 12px rgba(200,148,63,.3);}

/* CD-043-EF: تحسينات الفلاتر — بادئة ef- فقط. */
.ef-search-wrap{position:relative;flex:1;}
.ef-search-wrap input{padding-left:38px;}
.ef-clear-search{position:absolute;left:9px;top:50%;transform:translateY(-50%);width:24px;height:24px;border:0;border-radius:50%;background:#eef2f7;color:var(--muted);display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:11px;}
.ef-clear-search:hover{background:#dbe4ee;color:var(--text);}
.ef-actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap;}
.ef-advanced-toggle{flex-shrink:0;padding:10px 16px;background:#fff;color:var(--brand);border:1.5px solid var(--brand);border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px;font-family:'Tajawal',sans-serif;transition:all .25s;}
.ef-advanced-toggle:hover,.ef-advanced-toggle[aria-expanded="true"]{background:rgba(13,94,82,.08);}
.ef-reset{flex-shrink:0;padding:10px 16px;border-radius:10px;font-size:14px;font-weight:700;text-decoration:none;color:var(--muted);border:1.5px solid var(--border);background:#fff;display:inline-flex;align-items:center;gap:6px;transition:all .25s;}
.ef-reset:hover{color:var(--brand);border-color:var(--brand);}
.ef-advanced{margin-top:18px;padding-top:18px;border-top:1px dashed var(--border);display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end;}
.ef-chipbar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 16px;}
.ef-chipbar-label{font-size:13px;font-weight:700;color:var(--muted);margin-left:4px;}
.ef-chip{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:999px;background:rgba(13,94,82,.09);color:var(--brand);border:1px solid rgba(13,94,82,.18);font-size:12px;font-weight:700;text-decoration:none;transition:all .2s;}
.ef-chip:hover{background:rgba(13,94,82,.16);transform:translateY(-1px);}
.ef-chip i{font-size:10px;opacity:.7;}
.ef-loading{display:flex;align-items:center;gap:8px;padding:10px 16px;margin-bottom:12px;border-radius:10px;background:rgba(13,94,82,.07);color:var(--brand);font-size:13px;font-weight:700;}
.ef-notice{padding:10px 16px;margin-bottom:12px;border-radius:10px;background:#fff1f0;color:#b42318;border:1px solid #fecaca;font-size:13px;font-weight:700;}
.ef-sort{color:inherit;text-decoration:none;display:inline-flex;align-items:center;gap:4px;}
.ef-sort:hover{color:var(--brand);}
.ef-sort .sort-icon{opacity:.35;font-size:12px;}
.ef-sort.is-active .sort-icon{opacity:1;color:var(--brand);}
.ef-last-date{font-size:13px;color:var(--muted);white-space:nowrap;}
.form-row-tight{gap:12px;}
.form-row-tight .filter-group{min-width:150px;}

.table-card{background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden;box-shadow:var(--shadow-sm);animation:fadeIn .5s ease both;}
.modern-table{width:100%;border-collapse:separate;border-spacing:0;}
.modern-table thead th{background:#e9edf2;color:var(--text);font-size:15px;font-weight:700;padding:16px 18px;border-bottom:2px solid var(--border);text-align:right;position:sticky;top:0;z-index:2;white-space:nowrap;}
.modern-table tbody tr{transition:all .25s ease;}
.modern-table tbody tr:nth-child(even){background:#f8fafb;}
.modern-table tbody tr:nth-child(odd){background:#fff;}
.modern-table tbody tr:hover{background:rgba(13,94,82,.04);box-shadow:inset 3px 0 0 var(--brand);}
.modern-table tbody td{padding:14px 16px;border-bottom:1px solid #f1f5f9;font-size:16px;color:var(--text);vertical-align:middle;height:58px;}
.emp-cell-name{unicode-bidi:plaintext;direction:auto;font-weight:800;font-size:17px;color:var(--text);display:block;}
.emp-cell-pos{unicode-bidi:plaintext;direction:auto;font-size:13px;color:var(--muted);display:block;margin-top:2px;}
.branch-cell,.dept-cell{font-size:14px;color:var(--muted);white-space:nowrap;}
.eval-type-badges{display:inline-flex;flex-wrap:wrap;gap:4px;margin-top:6px;align-items:center;}
.eval-type-badge{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;border:1px solid transparent;white-space:nowrap;line-height:1.5;}
.eval-type-badge.employee{background:#ecfeff;color:#155e75;border-color:#a5f3fc;}
.eval-type-badge.course{background:#eff6ff;color:#1e40af;border-color:#bfdbfe;}
.eval-type-badge.workshop{background:#f5f3ff;color:#5b21b6;border-color:#ddd6fe;}
.eval-type-badge.skill{background:#fff7ed;color:#9a3412;border-color:#fed7aa;}
.count-pill{display:inline-flex;align-items:center;gap:5px;background:rgba(59,130,246,.08);color:#3b82f6;border-radius:20px;padding:5px 14px;font-size:14px;font-weight:800;}
.score-ring-xs{width:44px;height:44px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;position:relative;background:conic-gradient(var(--ring-color,var(--brand)) calc(var(--score)*3.6deg),#eef2f7 0deg);box-shadow:0 2px 8px rgba(13,94,82,.1);transition:transform .3s;}
.score-ring-xs:hover{transform:scale(1.1);}
.score-ring-xs::before{content:'';position:absolute;width:34px;height:34px;background:#fff;border-radius:50%;box-shadow:inset 0 1px 3px rgba(0,0,0,.04);}
.score-ring-xs span{position:relative;font-weight:900;font-size:10px;letter-spacing:-.5px;font-variant-numeric:tabular-nums;white-space:nowrap;}
.na-badge-xs{display:inline-flex;align-items:center;gap:4px;color:#94a3b8;font-size:12px;font-weight:600;}
.na-badge-xs i{font-size:13px;color:#cbd5e1;}
.btn-view-sm{display:inline-flex;align-items:center;gap:5px;padding:8px 16px;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none;background:var(--brand);color:#fff;border:2px solid var(--brand);transition:all .25s cubic-bezier(.4,0,.2,1);white-space:nowrap;}
.btn-view-sm:hover{background:var(--gold);border-color:var(--gold);color:#fff;transform:translateY(-1px);box-shadow:0 4px 10px rgba(200,148,63,.3);}
.empty-state{text-align:center;padding:clamp(40px,6vw,80px) 20px;}
.empty-state i{font-size:52px;color:#cbd5e1;}
.empty-state h4{margin:16px 0 0;font-size:18px;font-weight:700;color:var(--muted);}
.table-footer{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-top:1px solid var(--border);background:#f8fafc;font-size:13px;color:var(--muted);flex-wrap:wrap;gap:12px;}
.pagination-wrap{display:flex;align-items:center;gap:6px;flex-wrap:wrap;}
.page-btn{display:inline-flex;align-items:center;justify-content:center;min-width:42px;height:42px;border-radius:10px;padding:0 14px;font-size:15px;font-weight:700;color:var(--muted);background:#fff;border:1px solid var(--border);cursor:pointer;transition:all .25s cubic-bezier(.4,0,.2,1);text-decoration:none;font-family:'Tajawal',sans-serif;}
.page-btn:hover{background:rgba(13,94,82,.08);color:var(--brand);border-color:var(--brand);transform:translateY(-2px);box-shadow:0 4px 10px rgba(13,94,82,.12);}
.page-btn.active{background:var(--brand);color:#fff;border-color:var(--brand);box-shadow:0 6px 16px rgba(13,94,82,.3);cursor:default;}
.page-btn.arrow{background:#fff;border:1.5px solid var(--brand);color:var(--brand);font-size:16px;}
.page-btn.disabled{opacity:.4;pointer-events:none;cursor:default;}
.page-info{font-size:13px;color:var(--muted);font-weight:600;}
@keyframes fadeIn{from{opacity:0;transform:translateY(8px);}to{opacity:1;transform:none;}}
@media(max-width:900px){
    .table-card{overflow-x:auto;}
    .modern-table{min-width:760px;}
    .filter-row{flex-direction:column;}
    .filter-group{min-width:100%;}
    .page-header-row{flex-direction:column;align-items:flex-start;}
}
</style>

<div class="eval-wrap">
<div class="eval-container">

    <div class="page-header">
        <div class="page-header-row">
            <h2 class="page-title">
                <span class="page-title-icon"><i class="fas fa-folder-open"></i></span>
                ملفات أداء الموظفين
            </h2>
            <?php if (\App\Core\Auth::userHasPermission('evaluations.fill')): ?>
                <a class="btn-excel" href="<?php echo APP_URL; ?>/evaluations/excel/import">
                    <i class="fas fa-file-excel"></i> استيراد وتصدير Excel
                </a>
            <?php endif; ?>
        </div>
        <div class="page-header-stats" id="evalStats">
            <div class="page-stat"><i class="fas fa-users"></i> <strong><?php echo $pagination['totalCount']; ?></strong> موظف</div>
            <div class="page-stat"><i class="fas fa-building"></i> <strong><?php echo count($branches); ?></strong> فرع</div>
            <div class="page-stat"><i class="fas fa-sitemap"></i> <strong><?php echo count($departments); ?></strong> قسم</div>
            <div class="page-stat"><i class="fas fa-clipboard-list"></i> <strong><?php echo $pagination['totalPages']; ?></strong> صفحة</div>
        </div>
    </div>

    <div class="filters-card">
        <form action="<?php echo APP_URL; ?>/evaluations" method="GET" class="filter-row" id="evalFilterForm">
            <div class="filter-group ef-search-wrap">
                <label for="search"><i class="fas fa-search"></i> بحث بالاسم أو الرقم أو المنصب</label>
                <input type="text" id="search" name="search" placeholder="أدخل اسماً أو رقم وظيفي أو منصباً..." value="<?php echo htmlspecialchars($filters['search'], ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                <button type="button" class="ef-clear-search" id="efClearSearch" title="مسح البحث" aria-label="مسح البحث"><i class="fas fa-times"></i></button>
            </div>
            <div class="filter-group">
                <label for="ef_branch_id"><i class="fas fa-building"></i> الفرع</label>
                <select id="ef_branch_id" name="branch_id">
                    <option value="">الكل</option>
                    <?php foreach ($branches as $branch): ?>
                        <option value="<?php echo (int)$branch->id; ?>" <?php echo (string)$filters['branch_id'] === (string)$branch->id ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($branch->name, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="ef_department_id"><i class="fas fa-sitemap"></i> القسم</label>
                <select id="ef_department_id" name="department_id">
                    <option value="">الكل</option>
                    <?php foreach ($departments as $department): ?>
                        <option value="<?php echo (int)$department->id; ?>" data-branch="<?php echo (int)($department->branch_id ?? 0); ?>" <?php echo (string)$filters['department_id'] === (string)$department->id ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($department->name, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="efType"><i class="fas fa-layer-group"></i> نوع التقييم</label>
                <select id="efType" name="type">
                    <option value="">الكل</option>
                    <?php foreach ($efTypeLabels as $key => $label): ?>
                        <option value="<?php echo $key; ?>" <?php echo $filters['type'] === $key ? 'selected' : ''; ?>><?php echo $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="template_id"><i class="fas fa-graduation-cap"></i> قالب التقييم</label>
                <select id="template_id" name="template_id">
                    <option value="">الكل</option>
                    <?php
                    $grouped = [];
                    foreach (($templatesWithEvals ?? []) as $tpl) { $grouped[$tpl->target_type][] = $tpl; }
                    foreach ($grouped as $type => $tpls):
                        $label = $efTypeLabels[$type] ?? $type;
                    ?>
                        <optgroup label="<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>">
                            <?php foreach ($tpls as $tpl): ?>
                                <option value="<?php echo (int)$tpl->id; ?>" data-type="<?php echo htmlspecialchars($tpl->target_type, ENT_QUOTES, 'UTF-8'); ?>" <?php echo (string)$filters['template_id'] === (string)$tpl->id ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($tpl->template_name, ENT_QUOTES, 'UTF-8'); ?> (<?php echo (int)$tpl->eval_count; ?>)
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group" style="flex:0 0 130px;min-width:130px;">
                <label for="per_page"><i class="fas fa-list-ol"></i> لكل صفحة</label>
                <select id="per_page" name="per_page">
                    <?php foreach ([15, 30, 50] as $n): ?>
                        <option value="<?php echo $n; ?>" <?php echo (int)$filters['per_page'] === $n ? 'selected' : ''; ?>><?php echo $n; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="ef-actions">
                <button type="button" class="ef-advanced-toggle" id="efAdvancedToggle" aria-expanded="<?php echo $efAdvancedActive ? 'true' : 'false'; ?>" aria-controls="efAdvancedPanel">
                    <i class="fas fa-sliders-h"></i> فلاتر متقدمة
                </button>
                <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> فلترة</button>
                <a class="ef-reset" href="<?php echo APP_URL; ?>/evaluations" data-ef-nav><i class="fas fa-rotate-left"></i> مسح الكل</a>
            </div>

            <div class="ef-advanced form-row-tight" id="efAdvancedPanel" <?php echo $efAdvancedActive ? '' : 'hidden'; ?>>
                <div class="filter-group">
                    <label for="date_from"><i class="fas fa-calendar-alt"></i> من تاريخ</label>
                    <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($filters['date_from'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="filter-group">
                    <label for="date_to"><i class="fas fa-calendar-alt"></i> إلى تاريخ</label>
                    <input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($filters['date_to'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="filter-group">
                    <label for="efSortChoice"><i class="fas fa-sort"></i> الترتيب</label>
                    <select id="efSortChoice">
                        <?php foreach ($efSortOptions as $value => $label): ?>
                            <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $efCurrentSortChoice === $value ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="sort" id="efSortHidden" value="<?php echo htmlspecialchars($efActiveSort, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="dir" id="efDirHidden" value="<?php echo htmlspecialchars($efActiveDir, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="filter-group">
                    <label for="coverage"><i class="fas fa-clipboard-check"></i> التغطية</label>
                    <select id="coverage" name="coverage">
                        <option value="">الكل</option>
                        <?php foreach ($efCoverageLabels as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $filters['coverage'] === $key ? 'selected' : ''; ?>><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="score_min"><i class="fas fa-chart-line"></i> درجة من</label>
                    <input type="number" step="0.1" id="score_min" name="score_min" placeholder="0" value="<?php echo htmlspecialchars($filters['score_min'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="filter-group">
                    <label for="score_max"><i class="fas fa-chart-line"></i> درجة إلى</label>
                    <input type="number" step="0.1" id="score_max" name="score_max" placeholder="100" value="<?php echo htmlspecialchars($filters['score_max'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>
            </div>
        </form>

        <?php if (!empty($efChips)): ?>
            <div class="ef-chipbar" id="evalActiveChips">
                <span class="ef-chipbar-label">الفلاتر النشطة:</span>
                <?php foreach ($efChips as $chip): ?>
                    <a class="ef-chip" href="<?php echo htmlspecialchars($chip['url'], ENT_QUOTES, 'UTF-8'); ?>" data-ef-nav>
                        <?php echo htmlspecialchars($chip['label'], ENT_QUOTES, 'UTF-8'); ?> <i class="fas fa-times"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="ef-chipbar" id="evalActiveChips"></div>
        <?php endif; ?>
    </div>

    <div id="efLoading" class="ef-loading" hidden><i class="fas fa-spinner fa-spin"></i> جارٍ تحديث النتائج...</div>
    <div id="efNotice" class="ef-notice" hidden></div>

    <div id="eval-directory-results" aria-live="polite">
    <div class="table-card">
        <?php if (empty($employees)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h4>لا توجد بيانات مطابقة للفلاتر الحالية</h4>
                <a href="<?php echo APP_URL; ?>/evaluations" class="ef-reset" style="margin-top:14px;" data-ef-nav>مسح كل الفلاتر</a>
            </div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="modern-table" id="empTable">
                <thead>
                    <tr>
                        <th>
                            <a class="ef-sort<?php echo $efSortActive('name'); ?>" href="<?php echo $efSortUrl('name'); ?>" data-ef-nav>
                                الموظف <i class="fas fa-sort sort-icon <?php echo $efSortIcon('name'); ?>"></i>
                            </a>
                        </th>
                        <th>الفرع</th>
                        <th>القسم</th>
                        <th>
                            <a class="ef-sort<?php echo $efSortActive('count'); ?>" href="<?php echo $efSortUrl('count'); ?>" data-ef-nav>
                                عدد التقييمات <i class="fas fa-sort sort-icon <?php echo $efSortIcon('count'); ?>"></i>
                            </a>
                        </th>
                        <th>
                            <a class="ef-sort<?php echo $efSortActive('score'); ?>" href="<?php echo $efSortUrl('score'); ?>" data-ef-nav>
                                متوسط الأداء <i class="fas fa-sort sort-icon <?php echo $efSortIcon('score'); ?>"></i>
                            </a>
                        </th>
                        <th>
                            <a class="ef-sort<?php echo $efSortActive('last_date'); ?>" href="<?php echo $efSortUrl('last_date'); ?>" data-ef-nav>
                                آخر تقييم <i class="fas fa-sort sort-icon <?php echo $efSortIcon('last_date'); ?>"></i>
                            </a>
                        </th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $employee):
                        $hasScore = isset($employee->average_score) && $employee->evaluations_count > 0;
                        // DIR-UAT-FIXES-ADDITIONAL/A: منزلتان عشريتان (99.75 لا 99.8).
                        $score = $hasScore ? round((float)$employee->average_score, 2) : null;
                        $scoreText = $score !== null ? rtrim(rtrim(number_format($score, 2, '.', ''), '0'), '.') : '';
                        $ringColor = $score !== null ? ($score >= 80 ? 'var(--brand)' : ($score >= 50 ? 'var(--gold)' : '#ef4444')) : '#cbd5e1';
                        $lastDate = !empty($employee->last_evaluation_date) ? date('Y-m-d', strtotime($employee->last_evaluation_date)) : '—';
                    ?>
                    <tr>
                        <td>
                            <span class="emp-cell-name"><?php echo htmlspecialchars($employee->full_name, ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="emp-cell-pos"><?php echo htmlspecialchars($employee->position_title ?? 'غير محدد', ENT_QUOTES, 'UTF-8'); ?> · #<?php echo htmlspecialchars($employee->emp_code, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php
                              $typeMap = ['employee'=>['فردي','fas fa-user','employee'],'course'=>['دورة','fas fa-graduation-cap','course'],'workshop'=>['ورشة','fas fa-chalkboard-teacher','workshop'],'skill'=>['مهاري','fas fa-bullseye','skill']];
                              $rawTypes = array_filter(array_unique(explode(',', (string)($employee->eval_types ?? ''))));
                              if (!empty($rawTypes)): ?>
                                <div class="eval-type-badges">
                                  <?php foreach ($rawTypes as $rt): $m = $typeMap[$rt] ?? null; if(!$m) continue; ?>
                                    <span class="eval-type-badge <?php echo $m[2]; ?>"><i class="<?php echo $m[1]; ?>"></i> <?php echo $m[0]; ?></span>
                                  <?php endforeach; ?>
                                </div>
                              <?php endif; ?>
                        </td>
                        <td class="branch-cell"><?php echo htmlspecialchars($employee->branch_name ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="dept-cell"><?php echo htmlspecialchars($employee->department_name ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <span class="count-pill"><i class="fas fa-clipboard-list"></i> <?php echo (int)$employee->evaluations_count; ?></span>
                        </td>
                        <td>
                            <?php if ($hasScore): ?>
                                <div class="score-ring-xs" style="--score:<?php echo $score; ?>;--ring-color:<?php echo $ringColor; ?>">
                                    <span style="color:<?php echo $ringColor; ?>"><?php echo $scoreText; ?>%</span>
                                </div>
                            <?php else: ?>
                                <span class="na-badge-xs"><i class="fas fa-hourglass-half"></i> لا توجد بيانات</span>
                            <?php endif; ?>
                        </td>
                        <td class="ef-last-date"><?php echo $lastDate; ?></td>
                        <td>
                            <a href="<?php echo APP_URL . '/employees/' . $employee->id . '/evaluations'; ?>" class="btn-view-sm">
                                <i class="fas fa-chart-line"></i> عرض السجل
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="table-footer">
            <span class="page-info">
                عرض <?php echo (($pagination['currentPage'] - 1) * $pagination['perPage']) + 1; ?>–
                <?php echo min($pagination['currentPage'] * $pagination['perPage'], $pagination['totalCount']); ?>
                من <?php echo $pagination['totalCount']; ?> موظف
            </span>
            <?php if ($pagination['totalPages'] > 1): ?>
            <div class="pagination-wrap">
                <?php
                $cp = $pagination['currentPage'];
                $tp = $pagination['totalPages'];
                ?>
                <a href="<?php echo htmlspecialchars($efUrl(['page' => max(1, $cp - 1)]), ENT_QUOTES, 'UTF-8'); ?>" class="page-btn arrow <?php echo $cp <= 1 ? 'disabled' : ''; ?>" data-ef-nav><i class="fas fa-chevron-right"></i></a>
                <?php
                $start = max(1, $cp - 2);
                $end = min($tp, $cp + 2);
                if ($start > 1): ?>
                    <a href="<?php echo htmlspecialchars($efUrl(['page' => 1]), ENT_QUOTES, 'UTF-8'); ?>" class="page-btn" data-ef-nav>1</a>
                    <?php if ($start > 2): ?><span class="page-btn disabled" style="border:none;background:none;min-width:auto;">…</span><?php endif; ?>
                <?php endif;
                for ($i = $start; $i <= $end; $i++): ?>
                    <a href="<?php echo htmlspecialchars($efUrl(['page' => $i]), ENT_QUOTES, 'UTF-8'); ?>" class="page-btn <?php echo $i == $cp ? 'active' : ''; ?>" data-ef-nav><?php echo $i; ?></a>
                <?php endfor;
                if ($end < $tp): ?>
                    <?php if ($end < $tp - 1): ?><span class="page-btn disabled" style="border:none;background:none;min-width:auto;">…</span><?php endif; ?>
                    <a href="<?php echo htmlspecialchars($efUrl(['page' => $tp]), ENT_QUOTES, 'UTF-8'); ?>" class="page-btn" data-ef-nav><?php echo $tp; ?></a>
                <?php endif; ?>
                <a href="<?php echo htmlspecialchars($efUrl(['page' => min($tp, $cp + 1)]), ENT_QUOTES, 'UTF-8'); ?>" class="page-btn arrow <?php echo $cp >= $tp ? 'disabled' : ''; ?>" data-ef-nav><i class="fas fa-chevron-left"></i></a>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    </div>

</div>
</div>

<script type="application/json" id="efDepartmentsData"><?php echo json_encode($efDepartmentsData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
<script type="application/json" id="efTemplatesData"><?php echo json_encode($efTemplatesData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>

<script>
(function(){
  var form=document.getElementById('evalFilterForm');
  if(!form) return;
  var results=document.getElementById('eval-directory-results');
  var stats=document.getElementById('evalStats');
  var chips=document.getElementById('evalActiveChips');
  var loading=document.getElementById('efLoading');
  var notice=document.getElementById('efNotice');
  var advancedBtn=document.getElementById('efAdvancedToggle');
  var advanced=document.getElementById('efAdvancedPanel');

  var deptData=readJson('efDepartmentsData',[]);
  var tplData=readJson('efTemplatesData',[]);
  var typeTargets={
    employee:['employee'],
    course:['employee_in_course','course'],
    workshop:['employee_in_workshop','workshop'],
    skill:['skill']
  };
  var tracked=['search','branch_id','department_id','type','template_id','date_from','date_to','score_min','score_max','coverage','per_page','sort','dir'];
  var controller=null, timer=null, reqId=0;

  function readJson(id,fallback){
    try{var n=document.getElementById(id);return n&&n.textContent?JSON.parse(n.textContent):fallback;}catch(e){return fallback;}
  }
  function esc(s){
    return String(s==null?'':s).replace(/[&<>"']/g,function(c){
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
    });
  }
  function el(name){return form.elements[name]||document.getElementById(name);}
  function submitForm(){
    if(form.requestSubmit){form.requestSubmit();}
    else{form.dispatchEvent(new Event('submit',{bubbles:true,cancelable:true}));}
  }
  function optionExists(select,value){
    for(var i=0;i<select.options.length;i++){if(String(select.options[i].value)===String(value))return true;}
    return false;
  }

  function syncDepartments(keep){
    var dept=el('department_id'), branch=el('branch_id');
    if(!dept||!branch) return;
    var current=dept.value, b=branch.value;
    var html='<option value="">الكل</option>';
    deptData.forEach(function(d){
      if(!b || String(d.branch_id)===String(b)){
        html+='<option value="'+esc(d.id)+'" data-branch="'+esc(d.branch_id)+'">'+esc(d.name)+'</option>';
      }
    });
    dept.innerHTML=html;
    dept.value=(keep && current && optionExists(dept,current))?current:'';
  }

  function syncTemplates(keep){
    var select=el('template_id'), type=el('efType')||el('type');
    if(!select) return;
    var current=select.value;
    var allowed=type&&type.value?typeTargets[type.value]:null;
    var groups={};
    tplData.forEach(function(t){
      if(allowed && allowed.indexOf(t.target_type)===-1) return;
      if(!groups[t.target_type]) groups[t.target_type]=[];
      groups[t.target_type].push(t);
    });
    var labels={employee:'فردي',employee_in_course:'دورة',employee_in_workshop:'ورشة',skill:'مهاري'};
    var html='<option value="">الكل</option>';
    Object.keys(groups).forEach(function(key){
      html+='<optgroup label="'+esc(labels[key]||key)+'">';
      groups[key].forEach(function(t){
        html+='<option value="'+esc(t.id)+'">'+esc(t.name)+' ('+esc(t.count)+')</option>';
      });
      html+='</optgroup>';
    });
    select.innerHTML=html;
    select.value=(keep && current && optionExists(select,current))?current:'';
  }

  function syncSortChoice(params){
    var choice=document.getElementById('efSortChoice');
    if(!choice) return;
    var defaults={name:'ASC',count:'DESC',score:'DESC',last_date:'DESC',branch_name:'ASC',department_name:'ASC',position_title:'ASC',emp_code:'ASC'};
    var s=params.get('sort')||'', d=(params.get('dir')||'').toUpperCase();
    if(defaults[s] && d!=='ASC' && d!=='DESC') d=defaults[s];
    var key=(s&&d)?s+':'+d:'last_date:DESC';
    if(!optionExists(choice,key)) key='last_date:DESC';
    choice.value=key;
    var dh=el('dir');
    if(dh) dh.value=d||'';
  }

  function syncFormFromUrl(url){
    var params=new URLSearchParams(url.search);
    tracked.forEach(function(k){
      var node=el(k);
      if(node) node.value=params.get(k)||'';
    });
    syncSortChoice(params);
    syncDepartments(true);
    syncTemplates(true);
  }

  async function refresh(href,push){
    var url=new URL(href,location.href);
    var id=++reqId;
    if(controller) controller.abort();
    controller=new AbortController();
    var signal=controller.signal;
    if(loading) loading.hidden=false;
    if(notice) notice.hidden=true;
    form.setAttribute('aria-busy','true');
    try{
      var res=await fetch(url.pathname+url.search,{signal:signal,headers:{'X-Requested-With':'XMLHttpRequest'}});
      if(!res.ok) throw new Error('HTTP '+res.status);
      var html=await res.text();
      var doc=new DOMParser().parseFromString(html,'text/html');
      var next=doc.getElementById('eval-directory-results');
      if(!next) throw new Error('missing fragment');
      results.innerHTML=next.innerHTML;
      var nextStats=doc.getElementById('evalStats');
      if(stats&&nextStats) stats.innerHTML=nextStats.innerHTML;
      var nextChips=doc.getElementById('evalActiveChips');
      if(chips&&nextChips) chips.innerHTML=nextChips.innerHTML;
      var dNode=doc.getElementById('efDepartmentsData'), tNode=doc.getElementById('efTemplatesData');
      if(dNode){try{deptData=JSON.parse(dNode.textContent||'[]');}catch(e){}}
      if(tNode){try{tplData=JSON.parse(tNode.textContent||'[]');}catch(e){}}
      syncFormFromUrl(url);
      if(push) history.pushState({ef:1},'',url.pathname+url.search);
    }catch(err){
      if(err && err.name==='AbortError') return;
      if(notice){notice.textContent='تعذر تحديث النتائج، جارٍ إعادة تحميل الصفحة...';notice.hidden=false;}
      window.location.assign(url.pathname+url.search);
    }finally{
      if(id===reqId){
        if(loading) loading.hidden=true;
        form.removeAttribute('aria-busy');
        controller=null;
      }
    }
  }

  form.addEventListener('submit',function(e){
    e.preventDefault();
    clearTimeout(timer);
    var params=new URLSearchParams(new FormData(form));
    refresh(form.action+'?'+params.toString(),true);
  });

  if(el('search')){
    el('search').addEventListener('input',function(){
      clearTimeout(timer);
      timer=setTimeout(submitForm,250);
    });
  }
  if(el('efClearSearch')){
    el('efClearSearch').addEventListener('click',function(){
      if(el('search')) el('search').value='';
      submitForm();
    });
  }
  if(el('branch_id')){
    el('branch_id').addEventListener('change',function(){syncDepartments(false);submitForm();});
  }
  ['department_id','template_id','date_from','date_to','coverage','score_min','score_max','per_page'].forEach(function(name){
    var node=el(name);
    if(node) node.addEventListener('change',submitForm);
  });
  if(document.getElementById('efSortChoice')){
    document.getElementById('efSortChoice').addEventListener('change',function(){
      var parts=this.value.split(':');
      var sh=el('sort'), dh=el('dir');
      if(sh) sh.value=parts[0]||'';
      if(dh) dh.value=parts[1]||'';
      submitForm();
    });
  }
  if(el('efType')){
    el('efType').addEventListener('change',function(){syncTemplates(false);submitForm();});
  }
  if(advancedBtn&&advanced){
    advancedBtn.addEventListener('click',function(){
      var open=advanced.hidden;
      advanced.hidden=!open;
      advancedBtn.setAttribute('aria-expanded',open?'true':'false');
    });
  }

  document.addEventListener('click',function(e){
    var a=e.target&&e.target.closest?e.target.closest('a[data-ef-nav]'):null;
    if(!a) return;
    e.preventDefault();
    clearTimeout(timer);
    refresh(a.href,true);
  });
  window.addEventListener('popstate',function(){syncFormFromUrl(new URL(location.href));refresh(location.href,false);});

  syncDepartments(true);
  syncTemplates(true);
})();
</script>

<?php require_once APP_ROOT . '/app/Views/layouts/footer.php'; ?>
