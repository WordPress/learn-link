# The final demo

A 15-minute script for the final demo with Maciej Pilarski, Isotta Peira and Rita Robles Loaiza, on 10 or 11 December 2026 (#78).

- **Status:** draft. The rehearsal on 9 December times each part, and the result of the demo is added at the end of this page.
- **Where:** the two local sites on the presenter's computer, Learn at `http://localhost:8882` and the Dashboard at `http://localhost:8883`, as handbook section 2 asks: "On local copies of both sites, a test student connects once and sees their progress, and a test mentor sees it for their students."
- **Data:** invented only. Nobody shows a token, a code, a hash, a password or a real email address on screen.

## People and accounts

| Account | Site | Role in the demo |
| --- | --- | --- |
| `learnlink-student-01` | Both | The student who connects. The same username exists on Learn and on the Dashboard |
| `learnlink-mentor-01` | Dashboard | The student's mentor, for the Mentor Report Card |
| `learnlink-learner-07` | Learn | Halfway through the course (50%). Used for the different-identity case |
| `learnlink-learner-11` | Learn | A failed quiz with a required pass mark |
| `learnlink-learner-14` | Learn | A quiz waiting to be graded |
| A program Administrator | Dashboard | Withdraws the connection and allows reconnecting |

## Before the demo

Run these the day before and again 30 minutes before the start.

1. Both sites run the code of `trunk` after #75 and #76 merge: the Learn plugin from `learn/learn-progress-api/`, and the Dashboard's Learn Link files from `dashboard/` with every block of [`dashboard/INTEGRATION.md`](../dashboard/INTEGRATION.md) applied.
2. On the Dashboard, Learn Link is on, `learn_base_url` is `http://localhost:8882`, and the course override names the two test courses, with the track course first.
3. On Learn, the local `wpcredits` client is registered by a must-use plugin outside this repository, with the Dashboard's callback address.
4. `learnlink-student-01` starts **not connected**. If it is connected, an Administrator withdraws the connection and then allows reconnecting.
5. Two browser windows, one private, so the student and the Administrator are signed in at the same time.
6. The suites pass on both halves, as listed in [`docs/testing.md`](testing.md).
7. A tab is open on the staging build's Learn Link settings, or on its screenshot, with "Enable Learn Link" off.

## The script

| Time | Who | What to show | What to check on screen |
| --- | --- | --- | --- |
| 0:00 to 1:00 | Wilberth | What Learn Link is: a student's own Learn progress on their Student Report Card, after they approve. The two halves meet in [the contract](../contract/learn-progress-v1.md) | |
| 1:00 to 4:00 | Rafael | **Connecting (E2E-01).** As `learnlink-student-01`, press "Connect your Learn account". Sign in to Learn and read the consent screen aloud: what is shared, with whom, for how long. Approve | The consent screen names the program, the two courses and the signed-in username. Back on the card: "Your Learn account is connected." |
| 4:00 to 5:30 | Rafael | **The endpoint.** Open `/wp-json/learn-progress/v1/me` in the browser with no token. Show the SEC-06 line of `integration-bearer.php`: a token sent with another learner's ID still returns its own learner | `401 learn_progress_invalid_token`, and `ALL PASS` in the suite |
| 5:30 to 6:30 | Rafael | **Learn down (E2E-05).** Stop the Learn site, expire the cache, reload the card | "Learn did not answer just now", with the cached numbers and their date, never 0% |
| 6:30 to 9:00 | Pedro | **The six states of the panel**: not connected, connected with nothing started, in progress, complete, withdrawn, and Learn unavailable | Each state has its own words, and no state shows 0% for a missing result |
| 9:00 to 10:00 | Pedro | **The mentor line (E2E-07).** Run the nightly warmer once (`studio wp cron event run wpcpm_learn_progress_nightly`), then open the Mentor Report Card as `learnlink-mentor-01` | One line, for example "Learn: 50% of the track course, 4 of 8 lessons", and no grades or lessons |
| 10:00 to 11:30 | Pedro | **Withdrawal and "Allow reconnecting" (E2E-06).** As the Administrator, withdraw with a reason. Show the student's card and the mail in the Emails tool's log. Then allow reconnecting | The card says the connection was withdrawn; the mail names the Administrator and the reason; Learn holds no grant for the student |
| 11:30 to 12:00 | Pedro | **The identity notice.** What an Administrator sees when the username on the Student Report Card changes after connecting (#52) | The notice names both usernames, and the connection stays until an Administrator acts |
| 12:00 to 14:00 | Wilberth | **The security review** ([`docs/security-review.md`](security-review.md)): the property it checks, one route followed from token to learner, and the SEC results. **The pull request to WordPress/Learn**: what it adds and why it stays inert until Meta registers a client | The link to the open pull request. The staging build's settings with "Enable Learn Link" off |
| 14:00 to 15:00 | All | Questions | |

If time runs short, drop the identity notice first, then Learn down. Never drop connecting, the mentor line or the security review: they are the criteria of handbook sections 2 and 10.

## Optional: connecting from staging

A connection from the staging Dashboard to a local Learn was shown on the integration day, 13 November ([`docs/integration-day.md`](integration-day.md)). It is repeated only if time allows, with the temporary tunnel of [decision record 007](decisions/007-integration-tunnel.md), and the tunnel is turned off afterwards.

## After the demo

- Each piece of feedback becomes an issue labeled `later`, unless it is a bug in this term's work.
- The result of the demo and the rehearsal times are added to this page in the pull request for #78.
- `learnlink-student-01` is left connected or not, as the next team needs, and this page says which.
