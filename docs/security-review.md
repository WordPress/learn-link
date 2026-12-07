# Security review

- **Status:** ready for review. Every row of section 5 has a result. When the branches named under **Code reviewed** are merged, the line references are checked once more against `trunk`.
- **Scope:** the Learn half (`learn/learn-progress-api/`) and the Dashboard half (`dashboard/`).
- **Code reviewed:** `trunk` at `20287f8`, with the Phase 4 branches for #73, #74, #75 and #77 merged on top of it. From `179cd87`, where the review started on December 5, 2026, to `20287f8` only documentation changed, and none of it is cited here. Of the files cited here, only `learn/learn-progress-api/inc/authorize.php` differs from `trunk`: its activation hook moved to the loader (#77). On the plugin side: WPCredits Program Manager 1.123.107 (#74, #76).
- **Written by:** Wilberth Mora. **Test results from:** Rafael Marín (Learn and the client) and Pedro Navarro (Dashboard).

**The property this review checks.** A token returns only the progress of the learner who approved it. No parameter, header or cookie changes whose progress is read. On the Dashboard, a student sees only their own results. Program Administrators see full results and a mentor sees a one-line summary, as the consent screen says (`learn/learn-progress-api/inc/authorize.php:286`).

**Conclusion.** No route was found that returns another learner's data. On Learn, the learner is always the author of the grant that the token finds, and no parameter, header or cookie changes that; on the Dashboard, the student whose results are read comes from the signed-in account or, for a program Administrator or a mentor, from the plugin's own checks (section 2.2). All 21 SEC checks pass, and no secret appears in the history or in either site's log.

References are written as `path:line`. The line named is where the check or the read happens. A path marked "in the plugin" is from WPCredits Program Manager's root folder, outside this repository.

## 1. Threat model

| Actor | What they want | What stops them | What remains |
|---|---|---|---|
| **A student who is also building the system** | Another student's results, through code or a request they know well | `GET /me` has one parameter, `courses`, and none for a user (`learn/learn-progress-api/inc/rest.php:47`). The Dashboard checks the account's identity before it stores a token (`dashboard/includes/modules/class-wpcpm-learn-progress.php:788`) and again on every read (`dashboard/includes/modules/class-wpcpm-learn-progress-sync.php:501`) | Code they write goes through review by another person before it is merged. This review covers the code, not access to the servers |
| **Another student** | To see a classmate's card, or to attach someone else's Learn account to their own card | The `state` is bound to the user who started the connection (`dashboard/includes/modules/class-wpcpm-learn-progress.php:738`). An account whose username and profile slug both differ from the student's known name is refused, and its token is withdrawn (`dashboard/includes/modules/class-wpcpm-learn-progress.php:789`). The plugin reads the argument that selects another student only for program Administrators (section 2.2) | A person can always show their own screen to somebody else |
| **An attacker with a stolen token** | To read progress, or to reach more of Learn | The token reads one learner's progress in the courses that learner approved (`learn/learn-progress-api/inc/rest.php:167`), at most 60 times an hour (`learn/learn-progress-api/inc/rate.php:15`). It is not a login on any other route (SEC-07). An Administrator can withdraw it on either site | Until it is withdrawn, the thief can read that learner's progress, or delete the grant. The token has no expiry date of its own: it lasts for the program, as the learner approved |
| **A malicious Administrator** | Results of students, or more data than the program should have | The courses are limited by the list Learn holds, which the Dashboard cannot widen (`learn/learn-progress-api/inc/clients.php:21`). The token is sealed at rest (`dashboard/includes/modules/class-wpcpm-learn-progress.php:804`) and no screen shows it. A withdrawal records who made it (`dashboard/includes/modules/class-wpcpm-learn-progress.php:884`) and emails the student | This actor is limited, not blocked. A program Administrator sees full results by design. Someone who can also run code on the Dashboard could unseal its tokens, and someone who can change the Learn address in the settings decides where the Dashboard sends them |
| **Learn being down** | Not a person: the risk is a false result, such as 0% | A failed read never replaces the cache (`dashboard/includes/modules/class-wpcpm-learn-progress-sync.php:493`), and during an outage the card says that Learn did not answer. Calls give up after five seconds (`dashboard/includes/modules/class-wpcpm-learn-client.php:602`). A withdrawal takes effect on the Dashboard at once, and the call to Learn is retried nightly (`dashboard/includes/modules/class-wpcpm-learn-progress-sync.php:527`) | Results can be out of date, and the card shows their date. Until Learn confirms a withdrawal, the token still works on Learn |

## 2. Routes

The list comes from a search of both halves for `register_rest_route`, `admin_post_`, `add_rewrite_rule`, `template_redirect`, `wp_ajax`, `add_shortcode`, `register_post_type`, the privacy filters and the profile hooks. There is no AJAX action and no shortcode. The two Report Cards are added by hand, because they show progress and a search for handlers does not find them.

