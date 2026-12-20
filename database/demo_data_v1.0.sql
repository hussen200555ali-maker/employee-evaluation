-- =====================================================================
-- employee-evaluation v1.0 — Demo Data (anonymized, NO real PII)
-- Import AFTER schema_only_v1.0.sql and seed_data_v1.0.sql
-- Idempotent-ish: guarded with NOT EXISTS / INSERT IGNORE.
-- Demo password for both users: Demo@2026 (must_change_password=1)
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1) Branch (reuse first existing; create a demo branch only if none)
SET @branch := (SELECT id FROM branches ORDER BY id LIMIT 1);
INSERT INTO branches (name, location)
SELECT 'الفرع التجريبي', 'الرياض'
WHERE @branch IS NULL;
SET @branch := COALESCE(@branch, (SELECT id FROM branches WHERE name = 'الفرع التجريبي' ORDER BY id LIMIT 1));

-- 2) Departments
INSERT INTO departments (name, branch_id)
SELECT 'قسم الموارد البشرية', @branch
WHERE NOT EXISTS (SELECT 1 FROM departments WHERE name = 'قسم الموارد البشرية' AND branch_id = @branch);
SET @dept_hr := (SELECT id FROM departments WHERE name = 'قسم الموارد البشرية' AND branch_id = @branch ORDER BY id LIMIT 1);

INSERT INTO departments (name, branch_id)
SELECT 'قسم تقنية المعلومات', @branch
WHERE NOT EXISTS (SELECT 1 FROM departments WHERE name = 'قسم تقنية المعلومات' AND branch_id = @branch);
SET @dept_it := (SELECT id FROM departments WHERE name = 'قسم تقنية المعلومات' AND branch_id = @branch ORDER BY id LIMIT 1);

-- 3) Positions
INSERT INTO positions (title, category)
SELECT 'مدير قسم', 'manager'
WHERE NOT EXISTS (SELECT 1 FROM positions WHERE title = 'مدير قسم');
SET @pos_mgr := (SELECT id FROM positions WHERE title = 'مدير قسم' ORDER BY id LIMIT 1);

INSERT INTO positions (title, category)
SELECT 'أخصائي', 'staff'
WHERE NOT EXISTS (SELECT 1 FROM positions WHERE title = 'أخصائي');
SET @pos_staff := (SELECT id FROM positions WHERE title = 'أخصائي' ORDER BY id LIMIT 1);

-- 4) Demo employees (fictional names)
INSERT INTO employees (emp_code, full_name, personal_email, phone, join_date, department_id, branch_id, position_id, is_active, profile_status)
SELECT 'DEMO-001', 'خالد عبدالله المطيري', 'demo1@example.test', '0500000001', '2022-01-15', @dept_hr, @branch, @pos_mgr, 1, 'complete'
WHERE NOT EXISTS (SELECT 1 FROM employees WHERE emp_code = 'DEMO-001');

INSERT INTO employees (emp_code, full_name, personal_email, phone, join_date, department_id, branch_id, position_id, is_active, profile_status)
SELECT 'DEMO-002', 'سارة محمد العتيبي', 'demo2@example.test', '0500000002', '2021-09-01', @dept_hr, @branch, @pos_staff, 1, 'complete'
WHERE NOT EXISTS (SELECT 1 FROM employees WHERE emp_code = 'DEMO-002');

INSERT INTO employees (emp_code, full_name, personal_email, phone, join_date, department_id, branch_id, position_id, is_active, profile_status)
SELECT 'DEMO-003', 'فهد ناصر القحطاني', 'demo3@example.test', '0500000003', '2020-03-10', @dept_it, @branch, @pos_staff, 1, 'complete'
WHERE NOT EXISTS (SELECT 1 FROM employees WHERE emp_code = 'DEMO-003');

INSERT INTO employees (emp_code, full_name, personal_email, phone, join_date, department_id, branch_id, position_id, is_active, profile_status)
SELECT 'DEMO-004', 'نورة سعد الغامدي', 'demo4@example.test', '0500000004', '2023-05-20', @dept_it, @branch, @pos_staff, 1, 'complete'
WHERE NOT EXISTS (SELECT 1 FROM employees WHERE emp_code = 'DEMO-004');

INSERT INTO employees (emp_code, full_name, personal_email, phone, join_date, department_id, branch_id, position_id, is_active, profile_status)
SELECT 'DEMO-005', 'عبدالرحمن يوسف الشهري', 'demo5@example.test', '0500000005', '2019-11-05', @dept_hr, @branch, @pos_staff, 1, 'complete'
WHERE NOT EXISTS (SELECT 1 FROM employees WHERE emp_code = 'DEMO-005');

SET @emp1 := (SELECT id FROM employees WHERE emp_code = 'DEMO-001' ORDER BY id LIMIT 1);
SET @emp2 := (SELECT id FROM employees WHERE emp_code = 'DEMO-002' ORDER BY id LIMIT 1);
SET @emp3 := (SELECT id FROM employees WHERE emp_code = 'DEMO-003' ORDER BY id LIMIT 1);

