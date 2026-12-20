<?php
use App\Core\Auth;
// المسار: app/Views/evaluations/create.php (CD-040.1 — Unified + full mockup parity)
// صفحة واحدة موحّدة بتصميم CD-038 — مطابقة للنموذج التفاعلي في:
// التصميم، البحث، الفلاتر المتتالية، الإضافة السريعة، منقّي البرنامج، المعاينة، الحفظ
// وضعان: «new» و«edit»

require_once APP_ROOT . '/app/Views/layouts/header.php';

$cd040_mode = !empty($evaluation) ? 'edit' : 'new';
$cd040_templates = $templates ?? [];
$cd040_branches = $branches ?? [];
$cd040_evaluatorName = $evaluatorName ?? '';
$cd040_evaluatorTitle = $evaluatorTitle ?? '';
$cd040_evaluation = $evaluation ?? null;
$cd040_saved_answers = $savedAnswers ?? [];
$cd040_grading_scales = $gradingScales ?? [];

// CD-043-PHASE2: اسم القالب المحدد في وضع التعديل (لعرضه داخل المكوّن فور التحميل).
$cd040_selected_template_name = '';
foreach ($cd040_templates as $cd040_tpl) {
    if ($cd040_evaluation && (int)$cd040_evaluation->template_id === (int)$cd040_tpl->id) {
        $cd040_selected_template_name = $cd040_tpl->template_name;
        break;
    }
}

$cd040_answers_json = [];
if (!empty($cd040_saved_answers)) {
    foreach ($cd040_saved_answers as $sid => $ans) {
        $cd040_answers_json[(int)$sid] = ['raw_value' => $ans->raw_value ?? '', 'notes' => $ans->notes ?? ''];
    }
}
$cd040_grading_json = [];
if (!empty($cd040_grading_scales)) {
    foreach ($cd040_grading_scales as $gs) {
        $cd040_grading_json[] = ['id'=>(int)$gs->id,'scale_name'=>$gs->scale_name ?? '','grade_label'=>$gs->grade_label ?? '','numeric_value'=>(float)($gs->numeric_value ?? 0),'max_value'=>(float)($gs->max_value ?? 0),'min_value'=>(float)($gs->min_value ?? 0)];
    }
}
?>
<div class="cd040-wrap">
<div class="cd040-page">

<div class="cd040-hdr">
  <h2><?= $cd040_mode === 'edit' ? '✏️ تعديل استمارة التقييم' : '📝 صفحة التقييم — تطبيق ديناميكي حسب بنية القالب' ?></h2>
  <div class="cd040-sub">واجهة موحّدة · تصميم مؤسسي ديناميكي حسب القالب · بحث + فلاتر + إضافة سريعة + معاينة</div>
</div>

<form id="unifiedEvalForm" autocomplete="off">
<?= csrf_field() ?>
<input type="hidden" name="evaluation_id" value="<?= (int)($cd040_evaluation->id ?? 0) ?>">
<input type="hidden" name="employee_id" id="employee_id" value="<?= (int)($cd040_evaluation->evaluated_employee_id ?? 0) ?>">
<input type="hidden" name="template_id" id="template_id_hidden" value="<?= (int)($cd040_evaluation->template_id ?? 0) ?>">

<!-- ====== القسم العلوي: الموظف + المُقيِّم (مع فلاتر متتالية) ====== -->
<div class="cd040-topbar">
  <div class="cd040-tb-grid">
    <!-- الموظف -->
    <div class="cd040-tb-field">
      <label>👤 الموظف المُقيَّم <span class="cd040-req">*</span></label>
      <?php if ($cd040_mode === 'edit' && !empty($cd040_evaluation)): ?>
        <div class="cd040-locked">
          <strong><?= htmlspecialchars($cd040_evaluation->employee_name ?? '') ?></strong>
          <span><?= htmlspecialchars($cd040_evaluation->employee_code ?? '') ?> · <?= htmlspecialchars($cd040_evaluation->position_name ?? '') ?></span>
        </div>
      <?php else: ?>
        <div class="cd040-search-wrap">
          <input type="text" id="empSearch" placeholder="ابحث بالاسم أو الرقم الوظيفي..." oninput="cd040_searchEmp(this.value)">
          <span class="cd040-sicon">🔍</span>
          <div class="cd040-results" id="empResults"></div>
        </div>
        <!-- فلاتر متتالية: فرع → قسم -->
        <div class="cd040-filters">
          <select id="empBranchFilter" onchange="cd040_onEmpBranch(this.value)">
            <option value="">🏢 كل الفروع</option>
            <?php foreach ($cd040_branches as $b): ?>
              <option value="<?= (int)$b->id ?>"><?= htmlspecialchars($b->name) ?></option>
            <?php endforeach; ?>
          </select>
          <select id="empDeptFilter" disabled onchange="cd040_filterEmpResults()">
            <option value="">📋 كل الأقسام</option>
          </select>
        </div>
        <div class="cd040-sel" id="empSelected">
          <div><span class="nm" id="empSelName"></span> <span class="code" id="empSelCode"></span></div>
          <a href="#" onclick="cd040_clearEmp();return false">✕ تغيير</a>
        </div>
      <?php endif; ?>
    </div>

    <!-- المُقيِّم -->
    <div class="cd040-tb-field">
      <label>👔 المُقيِّم <span class="cd040-req">*</span></label>
      <div class="cd040-search-wrap">
        <input type="text" id="evalSearch" placeholder="ابحث بالاسم أو الرقم الوظيفي..." oninput="cd040_searchEval(this.value)" value="<?= htmlspecialchars($cd040_evaluatorName) ?>">
        <span class="cd040-sicon">🔍</span>
        <div class="cd040-results" id="evalResults"></div>
      </div>
      <div class="cd040-filters">
        <select id="evalBranchFilter" onchange="cd040_onEvalBranch(this.value)">
          <option value="">🏢 كل الفروع</option>
          <?php foreach ($cd040_branches as $b): ?>
            <option value="<?= (int)$b->id ?>"><?= htmlspecialchars($b->name) ?></option>
          <?php endforeach; ?>
        </select>
        <select id="evalDeptFilter" disabled onchange="cd040_filterEvalResults()">
          <option value="">📋 كل الأقسام</option>
        </select>
      </div>
      <input type="hidden" name="evaluator_employee_id" id="evaluator_employee_id" value="">
      <div class="cd040-sel <?= $cd040_evaluatorName ? 'show' : '' ?>" id="evalSelected">
        <div><span class="nm" id="evalSelName"><?= htmlspecialchars($cd040_evaluatorName) ?></span></div>
        <a href="#" onclick="cd040_clearEval();return false">✕ تغيير</a>
      </div>
    </div>
  </div>
</div>

<!-- ====== إضافة موظف سريعة (مضمّنة) ====== -->
<div class="cd040-quickadd" id="quickAddEmp">
  <div class="cd040-qa-hdr"><div class="cd040-qa-ttl">＋ إضافة موظف جديد للتقييم</div></div>
  <div class="cd040-qa-card">
    <div class="cd040-qa-cttl"><span>🪪</span> المعلومات الأساسية</div>
    <div class="cd040-qa-grid">
      <div class="cd040-qa-field"><label>الرقم الوظيفي <span class="cd040-req">*</span></label><input type="text" id="qaEmpCode" placeholder="EMP-001"></div>
      <div class="cd040-qa-field"><label>الاسم الكامل <span class="cd040-req">*</span></label><input type="text" id="qaEmpName" placeholder="الاسم الرباعي"></div>
      <div class="cd040-qa-field"><label>الفرع <span class="cd040-req">*</span></label>
        <select id="qaEmpBranch" onchange="cd040_onQaBranch(this.value,'qaEmpDept')">
          <option value="">— اختر —</option>
          <?php foreach ($cd040_branches as $b): ?>
            <option value="<?= (int)$b->id ?>"><?= htmlspecialchars($b->name) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="cd040-qa-field"><label>القسم</label><select id="qaEmpDept" disabled><option value="">— اختر —</option></select></div>
      <div class="cd040-qa-field">
        <label>المنصب</label>
        <select id="qaEmpPos" disabled><option value="">— بدون منصب —</option></select>
        <?php if (Auth::userHasPermission('positions.manage')): ?>
          <a class="cd040-qa-pos-manage" href="<?= APP_URL ?>/employees/positions" target="_blank" rel="noopener noreferrer">إدارة المناصب ↗</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="cd040-qa-btns">
    <button type="button" class="cd040-btn cd040-btn-l" onclick="cd040_hideQuickAdd('quickAddEmp')">إلغاء</button>
    <button type="button" class="cd040-btn cd040-btn-p" onclick="cd040_saveQuickAddEmp()">✅ إضافة واختيار</button>
  </div>
</div>

<!-- ====== إضافة مُقيِّم سريعة (مضمّنة) ====== -->
<div class="cd040-quickadd" id="quickAddEval">
  <div class="cd040-qa-hdr"><div class="cd040-qa-ttl">＋ إضافة مُقيِّم جديد</div></div>
  <div class="cd040-qa-card">
    <div class="cd040-qa-cttl"><span>🪪</span> المعلومات الأساسية</div>
    <div class="cd040-qa-grid">
      <div class="cd040-qa-field"><label>الرقم الوظيفي <span class="cd040-req">*</span></label><input type="text" id="qaEvalCode" placeholder="EMP-001"></div>
      <div class="cd040-qa-field"><label>الاسم الكامل <span class="cd040-req">*</span></label><input type="text" id="qaEvalName" placeholder="الاسم الرباعي"></div>
      <div class="cd040-qa-field"><label>الفرع <span class="cd040-req">*</span></label>
        <select id="qaEvalBranch" onchange="cd040_onQaBranch(this.value,'qaEvalDept')">
          <option value="">— اختر —</option>
          <?php foreach ($cd040_branches as $b): ?>
            <option value="<?= (int)$b->id ?>"><?= htmlspecialchars($b->name) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="cd040-qa-field"><label>القسم</label><select id="qaEvalDept" disabled><option value="">— اختر —</option></select></div>
      <div class="cd040-qa-field">
        <label>المنصب</label>
        <select id="qaEvalPos" disabled><option value="">— بدون منصب —</option></select>
        <?php if (Auth::userHasPermission('positions.manage')): ?>
          <a class="cd040-qa-pos-manage" href="<?= APP_URL ?>/employees/positions" target="_blank" rel="noopener noreferrer">إدارة المناصب ↗</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="cd040-qa-btns">
    <button type="button" class="cd040-btn cd040-btn-l" onclick="cd040_hideQuickAdd('quickAddEval')">إلغاء</button>
    <button type="button" class="cd040-btn cd040-btn-p" onclick="cd040_saveQuickAddEval()">✅ إضافة واختيار</button>
  </div>
</div>

