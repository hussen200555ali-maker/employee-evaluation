<?php
declare(strict_types=1);

namespace App\Services\Excel;

/**
 * CD-043 P3: فحوصات النطاق (فرع/قسم) — §10.3 + R-SCP-01.
 */
final class ExcelScope
{
    /**
     * فحص تبعية القسم للفرع.
     * @return string|null رسالة خطأ أو null إذا OK.
     */
    public static function departmentBelongsToBranch(?int $deptBranchId, ?int $branchId): ?string
    {
        if ($branchId === null || $deptBranchId === null) { return null; }
        if ($deptBranchId !== $branchId) {
            return 'القسم المحدد لا يتبع الفرع المختار.';
        }
        return null;
    }

    /**
     * فحص وجود فرع/قسم في الخرائط.
     * @return array قائمة أخطاء (code,message).
     */
    public static function validateBranchDepartment(string $branchName, string $departmentName, array $branchMap, array $departmentMap): array
    {
        $errors = [];
        if ($branchName !== '' && !isset($branchMap[$branchName])) {
            $errors[] = ['code' => 'BRANCH_NOT_FOUND', 'message' => 'الفرع ' . $branchName . ' غير موجود.'];
        }
        if ($departmentName !== '') {
            // DIR-UAT-FIXES-PHASE2/1.3: القسم مقيّد بالفرع (branch_id|name) وليس بالاسم فقط.
            $branchId = $branchName !== '' ? ($branchMap[$branchName] ?? null) : null;
            if ($branchId !== null) {
                $found = isset($departmentMap[$branchId . '|' . $departmentName]);
                if (!$found) {
                    $errors[] = [
                        'code' => self::hasDepartmentName($departmentMap, $departmentName) ? 'DEPARTMENT_BRANCH_MISMATCH' : 'DEPARTMENT_NOT_FOUND',
                        'message' => self::hasDepartmentName($departmentMap, $departmentName)
                            ? 'القسم ' . $departmentName . ' لا يتبع الفرع ' . $branchName . '.'
                            : 'القسم ' . $departmentName . ' غير موجود.',
                    ];
                }
            } elseif (!self::hasDepartmentName($departmentMap, $departmentName)) {
                $errors[] = ['code' => 'DEPARTMENT_NOT_FOUND', 'message' => 'القسم ' . $departmentName . ' غير موجود.'];
            }
        }
        return $errors;
    }

    private static function hasDepartmentName(array $departmentMap, string $departmentName): bool
    {
        if (isset($departmentMap[$departmentName])) {
            return true;
        }
        $suffix = '|' . $departmentName;
        foreach ($departmentMap as $key => $id) {
            if (is_string($key) && substr($key, -strlen($suffix)) === $suffix) {
                return true;
            }
        }
        return false;
    }
}
