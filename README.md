# SyndaMorph WordPress API Consumer POC

Minimal WordPress plugin demonstrating **WordPress → remote Node HTTP API → simulated production-team job → Gutenberg draft**.

This is a standalone, disposable experiment. It does not replace or alter SyndaMorph or Unpacker.

## Installation

1. Install this folder as a WordPress plugin (or ZIP its contents into a folder named `syndamorph-wp-consumer-poc`).
2. Put the following in `wp-config.php` **before** WordPress boots:

   ```php
   define('SYNDAMORPH_POC_API_URL', 'http://127.0.0.1:3105');
   define('SYNDAMORPH_POC_API_KEY', 'the-secret-used-by-the-Node-backend');
   ```

   `127.0.0.1` works only when WordPress and the Node process run on the same machine. For remote WordPress, use a reachable HTTPS backend origin. Keep the key in server-side config, not browser JavaScript.
3. Activate **SyndaMorph API Consumer POC**.
4. Open **Tools → SyndaMorph API POC**.
5. Enter title/brief → **Run mock AI team** → **Refresh job** until complete → **Import Gutenberg draft**.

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