### 2.1 Learn

The private post type `learn_progress_grant` holds one grant per learner and client. The grant's author is the learner, and that is the only place a learner's identity is stored. No screen, front-end address or REST route exposes the type (`learn/learn-progress-api/inc/grants.php:35`), and it uses capabilities of its own (`learn/learn-progress-api/inc/grants.php:40`). When a user is deleted, their grants go first (`learn/learn-progress-api/inc/grants.php:21`), so a grant cannot pass to the person who inherits that user's posts. The same happens when a multisite removal reassigns posts (`learn/learn-progress-api/inc/grants.php:22`).

#### `GET /learn-progress/v1/me`

- **Authentication:** a Bearer token of exactly 43 characters (`learn/learn-progress-api/inc/rest.php:91`), checked in the permission callback (`learn/learn-progress-api/inc/rest.php:111`). A cookie session alone is refused.
- **Authorization:** the grant is not withdrawn (`learn/learn-progress-api/inc/rest.php:117`). The courses are those in both the client's current list and the grant (`learn/learn-progress-api/inc/rest.php:167`).
- **Inputs:** `courses`, a list of IDs. It can only narrow the list, and an unknown ID is ignored (`learn/learn-progress-api/inc/response.php:79`).
- **Outputs:** the learner's username and profile slug, and for each course its status, percentage, dates, lessons and quiz grades. No email address and no numeric user ID.
- **Why it cannot return another learner's data:** the grant is found from the hash of the token and kept in server memory, never in the request (`learn/learn-progress-api/inc/rest.php:121`). The learner is that grant's author (`learn/learn-progress-api/inc/rest.php:153`), and that user is the one the reader receives (`learn/learn-progress-api/inc/response.php:33`). Nothing reads `user`, `user_id`, `author` or a header to choose a learner.
- **Tests:** SEC-01 to SEC-06, SEC-08, SEC-16, SEC-21.

#### `POST /learn-progress/v1/token`

- **Authentication:** the one-time code and its PKCE verifier. The route is open on purpose, because the call comes from a server with no session (`learn/learn-progress-api/inc/exchange.php:43`).
- **Authorization:** a known client (`learn/learn-progress-api/inc/exchange.php:112`), a code that has not expired (`learn/learn-progress-api/inc/exchange.php:124`) and belongs to that client (`learn/learn-progress-api/inc/exchange.php:128`), and a verifier that matches the stored challenge (`learn/learn-progress-api/inc/exchange.php:132`).
- **Inputs:** `grant_type`, `client_id`, `code` and `code_verifier`, as JSON, each checked for shape (`learn/learn-progress-api/inc/exchange.php:200`).
- **Outputs:** the token, this one time, and the learner's username and profile slug. No progress.
- **Why it cannot return another learner's data:** the grant is found from the hash of the code (`learn/learn-progress-api/inc/exchange.php:116`), and the learner is that grant's author (`learn/learn-progress-api/inc/exchange.php:143`). The code is burned before a token exists, and only one request can win that step (`learn/learn-progress-api/inc/exchange.php:139`). A code that comes back within its ten minutes deletes the grant and its token (`learn/learn-progress-api/inc/exchange.php:119`).
- **Tests:** SEC-11, SEC-16.

#### `DELETE /learn-progress/v1/token`

- **Authentication:** the same Bearer token, checked in the callback and not in the permission callback (`learn/learn-progress-api/inc/rest.php:191`). Section 3, point 1, gives the reason.
- **Authorization:** holding the token. It can delete only its own grant.
- **Inputs:** none besides the header.
- **Outputs:** 204 with an empty body, or an error (`learn/learn-progress-api/inc/rest.php:197`).
- **Why it cannot return another learner's data:** it returns no data, and the grant it deletes is the one that holds the token's hash.
- **Tests:** SEC-04.

#### `/learn-link/authorize/` (GET and POST)

- **Authentication:** the learner's own session on Learn. Without it, the page sends them to sign in (`learn/learn-progress-api/inc/authorize.php:86`).
- **Authorization:** the whole request is validated before anything is shown or stored, for GET and again for POST (`learn/learn-progress-api/inc/authorize.php:80`). A POST also needs the nonce (`learn/learn-progress-api/inc/authorize.php:99`).
- **Inputs:** `client_id`, `redirect_uri`, `state`, `code_challenge` and `code_challenge_method`; on POST, `decision` and the nonce. The redirect address must equal a registered one exactly (`learn/learn-progress-api/inc/authorize.php:169`).
- **Outputs:** the form, with the program's name, the course titles and the learner's own username. After a decision, a redirect to the registered address with a one-time code, or with `access_denied`. No progress.
- **Why it cannot return another learner's data:** the grant is created for `get_current_user_id()` (`learn/learn-progress-api/inc/authorize.php:113`). No field names a learner. The page cannot be put in a frame (`learn/learn-progress-api/inc/authorize.php:363`), so a click on Approve is the learner's own.
- **Tests:** SEC-09, SEC-10, SEC-12.

