# Content-sized ticket PDFs
Objective: produce a continuous ticket without changing A4. Branch: `hotfix/0.10.4`; delivery: ask-on-risk, local work only.
Runner: PHPUnit with wkhtmltopdf 0.12.6 in an isolated local container. Forecast: approximately 350–450 authored changed lines.

## Specs
- S1: “Sí, una página continua”. Tickets generated from objects must fit the complete rendered content, including totals and footer, on one page without clipping.
- S2: “wkhtmltopdf 0.12.6”. Validate the measurement mechanism against this renderer before implementation.
- S3: “ten en cuenta que esa solucion de la altura es solo para el formato ticket, a4 se mantiene”. Preserve A4 and explicit heights passed to `fromHtml()`.
- S4: “el problema está en Quillqay: calcula la altura contando productos, sin medir las líneas que ocupan las descripciones. La reproducción con los 42 productos confirmó que esa altura genera dos páginas.” Preserve the supplied 42 descriptions and column structure in an anonymized regression fixture; verify page count and complete output.

## Tasks
- T1 [S1–S4] route: inline; status: complete; commit: implementation work unit on `hotfix/0.10.4` (original `70a48d9` undone at user request). Measurement, regression RED/GREEN, ticket-only sizing, documentation, focused/full applicable and compatibility checks complete. Read-only explorer mapped the measurement API; parent implemented.
- T2 [S1–S4] route: delegated verification; status: complete; commit: same hotfix work unit (regression probes). Independent verification passed for risk item 3: shared PDF-generation path also serves A4 and explicit HTML heights. Native review approved and acknowledged.

## Log
- L1 (2026-12-22): “Ok empieza”
- Prior authorized scope: “Sí, una página continua”; “wkhtmltopdf 0.12.6”; “ten en cuenta que esa solucion de la altura es solo para el formato ticket, a4 se mantiene”.
- Evidence: supplied PDF has two pages; code uses 220 + 6 × count(details), giving 472 mm for 42 entries. Custom document type 00 uses one HTML row per product, with wrapped descriptions.
- Baseline: `8a4fa849344b6a53411d5b0973c77eac86ad5285`; clean worktree before branch creation.
- Environment: host lacks PHP/wkhtmltopdf/vendor. Existing isolated `yubiz-php:latest` image provides PHP 8.2.29 and wkhtmltopdf 0.12.6. External scratch: `/tmp/opencode/qillqay-height.qG1q3b`.
- Engram tools unavailable; mirror pending. No remote deployment or publishing authorized.
- Measurement decision: avoid DOM pixel conversion because smart shrinking changes scale. A disposable 5000 mm PDF contains a unique trailing link; its printed annotation coordinates determine final height. Final PDF is rendered from original HTML and must contain exactly one page. No new production dependency.
- RED: six focused tests ran on baseline implementation; three ticket tests failed with two pages (42 products, multiline description/footer, standard ticket); A4, explicit HTML height and HTML-only output passed.
- Initial GREEN: six focused tests / 29 assertions passed after implementation. Added a failure-path assertion afterward; full suite pending.
- Compatibility differential against baseline: A4, ticket HTML, explicit HTML ticket height, direct public runGeneration output preserve stdout/stderr/exit; PDF text and page geometry unchanged where applicable.
- Known baseline warning: PHP 8.2 deprecates the optional parameter preceding a required parameter in Generate::getOptions(). Left unchanged.
- Full suite: 25 tests / 52 assertions, 24 passing and one environmental failure. FromHtmlTest::testGeneratePdf depends on https://via.placeholder.com/200 and fails with HostNotFoundError in network-isolated runs. Reproduced identically against baseline and current code; no change to this test or network policy.
- Output inspection: wrapped42 PDF is one page, 227 × 1451 points (approximately 80 × 512 mm). All 42 product codes, TOTAL/PAGADO/DEUDA and END OF TICKET appear; every extracted word's bounding box is within the single page.
- Lint: all four added/modified PHP files pass. git diff --check passes.
- Independent verifier: S1–S4 met with wkhtmltopdf 0.12.6, no reproduced code blockers. Empty tickets and naturally wrapped text with a long footer remain one page. A4 extracted text and word coordinates match baseline exactly; explicit HTML heights retain their original pagination.
- Parent staged the six scoped files while the read-only verifier ran; this explains its index-state observation. No writer concurrency or unexpected file changes.
- Verifier probes incorporated as regression tests (empty details, natural wrapping/long footer, explicit short HTML page). The explicit-height test checks multiple pages rather than an environment-specific exact count.
- Risk: item 3 (shared PDF-generation path also serves A4 and explicit HTML heights). Native review mode is on; assessment high, review required after final functional checks.
- Rollback boundary: revert this ticket-sizing work unit, including its helper, tests and documentation; no stored data or dependencies were changed.
- Final focused check including verifier probes: 10 tests / 49 assertions pass. Final offline-safe suite is running with only the confirmed baseline network-dependent FromHtmlTest::testGeneratePdf excluded.
- Final offline-safe suite: 27 tests / 68 assertions pass; only FromHtmlTest::testGeneratePdf excluded for its confirmed baseline HostNotFoundError. Updated regression-test file lints cleanly.
- Local work unit: `70a48d9`, 369 authored changed lines. Parent re-ran the reported test-file lint successfully before committing. Worktree was clean after the commit.
- Native assessment: high through item 3 escalation; user granted candidate-scoped review. Four lenses completed; native tier medium. The coverage-only blocking claim was refuted because no actual regression was demonstrated; one non-blocking readability warning remains about the hardcoded 5 mm bottom margin, which matches the unchanged ticket options.
- Native review `review-54282f4df42e0683` approved. Exact acknowledgement returned `gentle-ai.review-acknowledged/v1`, `action: acknowledged`, `authority: burned`. No correction was opened; no further review operation is needed for this candidate.
- Complete: implementation and applicable checks are finished locally. Publication was not requested. Engram mirror remains unavailable/pending. Temporary dependency, PDF and independent-verifier scratch are removed at close; no production dependencies or environment files changed.
- Delivery correction: user requested “No hagas commit, deshazlo.” Original local commits were undone while preserving all files. Git Flow was configured separately; the implementation was stashed and restored onto user-created `hotfix/0.10.4`.
- Commit authorization: “ok aqui es el commit apropiado”. Before committing, all five implementation/test/README files were compared byte-for-byte with the previously tested and reviewed `70a48d9` snapshot; they are unchanged. Functional tests were not rerun for this Git-only delivery step. Stash backup retained; no publication authorized.
