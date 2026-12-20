<div dir="rtl">

# دليل المطوّر (DEVELOPER GUIDE)

مرجع سريع لمن يتابع تطوير النظام بعد تسلّم حزمة **v1.0**.

## 1) المعمارية العامة (MVC مخصصة)

```
Request → الجذر .htaccess → public/index.php → App\Core\Router
        → Controller → Model(PDO) / Service → View(PHP) → Response
```

- **لا إطار عمل خارجي**: نواة صغيرة في `app/Core/`.
- **التحميل التلقائي**: Composer PSR-4 (`App\` → `app/`) عبر `vendor/autoload.php`.
- **الدخول الموحّد**: `public/index.php` يحمّل `config/config.php` + `config/database.php`.

## 2) الملفات والمجلدات الرئيسية

| المسار | الدور |
|---|---|
| `routes/web.php` | تعريف المسارات (GET/POST) وربطها بالمتحكمات والصلاحيات |
| `app/Core/Router.php` | التوجيه + Middleware |
| `app/Core/Controller.php` | القاعدة: `view()`, `json()`, `redirect()` |
| `app/Core/Database.php` | اتصال PDO (Singleton) + `query/bind/fetchAll/fetch` + معاملات |
| `app/Core/Auth.php` | الجلسة، الصلاحيات، CSRF، `refreshUser()` |
| `app/Controllers/` | متحكمات الوحدات (تقييمات، تقارير، موظفون، إعدادات…) |
| `app/Models/` | نماذج PDO لكل كيان |
| `app/Services/` | منطق أعمال (AveragesEngine, EmployeeMatcher, تقارير، Excel…) |
| `app/Views/` | قوالب PHP (RTL) |
| `config/config.php` | إعدادات عامة + `APP_ROOT` + حدود الموارد |
| `config/database.php` | اتصال DB (غير متتبّع — انسخه من `.example`) |
| `database/migrations/` | ترحيلات SQL موثّقة |
| `tests/` | مشغّل اختبارات مستقل (`runner.php`) + حالات `tests/cases/` |
| `setup/` | ملفات التثبيت النظيف + المعالج |

## 3) التشغيل والاختبارات

```bash
# تشغيل كل الاختبارات
php tests/runner.php

# تشغيل حالات تطابق اسماً
php tests/runner.php BulkEvaluationControllerTest
```

- مشغّل بسيط مستقل (لا يعتمد على حزم خارجية): `tests/runner.php`.
- كل ملف اختبار في `tests/cases/**` ينتهي بـ `Test.php` ويورّث `TestCase`.
- حالات فشل معروفة (Technical Debt) موثّقة في `docs/CD-043/TECHNICAL_DEBT.md`؛ لا تُعدّ فشلاً جديداً.

## 4) Git workflow

- الفرع المستقر للحزمة: **`release/v1.0`** (مُوسَّم `v1.0`). `master` لم يُمس.
- للعمل الجديد: أنشئ فرعاً من `release/v1.0`:

```bash
git switch -c feature/<اسم-الميزة> release/v1.0
```

- الرسائل تتبع نمط: `fix(scope): …`, `feat(scope): …`, `docs(scope): …`, `test(scope): …`.
- لا ترفع `config/database.php` أو `.env` أو `CREDENTIALS.txt` أو `vendor/` يدوياً (مضبوطة في `.gitignore`).

## 5) إضافة Migration

1. أنشئ ملفاً جديداً في `database/migrations/` باسم مؤرّخ، مثال:
   `database/migrations/2026-12-14_add_column_x.sql`
2. اكتب SQL متوافقاً مع MariaDB 10.4 (idempotent إن أمكن).
3. طبّقها على قاعدة التطوير يدوياً أو عبر سكربت الترحيل القائم.
4. وثّق التغيير في `CHANGELOG.md`.

## 6) أنماط الكود

- `declare(strict_types=1)` في الوحدات الحديثة.
- دائماً **Prepared Statements** (`Database::bind`) — لا تُدخل قيم المستخدم في SQL.
- تحقّق من الصلاحية خادمياً عبر `Auth::enforce('permission')` في بداية كل إجراء.
- CSRF إلزامي لكل POST: `Auth::validateCsrfToken(...)`.
- عزل النصوص العربية في العرض عبر `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- عمليات حساسة → سجّل تدقيقاً + استخدم Transaction عند تعديل أكثر من جدول.

## 7) نصائح التصحيح (Debug)

- السجلات: `storage/logs/php-error.log` (يضبطه `config/config.php`).
- لتفعيل الأخطاء مؤقتاً: عيّن `DEBUG_MODE` في `config/config.php` أو راجع `error_reporting`.
- فحص توليد Excel/PDF: راجع `storage/logs` و`tests/` (Smoke tests).
- تتبّع الاستعلامات البطيئة: `docs/` تحتوي أدوات تحليل أداء سابقة.

## 8) نقاط معمارية مهمّة

- **حساب الدرجات** يتمركز في `app/Services/AveragesEngine.php` — لا تكرّره في الواجهات.
- **تطبيع الأسماء العربية** يتمركز في `app/Services/EmployeeMatcher.php` (6 أنواع) — استخدمه بدل مقارنات النصوص المباشرة.
- **نطاق التقارير** يُفرض خادمياً في `app/Services/ReportScopeService.php` — لا توسّعه بمعاملات GET.

</div>
