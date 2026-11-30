# CD-043 — Grading Scales UI Redesign Log

**المرجع:** `DIR-GRADING-SCALES-UI-REDESIGN-V1.0`
**التاريخ:** 2026-11-24
**الحالة:** منفّذ — بانتظار المراجعة (بدون commit / push)
**النطاق:** طبقة العرض فقط: HTML/CSS/JS — لا تغيير في Controller / Model / Routes / DB.

---

## 1) الملفات

| النوع | الملف | الحالة |
|---|---|---|
| View | `app/Views/grading-scales/index.php` | معدَّل (الملف الوحيد المعدَّل) |
| CSS | `public/css/grading-scales-ui.css` | جديد — بادئة `gs-` |
| JS | `public/js/grading-scales-ui.js` | جديد — بادئة `gs-`، Vanilla JS |
| Log | `docs/CD-043/grading_scales_ui_redesign_log.md` | جديد |
| Backup | `docs/CD-043/backups/2026-11-24_grading_scales_ui/` | نسخة قبل + بصمات + لقطات (مستبعدة من Git عبر `.gitignore`) |

> لم يُعدَّل `header.php` أو `footer.php`: رابط CSS/JS يُحقن من داخل الـ view كما في `templates/index.php`.

---

## 2) البصمات (SHA256)

| الملف | قبل | بعد |
|---|---|---|
| `app/Views/grading-scales/index.php` | `028f82ed431c39a9728130c65e02beb622126b8331b7295d733a9c0b148bd362` | `ab04d41dbabf7da5d2c8426cdfde1465d7df70f9a052643e408a02dc78cae1fa` |

الملفات الكاملة:
- `docs/CD-043/backups/2026-11-24_grading_scales_ui/SHA256SUMS-before.txt`
- `docs/CD-043/backups/2026-11-24_grading_scales_ui/SHA256SUMS-after.txt`
- النسخة الأصلية: `grading-scales_index.php.before`

التراجع (rollback): إعادة نسخ `grading-scales_index.php.before` فوق الـ view وحذف ملفي `gs-*`؛ لا توجد أي تغييرات في DB أو-backend تحتاج تراجعاً.

---

## 3) العقد الحساس — تحقق DOM حيّ

| العنصر | النتيجة |
|---|---|
| أسماء الحقول `scale_name`, `grade_label`, `min_value`, `max_value`, `numeric_value`, `sort_order`, `is_active`, `id`, `_token` | موجودة كما هي (الإضافة + 5 نماذج تعديل + 5 نماذج حذف) |
| `form="update-{id}"` | 7 حقول مرتبطة لكل معرّف (`active-{id}` موجود) |
| `form="delete-{id}"` + `type="submit"` | موجود على زر الحذف |
| `id="active-{id}"` | `active-1` … `active-5` |
| `method=POST` / `action=/grading-scales` (إضافة وتعديل) | محفوظ حرفياً |
| `method=POST` / `action=/grading-scales/delete` (حذف) | محفوظ حرفياً |
| `onsubmit="return confirm(...)"` | **مُزال بالكامل** — عدد العناصر التي تحمل confirm = 0 |
| `csrf_field()` | في كل النماذج الثلاثة أنواع |
| `<meta name="csrf-token">` | موجود من `header.php` (لم يُمسّ) |

---

## 4) التحقق الوظيفي (UAT حيّ)

### بحث / فلترة / ترتيب (Client-side)
- البحث عن «ممتاز» → صف واحد ظاهر، العدّاد: `1 من 5 درجة`.
-فلترة `inactive` → 0 صفوف + ظهور حالة «لا توجد نتائج مطابقة».
- ترتيب حسب القيمة الرقمية → الترتيب: ممتاز / جيد جداً / جيد (5.00 / 4.00 / 3.00).

### إضافة
- أُضيف سلم اختبار مستقل: `سلم اختبار الواجهة` / `تجريبي UI` / `10.00–20.00` / قيمة `2.50`.
- المعاينة الحية قبل الحفظ: `10.00 – 20.00` والشارة المشتقة `teal`.
- النتيجة: رسالة **«تمت إضافة درجة التقدير.»** + ظهور الصف (id `update-21`).

### تعديل
- تعديل نفس السجل إلى: `تجريبي UI معدّل` / `11.00–21.00` / قيمة `2.60` عبر `form="update-21"` (POST `/grading-scales`, `_token` + `id`).
- النتيجة: رسالة **«تم تحديث درجة التقدير.»** + انعكاس القيم في الجدول.

### حذف عبر الـ Modal
- فتح Modal من زر الحذف: الاسم والسلم معروضان، `aria-hidden="false"`، **لا نافذة `confirm()` أصلية** (فحص dialog = null).
- إلغاء → إغلاق Modal بدون أي طلب.
- تأكيد → استدعاء **واحد** لـ `form.submit()` على `delete-22`، طلب فعلي:
  - `POST http://localhost/employee-evaluation/grading-scales/delete` → `302`
  - الجسم: `_token=…&id=22`
- النتيجة: رسالة **«تم حذف درجة التقدير.»** + اختفاء الصف.

### الحالة النهائية
- 5 صفوف أصلية، مجموعة واحدة `السلم الخماسي`، 10 نماذج (5 update + 5 delete) — **لا توجد صفوف اختبار متبقية**.
- لا أخطاء Console على الصفحة.

---

## 5) اللقطات

المجلد: `docs/CD-043/backups/2026-11-24_grading_scales_ui/screenshots/`

| الملف | المحتوى |
|---|---|
| `before.png` | الواجهة القديمة قبل التعديل |
| `after_overview.png` | الواجهة الجديدة بعد التعديل |
| `after_final.png` | الحالة النهائية بعد CRUD (بدون صفوف اختبار) |
| `after_delete_modal.png` | Modal الحذف مفتوحاً |

---

## 6) الاختبارات والانحدار

- `php -l` على الـ view: نظيف. `node --check` على JS: نظيف.
- `tests/runner.php`: `EXIT=255` بنفس الفشل المعروف تماماً
  (`BulkEvaluationControllerTest 8/9`, `CD029CourseLinkingTest 2/3`, `CD037EvaluationLinkingTest 2/3`, `DescriptiveTemplatesTest 3/5`) — **لا انحدار**.
- Smokes: `ExcelTemplateExportSmoke 12/12`, `ExcelWorkflowSmoke 5/5`, `ExcelImportValidationSmoke 4/4`, `EvaluationCalculatorSmoke 3/3`.

---

## 7) ملاحظة هندسية

جدول `grading_scales` لا يحتوي عمود لون. ألوان الشارات مشتقة في JS من `numeric_value` ( مع fallback إلى `sort_order`) **للعرض فقط**؛ لا تُرسل ولا تُحفظ. لم يُمسّ أي ملف مرتبط بمنطق التقييم أو التقارير.

---

## 8) DIR-GRADING-SCALES-ALIAS-V1.0 — تثبيت الاسم المعروض

**التاريخ:** 2026-11-24 | **الحالة:** منفّذ — بانتظار المراجعة (بدون commit / push)

### الفكرة
الاسم المخزَّن في DB والـ POST يبقى `السلم الخماسي` (لأن `EmployeeReportService` و`ReportExportService` و`Evaluation` تقرأه حرفياً)، بينما يُعرض للمستخدم الاسم الثابت `سلم التقديرات` في الواجهة فقط. لا إضافة لسلم جديد، ولا تغيير للاسم المخزَّن، ولا لمس لأي منطق backend.

### الملفات (عرض فقط)
- `app/Views/grading-scales/index.php` — ثابتان `$gsCanonicalName` / `$gsDisplayName`؛ حقول `scale_name` تحوّلت إلى hidden بالقيمة الأصلية؛ إزالة `gsScaleFilter`؛ نص «سلم التقديرات» في الهيدر/البطاقة/رأس المجموعة/الصفوف/الـ Modal؛ تحذير «آخر درجة» في الـ Modal.
- `public/css/grading-scales-ui.css` — قواعد `.gs-locked`, `.gs-chip--locked`, `.gs-callout--warn` (بادئة `gs-` فقط).
- `public/js/grading-scales-ui.js` — ثابتا الاسم، إزالة مراجع `scaleFilter`، إدخال الاسمين في `data-search`، عرض الاسم المعروض في الـ Modal، وإخفاء تحذير آخر درجة عندما يوجد أكثر من صف.
- `docs/CD-043/grading_scales_ui_redesign_log.md` — هذا القسم (إلحاق فقط).

### إثبات العقد
- عدد حقول `input[name="scale_name"]` = 6 (1 إضافة + 5 تعديل)، **كلها `type=hidden`** وقيمتها `السلم الخماسي`.
- النص المرئي «سلم التقديرات» ظهر 11 مرة، و«السلم الخماسي» **0 مرة** في DOM المرئي.
- `gsScaleFilter` = غير موجود؛ `form="update-{id}"` و`form="delete-{id}"` و`id="active-1..5"` محفوظة؛ `onsubmit` يحمل `confirm` = 0.
- مسارات POST محفوظة: `/grading-scales` و`/grading-scales/delete`.

### UAT حيّ
- البحث بـ «سلم التقديرات» → 5 صفوف؛ البحث بـ «السلم الخماسي» → 5 صفوف (توافق رجعي)؛ «ممتاز» → صف واحد.
- إضافة/تعديل/حذف لصف مؤقت بعد فتح فجوة نطاق مؤقتة عبر تعديل «ضعيف» من الواجهة:
  - الإضافة: الجسم الفعلي `...&scale_name=%D8%A7%D9%84%D8%B3%D9%84%D9%85+%D8%A7%D9%84%D8%AE%D9%85%D8%A7%D8%B3%D9%8A&grade_label=...` → 302 + «تمت إضافة درجة التقدير.».
  - التعديل: نفس `scale_name`Canonical في الجسم + «تم تحديث درجة التقدير.».
  - الحذف: Modal يعرض «السلم: سلم التقديرات»، إلغاء بلا طلب، تأكيد → استدعاء واحد `form.submit()` على `delete-24`، الجسم `_token=…&id=24` → 302 + «تم حذف درجة التقدير.».
- الاستعادة: `max_value` لصف «ضعيف» عاد إلى `59.99` عبر الواجهة.

### سلامة البيانات
- بصمة `grading_scales` قبل/بعد UAT متطابقة: `7f5a64dee42901d38665e36fbeb1d5f47c5b60acc0a398b909b3764093925847`.
- بصمة `report_snapshots` قبل/بعد متطابقة: `48dd7c02e2c6d1760d5e7d0a3bd23638e6cb98f58191de00cb51181081268632` — **لا تقرير قديم تغيّر**.
- فتح تقرير مؤرشف `ER-00000001` وصفحات `/reports/create` و`/employees/profile/1` بلا أخطاء Console.

### الاختبارات
- `php -l` و`node --check`: نظيفان.
- `tests/runner.php`: `EXIT=255`، **فرق صفر** مقابل خط الأساس (نفس الفشل الأربعة المعروف).
- Smokes الأربعة: 12/12، 5/5، 4/4، 3/3.

### اللقطات والنسخ الاحتياطي
`docs/CD-043/backups/2026-11-24_grading_scales_alias/` — `before_alias.png`, `after_alias_overview.png`, `after_alias_delete_modal.png`, `after_alias_final.png`, `SHA256SUMS-before.txt`, `SHA256SUMS-after.txt`، ونسخ ما قبل التعديل للملفات الأربعة.

**التراجع:** إعادة نسخ الملفات الأربعة من هذا المجلد؛ لا يوجد أي تغيير DB/backend يحتاج تراجعاً.

---

## 9) DIR-GRADING-SCALES-UX-HELPERS-V1.0 — مساعدات بديهية (بدون تأثير على النظام)

**التاريخ:** 2026-11-24 | **الحالة:** منفّذ — بانتظار المراجعة (بدون commit / push)

### المشكلة التي عالجها القسم
المستخدم غيّر «ضعيف» إلى `50.00–59.99` في الخلايا ثم أضاف «راسب» `0.00–49.99` فظهر خطأ التداخل، لأن التحقق في `GradingScaleController::store()` / `GradingScale::hasOverlappingRange()` يقرأ **DB وقت الإضافة** لا الخلايا غير المحفوظة. بعد إعادة التحميل ضاعت التعديلات ورجع «ضعيف» إلى قيمته. المنطق سليم، لكن الواجهة لم تكن تشرح ترتيب العمليتين.

