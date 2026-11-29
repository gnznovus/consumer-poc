# Consumer-owned Workflow Migration POC — Iteration 1

Branch only: `feat/shared-capability-migration-poc`. The original POC on `main` is unchanged.

## What this iteration proves in code

Select **Consumer-owned AI workflow (paid, migration branch)** under Tools → SyndaMorph API POC.

1. WordPress validates the administrator's **plain h1–h6 / p source HTML**.
2. WordPress constructs the model's system instruction and task prompt.
3. WordPress calls **generic** `POST /api/capabilities/ai/text` on the backend over authenticated server-side HTTP.
4. Backend performs **one** model inference, returning text and usage without generating Gutenberg or interpreting role decisions.
5. WordPress validates the model output against source elements and literal visible text. Any mismatch is `consumer_validation_rejected`, with no import.
6. WordPress (not backend) compiles accepted source into native Gutenberg heading/paragraph blocks and records a short-lived per-admin POC result.
7. Administrator explicitly presses **Import Gutenberg draft** to create a WP draft. Reimport of the same job finds the existing draft.

This is a focused **single-step architecture slice**, **not** the complete Boss/Designer/Developer/Validator orchestration. The existing old paid four-stage `ai` mode remains present for comparison, but it is an architecture anti-pattern for the target global backend.

## Files changed

- `syndamorph-poc-consumer.php`: generic transport route, paid consumer-owned workflow, strict local validation, local Gutenberg compiler and one-hour transient for import.
- `assets/admin.js`: distinct paid migration mode and accurate result messages.
- `tests/shared-workflow-test.php`: offline parser/compiler regression assertions.

Run: `php -l syndamorph-poc-consumer.php`, `php tests/shared-workflow-test.php`, `node --check assets/admin.js`.

### Acceptance

- Backend has **zero** Gutenberg, agent, validation or SyndaMorph-specific dependencies on its generic endpoint.
- Consumer controls prompts, output acceptance and draft creation.
- No Anthropic credential enters the WordPress site.
- Rejected model output cannot create a draft.
- Existing `mock`, `html` and `ai` baseline paths remain available unchanged.
- No paid test is run automatically.

### Deployment note

Neither migration branch is deployed merely because it was pushed. The live `poc.syndacast.com` service may still run `main`, **which lacks the new capability route**. Use a separately staged migration backend; pointing the migration plugin at unchanged `main` will yield HTTP 404. Do not overwrite either baseline environment.

### Limitations

- Synchronous WordPress request with 55-second timeout; suitable only for this single-step POC, not prolonged production workflows.
- WP one-hour transient, not durable job history.
- Model may reject or produce imperfect output, and consumer properly fails closed.
- Backend still contains the old four-stage POC for compatibility; it should not be extracted into the global provider product.
- No consumer-level quota, price billing guarantee, durable ledger, scoped JWT or browser tool endpoint yet.

No production SyndaMorph or Unpacker code changes.

## Iteration 2 — Full consumer-owned team and browser tool

- New mode: **Consumer-owned four-agent AI team (paid)**, distinct from the single-inference `shared` experiment and legacy backend-owned `ai` reference mode.
- `includes/shared-team.php`: WordPress owns phase instructions, four model handoffs, output contracts, usage history, exact-source validation, local Gutenberg compilation and final acceptance. Each phase is one explicit AJAX request against generic `/api/capabilities/ai/text`.
- `assets/admin.js`: runs the four queued consumer-owned phases sequentially using the existing polling UI; failed jobs never enable import.
- `browser_inspect`: sends bounded source HTML to generic `/api/capabilities/browser/inspect`; WordPress displays DOM evidence (no SyndaMorph-specific browser operation in the backend).
- `tests/shared-team-test.php` exercises role ownership and final acceptance without WordPress or provider calls; CI runs this alongside existing parser/compiler and syntax checks.

**Important constraints:** Consumer checkpoints live in one-hour WordPress transients, and phase requests are serialized by per-job option locks. A crashed/ambiguous paid phase fails closed and may require manual investigation; do **not** rerun it blindly. The per-phase API uses one 55-second PHP request, not an asynchronous production queue. Multi-admin access, indefinite history, complete SyndaMorph collaboration logic, autonomous repair, production browser screenshots and actual Plesk paid execution are intentionally unproven in these POCs.

**Deployment:** Do not use baseline `poc.syndacast.com` for this branch. It must be staged separately. Branch creation and GitHub CI do not deploy code or authorize paid calls.
