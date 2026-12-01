<?php 
// المسار: app/Views/builder/index.php (النسخة النهائية والموحدة)
require_once APP_ROOT . '/app/Views/layouts/header-builder.php'; 
?>
<link rel="stylesheet" href="<?php echo APP_URL; ?>/public/css/builder.css">

<div class="form-builder-container">

    <!-- 1. الشريط الجانبي: مكتبة العناصر -->
    <aside class="sidebar-panel">
        <div class="sidebar-header">
            <a href="<?php echo APP_URL; ?>/templates" class="btn btn-light btn-sm">
                <i class="fas fa-arrow-right"></i> العودة
            </a>
            <h5 class="mb-0">مكتبة العناصر</h5>
        </div>
        <div class="element-library">
            <div class="element-group">
                <h6><i class="fas fa-layer-group"></i> العناصر الأساسية</h6>
                <div class="draggable-element" data-type="criterion" draggable="true">
                    <i class="fas fa-folder-plus text-primary"></i>
                    <div>
                        <strong>معيار جديد</strong>
                        <small>حاوية رئيسية لمجموعة من الأقسام.</small>
                    </div>
                </div>
            </div>
            <div class="element-group">
                <h6><i class="fas fa-tasks"></i> أنواع الأقسام</h6>
                <div class="draggable-element" data-type="section" data-section-type="percentage" draggable="true">
                    <i class="fas fa-percent text-success"></i>
                    <div><strong>قسم نسبة مئوية</strong><small>إدخال قيمة من 0 إلى 100.</small></div>
                </div>
                <div class="draggable-element" data-type="section" data-section-type="numeric" draggable="true">
                    <i class="fas fa-hashtag text-info"></i>
                    <div><strong>قسم رقمي</strong><small>إدخال قيمة ضمن نطاق.</small></div>
                </div>
                <div class="draggable-element" data-type="section" data-section-type="grade" draggable="true">
                    <i class="fas fa-star text-warning"></i>
                    <div><strong>قسم تقدير</strong><small>اختيار من قائمة (ممتاز، جيد...).</small></div>
                </div>
                <div class="draggable-element" data-type="section" data-section-type="boolean" draggable="true">
                    <i class="fas fa-check-circle text-secondary"></i>
                    <div><strong>قسم نعم/لا</strong><small>إجابة منطقية بسيطة.</small></div>
                </div>
                <div class="draggable-element" data-type="section" data-section-type="formula" draggable="true">
                    <i class="fas fa-calculator text-danger"></i>
                    <div><strong>قسم صيغة حسابية</strong><small>صيغة Excel مثل =B2/C2*100.</small></div>
                </div>
                <div class="draggable-element" data-type="section" data-section-type="auto" draggable="true">
                    <i class="fas fa-cog text-muted"></i>
                    <div><strong>قسم تلقائي</strong><small>بيانات من النظام تلقائياً.</small></div>
                </div>
                <div class="draggable-element" data-type="section" data-section-type="helper" draggable="true">
                    <i class="fas fa-database text-primary"></i>
                    <div><strong>حقل مساعد للحسابات</strong><small>مدخل لعمليات الصيغ (لا يُحتسب).</small></div>
                </div>
            </div>
            <!-- CD-023: عناصر التقييم الوصفي -->
            <div class="element-group">
                <h6><i class="fas fa-pen-alt"></i> التقييم الوصفي (CD-023)</h6>
                <div class="draggable-element" data-type="section" data-section-type="textarea" draggable="true">
                    <i class="fas fa-align-right text-secondary"></i>
                    <div><strong>قسم نصي</strong><small>إجابة وصفية حرة (Textarea) — لا وزن.</small></div>
                </div>
                <!-- CD-040.3: التقدير العام لم يعد عنصرًا قابلًا للسحب — أصبح «ناتج نظام»
                     يظهر تلقائيًا في أسفل الاستمارة للقوالب الوصفية/المختلطة -->
                <div class="element-info-note" style="padding:10px;background:#fffbf3;border:1px solid #c8943f;border-radius:6px;font-size:11px;color:#0c2823">
                    <i class="fas fa-trophy" style="color:#c8943f"></i>
                    <strong>التقدير العام</strong> — ناتج نظام تلقائي في أسفل الاستمارة (للأوضاع الوصفية/المختلطة). لا يُسحب كعنصر.
                </div>
            </div>
        </div>
    </aside>

    <!-- 2. مساحة العمل الرئيسية -->
    <main class="main-workspace">
        <div class="toolbar">
            <form id="builderForm" method="POST" action="<?php echo APP_URL; ?>/builder/save">
                <?= csrf_field() ?>
                
                <?php if ($isEditing): ?>
                    <input type="hidden" name="template_id" value="<?php echo $template['id']; ?>">
                <?php endif; ?>
                
                <div id="structure-hidden-fields"></div>

                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0"><i class="fas fa-drafting-compass me-2"></i><?php echo $pageTitle; ?></h4>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?php echo APP_URL; ?>/templates" class="btn btn-light border"><i class="fas fa-arrow-right me-1"></i> العودة</a>
                        <button type="button" class="btn btn-outline-secondary" data-action="preview"><i class="fas fa-eye"></i> معاينة</button>
                        <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> حفظ الاستمارة</button>
                    </div>
                </div>

                <div class="row g-3 mt-2">
                    <div class="col-md-4">
                        <div class="form-floating">
                            <input type="text" class="form-control" id="template_name" name="template_name" placeholder="اسم الاستمارة" required value="<?php echo htmlspecialchars($template['template_name'] ?? ''); ?>">
                            <label for="template_name">اسم الاستمارة *</label>
                        </div>
                    </div>
                    <div class="col-md-3">