### ما أُضيف (واجهة فقط)
- **تنبيه التعديلات غير محفوظة:** شارة «تعديلات غير محفوظة» + تلوين الصف + تحويل نص زر الصف إلى «حفظ التعديلات» + شريط أعلى الجدول بعدّاد التعديلات وزر «حفظ كل التعديلات».
- **معاينة تعارض حية:** أثناء كتابة نطاق الإضافة يُعرض فوراً اسم التقدير المتعارض ونطاقه المحفوظ مع التوجيه «احفظ تعديلاته أولاً ثم أعد الإضافة».
- **منع الإضافة قبل الحفظ:** عند وجود تعديلات غير محفوظة أو تعارض مع نطاق محفوظ يُمنع الإرسال محلياً مع رسالة توضيحية — **صفر طلبات POST مرفوضة**.
- **حفظ كل التعديلات:** يرسل نفس نماذج `update-{id}` عبر `fetch` بالعقد الأصلي (`_token`, `id`, `scale_name`Canonical, كل الحقول) ثم يعيد تحميل الصفحة عند نجاح الكل.
- **إبطال كاش الأصول:** `?v=1.0` → `?v=1.2` للـ CSS والـ JS في الـ view فقط. بدون هذا كان المتصفح يخدم نسخة JS قديمة (12493 بايت) لا تحتوي المساعدات رغم تحديث الملف على القرص (20664 بايت).

### ما لم يُلمس
Controller / Model / Routes / DB / التقارير / قاعدة منع التداخل / أسماء الحقول / مسارات POST / `form="update-{id}"` و`form="delete-{id}"` و`id="active-{id}"`. الاسم المخزَّن `السلم الخماسي` والاسم المعروض `سلم التقديرات` كما هما.

### إثبات UAT (قياسات فعلية)
- تغيير `numeric_value` لصف «عالم» من `0.90` إلى `0.91`:
  - `dirty=true`, الشارة ظاهرة, زر الصف = «حفظ التعديلات».
  - الشريط: «لديك تعديل واحد غير محفوظ. احفظه أولاً قبل إضافة تقدير جديد.»
  - تعبئة إضافة «راسب» `0.00–49.99` → المعاينة: «يتعارض مع: عالم (0.00 – 49.99) — احفظ تعديلاته أولاً ثم أعد الإضافة.»
  - `requestSubmit()` → الرسالة «لا يمكن الإضافة الآن: لديك تعديلات غير محفوظة...» + **عدد POST = 0**.
  - إعادة `0.90` وتفريغ حقول الإضافة → كل المؤشرات اختفت ولم يبقَ أي صف موسوم بالتعديل.
- اختبار «حفظ كل التعديلات» بأمان: كُتب `عالم ` بمسافة زائدة (الخادم يستعمل `trim()` ويستبعد نفس الـ id من فحص التكرار/التداخل)، فنُفّذ طلب واحد:
  - `POST /grading-scales` — `_token=…&id=25&scale_name=السلم الخماسي&grade_label=عالم &min_value=0.00&max_value=49.99&numeric_value=0.90&sort_order=0&is_active=on`
  - بعد التحميل: `dirty=0`، الشريط مخفي، واسم الصف «عالم» بلا مسافة.
- جسم الـ JS الذي وصل للمتصفح تحت `?v=1.2` يحتوي النصوص الجديدة فعلاً؛ صفر أخطاء Console.

### سلامة البيانات (الوضع الحالي للمستخدم هو المرجع)
- قاعدة البيانات قبل/after متطابقة: `4fe01a4d00c4f7f2266aac72afdf7f6df649c8dbeb465c2b3ad1e1d6c2209782` — **6 صفوف** منها `ضعيف 50.00–59.99` و`عالم 0.00–49.99 numeric=0.90 sort=0`. لم تُعد الصفوف إلى القيم القديمة.
- `report_snapshots` قبل/after متطابقة: `48dd7c02e2c6d1760d5e7d0a3bd23638e6cb98f58191de00cb51181081268632` (24 تقريراً).
- `php -l` و`node --check`: نظيفان.
- `tests/runner.php`: `EXIT=255`، **فرق صفر** مقابل خط الأساس (نفس الفشل الأربعة المعروف).
- Smokes الأربعة: 12/12، 5/5، 4/4، 3/3.

### اللقطات والنسخ الاحتياطي
`docs/CD-043/backups/2026-11-24_grading_scales_ux_helpers/` — `before_helpers.png`, `after_helpers_dirty_conflict.png`, `after_helpers_final.png`, `SHA256SUMS-before.txt`, `SHA256SUMS-after.txt`، بصمات DB قبل/بعد، ونسخ ما قبل التعديل للملفات الأربعة.

**التراجع:** استعادة الملفات الأربعة من هذا المجلد (ويشمل إرجاع `?v=1.2` إلى `?v=1.0`)؛ لا يوجد أي تغيير DB/backend يحتاج تراجعاً.

---

## 10) DIR-GRADING-SCALES-HIDDEN-FIX-V1.0 — إخفاء مساعدات UX عند عدم الحدث

**التاريخ:** 2026-11-24 | **الحالة:** منفّذ — بانتظار المراجعة (بدون commit / push)

### المشكلة التي لاحظها المستخدم
حقلان ورديان فارغان يظهران دائماً تحت «ترتيب العرض» في بطاقة الإضافة، رغم عدم وجود تعارض أو خطأ. المطلوب: يظهران فقط عند الحدث.

### السبب الجذري
المساعدات كُتبت بـ class اسمها `gs-hidden`، لكن CSS لم يعرّف هذه القاعدة إطلاقاً — أداة الإخفاء الوحيدة كانت `.gs-hide`. لذلك `display:none` لم يُطبَّق، وظهرت العناصر دائماً. القياس قبل الإصلاح:
- `gsAddHint`: `display:block`، ارتفاع 20.7px.
- `gsAddBlocked`: `display:block`، ارتفاع 20.7px.
- `gsDirtyNotice`: `display:flex`، ارتفاع 132px.
- شارات `data-role="dirty"` الست: `display:flex`.
- تحذير «آخر درجة» في Modal: `display:block`.
(`gsNoResults` كان سليماً لأنه يحمل `gs-hide` أيضاً.)

كان الاختبار السابق يفحص وجود الـ class عبر `classList.contains` فقط، لا `getComputedStyle`، فمرّ خطأً. **الاختبار الآن يقيس الحساب المحسوب والارتفاع الفعلي.**

### الإصلاح (سطر CSS واحد + إبطال كاش)
- `public/css/grading-scales-ui.css`: أُضيف `.gs-hidden { display: none !important; }` بجوار `.gs-hide`. أصلح هذا العناصر الستة دفعة واحدة دون لمس JS أو الـ view markup.
- `app/Views/grading-scales/index.php`: `?v=1.2` → `?v=1.3` للـ CSS والـ JS (ضروري وإلا يخدم المتصفح CSS القديماً).

### إثبات ما بعد الإصلاح (قيم محسوبة فعلية)
| العنصر | عند التحميل | عند تعديل «عالم» + محاولة إضافة «راسب» | بعد التراجع |
|---|---|---|---|
| `gsDirtyNotice` | `none` / 0px | `flex` / 132px | `none` / 0px |
| `gsAddHint` | `none` / 0px | `block` / 63px | `none` / 0px |
| `gsAddBlocked` | `none` / 0px | `block` / 84px | `none` / 0px |
| شارة الصف | `none` | `flex` — «تعديلات غير محفوظة» لصف واحد فقط | `none` |
| تحذير Modal (6 صفوف) | `none` / 0px | — | — |

- جسم CSS الواصل تحت `?v=1.3` يحتوي القاعدة فعلاً؛ صفر أخطاء Console؛ **عدد POST أثناء المحاولة = 0**.
- البحث/الفلاتر وتحذير آخر درجة تعمل كما كانت (تستخدم `gs-hide`).

### سلامة البيانات والاختبارات
- `grading_scales` قبل/بعد: `4fe01a4d00c4f7f2266aac72afdf7f6df649c8dbeb465c2b3ad1e1d6c2209782` — 6 صفوف، مطابق تماماً.
- `report_snapshots` قبل/بعد: `48dd7c02e2c6d1760d5e7d0a3bd23638e6cb98f58191de00cb51181081268632` — 24 تقريراً، مطابق تماماً.
- `php -l` و`node --check`: نظيفان.
- `tests/runner.php`: `EXIT=255`، **فرق صفر** مقابل خط الأساس (نفس الفشل الأربعة المعروف).
- Smokes الأربعة: 12/12، 5/5، 4/4، 3/3.

### اللقطات والنسخ الاحتياطي
`docs/CD-043/backups/2026-11-24_grading_scales_hidden_fix/` — `before_hidden_fix.png` (الحقلان الظاهران), `after_hidden_fix_triggered.png` (ظهور عند الحدث), `after_hidden_fix_clean.png` (الحالة النهائية)، `SHA256SUMS-before.txt`, `SHA256SUMS-after.txt`، ونسخ ما قبل التعديل للملفات الأربعة.

**التراجع:** استعادة الملفات الأربعة من هذا المجلد (تشمل إرجاع `?v=1.3` إلى `?v=1.2`)؛ لا يوجد أي تغيير DB/backend يحتاج تراجعاً.

---

## 11) CD-043-EVAL-DOC-RESULT-V1.0 — «النتيجة النهائية والتقدير العام» في كل وثائق التقييم

**التاريخ:** 2026-11-24 | **الحالة:** مكتمل ومُختبر (بدون commit / push)

### المطلوب والتنفيذ
- إظهار **النتيجة النهائية والتقدير العام** في كل وثائق التقييم، تحت «معايير التقييم» وفوق «بيانات القائم بالتقييم»، مع الحفاظ على الهوية الرسمية للوثيقة (Tajawal/Amiri، الكحلي والذهبي، الأقسام المرقّمة عربي-هندي).
- الأنواع العادية (فردي/دورة رقمية/ورشة/مهاري): تعرض **النتيجة من 100 + التقدير العام + الدرجة الرقمية** إن وُجدت.
- استثناء وحيد حسب اختيار المستخدم: `employee_in_course` + `descriptive` يعرض **التقدير العام فقط** (بطاقة مفردة).
- تعبئة سطر «التقدير العام» الذي كان يظهر `—` في القوالب الوصفية بالتقدير المخزّن/المشتق بدلاً من تركه فارغاً.
- النطاق: `evaluations/show`، `evaluations/print`، و`_document.php` المستخدم في مرفقات تقرير الموظف.

### الملفات
**جديدة (قراءة فقط، لا تكتب DB):**
- `app/Views/evaluations/_result_data.php` — يقرأ `final_score` / `final_grade_label` / `final_grade_value`؛ يشتق التقدير من `GradingScale::getActive()` عند غياب الاسم (السلم الخماسي النشط) دون أي تعديل للبيانات.
- `app/Views/evaluations/_result_block.php` — بطاقة النتيجة المشتركة مع ترقيم القسم ديناميكياً.
- `app/Views/evaluations/_result_styles.php` — تنسيق البطاقة بنفس ألوان وخطوط الوثيقة الرسمية، مع `break-inside:avoid` للطباعة.

**معدّلة:**
- `app/Views/evaluations/show.php`، `app/Views/evaluations/print.php`، `app/Views/evaluations/_document.php`، `app/Views/employees/report.php`.
- في `_document.php` استُخدم `require` (لا `require_once`) للجزأين المشتركين لأنه يُحمّل لكل مرفق داخل التقرير (تم التحقق: 5 و21 مرفقاً كلها حصلت على البطاقة).

### ما لم يتغير
Controller / Model / Routes / DB / منطق الحفظ / الصلاحيات / مخرجات التقرير المحفوظة — كلها كما كانت. لا توجد كتابة قاعدة بيانات، ولا طلبات POST جديدة، ولا تغيير في `report_snapshots`.

