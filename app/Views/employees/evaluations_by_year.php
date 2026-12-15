<?php require_once APP_ROOT . '/app/Views/layouts/header.php'; ?>
<?php
// CD-040.6: Evaluation type classification depends EXCLUSIVELY on form_templates.target_type.
$sampleDate = !empty($evaluations) ? $evaluations[0]->evaluation_date : $year . '-06-15';
$hijriData = convertToHijri($sampleDate);
$hijriYear = $hijriData ? $hijriData->year : '';
$scores = array_filter(array_column($evaluations, 'final_score'), fn($v)=> is_numeric($v));
$avg = count($scores) > 0 ? round(array_sum($scores)/count($scores),2) : null;
$maxScore = $scores ? max($scores) : null;
$minScore = $scores ? min($scores) : null;

$typeTabs = [
    'all'                  => ['الكل', 'fas fa-layer-group'],
    'employee'             => ['فردي', 'fas fa-user'],
    'employee_in_course'   => ['دورة', 'fas fa-graduation-cap'],
    'employee_in_workshop' => ['ورشة', 'fas fa-chalkboard-teacher'],
    'skill'                => ['مهاري', 'fas fa-bullseye'],
];
$typeCounts = ['all' => count($evaluations)];
$templateOptions = [];
$monthsPresent = [];
$statusCounts = ['all' => count($evaluations), 'completed' => 0, 'draft' => 0, 'other' => 0];
foreach ($evaluations as $ev) {
    $tk = $ev->target_type ?? 'employee';
    $typeCounts[$tk] = ($typeCounts[$tk] ?? 0) + 1;
    $tid = (string)($ev->template_id ?? 0);
    $tname = trim((string)($ev->template_name ?? 'نموذج'));
    $templateOptions[$tid] = $tname;
    $m = date('m', strtotime($ev->evaluation_date));
    $monthsPresent[$m] = $m;
    $st = (string)($ev->status ?? '');
    if ($st === 'completed') $statusCounts['completed']++; elseif ($st === 'draft') $statusCounts['draft']++; else $statusCounts['other']++;
}
ksort($monthsPresent);
natcasesort($templateOptions);
$monthNames = ['01'=>'يناير','02'=>'فبراير','03'=>'مارس','04'=>'أبريل','05'=>'مايو','06'=>'يونيو','07'=>'يوليو','08'=>'أغسطس','09'=>'سبتمبر','10'=>'أكتوبر','11'=>'نوفمبر','12'=>'ديسمبر'];
?>
<style>
@import url('https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap');
:root{ --brand:#0d5e52; --brand-deep:#0c2823; --navy:#0c2823; --gold:#c8943f; --gold-light:#fef3c7; --bg:#f4f7f5; --canvas:#f4f7f5; --card:#fff; --border:#dce7e2; --line:#dce7e2; --muted:#4e625d; --text:#16302b; --ink:#16302b; --shadow-sm:0 2px 8px rgba(15,42,68,.06); --shadow-md:0 8px 24px rgba(15,42,68,.10); --shadow-lg:0 16px 40px rgba(15,42,68,.14);}
*{font-family:'Tajawal',sans-serif;}
.year-wrap{ background:var(--canvas); min-height:100vh; padding: clamp(10px, 1.6vw, 18px) 0 clamp(20px, 3vw, 32px); position:relative; overflow:hidden; font-size:clamp(11px,0.85vw,13px);}
.year-wrap::before{ content:''; position:fixed; inset:0; pointer-events:none; background: radial-gradient(ellipse at 20% 10%, rgba(13,94,82,.04) 0%, transparent 50%), radial-gradient(ellipse at 90% 90%, rgba(200,148,63,.04) 0%, transparent 50%); z-index:0;}
.year-container{ width:min(98%, 1520px); margin:0 auto; padding:0 clamp(8px, 1.2vw, 14px); position:relative; z-index:1;}
.top-head{ background:linear-gradient(135deg, #0c2823 0%, #0d5e52 55%, #115e4b 100%); border-radius:16px; padding:16px 20px; color:#fff !important; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; box-shadow:0 10px 32px rgba(12,40,35,.22); border:1px solid rgba(255,255,255,.10); position:relative; overflow:hidden;}
.top-head::after{ content:''; position:absolute; bottom:0; left:0; right:0; height:1px; background:linear-gradient(90deg, transparent, rgba(200,148,63,.4), transparent);}
.top-head h2{ margin:0; font-size:clamp(15px,1.4vw,18px); font-weight:800; display:flex; align-items:center; gap:8px; color:#fff !important;}
.top-head h2 *{ color:#fff !important;}
.top-head h2 i{ color:var(--gold) !important; background:rgba(255,255,255,.14); width:32px; height:32px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-size:14px;}
.top-head .meta{ font-size:12.5px; color:#e2e8f0 !important; display:flex; align-items:center; gap:8px; flex-wrap:wrap;}
.top-head .meta *{ color:#e2e8f0 !important;} .top-head .meta i{ color:var(--gold) !important;}
.top-head .hijri{ background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.22); border-radius:20px; padding:4px 10px; font-size:11.5px; color:#fff !important;}
.employee-brief{ background:var(--card); border:1px solid var(--border); border-radius:14px; padding:14px 16px; display:flex; align-items:center; gap:14px; margin:14px 0 14px; box-shadow:var(--shadow-sm);}
.avatar{ width:46px; height:46px; border-radius:50%; background:linear-gradient(135deg, var(--brand), #2a4a6b); color:#fff; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:18px; flex-shrink:0;}
.emp-info h3{ margin:0; font-size:14px; font-weight:800; color:var(--text);} .emp-info p{ margin:2px 0 0; font-size:12px; color:var(--muted);}
.btn-sm-ui{ padding:7px 12px; font-size:11px; border-radius:9px; font-weight:700; border:1px solid var(--border); text-decoration:none; display:inline-flex; align-items:center; gap:5px; background:#fff; color:var(--brand); cursor:pointer;}
.btn-sm-ui:hover{ background:var(--brand); color:#fff; border-color:var(--brand);}
.section-toggle{ margin-right:auto; }
.panel-card{ background:var(--card); border:1px solid var(--border); border-radius:14px; box-shadow:var(--shadow-sm); }
.analytics-panel{ margin-bottom:14px; overflow:hidden; }
.analytics-head{ padding:12px 14px; display:flex; align-items:center; justify-content:space-between; gap:10px; border-bottom:1px solid var(--border); background:#fbfdfc; }
.analytics-head h4{ margin:0; font-size:13px; font-weight:800; color:var(--text); display:flex; align-items:center; gap:8px; }
.analytics-head h4 i{ color:var(--brand); }
.analytics-body{ padding:14px; }
.analytics-collapsed .analytics-body{ display:none; }
.analytics-collapsed .analytics-head{ border-bottom:none; }
.main-content-grid{ display:grid; grid-template-columns:58% 42%; gap:16px; align-items:start; }
.charts-column{ min-width:0; display:flex; flex-direction:column; gap:14px;}
.records-column{ min-width:0; display:flex; flex-direction:column; gap:12px;}
.kpi-grid{ display:grid; grid-template-columns:repeat(4, minmax(120px,1fr)); gap:10px; margin-bottom:0;}
.kpi-card{ background:var(--card); border:1px solid var(--border); border-radius:14px; padding:14px 12px; text-align:center; box-shadow:var(--shadow-sm); position:relative; overflow:hidden;}
.kpi-card::before{ content:''; position:absolute; top:0; left:0; right:0; height:3px; background:var(--brand);} .kpi-card.gold::before{ background:linear-gradient(90deg, var(--gold), #e8b86a);}
.kpi-card .kpi-icon{ width:38px; height:38px; border-radius:50%; background:linear-gradient(135deg,#e6f0ed,#d1e7dd); color:var(--brand); display:flex; align-items:center; justify-content:center; margin:0 auto 8px; font-size:14px;}
.kpi-card.gold .kpi-icon{ background:linear-gradient(135deg,#fef3c7,#fde68a); color:#92400e;}
.kpi-card .kpi-val{ font-size:22px; font-weight:800; color:var(--brand); line-height:1;} .kpi-card .kpi-lbl{ font-size:11px; font-weight:700; color:var(--muted); margin-top:5px;} .kpi-card .kpi-sub{ font-size:10px; color:#94a3b8; margin-top:3px;}
.chart-card,.unified-chart{ background:var(--card); border-radius:14px; padding:14px; box-shadow:var(--shadow-sm); border:1px solid var(--border); }
.chart-card h4,.unified-chart h4{ margin:0 0 12px; font-size:13px; font-weight:800; color:var(--text); display:flex; align-items:center; gap:8px;}
.chart-card h4 i,.unified-chart h4 i{ color:var(--brand); background:#e6f0ed; width:28px; height:28px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-size:12px;}
.chart-hint,.unified-chart .hint{ font-size:10.5px; color:var(--muted); text-align:center; margin-top:8px; display:flex; align-items:center; justify-content:center; gap:5px;}
/* Toolbar */
.toolbar{ padding:12px; border:1px solid var(--border); border-radius:14px; background:#fff; box-shadow:var(--shadow-sm); position:sticky; top:8px; z-index:5; }
.toolbar-top{ display:flex; gap:10px; align-items:center; justify-content:space-between; flex-wrap:wrap; margin-bottom:10px; }
.toolbar-title{ font-size:13px; font-weight:800; color:var(--text); display:flex; align-items:center; gap:8px; }
.toolbar-title i{ color:var(--brand); }
.results-pill{ background:#f0faf7; color:var(--brand); border:1px solid #cfe7df; padding:5px 10px; border-radius:999px; font-size:11px; font-weight:800; }
.toolbar-grid{ display:grid; grid-template-columns: minmax(180px,2fr) repeat(5, minmax(110px,1fr)); gap:8px; align-items:end; }
.field label{ display:block; font-size:10.5px; font-weight:700; color:var(--muted); margin-bottom:4px; }
.field input,.field select{ width:100%; border:1px solid #d6e3dd; background:#fbfdfc; color:var(--text); border-radius:10px; padding:9px 10px; font-size:12px; outline:none; min-height:38px; }
.field input:focus,.field select:focus{ border-color:#7fb5a7; box-shadow:0 0 0 3px rgba(13,94,82,.08); background:#fff; }
.toolbar-actions{ display:flex; gap:8px; align-items:center; justify-content:space-between; margin-top:10px; flex-wrap:wrap; }
.view-toggle{ display:inline-flex; border:1px solid #d6e3dd; border-radius:10px; overflow:hidden; background:#f8fbfa; }
.view-btn{ border:none; background:transparent; padding:8px 12px; font-size:11px; font-weight:700; color:var(--muted); cursor:pointer; display:inline-flex; gap:6px; align-items:center; }
.view-btn.active{ background:var(--brand); color:#fff; }
.btn-clear{ border:1px solid #e5e7eb; background:#fff; color:#475569; padding:8px 12px; border-radius:10px; font-size:11px; font-weight:700; cursor:pointer; }
.btn-clear:hover{ border-color:#fca5a5; color:#b91c1c; background:#fff7f7; }
.eval-type-tabs{ display:flex; gap:8px; flex-wrap:wrap; margin:0; }
.eval-type-tab{ padding:6px 12px; border-radius:999px; border:1.5px solid var(--border); background:#fff; font-size:11px; font-weight:700; color:var(--text); cursor:pointer; transition:all .2s; }
.eval-type-tab:hover{ border-color:var(--brand); color:var(--brand); }
.eval-type-tab.active{ background:var(--brand); border-color:var(--brand); color:#fff; box-shadow:0 2px 8px rgba(13,94,82,.2); }
.eval-type-tab .cnt{ font-size:10px; opacity:.85; margin-right:2px; }
.eval-grid{ display:grid; grid-template-columns:repeat(auto-fill, minmax(240px, 1fr)); gap:10px;}
.eval-card{ background:var(--card); border:1px solid var(--border); border-radius:12px; overflow:hidden; box-shadow:var(--shadow-sm); transition:all .2s ease; display:flex; flex-direction:column; position:relative;}
.eval-card:hover{ transform:translateY(-2px); box-shadow:var(--shadow-md); border-color:#cbdde0;}
.eval-card-head{ background:#f8fafc; padding:9px 10px; display:flex; justify-content:space-between; align-items:flex-start; gap:8px; border-bottom:1px solid var(--border);}
.eval-card-head h5{ margin:0; font-size:12px; font-weight:800; color:var(--text); line-height:1.45; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; min-height:2.9em;}
.eval-card-head .date-badge{ background:var(--brand); color:#fff; border-radius:20px; padding:3px 8px; font-size:10px; font-weight:700; white-space:nowrap; flex-shrink:0;}
.eval-card-body{ padding:10px; text-align:center; flex:1; display:flex; flex-direction:column; gap:7px;}
.score-row{ display:flex; align-items:center; gap:10px; justify-content:center; }
.score-ring{ width:62px; height:62px; border-radius:50%; margin:0; display:flex; align-items:center; justify-content:center; position:relative; background: conic-gradient(var(--brand) calc(var(--score)*3.6deg), #eef2f7 0deg); flex-shrink:0;}
.score-ring::before{ content:''; position:absolute; width:48px; height:48px; background:#fff; border-radius:50%; }
.score-ring span{ position:relative; font-weight:800; font-size:15px; color:var(--brand); }
.score-meta{ text-align:right; min-width:0; }
.grade-chip{ display:inline-flex; align-items:center; padding:3px 8px; border-radius:999px; font-size:10px; font-weight:800; background:#f0faf7; color:var(--brand); border:1px solid #d6ebe5; margin-bottom:4px; }
.progress{ height:5px; background:#e2e8f0; border-radius:20px; overflow:hidden; width:100%;}
.progress-bar{ height:100%; border-radius:20px; background:linear-gradient(90deg, var(--brand), #3b82f6);}
.eval-meta{ font-size:10.5px; color:var(--muted); display:flex; align-items:center; justify-content:center; gap:4px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;}
.eval-meta-row{ display:flex; align-items:center; justify-content:space-between; gap:8px; }
.eval-card-foot{ padding:8px 10px; background:#f8fafc; border-top:1px solid var(--border); display:flex; justify-content:flex-start; gap:6px; flex-wrap:wrap;}
.btn-act{ padding:5px 8px; font-size:10.5px; border-radius:8px; font-weight:700; border:1px solid; text-decoration:none; display:inline-flex; align-items:center; gap:4px; background:#fff; cursor:pointer; line-height:1.2;}
.btn-act.view{ color:var(--brand); border-color:#cfe0db;} .btn-act.view:hover{ background:var(--brand); color:#fff; }
.btn-act.edit{ color:#475569; border-color:#dbe3ea; } .btn-act.complete{ color:#065f46; background:#ecfdf5; border-color:#a7f3d0; }
.btn-act.del{ color:#991b1b; border-color:#fecaca; }
.eval-type-badge{ display:inline-flex; align-items:center; gap:4px; padding:3px 8px; border-radius:999px; font-size:10px; font-weight:800; border:1px solid; white-space:nowrap; }
.eval-type-annual{ background:#ecfdf5; color:#065f46; border-color:#a7f3d0; }
.eval-type-course{ background:#eff6ff; color:#1e40af; border-color:#bfdbfe; }
.eval-type-workshop{ background:#f5f3ff; color:#5b21b6; border-color:#ddd6fe; }
.eval-type-skill{ background:#fff7ed; color:#9a3412; border-color:#fed7aa; }
.program-link{ font-size:10px; font-weight:700; color:var(--brand); text-decoration:none; }
.program-link:hover{ text-decoration:underline; }
.meta-line{ padding:0 10px; margin-top:8px; display:flex; align-items:center; gap:6px; flex-wrap:wrap; min-height:22px;}
/* List view */
.eval-list{ display:none; background:#fff; border:1px solid var(--border); border-radius:14px; overflow:hidden; box-shadow:var(--shadow-sm); }
.eval-list table{ width:100%; border-collapse:separate; border-spacing:0; font-size:11.5px; }
.eval-list th{ background:#f6faf8; color:#35524c; font-weight:800; text-align:right; padding:10px 10px; border-bottom:1px solid var(--border); position:sticky; top:0; white-space:nowrap; }
.eval-list td{ padding:9px 10px; border-bottom:1px solid #edf2f0; vertical-align:middle; color:var(--text); }
.eval-list tr:hover td{ background:#fbfefd; }
.eval-list .col-score{ font-weight:800; color:var(--brand); white-space:nowrap; }
.eval-list .col-date{ white-space:nowrap; direction:ltr; text-align:right; }
.eval-list .col-actions{ white-space:nowrap; }
.eval-list .actions-wrap{ display:flex; gap:6px; flex-wrap:wrap; }
.eval-list .name-cell{ min-width:220px; }
.eval-list .name-main{ font-weight:700; line-height:1.5; }
.eval-list .name-sub{ color:var(--muted); font-size:10px; margin-top:2px; }
.view-list .eval-grid{ display:none; }
.view-list .eval-list{ display:block; }
.no-results{ display:none; padding:28px 16px; text-align:center; background:#fff; border:1px dashed #cbd5e1; border-radius:14px; color:var(--muted); }
.no-results i{ font-size:28px; color:#cbd5e1; display:block; margin-bottom:8px; }
@media(max-width:1200px){ .main-content-grid{grid-template-columns:1fr;} .toolbar-grid{grid-template-columns:repeat(3,minmax(140px,1fr));} }
@media(max-width:900px){ .kpi-grid{grid-template-columns:repeat(2,1fr);} .toolbar-grid{grid-template-columns:repeat(2,minmax(140px,1fr));} .toolbar{ position:static; } .eval-list{ overflow:auto; } }
@media(max-width:640px){ .kpi-grid,.toolbar-grid{grid-template-columns:1fr;} .top-head{flex-direction:column; text-align:center;} .employee-brief{flex-wrap:wrap;} .section-toggle{margin-right:0;} .score-row{justify-content:flex-start;} }
</style>

<div class="year-wrap">
<div class="year-container">
  <div class="top-head">
    <h2><i class="fas fa-chart-line"></i> تقييمات عام <?php echo $year; ?> م <?php if($hijriYear) echo "/ $hijriYear هـ"; ?></h2>
    <div class="meta">
      <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($employee->full_name); ?></span>
      <span class="hijri"><?php echo $hijriData ? htmlspecialchars($hijriData->full_date) : ''; ?></span>
    </div>
  </div>

  <div class="employee-brief">
    <div class="avatar"><?php echo mb_substr($employee->full_name,0,1,'UTF-8'); ?></div>
    <div class="emp-info" style="flex:1;">
      <h3><?php echo htmlspecialchars($employee->full_name); ?> <span style="font-weight:400; color:#94a3b8; font-size:12px;">#<?php echo htmlspecialchars($employee->emp_code); ?></span></h3>
      <p><?php echo htmlspecialchars($employee->position_title ?? '—'); ?> · <?php echo htmlspecialchars($employee->branch_name ?? ''); ?> · <?php echo htmlspecialchars($employee->department_name ?? ''); ?></p>
    </div>
    <a href="<?php echo APP_URL . '/employees/' . $employee->id . '/evaluations'; ?>" class="btn-sm-ui"><i class="fas fa-arrow-right"></i> السجل السنوي</a>
  </div>
  <?php if(empty($evaluations)): ?>
    <div class="panel-card" style="padding:28px; text-align:center;">
      <i class="fas fa-inbox" style="font-size:30px; color:#cbd5e1;"></i>
      <p style="margin:10px 0 0; color:var(--muted); font-size:13px;">لا توجد تقييمات في هذا العام</p>
    </div>
  <?php else: ?>

  <div class="panel-card analytics-panel" id="analyticsPanel">
    <div class="analytics-head">
      <h4><i class="fas fa-chart-pie"></i> ملخص وتحليلات السنة</h4>
      <button type="button" class="btn-sm-ui section-toggle" id="toggleAnalyticsBtn"><i class="fas fa-eye-slash"></i> إخفاء التحليلات</button>
    </div>
    <div class="analytics-body">
      <div class="main-content-grid">
        <div class="charts-column">
          <div class="kpi-grid">
            <div class="kpi-card">
              <div class="kpi-icon"><i class="fas fa-star"></i></div>
              <div class="kpi-val"><?php echo $avg!==null ? $avg.'%' : '—'; ?></div>
              <div class="kpi-lbl">متوسط الأداء</div>
              <div class="kpi-sub">من <?php echo count($evaluations); ?> تقييمات</div>
            </div>
            <div class="kpi-card gold">
              <div class="kpi-icon"><i class="fas fa-trophy"></i></div>
              <div class="kpi-val" style="color:#92400e;"><?php echo $maxScore!==null ? $maxScore.'%' : '—'; ?></div>
              <div class="kpi-lbl">أعلى درجة</div>
              <div class="kpi-sub">أفضل نتيجة</div>
            </div>
            <div class="kpi-card">
              <div class="kpi-icon"><i class="fas fa-building"></i></div>
              <div class="kpi-val"><?php echo isset($comparisonStats->department_average) && $comparisonStats->department_average!==null ? round($comparisonStats->department_average,2).'%' : '—'; ?></div>
              <div class="kpi-lbl">متوسط القسم</div>
              <div class="kpi-sub">مقارنة</div>
            </div>
            <div class="kpi-card">
              <div class="kpi-icon"><i class="fas fa-globe"></i></div>
              <div class="kpi-val"><?php echo isset($comparisonStats->company_average) && $comparisonStats->company_average!==null ? round($comparisonStats->company_average,2).'%' : '—'; ?></div>
              <div class="kpi-lbl">متوسط الشركة</div>
              <div class="kpi-sub">عام <?php echo $year; ?></div>
            </div>
          </div>

          <div class="chart-card">
            <h4><i class="fas fa-bullseye"></i> خريطة الكفاءات</h4>
            <div style="height:260px; position:relative;"><canvas id="radarChart"></canvas></div>
            <div class="chart-hint"><i class="fas fa-info-circle"></i> كل محور = متوسط معيار</div>
          </div>

          <div class="unified-chart">
            <h4><i class="fas fa-chart-area"></i> تطور الأداء عبر التقييمات</h4>
            <?php if(count($evaluations) === 1): ?>
              <div style="background:#f0faf7; border:1px solid #d1e7dd; border-radius:10px; padding:10px 12px; margin-bottom:12px; display:flex; align-items:center; gap:10px; font-size:12px; color:var(--text);">
                <i class="fas fa-lightbulb" style="color:var(--gold); font-size:14px;"></i>
                <span>تقييم واحد فقط في <?php echo $year; ?> — أضف تقييمات أخرى لرؤية خط التطور.</span>
              </div>
            <?php endif; ?>
            <div style="height:280px; position:relative;"><canvas id="unifiedChart"></canvas></div>
            <div class="hint"><i class="fas fa-info-circle"></i> مرر على النقاط للتفاصيل</div>
          </div>
        </div>

        <div class="panel-card" style="padding:14px; align-self:stretch;">
          <div style="font-size:13px; font-weight:800; color:var(--text); margin-bottom:10px; display:flex; align-items:center; gap:8px;"><i class="fas fa-filter" style="color:var(--brand);"></i> ملخص سريع</div>
          <div style="display:grid; gap:8px; font-size:12px;">
            <div style="display:flex; justify-content:space-between; padding:8px 10px; background:#f8fbfa; border-radius:10px;"><span style="color:var(--muted);">إجمالي التقييمات</span><strong id="statTotal"><?php echo count($evaluations); ?></strong></div>
            <div style="display:flex; justify-content:space-between; padding:8px 10px; background:#f8fbfa; border-radius:10px;"><span style="color:var(--muted);">المكتملة</span><strong><?php echo $statusCounts['completed']; ?></strong></div>
            <div style="display:flex; justify-content:space-between; padding:8px 10px; background:#f8fbfa; border-radius:10px;"><span style="color:var(--muted);">مسودات/غير مكتملة</span><strong><?php echo $statusCounts['draft'] + $statusCounts['other']; ?></strong></div>
            <div style="display:flex; justify-content:space-between; padding:8px 10px; background:#f8fbfa; border-radius:10px;"><span style="color:var(--muted);">أقل درجة</span><strong><?php echo $minScore!==null ? $minScore.'%' : '—'; ?></strong></div>
            <div style="display:flex; justify-content:space-between; padding:8px 10px; background:#f8fbfa; border-radius:10px;"><span style="color:var(--muted);">متوسط النتائج الظاهرة</span><strong id="visibleAvg"><?php echo $avg!==null ? $avg.'%' : '—'; ?></strong></div>
          </div>
          <div style="margin-top:12px; padding-top:12px; border-top:1px dashed var(--border); font-size:11px; color:var(--muted); line-height:1.8;">
            <i class="fas fa-lightbulb" style="color:var(--gold);"></i>
            استخدم البحث والفلاتر أدناه للوصول السريع لأي استمارة. يمكنك التبديل بين العرض الشبكي والجدول لرؤية أكبر عدد من التقييمات.
          </div>
        </div>
      </div>
    </div>
  </div>

<  <div class="toolbar" id="evalToolbar">
    <div class="toolbar-top">
      <div class="toolbar-title"><i class="fas fa-sliders-h"></i> استعراض التقييمات <span class="results-pill" id="resultsCount">عرض <?php echo count($evaluations); ?> من <?php echo count($evaluations); ?></span></div>
      <div class="view-toggle" aria-label="تبديل العرض">
        <button type="button" class="view-btn active" id="viewGridBtn" data-view="grid"><i class="fas fa-th-large"></i> شبكة</button>
        <button type="button" class="view-btn" id="viewListBtn" data-view="list"><i class="fas fa-list"></i> قائمة</button>
      </div>
    </div>

    <div class="toolbar-grid">
      <div class="field" style="grid-column: span 1;">
        <label for="filterSearch"><i class="fas fa-search"></i> بحث (القالب / المقيّم)</label>
        <input type="text" id="filterSearch" placeholder="ابحث باسم الاستمارة أو المقيّم..." autocomplete="off">
      </div>
      <div class="field">
        <label for="filterTemplate">القالب</label>
        <select id="filterTemplate">
          <option value="all">كل القوالب</option>
          <?php foreach($templateOptions as $tid => $tname): ?>
            <option value="<?php echo htmlspecialchars((string)$tid); ?>"><?php echo htmlspecialchars($tname); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="filterMonth">الشهر</label>
        <select id="filterMonth">
          <option value="all">كل الشهور</option>
          <?php foreach($monthsPresent as $m): ?>
            <option value="<?php echo $m; ?>"><?php echo $monthNames[$m] ?? $m; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="filterStatus">الحالة</label>
        <select id="filterStatus">
          <option value="all">كل الحالات</option>
          <option value="completed">مكتمل</option>
          <option value="draft">مسودة/غير مكتمل</option>
        </select>
      </div>
      <div class="field">
        <label for="filterScore">الدرجة</label>
        <select id="filterScore">
          <option value="all">كل الدرجات</option>
          <option value="90plus">90% فأعلى</option>
          <option value="80-89">80% - 89%</option>
          <option value="70-79">70% - 79%</option>
          <option value="lt70">أقل من 70%</option>
        </select>
      </div>
      <div class="field">
        <label for="sortBy">الترتيب</label>
        <select id="sortBy">
          <option value="date_desc">الأحدث أولاً</option>
          <option value="date_asc">الأقدم أولاً</option>
          <option value="score_desc">الأعلى درجة</option>
          <option value="score_asc">الأقل درجة</option>
          <option value="template_asc">اسم القالب (أ-ي)</option>
        </select>
      </div>
    </div>

    <div class="toolbar-actions">
      <div class="eval-type-tabs" role="tablist" aria-label="تصفية حسب نوع التقييم">
        <?php foreach ($typeTabs as $k => $t): if (!empty($typeCounts[$k]) || $k === 'all'): ?>
          <button type="button" class="eval-type-tab<?php echo $k === 'all' ? ' active' : ''; ?>" data-filter="<?php echo $k; ?>" onclick="setTypeFilter('<?php echo $k; ?>', this)"><i class="<?php echo $t[1]; ?>"></i> <?php echo $t[0]; ?> <span class="cnt"><?php echo $typeCounts[$k] ?? 0; ?></span></button>
        <?php endif; endforeach; ?>
      </div>
<      <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        <span style="font-size:11px; color:var(--muted);" id="activeFiltersHint">لا توجد فلاتر مفعّلة</span>
        <button type="button" class="btn-clear" id="clearFiltersBtn"><i class="fas fa-undo"></i> مسح الفلاتر</button>
      </div>
    </div>
  </div>
  <div id="recordsContainer" class="view-grid" style="display:flex; flex-direction:column; gap:10px;">
    <div class="eval-grid" id="evalGrid">
      <?php foreach($evaluations as $eval): ?>
        <?php
          $score = is_numeric($eval->final_score) ? (float)$eval->final_score : 0;
          $scoreClamped = max(0,min(100,$score));
          $hijri = convertToHijri($eval->evaluation_date);
          $targetKey = $eval->target_type ?? 'employee';
          $typeMap = [
            'employee'             => ['فردي', 'eval-type-annual', 'fas fa-user'],
            'employee_in_course'   => ['دورة', 'eval-type-course', 'fas fa-graduation-cap'],
            'employee_in_workshop' => ['ورشة', 'eval-type-workshop', 'fas fa-chalkboard-teacher'],
            'skill'                => ['مهاري', 'eval-type-skill', 'fas fa-bullseye'],
          ];
          $ti = $typeMap[$targetKey] ?? ['أخرى', 'eval-type-annual', 'fas fa-layer-group'];
          $status = (string)($eval->status ?? '');
          $statusLabel = $status === 'completed' ? 'مكتمل' : ($status === 'draft' ? 'مسودة' : ($status ?: '—'));
          $searchBlob = mb_strtolower(trim(($eval->template_name ?? '') . ' ' . ($eval->evaluator_name ?? '') . ' ' . ($eval->employee_name ?? '')), 'UTF-8');
          $dateTs = strtotime((string)$eval->evaluation_date) ?: 0;
          $month = date('m', $dateTs ?: time());
          $templateId = (string)($eval->template_id ?? 0);
        ?>
        <div class="eval-card eval-item"
             data-eval-id="<?php echo (int)$eval->id; ?>"
             data-template-id="<?php echo htmlspecialchars($templateId); ?>"
             data-template="<?php echo htmlspecialchars($eval->template_name ?? ''); ?>"
             data-evaluator="<?php echo htmlspecialchars($eval->evaluator_name ?? ''); ?>"
             data-eval-type="<?php echo htmlspecialchars($targetKey); ?>"
             data-status="<?php echo htmlspecialchars($status); ?>"
             data-month="<?php echo htmlspecialchars($month); ?>"
             data-score="<?php echo htmlspecialchars((string)$score); ?>"
             data-date-ts="<?php echo (int)$dateTs; ?>"
             data-search="<?php echo htmlspecialchars($searchBlob); ?>">
          <div class="eval-card-head">
            <h5 title="<?php echo htmlspecialchars($eval->template_name ?? ''); ?>"><?php echo htmlspecialchars($eval->template_name ?? ''); ?></h5>
            <span class="date-badge" dir="ltr"><?php echo date('Y/m/d', strtotime($eval->evaluation_date)); ?></span>
          </div>

          <div class="meta-line">
            <span class="eval-type-badge <?php echo $ti[1]; ?>"><i class="<?php echo $ti[2]; ?>"></i> <?php echo $ti[0]; ?></span>
            <span class="grade-chip"><?php echo htmlspecialchars($statusLabel); ?></span>
            <?php if (in_array($targetKey, ['employee_in_course','employee_in_workshop'], true) && !empty($eval->context_id)): ?>
              <a class="program-link" href="<?php echo APP_URL . '/training/programs/' . (int)$eval->context_id; ?>"><i class="fas fa-external-link-alt"></i> البرنامج</a>
            <?php endif; ?>
          </div>

          <div class="eval-card-body">
            <div class="score-row">
              <div class="score-ring" style="--score:<?php echo $scoreClamped; ?>"><span><?php echo rtrim(rtrim(number_format($score,2), '0'), '.'); ?>%</span></div>
              <div class="score-meta">
                <div style="font-size:11px; color:var(--muted); margin-bottom:6px;">الدرجة النهائية</div>
                <div class="progress"><div class="progress-bar" style="width:<?php echo $scoreClamped; ?>%"></div></div>
              </div>
            </div>
            <div class="eval-meta-row">
              <div class="eval-meta" title="<?php echo htmlspecialchars($eval->evaluator_name ?? '—'); ?>"><i class="fas fa-user-tie" style="color:var(--gold);"></i> <?php echo htmlspecialchars($eval->evaluator_name ?? '—'); ?></div>
              <div style="font-size:10px; color:#94a3b8; white-space:nowrap;"><?php echo $hijri ? htmlspecialchars($hijri->full_date) : ''; ?></div>
            </div>
          </div>

          <div class="eval-card-foot">
            <a href="<?php echo APP_URL . '/evaluations/show/' . $eval->id; ?>" class="btn-act view"><i class="fas fa-eye"></i> عرض</a>
            <?php if($eval->status==='completed'): ?>
              <form action="<?php echo APP_URL . '/evaluations/reopen'; ?>" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من إعادة فتح هذا التقييم؟');">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="evaluation_id" value="<?php echo (int)$eval->id; ?>">
                <button class="btn-act edit" type="submit"><i class="fas fa-edit"></i> تعديل</button>
              </form>
            <?php else: ?>
              <a href="<?php echo APP_URL . '/evaluations/' . $eval->id . '/fill'; ?>" class="btn-act complete"><i class="fas fa-play"></i> إكمال</a>
            <?php endif; ?>
            <form action="<?php echo APP_URL . '/evaluations/delete'; ?>" method="POST" class="d-inline" onsubmit="return confirm('حذف التقييم؟');">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="evaluation_id" value="<?php echo (int)$eval->id; ?>">
              <button class="btn-act del" type="submit"><i class="fas fa-trash"></i></button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="eval-list" id="evalList">
      <table>
        <thead>
          <tr>
            <th>التاريخ</th>
            <th>الاستمارة</th>
            <th>النوع</th>
            <th>الدرجة</th>
            <th>المقيّم</th>
            <th>الحالة</th>
            <th>إجراءات</th>
          </tr>
        </thead>
        <tbody id="evalListBody">
          <?php foreach($evaluations as $eval): ?>
            <?php
              $score = is_numeric($eval->final_score) ? (float)$eval->final_score : 0;
              $targetKey = $eval->target_type ?? 'employee';
              $typeMap = [
                'employee'             => ['فردي', 'eval-type-annual', 'fas fa-user'],
                'employee_in_course'   => ['دورة', 'eval-type-course', 'fas fa-graduation-cap'],
                'employee_in_workshop' => ['ورشة', 'eval-type-workshop', 'fas fa-chalkboard-teacher'],
                'skill'                => ['مهاري', 'eval-type-skill', 'fas fa-bullseye'],
              ];
              $ti = $typeMap[$targetKey] ?? ['أخرى', 'eval-type-annual', 'fas fa-layer-group'];
              $status = (string)($eval->status ?? '');
              $statusLabel = $status === 'completed' ? 'مكتمل' : ($status === 'draft' ? 'مسودة' : ($status ?: '—'));
              $searchBlob = mb_strtolower(trim(($eval->template_name ?? '') . ' ' . ($eval->evaluator_name ?? '') . ' ' . ($eval->employee_name ?? '')), 'UTF-8');
              $dateTs = strtotime((string)$eval->evaluation_date) ?: 0;
              $month = date('m', $dateTs ?: time());
              $templateId = (string)($eval->template_id ?? 0);
            ?>
            <tr class="eval-row eval-item"
                data-eval-id="<?php echo (int)$eval->id; ?>"
                data-template-id="<?php echo htmlspecialchars($templateId); ?>"
                data-template="<?php echo htmlspecialchars($eval->template_name ?? ''); ?>"
                data-evaluator="<?php echo htmlspecialchars($eval->evaluator_name ?? ''); ?>"
                data-eval-type="<?php echo htmlspecialchars($targetKey); ?>"
                data-status="<?php echo htmlspecialchars($status); ?>"
                data-month="<?php echo htmlspecialchars($month); ?>"
                data-score="<?php echo htmlspecialchars((string)$score); ?>"
                data-date-ts="<?php echo (int)$dateTs; ?>"
                data-search="<?php echo htmlspecialchars($searchBlob); ?>">
              <td class="col-date"><?php echo date('Y/m/d', strtotime($eval->evaluation_date)); ?></td>
              <td class="name-cell">
                <div class="name-main"><?php echo htmlspecialchars($eval->template_name ?? ''); ?></div>
                <div class="name-sub">#<?php echo (int)$eval->id; ?></div>
              </td>
              <td><span class="eval-type-badge <?php echo $ti[1]; ?>"><i class="<?php echo $ti[2]; ?>"></i> <?php echo $ti[0]; ?></span></td>
              <td class="col-score"><?php echo rtrim(rtrim(number_format($score,2), '0'), '.'); ?>%</td>
              <td><?php echo htmlspecialchars($eval->evaluator_name ?? '—'); ?></td>
              <td><?php echo htmlspecialchars($statusLabel); ?></td>
              <td class="col-actions">
                <div class="actions-wrap">
                  <a href="<?php echo APP_URL . '/evaluations/show/' . $eval->id; ?>" class="btn-act view"><i class="fas fa-eye"></i> عرض</a>
                  <?php if($eval->status==='completed'): ?>
                    <form action="<?php echo APP_URL . '/evaluations/reopen'; ?>" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من إعادة فتح هذا التقييم؟');">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="evaluation_id" value="<?php echo (int)$eval->id; ?>">
                      <button class="btn-act edit" type="submit"><i class="fas fa-edit"></i> تعديل</button>
                    </form>
                  <?php else: ?>
                    <a href="<?php echo APP_URL . '/evaluations/' . $eval->id . '/fill'; ?>" class="btn-act complete"><i class="fas fa-play"></i> إكمال</a>
                  <?php endif; ?>
                  <form action="<?php echo APP_URL . '/evaluations/delete'; ?>" method="POST" class="d-inline" onsubmit="return confirm('حذف التقييم؟');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="evaluation_id" value="<?php echo (int)$eval->id; ?>">
                    <button class="btn-act del" type="submit"><i class="fas fa-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="no-results" id="noResultsBox">
      <i class="fas fa-search"></i>
      <div style="font-weight:800; color:#475569; margin-bottom:4px;">لا توجد نتائج مطابقة للفلاتر</div>
      <div style="font-size:11px;">جرّب تغيير البحث أو مسح الفلاتر لعرض جميع التقييمات.</div>
    </div>
  </div>
  <?php endif; ?>

  <div style="margin-top:16px; text-align:center;">
    <a href="<?php echo APP_URL . '/employees/' . $employee->id . '/evaluations'; ?>" class="btn-sm-ui"><i class="fas fa-arrow-right"></i> العودة للسجل السنوي</a>
  </div>
</div>
</div>
<script>
(function(){
  const state = { type:'all', q:'', template:'all', month:'all', status:'all', score:'all', sort:'date_desc', view:'grid' };
  const cards = Array.from(document.querySelectorAll('.eval-card.eval-item'));
  const rows = Array.from(document.querySelectorAll('.eval-row.eval-item'));
  const items = cards.length ? cards : rows; // source of truth
  const resultsCount = document.getElementById('resultsCount');
  const noResultsBox = document.getElementById('noResultsBox');
  const visibleAvgEl = document.getElementById('visibleAvg');
  const searchInput = document.getElementById('filterSearch');
  const templateSelect = document.getElementById('filterTemplate');
  const monthSelect = document.getElementById('filterMonth');
  const statusSelect = document.getElementById('filterStatus');
  const scoreSelect = document.getElementById('filterScore');
  const sortSelect = document.getElementById('sortBy');
  const clearBtn = document.getElementById('clearFiltersBtn');
  const gridBtn = document.getElementById('viewGridBtn');
  const listBtn = document.getElementById('viewListBtn');
  const recordsContainer = document.getElementById('recordsContainer');
  const activeFiltersHint = document.getElementById('activeFiltersHint');
  const grid = document.getElementById('evalGrid');
  const listBody = document.getElementById('evalListBody');

  if (!items.length) return;

  function readParams(){
    const p = new URLSearchParams(window.location.search);
    if (p.get('type')) state.type = p.get('type');
    if (p.get('q')) state.q = p.get('q');
    if (p.get('template')) state.template = p.get('template');
    if (p.get('month')) state.month = p.get('month');
    if (p.get('status')) state.status = p.get('status');
    if (p.get('score')) state.score = p.get('score');
    if (p.get('sort')) state.sort = p.get('sort');
    if (p.get('view')) state.view = p.get('view');
  }
  function writeParams(){
    const p = new URLSearchParams();
    Object.entries(state).forEach(([k,v]) => {
      const isDefault = (k==='type'&&v==='all')||(k==='q'&&v==='')||(k==='template'&&v==='all')||(k==='month'&&v==='all')||(k==='status'&&v==='all')||(k==='score'&&v==='all')||(k==='sort'&&v==='date_desc')||(k==='view'&&v==='grid');
      if (!isDefault && v !== null && v !== undefined) p.set(k, v);
    });
    const qs = p.toString();
    const url = window.location.pathname + (qs ? ('?' + qs) : '');
    window.history.replaceState({}, '', url);
  }
  function syncControls(){
    if (searchInput) searchInput.value = state.q;
    if (templateSelect) templateSelect.value = hasOption(templateSelect, state.template) ? state.template : 'all';
    if (monthSelect) monthSelect.value = hasOption(monthSelect, state.month) ? state.month : 'all';
    if (statusSelect) statusSelect.value = hasOption(statusSelect, state.status) ? state.status : 'all';
    if (scoreSelect) scoreSelect.value = hasOption(scoreSelect, state.score) ? state.score : 'all';
    if (sortSelect) sortSelect.value = hasOption(sortSelect, state.sort) ? state.sort : 'date_desc';
    document.querySelectorAll('.eval-type-tab').forEach(btn => btn.classList.toggle('active', btn.dataset.filter === state.type));
    setView(state.view, false);
  }
  function hasOption(sel, val){ return Array.from(sel.options).some(o => o.value === val); }

  function matches(el){
    const type = el.dataset.evalType || '';
    const template = el.dataset.templateId || '';
    const month = el.dataset.month || '';
    const status = el.dataset.status || '';
    const score = parseFloat(el.dataset.score || '0');
    const hay = (el.dataset.search || '').toLowerCase();
    const q = state.q.trim().toLowerCase();

    if (state.type !== 'all' && type !== state.type) return false;
    if (state.template !== 'all' && template !== state.template) return false;
    if (state.month !== 'all' && month !== state.month) return false;
    if (state.status !== 'all') {
      if (state.status === 'completed' && status !== 'completed') return false;
      if (state.status === 'draft' && status === 'completed') return false;
    }
    if (state.score !== 'all') {
      if (state.score === '90plus' && !(score >= 90)) return false;
      if (state.score === '80-89' && !(score >= 80 && score < 90)) return false;
      if (state.score === '70-79' && !(score >= 70 && score < 80)) return false;
      if (state.score === 'lt70' && !(score < 70)) return false;
    }
    if (q && !hay.includes(q)) return false;
    return true;
  }

  function sortItems(list){
    const arr = list.slice();
    arr.sort((a,b) => {
      const da = parseInt(a.dataset.dateTs || '0', 10);
      const db = parseInt(b.dataset.dateTs || '0', 10);
      const sa = parseFloat(a.dataset.score || '0');
      const sb = parseFloat(b.dataset.score || '0');
      const ta = (a.dataset.template || '').localeCompare((b.dataset.template || ''), 'ar');
      switch(state.sort){
        case 'date_asc': return da - db || ta;
        case 'score_desc': return sb - sa || db - da;
        case 'score_asc': return sa - sb || db - da;
        case 'template_asc': return ta || db - da;
        case 'date_desc':
        default: return db - da || ta;
      }
    });
    return arr;
  }

  function apply(){
    const visibleCards = [];
    const visibleRows = [];
    let scoreSum = 0;

    cards.forEach(card => {
      const ok = matches(card);
      card.style.display = ok ? '' : 'none';
      if (ok) { visibleCards.push(card); scoreSum += parseFloat(card.dataset.score || '0'); }
    });
    rows.forEach(row => {
      const ok = matches(row);
      row.style.display = ok ? '' : 'none';
      if (ok) visibleRows.push(row);
    });

    // Sort DOM (both views) to keep consistent
    const sortedCards = sortItems(cards);
    sortedCards.forEach(el => grid.appendChild(el));
    const sortedRows = sortItems(rows);
    sortedRows.forEach(el => listBody.appendChild(el));

    const visibleCount = visibleCards.length || visibleRows.length;
    if (resultsCount) resultsCount.textContent = `عرض ${visibleCount} من ${items.length}`;
    if (noResultsBox) noResultsBox.style.display = visibleCount === 0 ? 'block' : 'none';
    if (visibleAvgEl) visibleAvgEl.textContent = visibleCount ? (Math.round((scoreSum / visibleCount) * 100) / 100) + '%' : '—';
    updateHint();
    writeParams();
  }

  function updateHint(){
    const parts = [];
    if (state.type !== 'all') { const t = document.querySelector(`.eval-type-tab[data-filter="${CSS.escape(state.type)}"]`); parts.push('النوع: ' + (t ? t.textContent.trim().replace(/\s+\d+$/, '') : state.type)); }
    if (state.q.trim()) parts.push('بحث: ' + state.q.trim());
    if (state.template !== 'all') parts.push('قالب محدد');
    if (state.month !== 'all') parts.push('شهر محدد');
    if (state.status !== 'all') parts.push('حالة محددة');
    if (state.score !== 'all') parts.push('نطاق درجة');
    if (state.sort !== 'date_desc') parts.push('فرز مخصص');
    activeFiltersHint.textContent = parts.length ? ('الفلاتر المفعلة: ' + parts.join(' · ')) : 'لا توجد فلاتر مفعّلة';
  }

  function setView(view, doApply){
    state.view = (view === 'list') ? 'list' : 'grid';
    recordsContainer.classList.toggle('view-list', state.view === 'list');
    recordsContainer.classList.toggle('view-grid', state.view !== 'list');
    gridBtn.classList.toggle('active', state.view === 'grid');
    listBtn.classList.toggle('active', state.view === 'list');
    if (doApply) { writeParams(); }
  }

  window.setTypeFilter = function(type, btn){
    state.type = type || 'all';
    document.querySelectorAll('.eval-type-tab').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    apply();
  };

  searchInput && searchInput.addEventListener('input', (e) => { state.q = e.target.value || ''; apply(); });
  templateSelect && templateSelect.addEventListener('change', (e) => { state.template = e.target.value; apply(); });
  monthSelect && monthSelect.addEventListener('change', (e) => { state.month = e.target.value; apply(); });
  statusSelect && statusSelect.addEventListener('change', (e) => { state.status = e.target.value; apply(); });
  scoreSelect && scoreSelect.addEventListener('change', (e) => { state.score = e.target.value; apply(); });
  sortSelect && sortSelect.addEventListener('change', (e) => { state.sort = e.target.value; apply(); });
  gridBtn && gridBtn.addEventListener('click', () => { setView('grid', true); });
  listBtn && listBtn.addEventListener('click', () => { setView('list', true); });
  clearBtn && clearBtn.addEventListener('click', () => {
    state.type='all'; state.q=''; state.template='all'; state.month='all'; state.status='all'; state.score='all'; state.sort='date_desc'; state.view='grid';
    syncControls();
    apply();
  });

  // Analytics toggle
  const analyticsPanel = document.getElementById('analyticsPanel');
  const toggleAnalyticsBtn = document.getElementById('toggleAnalyticsBtn');
  if (analyticsPanel && toggleAnalyticsBtn) {
    toggleAnalyticsBtn.addEventListener('click', function(){
      analyticsPanel.classList.toggle('analytics-collapsed');
      const collapsed = analyticsPanel.classList.contains('analytics-collapsed');
      this.innerHTML = collapsed ? '<i class="fas fa-eye"></i> إظهار التحليلات' : '<i class="fas fa-eye-slash"></i> إخفاء التحليلات';
    });
  }

  readParams();
  syncControls();
  apply();
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') {
        return;
    }

    if (typeof ChartDataLabels !== 'undefined') {
        Chart.register(ChartDataLabels);
    }

    const radarData = <?php echo json_encode($radarData ?? ['labels' => [], 'scores' => []], JSON_UNESCAPED_UNICODE); ?>;
    const trendData = <?php echo json_encode($trendData ?? ['labels' => [], 'scores' => []], JSON_UNESCAPED_UNICODE); ?>;
    const trendTemplates = <?php $tmpT = []; if (!empty($evaluations)) { foreach ($evaluations as $e) { $tmpT[] = $e->template_name; } } echo json_encode($tmpT, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const deptAvg = <?php echo json_encode($comparisonStats->department_average ?? null); ?>;
    const compAvg = <?php echo json_encode($comparisonStats->company_average ?? null); ?>;

    Chart.defaults.font.family = 'Tajawal';

    if (document.getElementById('radarChart') && Array.isArray(radarData.labels) && radarData.labels.length) {
        new Chart(document.getElementById('radarChart'), {
            type: 'radar',
            data: {
                labels: radarData.labels,
                datasets: [{
                    label: 'المتوسط',
                    data: radarData.scores,
                    backgroundColor: 'rgba(13,94,82,.13)',
                    borderColor: '#0d5e52',
                    pointBackgroundColor: '#c8943f',
                    pointBorderColor: '#fff',
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            stepSize: 20,
                            backdropColor: 'transparent',
                            color: '#64748b',
                            callback: function (v) { return v + '%'; }
                        },
                        grid: { color: '#e2e8f0' },
                        pointLabels: { color: '#16302b', font: { size: 11, weight: '700' } }
                    }
                },
                plugins: {
                    legend: { display: false },
                    datalabels: { display: false },
                    tooltip: {
                        backgroundColor: '#0c2823',
                        titleFont: { family: 'Tajawal', weight: '700' },
                        bodyFont: { family: 'Tajawal' },
                        callbacks: {
                            label: function (ctx) {
                                return ctx.dataset.label + ': ' + ctx.parsed.r + '%';
                            }
                        }
                    }
                }
            }
        });
    }

    if (document.getElementById('unifiedChart') && Array.isArray(trendData.labels) && trendData.labels.length) {
        const deptLine = trendData.labels.map(function () {
            return deptAvg !== null ? Number(deptAvg) : null;
        });
        const compLine = trendData.labels.map(function () {
            return compAvg !== null ? Number(compAvg) : null;
        });

        const unified = new Chart(document.getElementById('unifiedChart'), {
            type: 'line',
            data: {
                labels: trendData.labels,
                datasets: [
                    {
                        label: 'الموظف',
                        data: trendData.scores,
                        borderColor: '#0d5e52',
                        backgroundColor: 'rgba(13,94,82,.12)',
                        fill: true,
                        tension: 0.42,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#0d5e52',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        pointHoverBackgroundColor: '#c8943f',
                        borderWidth: 2.8
                    },
                    {
                        label: 'القسم',
                        data: deptLine,
                        borderColor: '#c8943f',
                        backgroundColor: 'transparent',
                        borderDash: [6, 4],
                        pointRadius: 0,
                        borderWidth: 1.8,
                        fill: false,
                        tension: 0.2
                    },
                    {
                        label: 'الشركة',
                        data: compLine,
                        borderColor: '#64748b',
                        backgroundColor: 'transparent',
                        borderDash: [3, 5],
                        pointRadius: 0,
                        borderWidth: 1.5,
                        fill: false,
                        tension: 0.2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: { color: 'rgba(0,0,0,.06)' },
                        ticks: {
                            color: '#64748b',
                            callback: function (v) { return v + '%'; }
                        },
                        border: { color: 'rgba(0,0,0,.08)' }
                    },
                    x: {
                        grid: { color: 'rgba(0,0,0,.04)' },
                        ticks: { color: '#64748b', font: { size: 10 } },
                        border: { color: 'rgba(0,0,0,.08)' }
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        align: 'end',
                        labels: {
                            color: '#334155',
                            font: { family: 'Tajawal', size: 11, weight: '600' },
                            boxWidth: 14,
                            boxHeight: 3,
                            usePointStyle: true,
                            pointStyle: 'line',
                            padding: 14
                        }
                    },
                    datalabels: { display: false },
                    tooltip: {
                        backgroundColor: '#0c2823',
                        titleColor: '#fff',
                        bodyColor: '#e2e8f0',
                        borderColor: 'rgba(200,148,63,.3)',
                        borderWidth: 1,
                        padding: 10,
                        titleFont: { family: 'Tajawal', weight: '700' },
                        bodyFont: { family: 'Tajawal' },
                        callbacks: {
                            title: function (items) {
                                const index = items[0].dataIndex;
                                return (trendTemplates[index] || '') + ' — ' + items[0].label;
                            },
                            label: function (ctx) {
                                const value = ctx.parsed.y;
                                if (value === null) {
                                    return ctx.dataset.label + ': —';
                                }
                                let suffix = '';
                                if (ctx.datasetIndex === 0 && ctx.dataIndex > 0) {
                                    const previous = ctx.dataset.data[ctx.dataIndex - 1];
                                    if (previous !== null) {
                                        const diff = (value - previous).toFixed(2);
                                        suffix = (diff > 0 ? ' ▲ +' + diff + '%' : diff < 0 ? ' ▼ ' + diff + '%' : ' — 0%');
                                    }
                                }
                                return ctx.dataset.label + ': ' + value + '%' + suffix;
                            }
                        }
                    }
                }
            }
        });

        document.getElementById('unifiedChart').onclick = function (evt) {
            const points = unified.getElementsAtEventForMode(evt, 'nearest', { intersect: true }, true);
            if (!points.length) {
                return;
            }
            const index = points[0].index;
            const cards = document.querySelectorAll('.eval-card');
            if (cards[index]) {
                cards[index].scrollIntoView({ behavior: 'smooth', block: 'center' });
                cards[index].style.outline = '2px solid #c8943f';
                setTimeout(function () {
                    cards[index].style.outline = '';
                }, 1800);
            }
        };
    }

    document.querySelectorAll('.eval-card').forEach(function (card, index) {
        card.addEventListener('mouseenter', function () {
            const chart = Chart.getChart('unifiedChart');
            if (chart && chart.data.labels && chart.data.labels[index] !== undefined) {
                chart.setActiveElements([{ datasetIndex: 0, index: index }]);
                chart.update();
            }
        });

        card.addEventListener('mouseleave', function () {
            const chart = Chart.getChart('unifiedChart');
            if (chart) {
                chart.setActiveElements([]);
                chart.update();
            }
        });
    });
})();
</script>
<?php require_once APP_ROOT . '/app/Views/layouts/footer.php'; ?>
