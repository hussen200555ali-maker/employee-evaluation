# CD-043 — Technical Debt

آخر تحديث: 2026-12-19 (`DIR-DEBT-3-FIX-V1.1` — إغلاق الديون الثلاثة + توثيق Baseline الجديد)

## حالة UAT — مغلق ✅

تم إغلاق **جميع مشاكل UAT الثماني** على ثلاث دفعات (P0 → P1 → P2). لا يوجد دين تقني مفتوح من UAT عدا الاختبارات الثلاثة المؤجّلة أدناه (خارجة عن نطاق UAT).

| الدفعة | المشاكل | الحالة | Commit |
|--------|---------|--------|--------|
| P0 | 4 مشاكل حرجة | ✅ مرفوعة | `1b319e9` |
| P1 | 3 مشاكل متوسطة | ✅ مرفوعة | `1d7c4c5` |
| P2 | مشكلة واحدة + توحيد شاشات | ✅ مرفوعة | `79c3484` |

---

## دين تقني مؤجّل (غير مرتبط بدفعات UAT) — مُصلَح ✅

الاختبارات الثلاثة التالية كانت فاشلة قبل دفعات UAT. أُصلحت ضمن `DIR-DEBT-3-FIX-V1.0`
على الفرع `fix/debt-3-tests` (PR إلى `main`). جميع البنود الستة **ديون اختبار `(ت)` فقط** —
لا خطأ في كود الإنتاج `(ك)` ولا انحدار من P0/P1/P2.

| # | الاختبار | الحالة الفعلية قبل الإصلاح | الإصلاح |
|---|---------|---------------------------|---------|
| 1 | `BulkEvaluationControllerTest` | `7/8` + خطأ معاملة (9 اختبارات) | توكيد `template-picker-container` بدل `templateSelect` (أُزيل بـ `e43d6de`) |
| 2 | `BulkEvaluationControllerTest` | `There is already an active transaction` عند `Database.php:102` | إزالة `beginTransaction/rollBack` من الاختبار + تنظيف صريح بالـ IDs المُنشأة |
| 3 | `CD029CourseLinkingTest` | `2/3` | توكيد `template-picker-container` بدل `contextSelectWrap` (أُزيل بـ `e43d6de`) |
| 4 | `CD037EvaluationLinkingTest` | فشل توكيد `name="context_course_id"` / `showProgramInfo` | توكيد `$ctxName` + `$isCourse` (الواجهة تُبني الاسم ديناميكياً بعد `5d61cd8`) |
| 5 | `CD037EvaluationLinkingTest` | 3 أخطاء `SQLSTATE[HY093]` | معاملات فريدة `:empEvaluator` / `:empEntity` بدل تكرار `:emp` مع `ATTR_EMULATE_PREPARES=false` |
| 6 | 3 أزواج اختبارات | **`EXIT=255` بدون ملخّص** | إعادة تسمية النسخة الثانية في كل زوج لإزالة fatal `Cannot declare class` |

### تصحيح توثيقي: `CD037` وسبب `EXIT=255`

- التوثيق السابق `CD037 — 5/6` كان **غير دقيق**: الحالة الفعلية `2/3` + 3 أخطاء `HY093` + fatal.
- سبب `EXIT=255` **ليس** الفشل الثلاثة، بل تكرار أسماء الأصناف في ثلاثة أزواج:
  `CD037EvaluationLinkingTest` (Controllers/Services)، `EvaluationGradePersistenceTest` (Controllers/Models)،
  `TemplateEvaluationMetadataTest` (Controllers/Models). أُعيدت تسمية نسخة Services/Models مع اسم صنف مطابق
  لاسم الملف (لأن `runner.php` يستمد اسم الصنف من اسم الملف). هذا يفسّر أيضاً `RouterTest 6/7` مقابل `7/7`.

### Baseline معتمد بعد الإصلاح (`DIR-DEBT-3-FIX-V1.1`)

