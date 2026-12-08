# The Learn half (`learn-progress-api`)

A standalone WordPress plugin for `learn.wordpress.org` that exposes a learner's own Sensei LMS course progress, read-only, in the shape of [the contract](../contract/learn-progress-v1.md). The pull request to WordPress/Learn proposes it as a module in `wporg-learn/inc/learn-progress-api/`; only the loader differs there (see [ADR 003](../docs/decisions/003-where-the-learn-code-lives.md)).

## Files by layer

`learn-progress-api/learn-progress-api.php` loads every module under `learn-progress-api/inc/` in dependency order:

| Layer | File | Responsibility |
|---|---|---|
| Sensei reading | `inc/dates.php` | Normalize MySQL GMT and site-local timestamps to RFC 3339 UTC (`Z`). |
| Sensei reading | `inc/reader.php` | Read a learner's course, lesson, and quiz progress via Sensei's public functions, plus two read-only `@internal` repository calls (`Sensei()->quiz_submission_repository->get()` and `Sensei()->course_progress_repository->get()`) ([ADR 006](../docs/decisions/006-sensei-public-functions.md)). |
| Response | `inc/response.php` | Build the `learn-progress/1` JSON body and narrow whitelisted course IDs. |
| Response | `inc/rest.php` | Register `/learn-progress/v1/me` and `/learn-progress/v1/token`, handle Bearer auth, and add `Cache-Control: no-store`. |
| Authorization | `inc/clients.php` | Read and validate registered clients from the `learn_progress_clients` filter. |
| Authorization | `inc/grants.php` | Store, look up, revoke, and delete grant posts (`learn_progress_grant`). |
| Authorization | `inc/tokens.php` | Mint and hash authorization codes and Bearer tokens (`hash_equals()` verification). |
| Authorization | `inc/authorize.php` | Render and process `/learn-link/authorize/` with PKCE (`S256`); checks `state` format and returns it unchanged (the Dashboard makes `state` single use, see [ADR 002](../docs/decisions/002-code-exchange-pkce.md)). |
| Authorization | `inc/exchange.php` | Exchange a one-time authorization code + PKCE verifier for a Bearer token and enforce the per-address failure limit (`429` + `Retry-After`). |
| Authorization | `inc/context.php` | Carry the authenticated grant and client across the REST request lifecycle. |
| Authorization | `inc/rate.php` | Enforce the per-grant read limit (`60/hour`, `429` + `Retry-After`). |
| Privacy | `inc/privacy.php` | Register the WordPress personal data exporter and eraser for a learner's grants without exposing hashes. |
| Privacy | `inc/connections.php` | Render `/learn-link/authorize/?view=connections` for learners and the `edit_users` profile revocation action. |

## Routes and endpoints

- `GET /wp-json/learn-progress/v1/me`: returns the token owner's progress for whitelisted courses (optional `?courses=` parameter can only narrow the whitelist).
- `POST /wp-json/learn-progress/v1/token`: exchanges an authorization code and PKCE `code_verifier` for a Bearer token.
- `DELETE /wp-json/learn-progress/v1/token`: revokes and deletes the caller's grant.
- `/learn-link/authorize/`: front-end consent screen (`GET` and `POST`).
- `/learn-link/authorize/?view=connections`: learner's read-only view of active grants.
- `admin-post.php?action=learn_progress_revoke_grant`: admin-only (`edit_users`) withdrawal from a user's profile screen, marking `_revoked_at` so future reads answer `403 learn_progress_revoked`.

## Client configuration

Nothing responds without a registered client. Clients are registered through the `learn_progress_clients` filter (in production, Meta maintains this configuration; locally, it lives in an mu-plugin outside this repository):

```php
add_filter(
	'learn_progress_clients',
	function ( $clients ) {
		$clients['example-dashboard'] = array(
			'name'          => 'Example Dashboard',
			'redirect_uris' => array(
				'https://dashboard.example/wp-admin/admin-post.php?action=wpcpm_learn_callback',
			),
			'courses'       => array( 101, 202 ),
		);
		return $clients;
	}
);
```

## Rules for this half

The detail is in section 6 of the technical guide. In short:

- Read Sensei through its public functions. Never read its comment store or its custom tables directly. The only classes marked `@internal` the reader may use are `Sensei()->quiz_submission_repository` and `Sensei()->course_progress_repository`, only their `get()`, and only in `inc/reader.php` (see [decision record 006](../docs/decisions/006-sensei-public-functions.md)).
- Never call a function that writes from a read-only endpoint, for example `Sensei()->modules->get_user_module_progress()`, which saves user meta.
- Authenticate the token inside each learn-progress route's permission callback. Never use the `determine_current_user` filter for it, or the token would work on every other route of Learn too.
- Store only a hash of each token, and compare with `hash_equals()`.
- The redirect address must match a registered one exactly; `authorize.php` checks `state` format and returns it unchanged (the Dashboard makes `state` single use, see [decision record 002](../docs/decisions/002-code-exchange-pkce.md)); PKCE accepts `S256` only; codes last 10 minutes and work once.
- Rate-limit reads per token, and answer `429` with `Retry-After`. Every response carries `Cache-Control: no-store`. Logs never contain tokens or codes.
- Offer the WordPress privacy tools: export and erase a learner's grants.
- Keep the code PHP 7.4 compatible.

## Local Studio setup and testing

On a fresh computer, prepare the local Learn site before running the integration suites:

1. Set up the seeded Learn site from step 2 of the [top-level README](../README.md).
2. Link `learn/learn-progress-api` into `wp-content/plugins/learn-progress-api` (directory junction on Windows or symlink) so edits apply without copying files, and activate the plugin so its activation hook flushes the `/learn-link/authorize/` rewrite rule.
3. Add the local mu-plugin that registers the `wpcredits` client with the two seeded courses.

Run the pure unit suites (no WordPress required):

```powershell
php learn/learn-progress-api/tests/run-pure.php
```

Run the integration suites and C-13 contract round trip against the local Studio Learn site:

```powershell
studio wp eval-file wp-content/plugins/learn-progress-api/tests/run-all.php --path="C:\Studio\learn-link-learn"
```

For full suite counts, Git Bash commands, and the latest verified run, see [docs/testing.md](../docs/testing.md). For Sensei storage verification (comments vs. HPPS custom tables), see [docs/sensei-storage.md](docs/sensei-storage.md).