### نتائج الفحص (DOM مباشر)
| الحالة | القسم الجديد | المحتوى | سطر التقدير في الجدول |
|---|---|---|---|
| `show/588` رقمي | النتيجة النهائية والتقدير العام | `0.00 / 100`، `ضعيف`، `1.00` | لا يوجد أصلاً |
| `print/588` رقمي | النتيجة النهائية والتقدير العام | `0.00 / 100`، `ضعيف`، `1.00` | لا يوجد أصلاً |
| `show/590` وصفي | التقدير العام | `ممتاز` فقط | `قسم جديد (التقدير العام) —` ← **ممتاز** |
| `print/590` وصفي | التقدير العام | `ممتاز` فقط | `قسم جديد (التقدير العام) ممتاز` |
| تقرير 347 (5 مرفقات) | 5 بطاقات | 3 رقمية + 2 وصفية | كلها معبّأة |
| تقرير 352 (21 مرفقاً) | 21 بطاقة | مختلطة رقمية/وصفية | كلها معبّأة |

- ترتيب الأقسام في 588: بيانات الموظف → معايير التقييم → **النتيجة النهائية والتقدير العام** → ملاحظات ورأي المقيّم → بيانات القائم بالتقييم. وفي 590 نفس الترتيب مع عنوان «التقدير العام».
- صفر أخطاء Console، صفر `Warning/Fatal/Notice` في HTML، **صفر POST** أثناء كل الزيارات.
- ملاحظة تقنية: صفحة `/evaluations/print/{id}` تستدعي `window.print()` عند التحميل، لذا تعذّر التقاط لقطة شاشة مباشرة؛ تم التحقق من الـ DOM عبر جلب HTML الخادم نفسه عبر `fetch()` ثم إزالة `onload` فقط في نسخة العرض المؤقتة للّقطة — دون تعديل ملف الطباعة.

### سلامة البيانات والاختبارات
- `grading_scales` قبل/بعد: `4fe01a4d00c4f7f2266aac72afdf7f6df649c8dbeb465c2b3ad1e1d6c2209782` — 6 صفوف، **فرق صفر**.
- `report_snapshots` قبل/بعد: `48dd7c02e2c6d1760d5e7d0a3bd23638e6cb98f58191de00cb51181081268632` — 24 تقريراً، **فرق صفر**.
- `php -l` لجميع الملفات السبعة: نظيف.
- `tests/runner.php`: `EXIT=255`، **فرق صفر** مقابل خط الأساس (نفس الفشل الأربعة المعروف: BulkEvaluationControllerTest 8/9، CD029CourseLinkingTest 2/3، CD037EvaluationLinkingTest 2/3، DescriptiveTemplatesTest 3/5).
- Smokes: 12/12، 5/5، 4/4، 3/3 — كلها نجحت.

### اللقطات والنسخ الاحتياطي
`docs/CD-043/backups/2026-11-24_evaluation_documents_result_block/` — `SHA256SUMS-before.txt`, `SHA256SUMS-after.txt`، نسخ ما قبل التعديل، `grading_scales_before/after.txt`, `report_snapshots_before/after.txt`، و:
- `before_numeric_show_588.png` / `after_numeric_show_588.png`
- `before_descriptive_show_590.png` / `after_descriptive_show_590.png`
- `after_numeric_print_588.png` / `after_descriptive_print_590.png` (نسخة عرض بلا `onload`)
- `after_report_attachments_347.png`

**التراجع:** استعادة الملفات الأربعة المعدّلة من مجلد النسخ الاحتياطي وحذف الملفات الثلاثة الجديدة؛ لا يوجد أي تغيير DB/backend يحتاج تراجعاً.

---

## 12) CD-043-EVAL-DOC-RESULT-V1.0-R2 — إزالة تكرار «التقدير العام» في النمط الوصفي

**التاريخ:** 2026-11-24 | **الحالة:** مكتمل ومُختبر (بدون commit / push)

### سبب التكرار والتصحيح
في القسم 11 طُبّق طلبين معاً: تعبئة سطر «التقدير العام» داخل جدول المعايير، وإضافة بطاقة مستقلة. في نوع `employee_in_course` + `descriptive` نتج عن ذلك ظهور التقدير مرتين. بناءً على توجيه المستخدم «ابقى الاخير»، أصبح **الصف داخل الجدول مخفياً في هذا النوع فقط**، وتبقى البطاقة المستقلة هي العرض الوحيد للتقدير.

### التعديل
- `app/Views/evaluations/show.php`
- `app/Views/evaluations/print.php`
- `app/Views/evaluations/_document.php`

أُضيف داخل حلقة صفوف المعايير:

```php
if ($descriptiveCourse && $sType === 'overall_grade') {
    continue;
}
```

- حُذف منطق تعبئة الصف القديم في هذه الملفات الثلاثة.
- بقية الأنواع والقوالب لم تتغير؛ ملخّصات التقرير الرئيسية («التقدير العام للتقييمات المهارية/الفردية») بقيت كما هي.
- لا تغيير في `report.php` أو الملفات المشتركة الثلاثة أو أي Controller/Model/Routes/DB.

### التحقق
| الحالة | قبل | بعد |
|---|---|---|
| `show/590` | صف في الجدول + بطاقة | بطاقة واحدة `ممتاز`، صفر صفوف `التقدير العام` داخل الجدول |
| `print/590` | صف في الجدول + بطاقة | بطاقة واحدة `ممتاز`، صفر صفوف داخل الجدول |
| `show/588` / `print/588` | بطاقة رقمية | بدون تغيير |
| تقرير 347 (5 مرفقات) | مرفقات وصفية فيها صف مكرر | 5 بطاقات، صفر صفوف مكررة داخل مرفقات الوصفية |
| تقرير 352 (21 مرفقاً) | مرفقات وصفية فيها صف مكرر | 21 بطاقة، صفر صفوف مكررة داخل مرفقات الوصفية |

- صفر أخطاء Console، صفر `Warning/Fatal/Notice`، صفر POST.
- `php -l` للملفات الثلاثة: نظيف.
- `grading_scales` قبل/بعد: `4fe01a4d00c4f7f2266aac72afdf7f6df649c8dbeb465c2b3ad1e1d6c2209782` — فرق صفر.
- `report_snapshots` قبل/بعد: `48dd7c02e2c6d1760d5e7d0a3bd23638e6cb98f58191de00cb51181081268632` — فرق صفر.
- `tests/runner.php`: `EXIT=255`، فرق صفر مقابل خط الأساس.

### اللقطات والنسخ الاحتياطي
`docs/CD-043/backups/2026-11-24_descriptive_result_row_hide/` — `SHA256SUMS-before.txt`, `SHA256SUMS-after.txt`، نسخ ما قبل التعديل، بصمات DB، و`before_duplicate_show_590.png` / `after_single_show_590.png` / `before_duplicate_print_590.png` / `after_single_print_590.png` / `after_single_report_347.png`.

**التراجع:** استعادة الملفات الثلاثة من مجلد النسخ الاحتياطي؛ لا يوجد تغيير DB/backend يحتاج تراجعاً.

---

## 13) CD-043-EMPLOYEE-CREATE-BUTTON-LABEL-V1.0 — إصلاح الزر الفارغ في «بدء تقييم فوري»

**التاريخ:** 2026-11-29 | **الحالة:** مكتمل ومُختبر (بدون commit / push)

### السبب
الزر ذو المعرّف `submit-and-evaluate` في `app/Views/employees/create.php:181` كان مخفياً عمداً عبر `style="display:none"`، ويُظهره `public/js/main.js:1082` بعد الضغط على «حفظ وبدء التقييم». لكن عنصر الزر كان **فارغاً** (بلا نص ولا أيقونة)، فظهر بعد الإظهار كزر أخضر صغير `50×24px` بلا عنوان.

### التعديل الوحيد
`app/Views/employees/create.php` — أُضيف داخل الزر المخفي:

```php
<i class="fas fa-save"></i> تأكيد الحفظ وبدء التقييم
```

بقي `id` و`name="action"` و`value="save_and_evaluate"` و`style="display:none"` كما هي. لم يُعدّل `main.js` ولا أي CSS ولا Controller/Model/Routes/DB.

### التحقق
- قبل الضغط: الزر `display:none`، الزر «حفظ وبدء التقييم» ظاهر.
- بعد الضغط: قسم «بدء تقييم فوري» `display:block`، والزر المخفي سابقاً أصبح `display:inline-flex` بالنص «تأكيد الحفظ وبدء التقييم» وأيقونة حفظ.
- صفر أخطاء Console، صفر تحذيرات PHP في HTML، صفر POST أثناء الفحص.
- `php -l` للملف: نظيف.
- `grading_scales` و`report_snapshots` قبل/بعد: بصمتان مطابقتان، فرق صفر.
- `tests/runner.php`: `EXIT=255`، فرق صفر مقابل خط الأساس.

### اللقطات والنسخ الاحتياطي
`docs/CD-043/backups/2026-11-29_employee_create_hidden_button_label/` — `SHA256SUMS-before.txt`, `SHA256SUMS-after.txt`, نسخة ما قبل التعديل، بصمات DB، و`before_empty_hidden_button.png` / `after_labeled_hidden_button.png`.

**التراجع:** استعادة `app/Views/employees/create.php` من مجلد النسخ الاحتياطي؛ لا يوجد تغيير DB/backend يحتاج تراجعاً.

---

## 14) CD-043-PHASE1-SEARCHABLE-TEMPLATE-PICKER — مكوّن اختيار قالب قابل للبحث في `employees/create`

**التاريخ:** 2026-11-30 | **الحالة:** منفّذ محلياً على UAT، بانتظار المراجعة (لا commit / push).

### التصحيح المعتمد (تحديد النطاق)
بناءً على توجيه إداري لاحق، لا يقتصر المكوّن على النوع `employee`؛ بل يعرض **الأنواع الأربعة** لتقييم الموظفين فقط: `employee`, `employee_in_course`, `employee_in_workshop`, `skill`. الأنواع القديمة (`unit`, `admin`, `course`, `workshop`) مستبعدة صراحةً من استعلام القراءة.

### التغييرات
- `app/Models/Template.php`: دالة قراءة فقط `getActiveEmployeeTemplatesForPicker()` مع `WHERE is_active = 1 AND target_type IN ('employee','employee_in_course','employee_in_workshop','skill')`؛ تُضيف `usage_count` و`created_at` و`target_position_id`. لم يُلمس `/api/templates/by-position/:position_id` ولا `Template::findByPosition()`.
- `app/Controllers/EmployeeController.php`: تمرير `templatePickerData` داخل `create()` فقط؛ أُزيل السطر الذي أُضيف سهواً داخل `edit()`.
- `app/Views/employees/create.php`: استبدال `<select name="template_id">` بـ `<input type="hidden" name="template_id">` مع واجهة مكوّن (بحث فوري، ترتيب أبجدي/الأحدث/الأكثر استخداماً، تجميع حسب النوع). الأصول (`template-picker.css`, `template-picker.js`) محمّلة داخل هذا العرض فقط، لا في `footer.php`. أُضيف `overflow:visible` على `.eval-section` لمنع قصّ اللوحة.
- `public/js/template-picker.js` و`public/css/template-picker.css`: ملفان جديدان بـ Vanilla JS، يعرضان 4 مجموعات: فردي، دورة، ورشة، مهاري.
- `public/js/main.js`: ربط معزول بوجود `#template-picker-container`، وإزالة منطق الـ fetch القديم، وتحقق من اختيار القالب قبل إرسال «حفظ وبدء التقييم». `footer.php`: `main.js?v=1.1` لكسر الكاش.
- عقد POST محفوظ: حقل واحد باسم `template_id` من نوع hidden، يرسل نفس القيمة السابقة؛ لا تغيير في `EmployeeController::store()` ولا في أي Controller يستقبل POST.

