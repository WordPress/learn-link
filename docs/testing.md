# Testing

This guide explains how to run the automated test suites for both halves of Learn Link and records the latest verified run.

## Learn half

### Pure unit suites (no WordPress)

All five pure suites run in isolated PHP processes via `run-pure.php`.

**PowerShell:**

```powershell
php learn/learn-progress-api/tests/run-pure.php
```

**Git Bash:**

```bash
php learn/learn-progress-api/tests/run-pure.php
```

You can also run any pure suite individually (for example, `php learn/learn-progress-api/tests/test-dates.php`).

### Integration suites and contract round trip (WordPress + Sensei)

The eight integration suites and `contract-roundtrip.php` (C-13) run in isolated WP-CLI processes via `run-all.php` against the local Studio Learn site (where `learn-progress-api` is active and the 20 seeded learners are loaded).

**PowerShell:**

```powershell
studio wp eval-file wp-content/plugins/learn-progress-api/tests/run-all.php --path="C:\Studio\learn-link-learn"
```

**Git Bash:**

```bash
studio wp eval-file wp-content/plugins/learn-progress-api/tests/run-all.php --path="/c/Studio/learn-link-learn"
```

To run a single integration suite, pass its path to `studio wp eval-file` instead of `run-all.php`.

`contract-roundtrip.php` resolves `dashboard/includes/modules/class-wpcpm-learn-client.php` three folders above `tests/`, so it only runs from a `learn-link` checkout linked into the Learn site. In the `WordPress/Learn` pull request (#77), where `dashboard/` and `contract/` do not exist, it and `integration-me.php` say so and exit with status 2, and `run-all.php` reports them as skipped: `ALL PASS (7 suites, N checks, 2 skipped)`.

### Storage comparison (throwaway site only)

`compare-storage.php` is excluded from `run-all.php` because it writes to a throwaway WordPress + Sensei site to compare Sensei's two progress stores. See [learn/docs/sensei-storage.md](../learn/docs/sensei-storage.md) (section 5) for how to run it and the recorded results.

`stale-comments.php` is excluded too: on a throwaway site that reads Sensei's tables, it completes a lesson in the tables only and checks what the reader reports. It fails on purpose today (`FAILED (3 of 12 checks failed)`), which is the gap to close before Learn turns on the tables storage. See section 5.6 of [learn/docs/sensei-storage.md](../learn/docs/sensei-storage.md).

### Learn suite inventory

| Suite | Type | Checks |
|---|---|---|
| `test-dates.php` | Pure | 18 |
| `test-reader-pure.php` | Pure | 43 |
| `test-response-pure.php` | Pure | 8 |
| `test-tokens-pure.php` | Pure | 24 |
| `test-compare-storage-pure.php` | Pure | 17 |
| **Pure total** | **5 suites** | **110** |
| `integration-reader.php` | Integration | 103 |
| `integration-me.php` | Integration | 25 |
| `integration-grants.php` | Integration | 50 |
| `integration-authorize.php` | Integration | 73 |
| `integration-token.php` | Integration | 56 |
| `integration-bearer.php` | Integration | 30 |
| `integration-connections.php` | Integration | 48 |
| `integration-privacy.php` | Integration | 22 |
| `contract-roundtrip.php` | Integration (C-13) | 56 |
| **Integration total** | **9 suites** | **463** |
| **Learn half total** | **14 suites** | **573** |

### Last verified Learn run

- **Date:** 2026-12-05
- **Base commit (`trunk`):** `179cd87`
- **WordPress:** 7.1.5
- **Sensei LMS:** 4.27.0
- **PHP:** 8.4.26 (CLI) / 8.4.27 (Studio WP-CLI)
- **Result:** `ALL PASS (5 suites, 110 checks)` and `ALL PASS (9 suites, 463 checks)`

## Dashboard half

The Dashboard suites are copied into a clean WPCredits Program Manager checkout before they run. From
the `learn-link` repository on Windows, replace `<plugin>` with the plugin root:

```powershell
robocopy dashboard <plugin> /E /XF README.md INTEGRATION.md
Set-Location <plugin>
```

From Git Bash:

```bash
rsync -a --exclude README.md --exclude INTEGRATION.md dashboard/ <plugin>/
cd <plugin>
```

Apply every block in `dashboard/INTEGRATION.md` before running the plugin suites. Each Learn Link
suite is an isolated PHP script:

```powershell
php bin/test-learn-client.php
php bin/test-learn-progress.php
php bin/test-learn-card.php
php bin/test-learn-progress-sync.php
php bin/test-learn-mentor.php
```

### Dashboard suite inventory

| Suite | Owner | Checks |
|---|---|---:|
| `test-learn-client.php` | Rafael | 204 |
| `test-learn-progress.php` | Pedro | 205 |
| `test-learn-card.php` | Pedro | 150 |
| `test-learn-progress-sync.php` | Rafael | 121 |
| `test-learn-mentor.php` | Wilberth | 46 |
| **Dashboard half total** | **5 suites** | **726** |

The plugin suites that touch the integration blocks are:

```powershell
php bin/test-settings.php
php bin/test-uninstall.php
php bin/test-handlers.php
php bin/test-student-modules.php
php bin/test-students-screen.php
php bin/test-mentors-dashboard.php
php bin/test-learn.php
php bin/test-mail-catalog.php
php bin/test-mail-templates.php
php bin/test-roles.php
```

`test-student-modules.php` reports 108 checks when `node` is on `PATH`, and 99 when it is not. Both
counts are expected: its nine JavaScript checks are skipped when Node.js is unavailable.

Finally run the plugin's complete litter gate from the plugin root:

```powershell
php bin/check-temp-litter.php
```

On WPCredits Program Manager 1.123.107 the released litter checker sends child-process output to
`/dev/null`, which is not available to PHP on Windows. Run that command from a POSIX environment, or
use `NUL` in a disposable Windows validation copy. Do not commit that portability adjustment as part
of Learn Link.

### Last verified Dashboard run

- **Date:** 2026-12-06
- **Learn Link base:** `93b1fc1` (`add/74-dashboard-suites`, including #79)
- **WPCredits Program Manager:** 1.123.107 (`9d7cb8d`), with the integration blocks applied
- **PHP:** 8.4.27 (WordPress Studio CLI)
- **Dashboard result:** `ALL PASS` in all 5 suites, 726 checks
- **Cleanup result:** a POSIX run on macOS launched 232 scripts from `bin/`; no new entry remained
  in the system temporary directory

Of the ten focused plugin suites, nine passed and `test-settings.php` failed. The complete plugin
battery also found failures in `test-emails-templates.php`, `test-sponsor-badge.php`,
`test-student-interest.php`, `test-student-registration.php`, `test-admin-menu.php`,
`test-build-docs.php`, `test-institution-panel.php`, `test-progress-bars.php` and
`test-mail-templates.php`. Together with `test-settings.php`, those are the ten failures that do not
occur on plain 1.123.107. `test-settings-choices.php` passes once block #4's environment stub is
applied. The remaining integration blocks must be corrected before the combined plugin battery can
be recorded as green.

## Test case IDs

| ID | What it checks | Suite or manual |
|---|---|---|
| U-L01 | `progress_percent( 1, 8 )` rounds to `13` | `learn/learn-progress-api/tests/test-reader-pure.php` |
| U-L02 | `progress_percent( 23, 40 )` rounds to `58` | `learn/learn-progress-api/tests/test-reader-pure.php` |
| U-L03 | `progress_percent( 0, 0 )` returns `0` without dividing by zero | `learn/learn-progress-api/tests/test-reader-pure.php` |
| U-L04 | `progress_percent( 8, 8 )` = `100` | `learn/learn-progress-api/tests/test-reader-pure.php` |
| U-L05 | `map_lesson()` with raw `''` (no record) maps to lesson `not-started` and quiz `not-taken` | `learn/learn-progress-api/tests/test-reader-pure.php` |
| U-L06 | `map_lesson()` with raw `in-progress` maps to lesson `in-progress` and quiz `not-taken` | `learn/learn-progress-api/tests/test-reader-pure.php` |
| U-L07 | `map_lesson()` with raw `ungraded` maps to lesson `ungraded`, quiz `ungraded`, and `grade_percent` `null` | `learn/learn-progress-api/tests/test-reader-pure.php` |
| U-L08 | `map_lesson()` with raw `failed` and `pass_required=true` maps to lesson `in-progress`, `completed_at` `null`, quiz `failed`, and `passmark_percent` set | `learn/learn-progress-api/tests/test-reader-pure.php` |
| U-L09 | `map_lesson()` with raw `failed` and `pass_required=false` maps to lesson `complete`, quiz `graded`, and `passmark_percent` `null` | `learn/learn-progress-api/tests/test-reader-pure.php` |
| U-L10 | `map_lesson()` with raw `passed` and `pass_required=true` maps to lesson `complete`, quiz `passed`, and `passmark_percent` set | `learn/learn-progress-api/tests/test-reader-pure.php` |
| U-L11 | `map_lesson()` with raw `passed` and `pass_required=false` maps to lesson `complete` and quiz `graded` | `learn/learn-progress-api/tests/test-reader-pure.php` |
| U-L12 | `map_lesson()` with raw `graded` maps to lesson `complete` and quiz `graded` | `learn/learn-progress-api/tests/test-reader-pure.php` |
| U-L13 | `map_lesson()` with raw `complete` without quiz maps to lesson `complete` and quiz `null` | `learn/learn-progress-api/tests/test-reader-pure.php` |
| U-L14 | `map_lesson()` with unknown raw status returns `WP_Error` (`learn_progress_unknown_status`) | `learn/learn-progress-api/tests/test-reader-pure.php` |
| U-L15 | `Dates\from_gmt()` converts MySQL GMT datetime to RFC 3339 UTC (`Z`) | `learn/learn-progress-api/tests/test-dates.php` |
| U-L16 | `Dates\from_local()` converts a site-local datetime (Costa Rica UTC-6) to RFC 3339 UTC | `learn/learn-progress-api/tests/test-dates.php` |
| U-L17 | `Dates\from_local()` handles Daylight Saving Time transitions in `America/New_York` | `learn/learn-progress-api/tests/test-dates.php` |
| U-L18 | `Dates\from_gmt()` and `Dates\from_local()` return `null` on empty, zero, or invalid dates | `learn/learn-progress-api/tests/test-dates.php` |
| U-L19 | `Tokens\verify_pkce()` accepts the RFC 7636 Appendix B test vector | `learn/learn-progress-api/tests/test-tokens-pure.php` |
| U-L20 | `Tokens\verify_pkce()` rejects a modified PKCE verifier | `learn/learn-progress-api/tests/test-tokens-pure.php` |
| U-L21 | `Tokens\mint()` generates 1000 unique 43-character URL-safe tokens | `learn/learn-progress-api/tests/test-tokens-pure.php` |
| U-L22 | `Response\narrow()` keeps only whitelisted course IDs from `?courses=` in whitelist order | `learn/learn-progress-api/tests/test-response-pure.php` |
| U-L23 | `Response\narrow()` returns the full whitelist when `?courses=` is empty | `learn/learn-progress-api/tests/test-response-pure.php` |
| I-L01 | `Reader\read_course()` matches the expected progress contract across all 20 seeded learners | `learn/learn-progress-api/tests/integration-reader.php` |
| I-L02 | `Reader\read_course()` performs no database writes and fires no write hooks during reads | `learn/learn-progress-api/tests/integration-reader.php` |
| I-L03 | `GET /learn-progress/v1/me` returns 200 with contract shape for authenticated learner and 401 without token | `learn/learn-progress-api/tests/integration-me.php` |
| I-L04 | Grant lifecycle: create, look up, revoke, and delete grant posts | `learn/learn-progress-api/tests/integration-grants.php` |
| I-L05 | `/learn-link/authorize/` consent GET/POST validation, PKCE `S256`, `state`, and nonce enforcement | `learn/learn-progress-api/tests/integration-authorize.php` |
| I-L06 | `POST /learn-progress/v1/token` exchanges valid code + verifier once and rejects reused, expired, or altered codes | `learn/learn-progress-api/tests/integration-token.php` |
| I-L07 | Bearer authentication, `DELETE /token`, rate limiting, and `Cache-Control: no-store` on `/me` and `/token` | `learn/learn-progress-api/tests/integration-bearer.php` |
| I-L08 | Storage engine comparison (`wp_comments` vs. HPPS custom tables) produces identical contract JSON | `learn/learn-progress-api/tests/compare-storage.php` |
| I-L09 | WordPress privacy personal data exporter (without hashes) and eraser for Learn Link grants | `learn/learn-progress-api/tests/integration-privacy.php` |
| R-08 | `REDIRECT_HTTP_AUTHORIZATION` server fallback authenticates Bearer requests when `Authorization` header is moved | `learn/learn-progress-api/tests/integration-bearer.php` |
| C-13 | `Response\build_body()` for seeded learners 04, 07, 11, 14, and 17 passes `WPCPM_Learn_Client::parse()` without `WP_Error` | `learn/learn-progress-api/tests/contract-roundtrip.php` |
| C-14 | Live `/me` response keys and JSON types for learner 07 match `contract/example-in-progress.json` | `learn/learn-progress-api/tests/integration-me.php` |
| C-16 | Publishing a new lesson drops a completed learner's `progress_percent` below 100 | `learn/learn-progress-api/tests/integration-reader.php` |
| U-D08 | `authorize_url()` encodes the five authorization parameters including `state` and PKCE challenge | `dashboard/bin/test-learn-progress.php` |
| U-D09 | `identity_matches()` compares usernames case-insensitively and rejects mismatches or blanks | `dashboard/bin/test-learn-progress.php` |
| U-D10 | `state_for()` derives the connection state across all seven user meta combinations | `dashboard/bin/test-learn-progress.php` |
| U-D11 | `mentor_line()` formats the four Mentor Report Card summary states | `dashboard/bin/test-learn-card.php` |
| U-D12 | Student Report Card `render()` outputs the six card states without numbers when unavailable or withdrawn | `dashboard/bin/test-learn-card.php` |
| U-D13 | Student Report Card `render()` escapes `<script>` and `<img onerror>` payloads | `dashboard/bin/test-learn-card.php` |
| U-D14 | Escaping mutation check: removing `esc_html()` in a temporary copy causes the card suite to fail | `dashboard/bin/test-learn-card.php` |
| U-D15 | Settings sanitization and bounds for `learn_courses`, `learn_base_url`, and `learn_cache_hours` | `bin/test-settings.php` (plugin suite) |
| I-D01 | Connect handler creates `state` and PKCE verifier transient and redirects to Learn | `dashboard/bin/test-learn-progress.php` |
| I-D02 | Callback handler exchanges code for token and stores sealed user meta on matching identity | `dashboard/bin/test-learn-progress.php` |
| I-D03 | Callback handler revokes token and stores no meta when Learn username mismatches Dashboard user | `dashboard/bin/test-learn-progress.php` |
| I-D04 | Callback handler rejects a replayed or mismatched `state` | `dashboard/bin/test-learn-progress.php` |
| I-D05 | Progress sync handles 200, 401, 403, 429, 503, and network failure responses | `dashboard/bin/test-learn-progress.php`, `dashboard/bin/test-learn-progress-sync.php` |
| I-D06 | Withdraw handler calls `DELETE /token` and updates local meta whether Learn is up or down | `dashboard/bin/test-learn-progress.php` |
| I-D07 | Background warmer refreshes connected students and isolates 503 failures per learner | `dashboard/bin/test-learn-progress-sync.php` |
| I-D08 | Mentor Report Card renders from cached progress without making network calls | `dashboard/bin/test-learn-mentor.php` |
| I-D09 | Existing plugin suites stay green with Learn Link enabled (`test-settings`, `test-uninstall`, `test-handlers`, `test-student-modules`, `test-mentors-dashboard`, `test-learn`) | Plugin `bin/test-*.php` suites |
| UI-01 | Not connected state (student view) shows explanation text and Connect button | `dashboard/bin/test-learn-card.php` |
| UI-02 | Not connected state (Administrator preview) shows "Not connected" without Connect button | `dashboard/bin/test-learn-card.php` |
| UI-03 | Nothing started state renders connection date without a progress bar | `dashboard/bin/test-learn-card.php` |
| UI-04 | In progress state renders 50% bar, grouped modules, and lesson/quiz status labels | `dashboard/bin/test-learn-card.php` |
| UI-05 | Complete state shows completion date first | `dashboard/bin/test-learn-card.php` |
| UI-06 | Withdrawn state shows withdrawal text without progress numbers | `dashboard/bin/test-learn-card.php` |
| UI-07 | Unavailable state with cache shows cached data and stale timestamp notice | `dashboard/bin/test-learn-card.php` |
| UI-08 | Unavailable state without cache shows retry message without progress numbers | `dashboard/bin/test-learn-card.php` |
| UI-09 | Escaping check: `<script>` in fixture renders as literal text | `dashboard/bin/test-learn-card.php` |
| UI-10 | Mentor Report Card renders all four progress summary lines | `dashboard/bin/test-learn-mentor.php` |
| UI-11 | Keyboard support in the card markup and styles, plus NVDA announcement across Student Report Card and Mentor Report Card | `dashboard/bin/test-learn-card.php` / manual accessibility check |
| E2E-01 | Full connect flow from Student Report Card through Learn consent screen back to Dashboard | Manual (integration day / staging) |
| E2E-02 | Reloading Student Report Card displays live local Learn progress | Manual (integration day / staging) |
| E2E-03 | Denying consent on Learn returns to Dashboard without storing connection meta | Manual (integration day / staging) |
| E2E-04 | Connecting with a mismatched Learn account revokes the grant and warns the user | Manual (integration day / staging) |
| E2E-05 | Stopping Learn and expiring cache shows cached data with unavailable notice on Student Report Card | Manual (integration day / staging) |
| E2E-06 | Admin withdrawal on Dashboard revokes access and subsequent `/me` call returns 401 | Manual (integration day / staging) |
| E2E-07 | Background warmer updates progress shown on Mentor Report Card | Manual (integration day / staging) |
| E2E-08 | Withdrawal while Learn is down queues `revoke_pending` and retries on warmer run | `dashboard/bin/test-learn-progress-sync.php` / manual (integration day) |
| SEC-01 | Unauthenticated `GET /me` without `Authorization` header returns 401 `learn_progress_invalid_token` | `learn/learn-progress-api/tests/integration-bearer.php` |
| SEC-02 | Invalid 43-character Bearer token returns 401 `learn_progress_invalid_token` | `learn/learn-progress-api/tests/integration-bearer.php` |
| SEC-03 | Malformed `Authorization` headers (`Basic`, short token, extra spaces) return 401 | `learn/learn-progress-api/tests/integration-bearer.php` |
| SEC-04 | Token revoked via `DELETE /token` returns 401 on subsequent `GET /me` | `learn/learn-progress-api/tests/integration-bearer.php` |
| SEC-05 | Grant revoked by a Learn administrator (`_revoked_at`) returns 403 `learn_progress_revoked` | `learn/learn-progress-api/tests/integration-bearer.php`, `dashboard/bin/test-learn-progress.php` |
| SEC-06 | BOLA protection: `?user_id`, `?user`, `?author`, and `X-User` never return another learner's data | `learn/learn-progress-api/tests/integration-bearer.php`, `learn/learn-progress-api/tests/integration-me.php` |
| SEC-07 | Learn Link Bearer token does not authenticate core REST routes (`/wp/v2/users/me`, `/wp/v2/posts?status=private`) | `learn/learn-progress-api/tests/integration-bearer.php` |
| SEC-08 | `?courses=` cannot widen the client's whitelist | `learn/learn-progress-api/tests/integration-bearer.php`, `learn/learn-progress-api/tests/integration-me.php` |
| SEC-09 | Open redirect check: `/learn-link/authorize/` rejects unregistered `redirect_uri` with 400 and no redirect | `learn/learn-progress-api/tests/integration-authorize.php` |
| SEC-10 | PKCE downgrade check: `code_challenge_method=plain` is rejected with 400 | `learn/learn-progress-api/tests/integration-authorize.php` |
| SEC-11 | Authorization code reuse and callback `state` replay/CSRF are rejected | `learn/learn-progress-api/tests/integration-token.php`, `dashboard/bin/test-learn-progress.php` |
| SEC-12 | Consent POST without nonce returns 403 and page sends `X-Frame-Options: DENY` | `learn/learn-progress-api/tests/integration-authorize.php` |
| SEC-13 | Mismatched Learn identity during callback is rejected and revoked, and identity notices are escaped and limited to Administrators | `dashboard/bin/test-learn-progress.php`, `dashboard/bin/test-learn-card.php`, `dashboard/bin/test-learn-progress-sync.php` |
| SEC-14 | Tampered or malformed Learn responses are rejected or bounded by `parse()` and escaped by `render()` | `dashboard/bin/test-learn-client.php`, `dashboard/bin/test-learn-card.php` |
| SEC-15 | Escaping regression check via temporary `esc_html()` removal | `dashboard/bin/test-learn-card.php` |
| SEC-16 | Per-grant hourly read limit (61st read returns 429 + `Retry-After`) and per-IP token exchange limit | `learn/learn-progress-api/tests/integration-bearer.php`, `learn/learn-progress-api/tests/integration-token.php` |
| SEC-17 | Learn tokens and codes at rest are stored only as hashes, Dashboard tokens are sealed, and privacy exports expose neither | `learn/learn-progress-api/tests/integration-privacy.php`, `learn/learn-progress-api/tests/integration-token.php`, `dashboard/bin/test-learn-progress.php`, manual DB check |
| SEC-18 | No plaintext tokens or secrets appear in logs or git history | Manual (`git log -p` and log scan) |
| SEC-19 | Mentors and non-admins cannot withdraw another user's connection or grant | `dashboard/bin/test-learn-progress.php`, `learn/learn-progress-api/tests/integration-connections.php` |
| SEC-20 | With `learn_enabled` off, no Learn Link `admin-post` handlers, warmer requests or scheduled runs are registered | `dashboard/bin/test-learn-progress.php`, `dashboard/bin/test-learn-progress-sync.php` |
| SEC-21 | All Learn Link responses carry `Cache-Control: no-store` | `learn/learn-progress-api/tests/integration-bearer.php`, `learn/learn-progress-api/tests/integration-me.php` |
