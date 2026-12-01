<?php
// المسار: app/Controllers/BuilderController.php (النسخة النهائية والموحدة)

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Models\Template;
use App\Models\Position; // لا تنس استيراد مودل المناصب
use App\Core\Audit;

/**
 * =================================================================
 * وحدة تحكم باني النماذج (BuilderController) - النسخة النهائية
 * =================================================================
 * هذا المتحكم هو المسؤول الوحيد عن عرض وحفظ وتصميم قوالب التقييم.
 */
class BuilderController extends Controller {

    public function __construct() {
        // حماية الوحدة بأكملها. لا يمكن الوصول لأي دالة هنا بدون هذه الصلاحية.
        Auth::enforce('templates.manage');
    }

    /**
     * =================================================================
     * الدالة الرئيسية: عرض واجهة الباني (لإنشاء جديد أو تعديل)
     * =================================================================
     * @param int|null $id - معرّف القالب (في حالة التعديل).
     */
    public function index($id = null) {
        $templateModel = new Template();
        $positionModel = new Position();
        
        // 1. تهيئة المتغيرات
        $isEditing = false;
        $templateData = null;
        $formStructureJson = 'null';
        $allPositions = $positionModel->getAll(); // جلب كل المناصب لعرضها في القائمة

        // 2. التحقق إذا كنا في وضع التعديل
        if ($id) {
            $isEditing = true;
            $templateData = $templateModel->getTemplateWithStructure($id);

            if (!$templateData) {
                return (new \App\Controllers\ErrorController())->notFound();
            }

            // DIR-TEMPLATE-BUILDER-COMPREHENSIVE-FIX-V1.0/1.4
            // قفل التعديل المباشر للقوالب المستخدمة في تقييمات مكتملة (approved/completed).
            $evaluationModel = new \App\Models\Evaluation();
            if ($evaluationModel->hasCompletedEvaluationsForTemplate((int)$id)) {
                $this->view('builder/locked', [
                    'pageTitle' => 'قالب مقفل: ' . htmlspecialchars((string)$templateData['template_name']),
                    'template'  => $templateData,
                ]);
                return;
            }
            
            // تمرير الهيكل الكامل إلى JavaScript
            $formStructureJson = json_encode($templateData, JSON_UNESCAPED_UNICODE);
        }

        // 3. عرض الواجهة مع تمرير كل البيانات اللازمة
        // CD-023: تمرير أسماء السلالم النشطة لاستخدامها في خصائص "التقدير العام"
        $gradingScaleNames = (new \App\Models\GradingScale())->getActiveScaleNames();

        $this->view('builder/index', [
            'pageTitle' => $isEditing ? 'تعديل القالب: ' . htmlspecialchars($templateData['template_name']) : 'إنشاء قالب جديد',
            'isEditing' => $isEditing,
            'template' => $templateData,
            'formStructureJson' => $formStructureJson,
            'positions' => $allPositions, // تمرير قائمة المناصب
            'gradingScaleNames' => $gradingScaleNames // CD-023: سلالم التقدير المتاحة
        ]);
    }

