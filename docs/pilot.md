# Pilot readiness

What a small pilot of Learn Link on the real wordpresseducation.org needs, and how to turn it off again (#78). Handbook section 2: "The Dashboard half runs on the staging copy, ready for a small pilot on the real site behind a switch that is off by default."

- **Status:** draft, for Maciej Pilarski to review.
- **Who runs the pilot:** the product owners. Nobody on the team has access to the live site or to learn.wordpress.org, and nobody on the team turns anything on there.
- **When:** after this term, when the conditions below are met. The pilot is "if the work is ready" (handbook section 10).

## 1. Conditions

| # | Condition | Who | How to check |
| --- | --- | --- | --- |
| 1 | The plugin version that Maciej integrates holds every block of [`dashboard/INTEGRATION.md`](../dashboard/INTEGRATION.md), and its suites pass | Maciej | The build's version, and the suite counts in [`docs/testing.md`](testing.md) |
| 2 | `learn_enabled` is off by default in that version, and stays off until the pilot starts | Maciej | On a fresh install, Settings, Learn Link: "Enable Learn Link" is not checked |
| 3 | `learn_base_url` is `https://learn.wordpress.org` | Product owners | Settings, Learn Link. The plugin accepts only HTTPS here, except for `localhost` on a site marked as local |
| 4 | `learn_courses` is **empty** on the live site (decision 4 in [#2](https://github.com/WordPress/learn-link/issues/2)). Then each student is read with their own track course | Product owners | Settings, Learn Link. The override is for local and staging sites only. With block #3 of [`dashboard/INTEGRATION.md`](../dashboard/INTEGRATION.md) the setting's default is empty: check that it is still empty in the build that is integrated |
| 5 | Learn has a registered client for the Dashboard, with the live callback address and every live track course on its list | Meta team, "when they agree" (handbook section 13) | Without a client, Learn refuses every connection: the consent screen answers 400 and no token is issued |
| 6 | The Learn half is deployed on learn.wordpress.org, and `wp rewrite flush` has run once after deploying, so `/learn-link/authorize/` answers | Meta team | `/learn-link/authorize/` with no parameters answers 400, not 404 |
| 7 | The "Learn connection withdrawn" email template is enabled and reads well | Product owners | The Emails tool, Other area |
| 8 | A short list of volunteer students, each of whom agreed to take part | Product owners | Their written agreement. Each still approves on Learn's own consent screen |
| 9 | The pilot students know who to ask, and how to report a problem | Product owners | A message to the volunteers, with the student guide's section on Learn progress |

## 2. Starting the pilot

1. Check every condition in section 1.
2. Turn on "Enable Learn Link".
3. Ask one volunteer to connect. Check their Student Report Card, and their mentor's line on the Mentor Report Card the next morning, after the nightly run at 08:00 UTC.
4. Then the other volunteers.

## 3. What to watch

| What | Where | What it means |
| --- | --- | --- |
| The nightly run's counts | The `wpcpm_learn_progress_run` option: refreshed, failed, waiting and revocations | Many failures mean Learn is not answering, or a token was withdrawn on Learn |
| "Learn did not answer just now" on a card | The student's card | Learn did not answer the last read. The card keeps the previous results and their date |
| An identity notice on a card | The card, for an Administrator only | The username on the Student Report Card changed after connecting. An Administrator decides what to do |
| A student asks to stop sharing | | An Administrator withdraws the connection with a reason; the student receives the email |

## 4. Turning it off

**To pause the pilot,** turn off "Enable Learn Link". The panel and the mentor line disappear at once, the connection handlers are no longer registered, and the nightly run stops. Nothing is deleted:

- each connected student's token stays sealed in their user meta;
- their cached progress stays in their user meta;
- each grant stays valid on Learn, because nobody asked Learn to delete it.

Turning the switch on again brings everything back as it was.

**To end the pilot,** withdraw each connection while the switch is still on. The Dashboard asks Learn to delete each grant; if Learn does not answer, the nightly run retries until it does. Turn the switch off only when no withdrawal is pending.

**Data that stays.** The Dashboard keeps a student's Learn data in user meta until one of these:

- the student's account is deleted;
- WordPress's personal data eraser runs for that student, which also asks Learn to delete the grant;
- the plugin is uninstalled.

These three run even while the switch is off (#51). On Learn, a grant is deleted when the Dashboard withdraws it, when the learner's account is deleted, or when Learn's personal data eraser runs. A Learn administrator can also withdraw it from the learner's profile: the grant then stays, marked as withdrawn, and stops working.

## 5. Not part of the pilot

- The connections audit for Administrators (D-11) and analytics: issues labeled `later`.
- A staging connection to the live learn.wordpress.org.
- Any real data on the local or staging test sites. Those keep invented data only.
