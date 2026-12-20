<div dir="rtl">

# تقرير التحقق من التثبيت — حزمة v1.0

> **الغرض:** إثبات أن الحزمة `employee-evaluation-v1.0.zip` تُثبَّت وتعمل من الصفر على جهاز نظيف.
> **تاريخ الاختبار:** 2026-12-14
> **البيئة:** PHP 8.2.12 · MariaDB 10.4.32 · Windows 10/11 (XAMPP) — راجع [ENVIRONMENT.md](ENVIRONMENT.md)

---

## 1) ما تم اختباره

| المسار | الوصف | النتيجة |
|---|---|---|
| (أ) معالج الويب | `public/setup.php` على قاعدة فارغة جديدة | ✅ نجح |
| (ب) الاستيراد اليدوي | `schema_only` + `seed_data` + `demo_data` من داخل الحزمة | ✅ نجح |
| تسجيل الدخول | عبر HTTP حقيقي (CSRF + جلسة + تحويل) | ✅ نجح |
| الصفحات الأساسية | لوحة التحكم، الموظفون، التقييمات، القوالب، التقارير، الإدارة | ✅ 200 |
| تقرير/عرض تقييم | `/evaluations/show/{id}` لتقييم Demo | ✅ 200 + عربية + درجة 85 |
| تصدير Excel | تنزيل قالب XLSX (MIME صحيح + ملف ZIP سليم) | ✅ نجح |
| الأصول الثابتة | `/public/css/...` (CSS/JS) | ✅ 200 |
| مجموعة الاختبارات | `php tests/runner.php` | ✅ مطابق للخط الأساسي (الفشل الثلاثي المعروف فقط) |

---

## 2) خطوات مسار الاستيراد اليدوي (المنفّذة فعلياً)

1. فكّ الحزمة إلى مجلد مستقل (7995 ملفاً).
2. إنشاء قاعدة `employee_evaluation_pkgtest` بترميز `utf8mb4` واستيراد الملفات **من داخل الحزمة** بالترتيب:
   `schema_only_v1.0.sql` → `seed_data_v1.0.sql` → `demo_data_v1.0.sql` (كلها `EXIT=0`).
3. نسخ `config/database.example.php` إلى `config/database.php` وتعديل اسم القاعدة.
4. التحقق من البيانات: **48 جدولاً**؛ `users=3`, `employees=5`, `roles=4`, `permissions=52`, `role_permissions=93`, `form_templates=1`, `criteria_sections=2`, `evaluations=1`.
5. تسجيل الدخول: `demo_admin` → 302 إلى `/change-password` (إلزامي عند أول دخول).
6. بعد تعطيل إجبار التغيير (في قاعدة الاختبار فقط) → 302 إلى `/dashboard`.

### الصفحات (بدون أخطاء PHP في السجل)

| المسار | الحالة | الحجم التقريبي |
|---|---|---|
| `/dashboard` | 200 | 30 KB |
| `/employees` | 200 | 45 KB |
| `/employees/create` | 200 | 43 KB |
| `/evaluations` | 200 | 64 KB |
| `/evaluations/create` | 200 | 109 KB |
| `/evaluations/excel/import` | 200 | 46 KB |
| `/evaluations/excel/export` | 200 | 51 KB |
| `/templates` | 200 | 31 KB |
| `/admin/users` | 200 | 34 KB |
| `/admin/roles` | 200 | 234 KB |
| `/reports/create` | 200 | 35 KB |
| `/reports/archive` | 200 | 53 KB |
| `/evaluations/show/1416` | 200 | 42 KB (اسم الموظف العربي + درجة 85 ظاهرة) |

- عرض العربية سليم في كل الصفحات (تحقق نصّي من الأسماء العربية).
- `/evaluations/excel/template` → **200** مع `Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet` وملف يبدأ بـ `PK` (XLSX سليم).
- `/public/css/fonts.css` → 200 `text/css` (خدمة الأصول الثابتة تعمل).

---

## 3) مسار معالج الويب (اختبار مستقل على قاعدة فارغة)