#### `/learn-link/authorize/?view=connections`

- **Authentication:** the learner's own session (`learn/learn-progress-api/inc/authorize.php:134`).
- **Authorization:** none beyond that: it is the learner's own page.
- **Inputs:** `view`, which only selects the page.
- **Outputs:** for each connection, the program, the course titles and the dates. No progress, hash or token.
- **Why it cannot return another learner's data:** the user is `wp_get_current_user()` (`learn/learn-progress-api/inc/authorize.php:145`), and the grants are searched by that author (`learn/learn-progress-api/inc/connections.php:49`).
- **Tests:** `integration-connections.php`.

#### Profile section and `admin-post.php?action=learn_progress_revoke_grant`

- **Authentication:** a session in Learn's wp-admin.
- **Authorization:** `edit_users`, and `edit_user` for that learner (`learn/learn-progress-api/inc/connections.php:293`). The section checks it before it prints anything (`learn/learn-progress-api/inc/connections.php:183`), and the handler checks it before the nonce (`learn/learn-progress-api/inc/connections.php:310`).
- **Inputs:** `grant`, `user_id` and a nonce that belongs to that grant (`learn/learn-progress-api/inc/connections.php:314`).
- **Outputs:** the same connection details as above, for an administrator, and a fixed message. No progress.
- **Why it cannot return another learner's data:** this is the one Learn route that accepts a user ID. It serves only people who may already edit that user, it shows no progress, and the grant must belong to the learner named (`learn/learn-progress-api/inc/connections.php:318`).
- **Tests:** SEC-19 in `integration-connections.php`.

#### Privacy exporter and eraser

- **Authentication and authorization:** WordPress runs them from its own privacy screens, for people with its privacy capabilities.
- **Inputs:** the email address of the request.
- **Outputs:** the program, the course titles and the dates of each grant. The eraser returns a count.
- **Why they cannot return another learner's data:** the user is the one with that email address (`learn/learn-progress-api/inc/privacy.php:73`), and the grants are searched by that author (`learn/learn-progress-api/inc/privacy.php:84`). The data comes from a summary that has no hash (`learn/learn-progress-api/inc/grants.php:180`). The eraser works the same way (`learn/learn-progress-api/inc/privacy.php:178`).
- **Tests:** `integration-privacy.php`.

### 2.2 Dashboard

While the `learn_enabled` switch is off, which is the default, the handlers are not registered (`dashboard/includes/modules/class-wpcpm-learn-progress.php:43`). The privacy tools and the cleanup on user deletion always run, so that data can be erased with the switch off.

#### `wpcpm_learn_connect`

- **Authentication:** a session, through `admin_post_` only.
- **Authorization:** a nonce (`dashboard/includes/modules/class-wpcpm-learn-progress.php:544`) and being a student (`dashboard/includes/modules/class-wpcpm-learn-progress.php:548`). A withdrawn student is refused (`dashboard/includes/modules/class-wpcpm-learn-progress.php:554`).
- **Inputs:** the nonce.
- **Outputs:** a redirect to Learn with a fresh `state` and the PKCE challenge. The verifier stays on the server.
- **Why it cannot return another learner's data:** the student is `wp_get_current_user()` (`dashboard/includes/modules/class-wpcpm-learn-progress.php:546`), and the `state` is stored with that ID (`dashboard/includes/modules/class-wpcpm-learn-progress.php:568`).
- **Tests:** SEC-20.

#### `wpcpm_learn_callback`

- **Authentication:** a session. A signed-out browser is only sent to sign in (`dashboard/includes/modules/class-wpcpm-learn-progress.php:828`).
- **Authorization:** a `state` that exists and belongs to this user (`dashboard/includes/modules/class-wpcpm-learn-progress.php:738`). It is deleted before anything is checked, so it works once (`dashboard/includes/modules/class-wpcpm-learn-progress.php:730`).
- **Inputs:** `state`, `code` and `error`.
- **Outputs:** a redirect to the Student Dashboard and a message. When the account is refused, the message names the Learn username that was approved and the student's own.
- **Why it cannot return another learner's data:** everything is saved for the session's user (`dashboard/includes/modules/class-wpcpm-learn-progress.php:733`). Before anything is saved, Learn's username or profile slug must match the student's known name (`dashboard/includes/modules/class-wpcpm-learn-progress.php:788`). Otherwise the token is withdrawn.
- **Tests:** SEC-11, SEC-13.

#### `wpcpm_learn_withdraw` and `wpcpm_learn_allow`

