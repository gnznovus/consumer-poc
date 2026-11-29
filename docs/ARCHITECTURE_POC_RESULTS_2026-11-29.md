# WordPress Consumer POC — Observed Results

**Date:** 2026-11-29  
**Purpose:** Verify WordPress can submit authenticated jobs to an independently hosted Node service and consume results/errors, without running AI or storing Anthropic credentials in the plugin.

## Verdict

**Architecture transport and execution boundary: PASS (POC).** Full real-AI Gutenberg draft import remains unverified.

| Scenario | Observed result |
| --- | --- |
| Mock backend job from WordPress | Completed; editable native Gutenberg draft imported successfully |
| Real AI job initiated from React dashboard | Completed all four Anthropic phases on backend and produced four Gutenberg blocks (backend-side proof) |
| Real AI job initiated from WordPress | Job `d315fcaa-de1b-4605-9540-706cd5e846b1` reached all four phases, recorded four provider calls / 3,524 input + 2,292 output tokens; returned `validator_rejected` correctly to WordPress |
| Import a real AI result into Gutenberg via WordPress | **Not exercised**: the observed WP AI job had no accepted output to import |

The `validator_rejected` status is an **application-level quality decision**, not a transport or authentication failure. The POC was intended to prove separation and connectivity, **not** to reproduce SyndaMorph's production validation or repair logic.

## Consumer architecture

`Tools → SyndaMorph API POC` offers mock, deterministic HTML and paid real-AI jobs. The plugin sends the job to the Node API via server-side authenticated HTTPS; its JavaScript only talks to WordPress `admin-ajax.php`. WordPress retains the backend transport key in WP options (POC only). **Anthropic key, model selection, price reference and job budget are owned by the backend**, never entered in the WP plugin.

Consumer v0.0.5 provides one-click job submission, automatic polling every 2.5 s, readable phase/call/token/cost/block evidence, raw result inspection, and **manual administrator-only** native Gutenberg draft import with block allowlisting and repeat-import protection.

## Scope boundary and next decision

The WordPress consumer and Node server were **separate disposable repositories**. No production SyndaMorph files, releases or updater changes are part of this POC. The remaining engineering belongs in actual SyndaMorph integration: durable async jobs, service authorization, production source capture and compiler, visual QA, Adaptive Surgery and operational hardening.

For the lead discussion and complete evidence matrix, see [backend POC handoff](https://github.com/gnznovus/backend-poc/blob/main/docs/ARCHITECTURE_POC_RESULTS_2026-11-29.md).

**Recommendation:** accept the POC's narrow feasibility outcome and plan the next real-product integration slice, rather than implementing more SyndaMorph behavior inside this disposable plugin.
