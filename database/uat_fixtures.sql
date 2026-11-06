-- =====================================================================
-- CD-020 / Sprint 3 — UAT Fixtures
-- القاعدة المستهدفة: employee_evaluation_uat فقط
-- المحتوى: 3 فروع + 5 أقسام + 10 موظفين (EMP-UAT-01..10)
-- الملف idempotent: يمكن تطبيقه أكثر من مرة بأمان.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1) الفروع (3) — موجودة أصلاً في القاعدة، نضمن وجودها بنفس المعرّفات
-- ---------------------------------------------------------------------
INSERT INTO `branches` (`id`, `name`, `location`) VALUES
    (1, 'الفرع الرئيسي - الرياض', 'الرياض'),
    (2, 'فرع جدة', 'جدة'),
    (3, 'فرع الدمام', 'الدمام')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `location` = VALUES(`location`);

-- ---------------------------------------------------------------------
-- 2) الأقسام (5 المطلوبة للـ UAT)
-- ---------------------------------------------------------------------
INSERT INTO `departments` (`id`, `name`, `branch_id`) VALUES
    (1, 'الإدارة العليا', 1),
    (2, 'تقنية المعلومات', 1),
    (3, 'الموارد البشرية', 1),
    (4, 'المالية', 1),
    (5, 'المبيعات', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `branch_id` = VALUES(`branch_id`);

-- ---------------------------------------------------------------------
-- 3) الموظفون (10) — معرّفات 101..110
--    EMP-UAT-05 = سلمان (مدير قسم) وهو المدير المباشر للبقية
--    EMP-UAT-01 = أحمد محمد العمري (الرياض / المبيعات / أخصائي)
-- ---------------------------------------------------------------------
-- 3.أ) المدير أولاً (EMP-UAT-05) لأن بقية الموظفين يشيرون إليه في manager_id
INSERT INTO `employees`
    (`id`, `emp_code`, `full_name`, `nickname`, `personal_email`, `phone`,
     `join_date`, `department_id`, `branch_id`, `manager_id`, `position_id`, `is_active`)
VALUES
    (105, 'EMP-UAT-05', 'سلمان علي الحربي', 'سلمان', 'uat05@example.com', '0500000005', '2018-05-05', 5, 1, NULL, 2, 1)
ON DUPLICATE KEY UPDATE
    `full_name`     = VALUES(`full_name`),
    `nickname`      = VALUES(`nickname`),
    `personal_email`= VALUES(`personal_email`),
    `phone`         = VALUES(`phone`),
    `join_date`     = VALUES(`join_date`),
    `department_id` = VALUES(`department_id`),
    `branch_id`     = VALUES(`branch_id`),
    `manager_id`    = VALUES(`manager_id`),
    `position_id`   = VALUES(`position_id`),
    `is_active`     = VALUES(`is_active`);

-- 3.ب) بقية الموظفين
INSERT INTO `employees`
    (`id`, `emp_code`, `full_name`, `nickname`, `personal_email`, `phone`,
     `join_date`, `department_id`, `branch_id`, `manager_id`, `position_id`, `is_active`)
VALUES
    (101, 'EMP-UAT-01', 'أحمد محمد العمري',   'أحمد',  'uat01@example.com', '0500000001', '2022-01-15', 5, 1, 105, 6, 1),
    (102, 'EMP-UAT-02', 'نورة سعد القحطاني',  'نورة',  'uat02@example.com', '0500000002', '2021-03-10', 3, 1, 105, 6, 1),
    (103, 'EMP-UAT-03', 'فهد ناصر الشمري',    'فهد',   'uat03@example.com', '0500000003', '2020-07-01', 2, 1, 105, 5, 1),
    (104, 'EMP-UAT-04', 'مريم خالد العتيبي',  'مريم',  'uat04@example.com', '0500000004', '2023-02-20', 4, 1, 105, 6, 1),
    (106, 'EMP-UAT-06', 'عبدالله فهد المطيري','عبدالله','uat06@example.com','0500000006', '2022-09-12', 5, 2, 105, 6, 1),
    (107, 'EMP-UAT-07', 'ريم محمد السبيعي',   'ريم',   'uat07@example.com', '0500000007', '2021-11-01', 3, 2, 105, 7, 1),
    (108, 'EMP-UAT-08', 'طلال سعيد الغامدي',  'طلال',  'uat08@example.com', '0500000008', '2020-01-20', 2, 3, 105, 6, 1),
    (109, 'EMP-UAT-09', 'هند عمر الزهراني',   'هند',   'uat09@example.com', '0500000009', '2023-06-15', 5, 3, 105, 8, 1),
    (110, 'EMP-UAT-10', 'يوسف علي الجهني',    'يوسف',  'uat10@example.com', '0500000010', '2019-08-08', 4, 1, 105, 7, 1)
ON DUPLICATE KEY UPDATE
    `full_name`     = VALUES(`full_name`),
    `nickname`      = VALUES(`nickname`),
    `personal_email`= VALUES(`personal_email`),
    `phone`         = VALUES(`phone`),
    `join_date`     = VALUES(`join_date`),
    `department_id` = VALUES(`department_id`),
    `branch_id`     = VALUES(`branch_id`),
    `manager_id`    = VALUES(`manager_id`),
    `position_id`   = VALUES(`position_id`),
    `is_active`     = VALUES(`is_active`);

-- ---------------------------------------------------------------------
-- تحقق سريع
-- ---------------------------------------------------------------------
SELECT COUNT(*) AS uat_employees FROM `employees` WHERE `emp_code` LIKE 'EMP-UAT-%';
