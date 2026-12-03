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

### Storage comparison (throwaway site only)

`compare-storage.php` is excluded from `run-all.php` because it writes to a throwaway WordPress + Sensei site to compare Sensei's two progress stores. See [learn/docs/sensei-storage.md](../learn/docs/sensei-storage.md) (section 5) for how to run it and the recorded results.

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
| `integration-me.php` | Integration | 24 |
| `integration-grants.php` | Integration | 50 |
| `integration-authorize.php` | Integration | 67 |
| `integration-token.php` | Integration | 53 |
| `integration-bearer.php` | Integration | 28 |
| `integration-connections.php` | Integration | 48 |
| `integration-privacy.php` | Integration | 22 |
| `contract-roundtrip.php` | Integration (C-13) | 56 |
| **Integration total** | **9 suites** | **451** |
| **Learn half total** | **14 suites** | **561** |

### Last verified Learn run

- **Date:** 2026-12-02
- **Base commit (`trunk`):** `179cd87`
- **WordPress:** 7.1.5
- **Sensei LMS:** 4.27.0
- **PHP:** 8.4.26 (CLI) / 8.4.27 (Studio WP-CLI)
- **Result:** `ALL PASS (5 suites, 110 checks)` and `ALL PASS (9 suites, 451 checks)`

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

Finally run the plugin's complete litter gate from the plugin root:

```powershell
php bin/check-temp-litter.php
```

On WPCredits Program Manager 1.123.107 the released litter checker sends child-process output to
`/dev/null`, which is not available to PHP on Windows. Run that command from a POSIX environment, or
use `NUL` in a disposable Windows validation copy. Do not commit that portability adjustment as part
of Learn Link.

### Last verified Dashboard run

- **Date:** 2026-12-03
- **Learn Link base:** `179cd87` plus the Phase 4 Dashboard suite labels and mentor-line cases
- **WPCredits Program Manager:** 1.123.107 (`9d7cb8d`), with the integration blocks applied
- **PHP:** 8.4.27 (WordPress Studio CLI)
- **Dashboard result:** `ALL PASS` in all 5 suites, 726 checks
- **Cleanup result:** 232 scripts were launched from `bin/`; no new entry remained in the system
  temporary directory

The focused plugin run also passed `test-uninstall`, `test-student-modules`,
`test-students-screen`, `test-mentors-dashboard` and `test-learn`. The 1.123.107 checkout still has
pre-existing failures in Settings, handler source scans and the role/uninstall ceiling check, while
the mail suites require the expectation updates documented in integration block #13. Those plugin
failures are not changes to Pedro's two Dashboard suites and must be resolved in the plugin before
the combined plugin battery can be recorded as completely green.
