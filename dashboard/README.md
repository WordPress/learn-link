# The Dashboard half

**Status: implemented.** The `WPCPM_Learn_Progress` module for the WPCredits
Program Manager plugin, which runs the Dashboard on wordpresseducation.org.
This folder contains the parser, connection handlers, cached-progress state
machine, progress card, styles, contract fixtures and isolated suites. Its
integration points were last checked against WPCredits Program Manager
1.123.107; [INTEGRATION.md](INTEGRATION.md) is the list to apply to the plugin.

New files go here **in the same paths they will have in the plugin**, so that copying this folder over the plugin puts each file where it belongs. Changes to files that already exist in the plugin are not copied: they are listed in [INTEGRATION.md](INTEGRATION.md), and Maciej brings them into the plugin with each reviewed piece of work. Never open pull requests against WordPress/WPCredits for this work; that folder is a mirror that each plugin release overwrites.

## Dashboard files and responsibilities

From section 4.1 of the design spec, with the corrections in section 8.4 of the technical guide:

| File | Status | Responsibility |
| --- | --- | --- |
| `includes/modules/class-wpcpm-learn-progress.php` | Implemented | Defines the meta and action names, reads the five settings, gates registration behind `learn_enabled`, handles connection, callback identity, Administrator withdrawal and reconnection permission, and derives the six panel states from locally cached progress. It keeps both Learn identity names and flags a later Student Report Card username change without dropping the connection. A withdrawal deletes the active local token and cache immediately, keeps only a sealed retry value when Learn cannot confirm revocation, records the Administrator and tells the student through an editable Emails-tool template. Only the owning student may request a stale-cache refresh or populate the daily cached course structures and titles. |
| `includes/modules/class-wpcpm-learn-client.php` | Implemented | Provides the pure `parse( array $body )` normalizer and `error_code()` mapping required by P07, and the network methods: `exchange()` trades the code for a token, `revoke()` withdraws it, and `fetch( $token, $courses )` reads the progress, sending `courses=<ids>` when it is given courses. Each network method returns a `WP_Error` whose code is the contract's `code` on failure. |
| `includes/modules/class-wpcpm-learn-progress-card.php` | Implemented | Renders the six states into the "My course" section of the Student Report Card without using the network, groups lessons under Learn's module and course titles with a flat fallback, warns only an Administrator when the known username changed, and includes the capability-gated Administrator withdrawal and allow-reconnection forms. The Mentor Report Card summary belongs to another module. |
| `includes/modules/class-wpcpm-learn-progress-mentor.php` | Implemented | `line( $student_id )` gives the one Learn line per student on the Mentor Report Card (decision 2 in #2), such as "Learn: 40% of the track course, 3 of 8 lessons", "Learn: not connected", "Learn: connection withdrawn" or "Learn: no results yet". It reads `state_for()` and the cached progress only, and never calls Learn or `refresh()`. Shown by block #8 in `render_mentee()`. `facet()` and `search_words()` give the triage its `learn` value and the words a search for "not connected" finds a student by (block #9 in `triage_data()`). |
| `includes/modules/class-wpcpm-learn-progress-sync.php` | Implemented | The cached read, nightly warmer and data lifecycle: `refresh()` reads a student's progress when the cache is stale, with the student's track course (or the `learn_courses` override) as `courses=`, keeps the cache on a transient failure and records the last error. Following `WPCPM_Outcome_Figures`, `init()`, `schedule()`, `next_run()`, `run()` and `deactivate()` manage the daily `08:00 UTC` cron pass with a stale-safe lock, retry pending offline withdrawals (`#25`), batch connected students, record run counts in `wpcpm_learn_progress_run` without personal data, and clean up on deactivation (`#47`). `lifecycle()` hooks `delete_user` and WordPress privacy export/erase tools unconditionally so stored Learn data is always removable (`#51`). |
| `assets/css/learn.css` | Implemented | Provides the panel, progress bar, lessons table and withdrawal form rules without fixed theme colors. |

The contract fixtures are under `bin/fixtures/`; their adaptations are recorded
in [the fixture notes](bin/fixtures/README.md).

## Dashboard suites

These are the isolated counts on `trunk` at the start of Phase 4. The integrated
run and its plugin version belong in `docs/testing.md` once #74 is complete.

| Suite | Checks | Responsibility |
| --- | ---: | --- |
| `bin/test-learn-client.php` | 204 | Contract fixtures, strict normalization, vocabulary, types, percentage clamping, error-code mapping and HTTP client behavior. |
| `bin/test-learn-progress.php` | 205 | Settings, feature gating, connection, callback and withdrawal handlers, identity checks, sealed storage, withdrawal mail and state-machine priority. |
| `bin/test-learn-card.php` | 146 | Six visible states, wording, ownership, escaping, cached contract examples, refresh ownership and withdrawal-form authorization. |
| `bin/test-learn-progress-sync.php` | 121 | Cached reads, errors, course selection, pending revocation, nightly warmer, locking, batching, deactivation and privacy lifecycle hooks. |
| `bin/test-learn-mentor.php` | 46 | Mentor line states, escaping, triage facet and search words, with doubles that fail if rendering reaches Learn or `refresh()`. |

There is no `class-wpcpm-learn-structure.php`, although the design spec plans one: the plugin's existing `WPCPM_Learn` already reads and caches the public course structure, so reuse it for lesson titles and modules.

## The six states of the panel

Not connected; connected, nothing started; connected, in progress; connected, complete; connection withdrawn; Learn did not answer. Each has its own words (section 3.1 of the design spec). A withdrawn or unreachable connection never shows as 0%. Everything from Learn is escaped as text; nothing it sends is trusted as markup.

## Testing it locally

Copy this folder over the plugin on your local Dashboard site (step 3 of the
[README](../README.md)), leaving out the two Markdown files.

From PowerShell on Windows:

```powershell
robocopy C:\path\to\learn-link\dashboard C:\path\to\wpcredits-program-manager /E /XF README.md INTEGRATION.md
```

`robocopy` exit codes 0 through 7 are successful copy outcomes; 8 or above is a
failure.

From Git Bash:

```bash
rsync -a --exclude README.md --exclude INTEGRATION.md ~/learn-link/dashboard/ ~/Studio/learn-link-dashboard/wp-content/plugins/wpcredits-program-manager/
```

Then apply [INTEGRATION.md](INTEGRATION.md) to that plugin copy and run the five
Dashboard suites plus the plugin suites named in `docs/testing.md` from the
plugin root.
