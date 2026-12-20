# تقرير إغلاق UAT — C-FINAL

**المشروع:** نظام تقييم الموظفين (Employee Evaluation)
**الفرع:** `feature/cd-043-wip`
**المرجع:** `DIR-UAT-FIXES-PHASE2-V1.0`
**تاريخ الإغلاق:** 2026-12-14
**الحالة:** ✅ جميع مشاكل UAT الثماني مُصلحة ومرفوعة — UAT مغلق رسمياً (بانتظار اعتماد الإدارة النهائي)

---

## 1) الملخص التنفيذي

نُفِّذت إصلاحات UAT على ثلاث دفعات متتابعة، كل دفعة معتمدة ومرفوعة بشكل مستقل:

| الدفعة | المشاكل | الحالة | Commit |
|--------|---------|--------|--------|
| **P0** — حرجة | 4 مشاكل | ✅ مرفوعة | `1b319e9` |
| **P1** — متوسطة | 3 مشاكل | ✅ مرفوعة | `1d7c4c5` |
| **P2** — منخفضة | مشكلة واحدة + توحيد شاشات | ✅ مرفوعة | `79c3484` |

**النتيجة:** لا مشاكل UAT مفتوحة. لا فشل اختبارات جديد. `tests/runner.php` عند الـ Baseline المعروف `EXIT=255` (3 مجموعات مؤجلة غير مرتبطة).

---

## 2) نطاق العمل والضوابط الملتزم بها

- لم يُلمس: `AveragesEngine`، `ReportSnapshotService`، `employee_evaluation_mvc.sql`.
- لم تُعدَّل البيانات خارج Migrations المعتمدة صراحةً لكل دفعة.
- أي اختبار بيانات تم داخل `Transaction` + `Rollback`.
- لم يُنفَّذ Commit/Push قبل اعتماد الإدارة لكل دفعة.
- لم تُبدأ أي مهمة جديدة خارج نطاق UAT.

---

## 3) المشاكل الثماني — الوصف والإصلاح والإثبات

### 🟥 P0 — المشاكل الحرجة الأربع (`1b319e9`)

#### 3.1 مشكلة 1: مجموع أوزان 99.99 لا يُضبط تلقائياً بشكل صحيح
- **الوصف:** بعض القوالب مجموع أوزانها 99.99؛ منطق الضبط التلقائي كان يضيف 0.02 أو يوزّع الخطأ (مثال خاطئ: `50/49.99 → 50.01`).
- **الإصلاح:** Migration بيانات `2026_12_13_CD044_fix_weight_99_99.php` (تُضيف `0.01` لآخر بند/معيار) + تصحيح منطق البناء ليعتمد «الأكبر باقي» بمنزلتين، والقيم غير الصالحة تُحفظ `NULL` لا `0`.
- **الإثبات:** المعيار `923`: `33.33 / 33.33 / 33.34 = 100.00` — Audit `#3454`. اختبار Node: `99.75 → 99.75` (بدون ترحيل خاطئ).

#### 3.2 مشكلة 2: قيد FK المقيّم يمنع النص الحر/الموظف غير المسجّل
- **الوصف:** `evaluations.eval_fk_evaluator` كان يقيّد `evaluator_employee_id` بجدول الموظفين، فيمنع إدخال مقيّم كنص حر أو موظف غير مسجّل.
- **الإصلاح:** Migration مخطط `2026_12_13_CD044_drop_evaluator_fk.php` (إزالة القيد مع إبقاء العمود `nullable`) + `app/Services/EvaluatorResolver.php` مركزي لتحويل المقيّم (ID أو نص).
- **الإثبات:** القيد `eval_fk_evaluator` غير موجود — Audit `#3442`؛ مسار الإدخال يقبل الحالتين.

#### 3.3 مشكلة 3: ربط قسم Excel بالفرع غير صحيح
- **الوصف:** استيراد Excel كان يربط قسم الموظف بالفرع/النطاق بشكل غير دقيق، ما يسبب تصنيفاً خاطئاً في التقارير.
- **الإصلاح:** `EvaluationExcelService` + `Excel/ExcelScope` + `EvaluatorResolver` + ضبط في `BulkEvaluationController`/`EvaluationController`/`EmployeeController`/`Template`/`Evaluation` + `public/js/builder.js`.
- **الإثبات:** تدفق الاستيراد يشتق القسم من نطاق الفرع الصحيح، ونتائج الاستيراد في UAT متطابقة.

