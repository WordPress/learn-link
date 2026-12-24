# The final demo

A 15-minute script for the final demo with Maciej Pilarski, Isotta Peira and Rita Robles Loaiza, on 10 or 11 December 2026 (#78). It has ten parts and seventeen steps.

- **Status:** draft. The rehearsal on 9 December times each part, and the result of the demo is added at the end of this page.
- **Where:** the two local sites on the presenter's computer, Learn at `http://localhost:8882` and the Dashboard at `http://localhost:8883`, as handbook section 2 asks: "On local copies of both sites, a test student connects once and sees their progress, and a test mentor sees it for their students."
- **Data:** invented only. Nobody shows a token, a code, a `state`, a hash, a password or a real email address on screen, and no address bar with query parameters during the connect flow.

## People and accounts

| Account | Site | Role in the demo |
| --- | --- | --- |
| `learnlink-student-01` (Ada Example) | Both | The student who connects. The same username exists on Learn and on the Dashboard |
| `learnlink-mentor-01` (Grace Example) | Dashboard | The student's mentor, for the Mentor Report Card |
| The site's Administrator | Dashboard | Withdraws the connection, allows reconnecting, and sees the identity notice |
| `learnlink-learner-07`, `-11` and `-14` | Learn | Read by the suites shown in part 3: 07 is halfway (50%), 11 has a failed quiz with a required pass mark, 14 has a quiz waiting to be graded. `integration-bearer.php` uses 07 for SEC-06 |

## Before the demo

Run these the day before and again 30 minutes before the start.

1. Both sites run the code of `trunk` after #75 and #76 merge. On Learn, the plugin is linked from `learn/learn-progress-api/`. On the Dashboard, the Learn Link files are copied from `dashboard/` into the team's local WPCredits Program Manager (1.123.98), which has blocks #1a to #11 and #13 of [`dashboard/INTEGRATION.md`](../dashboard/INTEGRATION.md) applied; block #12 only adds the guide section, which the demo does not show. The full list, against 1.123.107, is what the staging build in step 16 uses.
2. On the Dashboard, Learn Link is on, "Learn site URL" is `http://localhost:8882`, "Client ID" is `wpcredits`, and "Course IDs" names the two test courses, with the track course first.
3. On Learn, the local `wpcredits` client is registered by a must-use plugin outside this repository, with the Dashboard's callback address.
4. The suites pass on both halves, as listed in [`docs/testing.md`](testing.md).
5. `learnlink-student-01` starts **not connected**, and the Learn site has no session for them. To get there, revoke the grant on Learn and delete the Dashboard's connection meta for that student, or have an Administrator withdraw and then allow reconnecting (which also sends the withdrawal email).
6. The username on that student's Student Report Card is the original one, and the Dashboard holds no pause from an earlier Learn outage (the `wpcpm_learn_card_outage` transient).
7. Three browser windows, signed in at the same time (use separate profiles or private windows):
   - **Window A, the student:** the Student Report Card of `learnlink-student-01`.
   - **Window B, the Administrator:** the same card through `?wpcpm_student_view=`, the Emails tool, and later the endpoint and the documents.
   - **Window C, the mentor:** the Mentor Report Card of `learnlink-mentor-01`.
8. A page with the six states of the panel, rendered locally from the contract's invented example files, open in window B. Delete it after the demo.
9. A tab on the staging build's Learn Link settings, or on its screenshot, with "Enable Learn Link" off and the build's version, and a tab on the pull request to WordPress/Learn.
10. Clear the terminal after starting the sites: `studio site start` prints a password.

## The script

| Step | Time | Who | Window | What to do | What the audience sees |
| --- | --- | --- | --- | --- | --- |
| 1 | 0:00 to 1:00 | Wilberth | B | **What Learn Link is.** Open [the contract](../contract/learn-progress-v1.md) at its `GET /me` example. Learn Link shows a student's own Learn progress on their Student Report Card, only after they approve it; the two halves meet in this contract | The invented example answer: `contract`, `learner`, `courses` |
| 2 | 1:00 to 4:00 | Rafael | A | **The card starts empty.** Open the Student Report Card | "Connect your Learn account to show your course progress here." |
| 3 | | Rafael | A | **Sign in to Learn (E2E-01).** Press "Connect your Learn account" and sign in to Learn as `learnlink-student-01`. The Dashboard never sees the password | Learn's sign-in form |
| 4 | | Rafael | A | **The consent screen.** Read it aloud: what is shared, who sees it, for how long. Approve | "Share your Learn progress?", the program, the two courses and the signed-in username |
| 5 | | Rafael | A | **Connected (E2E-02).** Back on the card, reload it once | "Your Learn account is connected.", the course at 50%, 4 of 8 lessons, and when it was last updated |
| 6 | 4:00 to 5:30 | Rafael | B | **The endpoint without a token.** Open `http://localhost:8882/wp-json/learn-progress/v1/me` | `401` and `learn_progress_invalid_token` |
| 7 | | Rafael | B | **A token only reads its owner (SEC-06).** Show the SEC-06 check of `integration-bearer.php` and its run: learner 07's token sent with `?user_id`, `?user`, `?author` and `X-User` for learner 08 still returns learner 07. `integration-reader.php` reads all twenty seeded learners, 11 and 14 among them | `ALL PASS (30 checks)` for `integration-bearer.php` |
| 8 | 5:30 to 6:30 | Rafael | A | **Learn down (E2E-05).** Make the student's cached progress older than the six-hour cache time, stop the Learn site (`studio site stop`), and reload the card | "Learn did not answer just now. These are your results as of ...", with the cached numbers and their date. Never 0% |
| 9 | 6:30 to 9:00 | Pedro | B | **The six states of the panel.** Three were seen live: not connected, in progress and Learn unavailable. Withdrawn comes in part 7. Show all six on the rendered page. Start the Learn site again (`studio site start`) and delete the `wpcpm_learn_card_outage` transient | Each state has its own words, and no state shows 0% for a missing result |
| 10 | 9:00 to 10:00 | Pedro | C | **The mentor line (E2E-07).** Run the nightly warmer once (`studio wp cron event run wpcpm_learn_progress_nightly`), then reload the Mentor Report Card | One line: "Learn: 50% of the track course, 4 of 8 lessons". No grades, no answers, no lessons one by one |
| 11 | 10:00 to 11:30 | Pedro | B | **The Administrator withdraws, with a reason (E2E-06).** On the student's card, type a reason and press "Withdraw Learn connection" | The reason is required |
| 12 | | Pedro | A and B | **What withdrawal does.** The student's card, the withdrawal email in the Emails tool's log, and the student's connections on Learn | "This connection was withdrawn on ..."; the email names the Administrator and the reason; Learn holds no grant for the student |
| 13 | | Pedro | B | **Allow reconnecting.** Press "Allow reconnecting", then reload window A | The student sees "Connect your Learn account" again; reconnecting is their choice |
| 14 | 11:30 to 12:00 | Pedro | B | **The identity notice (#52, E2E-04's warning).** Change the username on the student's Student Report Card after connecting (for example to `learnlink-otro-nombre`), reload the card as the Administrator, then restore the username | The notice names both usernames, and the connection is kept until a person decides |
| 15 | 12:00 to 14:00 | Wilberth | B | **The security review** ([`docs/security-review.md`](security-review.md)): the one property it checks, one route followed from the token to the learner, and the results | "A token can only ever read its own learner's progress." Learn: 14 suites (110 and 463 checks). Dashboard: 5 suites (726 checks). SEC-01 to SEC-21 pass |
| 16 | | Wilberth | B | **The pull request to WordPress/Learn and the switch.** What the module adds, and why it stays inert until Meta registers a client. Then the staging build's settings | The open pull request. "Enable Learn Link" off, and the build's version |
| 17 | 14:00 to 15:00 | All | | **Questions.** Each comment is written down | |

If time runs short, drop step 14 (the identity notice) first, then step 8 (Learn down). Never drop connecting, the mentor line or the security review: they are the criteria of handbook sections 2 and 10.

## Rehearsal checks

The rehearsal on 9 December goes through E2E-01 to E2E-08 (the "Test case IDs" table of [`docs/testing.md`](testing.md)). The script shows E2E-01, E2E-02, E2E-05, E2E-06 and E2E-07, and step 14 shows the identity notice. The rehearsal also checks:

| ID | How | Expected |
| --- | --- | --- |
| E2E-03 | Press "Deny" on the consent screen | Back on the card, still not connected, and no connection stored |
| E2E-04 | Approve while signed in to Learn as a different account, for example `learnlink-learner-07` | The Dashboard revokes the grant at once and stores no connection. The card says "The Learn account you approved belongs to @learnlink-learner-07. Your Student Report Card is for @learnlink-student-01. Sign in to Learn as @learnlink-student-01 and try again." |
| E2E-06, on Learn | After step 11, read `/me` with the old token (the suite `integration-bearer.php`, SEC-04 and SEC-05) | 401 or 403, with `no-store` |
| E2E-08 | Stop Learn, withdraw, start Learn, run the warmer | The withdrawal waits as pending, and the warmer sends it to Learn |

## Optional: connecting from staging

A connection from the staging Dashboard to a local Learn was shown on the integration day, 13 November ([`docs/integration-day.md`](integration-day.md)). It is repeated only if time allows, with the temporary tunnel of [decision record 007](decisions/007-integration-tunnel.md), and the tunnel is turned off afterwards.

## After the demo

1. Start both sites, delete the `wpcpm_learn_card_outage` transient, and restore the student's username if step 14 was cut short.
2. Run the suites again, then leave `learnlink-student-01` not connected (step 5 of "Before the demo"), so the demo can be repeated.
3. Each piece of feedback becomes an issue labeled `later`, unless it is a bug in this term's work.
4. The result of the demo and the rehearsal times are added to this page in the pull request for #78.
