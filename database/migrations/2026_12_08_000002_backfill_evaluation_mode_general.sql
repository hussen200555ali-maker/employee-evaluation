-- Phase 2 / Task 1: normalize legacy modes to general
START TRANSACTION;
UPDATE form_templates SET evaluation_mode = 'general' WHERE evaluation_mode IN ('numeric','mixed');
COMMIT;
