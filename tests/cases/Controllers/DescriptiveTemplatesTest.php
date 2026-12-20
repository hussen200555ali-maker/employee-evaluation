<?php
/**
 * Phase 2 — Descriptive Templates (updated)
 *
 * Rules (Phase 2):
 *   - Descriptive accepts ONLY text/textarea sections.
 *   - Descriptive rejects numeric/percentage/grade/boolean/overall_grade in template.
 *   - No overall_grade section required in descriptive template (overall grade is dynamic at evaluation input).
 *   - Text sections do not affect numeric score calculation.
 */

use App\Core\Database;
use App\Controllers\BuilderController;
use App\Models\Evaluation;

class DescriptiveTemplatesTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        $this->skipIfDbUnavailable();
    }

    private function loginAsTemplateManager(): int
    {
        $db = Database::getInstance();
        $db->query('SELECT id FROM users ORDER BY id LIMIT 1');
        $userId = (int)$db->fetchColumn();
        $this->assertTrue($userId > 0, 'No user found for template-manager session.');

        $_SESSION['user_id']          = $userId;
        $_SESSION['user_roles']       = ['Admin'];
        $_SESSION['user_permissions'] = ['templates.manage'];
        $_SESSION['user_object']      = (object)[
            'id'        => $userId,
            'username'  => 'phase2-test',
            'full_name' => 'Phase2 Test',
        ];
        return $userId;
    }

    private function invokeValidateWeights(BuilderController $ctrl, array $structure, string $mode): ?string
    {
        $reflection = new \ReflectionClass($ctrl);
        $method = $reflection->getMethod('validateWeights');
        $method->setAccessible(true);
        return $method->invoke($ctrl, $structure, $mode);
    }

    private function fetchAnyUserId(): int
    {
        $db = Database::getInstance();
        $db->query('SELECT id FROM users ORDER BY id LIMIT 1');
        $userId = (int)$db->fetchColumn();
        $this->assertTrue($userId > 0, 'No user found for created_by_user_id.');
        return $userId;
    }

    private function makeNumericEvaluationWithSection(float $score, array $extraSections = []): array
    {
        $pdo = Database::getInstance()->getPdo();
        $stamp = 'P2DESC-' . bin2hex(random_bytes(3));

        $pdo->prepare('INSERT INTO form_templates (template_name, target_type, evaluation_mode, is_active, version)
                       VALUES (:name, "employee", "general", 1, 1)')
            ->execute(['name' => 'P2 Desc numeric ' . $stamp]);
        $templateId = (int)$pdo->lastInsertId();

        $pdo->prepare('INSERT INTO criteria (template_id, criterion_name, criterion_weight, order_index)
                       VALUES (:tid, "C1", 100, 1)')
            ->execute(['tid' => $templateId]);
        $criterionId = (int)$pdo->lastInsertId();

        $pdo->prepare('INSERT INTO criteria_sections (criterion_id, section_name, evaluation_type, min_value, max_value, section_weight, order_index)
                       VALUES (:cid, "S-num", "percentage", 0, 100, 100, 1)')
            ->execute(['cid' => $criterionId]);
        $sectionId = (int)$pdo->lastInsertId();

        foreach ($extraSections as $extra) {
            $pdo->prepare('INSERT INTO criteria_sections (criterion_id, section_name, evaluation_type, section_weight, evaluation_options, order_index)
                           VALUES (:cid, :name, :type, 0, :opts, :ord)')
                ->execute([
                    'cid'  => $criterionId,
                    'name' => $extra['name'],
                    'type' => $extra['type'],
                    'opts' => $extra['opts'] ?? null,
                    'ord'  => $extra['order'] ?? 2,
                ]);
        }

        $empCode = 'P2N-' . bin2hex(random_bytes(3));
        $pdo->prepare('INSERT INTO employees (emp_code, full_name, is_active, profile_status)
                       VALUES (:code, :name, 1, "complete")')
            ->execute(['code' => $empCode, 'name' => 'P2 Emp']);
        $employeeId = (int)$pdo->lastInsertId();

        $creatorId = $this->fetchAnyUserId();
        $pdo->prepare('INSERT INTO evaluations (template_id, status, evaluation_date, evaluation_type, evaluated_employee_id, employee_name, employee_code, entity_type, entity_id, created_by_user_id, created_at)
                       VALUES (:tpl, "draft", CURDATE(), "annual", :emp, :ename, :ecode, "employee", :entity, :creator, NOW())')
            ->execute([
                'tpl' => $templateId, 'emp' => $employeeId, 'entity' => $employeeId,
                'creator' => $creatorId,
                'ename' => 'P2 Emp', 'ecode' => $empCode,
            ]);
        $evaluationId = (int)$pdo->lastInsertId();

        $pdo->prepare('INSERT INTO evaluation_answers (evaluation_id, section_id, raw_value, normalized_score)
                       VALUES (:eid, :sid, :raw, :norm)')
            ->execute(['eid' => $evaluationId, 'sid' => $sectionId, 'raw' => (string)$score, 'norm' => $score]);

        return [$evaluationId, $sectionId, $templateId];
    }

    // Case 1: descriptive template with text-only sections passes (no overall_grade, no 100% weights)
    public function testDescriptiveAllowsTextOnlySectionsWithoutOverallGrade(): void
    {
        $db = Database::getInstance();
        $db->beginTransaction();
        $previousSession = $_SESSION;
        try {
            $this->loginAsTemplateManager();
            $structure = [
                [
                    'name' => 'وصفية', 'description' => '', 'weight' => 0,
                    'sections' => [
                        ['type' => 'text', 'weight' => 0, 'name' => 'نص قصير'],
                        ['type' => 'textarea', 'weight' => 0, 'name' => 'نص طويل'],
                    ],
                ],
            ];
            $ctrl = new BuilderController();
            $error = $this->invokeValidateWeights($ctrl, $structure, 'descriptive');
            $this->assertNull($error, 'Descriptive text-only template should be accepted. Error: ' . (string)$error);
        } finally {
            $_SESSION = $previousSession;
            $db->rollBack();
        }
    }

    // Case 2: descriptive rejects numeric/grade/percentage/boolean/overall_grade sections in template
    public function testDescriptiveRejectsNonTextSection(): void
    {
        $db = Database::getInstance();
        $db->beginTransaction();
        $previousSession = $_SESSION;
        try {
            $this->loginAsTemplateManager();
            $ctrl = new BuilderController();
            foreach (['numeric', 'percentage', 'grade', 'boolean', 'overall_grade'] as $badType) {
                $structure = [
                    [
                        'name' => 'وصفية', 'description' => '', 'weight' => 0,
                        'sections' => [
                            ['type' => $badType, 'weight' => 0, 'name' => 'bad'],
                        ],
                    ],
                ];
                $error = $this->invokeValidateWeights($ctrl, $structure, 'descriptive');
                $this->assertTrue($error !== null, "Descriptive must reject section type: {$badType}");
            }
        } finally {
            $_SESSION = $previousSession;
            $db->rollBack();
        }
    }

    // Case 3: descriptive without overall_grade passes (explicit)
    public function testDescriptiveWithoutOverallGradePasses(): void
    {
        $db = Database::getInstance();
        $db->beginTransaction();
        $previousSession = $_SESSION;
        try {
            $this->loginAsTemplateManager();
            $structure = [
                [
                    'name' => 'وصفية', 'description' => '', 'weight' => 0,
                    'sections' => [
                        ['type' => 'textarea', 'weight' => 0, 'name' => 'ملاحظة'],
                    ],
                ],
            ];
            $ctrl = new BuilderController();
            $error = $this->invokeValidateWeights($ctrl, $structure, 'descriptive');
            $this->assertNull($error, 'Descriptive without overall_grade should pass. Error: ' . (string)$error);
        } finally {
            $_SESSION = $previousSession;
            $db->rollBack();
        }
    }

    // General (non-descriptive) still enforces 100% weights
    public function testGeneralStillEnforces100Percent(): void
    {
        $db = Database::getInstance();
        $db->beginTransaction();
        $previousSession = $_SESSION;
        try {
            $this->loginAsTemplateManager();
            $structure = [
                [
                    'name' => 'عام', 'description' => '', 'weight' => 50,
                    'sections' => [
                        ['type' => 'percentage', 'weight' => 100, 'name' => 'درجة'],
                    ],
                ],
            ];
            $ctrl = new BuilderController();
            $error = $this->invokeValidateWeights($ctrl, $structure, 'general');
            $this->assertTrue($error !== null, 'General mode must enforce 100% total.');
            $this->assertStringContainsString('100%', (string)$error);
        } finally {
            $_SESSION = $previousSession;
            $db->rollBack();
        }
    }

    // Text section does not affect numeric score calculation
    public function testTextSectionDoesNotAffectFinalScore(): void
    {
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            [$evaluationId, $sectionId, $templateId] = $this->makeNumericEvaluationWithSection(80.0, [
                ['name' => 'ملاحظة', 'type' => 'textarea', 'opts' => json_encode(['max_chars' => 500, 'required' => false]), 'order' => 2],
            ]);

            $pdo = $db->getPdo();
            $textSectionId = (int)$pdo->query("SELECT id FROM criteria_sections WHERE criterion_id = (SELECT id FROM criteria WHERE template_id = {$templateId} LIMIT 1) AND evaluation_type = 'textarea' LIMIT 1")->fetchColumn();
            $this->assertTrue($textSectionId > 0, 'textarea section should exist.');

            $pdo->prepare('INSERT INTO evaluation_answers (evaluation_id, section_id, raw_value, normalized_score)
                           VALUES (:eid, :sid, :raw, NULL)')
                ->execute(['eid' => $evaluationId, 'sid' => $textSectionId, 'raw' => 'نص لا يؤثر على النتيجة']);

            $evalModel = new Evaluation();
            $score = $evalModel->calculateFinalScore($evaluationId);

            $this->assertNotNull($score, 'Score should not be null.');
            $this->assertSame(80.0, (float)$score, 'Text section must not affect numeric score.');
        } finally {
            $db->rollBack();
        }
    }
}