<div dir="rtl">

# معلومات البيئة (ENVIRONMENT)

مرجع سريع للإصدارات والإعدادات التي بُنيت واختُبرت عليها حزمة **v1.0**.

## الإصدارات الأساسية

| المكوّن | الإصدار المختبر | ملاحظات |
|---|---|---|
| PHP | **8.2.12** (ZTS VC++ 2019 x64) | الحد الأدنى الموصى به: 8.2 |
| MySQL / MariaDB | **MariaDB 10.4.32** | متوافق مع MySQL 8+ |
| Apache | **2.4.58 (Win64)** | يجب تفعيل `mod_rewrite` و`mod_authz_core` |
| Node.js | v24.19.0 | اختياري (أدوات تطوير فقط) |
| npm | 11.17.0 | اختياري |
| Composer | **غير مثبّت على جهاز البناء** | لذلك تُشحن `vendor/` كاملة داخل الحزمة |

## إضافات PHP المطلوبة

تم التحقق من تحميل الإضافات التالية، وكلها مطلوبة للتشغيل الكامل (Excel، PDF، التقارير):

- `pdo_mysql` — الاتصال بقاعدة البيانات (إلزامي)
- `mbstring` — معالجة النصوص العربية (إلزامي)
- `zip` — قراءة/كتابة ملفات Excel
- `gd` — معالجة الصور وتوليد PDF
- `xml`, `dom` — PhpSpreadsheet/PHPWord
- `openssl` — التشفير والجلسات الآمنة
- `fileinfo` — كشف نوع الملفات المرفوعة
- `curl` — طلبات خارجية (إن لزم)
- `intl` — التنسيق/التوطين
- `json` — إلزامي

## إعدادات php.ini الحرجة

القيم التالية يضبطها التطبيق برمجياً في `config/config.php`، لكن يُفضّل رفعها في `php.ini` لتفادي مشاكل التحميل الكبيرة:

| الإعداد | القيمة |
|---|---|
| `memory_limit` | 2048M (يمكن رفعها إلى 4096M) |
| `max_execution_time` | 600 (حتى 1200) |
| `post_max_size` | 256M |
| `upload_max_filesize` | 256M |
| `max_input_vars` | 3000 |
| `display_errors` | Off (يضبطه التطبيق) |
| `log_errors` | On |

## المكتبات الرئيسية (Composer)

| المكتبة | الغرض | ملاحظة الحجم |
|---|---|---|
| `phpoffice/phpspreadsheet` ^1.29 | استيراد/تصدير Excel | — |
| `phpoffice/phpword` ^1.4 | مستندات Word | — |
| `mpdf/mpdf` ^8.0 | توليد PDF | ~95 MB (الأكبر) |
| `dompdf/dompdf` ^3.1 | توليد PDF | ~9 MB |
| `tecnickcom/tcpdf` ^6.10 | توليد PDF | ~26 MB |
| `khaled.alshamaa/ar-php` ^7.0 | معالجة النصوص العربية | ~63 MB |
| `phpunit/phpunit` ^11.5 (dev) | الاختبارات | ~4 MB |

> `vendor/` تُشحن كاملة لأن جهاز البناء لا يحتوي Composer، ولضمان العمل دون إنترنت.

## مسار المستندات الجذري (DocumentRoot)

الجذر `.htaccess` يعيد توجيه كل الطلبات إلى `public/index.php` ويمنع الوصول المباشر إلى ملفات `.sql`. لذلك:

- **DocumentRoot يجب أن يكون جذر الحزمة** (مثلاً `C:\xampp\htdocs\employee-evaluation`)، وليس مجلد `public/`.
- `APP_URL` يُشتق تلقائياً من الطلب؛ راجع `config/config.php` إن احتجت تثبيته يدوياً.

</div>