    /**
     * =================================================================
     * دالة الحفظ المركزية (مع منطق التحقق الذكي من الأوزان)
     * =================================================================
     */
    public function save() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/templates');
        }

        // 1. تجميع البيانات الأساسية للقالب - 7 أنواع عامة
        $allowedTypes = ['employee','employee_in_course','employee_in_workshop','course','workshop','unit','admin','skill'];
        $ttype = $_POST['target_type'] ?? 'employee';
        if (!in_array($ttype, $allowedTypes)) $ttype='employee';
        $allowedModes = ['numeric', 'descriptive', 'mixed'];
        $evaluationMode = $_POST['evaluation_mode'] ?? 'numeric';
        if (!in_array($evaluationMode, $allowedModes, true)) $evaluationMode = 'numeric';
        $allowedFrequencies = ['yearly', 'quarterly', 'monthly', 'ad-hoc'];
        $evaluationFrequency = $_POST['evaluation_frequency'] ?? 'yearly';
        if (!in_array($evaluationFrequency, $allowedFrequencies, true)) $evaluationFrequency = 'yearly';
        $uscope = null;
        if ($ttype==='unit') {
            $us = $_POST['unit_scope'] ?? '';
            if (in_array($us, ['branch','department'])) $uscope=$us;
        }
        $templateData = [
            'template_name'        => trim($_POST['template_name'] ?? 'قالب بدون اسم'),
            'template_description' => trim($_POST['template_description'] ?? ''),
            'target_position_id'   => !empty($_POST['target_position_id']) ? (int)$_POST['target_position_id'] : null,
            'target_type'          => $ttype,
            'evaluation_mode'      => $evaluationMode,
            'evaluation_frequency' => $evaluationFrequency,
            'target_entity_id'     => null,
            'unit_scope'           => $uscope,
            'is_active'            => isset($_POST['is_active']) ? 1 : 0,
            'user_id'              => Auth::id()
        ];

        $templateModel = new Template();
        $criteriaStructure = $templateModel->buildStructureFromRequest($_POST);

        // 2. التحقق الذكي من صحة الأوزان (CD-023: يأخذ evaluation_mode بعين الاعتبار)
        $validationError = $this->validateWeights($criteriaStructure, $evaluationMode, $ttype);
        if ($validationError) {
            Flash::set($validationError, 'danger');
            // إعادة المستخدم إلى نفس الصفحة التي كان عليها (إنشاء أو تعديل)
            $redirectUrl = isset($_POST['template_id']) ? '/builder/edit/' . $_POST['template_id'] : '/builder/create';
            $this->redirect($redirectUrl);
        }

        // 3. تحديد ما إذا كانت العملية "تحديث" أم "إنشاء"
        if (isset($_POST['template_id']) && !empty($_POST['template_id'])) {
            // --- حالة التحديث ---
            $templateId = (int)$_POST['template_id'];

            // DIR-TEMPLATE-BUILDER-COMPREHENSIVE-FIX-V1.0/1.6
            // إذا كان القالب مستخدمًا في تقييمات مكتملة، لا نعدّل الأصل؛ ننشئ نسخة جديدة بالتعديلات.
            $evaluationModel = new \App\Models\Evaluation();
            if ($evaluationModel->hasCompletedEvaluationsForTemplate($templateId)) {
                $original = $templateModel->findById($templateId);
                $originalName = trim((string)($original->template_name ?? ''));
                $requestedName = trim((string)$templateData['template_name']);
                if ($requestedName === '' || $requestedName === $originalName) {
                    $requestedName = ($originalName !== '' ? $originalName : 'قالب') . ' - نسخة';
                }
                $templateData['template_name'] = $requestedName;
                $templateData['is_active'] = 0; // النسخة معطلة افتراضيًا للمراجعة قبل التفعيل

                $newId = $templateModel->createTemplateWithStructure($templateData, $criteriaStructure);
                if ($newId) {
                    Audit::log('TEMPLATE_DUPLICATE', (int)$newId, 'form_templates', [
                        'source_template_id' => $templateId,
                        'reason' => 'auto_copy_on_locked_template_save',
                    ]);
                    Flash::set('تم إنشاء نسخة جديدة من القالب. يمكنك تعديلها، والقالب الأصلي بقي كما هو.', 'warning');
                    $this->redirect('/builder/edit/' . (int)$newId);
                    return;
                }

                Flash::set('تعذر إنشاء نسخة جديدة من القالب المقفل. لم يتم تعديل القالب الأصلي.', 'danger');
                $this->redirect('/builder/edit/' . $templateId);
                return;
            }

            if ($templateModel->updateTemplateWithStructure($templateId, $templateData, $criteriaStructure)) {
                Audit::log('TEMPLATE_UPDATE', $templateId, 'form_templates');
                Flash::set('تم تحديث القالب بنجاح!', 'success');
            } else {
                Flash::set('حدث خطأ أثناء تحديث القالب.', 'danger');
            }
            $this->redirect('/templates');

        } else {
            // --- حالة الإنشاء ---
            $newId = $templateModel->createTemplateWithStructure($templateData, $criteriaStructure);
            if ($newId) {
                Audit::log('TEMPLATE_CREATE', $newId, 'form_templates');
                Flash::set('تم إنشاء القالب بنجاح.', 'success');
            } else {
                Flash::set('حدث خطأ أثناء إنشاء القالب.', 'danger');
            }
            $this->redirect('/templates');
        }
    }

    /**
     * =================================================================
     * دالة مساعدة للتحقق من الأوزان بهامش خطأ
     * =================================================================
     * CD-023: التحقق أصبح يعتمد على evaluation_mode:
     *   - descriptive: يُلغى شرط الـ 100% تماماً، ويُشترط وجود "التقدير العام".
     *   - numeric/mixed: يظل شرط الـ 100% إلزامياً، لكن تُستثنى الأقسام النصية
     *     (textarea/text) و"التقدير العام" (overall_grade) من مجموع الأوزان.
     *
     * @param array  $criteriaStructure
     * @param string $evaluationMode  'numeric' | 'descriptive' | 'mixed'
     * @return string|null رسالة الخطأ أو null إذا كانت الأوزان صحيحة
     */
    private function validateWeights(array $criteriaStructure, string $evaluationMode, string $targetType = 'employee'): ?string {
        if (empty($criteriaStructure)) {
            return null; // لا يوجد شيء للتحقق منه
        }

        $tolerance = 0.01;
        $isDescriptive = ($evaluationMode === 'descriptive');

        // أنواع أقسام غير رقمية تُستثنى من حساب الأوزان (CD-023)
        $nonWeightedTypes = ['textarea', 'text', 'overall_grade'];

        // عدّ أقسام "التقدير العام" — لا يُسمح بأكثر من واحد في القالب
        $overallGradeCount = 0;
        foreach ($criteriaStructure as $criterion) {
            foreach ($criterion['sections'] ?? [] as $section) {
                if (($section['type'] ?? '') === 'overall_grade') {
                    $overallGradeCount++;
                }
            }
        }
        if ($overallGradeCount > 1) {
            return 'خطأ: لا يُسمح بإضافة "التقدير العام" إلا مرة واحدة في القالب.';
        }

        // DIR-TEMPLATE-BUILDER-COMPREHENSIVE-FIX-V1.0/2.2:
        // الأقسام النصية (textarea/text/overall_grade) يجب أن يكون وزنها 0.
        foreach ($criteriaStructure as $criterion) {
            foreach ($criterion['sections'] ?? [] as $section) {
                $type = $section['type'] ?? 'percentage';
                if (in_array($type, ['textarea', 'text', 'overall_grade'], true)) {
                    $weight = (float)($section['weight'] ?? 0);
                    if ($weight > 0.01) {
                        return 'الأقسام النصية (نص، نص طويل، تقدير عام) لا يمكن أن يكون لها وزن. يرجى ضبط وزنها إلى 0.';
                    }
                }
            }
        }

        // DIR-TEMPLATE-BUILDER-COMPREHENSIVE-FIX-V1.0/2.3+2.4:
        // وصفـي: موظف داخل دورة لا يشترط overall_grade (ديناميكي في واجهة الإدخال).
        // وصفـي لأنواع أخرى يتطلب قسم overall_grade واحدًا على الأقل.
        if ($isDescriptive) {
            $isEmployeeInCourse = ($targetType === 'employee_in_course');
            if (!$isEmployeeInCourse && $overallGradeCount < 1) {
                return 'التقييم الوصفي لهذا النوع يتطلب وجود قسم "التقدير العام".';
            }
            return null; // لا شرط 100% للوصفـي
        }

        // numeric / mixed: شرط 100% مع استثناء الأقسام النصية والتقدير العام
        $totalCriteriaWeight = 0.0;

        foreach ($criteriaStructure as $criterion) {
            $criterionSections = $criterion['sections'] ?? [];
            $weightedSections = [];
            foreach ($criterionSections as $section) {
                $type = $section['type'] ?? 'percentage';
                if (!in_array($type, $nonWeightedTypes, true)) {
                    $weightedSections[] = $section;
                }
            }

            // لا نتحقق من مجموع أقسام إلا إن وُجدت أقسام مرجَّحة (رقمية) في المعيار
            if (!empty($weightedSections)) {
                $totalSectionWeight = 0.0;
                foreach ($weightedSections as $section) {
                    $totalSectionWeight += (float)($section['weight'] ?? 0);
                }
                if (abs(100 - $totalSectionWeight) > $tolerance) {
                    return "خطأ: مجموع أوزان الأقسام في معيار '" . htmlspecialchars($criterion['name']) . "' يجب أن يكون 100%. المجموع الحالي هو " . round($totalSectionWeight, 2) . "%.";
                }
                // هذا المعيار يشارك في مجموع أوزان المعايير الكلي
                $totalCriteriaWeight += (float)($criterion['weight'] ?? 0);
            }
        }

        // التحقق من المجموع الكلي لأوزان المعايير المرجَّحة فقط
        if (abs(100 - $totalCriteriaWeight) > $tolerance) {
            return "خطأ: المجموع الكلي لأوزان المعايير يجب أن يكون 100%. المجموع الحالي هو " . round($totalCriteriaWeight, 2) . "%.";
        }

        return null; // لا توجد أخطاء
    }

    /**
     * يعرض صفحة المعاينة الفارغة.
     */
    public function preview() {
        $this->view('builder/print_preview', [
            'pageTitle' => 'معاينة الطباعة' 
        ]);
    }
}
