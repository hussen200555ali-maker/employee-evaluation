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
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin_notifications`
--

DROP TABLE IF EXISTS `admin_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('schedule_deadline','schedule_overdue','report_submitted','report_approved','report_rejected') NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `related_report_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `admin_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `admin_report_evaluators`
--

DROP TABLE IF EXISTS `admin_report_evaluators`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin_report_evaluators` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `evaluation_id` int(11) NOT NULL,
  `evaluator_id` int(11) NOT NULL,
  `assigned_at` datetime DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_eval_report` (`evaluation_id`,`evaluator_id`),
  KEY `evaluator_id` (`evaluator_id`),
  CONSTRAINT `admin_report_evaluators_ibfk_1` FOREIGN KEY (`evaluation_id`) REFERENCES `evaluations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `admin_report_evaluators_ibfk_2` FOREIGN KEY (`evaluator_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL COMMENT 'معرف المستخدم الذي قام بالإجراء (NULL إذا كان الإجراء من النظام)',
  `action` varchar(100) NOT NULL COMMENT 'وصف الإجراء (مثل: USER_LOGIN)',
  `entity_type` varchar(50) DEFAULT NULL COMMENT 'اسم الجدول الذي تأثر بالإجراء',
  `entity_id` int(11) DEFAULT NULL COMMENT 'معرف السجل الذي تأثر',
  `details` text DEFAULT NULL COMMENT 'تفاصيل إضافية عن الإجراء (مثل القيم القديمة والجديدة)',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3525 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='سجل تدقيق لجميع العمليات المهمة في النظام.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_encryption_keys`
--

DROP TABLE IF EXISTS `backup_encryption_keys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `backup_encryption_keys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `backup_id` int(11) DEFAULT NULL,
  `key_name` varchar(100) DEFAULT NULL,
  `encrypted_key` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_bek_backup` (`backup_id`),
  CONSTRAINT `fk_bek_backup` FOREIGN KEY (`backup_id`) REFERENCES `backup_logs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_health_logs`
--

DROP TABLE IF EXISTS `backup_health_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `backup_health_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `check_type` varchar(50) DEFAULT NULL,
  `status` enum('healthy','warning','critical') DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `checked_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_logs`
--

DROP TABLE IF EXISTS `backup_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `backup_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `settings_id` int(11) DEFAULT NULL,
  `backup_name` varchar(255) NOT NULL,
  `backup_type` varchar(50) NOT NULL DEFAULT 'full',
  `file_path` text DEFAULT NULL,
  `status` enum('in_progress','success','failed') NOT NULL DEFAULT 'in_progress',
  `progress` int(11) NOT NULL DEFAULT 0,
  `file_size` bigint(20) unsigned DEFAULT NULL,
  `tables_count` int(11) DEFAULT NULL,
  `execution_time` int(11) DEFAULT NULL,
  `is_encrypted` tinyint(1) NOT NULL DEFAULT 0,
  `encryption_key` varchar(500) DEFAULT NULL,
  `is_compressed` tinyint(1) NOT NULL DEFAULT 0,
  `compression_ratio` decimal(5,2) DEFAULT NULL,
  `integrity_hash` varchar(128) DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_blog_status_date` (`status`,`created_at`),
  KEY `fk_blog_settings` (`settings_id`),
  KEY `fk_blog_user` (`created_by`),
  CONSTRAINT `fk_blog_settings` FOREIGN KEY (`settings_id`) REFERENCES `backup_settings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_blog_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_settings`
--

DROP TABLE IF EXISTS `backup_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `backup_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `backup_type` varchar(50) NOT NULL DEFAULT 'full',
  `schedule_type` varchar(20) NOT NULL DEFAULT 'manual',
  `schedule_time` time NOT NULL DEFAULT '02:00:00',
  `schedule_day` tinyint(3) unsigned DEFAULT NULL,
  `retention_days` int(11) NOT NULL DEFAULT 30,
  `encryption_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `compression_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `last_backup` datetime DEFAULT NULL,
  `next_backup` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_bsettings_user` (`created_by`),
  CONSTRAINT `fk_bsettings_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `branches`
--

