# Final offline migration gate — 2026-11-29

**CI evidence:** `cross-repo-contract` and `static` jobs passed in GitHub Actions run `46231317568`.

The cross-repo job now does **both**:

- Calls the actual SyndaMorph `plugin/includes/ai-models.php::syndamorph_models_generate()` via a fixture, and compares the resulting text, model, caching usage, provider metering and token-limit WP_Error data to the POC consumer's original-signature adapter using the real backend HTTP server and an injected fake provider. PHP streaming callbacks and final result are verified in the same test. No paid provider network call is made.
- Independently runs SyndaMorph's existing `tests/real-ai-poc-test.php` file from its experimental branch, unchanged. Its AI Team, compiler, visual QA, Adaptive Surgery and persistent learning fixture assertions passed. This regression proves the original engine remains internally valid, **not** that the real engine has already been connected to the shared backend.

**What is ready for human staging review:** the new provider boundary, streaming contract, vision inputs, model configuration read API, backend auth scopes, quota reservation, request-claim protection, usage metering and generic Chromium inspection.

**What remains unproven:** real SyndaMorph execution against a deployed generic provider, actual Plesk SSE behavior, live browser image evidence, multi-worker persistence, paid provider outcomes and automatic recovery. This experimental consumer is not a drop-in production replacement for SyndaMorph and should never replace its collaboration engine.

No production deployment, paid AI call, `main` merge, or SyndaMorph release was performed.