### التحقق
- `php -l` للملفات PHP الأربعة و`node --check` للملفين JS: نظيف.
- بيانات UAT: 29 قالباً نشطاً بالتوزيع 19 / 6 / 3 / 1 للأنواع الأربعة، وكلها `target_position_id = NULL`؛ الأنواع القديمة غير موجودة بين النشطة.
- اللوحة: 4 عناوين مجموعات «فردي، دورة، ورشة، مهاري» بعدد 19/6/3/1؛ البحث «سنوي» → نتيجة واحدة؛ «الأحدث» → `PREVDUP UI 015756`؛ «الأكثر استخداماً» → `التقييم السنوي للموظف`.
- اختيار قالب من مجموعة «مهاري» أعطى `hidden=458` و`FormData.template_id="458"`، مع حقل واحد بالاسم و`validate=true`؛ قبل الاختيار `prevented=true` ورسالة الخطأ ظاهرة، وبعده `prevented=false`.
- صفر أخطاء Console، صفر POST أثناء الفحص، تخطيط 320px بلا تجاوز أفقي (`docWidth=310`) و`overflow=visible`.
- `form_templates` / `grading_scales` / `report_snapshots` قبل/بعد: بصمات مطابقة، فرق صفر.
- `tests/runner.php`: `EXIT=255`، فرق صفر مقابل خط الأساس المعروف.

### اللقطات والنسخ الاحتياطي
`docs/CD-043/backups/2026-11-30_phase1_searchable_template_picker/` — `SHA256SUMS-before.txt`, `SHA256SUMS-after.txt`, بصمات DB قبل/بعد، و`after_template_picker_search_open.png` / `after_template_picker_all_groups.png`.

**التراجع:** استعادة الملفات الستة من مجلد النسخ الاحتياطي وحذف ملفي `template-picker.*`؛ لا يوجد تغيير DB/backend يحتاج تراجعاً.

---

## 15) DIR-TEMPLATES-UI-REDESIGN-PHASE2-V1.0 — دمج المكوّن القابل للبحث في `evaluations/create`

**التاريخ:** 2026-11-30 | **الحالة:** منفَّذ ومختبر محلياً، بانتظار اعتماد الإدارة (لا commit / لا push).

### التحليل As-Is ونمط الربط
تختلف `evaluations/create` عن `employees/create` في أن المستخدم يختار الموظف والمُقيِّم أولاً، ثم القالب، ثم سياق البرنامج (دورة/ورشة) والمعايير؛ ولا يوجد شرط «اختيار المنصب أولاً». عقد الحفظ هنا هو `<input type="hidden" name="template_id" id="template_id_hidden">` الذي يقرأه `EvaluationController::saveUnified()` مباشرة.

اعتمدنا نمط **Adapter**: أبقينا `<select id="templateSelect" name="template_id_select">` في الـ DOM لكنه مخفي (`display:none`) ليظل حامل البيانات الذي تقرأه الدوال القديمة `cd040_onTemplate()` و`cd040_showPreview()` **دون تعديل أي سطر فيهما**. المكوّن الجديد يكتب المعرّف في `template_id_hidden` ويطلق حدث `change`؛ مستمع جديد في العرض يبني `<option>` واحداً بـ `data-mode` / `data-target` / الاسم من البيانات المحلية، ثم يستدعي `cd040_onTemplate(id)` كما هو.

### التغييرات
- `app/Controllers/EvaluationController.php`: تمرير `templatePickerData` من `(new Template())->getActiveEmployeeTemplatesForPicker()` داخل `create()` و`fill()` (وضع التعديل) فقط. `$templates` الأصلي بقي كما هو.
- `app/Views/evaluations/create.php`: واجهة المكوّن (بحث + ترتيب أبجدي/الأحدث/الأكثر استخداماً + 4 مجموعات) مع JSON محلي وتحميل أصول محلي (`?v=1.1`)؛ القائمة القديمة مخفية كحامل بيانات؛ سكربت ربط يستمع إلى `change` على `template_id_hidden`. في وضع التعديل يظهر الزر معطّلاً على القالب الصحيح.
- `public/js/template-picker.js`: خيار `requirePosition:false` يتجاوز فلتر المنصب دون تغيير الافتراضي `true` المستخدم في المرحلة 1؛ خيار `locked`؛ استعادة القيمة الابتدائية من الحقل المخفي واسم القالب عند التهيئة.
- `public/css/template-picker.css`: قيم احتياطية نطاقية `var(--brand,#0d5e52)`، `var(--border,#e0e8e4)`، `var(--text,#1a2e2a)`، `var(--muted,#64748b)` لأن هذه الصفحة لا تعرّف المتغيرات؛ سلوك المرحلة 1 محفوظ لأن القيم العامة تتقدم عند وجودها.
- **لم يُلمس:** `evaluation-creator.js`، `main.js`، `ApiController.php`، `/api/templates/by-position/...`، `bulk-create.php`، `EvaluationCalculator`، قاعدة البيانات، ولا منطق `cd040_onTemplate()` / `cd040_showPreview()`.

### التحقق
- `php -l` للكونترولر والعرض، و`node --check` لـ `template-picker.js` / `main.js` / `evaluation-creator.js`: نظيف.
- واجهة الإنشاء: 29 قالباً في 4 مجموعات `فردي 19 · دورة 6 · ورشة 3 · مهاري 1`؛ البحث «سنوي» → نتيجة واحدة `التقييم السنوي للموظف`؛ «الأحدث» → `PREVDUP UI 015756`؛ «الأكثر استخداماً» → `التقييم السنوي للموظف`.
- `[name="template_id"]` واحد فقط، والقائمة القديمة محسوبة `display:none`.
- اختيار 5 قوالب (فردي رقمي 1، دورة رقمي 334، دورة وصفي 2، ورشة مختلط 217، مهاري 458) أعطى في كل حالة `template_id_hidden = FormData.template_id = المعرّف`، مع `data-mode` / `data-target` صحيحين، رسم المعايير، واسم القالب ظاهر في المعاينة. بطاقة البرنامج ظهرت للدورة/الورشة فقط، وبطاقة التقدير ظهرت للوصفي/المختلط فقط.
- عقد POST: استُخدم اعتراض `fetch` على `/evaluations/save-unified` للتثبت من الحمولة دون كتابة في DB: `method=POST`، `X-Requested-With=XMLHttpRequest`، `template_id=2`، `employee_id=8987`، `_token` موجود، 16 حقولاً. لم تُنفَّذ عملية حفظ فعلية.
- وضع التعديل `/evaluations/925/fill`: الزر معطّل، `data-ready=1`، النص `عالم التجارب`، `template_id=353` في الحقل المخفي و`FormData`، القائمة القديمة معطّلة على القالب نفسه، والمعايير مرسومة.
- انحدار المرحلة 1 `employees/create`: بعد اختيار المنصب 6 عادت 29 قالباً بالتوزيع 19/6/3/1، البحث «سنوي» → نتيجة واحدة، والاختيار أعطى `hidden=1` و`FormData.template_id="1"` مع حقل واحد بالاسم؛ صفر أخطاء Console.
- صفر أخطاء Console في وضعي الإنشاء والتعديل، وصفر POST أثناء الفحص (عدا اعتراض الحمولة المذكور).
- `form_templates` / `grading_scales` / `report_snapshots` قبل/بعد: بصمات مطابقة، فرق صفر.
- `tests/runner.php`: `EXIT=255`، فرق صفر مقابل خط الأساس المعروف.

### اللقطات والنسخ الاحتياطي
`docs/CD-043/backups/2026-11-30_phase2_evaluations_create_picker/` — `SHA256SUMS-before.txt`, `SHA256SUMS-after.txt`, بصمات DB قبل/بعد، `tests_runner_after.txt`, ولقطتا `phase2_create_picker_open.png` / `phase2_edit_locked.png`.

**التراجع:** استعادة الملفات الخمسة من مجلد النسخ الاحتياطي؛ لا يوجد تغيير DB/backend يحتاج تراجعاً. **`bulk-create.php` مؤجل بالكامل للمرحلة الثالثة.**

---

## 16) DIR-TEMPLATES-UI-REDESIGN-PHASE3-V1.0 — دمج المكوّن في `evaluations/bulk-create`

**التاريخ:** 2026-11-30 | **الحالة:** منفّذ محلياً — بانتظار المراجعة النهائية (بدون commit / push).

### القرارات المعتمدة
- قالب واحد للدفعة كاملة؛ لا قالب لكل موظف. لذلك لا تغيير في عقد POST ولا في `cd041_buildPayload()`.
- الكنترولر `BulkEvaluationController.php` غير ملموس؛ بيانات المكوّن تُجلب قراءةً من داخل العرض عبر `Template::getActiveEmployeeTemplatesForPicker()`.
- إبراز التحقق يشير إلى زر المكوّن `template-picker-trigger` بدل القائمة المخفية.
- التعديلات تبقى محلية للمراجعة؛ HEAD ما زال `4d97b7050e81e1fd1d77636d09314ffeb96ab754`.

### التغييرات (ملف عرض واحد فقط)
- `app/Views/evaluations/bulk-create.php`:
  - أُضيف `use App\Models\Template;` و`$cd041_picker_templates = (new Template())->getActiveEmployeeTemplatesForPicker();` مع تعليق يوضّح أن الكنترولر محظور.
  - بقي `<select id="cd041-template">` في DOM مخفياً بـ `style="display:none"` كحامل بيانات (Adapter)، وخياراته الآن من مصدر المكوّن النشط فقط مع `data-mode` / `data-target`، بلا سمة `name`.
  - أُضيف `<input type="hidden" id="cd041-template-hidden">` بلا `name`، وواجهة المكوّن الكاملة (زر + بحث + ترتيب + قائمة + رسالة خطأ)، وتحميل `template-picker.css?v=1.1` / `template-picker.js?v=1.1` محلياً.
  - سكربت الربط يستمع إلى `change` على الحقل المخفي، يضبط `<option>` المناسب في القائمة الحاملة، ثم يُطلق `change` على `#cd041-template` فيُشغّل المستمع القديم كما هو؛ لا لمس لـ `cd041_onTemplate`، `cd041_renderMatrix`، `cd041_buildPayload()` أو `cd041_saveAll()` عدا سطر الإبراز.
  - `cd041_clearHighlight()` أصبح يشمل `.ts-trigger`، و`firstMissing` في `cd041_saveAll()` أصبح `document.getElementById('template-picker-trigger')`.
- **لم يُلمس:** `BulkEvaluationController.php`، `cd041_buildPayload()`، منطق الحفظ، `template-picker.js`، `template-picker.css`، `main.js`، `evaluation-creator.js`، `ApiController.php`، وقاعدة البيانات.

### مقتطفات الكود المنفَّذة
```php
use App\Models\Template;
$cd041_picker_templates = (new Template())->getActiveEmployeeTemplatesForPicker();
```
```html
<select id="cd041-template" class="cd041-sel" style="display:none">…</select>
<input type="hidden" id="cd041-template-hidden">
<div id="template-picker-container" class="ts-picker" data-ready="1">…</div>
```
```js
hidden.addEventListener('change',function(){
  var id=String(this.value||'');
  if(!id){ carrier.value=''; carrier.dispatchEvent(new Event('change',{bubbles:true})); return; }
  var tpl=findTemplate(id); if(!tpl) return;
  var opt=null;
  for(var i=0;i<carrier.options.length;i++){ if(String(carrier.options[i].value)===String(tpl.id)){ opt=carrier.options[i]; break; } }
  if(!opt){ opt=document.createElement('option'); opt.value=String(tpl.id); carrier.appendChild(opt); }
  opt.setAttribute('data-mode',tpl.evaluation_mode||'numeric');
  opt.setAttribute('data-target',tpl.target_type||'employee');
  opt.textContent=tpl.template_name;
  carrier.value=String(tpl.id);
  carrier.dispatchEvent(new Event('change',{bubbles:true}));
});
```
```js
if(!cd041_template){ msg='اختر القالب أولًا'; firstMissing=document.getElementById('template-picker-trigger'); }
```

