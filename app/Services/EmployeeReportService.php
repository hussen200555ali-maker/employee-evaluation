<?php

namespace App\Services;

use App\Core\Database;
use InvalidArgumentException;

class EmployeeReportService
{
    private const CANONICAL_SCALE = 'السلم الخماسي';

    private Database $db;
    private AveragesEngine $averagesEngine;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->averagesEngine = new AveragesEngine();
    }

    public function getProfileReport(int $employeeId): array
    {
        if ($employeeId < 1) {
            throw new InvalidArgumentException('Invalid employee id.');
        }

        $this->db->query(
            "SELECT e.id, e.evaluation_type, e.evaluation_date, e.status,
                    e.final_score, e.final_grade_label, e.final_grade_value,
                    e.context_type, e.context_id,
                    tp.title AS program_name,
                    tp.start_date AS program_start_date,
                    tp.end_date AS program_end_date,
                    e.template_id,
                    t.template_name, t.target_type,
                    e.notes AS evaluator_notes
             FROM evaluations e
             LEFT JOIN form_templates t ON t.id = e.template_id
             LEFT JOIN training_programs tp ON tp.id = e.context_id
             INNER JOIN employees emp ON emp.id = e.evaluated_employee_id
             WHERE e.evaluated_employee_id = :employee_id
               AND e.status IN ('approved', 'completed')
             ORDER BY e.evaluation_date DESC, e.id DESC"
        );
        $this->db->bind(':employee_id', $employeeId);
        $records = $this->db->fetchAll();
        $scale = $this->getCanonicalScale();

        foreach ($records as $record) {
            $record->template_id = isset($record->template_id) && $record->template_id !== null
                ? (int)$record->template_id
                : null;
            $record->template_name = (isset($record->template_name) && trim((string)$record->template_name) !== '')
                ? (string)$record->template_name
                : null;
            $record->program_start_date = (isset($record->program_start_date) && (string)$record->program_start_date !== '')
                ? (string)$record->program_start_date
                : null;
            $record->program_end_date = (isset($record->program_end_date) && (string)$record->program_end_date !== '')
                ? (string)$record->program_end_date
                : null;
            $record->evaluator_notes = (isset($record->evaluator_notes) && trim((string)$record->evaluator_notes) !== '')
                ? (string)$record->evaluator_notes
                : null;

            $record->grade_value = $record->final_grade_value !== null
                ? (float)$record->final_grade_value
                : $this->averagesEngine->gradeValueForScore($record->final_score, $scale);
            $record->grade_label = $record->final_grade_label
                ?: $this->averagesEngine->gradeLabelForScore($record->final_score, $scale);
            $targetType = $record->target_type ?? null;
            if ($targetType === 'employee') {
                $derivedType = 'employee';
            } elseif ($targetType === 'skill') {
                $derivedType = 'skill';
            } elseif (in_array($targetType, ['employee_in_course', 'course'], true)) {
                $derivedType = 'course';
            } elseif (in_array($targetType, ['employee_in_workshop', 'workshop'], true)) {
                $derivedType = 'workshop';
            } else {
                $derivedType = $record->evaluation_type ?: 'annual';
            }
            $record->evaluation_type = $derivedType;
            $record->evaluation_type_label = $this->evaluationTypeLabel($derivedType);
        }

        $averages = [];
        foreach (['overall', 'employee', 'annual', 'periodic', 'course', 'workshop', 'skill'] as $type) {
            $matchingRecords = $type === 'overall'
                ? $records
                : array_values(array_filter(
                    $records,
                    static fn(object $record): bool => $record->evaluation_type === $type
                ));
            $averages[$type] = $this->averagesEngine->summarize($matchingRecords, $scale);
        }

        $typeMeta = [
            'course'   => ['key' => 'course',   'title' => 'تقييمات الدورات التدريبية'],
            'workshop' => ['key' => 'workshop', 'title' => 'ورش العمل'],
            'skill'    => ['key' => 'skill',    'title' => 'التقييمات المهارية'],
            'employee' => ['key' => 'employee', 'title' => 'التقييمات الفردية'],
            'annual'   => ['key' => 'annual',   'title' => 'التقييمات السنوية'],
            'periodic' => ['key' => 'periodic', 'title' => 'التقييمات الدورية'],
        ];

        $groups = [];
        foreach ($typeMeta as $type => $meta) {
            $matchingIndexes = [];
            foreach ($records as $idx => $record) {
                if (($record->evaluation_type ?? null) === $type) {
                    $matchingIndexes[] = $idx;
                }
            }
            $matchingRecords = array_map(static fn(int $i) => $records[$i], $matchingIndexes);
            $groups[$type] = [
                'key' => $meta['key'],
                'title' => $meta['title'],
                'records' => $matchingRecords,
                'summary' => $averages[$type] ?? $this->averagesEngine->summarize([], $scale),
                'template_groups' => $this->buildTemplateGroups($matchingIndexes, $records, $scale),
            ];
        }

        return [
            'records' => $records,
            'groups' => $groups,
            'averages' => $averages,
            'yearly' => $this->averagesEngine->summarizeByYear($records, $scale),
            'grading_scale_available' => $scale !== [],
            'grading_scale_max_value' => $scale === []
                ? null
                : max(array_map(static fn(object $grade): float => (float)$grade->numeric_value, $scale)),
            'average_max_value' => 100,
        ];
    }

    /**
     * Build per-template groups for a type. Stores record_indexes only (no record duplication)
     * to prevent snapshot_json bloat.
     *
     * @param int[] $recordIndexes
     * @param object[] $allRecords
     * @param object[] $scale
     * @return array<int, array{template_id:?int,template_name:string,record_indexes:int[],summary:array}>
     */
    private function buildTemplateGroups(array $recordIndexes, array $allRecords, array $scale): array
    {
        $buckets = [];
        $order = [];
        foreach ($recordIndexes as $idx) {
            $record = $allRecords[$idx] ?? null;
            if (!$record) {
                continue;
            }
            $templateId = isset($record->template_id) && $record->template_id !== null ? (int)$record->template_id : 0;
            $templateName = (isset($record->template_name) && trim((string)$record->template_name) !== '')
                ? trim((string)$record->template_name)
                : 'نموذج غير محدد';
            $key = $templateId > 0 ? 'id:' . $templateId : 'name:' . mb_strtolower($templateName);
            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'template_id' => $templateId > 0 ? $templateId : null,
                    'template_name' => $templateName,
                    'record_indexes' => [],
                ];
                $order[] = $key;
            }
            $buckets[$key]['record_indexes'][] = $idx;
        }

        $result = [];
        foreach ($order as $key) {
            $bucket = $buckets[$key];
            $templateRecords = array_map(static fn(int $i) => $allRecords[$i], $bucket['record_indexes']);
            $bucket['summary'] = $this->averagesEngine->summarize($templateRecords, $scale);
            $result[] = $bucket;
        }
        return $result;
    }

    private function getCanonicalScale(): array

    {
        $this->db->query(
            'SELECT grade_label, min_value, max_value, numeric_value
             FROM grading_scales
             WHERE scale_name = :scale_name AND is_active = 1
             ORDER BY sort_order, min_value, id'
        );
        $this->db->bind(':scale_name', self::CANONICAL_SCALE);
        return $this->db->fetchAll();
    }

    private function evaluationTypeLabel(?string $type): string
    {
        return match ($type) {
            'employee' => 'تقييم فردي عام',
            'annual' => 'سنوي',
            'periodic' => 'دوري',
            'course' => 'دورة',
            'workshop' => 'ورشة',
            'skill' => 'مهاري',
            default => 'غير محدد',
        };
    }
}
