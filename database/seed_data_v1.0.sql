-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: employee_evaluation_uat
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Admin','مدير النظام - له كافة الصلاحيات',1),(2,'HR','مسؤول الموارد البشرية - يدير الموظفين والتقييمات',1),(3,'Manager','مدير - يقيم موظفيه ويطلع على تقارير فريقه',1),(4,'Staff','موظف عادي - يطلع على تقييماته فقط',1);
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'users.view','عرض قائمة المستخدمين','المستخدمين والأدوار'),(2,'users.create','إنشاء مستخدم جديد','المستخدمين والأدوار'),(3,'users.edit','تعديل بيانات المستخدم','المستخدمين والأدوار'),(4,'users.delete','حذف مستخدم','المستخدمين والأدوار'),(5,'roles.manage','إدارة الأدوار والصلاحيات','المستخدمين والأدوار'),(6,'evaluations.create','بدء تقييم جديد','التقييمات'),(7,'evaluations.fill','تعبئة التقييمات الموجهة له','التقييمات'),(8,'evaluations.review','مراجعة واعتماد التقييمات','التقييمات'),(9,'reports.view.all','عرض جميع التقارير','التقارير'),(10,'reports.view.team','عرض تقارير الفريق فقط','التقارير'),(11,'templates.manage','إدارة قوالب التقييم','القوالب'),(12,'settings.manage','إدارة إعدادات النظام','الإعدادات'),(13,'branches.view','عرض قائمة الفروع','الهيكل التنظيمي'),(14,'branches.manage','إدارة الفروع (إضافة/تعديل/حذف)','الهيكل التنظيمي'),(15,'departments.view','عرض قائمة الأقسام','الهيكل التنظيمي'),(16,'departments.manage','إدارة الأقسام (إضافة/تعديل/حذف)','الهيكل التنظيمي'),(17,'employees.view','عرض قائمة الموظفين','الموظفين'),(18,'employees.create','إضافة موظف جديد','الموظفين'),(19,'employees.edit','تعديل بيانات موظف','الموظفين'),(20,'employees.delete','حذف موظف','الموظفين'),(21,'training.view','عرض الدورات التدريبية وورش العمل','التدريب'),(22,'training.manage','إدارة (إضافة/تعديل/حذف) الدورات وورش العمل','التدريب'),(23,'positions.manage','إدارة المناصب الوظيفية (إضافة/تعديل/حذف)','الهيكل التنظيمي'),(24,'units.view','عرض الوحدات','الوحدات'),(25,'units.create','إنشاء تقييم وحدة','الوحدات'),(26,'units.fill','تعبئة تقييم وحدة','الوحدات'),(27,'units.review','مراجعة واعتماد وحدة','الوحدات'),(28,'units.manage','إدارة قوالب الوحدات','الوحدات'),(29,'courses.manage','إدارة قوالب الدورات','التدريب'),(30,'workshops.manage','إدارة قوالب الورش','التدريب'),(31,'admin_reports.view','عرض التقارير الإدارية','تقييم إداري'),(32,'admin_reports.create','إنشاء تقارير إدارية','تقييم إداري'),(33,'admin_reports.edit','تعديل تقارير إدارية','تقييم إداري'),(34,'admin_reports.approve','اعتماد تقارير إدارية','تقييم إداري'),(35,'admin_reports.archive','أرشيف التقارير الإدارية','تقييم إداري'),(36,'admin_templates.manage','إدارة قوالب التقييم الإداري','تقييم إداري'),(39,'evaluations.view.team','عرض تقييمات الفريق','التقييمات'),(40,'evaluations.create.team','إنشاء تقييمات لفريق العمل','التقييمات'),(41,'grading_scales.manage','إدارة سلم التقديرات','الإعدادات'),(42,'employees.profile','View employee profile and evaluation history','Employees'),(43,'reports.generate','إصدار تقارير رسمية للموظفين','التقارير'),(44,'evaluations.delete','حذف التقييمات','التقييمات'),(45,'evaluations.edit','تعديل التقييمات (إعادة فتح المسودات)','التقييمات'),(46,'training.evaluate','تقييم الدورات والورش','التدريب'),(47,'backup.manage','إدارة النسخ الاحتياطي','النسخ الاحتياطي'),(48,'branches.create','إنشاء الفروع','الهيكل التنظيمي'),(49,'branches.edit','تعديل الفروع','الهيكل التنظيمي'),(50,'branches.delete','حذف الفروع','الهيكل التنظيمي'),(51,'departments.create','إنشاء الأقسام','الهيكل التنظيمي'),(52,'departments.edit','تعديل الأقسام','الهيكل التنظيمي'),(53,'departments.delete','حذف الأقسام','الهيكل التنظيمي'),(54,'evaluations.export','تصدير قوالب ونتائج التقييمات عبر Excel','التقييمات');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `branches`
--

