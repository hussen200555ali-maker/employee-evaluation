<?php
// CD-028 UX active — WYSIWYG A4 report preview
$data = $snapshot->snapshot_data;
$employee = $data['employee'] ?? [];
$report = $data['report'] ?? [];
$e = static function ($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$getVal = static function ($obj, $key, $default = '') {
    if (is_array($obj)) return $obj[$key] ?? $default;
    if (is_object($obj)) return $obj->{$key} ?? $default;
    return $default;
};
$reportUrl = APP_URL . '/employees/profile/' . $employeeId . '/reports/' . (int)$snapshot->id;
$defaultBackUrl = APP_URL . '/reports/archive/employee/' . (int)$employeeId;
$backUrl = $defaultBackUrl;
$ref = (string)($_SERVER['HTTP_REFERER'] ?? '');
if ($ref !== '') {
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    $refParts = parse_url($ref);
    $refHost = (string)($refParts['host'] ?? '');
    $refPath = (string)($refParts['path'] ?? '');
    if ($host !== '' && strcasecmp($refHost, $host) === 0 && strpos($refPath, '/reports/archive/employee/') !== false) {
        $backUrl = $ref;
    }
}
$dates = \App\Services\ReportExportService::getDocumentDates($snapshot->created_at ?? '');
$records = $report['records'] ?? [];
$averages = $report['averages'] ?? [];

$pdfExport = !empty($pdfExport);
$deriveType = static function ($record) use ($getVal): string {
    $target = $getVal($record, 'target_type', null);
    if ($target === 'employee') return 'employee';
    if ($target === 'skill') return 'skill';
    if (in_array($target, ['employee_in_course', 'course'], true)) return 'course';
    if (in_array($target, ['employee_in_workshop', 'workshop'], true)) return 'workshop';
    $legacy = (string)$getVal($record, 'evaluation_type', '');
    if ($legacy === '' || $legacy === 'annual') return 'employee';
    return $legacy;
};

$typeMeta = [
    'course'   => ['title' => 'تقييمات الدورات التدريبية', 'kind' => 'program'],
    'workshop' => ['title' => 'ورش العمل',                 'kind' => 'program'],
    'skill'    => ['title' => 'التقييمات المهارية',        'kind' => 'individual'],
    'employee' => ['title' => 'التقييمات الفردية',         'kind' => 'individual'],
];

$groupsByType = [];
foreach (array_keys($typeMeta) as $typeKey) {
    $groupsByType[$typeKey] = [];
}
foreach ($records as $record) {
    $typeKey = $deriveType($record);
    if (!isset($groupsByType[$typeKey])) {
        // Unknown legacy types: show under individual to avoid data loss.
        $typeKey = 'employee';
    }
    $templateId = $getVal($record, 'template_id', null);
    $templateName = trim((string)$getVal($record, 'template_name', ''));
    if ($templateName === '') $templateName = 'نموذج غير محدد';
    $groupKey = ($templateId !== null && $templateId !== '' && (int)$templateId > 0)
        ? 'id:' . (int)$templateId
        : 'name:' . mb_strtolower($templateName);
    if (!isset($groupsByType[$typeKey][$groupKey])) {
        $groupsByType[$typeKey][$groupKey] = [
            'template_id' => ($templateId !== null && $templateId !== '' && (int)$templateId > 0) ? (int)$templateId : null,
            'template_name' => $templateName,
            'records' => [],
        ];
    }
    $groupsByType[$typeKey][$groupKey]['records'][] = $record;
}

$scoreValue = static function ($record) use ($getVal) {
    $score = $getVal($record, 'final_score', null);
    if ($score === null || $score === '') $score = $getVal($record, 'grade_value', null);
    return $score;
};
$formatScore = static function ($score): string {
    if ($score === null || $score === '') return '—';
    $n = (float)$score;
    $s = rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    return $s === '' ? '0' : $s;
};
$fmtDate = static function ($value) use ($e): string {
    $v = trim((string)($value ?? ''));
    if ($v === '' || $v === '0000-00-00') return '—';
    $ts = strtotime($v);
    return $ts ? date('Y/m/d', $ts) : $e($v);
};
$formatTemplateSummary = static function (array $summary) use ($formatScore): string {
    $avg = $summary['average'] ?? null;
    $label = trim((string)($summary['grade_label'] ?? ''));
    $avgText = $avg === null ? '—' : $formatScore($avg) . ' / 100';
    $labelText = $label !== '' ? $label : '—';
    return $avgText . ' — ' . $labelText;
};
$summarize = static function (array $recs) use ($scoreValue): array {
    $count = count($recs);
    $scored = [];
    foreach ($recs as $r) {
        $sv = $scoreValue($r);
        if ($sv !== null && $sv !== '') $scored[] = (float)$sv;
    }
    $avg = empty($scored) ? null : round(array_sum($scored) / count($scored), 2);
    // grade label fallback from records if available
    $label = null;
    if ($avg !== null) {
        // try to derive from record labels? keep null; export/service provides precise label in snapshots.
        foreach ($recs as $r) {
            $gl = is_array($r) ? ($r['grade_label'] ?? null) : ($r->grade_label ?? null);
            // no direct mapping from avg here; leave label null when not from service summary.
            break;
        }
    }
    return ['evaluation_count' => $count, 'scored_count' => count($scored), 'average' => $avg, 'grade_label' => $label];
};
// Prefer service-provided template_groups (new snapshots) when present.
$serviceGroups = $report['groups'] ?? null;
$getTemplateGroupsForType = static function (string $typeKey) use ($serviceGroups, $records, $groupsByType, $summarize, $getVal): array {
    // New structure: groups[type].template_groups with record_indexes
    if (is_array($serviceGroups) && isset($serviceGroups[$typeKey]['template_groups']) && is_array($serviceGroups[$typeKey]['template_groups'])) {
        $out = [];
        foreach ($serviceGroups[$typeKey]['template_groups'] as $tg) {
            $indexes = is_array($tg['record_indexes'] ?? null) ? $tg['record_indexes'] : [];
            $recs = [];
            foreach ($indexes as $ix) {
                if (isset($records[(int)$ix])) $recs[] = $records[(int)$ix];
            }
            // fallback if indexes missing but records embedded
            if (empty($recs) && !empty($tg['records']) && is_array($tg['records'])) $recs = $tg['records'];
            $summary = is_array($tg['summary'] ?? null) ? $tg['summary'] : $summarize($recs);
            $out[] = [
                'template_name' => (string)($tg['template_name'] ?? 'نموذج غير محدد'),
                'records' => $recs,
                'summary' => $summary,
            ];
        }
        if (!empty($out)) return $out;
    }
    // Fallback: build from flat records (old snapshots / defensive)
    $out = [];
    foreach (($groupsByType[$typeKey] ?? []) as $g) {
        $recs = $g['records'];
        // compute summary using AveragesEngine when available
        $summary = $summarize($recs);
        // try to get label using engine if we can
        try {
            $db = \App\Core\Database::getInstance();
            $db->query("SELECT grade_label, min_value, max_value, numeric_value FROM grading_scales WHERE scale_name = :scale_name AND is_active = 1 ORDER BY sort_order, min_value, id");
            $db->bind(':scale_name', 'المقياس الموحد');
            $scale = $db->fetchAll();
            $engine = new \App\Services\AveragesEngine();
            $summary = $engine->summarize($recs, $scale ?: []);
        } catch (\Throwable $e) {
            // keep fallback summary
        }
        $out[] = ['template_name' => $g['template_name'], 'records' => $recs, 'summary' => $summary];
    }
    return $out;
};

$_s = 0; // section counter
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $e($snapshot->report_number) ?> - تقرير موظف</title>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/public/libs/fontawesome/css/all.min.css">
<?php require_once APP_ROOT . '/app/Views/evaluations/_document_styles.php'; ?>
<?php require_once APP_ROOT . '/app/Views/evaluations/_result_styles.php'; ?>
<style>
:root{--navy:#0f2a44;--navy2:#163a5c;--gold:#c5a880;--gold-light:#e8d5b5;--gold-pale:#faf6f0;--bg:#edf0f4;--border:#d6d9e0;--border-light:#e8eaed;--text:#1a2332;--muted:#6b7280;--white:#ffffff;--shadow:0 2px 20px rgba(15,42,68,.10),0 1px 3px rgba(15,42,68,.06);}
*{box-sizing:border-box;margin:0;padding:0;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important;}
body,button,input,select,textarea,table,th,td,h1,h2,h3,h4,h5,h6,p,span,div,a,label{font-family:'Cairo',Tahoma,Arial,sans-serif!important;}
body{background:var(--bg);color:var(--text);font-size:13px;line-height:1.7;padding:24px 16px 40px;}
.toolbar{max-width:210mm;margin:0 auto 16px;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 16px;background:var(--white);border:1px solid var(--border);border-radius:10px;box-shadow:0 1px 4px rgba(15,42,68,.06);}
.toolbar .title{font-size:13px;font-weight:700;color:var(--navy);display:flex;align-items:center;gap:8px;}
.toolbar .title i{color:var(--gold);}
.toolbar .actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap;}
.btn{display:inline-flex;align-items:center;gap:6px;padding:7px 16px;border-radius:7px;font-size:12px;font-weight:700;font-family:'Cairo',sans-serif;cursor:pointer;border:1px solid transparent;text-decoration:none;transition:all .15s;}
.btn-back{background:var(--white);color:var(--navy);border-color:var(--border);}
.btn-back:hover{background:var(--bg);}
.btn-print{background:var(--navy);color:#fff;}
.btn-print:hover{background:var(--navy2);}
.btn-word{background:#2b579a;color:#fff;border-color:#2b579a;}
.btn-word:hover{background:#1e3f6f;}
.btn-excel{background:#1d6f42;color:#fff;border-color:#1d6f42;}
.btn-excel:hover{background:#155233;}
.a4-container{max-width:210mm;margin:0 auto 16px;}
.a4-page{background:var(--white);box-shadow:var(--shadow);border-radius:4px;overflow:hidden;border:1px solid var(--border-light);}
.top-rule{width:100%;border-collapse:collapse;table-layout:fixed;}
.top-rule td{height:5px;padding:0;line-height:0;font-size:0;}
.top-rule .rule-navy{background:var(--navy);}
.top-rule .rule-gold{background:linear-gradient(90deg,var(--gold-light),var(--gold),var(--gold-light));}
.doc-header{padding:18px 28px 16px;border-bottom:2.5px solid var(--navy);background:linear-gradient(180deg,#fafbfc 0%,var(--white) 100%);display:flex;justify-content:space-between;align-items:center;gap:16px;}
.header-emblem{width:72px;height:72px;border:2px solid var(--gold);border-radius:50%;display:flex;align-items:center;justify-content:center;background:var(--white);box-shadow:0 0 0 4px var(--gold-pale);flex-shrink:0;}
.header-emblem i{font-size:30px;color:var(--navy);}
.header-titles{flex:1;text-align:center;}
.header-titles .company{font-size:11px;font-weight:700;color:var(--navy);letter-spacing:.8px;margin-bottom:2px;}
.header-titles .basmala{font-size:13px;font-weight:600;color:#2d3a4f;margin-bottom:10px;}
.header-titles .doc-title{font-size:20px;font-weight:800;color:var(--navy);margin:0;display:inline-block;padding-bottom:6px;position:relative;}
.header-titles .doc-title::after{content:'';position:absolute;bottom:0;left:10%;right:10%;height:2px;background:linear-gradient(90deg,transparent,var(--gold),transparent);}
.header-titles .doc-employee{margin-top:8px;font-size:12px;font-weight:600;color:var(--muted);}
.header-meta{min-width:175px;text-align:right;font-size:10.5px;line-height:1.9;color:#4b5563;background:#f8fafc;border:1px solid var(--border-light);border-radius:8px;padding:10px 14px;}
.header-meta p{margin:0;}
.header-meta .label{color:var(--muted);}
.header-meta .value{font-weight:700;color:var(--text);}
.header-meta .ref{margin-top:8px;padding-top:8px;border-top:1px dashed var(--border);font-size:11px;}
.header-meta .ref .value{color:var(--navy);font-weight:800;unicode-bidi:embed;}
.doc-body{padding:20px 28px 18px;}
.section-head{display:flex;align-items:center;gap:10px;margin:16px 0 10px;}
.section-head:first-child{margin-top:0;}
.section-num{width:22px;height:22px;background:var(--navy);color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;flex-shrink:0;}
.section-title,.section-head h2{margin:0;font-size:13px;font-weight:800;color:var(--navy);white-space:nowrap;}
.section-head .line{flex:1;height:1px;background:linear-gradient(90deg,var(--gold) 0%,var(--border-light) 30%,var(--border-light) 100%);}
.template-block{margin:10px 0 14px;page-break-inside:avoid;}
.template-title{font-size:11.5px;font-weight:800;color:var(--navy2);margin:0 0 6px;padding:6px 10px;background:linear-gradient(90deg,var(--gold-pale),#fff);border:1px solid #eadfcb;border-right:4px solid var(--gold);border-radius:6px;}
.section-count{font-size:10.5px;color:var(--muted);margin:-4px 0 8px;padding-right:2px;}
table.data{width:100%;border-collapse:separate;border-spacing:0;font-size:11.5px;border:1px solid var(--border);border-radius:8px;overflow:hidden;margin-bottom:6px;}
table.data th{background:var(--navy);color:#fff;font-weight:700;font-size:10.5px;padding:10px 10px;text-align:center;border-bottom:2px solid var(--gold);}
table.data th+th{border-right:1px solid rgba(255,255,255,.15);}
table.data td{padding:9px 10px;text-align:center;border-bottom:1px solid var(--border-light);border-left:1px solid #f1f3f5;vertical-align:middle;background:var(--white);}
table.data td:last-child{border-left:none;}
table.data tbody tr:nth-child(even) td{background:#fafbfc;}
table.data tr.footer-row td{background:linear-gradient(180deg,#f5efe4 0%,#f9f5ee 100%);font-weight:800;color:var(--navy);border-top:1.5px solid var(--gold-light);border-bottom:none;}
.empty-cell{color:#9aa3af;font-style:italic;}
.program-card{border:1.5px solid var(--gold);border-radius:8px;overflow:hidden;margin-bottom:6px;}
.program-grid{display:grid;grid-template-columns:repeat(4,1fr);background:#f3f4f6;gap:1px;}
.program-cell{padding:8px 10px;display:flex;flex-direction:column;gap:2px;background:linear-gradient(135deg,#fffbf3 0%,#fff 70%);}
.program-cell label{font-size:9px;font-weight:700;color:var(--muted);display:flex;align-items:center;gap:4px;}
.program-cell label i{color:var(--gold);font-size:9px;}
.program-cell span{font-size:11px;font-weight:700;color:var(--text);}
.note-cell{text-align:right!important;white-space:pre-wrap;word-break:break-word;min-width:180px;}
.empty-state{margin:20px 0;padding:28px 20px;text-align:center;background:#f8fafc;border:1px dashed var(--border);border-radius:10px;color:var(--muted);font-size:13px;}
table.sig{width:100%;border-collapse:separate;border-spacing:0;margin-top:10px;font-size:12px;border:1px solid var(--border);border-radius:8px;overflow:hidden;}
/* Attachments (match previous / evaluation document look) */
.attachment-page { page-break-before: always; break-before: page; }
.attachment-title { margin:0 0 4px !important; padding:4px 10px !important; }
.attachment-doc { margin-bottom: 24px; }
table.sig th{background:linear-gradient(180deg,#eef2f6 0%,#e7ebf0 100%);color:var(--navy);font-weight:800;padding:10px;text-align:center;border-bottom:1px solid var(--border);border-left:1px solid var(--border);}
table.sig th:last-child{border-left:none;}
table.sig td{padding:12px 14px;text-align:right;color:#374151;border-bottom:1px solid var(--border-light);border-left:1px solid #f1f3f5;background:#fcfcfd;}
table.sig td:last-child{border-left:none;}
table.sig tr:last-child td{border-bottom:none;padding-bottom:16px;}
.doc-footer{border-top:1.5px solid var(--navy);padding:10px 28px 14px;display:flex;justify-content:space-between;align-items:center;gap:16px;font-size:9.5px;color:var(--muted);background:#fafbfc;}
.doc-footer .dot{display:inline-block;width:5px;height:5px;background:var(--gold);border-radius:50%;vertical-align:middle;margin-left:5px;}
.doc-footer .foot-center{color:#94a3b8;}
.doc-footer .foot-left{direction:ltr;text-align:left;unicode-bidi:embed;}
@page{size:A4;margin:6mm 8mm 8mm 8mm;}
@media print{
.toolbar{display:none!important}
body{padding:0!important;margin:0!important;background:#fff!important;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
.a4-container{max-width:100%!important;width:100%!important;margin:0!important}
.a4-page{box-shadow:none!important;border:none!important;border-radius:0!important;width:100%!important;max-width:100%!important;min-height:0!important;height:auto!important;overflow:visible!important;margin:0!important}
.attachment-page{page-break-before:always;break-before:page;}
.attachment-title{margin:0 0 8px!important;page-break-after:avoid;}
.attachment-page .a4-page{overflow:visible!important;min-height:0!important;height:auto!important;box-shadow:none!important;border:none!important;width:100%!important;max-width:100%!important}
.attachment-page .criterion-card,.attachment-page .info-card,.attachment-page .program-card,.attachment-page .program-grid,.attachment-page .info-grid,.attachment-page .program-cell{page-break-inside:avoid;break-inside:avoid;}
.attachment-page .evaluator-card,.attachment-page .signature-area,.attachment-page .doc-header,.attachment-page .doc-footer{page-break-inside:auto!important;break-inside:auto!important;}
.attachment-page .eval-table thead{display:table-header-group;}
.attachment-page .eval-table tr{page-break-inside:avoid;break-inside:avoid;}
}

.summary-row-link{cursor:pointer;}
.summary-row-link:hover td{background:#fff8eb!important;}
.summary-row-link:focus{outline:2px solid #c5a880;outline-offset:-2px;}
.back-to-top{position:fixed;left:18px;bottom:18px;width:44px;height:44px;border-radius:999px;border:1px solid #c5a880;background:#0f2a44;color:#fff;display:none;align-items:center;justify-content:center;box-shadow:0 8px 20px rgba(15,42,68,.25);cursor:pointer;z-index:9999;font-size:16px;}
.back-to-top.show{display:flex;}
html{scroll-behavior:smooth;}
@media print{.back-to-top{display:none!important;}}
</style>

<?php if (!empty($pdfExport)): ?>
<style>
body{padding:0!important;margin:0!important;background:#fff!important;}
.toolbar{display:none!important;}
.a4-container{max-width:100%!important;margin:0!important;}
.a4-page{box-shadow:none!important;border:none!important;border-radius:0!important;width:100%!important;padding:6mm 6mm 4mm!important;min-height:0!important;}
.attachment-page .a4-page{box-shadow:none!important;border:none!important;width:100%!important;padding:6mm 6mm 4mm!important;min-height:0!important;}
.doc-header{display:table!important;width:100%!important;}
.header-emblem,.header-titles,.header-meta{display:table-cell!important;vertical-align:middle!important;}
.header-emblem{width:60px!important;}
.header-meta{width:210px!important;text-align:left!important;}
.program-grid{display:table!important;width:100%!important;table-layout:fixed!important;}
.program-cell{display:table-cell!important;float:none!important;}
.section-head{display:block!important;}
.section-head .section-num,.section-head h2,.section-head .line{display:inline-block!important;vertical-align:middle!important;}
.section-head .line{width:40%!important;}
.sig-row{display:table!important;width:100%!important;table-layout:fixed!important;}
.sig-cell{display:table-cell!important;float:none!important;}
</style>
<?php endif; ?>
</head>
<body>

<?php if (!$pdfExport): ?>
<div class="toolbar">
    <div class="title"><i class="fas fa-file-invoice"></i> معاينة تقرير الموظف (A4)</div>
    <div class="actions">
        <a href="<?= $e($backUrl) ?>" class="btn btn-back"><i class="fas fa-arrow-right"></i> رجوع</a>
        <a href="<?= $e($reportUrl) ?>/export/docx" class="btn btn-word"><i class="fas fa-file-word"></i> Word</a>
        <a href="<?= $e($reportUrl) ?>/export/xlsx" class="btn btn-excel"><i class="fas fa-file-excel"></i> Excel</a>
        <a href="<?= $e($reportUrl) ?>/export/pdf" class="btn btn-print" style="background:#b91c1c;border-color:#b91c1c;color:#fff;"><i class="fas fa-file-pdf"></i> تصدير PDF</a>
        <button type="button" class="btn btn-print" onclick="window.print()"><i class="fas fa-print"></i> طباعة</button>
    </div>
</div>

<?php endif; ?>
<div class="a4-container">
  <div class="a4-page">

    <table class="top-rule" aria-hidden="true"><tr><td class="rule-navy"></td><td class="rule-gold"></td><td class="rule-navy"></td></tr></table>

    <header class="doc-header">
        <div class="header-emblem"><i class="fas fa-file-signature"></i></div>
        <div class="header-titles">
<p class="basmala">بسم الله الرحمن الرحيم</p>
            <h1 class="doc-title">تقرير تقييم أداء الموظف</h1>
            <div class="doc-employee"><?= $e(trim(($employee['full_name'] ?? '') . ' — ' . ($employee['emp_code'] ?? ''))) ?></div>
        </div>
        <div class="header-meta">
            <p><span class="label">التاريخ الميلادي:</span> <span class="value"><?= $e($dates['gregorian']) ?></span></p>
            <p><span class="label">التاريخ الهجري:</span> <span class="value"><?= $e($dates['hijri']) ?></span></p>
            <p><span class="label">اليوم:</span> <span class="value"><?= $e($dates['day']) ?></span></p>
            <p class="ref"><i class="fas fa-hashtag" style="color:var(--gold);font-size:9px;"></i> <span class="label">رقم التقرير:</span> <span class="value"><?= $e($snapshot->report_number) ?></span></p>
        </div>
    </header>

    <div class="doc-body">

        <div class="section-head"><div class="section-num"><?= ++$_s ?></div><h2>بيانات الموظف</h2><div class="line"></div></div>
        <div class="program-card">
            <div class="program-grid">
                <?php
                $fields = [
                    'الاسم' => [$employee['full_name'] ?? '', 'fas fa-user'],
                    'الرقم الوظيفي' => [$employee['emp_code'] ?? '', 'fas fa-hashtag'],
                    'الفرع' => [$employee['branch_name'] ?? '', 'fas fa-building'],
                    'القسم' => [$employee['department_name'] ?? '', 'fas fa-sitemap'],
                ];
                foreach ($fields as $label => $spec):
                ?>
                <div class="program-cell"><label><i class="<?= $spec[1] ?>"></i> <?= $e($label) ?></label><span><?= $e($spec[0] ?: '—') ?></span></div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php $renderedAny = false; ?>
        <?php foreach ($typeMeta as $typeKey => $meta): ?>
            <?php $templateGroups = $getTemplateGroupsForType($typeKey); ?>
            <?php if (empty($templateGroups)) continue; $renderedAny = true; ?>
            <div class="section-head"><div class="section-num"><?= ++$_s ?></div><h2><?= $e($meta['title']) ?></h2><div class="line"></div></div>
            <?php foreach ($templateGroups as $tg): ?>
                <div class="template-block">
                    <div class="template-title">استمارة التقييم: <?= $e($tg['template_name']) ?></div>
                    <table class="data">
                        <thead>
                            <tr>
                                <?php if ($meta['kind'] === 'program'): ?>
                                    <th><?= $typeKey === 'course' ? 'اسم الدورة' : 'اسم ورشة العمل' ?></th>
                                    <th>تاريخ البدء</th>
                                    <th>تاريخ الانتهاء</th>
                                    <th>النتيجة</th>
                                    <th>التقدير</th>
                                    <th>ملاحظات ورأي المقيّم</th>
                                <?php else: ?>
                                    <th>تاريخ التقييم</th>
                                    <th>النتيجة</th>
                                    <th>التقدير</th>
                                    <th>ملاحظات ورأي المقيّم</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tg['records'] as $rec): ?>
                                <?php $score = $scoreValue($rec); ?>
                                <?php 
                                $score = $scoreValue($rec);
                                $__recEvalId = (int)$getVal($rec, 'evaluation_id', $getVal($rec, 'id', 0));
                                $__attHref = $__recEvalId > 0 ? '#attachment-eval-' . $__recEvalId : '';
                                ?>
                                <tr<?= $__attHref !== '' ? ' class="summary-row-link js-jump-attachment" data-target="' . htmlspecialchars($__attHref, ENT_QUOTES, 'UTF-8') . '" tabindex="0" title="عرض المرفق"' : '' ?>>
                                    <?php if ($meta['kind'] === 'program'): ?>
                                        <td><?= $e($getVal($rec, 'program_name', '') ?: '—') ?></td>
                                        <td><?= $fmtDate($getVal($rec, 'program_start_date', '')) ?></td>
                                        <td><?= $fmtDate($getVal($rec, 'program_end_date', '')) ?></td>
                                        <td><?= $e($formatScore($score)) ?></td>
                                        <td><?= $e($getVal($rec, 'grade_label', '') ?: '—') ?></td>
                                        <td class="note-cell"><?= $e($getVal($rec, 'evaluator_notes', '') ?: '—') ?></td>
                                    <?php else: ?>
                                        <td><?= $fmtDate($getVal($rec, 'evaluation_date', '')) ?></td>
                                        <td><?= $e($formatScore($score)) ?></td>
                                        <td><?= $e($getVal($rec, 'grade_label', '') ?: '—') ?></td>
                                        <td class="note-cell"><?= $e($getVal($rec, 'evaluator_notes', '') ?: '—') ?></td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="footer-row">
                                <?php
                                $colspan = ($meta['kind'] === 'program') ? 6 : 4;
                                $avg = $tg['summary']['average'] ?? null;
                                $grade = trim((string)($tg['summary']['grade_label'] ?? ''));
                                $avgText = ($avg === null || $avg === '') ? '—' : $formatScore($avg);
                                $gradeText = $grade !== '' ? $grade : '—';
                                ?>
                                <td colspan="<?= $colspan ?>" style="padding:0;">
                                    <table style="width:100%;border-collapse:collapse;background:#fbf8f1;">
                                        <tr>
                                            <td style="padding:9px 14px;border:0;border-top:1px solid #c9b48a;width:50%;text-align:right;">
                                                <span style="color:#4b5563;font-size:11px;font-weight:700;">النتيجة النهائية:</span>
                                                <span style="display:inline-block;min-width:60px;margin-right:10px;color:#0f2a44;font-size:15px;font-weight:800;"><?= $e($avgText) ?></span>
                                            </td>
                                            <td style="padding:9px 14px;border:0;border-top:1px solid #c9b48a;border-right:1px solid #d8cdaF;width:50%;text-align:right;">
                                                <span style="color:#4b5563;font-size:11px;font-weight:700;">التقدير العام:</span>
                                                <span style="display:inline-block;margin-right:10px;color:#0f2a44;font-size:14px;font-weight:800;"><?= $e($gradeText) ?></span>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>

        <?php if (!$renderedAny): ?>
        <div class="empty-state">لا توجد تقييمات مكتملة لهذا الموظف ضمن هذا التقرير.</div>
        <?php endif; ?>

        <div class="section-head"><div class="section-num"><?= ++$_s ?></div><h2>التوقيعات والاعتمادات</h2><div class="line"></div></div>
        <table class="sig"><thead><tr><th>المدير</th><th>مدير الموارد</th><th>ختم الموارد البشرية</th></tr></thead><tbody>
            <tr><td>الاسم: ___________</td><td>الاسم: ___________</td><td>الاسم: ___________</td></tr>
            <tr><td>التوقيع: _________</td><td>التوقيع: _________</td><td>التوقيع: _________</td></tr>
            <tr><td>التاريخ: __/__/__</td><td>التاريخ: __/__/__</td><td>التاريخ: __/__/__</td></tr>
        </tbody></table>

    </div><!-- /.doc-body -->

        <footer class="doc-footer">
            <div class="foot-right"><span class="dot"></span> وثيقة داخلية — إدارة الموارد البشرية والتميز</div>
            <div class="foot-center">المستخدم: <strong><?= $e($snapshot->created_by_user_id ?? '') ?>#</strong></div>
            <div class="foot-left">رقم التقرير: <?= $e($snapshot->report_number) ?> &nbsp; <?= $e($snapshot->created_at) ?></div>
        </footer>

  </div><!-- /.report-page -->
</div>

<!-- Attachments (مرفقات التقييمات التفصيلية) -->
<?php
$attachments = [];
foreach ($records as $record) {
    $attachment = is_array($record) ? ($record['attachment'] ?? null) : ($record->attachment ?? null);
    if (!empty($attachment)) {
        $attachments[] = $attachment;
    }
}
?>
<?php if ($attachments !== []): ?>
    <div class="a4-container">
        <?php foreach (array_values($attachments) as $idx => $attachment): ?>
            <?php
            $attachmentIndex = $idx + 1;
            $attachmentTotal = count($attachments);
            $evaluation = isset($attachment['evaluation']) && is_array($attachment['evaluation']) ? (object)$attachment['evaluation'] : null;
            $template = $attachment['template'] ?? [];
            $answersMap = [];
            foreach (($attachment['answers'] ?? []) as $answerRow) {
                if (is_array($answerRow) && isset($answerRow['section_id'])) {
                    $answersMap[$answerRow['section_id']] = (object)$answerRow;
                }
            }
            $answers = $answersMap;
            $program = !empty($attachment['program']) && is_array($attachment['program']) ? (object)$attachment['program'] : null;
            $employee = !empty($attachment['employee']) && is_array($attachment['employee']) ? (object)$attachment['employee'] : null;
            $evaluator = $evaluation ? (object)[
                'full_name' => $evaluation->evaluator_name ?? '',
                'position_title' => $evaluation->evaluator_title ?? '',
            ] : null;
            $hijriDate = !empty($evaluation->evaluation_date) ? convertToHijri($evaluation->evaluation_date) : null;
            ?>
            <div class="attachment-page" id="attachment-eval-<?= (int)($evaluation->id ?? 0) ?>">
                                <div class="attachment-doc" style="margin-bottom: 6px;">
                    <?php require APP_ROOT . '/app/Views/evaluations/_document.php'; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php elseif ($records !== []): ?>
    <div class="a4-container">
        <div class="a4-page">
            <div class="empty-state">لا توجد مرفقات (تفاصيل تقييم) متاحة.</div>
        </div>
    </div>
<?php endif; ?>

<button type="button" class="back-to-top" id="backToTopBtn" aria-label="العودة إلى أعلى التقرير" title="أعلى التقرير">
  <i class="fas fa-arrow-up"></i>
</button>
<script>
(function(){
  var btn = document.getElementById('backToTopBtn');
  function toggle(){ if(!btn) return; if(window.scrollY > 300){ btn.classList.add('show'); } else { btn.classList.remove('show'); } }
  if(btn){
    btn.addEventListener('click', function(){ window.scrollTo({top:0, behavior:'smooth'}); });
    window.addEventListener('scroll', toggle, {passive:true});
    toggle();
  }
  document.addEventListener('click', function(e){
    var row = e.target.closest('.js-jump-attachment');
    if(!row) return;
    var target = row.getAttribute('data-target');
    if(!target) return;
    var el = document.querySelector(target);
    if(el){ e.preventDefault(); el.scrollIntoView({behavior:'smooth', block:'start'}); }
  });
  document.addEventListener('keydown', function(e){
    if(e.key !== 'Enter' && e.key !== ' ') return;
    var row = e.target.closest('.js-jump-attachment');
    if(!row) return;
    var target = row.getAttribute('data-target');
    var el = target ? document.querySelector(target) : null;
    if(el){ e.preventDefault(); el.scrollIntoView({behavior:'smooth', block:'start'}); }
  });
})();
</script>
</body>
</html>
