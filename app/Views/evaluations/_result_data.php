<?php
/**
 * CD-043-EVAL-DOC-RESULT-V1.0 — بيانات نتيجة التقييم لوثائق التقييم.
 * قراءة فقط: لا يكتب في DB، ولا يغيّر منطق الحفظ أو المسارات.
 * المتغيرات المتوقعة: $evaluation (object)، $template (array)
 * الناتج: $evResult (array)
 */
if (!isset($evaluation) || !is_object($evaluation)) {
    $evaluation = new \stdClass();
}
if (!isset($template) || !is_array($template)) {
    $template = [];
}

$evTarget = (string)($template['target_type'] ?? 'employee');
$evMode = (string)($template['evaluation_mode'] ?? 'general'); if(in_array($evMode,['numeric','mixed'],true)) $evMode='general';
// الدورة الوصفية تعرض التقدير فقط (حسب طلب المستخدم) — بقية الأنواع تعرض النتيجة + التقدير.
$evDescriptiveCourse = ($evTarget === 'employee_in_course' && $evMode === 'descriptive');

$evRawScore = $evaluation->final_score ?? null;
$evScore = ($evRawScore === null || $evRawScore === '') ? null : (float)$evRawScore;
if ($evScore !== null && !is_finite($evScore)) {
    $evScore = null;
}

$evLabel = trim((string)($evaluation->final_grade_label ?? ''));
$evRawValue = $evaluation->final_grade_value ?? null;
$evValue = ($evRawValue === null || $evRawValue === '') ? null : (float)$evRawValue;
if ($evValue !== null && !is_finite($evValue)) {
    $evValue = null;
}

// اشتقاق التقدير من الدرجة عند غياب الاسم المخزّن (قراءة فقط من السلم الخماسي النشط).
// هذا يحلّ مشكلة التقييمات التي لها final_score بلا final_grade_label دون أي تعديل DB.
if ($evLabel === '' && $evScore !== null) {
    try {
        foreach ((new \App\Models\GradingScale())->getActive() as $evGrade) {
            $evScaleName = (string)($evGrade->scale_name ?? 'السلم الخماسي');
            if ($evScaleName !== 'السلم الخماسي') {
                continue;
            }
            if ($evScore >= (float)$evGrade->min_value && $evScore <= (float)$evGrade->max_value) {
                $evLabel = (string)$evGrade->grade_label;
                break;
            }
        }
    } catch (\Throwable $evGradeError) {
        $evLabel = '';
    }
}

// لون الشارة: من اسم التقدير أولاً، ثم من الدرجة كحل احتياطي.
$evBadgeClass = 'badge-na';
if ($evLabel !== '') {
    if (mb_strpos($evLabel, 'ممتاز', 0, 'UTF-8') !== false) {
        $evBadgeClass = 'badge-excellent';
    } elseif (mb_strpos($evLabel, 'جيد', 0, 'UTF-8') !== false) {
        $evBadgeClass = 'badge-good';
    } elseif (mb_strpos($evLabel, 'مقبول', 0, 'UTF-8') !== false) {
        $evBadgeClass = 'badge-average';
    } else {
        $evBadgeClass = 'badge-weak';
    }
} elseif ($evScore !== null) {
    if ($evScore >= 90) {
        $evBadgeClass = 'badge-excellent';
    } elseif ($evScore >= 70) {
        $evBadgeClass = 'badge-good';
    } elseif ($evScore >= 60) {
        $evBadgeClass = 'badge-average';
    } else {
        $evBadgeClass = 'badge-weak';
    }
}

$evResult = [
    'descriptive_course' => $evDescriptiveCourse,
    'score' => $evScore,
    'score_text' => $evScore === null ? '—' : number_format($evScore, 2),
    'label' => $evLabel,
    'label_text' => $evLabel !== '' ? $evLabel : '—',
    'value' => $evValue,
    'value_text' => $evValue === null ? '—' : number_format($evValue, 2),
    'badge_class' => $evBadgeClass,
];
