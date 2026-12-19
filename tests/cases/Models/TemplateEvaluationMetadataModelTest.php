<?php

use App\Core\Database;
use App\Models\Evaluation;
use App\Models\Template;

class TemplateEvaluationMetadataModelTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        $this->skipIfDbUnavailable();
    }

    public function testEvaluationModeIsNormalizedToGeneralAndPersists(): void
    {
        $db = Database::getInstance();
        $db->query('SELECT id FROM users ORDER BY id LIMIT 1');
        $userId = (int)$db->fetchColumn();
        $this->assertTrue($userId > 0, 'No user found to create template.');

        $templateModel = new Template();
        $evaluationId = null;
        $name = 'P2 Mode ' . bin2hex(random_bytes(6));
        $templateId = null;

        try {
            // 1) Save template with evaluation_mode='general' => succeeds and reads back general
            $templateId = (int)$templateModel->createTemplateWithStructure([
                'template_name' => $name,
                'template_description' => 'Phase2 mode test',
                'target_position_id' => null,
                'target_type' => 'employee',
                'evaluation_mode' => 'general',
                'evaluation_frequency' => 'quarterly',
                'target_entity_id' => null,
                'unit_scope' => null,
                'is_active' => 1,
                'user_id' => $userId,
            ], []);
            $this->assertTrue($templateId > 0);

            $created = $templateModel->getTemplateWithStructure($templateId);
            $this->assertSame('general', $created['evaluation_mode']);
            $this->assertSame('quarterly', $created['evaluation_frequency']);

            // 2) Update with legacy 'mixed' => normalized/persisted as 'general'
            $templateModel->updateTemplateWithStructure($templateId, [
                'template_name' => $name,
                'template_description' => 'Phase2 mode test',
                'target_position_id' => null,
                'target_type' => 'employee',
                'evaluation_mode' => 'mixed',
                'evaluation_frequency' => 'monthly',
                'target_entity_id' => null,
                'unit_scope' => null,
                'is_active' => 1,
                'user_id' => $userId,
            ], []);

            $updated = $templateModel->getTemplateWithStructure($templateId);
            $this->assertSame('general', $updated['evaluation_mode'], 'Legacy mixed must normalize to general.');
            $this->assertSame('monthly', $updated['evaluation_frequency']);

            // 3) Update with legacy 'numeric' => normalized/persisted as 'general'
            $templateModel->updateTemplateWithStructure($templateId, [
                'template_name' => $name,
                'template_description' => 'Phase2 mode test',
                'target_position_id' => null,
                'target_type' => 'employee',
                'evaluation_mode' => 'numeric',
                'evaluation_frequency' => 'monthly',
                'target_entity_id' => null,
                'unit_scope' => null,
                'is_active' => 1,
                'user_id' => $userId,
            ], []);
            $updated2 = $templateModel->getTemplateWithStructure($templateId);
            $this->assertSame('general', $updated2['evaluation_mode'], 'Legacy numeric must normalize to general.');

            // Sanity: evaluation metadata still works on a general template
            $evaluationModel = new Evaluation();
            $evaluationId = (int)$evaluationModel->create([
                'template_id' => $templateId,
                'entity_type' => 'employee',
                'evaluation_type' => 'periodic',
                'evaluated_employee_id' => null,
                'evaluator_employee_id' => null,
                'evaluation_date' => date('Y-m-d'),
                'created_by_user_id' => $userId,
                'employee_name' => 'P2 Test Employee',
                'employee_code' => 'P2-' . bin2hex(random_bytes(4)),
                'branch_name' => '',
                'department_name' => '',
                'position_name' => '',
                'final_grade_label' => 'Example',
                'final_grade_value' => 4.0,
            ]);
            $this->assertTrue($evaluationId > 0);

            $createdEvaluation = $evaluationModel->findById($evaluationId);
            $this->assertSame('periodic', $createdEvaluation->evaluation_type);
            $this->assertSame('Example', $createdEvaluation->final_grade_label);

            $evaluationModel->updateScoreGradeAndStatus($evaluationId, null, 'Updated', 5.0, 'completed');
            $updatedEvaluation = $evaluationModel->findById($evaluationId);
            $this->assertSame('Updated', $updatedEvaluation->final_grade_label);
            $this->assertSame('completed', $updatedEvaluation->status);
        } finally {
            if ($evaluationId !== null && $evaluationId > 0) {
                $db->query('DELETE FROM evaluations WHERE id = :id');
                $db->bind(':id', $evaluationId);
                $db->execute();
            }
            if ($templateId !== null && $templateId > 0) {
                $db->query('DELETE FROM form_templates WHERE id = :id');
                $db->bind(':id', $templateId);
                $db->execute();
            }
        }
    }
}