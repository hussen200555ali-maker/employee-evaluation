<?php
/**
 * Smoke test لميزة eval-year-ux (شاشة تقييمات الموظف حسب السنة).
 * يتحقق من مؤشرات الواجهة فقط — بدون DB وبدون تعديل app/.
 */
class EvalYearUxSmokeTest extends TestCase
{
    private function viewPath(): string
    {
        return APP_ROOT . '/app/Views/employees/evaluations_by_year.php';
    }

    public function testViewContainsExpectedUxMarkers(): void
    {
        $path = $this->viewPath();
        $this->assertTrue(is_file($path), 'ملف العرض evaluations_by_year.php غير موجود.');
        $content = file_get_contents($path);
        $this->assertIsString($content);

        // لوحة التحليلات مطوية افتراضيًا + زر الإظهار
        $this->assertStringContainsString('analytics-collapsed', $content, 'لوحة التحليلات يجب أن تكون مطوية افتراضيًا.');
        $this->assertStringContainsString('toggleAnalyticsBtn', $content, 'زر إظهار/إخفاء التحليلات مفقود.');

        // الفلاتر المطلوبة
        foreach (['filterSearch', 'filterTemplate', 'filterMonth', 'filterStatus', 'filterScore'] as $id) {
            $this->assertStringContainsString($id, $content, "عنصر الفلتر المفقود: {$id}");
        }

        // حالة عدم وجود نتائج
        $this->assertStringContainsString('noResultsBox', $content, 'مؤشر عدم وجود نتائج مفقود.');

        // إزالة الملخص السريع القديم
        $this->assertFalse(str_contains($content, 'الملخص السريع'), 'يجب ألا يحتوي العرض على الملخص السريع القديم.');
    }
}
