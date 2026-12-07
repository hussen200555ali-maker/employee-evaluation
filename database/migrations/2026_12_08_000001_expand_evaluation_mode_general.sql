-- Phase 2 / Task 1: expand evaluation_mode enum to include general
ALTER TABLE form_templates
  MODIFY evaluation_mode ENUM('numeric','descriptive','mixed','general') NOT NULL DEFAULT 'general';