- **Authentication:** a session, through `admin_post_` only.
- **Authorization:** the program's manage capability, before anything is read (`dashboard/includes/modules/class-wpcpm-learn-progress.php:835`, `dashboard/includes/modules/class-wpcpm-learn-progress.php:923`), and then a nonce that belongs to that student (`dashboard/includes/modules/class-wpcpm-learn-progress.php:842`, `dashboard/includes/modules/class-wpcpm-learn-progress.php:930`).
- **Inputs:** `student`, and for a withdrawal `reason`, of at most 500 characters.
- **Outputs:** a redirect and a fixed message. A withdrawal also emails the student. No progress.
- **Why they cannot return another learner's data:** they accept a student ID, but only from people who already see every student, and they return no progress.
- **Tests:** SEC-19.

#### The Student Report Card

- **Authentication:** the plugin's page asks for a session.
- **Authorization:** it happens in the plugin, outside this repository. `panel()` shows the student it receives (`dashboard/includes/modules/class-wpcpm-learn-progress.php:280`). That student comes from `WPCPM_Students_Dashboard::resolve_student()`, which reads `wpcpm_student_view` only when the viewer has the manage capability, and otherwise returns the viewer (`includes/modules/class-wpcpm-students-dashboard.php:363`, in the plugin). Checked in 1.123.107 with blocks #3 and #5 of `dashboard/INTEGRATION.md` applied: 1.123.107 has no Learn panel of its own, and block #5 adds the one call to `panel()`, in `WPCPM_Students_Dashboard::render_links()`.
- **Inputs:** none of its own.
- **Outputs:** the student's full results. The Connect button appears only for the owner (`dashboard/includes/modules/class-wpcpm-learn-progress-card.php:123`), and the withdrawal form only for a program Administrator (`dashboard/includes/modules/class-wpcpm-learn-progress-card.php:610`).
- **Why it cannot return another learner's data:** the cache is read by that student's ID (`dashboard/includes/modules/class-wpcpm-learn-progress.php:288`). Only the owner's own visit can start a read from Learn (`dashboard/includes/modules/class-wpcpm-learn-progress.php:291`).
- **Tests:** `test-learn-progress.php`, `test-learn-card.php`.

#### The Mentor Report Card

- **Authentication:** the plugin's page asks for a session.
- **Authorization:** in the plugin. `WPCPM_Mentors_Dashboard::resolve_mentor()` reads `wpcpm_mentor` only when the viewer has the manage capability, and otherwise returns the viewer when they are a mentor (`includes/modules/class-wpcpm-mentors-dashboard.php:788`, in the plugin). The students are the ones in that mentor's own list, which the Airtable sync writes. Checked in 1.123.107.
- **Inputs:** none of its own.
- **Outputs:** one line with a percentage and two lesson counts (`dashboard/includes/modules/class-wpcpm-learn-progress-mentor.php:68`), and whether the student is connected, for the search (`dashboard/includes/modules/class-wpcpm-learn-progress-mentor.php:92`). No grade, no lesson and no date.
- **Why it cannot return another learner's data:** the cache is read by the ID of the student in that row (`dashboard/includes/modules/class-wpcpm-learn-progress-mentor.php:137`), and the line never calls Learn.
- **Tests:** `test-learn-mentor.php`.

#### Privacy exporter and eraser

- **Authentication and authorization:** WordPress runs them from its own privacy screens, for people with its privacy capabilities.
- **Inputs:** the email address of the request.
- **Outputs:** the Learn username and profile slug, the dates, and a summary of the cached progress. Never a token, sealed or plain.
- **Why they cannot return another learner's data:** the user is the one with that email address (`dashboard/includes/modules/class-wpcpm-learn-progress-sync.php:146`), and every value is read by that user's ID. The eraser also asks Learn to delete the grant (`dashboard/includes/modules/class-wpcpm-learn-progress-sync.php:254`).
- **Tests:** `test-learn-progress-sync.php`.

#### The nightly warmer

- **Authentication and authorization:** a scheduled task, with no request behind it. It does nothing while the switch is off (`dashboard/includes/modules/class-wpcpm-learn-progress-sync.php:337`).
- **Inputs:** none from outside.
- **Outputs:** none to a visitor. It stores the number of reads that worked and failed.
- **Why it cannot return another learner's data:** each student is read with their own token (`dashboard/includes/modules/class-wpcpm-learn-progress-sync.php:444`). An answer for a different username is refused, and the cache stays as it was (`dashboard/includes/modules/class-wpcpm-learn-progress-sync.php:501`).
- **Tests:** SEC-13 and SEC-20 in `test-learn-progress-sync.php`.

## 3. The technical guide's checklist, point by point

Section 6 of the technical guide, "Security checklist for the Learn half". The quotes are its own words.

