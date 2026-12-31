# M4 • Additional local SEO providers

Development candidate based on f288fba. The user approved local development for all three providers. No live admission or release approval. See ADR-007, ADR-008 and PHASE_1_6_SEO_CONTRACTS.md.

## Decision

Keep both existing abilities, their strict schemas, WordPress object checks, draft-only mutations and the 23-tool catalog. No platform, OAuth, schema or credential change. Select exactly one available, version-pinned adapter. Multiple compatible providers now conflict even if an earlier connector would have selected Rank Math. Never fall back following a provider error. Keep unsupported versions out of selection. Reuse the existing state token, including adapter identity. Guard changed and omitted fields, permissions, private robots directives and post invariants.

Use Rank Math 1.0.278 unchanged. For Yoast 28.4 use only fixed per-object fields and the advanced metadata capability. For AIOSEO 5.0.1.1 require general, analysis and advanced page access. Read the fixed post record through the provider's local model layer without calling its migration-on-read helper. Use the provider model for persistence. No arbitrary SQL, external service, provider REST/MCP, shadow metadata, generated output or platform content. Do not change the site-wide defaults.

## Lossless representation

A stored keyword list must round-trip in order. Yoast's single focus field is not an array. Its zero follow flag represents the default. AIOSEO has one inheritance flag for both directives. Reject an unrepresentable patch in full before any field is changed. Never silently discard keywords or turn inheritance into explicit values. Unsupported cases remain M4 acceptance gaps. The owner approved acceptance by native capability for these exact versions. Unsupported combinations remain explicit exclusions. The isolated M1 trial may additionally enable the adapters in staging with an exact resource and a dedicated client. Restrict that instance to health and SEO on a single owned test draft at a time. Verify the staging profile locally with a non-publishing actor before deployment. No changes to the original read-only sites, production, or the default provider set. Remove the temporary instance to roll back.

## Failure and rollback

Fail closed on invalid existing data and denied capabilities. Never blindly undo an uncertain write. Re-read before a new decision. No connector database migration or startup migration. Revert to the previous connector build or disable the local M4 profile. Existing native values stay owned by the plugin. Dispose of only the test resources listed for this run. No changes to the two original read-only connections.
