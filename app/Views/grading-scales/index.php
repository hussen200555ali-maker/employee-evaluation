<?php
// المسار: app/Views/grading-scales/index.php
// DIR-GRADING-SCALES-UI-REDESIGN-V1.0 — هوية مؤسسية معزولة (gs-) — طبقة عرض فقط.
require_once APP_ROOT . '/app/Views/layouts/header.php';

// DIR-GRADING-SCALES-ALIAS-V1.0 — الاسم المعروض مستقل عن الاسم المخزَّن.
// لا تغيير في DB/POST: الأماكن التي تقرأ 'السلم الخماسي' في التقارير تبقى سليمة.
$gsCanonicalName = 'السلم الخماسي'; // قيمة DB والـ POST — مخفية تماماً عن المستخدم
$gsDisplayName  = 'سلم التقديرات';  // الاسم الثابت المعروض في الواجهة فقط

// تجميع العرض فقط: لا تغيير في مصدر البيانات ولا في ترتيبها القادم من الموديل.
$gsGroups = [];
$gsActiveCount = 0;
foreach (($scales ?? []) as $gsScale) {
    $gsName = (string)$gsScale->scale_name;
    if (!isset($gsGroups[$gsName])) {
        $gsGroups[$gsName] = ['rows' => [], 'active' => 0];
    }
    $gsGroups[$gsName]['rows'][] = $gsScale;
    if (!empty($gsScale->is_active)) {
        $gsActiveCount++;
        $gsGroups[$gsName]['active']++;
    }
}
$gsScaleNames = array_keys($gsGroups);
$gsTotalCount = array_sum(array_map(function ($g) { return count($g['rows']); }, $gsGroups));
?>
<link rel="stylesheet" href="<?= APP_URL ?>/public/css/grading-scales-ui.css?v=1.3">