#### 3.4 مشكلة 4: عدّاد تقارير Snapshots مفقود
- **الوصف:** صف العدّاد `(id=1, last_number=0)` في `report_snapshot_counters` غير موجود، ما يعطّل توليد أرقام التقارير.
- **الإصلاح:** Migration بيانات `2026_12_13_CD044_seed_report_snapshot_counter.php` بزرع الصف `(1, 0)` مع `ON DUPLICATE KEY UPDATE` (دون مساس بالمخطط أو الخدمة).
- **الإثبات:** الصف موجود — Audit `#3441`؛ زر التقارير يعمل.

---

### 🟨 P1 — المشاكل المتوسطة الثلاث (`1d7c4c5`)

#### 3.5 مشكلة 5: عرض الدرجات بمنزلة عشرية واحدة
- **الوصف:** بعض الشاشات تعرض `99.75` كـ `99.8` بسبب تقريب العرض بمنزلة واحدة.
- **الإصلاح:** `create.php` / `fill.php` / `bulk-create.php` / `builder.js`: حساب `*100/100` + `toFixed(2)`.
- **الإثبات:** اختبار Node: `99.75 → 99.75` (كان `99.8`).

#### 3.6 مشكلة 6: نوع القسم النصي `text` غير موحّد
- **الوصف:** وجود أقسام قديمة من نوع `text` بجانب `textarea` يسبب تجربة إدخال غير متسقة.
- **الإصلاح:** Migration بيانات `2026_12_14_CD044_text_to_textarea.php --apply` + `Template.php` يطبّع `text → textarea` ويحفظ `max_chars/required` + `builder.js` (بوابة `textarea` فقط) + `fill.php` يعرض `case 'text'` كـ textarea مع شارة و`allowNotes`.
- **الإثبات:** 5 أقسام محوّلة، **0 `text` متبقٍ**، `textarea = 14` — Audit `#3463–#3467`.

#### 3.7 مشكلة 7: 409 عند إضافة موظف مكرر بدون خيار واضح
- **الوصف:** عند إضافة موظف موجود مسبقاً كان يظهر خطأ عام دون تمكين المستخدم من المتابعة بالموظف القائم.
- **الإصلاح:** `BulkEvaluationController::quickAdd` يعيد كائن `existing` في استجابة 409 + `bulk-create.php`/`create.php`: خطأ inline + زر «استخدام الموظف الموجود» + فحص `response.ok`.
- **الإثبات:** `HTTP 409` يعيد `existing id 10494 (جابر جبره)` — PASS.

---

### 🟩 P2 — مشكلة واحدة + توحيد الشاشات (`79c3484`)

#### 3.8 مشكلة 8: اسم «حسابي»/الشريط الجانبي من لقطة جلسة قديمة
- **الوصف:** الاسم المعروض كان يأتي من `$_SESSION['user_object']->full_name` (لقطة تسجيل الدخول) لا من DB الحالية.
- **الإصلاح (الخيار أ):** `Auth::refreshUser(bool $force=false)` في `app/Core/Auth.php` تُعيد جلب `user_object` من DB عبر `User::findById()`، مع **Guard لكل طلب** (استعلام واحد) و`$force` للاختبار. تُستدعى في `header.php` (قبل sidebar) و`sidebar.php`. صفحة «حسابي» أصلاً تقرأ من DB.
- **الإثبات (Transaction + Rollback — لا تعديل دائم):**
  - لقطة جلسة متعمّدة `STALE-SESSION-NAME` → `refreshUser()` → الاسم الحقيقي من DB.
  - بلا ربط: «مدير النظام» (وصفحة «حسابي» تعرض `username`).
  - ربط مؤقت بالموظف `10296` → فوراً «سالم أحمد الحربي» و`employee_id=10296` بلا إعادة تسجيل دخول.
  - بعد Rollback: عاد «مدير النظام» و`employee_id=NULL`.
  - النتيجة: **RESULT: PASS**.

#### 3.9 إضافي (ثانوي): توحيد تقريب بقية الشاشات إلى منزلتين
- **الإصلاح:** تحويل كل عرض درجة/وزن إلى منزلتين في 7 ملفات:
  - `app/Views/dashboard/index.php`
  - `app/Views/employees/evaluations_by_year.php`
  - `app/Views/employees/evaluations_summary.php`
  - `app/Views/builder/print_preview.php`
  - `public/js/main.js`
  - (إضافة إلى ما غُطّي في P1)
- **الإثبات:** لا `toFixed(1)`/`number_format(...,1)`/`round(...,1)` في العروض النشطة؛ المتبقي فقط في `app/Views/_archived_views/` (خارج النطاق).

---

## 4) الملفات المتأثرة