### التحقق (UAT حيّ)
- `PHASE3_INITIAL`: 29 قالباً في 4 مجموعات `فردي 19 · دورة 6 · ورشة 3 · مهاري 1`؛ القائمة الحاملة `display:none` وبلا `name`؛ الحقل الجسر بلا `name`؛ الزر غير معطّل؛ State ابتدائي فارغ.
- `PHASE3_SEARCH`: البحث «سنوي» → نتيجة واحدة `التقييم السنوي للموظف`.
- `PHASE3_SORTS`: أبجدي → `1 / التقييم السنوي للموظف`؛ الأحدث → `342 / PREVDUP UI 015756`؛ الأكثر استخداماً → `1 / التقييم السنوي للموظف`.
- `PHASE3_VALIDATION_BEFORE`: `cd041_saveAll()` قبل الاختيار أعطى الرسالة «اختر القالب أولًا» مع إبراز الزر (حدود حمراء وظل أحمر).
- `PHASE3_CHOOSE_2`: اختيار القالب 2 (وصفي / دورة) أعطى `hidden=2`، `carrierValue=2`، `data-mode=descriptive`، `data-target=employee_in_course`، `templateId=2`، 3 أعمدة، بطاقة البرنامج مفتوحة، ومحدد التقدير العام ظاهر.
- `PHASE3_EMPLOYEES` / `PHASE3_MATRIX`: 3 موظفين (`EMP-UAT-00011`، `2EMP-UAT-00011`، `EMP-001`) في مصفوفة واحدة بـ 3 صفوف و11 عنواناً؛ النتائج مستقلة لكل `employee_id`؛ معاينة الحمولة `template_id=2` و`evaluations.length=3`.
- `PHASE3_POST_CAPTURE`: اعتراض `fetch` على `/evaluations/bulk-save` أعطى `method=POST`، `X-Requested-With=XMLHttpRequest`، `Content-Type=application/json`، `_token` موجود، `template_id=2`، `evaluation_date=2026-11-30`، `context_id=0`، `context_type=general`، و3 كائنات في `evaluations` بالحقول `employee_id/results/final_grade_id/evaluator_notes`. **لم تُكتب بيانات فعلية.**
- `PHASE3_TEMPLATE_SWITCH`: تغيير قالب الدفعة إلى 334 بعد إدخال البيانات أعطى `templateId=334`، `carrierValue=334`، بقاء 3 موظفين، وتصفير النتائج (`resultKeys=0`) وفق سلوك as-is.
- صفر أخطاء Console (`PHASE3_CONSOLE_ERRORS=[]`)؛ لقطتان: `phase3_bulk_picker_open.png` و`phase3_bulk_matrix_selected.png`.
- **تأكيد انحدار نهائي بعد الاعتماد:** `employees/create` — الزر معطّل حتى اختيار المنصب 6، ثم 29 قالباً، البحث «سنوي» → نتيجة واحدة، والاختيار أعطى `template_id=1`. `evaluations/create` — الزر يعمل، 29 قالباً، البحث «سنوي» → نتيجة واحدة، والاختيار أعطى `template_id_hidden=1` و`templateSelect=1`. صفر أخطاء Console في الشاشتين (`REG_CONSOLE_ERRORS=[]`)؛ الإثبات في `regression_final_stdout.txt`.
- `php -l app\Views\evaluations\bulk-create.php` و`node --check public\js\template-picker.js`: ناجحان.
- بصمات DB قبل/بعد متطابقة بفرق صفر: `form_templates=c45fa4bb…f9513`، `grading_scales=4fe01a4d…9782`، `report_snapshots=48dd7c02…8632`.
- `tests/runner.php`: `EXIT=255`، ونتائج الفئات الأربع المعروفة كما هي (`BulkEvaluationControllerTest 8/9`، `CD029CourseLinkingTest 2/3`، `CD037EvaluationLinkingTest 2/3`، `DescriptiveTemplatesTest 3/5`) — فرق صفر مقابل خط الأساس.
- `git status`: التعديلات المحلية في `bulk-create.php` والسجل فقط، بلا commit أو push، وHEAD لم يتحرك.

### اللقطات والنسخ الاحتياطي
`docs/CD-043/backups/2026-11-30_phase3_bulk_create_picker/` — `SHA256SUMS-before.txt`، `SHA256SUMS-after.txt`، نسخة `before` للملفين، بصمات DB قبل/بعد، `uat-stdout.txt`، `tests_runner_after.txt`، ولقطتا `screenshots/phase3_bulk_picker_open.png` / `screenshots/phase3_bulk_matrix_selected.png`.

**التراجع:** استعادة `app/Views/evaluations/bulk-create.php` و`docs/CD-043/grading_scales_ui_redesign_log.md` من مجلد النسخ الاحتياطي؛ لا يوجد تغيير DB/backend يحتاج تراجعاً.

---

## 17) EVAL-DIRECTORY-FILTERS-UX-V1.0 — تحسين بحث وفلاتر `evaluations`

**التاريخ:** 2026-11-30 | **الحالة:** منفّذ ومُختبر حيّاً، ومتروك محلياً للمراجعة (بلا commit أو push).

### النطاق والقرارات
- ثلاثة ملفات فقط: `app/Models/Employee.php`، `app/Controllers/EvaluationController.php`، `app/Views/evaluations/index.php`، وإضافة هذا السجل.
- لا route جديدة، لا تعديل على الأصول المشتركة، لا كتابة في DB، لا تغيير في منطق الحفظ أو أي وحدة أخرى.
- AJAX عبر `fetch` إلى نفس رابط GET الحالي `/evaluations?...`، مع استبدال `#eval-directory-results` فقط و`history.pushState`/`popstate`. أي فشل أو غياب JS يعود إلى GET العادي الكامل.
- الدوال المعدّلة في `Employee.php` حصرية لهذه الشاشة، ولم يُعثر على مستهلك آخر لها.

### التغييرات
- `app/Models/Employee.php`:
  - أدوات داخلية بادئة `ef-`: `efNormalizeArabic`، `efArabicExpr`، `efTypeTargets`، `efEmployeeClauses`، `efEvaluationClauses`.
  - البحث يشمل الاسم (بتطبيع الهمزات والتاء المربوطة)، الرقم الوظيفي، المنصب، الفرع، والقسم.
  - شروط التقييم (النوع، القالب، التاريخان، الحالة، الدرجة من/إلى) تُوضع داخل `LEFT JOIN evaluations`؛ فتبقى الشاشة الافتراضية تعرض الموظفين بلا تقييم، وأي فلتر تقييمي يستبعد غير المطابق عبر `HAVING COUNT(eval.id) > 0`. `coverage=none` يبقى `HAVING COUNT(eval.id) = 0`.
  - شارات الأنواع في العمود نفسه تستخدم نفس شروط التقييم، فتتغير مع الفلاتر مع العدد ومتوسط الأداء وآخر تقييم.
  - ترتيب خادمي بمفتاح whitelist: `name`، `count`، `score`، `last_date`، مع اتجاه `ASC/DESC` افتراضي لكل مفتاح.
  - العدّ الكامل في `getEmployeesWithEvaluationSummaryCount()` يطبّق نفس القواعد ليبقى الترقيم مطابقاً للصفوف المعروضة.
- `app/Controllers/EvaluationController.php`: قراءة وتنظيف كل معاملات GET، تحديد `per_page` ضمن `[15,30,50]`، وتمرير `evaluationStatuses` بعدّها الفعلي لخيار الحالة.
- `app/Views/evaluations/index.php`: فلاتر أساسية (بحث، فرع ← قسم، نوع ← قالب، عدد لكل صفحة) وفلاتر متقدمة (من/إلى، الحالة، التغطية، درجة من/إلى)، رقائق فلاتر قابلة للإزالة، أربع روابط ترتيب، عمود «آخر تقييم»، مؤشر تحميل ورسالة fallback، وCSS/JS مضمّنان ببادئة `ef-` فقط. معرّفا الفرع والقسم هما `ef_branch_id` / `ef_department_id` مع بقاء `name="branch_id"` / `name="department_id"`، لعزل الشاشة عن مستمع `main.js` العام دون تعديل الأصل المشترك. فلتر المقيّم مؤجل كما اتفقنا.

### ملاحظة تشخيص أثناء العمل
- أول تشغيل أعطى 93 لكل من `type` و`status` و`score` و`date_from` لأن `LEFT JOIN` احتفظ بالموظفين بلا صف تقييم مطابق؛ أُصلح بقاعدة `HAVING` أعلاه في الدالتين معاً.
- كان سيناريو UAT يضيف `status=completed` فوق `type=course` ثم يتوقع 75؛ صُحّح السيناريو بإعادة ضبط الفلاتر قبل كل اختبار منفرد، وثبت أن التنفيذ نفسه سليم.
- مستمع عام في `public/js/main.js` كان يتعرف على `branch_id`/`department_id` في أي صفحة ويستبدل خيارات القسم عبر `/api/departments/by-branch/...`؛ عُزل بتغيير معرّفات عناصر هذه الشاشة فقط، فبقي `apiDeptFetches=0` وحوفظ على `data-branch`. لم يُعدّل `main.js`.

### التحقق (UAT حيّ)
- `EF_INITIAL`: 93 موظفاً، 15 صفاً، النموذج `GET` إلى `/evaluations`، الفلاتر المتقدمة مخفية، 4 روابط ترتيب، وعمود «آخر تقييم» موجود.
- `EF_SEARCH_AJAX`: كتابة `EMP-001` تدريجياً أنتجت رحلة `fetch` واحدة فقط (debounce)، وصفّاً واحداً، وتحديث الرابط ورقاقة البحث.
- `EF_CHIP_REMOVE`: إزالة رقاقة البحث أعادت العدد 93 وصفر رقائق.
- `EF_BRANCH_CASCADE`: الفرع `1` → 42 موظفاً، و5 أقسام محفوظة بسمة `data-branch="1"`، وصفر طلبات إلى API الأقسام العامة (`apiDeptFetches=0`).
- `EF_TYPE_CASCADE`: النوع `course` → 52 موظفاً، قائمة القوالب انحصرت في مجموعة «دورة»، وشارات الصفوف كلها «دورة».
- `EF_ADVANCED_OPEN`: اللوحة فُتحت و`aria-expanded="true"`.
- `EF_STATUS`: `completed` → 75. `EF_COVERAGE_NONE`: 13 صفاً و13 شارة «لا توجد بيانات». `EF_SCORE`: `score_min=80` → 74. `EF_DATE`: `date_from=2026-01-01` → 80.
- `EF_SORT_COUNT_SERVER`: `sort=count&dir=DESC` أعطى أول صف بـ 21 تقييماً مع تفعيل رابط «عدد التقييمات». `EF_SORT_NAME_SERVER`: `sort=name&dir=ASC` فعّل رابط «الموظف».
- `EF_FALLBACK_GET`: `/evaluations?search=EMP-001` بGET عادي أعطى 1 وصفاً واحداً ورقاقة واحدة — fallback مؤكد.
- `EF_POST_REQUESTS=[]`، `EF_CONSOLE_ERRORS=[]`؛ لا طلبات POST ولا أخطاء Console.
- لقطتان: `screenshots/eval_filters_initial.png` و`screenshots/eval_filters_advanced_applied.png`، كلتاهما 1440×1000 (452658 و455346 بايت).

### البصمات والاختبارات
- `php -l` ناجح للملفات الثلاثة، و`node --check` ناجح للـ JS المضمّن المستخرج.
- بصمات DB قبل/بعد متطابقة بفرق صفر: `employees=41243accb…f789fc`، `evaluations=a58ece84…8af60`، `form_templates=6cd13114…6a0a9`، `grading_scales=4fe01a4d…209782`، `report_snapshots=48dd7c02…68632`.
- `tests/runner.php`: `EXIT=255`، ونتائج الفئات الأربع المعروفة كما هي (`BulkEvaluationControllerTest 8/9`، `CD029CourseLinkingTest 2/3`، `CD037EvaluationLinkingTest 2/3`، `DescriptiveTemplatesTest 3/5`) — فرق صفر مقابل خط الأساس.
- `git status`: التعديلات المحلية في الملفات الثلاثة والسجل فقط؛ HEAD وremote لا يزالان `b47a2daa6341805c3075fd9fee11224522baa1cf`، بلا commit أو push.

### النسخ الاحتياطي والتراجع
`docs/CD-043/backups/2026-11-30_evaluations_filters_ux/` — `SHA256SUMS-before.txt`، `SHA256SUMS-after.txt`، نسخ `before`/`after` للملفات الأربعة، بصمات DB قبل/بعد، `uat-stdout.txt`، `tests_runner_after.txt`، واللقطتان داخل `screenshots/`.

