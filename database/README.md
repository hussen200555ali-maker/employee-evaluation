<div dir="rtl">

# ملفات قاعدة البيانات (database/)

هذا المجلد يضم ملفات SQL جاهزة لتثبيت النظام **v1.0** يدوياً (المسار ب في [INSTALL.md](../INSTALL.md)).

| الملف | المحتوى | متى تستخدمه |
|---|---|---|
| `schema_only_v1.0.sql` | البنية فقط: كل الجداول والمفاتيح والـ Triggers والـ Routines. **بلا بيانات.** | تثبيت نظيف ثم إدخال بياناتك بنفسك. |
| `seed_data_v1.0.sql` | البيانات النظامية: أدوار، صلاحيات، `role_permissions`، سلالم تقدير، إعدادات، فروع، أقسام، مناصب، كتالوج تدريب. **بلا مستخدمين/موظفين/تقييمات.** | بعد `schema_only` لتهيئة النظام. |
| `demo_data_v1.0.sql` | بيانات تجريبية **مجهّلة**: فرع + أقسام + مناصب + موظفون بأسماء وهمية + حسابات تجريبية (`demo_admin`، `demo_hr`، `sysadmin`). | بعد `seed_data` لتجربة النظام فوراً. |

## ترتيب الاستيراد

```bash
mysql -u root -p -e "CREATE DATABASE employee_evaluation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p employee_evaluation < schema_only_v1.0.sql
mysql -u root -p employee_evaluation < seed_data_v1.0.sql
mysql -u root -p employee_evaluation < demo_data_v1.0.sql
```

## ملاحظات

- **لا PII حقيقي:** `demo_data` يستخدم أسماء وهمية وحسابات تجريبية فقط. البيانات الحقيقية لبيئة UAT **غير مضمّنة**.
- حسابات Demo الثلاثة: `demo_admin` (Admin)، `demo_hr` (HR)، `sysadmin` (Admin) — بيانات الدخول في `CREDENTIALS.txt` (منفصل، خارج Git). **غيّر كلمة المرور فور أول دخول.**
- `migrations/` تحتوي ترحيلات SQL موثّقة تُطبَّق على نسخ مطوّرة.
- بديل أسهل: معالج الويب `public/setup.php` يطبّق البنية + Seeds تلقائياً (المسار أ).

</div>