| # | Requirement | Defense | Test |
|---|---|---|---|
| 1 | "Authenticate the token inside each learn-progress route's permission callback. Never use the determine_current_user filter for it, or the token would work on every other route of Learn too." | `GET /me` authenticates in its permission callback (`learn/learn-progress-api/inc/rest.php:46`). The code never hooks `determine_current_user` and never calls `wp_set_current_user()`. See the note below for `DELETE /token` | SEC-07 |
| 2 | "Store only a hash of each token; compare with hash_equals(). Tokens are 32 random bytes." | `random_bytes( 32 )` (`learn/learn-progress-api/inc/tokens.php:22`), a keyed SHA-256 hash (`learn/learn-progress-api/inc/tokens.php:36`) and `hash_equals()` (`learn/learn-progress-api/inc/tokens.php:109`) | SEC-17, `test-tokens-pure.php` |
| 3 | "The redirect address must match a registered one exactly. "state" is single use. PKCE uses S256 only. Codes last 10 minutes and work once." | Exact comparison (`learn/learn-progress-api/inc/authorize.php:169`); `state` deleted on first use (`dashboard/includes/modules/class-wpcpm-learn-progress.php:730`); S256 only (`learn/learn-progress-api/inc/authorize.php:170`); ten minutes (`learn/learn-progress-api/inc/grants.php:82`); one use (`learn/learn-progress-api/inc/exchange.php:139`) | SEC-09, SEC-10, SEC-11 |
| 4 | "The consent form has a nonce and works only for a signed-in learner." | The session (`learn/learn-progress-api/inc/authorize.php:86`) and the nonce (`learn/learn-progress-api/inc/authorize.php:99`) | SEC-12 |
| 5 | "Rate-limit reads per token (the spec suggests 60 an hour) and answer 429 with Retry-After." | 60 (`learn/learn-progress-api/inc/rate.php:15`), counted before anything is read (`learn/learn-progress-api/inc/rest.php:147`); the header (`learn/learn-progress-api/inc/rest.php:252`) | SEC-16 |
| 6 | "Responses carry Cache-Control: no-store. Logs never contain tokens or codes." | Added to every answer of these routes, errors included (`learn/learn-progress-api/inc/rest.php:247`). Neither half writes to a log: there is no `error_log()` call | SEC-21, SEC-18 |
| 7 | "Offer the WordPress privacy tools: export and erase a learner's grants." | The exporter (`learn/learn-progress-api/inc/privacy.php:65`) and the eraser (`learn/learn-progress-api/inc/privacy.php:164`) | `integration-privacy.php` |

**Note on point 1.** `POST /token` and `DELETE /token` have an open permission callback. `POST /token` has no token to check yet: the code and its verifier authenticate it. `DELETE /token` does check the token, but in its callback (`learn/learn-progress-api/inc/rest.php:63`, `learn/learn-progress-api/inc/rest.php:191`). It must accept a grant that a Learn administrator already withdrew, which the permission callback of `GET /me` refuses, and it does not count toward the read limit. So it meets the point's purpose, that the token opens nothing else, but not its letter.

## 4. OWASP API Security Top 10 (2023)

**API1 Broken Object Level Authorization.** This is the main risk of an endpoint that returns a person's results. No learner identifier is accepted by a route that returns progress. The learner comes from the grant, and the grant from the token (`learn/learn-progress-api/inc/rest.php:153`). Section 2 shows it route by route, and SEC-06 tests it.

**API2 Broken Authentication.** Tokens and codes are 32 random bytes, stored only as keyed hashes. PKCE ties the code to the server that asked for it, the code works once, and a reused code deletes the grant (`learn/learn-progress-api/inc/exchange.php:119`). A malformed token and an unknown one get the same answer. Known limit: a token has no expiry date. It ends when it is withdrawn, when the learner approves the same client again, or when the learner's account is deleted.

**API3 Broken Object Property Level Authorization.** The body is built field by field from the contract, not by returning a WordPress object (`learn/learn-progress-api/inc/response.php:42`). It has no email address and no numeric user ID. No route writes a property that the request names.

**API4 Unrestricted Resource Consumption.** A token reads 60 times an hour (`learn/learn-progress-api/inc/rate.php:44`). An address can fail ten exchanges a minute (`learn/learn-progress-api/inc/exchange.php:215`). Known limits: both counters are transients, so requests that arrive at the same moment can pass slightly over them. The address is `REMOTE_ADDR` (`learn/learn-progress-api/inc/exchange.php:253`), so behind a proxy the server has to set it to the real client. That is a deployment question for the Meta team.

**API5 Broken Function Level Authorization.** Withdrawing and reopening a connection check the capability first and the nonce second, on both sites (`learn/learn-progress-api/inc/connections.php:310`, `dashboard/includes/modules/class-wpcpm-learn-progress.php:835`). SEC-19 tests people without the capability.

**API6 Unrestricted Access to Sensitive Business Flows.** The sensitive flow is connecting an account. It needs a session on both sites, a nonce on both sites and the learner's own approval, and the page cannot be framed (`learn/learn-progress-api/inc/authorize.php:363`). A withdrawn student cannot connect again until an Administrator allows it (`dashboard/includes/modules/class-wpcpm-learn-progress.php:745`).