**التراجع:** استعادة الملفات الثلاثة من نسخ `before` في مجلد النسخ الاحتياطي وإزالة القسم 17 من السجل؛ لا يوجد تغيير DB يحتاج تراجعاً.

## 18) EVAL-DIRECTORY-SORT-DROPDOWN-V1.0 — ترتيب شامل بدل فلتر الحالة

**التاريخ:** 2026-11-30 | **الحالة:** منفّذ ومُختبر حيّاً، ومتروك محلياً للمراجعة (بلا commit أو push).

### النطاق والقرارات
- نفس الملفات الثلاثة فقط (`app/Models/Employee.php`، `app/Controllers/EvaluationController.php`، `app/Views/evaluations/index.php`) وإضافة هذا السجل. لا route جديدة، لا تعديل على الأصول المشتركة، لا كتابة في DB، لا تأثير على وحدات أخرى.
- بناءً على طلب المستخدم، أُزيل فلتر «الحالة» من الواجهة لأن التقييمات المُنشأة حالياً كلها `completed`. الخلفية لا تزال تقرأ `status` من GET للتوافق مع روابط قديمة فقط، دون استعلام عدّ الحالات ودون رقاقة حالة.
- روابط الترتيب في رأس الجدول بقيت كما طلب المستخدم، مع مزامنة ثنائية الاتجاه مع القائمة الجديدة.
- مجلد نسخ احتياطي مستقل لهذه المرحلة: `docs/CD-043/backups/2026-11-30_evaluations_sort_dropdown/`، منفصل عن مجلد المرحلة السابقة `2026-11-30_evaluations_filters_ux/`.

### التغييرات
- `app/Views/evaluations/index.php`:
  - أُزيل `$efStatusLabels`، و`<select name="status">`، ورقاقة «الحالة» من `efChips`، وشرط `status` من `efAdvancedActive` ومن مصفوفة `tracked` في JS.
  - أُضيف `$efSortOptions` بـ12 خياراً: `last_date:DESC/ASC`، `name:ASC/DESC`، `count:DESC/ASC`، `score:DESC/ASC`، `branch_name:ASC`، `department_name:ASC`، `position_title:ASC`، `emp_code:ASC`. القيمة تحمل المفتاح والاتجاه معاً.
  - حقل الاختيار `#efSortChoice` يغذّي hidden inputs باسمَي `sort` و`dir`، فيبقى نفس معاملات GET والـ AJAX/Fallback دون تغيير.
  - لوحة «الفلاتر المتقدمة» تُفتح تلقائياً عند وجود `sort` في الرابط، وتُضاف رقاقة «الترتيب: …» قابلة للإزالة.
  - `syncSortChoice()` تزامن القائمة مع أي رابط/تنقل AJAX، و`getElementById('efSortChoice')` يزامن الحقلَي المخفيين عند تغيير الاختيار. روابط الرأس تستخدم نفس قيم `$efSortDefaults` الموسّعة.
- `app/Controllers/EvaluationController.php`: حذف استعلام `evaluationStatuses` ومفتاحه من `$data`، مع إبقاء سطر قراءة `status` للتوافق فقط.
- `app/Models/Employee.php`: توسيع sort whitelist بـ`branch_name` و`department_name` و`position_title` و`emp_code`، وضبط `NULL` في نهاية الترتيب دائماً، أي أن غير المقيّمين لا يتصدرون نتائج `score:ASC` أو `last_date:ASC`.

### ملاحظة تشخيص أثناء العمل
- أول تشغيل بعد التوسيع أعاد «حدث خطأ غير متوقع» و`HAS_FORM=false`. السبب: `ERROR 1247 (42S22)` لأن MySQL لا يقبل استخدام alias داخل تعبير `ORDER BY ... IS NULL` (`average_score IS NULL`، `last_evaluation_date IS NULL`).
- أُصلح بتكرار التعبير التجميعي: `AVG(eval.final_score) IS NULL ASC` و`MAX(eval.evaluation_date) IS NULL ASC`، واستُخدم التعبير التجميعي نفسه كعمود ترتيب. نجح `php -l` و`node --check`، ثم عاد `UAT_EXIT=0`.
- تنبيه دلالي: `last_date:ASC` يعني «أقدم آخر تقييم» لا «أقدم أول تقييم». لذلك ظهر `5656432` (آخر تقييم 2026-02-01) أولاً، بينما `CD028-099` له تقييم قديم في 2022-11-20 لكن آخر تقييم له 2026-12-15. هذا متسق مع تسمية الخيار «الأقدم (آخر تقييم)».

### التحقق (UAT حيّ)
- `EF_INITIAL`: 93 موظفاً، 15 صفاً، النموذج `GET` إلى `/evaluations`، اللوحة المتقدمة مخفية، 4 روابط ترتيب، 12 خيار ترتيب، `statusSelect=false`، وعمود «آخر تقييم» موجود.
- `EF_SEARCH_AJAX`: كتابة `EMP-001` تدريجياً أنتجت رحلة `fetch` واحدة، صفاً واحداً، ورقاقة بحث. `EF_CHIP_REMOVE` أعاد العدد 93 وصفر رقائق.
- `EF_BRANCH_CASCADE`: الفرع `1` → 42، 5 أقسام بـ`data-branch="1"`، و`apiDeptFetches=0`. `EF_TYPE_CASCADE`: النوع `course` → 52، القوالب محصورة في «دورة».
- `EF_ADVANCED_OPEN`: اللوحة فُتحت، `aria-expanded="true"`، ما زال `statusSelect=false`، و12 خياراً ظاهرة.
- `EF_SORT_OLDEST`: `last_date:ASC` → 93، أول رمز `5656432`، و`dirHidden=ASC`.
- `EF_SORT_ALPHA`: `name:ASC` → أول رمز `53443234`، رابط «الموظف» نشط، ورقاقة «الترتيب: أبجدياً (أ ← ي)».
- `EF_SORT_MOST`: `count:DESC` → أول صف بـ21 تقييماً، رابط «عدد التقييمات» نشط، و`dirHidden=DESC`.
- `EF_SORT_LINK_SYNC`: الضغط على رابط رأس الجدول `sort=name` حدّث القائمة إلى `name:ASC` والـ hidden `dir=ASC` مع بقاء الرابط النشط «الموظف» — مزامنة من الرابط إلى القائمة مؤكدة.
- `EF_SORT_SCORE_ASC`: `score:ASC` → 15 صفاً وصفر شارة `na-badge-xs` في الصف الأول، أي أن `NULL` في النهاية.
- باقي الفلاتر سليمة: `EF_COVERAGE_NONE` → 13، `EF_SCORE` (`score_min=80`) → 74، `EF_DATE` (`date_from=2026-01-01`) → 80.
- Fallback وGET المباشر: `EF_SORT_COUNT_SERVER` أعطى 21 وفعّل رابط «عدد التقييمات» مع فتح اللوحة تلقائياً ومزامنة القائمة؛ `EF_SORT_NAME_SERVER` أعطى `53443234`؛ `EF_FALLBACK_GET?search=EMP-001` أعطى 1 وصفاً واحداً ورقاقة واحدة.
- `EF_POST_REQUESTS=[]`، `EF_CONSOLE_ERRORS=[]`، و`UAT_EXIT=0` في تشغيلين متتاليين بعد الإصلاح.
- لقطتان: `screenshots/eval_sort_dropdown_initial.png` و`screenshots/eval_sort_dropdown_applied.png`، كلتاهما 1440×1000 (452812 و453925 بايت).

### البصمات والاختبارات
- `php -l` ناجح للملفات الثلاثة، و`node --check` ناجح للـ JS المضمّن المستخرج.
- بصمات DB قبل/بعد متطابقة بفرق صفر: `employees=41243accb…f789fc`، `evaluations=a58ece84…8af60`، `form_templates=6cd13114…6a0a9`، `grading_scales=4fe01a4d…209782`، `report_snapshots=48dd7c02…68632`.
- `tests/runner.php`: `EXIT=255`، ونتائج الفئات الأربع المعروفة كما هي (`BulkEvaluationControllerTest 8/9`، `CD029CourseLinkingTest 2/3`، `CD037EvaluationLinkingTest 2/3`، `DescriptiveTemplatesTest 3/5`) — فرق صفر مقابل خط الأساس.
- `git status`: التعديلات المحلية في الملفات الثلاثة والسجل فقط؛ HEAD وremote لا يزالان `b47a2daa6341805c3075fd9fee11224522baa1cf`، بلا commit أو push.

### النسخ الاحتياطي والتراجع
`docs/CD-043/backups/2026-11-30_evaluations_sort_dropdown/` — `SHA256SUMS-before.txt`، `SHA256SUMS-after.txt`، نسخ `before`/`after` للملفات الأربعة، بصمات DB قبل/بعد، `uat-stdout.txt`، `tests_runner_after.txt`، واللقطتان داخل `screenshots/`.

**التراجع:** استعادة الملفات الثلاثة من نسخ `before` في هذا المجلد تعيد الواجهة إلى حالة المرحلة 17 (فلتر الحالة + 4 روابط ترتيب)؛ ثم يُزال القسم 18 من السجل. لا يوجد تغيير DB يحتاج تراجعاً.

---

## 19. صفحة «حسابي» — عرض بيانات المستخدم المسجّل فقط (PROFILE-V1.0)

### النطاق والقرارات
- مسار واحد جديد للقراءة فقط: `GET /profile` → `App\Controllers\ProfileController@show`. لا يوجد `POST /profile/update`، ولا هجرة DB، ولا رفع ملفات، ولا تعديل ذاتي للبريد أو اسم المستخدم أو الدور أو الصلاحيات أو الحالة أو ربط الموظف.
- البريد الإلكتروني للقراءة فقط؛ تعديله يبقى من اختصاص `/admin/users/edit`. لا نطاق بريد معتمد في هذه المرحلة.
- الأدوار تُعرض كأسماء فقط بلا مفاتيح صلاحيات وبلا أي واجهة توحي بالتعديل.
- الارتباط الوظيفي يعرض سجل موظف المستخدم نفسه فقط (الاسم، الرقم الوظيفي، المسمى، القسم، الفرع، حالة السجل) بلا تقييمات أو درجات أو تقارير أو بيانات زملاء.
- النشاط مختصر (5 أحداث كحد أقصى) من قائمة أحداث مسموحة، بلا `details` ولا IP ولا أسماء جداول تقنية.
- الهوية تُؤخذ حصراً من `Auth::id()`؛ أي `user_id` أو `id` في Query String يُتجاهل تماماً.
- سياسة كلمة المرور لا تظهر في صفحة مستقلة؛ تظهر داخل `/change-password` فقط.

### الملفات
- جديد: `app/Models/Profile.php` — خمس دوال قراءة فقط (`getAccount`، `getRoles`، `getLinkedEmployee`، `getRecentActivity`، `getLastPasswordChange`)؛ لا تُعيد `password_hash`.
- جديد: `app/Controllers/ProfileController.php` — حارس مصادقة، إعادة قراءة `status` من DB، إبطال الجلسة بنمط `Auth::invalidateSessionIfPermissionsChanged()` عند عدم صحة الحساب، ثم تمرير بيانات نظيفة للقالب.
- جديد: `app/Views/profile/show.php` — واجهة عربية RTL ببادئة CSS `up-`: ترويسة هوية، معلومات الحساب، الارتباط الوظيفي مع حالة فارغة، أمان الحساب، النشاط الأخير مع حالة فارغة، روابط سريعة.
- `routes/web.php`: أُضيف مسار `GET profile` فقط.
- `app/Views/layouts/header.php`: نص الرابط «تعديل الملف الشخصي» → «حسابي» مع `fa-user-circle` و`href="/profile"`.
- `app/Views/layouts/sidebar.php`: بطاقة المستخدم أصبحت رابطاً إلى `/profile` بصنف `sidebar-profile--active`، وأُضيف عنصر تنقل «حسابي».
- `public/css/sidebar.css`: تنسيق `.sidebar-profile--link` و`.sidebar-profile--active` بالهوية الذهبية نفسها.

