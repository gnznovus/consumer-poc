# Migration integration gate — real source contract replay

This branch is a transport migration experiment, **not** a replacement for SyndaMorph's AI Team.

## Automated, no-paid cross-repository test

The `cross-repo-contract` job in `.github/workflows/migration-checks.yml` checks out three distinct sources:

1. `gnznovus/consumer-poc` on `feat/shared-capability-migration-poc`.
2. `gnznovus/backend-poc` on `feat/shared-capability-migration-poc`.
3. **The actual SyndaMorph source**, `gnznovus/SyndaMorph` on `feat/secure-gateway-leasing-v1`, including `plugin/includes/ai-models.php`.

`tests/production-contract-replay.mjs` starts the **actual Node POC HTTP server** with an injected offline model fixture, temporary encrypted provider configuration, isolated consumer credentials, at-most-once claims, quota journal and usage ledger.

`tests/production-contract-replay.php` loads the **real SyndaMorph generation function** in a WordPress shim to produce a reference result. It loads the POC consumer's actual `smpc_remote` transport and `smpc_models_generate_compatible` adapter, then executes an HTTP roundtrip against the backend. It compares normalized text, model, all four usage counters, metering, and token-limit WP_Error usage. It also checks streamed delta callbacks against the final SSE result when PHP cURL is available.

This test uses fake provider results exclusively. It does **not** exercise the real SyndaMorph job orchestrator, surgery/repair loops, Gutenberg compiler, autonomous QA, browser environment, real model pricing/availability or live Plesk proxy. It is a **generation boundary compatibility replay**, not a full engine integration verdict.

## Staging gate (not performed)

Stage the two experimental POC branches separately from the existing live proof-of-concept and SyndaMorph WordPress install. Provision:

- A distinct HTTPS backend origin and a distinct POC WordPress site.
- Separate backend operator key and consumer-scoped key with `ai:execute`, `browser:inspect`, `catalog:read`, `usage:read` scopes and a conservative monthly spending limit.
- Persistent encrypted provider configuration, request-claims directory, quota journal and usage journal; restrictive filesystem permissions.
- Chromium/Playwright installed and isolated; proxy configured for unbuffered SSE, bounded request bodies and sensible timeouts.
- Explicit approval of any paid Anthropic test; run mocked/auth/quotas/browser checks before paid tests.
- Production SyndaMorph regression suite, including original collaboration, output fidelity, Gutenberg compilation, adaptive surgery and mobile visual QA, before adapting the real plugin provider integration.

**Never merge or release these experimental branches automatically.** Neither POC `main` nor SyndaMorph `main` is modified in this step. A SyndaMorph version bump would require explicit approval and a GitHub release/tag/ZIP for the updater.