**API7 Server Side Request Forgery.** Learn makes no request to an address it receives: the redirect address is only sent to the browser, and only when it is registered. The Dashboard calls one address, the `learn_base_url` setting (`dashboard/includes/modules/class-wpcpm-learn-client.php:397`), and never follows a redirect, so a token cannot be carried to another host (`dashboard/includes/modules/class-wpcpm-learn-client.php:603`). Known limit: whoever can edit the plugin's settings chooses that address. 1.123.107 has no `learn_base_url` of its own: block #3 of `dashboard/INTEGRATION.md` adds it, and with that block applied the settings accept only HTTPS, or plain HTTP to `localhost` on a site marked as local.

**API8 Security Misconfiguration.** The Dashboard half is off by default (`dashboard/includes/modules/class-wpcpm-learn-progress.php:66`). The Learn half has no client until one is registered (`learn/learn-progress-api/inc/clients.php:22`): without one, the consent screen answers 400, an exchange gets an error, and no new token can be issued. A malformed client is treated as no client (`learn/learn-progress-api/inc/clients.php:35`). Answers are not cacheable, and the consent page sends `X-Frame-Options` and `Referrer-Policy`.

**API9 Improper Inventory Management.** There is one version, `learn-progress/v1` (`learn/learn-progress-api/inc/rest.php:19`), described by a frozen [contract](../contract/learn-progress-v1.md). Section 2 is the inventory of everything that answers a request.

**API10 Unsafe Consumption of APIs.** The Dashboard does not trust Learn's answer. `parse()` refuses an unknown contract, an unknown status, a wrong type or a repeated ID (`dashboard/includes/modules/class-wpcpm-learn-client.php:51`), and it clamps percentages and grades. Learn's error messages are never shown: the Dashboard uses its own words. The card escapes every value. SEC-14 and SEC-15 test both.

## 5. Results of SEC-01 to SEC-21

The checks were run on December 5, 2026, on the code named in the header: WordPress 7.1.5, Sensei LMS 4.26.4, PHP 8.4.27 on the Learn site and PHP 8.4.25 for the Dashboard suites. The HTTP checks ran; none was skipped.

- **Learn:** `run-pure.php` passed with 5 suites and 110 checks, and `run-all.php` with 9 suites and 463 checks: reader 103, me 25, grants 50, authorize 73, token 56, bearer 30, connections 48, privacy 22 and the contract round trip 56.
- **Dashboard:** the five Learn Link suites passed with 726 checks: client 204, progress 205, card 150, progress-sync 121 and mentor 46.

Rafael's and Pedro's rows come from the labels in their branches, `add/75-learn-security-checks` and `add/75-dashboard-security-checks`. Each label below was found in the code before it was written here.

