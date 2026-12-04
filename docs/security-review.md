# Security review

- **Status:** draft. The rows marked **Pending** in section 5 wait for their owners' results in [#75](https://github.com/WordPress/learn-link/issues/75), and the line references are checked again against the final code before this is merged.
- **Scope:** the Learn half (`learn/learn-progress-api/`) and the Dashboard half (`dashboard/`).
- **Commit reviewed:** `179cd87` (`trunk`, December 3, 2026).
- **Written by:** Wilberth Mora. **Test results from:** Rafael Marín (Learn and the client) and Pedro Navarro (Dashboard).

**The property this review checks.** A token returns only the progress of the learner who approved it. No parameter, header or cookie changes whose progress is read. On the Dashboard, a student sees only their own results. Program Administrators see full results and a mentor sees a one-line summary, as the consent screen says (`learn/learn-progress-api/inc/authorize.php:297`).

**Conclusion.** Pending. It is written when every row of section 5 has a result.

References are written as `path:line`. The line named is where the check or the read happens.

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

- **Authentication:** the learner's own session on Learn. Without it, the page sends them to sign in (`learn/learn-progress-api/inc/authorize.php:97`).
- **Authorization:** the whole request is validated before anything is shown or stored, for GET and again for POST (`learn/learn-progress-api/inc/authorize.php:91`). A POST also needs the nonce (`learn/learn-progress-api/inc/authorize.php:110`).
- **Inputs:** `client_id`, `redirect_uri`, `state`, `code_challenge` and `code_challenge_method`; on POST, `decision` and the nonce. The redirect address must equal a registered one exactly (`learn/learn-progress-api/inc/authorize.php:180`).
- **Outputs:** the form, with the program's name, the course titles and the learner's own username. After a decision, a redirect to the registered address with a one-time code, or with `access_denied`. No progress.
- **Why it cannot return another learner's data:** the grant is created for `get_current_user_id()` (`learn/learn-progress-api/inc/authorize.php:124`). No field names a learner. The page cannot be put in a frame (`learn/learn-progress-api/inc/authorize.php:374`), so a click on Approve is the learner's own.
- **Tests:** SEC-09, SEC-10, SEC-12.

#### `/learn-link/authorize/?view=connections`

- **Authentication:** the learner's own session (`learn/learn-progress-api/inc/authorize.php:145`).
- **Authorization:** none beyond that: it is the learner's own page.
- **Inputs:** `view`, which only selects the page.
- **Outputs:** for each connection, the program, the course titles and the dates. No progress, hash or token.
- **Why it cannot return another learner's data:** the user is `wp_get_current_user()` (`learn/learn-progress-api/inc/authorize.php:156`), and the grants are searched by that author (`learn/learn-progress-api/inc/connections.php:49`).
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
- **Authorization:** it happens in the plugin, outside this repository. `panel()` shows the student it receives (`dashboard/includes/modules/class-wpcpm-learn-progress.php:280`). That student comes from `WPCPM_Students_Dashboard::resolve_student()`, which reads `wpcpm_student_view` only when the viewer has the manage capability, and otherwise returns the viewer. Checked in version 1.123.98, where `panel()` has one caller, `WPCPM_Students_Dashboard::render_links()`.
- **Inputs:** none of its own.
- **Outputs:** the student's full results. The Connect button appears only for the owner (`dashboard/includes/modules/class-wpcpm-learn-progress-card.php:123`), and the withdrawal form only for a program Administrator (`dashboard/includes/modules/class-wpcpm-learn-progress-card.php:610`).
- **Why it cannot return another learner's data:** the cache is read by that student's ID (`dashboard/includes/modules/class-wpcpm-learn-progress.php:288`). Only the owner's own visit can start a read from Learn (`dashboard/includes/modules/class-wpcpm-learn-progress.php:291`).
- **Tests:** `test-learn-progress.php`, `test-learn-card.php`.

#### The Mentor Report Card

- **Authentication:** the plugin's page asks for a session.
- **Authorization:** in the plugin. `WPCPM_Mentors_Dashboard::resolve_mentor()` reads `wpcpm_mentor` only when the viewer has the manage capability, and otherwise returns the viewer when they are a mentor. The students are the ones in that mentor's own list, which the Airtable sync writes. Checked in version 1.123.98.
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
