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

Pedro, #74.
