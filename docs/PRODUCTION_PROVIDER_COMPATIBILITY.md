# Real SyndaMorph provider contract — migration mapping

**Actual source inspected:** `gnznovus/SyndaMorph` on `feat/secure-gateway-leasing-v1`, particularly `plugin/includes/ai-models.php::syndamorph_models_generate()` and `plugin/includes/production-collaboration.php`.

This experimental branch now has `includes/production-generation-adapter.php`, implementing the **same positional call signature** as the original SyndaMorph provider adapter:

```php
smpc_models_generate_compatible(
  $provider, $model, $system, $input, $max_tokens,
  $stream, $on_delta, $images, $cache_prefix
);
```

It maps the model reply back to the original expected return keys `text`, `model`, `usage`, and `metering`; failed/incomplete provider output maps to WP_Error with `usage`, `stopReason`, and `outputTokens`.

## Ownership preserved

- The WordPress POC `includes/shared-team.php` retains its simplified four-role test harness. It **now calls the real-generation-shaped adapter**, which uses generic backend inference.
- SyndaMorph's actual production collaboration, prompts, tool follow-up, Gutenberg compiler, QA/surgery, learning, history and acceptance logic are NOT copied or recreated in this POC. Their compatibility is inspected at their provider boundary.
- Streaming mode uses `includes/production-generation-stream.php` and generic `/api/capabilities/ai/generate-stream` over PHP cURL. Deltas are delivered through the existing callback concept; final usage and errors are reconstructed.
- Image evidence (base64 PNG/JPEG, up to four), max token request and cache-prefix system content pass through the generic provider backend.
- All tests use offline fixtures. No paid requests or staging deployment took place.

## Remaining migration risks / non-goals for this iteration

1. Full production-engine replay with real SyndaMorph code has **not** happened. It is important not to claim the POC's simplified agent team is an equivalent replacement.
2. Existing WordPress provider catalog, credential configuration UI, provider-budget reads, and legacy direct-provider HTTP calls remain untouched in the actual SyndaMorph repository.
3. The POC backend model is configured centrally; attempting a different model is rejected rather than silently rerouted. Production provider routing/catalog contracts need integration.
4. Current POC job history is short-lived, and paid phase retry is intentionally fail-closed pending durable idempotency/usage accounting.
5. Plesk reverse-proxy SSE and PHP callback behavior require live staging confirmation.

### Test commands

`php -l syndamorph-poc-consumer.php`

`php -l includes/production-generation-adapter.php`

`php -l includes/production-generation-stream.php`

`php tests/production-generation-adapter-test.php`

`php tests/shared-team-test.php`

**Baseline protection:** all changes confined to `feat/shared-capability-migration-poc`, and neither repository's `main` nor the actual SyndaMorph repository was modified.