<!-- ====== القالب + التاريخ ====== -->
<div class="cd040-card">
  <div class="cd040-ttl">📋 إعدادات التقييم</div>
  <div class="cd040-cfg-grid">
    <div class="cd040-cfg-field ts-field">
      <label>قالب التقييم <span class="cd040-req">*</span></label>
      <!-- CD-043-PHASE2: القائمة القديمة تبقى مخفية كحامل بيانات (Adapter) لدوال cd040_* دون تعديلها. -->
      <select id="templateSelect" name="template_id_select" style="display:none" <?= $cd040_mode === 'edit' ? 'disabled' : '' ?> onchange="cd040_onTemplate(this.value)">
        <option value="">— اختر القالب —</option>
        <?php foreach ($cd040_templates as $tpl): ?>
          <option value="<?= (int)$tpl->id ?>" data-mode="<?= htmlspecialchars($tpl->evaluation_mode ?? '') ?>" data-target="<?= htmlspecialchars($tpl->target_type ?? '') ?>" <?= ($cd040_evaluation->template_id ?? 0) == $tpl->id ? 'selected' : '' ?>>
            <?= htmlspecialchars($tpl->template_name) ?><?php if (($tpl->evaluation_mode ?? '') !== 'numeric'): ?> · <?= htmlspecialchars($tpl->evaluation_mode) ?><?php endif; ?>
          </option>
        <?php endforeach; ?>
      </select>
      <div id="template-picker-container" class="ts-picker" data-ready="<?= $cd040_mode === 'edit' ? '1' : '0' ?>">
        <button type="button" id="template-picker-trigger" class="ts-trigger" <?= $cd040_mode === 'edit' ? 'disabled' : '' ?> aria-haspopup="listbox" aria-expanded="false">
          <span id="template-picker-value"><?= $cd040_selected_template_name ? htmlspecialchars($cd040_selected_template_name) : '-- اختر قالب التقييم --' ?></span>
          <i class="fas fa-chevron-down"></i>
        </button>
        <div id="template-picker-panel" class="ts-panel" hidden>
          <div class="ts-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" id="template-picker-search" class="ts-search" placeholder="ابحث باسم القالب..." autocomplete="off" aria-label="ابحث باسم القالب">
          </div>
          <div class="ts-sort" role="group" aria-label="ترتيب القوالب">
            <button type="button" class="ts-sort-btn is-active" data-sort="alpha">أبجدي</button>
            <button type="button" class="ts-sort-btn" data-sort="newest">الأحدث</button>
            <button type="button" class="ts-sort-btn" data-sort="popular">الأكثر استخداماً</button>
          </div>
          <div id="template-picker-list" class="ts-list" role="listbox" aria-label="قوالب التقييم"></div>
          <div id="template-picker-empty" class="ts-empty" hidden>لا توجد قوالب مطابقة.</div>
        </div>
        <div id="template-picker-error" class="ts-error" hidden>يرجى اختيار قالب التقييم.</div>
      </div>

      <!-- CD-043-PHASE2: أصول المكوّن محمّلة محلياً في هذه الشاشة فقط (كما في المرحلة 1). -->
      <link rel="stylesheet" href="<?= APP_URL ?>/public/css/template-picker.css?v=1.1">
      <script type="application/json" id="template-picker-data"><?= json_encode($templatePickerData ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
      <script src="<?= APP_URL ?>/public/js/template-picker.js?v=1.1"></script>
      <script>
      (function(){
        var dataNode=document.getElementById('template-picker-data');
        var pickerData=[];
        try{ pickerData=JSON.parse(dataNode&&dataNode.textContent?dataNode.textContent:'[]'); }catch(error){ pickerData=[]; }

        function findTemplate(id){
          for(var i=0;i<pickerData.length;i++){ if(String(pickerData[i].id)===String(id)) return pickerData[i]; }
          return null;
        }

        // الجسر بين المكوّن والمنطق القديم: المكوّن يكتب في #template_id_hidden ويطلق change،
        // ونحن نملأ <select> المخفي بالخيارات المطلوبة ثم نستدعي cd040_onTemplate كما هو.
        var hidden=document.getElementById('template_id_hidden');
        if(hidden){
          hidden.addEventListener('change',function(){
            var id=String(this.value||'');
            var sel=document.getElementById('templateSelect');
            if(!sel) return;
            if(!id){
              sel.innerHTML='<option value="">— اختر القالب —</option>';
              if(typeof cd040_onTemplate==='function') cd040_onTemplate('');
              return;
            }
            var tpl=findTemplate(id);
            if(!tpl) return;
            sel.innerHTML='';
            var opt=document.createElement('option');
            opt.value=String(tpl.id);
            opt.setAttribute('data-mode',(tpl.evaluation_mode==='numeric'||tpl.evaluation_mode==='mixed')?'general':(tpl.evaluation_mode||'general'));
            opt.setAttribute('data-target',tpl.target_type||'');
            opt.textContent=tpl.template_name;
            sel.appendChild(opt);
            if(typeof cd040_onTemplate==='function') cd040_onTemplate(String(tpl.id));
          });
        }

        function boot(){
          var root=document.getElementById('template-picker-container');
          if(!root||!window.TemplatePicker) return;
          window.TemplatePicker.init({
            root:root,
            hiddenInput:hidden,
            data:pickerData,
            requirePosition:false,
            locked:<?= $cd040_mode === 'edit' ? 'true' : 'false' ?>
          });
        }
        if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',boot); else boot();
      })();
      </script>
    </div>
    <div class="cd040-cfg-field">
      <label>تاريخ التقييم <span class="cd040-req">*</span></label>
      <input type="date" id="evalDate" name="evaluation_date" value="<?= htmlspecialchars($cd040_evaluation->evaluation_date ?? date('Y-m-d')) ?>" required>
      <small class="cd040-hijri" id="hijriDisplay"></small>
    </div>
  </div>
</div>

<!-- ====== منطقة البرنامج (دورة/ورشة) — مع شريط فلاتر ====== -->
<div class="cd040-card cd040-gold-card" id="programCard" style="display:none">
  <div class="cd040-ttl gold"><span id="programLabel">📚 البرنامج</span> — إلزامي <span class="cd040-req">*</span></div>
  <!-- شريط فلاتر البرنامج -->
  <div class="cd040-prog-filters">
    <div class="cd040-pf-field"><label>الفرع</label>
      <select id="progBranchFilter" onchange="cd040_filterPrograms()">
        <option value="">الكل</option>
        <?php foreach ($cd040_branches as $b): ?>
          <option value="<?= (int)$b->id ?>" data-name="<?= htmlspecialchars($b->name) ?>"><?= htmlspecialchars($b->name) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="cd040-pf-field"><label>القسم</label><select id="progDeptFilter" disabled onchange="cd040_filterPrograms()"><option value="">الكل</option></select></div>
    <div class="cd040-pf-field"><label>من تاريخ</label><input type="date" id="progFromDate" oninput="cd040_filterPrograms()" onchange="cd040_filterPrograms()"></div>
    <div class="cd040-pf-field"><label>إلى تاريخ</label><input type="date" id="progToDate" oninput="cd040_filterPrograms()" onchange="cd040_filterPrograms()"></div>
    <div class="cd040-pf-field" style="align-self:flex-end"><button type="button" class="cd040-btn-clear" onclick="cd040_clearProgFilters()">↺ تفريغ</button></div>
  </div>
  <div class="cd040-filter-count" id="progCount"></div>
  <select id="programSelect" name="context_id" class="cd040-select" onchange="cd040_showProgInfo(this)">
    <option value="">— اختر —</option>
  </select>
  <input type="hidden" name="context_type" id="contextType" value="">
  <div class="cd040-prog-info" id="progInfo">
    <div class="cd040-ttl" style="font-size:11px;margin-bottom:6px">📋 معلومات البرنامج</div>
    <div class="cd040-pi-grid">
      <div class="cd040-pi-item"><label>🏢 الجهة</label><strong id="piBranch">—</strong></div>
      <div class="cd040-pi-item"><label>📅 التواريخ</label><strong id="piDates">—</strong></div>
      <div class="cd040-pi-item"><label>👤 المسؤول</label><strong id="piTrainer">—</strong></div>
    </div>
  </div>
</div>

<!-- ====== المعايير الديناميكية ====== -->
<div class="cd040-stack" id="criteriaStack">
  <div class="cd040-placeholder" id="criteriaPlaceholder">اختر قالبًا من الأعلى لعرض حقول التقييم…</div>
</div>

<!-- ====== الدرجة الحيّة ====== -->
<div class="cd040-live" id="liveScoreBar" style="display:none">
  <div><div class="cd040-lbl">الدرجة المحسوبة آليًا</div><div class="cd040-val" id="liveScore">٠٫٠</div></div>
  <div class="cd040-gr" id="liveGrade">—</div>
</div>

<!-- ====== التقدير العام — أسفل الاستمارة (ناتج نظام) ====== -->
<div class="cd040-overall-hero" id="manualGradeCard" style="display:none">
  <div class="cd040-OH-top">
    <div class="cd040-OH-trophy" aria-hidden="true">🏆</div>
    <div class="cd040-OH-head">
      <div class="cd040-OH-title">⭐ التقدير العام <span class="cd040-OH-final">— النتيجة النهائية</span></div>
      <div class="cd040-OH-desc" id="overallGradeDesc">اختر تقييمك النهائي لأداء الموظف — يُحفظ مباشرةً كدرجة نهائية في التقييم.</div>
    </div>
    <div class="cd040-OH-badge">ناتج النظام</div>
  </div>
  <div class="cd040-OH-body">
    <label class="cd040-OH-label" for="finalGradeSelect">🏅 اختر التقدير العام <span class="cd040-req">*</span></label>
    <div class="cd040-OH-select-wrap">
      <select name="final_grade_id" class="cd040-OH-select" id="finalGradeSelect" onchange="cd040_onGradeChange(this)">
        <option value="">— اختر التقدير العام —</option>
        <?php foreach ($cd040_grading_scales as $gs): ?>
          <option value="<?= (int)$gs->id ?>" data-max="<?= (float)($gs->max_value ?? 0) ?>" data-min="<?= (float)($gs->min_value ?? 0) ?>" data-label="<?= htmlspecialchars($gs->grade_label ?? '') ?>" data-scale="<?= htmlspecialchars($gs->scale_name ?? '') ?>" <?= ($cd040_evaluation->final_grade_label ?? '') === ($gs->grade_label ?? '') ? 'selected' : '' ?>><?= htmlspecialchars(($gs->scale_name ?? '').' — '.($gs->grade_label ?? '')) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="cd040-OH-pills" id="overallGradePills" role="radiogroup" aria-label="التقدير العام">
      <?php foreach ($cd040_grading_scales as $gs): ?>
        <button type="button" class="cd040-OH-pill<?= ($cd040_evaluation->final_grade_label ?? '') === ($gs->grade_label ?? '') ? ' active' : '' ?>" data-id="<?= (int)$gs->id ?>" data-max="<?= (float)($gs->max_value ?? 0) ?>" data-label="<?= htmlspecialchars($gs->grade_label ?? '') ?>" data-scale="<?= htmlspecialchars($gs->scale_name ?? '') ?>" onclick="cd040_pickGrade(this)">
          <span class="cd040-OH-pill-ico" aria-hidden="true">⭐</span>
          <span class="cd040-OH-pill-lbl"><?= htmlspecialchars($gs->grade_label ?? '') ?></span>
          <span class="cd040-OH-pill-val"><?= htmlspecialchars(number_format((float)($gs->max_value ?? 0), 0)) ?>%</span>
        </button>
      <?php endforeach; ?>
    </div>
    <div class="cd040-OH-hint" id="overallGradeHint">💡 ستُحفظ القيمة كدرجة نهائية في المتوسطات النهائية.</div>
  </div>
</div>

<!-- ====== بطاقة المُقيِّم ====== -->
<div class="cd040-ev">
  <div class="cd040-ev-h">👤 بيانات المُقيِّم</div>
  <div class="cd040-ev-b">
    <div class="cd040-ev-grid">
      <div class="cd040-ev-field"><label>اسم المُقيِّم</label><input type="text" name="evaluator_name" id="evalNameInput" value="<?= htmlspecialchars($cd040_evaluatorName ?? ($cd040_evaluation->evaluator_name ?? '')) ?>" placeholder="الاسم الكامل"></div>
      <div class="cd040-ev-field"><label>صفة المُقيِّم</label><input type="text" name="evaluator_title" id="evalTitleInput" value="<?= htmlspecialchars($cd040_evaluatorTitle ?? ($cd040_evaluation->evaluator_title ?? '')) ?>" placeholder="مدير مباشر / مشرف"></div>
      <div class="cd040-ev-field full"><label>ملاحظة ورأي المقيم</label><textarea name="evaluator_notes" id="evaluatorNotes" rows="3" maxlength="4000" placeholder="اكتب ملاحظتك العامة ورأيك في هذا التقييم..."><?= htmlspecialchars($cd040_evaluation->notes ?? '', ENT_QUOTES) ?></textarea></div>
    </div>
  </div>
</div>

<!-- ====== شريط الحفظ + المعاينة ====== -->
<div class="cd040-bar">
  <button type="button" class="cd040-btn cd040-btn-l" onclick="cd040_reset()">↺ تفريغ</button>
  <button type="button" class="cd040-btn cd040-btn-preview" onclick="cd040_showPreview()">👁️ معاينة</button>
  <button type="submit" class="cd040-btn cd040-btn-p" id="saveBtn">💾 حفظ التقييم</button>
</div>
</form>

</div>
</div>

<!-- ====== نافذة المعاينة ====== -->
<div class="cd040-modal-bg" id="previewModal">
  <div class="cd040-modal">
    <div class="cd040-modal-hdr">
      <div class="cd040-modal-ttl">👁️ معاينة التقييم قبل الحفظ</div>
      <button type="button" class="cd040-modal-close" onclick="cd040_closePreview()">✕</button>
    </div>
    <div class="cd040-modal-body" id="previewBody"></div>
    <div class="cd040-modal-ftr">
      <button type="button" class="cd040-btn cd040-btn-l" onclick="cd040_closePreview()">↩ رجوع وتعديل</button>
      <button type="button" class="cd040-btn cd040-btn-p" onclick="cd040_confirmSave()">✅ تأكيد وحفظ</button>
    </div>
  </div>
</div>

<style>
.cd040-wrap{background:#f5f8f6;min-height:100vh;direction:rtl;font-family:'Cairo',sans-serif}
.cd040-page{max-width:960px;margin:0 auto;padding:18px;color:#1a2e2a}
.cd040-page *{box-sizing:border-box}
.cd040-hdr{background:linear-gradient(135deg,#0c2823,#0d5e52);color:#fff;padding:16px 22px;border-radius:12px;margin-bottom:14px;position:relative}
.cd040-hdr::after{content:'';position:absolute;bottom:0;left:0;right:0;height:3px;background:#c8943f}
.cd040-hdr h2{font-size:17px;font-weight:800;margin:0}
.cd040-hdr .cd040-sub{font-size:11px;opacity:.85;margin-top:3px}
.cd040-topbar{background:#fff;border:1px solid #e0e8e4;border-radius:10px;padding:14px;margin-bottom:12px}
.cd040-tb-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.cd040-tb-field label{display:block;font-size:11px;color:#6c757d;font-weight:700;margin-bottom:5px}
.cd040-locked{background:#f1f7f3;border:1px solid #e0e8e4;border-radius:8px;padding:10px 12px}
.cd040-locked strong{display:block;font-size:13px;color:#0c2823}
.cd040-locked span{font-size:11px;color:#6c757d}
.cd040-search-wrap{position:relative}
.cd040-search-wrap input{width:100%;padding:9px 32px 9px 11px;border:1px solid #e0e8e4;border-radius:6px;font-family:'Cairo';font-size:13px;background:#fff}
.cd040-search-wrap input:focus{border-color:#c8943f;outline:none;box-shadow:0 0 0 .12rem rgba(200,148,63,.12)}
.cd040-sicon{position:absolute;right:8px;top:50%;transform:translateY(-50%);font-size:14px;opacity:.5;pointer-events:none}
.cd040-results{position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid #e0e8e4;border-radius:0 0 8px 8px;box-shadow:0 4px 14px rgba(0,0,0,.1);z-index:100;max-height:240px;overflow-y:auto;display:none}
.cd040-results.show{display:block}
.cd040-results .item{padding:8px 12px;border-bottom:1px solid #e0e8e4;cursor:pointer;font-size:12px}
.cd040-results .item:hover{background:#faefd9}
.cd040-results .item .nm{font-weight:700;color:#0c2823}
.cd040-results .item .meta{font-size:10px;color:#6c757d;margin-top:2px}
.cd040-results .add{padding:8px 12px;background:#fffbf3;border-top:2px solid #c8943f;text-align:center;color:#c8943f;font-weight:700;cursor:pointer;font-size:12px}
.cd040-filters{display:flex;gap:6px;margin-top:6px}
.cd040-filters select{flex:1;padding:6px 8px;border:1px solid #e0e8e4;border-radius:5px;font-family:'Cairo';font-size:11px;background:#fff}
.cd040-filters select:focus{border-color:#c8943f;outline:none}
.cd040-sel{margin-top:6px;padding:8px 12px;background:#faefd9;border:1px solid #c8943f;border-radius:6px;font-size:12px;display:none}
.cd040-sel.show{display:flex;align-items:center;justify-content:space-between;gap:8px}
.cd040-sel .nm{font-weight:700;color:#0c2823}
.cd040-sel .code{color:#6c757d;font-size:11px}
.cd040-sel a{font-size:11px;color:#c85b54;text-decoration:none;font-weight:700}
.cd040-card{background:#fff;border:1px solid #e0e8e4;border-radius:10px;padding:14px;margin-bottom:12px}
.cd040-gold-card{border:2px solid #c8943f}
.cd040-ttl{font-weight:800;color:#0c2823;font-size:13px;margin-bottom:10px}
.cd040-ttl.gold{color:#c8943f}
.cd040-cfg-grid{display:grid;grid-template-columns:2fr 1fr;gap:12px}
.cd040-cfg-field label{display:block;font-size:11px;color:#6c757d;font-weight:700;margin-bottom:4px}
.cd040-cfg-field select,.cd040-cfg-field input,.cd040-select{width:100%;padding:9px 11px;border:1px solid #e0e8e4;border-radius:6px;font-family:'Cairo';font-size:13px;background:#fff}
.cd040-cfg-field select:focus,.cd040-cfg-field input:focus,.cd040-select:focus{border-color:#c8943f;outline:none;box-shadow:0 0 0 .12rem rgba(200,148,63,.12)}
.cd040-hijri{display:block;font-size:10px;color:#1b6b32;font-weight:600;margin-top:3px}
/* program filter bar */
.cd040-prog-filters{display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto;gap:8px;margin-bottom:10px;padding:10px;background:#f5f8f6;border-radius:8px;border:1px solid #e0e8e4}
.cd040-pf-field label{display:block;font-size:10px;color:#6c757d;font-weight:600;margin-bottom:3px}
.cd040-pf-field select,.cd040-pf-field input{width:100%;padding:8px 10px;border:1px solid #e0e8e4;border-radius:6px;font-family:'Cairo';font-size:12px;background:#fff}
.cd040-pf-field select:focus,.cd040-pf-field input:focus{border-color:#c8943f;outline:none}
.cd040-filter-count{font-size:11px;color:#6c757d;margin-bottom:6px;font-weight:600;padding:4px 8px;background:#faefd9;border-radius:6px;display:inline-block}
.cd040-btn-clear{padding:8px 14px;border-radius:6px;border:1px solid #e0e8e4;background:#fff;color:#6c757d;font-family:'Cairo';font-size:12px;font-weight:600;cursor:pointer;white-space:nowrap}
.cd040-btn-clear:hover{border-color:#c8943f;color:#c8943f}
.cd040-prog-info{background:#fffbf3;border:1px solid #c8943f;border-radius:8px;padding:10px;margin-top:8px;opacity:0;transition:opacity .3s}
.cd040-prog-info.show{opacity:1}
.cd040-pi-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.cd040-pi-item{background:#fff;padding:6px 10px;border-radius:5px;border:1px solid #e0e8e4}
.cd040-pi-item label{display:block;font-size:9px;color:#6c757d}
.cd040-pi-item strong{font-size:11px}
.cd040-stack{display:flex;flex-direction:column;gap:14px;min-height:80px}
.cd040-placeholder{text-align:center;color:#6c757d;padding:40px;font-size:13px}
.cd040-sec{background:#fff;border:1px solid #e0e8e4;border-radius:12px;overflow:hidden;box-shadow:0 1px 2px rgba(12,40,35,.04);transition:box-shadow .25s}
.cd040-sec:hover{box-shadow:0 6px 22px rgba(12,40,35,.09)}
.cd040-sec-h{display:flex;align-items:center;gap:12px;padding:14px 18px;background:linear-gradient(180deg,#fbfdfc,#f1f7f3);border-bottom:1px solid #e0e8e4;position:relative}
.cd040-sec-h::before{content:'';position:absolute;right:0;top:0;bottom:0;width:4px;background:linear-gradient(180deg,#c8943f,#a87830)}
.cd040-sec-no{flex:0 0 auto;width:32px;height:32px;border-radius:50%;background:#0c2823;color:#c8943f;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px}
.cd040-sec-t{flex:1;min-width:0}
.cd040-sec-ttl{font-weight:800;color:#0c2823;font-size:14px}
.cd040-sec-sub{font-size:11px;color:#6c757d;margin-top:2px}
.cd040-sec-w{flex:0 0 auto;background:#faefd9;color:#c8943f;padding:5px 13px;border-radius:999px;font-size:11px;font-weight:700;border:1px solid rgba(200,148,63,.28)}
.cd040-sec-body{padding:4px 18px}
.cd040-field{padding:14px 0;border-bottom:1px dashed #e0e8e4}
.cd040-field:last-child{border-bottom:none}
.cd040-fh{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:9px}
.cd040-fn{font-size:13px;font-weight:700;color:#1a2e2a;line-height:1.5}
.cd040-ft{flex:0 0 auto;font-size:10px;color:#5a6b62;background:#f1f5f3;border:1px solid #e0e8e4;padding:3px 9px;border-radius:6px;font-weight:600;white-space:nowrap;display:inline-flex;align-items:center;gap:5px}
.cd040-ft .dot{width:6px;height:6px;border-radius:50%}
.cd040-perc{display:flex;align-items:center;gap:12px}
.cd040-perc .piw{position:relative;flex:0 0 auto}
.cd040-perc .piw input{width:78px;padding:8px 24px 8px 8px;border:1px solid #e0e8e4;border-radius:8px;text-align:center;font-size:15px;font-weight:800;font-family:'Cairo';color:#0c2823;background:#fff}
.cd040-perc .piw input:focus{border-color:#c8943f;outline:none;box-shadow:0 0 0 3px rgba(200,148,63,.15)}
.cd040-perc .piw .sign{position:absolute;left:8px;top:50%;transform:translateY(-50%);font-size:13px;color:#6c757d;font-weight:700}
.cd040-perc .ptr{flex:1;height:10px;background:#f5f8f6;border-radius:6px;overflow:hidden;border:1px solid #e0e8e4}
.cd040-perc .pfill{height:100%;background:linear-gradient(90deg,#c8943f,#a87830);border-radius:6px;transition:width .35s}
.cd040-scale{display:flex;justify-content:space-between;font-size:9px;color:#6c757d;margin-top:4px;padding:0 2px}
.cd040-num{display:flex;align-items:center;gap:10px}
.cd040-num input{width:88px;padding:8px;border:1px solid #e0e8e4;border-radius:8px;text-align:center;font-size:15px;font-weight:800;font-family:'Cairo';color:#0c2823;background:#fff}
.cd040-num input:focus{border-color:#c8943f;outline:none;box-shadow:0 0 0 3px rgba(200,148,63,.15)}
.cd040-num .nmax{font-size:12px;color:#6c757d;font-weight:600}
.cd040-grade select,.cd040-overall-inline select{width:100%;max-width:360px;padding:9px 14px 9px 32px;border:1px solid #e0e8e4;border-radius:8px;font-family:'Cairo';font-size:13px;font-weight:600;background:#fff;color:#1a2e2a;cursor:pointer;appearance:none;-webkit-appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%236c757d' d='M6 8L1 3h10z'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:left 14px center}
.cd040-grade select:focus,.cd040-overall-inline select:focus{border-color:#c8943f;outline:none;box-shadow:0 0 0 3px rgba(200,148,63,.15)}
.cd040-text textarea,.cd040-notes textarea{width:100%;padding:10px 12px;border:1px solid #e0e8e4;border-radius:8px;font-family:'Cairo';font-size:13px;line-height:1.65;resize:vertical;background:#fcfcfc;color:#1a2e2a}
.cd040-text textarea{min-height:74px}
.cd040-notes{margin-top:10px}
.cd040-notes textarea{min-height:48px;font-size:12px}
.cd040-notes label{display:block;font-size:10px;color:#6c757d;font-weight:600;margin-bottom:3px}
.cd040-text textarea:focus,.cd040-notes textarea:focus{border-color:#c8943f;outline:none;box-shadow:0 0 0 3px rgba(200,148,63,.15);background:#fff}
.cd040-bool{display:inline-flex;background:#f5f8f6;border:1px solid #e0e8e4;border-radius:10px;padding:4px;gap:4px}
.cd040-bopt{padding:8px 24px;border:none;border-radius:7px;background:transparent;font-family:'Cairo';font-size:13px;font-weight:700;color:#6c757d;cursor:pointer;transition:all .2s}
.cd040-bopt:hover{color:#0c2823;background:rgba(255,255,255,.6)}
.cd040-bopt.sel-yes{background:#e6f4ea;color:#1b6b32;box-shadow:0 1px 3px rgba(27,107,50,.25)}
.cd040-bopt.sel-no{background:#fdecea;color:#c62828;box-shadow:0 1px 3px rgba(198,40,40,.22)}
.cd040-overall-inline{background:linear-gradient(135deg,#fffbf3,#faf3e3);border:1.5px solid #c8943f;border-radius:12px;padding:16px;position:relative;overflow:hidden}
.cd040-overall-inline::before{content:'';position:absolute;top:-20px;left:-20px;width:100px;height:100px;background:radial-gradient(circle,rgba(200,148,63,.18),transparent 70%);pointer-events:none}
.cd040-oh{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;position:relative}
.cd040-og{display:flex;align-items:center;gap:10px}
.cd040-oi{width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#c8943f,#a87830);color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:800}
.cd040-ot{font-weight:800;color:#0c2823;font-size:14px}
.cd040-os{font-size:11px;color:#6c757d;margin-top:2px}
.cd040-overall-inline select{border:1px solid #c8943f;color:#0c2823;font-weight:700}
.cd040-live{background:#0c2823;color:#c8943f;border-radius:10px;padding:12px 18px;margin-bottom:12px;display:flex;justify-content:space-between;align-items:center}
.cd040-live .cd040-lbl{font-size:11px;opacity:.85}
.cd040-live .cd040-val{font-size:24px;font-weight:800}
.cd040-live .cd040-gr{font-size:12px;font-weight:700;padding:4px 12px;border-radius:999px;background:#c8943f;color:#0c2823}
.cd040-ev{border:2px solid #c8943f;border-radius:10px;overflow:hidden;margin-bottom:12px}
.cd040-ev-h{background:linear-gradient(90deg,#fbf3e2,#f6e8cf);padding:8px 14px;font-weight:700;color:#c8943f;font-size:12px;border-bottom:2px solid #c8943f}
.cd040-ev-b{padding:12px 14px}
.cd040-ev-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.cd040-ev-field label{display:block;font-size:10px;color:#6c757d;font-weight:600;margin-bottom:3px}
.cd040-ev-field input,.cd040-ev-field textarea{width:100%;padding:7px 9px;border:1px solid #e0e8e4;border-radius:5px;font-family:'Cairo';font-size:12px}
.cd040-ev-field input:focus,.cd040-ev-field textarea:focus{border-color:#c8943f;outline:none}
.cd040-ev-field.full{grid-column:1/-1}
/* ===== التقدير العام — أسفل الاستتمارة (ناتج نظام، جذّاب) ===== */
.cd040-overall-hero{position:relative;overflow:hidden;background:linear-gradient(135deg,#0c2823 0%,#0d5e52 55%,#0c2823 100%);border:2px solid #c8943f;border-radius:16px;padding:20px 22px 18px;margin-bottom:14px;color:#fff;box-shadow:0 14px 34px rgba(12,40,35,.35),0 0 0 6px rgba(200,148,63,.08)}
.cd040-overall-hero::before{content:'';position:absolute;top:-60px;left:-60px;width:200px;height:200px;background:radial-gradient(circle,rgba(200,148,63,.35),transparent 70%);pointer-events:none}
.cd040-overall-hero::after{content:'';position:absolute;bottom:0;left:0;right:0;height:4px;background:linear-gradient(90deg,#c8943f,#f6e8cf,#c8943f)}
.cd040-OH-top{position:relative;display:flex;align-items:center;gap:14px;margin-bottom:16px}
.cd040-OH-trophy{flex:0 0 auto;width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,#c8943f,#a87830);display:flex;align-items:center;justify-content:center;font-size:28px;box-shadow:0 6px 18px rgba(200,148,63,.45);border:2px solid rgba(255,255,255,.35)}
.cd040-OH-head{flex:1;min-width:0}
.cd040-OH-title{font-size:18px;font-weight:800;color:#fff;letter-spacing:-.2px}
.cd040-OH-final{color:#c8943f;font-size:13px;font-weight:800}
.cd040-OH-desc{font-size:11.5px;color:rgba(255,255,255,.78);margin-top:3px;line-height:1.6}
.cd040-OH-badge{flex:0 0 auto;background:linear-gradient(135deg,#c8943f,#a87830);color:#0c2823;font-size:11px;font-weight:800;padding:7px 14px;border-radius:999px;border:1px solid rgba(255,255,255,.4);white-space:nowrap}
.cd040-OH-body{position:relative}
.cd040-OH-label{display:block;font-size:12px;font-weight:800;color:#f6e8cf;margin-bottom:8px}
.cd040-OH-select-wrap{position:relative}
.cd040-OH-select{width:100%;padding:14px 16px 14px 40px;border:2px solid #c8943f;border-radius:12px;font-family:'Cairo';font-size:15px;font-weight:800;background:#fff;color:#0c2823;cursor:pointer;appearance:none;-webkit-appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 12 12'%3E%3Cpath fill='%23c8943f' d='M6 8L1 3h10z'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:left 16px center;box-shadow:0 4px 14px rgba(0,0,0,.18)}
.cd040-OH-select:focus{outline:none;border-color:#f6e8cf;box-shadow:0 0 0 4px rgba(200,148,63,.35),0 4px 14px rgba(0,0,0,.2)}
.cd040-OH-pills{display:grid;grid-template-columns:repeat(5,1fr);gap:10px;margin-top:14px}
.cd040-OH-pill{display:flex;flex-direction:column;align-items:center;gap:3px;padding:12px 8px 10px;border-radius:12px;border:1.5px solid rgba(200,148,63,.55);background:rgba(255,255,255,.08);color:#fff;font-family:'Cairo';cursor:pointer;transition:transform .18s,background .18s,border-color .18s,box-shadow .18s}
.cd040-OH-pill:hover{transform:translateY(-2px);background:rgba(255,255,255,.14);border-color:#f6e8cf}
.cd040-OH-pill.active{background:linear-gradient(135deg,#c8943f,#a87830);color:#0c2823;border-color:#f6e8cf;box-shadow:0 6px 18px rgba(200,148,63,.5)}
.cd040-OH-pill-ico{font-size:15px;line-height:1}
.cd040-OH-pill-lbl{font-size:12.5px;font-weight:800}
.cd040-OH-pill-val{font-size:11px;font-weight:800;opacity:.85}
.cd040-OH-pill.active .cd040-OH-pill-val{opacity:1}
.cd040-OH-hint{margin-top:14px;padding:10px 14px;background:rgba(255,255,255,.10);border:1px solid rgba(200,148,63,.45);border-radius:10px;font-size:12px;font-weight:600;color:#f6e8cf;line-height:1.7;text-align:center}
.cd040-OH-hint strong{color:#fff;font-size:13px}
.cd040-bar{position:sticky;bottom:0;background:rgba(245,248,246,.97);backdrop-filter:blur(6px);border-top:1px solid #e0e8e4;padding:12px 0;display:flex;justify-content:flex-end;gap:8px}
.cd040-btn{padding:10px 22px;border-radius:8px;font-size:13px;font-weight:700;font-family:'Cairo';cursor:pointer;border:none;transition:transform .15s}
.cd040-btn-p{background:#0c2823;color:#c8943f}
.cd040-btn-p:hover{transform:translateY(-1px);box-shadow:0 3px 10px rgba(12,40,35,.3)}
.cd040-btn-p:disabled{opacity:.6;cursor:not-allowed;transform:none}
.cd040-btn-l{background:#e8e8e8;color:#6c757d}
.cd040-btn-preview{background:#fff;color:#0c2823;border:1.5px solid #0c2823}
.cd040-btn-preview:hover{background:#f1f7f3}
.cd040-req{color:#c8943f;font-weight:800}
/* quick-add inline */
.cd040-quickadd{background:#fff;border:2px solid #c8943f;border-radius:10px;margin-bottom:12px;display:none;overflow:hidden;box-shadow:0 4px 16px rgba(12,40,35,.1)}
.cd040-quickadd.show{display:block}
.cd040-qa-hdr{background:linear-gradient(135deg,#0c2823,#0d5e52);color:#fff;padding:10px 16px;border-bottom:2px solid #c8943f}
.cd040-qa-ttl{font-weight:800;font-size:14px}
.cd040-qa-card{padding:12px 16px}
.cd040-qa-cttl{font-weight:700;color:#0c2823;font-size:12px;margin-bottom:8px}
.cd040-qa-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px}
.cd040-qa-field label{display:block;font-size:11px;color:#0c2823;font-weight:600;margin-bottom:3px}
.cd040-qa-field input,.cd040-qa-field select{width:100%;padding:8px 10px;border:1px solid #e0e8e4;border-radius:6px;font-family:'Cairo';font-size:12px;background:#fff}
.cd040-qa-field input:focus,.cd040-qa-field select:focus{border-color:#c8943f;outline:none}
.cd040-qa-pos-manage{display:inline-block;margin-top:4px;font-size:10px;font-weight:700;color:#0c2823;text-decoration:none}
.cd040-qa-pos-manage:hover{color:#c8943f;text-decoration:underline}
.cd040-qa-btns{padding:8px 16px;background:#f5f8f6;display:flex;gap:8px;justify-content:flex-end;border-top:1px solid #e0e8e4}
.cd040-qa-btns .cd040-btn{padding:8px 18px;font-size:12px}
/* modal */
.cd040-modal-bg{position:fixed;inset:0;background:rgba(12,40,35,.55);z-index:9000;display:none;align-items:center;justify-content:center;padding:20px}
.cd040-modal-bg.show{display:flex}
.cd040-modal{background:#fff;border-radius:12px;max-width:700px;width:100%;max-height:90vh;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 10px 40px rgba(0,0,0,.25)}
.cd040-modal-hdr{background:linear-gradient(135deg,#0c2823,#0d5e52);color:#fff;padding:14px 18px;display:flex;justify-content:space-between;align-items:center}
.cd040-modal-ttl{font-weight:800;font-size:15px}
.cd040-modal-close{background:rgba(255,255,255,.2);color:#fff;border:none;width:30px;height:30px;border-radius:50%;cursor:pointer;font-size:14px}
.cd040-modal-body{padding:18px;overflow-y:auto;flex:1}
.cd040-modal-ftr{padding:12px 18px;background:#f5f8f6;border-top:1px solid #e0e8e4;display:flex;justify-content:flex-end;gap:8px}
.cd040-pv-section{margin-bottom:14px}
.cd040-pv-section h4{font-size:13px;color:#0c2823;font-weight:800;margin-bottom:6px;padding-bottom:4px;border-bottom:2px solid #c8943f}
.cd040-pv-row{display:flex;justify-content:space-between;padding:4px 0;font-size:12px;border-bottom:1px dashed #e0e8e4}
.cd040-pv-row:last-child{border:none}
.cd040-pv-row span:first-child{color:#6c757d}
.cd040-pv-row span:last-child{font-weight:700;color:#0c2823;text-align:left}
.cd040-pv-score{background:#0c2823;color:#c8943f;border-radius:8px;padding:10px 14px;text-align:center;margin-top:10px}
.cd040-pv-score .v{font-size:22px;font-weight:800}
.cd040-toast{position:fixed;top:20px;left:50%;transform:translateX(-50%);padding:12px 22px;border-radius:10px;font-weight:700;font-size:13px;box-shadow:0 4px 20px rgba(0,0,0,.2);z-index:9999;opacity:0;transition:opacity .3s;pointer-events:none}
.cd040-toast.show{opacity:1}
@media(max-width:768px){.cd040-tb-grid,.cd040-cfg-grid,.cd040-pi-grid,.cd040-ev-grid,.cd040-qa-grid,.cd040-prog-filters{grid-template-columns:1fr}.cd040-perc{flex-wrap:wrap}.cd040-perc .ptr{flex-basis:100%}.cd040-grade select,.cd040-overall-inline select{max-width:100%}.cd040-OH-pills{grid-template-columns:repeat(2,1fr)}.cd040-OH-top{flex-wrap:wrap}.cd040-OH-badge{white-space:normal}}
/* CD-043 v41: تلميح خفيف عند تقصّ القيمة إلى حد النطاق */
.cd-range-hint{position:absolute;left:4px;top:100%;transform:translateY(3px);background:#fff8e1;color:#8a6100;border:1px solid #f0d68a;border-radius:5px;padding:2px 8px;font-size:11px;font-weight:700;white-space:nowrap;z-index:20;opacity:0;pointer-events:none;transition:opacity .25s;box-shadow:0 2px 8px rgba(0,0,0,.12)}
.cd-range-hint.show{opacity:1}
.cd-clamped{outline:2px solid #c8943f!important;outline-offset:1px}
</style>

<script>
const CD040_APP_URL = "<?= APP_URL ?>";
const CD040_MODE = "<?= $cd040_mode ?>";
const CD040_SAVED_ANSWERS = <?= json_encode($cd040_answers_json) ?>;
// CD-043 v40: سلم التقديرات من قاعدة البيانات — نفس مصدر Evaluation::updateScoreAndStatus()
const CD040_GRADING_JSON = <?= json_encode($cd040_grading_json, JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK) ?>;
const CD040_EVAL_TEMPLATE_ID = <?= (int)($cd040_evaluation->template_id ?? 0) ?>;
let cd040_currentSchema = null;
let cd040_allPrograms = [];
let cd040_lastEmpResults = [];
let cd040_lastEvalResults = [];

function cd040_arabic_num(n){return String(n).replace(/[0-9]/g,function(d){return '٠١٢٣٤٥٦٧٨٩'[+d];});}
function cd040_arabic(n){return cd040_arabic_num(n);}
function cd040_grade_text(s){if(s>=90)return 'ممتاز';if(s>=80)return 'جيد جدًا';if(s>=70)return 'جيد';if(s>=60)return 'مقبول';return s>0?'ضعيف':'—';}
// CD-043 v40: مصفوفة من grading_scales (نطاق min/max) بدل عتبات ثابتة — تطابق التسمية المحفوظة
function cd040_grade_from_scale(s){
  var score=parseFloat(s); if(isNaN(score)) return '—';
  var rows=(typeof CD040_GRADING_JSON!=='undefined'&&CD040_GRADING_JSON)?CD040_GRADING_JSON:[];
  function within(g){var mn=parseFloat(g.min_value),mx=parseFloat(g.max_value);return !isNaN(mn)&&!isNaN(mx)&&score>=mn&&score<=mx;}
  var preferred=rows.filter(function(g){return String(g.scale_name||'')==='السلم الخماسي'&&within(g);});
  var pool=preferred.length?preferred:rows.filter(within);
  return pool.length?pool[0].grade_label:cd040_grade_text(score);
}
function cd040_esc(s){return String(s==null?'':s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}

const CD040_TYPE={percentage:{dot:'#1b6b32',label:'نسبة مئوية'},numeric:{dot:'#1565c0',label:'رقمي'},grade:{dot:'#c8943f',label:'تقدير'},textarea:{dot:'#7b1fa2',label:'نصي'},boolean:{dot:'#c62828',label:'نعم / لا'},overall_grade:{dot:'#c8943f',label:'تقدير عام'},formula:{dot:'#dc3545',label:'صيغة'},auto:{dot:'#0dcaf0',label:'تلقائي'},helper:{dot:'#6c757d',label:'مساعد'}};
function cd040_badge(t){var m=CD040_TYPE[t]||CD040_TYPE.numeric;return '<span class="cd040-ft"><span class="dot" style="background:'+m.dot+'"></span>'+m.label+'</span>';}

/* ===== departments cascade ===== */
function cd040_loadDepts(branchId, selectId){
  var sel=document.getElementById(selectId);
  if(!sel)return;
  sel.innerHTML='<option value="">... جارٍ التحميل</option>';
  if(!branchId||branchId<1){sel.innerHTML='<option value="">📋 كل الأقسام</option>';sel.disabled=true;return;}
  fetch(CD040_APP_URL+'/api/departments/by-branch/'+branchId).then(function(r){return r.json();}).then(function(list){
    sel.innerHTML='<option value="">📋 كل الأقسام</option>';
    (list||[]).forEach(function(d){
      var o=document.createElement('option'); o.value=d.id; o.textContent=d.name; sel.appendChild(o);
    });
    sel.disabled=false;
  }).catch(function(){sel.innerHTML='<option value="">📋 كل الأقسام</option>';sel.disabled=true;});
}
function cd040_onEmpBranch(v){cd040_loadDepts(v,'empDeptFilter');cd040_filterEmpResults();}
function cd040_onEvalBranch(v){cd040_loadDepts(v,'evalDeptFilter');cd040_filterEvalResults();}
function cd040_onQaBranch(v,deptId){cd040_loadDepts(v,deptId);}

/* ===== positions — الخيارات من GET /api/positions فقط ===== */
function cd040_loadPositions(selectId){
  var sel=document.getElementById(selectId);
  if(!sel)return;
  sel.innerHTML='<option value="">... جارٍ تحميل المناصب</option>';
  sel.disabled=true;
  fetch(CD040_APP_URL+'/api/positions',{headers:{'X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){return r.json();})
    .then(function(list){
      var html='<option value="">— بدون منصب —</option>';
      (list||[]).forEach(function(p){
        html+='<option value="'+cd040_esc(p.id)+'">'+cd040_esc(p.title)+'</option>';
      });
      sel.innerHTML=html;sel.disabled=false;
    })
    .catch(function(){sel.innerHTML='<option value="">— تعذر تحميل المناصب —</option>';});
}

/* ===== employee search (with client-side branch/dept filter) ===== */
let cd040_searchTimer;
function cd040_searchEmp(q){
  q=q.trim(); var box=document.getElementById('empResults');
  if(q.length<2){box.classList.remove('show');box.innerHTML='';cd040_lastEmpResults=[];return;}
  clearTimeout(cd040_searchTimer);
  cd040_searchTimer=setTimeout(function(){
    fetch(CD040_APP_URL+'/api/employees/search?q='+encodeURIComponent(q),{headers:{'X-Requested-With':'XMLHttpRequest'}})
      .then(function(r){return r.json();})
      .then(function(list){cd040_lastEmpResults=list||[];cd040_renderEmpResults();})
      .catch(function(){box.classList.remove('show');});
  },250);
}
function cd040_renderEmpResults(){
  var box=document.getElementById('empResults');
  var bf=document.getElementById('empBranchFilter').value;
  var df=document.getElementById('empDeptFilter').value;
  var filtered=cd040_lastEmpResults.filter(function(e){
    if(bf&&String(e.branch_id)!==String(bf))return false;
    if(df&&String(e.department_id)!==String(df))return false;
    return true;
  });
  if(filtered.length===0){
    box.innerHTML='<div class="item" style="text-align:center;color:#6c757d">لا توجد نتائج'+(bf||df?' ضمن الفلتر':'')+'</div>'+
      '<div class="add" onclick="cd040_showQuickAdd(\'quickAddEmp\')">＋ إضافة موظف جديد — غير مسجّل؟ أضف بياناته</div>';
    box.classList.add('show');return;
  }
  box.innerHTML=filtered.map(function(e){
    return '<div class="item" onclick="cd040_pickEmp('+e.id+',\''+cd040_esc(e.full_name).replace(/'/g,"\\'")+'\',\''+cd040_esc(e.emp_code||'').replace(/'/g,"\\'")+'\')"><div class="nm">'+cd040_esc(e.full_name)+' <span style="font-size:10px;color:#6c757d">('+cd040_esc(e.emp_code||'')+')</span></div><div class="meta">'+cd040_esc(e.branch_name||'')+' / '+cd040_esc(e.department_name||'')+' — '+cd040_esc(e.position_title||e.position_name||'')+'</div></div>';
  }).join('');
  box.classList.add('show');
}
function cd040_filterEmpResults(){if(cd040_lastEmpResults.length>0)cd040_renderEmpResults();}
function cd040_pickEmp(id,name,code){
  document.getElementById('empSearch').value='';
  document.getElementById('employee_id').value=id;
  document.getElementById('empSelName').textContent=name;
  document.getElementById('empSelCode').textContent='('+code+')';
  document.getElementById('empSelected').classList.add('show');
  document.getElementById('empResults').classList.remove('show');
}
function cd040_clearEmp(){
  document.getElementById('empSearch').value='';
  document.getElementById('employee_id').value='';
  document.getElementById('empSelected').classList.remove('show');
  document.getElementById('empResults').classList.remove('show');
}

/* ===== evaluator search ===== */
function cd040_searchEval(q){
  q=q.trim(); var box=document.getElementById('evalResults');
  if(q.length<2){box.classList.remove('show');box.innerHTML='';cd040_lastEvalResults=[];return;}
  clearTimeout(cd040_searchTimer);
  cd040_searchTimer=setTimeout(function(){
    fetch(CD040_APP_URL+'/api/employees/search?q='+encodeURIComponent(q),{headers:{'X-Requested-With':'XMLHttpRequest'}})
      .then(function(r){return r.json();})
      .then(function(list){cd040_lastEvalResults=list||[];cd040_renderEvalResults();})
      .catch(function(){box.classList.remove('show');});
  },250);
}
function cd040_renderEvalResults(){
  var box=document.getElementById('evalResults');
  var bf=document.getElementById('evalBranchFilter').value;
  var df=document.getElementById('evalDeptFilter').value;
  var filtered=cd040_lastEvalResults.filter(function(e){
    if(bf&&String(e.branch_id)!==String(bf))return false;
    if(df&&String(e.department_id)!==String(df))return false;
    return true;
  });
  if(filtered.length===0){
    box.innerHTML='<div class="item" style="text-align:center;color:#6c757d">لا توجد نتائج</div>'+
      '<div class="add" onclick="cd040_showQuickAdd(\'quickAddEval\')">＋ إضافة مُقيِّم جديد</div>';
    box.classList.add('show');return;
  }
  box.innerHTML=filtered.map(function(e){
    return '<div class="item" onclick="cd040_pickEval('+e.id+',\''+cd040_esc(e.full_name).replace(/'/g,"\\'")+'\',\''+cd040_esc(e.position_title||e.position_name||'').replace(/'/g,"\\'")+'\')"><div class="nm">'+cd040_esc(e.full_name)+'</div><div class="meta">'+cd040_esc(e.position_title||e.position_name||'')+'</div></div>';
  }).join('');
  box.classList.add('show');
}
function cd040_filterEvalResults(){if(cd040_lastEvalResults.length>0)cd040_renderEvalResults();}
function cd040_pickEval(id,name,title){
  document.getElementById('evalSearch').value=name;
  document.getElementById('evaluator_employee_id').value=id;
  document.getElementById('evalSelName').textContent=name;
  document.getElementById('evalSelected').classList.add('show');
  document.getElementById('evalNameInput').value=name;
  if(title)document.getElementById('evalTitleInput').value=title;
  document.getElementById('evalResults').classList.remove('show');
}
function cd040_clearEval(){
  document.getElementById('evalSearch').value='';
  document.getElementById('evaluator_employee_id').value='';
  document.getElementById('evalSelected').classList.remove('show');
  document.getElementById('evalResults').classList.remove('show');
}
document.addEventListener('click',function(e){
  if(!e.target.closest('.cd040-search-wrap')){document.querySelectorAll('.cd040-results').forEach(function(b){b.classList.remove('show');});}
});

/* ===== quick-add employee/evaluator (POST /api/employees/quick-add) ===== */
function cd040_showQuickAdd(id){
  document.querySelectorAll('.cd040-results').forEach(function(b){b.classList.remove('show');});
  document.getElementById('empSearch').value='';document.getElementById('evalSearch').value='';
  if(id==='quickAddEmp')cd040_loadPositions('qaEmpPos');
  if(id==='quickAddEval')cd040_loadPositions('qaEvalPos');
  var el=document.getElementById(id); if(el)el.classList.add('show');
  el.scrollIntoView({behavior:'smooth',block:'center'});
}
function cd040_hideQuickAdd(id){var el=document.getElementById(id);if(el)el.classList.remove('show');}
function cd040_saveQuickAddEmp(){cd040_doQuickAdd('quickAddEmp','qaEmpCode','qaEmpName','qaEmpBranch','qaEmpDept','qaEmpPos','emp');}
function cd040_saveQuickAddEval(){cd040_doQuickAdd('quickAddEval','qaEvalCode','qaEvalName','qaEvalBranch','qaEvalDept','qaEvalPos','eval');}
/* DIR-UAT-FIXES-PHASE2/2.3: رسالة inline ثابتة بجانب حقل الرقم الوظيفي + زر «استخدام الموظف الموجود». */
function cd040_qaInlineError(anchor, msg, onUseExisting, popoverHtml){
  if(!anchor) return;
  var host=anchor.closest('.cd040-qa-field')||anchor.parentElement; if(!host) return;
  var box=host.querySelector('.cd040-qa-inline-err');
  if(!box){ box=document.createElement('div'); box.className='cd040-qa-inline-err'; host.appendChild(box); }
  box.style.cssText='margin-top:6px;padding:6px 10px;background:#fef2f2;border:1px solid #fecaca;border-radius:6px;color:#991b1b;font-size:12px;font-weight:600;display:flex;align-items:center;gap:8px;flex-wrap:wrap;';
  box.innerHTML='';
  var span=document.createElement('span'); span.textContent=msg||''; box.appendChild(span);
  if(popoverHtml){
    var help=document.createElement('button'); help.type='button'; help.className='qa-help';
    help.setAttribute('data-qa-popover',''); help.setAttribute('aria-expanded','false');
    help.setAttribute('aria-label','شرح كامل'); help.textContent='?'; box.appendChild(help);
    var tpl=document.createElement('template'); tpl.className='qa-popover-template'; tpl.innerHTML=popoverHtml;
    box.appendChild(tpl);
  }
  if(typeof onUseExisting==='function'){
    var btn=document.createElement('button'); btn.type='button'; btn.className='cd040-btn cd040-btn-l';
    btn.style.cssText='padding:3px 8px;font-size:11px;'; btn.textContent='استخدام الموظف الموجود';
    btn.onclick=onUseExisting; box.appendChild(btn);
  }
}
function cd040_qaClearInline(anchor){
  if(!anchor) return;
  var host=anchor.closest('.cd040-qa-field')||anchor.parentElement;
  var box=host&&host.querySelector('.cd040-qa-inline-err');
  if(box){ box.innerHTML=''; box.style.display='none'; }
}
function cd040_applyQuickAdd(formId,emp,target,codeId,nameId,branchId,deptId,posId){
  if(target==='emp'){
    document.getElementById('employee_id').value=emp.id;
    document.getElementById('empSelName').textContent=emp.full_name;
    document.getElementById('empSelCode').textContent='('+(emp.emp_code||'')+')';
    document.getElementById('empSelected').classList.add('show');
  }else{
    document.getElementById('evaluator_employee_id').value=emp.id;
    document.getElementById('evalSearch').value=emp.full_name;
    document.getElementById('evalSelName').textContent=emp.full_name;
    document.getElementById('evalSelected').classList.add('show');
    document.getElementById('evalNameInput').value=emp.full_name;
  }
  cd040_hideQuickAdd(formId);
  var c=document.getElementById(codeId); if(c) c.value='';
  var n=document.getElementById(nameId); if(n) n.value='';
  var b=document.getElementById(branchId); if(b) b.value='';
  var d=document.getElementById(deptId); if(d){ d.innerHTML='<option value="">— اختر —</option>'; d.disabled=true; }
  var p=document.getElementById(posId); if(p) p.value='';
  cd040_qaClearInline(c);
}
function cd040_doQuickAdd(formId,codeId,nameId,branchId,deptId,posId,target){
  var code=document.getElementById(codeId).value.trim();
  var name=document.getElementById(nameId).value.trim();
  var branch=document.getElementById(branchId).value;
  var dept=document.getElementById(deptId).value;
  var codeEl=document.getElementById(codeId);
  if(!code && !name){cd040_toast('⚠️ الرقم الوظيفي أو الاسم مطلوب','#c62828');return;}
  if(!branch){cd040_toast('⚠️ الفرع مطلوب','#c62828');return;}
  var fd=new FormData();
  var pos=document.getElementById(posId).value;
  fd.append('full_name',name);fd.append('emp_code',code);
  fd.append('branch_id',branch);fd.append('department_id',dept||0);
  fd.append('position_id',pos);
  fd.append('_token',document.querySelector('input[name=_token],input[name=_csrf]')?.value||'');
  cd040_qaClearInline(codeEl);
  fetch(CD040_APP_URL+'/api/employees/quick-add',{method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){ return r.json().catch(function(){return {};}).then(function(res){ return {ok:r.ok,status:r.status,res:res||{}}; }); })
    .then(function(x){
      var res=x.res||{};
      if(x.ok && res.success && res.employee){
        cd040_applyQuickAdd(formId,res.employee,target,codeId,nameId,branchId,deptId,posId);
        cd040_toast('✅ تمت الإضافة والاختيار','#1b6b32');
        return;
      }
      var msg=res.error||res.message||(x.status===409?'الرقم الوظيفي موجود مسبقاً':'فشلت الإضافة');
      var inlineMsg = msg.indexOf('⚠️') === 0 ? msg : ('⚠️ ' + msg);
      var popoverHtml = '';
      if(res.code === 'NAME_DUPLICATE' && res.existing && window.QaPopover){
        popoverHtml = window.QaPopover.duplicateHtml({name: name, existing: res.existing});
      }
      if(res.existing && res.existing.id){
        cd040_qaInlineError(codeEl,inlineMsg,function(){
          cd040_applyQuickAdd(formId,res.existing,target,codeId,nameId,branchId,deptId,posId);
          cd040_toast('✅ تم اختيار الموظف الموجود','#1b6b32');
        }, popoverHtml);
      } else {
        cd040_qaInlineError(codeEl,inlineMsg,null,popoverHtml);
      }
      cd040_toast('❌ '+msg,'#c62828');
    }).catch(function(err){ cd040_qaInlineError(codeEl,'⚠️ خطأ في الاتصال بالخادم'); cd040_toast('❌ خطأ في الاتصال','#c62828'); });
}

/* ===== template schema + criteria rendering ===== */
function cd040_onGradeChange(sel){
  var hint=document.getElementById('overallGradeHint');
  var pillBox=document.getElementById('overallGradePills');
  var val=sel?sel.value:'';
  if(pillBox){ pillBox.querySelectorAll('.cd040-OH-pill').forEach(function(p){ p.classList.toggle('active', String(p.getAttribute('data-id'))===String(val)); }); }
  if(!hint) return;
  if(!val){ hint.innerHTML='💡 ستُحفظ القيمة كدرجة نهائية في المتوسطات النهائية.'; return; }
  var opt=sel.options[sel.selectedIndex];
  var label=opt?opt.getAttribute('data-label')||opt.textContent:'';
  var max=opt?parseFloat(opt.getAttribute('data-max')||'0'):0;
  var min=opt?parseFloat(opt.getAttribute('data-min')||'0'):0;
  var scale=opt?opt.getAttribute('data-scale')||'السلم الخماسي':'السلم الخماسي';
  hint.innerHTML='✅ التقدير المختار: <strong>'+cd040_esc(label)+'</strong> ('+cd040_esc(scale)+') — سيُحفظ كدرجة نهائية <strong>'+cd040_arabic_num(max.toFixed(2))+'%</strong> <span style="opacity:.8">('+cd040_arabic_num(min.toFixed(0))+' – '+cd040_arabic_num(max.toFixed(0))+')</span>';
}
function cd040_pickGrade(btn){
  var sel=document.getElementById('finalGradeSelect');
  if(!sel||!btn) return;
  sel.value=btn.getAttribute('data-id');
  cd040_onGradeChange(sel);
}
function cd040_onTemplate(id){
  document.getElementById('template_id_hidden').value=id;
  if(!id){document.getElementById('criteriaStack').innerHTML='<div class="cd040-placeholder">اختر قالبًا لعرض حقول التقييم…</div>';document.getElementById('manualGradeCard').style.display='none';return;}
  var sel=document.getElementById('templateSelect'); var opt=sel.options[sel.selectedIndex];
  var mode=opt?opt.getAttribute('data-mode'):'general'; if(mode==='numeric'||mode==='mixed') mode='general'; var target=opt?opt.getAttribute('data-target'):'employee';
  if(target==='employee_in_course'||target==='course'){cd040_loadPrograms('course');}
  else if(target==='employee_in_workshop'||target==='workshop'){cd040_loadPrograms('workshop');}
  else{document.getElementById('programCard').style.display='none';}
  var gradeCard=document.getElementById('manualGradeCard');
  // DIR-TEMPLATE-BUILDER-COMPREHENSIVE-FIX-V1.0/2.1:
  // mixed = numeric always; overall grade card is shown for descriptive only.
  var showGrade=(mode==='descriptive');
  gradeCard.style.display=showGrade?'block':'none';
  if(showGrade){
    var desc=document.getElementById('overallGradeDesc');
    var label=document.querySelector('label[for="finalGradeSelect"]');
    if(label){ label.innerHTML='⭐ اختر تقديرك العام <span class="cd040-req">*</span>'; }
    if(desc){
      if(target==='employee_in_course'||target==='course'){ desc.textContent='قيّم استفادة الموظف من الدورة التدريبية — التقدير العام هو النتيجة النهائية التي تُحفظ في التقييم.'; }
      else if(target==='employee_in_workshop'||target==='workshop'){ desc.textContent='قيّم استفادة الموظف من الورشة — التقدير العام هو النتيجة النهائية التي تُحفظ في التقييم.'; }
      else { desc.textContent='اختر تقييمك النهائي لأداء الموظف — يُحفظ مباشرةً كدرجة نهائية في التقييم.'; }
    }
    cd040_onGradeChange(document.getElementById('finalGradeSelect'));
  } else {
    var gs=document.getElementById('finalGradeSelect');
    if(gs){ gs.value=''; cd040_onGradeChange(gs); }
  }
  fetch(CD040_APP_URL+'/api/templates/'+id+'/schema').then(function(r){return r.json();}).then(function(sch){cd040_currentSchema=sch;cd040_renderCriteria(sch);}).catch(function(err){document.getElementById('criteriaStack').innerHTML='<div class="cd040-placeholder" style="color:#c62828">تعذّر تحميل بنية القالب</div>';});
}
function cd040_renderCriteria(sch){
  var stack=document.getElementById('criteriaStack');
  if(!sch||!sch.criteria||sch.criteria.length===0){stack.innerHTML='<div class="cd040-placeholder">لا توجد معايير.</div>';return;}
  var hasQuant=false,html='',si=0;
  sch.criteria.forEach(function(c){
    si++; var body='';
    c.sections.forEach(function(sec){if(sec.type==='percentage'||sec.type==='numeric')hasQuant=true;body+=cd040_renderSection(sec,c.id);});
    html+='<div class="cd040-sec"><div class="cd040-sec-h"><span class="cd040-sec-no">'+cd040_arabic(si)+'</span><div class="cd040-sec-t"><div class="cd040-sec-ttl">'+cd040_esc(c.name)+'</div></div><span class="cd040-sec-w">الوزن '+cd040_arabic(c.weight)+'٪</span></div><div class="cd040-sec-body">'+body+'</div></div>';
  });
  stack.innerHTML=html;
  document.getElementById('liveScoreBar').style.display=hasQuant?'flex':'none';
  if(CD040_MODE==='edit'){cd040_prefillAnswers();}
  cd040_calc();
}
function cd040_renderSection(sec,cid){
  var sid=sec.id,type=sec.type||'numeric',mv=sec.max_value||100,mn=sec.min_value||0;
  // CD-040.3: التقدير العام ناتج نظام — لا يُعرض وسط الأقسام. يُختار في البطاقة السفلية.
  if(type==='overall_grade')return '';
  var name='results['+cid+']['+sid+']';
  var html='<div class="cd040-field" data-section-id="'+sid+'" data-criterion-id="'+cid+'" data-type="'+cd040_esc(type)+'"><div class="cd040-fh"><div><div class="cd040-fn">'+cd040_esc(sec.name)+'</div></div>'+cd040_badge(type)+'</div>';
  switch(type){
    case 'percentage':html+='<div class="cd040-perc"><div class="piw"><input type="number" class="cd040-score" data-max="'+mv+'" data-min="'+mn+'" name="'+name+'[score]" min="'+mn+'" max="'+mv+'" step="1" placeholder="أدخل النسبة" oninput="cd040_clampInput(this);cd040_updateBar(this);cd040_calc()"><span class="sign">٪</span></div><div class="ptr"><div class="pfill" style="width:0%"></div></div></div><div class="cd040-scale"><span>'+cd040_arabic(mn)+'</span><span>'+cd040_arabic(Math.round((mn+mv)/2))+'</span><span>'+cd040_arabic(mv)+'</span></div>';break;
    case 'numeric':html+='<div class="cd040-num"><input type="number" class="cd040-score" data-max="'+mv+'" data-min="'+mn+'" name="'+name+'[score]" min="'+mn+'" max="'+mv+'" step="1" placeholder="أدخل الدرجة" oninput="cd040_clampInput(this);cd040_calc()"><span class="nmax">من '+cd040_arabic(mn)+' إلى '+cd040_arabic(mv)+'</span></div>';break;
    case 'grade':var opts=(sec.options||[]).map(function(o){var v=o.value!==undefined?o.value:o;var l=o.label!==undefined?o.label:o;return '<option value="'+cd040_esc(v)+'">'+cd040_esc(l)+'</option>';}).join('');html+='<div class="cd040-grade"><select name="'+name+'[score]" onchange="cd040_calc()"><option value="">— اختر التقدير —</option>'+opts+'</select></div>';break;
    case 'boolean':html+='<div class="cd040-bool"><button type="button" class="cd040-bopt" data-val="1" onclick="cd040_bool(this)">✓ نعم</button><button type="button" class="cd040-bopt" data-val="0" onclick="cd040_bool(this)">✕ لا</button><input type="hidden" class="cd040-score" data-max="1" name="'+name+'[score]" value=""></div>';break;
    case 'textarea':var to=sec.options||{};var mc=to.max_chars||1000;html+='<div class="cd040-text"><textarea name="'+name+'[text]" rows="4" maxlength="'+mc+'" placeholder="اكتب... (حد أقصى '+cd040_arabic(mc)+' حرف)"></textarea></div>';break;
    case 'overall_grade':var scale=sec.scale_name||'السلم الخماسي';var grades=sec.grades||[];var opts=grades.map(function(g){return '<option value="'+cd040_esc(g.label)+'">'+cd040_esc(g.label)+' ('+g.value+')</option>';}).join('');html+='<div class="cd040-overall-inline"><div class="cd040-oh"><div class="cd040-og"><div class="cd040-oi">★</div><div><div class="cd040-ot">التقدير العام</div><div class="cd040-os">سلم: '+cd040_esc(scale)+'</div></div></div>'+cd040_badge('overall_grade')+'</div><select name="'+name+'[grade_label]"><option value="">— اختر التقدير —</option>'+opts+'</select></div>';break;
    default:html+='<div class="cd040-text"><input type="text" name="'+name+'[score]" placeholder="أدخل القيمة"></div>';
  }
  var secAllowNotes=(sec.allow_notes===undefined||sec.allow_notes===null)?true:(sec.allow_notes===true||parseInt(sec.allow_notes)===1);
  var secNotesReq=(sec.notes_required===true||parseInt(sec.notes_required)===1);
  var secNotesPh=sec.notes_placeholder?cd040_esc(sec.notes_placeholder):'ملاحظاتك...';
  if(type!=='textarea'&&type!=='overall_grade'&&secAllowNotes){html+='<div class="cd040-notes"><label>📝 ملاحظات'+(secNotesReq?' <span class="cd040-req">*</span>':'')+'</label><textarea name="'+name+'[notes]" rows="2" placeholder="'+secNotesPh+'"'+(secNotesReq?' required':'')+'></textarea></div>';}
  html+='</div>';return html;
}
function cd040_prefillAnswers(){
  if(!CD040_SAVED_ANSWERS||Object.keys(CD040_SAVED_ANSWERS).length===0)return;
  document.querySelectorAll('.cd040-field').forEach(function(field){
    var sid=field.getAttribute('data-section-id');var type=field.getAttribute('data-type');
    var ans=CD040_SAVED_ANSWERS[sid];if(!ans)return;
    var raw=ans.raw_value||'';var notes=ans.notes||'';
    if(type==='percentage'){var inp=field.querySelector('input[type=number]');if(inp){inp.value=raw;cd040_updateBar(inp);}}
    else if(type==='numeric'){var inp=field.querySelector('input[type=number]');if(inp)inp.value=raw;}
    else if(type==='grade'||type==='overall_grade'){var sel=field.querySelector('select');if(sel)sel.value=raw;}
    else if(type==='textarea'){var ta=field.querySelector('textarea');if(ta)ta.value=raw;}
    else if(type==='boolean'){var hidden=field.querySelector('input[type=hidden]');if(hidden)hidden.value=raw;var btns=field.querySelectorAll('.cd040-bopt');btns.forEach(function(b){b.classList.remove('sel-yes','sel-no');if(b.getAttribute('data-val')===String(raw)){b.classList.add(raw==='1'||raw===1?'sel-yes':'sel-no');}});}
    var notesTa=field.querySelector('.cd040-notes textarea');if(notesTa)notesTa.value=notes;
  });
}

/* ===== live score ===== */
/* CD-043 v40: معاينة مطابقة لـ EvaluationCalculator — أوزان المعايير/Aقسام + قيم grade + min/max */
function cd040_section_score(sec){
  var field=document.querySelector('.cd040-field[data-section-id="'+sec.id+'"]');
  if(!field) return null;
  var type=sec.type||'numeric';
  if(type==='textarea'||type==='text'||type==='overall_grade') return null;
  if(type==='grade'){
    var sel=field.querySelector('.cd040-grade select');
    if(!sel||sel.value==='') return null;
    var raw=sel.value, val=null, opts=sec.options||[];
    for(var i=0;i<opts.length;i++){
      var o=opts[i];
      var ov=(o&&typeof o==='object')?(o.value!==undefined?o.value:o['value']):o;
      if(String(ov)===String(raw)){ val=parseFloat(ov); break; }
    }
    return (val===null||isNaN(val))?null:val;
  }
  var inp=field.querySelector('.cd040-score');
  if(!inp||inp.value==='') return null;
  var v=parseFloat(inp.value); if(isNaN(v)) return null;
  if(type==='boolean') return v===1?100:0;
  // النسبة المئوية والنumeric كلاهما يُحوَّل من نطاقه إلى 0..100 (الافتراض 0..100 عند NULL)
  var mn=sec.min_value, mx=sec.max_value;
  mn=(mn===null||mn===undefined||mn==='')?0:parseFloat(mn);
  mx=(mx===null||mx===undefined||mx==='')?100:parseFloat(mx);
  if(isNaN(mn)) mn=0; if(isNaN(mx)) mx=100;
  if(mx>mn) return ((v-mn)/(mx-mn))*100;
  return v;
}
function cd040_calc(){
  var total=0, any=false, sch=cd040_currentSchema;
  ((sch&&sch.criteria)||[]).forEach(function(c){
    var cw=parseFloat(c.weight)||0, cSum=0;
    (c.sections||[]).forEach(function(sec){
      var n=cd040_section_score(sec);
      if(n===null) return;
      any=true;
      cSum += n*((parseFloat(sec.weight)||0)/100);
    });
    total += cSum*(cw/100);
  });
  // DIR-UAT-FIXES-PHASE2/2.1: توحيد العرض إلى منزلتين عشريتين (99.75 لا 99.8).
  var score=any?Math.round(total*100)/100:0;
  var sv=document.getElementById('liveScore');if(sv)sv.textContent=cd040_arabic(score.toFixed(2));
  var gv=document.getElementById('liveGrade');if(gv)gv.textContent=cd040_grade_from_scale(score);
}
/* CD-043 v41: تقصّ فوري إلى [min,max] مع إعادة الكتابة داخل الحقل + تلميح خفيف */
function cd040_rangeHint(input,lo,hi,value){
  var host=input.closest('.cd040-field')||input.parentElement; if(!host) return;
  host.style.position='relative';
  var hint=host.querySelector('.cd-range-hint');
  if(!hint){ hint=document.createElement('span'); hint.className='cd-range-hint'; host.appendChild(hint); }
  var edge=parseFloat(value)<=parseFloat(lo)?lo:hi;
  hint.textContent='ⓘ تم ضبط القيمة إلى الحد '+(parseFloat(value)<=parseFloat(lo)?'الأدنى ':'الأقصى ')+cd040_arabic(edge);
  hint.classList.add('show'); input.classList.add('cd-clamped');
  clearTimeout(input._cdRangeTimer);
  input._cdRangeTimer=setTimeout(function(){hint.classList.remove('show');input.classList.remove('cd-clamped');},2200);
}
function cd040_clampInput(input){
  if(input.value==='') return;
  var lo=parseFloat(input.getAttribute('data-min')), hi=parseFloat(input.getAttribute('data-max'));
  if(isNaN(lo)) lo=0; if(isNaN(hi)) hi=100;
  var v=parseFloat(input.value); if(isNaN(v)) return;
  if(!(hi>lo)) return; // نطاق قديم غير صالح — سلوك v40 محفوظ
  var c=Math.max(lo,Math.min(hi,v));
  if(c!==v){ input.value=String(c); cd040_rangeHint(input,lo,hi,c); }
}
function cd040_updateBar(input){
  var max=parseFloat(input.getAttribute('data-max'))||100;
  var min=parseFloat(input.getAttribute('data-min'))||0;
  var v=Math.max(min,Math.min(max,parseFloat(input.value)||min));
  var ctrl=input.closest('.cd040-perc');var fill=ctrl?ctrl.querySelector('.pfill'):null;
  if(fill)fill.style.width=((max>min?((v-min)/(max-min))*100:0))+'%';
  cd040_calc();
}
function cd040_bool(btn){var wrap=btn.parentElement;wrap.querySelectorAll('.cd040-bopt').forEach(function(s){s.classList.remove('sel-yes','sel-no');});var isYes=btn.getAttribute('data-val')==='1';btn.classList.add(isYes?'sel-yes':'sel-no');var hidden=wrap.querySelector('input[type=hidden]');if(hidden){hidden.value=isYes?'1':'0';cd040_calc();}}

/* ===== program picker + filters ===== */
function cd040_loadPrograms(type){
  var card=document.getElementById('programCard');card.style.display='block';
  document.getElementById('contextType').value=type;
  document.getElementById('programLabel').textContent=type==='course'?'📚 الدورة التدريبية':'🏆 الورشة';
  fetch(CD040_APP_URL+'/api/training-programs/list/'+type).then(function(r){return r.json();}).then(function(list){
    cd040_allPrograms=list||[];cd040_filterPrograms();
  }).catch(function(){cd040_allPrograms=[];cd040_filterPrograms();});
}
function cd040_filterPrograms(){
  var bf=document.getElementById('progBranchFilter');
  var df=document.getElementById('progDeptFilter');
  var fromD=document.getElementById('progFromDate').value;
  var toD=document.getElementById('progToDate').value;
  // dept cascade based on branch
  if(bf.value){cd040_loadDepts(bf.value,'progDeptFilter');}
  var branchName=bf.options[bf.selectedIndex]?bf.options[bf.selectedIndex].getAttribute('data-name')||'':'';
  var deptName=df.value?(df.options[df.selectedIndex]?df.options[df.selectedIndex].textContent:''):'';
  var filtered=cd040_allPrograms.filter(function(p){
    if(branchName&&(p.branch_name||'')!==branchName)return false;
    if(deptName&&(p.department_name||'')!==deptName)return false;
    if(fromD){var ps=p.start_date?new Date(p.start_date):null;if(ps&&ps<new Date(fromD))return false;}
    if(toD){var pe=p.end_date?new Date(p.end_date):null;if(pe&&pe>new Date(toD))return false;}
    return true;
  });
  var sel=document.getElementById('programSelect');
  sel.innerHTML='<option value="">— اختر —</option>';
  filtered.forEach(function(p){
    var o=document.createElement('option');o.value=p.id;
    o.textContent=p.title+' — '+(p.branch_name||'')+'/'+(p.department_name||'')+' — '+(p.start_date||'')+' → '+(p.end_date||'');
    o.dataset.branch=(p.branch_name||'—')+(p.department_name?' — '+p.department_name:'');
    o.dataset.dates=(p.start_date||'—')+' → '+(p.end_date||'—');
    o.dataset.trainer=p.responsible_person||'—';
    sel.appendChild(o);
  });
  document.getElementById('progCount').textContent='عرض '+filtered.length+' من '+cd040_allPrograms.length+' برنامج';
  document.getElementById('progInfo').classList.remove('show');
}
function cd040_clearProgFilters(){
  document.getElementById('progBranchFilter').value='';
  document.getElementById('progFromDate').value='';document.getElementById('progToDate').value='';
  var df=document.getElementById('progDeptFilter');df.innerHTML='<option value="">الكل</option>';df.disabled=true;
  cd040_filterPrograms();
}
function cd040_showProgInfo(sel){
  var o=sel.options[sel.selectedIndex];var box=document.getElementById('progInfo');
  if(!o||!o.value){box.classList.remove('show');return;}
  box.classList.add('show');
  document.getElementById('piBranch').textContent=o.dataset.branch||'—';
  document.getElementById('piDates').textContent=o.dataset.dates||'—';
  document.getElementById('piTrainer').textContent=o.dataset.trainer||'—';
}

/* ===== hijri ===== */
function cd040_updateHijri(){
  var d=document.getElementById('evalDate').value;var el=document.getElementById('hijriDisplay');
  if(!d){el.textContent='';return;}
  fetch(CD040_APP_URL+'/api/to-hijri?date='+d).then(function(r){return r.json();}).then(function(data){el.textContent=data.hijri?('الموافق: '+data.hijri):'';}).catch(function(){el.textContent='';});
}

/* ===== preview modal ===== */
function cd040_showPreview(){
  var body=document.getElementById('previewBody');
  var empId=document.getElementById('employee_id').value;
  var tplSel=document.getElementById('templateSelect');
  var tplName=tplSel.options[tplSel.selectedIndex]?tplSel.options[tplSel.selectedIndex].textContent:'—';
  var empName=document.getElementById('empSelName').textContent||document.querySelector('.cd040-locked strong')?.textContent||'—';
  var evalName=document.getElementById('evalNameInput').value||document.getElementById('evalSelName').textContent||'—';
  var evalTitle=document.getElementById('evalTitleInput').value;
  var evalDate=document.getElementById('evalDate').value;
  var progSel=document.getElementById('programSelect');
  var progName=progSel.options[progSel.selectedIndex]&&progSel.options[progSel.selectedIndex].value?progSel.options[progSel.selectedIndex].textContent:'—';
  var html='<div class="cd040-pv-section"><h4>أطراف التقييم</h4>';
  html+='<div class="cd040-pv-row"><span>الموظف</span><span>'+cd040_esc(empName)+'</span></div>';
  html+='<div class="cd040-pv-row"><span>المُقيِّم</span><span>'+cd040_esc(evalName)+(evalTitle?' — '+cd040_esc(evalTitle):'')+'</span></div>';
  html+='<div class="cd040-pv-row"><span>القالب</span><span>'+cd040_esc(tplName)+'</span></div>';
  html+='<div class="cd040-pv-row"><span>البرنامج</span><span>'+cd040_esc(progName)+'</span></div>';
  html+='<div class="cd040-pv-row"><span>تاريخ التقييم</span><span>'+cd040_esc(evalDate)+'</span></div></div>';
  var evalNoteEl=document.getElementById('evaluatorNotes');
  var evalNote=evalNoteEl?evalNoteEl.value.trim():'';
  if(evalNote){
    html+='<div class="cd040-pv-section"><h4>ملاحظة ورأي المقيم</h4><div class="cd040-pv-row"><span>'+cd040_esc(evalNote)+'</span></div></div>';
  }
  // التقدير العام (ناتج النظام) في المعاينة
  var gradeSel=document.getElementById('finalGradeSelect');
  var gradeCard=document.getElementById('manualGradeCard');
  if(gradeSel&&gradeCard&&gradeCard.style.display!=='none'){
    var gradeOpt=gradeSel.options[gradeSel.selectedIndex];
    var gradeTxt=(gradeOpt&&gradeOpt.value)?gradeOpt.textContent:'—';
    html+='<div class="cd040-pv-section"><h4>التقدير العام (ناتج النظام)</h4>';
    html+='<div class="cd040-pv-row"><span>التقدير المختار</span><span>'+cd040_esc(gradeTxt)+'</span></div></div>';
  }
  // criteria values
  var secHtml='';
  document.querySelectorAll('.cd040-sec').forEach(function(sec){
    var ttl=sec.querySelector('.cd040-sec-ttl')?.textContent||'';
    secHtml+='<div style="font-weight:700;color:#0c2823;margin:10px 0 4px;font-size:12px">'+cd040_esc(ttl)+'</div>';
    sec.querySelectorAll('.cd040-field').forEach(function(f){
      var fn=f.querySelector('.cd040-fn')?.textContent||'';
      var type=f.getAttribute('data-type');
      var val='';
      if(type==='percentage'||type==='numeric'){var inp=f.querySelector('input[type=number]');val=inp?inp.value:'';}
      else if(type==='grade'||type==='overall_grade'){var s=f.querySelector('select');val=s?s.value:'';}
      else if(type==='textarea'){var t=f.querySelector('textarea');val=t?t.value:'';}
      else if(type==='boolean'){var h=f.querySelector('input[type=hidden]');val=h?(h.value==='1'?'نعم':h.value==='0'?'لا':''):'';}
      else{var inp=f.querySelector('input[type=text]');val=inp?inp.value:'';}
      if(val)secHtml+='<div class="cd040-pv-row"><span>'+cd040_esc(fn)+'</span><span>'+cd040_esc(val)+'</span></div>';
    });
  });
  if(secHtml)html+='<div class="cd040-pv-section"><h4>إجابات المعايير</h4>'+secHtml+'</div>';
  // score
  var live=document.getElementById('liveScore');
  if(live){html+='<div class="cd040-pv-score"><div style="font-size:11px;opacity:.8">الدرجة المحسوبة</div><div class="v">'+live.textContent+'</div><div style="font-size:11px">'+(document.getElementById('liveGrade')?.textContent||'')+'</div></div>';}
  body.innerHTML=html;
  document.getElementById('previewModal').classList.add('show');
}
function cd040_closePreview(){document.getElementById('previewModal').classList.remove('show');}
function cd040_confirmSave(){cd040_closePreview();cd040_save();}

/* ===== save ===== */
document.getElementById('unifiedEvalForm').addEventListener('submit',function(e){e.preventDefault();cd040_save();});
function cd040_save(){
  var empId=document.getElementById('employee_id').value;
  var tplId=document.getElementById('template_id_hidden').value;
  if(!empId||empId<1){cd040_toast('⚠️ اختر الموظف أولًا','#c62828');return;}
  if(!tplId||tplId<1){cd040_toast('⚠️ اختر القالب أولًا','#c62828');return;}
  var btn=document.getElementById('saveBtn');btn.disabled=true;btn.textContent='⏳ جارٍ الحفظ...';
  var formData=new FormData(document.getElementById('unifiedEvalForm'));
  fetch(CD040_APP_URL+'/evaluations/save-unified',{method:'POST',body:formData,headers:{'X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){return r.json();})
    .then(function(res){
      btn.disabled=false;btn.textContent='💾 حفظ التقييم';
      if(res.success){cd040_toast('✅ '+res.message,'#1b6b32');setTimeout(function(){window.location.href=CD040_APP_URL+'/evaluations/show/'+res.evaluation_id;},1200);}
      else{cd040_toast('❌ '+(res.error||'فشل الحفظ'),'#c62828');}
    }).catch(function(){btn.disabled=false;btn.textContent='💾 حفظ التقييم';cd040_toast('❌ خطأ في الاتصال','#c62828');});
}
function cd040_toast(msg,color){
  var t=document.createElement('div');t.className='cd040-toast';t.textContent=msg;t.style.background=color||'#1b6b32';t.style.color='#fff';
  document.body.appendChild(t);setTimeout(function(){t.classList.add('show');},10);
  setTimeout(function(){t.classList.remove('show');setTimeout(function(){t.remove();},300);},2800);
}
function cd040_reset(){
  document.querySelectorAll('.cd040-score').forEach(function(i){i.value='';});
  document.querySelectorAll('.pfill').forEach(function(f){f.style.width='0%';});
  document.querySelectorAll('.cd040-bopt').forEach(function(b){b.classList.remove('sel-yes','sel-no');});
  document.querySelectorAll('textarea').forEach(function(t){if(t.name!=='evaluator_notes')t.value='';});
  var gs=document.getElementById('finalGradeSelect'); if(gs){ gs.value=''; cd040_onGradeChange(gs); }
  cd040_calc();
}

/* ===== init ===== */
document.addEventListener('DOMContentLoaded',function(){
  cd040_updateHijri();
  document.getElementById('evalDate').addEventListener('change',cd040_updateHijri);
  if(document.getElementById('finalGradeSelect')){ cd040_onGradeChange(document.getElementById('finalGradeSelect')); }
  if(CD040_MODE==='edit'&&CD040_EVAL_TEMPLATE_ID>0){cd040_onTemplate(CD040_EVAL_TEMPLATE_ID);}
});
</script>
<script src="<?= APP_URL ?>/public/js/qa-popover.js"></script>
<?php require_once APP_ROOT . '/app/Views/layouts/footer.php'; ?>