- **قبل:** `php tests/runner.php` → `EXIT=255` بلا ملخّص (توقّف عند أول fatal لتكرار صنف).
- **بعد:** `php tests/runner.php` → **`EXIT=1` | 129 نجح / 8 فشل / 14 خطأ / 0 تخطٍّ** — ملخّص مطبوع،
  وهذا هو **المعيار المعتمد الجديد** بدل `EXIT=0`. الثلاثة المستهدفة خضراء منفردةً:
  `BulkEvaluationControllerTest 9/9`، `CD029CourseLinkingTest 3/3`، `CD037EvaluationLinkingTest 6/6`
  (كلها `exit=0`). عدّادات DB قبل/بعد متطابقة (`6 | 437 | 25 | 25 | 74 | 0 | 1`)؛ لا فشل جديد من P0/P1/P2.

### `FINDING-TEST-BASELINE-22` — دين اختبار مستقل (مفتوح، غير مُصلَح الآن)

إزالة الـ fatal كشفت 22 حالة كانت مخفية (8 فشل + 14 خطأ). التصنيف المبدئي:

| # | الفئة | العدد | أمثلة | لمسة إنتاج؟ |
|---|-------|-------|-------|-------------|
| 1 | `1452 eval_fk_creator` | 1 | `CD042DuplicateSmokeTest:47` — `created_by_user_id=1` غير موجود | مرتبط بـ `FINDING-UAT-FK-1452` (مفتوح منفصل) |
| 2 | `There is already an active transaction` | 3 | `DynamicBulkRenderingTest` ×3 | محتمل `(م)` — يحتاج فحص تداخل المعاملات |
| 3 | `role_id cannot be null` | 8 | `UserControllerTest` + `AuthTest` ×6 + `NotificationTest` | **يلمس إنتاج `(ك)/(م)`** — بيانات/صلاحيات الأدوار |
| 4 | `CD037EvaluationLinkingServiceTest` | 6 | طرق `programContextTypeForTemplate()` / `applyProgramContext()` غير موجودة + 4 توكيدات قديمة | **يلمس إنتاج `(ك)/(م)`** — طرق مفقودة في `BulkEvaluationController` |
| 5 | `EmployeeReportService*` | 3 | `EmpCodeTest` ×2 + `AveragesMap` ×1 | محتمل `(ك)/(م)` |
| 6 | `RouterTest::testUnknownRouteRenders404` | 1 | متوقع 404، وجد 200 | **يلمس إنتاج `(ك)`** — معالجة المسار غير المعروف |

> كلها سابقة على تدخّل `DIR-DEBT-3-FIX-V1.0`؛ أُقرّ بتثبيتها كـ Baseline دون إصلاح في هذه الدفعة.

**ضوابط مُحقَّقة:** صفر تعديل على `app/` و`runner.php`؛ `BACKLOG_20261219.md` لم يُلمس (يُحدَّث في `CP-h3`)؛
Reference Dump v1 و`12-15`/`mvc`/`uat` لم تُمسّ.

---

## سجل سابق (محلول) — 2026-12-08: Phase 2 (Tasks 1-3) test expectations drift

كانت الاختبارات التالية متأثرة بتوقعات قديمة بعد توحيد الوضع + الوصفية + ضبط 99.99، وليست انحداراً في التشغيل. تم تحديثها لاحقاً:

- `DescriptiveTemplatesTest` — **محدّث (5/5)** ليطابق قواعد Phase 2:
  - الوصفية تقبل أقسام `text`/`textarea` فقط.
  - الوصفية ترفض `numeric/percentage/grade/boolean/overall_grade` في بنية القالب.
  - لا يشترط قسم `overall_grade` داخل القالب الوصفي (يُختار ديناميكياً عند الإدخال).
  - الوضع العام (غير الوصفي) يفرض مجموع أوزان = 100%.
  - الأقسام النصية لا تؤثر على حساب الدرجة الرقمية.

- `TemplateEvaluationMetadataTest` — **محدّث (1/1 لكل منهما)** ليطابق قواعد Phase 2:
  - الوضع المعتمد هو `general` (وليس `mixed`/`numeric`).
  - حفظ `general` يبقى `general`.
  - المدخلات القديمة `mixed`/`numeric` تُطبَّع وتُحفظ كـ `general`.
