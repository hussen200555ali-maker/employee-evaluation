-- Phase 2 / Task 1: tighten enum after backfill (run only after verifying no numeric/mixed rows)
ALTER TABLE form_templates
  MODIFY evaluation_mode ENUM('descriptive','general') NOT NULL DEFAULT 'general';
