<?php
declare(strict_types=1);

namespace App\Services;

/**
 * DIR-UAT-FIXES-ADDITIONAL/D — المطابقة العربية المركزية لأسماء الموظفين.
 *
 * التطبيع **للمقارنة فقط** ولا يُحفظ في قاعدة البيانات. الهدف أن تُعدّ
 * الكتابات المختلفة للاسم الواحد اسماً واحداً عند فحص التكرار أو مطابقة
 * ملف Excel مع الموظفين المسجّلين.
 *
 * أنواع التطبيع الستة:
 *   1) الهمزات:            أ، إ، آ، ٱ  →  ا   (وكذلك ؤ → و، ئ → ي)
 *   2) التاء المربوطة:      ة  →  ه
 *   3) الألف المقصورة:      ى  →  ي
 *   4) التشكيل والتطويل:    إزالة الفتحة/الضمة/الكسرة/السكون/الشدة/التنوين/الألف الخنجرية والتطويل (ـ)
 *   5) المسافات الزائدة:    ضغط المتعددة إلى مسافة واحدة + إزالة الطرفية
 *   6) علامات الترقيم:      إزالة النقطة والفاصلة والشرطة والأقواس وعلامات الاستفهام... إلخ
 *
 * أمثلة:
 *   normalizeName('أحمد')     === 'احمد'
 *   normalizeName('إحمد')     === 'احمد'
 *   normalizeName('آحمد')     === 'احمد'
 *   normalizeName('فاطمة')    === 'فاطمه'
 *   normalizeName('مصطفى')    === 'مصطفي'
 *   normalizeName('مُحَمَّد')  === 'محمد'
 *   normalizeName('  أحمد   الحربي  ') === 'احمد الحربي'
 *   normalizeName('أحمد.الحربي')       === 'احمد الحربي'
 */
final class EmployeeMatcher
{
    /**
     * التطبيع العربي الكامل (الأنواع الستة) — للمقارنة فقط، لا للحفظ.
     */
    public static function normalizeName(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return '';
        }

        // (4) إزالة التشكيل (الحركات)، الألف الخنجرية، والتطويل (الكشيدة).
        $name = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $name) ?? $name;

        // (1) توحيد الهمزات والألف.
        $name = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $name);
        $name = str_replace('ؤ', 'و', $name);
        $name = str_replace('ئ', 'ي', $name);

        // (2) التاء المربوطة.
        $name = str_replace('ة', 'ه', $name);

        // (3) الألف المقصورة.
        $name = str_replace('ى', 'ي', $name);

        // (6) علامات الترقيم (عربية ولاتينية) → مسافة حتى لا تلتصق الكلمات.
        $name = preg_replace('/\p{P}+/u', ' ', $name) ?? $name;

        // (5) توحيد المسافات وإزالة الطرفية.
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;

        return trim($name);
    }

    /**
     * مفتاح مقارنة موحّد: تطبيع عربي + أحرف صغيرة (للحروف اللاتينية إن وُجدت).
     */
    public static function normalizeKey(string $name): string
    {
        return mb_strtolower(self::normalizeName($name), 'UTF-8');
    }

    /**
     * هل الاسمان متكافئان بعد التطبيع العربي الكامل؟
     *
     * ملاحظة: الأسماء الفارغة (أو المكوّنة من مسافات/ترقيم فقط) لا تُعد متطابقة.
     */
    public static function namesEqual(string $a, string $b): bool
    {
        $ka = trim($a) === '' ? '' : self::normalizeKey($a);
        $kb = trim($b) === '' ? '' : self::normalizeKey($b);

        return $ka !== '' && $ka === $kb;
    }
}
