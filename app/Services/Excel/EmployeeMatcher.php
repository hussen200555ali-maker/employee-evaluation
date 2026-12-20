<?php
declare(strict_types=1);

namespace App\Services\Excel;

use App\Services\EmployeeMatcher as CentralEmployeeMatcher;

/**
 * CD-043 P3: مطابقة الموظف (§10) — 12 حالة + تطبيع الاسم.
 *
 * DIR-UAT-FIXES-ADDITIONAL/D: أصبح هذا الصنف غلافاً متوافقاً يفوّض التطبيع
 * إلى المرجع المركزي {@see \App\Services\EmployeeMatcher} (6 أنواع تطبيع).
 * أُبقي هنا للحفاظ على التوافق مع الاستدعاءات القائمة في الاستيراد.
 */
final class EmployeeMatcher
{
    /**
     * تطبيع عربي كامل (الهمزات، التاء المربوطة، الألف المقصورة، التشكيل،
     * المسافات، الترقيم) — للمقارنة فقط.
     */
    public static function normalizeName(string $name): string
    {
        return CentralEmployeeMatcher::normalizeName($name);
    }

    /**
     * تطبّع للبحث (lowercase بعد تطبيع عربي).
     */
    public static function normalizeKey(string $name): string
    {
        return CentralEmployeeMatcher::normalizeKey($name);
    }

    /**
     * هل الاسمان متكافئان بعد التطبيع؟
     */
    public static function namesEqual(string $a, string $b): bool
    {
        return CentralEmployeeMatcher::namesEqual($a, $b);
    }
}