DROP TABLE IF EXISTS `branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `branches` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'اسم الفرع (مثل: فرع الرياض)',
  `location` text DEFAULT NULL COMMENT 'وصف موقع الفرع',
  `manager_id` int(11) DEFAULT NULL COMMENT 'معرف الموظف الذي يدير هذا الفرع',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_branch_manager` (`manager_id`),
  CONSTRAINT `fk_branch_manager` FOREIGN KEY (`manager_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='يخزن معلومات الفروع المختلفة للشركة.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `course_catalog`
--

DROP TABLE IF EXISTS `course_catalog`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_catalog` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL COMMENT 'عنوان الدورة الرسمي',
  `description` text DEFAULT NULL COMMENT 'وصف مختصر للدورة وأهدافها',
  `category` varchar(100) DEFAULT NULL COMMENT 'تصنيف الدورة (إدارية, فنية, سلامة, ...)',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `title` (`title`),
  KEY `fk_course_catalog_user` (`created_by`),
  CONSTRAINT `fk_course_catalog_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=111 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `course_evaluations`
--

DROP TABLE IF EXISTS `course_evaluations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_evaluations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `expected_attendees` int(11) NOT NULL COMMENT 'عدد الحضور المفترض',
  `actual_attendees` int(11) NOT NULL COMMENT 'عدد الحضور الفعلي',
  `program_regularity_weighted_score` decimal(4,2) NOT NULL COMMENT 'درجة انتظام البرنامج (المدخلة مباشرة من 0.00 إلى 30.00)',
  `participant_comprehension_weighted_score` decimal(4,2) NOT NULL COMMENT 'درجة استيعاب المشاركين (المدخلة مباشرة من 0.00 إلى 20.00)',
  `final_score` decimal(5,2) DEFAULT NULL COMMENT 'النتيجة النهائية المجمعة',
  `notes` text DEFAULT NULL,
  `evaluated_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_id` (`course_id`),
  KEY `evaluated_by` (`evaluated_by`),
  CONSTRAINT `course_evaluations_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `training_courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_evaluations_ibfk_2` FOREIGN KEY (`evaluated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_eval_training_course` FOREIGN KEY (`course_id`) REFERENCES `training_courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `course_participants`
--

DROP TABLE IF EXISTS `course_participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_participants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL COMMENT 'Ù…Ø¹Ø±Ù Ø§Ù„Ø¯ÙˆØ±Ø© Ø§Ù„ØªØ¯Ø±ÙŠØ¨ÙŠØ©',
  `employee_id` int(11) NOT NULL COMMENT 'Ù…Ø¹Ø±Ù Ø§Ù„Ù…ÙˆØ¸Ù Ø§Ù„Ù…Ø´Ø§Ø±Ùƒ',
  `status` enum('pending','completed','absent') NOT NULL DEFAULT 'pending' COMMENT 'Ø­Ø§Ù„Ø© Ø§Ù„Ù…Ø´Ø§Ø±ÙƒØ©',
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'ØªØ§Ø±ÙŠØ® Ø§Ù„ØªØ³Ø¬ÙŠÙ„',
  `completed_at` timestamp NULL DEFAULT NULL COMMENT 'ØªØ§Ø±ÙŠØ® Ø§Ù„Ø¥ÙƒÙ…Ø§Ù„',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_course_employee` (`course_id`,`employee_id`),
  KEY `idx_cp_course` (`course_id`),
  KEY `idx_cp_employee` (`employee_id`),
  CONSTRAINT `cp_fk_course` FOREIGN KEY (`course_id`) REFERENCES `training_courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cp_fk_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=117 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CD-026: ÙŠØ±Ø¨Ø· Ø§Ù„Ù…ÙˆØ¸Ù Ø¨Ø§Ù„Ø¯ÙˆØ±Ø© Ø§Ù„ØªÙŠ Ø­Ø¶Ø±Ù‡Ø§ (N:M junction)';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `criteria`
--

DROP TABLE IF EXISTS `criteria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `criteria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `template_id` int(11) NOT NULL COMMENT 'معرف القالب الذي ينتمي إليه هذا المعيار.',
  `criterion_name` varchar(255) NOT NULL COMMENT 'اسم المعيار الرئيسي (مثل: جودة العمل، المهارات القيادية).',
  `criterion_description` text DEFAULT NULL COMMENT 'وصف إضافي للمعيار لتوضيح ما يقيسه.',
  `criterion_weight` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'الوزن النسبي للمعيار في إجمالي درجة الاستمارة.',
  `override_summary_settings` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'هل هذا المعيار يتجاوز إعدادات الملخص الافتراضية؟ (1=نعم).',
  `summary_configuration` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'إعدادات أعمدة الملخص المخصصة لهذا المعيار فقط (إذا كان التجاوز فعالاً).' CHECK (json_valid(`summary_configuration`)),
  `order_index` int(11) DEFAULT 0 COMMENT 'لتحديد ترتيب ظهور المعايير في الاستمارة.',
  PRIMARY KEY (`id`),
  KEY `template_id` (`template_id`),
  CONSTRAINT `criteria_ibfk_1` FOREIGN KEY (`template_id`) REFERENCES `form_templates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=995 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='يخزن المعايير الرئيسية التي تتكون منها كل استمارة.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `criteria_sections`
--

DROP TABLE IF EXISTS `criteria_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `criteria_sections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `criterion_id` int(11) NOT NULL COMMENT 'معرف المعيار الذي يتبعه هذا القسم.',
  `section_name` varchar(255) NOT NULL COMMENT 'اسم القسم أو السؤال الفعلي (مثل: الدقة في إنجاز المهام).',
  `section_description` text DEFAULT NULL COMMENT 'وصف إضافي للقسم أو إرشادات للمقيّم.',
  `evaluation_type` enum('percentage','numeric','grade','boolean','scale','text','textarea','multiple_choice','formula','auto','helper','overall_grade') NOT NULL DEFAULT 'percentage',
  `evaluation_options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'يخزن خيارات التقييم كـ JSON (لأنواع مثل grade و multiple_choice).' CHECK (json_valid(`evaluation_options`)),
  `min_value` decimal(10,2) DEFAULT NULL COMMENT 'القيمة الدنيا للحقول الرقمية أو المقياس.',
  `max_value` decimal(10,2) DEFAULT NULL COMMENT 'القيمة القصوى للحقول الرقمية أو المقياس.',
  `section_weight` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'الوزن النسبي للقسم داخل معياره الأب.',
  `allow_notes` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'هل يُسمح للمقيّم بإضافة ملاحظات نصية لهذا القسم؟ (1=نعم).',
  `notes_required` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'هل الملاحظات إجبارية إذا تم السماح بها؟ (1=نعم).',
  `notes_placeholder` varchar(255) DEFAULT NULL COMMENT 'النص التلميحي الذي يظهر في حقل الملاحظات.',
  `formula_config` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'إعدادات الصيغة الحسابية' CHECK (json_valid(`formula_config`)),
  `order_index` int(11) DEFAULT 0 COMMENT 'ترتيب ظهور الأقسام داخل المعيار.',
  PRIMARY KEY (`id`),
  KEY `criterion_id` (`criterion_id`),
  CONSTRAINT `criteria_sections_ibfk_1` FOREIGN KEY (`criterion_id`) REFERENCES `criteria` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1418 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='يخزن الأقسام التفصيلية والأسئلة الفعلية لكل معيار.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `csrf_tokens`
--

DROP TABLE IF EXISTS `csrf_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `csrf_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` varchar(191) NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_csrf_token_user` (`token`,`user_id`),
  KEY `idx_csrf_expires` (`expires_at`),
  KEY `fk_csrf_user` (`user_id`),
  CONSTRAINT `fk_csrf_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3937 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `departments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'اسم القسم (مثل: المبيعات، الدعم الفني)',
  `branch_id` int(11) DEFAULT NULL COMMENT 'معرف الفرع الذي يتبعه القسم. إذا كان NULL، فهو قسم مركزي يتبع الشركة الأم.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `branch_id` (`branch_id`),
  CONSTRAINT `departments_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='يخزن معلومات الأقسام داخل الفروع أو الشركة الأم.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_code` varchar(50) DEFAULT NULL COMMENT 'الرقم الوظيفي الفريد للموظف',
  `full_name` varchar(255) NOT NULL COMMENT 'الاسم الكامل للموظف',
  `nickname` varchar(255) DEFAULT NULL COMMENT '???? ?? ??? ?????? (???????)',
  `personal_email` varchar(255) DEFAULT NULL COMMENT 'البريد الإلكتروني الشخصي للموظف (للتواصل غير الرسمي)',
  `phone` varchar(20) DEFAULT NULL COMMENT 'رقم هاتف الموظف',
  `join_date` date DEFAULT NULL COMMENT 'تاريخ انضمام الموظف للشركة',
  `department_id` int(11) DEFAULT NULL COMMENT 'معرف القسم الذي يعمل به الموظف',
  `branch_id` int(11) DEFAULT NULL COMMENT 'معرف الفرع الذي يعمل به الموظف',
  `manager_id` int(11) DEFAULT NULL COMMENT 'معرف المدير المباشر للموظف (علاقة ذاتية)',
  `position_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'هل الموظف حالي في الشركة (1=نعم, 0=لا)',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `profile_status` enum('complete','incomplete') NOT NULL DEFAULT 'complete' COMMENT 'CD-022: Quick-added employees are incomplete until profile is filled',
  PRIMARY KEY (`id`),
  UNIQUE KEY `emp_code` (`emp_code`),
  UNIQUE KEY `personal_email` (`personal_email`),
  KEY `department_id` (`department_id`),
  KEY `branch_id` (`branch_id`),
  KEY `manager_id` (`manager_id`),
  KEY `position_id` (`position_id`),
  KEY `idx_emp_active_branch_dept` (`is_active`,`branch_id`,`department_id`,`full_name`,`id`),
  CONSTRAINT `employees_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_ibfk_3` FOREIGN KEY (`manager_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_ibfk_4` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10767 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='يحتوي على بيانات الموارد البشرية للموظفين (كيانات تنظيمية).';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `evaluation_answers`
--

DROP TABLE IF EXISTS `evaluation_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evaluation_answers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `evaluation_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `raw_value` text DEFAULT NULL,
  `normalized_score` decimal(5,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `evaluation_id` (`evaluation_id`),
  KEY `section_id` (`section_id`),
  KEY `idx_ea_eval_section` (`evaluation_id`,`section_id`,`normalized_score`),
  CONSTRAINT `ans_fk_evaluation` FOREIGN KEY (`evaluation_id`) REFERENCES `evaluations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ans_fk_section` FOREIGN KEY (`section_id`) REFERENCES `criteria_sections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2345 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `evaluation_import_batches`
--

DROP TABLE IF EXISTS `evaluation_import_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evaluation_import_batches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uploaded_by_user_id` int(11) NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `original_file_path` varchar(500) DEFAULT NULL COMMENT 'مسار الملف الأصلي خارج public',
  `file_size` bigint(20) unsigned DEFAULT NULL COMMENT 'حجم الملف بالبايت',
  `file_sha256` char(64) DEFAULT NULL COMMENT 'بصمة SHA-256 للملف الأصلي',
  `status` enum('previewed','committing','completed','failed') NOT NULL DEFAULT 'previewed',
  `total_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `valid_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `invalid_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `summary_json` longtext DEFAULT NULL,
  `scope_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'نطاق التصدير/الاستيراد (فرع/قسم/قالب)' CHECK (json_valid(`scope_json`)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `committed_at` datetime DEFAULT NULL,
  `committing_at` datetime DEFAULT NULL COMMENT 'بدء الالتزام',
  `failed_at` datetime DEFAULT NULL COMMENT 'وقت الفشل',
  `failure_reason` text DEFAULT NULL COMMENT 'سبب الفشل',
  PRIMARY KEY (`id`),
  KEY `idx_import_batch_user_status` (`uploaded_by_user_id`,`status`),
  KEY `idx_import_batch_status_created` (`status`,`created_at`),
  KEY `idx_import_batch_sha256` (`file_sha256`),
  CONSTRAINT `fk_import_batch_user` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=123 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `evaluation_import_row_errors`
--

DROP TABLE IF EXISTS `evaluation_import_row_errors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evaluation_import_row_errors` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `batch_id` bigint(20) unsigned NOT NULL,
  `import_row_id` bigint(20) unsigned DEFAULT NULL,
  `source_row_number` int(10) unsigned NOT NULL,
  `error_code` varchar(80) NOT NULL,
  `error_message` varchar(500) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_import_error_batch` (`batch_id`,`source_row_number`),
  KEY `fk_import_error_row` (`import_row_id`),
  CONSTRAINT `fk_import_error_batch` FOREIGN KEY (`batch_id`) REFERENCES `evaluation_import_batches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_import_error_row` FOREIGN KEY (`import_row_id`) REFERENCES `evaluation_import_rows` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3237 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `evaluation_import_rows`
--

DROP TABLE IF EXISTS `evaluation_import_rows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evaluation_import_rows` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `batch_id` bigint(20) unsigned NOT NULL,
  `source_row_number` int(10) unsigned NOT NULL,
  `payload_json` longtext NOT NULL,
  `is_valid` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('valid','invalid','committed','skipped') NOT NULL DEFAULT 'valid',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_import_batch_row` (`batch_id`,`source_row_number`),
  CONSTRAINT `fk_import_row_batch` FOREIGN KEY (`batch_id`) REFERENCES `evaluation_import_batches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1763 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `evaluation_schedules`
--

DROP TABLE IF EXISTS `evaluation_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evaluation_schedules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `template_id` int(11) NOT NULL,
  `entity_type` enum('branch','department') NOT NULL,
  `unit_id` int(11) NOT NULL,
  `periodicity` enum('daily','weekly','monthly','quarterly','semiannual','annual','custom') NOT NULL,
  `title` varchar(255) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_schedule` (`template_id`,`entity_type`,`unit_id`,`periodicity`,`start_date`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `evaluation_schedules_ibfk_1` FOREIGN KEY (`template_id`) REFERENCES `form_templates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `evaluation_schedules_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `evaluations`
--

DROP TABLE IF EXISTS `evaluations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evaluations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `template_id` int(11) NOT NULL,
  `entity_type` enum('employee','course','workshop','branch','department','admin') NOT NULL DEFAULT 'employee',
  `entity_id` int(11) DEFAULT NULL,
  `context_type` enum('course','workshop') DEFAULT NULL,
  `context_id` int(11) DEFAULT NULL,
  `schedule_id` int(11) DEFAULT NULL,
  `status` enum('draft','pending_review','approved','completed','archived','expired') NOT NULL DEFAULT 'draft',
  `evaluation_date` date NOT NULL,
  `evaluation_type` enum('annual','periodic','course','workshop') DEFAULT NULL,
  `evaluated_employee_id` int(11) DEFAULT NULL,
  `evaluator_employee_id` int(11) DEFAULT NULL,
  `entity_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`entity_snapshot`)),
  `actual_force` int(11) DEFAULT NULL COMMENT 'القوة الفعلية',
  `applied_force` int(11) DEFAULT NULL COMMENT 'القوة المطبقه',
  `compliance_rate` decimal(5,2) DEFAULT NULL COMMENT 'نسبة المطابقة',
  `evaluator_name` varchar(255) DEFAULT NULL,
  `evaluator_title` varchar(255) DEFAULT NULL,
  `employee_name` varchar(255) NOT NULL,
  `employee_code` varchar(50) NOT NULL,
  `nickname` varchar(255) DEFAULT NULL,
  `branch_name` varchar(255) NOT NULL,
  `department_name` varchar(255) NOT NULL,
  `position_name` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `report_title` varchar(255) DEFAULT NULL,
  `period_type` varchar(50) DEFAULT NULL,
  `period_start` date DEFAULT NULL,
  `period_end` date DEFAULT NULL,
  `final_score` decimal(5,2) DEFAULT NULL,
  `final_grade_label` varchar(50) DEFAULT NULL,
  `final_grade_value` decimal(5,2) DEFAULT NULL,
  `created_by_user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `context_key` int(11) GENERATED ALWAYS AS (ifnull(`context_id`,0)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_eval_once` (`evaluated_employee_id`,`template_id`,`evaluation_date`,`context_key`),
  KEY `template_id` (`template_id`),
  KEY `evaluated_employee_id` (`evaluated_employee_id`),
  KEY `evaluator_employee_id` (`evaluator_employee_id`),
  KEY `created_by_user_id` (`created_by_user_id`),
  KEY `idx_entity` (`entity_type`,`entity_id`),
  KEY `idx_context` (`context_type`,`context_id`),
  KEY `idx_schedule` (`schedule_id`),
  KEY `idx_eval_status` (`status`),
  KEY `idx_eval_status_date` (`status`,`evaluation_date`),
  KEY `idx_eval_emp_status` (`evaluated_employee_id`,`status`),
  KEY `idx_eval_date` (`evaluation_date`),
  KEY `idx_eval_template_emp` (`template_id`,`evaluated_employee_id`),
  KEY `idx_eval_tpl_ctx_date` (`template_id`,`context_id`,`evaluation_date`,`id`),
  KEY `idx_eval_tpl_emp_date` (`template_id`,`evaluated_employee_id`,`evaluation_date`,`id`),
  CONSTRAINT `eval_fk_creator` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `eval_fk_evaluated` FOREIGN KEY (`evaluated_employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `eval_fk_template` FOREIGN KEY (`template_id`) REFERENCES `form_templates` (`id`),
  CONSTRAINT `fk_eval_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `evaluation_schedules` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1416 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `evaluations_backup_cd0406_20261110`
--

DROP TABLE IF EXISTS `evaluations_backup_cd0406_20261110`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evaluations_backup_cd0406_20261110` (
  `id` int(11) NOT NULL DEFAULT 0,
  `template_id` int(11) NOT NULL,
  `entity_type` enum('employee','course','workshop','branch','department','admin') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'employee',
  `entity_id` int(11) DEFAULT NULL,
  `context_type` enum('course','workshop') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `context_id` int(11) DEFAULT NULL,
  `schedule_id` int(11) DEFAULT NULL,
  `status` enum('draft','pending_review','approved','completed','archived','expired') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'draft',
  `evaluation_date` date NOT NULL,
  `evaluation_type` enum('annual','periodic','course','workshop') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `evaluated_employee_id` int(11) DEFAULT NULL,
  `evaluator_employee_id` int(11) DEFAULT NULL,
  `entity_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`entity_snapshot`)),
  `actual_force` int(11) DEFAULT NULL COMMENT 'القوة الفعلية',
  `applied_force` int(11) DEFAULT NULL COMMENT 'القوة المطبقه',
  `compliance_rate` decimal(5,2) DEFAULT NULL COMMENT 'نسبة المطابقة',
  `evaluator_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `evaluator_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `employee_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `employee_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `nickname` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `branch_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `department_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `position_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `report_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `period_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `period_start` date DEFAULT NULL,
  `period_end` date DEFAULT NULL,
  `final_score` decimal(5,2) DEFAULT NULL,
  `final_grade_label` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `final_grade_value` decimal(5,2) DEFAULT NULL,
  `created_by_user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `context_key` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `form_templates`
--

DROP TABLE IF EXISTS `form_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `form_templates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `template_name` varchar(255) NOT NULL COMMENT 'الاسم الرئيسي للاستمارة الذي يظهر للمستخدم.',
  `template_description` text DEFAULT NULL COMMENT 'وصف مختصر للغرض من هذه الاستمارة.',
  `target_position_id` int(11) DEFAULT NULL COMMENT 'معرف المنصب الذي يستهدفه هذا القالب',
  `target_type` enum('employee','employee_in_course','employee_in_workshop','skill') NOT NULL DEFAULT 'employee',
  `target_entity_id` int(11) DEFAULT NULL,
  `unit_scope` enum('branch','department') DEFAULT NULL,
  `template_category` varchar(100) DEFAULT 'عام' COMMENT 'فئة الاستمارة لتصنيفها (مثال: أكاديمي، سلوكي).',
  `evaluation_nature` enum('standalone','cumulative') DEFAULT 'standalone' COMMENT 'طبيعة التقييم: standalone (تقييم فردي) أو cumulative (تقييم تجميعي متكرر).',
  `header_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'مصفوفة JSON بأسماء الحقول التي ستظهر في رأس كل تقييم (مثل: student_name, class_section).' CHECK (json_valid(`header_fields`)),
  `default_summary_configuration` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'إعدادات أعمدة الملخص الافتراضية التي ستطبق على كل المعايير.' CHECK (json_valid(`default_summary_configuration`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'هل الاستمارة نشطة ويمكن استخدامها (1=نعم, 0=لا).',
  `created_by` int(11) DEFAULT NULL COMMENT 'معرف المستخدم الذي أنشأ القالب.',
  `updated_by` int(11) DEFAULT NULL COMMENT 'معرف المستخدم الذي قام بآخر تحديث.',
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `evaluation_mode` enum('descriptive','general') NOT NULL DEFAULT 'general',
  `evaluation_frequency` enum('yearly','quarterly','monthly','ad-hoc') NOT NULL DEFAULT 'yearly',
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  KEY `updated_by` (`updated_by`),
  KEY `idx_target_position` (`target_position_id`),
  KEY `idx_target` (`target_type`,`target_entity_id`),
  CONSTRAINT `fk_template_to_position` FOREIGN KEY (`target_position_id`) REFERENCES `positions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `form_templates_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `form_templates_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1081 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='يخزن التصميم الأساسي والإعدادات العامة لكل استمارة تقييم.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `grading_scales`
--

DROP TABLE IF EXISTS `grading_scales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `grading_scales` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scale_name` varchar(100) NOT NULL,
  `grade_label` varchar(50) NOT NULL,
  `min_value` decimal(5,2) NOT NULL,
  `max_value` decimal(5,2) NOT NULL,
  `numeric_value` decimal(3,2) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `template_id` int(11) DEFAULT NULL COMMENT 'CD-023: NULL=shared scale; non-null=template-specific custom scale',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_grading_scale_label` (`scale_name`,`grade_label`),
  KEY `idx_grading_scales_order` (`scale_name`,`is_active`,`sort_order`,`min_value`),
  KEY `idx_grading_scales_template` (`template_id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL COMMENT 'ÇÓã ÇáãÓÊÎÏã ÇáãÞÏã Ýí ÇáãÍÇæáÉ',
  `ip_address` varchar(45) NOT NULL COMMENT 'ÚäæÇä IP ááãÍÇæáÉ',
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `success` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_login_username_time` (`username`,`attempted_at`),
  KEY `idx_login_attempted_at` (`attempted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2450 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT 'المستخدم الذي سيتلقى الإشعار',
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','danger') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0 COMMENT 'هل تمت قراءة الإشعار',
  `related_url` varchar(500) DEFAULT NULL COMMENT 'رابط متعلق بالإشعار',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9824 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='يخزن الإشعارات المرسلة للمستخدمين.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `password_history`
--

DROP TABLE IF EXISTS `password_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT 'مطابق users.id',
  `password_hash` varchar(255) NOT NULL COMMENT 'رمز BCrypt لكلمة المرور السابقة',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pwhistory_user` (`user_id`,`created_at`),
  CONSTRAINT `fk_pwhistory_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2663 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='كلمات مرور سابقة — نبذ آخر 3 كلمات';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL COMMENT 'اسم الصلاحية البرمجي (مثل: employees.create)',
  `description` text DEFAULT NULL COMMENT 'وصف لما تسمح به هذه الصلاحية',
  `category` varchar(100) DEFAULT 'عام' COMMENT 'لتصنيف الصلاحيات (مثل: الموظفين، التقارير)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='يُعرّف الأفعال المحددة التي يمكن القيام بها داخل النظام.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `positions`
--

DROP TABLE IF EXISTS `positions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `positions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL COMMENT 'مثال: مدير فرع, موظف مبيعات, فني دعم',
  `category` enum('manager','deputy','staff','other') NOT NULL COMMENT 'فئة المنصب لتسهيل الفلترة',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `program_participants`
--

DROP TABLE IF EXISTS `program_participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `program_participants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `program_id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `status` enum('pending','completed','absent','cancelled') NOT NULL DEFAULT 'pending',
  `final_score` decimal(5,2) DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_participant` (`program_id`,`employee_id`),
  KEY `idx_participant_employee` (`employee_id`),
  CONSTRAINT `fk_participant_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_participant_program` FOREIGN KEY (`program_id`) REFERENCES `training_programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=208 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `rating_settings`
--

DROP TABLE IF EXISTS `rating_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rating_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `label` varchar(100) NOT NULL,
  `min_score` decimal(5,2) NOT NULL,
  `max_score` decimal(5,2) NOT NULL,
  `color` varchar(20) NOT NULL DEFAULT '#0d5e52',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `report_snapshot_counters`
--

DROP TABLE IF EXISTS `report_snapshot_counters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `report_snapshot_counters` (
  `id` tinyint(3) unsigned NOT NULL,
  `last_number` bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `report_snapshots`
--

DROP TABLE IF EXISTS `report_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `report_snapshots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `report_number` varchar(24) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `created_by_user_id` int(11) NOT NULL,
  `snapshot_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`snapshot_json`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_report_snapshots_number` (`report_number`),
  KEY `idx_report_snapshots_employee` (`employee_id`,`id`),
  KEY `fk_report_snapshots_creator` (`created_by_user_id`),
  CONSTRAINT `fk_report_snapshots_creator` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_report_snapshots_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=361 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER report_snapshots_block_update
            BEFORE UPDATE ON report_snapshots FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Report snapshots are immutable' */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `report_snapshots_block_delete` BEFORE DELETE ON `report_snapshots` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Report snapshots are immutable' */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `report_snapshots_backup_cd043`
--

DROP TABLE IF EXISTS `report_snapshots_backup_cd043`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `report_snapshots_backup_cd043` (
  `id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `report_number` varchar(24) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `created_by_user_id` int(11) NOT NULL,
  `snapshot_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`snapshot_json`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permissions` (
  `role_id` int(11) NOT NULL COMMENT 'معرف الدور',
  `permission_id` int(11) NOT NULL COMMENT 'معرف الصلاحية',
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='جدول ربط بين الأدوار والصلاحيات.';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `cd004_trg_role_permissions_ai` AFTER INSERT ON `role_permissions` FOR EACH ROW BEGIN
    UPDATE users u
    JOIN user_roles ur ON ur.user_id = u.id
    SET u.permissions_version = u.permissions_version + 1
    WHERE ur.role_id = NEW.role_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `cd004_trg_role_permissions_ad` AFTER DELETE ON `role_permissions` FOR EACH ROW BEGIN
    UPDATE users u
    JOIN user_roles ur ON ur.user_id = u.id
    SET u.permissions_version = u.permissions_version + 1
    WHERE ur.role_id = OLD.role_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL COMMENT 'اسم الدور (مثل: Admin, HR)',
  `description` text DEFAULT NULL COMMENT 'وصف لمسؤوليات الدور',
  `is_system_role` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'هل هذا دور أساسي لا يمكن حذفه؟ (1=نعم)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=866 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='يُعرّف الأدوار الوظيفية المختلفة في النظام.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `setting_key` varchar(100) NOT NULL COMMENT 'مفتاح الإعداد (مثل: system_name)',
  `setting_value` text DEFAULT NULL COMMENT 'قيمة الإعداد',
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='لتخزين إعدادات النظام العامة بشكل مرن.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `template_versions`
--

DROP TABLE IF EXISTS `template_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `template_versions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `template_id` int(11) NOT NULL,
  `version_number` int(11) NOT NULL,
  `structure_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `version_description` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `template_id` (`template_id`),
  CONSTRAINT `fk_version_template` FOREIGN KEY (`template_id`) REFERENCES `form_templates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `training_catalogs`
--

DROP TABLE IF EXISTS `training_catalogs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `training_catalogs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `type` enum('course','workshop','both') NOT NULL DEFAULT 'both',
  `description` text DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_by_user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_catalog_name_type` (`name`,`type`),
  KEY `idx_catalog_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `training_courses`
--

DROP TABLE IF EXISTS `training_courses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `training_courses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `catalog_id` int(11) NOT NULL,
  `description` text DEFAULT NULL COMMENT 'وصف مختصر لأهداف ومحتوى الدورة',
  `branch_id` int(11) DEFAULT NULL COMMENT 'معرف الفرع المستهدف (إن وجد)',
  `department_id` int(11) DEFAULT NULL COMMENT 'معرف القسم المستهدف (إن وجد)',
  `start_date` date NOT NULL COMMENT 'تاريخ بدء الدورة',
  `end_date` date NOT NULL COMMENT 'تاريخ انتهاء الدورة',
  `status` enum('scheduled','ongoing','completed','canceled') NOT NULL DEFAULT 'scheduled' COMMENT 'حالة الدورة',
  `created_by` int(11) DEFAULT NULL COMMENT 'معرف المستخدم الذي أضاف الدورة',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `branch_id` (`branch_id`),
  KEY `department_id` (`department_id`),
  KEY `created_by` (`created_by`),
  KEY `fk_course_catalog` (`catalog_id`),
  CONSTRAINT `fk_course_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_course_catalog` FOREIGN KEY (`catalog_id`) REFERENCES `course_catalog` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_course_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_course_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=115 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='جدول لتخزين الدورات التدريبية المخطط لها والمنفذة';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `training_programs`
--

DROP TABLE IF EXISTS `training_programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `training_programs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` enum('course','workshop') NOT NULL,
  `catalog_id` int(11) DEFAULT NULL,
  `legacy_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `executing_branch_id` int(11) NOT NULL,
  `executing_department_id` int(11) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `responsible_person` varchar(150) NOT NULL,
  `status` enum('scheduled','ongoing','completed','canceled') NOT NULL DEFAULT 'scheduled',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_program_legacy` (`type`,`legacy_id`),
  KEY `idx_program_type` (`type`),
  KEY `idx_program_branch` (`executing_branch_id`),
  KEY `idx_program_dept` (`executing_department_id`),
  KEY `idx_program_catalog` (`catalog_id`),
  KEY `idx_program_exec_branch_dept` (`executing_branch_id`,`executing_department_id`,`id`),
  CONSTRAINT `fk_program_branch` FOREIGN KEY (`executing_branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `fk_program_catalog` FOREIGN KEY (`catalog_id`) REFERENCES `training_catalogs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_program_dept` FOREIGN KEY (`executing_department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `training_workshops`
--

DROP TABLE IF EXISTS `training_workshops`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `training_workshops` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_id` int(11) NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('scheduled','ongoing','completed','canceled') DEFAULT 'scheduled',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `catalog_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `branch_id` (`branch_id`),
  KEY `department_id` (`department_id`),
  KEY `fk_workshop_catalog` (`catalog_id`),
  CONSTRAINT `fk_workshop_catalog` FOREIGN KEY (`catalog_id`) REFERENCES `workshop_catalog` (`id`),
  CONSTRAINT `training_workshops_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `training_workshops_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `user_roles`
--

DROP TABLE IF EXISTS `user_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_roles` (
  `user_id` int(11) NOT NULL COMMENT 'معرف المستخدم',
  `role_id` int(11) NOT NULL COMMENT 'معرف الدور',
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `user_roles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_roles_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='جدول ربط بين المستخدمين والأدوار.';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `cd004_trg_user_roles_ai` AFTER INSERT ON `user_roles` FOR EACH ROW BEGIN
    UPDATE users SET permissions_version = permissions_version + 1 WHERE id = NEW.user_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `cd004_trg_user_roles_ad` AFTER DELETE ON `user_roles` FOR EACH ROW BEGIN
    UPDATE users SET permissions_version = permissions_version + 1 WHERE id = OLD.user_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL COMMENT 'اسم المستخدم الفريد لتسجيل الدخول',
  `email` varchar(255) NOT NULL COMMENT 'البريد الإلكتروني الرسمي (لتسجيل الدخول واستعادة كلمة المرور)',
  `password_hash` varchar(255) NOT NULL COMMENT 'كلمة المرور المشفرة',
  `employee_id` int(11) DEFAULT NULL COMMENT 'يربط حساب المستخدم بموظف. إذا كان NULL، فهو مستخدم غير موظف (مثل مدير النظام).',
  `status` enum('active','suspended','invited') NOT NULL DEFAULT 'active' COMMENT 'حالة حساب المستخدم',
  `last_login_at` timestamp NULL DEFAULT NULL COMMENT 'آخر تاريخ تم فيه تسجيل الدخول',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'إجبار تغيير كلمة المرور عند الدخول التالي',
  `permissions_version` int(10) unsigned NOT NULL DEFAULT 1 COMMENT 'نسخة صلاحيات المستخدم — تزداد عند تعديل الدور',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `employee_id` (`employee_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11324 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='يحتوي على حسابات الوصول للنظام. يفصل بين هوية الموظف وحساب الوصول.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `workshop_catalog`
--

DROP TABLE IF EXISTS `workshop_catalog`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `workshop_catalog` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_workshop_created_by` (`created_by`),
  CONSTRAINT `fk_workshop_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `workshop_evaluations`
--

DROP TABLE IF EXISTS `workshop_evaluations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `workshop_evaluations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `workshop_id` int(11) NOT NULL COMMENT 'مرجع إلى training_workshops.id',
  `expected_attendees` int(11) DEFAULT 0,
  `actual_attendees` int(11) DEFAULT 0,
  `attendance_score` decimal(8,2) DEFAULT 0.00 COMMENT 'جزء الحضور (محسوب من 0 إلى 80)',
  `program_regularity_weighted_score` decimal(8,2) DEFAULT 0.00 COMMENT 'انتظام البرنامج (من 0 إلى 20)',
  `final_score` decimal(8,2) DEFAULT 0.00 COMMENT 'المجموع النهائي (من 0 إلى 100)',
  `notes` text DEFAULT NULL,
  `evaluated_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_workshop_eval_workshop` (`workshop_id`),
  CONSTRAINT `fk_workshop_eval_workshop` FOREIGN KEY (`workshop_id`) REFERENCES `training_workshops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `workshop_participants`
--

DROP TABLE IF EXISTS `workshop_participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `workshop_participants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `workshop_id` int(11) NOT NULL COMMENT 'Ù…Ø¹Ø±Ù Ø§Ù„ÙˆØ±Ø´Ø©',
  `employee_id` int(11) NOT NULL COMMENT 'Ù…Ø¹Ø±Ù Ø§Ù„Ù…ÙˆØ¸Ù Ø§Ù„Ù…Ø´Ø§Ø±Ùƒ',
  `status` enum('pending','completed','absent') NOT NULL DEFAULT 'pending',
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_workshop_employee` (`workshop_id`,`employee_id`),
  KEY `idx_wp_workshop` (`workshop_id`),
  KEY `idx_wp_employee` (`employee_id`),
  CONSTRAINT `wp_fk_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `wp_fk_workshop` FOREIGN KEY (`workshop_id`) REFERENCES `training_workshops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CD-026: ÙŠØ±Ø¨Ø· Ø§Ù„Ù…ÙˆØ¸Ù Ø¨Ø§Ù„ÙˆØ±Ø´Ø© Ø§Ù„ØªÙŠ Ø­Ø¶Ø±Ù‡Ø§ (N:M junction)';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping routines for database 'employee_evaluation_uat'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-14  4:33:59