LOCK TABLES `branches` WRITE;
/*!40000 ALTER TABLE `branches` DISABLE KEYS */;
INSERT INTO `branches` VALUES (1,'الفرع الرئيسي - الرياض','الرياض',NULL,'2026-08-24 00:29:48','2026-11-03 20:58:48'),(2,'فرع جدة','جدة',NULL,'2026-08-24 00:29:48','2026-11-03 20:58:48'),(3,'فرع الدمام','الدمام',NULL,'2026-08-24 00:29:48','2026-11-03 20:58:48'),(4,'فرع الدرعية','الدرعية - الشارع الرئيسي',NULL,'2026-11-29 21:39:51','2026-11-29 21:39:51');
/*!40000 ALTER TABLE `branches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES (1,'الإدارة العليا',1,'2026-08-24 00:29:48','2026-08-24 00:29:48'),(2,'تقنية المعلومات',1,'2026-08-24 00:29:48','2026-08-24 00:29:48'),(3,'الموارد البشرية',1,'2026-08-24 00:29:48','2026-08-24 00:29:48'),(4,'المالية',1,'2026-08-24 00:29:48','2026-08-24 00:29:48'),(5,'المبيعات',1,'2026-08-24 00:29:48','2026-11-03 20:58:48'),(6,'العمليات',3,'2026-08-24 00:29:48','2026-08-24 00:29:48'),(7,'التسويق',2,'2026-08-24 00:29:48','2026-08-24 00:29:48'),(8,'المبيعات',4,'2026-11-29 21:40:19','2026-11-29 21:40:19');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `positions`
--

LOCK TABLES `positions` WRITE;
/*!40000 ALTER TABLE `positions` DISABLE KEYS */;
INSERT INTO `positions` VALUES (1,'المدير التنفيذي','manager'),(2,'مدير قسم','manager'),(3,'نائب مدير قسم','deputy'),(4,'رئيس قسم','deputy'),(5,'أخصائي أول','staff'),(6,'أخصائي','staff'),(7,'موظف إداري','staff'),(8,'منسق مبيعات','other'),(13,'محللة بيانات','staff'),(14,'مهندس نظم','staff'),(15,'أخصائية موارد بشرية','staff'),(16,'محاسب أول','staff');
/*!40000 ALTER TABLE `positions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `grading_scales`
--

LOCK TABLES `grading_scales` WRITE;
/*!40000 ALTER TABLE `grading_scales` DISABLE KEYS */;
INSERT INTO `grading_scales` VALUES (1,'السلم الخماسي','ممتاز',90.00,100.00,5.00,1,1,'2026-11-08 00:27:29',NULL),(2,'السلم الخماسي','جيد جدًا',80.00,89.99,4.00,2,1,'2026-11-08 00:27:29',NULL),(3,'السلم الخماسي','جيد',70.00,79.99,3.00,3,1,'2026-11-08 00:27:29',NULL),(4,'السلم الخماسي','مقبول',50.00,69.99,2.00,4,1,'2026-11-08 00:27:29',NULL),(5,'السلم الخماسي','ضعيف',0.00,49.99,1.00,5,1,'2026-11-08 00:27:29',NULL);
/*!40000 ALTER TABLE `grading_scales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `training_catalogs`
--

LOCK TABLES `training_catalogs` WRITE;
/*!40000 ALTER TABLE `training_catalogs` DISABLE KEYS */;
INSERT INTO `training_catalogs` VALUES (2,'إدارة المشاريع الاحترافية','course','أساسيات إدارة المشاريع ومنهجيات التنفيذ والمتابعة','إدارية','active',1,'2026-08-24 00:29:48','2026-08-24 00:29:48'),(3,'الأمن السيبراني للموظفين','course','حماية البيانات وكلمات المرور والتعامل مع رسائل التصيد','تقنية','active',1,'2026-08-24 00:29:48','2026-08-24 00:29:48'),(4,'مهارات التواصل الفعال','course','فن الحوار والعرض التقديمي والتواصل الكتابي الرسمي','مهارات عامة','active',1,'2026-08-24 00:29:48','2026-08-24 00:29:48'),(5,'إدارة المشاريع','course','أساسيات إدارة المشاريع ومنهجيات التنفيذ والمتابعة','إدارية','active',1,'2026-11-08 00:29:51','2026-11-08 00:29:51'),(8,'ورشة العصف الذهني وحل المشكلات','workshop','توليد الأفكار وأساليب التحليل الجماعي للمشكلات','مهارات عامة','active',1,'2026-08-24 00:29:48','2026-08-24 00:29:48'),(9,'ورشة إدارة الوقت والأولويات','workshop','مصفوفة الأولويات والتخطيط الأسبوعي ومقاومة المشتتات','مهارات عامة','active',1,'2026-08-24 00:29:48','2026-08-24 00:29:48'),(11,'مهارات إدارة الفريق','course','تصنيف تجريبي لـ UAT — CD-036',NULL,'active',1,'2026-11-08 23:48:08','2026-11-08 23:48:08');
/*!40000 ALTER TABLE `training_catalogs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES (1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(1,9),(1,10),(1,11),(1,12),(1,13),(1,14),(1,15),(1,16),(1,17),(1,18),(1,19),(1,20),(1,21),(1,22),(1,23),(1,24),(1,25),(1,26),(1,27),(1,28),(1,29),(1,30),(1,31),(1,32),(1,33),(1,34),(1,35),(1,36),(1,39),(1,40),(1,41),(1,42),(1,43),(1,44),(1,45),(1,46),(1,47),(1,48),(1,49),(1,50),(1,51),(1,52),(1,53),(1,54),(2,6),(2,7),(2,8),(2,9),(2,10),(2,11),(2,13),(2,15),(2,17),(2,18),(2,19),(2,20),(2,21),(2,22),(2,29),(2,30),(2,39),(2,40),(2,42),(2,46),(2,48),(2,49),(2,50),(2,51),(2,52),(2,53),(2,54),(3,6),(3,7),(3,8),(3,9),(3,10),(3,17),(3,39),(3,40),(3,42),(3,44),(3,45),(3,54),(4,13),(4,15);
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('default_language','ar'),('excel.max_file_size_mb','50'),('excel.max_rows','2000'),('excel.min_rows','50'),('excel.retention_audit_months','12'),('excel.retention_batches_days','365'),('excel.retention_rejected_batches_days','30'),('maintenance_mode','0'),('session_timeout_minutes','60'),('system_name','نظام تقييم أداء الموظفين'),('system_version','1.0.0');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-14  4:34:05