### ملاحظة تشخيص أثناء العمل
- أول تشغيل UAT عرض الحساب المرتبط كـ«غير مرتبط» رغم أن الاستعلام المباشر أعاد `EMP-UAT-05`. السبب: استخدام المسند `:uid` مرتين في استعلام `getRecentActivity` (`a.user_id = :uid` و`a.entity_id = :uid`)، وهو ما يرفضه PDO بـ`SQLSTATE[HY093]: Invalid parameter number`؛ كان الاستثناء يُصطاد في المتحكم فيُفرغ `$employee` والبيانات الأخرى.
- أُصلح بفصل المسندات إلى `:uid_actor` و`:uid_entity` مع ربط القيمة نفسها لكل منهما. بعد الإصلاح ظهر الاسم والرقم الوظيفي والمسمى والقسم والفرع، واختفت رسالة الخطأ، وأصبح النشاط 5 أحداث مسموحة.
- سبب ثانٍ للالتباس أثناء الفحص: الجلسات المولّدة في عملية PHP واحدة تكررت في معرّفها؛ أُنشئت الجلسات في عمليات منفصلة لكل حساب قبل إعادة UAT.

### التحقق (UAT حيّ — CDP)
- `UP_GUEST`: زائر بلا جلسة → `/login` و`hasProfile=false`.
- `UP_UNLINKED_DESKTOP`: `dir=rtl`، `lang=ar`، `title=حسابي`، `username=uat_admin`، `email=uat_admin@example.com`، `emptyJob=true`، `empCode=false`، `activityItems=5`، `rawActions=false`، `ipLike=false`.
- `UP_UID_SPOOF`: `/profile?user_id=1&id=1` ما زال يعرض `uat_admin` — لا قبول لمعرّف من query.
- `UP_LINKED_DESKTOP`: `displayName=سلمان علي الحربي`، `username=uat_manager`، `empCode=true`، `empName=true`، `empPosition=true`، `empDept=true`، `empBranch=true`، `emptyJob=false`، `queryWarning=false`.
- `UP_INACTIVE`: جلسة بمعرّف وهمي → `/login` مع رسالة تحذير و`hasProfile=false`.
- `UP_LINKED_MOBILE` و`UP_UNLINKED_MOBILE` على 390×844: نفس النتائج مع `overflowX=0`؛ كذلك `overflowX=0` على 1440×1000.
- الروابط: عنصر الهيدر `حسابي → /profile`، بطاقة السايد بار `→ /profile`، عنصر تنقل واحد في السايد بار، والروابط السريعة `/dashboard` و`/notifications` و`/change-password`.
- القراءة فقط: `profileForms=0`، `editableInputs=0`، `editLinkText=false`، `UP_POST_REQUESTS=[]`، `UP_CONSOLE_ERRORS=[]`، و`UAT_EXIT=0`.
- اللقطات: `screenshots/profile_unlinked_desktop.png`، `profile_linked_desktop.png`، `profile_linked_mobile.png`، `profile_unlinked_mobile.png`.

### البصمات والاختبارات
- `php -l` ناجح للملفات الجديدة/المعدّلة الستة؛ `git diff --check` أعاد `0` مع تحذير LF/CRLF معروف في `public/css/sidebar.css` وملف السجل (كانا LF قبل التعديل ولم تُغيَّر نهايات أسطرهما).
- `tests/runner.php`: `EXIT=255`، وطابق خط الأساس فئةً فئة: `BulkEvaluationControllerTest 8/9`، `CD029CourseLinkingTest 2/3`، `CD037EvaluationLinkingTest 2/3`، `DescriptiveTemplatesTest 3/5`، وبقية الفئات كما هي. هذا تطابق مع خط الأساس لا نجاح جديد.
- بصمات DB: `users_count` متطابقة قبل/بعد (`4a44dc15…1dd5`). بصمات الصفوف مسجّلة في `db_hashes_before.txt` و`db_hashes_after.txt`؛ لم تُعتمد مقارنة بايتية لها لأن ملف `before` لم يدوّن شكل الاستعلام المستخدم، كذلك أضاف مشغّل الاختبارات 3 صفوف تدقيق جديدة (`USER_UPDATE`/`USER_LOGIN_SUCCESS` للمستخدم 6) أثناء إعادة التشغيل — وهي نفس سلوك خط الأساس، وليست من صفحة `/profile`. لم تُكتب أي صف UAT، ولم تُنفَّذ هجرة أو تحديث من كود المرحلة.
- لا مسارات POST جديدة: `grep` على `routes/web.php` يُظهر مسار `profile` ضمن مسارات `get` فقط.

### النسخ الاحتياطي والتراجع
`docs/CD-043/backups/2026-11-30_user_profile_page/` — نسخ `before` للملفات الخمسة المعدّلة والسجل، بصمات DB، `SHA256SUMS-before.txt`، ملفات `after`، ولقطات UAT داخل `screenshots/`.

**التراجع:** استعادة نسخ `before` للملفات الخمسة، وإزالة المسار من `routes/web.php`، وحذف الملفات الثلاثة الجديدة، ثم إزالة هذا القسم من السجل. لا يوجد تغيير DB يحتاج تراجعاً. لا commit ولا push لهذه المرحلة.

---

## 20) CHANGE-PASSWORD-POLICY-UX-V1.0 — لوحة سياسة احترافية وإظهار/إخفاء كلمات المرور

**التاريخ:** 2026-11-30 | **النطاق:** تحسين `GET/POST /change-password` فقط، دون مسارات جديدة أو هجرة DB أو تغيير في قواعد السياسة، ودون commit أو push.

### الهدف والنطاق
- عرض رسائل السياسة المعتمدة بصياغتها الموحّدة داخل لوحة مؤسسية منظّمة بدل سلسلة تنبيهات حمراء متفرقة، مع إبقاء مرجع المتطلبات ظاهراً قبل الإرسال.
- تمكين المستخدم من إظهار/إخفاء كلٍّ من `current_password` و`password` و`password_confirm` للتأكد مما أدخله، مع بقاء الحقول `type=password` افتراضياً وعدم إضافة أي حقل إلى النموذج.
- لا تُخزَّن أي كلمة مرور في الجلسة أو في الصفحة؛ تُخزَّن فقط نصوص أخطاء السياسة، وتُستهلك مرة واحدة.

### التغييرات
- `app/Core/Auth.php`: أضيف الثابتان `PASSWORD_POLICY_VARIETY_MESSAGE` و`PASSWORD_POLICY_COMMON_MESSAGE` كمرجع واحد للنصين المطلوبين، واستُخدما في `passwordPolicyRules()` و`validatePasswordPolicy()`؛ لم تتغير القواعد ولا الحدود (8 أحرف، 3 من 4، أعلى 100، نبذ آخر 3).
- `app/Controllers/AuthController.php`: مفتاح جلسة جديد `change_password_policy_errors` ينقل أخطاء `updatePassword()` إلى العرض ويُمسح عند كل محاولة جديدة وعند العرض؛ أُضيفت نسخة متوافقة في `Flash` بنوع `password-policy` لاختبارات البند 10 دون عرض مكرر.
- `app/Core/Flash.php`: نوع `password-policy` يُستبعد من `Flash::display()` لأن القالب يعرضه داخل لوحته المخصصة؛ بقية أنواع الرسائل لم تتغير.
- `app/Views/auth/change-password.php`: لوحة أخطاء `cp-policy-alert` بعنوان «كلمة المرور لا تستوفي السياسة المعتمدة» وقائمة رسائل، ولوحة إرشاد `cp-policy-guide` تعرض المتطلبات الأربعة، و3 أزرار `cp-password-toggle` تعمل بـ JavaScript خالص (DOMContentLoaded) مع `aria-label`/`aria-pressed` وتبديل الأيقونة `fa-eye`/`fa-eye-slash`.
- `public/css/style.css`: تنسيقات `.cp-*` خاصة بالصفحة، RTL، حالات التركيز، وقاعدة استعلام للهاتف؛ لا تغيير في تنسيقات عامة أخرى.
- لم يُعدَّل `routes/web.php` ولا `app/Models/User.php` ولا منطق `Audit`.

### التحقق (UAT حيّ عبر CDP)
- `CP_GUEST`: زائر → `/login` بلا بطاقة تغيير كلمة المرور.
- `CP_INITIAL`: `dir=rtl`، `lang=ar`، 3 حقول `type=password`، 3 أزرار تبديل، بلا لوحة أخطاء، وبلا حقول إضافية (`noExtraFields=true`)؛ `overflowX=0` عند 1440×1000.
- `CP_TOGGLES`: كل زر يبدّل `password` إلى `text` ثم يعيده، مع بقاء القيمة، وتحديث `aria-pressed` من `false` إلى `true` ثم `false`، وتغيير الأيقونة إلى `fa-eye-slash` ثم العودة.
- `CP_POLICY_BOTH`: إرسال `password` أعطى لوحة واحدة بعنوانها ورسالتين بالترتيب المطلوب: «يجب أن تتضمن كلمة المرور 3 من 4 أنواع على الأقل: حرف كبير، حرف صغير، رقم، رمز خاص.» ثم «هذه الكلمة من القائمة الشائعة (أعلى 100) وغير مسموحة.» — دون تنبيهات عامة مكررة.
- `CP_ONE_TIME`: إعادة تحميل `GET /change-password` أزال اللوحة (`alert=false`).
- `CP_WRONG_CURRENT` و`CP_MISMATCH`: رسائلهما الخاصة ظهرت كتنبيه عام، مع غياب لوحة السياسة القديمة (`alertVisible=false`) — أي لا تسرّب لحالات سابقة.
- `CP_POLICY_VARIETY` و`CP_POLICY_COMMON`: كل سبب على حدة أعطى رسالته فقط، دون رسائل زائدة.
- `CP_POLICY_MOBILE` على 390×844: اللوحة ظاهرة، `clientWidth=390`، `visualWidth=390`، و`overflowX=0`؛ لم تُنفَّذ حالة النجاح حتى لا يكتب النظام هاشاً جديداً.
- `CP_POST_REQUESTS`: ستة طلبات POST كلها إلى `/change-password` (حالات UAT الست) ولا شيء غيرها؛ `CP_CONSOLE_ERRORS=[]`.
- اللقطات: `screenshots/change_password_initial.png`، `change_password_policy_errors_desktop.png`، `change_password_policy_errors_mobile.png`.
- حساب UAT مؤقت بكلمة مرور معروفة أنشئ للاختبار فقط، ثم حُذف مع جلسته وصفوف `password_history` الخاصة به؛ `db_state_after.txt` يطابق `db_state_before.txt` في عدد المستخدمين وبصمتهم وبصمة التاريخ.

### البصمات والاختبارات
- `php -l` ناجح لـ `Auth.php` و`AuthController.php` و`Flash.php` و`change-password.php`؛ `node --check` ناجح لسكربت التبديل؛ `git diff --check` أعاد `0` مع تحذيري LF/CRLF المعروفين في ملف السجل و`public/css/sidebar.css`.
- `tests/runner.php`: `EXIT=255`، ومطابقة تامة لخط الأساس فئةً فئة: `BulkEvaluationControllerTest 8/9`، `CD029CourseLinkingTest 2/3`، `CD037EvaluationLinkingTest 2/3`، `DescriptiveTemplatesTest 3/5`، و`AuthTest 62/62`، وبقية الفئات كما هي. الانحدار المؤقت الذي ظهر عند نقل الرسائل إلى الجلسة فقط عولج بتوافق `Flash` دون إعادة التنبيهات المكررة.
- `git status`: التعديلات المحلية في الملفات الستة المذكورة أعلاه إضافةً إلى ملف السجل، بلا commit أو push، وHEAD لم يتحرك. (لم يُعدَّل `routes/web.php` في هذه المرحلة.)

### النسخ الاحتياطي والتراجع
`docs/CD-043/backups/2026-11-30_change_password_policy_ux/` — نسخ `before` للملفات الستة والسجل، `SHA256SUMS-before.txt`، بصمات DB قبل/بعد، `uat-stdout.txt`، `tests_runner_after.txt`، ولقطات UAT داخل `screenshots/`.