<div class="gs-page" id="gsPage">

    <!-- ===================== Hero ===================== -->
    <section class="gs-hero">
        <div class="gs-hero__row">
            <div>
                <h2 class="gs-hero__title"><i class="fas fa-star"></i> إدارة سلم التقديرات</h2>
                <p class="gs-hero__sub">
                    القيمة الرقمية هي حلقة الوصل بين الدرجة والتقدير في التقارير. لا تتداخل نطاقات الدرجات داخل السلم الواحد.
                    ألوان الشارات أدناه <strong>اشتقاقية للعرض فقط</strong> ولا تُحفظ في قاعدة البيانات.
                </p>
            </div>
            <div class="gs-hero__meta">
                <span class="gs-chip gs-chip--locked"><i class="fas fa-lock"></i> <?= htmlspecialchars($gsDisplayName, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="gs-chip"><i class="fas fa-circle-check"></i> <?= $gsActiveCount ?> نشط</span>
                <a class="gs-btn gs-btn--gold" href="#gsAddPanel"><i class="fas fa-plus"></i> إضافة درجة</a>
            </div>
        </div>
    </section>

    <!-- ===================== Toolbar (client-side only) ===================== -->
    <section class="gs-toolbar" aria-label="بحث وتصفية سلم التقديرات">
        <div class="gs-toolbar__search">
            <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" id="gsSearch" autocomplete="off" aria-label="بحث في التقديرات"
                   placeholder="ابحث بالتقدير أو النطاق أو القيمة...">
        </div>
        <select id="gsStatusFilter" aria-label="تصفية حسب الحالة">
            <option value="">كل الحالات</option>
            <option value="active">مفعّل</option>
            <option value="inactive">غير مفعّل</option>
        </select>
        <select id="gsSort" aria-label="ترتيب النتائج">
            <option value="default">الترتيب الافتراضي</option>
            <option value="label">حسب التقدير</option>
            <option value="numeric">القيمة الرقمية (الأعلى)</option>
            <option value="range">حسب نطاق الدرجة</option>
        </select>
        <span class="gs-count" id="gsResultCount" aria-live="polite"><?= $gsTotalCount ?> من <?= $gsTotalCount ?> درجة</span>
    </section>

    <!-- ===================== Helper: تعديلات غير محفوظة + حفظ الكل ===================== -->
    <div class="gs-notice gs-hidden" id="gsDirtyNotice" role="status">
        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
        <span id="gsDirtyText">لديك تعديلات غير محفوظة في الجدول. احفظها أولاً قبل إضافة تقدير جديد.</span>
        <button type="button" class="gs-btn gs-btn--primary gs-btn--sm" id="gsSaveAll">
            <i class="fas fa-save"></i> حفظ كل التعديلات
        </button>
    </div>

    <!-- ===================== Add panel: نفس الفورم ونفس أسماء الحقول ===================== -->
    <section class="gs-panel" id="gsAddPanel">
        <div class="gs-panel__head">
            <div>
                <h3 class="gs-panel__title"><i class="fas fa-plus-circle"></i> إضافة درجة إلى سلم التقديرات</h3>
                <p class="gs-panel__hint">السلم ثابت؛ أضف التقدير ونطاق الدرجة، وستظهر معاينة فورية قبل الحفظ.</p>
            </div>
            <span class="gs-panel__tag"><i class="fas fa-shield-halved"></i> POST /grading-scales</span>
        </div>

        <form id="gsAddForm" class="gs-form" method="POST" action="<?= APP_URL ?>/grading-scales">
            <?= csrf_field() ?>
            <div class="gs-form__grid">
                <div class="gs-field gs-field--wide">
                    <span class="gs-label">السلم</span>
                    <div class="gs-locked" aria-readonly="true">
                        <i class="fas fa-lock"></i>
                        <span><?= htmlspecialchars($gsDisplayName, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="gs-locked__hint">الاسم ثابت ولا يمكن تغييره</span>
                    </div>
                    <input type="hidden" id="scale_name" name="scale_name"
                           value="<?= htmlspecialchars($gsCanonicalName, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="gs-field">
                    <label class="gs-label" for="grade_label">التقدير</label>
                    <input class="gs-input" id="grade_label" name="grade_label" maxlength="50" required placeholder="مثال: ممتاز">
                </div>
                <div class="gs-field">
                    <label class="gs-label" for="min_value">الدرجة من</label>
                    <input class="gs-input" id="min_value" name="min_value" type="number" min="0" max="100" step="0.01" required placeholder="0.00">
                </div>
                <div class="gs-field">
                    <label class="gs-label" for="max_value">الدرجة إلى</label>
                    <input class="gs-input" id="max_value" name="max_value" type="number" min="0" max="100" step="0.01" required placeholder="100.00">
                </div>
                <div class="gs-field">
                    <label class="gs-label" for="numeric_value">القيمة الرقمية</label>
                    <input class="gs-input" id="numeric_value" name="numeric_value" type="number" min="0" max="9.99" step="0.01" required placeholder="5.00">
                </div>
                <div class="gs-field">
                    <label class="gs-label" for="sort_order">ترتيب العرض</label>
                    <input class="gs-input" id="sort_order" name="sort_order" type="number" min="0" value="0">
                </div>
            </div>

            <div class="gs-conflict gs-hidden" id="gsAddHint" role="status" aria-live="polite"></div>
            <div class="gs-conflict gs-hidden" id="gsAddBlocked" role="alert"></div>

            <div class="gs-form__foot">
                <div class="gs-preview" aria-live="polite">
                    <span class="gs-preview__label"><i class="fas fa-eye"></i> معاينة</span>
                    <span class="gs-preview__range" id="gsRangePreview">—</span>
                    <span class="gs-badge gs-badge--neutral" id="gsGradePreview">التقدير</span>
                </div>
                <label class="gs-switch" for="is_active_new">
                    <input class="gs-switch__input" id="is_active_new" name="is_active" type="checkbox" checked>
                    <span class="gs-switch__track" aria-hidden="true"></span>
                    <span class="gs-switch__text">مفعّل</span>
                </label>
                <button class="gs-btn gs-btn--primary" type="submit"><i class="fas fa-plus"></i> حفظ الدرجة</button>
            </div>
        </form>
    </section>

    <!-- ===================== Scale groups + tables ===================== -->
    <?php if (empty($gsGroups)): ?>
        <div class="gs-empty">
            <i class="fas fa-folder-open"></i>
            <h4>لا توجد تقديرات معرّفة بعد.</h4>
            <p>أضف أول تقدير من البطاقة أعلاه ليظهر في سلم التقديرات.</p>
        </div>
    <?php else: ?>
        <?php foreach ($gsGroups as $gsGroupName => $gsGroup): ?>
            <section class="gs-group" data-group="<?= htmlspecialchars($gsGroupName, ENT_QUOTES, 'UTF-8') ?>">
                <header class="gs-group__head">
                    <h3 class="gs-group__title"><i class="fas fa-layer-group"></i> <?= htmlspecialchars($gsDisplayName, ENT_QUOTES, 'UTF-8') ?></h3>
                    <div class="gs-group__meta">
                        <span class="gs-chip gs-chip--light"><?= count($gsGroup['rows']) ?> درجة</span>
                        <span class="gs-chip gs-chip--light"><i class="fas fa-circle-check"></i> <?= $gsGroup['active'] ?> مفعّل</span>
                    </div>
                </header>

                <div class="gs-table-wrap">
                    <table class="gs-table">
                        <thead>
                            <tr>
                                <th>السلم</th>
                                <th>التقدير</th>
                                <th>من</th>
                                <th>إلى</th>
                                <th>المعاينة</th>
                                <th>القيمة الرقمية</th>
                                <th>الترتيب</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody class="gs-tbody">
                            <?php foreach ($gsGroup['rows'] as $scale): ?>
                                <?php $gsId = (int)$scale->id; ?>
                                <?php $gsScaleNameAttr = htmlspecialchars($scale->scale_name, ENT_QUOTES, 'UTF-8'); ?>
                                <?php $gsLabelAttr = htmlspecialchars($scale->grade_label, ENT_QUOTES, 'UTF-8'); ?>
                                <?php $gsMin = htmlspecialchars((string)$scale->min_value, ENT_QUOTES, 'UTF-8'); ?>
                                <?php $gsMax = htmlspecialchars((string)$scale->max_value, ENT_QUOTES, 'UTF-8'); ?>
                                <?php $gsNumeric = htmlspecialchars((string)$scale->numeric_value, ENT_QUOTES, 'UTF-8'); ?>
                                <?php $gsSearchAttr = htmlspecialchars(
                                    $gsCanonicalName . ' ' . $gsDisplayName . ' ' .
                                    $scale->grade_label . ' ' . $scale->min_value . ' ' . $scale->max_value . ' ' . $scale->numeric_value,
                                    ENT_QUOTES, 'UTF-8'
                                ); ?>

                                <tr class="gs-row"
                                    data-status="<?= $scale->is_active ? 'active' : 'inactive' ?>"
                                    data-scale="<?= $gsScaleNameAttr ?>"
                                    data-saved-min="<?= $gsMin ?>"
                                    data-saved-max="<?= $gsMax ?>"
                                    data-label="<?= $gsLabelAttr ?>"
                                    data-min="<?= $gsMin ?>"
                                    data-max="<?= $gsMax ?>"
                                    data-numeric="<?= $gsNumeric ?>"
                                    data-order="<?= (int)$scale->sort_order ?>"
                                    data-search="<?= $gsSearchAttr ?>">
                                    <td data-label="السلم">
                                        <!-- عقد التعديل: نفس المعرّف ونفس المسار ونفس الحقول المخفية -->
                                        <form id="update-<?= $gsId ?>" method="POST" action="<?= APP_URL ?>/grading-scales" class="gs-hidden-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= $gsId ?>">
                                            <input type="hidden" form="update-<?= $gsId ?>" name="scale_name"
                                                   value="<?= htmlspecialchars($gsCanonicalName, ENT_QUOTES, 'UTF-8') ?>">
                                        </form>
                                        <div class="gs-locked gs-locked--compact" aria-readonly="true">
                                            <i class="fas fa-lock"></i> <?= htmlspecialchars($gsDisplayName, ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    </td>
                                    <td data-label="التقدير">
                                        <input form="update-<?= $gsId ?>" class="gs-input gs-input--compact" name="grade_label" maxlength="50" value="<?= $gsLabelAttr ?>" required>
                                    </td>
                                    <td data-label="من">
                                        <input form="update-<?= $gsId ?>" class="gs-input gs-input--compact gs-input--num" name="min_value" type="number" min="0" max="100" step="0.01" value="<?= $gsMin ?>" required>
                                    </td>
                                    <td data-label="إلى">
                                        <input form="update-<?= $gsId ?>" class="gs-input gs-input--compact gs-input--num" name="max_value" type="number" min="0" max="100" step="0.01" value="<?= $gsMax ?>" required>
                                    </td>
                                    <td data-label="المعاينة">
                                        <span class="gs-range" data-role="range"><?= $gsMin ?> – <?= $gsMax ?></span>
                                        <span class="gs-badge gs-badge--neutral" data-role="badge"><?= $gsLabelAttr ?></span>
                                    </td>
                                    <td data-label="القيمة الرقمية">
                                        <input form="update-<?= $gsId ?>" class="gs-input gs-input--compact gs-input--num" name="numeric_value" type="number" min="0" max="9.99" step="0.01" value="<?= $gsNumeric ?>" required>
                                    </td>
                                    <td data-label="الترتيب">
                                        <input form="update-<?= $gsId ?>" class="gs-input gs-input--compact gs-input--num" name="sort_order" type="number" min="0" value="<?= (int)$scale->sort_order ?>">
                                    </td>
                                    <td data-label="الحالة">
                                        <label class="gs-switch gs-switch--sm" for="active-<?= $gsId ?>">
                                            <input form="update-<?= $gsId ?>" class="gs-switch__input" id="active-<?= $gsId ?>" name="is_active" type="checkbox" <?= $scale->is_active ? 'checked' : '' ?>>
                                            <span class="gs-switch__track" aria-hidden="true"></span>
                                            <span class="gs-switch__text"><?= $scale->is_active ? 'مفعّل' : 'غير مفعّل' ?></span>
                                        </label>
                                    </td>
                                    <td data-label="الإجراءات">
                                        <div class="gs-actions">
                                            <span class="gs-dirty gs-hidden" data-role="dirty"><i class="fas fa-pen"></i> تعديلات غير محفوظة</span>
                                            <button class="gs-btn gs-btn--gold gs-btn--sm" form="update-<?= $gsId ?>" type="submit" aria-label="حفظ التقدير <?= $gsId ?>">
                                                <i class="fas fa-save"></i> <span data-role="saveLabel">حفظ</span>
                                            </button>
                                            <!-- لا confirm(): الزر يفتح الـ Modal ثم يرسل نفس الفورم المخفي -->
                                            <button class="gs-btn gs-btn--danger gs-btn--sm gs-delete" form="delete-<?= $gsId ?>" type="submit"
                                                    data-id="<?= $gsId ?>" data-name="<?= $gsLabelAttr ?>"
                                                    data-scale="<?= htmlspecialchars($gsDisplayName, ENT_QUOTES, 'UTF-8') ?>"
                                                    aria-label="حذف التقدير <?= $gsLabelAttr ?>">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                            <!-- عقد الحذف: نفس المعرّف ونفس المسار ونفس البارامترات (id + _token) -->
                                            <form id="delete-<?= $gsId ?>" method="POST" action="<?= APP_URL ?>/grading-scales/delete" class="gs-hidden-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= $gsId ?>">
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- نتيجة فارغة بعد الفلترة -->
    <div class="gs-empty gs-hidden" id="gsNoResults">
        <i class="fas fa-filter"></i>
        <h4>لا توجد نتائج مطابقة.</h4>
        <p>جرّب تغيير كلمة البحث أو الفلاتر.</p>
    </div>

    <!-- ===================== Delete modal (بدل confirm) ===================== -->
    <div class="gs-modal" id="gsDeleteModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="gsDeleteTitle">
        <div class="gs-modal__dialog" role="document">
            <div class="gs-modal__head" id="gsDeleteTitle">
                <span class="gs-modal__icon"><i class="fas fa-triangle-exclamation"></i></span>
                تأكيد حذف التقدير
            </div>
            <div class="gs-modal__body">
                <p class="gs-modal__question">هل أنت متأكد من حذف التقدير <strong id="gsDeleteName"></strong>؟</p>
                <p class="gs-modal__scope" id="gsDeleteScale"></p>
                <div class="gs-callout"><i class="fas fa-circle-info"></i> سيُحذف السجل من سلم التقديرات فقط، ولا يمكن التراجع عن العملية.</div>
                <p class="gs-callout gs-callout--warn gs-hidden" id="gsDeleteLastWarning">
                    <i class="fas fa-triangle-exclamation"></i> هذه آخر درجة في السلم؛ حذفها سيوقف تصنيف التقارير الجديدة.
                </p>
            </div>
            <div class="gs-modal__foot">
                <button type="button" class="gs-btn gs-btn--ghost" id="gsDeleteCancel">إلغاء</button>
                <button type="button" class="gs-btn gs-btn--danger" id="gsDeleteConfirm"><i class="fas fa-trash-alt"></i> تأكيد الحذف</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= APP_URL ?>/public/js/grading-scales-ui.js?v=1.3"></script>

<?php
require_once APP_ROOT . '/app/Views/layouts/footer.php';
