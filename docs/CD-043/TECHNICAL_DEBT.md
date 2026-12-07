# CD-043 — Technical Debt

## 2026-12-08 — Phase 2 (Tasks 1-3) test expectations drift (intentional rule changes)

The following runner failures are **expected** after Phase 2 Tasks 1-3 (mode unification + descriptive unification + 99.99 auto-adjust). They are not regressions in runtime behavior; they reflect outdated test expectations. **Do not "fix" the product to satisfy them.** Update the tests in a dedicated cleanup commit after Phase 2 Task 4 is approved/completed.

- `DescriptiveTemplatesTest` (2/5, baseline impact +2 failures vs pre-Phase-2): 
  - `testValidateWeightsAllowsDescriptiveWithout100Percent` — fails because the fixture includes a non-text section; Phase 2 now rejects non-text sections in descriptive templates (only `text/textarea` allowed). Update fixture to text/textarea.
  - `testValidateWeightsRequiresOverallGradeForDescriptive` — fails because Phase 2 removed the requirement for an `overall_grade` section inside descriptive templates (overall grade is selected dynamically at evaluation input). Remove/replace this expectation.
  - `testOverallGradeCalculatesCorrectlyForDescriptive` (pre-existing baseline failure: expected 100.0 got 0.0) — unrelated to Phase 2; investigate separately.

- `TemplateEvaluationMetadataTest` (0/1): expects legacy `mixed` mode persistence; Phase 2 unified `numeric/mixed` into canonical `general`. Update test to assert `general`.

Baseline reference: `tests/runner.php` EXIT=255 (unchanged). Documented per Phase 2 directive.
