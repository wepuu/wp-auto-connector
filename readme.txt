=== WePuu Auto Connector ===
Contributors: wpauto
Tags: mcp, ai, automation, remote management, developer tools
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect WordPress to compatible AI clients through secure, permission-aware capabilities.

== Description ==

WePuu Auto Connector is the free WordPress-side connector for WP-Auto.

The project is designed to expose carefully scoped WordPress capabilities to compatible AI clients while preserving WordPress permissions and providing a path to optional WP-Auto cloud automation services.

Phase 1.2 provides a validated authenticated direct MCP endpoint at `/wp-json/wp-auto/mcp` with read-only site-health, site-info, posts-search, post-get, pages-search, page-get, categories-list, and tags-list tools. It uses normal WordPress authentication and requires the authenticated user to have the `read` capability. Non-public posts and pages also require WordPress object-level authorization. Application Passwords over HTTPS are the remote access baseline.

Phase 1.3 is formally sealed on `main` after contract, Create Draft, `modified_gmt` compatibility, Draft Update, mutation security, and full integration validation. Its twelve-tool baseline includes authenticated Post/Page Create Draft and draft-only Post/Page Update. Create operations always produce drafts owned by the authenticated user and use persistent idempotency claims.

Phase 1.4 adds bounded, permission-aware image Media Search/Get, authenticated image Upload, narrow metadata update, draft featured-image assignment, and caller-triggered remote image import. Upload and import accept only JPEG, PNG, GIF, WebP, or AVIF, enforce the smaller of the site's upload limit and 10 MiB, use WordPress Core media APIs, and support only an optional editable Post/Page draft parent. Remote import applies independent public-destination, DNS, redirect, timeout, byte, and real-file validation. Persistent idempotency prevents duplicate retries and private attribution is bounded.

Phase 1.5.1 through Phase 1.5.3 add authenticated Category Create, Tag Create, and draft-Post taxonomy assignment for the built-in `category` and `post_tag` taxonomies. Creation requires the current user's WordPress term-management capability, uses persistent idempotency, and records private bounded attribution. Assignment requires the taxonomy's actual assignment capability plus Post/object edit checks, replaces one bounded ID set with an expected-set precondition, and records private bounded attribution. Categories accept an optional validated parent; Tags are non-hierarchical. Custom taxonomies, implicit term creation, term update/delete, empty-set clearing, and publishing are not exposed.

Phase 1.6 adds provider-neutral `wp-auto-seo-get` and draft-only `wp-auto-seo-update`, extending the Direct MCP runtime to exactly 23 ordered tools. Get reads bounded explicit title, description, canonical URL, focus keywords, and index/follow data on authorized built-in Posts/Pages. Update is restricted to authorized drafts and uses a best-effort state token plus final-state verification. Rank Math 1.0.278 is the only admitted provider; provider-native MCP/REST, arbitrary metadata, published-content SEO mutation, and outbound requests remain unavailable.

The default tool catalog does not publish or delete posts. Experimental publishing checks are restricted to explicitly configured local environments and are not part of the public service.

= Privacy and external services =

You can use the connector with a WordPress Application Password without pairing. Installation and activation do not contact WP-Auto. Site content and MCP tool arguments and results travel directly between your site and your chosen client. Review your client's privacy policy before connecting.

If an administrator enables pairing and starts Connect, the browser sends the site MCP address, tenant identifier and a one-time verifier to the configured control service. Pairing uses challenges, site identifiers, public keys and signed proofs to verify the site. During authorization the issuer processes account, client, site, permission and grant identifiers. The browser returns your approval or denial and signed proof. The service can send signed revocation events to the site. The site can request public signing keys from the paired issuer to verify access tokens and revocations. The issuer can observe the site's IP address and HTTP user agent. WordPress passwords, Application Passwords, private site keys and post content are not sent to WP-Auto.

For the WP-Auto service see [WP-Auto](https://auth.wpauto.cc/), [Terms](https://auth.wpauto.cc/terms) and [Privacy and retention](https://auth.wpauto.cc/privacy). Confirm the operator and its policies before pairing a different endpoint. Disconnect in WordPress to remove local trust. Revoke the grant in the service as well. Disconnecting does not erase the operator's records or revoke separate WordPress Application Passwords.

In a locally enabled publishing trial, approval also checks the grant at the issuer using a signed challenge with the site, tenant, account, client, grant and resource identifiers. Article content stays on the site.

When an authenticated caller invokes the remote image import tool, the WordPress site makes a bounded HTTP(S) request to the caller-selected public destination to retrieve one image. The destination can observe the site's egress IP and WordPress HTTP user agent. The request does not include caller credentials, cookies, authorization headers, or arbitrary client headers. WP-Auto Platform does not proxy that image.

== Installation ==

1. Upload the `wepuu-auto-connector` directory to `/wp-content/plugins/` or install the plugin ZIP through WordPress Admin.
2. Activate WePuu Auto Connector.
3. Open Settings > WePuu Auto Connector.
4. Confirm that Abilities API, MCP Adapter, REST API, and HTTPS diagnostics are available.
5. Create a WordPress Application Password for the account that will connect, then configure the MCP client with `https://example.com/wp-json/wp-auto/mcp`.

== Frequently Asked Questions ==

= Does this version connect to an external service? =

Only when you initiate a supported action. See Privacy and external services for pairing, key retrieval, revocations and caller-selected remote image imports.

= Is the plugin free? =

The WordPress connector is distributed under GPLv2 or later. Optional hosted WP-Auto services may be offered separately when they provide substantive cloud functionality.

== Changelog ==

= 0.1.1 =
* Added bilingual administration and consent screens, resource-bound authorization checks and signed revocation support.
* Preserved direct access with WordPress Application Passwords and local capability checks.

= 0.1.0 =
* Documented optional OAuth pairing, signed authorization and revocation, and independent Application Password access.
* Initial project skeleton.
* Added activation compatibility checks.
* Added the Phase 1.1 direct MCP server foundation.
* Added the read-only `wp-auto-site-health` MCP tool.
* Added the read-only `wp-auto-site-info` MCP tool.
* Added bounded, permission-aware `wp-auto-posts-search` and `wp-auto-post-get` MCP tools.
* Added bounded, permission-aware `wp-auto-pages-search` and `wp-auto-page-get` MCP tools.
* Added bounded `wp-auto-categories-list` and `wp-auto-tags-list` MCP tools.
* Added authenticated `wp-auto-post-create-draft` and `wp-auto-page-create-draft` MCP tools with capability checks, persistent idempotency, invariant guards, and local mutation attribution.
* Added bounded, permission-aware `wp-auto-media-search`, `wp-auto-media-get`, and authenticated `wp-auto-media-upload` image tools.
* Added permission-aware `wp-auto-media-update` for narrowly allowlisted image presentation metadata with optimistic concurrency.
* Added authenticated transport and per-ability `read` capability checks.
* Added caller-triggered `wp-auto-media-import-url` with bounded public URL, DNS, redirect, byte, and image validation.
* Added authenticated `wp-auto-category-create` with capability checks, optional validated parents, persistent idempotency, and private bounded attribution.
* Added authenticated `wp-auto-tag-create` with capability checks, persistent idempotency, and private bounded attribution.
* Added authenticated `wp-auto-taxonomy-assign` for bounded exact Category/Tag replacement on draft Posts with expected-set concurrency, invariant checks, and private bounded attribution.
* Added provider-neutral `wp-auto-seo-get` for bounded Rank Math 1.0.278 SEO reads.
* Added draft-only `wp-auto-seo-update` with state-token concurrency, protected-state verification, and private bounded attribution.