-- 5) Demo users (bcrypt hash of "Demo@2026")
SET @hash := '$2y$10$1duJV..2pApqVXgueNAXIe4.THFWqvn6G4VC4yK.mCbw0Ajw5hqLm';

INSERT INTO users (username, email, password_hash, employee_id, status, must_change_password, permissions_version)
SELECT 'demo_admin', 'demo_admin@example.test', @hash, @emp1, 'active', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'demo_admin');

INSERT INTO users (username, email, password_hash, employee_id, status, must_change_password, permissions_version)
SELECT 'demo_hr', 'demo_hr@example.test', @hash, @emp2, 'active', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'demo_hr');

SET @admin_id := (SELECT id FROM users WHERE username = 'demo_admin' ORDER BY id LIMIT 1);
SET @hr_id    := (SELECT id FROM users WHERE username = 'demo_hr' ORDER BY id LIMIT 1);
SET @role_admin := (SELECT id FROM roles WHERE name = 'Admin' ORDER BY id LIMIT 1);
SET @role_hr    := (SELECT id FROM roles WHERE name = 'HR' ORDER BY id LIMIT 1);

INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (@admin_id, @role_admin), (@hr_id, @role_hr);

-- 5b) Conventional 'sysadmin' demo account (anonymized) so data-dependent
-- tests that reference this username can run on the demo dataset.
INSERT INTO users (username, email, password_hash, employee_id, status, must_change_password, permissions_version)
SELECT 'sysadmin', 'sysadmin_demo@example.test', @hash, @emp3, 'active', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'sysadmin');
SET @sys_id := (SELECT id FROM users WHERE username = 'sysadmin' ORDER BY id LIMIT 1);
INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (@sys_id, @role_admin);

-- 6) Demo template + criteria + sections
INSERT INTO form_templates (template_name, template_description, target_type, evaluation_mode, evaluation_frequency, is_active, created_by, updated_by, version, created_at, updated_at)
SELECT 'قالب تقييم تجريبي (عام)', 'قالب بسيط للعرض التجريبي فقط', 'employee', 'general', 'yearly', 1, @admin_id, @admin_id, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM form_templates WHERE template_name = 'قالب تقييم تجريبي (عام)');
SET @tpl := (SELECT id FROM form_templates WHERE template_name = 'قالب تقييم تجريبي (عام)' ORDER BY id DESC LIMIT 1);

INSERT INTO criteria (template_id, criterion_name, criterion_description, criterion_weight, order_index)
SELECT @tpl, 'الأداء الوظيفي', 'تقييم الأداء العام للموظف', 100, 0
WHERE NOT EXISTS (SELECT 1 FROM criteria WHERE template_id = @tpl AND criterion_name = 'الأداء الوظيفي');
SET @crit := (SELECT id FROM criteria WHERE template_id = @tpl AND criterion_name = 'الأداء الوظيفي' ORDER BY id LIMIT 1);

INSERT INTO criteria_sections (criterion_id, section_name, evaluation_type, min_value, max_value, section_weight, allow_notes, order_index)
SELECT @crit, 'جودة العمل', 'percentage', 0, 100, 60, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM criteria_sections WHERE criterion_id = @crit AND section_name = 'جودة العمل');

INSERT INTO criteria_sections (criterion_id, section_name, evaluation_type, min_value, max_value, section_weight, allow_notes, order_index)
SELECT @crit, 'الالتزام بالدوام', 'percentage', 0, 100, 40, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM criteria_sections WHERE criterion_id = @crit AND section_name = 'الالتزام بالدوام');

-- 7) One completed evaluation (so the evaluations list is not empty)
INSERT INTO evaluations
    (template_id, entity_type, entity_id, status, evaluation_date, evaluation_type,
     evaluated_employee_id, evaluator_employee_id, evaluator_name, evaluator_title,
     employee_name, employee_code, branch_name, department_name, position_name,
     final_score, final_grade_label, final_grade_value, created_by_user_id, created_at, updated_at)
SELECT @tpl, 'employee', e.id, 'completed', '2026-12-01', 'annual',
       e.id, @emp1, 'مدير النظام', 'مدير النظام',
       e.full_name, e.emp_code, COALESCE(b.name, ''), COALESCE(d.name, ''), COALESCE(p.title, ''),
       85.00, 'جيد جداً', 85.00, @admin_id, NOW(), NOW()
FROM employees e
LEFT JOIN branches b ON b.id = e.branch_id
LEFT JOIN departments d ON d.id = e.department_id
LEFT JOIN positions p ON p.id = e.position_id
WHERE e.emp_code = 'DEMO-003'
  AND NOT EXISTS (
      SELECT 1 FROM evaluations x
      WHERE x.evaluated_employee_id = e.id
        AND x.template_id = @tpl
        AND x.evaluation_date = '2026-12-01'
  );

SET FOREIGN_KEY_CHECKS = 1;
