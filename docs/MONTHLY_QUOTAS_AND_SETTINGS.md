# Global backend settings compatibility — migration POC

The consumer now exposes a read-only `provider_settings` AJAX task using `GET /api/capabilities/ai/settings`, alongside its earlier live `model_catalog` task.

`includes/production-model-catalog.php::smpc_models_settings_compatible()` maps provider metadata into the original SyndaMorph-style settings keys: `provider`, `model`, `maxJobUsd`, `inputPrice`, `outputPrice`, and `pricingSource`. It also includes explicit configuration/enablement flags and credential **presence only**. Credentials are not returned or stored in this adapter.

The backend independently enforces `monthlyUsdLimit` for each scoped consumer. The WordPress consumer does not set this quota; an operator provisions it on the backend. The existing SyndaMorph per-job cost calculation and autonomous collaboration decisions remain within WordPress.

This is a POC-compatible settings shape, not a migration of the actual SyndaMorph AI settings dashboard. No paid requests, production deployment, or changes to any `main` branch occurred.
