# Consumer-facing global model catalog and usage — migration POC

Branch: `feat/shared-capability-migration-poc`. The original working `main` is untouched.

## Read-only model catalog

`includes/production-model-catalog.php` reads `GET /api/capabilities/ai/catalog` from the generic backend and maps the response into the existing SyndaMorph-compatible `{provider,models,stale,has_more,checked_at,settings}` shape.

The consumer does **not** hold the Anthropic provider API key, update backend-selected prices, enable paid execution, or silently switch models. Backend policy is authoritative. Unknown-priced models are never assigned invented rates. The first-page-only discovery flag remains visible.

The POC admin exposes **Inspect AI models** to show the returned metadata. This is read-only; the actual SyndaMorph provider settings UI has not been rewritten.

## Usage observation

The POC admin exposes **Backend usage** using `GET /api/capabilities/ai/usage`. It reports the backend's single-consumer journal totals and estimated model cost, not SyndaMorph's per-job history.

SyndaMorph's full production collaboration and local cost cutoff remain in WordPress. The backend supplies generic provider-side metering. Neither the POC job history nor this backend journal is production-grade billing.

## Compatibility and safety

- Non-streamed generation responses can be up to 120 KB; the WordPress API response ceiling was raised to 256 KB for the generic generation route.
- Read-only model and usage requests are authenticated server-to-server.
- User action and explicit backend paid-mode enablement are still required for real paid inference.
- No new paid test, Plesk deployment, or changes to the real SyndaMorph repository were made.
- The simplified WordPress POC team remains an integration harness; only its provider-adapter signature is modelled on the actual SyndaMorph generation function.

## Verification

`php tests/production-model-catalog-test.php` checks selected-model mapping, pricing preservation, max output token metadata, rejection of provider mismatches, and no provider key. Existing production-signature and four-agent tests remain active.

**Open for subsequent integration:** scoped consumer authentication, true multi-consumer accounting, full catalog pagination, provider budget snapshot parity, live SSE and Chromium tests, and a real SyndaMorph engine replay.

## Visual evidence from shared browser tool

The **Inspect HTML in Chromium** action sends `includeScreenshots:true` for mobile and desktop viewports. The WordPress consumer receives bounded PNG base64 images and generic measurements, previews the screenshots in the admin UI, and deliberately omits base64 from the raw JSON display.

The backend does not judge whether the design is good or compile Gutenberg. The consumer still owns visual acceptance and its own publishing decisions. This POC restricts source HTML to plain headings and paragraphs; production SyndaMorph's existing Playwright and comparison workflow is not replaced by the demonstration.

## Scoped consumer credential

The migration POC now sends `X-Consumer-Key` for backend capability calls (including SSE), rather than the backend's operator `X-API-Key`. The WordPress settings field is therefore a **consumer capability key**.

The backend must provision a matching consumer ID/secret with the relevant scopes: `ai:execute`, `browser:inspect`, `catalog:read`, `usage:read`; add `jobs:legacy` only to compare the old `/api/jobs` workflow. No provider or operator key should be stored in WordPress for the migrated architecture.

No live staging credentials or provider API calls were configured by these commits; existing POC `main` remains unchanged.
