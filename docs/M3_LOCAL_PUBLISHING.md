# M3 local publishing candidate

Base eb37e7b. Local Docker only. The feature requires WordPress local mode and WP_AUTO_CONNECTOR_M3_CLIENT naming the dedicated publisher. Existing tools keep their scope mapping. Publication tools require an active local grant, verified Bearer identity and exactly mcp:read and mcp:publish. An Application Password cannot prepare or execute a publication.

From the platform checkout run python scripts/m3/local.py followed by the absolute connector checkout path. The harness overlays candidate sources on the p3a7 runtime dependencies. It creates an isolated site and explicitly invokes Publishing::install as administrator. There is no automatic schema upgrade.

WordPress holds the preview and snapshot. Only the signed-in request owner can submit the nonce-bound decision. Updates accept title or content replacements. Rank Math title, description and featured image ID changes invalidate approval. Scheduling keeps a non-public draft. Local revocation stops pending requests. An accepted schedule runs independently, subject to version and capability checks. The owner can cancel through the original review page after disconnect.

WordPress 6.9.4, PHP 8.3, MariaDB 11.8.5. The default 23 abilities were registered and the new tools absent before enabling. Local HTTP MCP used disposable signed tokens and a real WordPress login. 22 tool calls covered cancellation, concurrent duplicate submission with one publish transition, timeout readback, rollback on filtered update mismatch, WP-Cron execution after disconnect, owner cancellation and pause on change. Initial grant seeding failed because revocation state initialization followed pairing activation. Fixed the fixture order without changing the verifier. Temporary containers removed.

Limits include grant freshness before revocation delivery, in-card authentication, external side effects of third-party hooks, abandoned executing records, data retention and packaging. The dedicated site page denies framing. No release approval.
