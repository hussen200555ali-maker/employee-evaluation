<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title><?php echo htmlspecialchars($pageTitle ?? 'طباعة تقرير'); ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Tajawal:wght@400;500;700;800&display=swap');
:root{ --navy:#0f2a44; --gold:#c5a880; --gold-light:#e8d5b5; --bg:#f4f5f7; --border:#d6d9e0; --text:#1a2332; --muted:#6b7280;}
*{font-family:'Tajawal','Amiri',serif; -webkit-print-color-adjust:exact !important; print-color-adjust:exact !important;}
@page{ size:A4; margin:6mm 10mm;}
body{ margin:0; background:#fff; color:var(--text); font-size:11px;}
.a4-page{ width:190mm; margin:0 auto; background:#fff; padding:0;}
.doc-header{ background: linear-gradient(180deg, #fafbfc 0%, #ffffff 100%); border:1px solid var(--border); border-radius:7px 7px 0 0; border-bottom:2px solid var(--navy); padding:8px 12px; display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;}
.header-emblem{ width:32px; height:32px; border:1.2px solid var(--gold); border-radius:50%; display:flex; align-items:center; justify-content:center; background:#fff; flex-shrink:0;}
.header-emblem i{ font-size:14px; color:var(--navy);}
.header-titles{ flex:1; text-align:center;}
.header-titles .kingdom{ font-size:8px; font-weight:700; color:var(--navy); letter-spacing:.7px; margin:0;}
.header-titles .company{ font-size:8.5px; color:var(--muted); margin:0 0 1px;}
.header-titles .basmala{ font-family:'Amiri',serif; font-size:9.5px; color:#2d3a4f; margin:0;}
.header-titles .doc-title{ font-size:13.5px; font-weight:800; color:var(--navy); margin:2px 0 0; position:relative; display:inline-block; padding-bottom:2px;}
.header-titles .doc-title::after{ content:''; position:absolute; bottom:0; left:15%; right:15%; height:2px; background: linear-gradient(90deg, transparent, var(--gold), transparent);}
.header-meta{ min-width:118px; text-align:right; font-size:8px; line-height:1.35; color:#334155; background:#f8fafc; border:1px solid #e8eaed; border-radius:6px; padding:4px 6px;}
.header-meta p{ margin:0;}
.section{ margin-bottom:6px; }
.section-head{ display:flex; align-items:center; gap:6px; margin-bottom:4px; padding-bottom:3px; border-bottom:1.5px solid var(--navy);}
.section-num{ width:18px; height:18px; background:var(--navy); color:#fff; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:9.5px; font-weight:800; flex-shrink:0;}
.section-head h2{ margin:0; font-size:10.5px; font-weight:800; color:var(--navy);}
.section-head .line{ flex:1; height:1px; background:#e8eaed;}
.info-card{ background:linear-gradient(135deg,#fffbf3 0%,#fff 65%); border:1.5px solid var(--gold); border-radius:6px; overflow:hidden; }
.info-grid{ display:grid; grid-template-columns:repeat(3,1fr); }
.info-cell{ padding:4px 8px; display:flex; flex-direction:column; gap:1px; border-bottom:1px solid #f1f3f5; border-left:1px solid #f1f3f5;}
.info-cell:nth-child(3n){ border-left:none;}
.info-cell:nth-last-child(-n+3){ border-bottom:none;}
.info-cell label{ font-size:7.5px; font-weight:700; color:var(--muted); display:flex; align-items:center; gap:3px; justify-content:center;}
.info-cell label i{ color:var(--gold); font-size:7.5px;}
.info-cell span{ font-size:10px; font-weight:600; color:var(--text); text-align:center; display:block; width:100%;}
.criterion-card{ border:1px solid var(--border); border-radius:6px; overflow:hidden; margin-bottom:5px; break-inside:avoid;}
.criterion-head{ background:var(--navy); color:#fff; padding:4px 10px; display:flex; justify-content:space-between; align-items:center; border-bottom:1.2px solid var(--gold);}
.criterion-head h3{ margin:0; font-size:10.5px; font-weight:800; color:#fff !important; display:flex; align-items:center; gap:5px;}
.criterion-head h3 i{ color:var(--gold); font-size:9px; background:rgba(255,255,255,.12); width:16px; height:16px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center;}
.criterion-head .count{ background:#fff; color:var(--navy); border-radius:20px; padding:1px 6px; font-size:9px; font-weight:800;}
.eval-table{ width:100%; border-collapse:collapse; font-size:10px; border:1px solid var(--border);}
.eval-table th{ background:#f8f9fb; color:var(--navy); font-weight:700; font-size:9px; padding:4px 6px; text-align:center; border:1px solid var(--border);}
.eval-table th:first-child{ text-align:right; padding-right:10px;}
.eval-table td{ padding:4px 7px; border:1px solid #e8eaed; font-size:10px;}
.eval-table td:first-child{ }
.eval-table td:nth-child(2){ text-align:center; width:20%;}
.eval-table td.text-plain{ text-align:right; white-space:normal; line-height:1.45; font-size:9px; color:#1a2332; font-weight:500; width:66%;}
.eval-table th.desc-th{ text-align:right; padding-left:10px;}
.cell-plain{ display:block; padding:1px 0; }
.badge{ display:inline-block; min-width:48px; padding:2px 6px; border-radius:20px; font-size:9.5px; font-weight:700; text-align:center; border:1px solid;}
.badge-excellent{ background:#ecfdf5; color:#065f46; border-color:#a7f3d0;}
.badge-good{ background:#eff6ff; color:#1e40af; border-color:#bfdbfe;}
.badge-average{ background:#fef3c7; color:#92400e; border-color:#fde68a;}
.badge-na{ background:#f8fafc; color:#94a3b8; border-color:#e2e8f0;}
.eval-type-badge{ display:inline-flex; align-items:center; gap:4px; padding:3px 9px; border-radius:999px; font-size:9.5px; font-weight:800; border:1px solid; }
.eval-type-annual{ background:#ecfdf5; color:#065f46; border-color:#a7f3d0; }
.eval-type-course{ background:#eff6ff; color:#1e40af; border-color:#bfdbfe; }
.eval-type-workshop{ background:#f5f3ff; color:#5b21b6; border-color:#ddd6fe; }
.eval-type-skill{ background:#fff7ed; color:#9a3412; border-color:#fed7aa; }
.eval-type-periodic{ background:#fefce8; color:#854d0e; border-color:#fef08a; }
.program-card{ border:1.5px solid var(--gold); border-radius:6px; overflow:hidden; }
.program-card-head{ background:var(--navy); color:#fff; padding:5px 10px; display:flex; justify-content:space-between; align-items:center; }
.program-card-head h3{ margin:0; font-size:10.5px; font-weight:800; color:#fff !important; }
.program-status{ background:var(--gold); color:var(--navy); border-radius:20px; padding:1px 7px; font-size:8.5px; font-weight:800; }
.program-grid{ display:grid; grid-template-columns:repeat(3,1fr); }
.program-cell{ padding:5px 8px; display:flex; flex-direction:column; gap:1px; border-bottom:1px solid #f1f3f5; border-left:1px solid #f1f3f5; }
.program-cell:nth-child(3n){ border-left:none; }
.program-cell label{ font-size:7.5px; font-weight:700; color:var(--muted); display:flex; align-items:center; gap:3px; justify-content:center; }
.program-cell label i{ color:var(--gold); font-size:7.5px; }
.program-cell span{ font-size:10px; font-weight:600; color:var(--text); text-align:center; display:block; width:100%; }
.evaluator-card{ background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%); border:1px solid var(--border); border-radius:6px; padding:7px; display:grid; grid-template-columns:repeat(3,1fr); gap:6px;}
.eval-person{ text-align:center; padding:5px; background:#fff; border:1px solid #e8eaed; border-radius:5px;}
.eval-person .lbl{ font-size:8px; font-weight:700; color:var(--muted); margin-bottom:2px; display:flex; align-items:center; justify-content:center; gap:3px;}
.eval-person .lbl i{ color:var(--gold);}
.eval-person .val{ font-size:10px; font-weight:700; color:var(--navy);}
.signature-area{ display:grid; grid-template-columns:repeat(3,1fr); gap:6px; margin-top:8px; padding-top:6px; border-top:1px dashed #d6d9e0;}
.sig-box{ text-align:center; padding:6px 4px 4px; border:1px dashed #d6d9e0; border-radius:5px; background:#fafbfc; min-height:46px; display:flex; flex-direction:column; justify-content:flex-end;}
.sig-line{ width:100%; height:1px; background:var(--navy); margin:8px auto 4px; position:relative;}
.sig-line::after{ content:'✦'; position:absolute; left:50%; top:50%; transform:translate(-50%,-50%); background:#fafbfc; padding:0 3px; color:var(--gold); font-size:6px;}
.sig-label{ font-size:9px; font-weight:700; color:var(--navy);}
.sig-sub{ font-size:8px; color:var(--muted); min-height:1.2em;}
.doc-footer{ border-top:1px solid var(--navy); margin-top:10px; padding-top:6px; display:flex; justify-content:space-between; font-size:8px; color:var(--muted);}
@media print{ body{background:#fff;} }
</style>
<?php require_once APP_ROOT . '/app/Views/evaluations/_result_styles.php'; ?>
</head>
<body onload="window.print()">
<div class="a4-page">
  <?php
    // CD-040.6 (revised): classify EXCLUSIVELY by target_type.
    $targetKey = $template['target_type'] ?? 'employee';
    $typeLabels = [
      'employee'             => ['فردي', 'eval-type-annual', 'fas fa-user'],
      'employee_in_course'   => ['دورة', 'eval-type-course', 'fas fa-graduation-cap'],
      'employee_in_workshop' => ['ورشة', 'eval-type-workshop', 'fas fa-chalkboard-teacher'],
      'skill'                => ['مهاري', 'eval-type-skill', 'fas fa-bullseye'],
    ];
    $typeInfo = $typeLabels[$targetKey] ?? $typeLabels['employee'];
    $toArabic = static function (int $n): string {
        $digits = [0 => '٠', 1 => '١', 2 => '٢', 3 => '٣', 4 => '٤', 5 => '٥', 6 => '٦', 7 => '٧', 8 => '٨', 9 => '٩'];
        return implode('', array_map(static fn(string $d): string => $digits[(int) $d] ?? $d, str_split((string) $n)));
    };
    $sectionNum = 0;
    // CD-043-EVAL-DOC-RESULT-V1.0 — بيانات النتيجة التقييمية (قراءة فقط).
    require_once APP_ROOT . '/app/Views/evaluations/_result_data.php';
  ?>
  <?php $emp = (new \App\Models\Employee())->findById((int)$evaluation->evaluated_employee_id); ?>
  <header class="doc-header">
    <div class="header-emblem"><i class="<?php echo $typeInfo[2]; ?>"></i></div>
    <div class="header-titles">
      <p class="company">اسم الشركة — وحدة الموارد البشرية</p>
      <p class="basmala">بسم الله الرحمن الرحيم</p>
      <h1 class="doc-title"><?php echo htmlspecialchars($template['template_name']); ?></h1>
    </div>
    <div class="header-meta">
      <p><strong>التاريخ:</strong> <?php echo date('Y/m/d', strtotime($evaluation->evaluation_date)); ?></p>
      <?php if(isset($hijriDate) && $hijriDate): ?>
        <p><strong>الموافق:</strong> <?php echo "{$hijriDate->day} {$hijriDate->month_name} {$hijriDate->year}"; ?></p>
        <p><strong>اليوم:</strong> <?php echo htmlspecialchars($hijriDate->weekday); ?></p>
      <?php endif; ?>
      <p><strong>الموظف:</strong> <?php echo htmlspecialchars($emp->full_name ?? '—'); ?></p>
      <p><strong>الرقم:</strong> <?php echo htmlspecialchars($emp->emp_code ?? '—'); ?></p>
      <p style="margin-top:4px; padding-top:4px; border-top:1px dashed #e2e8f0; font-size:9px;"><i class="fas fa-hashtag" style="color:var(--gold);"></i> تقرير #<?php echo str_pad($evaluation->id,5,'0',STR_PAD_LEFT); ?></p>
    </div>
  </header>

  <div style="padding:14px 18px 10px;">
    <?php if ($emp): ?>
    <div class="section">
      <div class="section-head"><div class="section-num"><?= $toArabic(++$sectionNum) ?></div><h2>بيانات الموظف</h2><div class="line"></div></div>
      <div class="program-card"><div class="program-grid" style="grid-template-columns: repeat(2, 1fr);">
        <div class="program-cell"><label>الاسم</label><span><?php echo htmlspecialchars($emp->full_name ?? '—'); ?></span></div>
        <div class="program-cell"><label>الرقم الوظيفي</label><span><?php echo htmlspecialchars($emp->emp_code ?? '—'); ?></span></div>
        <div class="program-cell"><label>الفرع</label><span><?php echo htmlspecialchars($emp->branch_name ?? '—'); ?></span></div>
        <div class="program-cell"><label>القسم</label><span><?php echo htmlspecialchars($emp->department_name ?? '—'); ?></span></div>
      </div></div>
    </div>
    <?php endif; ?>
    <?php if (!empty($program)): ?>
    <div class="section">
      <div class="section-head"><div class="section-num"><?= $toArabic(++$sectionNum) ?></div><h2>بيانات البرنامج التدريبي</h2><div class="line"></div></div>
      <div class="program-card">
        <div class="program-card-head">
          <h3><?php echo ($program->type ?? '') === 'workshop' ? 'الورشة التدريبية' : 'الدورة التدريبية'; ?></h3>
        </div>
        <div class="program-grid">
          <div class="program-cell"><label>عنوان البرنامج</label><span><?php echo htmlspecialchars($program->title ?? '—'); ?></span></div>
          <div class="program-cell"><label>تاريخ البرنامج</label><span><?php echo !empty($program->start_date) ? date('Y/m/d', strtotime($program->start_date)) . ' → ' . (!empty($program->end_date) ? date('Y/m/d', strtotime($program->end_date)) : '—') : '—'; ?></span></div>
          <div class="program-cell"><label>الفرع المنفّذ</label><span><?php echo htmlspecialchars($program->branch_name ?? '—'); ?></span></div>
          <div class="program-cell"><label>القسم المنفّذ</label><span><?php echo htmlspecialchars($program->department_name ?? '—'); ?></span></div>
          <div class="program-cell"><label>المسؤول</label><span><?php echo htmlspecialchars($program->responsible_person ?? '—'); ?></span></div>
          <div class="program-cell"><label>نوع البرنامج</label><span><?php echo ($program->type ?? '') === 'workshop' ? 'ورشة' : 'دورة'; ?></span></div>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <div class="section">
      <div class="section-head"><div class="section-num"><?= $toArabic(++$sectionNum) ?></div><h2>معايير التقييم</h2><div class="line"></div></div>
      <?php foreach($template['criteria'] as $criterion): ?>
      <div class="criterion-card">
        <div class="criterion-head"><h3><i class="fas fa-tasks"></i> <?php echo htmlspecialchars($criterion['criterion_name']); ?></h3><span class="count"><?php echo count($criterion['sections']); ?> بنود</span></div>
        <?php $descriptiveCourse = ($template['target_type'] ?? '') === 'employee_in_course' && ($template['evaluation_mode'] ?? '') === 'descriptive'; $levelHeader = $descriptiveCourse ? 'الوصف' : 'المستوى'; ?>
        <table class="eval-table"><thead><tr><th style="width:32%">عنصر التقييم</th><th class="<?php echo $descriptiveCourse ? 'desc-th' : ''; ?>"><?php echo $levelHeader; ?></th><?php if (!$descriptiveCourse): ?><th style="width:28%">ملاحظات</th><?php endif; ?></tr></thead><tbody>
        <?php foreach($criterion['sections'] as $section): ?>
          <?php $answer=$answers[$section['id']]??null; $display=null; $notes=''; $cls='badge-na'; $sType=(string)($section['evaluation_type'] ?? ''); $isBadgeable = in_array($sType, ['grade','overall_grade','percentage','numeric','boolean','scale','multiple_choice'], true);
            if($answer){ if($section['evaluation_type']==='grade'){ $opts=json_decode($section['evaluation_options'],true); foreach($opts as $opt){ if((string)($opt['value']??'')===(string)$answer->raw_value || (string)($opt['label']??'')===(string)$answer->raw_value){ $display=$opt['label']; break; } } } elseif($section['evaluation_type']==='boolean'){ $bv=strtolower(trim((string)$answer->raw_value)); $display=in_array($bv,['1','1.0','100','true','yes','نعم'],true)?'نعم':(in_array($bv,['0','0.0','false','no','لا'],true)?'لا':(string)$answer->raw_value); } else $display=$answer->raw_value; $notes=$answer->notes ?? ''; $low=strtolower((string)$display); if($display!==null && (strpos($low,'ممتاز')!==false || $display==='طبق' || $display==='قرأ' || $display==='رفع' || $display==='إلتزم' || $display==='نعم')) $cls='badge-excellent'; elseif($display!==null && (strpos($low,'جيد')!==false || $display==='96' || $display==='91')) $cls='badge-good'; elseif($display==='—' || $display===null) $cls='badge-na'; elseif($display==='لا') $cls='badge-weak'; else $cls='badge-average'; }
            // CD-043-EVAL-DOC-RESULT-V1.0-R2 — النمط الوصفي يعرض التقدير في البطاقة المستقلة فقط؛ لا يظهر كصف داخل الجدول لتجنب التكرار.
            if ($descriptiveCourse && $sType === 'overall_grade') {
              continue;
            }
          ?>
          <tr><td><?php echo htmlspecialchars($section['section_name']); ?></td><td class="<?php echo $isBadgeable ? '' : 'text-plain'; ?>"><?php if ($display === null || $display === ''): ?><span class="badge badge-na">—</span><?php elseif ($isBadgeable): ?><span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($display); ?></span><?php else: ?><div class="cell-plain"><?php echo nl2br(htmlspecialchars($display)); ?></div><?php endif; ?></td><?php if (!$descriptiveCourse): ?><td><?php echo $notes ? nl2br(htmlspecialchars($notes)) : '<span style="color:#cbd5e1;">—</span>'; ?></td><?php endif; ?></tr>
        <?php endforeach; ?>
        </tbody></table>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- CD-043-EVAL-DOC-RESULT-V1.0 — النتيجة النهائية والتقدير العام (الدورة الوصفية: التقدير فقط) -->
    <?php require_once APP_ROOT . '/app/Views/evaluations/_result_block.php'; ?>

    <?php if (!empty($evaluation->notes)): ?>
    <div class="section">
      <div class="section-head"><div class="section-num"><?= $toArabic(++$sectionNum) ?></div><h2>ملاحظات ورأي المقيّم</h2><div class="line"></div></div>
      <div class="program-card" style="padding:14px 18px;">
        <div style="white-space:pre-wrap;font-size:11px;line-height:1.8;color:#1a2332;"><?php echo nl2br(htmlspecialchars((string)$evaluation->notes)); ?></div>
      </div>
    </div>
    <?php endif; ?>

    <div class="section">
      <div class="section-head"><div class="section-num"><?= $toArabic(++$sectionNum) ?></div><h2>بيانات القائم بالتقييم</h2><div class="line"></div></div>
      <div class="evaluator-card">
        <div class="eval-person"><div class="lbl"><i class="fas fa-user-tie"></i> الاسم</div><div class="val"><?php echo htmlspecialchars($evaluation->evaluator_name ?? $evaluator->full_name ?? 'غير محدد'); ?></div></div>
        <div class="eval-person"><div class="lbl"><i class="fas fa-award"></i> الصفة</div><div class="val"><?php echo htmlspecialchars($evaluation->evaluator_title ?? $evaluator->position_title ?? '—'); ?></div></div>
        <div class="eval-person"><div class="lbl"><i class="fas fa-calendar"></i> التاريخ</div><div class="val" dir="ltr"><?php echo date('Y/m/d', strtotime($evaluation->evaluation_date)); ?></div></div>
      </div>
      <div class="signature-area">
        <div class="sig-box"><div class="sig-line"></div><div class="sig-label">توقيع المقيّم</div><div class="sig-sub"><?php echo htmlspecialchars($evaluation->evaluator_name ?? ''); ?></div></div>
        <div class="sig-box"><div class="sig-line"></div><div class="sig-label">توقيع مسؤول النظام</div><div class="sig-sub"></div></div>
        <div class="sig-box"><div class="sig-line"></div><div class="sig-label">الختم الرسمي</div><div class="sig-sub" style="color:#94a3b8;">—</div></div>
      </div>
    </div>
  </div>

  <footer class="doc-footer">
    <div><span style="display:inline-block; width:6px; height:6px; background:var(--gold); border-radius:50%; vertical-align:middle; margin-left:4px;"></span> وثيقة سرية — للاستخدام الداخلي فقط</div>
    <div>مستخدم #<?php echo (int)\App\Core\Auth::user()->id; ?> · <?php echo date('Y/m/d H:i'); ?></div>
  </footer>
</div>
<script>window.onafterprint=function(){ window.close(); };</script>
</body>
</html>