| ID | What it checks | Owner | Suite | Check label | Result |
|---|---|---|---|---|---|
| SEC-01 | No token | Rafael | `integration-bearer.php` | `SEC-01/02/03 missing Authorization header: 401 learn_progress_invalid_token and no-store`, and the same for `Basic header` | Pass |
| SEC-02 | An unknown token | Rafael | `integration-bearer.php` | `SEC-01/02/03 unknown 43-character token: 401 learn_progress_invalid_token and no-store` | Pass |
| SEC-03 | A malformed token | Rafael | `integration-bearer.php` | `SEC-01/02/03 short Bearer token: 401 learn_progress_invalid_token and no-store`, and the same for `extra spaces in Bearer header` and `42-character Bearer token` | Pass |
| SEC-04 | A deleted token | Rafael | `integration-bearer.php` | `SEC-04 a read after DELETE /token answers 401 learn_progress_invalid_token`; `SEC-04 a repeated DELETE /token answers 401 learn_progress_invalid_token`; `SEC-04 DELETE /token answers 204 even when the hourly read limit is exhausted` | Pass |
| SEC-05 | A grant withdrawn on Learn | Rafael | `integration-bearer.php`, `integration-connections.php` | `SEC-05 a revoked grant answers 403 learn_progress_revoked with no-store`; `SEC-05: an administrator withdraws the grant`; `SEC-05: GET /me with the old token answers 403 learn_progress_revoked` | Pass |
| SEC-06 | Another learner's data (BOLA) | Rafael | `integration-bearer.php`, `integration-me.php`, `integration-connections.php` | `SEC-06 token for learner 07 with ?user_id, ?user, ?author, and X-User for learner 08 still returns learner 07`; `SEC-06 learner 07 asking for learner 08's data gets their own`; `SEC-06: it never lists another learner's grant` | Pass |
| SEC-07 | The token on other routes | Rafael | `integration-bearer.php` | `SEC-07 valid Learn Link token on /wp/v2/users/me answers 401 and leaves current user 0`; `SEC-07 valid Learn Link token on /wp/v2/posts?status=private is refused and leaves current user 0` | Pass |
| SEC-08 | Widening the course list | Rafael | `integration-bearer.php`, `integration-me.php` | `SEC-08 ?courses narrows to a whitelisted course and ignores unknown IDs`; `SEC-08 ?courses=<a post outside the whitelist> reveals nothing` | Pass |
| SEC-09 | Open redirect | Wilberth | `integration-authorize.php` | `user <id>: a foreign host gives 400 and no redirect`, and the same for `another port` and `a trailing slash on the address`, signed out and signed in | Pass. The ID is in the comment above these checks, not in their labels |
| SEC-10 | PKCE downgrade | Wilberth | `integration-authorize.php` | `user <id>: method plain gives 400 and no redirect`, signed out and signed in | Pass. The ID is in the comment above this check, not in its label |
| SEC-11 | Reusing a code (Learn) | Wilberth | `integration-token.php` | `SEC-11 the same code again: invalid_grant`; `SEC-11 the grant is deleted`; `SEC-11 the token no longer finds anything` | Pass |
| SEC-11 | Reusing the `state`, or another user's (Dashboard) | Pedro | `test-learn-progress.php` | `SEC-11 an expired state is read and deleted before the user check`; `SEC-11 another user gets the same expired outcome`; `SEC-11 I-D04 a reused state is expired even when denial is repeated` | Pass |
| SEC-12 | Consent without a nonce | Wilberth | `integration-authorize.php` | `SEC-12 POST with no nonce: 403 and no redirect`; `SEC-12 POST with a wrong nonce: 403 and no redirect`; `SEC-12 no grant after a refused POST` | Pass |
| SEC-12 | Consent inside a frame | Wilberth | `integration-authorize.php`, and by hand | `HTTP form: X-Frame-Options DENY and Referrer-Policy no-referrer` | Pass, by the header and in a browser (section 6). The label does not carry the ID |
| SEC-13 | Another person's identity | Pedro | `test-learn-progress.php`, `test-learn-progress-sync.php`, `test-learn-card.php` | `SEC-13 I-D03 identity mismatch revokes once`; `SEC-13 I-D03 identity mismatch stores no connection meta`; `SEC-13 different username returns wpcpm_learn_identity`; `SEC-13 different username keeps previous cache intact`; `SEC-13 a student never sees the Administrator identity notice` | Pass |
| SEC-14 | Altered or malicious data | Rafael | `test-learn-client.php`, `test-learn-progress-sync.php` | Thirteen labels that start with `SEC-14` in the client suite, such as `SEC-14 another contract version is refused`, `SEC-14 an unknown course status is refused` and `SEC-14 a percentage above 100 is capped`; `SEC-14 unknown vocabulary keeps previous cache intact` | Pass |
| SEC-15 | Escaping | Pedro | `test-learn-card.php`, `test-learn-mentor.php` | `U-D13 UI-09 lesson title is escaped`; `U-D13 UI-09 course title is escaped`; `SEC-15 U-D14 UI-09 removing esc_html makes all escaping checks fail`; in the mentor suite's "Escaping (SEC-15)" section, `markup in the cache never reaches the line` | Pass. The third check renders a copy of the card without `esc_html` and confirms that the escaping checks then fail, so they are not passing by accident |
| SEC-16 | The read limit | Rafael | `integration-bearer.php`, `integration-token.php`, `test-learn-progress-sync.php` | `SEC-16 first 60 reads in the hour all answer 200`; `SEC-16 61st read answers 429 learn_progress_slow_down with Retry-After header and no-store`; `SEC-16 the eleventh: 429 with no-store`; `SEC-16 twelve good exchanges from one address in a minute: twelve 200s, no 429`; `SEC-16 call during Retry-After cooldown makes no HTTP request` | Pass |
| SEC-17 | Secrets at rest (Learn) | Wilberth | `integration-grants.php`, `integration-privacy.php`, and by hand | `SEC-17 no stored value contains an issued token or code`; `SEC-17 export contains no plain code or token and no hashes` | Pass. In the database, the one grant present stores 64 hexadecimal characters |
| SEC-17 | Secrets at rest (the sealed token) | Pedro | `test-learn-progress.php`, and by hand | `SEC-17 I-D02 success stores a sealed token`; `SEC-17 success never stores the plain token` | Pass. On the Dashboard site, the stored value is 96 characters and no table holds the token in plain text (section 6) |
| SEC-18 | Secrets in the history | Wilberth | By hand | Section 6 | Pass |
| SEC-18 | Secrets in the Learn log | Wilberth | By hand | Section 6 | Pass |
| SEC-18 | Secrets in the Dashboard log | Wilberth | By hand | Section 6 | Pass |
| SEC-19 | Who may withdraw | Pedro | `test-learn-progress.php`; on Learn, `integration-connections.php` | `SEC-19 withdrawal checks the management capability first`; `SEC-19 a mentor gets a 403 from allow reconnect`; `SEC-19: a learner without edit_users is refused before anything else`; `SEC-19: a nonce for another grant`; `SEC-19: a grant of another user` | Pass |
| SEC-20 | The switch is off | Pedro | `test-learn-progress.php`, `test-learn-progress-sync.php` | `SEC-20 disabled registers no handlers`; `SEC-20 schedule does nothing when disabled`; `SEC-20 run makes no HTTP call when disabled`; `SEC-20 lifecycle registers personal data eraser when disabled` | Pass. With the switch off, the privacy tools and the user deletion hook stay registered, so a student's data can still be exported and erased |
| SEC-21 | `Cache-Control: no-store` | Rafael | `integration-me.php`, `integration-bearer.php` | `SEC-21 wrong X-WP-Nonce: 403 rest_cookie_invalid_nonce, and our filter adds no-store`; `SEC-21 wrong X-WP-Nonce over HTTP: 403 rest_cookie_invalid_nonce, and Cache-Control includes no-store`; every learn-progress 401, 403 and 429 check in `integration-bearer.php` also asserts `no-store` | Pass |

