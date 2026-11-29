# SyndaMorph WordPress API Consumer POC

Minimal WordPress plugin demonstrating **WordPress → remote Node HTTP API → simulated production-team job → Gutenberg draft**.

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

- No actual AI, Playwright, CSS fidelity, ZIP delivery, or lease.
- Jobs are volatile and restarting the backend loses their state.
- Each import creates a separate **draft** intentionally; no in-place updates in this architecture-only experiment.
- Administrator-only WordPress AJAX using a nonce; the shared backend POC key is server-side only.
- Run against a disposable WordPress site. Do not install alongside production SyndaMorph for a production workflow.

## Real HTML workflow (v0.0.3)

From **Tools → SyndaMorph API POC**, select **Real HTML → Gutenberg**, enter a title and simple HTML source, and submit the job. The Node server performs real deterministic source conversion, and the consumer imports the returned editable native Gutenberg blocks as a new draft. Use **Mock AI team** to compare with the original baseline.

The initial HTML subset is intentionally restricted to plain-text `<h1>`–`<h6>` and `<p>` elements with no attributes or nested markup. Unsupported input fails explicitly. No real AI, Playwright, styling or production SyndaMorph compiler migration is included yet.

The Plesk Node app must be updated to the matching backend revision before running the HTML workflow. Keep the admin-configured HTTPS backend URL and key unchanged when upgrading this plugin.

## v0.0.4 Gutenberg import patch

Permit whitespace-only freeform blocks created by WordPress `parse_blocks()` between top-level Gutenberg blocks. Reject non-whitespace freeform HTML and unsupported block types as before.
