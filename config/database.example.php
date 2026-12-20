<?php
/**
 * قالب إعدادات قاعدة البيانات (نموذج فقط).
 *
 * الاستخدام:
 *   انسخ هذا الملف إلى config/database.php ثم عدّل القيم لتناسب بيئتك.
 *   ملف config/database.php غير مضمّن في Git (لاحتوائه بيانات اتصال حساسة).
 *
 * ملاحظة: معالج التثبيت العام (public/setup.php) يكتب config/database.php
 * تلقائياً بناءً على المدخلات، فلا تحتاج لتحريره يدوياً في مسار المعالج.
 */

define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'employee_evaluation');
define('DB_CHARSET', 'utf8mb4');