### P0 — `1b319e9` (13 ملفاً)
```
app/Controllers/BuilderController.php
app/Controllers/BulkEvaluationController.php
app/Controllers/EmployeeController.php
app/Controllers/EvaluationController.php
app/Models/Evaluation.php
app/Models/Template.php
app/Services/EvaluationExcelService.php
app/Services/EvaluatorResolver.php
app/Services/Excel/ExcelScope.php
database/migrations/2026_12_13_CD044_drop_evaluator_fk.php
database/migrations/2026_12_13_CD044_fix_weight_99_99.php
database/migrations/2026_12_13_CD044_seed_report_snapshot_counter.php
public/js/builder.js
```

### P1 — `1d7c4c5` (7 ملفات)
```
app/Controllers/BulkEvaluationController.php
app/Models/Template.php
app/Views/evaluations/bulk-create.php
app/Views/evaluations/create.php
app/Views/evaluations/fill.php
database/migrations/2026_12_14_CD044_text_to_textarea.php
public/js/builder.js
```

### P2 — `79c3484` (8 ملفات)
```
app/Core/Auth.php
app/Views/builder/print_preview.php
app/Views/dashboard/index.php
app/Views/employees/evaluations_by_year.php
app/Views/employees/evaluations_summary.php
app/Views/layouts/header.php
app/Views/layouts/sidebar.php
public/js/main.js
```

---

## 5) Migrations المنفذة

| # | الملف | النوع | الأثر | مرجع Audit |
|---|-------|-------|-------|------------|
| 1 | `2026_12_13_CD044_fix_weight_99_99.php` | بيانات | ضبط أوزان 99.99 → 100.00 (مثال 923: 33.33/33.33/33.34) | `#3454` |
| 2 | `2026_12_13_CD044_drop_evaluator_fk.php` | مخطط | إزالة `eval_fk_evaluator` وإبقاء العمود nullable | `#3442` |
| 3 | `2026_12_13_CD044_seed_report_snapshot_counter.php` | بيانات | زرع `report_snapshot_counters (1, 0)` | `#3441` |
| 4 | `2026_12_14_CD044_text_to_textarea.php` | بيانات | تحويل 5 أقسام `text → textarea` (0 `text` متبقٍ، 14 `textarea`) | `#3463–#3467` |

---

## 6) نتائج `tests/runner.php` — Baseline

| مجموعة الاختبار | النتيجة |
|-----------------|---------|
| `BulkEvaluationControllerTest` | 7/8 — فشل (مؤجّل) |
| `CD029CourseLinkingTest` | 2/3 — فشل (مؤجّل) |
| `CD037EvaluationLinkingTest` | 5/6 — فشل (مؤجّل) |
| `CD042DuplicateSmokeTest` | 1/1 — نجح |
| `DescriptiveTemplatesTest` | 5/5 — نجح |
| `DynamicBulkRenderingTest` | 1/1 — نجح |
| `EvaluationGradePersistenceTest` | 1/1 — نجح |
| `SetupLockPreventsReinstallTest` | 1/1 — نجح |
| `TemplateEvaluationMetadataTest` | 1/1 — نجح |
| `UserControllerTest` | 1/1 — نجح |
| `AuthTest` | 62/62 — نجح |
| `DatabaseTest` | 5/5 — نجح |
| `HelpersTest` | 3/3 — نجح |
| `NotificationTest` | 13/13 — نجح |
| `RouterTest` | 7/7 — نجح |
| `EmployeeManagerTest` | 9/9 — نجح |

**النتيجة النهائية:** `EXIT=255` — مطابق للـ Baseline، **لا فشل جديد**. الحالات الثلاث المؤجلة موثّقة في `TECHNICAL_DEBT.md`.

---

## 7) حالة Git النهائية

**الفرع:** `feature/cd-043-wip` — متزامن مع `origin/feature/cd-043-wip`.

**آخر Commits:**
```
79c3484 fix(P2): refresh current user from DB per request, unify remaining score rounding to 2 decimals
1d7c4c5 fix(P1): unify score display to 2 decimals, migrate text->textarea, inline 409 with use-existing employee
1b319e9 fix(P0): correct weight 99.99 auto-adjust, drop evaluator FK with central resolver, bind Excel department to branch, seed report counter
6e7fb92 test(Phase2): align descriptive & metadata tests with general mode and text-only descriptive rules
```

`git status -sb` → نظيف (لا تعديلات، لا ahead/behind).

---

## 8) إقرار الإغلاق

- ✅ المشاكل الثماني مغلقة ومُثبتة.
- ✅ لا Migration معلّقة غير منفّذة.
- ✅ لا فشل اختبارات جديد.
- ✅ لا كود خارج النطاق قد تم لمسه.

**UAT مغلق رسمياً (C-FINAL)** بانتظار اعتماد الإدارة النهائي لهذا التقرير. بعد الاعتماد: لا مزيد من الإجراءات في UAT، والعودة إلى Plan mode لاستقبال أولوية جديدة.
