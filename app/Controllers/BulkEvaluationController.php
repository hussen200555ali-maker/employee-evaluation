<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Flash;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\Template;
use App\Services\AveragesEngine;
use App\Services\EmployeeMatcher;
use App\Services\EvaluatorResolver;

/**
 * CD-022 — Bulk Evaluation Controller
 * Allows managers to evaluate multiple employees in one session.
 */
final class BulkEvaluationController extends Controller
{
    /**
     * GET /evaluations/bulk-create — show the bulk evaluation page.
     */
    public function create(): void
    {
        Auth::enforce('evaluations.create');

        $db = Database::getInstance();

        // Load available templates
        $db->query('SELECT id, template_name, evaluation_mode, evaluation_frequency, target_type
                    FROM form_templates ORDER BY template_name');
        $templates = $db->fetchAll();

        // Load branches for the filter dropdown
        $db->query('SELECT id, name FROM branches ORDER BY name');
        $branches = $db->fetchAll();

        // Get current user's employee info for evaluator fields
        // DIR-UAT-FIXES-PHASE2/1.2: القيم الافتراضية من users.employee_id في DB (لا من الجلسة).
        $userEmployeeId = EvaluatorResolver::currentUserEmployeeId((int)Auth::id());
        $evaluatorName = '';
        $evaluatorTitle = '';
        if ($userEmployeeId !== null) {
            $empModel = new Employee();
            $emp = $empModel->findById($userEmployeeId);
            if ($emp) {
                $evaluatorName = $emp->full_name;
                $evaluatorTitle = $emp->position_title ?? '';
            }
        }

        $this->view('evaluations/bulk-create', [
            'pageTitle'     => 'التقييم الجماعي',
            'templates'     => $templates,
            'branches'      => $branches,
            'evaluatorName' => $evaluatorName,
            'evaluatorTitle'=> $evaluatorTitle,
            'csrfToken'     => Auth::generateCsrfToken(),
            // CD-041: سلالم التقديرات للأعمدة اليدوية (descriptive)
            'gradingScales' => (new \App\Models\GradingScale())->getActive(),
        ]);
    }

    /**
     * GET /api/templates/:id/schema — return template structure as JSON.
     */
    public function schema(int $templateId): void
    {
        Auth::enforce('evaluations.create');

        $template = (new Template())->getTemplateWithStructure($templateId);
        if (!$template) {
            $this->json(['error' => 'القالب غير موجود'], 404);
            return;
        }

        // Build a clean JSON structure for the frontend
        $schema = [
            'id'                 => (int)$template['id'],
            'template_name'      => $template['template_name'],
            'evaluation_mode'    => $template['evaluation_mode'] ?? 'general',
            'evaluation_frequency' => $template['evaluation_frequency'] ?? 'yearly',
            'criteria'           => [],
        ];

        foreach (($template['criteria'] ?? []) as $criterion) {
            $c = [
                'id'             => (int)$criterion['id'],
                'name'           => $criterion['criterion_name'],
                'weight'         => (float)$criterion['criterion_weight'],
                'sections'       => [],
            ];
            foreach (($criterion['sections'] ?? []) as $section) {
                $type = $section['evaluation_type'] ?? 'percentage';
                // CD-024: parse evaluation_options for grade/textarea/overall_grade
                $opts = null;
                if (!empty($section['evaluation_options'])) {
                    $opts = is_string($section['evaluation_options'])
                        ? json_decode($section['evaluation_options'], true)
                        : $section['evaluation_options'];
                }
                $secData = [
                    'id'             => (int)$section['id'],
                    'criterion_id'   => (int)$criterion['id'],
                    'name'           => $section['section_name'],
                    'type'           => $type,
                    'weight'         => (float)($section['section_weight'] ?? 0),
                    'min_value'      => isset($section['min_value']) ? (float)$section['min_value'] : null,
                    'max_value'      => isset($section['max_value']) ? (float)$section['max_value'] : null,
                    'options'        => $opts,
                    // CD-040.4 fix: الواجهة كانت تُظهر الملاحظات دائمًا لأن هذه الحقول لم تُرسَل أصلًا
                    'allow_notes'       => isset($section['allow_notes']) ? (int)$section['allow_notes'] : 1,
                    'notes_required'    => isset($section['notes_required']) ? (int)$section['notes_required'] : 0,
                    'notes_placeholder' => $section['notes_placeholder'] ?? '',
                ];
                // CD-024: for overall_grade, resolve the grading scale rows server-side
                if ($type === 'overall_grade' && is_array($opts) && !empty($opts['scale_name'])) {
                    $secData['scale_name'] = (string)$opts['scale_name'];
                    $secData['grades'] = [];
                    $scaleRows = (new \App\Models\GradingScale())->getByName((string)$opts['scale_name']);
                    foreach ($scaleRows as $g) {
                        $secData['grades'][] = [
                            'label'        => $g->grade_label,
                            'value'        => (float)$g->numeric_value,
                            'min_value'    => (float)$g->min_value,
                            'max_value'    => (float)$g->max_value,
                        ];
                    }
                }
                $c['sections'][] = $secData;
            }
            $schema['criteria'][] = $c;
        }

        $this->json($schema);
    }

    /**
     * POST /api/employees/quick-add — create a minimal employee (incomplete profile).
     */
    public function quickAdd(): void
    {
        $canQuickAdd = Auth::userHasPermission('evaluations.create')
            || Auth::userHasPermission('users.create')
            || Auth::userHasPermission('users.edit');
        if (!$canQuickAdd) {
            $this->json(['error' => 'غير مصرح لك بتنفيذ هذا الإجراء.'], 403);
            return;
        }
        Auth::validateCsrfToken($_POST['_token'] ?? $_POST['_csrf'] ?? '');

        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $empCode  = trim((string)($_POST['emp_code'] ?? ''));
        $branchId = (int)($_POST['branch_id'] ?? 0);
        $deptId   = (int)($_POST['department_id'] ?? 0);

        $positionRaw = $_POST['position_id'] ?? '';
        if (is_array($positionRaw)) {
            $this->json(['error' => 'معرّف المنصب غير صالح.'], 400);
            return;
        }
        $positionRaw = trim((string)$positionRaw);

        // Rule: at least one of full name or employee code is required.
        if ($fullName === '' && $empCode === '') {
            $this->json(['error' => 'يرجى إدخال الاسم الكامل أو الرقم الوظيفي على الأقل.'], 400);
            return;
        }

        $db = Database::getInstance();

        // If code only: store a clear temporary display name (#CODE). Never store a fake "no name".
        // If name is provided, keep it exactly as entered (original form).
        $storedName = $fullName !== '' ? $fullName : ('#' . $empCode);

        $positionId    = null;
        $positionTitle = '';
        if ($positionRaw !== '') {
            if (!ctype_digit($positionRaw)) {
                $this->json(['error' => 'معرّف المنصب غير صالح.'], 400);
                return;
            }
            $db->query('SELECT id, title FROM positions WHERE id = :id LIMIT 1');
            $db->bind(':id', (int)$positionRaw);
            $positionRow = $db->fetch();
            if (!$positionRow) {
                $this->json(['error' => 'المنصب المحدد غير موجود.'], 400);
                return;
            }
            $positionId    = (int)$positionRow->id;
            $positionTitle = (string)$positionRow->title;
        }

        // Duplicate employee code (system-wide unique).
        if ($empCode !== '') {
            $db->query('SELECT e.id, e.emp_code, e.full_name, d.name AS department_name, b.name AS branch_name, p.title AS position_title
                        FROM employees e
                        LEFT JOIN departments d ON d.id = e.department_id
                        LEFT JOIN branches b ON b.id = e.branch_id
                        LEFT JOIN positions p ON p.id = e.position_id
                        WHERE e.emp_code = :code LIMIT 1');
            $db->bind(':code', $empCode);
            $existing = $db->fetch();
            if ($existing) {
                $existingName = trim((string)($existing->full_name ?? ''));
                $label = $existingName !== '' ? $existingName : ('#' . (string)($existing->emp_code ?? $empCode));
                $this->json([
                    'error'    => 'الرقم الوظيفي (' . $empCode . ') مسجّل مسبقًا للموظف: ' . $label . '. يمكنك استخدام الموظف الموجود بدلاً من إنشاء سجل جديد.',
                    'code'     => 'EMP_CODE_DUPLICATE',
                    'existing' => $existing,
                ], 409);
                return;
            }
        }

        // Duplicate name check (normalized). Treat Arabic letter-form variants as the same name
        // (e.g. أحمد / إحمد / احمد) and keep the originally entered name as-is when saving.
        // Applied for name-only quick-add (no emp_code). When a unique emp_code is provided,
        // emp_code is the identifier and we do not block on same-name variants.
        if ($fullName !== '' && $empCode === '') {
            $db->query(
                'SELECT e.id, e.emp_code, e.full_name,
                        d.name AS department_name, b.name AS branch_name, p.title AS position_title
                   FROM employees e
                   LEFT JOIN departments d ON d.id = e.department_id
                   LEFT JOIN branches b ON b.id = e.branch_id
                   LEFT JOIN positions p ON p.id = e.position_id
                  WHERE e.branch_id <=> :branch
                    AND e.department_id <=> :dept'
            );
            $db->bind(':branch', $branchId > 0 ? $branchId : null);
            $db->bind(':dept', $deptId > 0 ? $deptId : null);
            $candidates = $db->fetchAll();

            foreach ($candidates as $candidate) {
                if (EmployeeMatcher::namesEqual($fullName, (string)($candidate->full_name ?? ''))) {
                    $existingName = trim((string)($candidate->full_name ?? ''));
                    $this->json([
                        'error'    => 'يوجد موظف مسجّل بنفس الاسم (' . ($existingName !== '' ? $existingName : $fullName) . ') ضمن نفس الفرع/القسم. اختلاف شكل الكتابة (مثل أحمد/إحمد/احمد) يُعامل نفس الاسم. استخدم الموظف الموجود أو أدخل الرقم الوظيفي للتمييز.',
                        'code'     => 'NAME_DUPLICATE',
                        'existing' => $candidate,
                    ], 409);
                    return;
                }
            }
        }
        // Insert minimal employee
        $db->query(
            'INSERT INTO employees (emp_code, full_name, branch_id, department_id, position_id, is_active, profile_status, created_at)
             VALUES (:code, :name, :branch, :dept, :position, 1, "incomplete", NOW())'
        );
        $db->bind(':code', $empCode !== '' ? $empCode : null);
        $db->bind(':name', $storedName);
        $db->bind(':branch', $branchId > 0 ? $branchId : null);
        $db->bind(':dept', $deptId > 0 ? $deptId : null);
        $db->bind(':position', $positionId);

        if (!$db->execute()) {
            $this->json(['error' => 'تعذر إنشاء الموظف'], 500);
            return;
        }

        $employeeId = (int)$db->lastInsertId();

        // Return the new employee data
        $db->query('SELECT e.id, e.emp_code, e.full_name, d.name AS department_name, b.name AS branch_name, p.title AS position_title
                    FROM employees e
                    LEFT JOIN departments d ON d.id = e.department_id
                    LEFT JOIN branches b ON b.id = e.branch_id
                    LEFT JOIN positions p ON p.id = e.position_id
                    WHERE e.id = :id');
        $db->bind(':id', $employeeId);
        $emp = $db->fetch();

        $this->json([
            'success' => true,
            'employee' => [
                'id'              => $employeeId,
                'emp_code'        => $emp->emp_code,
                'full_name'       => $emp->full_name,
                'department_name' => $emp->department_name ?? '',
                'branch_name'     => $emp->branch_name ?? '',
                'position_id'     => $positionId,
                'position_title'  => $emp->position_title ?? $positionTitle,
            ],
        ]);
    }

    /**
     * POST /evaluations/save-single — save one evaluation (individual save).
     */
    public function saveSingle(): void
    {
        Auth::enforce('evaluations.create');
        Auth::validateCsrfToken($_POST['_token'] ?? $_POST['_csrf'] ?? '');

        $employeeId = (int)($_POST['employee_id'] ?? 0);
        $templateId = (int)($_POST['template_id'] ?? 0);
        $evalDate   = trim((string)($_POST['evaluation_date'] ?? date('Y-m-d')));
        $results    = $_POST['results'] ?? [];
        $evaluatorName  = trim((string)($_POST['evaluator_name'] ?? ''));
        $evaluatorTitle = trim((string)($_POST['evaluator_title'] ?? ''));
        $evaluatorNote  = $this->cleanEvaluatorNote($_POST['evaluator_notes'] ?? '');

        if ($employeeId < 1 || $templateId < 1 || empty($results)) {
            $this->json(['error' => 'بيانات ناقصة'], 400);
            return;
        }

        $db = Database::getInstance();
        $ctxId = (int)($_POST['context_id'] ?? 0);
        $ctxType = (string)($_POST['context_type'] ?? '');
        $db->query('SELECT target_type FROM form_templates WHERE id = :id');
        $db->bind(':id', $templateId);
        $tplRow = $db->fetch();
        $tplTargetType = $tplRow ? (string)$tplRow->target_type : '';
        if ($tplTargetType === 'employee_in_course' && !($ctxId > 0 && $ctxType === 'course')) {
            $this->json(['error' => 'يجب اختيار الدورة التدريبية قبل الحفظ.'], 400);
            return;
        }
        if ($tplTargetType === 'employee_in_workshop' && !($ctxId > 0 && $ctxType === 'workshop')) {
            $this->json(['error' => 'يجب اختيار الورشة قبل الحفظ.'], 400);
            return;
        }

        // BUG-4 (hardening): descriptive grade must be valid BEFORE any DB write.
        $finalGradeId = (int)($_POST['final_grade_id'] ?? 0);
        if ($this->isDescriptiveTemplate($templateId) && !$this->hasValidDescriptiveGrade($results, $finalGradeId)) {
            $this->json(['error' => 'التقييم الوصفي يتطلب تقديرًا عامًا صالحًا من سلم التقديرات النشط.'], 400);
            return;
        }

        // DIR-UAT-FIXES-PHASE2/1.2: حل المقيّم قبل أي كتابة — لا 0 أبداً.
        $resolvedEvaluator = EvaluatorResolver::resolve(
            (int)($_POST['evaluator_employee_id'] ?? 0),
            $evaluatorName,
            $evaluatorTitle
        );
        if ($resolvedEvaluator['error'] !== null) {
            $this->json(['error' => $resolvedEvaluator['error']], 400);
            return;
        }
        $evaluatorName  = $resolvedEvaluator['name'];
        $evaluatorTitle = $resolvedEvaluator['title'];

        $db->beginTransaction();
        try {
            $evaluationId = $this->createEvaluation($employeeId, $templateId, $evalDate, $evaluatorName, $evaluatorTitle, $evaluatorNote, $resolvedEvaluator['employee_id']);
            $this->saveResults($evaluationId, $results, $templateId, (int)($_POST['final_grade_id'] ?? 0));

            // CD-037: context + sync program_participants (parity with bulkSave)
            if ($ctxId > 0 && ($ctxType === 'course' || $ctxType === 'workshop')) {
                $db->query('UPDATE evaluations SET context_type = :ctype, context_id = :cid WHERE id = :eid');
                $db->bind(':ctype', $ctxType);
                $db->bind(':cid', $ctxId);
                $db->bind(':eid', $evaluationId);
                $db->execute();
                $score = (new \App\Models\Evaluation())->calculateFinalScore($evaluationId);
                (new \App\Models\ProgramParticipant())->markCompleted($ctxId, $employeeId, (float)($score ?? 0));
            }

            $db->commit();
            $this->json([
                'success'       => true,
                'evaluation_id' => $evaluationId,
                'message'       => 'تم حفظ التقييم بنجاح',
            ]);
        } catch (\Throwable $e) {
            if ($db->getPdo()->inTransaction()) { $db->rollBack(); }
            $this->json(['error' => 'فشل الحفظ: ' . $e->getMessage()], 500);
        }
    }

    /**
     * POST /evaluations/bulk-save — save multiple evaluations (Save All).
     */
    public function bulkSave(): void
    {
        Auth::enforce('evaluations.create');

        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true);

        // CSRF: the body is JSON, so read the token from the decoded payload
        // (the frontend sends _token inside the JSON body).
        $csrfToken = is_array($data) ? ($data['_token'] ?? $data['_csrf'] ?? '') : '';
        Auth::validateCsrfToken($csrfToken);

        if (!$data || empty($data['evaluations'])) {
            $this->json(['error' => 'لا توجد تقييمات للحفظ'], 400);
            return;
        }

        $templateId = (int)($data['template_id'] ?? 0);
        $evalDate   = $data['evaluation_date'] ?? date('Y-m-d');
        $evaluatorName  = trim((string)($data['evaluator_name'] ?? ''));
        $evaluatorTitle = trim((string)($data['evaluator_title'] ?? ''));
        $evaluations    = $data['evaluations'];

        // DIR-UAT-FIXES-PHASE2/1.2: مقيّم مركزي — ربط اختياري أو نص حر، ولا 0.
        $resolvedEvaluator = EvaluatorResolver::resolve(
            (int)($data['evaluator_employee_id'] ?? 0),
            $evaluatorName,
            $evaluatorTitle
        );
        if ($resolvedEvaluator['error'] !== null) {
            $this->json(['error' => $resolvedEvaluator['error']], 400);
            return;
        }
        $evaluatorName  = $resolvedEvaluator['name'];
        $evaluatorTitle = $resolvedEvaluator['title'];
        $evaluatorEmployeeId = $resolvedEvaluator['employee_id'];

        if ($templateId < 1) {
            $this->json(['error' => 'قالب غير محدد'], 400);
            return;
        }

        $db = Database::getInstance();
        $db->beginTransaction();
        $saved = 0;
        $errors = [];       // نصوص (توافق خلفي)
        $errorItems = [];  // CD-042: أخطاء مُهيكلة للواجهة {employee_id,name,message}
        $savedItems = [];
        $skipped = [];
        $evalModel = new \App\Models\Evaluation();

        // CD-041.5: سياق (دورة/ورشة)
        $bulkContextId   = (int)($data['context_id'] ?? 0);
        $bulkContextType = (string)($data['context_type'] ?? '');
        // DIR-TEMPLATE-BUILDER-COMPREHENSIVE-FIX-V1.0/2.5: context required for course/workshop employee templates.
        $db->query('SELECT target_type FROM form_templates WHERE id = :id');
        $db->bind(':id', $templateId);
        $tplRow = $db->fetch();
        $tplTargetType = $tplRow ? (string)$tplRow->target_type : '';
        $contextRequired = in_array($tplTargetType, ['employee_in_course', 'employee_in_workshop'], true);
        $contextOk = !$contextRequired || ($bulkContextId > 0 && (
            ($tplTargetType === 'employee_in_course' && $bulkContextType === 'course') ||
            ($tplTargetType === 'employee_in_workshop' && $bulkContextType === 'workshop')
        ));
        // BUG-4 (hardening): descriptive templates need a valid overall grade per row.
        $isDescriptiveTpl = $this->isDescriptiveTemplate($templateId);

        // CD-042: إزالة تكرار الموظف داخل الطلب نفسه
        $seenEmp = [];
        $deduped = [];
        foreach ($evaluations as $it) {
            $eid = (int)($it['employee_id'] ?? 0);
            if (isset($seenEmp[$eid])) {
                $errors[] = "موظف ID {$eid}: مكرر داخل الطلب — تم التخطّي";
                $errorItems[] = ['employee_id' => $eid, 'name' => "موظف #{$eid}", 'message' => 'مكرر داخل الطلب — تم التخطّي'];
                continue;
            }
            $seenEmp[$eid] = true;
            $deduped[] = $it;
        }
        $evaluations = $deduped;

        try {
            foreach ($evaluations as $item) {
                $employeeId = (int)($item['employee_id'] ?? 0);
                $results    = $item['results'] ?? [];

                $emp = (new \App\Models\Employee())->findById($employeeId);
                $empName = $emp ? (string)$emp->full_name : "موظف #{$employeeId}";

                if ($employeeId < 1 || empty($results)) {
                    $errors[] = "{$empName}: بيانات ناقصة";
                    $errorItems[] = ['employee_id' => $employeeId, 'name' => $empName, 'message' => 'بيانات ناقصة (لا توجد نتائج للحفظ)'];
                    continue;
                }
                // DIR-TEMPLATE-BUILDER-COMPREHENSIVE-FIX-V1.0/2.5
                if (!$contextOk) {
                    $msg = ($tplTargetType === 'employee_in_workshop')
                        ? 'يجب اختيار الورشة قبل الحفظ.'
                        : 'يجب اختيار الدورة التدريبية قبل الحفظ.';
                    $errors[] = "{$empName}: {$msg}";
                    $errorItems[] = ['employee_id' => $employeeId, 'name' => $empName, 'message' => $msg];
                    continue;
                }

                // BUG-4 (hardening): reject the row BEFORE any DB write when the
                // descriptive overall grade is missing/invalid.
                $perEmpGradeId = (int)($item['final_grade_id'] ?? 0);
                if ($isDescriptiveTpl && !$this->hasValidDescriptiveGrade($results, $perEmpGradeId)) {
                    $msg = 'التقييم الوصفي يتطلب تقديرًا عامًا صالحًا من سلم التقديرات النشط.';
                    $errors[] = "{$empName}: {$msg}";
                    $errorItems[] = ['employee_id' => $employeeId, 'name' => $empName, 'message' => $msg];
                    continue;
                }

                // SAVEPOINT per employee (rollback جزئي)
                $sp = 'sp_emp_' . $employeeId;
                $db->query('SAVEPOINT ' . $sp)->execute();

                // CD-042: منع التكرار (context-aware)
                $existingId = $evalModel->findExistingForEmployeeTemplateDate(
                    $employeeId, $templateId, $evalDate,
                    $bulkContextId, $bulkContextType
                );
                if ($existingId) {
                    $db->query('RELEASE SAVEPOINT ' . $sp)->execute();
                    $skipped[] = ['employee_id' => $employeeId, 'name' => $empName, 'evaluation_id' => $existingId, 'date' => $evalDate];
                    $errors[] = "{$empName}: يوجد تقييم مسبق (#{$existingId}) بنفس القالب والتاريخ" . ($bulkContextId > 0 ? ' والبرنامج' : '');
                    continue;
                }

                try {
                    // v39: ملاحظة مستقلة لكل موظف داخل الدفعة
                    $evaluatorNote = $this->cleanEvaluatorNote($item['evaluator_notes'] ?? '');
                    $perEmpGradeId = (int)($item['final_grade_id'] ?? 0);
                    $evaluationId = $this->createEvaluation($employeeId, $templateId, $evalDate, $evaluatorName, $evaluatorTitle, $evaluatorNote, $evaluatorEmployeeId);
                    $this->saveResults($evaluationId, $results, $templateId, $perEmpGradeId);

                    // DIR-TEMPLATE-BUILDER-COMPREHENSIVE-FIX-V1.0/BUG-1/BUG-4:
                    // للقالب الوصفي فقط — احترم final_grade_id لكل موظف.
                    // saveResults يعالجها أيضًا؛ هذا يبقى كضمان إضافي للوصفـي.
                    // المختلط = رقمي دائمًا (Phase 2.1) ولا يجب أن يفرض max_value للتقدير.
                    if ($perEmpGradeId > 0 && $this->isDescriptiveTemplate($templateId)) {
                        $gs = (new \App\Models\GradingScale())->findActiveById($perEmpGradeId);
                        if ($gs) {
                            (new \App\Models\Evaluation())->updateScoreGradeAndStatus(
                                $evaluationId,
                                (float)$gs->max_value,        // final_score = max_value (descriptive only)
                                $gs->grade_label,              // final_grade_label
                                (float)$gs->numeric_value,
                                'completed'
                            );
                        }
                    }

                    // CD-029: حفظ context_id إن وُجد (دورة/ورشة) — تم حلّه مسبقًا (CD-041.5)
                    if ($bulkContextId > 0 && $bulkContextType) {
                        $db->query('UPDATE evaluations SET context_type = :ctype, context_id = :cid WHERE id = :eid');
                        $db->bind(':ctype', $bulkContextType);
                        $db->bind(':cid', $bulkContextId);
                        $db->bind(':eid', $evaluationId);
                        $db->execute();

                        // CD-036/CD-037: تحديث program_participants (الجدول الموحَّد)
                        // bulkContextId يشير الآن إلى training_programs.id (بعد الترحيل v4.1)
                        if ($bulkContextType === 'course' || $bulkContextType === 'workshop') {
                            $score = (new \App\Models\Evaluation())->calculateFinalScore($evaluationId);
                            (new \App\Models\ProgramParticipant())->markCompleted(
                                $bulkContextId,
                                $employeeId,
                                (float)($score ?? 0)
                            );
                        }
                    }

                    $saved++;
                    $savedItems[] = ['employee_id' => $employeeId, 'name' => $empName, 'evaluation_id' => $evaluationId];
                } catch (\PDOException $e) {
                    $db->query('ROLLBACK TO SAVEPOINT ' . $sp)->execute();
                    if (isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062) {
                        $exId = $evalModel->findExistingForEmployeeTemplateDate($employeeId, $templateId, $evalDate, $bulkContextId, $bulkContextType);
                        $skipped[] = ['employee_id' => $employeeId, 'name' => $empName, 'evaluation_id' => $exId, 'date' => $evalDate];
                        $errors[] = "{$empName}: يوجد تقييم مسبق (#" . ($exId ?: '?') . ") بنفس القالب والتاريخ" . ($bulkContextId > 0 ? ' والبرنامج' : '');
                        continue;
                    }
                    $errors[] = "{$empName}: " . $e->getMessage();
                    $errorItems[] = ['employee_id' => $employeeId, 'name' => $empName, 'message' => $e->getMessage()];
                    continue;
                } catch (\Throwable $e) {
                    $db->query('ROLLBACK TO SAVEPOINT ' . $sp)->execute();
                    $errors[] = "{$empName}: " . $e->getMessage();
                    $errorItems[] = ['employee_id' => $employeeId, 'name' => $empName, 'message' => $e->getMessage()];
                    continue;
                }
            }

            $db->commit();

            $total = count($evaluations);
            $this->json([
                'success'     => true,
                'saved'       => $saved,
                'saved_items' => $savedItems,
                'skipped'     => $skipped,
                'errors'      => $errors,
                'error_items' => $errorItems,
                'progress'    => ['done' => $total, 'total' => $total],
                'message'     => "تم حفظ {$saved} تقييم" . (count($skipped) ? " · تخطي " . count($skipped) : '') . (count($errors) ? " · " . count($errors) . " خطأ" : ''),
            ]);
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->json(['error' => 'فشل الحفظ الجماعي: ' . $e->getMessage()], 500);
        }
    }

    // === Private helpers ===

    private function createEvaluation(int $employeeId, int $templateId, string $date, string $evalName, string $evalTitle, ?string $evalNote = null, ?int $evaluatorEmployeeId = null): int
    {
        $db = Database::getInstance();
        $userId = (int)Auth::id();
        // CD-041.5: fallback to sysadmin (1) if session user missing/deleted
        if ($userId < 1) $userId = 1;
        $db->query('SELECT id FROM users WHERE id = :id');
        $db->bind(':id', $userId);
        if (!$db->fetch()) $userId = 1;

        // DIR-UAT-FIXES-PHASE2/1.2: ربط اختياري — لا يُرسل 0 أبداً.
        $resolvedEvaluator = EvaluatorResolver::resolve($evaluatorEmployeeId, $evalName, $evalTitle);
        if ($resolvedEvaluator['error'] !== null) {
            throw new \RuntimeException($resolvedEvaluator['error']);
        }
        $evalName = $resolvedEvaluator['name'];
        $evalTitle = $resolvedEvaluator['title'];
        $evaluatorEmpId = $resolvedEvaluator['employee_id'];

        // Get template target_type for evaluation_type
        $db->query('SELECT target_type FROM form_templates WHERE id = :id');
        $db->bind(':id', $templateId);
        $tpl = $db->fetch();
        $evalType = 'annual';
        if ($tpl) {
            $targetType = $tpl->target_type;
            if ($targetType === 'course' || $targetType === 'employee_in_course') $evalType = 'course';
            elseif ($targetType === 'workshop' || $targetType === 'employee_in_workshop') $evalType = 'workshop';
        }

        // Get employee snapshot data
        $empModel = new Employee();
        $emp = $empModel->findById($employeeId);
        if (!$emp) throw new \RuntimeException("الموظف غير موجود");

        $db->query(
            'INSERT INTO evaluations
                (template_id, status, evaluation_date, evaluation_type, evaluated_employee_id,
                 evaluator_employee_id, evaluator_name, evaluator_title, notes,
                 employee_name, employee_code, branch_name, department_name, position_name,
                 entity_type, entity_id, created_by_user_id, created_at)
             VALUES
                (:tpl, "draft", :date, :etype, :emp,
                 :eval_emp, :eval_name, :eval_title, :notes,
                 :emp_name, :emp_code, :branch, :dept, :pos,
                 "employee", :entity, :user, NOW())'
        );
        $db->bind(':tpl', $templateId);
        $db->bind(':date', $date);
        $db->bind(':etype', $evalType);
        $db->bind(':emp', $employeeId);
        $db->bind(':entity', $employeeId);
        $db->bind(':eval_emp', $evaluatorEmpId);
        $db->bind(':eval_name', $evalName);
        $db->bind(':eval_title', $evalTitle);
        $db->bind(':notes', $evalNote);
        $db->bind(':emp_name', $emp->full_name);
        $db->bind(':emp_code', $emp->emp_code ?? ''); // DIR-BULK-CREATE-FIX-V2.0: evaluations.employee_code NOT NULL
        $db->bind(':branch', $emp->branch_name ?? '');
        $db->bind(':dept', $emp->department_name ?? '');
        $db->bind(':pos', $emp->position_title ?? '');
        $db->bind(':user', $userId);
        $db->execute();

        return (int)$db->lastInsertId();
    }

    private function saveResults(int $evaluationId, array $results, int $templateId, int $finalGradeId = 0): void
    {
        $db = Database::getInstance();
        $evalModel = new Evaluation();

        // CD-024: load template structure to know each section's type
        $template = (new Template())->getTemplateWithStructure($templateId);
        $sectionsMap = [];
        foreach (($template['criteria'] ?? []) as $criterion) {
            foreach (($criterion['sections'] ?? []) as $section) {
                $sectionsMap[(int)$section['id']] = $section;
            }
        }

        // Save answers — type-aware storage
        foreach ($results as $sectionId => $data) {
            if (strpos((string)$sectionId, 'notes') !== false || strpos((string)$sectionId, 'grade_label') !== false && !is_array($data)) {
                continue; // skip non-section keys (notes, legacy grade_label)
            }
            $sectionId = (int)$sectionId;
            if (!isset($sectionsMap[$sectionId])) continue;

            $section = $sectionsMap[$sectionId];
            $type = $section['evaluation_type'] ?? 'percentage';

            // Determine raw_value + normalized_score based on type + provided field
            $rawValue = '';
            $normalizedScore = null;

            if ($type === 'textarea' || $type === 'text') {
                $rawValue = (string)($data['text'] ?? '');
                $normalizedScore = null;
            } elseif ($type === 'overall_grade') {
                $rawValue = (string)($data['grade_label'] ?? '');
                $normalizedScore = null;
            } else {
                // numeric/percentage/grade/boolean/helper/formula/auto
                $score = isset($data['score']) ? (float)$data['score'] : null;
                if ($score !== null) {
                    $rawValue = (string)$score;
                    // CD-043 v40: تطابق Evaluation.php — numeric وpercentage يحترمان min/max،
                    // وboolean يُخزَّن 100/0 (كان 1/0)، وgrade يبقى قيمته الخام.
                    if ($type === 'numeric' || $type === 'percentage') {
                        $maxRaw = $section['max_value'] ?? null;
                        $minRaw = $section['min_value'] ?? null;
                        $max = ($maxRaw === null || $maxRaw === '') ? 100.0 : (float)$maxRaw;
                        $min = ($minRaw === null || $minRaw === '') ? 0.0 : (float)$minRaw;
                        if ($max > $min) {
                            // CD-043 v41: تقصّ الخام إلى النطاق قبل التخزين (مطابق Evaluation.php)
                            if (is_numeric($data['score'] ?? null)) {
                                $clamped = max($min, min($max, $score));
                                if ($clamped !== $score) { $score = $clamped; $rawValue = (string)$clamped; }
                            }
                            $normalizedScore = (($score - $min) / ($max - $min)) * 100;
                        } else {
                            $normalizedScore = 0.0;
                        }
                    } elseif ($type === 'boolean') {
                        $normalizedScore = ((float)$score === 1.0) ? 100.0 : 0.0;
                    } else {
                        $normalizedScore = $score;
                    }
                }
            }

            $notes = $data['notes'] ?? '';

            $db->query(
                'INSERT INTO evaluation_answers (evaluation_id, section_id, raw_value, normalized_score, notes)
                 VALUES (:eval, :section, :raw, :score, :notes)'
            );
            $db->bind(':eval', $evaluationId);
            $db->bind(':section', $sectionId);
            $db->bind(':raw', $rawValue);
            $db->bind(':score', $normalizedScore);
            $db->bind(':notes', $notes);
            $db->execute();
        }

        // Calculate score and update status
        $isDescriptive = $this->isDescriptiveTemplate($templateId);
        if (!$isDescriptive) {
            $finalScore = $evalModel->calculateFinalScore($evaluationId);
            $evalModel->updateScoreAndStatus($evaluationId, $finalScore, 'completed');
        } else {
            // CD-024: descriptive — find the overall_grade section's answer
            $gradeLabel = '';
            $gradeValue = 0.0;
            // First: check per-section grade_label (new CD-024 format)
            foreach ($sectionsMap as $sid => $sec) {
                if (($sec['evaluation_type'] ?? '') === 'overall_grade') {
                    $ans = $results[$sid] ?? null;
                    if (is_array($ans) && !empty($ans['grade_label'])) {
                        $gradeLabel = (string)$ans['grade_label'];
                        break;
                    }
                }
            }
            // Fallback: legacy top-level grade_label or final_grade_label
            if (!$gradeLabel) {
                $gradeLabel = (string)($results['grade_label'] ?? $_POST['final_grade_label'] ?? '');
            }
            // BUG-4: bulk per-item / form final_grade_id (not inside results)
            if (!$gradeLabel) {
                $fgid = $finalGradeId > 0 ? $finalGradeId : (int)($results['final_grade_id'] ?? $_POST['final_grade_id'] ?? 0);
                if ($fgid > 0) {
                    $gs = (new \App\Models\GradingScale())->findActiveById($fgid);
                    if ($gs) {
                        $gradeLabel = (string)$gs->grade_label;
                        $gradeValue = (float)$gs->max_value;
                    }
                }
            }
            if ($gradeLabel) {
                // CD-026: تحويل التقدير إلى مقياس 0-100 (max_value) بدل 1-5 (numeric_value)
                $scaleName = 'السلم الخماسي';
                foreach ($sectionsMap as $sec) {
                    if (($sec['evaluation_type'] ?? '') === 'overall_grade') {
                        $opts = is_string($sec['evaluation_options'] ?? '') ? json_decode($sec['evaluation_options'], true) : ($sec['evaluation_options'] ?? []);
                        if (is_array($opts) && !empty($opts['scale_name'])) {
                            $scaleName = (string)$opts['scale_name'];
                            break;
                        }
                    }
                }
                // ابحث في صفوف السلم عن grade_label المطابق وخذ max_value (0-100)
                $scaleRows = (new \App\Models\GradingScale())->getByName($scaleName);
                foreach ($scaleRows as $g) {
                    if ($g->grade_label === $gradeLabel) {
                        $gradeValue = (float)$g->max_value;
                        break;
                    }
                }
            }
            // BUG-4: descriptive requires a valid overall grade; never persist an invalid descriptive evaluation.
            if (!$gradeLabel || $gradeValue <= 0) {
                throw new \RuntimeException('التقييم الوصفي يتطلب تقديرًا عامًا صالحًا من سلم التقديرات النشط.');
            }
            $evalModel->updateScoreGradeAndStatus($evaluationId, $gradeValue, $gradeLabel, $gradeValue, 'completed');
        }
    }

    /**
     * CD-029: تحديث/إدراج سجل مشاركة في جدول participants.
     */
    private function syncParticipant(string $table, string $fkCol, int $fkId, int $employeeId, $db): void {
        $db->query("SELECT id FROM {$table} WHERE {$fkCol} = :fk AND employee_id = :eid LIMIT 1");
        $db->bind(':fk', $fkId);
        $db->bind(':eid', $employeeId);
        $existing = $db->fetch();
        if ($existing) {
            $db->query("UPDATE {$table} SET status = 'completed', completed_at = NOW() WHERE id = :id");
            $db->bind(':id', (int)$existing->id);
            $db->execute();
        } else {
            $db->query("INSERT INTO {$table} ({$fkCol}, employee_id, status, enrolled_at, completed_at) VALUES (:fk, :eid, 'completed', NOW(), NOW())");
            $db->bind(':fk', $fkId);
            $db->bind(':eid', $employeeId);
            $db->execute();
        }
    }

    /** v39: تنظيف «ملاحظة ورأي المقيم» — حد 4000 حرف، وnull عند الفراغ. */
    private function cleanEvaluatorNote($value): ?string
    {
        $value = trim((string)$value);
        return $value === '' ? null : mb_substr($value, 0, 4000, 'UTF-8');
    }

    private function isDescriptiveTemplate(int $templateId): bool
    {
        $db = Database::getInstance();
        $db->query('SELECT evaluation_mode FROM form_templates WHERE id = :id');
        $db->bind(':id', $templateId);
        $tpl = $db->fetch();
        // DIR-TEMPLATE-BUILDER-COMPREHENSIVE-FIX-V1.0/BUG-1: mixed = numeric always.
        return $tpl && (($tpl->evaluation_mode ?? 'general') === 'descriptive');
    }

    /**
     * BUG-4 (hardening): true only when a descriptive evaluation carries a valid
     * overall grade (active grading-scale id or a known grade label).
     */
    private function hasValidDescriptiveGrade(array $results, int $finalGradeId = 0): bool
    {
        $gsModel = new \App\Models\GradingScale();

        $candidateId = $finalGradeId > 0
            ? $finalGradeId
            : (int)($results['final_grade_id'] ?? $_POST['final_grade_id'] ?? 0);
        if ($candidateId > 0 && $gsModel->findActiveById($candidateId)) {
            return true;
        }

        $labels = [];
        if (!empty($results['grade_label'])) {
            $labels[] = (string)$results['grade_label'];
        }
        foreach ($results as $value) {
            if (is_array($value) && !empty($value['grade_label'])) {
                $labels[] = (string)$value['grade_label'];
            }
        }
        $fallback = (string)($_POST['final_grade_label'] ?? '');
        if ($fallback !== '') {
            $labels[] = $fallback;
        }
        if (empty($labels)) {
            return false;
        }

        foreach ($gsModel->getActive() as $grade) {
            if ((float)$grade->max_value <= 0) {
                continue;
            }
            foreach ($labels as $label) {
                if ((string)$grade->grade_label === $label) {
                    return true;
                }
            }
        }
        return false;
    }
}
