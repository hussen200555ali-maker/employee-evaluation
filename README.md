<div dir="rtl">

# نظام تقييم أداء الموظفين (aljabri)

[![CI](https://github.com/hussen200555ali-maker/employee-evaluation/actions/workflows/ci.yml/badge.svg)](https://github.com/hussen200555ali-maker/employee-evaluation/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8%2B%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)
![Architecture](https://img.shields.io/badge/Architecture-MVC-green)

نظام ويب متكامل لإدارة وتقييم أداء الموظفين، مبني بـ **PHP (MVC بدون إطار)** وقاعدة بيانات **MySQL/MariaDB**، ويدعم واجهة عربية (RTL). يوفّر إدارة الموظفين والدورات التدريبية، وبناء نماذج تقييم ديناميكية، وتنفيذ التقييم الفردي والجماعي، مع تقارير ولوحات مؤشرات وتصدير PDF/Excel وصلاحيات وصول مبنية على الأدوار (RBAC).

</div>

---

## فكرة النظام
يهدف النظام إلى توحيد عملية تقييم أداء الموظفين داخل جهة العمل: تعريف الموظفين والهيكل التنظيمي (إدارات/مديرين)، إنشاء دورات/برامج تقييم، تصميم نماذج تقييم مرنة بمحاور وأوزان، ثم جمع الدرجات وإصدار تقارير دقيقة قابلة للطباعة والمشاركة.

## أهم المميزات
- **نماذج تقييم ديناميكية (Form Builder):** إنشاء قوالب تقييم بمحاور ومعايير وأوزان قابلة للتخصيص.
- **إدارة الدورات:** إنشاء دورات تقييم وربطها بالموظفين والمقيّمين والنماذج المناسبة.
- **تقييم فردي وجماعي:** إدخال التقييمات للموظف (ذاتي/مدير/أقران/...) مع دعم التقييم الجماعي (Bulk).
- **تقارير ولوحات مؤشرات:** تقارير أداء للموظف وللدورات ولوحة مؤشرات ورسوم بيانية.
- **تصدير واستيراد:** تصدير تقارير/بيانات إلى **Excel** و**PDF** واستيراد بيانات من Excel.
- **صلاحيات وأمان (RBAC):** أدوار وصلاحيات ونطاق وصول (مثل المدير على مرؤوسيه)، جلسات آمنة، حماية CSRF، وتدقيق (Audit Log).
- **إشعارات وسجلات:** تنبيهات داخل النظام وسجل للعمليات الحساسة.
- **وحدات إضافية:** برامج تدريب وورش عمل، نسخ احتياطي، وإعدادات نظام.

## التقنيات المستخدمة
- **اللغة/الخلفية:** PHP 8.2 (نمط MVC مخصص، PSR-4 عبر Composer، `App\` → `app/`).
- **قاعدة البيانات:** MySQL 8+ / MariaDB (utf8mb4) عبر PDO (Prepared Statements).
- **الواجهة:** PHP Views + HTML/CSS/JS (RTL/عربي) و Chart.js.
- **خادم الويب:** Apache 2.4+ مع `mod_rewrite` (مناسب لـ XAMPP).
- **مكتبات Composer:** PhpSpreadsheet (Excel)، Dompdf / TCPDF / mPDF (PDF)، PHPWord، Ar-PHP.
- **الاختبارات:** PHPUnit (dev) + مشغّل اختبارات خفيف مدمج (`php tests/runner.php`).

## هيكل المشروع (مختصر)
```text
app/            # منطق التطبيق (MVC): Controllers, Models, Views, Core, Services
config/         # الإعدادات (config.php) + مثال إعداد قاعدة البيانات
database/       # ملفات SQL (schema/seed/demo) والترحيلات migrations/
public/         # نقطة الدخول (index.php) والأصول (css/js/images) و setup.php
routes/         # تعريف المسارات web.php
tests/          # اختبارات (runner مخصص + حالات اختبار)
storage/        # السجلات والملفات المولدة والنسخ الاحتياطية
docs/           # توثيق وصور
```

## التشغيل محليًا (XAMPP)
### المتطلبات
- PHP 8.2+ مع الإضافات: `pdo_mysql, mbstring, zip, gd, xml, dom, openssl, fileinfo, curl, intl`
- MySQL 8+ / MariaDB 10.4+
- Apache 2.4+ مع تفعيل `mod_rewrite`
- Composer (اختياري إذا كان مجلد `vendor/` موجودًا ضمن حزمة الإصدار)

> مرجعان مفصلان: [INSTALL.md](INSTALL.md) و [ENVIRONMENT.md](ENVIRONMENT.md).

### الخطوات
1. **انسخ المشروع** إلى مجلد خادم الويب:
   - `C:\xampp\htdocs\employee-evaluation`
2. **جهّز الإعدادات:**
   ```bash
   copy config\database.example.php config\database.php
   ```
   ثم عدّل بيانات الاتصال بقاعدة البيانات داخل `config/database.php` (لا ترفع هذا الملف إلى Git).
3. **ثبّت الاعتمادات (إن لزم):**
   ```bash
   composer install
   ```
4. **أنشئ قاعدة البيانات واستورد البيانات:**
   ```sql
   CREATE DATABASE employee_evaluation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   ثم استورد بالترتيب:
   - `database/schema_only_v1.0.sql` (البنية)
   - `database/seed_data_v1.0.sql` (البيانات الأساسية/الصلاحيات)
   - `database/demo_data_v1.0.sql` (اختياري: بيانات تجريبية)

   (يمكن أيضًا استخدام معالج الإعداد: `http://localhost/employee-evaluation/public/setup.php` — راجع [INSTALL.md](INSTALL.md)).
5. **شغّل التطبيق:**
   - افتح: `http://localhost/employee-evaluation/login`

## تشغيل الاختبارات
```bash
php tests/runner.php
```
- يعمل المشغّل بدون إطار خارجي. الاختبارات التي تحتاج قاعدة بيانات تُتخطى تلقائيًا (SKIP) عند عدم توفر اتصال DB، لذلك يمكن تشغيل فحص أساسي سريع محليًا وفي CI.

## التوثيق
- [INSTALL.md](INSTALL.md) — التثبيت والإعداد
- [INSTALL_VERIFICATION.md](INSTALL_VERIFICATION.md) — التحقق من التثبيت (حزمة v1.0)
- [ENVIRONMENT.md](ENVIRONMENT.md) — بيئة التشغيل
- [DEVELOPER_GUIDE.md](DEVELOPER_GUIDE.md) — دليل المطوّر
- [CHANGELOG.md](CHANGELOG.md) — سجل التغييرات
- [database/README.md](database/README.md) — ملفات قاعدة البيانات

> ملاحظة v1.0: حزمة الإصدار تتضمن مجلد `vendor/` وملفات SQL جاهزة؛ راجع `INSTALL.md` و`INSTALL_VERIFICATION.md` للتثبيت دون إنترنت.

## لقطات شاشة
| | |
| :---: | :---: |
| ![لقطة 1](docs/images/1.png) | ![لقطة 2](docs/images/2.png) |
| ![لقطة 3](docs/images/3.png) | ![لقطة 4](docs/images/4.png) |
| ![لقطة 5](docs/images/5.png) | ![لقطة 7](docs/images/7.png) |

## الترخيص
هذا المشروع مرخّص بموجب رخصة [MIT](LICENSE).