1. `GET /public/setup.php` → 200 (شاشة البداية).
2. `GET ?step=2` → نموذج الإعدادات؛ `POST step=2` → **303 إلى `?step=3`** (أنشأ القاعدة + طبّق `setup/install_schema.sql` و`install_seeds.sql` — **41 جدولاً**).
3. `POST step=3` (حساب المدير `wizadmin`) → **303 إلى `?step=4`**؛ أُنشئ المستخدم، و`config/database.php`، و`config/installed.lock`.
4. تسجيل الدخول بـ `wizadmin` عبر التطبيق → **302 إلى `/change-password`** ✅.
5. الصفحات الأساسية بعد تثبيت المعالج: `/dashboard`, `/employees`, `/employees/create`, `/evaluations`, `/evaluations/create`, `/templates`, `/reports/create`, `/admin/users` كلها **200** بلا أخطاء PHP.
6. `/evaluations/excel/template` → 302 إلى صفحة الاستيراد (سلوك متوقع: لا توجد قوالب تقييم في قاعدة المعالج النظيفة بعد).

> **ملاحظة:** مخطط المعالج النظيف يحتوي 41 جدولاً (المخطط الأساسي)، بينما Dump الكامل يحتوي 48 (يشمل جداول أُضيفت لاحقاً مثل دفعات الاستيراد والنسخ الاحتياطي وCSRF). كلاهما مختبَر ويعمل للوظائف الأساسية.

---

## 4) نتيجة مجموعة الاختبارات

الأمر: `php tests/runner.php` من جذر الحزمة (الحزمة تفكّ وحدها، `vendor/` مضمّنة).

```
BulkEvaluationControllerTest     7/8   فشل
CD029CourseLinkingTest           2/3   فشل
CD037EvaluationLinkingTest       5/6   فشل
AuthTest                        62/62  نجح
CD042DuplicateSmokeTest          0/0   نجح
DescriptiveTemplatesTest         5/5   نجح
DynamicBulkRenderingTest         1/1   نجح
EvaluationGradePersistenceTest   1/1   نجح
SetupLockPreventsReinstallTest   1/1   نجح
TemplateEvaluationMetadataTest   1/1   نجح
UserControllerTest               1/1   نجح
DatabaseTest                     5/5   نجح
HelpersTest                      3/3   نجح
NotificationTest                13/13  نجح
RouterTest                       7/7   نجح
EmployeeManagerTest              9/9   نجح
EXIT=255
```

**التفسير:** الفشل الثلاثي مطابق للخط الأساسي الموثّق في `docs/CD-043/TECHNICAL_DEBT.md`، وليس عيباً في التثبيت. لا توجد أي حالات فشل إضافية.

> أثناء التحقق الأولي ظهر فشلان في `AuthTest` سببهما غياب الحساب التقليدي `sysadmin` من البيانات المجهّلة. عُولج ذلك بإضافة حساب `sysadmin` **تجريبي مجهّل** إلى `demo_data_v1.0.sql` (كلمة المرور نفسها، `must_change_password=1`)، فأصبحت النتيجة مطابقة تماماً للخط الأساسي.

---

## 5) ملاحظات نطاق

- اختبار HTTP جرى عبر الخادم المدمج في PHP مع `router.php` **مؤقت** يحاكي `.htaccess` (خدمة `/public/` فقط وإعادة الباقي إلى `public/index.php`). هذا الملف **ليس جزءاً من الحزمة**؛ في النشر الحقيقي يستخدم Apache `.htaccess` الجذري.
- لم يُعدَّل أي كود تطبيق. التغيير الوحيد في بيانات Demo هو إضافة حساب `sysadmin` التجريبي.
- `config/database.php` و`config/installed.lock` و`router.php` ملفات اختبار محلية فقط، وغير موجودة في الحزمة (مؤكَّد في فحص محتوى ZIP).

---

## 6) الحكم النهائي

✅ **الحزمة صالحة للتسليم:** تُثبَّت من الصفر بمسارين (المعالج أو الاستيراد اليدوي)، تعمل صفحاتها الأساسية، وتصدير Excel سليم، ومجموعة الاختبارات عند الخط الأساسي المعلن.

</div>