SEC-18 is manual by nature: it looks at the repository and at a site's log, not at the code's behavior.

## 6. Secret search over the history (SEC-18)

The search covers every local and remote branch, and tags: 335 commits on December 7, 2026, of which 152 are merges. `git log -p` leaves out the changes of a merge, so `-m` adds them. It repeats lines, so the distinct values are what counts.

```sh
L='git log --all -p -m --no-color'

$L | grep -aciE 'pkce'     # control: must be more than 0
$L | grep -acE  'Bearer [A-Za-z0-9_-]{43}|-----BEGIN'
$L | grep -aiE  'password[[:space:]]*[:=]' | sort -u
$L | grep -aoE  'pat[A-Za-z0-9]{14}\.|gh[pousr]_[A-Za-z0-9]{30}|github_pat_[A-Za-z0-9]{22}|AKIA[0-9A-Z]{16}|xox[baprs]-' | sort -u
$L | grep -aoE  '(^|[^A-Za-z0-9_-])[A-Za-z0-9_-]{43}([^A-Za-z0-9_-]|$)' | sed -E 's/[^A-Za-z0-9_-]//g' | sort | uniq -c
$L | grep -aE '^[+-]' | grep -aoE '[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}' | sort -u
```

Result on December 7, 2026:

| Pattern | Matches | Explanation |
|---|---|---|
| Control (`pkce`) | 526 lines | The search reads the history |
| A Bearer token of 43 characters, or a private key | 3 lines, all from this page | The `-----BEGIN` pattern in the commands above, and the sentence below the table |
| `password:` or `password=` | Only this row | The history shows it twice, as an added line and as context |
| Airtable, GitHub, AWS and Slack keys | 0 | |
| Any string of 43 characters, the length of a token | 3 distinct values | `E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM` and `dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk` are the public example of RFC 7636, appendix B. `ABCdefGHIjklMNOpqrSTUvwxYZ_0123456789-abcde` is an invented value in the tests |
| Email addresses in the changes | Only `example.test` addresses, and `git@github.com` | Invented data, and the address of a Git remote |

Once this page is in the history, the second and third searches also match its own text: the `-----BEGIN` pattern and the `password` examples above. Those matches are expected, and no match comes from anywhere else.

**Logs.** On the Learn site, with `WP_DEBUG_LOG` on and the code named in the header, the suites `authorize`, `token`, `bearer`, `me` and `connections` ran on December 5 and all passed. They include a consent request and a code exchange over HTTP. The log held the control line written on purpose and four lines that WordPress writes for its automatic updates, and no token, code or `Bearer` header:

```sh
grep -cE 'Bearer |[?&]code=|(^|[^A-Za-z0-9_-])[A-Za-z0-9_-]{43}([^A-Za-z0-9_-]|$)' wp-content/debug.log
```

On both sites, with `WP_DEBUG_LOG` on, a whole connection then ran in a browser (Microsoft Edge, headless), with the Learn module files of `179cd87` on the Dashboard:

1. An Administrator allowed an invented, withdrawn student to reconnect.
2. The student pressed "Connect your Learn account", approved on Learn's consent screen, and saw their progress on the Student Report Card.
3. The Administrator withdrew the connection with a reason. Learn deleted the grant, and the student saw the connection as withdrawn.
4. The Administrator allowed reconnecting again.

Afterwards, each log held only its control line and lines that WordPress itself writes, such as the start and end of automatic updates. The same search found no token, code or `Bearer` header in either log. While the student was connected, the Dashboard stored the token sealed (96 characters, not the shape of a token), and no row of the user meta, options or post meta tables contained the token in plain text.

The consent page, loaded in a frame from the Dashboard's address, arrived with `X-Frame-Options: DENY`.

The walk-through ran on December 3. No file under `dashboard/includes/` changed after that, so it was not repeated.
