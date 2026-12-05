# Architecture

Learn Link connects two WordPress sites that do not trust each other by default: Learn WordPress (learn.wordpress.org), where students take their courses, and the Dashboard (wordpresseducation.org), where their Student Report Card lives. Learn has no API that reads a learner's results, so one half of Learn Link runs on Learn and the other half runs on the Dashboard. They meet only in [the contract](../contract/learn-progress-v1.md).

```text
 Student's browser                Dashboard                          Learn
 (wordpresseducation.org)         WPCPM_Learn_Progress               Sensei extension
 ------------------------         --------------------               ----------------
 "Connect your Learn account" --> state + code_verifier
                              <-- redirect to Learn ------------->  /learn-link/authorize/
                                                                    consent screen, grant
                              <-- redirect back with code -------
                                  POST /learn-progress/v1/token -->  check verifier, mint token
                                  <-- token + wporg_username -----   (stores only its hash)
                                  identity check, seal token
 Student Report Card <---------- cache <-- GET /learn-progress/v1/me  token holder's own progress
 Mentor Report Card  <---------- cache (filled by the nightly warmer)
 Administrator withdraws ------> DELETE /learn-progress/v1/token --> grant deleted
```

## The four flows

- **Connect.** The student presses "Connect your Learn account" on their own Student Report Card. The Dashboard sends them to Learn's consent screen. They approve, Learn redirects back with a one-time code, and the Dashboard exchanges it for a token, server to server ([ADR 002](decisions/002-code-exchange-pkce.md)). The Dashboard checks that the WordPress.org username Learn reports is the student's own before it stores anything ([ADR 005](decisions/005-identity-key.md)).
- **Read.** When the student opens their Student Report Card and the cache is older than the cache window, the Dashboard calls `GET /learn-progress/v1/me` with the token and stores the answer.
- **Warm.** Once a night, a scheduled job reads every connected student, so the Mentor Report Card renders from the cache alone and never calls Learn while a page loads ([ADR 004](decisions/004-cached-pull.md)).
- **Withdraw.** An Administrator withdraws a connection on the Dashboard. The Dashboard stops using the token at once and asks Learn to delete the grant. If Learn does not answer, it keeps the token sealed only to retry nightly until Learn confirms, and then deletes it ([contract section 4](../contract/learn-progress-v1.md#4-withdrawing-access)). A student cannot disconnect: the connection lasts for the program.

## Where the safety comes from

- **The endpoint's shape.** `GET /learn-progress/v1/me` takes no user parameter and answers only for the token holder, for a course list fixed on Learn's side. There is no way to ask it about anyone else. This matters because the people building Learn Link are participants too, so they are inside the data set they build for.
- **A scoped token of its own,** not an Application Password, which can do everything its user can do ([ADR 001](decisions/001-scoped-token.md)). It reads its holder's progress and nothing else, and works only on the learn-progress routes.
- **No secret in the public code.** PKCE replaces a client secret, and tokens never appear in a URL.
- **Hashes on Learn, sealed tokens on the Dashboard.** Learn stores only the hashes of codes and tokens. The Dashboard seals the token with the plugin's `WPCPM_Secret` (AES-256-GCM) before it stores it. Neither half writes to the PHP error log, so no token, code or progress can end up there.
- **IDs only in the contract.** Course and lesson titles come from Learn's public course structure, so nothing personal travels that does not have to.

## The two halves

- [`learn/`](../learn/): the Sensei extension, `learn-progress-api`. Its files and their layers are listed in [`learn/README.md`](../learn/README.md). The pull request to WordPress/Learn proposes it as a module of the `wporg-learn` plugin; where it finally lives on Learn is still open ([ADR 003](decisions/003-where-the-learn-code-lives.md)).
- [`dashboard/`](../dashboard/): the module for the WPCredits Program Manager plugin, behind the `learn_enabled` switch, off by default. [`dashboard/README.md`](../dashboard/README.md) describes each file, and [`INTEGRATION.md`](../dashboard/INTEGRATION.md) lists where it connects to the plugin. The classes:
  - `WPCPM_Learn_Progress`: the settings, the connect, callback, withdraw and allow-reconnecting handlers, the identity check, and the six states of the panel.
  - `WPCPM_Learn_Client`: the calls to Learn and the strict parser of its answers.
  - `WPCPM_Learn_Progress_Card`: the panel on the Student Report Card.
  - `WPCPM_Learn_Progress_Mentor`: the one-line summary per student on the Mentor Report Card, and the "not connected" search. It reads the cache only and never calls Learn.
  - `WPCPM_Learn_Progress_Sync`: the cached read, the nightly warmer at 08:00 UTC, the retry of withdrawals Learn has not confirmed, and the data lifecycle.

## Routes

Every route either half adds, with how each one authenticates the caller and why it cannot return another learner's data, is in section 2 of [the security review](security-review.md).

| Half | Route | Who uses it |
| --- | --- | --- |
| Learn | `GET /wp-json/learn-progress/v1/me` | The Dashboard, with the student's token |
| Learn | `POST /wp-json/learn-progress/v1/token` | The Dashboard, to exchange the one-time code |
| Learn | `DELETE /wp-json/learn-progress/v1/token` | The Dashboard, when an Administrator withdraws a connection |
| Learn | `/learn-link/authorize/` (GET and POST) | The student, on the consent screen |
| Learn | `/learn-link/authorize/?view=connections` | The student, to see their own connections |
| Learn | The "Learn Link connections" section of a user's profile, and `admin-post.php?action=learn_progress_revoke_grant` | A Learn administrator with `edit_users`, to withdraw a grant |
| Dashboard | `admin-post.php?action=wpcpm_learn_connect` | The student, pressing "Connect your Learn account" |
| Dashboard | `admin-post.php?action=wpcpm_learn_callback` | The student's browser, coming back from Learn |
| Dashboard | `admin-post.php?action=wpcpm_learn_withdraw` and `wpcpm_learn_allow` | A program Administrator |

The Dashboard registers its four handlers only while `learn_enabled` is on.

## Privacy

Both halves add a personal data exporter and eraser to WordPress's own privacy tools. On Learn they export the program, the course titles and the dates of each grant, and erase the grants. On the Dashboard they export the Learn username and profile slug, the dates and a summary of the cached progress, never a token, and the eraser also asks Learn to delete the grant. When a user is deleted, both halves delete that user's Learn Link data. On the Dashboard these tools stay on while the switch is off, so stored data can always be removed.

## Decision records

- [001](decisions/001-scoped-token.md): a scoped token of its own, not Application Passwords.
- [002](decisions/002-code-exchange-pkce.md): a one-time code exchanged with PKCE, not a token in the redirect.
- [003](decisions/003-where-the-learn-code-lives.md): where the Learn code lives (open).
- [004](decisions/004-cached-pull.md): a cached pull with a nightly warmer, not webhooks.
- [005](decisions/005-identity-key.md): what the Dashboard keys the connection on.
- [006](decisions/006-sensei-public-functions.md): read Sensei through its public functions, plus two read-only repository calls.
- [007](decisions/007-integration-tunnel.md): the temporary tunnel for the integration day.

## Reviews and tests

- [The security review](security-review.md): the threat model, every route, the technical guide's security checklist, the OWASP API Security Top 10, and the results of SEC-01 to SEC-21.
- [Testing](testing.md): how to run every suite of both halves, and the last verified run.

## Out of scope for this term

Analytics for Administrators, the Institution Dashboard, platforms other than Learn, and sending anything back to Airtable. Write good ideas down as issues labeled `later`.