<!-- CD-026.2 UI active — skill في القائمة المنسدلة -->
                        <div class="form-floating">
                            <?php
                            $tt = $template['target_type'] ?? 'employee';
                            $tpApprovedTypes = [
                                'employee' => 'موظف فردي عام',
                                'employee_in_course' => 'موظف داخل دورة',
                                'employee_in_workshop' => 'موظف داخل ورشة',
                                'skill' => 'تقييم مهاري (skill)',
                            ];
                            ?>
                            <select class="form-select" id="target_type" name="target_type">
                                <?php foreach ($tpApprovedTypes as $tpTypeValue => $tpTypeLabel): ?>
                                    <option value="<?= htmlspecialchars($tpTypeValue, ENT_QUOTES) ?>" <?= $tt === $tpTypeValue ? 'selected' : '' ?>><?= htmlspecialchars($tpTypeLabel, ENT_QUOTES) ?></option>
                                <?php endforeach; ?>
                                <?php if (!isset($tpApprovedTypes[$tt])): ?>
                                    <option value="<?= htmlspecialchars((string)$tt, ENT_QUOTES) ?>" selected><?= htmlspecialchars((string)$tt, ENT_QUOTES) ?> (نوع قديم - خارج النطاق)</option>
                                <?php endif; ?>
                            </select>
                            <label for="target_type">نوع القالب (4 أنواع معتمدة)</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-floating">
                            <?php $mode = $template['evaluation_mode'] ?? 'numeric'; ?>
                            <select class="form-select" id="evaluation_mode" name="evaluation_mode">
                                <option value="numeric" <?= $mode === 'numeric' ? 'selected' : '' ?>>عددي</option>
                                <option value="descriptive" <?= $mode === 'descriptive' ? 'selected' : '' ?>>وصفي</option>
                                <option value="mixed" <?= $mode === 'mixed' ? 'selected' : '' ?>>مختلط</option>
                            </select>
                            <label for="evaluation_mode">نمط التقييم</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-floating">
                            <?php $frequency = $template['evaluation_frequency'] ?? 'yearly'; ?>
                            <select class="form-select" id="evaluation_frequency" name="evaluation_frequency">
                                <option value="yearly" <?= $frequency === 'yearly' ? 'selected' : '' ?>>سنوي</option>
                                <option value="quarterly" <?= $frequency === 'quarterly' ? 'selected' : '' ?>>ربع سنوي</option>
                                <option value="monthly" <?= $frequency === 'monthly' ? 'selected' : '' ?>>شهري</option>
                                <option value="ad-hoc" <?= $frequency === 'ad-hoc' ? 'selected' : '' ?>>حسب الحاجة</option>
                            </select>
                            <label for="evaluation_frequency">دورية القالب</label>
                        </div>
                    </div>
                    <div class="col-md-3" id="pos-wrapper">
                        <div class="form-floating">
                            <select class="form-select" id="target_position_id" name="target_position_id">
                                <option value="">-- قالب عام (لكل المناصب) --</option>
                                <?php if (!empty($positions)): ?>
                                    <?php foreach ($positions as $position): ?>
                                        <option value="<?php echo $position->id; ?>" 
                                            <?php echo (isset($template) && isset($template['target_position_id']) && $template['target_position_id'] == $position->id) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($position->title); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <label for="target_position_id">المنصب (للفردي فقط)</label>
                        </div>
                    </div>
                    <div class="col-md-2" id="unit-scope-wrapper" style="display:none;">
                        <div class="form-floating">
                            <?php $us = $template['unit_scope'] ?? ''; ?>
                            <select class="form-select" id="unit_scope" name="unit_scope">
                                <option value="">-- عام (فرع+قسم) --</option>
                                <option value="branch" <?= $us==='branch'?'selected':'' ?>>فرع فقط</option>
                                <option value="department" <?= $us==='department'?'selected':'' ?>>قسم فقط</option>
                            </select>
                            <label for="unit_scope">نطاق الوحدة</label>
                        </div>
                    </div>
                    <div class="col-md-2 d-flex align-items-center pt-3" id="active-wrapper">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?php echo (isset($template['is_active']) && $template['is_active'] == 1) ? 'checked' : (!isset($template) ? 'checked' : ''); ?>>
                            <label class="form-check-label" for="is_active">نشط</label>
                        </div>
                    </div>
                </div>
                <script>document.addEventListener('DOMContentLoaded',function(){const t=document.getElementById('target_type'),p=document.getElementById('pos-wrapper'),u=document.getElementById('unit-scope-wrapper');function tog(){const v=t.value;p.style.display=(v==='employee'||v==='skill')?'':'none';u.style.display=(v==='unit')?'':'none';}t.addEventListener('change',tog);tog();const m={employee:{c:'معيار',s:'بند'},employee_in_course:{c:'معيار مشاركة',s:'هدف تدريبي'},employee_in_workshop:{c:'معيار مشاركة',s:'هدف'},course:{c:'محور',s:'عنصر'},workshop:{c:'محور',s:'فقرة'},unit:{c:'مهمة تشغيلية',s:'هدف تشغيلي'},admin:{c:'معيار إداري',s:'عمود/صف'},skill:{c:'مهارة',s:'مؤشر مهاري'}};t.addEventListener('change',e=>{const l=m[e.target.value];if(!l)return;document.querySelectorAll('.element-group h6').forEach(h=>{if(h.textContent.includes('العناصر')||h.textContent.includes('معيار'))h.innerHTML='<i class=\"fas fa-layer-group\"></i> '+l.c;});});});</script>
                <div class="form-floating mt-3">
                    <textarea class="form-control" placeholder="وصف الاستمارة" id="template_description" name="template_description" style="height: 70px"><?php echo htmlspecialchars($template['template_description'] ?? ''); ?></textarea>
                    <label for="template_description">وصف الاستمارة (اختياري)</label>
                </div>
            </form>
        </div>
        
        <!-- DIR-TEMPLATES-UI-REDESIGN-V1.1: callout موحّد بدل alert() — بلا تغيير في منطق التحقق -->
        <div class="tp-callout" id="tpBuilderCallout" role="alert">
            <i class="fas fa-circle-exclamation"></i>
            <span class="tp-callout__text" id="tpBuilderCalloutText"></span>
            <button type="button" class="tp-callout__close" id="tpBuilderCalloutClose" aria-label="إخفاء">&times;</button>
        </div>

        <div class="row g-3 align-items-center mt-1 p-3 bg-light border-top border-bottom">
            <div class="col-md-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="auto-distribute-weights" checked>
                    <label class="form-check-label small" for="auto-distribute-weights">توزيع تلقائي للأوزان</label>
                </div>
            </div>
            <div class="col-md-8 d-flex justify-content-end">
                <div class="d-flex align-items-center">
                    <span class="me-2 small fw-bold">إجمالي وزن الاستمارة:</span>
                    <span id="total-weight-indicator" class="weight-badge total">0.0%</span>
                </div>
            </div>
        </div>

        <div class="workspace-canvas">
            <div id="form-structure-container"></div>
            <div class="drop-zone main-drop-zone" id="mainDropZone">
                <i class="fas fa-plus"></i><span>اسحب "معيار جديد" إلى هنا للبدء</span>
            </div>
        </div>
    </main>

    <!-- 3. لوحة الخصائص الجانبية -->
    <aside class="properties-panel">
        <div class="sidebar-header">
            <h5 class="mb-0">الخصائص</h5>
        </div>
        <div class="properties-body">
            <div id="properties-content">
                <div class="no-selection-message">
                    <i class="fas fa-mouse-pointer"></i>
                    <p>اضغط على أي عنصر لعرض خصائصه وتعديلها.</p>
                </div>
            </div>
        </div>
    </aside>

