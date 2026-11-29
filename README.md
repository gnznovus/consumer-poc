## Architecture POC findings (2026-11-29)

**Feasibility verdict: PASS (POC).** See [evidence matrix and lead handoff](docs/ARCHITECTURE_POC_RESULTS_2026-11-29.md). A React-initiated real AI job completed; the WordPress-initiated real AI job traversed all four phases and returned an intentional validator rejection, proving the round trip and error reporting. Gutenberg draft import was verified separately with the mock pipeline. **A real-AI result imported through WordPress has not been demonstrated**; the POC is not a production-readiness certification.

# SyndaMorph WordPress API Consumer POC

Minimal WordPress plugin demonstrating **WordPress → authenticated remote Node API → mock, deterministic HTML or paid AI team → editable Gutenberg draft**.

This is a standalone, disposable experiment. It does not replace or alter SyndaMorph or Unpacker.

## Installation

1. Install this folder as a WordPress plugin (or ZIP its contents into a folder named `syndamorph-wp-consumer-poc`).
2. Activate **SyndaMorph API Consumer POC**.
3. Open **Tools → SyndaMorph API POC** and enter the **Backend URL** and matching **API key** in the connection form. Click **Save connection**.
4. Enter title/brief → **Run mock AI team** → **Refresh job** until complete → **Import Gutenberg draft**.

The connection form persists the URL and key in WordPress options (POC only). The key is never re-displayed in the form; leave the field empty to keep it, or enter a new value to replace it. No `wp-config.php` changes are needed.

`http://127.0.0.1:3105` works only if WordPress and Node run on the **same machine**. For remote WordPress, use a reachable **HTTPS** backend origin. The API key remains server-side and is not exposed to browser JavaScript.

## What this proves

- Authentication and data exchange between WordPress PHP and a separate Node.js server.
- An API-driven multi-phase mock production job.
- A returned `core/group`, `core/heading`, `core/paragraph`, `core/buttons` and `core/button` Gutenberg document saved as an editable WordPress draft.

## Limitations

- Real Anthropic execution is available through the backend, but full production-grade AI collaboration, Playwright integration, CSS fidelity, ZIP delivery, and lease handling remain out of scope.
- Jobs are volatile and restarting the backend loses their state.
- The first import of each backend job creates a **draft**; repeat imports of the same job return the existing page. There is no in-place content synchronization.
- Administrator-only WordPress AJAX using a nonce; the shared backend POC key is server-side only.
- Run against a disposable WordPress site. Do not install alongside production SyndaMorph for a production workflow.

## Real HTML workflow (v0.0.3)

From **Tools → SyndaMorph API POC**, select **Real HTML → Gutenberg**, enter a title and simple HTML source, and submit the job. The Node server performs real deterministic source conversion, and the consumer imports the returned editable native Gutenberg blocks as a new draft. Use **Mock AI team** to compare with the original baseline.

The initial HTML subset is intentionally restricted to plain-text `<h1>`–`<h6>` and `<p>` elements with no attributes or nested markup. Unsupported input fails explicitly. No real AI, Playwright, styling or production SyndaMorph compiler migration is included yet.

The Plesk Node app must be updated to the matching backend revision before running the HTML workflow. Keep the admin-configured HTTPS backend URL and key unchanged when upgrading this plugin.

## v0.0.4 Gutenberg import patch

Permit whitespace-only freeform blocks created by WordPress `parse_blocks()` between top-level Gutenberg blocks. Reject non-whitespace freeform HTML and unsupported block types as before.


## Experimental real-AI backend mode (live transport validated)

The WordPress UI now offers **Real AI team (experimental, paid)**. It submits the same strict text-only HTML subset with `mode: "ai"` over the existing authenticated HTTPS connection, polls the asynchronous backend job, and permits the named `anthropic-ai-poc-v1` result through the existing native Gutenberg block allowlist. Failed jobs report their sanitized backend error and are not importable. All imports remain administrator-only drafts.

The Anthropic key and exact model ID are configured **only on the separate Node backend**, never in the WordPress connection form. Install matching `backend-poc` and `consumer-poc` revisions first. The paid model execution and WordPress round trip were subsequently observed; this does **not** prove a successful real-AI draft import, visual fidelity, the production SyndaMorph compiler or Adaptive Surgery. The backend's real-AI mode is limited to a four-call experimental team with a strict heading/paragraph compiler. Paid execution requires separately approved budget/configuration and verification. Keep existing mock and deterministic HTML workflows as controls.

## Backend-managed AI credentials (November 29 POC update)

Real-AI provider credentials, model IDs, token rates, and the per-job estimated budget are now entered via the **`backend-poc` React dashboard**, not WordPress and not Plesk's Anthropic environment variables. The WordPress consumer still uses its existing authenticated **Backend URL + API key** connection and the existing `ai` workflow. No WordPress plugin code update is needed for this backend configuration milestone.

First save a provider API key in the backend dashboard, refresh the live Anthropic model catalog, select the exact model ID, let backend-managed reference pricing populate automatically, set the job budget, then explicitly enable paid execution when authorized. The backend never returns the provider key to WordPress. The budget is a conservative admission estimate, **not guaranteed billing or an account-wide spending limit**. Do not run paid jobs before `backend-poc` tests, deployment, and authorization have been verified.

## v0.0.5 — Real AI end-to-end WordPress test

The consumer now provides a dedicated **Real AI team (experimental, paid)** workflow. Use the backend's existing saved provider configuration, model, pricing, and per-job budget; **do not enter the Anthropic credential in WordPress**.

1. In **Tools → SyndaMorph API POC**, retain the previously saved backend HTTPS URL and transport API key.
2. Select **Real AI team (experimental, paid)** and enter the representative strict HTML fixture (plain `h1`–`h6`/`p` only).
3. Click **Run real AI team (paid)** **once**. The consumer submits one authenticated job, then polls its status every 2.5 seconds for up to three minutes; it never resubmits the paid job automatically. On timeout or transport failure, use **Refresh job**.
4. Inspect the job evidence summary (phase history, provider usage count, input/output tokens, selected model, estimated cost, Gutenberg block count); optionally expand **Raw backend job JSON**.
5. Once the backend reports `completed`, click **Import Gutenberg draft** manually, then **Open Gutenberg draft** to inspect editable headings and paragraphs. Failed and running jobs cannot be imported.

The consumer prevents repeat imports from the same backend job ID by returning a previously created page instead of inserting a new one (POC-level idempotency; not a concurrent import transaction). WordPress remains draft-only on initial import, with admin capability + AJAX nonce checks and a native Gutenberg block allowlist. Existing `mock` and `html` workflows remain available.

**Verification required:** Upgrade the plugin files to this revision on a disposable WordPress instance; test real AI submit, automatic status refresh, Gutenberg draft creation, editor edit/save, and frontend preview. This POC is still text-only and does not yet validate real Playwright capture, visual fidelity, Adaptive Surgery, or durable backend job storage. A paid test consumes provider allowance even if it fails.
