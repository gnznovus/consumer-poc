# Paid request identities — consumer migration bridge

The experimental WordPress POC now supplies a new `X-Request-Id` UUID on its generic non-streaming and streaming inference requests. The backend writes a durable claim before executing a potentially paid model request.

Reusing the same request ID is rejected by the backend to prevent duplicate paid executions after retries or process restarts. It deliberately does **not** return a cached AI result, retry a model call automatically, or claim exactly-once completion.

The simplified consumer AI-team POC already keeps job-step checkpoints and locks. The durable backend claim adds a separate safety boundary. Actual SyndaMorph's saved-job replay, cancellation and pause/resume logic remain in the original plugin. They must be tested against the new transport before promoting a real SyndaMorph release.

The consumer does not read provider secrets. Its connector uses a scoped consumer key, while the backend retains operator configuration access.

**No paid calls or deployments occurred.** Both POC `main` branches and SyndaMorph remain unchanged.
