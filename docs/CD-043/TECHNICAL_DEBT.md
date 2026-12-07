# CD-043 ? Technical Debt

## 2026-12-08 ? Phase 2 (Tasks 1-3) test expectations drift (resolved)

The following runner failures were **expected** after Phase 2 Tasks 1-3 (mode unification + descriptive unification + 99.99 auto-adjust). They were not runtime regressions; they reflected outdated test expectations.

**Status (2026-12-08, post Task 4): updated in a dedicated test-alignment change (pending commit approval).**

- `DescriptiveTemplatesTest` — **updated (now 5/5 pass)** to match Phase 2 rules:
  - Descriptive accepts only `text`/`textarea` sections.
  - Descriptive rejects `numeric/percentage/grade/boolean/overall_grade` in template structure.
  - No `overall_grade` section required inside descriptive template (overall grade is selected dynamically at evaluation input).
  - General (non-descriptive) still enforces 100% weight total.
  - Text sections still do not affect numeric score calculation.

- `TemplateEvaluationMetadataTest` (Controllers + Models) — **updated (now 1/1 pass each)** to match Phase 2 rules:
  - Canonical mode is `general` (not `mixed`/`numeric`).
  - Saving `general` persists as `general`.
  - Legacy `mixed`/`numeric` inputs normalize/persist as `general`.

Baseline reference: `tests/runner.php` EXIT=255 (unchanged). The two Phase-2-affected tests now pass; remaining failures (if any) are pre-existing baseline items unrelated to Phase 2.