</div>

<script>
    const isEditing = <?php echo json_encode($isEditing); ?>;
    const initialFormStructure = <?php echo $formStructureJson; ?>;
    // CD-023: أسماء السلالم النشطة (لخصائص "التقدير العام")
    const gradingScaleNames = <?php echo json_encode($gradingScaleNames ?? []); ?>;
</script>

<script>
/* DIR-TEMPLATES-UI-REDESIGN-V1.1 — تحسينات عرض فقط:
   بطاقات قابلة للطي + شريط وزن لكل معيار + callout بدل alert().
   لا يلمس builder.js ولا أي معرّف أو class أو حقل مخفي أصلي. */
(function () {
    'use strict';
    var host = document.getElementById('form-structure-container');

    function pctFromBadge(badge) {
        var raw = String(badge ? badge.textContent : '').replace(/[^\d.,]/g, '').replace(',', '.');
        var value = parseFloat(raw);
        return isNaN(value) ? 0 : value;
    }

    function decorateCriterion(wrapper) {
        var header = wrapper.querySelector(':scope > .criterion-header');
        if (!header) { return; }

        if (!header.querySelector(':scope > .tp-fold')) {
            var fold = document.createElement('button');
            fold.type = 'button';
            fold.className = 'tp-fold';
            fold.title = 'طي / توسيع المعيار';
            fold.setAttribute('aria-label', 'طي أو توسيع المعيار');
            fold.innerHTML = '<i class="fas fa-chevron-up"></i>';
            fold.addEventListener('click', function (e) {
                e.stopPropagation();
                var collapsed = wrapper.classList.toggle('tp-collapsed');
                fold.innerHTML = collapsed ? '<i class="fas fa-chevron-down"></i>' : '<i class="fas fa-chevron-up"></i>';
            });
            header.appendChild(fold);
        }

        if (!header.querySelector(':scope > .tp-weightbar')) {
            var badge = header.querySelector('.weight-badge');
            var value = pctFromBadge(badge);
            var bar = document.createElement('div');
            bar.className = 'tp-weightbar' + (value > 0 && Math.abs(value - 100) > 0.01 ? ' is-invalid' : '');
            bar.style.setProperty('--tp-fill', Math.max(0, Math.min(100, value)) + '%');
            bar.innerHTML = '<i></i>';
            bar.title = 'مجموع أوزان الأقسام المرجَّحة: ' + value.toFixed(2) + '%';
            header.appendChild(bar);
        }
    }

    function decorateAll() {
        if (!host) { return; }
        Array.prototype.forEach.call(host.querySelectorAll('.criterion-wrapper'), decorateCriterion);
    }

    if (host) {
        decorateAll();
        if (typeof MutationObserver !== 'undefined') {
            new MutationObserver(decorateAll).observe(host, { childList: true, subtree: true });
        }
    }

    var box = document.getElementById('tpBuilderCallout');
    var text = document.getElementById('tpBuilderCalloutText');
    var close = document.getElementById('tpBuilderCalloutClose');

    function showCallout(message) {
        if (!box || !text) { return; }
        text.textContent = String(message == null ? '' : message);
        box.classList.add('is-visible');
    }
    function hideCallout() {
        if (box) { box.classList.remove('is-visible'); }
    }
    if (close) { close.addEventListener('click', hideCallout); }

    // رسائل التحقق من builder.js تظهر كـ callout داخل الصفحة
    // مع الإبقاء على شرط التحقق ومنع الحفظ كما هو تماماً.
    window.alert = showCallout;
})();
</script>

<?php 
require_once APP_ROOT . '/app/Views/layouts/footer-builder.php'; 
?>
