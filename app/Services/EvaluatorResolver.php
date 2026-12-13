<?php
namespace App\Services;

use App\Core\Database;

/**
 * DIR-UAT-FIXES-PHASE2/1.2 — حل بيانات المقيّم بشكل مركزي.
 *
 * القاعدة:
 *  - يقبل الحالتين: موظف مسجّل (ربط اختياري) أو مقيّم نصي حر (اسم/صفة).
 *  - لا يُرسل 0 إلى evaluations.evaluator_employee_id أبداً — القيمة NULL عند عدم الربط.
 *  - إذا أُرسل معرّف غير موجود يتم تجاهله والاعتماد على النص الحر.
 */
final class EvaluatorResolver
{
    /**
     * جلب users.employee_id من قاعدة البيانات (وليس من لقطة الجلسة القديمة).
     */
    public static function currentUserEmployeeId(?int $userId): ?int
    {
        if ($userId === null || $userId < 1) {
            return null;
        }
        $db = Database::getInstance();
        $db->query('SELECT employee_id FROM users WHERE id = :id');
        $db->bind(':id', (int)$userId);
        $row = $db->fetch();
        if (!$row || empty($row->employee_id)) {
            return null;
        }
        return (int)$row->employee_id;
    }

    /**
     * حل المقيّم من بيانات الطلب.
     *
     * @return array{employee_id:?int,name:string,title:string,error:?string}
     */
    public static function resolve($postedId, string $name = '', string $title = ''): array
    {
        $name = trim($name);
        $title = trim($title);
        $candidate = ($postedId !== null && (int)$postedId > 0) ? (int)$postedId : null;

        if ($candidate !== null) {
            $db = Database::getInstance();
            $db->query(
                'SELECT e.id, e.full_name, p.title AS position_title
                   FROM employees e
                   LEFT JOIN positions p ON p.id = e.position_id
                  WHERE e.id = :id'
            );
            $db->bind(':id', $candidate);
            $emp = $db->fetch();
            if ($emp) {
                if ($name === '') {
                    $name = trim((string)$emp->full_name);
                }
                if ($title === '') {
                    $title = trim((string)($emp->position_title ?? ''));
                }
                return [
                    'employee_id' => (int)$emp->id,
                    'name'        => $name,
                    'title'       => $title,
                    'error'       => null,
                ];
            }
            // معرّف غير موجود → تجاهله (لا 0) واستخدم النص الحر أدناه.
        }

        if ($name === '' && $title === '') {
            return [
                'employee_id' => null,
                'name'        => '',
                'title'       => '',
                'error'       => 'يجب تحديد اسم المقيّم أو صفته على الأقل.',
            ];
        }

        return [
            'employee_id' => null,
            'name'        => $name,
            'title'       => $title,
            'error'       => null,
        ];
    }
}
