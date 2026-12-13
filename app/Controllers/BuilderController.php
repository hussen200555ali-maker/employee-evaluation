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
        $allowedModes = ['general', 'descriptive', 'numeric', 'mixed'];
        $evaluationMode = (string)($_POST['evaluation_mode'] ?? 'general');
        if (!in_array($evaluationMode, $allowedModes, true)) $evaluationMode = 'general';
        // Normalize legacy modes to canonical 'general'
        if ($evaluationMode === 'numeric' || $evaluationMode === 'mixed') $evaluationMode = 'general';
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
    private function validateWeights(array &$criteriaStructure, string $evaluationMode, string $targetType = 'employee'): ?string {
        if (empty($criteriaStructure)) {
            return null;
        }

        // DIR-UAT-FIXES-PHASE2/1.1: توحيد كل وزن إلى منزلتين قبل حساب المجاميع.
        foreach ($criteriaStructure as &$criterion) {
            $criterion['weight'] = round((float)($criterion['weight'] ?? 0), 2);
            if (isset($criterion['sections']) && is_array($criterion['sections'])) {
                foreach ($criterion['sections'] as &$section) {
                    $section['weight'] = round((float)($section['weight'] ?? 0), 2);
                }
                unset($section);
            }
        }
        unset($criterion);

        $tolerance = 0.01;
        $isDescriptive = ($evaluationMode === 'descriptive');
        $nonWeightedTypes = ['textarea', 'text', 'overall_grade'];
        $allowedDescriptiveTypes = ['text', 'textarea'];

        // 1) Descriptive: only text/textarea sections are allowed (no overall_grade in builder).
        if ($isDescriptive) {
            foreach ($criteriaStructure as $criterion) {
                foreach (($criterion['sections'] ?? []) as $section) {
                    $type = (string)($section['type'] ?? 'percentage');
                    if (!in_array($type, $allowedDescriptiveTypes, true)) {
                        return 'في النمط الوصفي يُسمح فقط بالأقسام النصية (نص/نص طويل).';
                    }
                    $weight = (float)($section['weight'] ?? 0);
                    if ($weight > 0.01) {
                        return 'الأقسام النصية لا يمكن أن يكون لها وزن. يرجى ضبط وزنها إلى 0.';
                    }
                }
            }
            // Descriptive: no 100% weight requirement and no overall_grade section required.
            return null;
        }

        // 2) General (numeric/mixed legacy normalized): text/textarea/overall_grade must have weight 0.
        foreach ($criteriaStructure as $criterion) {
            foreach (($criterion['sections'] ?? []) as $section) {
                $type = (string)($section['type'] ?? 'percentage');
                if (in_array($type, ['textarea', 'text', 'overall_grade'], true)) {
                    $weight = (float)($section['weight'] ?? 0);
                    if ($weight > 0.01) {
                        return 'الأقسام النصية (نص، نص طويل، تقدير عام) لا يمكن أن يكون لها وزن. يرجى ضبط وزنها إلى 0.';
                    }
                }
            }
        }

        // 3) General: 100% validation with narrow auto-adjust (99.99 <= sum < 100.00, delta <= 0.01)
        $totalCriteriaWeight = 0.0;
        $weightedCriteriaIndexes = [];

        foreach ($criteriaStructure as $cIndex => &$criterion) {
            $sections = $criterion['sections'] ?? [];
            $weightedIndexes = [];
            foreach ($sections as $sIndex => $section) {
                $type = (string)($section['type'] ?? 'percentage');
                if (!in_array($type, $nonWeightedTypes, true)) {
                    $weightedIndexes[] = $sIndex;
                }
            }

            if (!empty($weightedIndexes)) {
                $totalSectionWeight = 0.0;
                foreach ($weightedIndexes as $sIndex) {
                    $totalSectionWeight += (float)($sections[$sIndex]['weight'] ?? 0);
                }
                $adjust = $this->autoAdjustWeightSum($totalSectionWeight, 100.0);
                if ($adjust['error'] !== null) {
                    return "خطأ: مجموع أوزان الأقسام في المعيار '" . htmlspecialchars((string)($criterion['name'] ?? '')) . "' يجب أن يساوي 100%. المجموع الحالي " . round($totalSectionWeight, 2) . "%.";
                }
                if ($adjust['adjusted']) {
                    $lastIdx = end($weightedIndexes);
                    $oldWeight = (float)($sections[$lastIdx]['weight'] ?? 0);
                    $newWeight = round($oldWeight + $adjust['delta'], 2);
                    $sections[$lastIdx]['weight'] = $newWeight;
                    $criterion['sections'] = $sections;
                    $this->logWeightAutoAdjust([
                        'scope' => 'section',
                        'criterion_name' => (string)($criterion['name'] ?? ''),
                        'old_sum' => round($totalSectionWeight, 2),
                        'new_sum' => 100.0,
                        'delta' => round($adjust['delta'], 2),
                        'adjusted_item' => (string)($sections[$lastIdx]['name'] ?? ''),
                        'old_weight' => round($oldWeight, 2),
                        'new_weight' => round($newWeight, 2),
                    ]);
                    try { Flash::set("تم تعديل وزن القسم الأخير تلقائياً من " . round($oldWeight, 2) . " إلى " . round($newWeight, 2) . " ليكون مجموع المعيار 100%.", 'warning'); } catch (\Throwable $e) {}
                    $totalSectionWeight = 100.0;
                }
                $totalCriteriaWeight += (float)($criterion['weight'] ?? 0);
                $weightedCriteriaIndexes[] = $cIndex;
            }
        }
        unset($criterion);

        if (!empty($weightedCriteriaIndexes)) {
            $adjustCriteria = $this->autoAdjustWeightSum($totalCriteriaWeight, 100.0);
            if ($adjustCriteria['error'] !== null) {
                return "خطأ: مجموع أوزان المعايير يجب أن يساوي 100%. المجموع الحالي " . round($totalCriteriaWeight, 2) . "%.";
            }
            if ($adjustCriteria['adjusted']) {
                $lastC = end($weightedCriteriaIndexes);
                $oldWeight = (float)($criteriaStructure[$lastC]['weight'] ?? 0);
                $newWeight = round($oldWeight + $adjustCriteria['delta'], 2);
                $criteriaStructure[$lastC]['weight'] = $newWeight;
                $this->logWeightAutoAdjust([
                    'scope' => 'criterion',
                    'criterion_name' => (string)($criteriaStructure[$lastC]['name'] ?? ''),
                    'old_sum' => round($totalCriteriaWeight, 2),
                    'new_sum' => 100.0,
                    'delta' => round($adjustCriteria['delta'], 2),
                    'adjusted_item' => (string)($criteriaStructure[$lastC]['name'] ?? ''),
                    'old_weight' => round($oldWeight, 2),
                    'new_weight' => round($newWeight, 2),
                ]);
                try { Flash::set("تم تعديل وزن المعيار الأخير تلقائياً من " . round($oldWeight, 2) . " إلى " . round($newWeight, 2) . " ليكون مجموع المعايير 100%.", 'warning'); } catch (\Throwable $e) {}
            }
        }

        return null;
    }

    /**
     * Narrow auto-adjust: only when sum is in [target-0.01, target) (delta <= 0.01).
     * @return array{adjusted:bool,delta:float,error:?string}
     */
    private function autoAdjustWeightSum(float $sum, float $target): array
    {
        $sum = round($sum, 4);
        $delta = round($target - $sum, 4);
        if (abs($delta) < 0.00001) {
            return ['adjusted' => false, 'delta' => 0.0, 'error' => null];
        }
        if ($delta > 0 && $delta <= 0.01001 && $sum >= ($target - 0.01001) && $sum < $target) {
            return ['adjusted' => true, 'delta' => round($delta, 2), 'error' => null];
        }
        return ['adjusted' => false, 'delta' => 0.0, 'error' => 'out_of_tolerance'];
    }

    private function logWeightAutoAdjust(array $details): void
    {
        try {
            $db = \App\Core\Database::getInstance();
            $uid = \App\Core\Auth::id();
            $uid = ($uid && (int)$uid > 0) ? (int)$uid : null;
            $db->query('INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address, created_at) VALUES (:uid, :action, :etype, :eid, :details, :ip, NOW())');
            $db->bind(':uid', $uid);
            $db->bind(':action', 'TEMPLATE_WEIGHT_AUTO_ADJUSTED');
            $db->bind(':etype', 'form_templates');
            $db->bind(':eid', (int)($_POST['template_id'] ?? 0));
            $db->bind(':details', json_encode($details, JSON_UNESCAPED_UNICODE));
            $db->bind(':ip', $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
            $db->execute();
        } catch (\Throwable $e) {
            // do not block save on audit logging failure
        }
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