**التراجع:** استعادة نسخ `before` للملفات الستة وإزالة هذا القسم من السجل. لا يوجد تغيير DB يحتاج تراجعاً. لا commit ولا push لهذه المرحلة.

---

## 21) CHANGE-PASSWORD-INPUT-OVERLAP-V1.0 — إصلاح تداخل النص مع أيقونة الحقل بعد الإظهار

**التاريخ:** 2026-12-01 | **النطاق:** `GET/POST /change-password` عرضاً فقط؛ لا تغيير في منطق التحقق أو قاعدة البيانات، ولا commit/push.

### المشكلة والسبب الجذري
- عند إظهار كلمة المرور يتحول الحقل إلى `type="text"`، فتنطبق قاعدة `.form-group input[type="text"] { padding: 12px 15px; }` (style.css:562) المتأخرة، فتُعيد `padding-right` إلى `15px` بدل `40px`.
- قاعدة `.login-form .cp-password-field input[type="text"]` كانت تضبط `padding-left` فقط، فبقيت الجهة اليمنى مكشوفة تحت الأيقونة `right:15px`.
- القياس الحقيقي قبل الإصلاح: `padding-right=15px`، والمسافة بين النص والأيقونة `-13px` إلى `-15px`؛ أي تداخل فعلي في الحقول الثلاثة بعد الإظهار.

### التعديلات
- `public/css/style.css`: قاعدة حقول كلمة المرور صارت تضبط الجهتين بخصائص منطقية `padding-inline-start: 48px; padding-inline-end: 48px;` لتحمي الأيقونة الزخرفية وزر الإظهار معاً، وتتغلب على قاعدة `.form-group` لارتفاع خصوصيتها.
- `public/css/style.css`: إخفاء عناصر الكشف/المسح الأصلية في المتصفح لتفادي تداخل أيقونات إضافية: `.cp-password-field input::-ms-reveal, .cp-password-field input::-ms-clear { display: none; }`.
- `app/Views/layouts/header.php`: رفع إصدار `style.css` من `v=2.6` إلى `v=2.7` لكسر الكاش.
- لم يُعدَّل PHP/JS الخاص بالصفحة أو منطق السياسة.

### التحقق (قياس حيّ عبر CDP)
- قبل: password → `padding-right=40px` وفجوة 10–12px؛ text → `padding-right=15px` وفجوة `-13px`/`-15px` (تداخل 13–15px).
- بعد: الحالتان `padding-left=48px` و`padding-right=48px`؛ الفجوة من الأيقونة 18–20px ومن زر الإظهار 10px؛ `overlapStart=0` و`overlapEnd=0` لكل الحقول الثلاثة.
- المقاسان 1440×1000 و390×844: `overflowX=0`، و`CP_CONSOLE_ERRORS=[]`.
- UAT: 3 أزرار تبديل تعمل ذهاباً وإياباً مع `aria-label`/`aria-pressed` وتغيير `fa-eye`/`fa-eye-slash`، و`paddingRight` يبقى 48px في حالتي `password` و`text`.
- لوحة المتطلبات ورسائل السياسة ونصوصها الأربعة سليمة كما هي، وبلا حقول إضافية (فقط `_token` المخفي + 3 حقول كلمة مرور).
- لقطات: `before_desktop_revealed.png`، `before_mobile_revealed.png`، `after_desktop_revealed.png`، `after_mobile_revealed.png` مع `measurements_before.json` و`measurements_after.json` و`uat_after.json`.

### البصمات والاختبارات
- `php -l` لـ `header.php`: ناجح. `git diff --check`: `0`.
- `tests/runner.php`: `EXIT=255`، مطابقة تامة لخط الأساس (`BulkEvaluationControllerTest 8/9`، `CD029CourseLinkingTest 2/3`، `CD037EvaluationLinkingTest 2/3`، `DescriptiveTemplatesTest 3/5`، `AuthTest 62/62`).
- حساب UAT المؤقت حُذف مع جلسته، و`db_state_after.txt` يطابق `db_state_before.txt` تماماً (users 10 / hash 5536baa948a9، password_history 1 / 1303cb29dfef، audit_logs 829، بلا صفوف UAT).

### النسخ الاحتياطي والتراجع
`docs/CD-043/backups/2026-12-01_change_password_input_overlap/` — `public_css_style.css.before/after`، `app_Views_layouts_header.php.before/after`، بصمات DB قبل/بعد، القياسات، UAT، الاختبارات، ولقطات قبل/بعد.

**التراجع:** استعادة `public_css_style.css.before` و`app_Views_layouts_header.php.before` وإزالة هذا القسم. لا تغيير DB. لا commit ولا push.

---

## 22) CHANGE-PASSWORD-ALERTS-UNIFICATION-V1.0 — توحيد تنبيهَي «كلمة المرور الحالية» و«تأكيد كلمة المرور» مع لوحة السياسة

**التاريخ:** 2026-12-01 | **النطاق:** `GET/POST /change-password` عرضاً فقط؛ لا تغيير في منطق التحقق أو قاعدة البيانات، ولا commit/push.

### المشكلة
- رسالتا «كلمة المرور الحالية غير صحيحة.» و«تأكيد كلمة المرور الجديدة غير مطابق.» كانتا تُعرضان كتنبيه عام واحد أعلى الصفحة (`Flash` بنوع `danger` → `.alert-message danger`)، بلا عنوان ولا وصف ولا قائمة نقاط، فكانتا مختلفتين بصرياً وهيكلياً عن لوحة «كلمة المرور لا تستوفي السياسة المعتمدة».

### التعديلات
- `app/Controllers/AuthController.php`:
  - ثابت جلسة جديد `PASSWORD_FORM_ERRORS_KEY = 'change_password_form_errors'` يخزّن `title` + `points` (نص فقط، بلا كلمات مرور).
  - عند كلمة المرور الحالية الخاطئة أو عدم تطابق التأكيد: تُخزَّن بنية اللوحة في الجلسة، مع إبقاء `Flash::set(...)` للتوافق مع الاختبارات لكن بنوع `password-policy` السياقي الذي يتخطاه الهيدر فلا يظهر تنبيه عام مكرر.
  - `showChangePassword()` يستهلك `formAlert` مرة واحدة ويمرّره للقالب.
  - كل محاولة جديدة تمسح مفتاحَي أخطاء السياسة والنموذج معاً.
- `app/Views/auth/change-password.php`:
  - عرض `formAlert` داخل نفس بنية `.cp-policy-alert`: أيقونة، عنوان مخصّص، وصف «يرجى تصحيح النقاط التالية قبل المتابعة:»، وقائمة نقطة تصحيح واحدة.
  - إزالة كتلة `$error` القديمة (`alert-message error`) غير المستخدمة.
- لا تغيير في CSS أو JS أو `Auth::validatePasswordPolicy()` أو منطق رفض آخر 3 كلمات.

### النصوص المعروضة بعد التوحيد
- كلمة المرور الحالية: العنوان «كلمة المرور الحالية غير صحيحة» + النقطة «أعد إدخال كلمة المرور الحالية الصحيحة ثم أعد المحاولة.»
- عدم التطابق: العنوان «تأكيد كلمة المرور الجديدة غير مطابق» + النقطة «أدخل كلمة المرور الجديدة نفسها في حقلَي «كلمة المرور الجديدة» و«تأكيد كلمة المرور الجديدة».»

### التحقق (قياس حيّ عبر CDP)
- **قبل:** `.alert-message danger` فقط، `panels=0`، `genericAlerts=1`، بلا عنوان/وصف/قائمة.
- **بعد:** لوحة `.cp-policy-alert` واحدة لكل حالة، `genericAlerts=[]`، عنوان ووصف ونقطة واحدة، وأيقونة `fa-exclamation-triangle` في الرأس و`fa-exclamation-circle` في النقطة.
- إعادة تحميل `GET /change-password`: `panels=0` و`generic=0` — استهلاك مرة واحدة، بلا تسرّب بين الحالات.
- المقاسان 1440×1000 و390×844: `overflowX=0`، و`consoleErrors=[]`، ولوحة الإرشاد باقية (`guidePresent=true`).
- مسار السياسة لم يتغير، و`AuthTest` 62/62 ناجح.

### البصمات والاختبارات
- `php -l` للملفين: ناجح. `git diff --check`: `0`.
- `tests/runner.php`: `EXIT=255`، مطابقة تامة لخط الأساس (`BulkEvaluationControllerTest 8/9`، `CD029CourseLinkingTest 2/3`، `CD037EvaluationLinkingTest 2/3`، `DescriptiveTemplatesTest 3/5`، `AuthTest 62/62`).
- لالتقاط «قبل» أُعيدت النسخة السابقة مؤقتاً ثم استُرجعت النسخة الحالية ببصمة SHA-256 مطابقة (`Controller 44e008df…`، `View 618d158a…`).
- حساب UAT المؤقت حُذف مع جلسته، والبصمة بعد التنظيف مطابقة تماماً لخط الأساس: users 10 / hash 5536baa948a9، password_history 1 / 1303cb29dfef، audit_logs 829، بلا صفوف UAT.

### النسخ الاحتياطي والتراجع
`docs/CD-043/backups/2026-12-01_change_password_alerts_unify/` — `app_Controllers_AuthController.php.before/after`، `app_Views_auth_change-password.php.before/after`، `fix_AuthController.diff`، `fix_change-password-view.diff`، قياسات قبل/بعد، UAT/الاختبارات، بصمات DB، `comparison.html`، ولقطات قبل/بعد لسطح المكتب والهاتف.

**التراجع:** استعادة `app_Controllers_AuthController.php.before` و`app_Views_auth_change-password.php.before` وإزالة هذا القسم. لا تغيير DB. لا commit ولا push.

---

## 23) SIDEBAR-PROFILE-UNDER-ROLES-V1.0 — نقل رابط «حسابي» أسفل «الأدوار» بنفس المستوى

**التاريخ:** 2026-12-01 | **النطاق:** `app/Views/layouts/sidebar.php` فقط؛ لا تغيير في الصفحة أو المسار أو المنطق أو قاعدة البيانات، ولا commit/push.

### التغيير
- حُذف عنصر «حسابي» من أعلى قائمة التنقل (بعد «لوحة التحكم») وأُضيف مباشرةً أسفل عنصر «الأدوار» داخل قائمة «الإدارة والنظام»، بنفس المستوى والصنف `sidebar-link` — أي ليس عنصراً فرعياً داخل «الأدوار».
- أُضيف `$__isActive('/profile')` إلى شرط فتح قسم «الإدارة والنظام» تلقائياً، ليظهر الرابط النشط عند زيارة `/profile`.
- بطاقة المستخدم العلوية (الصورة/الاسم/الدور) بقيت كما هي وتبقى رابطاً إلى `/profile` ومُحدَّدة عند زيارته، وتظل متاحة لكل المستخدمين المسجّلين حتى لو لم تظهر لهم قائمة «الإدارة والنظام».

### التحقق
- `php -l sidebar.php`: ناجح، و`git diff --check`: `0`، وبلا تغيير في CSS/JS.
- تصيير الشريط بجلسة مدير حقيقية (قراءة فقط من DB) لمسار `/profile` أثبت:
  - ترتيب العناصر داخل «الإدارة والنظام»: «المستخدمون» ← «الأدوار» ← «حسابي».
  - «حسابي» أصبح `sidebar-link active`، والقسم `sidebar-category open`، وبطاقة المستخدم العلوية `sidebar-profile--active`.
  - لم يبقَ لعنصر «حسابي» أي موضع آخر في قائمة التنقل (فقط بطاقة المستخدم العلوية).
- رابط «حسابي» في القائمة الجديدة يظهر لمن يملك رؤية قسم «الإدارة والنظام» (Admin أو صلاحيات النظام/الأدوار)؛ بقية المستخدمين يصلون إلى `/profile` عبر بطاقة المستخدم العلوية.

### النسخ الاحتياطي والتراجع
`docs/CD-043/backups/2026-12-01_sidebar_profile_under_roles/` — `app_Views_layouts_sidebar.php.before/after` و`fix_sidebar_profile_order.diff`.

**التراجع:** استعادة `app_Views_layouts_sidebar.php.before` وإزالة هذا القسم. لا تغيير DB. لا commit ولا push.
