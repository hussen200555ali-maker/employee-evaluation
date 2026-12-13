# CD-043 — Technical Debt

آخر تحديث: 2026-12-14 (إغلاق UAT — C-FINAL)

## حالة UAT — مغلق ✅

تم إغلاق **جميع مشاكل UAT الثماني** على ثلاث دفعات (P0 → P1 → P2). لا يوجد دين تقني مفتوح من UAT عدا الاختبارات الثلاثة المؤجّلة أدناه (خارجة عن نطاق UAT).

| الدفعة | المشاكل | الحالة | Commit |
|--------|---------|--------|--------|
| P0 | 4 مشاكل حرجة | ✅ مرفوعة | `1b319e9` |
| P1 | 3 مشاكل متوسطة | ✅ مرفوعة | `1d7c4c5` |
| P2 | مشكلة واحدة + توحيد شاشات | ✅ مرفوعة | `79c3484` |

---

## دين تقني مؤجّل (غير مرتبط بدفعات UAT)

الاختبارات الثلاثة التالية كانت فاشلة قبل دفعات UAT وتظل على حالها. **لا يوجد فشل جديد** ناتج عن الإصلاحات.

### 1) `BulkEvaluationControllerTest` — 7/8

- `testBulkCreatePageRendersTemplateSelector`: يتوقع وجود العلامة `templateSelect` في ناتج العرض، وقد تغيّر/أُزيل هذا المعرّف في تطور سابق للواجهة.
- `testSaveSingleCreatesCompletedEvaluationWithScore`: خطأ `There is already an active transaction` عند `Database::beginTransaction()` بسبب معاملة مفتوحة سابقاً في بيئة الاختبار.

### 2) `CD029CourseLinkingTest` — 2/3

- `testBulkCreateHasContextSelectElement`: يتوقع وجود العنصر `contextSelectWrap` في `bulk-create.php`، وقد تغيّر بناؤه في تطور لاحق.

### 3) `CD037EvaluationLinkingTest` — 5/6

- فشل واحد قائم في اختبارات ربط التقييمات/السياق. المجموعة تُنهي المشغّل بـ `EXIT=255` (Baseline معروف مسبقاً) دون ملخّص نهائي.

**Baseline:** `php tests/runner.php` → `EXIT=255` (الثلاثة أعلاه فقط). لا فشل جديد من P0/P1/P2.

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
