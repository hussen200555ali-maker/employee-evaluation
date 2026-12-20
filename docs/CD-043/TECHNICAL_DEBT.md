# CD-043 — Technical Debt

آخر تحديث: 2026-12-20 (`CP-j1 / DIR-MGMT-CLOSE-POINTS-2-3-V1.0` — إغلاق 19 حالة اختبارية + تأجيل 3 حالات إنتاجية)

## حالة UAT — مغلق ✅

تم إغلاق **جميع مشاكل UAT الثماني** على ثلاث دفعات (P0 → P1 → P2). لا يوجد دين تقني مفتوح من UAT عدا الاختبارات الثلاثة المؤجّلة أدناه (خارجة عن نطاق UAT).

| الدفعة | المشاكل | الحالة | Commit |
|--------|---------|--------|--------|
| P0 | 4 مشاكل حرجة | ✅ مرفوعة | `1b319e9` |
| P1 | 3 مشاكل متوسطة | ✅ مرفوعة | `1d7c4c5` |
| P2 | مشكلة واحدة + توحيد شاشات | ✅ مرفوعة | `79c3484` |

---

## دين تقني — Baseline الاختبارات (CP-j1)

### المُصلَح ضمن `DIR-DEBT-3-FIX-V1.0` (سابق)

الاختبارات الثلاثة/الأزواج الستة (ديون اختبار `(ت)` فقط) أُصلحت على `fix/debt-3-tests` (PR #9، merged إلى `main @ 41c9943`). التفاصيل محفوظة في سجل `DIR-DEBT-3-FIX-V1.1` أدناه.

### المُصلَح ضمن `CP-j1` (هذا التحديث) — 19 حالة اختبارية ✅

الفرع: `fix/test-debt-22` (من `main @ 41c9943`). **صفر تعديل على `app/`** (تحقق `git diff --name-only` = 9 ملفات تحت `tests/` فقط). عدّادات DB قبل/بعد متطابقة: `6 | 437 | 25 | 25 | 74 | 0 | 1`.

| المجموعة | الحالات | النوع | الإصلاح (اختبار فقط) |
|---|---:|---|---|
| **A** | #5–#12 (8) | `(ت)` | غياب دور `Admin` النظامي في البيئة: بذر دور Admin مؤقت داخل الاختبار عند غيابه (`ensureSystemAdminRole`, `is_system_role=1,name='Admin'`) + ربط المستخدم به، تسجيل الدور للتنظيف بالـ ID، واستدعاء `Auth::clearAdminRoleIdsCache()`. شمل `UserControllerTest`, `AuthTest` (7 حالات), `NotificationTest`. |
| **B** | #2–#4 (3) | `(ت)` | `DynamicBulkRenderingTest`: إزالة `beginTransaction()` الخارجية المتعارضة مع معاملة `saveSingle()` + تنظيف صريح بالـ IDs مُسجَّلة (`evaluation_answers/evaluations/sections/criteria/templates/employees`) في `finally`. |
| **C2** | #16–#19 (4) | `(ت)` | تحديث توكيدات `CD037EvaluationLinkingServiceTest` للعقد الحالي: `program_name` (بدل `program_title`)، `cd039_showProgInfo`/`$ctxName/$isCourse`، `template-picker-container` + `api/training-programs/list/:type` + `cd041_targetToContext`، وتوكيد CSRF/سياق سلوكي على الكود الحالي. (لم تُلمس #14/#15). |
| **D** | #21–#22 (2) | `(م)` انحراف fixture | بذر قالب صريح لكل نوع. **قرار توثيقي:** `form_templates.target_type` ENUM فعلي = `employee,employee_in_course,employee_in_workshop,skill` (لا يحتوي `annual/periodic`) والعقد الإنتاجي الحالي (`EmployeeReportService`) يشتق `employee` كتقييم فردي عام و`skill` كمهاري؛ لذلك ثُبّتت التوقعات على العقد الحالي (`employee`/`skill`) بدل قيمة غير موجودة في ENUM — تعديل اختبار فقط، لا تغيير إنتاج. |
| **F** | #1 (1) | `(ت)` | `CD042DuplicateSmokeTest`: استبدال `created_by_user_id=1` الثابت بـ `user_id` فعلي من جلسة الدخول (`$creatorId`) + تنظيف بالـ ID. |
| **G** | #13 (1) | `؟`→`(ت)` | `RouterTest::testUnknownRouteRenders404`: تحقق سببي — في runner الكامل يرفض PHP CLI ضبط `http_response_code(404)` بعد مخرجات سابقة ("headers already sent") فيعود `false`، بينما المعزول يعود 404 و`ErrorController::notFound()` يضبط 404. الإصلاح: عزل الفحص في عملية فرعية نظيفة (اختبار فقط، بلا تعديل إنتاج). |

### المؤجَّل — قرار إنتاجي مستقل (`DECISION-PROD-BEHAVIOR-3`) ⏸️ OPEN

الحالات التالية **لم تُلمس** (تتطلب قرار/تعديل إنتاجي أو عقد إنتاجي):

| # | الاختبار | التصنيف | السبب | لمسة إنتاج؟ |
|---|---|---|---|---|
| 14 | `CD037EvaluationLinkingServiceTest::testProgramContextTypeIsDerivedFromTemplate` | `(ت)` مع شك `(ك)` | يستدعي `BulkEvaluationController::programContextTypeForTemplate()` (غير موجودة) | **قد تتطلب إضافة/تأكيد دالة إنتاج** |
| 15 | `CD037EvaluationLinkingServiceTest::testApplyProgramContextLinksEvaluationAndCompletesParticipant` | `(ت)` مع شك `(ك)` | يستدعي `BulkEvaluationController::applyProgramContext()` (غير موجودة) | **قد تتطلب إضافة/تأكيد دالة إنتاج** |
| 20 | `EmployeeReportServiceEmpCodeTest::testEmployeeWithEmptyEmpCodeExcludedFromReport` | **`(ك)`** | الخدمة تُرجع الموظف ذو `emp_code` فارغ؛ شرط الاستبعاد حُذف سابقًا (`ade4d2b`) — سلوك إنتاجي قائم | **نعم — قرار منتج/إنتاج مطلوب** |

> ملاحظة: #1 (CD042 FK) عولج على مستوى الاختبار؛ الارتباط بـ `FINDING-UAT-FK-1452` (OPEN، منفصل) يبقى كما هو في الـ Backlog دون فتح.

### Baseline المعتمد بعد CP-j1

- **قبل CP-j1 (بعد DIR-DEBT-3-FIX-V1.1):** `EXIT=1 | 129 نجح / 8 فشل / 14 خطأ / 0 تخطٍّ` (22 حالة مكشوفة).
- **بعد CP-j1 (محلي، مُعاد التحقق):** `EXIT=1 | 148 نجح / 1 فشل / 2 خطأ / 0 تخطٍّ` — **فقط الحالات المؤجلة الثلاث (#14,#15,#20)**.
- **التحقق:** إعادة تشغيل كاملة + تشغيلات منفردة للملفات المعدلة؛ عدّادات DB قبل/بعد = `6 | 437 | 25 | 25 | 74 | 0 | 1`؛ صفر تعديل على `app/`.

### سجل DIR-DEBT-3-FIX-V1.1 (مرجعي)

- إزالة fatal تكرار الأصناف كشفت 22 حالة مخفية؛ أصلحت 3 ديون أصلية على `fix/debt-3-tests` (PR #9). المرجع: قسم "دين تقني مؤجّل" السابق و`BACKLOG_20261219.md`.
- الضوابط: صفر تعديل على `app/` و`runner.php`؛ Reference Dump v1 لم يُمسّ.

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
