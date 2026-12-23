<div dir="rtl">

# دليل التثبيت (INSTALL)

> **الحزمة:** `employee-evaluation-v1.0.zip` — نظام تقييم أداء الموظفين
> **الإصدار:** v1.0 (مُوسَّم في Git — `release/v1.0`)
> **البيئة المرجعية:** PHP 8.2.12 · MariaDB 10.4.32 · Apache 2.4.58 — راجع [ENVIRONMENT.md](ENVIRONMENT.md)

---

## 1) المتطلبات

- **PHP 8.2+** مع الإضافات: `pdo_mysql, mbstring, zip, gd, xml, dom, openssl, fileinfo, curl, intl, json`.
- **MySQL 8+ أو MariaDB 10.4+** بترميز `utf8mb4`.
- **Apache 2.4+** مع `mod_rewrite` و`mod_authz_core` (أو Nginx مع ما يعادلها).
- لا حاجة إلى Composer أو إنترنت: الاعتماديات (`vendor/`) مضمّنة في الحزمة.

---

## 2) محتويات الحزمة

```
employee-evaluation/
├── app/            # كود التطبيق (MVC)
├── config/         # الإعدادات (database.php غير مضمّن — انسخه من القالب)
├── database/       # ملفات SQL الجاهزة للتثبيت (schema/seed/demo)
├── docs/           # التوثيق التقني وتقارير المشروع
├── public/         # نقطة الدخول + الأصول + معالج التثبيت setup.php
├── routes/         # تعريف المسارات
├── setup/          # ملفات التثبيت النظيف (install_schema / install_seeds)
├── tests/          # مجموعة الاختبارات
├── vendor/         # اعتماديات Composer (مضمّنة — لا تحتاج composer install)
├── .htaccess       # يعيد التوجيه إلى public/index.php
├── INSTALL.md      # هذا الملف
├── README.md
├── DEVELOPER_GUIDE.md
└── ENVIRONMENT.md
```

---

## 3) التثبيت — اختر أحد المسارين

### المسار (أ) — معالج الويب (الأسهل والموصى به)

1. فكّ الحزمة إلى مجلد الويب، مثلاً:
   `C:\xampp\htdocs\employee-evaluation` (أو `/var/www/html/employee-evaluation`).
2. أنشئ قاعدة بيانات **فارغة** باسم تختاره (مثلاً `employee_evaluation`) بترميز `utf8mb4`.
3. تأكد أن **DocumentRoot يشير إلى جذر الحزمة** (وليس `public/`).
4. افتح المتصفح على:
   `http://localhost/employee-evaluation/public/setup.php`
5. أدخل بيانات الاتصال بقاعدة البيانات.
6. أنشئ حساب المدير الأول وفق سياسة كلمة المرور.
7. بعد النجاح يُنشأ `config/installed.lock` ويُمنع تشغيل المعالج مرة أخرى.

> المعالج يطبّق `setup/install_schema.sql` (البنية) و`setup/install_seeds.sql`
> (الأدوار/الصلاحيات/سلالم التقدير) تلقائياً. لا يلمس قاعدة موجودة فيها جداول.

### المسار (ب) — استيراد SQL يدوي (لبيانات تجريبية جاهزة)

من سطر الأوامر (مندوب):

```bash
mysql -u root -p -e "CREATE DATABASE employee_evaluation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p employee_evaluation < database/schema_only_v1.0.sql
mysql -u root -p employee_evaluation < database/seed_data_v1.0.sql
mysql -u root -p employee_evaluation < database/demo_data_v1.0.sql   # اختياري: بيانات تجريبية مجهّلة
```

أو عبر phpMyAdmin: أنشئ القاعدة ثم استورد الملفات الثلاثة بالترتيب.

- `schema_only_v1.0.sql` — البنية فقط (جداول/مفاتيح/Triggers/Routines).
- `seed_data_v1.0.sql` — البيانات النظامية (أدوار، صلاحيات، سلالم تقدير، إعدادات، فروع، أقسام، مناصب، كتالوج تدريب).
- `demo_data_v1.0.sql` — بيانات تجريبية **مجهّلة** (فرع + أقسام + مناصب + موظفون + حسابات تجريبية: `demo_admin`، `demo_hr`، `sysadmin`) ليعمل النظام فوراً.

---

## 4) إعداد ملف قاعدة البيانات

- **مسار (أ):** المعالج يكتب `config/database.php` تلقائياً — لا تفعل شيئاً.
- **مسار (ب):** انسخ القالب وعدّله:

```bash
copy config\database.example.php config\database.php    # Windows
cp    config/database.example.php  config/database.php    # Linux/Mac
```

ثم حرّر `config/database.php`:

```php
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', 'كلمة_المرور');
define('DB_NAME', 'employee_evaluation');
define('DB_CHARSET', 'utf8mb4');
```

> `config/database.php` غير مضمّن في Git — احتفظ به محلياً ولا ترفعه.

---

## 5) الصلاحيات على المجلدات

يحتاج التطبيق الكتابة في:

- `storage/` (السجلات، الكاش، النسخ الاحتياطي)
- `config/` (كتابة `database.php` و`installed.lock` — وقت التثبيت فقط)
- `public/uploads/` (إن وُجدت مرفقات)

Linux:

```bash
chmod -R 775 storage config public/uploads 2>/dev/null || true
chown -R www-data:www-data storage config public/uploads 2>/dev/null || true
```

Windows (XAMPP): لا حاجة عادةً؛ تأكد أن Apache يملك صلاحية الكتابة.

---

## 6) التحقق السريع

1. افتح `http://localhost/employee-evaluation/login`.
2. سجّل الدخول بالحساب الذي أنشأته (أو الحساب التجريبي — راجع `CREDENTIALS.txt`).
3. افحص: لوحة التحكم → منشئ القوالب → إضافة موظف → إنشاء تقييم → استيراد Excel → تقرير.

**فحص آلي (اختياري):**

```bash
C:\xampp\php\php.exe tests\runner.php
```

> النتيجة المتوقعة على هذه الحزمة: `EXIT=255` مع **نفس ثلاث مجموعات الفشل المعروفة فقط**
> (`BulkEvaluationControllerTest`, `CD029CourseLinkingTest`, `CD037EvaluationLinkingTest`)
> — موثّقة في `docs/CD-043/TECHNICAL_DEBT.md`، وليست عيباً في التثبيت.

---

## 7) استكشاف الأخطاء

| العرض | السبب المحتمل | الحل |
|---|---|---|
| 404 على كل الصفحات | `mod_rewrite` معطّل أو DocumentRoot خاطئ | فعّل `mod_rewrite` واجعل الجذر = جذر الحزمة |
| خطأ اتصال قاعدة البيانات | `config/database.php` مفقود/خاطئ | راجع القسم 4 |
| صفحة بيضاء | إضافة PHP ناقصة | راجع [ENVIRONMENT.md](ENVIRONMENT.md) |
| فشل فتح ملفات Excel | `zip`/`gd` غير مفعّلة | فعّلها في `php.ini` وأعد تشغيل Apache |
| المعالج يقول القاعدة غير فارغة | تثبيت سابق | استخدم قاعدة جديدة أو المسار (ب) |

---

## 8) بيانات الدخول

تُسلَّم بيانات الحسابات التجريبية الثلاثة (`demo_admin` — Admin، `demo_hr` — HR، `sysadmin` — Admin)
في ملف **`CREDENTIALS.txt` منفصل** (خارج الحزمة وخارج Git، عبر قناة آمنة).
**غيّر كلمة المرور فور أول دخول** — جميع الحسابات التجريبية مضبوطة على `must_change_password=1`.

</div>

---

## سياسة الترميز والنسخ الاحتياطي (UTF-8 / utf8mb4) — إلزامية

> تمت إضافة هذا القسم كضابط وقائي بعد حادث تلوث الترميز (2026-12-23).

- **ترميز قاعدة البيانات:** `utf8mb4` / `utf8mb4_unicode_ci`.
- **تصدير قاعدة البيانات (mysqldump) — الأمر المعتمد فقط:**
  - `cmd /c "C:\xampp\mysql\bin\mysqldump.exe --default-character-set=utf8mb4 --result-file=<file>.sql -u <user> <db>"`
- **استيراد قاعدة البيانات — الأمر المعتمد فقط:**
  - `cmd /c "C:\xampp\mysql\bin\mysql.exe --default-character-set=utf8mb4 -u <user> <db> < <file>.sql"`
- **ممنوع منعًا باتًا:**
  - استخدام PowerShell `>` أو `Out-File` لتصدير/استيراد SQL.
  - استخدام `Get-Content | mysql`.
  - أي تحويل يدوي `UTF-16LE ↔ UTF-8` على ملفات SQL.
- **مرجع النسخة النظيفة:** `C:\archive\db_dumps_20261219\employee_evaluation_new_policy_20261219.sql` (SHA256 مسجل في سجلات الإصدار/الحادث).
