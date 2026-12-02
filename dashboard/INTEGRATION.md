# Where the module connects to the plugin

The places in existing WPCredits Program Manager files that Learn Link needs,
from section 8.2 of the technical guide. Paths are from the plugin's root
folder. Every class and method below was checked on **2 December 2026**, and
corrected on **7 December 2026** after review, against
**WPCredits Program Manager 1.123.107** (`WordPress/WPCredits` commit
`9d7cb8d`). Search by class and method name; line numbers are only landmarks for
that exact release.

This is the list Maciej can apply to a clean plugin copy. The full list still
has to be applied and tested together for #74; a method being present in
1.123.107 does not by itself prove that the integrated build passes its suites.

When your work needs an edit in one of these files, describe the exact lines in your pull request, and add them to the "Edits to bring into the plugin" list at the end of this page. Maciej brings them into the plugin with each reviewed piece of work.

| What | Where | Notes |
| --- | --- | --- |
| Student Report Card | `includes/modules/class-wpcpm-students-dashboard.php`: `register()` 130, `render()` 216, `render_links()` 912 | There are no hooks here, so the panel needs a small edit in `render_links()` that calls the Learn Link class. |
| Mentor Report Card | `includes/modules/class-wpcpm-mentors-dashboard.php`: `triage_data()` 347; `render_mentee()` 1096, including `$may_say`; the Hours row starts at 1228 | `triage_data()` is where the "not connected" search facet goes. `render_mentee()` already resolves the student's account with `WPCPM_Students_Sync::user_for_record()`. |
| The existing Learn reader | `includes/class-wpcpm-learn.php` | Reads public course data and the course structure, with a fetch and parse split and one-day transients. Reuse it for titles and modules; it is also your best template for an HTTP client. Tests: `bin/test-learn.php` with `bin/fixtures/learn-*.json`. |
| Track to course | `includes/class-wpcpm-program.php`: `course_id()` 163, `course_ids()` 182; filter `wpcpm_program_course_ids` 191 | The track seeds in `includes/tracks/seeds/*.json` carry `learn_course_id`. |
| Settings and the switch | `includes/class-wpcpm-settings.php`: `defaults()` 87, `scopes()` 371, `write()` 814 | Every new key needs all three paths. There are no feature constants: switches are booleans in the option `wpcpm_settings`, for example `checker_cron_enabled`. `bin/test-settings.php` checks the round trip. |
| Storing the token | `includes/class-wpcpm-secret.php` (AES-256-GCM): `seal_for_option()` 131, `unseal_from_option()` 143, `fingerprint()` 160 | If sealing returns a `WP_Error`, refuse; never store a token in clear. Log only the fingerprint. |
| The nightly warmer | `includes/class-wpcpm-outcome-figures.php` 197-299 | Copy its cron pattern: schedule on `init` when missing, clear on deactivate, return early when the switch is off. |
| Who may withdraw | `WPCPM_Roles::CAP_MANAGE` (`wpcpm_manage_program`), `includes/class-wpcpm-roles.php:33` | Admin handlers check the capability, then the nonce. Use this capability, not `manage_options` as the design spec says. |
| Booting the module | `WPCPM_Students::boot()`, `includes/modules/class-wpcpm-students.php` 109; the main file `wpcredits-program-manager.php` | The module is a feature, not an audience: do not extend `WPCPM_Module`. Give it a static `init()` booted from `WPCPM_Students::boot()`, and add its `require_once` to the main file. |
| Uninstall | `uninstall.php` | Removes the plugin's data; add your meta keys there. The state prefix `wpcpm_learn_state_` is covered by the existing `_transient_wpcpm_learn_` and `_transient_timeout_wpcpm_learn_` sweeps, for both values and expiration times. |
| The student guide | `docs/sections/NN-name.md`, listed in `bin/docs-guides.php`, which `bin/build-docs.php` requires at line 78 | In 1.123.107 the parts moved out of `build-docs.php`. Add the new part after `14-student-program` in both the student and mentor guide arrays, including the mentor guide's `demote` list, then run `php bin/build-docs.php`. |

A new module is also checked by existing suites: `bin/test-settings.php`, `bin/test-uninstall.php`, `bin/test-handlers.php` and `bin/test-student-modules.php`.

## Where the design spec and today's code disagree

From section 8.4 of the technical guide. Follow the code, not the spec, on each of these:

- The spec assumes mentors open their students' Student Report Cards. Today only Administrators can.
- The spec plans a new `WPCPM_Learn_Structure` class. `WPCPM_Learn` already reads and caches the course structure: reuse it.
- The spec uses the `manage_options` capability. Use `WPCPM_Roles::CAP_MANAGE`.
- The spec writes audit rows, but the plugin's audit log only accepts institution and sponsor records. Propose how to log connect and withdraw.
- The spec calls the warmer a `WPCPM_Sync_Module`, which is an Airtable class. Follow `WPCPM_Outcome_Figures` instead.
- The student's username on the Dashboard comes from Airtable today. See [ADR 005](../docs/decisions/005-identity-key.md).

## Edits to bring into the plugin

The statuses below come from the F2 staging build record. Maciej must confirm
them in the pull request for #76 before this list is used for the next build.

| Block | Plugin file or suite | Edit | Owner | Task | Status |
| --- | --- | --- | --- | --- | --- |
| #1a | `wpcredits-program-manager.php`, `uninstall.php` | Load `class-wpcpm-learn-client.php`, `class-wpcpm-learn-progress-card.php` and `class-wpcpm-learn-progress.php` after the existing Learn and secret classes. The uninstall loader must also require `class-wpcpm-learn-progress.php`. | Pedro | P1.1/P1.3 | in the staging build 1.123.52-learnlink.1 |
| #1b | `wpcredits-program-manager.php`, `uninstall.php` | Load `includes/modules/class-wpcpm-learn-progress-sync.php` with `require_once` alongside `class-wpcpm-learn-progress.php` in both the main plugin file and `uninstall.php`. | Rafael | R2.3 | in the staging build 1.123.52-learnlink.1 |
| #1c | `wpcredits-program-manager.php`, `uninstall.php` | Load `includes/modules/class-wpcpm-learn-progress-mentor.php` with `require_once` right after block #1b's line, in both files. | Wilberth | W3.1 / issue #48 | not in the plugin yet |
| #2 | `includes/modules/class-wpcpm-students.php`, `WPCPM_Students::boot()`, `bin/test-students-screen.php` | Call `WPCPM_Learn_Progress::init()` after `WPCPM_Students_Dashboard::init()`, and add its no-op stub to the isolated students screen suite. | Pedro | P1.1 | in the staging build 1.123.52-learnlink.1 |
| #3 | `includes/class-wpcpm-settings.php`, `bin/test-settings.php` | Add the five Learn Link keys to `defaults()`, the `advanced` scope and `write()`, validate each value, and refuse invalid course IDs or URLs through the settings writer's native field-refusal path. | Pedro | P1.1 | in the staging build 1.123.52-learnlink.1; edited since in #80 |
| #4 | `includes/class-wpcpm-settings-screen.php`, `docs/sections/31-admin-settings.md`, `bin/test-settings.php`, `bin/test-settings-choices.php` | Add the Learn Link section and its five settings controls, document it, and update every complete settings-screen expectation. | Pedro | P1.1 | in the staging build 1.123.52-learnlink.1; edited since in #80 |
| #5 | `includes/modules/class-wpcpm-students-dashboard.php`, `render_links()`, `bin/test-progress-bars.php` | Render `WPCPM_Learn_Progress::panel( $student )` below the course button and hours inside the My course section, and count its native progress bar. | Pedro | P1.3 | in the staging build 1.123.52-learnlink.1; edited since in #80 |
| #6 | `includes/modules/class-wpcpm-students-dashboard.php`, `includes/modules/class-wpcpm-learn-progress-card.php`, `assets/css/learn.css`, `bin/test-institution-panel.php`, `bin/test-learn-card.php` | Register and enqueue the Learn stylesheet, and make each sideways-scrolling course box positioned, keyboard reachable and named. | Pedro | P1.3 | in the staging build 1.123.52-learnlink.1; edited since in #80 |
| #7 | `wpcredits-program-manager.php`, `wpcpm_deactivate()`, `bin/test-sponsor-badge.php` | Clear the nightly warmer cron event and active run lock beside the existing deactivators, and keep the isolated badge suite loadable. | Rafael | R3.1 / issue #47 | not in the plugin yet |
| #8 | `includes/modules/class-wpcpm-mentors-dashboard.php`, `WPCPM_Mentors_Dashboard::render_mentee()` | Add a "Learn" row to `$fields`, right after the Hours row, with `WPCPM_Learn_Progress_Mentor::line()` as its value, while Learn Link is enabled. | Wilberth | W3.1 / issue #48 | not in the plugin yet |
| #9 | `includes/modules/class-wpcpm-mentors-dashboard.php`, `WPCPM_Mentors_Dashboard::triage_data()` | While Learn Link is enabled, give each student a `learn` facet (`connected`, `not_connected` or `withdrawn`), add "learn: not connected" or "learn: connection withdrawn" to that student's `search`, and add the label `learnFilter` to `i18n`. `assets/js/triage.js` does not change: the search is the filter. | Wilberth | W3.2 / issue #48 | not in the plugin yet |
| #10 | `uninstall.php`, `bin/test-uninstall.php` | Delete every `META_*` user meta key declared on `WPCPM_Learn_Progress` via `ReflectionClass`, delete `RUN_OPTION` and `LOCK_OPTION`, clear `HOOK`, and verify Learn meta, options, cron hook and `wpcpm_learn_state_*` transients in the uninstall suite. | Rafael | R3.3 / issue #51 | not in the plugin yet |
| #10b | `wpcredits-program-manager.php`, `wpcpm_bootstrap()` | Call `WPCPM_Learn_Progress_Sync::lifecycle()` unconditionally (outside the `learn_enabled` switch) so `delete_user` cleanup and WordPress privacy tools remain active when Learn Link is off. | Rafael | R3.3 / issue #51 | not in the plugin yet |
| #11 | `includes/class-wpcpm-learn.php`, `WPCPM_Learn::get()` | Apply `wpcpm_learn_api_base` to the public REST API root, with `WPCPM_Learn::API` as the default. The Learn Link module points it at the configured `learn_base_url` only while the feature is enabled. | Pedro | P3.2 / issue #46 | not in the plugin yet |
| #12 | `bin/docs-guides.php`, `docs/sections/15-student-learn-progress.md`, `bin/test-build-docs.php`, `bin/test-admin-menu.php` | Add the Learn progress section to the student and mentor guides, keep its role name current, and update the guide-part expectations. | Pedro | P4.4 / issue #76 | not in the plugin yet |
| #13 | `includes/mail/class-wpcpm-mail-catalog.php`, `includes/mail/class-wpcpm-mail-templates.php`, `includes/mail/templates/other.php`, `bin/test-mail-catalog.php`, `bin/test-mail-templates.php`, `bin/test-emails-templates.php`, `bin/test-student-interest.php`, `bin/test-student-registration.php` | Register `learn-connection-withdrawn` as an editable student template in the Emails tool's Other area, and update every catalog, registry, UI and ordering expectation. | Pedro | P2.4 / issue #25 | in the staging build 1.123.52-learnlink.1; edited since in #80 |

### Block #1a: load the Learn Link classes in normal and uninstall requests

Verified against WPCredits Program Manager **1.123.107** (`9d7cb8d`). The main
loader still loads `includes/class-wpcpm-learn.php` at line 33 and
`includes/class-wpcpm-secret.php` at line 79. Load the three Phase 1 classes
after the secret class, in dependency order:

```php
require_once WPCPM_PLUGIN_DIR . 'includes/modules/class-wpcpm-learn-client.php';
require_once WPCPM_PLUGIN_DIR . 'includes/modules/class-wpcpm-learn-progress-card.php';
require_once WPCPM_PLUGIN_DIR . 'includes/modules/class-wpcpm-learn-progress.php';
```

`uninstall.php` has its own explicit class list and still loads the existing
Learn and secret classes. Load all three Phase 1 classes there too, using that
file's path convention. The uninstall itself only calls the module, but
`bin/test-roles.php` requires every non-screen class loaded by the plugin to be
available to the uninstall request:

```php
require_once plugin_dir_path( __FILE__ ) . 'includes/modules/class-wpcpm-learn-client.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/modules/class-wpcpm-learn-progress-card.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/modules/class-wpcpm-learn-progress.php';
```

Keep the normal and uninstall loaders in the same dependency order as blocks
#1b and #1c. `bin/test-roles.php` checks that classes loaded by the plugin and
needed during uninstall are available to the uninstall request.

### Block #1b: load the synchronization class in normal and uninstall requests

In 1.123.107 both loaders still use explicit `require_once` lists, so this block
still applies immediately after block #1a in each list.

In `wpcredits-program-manager.php`, right after `class-wpcpm-learn-progress.php`
is loaded, add:

```php
require_once WPCPM_PLUGIN_DIR . 'includes/modules/class-wpcpm-learn-progress-sync.php';
```

In `uninstall.php`, right after its `class-wpcpm-learn-progress.php` include,
load the synchronization class so `bin/test-roles.php` sees every loaded class
available during uninstall:

```php
require_once plugin_dir_path( __FILE__ ) . 'includes/modules/class-wpcpm-learn-progress-sync.php';
```

### Block #1c: load the mentor line in normal and uninstall requests

In 1.123.107 both loaders still use explicit `require_once` lists, so this block
still applies immediately after block #1b in each list.

In `wpcredits-program-manager.php`, right after block #1b's
`class-wpcpm-learn-progress-sync.php` line, add:

```php
require_once WPCPM_PLUGIN_DIR . 'includes/modules/class-wpcpm-learn-progress-mentor.php';
```

In `uninstall.php`, right after block #1b's line, add the same class with the
uninstall file's path convention. The class does nothing during uninstall, but
`bin/test-roles.php` fails when the main file loads a class that `uninstall.php`
does not:

```php
require_once plugin_dir_path( __FILE__ ) . 'includes/modules/class-wpcpm-learn-progress-mentor.php';
```

### Block #2: boot the module and keep the isolated screen suite loadable

In 1.123.107 `WPCPM_Students::boot()` still calls
`WPCPM_Students_Dashboard::init()` before the other student features, so the
insertion point remains valid.

In `WPCPM_Students::boot()`, immediately after
`WPCPM_Students_Dashboard::init()`, add:

```php
WPCPM_Learn_Progress::init();
```

In `bin/test-students-screen.php`, beside its `WPCPM_Students_Dashboard`
stand-in, add the class that the updated `boot()` now calls:

```php
class WPCPM_Learn_Progress {
	public static function init() {}
}
```

### Block #3: Learn Link settings

In 1.123.107 settings still pass through `defaults()`, exactly one entry in
`scopes()`, and `write()`. The `advanced` scope and the boolean-write loop are
still present, so all five additions remain necessary.

In `WPCPM_Settings::defaults()`, add the five Learn Link defaults:

```php
'learn_enabled'     => false,
'learn_base_url'    => 'https://learn.wordpress.org',
'learn_client_id'   => 'wpcredits',
'learn_courses'     => '',
'learn_cache_hours' => 6,
```

In `WPCPM_Settings::scopes()`, add the five keys to the `advanced` scope:

```php
'learn_enabled',
'learn_base_url',
'learn_client_id',
'learn_courses',
'learn_cache_hours',
```
In `WPCPM_Settings::write()`, add `learn_cache_hours` to the existing `$limits` array:

```php

'learn_cache_hours' => array( 1, 48 ),
```

Add `learn_enabled` to the existing guarded boolean flags loop: locate the loop
whose body checks `array_key_exists( $flag, $input )` (the same loop as
`mcp_enabled` and `sponsor_tiers_live`) and append `'learn_enabled'` to its
array of flags. Do not add it to the Mentor Status Checker flags loop, whose
missing values mean "off".

```php
if ( array_key_exists( 'learn_enabled', $input ) ) {
	$clean['learn_enabled'] = ! empty( $input['learn_enabled'] );
}
```

The separate snippet above shows the exact guarded behavior to preserve when
adding the key to that existing loop. A scoped save of the Advanced form still
passes an unticked checkbox as `false`; a partial write that does not contain
`learn_enabled` leaves its saved value unchanged.

Sanitize the Learn client ID as a key:

```php
if ( isset( $input['learn_client_id'] ) ) {
	$client_id                = is_string( $input['learn_client_id'] ) ? wp_unslash( $input['learn_client_id'] ) : '';
	$clean['learn_client_id'] = sanitize_key( $client_id );
}
```
Validate the complete comma-separated Learn course list before changing the
saved value. Each ID must contain only decimal digits and represent a positive
integer within PHP's integer range. Trim whitespace, normalize leading zeros,
and remove duplicates while preserving their first occurrence order. A blank
string means "no override" and saves an empty value, so the Dashboard uses the
student's own track course. For a non-blank value, reject empty entries,
non-string input, and any invalid ID as a whole; do not save just the valid part
of a malformed list. A missing key leaves the saved value alone. `$clean`
already contains the saved settings in `write()`.

```php
if ( array_key_exists( 'learn_courses', $input ) ) {
	$raw     = is_string( $input['learn_courses'] ) ? trim( wp_unslash( $input['learn_courses'] ) ) : null;
	$courses = array();
	$valid   = is_string( $raw );

	if ( '' === $raw ) {
		$clean['learn_courses'] = '';
	} elseif ( $valid ) {
		foreach ( explode( ',', $raw ) as $course ) {
			$course = trim( $course );
			$id     = ltrim( $course, '0' );

			if ( ! preg_match( '/^[0-9]+$/D', $course ) || '' === $id || (string) (int) $id !== $id ) {
				$valid = false;
				break;
			}

			$courses[] = $id;
		}
	}

	if ( '' !== $raw && $valid ) {
		$clean['learn_courses'] = implode( ',', array_unique( $courses ) );
	} elseif ( '' !== $raw ) {
		self::refuse(
			$clean,
			$current,
			'learn_courses',
			__( 'Enter positive whole course IDs separated by commas. The course IDs saved before were kept.', 'wpcredits-program-manager' )
		);
	}
}
```

Use the settings writer's existing `refuse()` path, as `mentor_course_link`
does. It keeps the stored value, exposes the sentence through
`last_refused()`, returns the rejected typing to the field, marks that field
invalid and makes the settings handler queue `saved-except` instead of the
misleading `settings` success notice. Do not add a separate Flash channel or
an `admin_notices` branch.

Validate the raw address before sanitizing it, so a missing scheme or an invalid
host cannot be silently repaired into an accepted address. Accept HTTPS, or
HTTP only for `localhost` when WordPress reports the `local` environment.
Reject credentials (including an empty user or password component), query
strings and fragments: this is a base URL to which endpoint paths are appended.
Subdirectory installations and explicit ports remain supported. Remove trailing
slashes from valid addresses. An invalid value keeps `$clean['learn_base_url']`
unchanged and queues a notice; an absent key leaves it alone.

```php
if ( array_key_exists( 'learn_base_url', $input ) ) {
	$raw    = is_string( $input['learn_base_url'] ) ? trim( wp_unslash( $input['learn_base_url'] ) ) : '';
	$parts  = wp_parse_url( $raw );
	$scheme = strtolower( (string) ( $parts['scheme'] ?? '' ) );
	$host   = strtolower( (string) ( $parts['host'] ?? '' ) );

	$is_https         = 'https' === $scheme;
	$is_local_request = 'local' === wp_get_environment_type() && 'localhost' === $host && 'http' === $scheme;
	$is_valid         = is_array( $parts ) && '' !== $host && false !== filter_var( $raw, FILTER_VALIDATE_URL );
	$has_credentials  = isset( $parts['user'] ) || isset( $parts['pass'] );
	$has_suffix       = isset( $parts['query'] ) || isset( $parts['fragment'] );

	if ( $is_valid && ( $is_https || $is_local_request ) && ! $has_credentials && ! $has_suffix ) {
		$url = esc_url_raw( $raw, array( 'https', 'http' ) );

		if ( $url === $raw ) {
			$clean['learn_base_url'] = rtrim( $url, '/' );
		} else {
			self::refuse(
				$clean,
				$current,
				'learn_base_url',
				__( 'Enter an HTTPS base URL without credentials, a query string or a fragment. HTTP is allowed only for localhost in a local environment. The URL saved before was kept.', 'wpcredits-program-manager' )
			);
		}
	} else {
		self::refuse(
			$clean,
			$current,
			'learn_base_url',
			__( 'Enter an HTTPS base URL without credentials, a query string or a fragment. HTTP is allowed only for localhost in a local environment. The URL saved before was kept.', 'wpcredits-program-manager' )
		);
	}
}
```

The refusal sentence must never include the rejected address, which may contain
a password. The Settings screen's existing refusal UI prints the sentence next
to the field and reports that everything else was saved. The URL regression
cases below include the environment stub needed by `bin/test-settings.php`.

### Block #4: Learn Link settings screen

In 1.123.107 `WPCPM_Settings_Screen::render_tab_advanced()` still owns the
Advanced tab. The Learn Link section remains an addition to that method.

In `WPCPM_Settings_Screen::render_tab_advanced()`, add the Learn Link section after the existing Invitations section:

```php
$this->open_section(
	__( 'Learn Link', 'wpcredits-program-manager' ),
	__( 'The public connection details used to read a student\'s course progress from Learn WordPress.', 'wpcredits-program-manager' ),
	'learn-link'
);

$learn_enabled = __( 'Progress connection', 'wpcredits-program-manager' );

printf(
	'<tr><th scope="row">%1$s</th><td><label><input type="checkbox" name="learn_enabled" value="1"%2$s> %3$s</label><p class="description">%4$s</p>',
	esc_html( $learn_enabled ),
	checked( ! empty( $settings['learn_enabled'] ), true, false ),
	esc_html__( 'Enable Learn Link', 'wpcredits-program-manager' ),
	esc_html__( 'When off, the Dashboard registers no Learn Link handlers and shows no Learn progress.', 'wpcredits-program-manager' )
);
WPCPM_Settings_Rows::close_row( $learn_enabled );

WPCPM_Settings_Rows::text_row(
	'learn_base_url',
	__( 'Learn site URL', 'wpcredits-program-manager' ),
	$settings['learn_base_url'],
	__( 'The Learn site that supplies progress; HTTPS is required except for localhost on a local WordPress environment.', 'wpcredits-program-manager' ),
	'url'
);
WPCPM_Settings_Rows::text_row(
	'learn_client_id',
	__( 'Client ID', 'wpcredits-program-manager' ),
	$settings['learn_client_id'],
	__( 'The public client identifier registered on the Learn site.', 'wpcredits-program-manager' )
);
WPCPM_Settings_Rows::text_row(
	'learn_courses',
	__( 'Course IDs', 'wpcredits-program-manager' ),
	$settings['learn_courses'],
	__( 'Leave blank to use each student\'s own track course, or on a test copy enter the local course IDs separated by commas.', 'wpcredits-program-manager' ),
	'text',
	'',
	''
);
WPCPM_Settings_Rows::number_row(
	'learn_cache_hours',
	__( 'Student cache (hours)', 'wpcredits-program-manager' ),
	$settings['learn_cache_hours'],
	1,
	48,
	__( 'How long a student\'s own page trusts cached progress before reading Learn again.', 'wpcredits-program-manager' )
);

$this->close_section();
```

Update `docs/sections/31-admin-settings.md` with this fifth Advanced section,
and change the Advanced introduction from twelve settings and four sections to
seventeen settings and five sections:

```markdown
#### Learn Link

Headed **Learn Link** on the screen. These settings connect the Dashboard to Learn WordPress.

- **Progress connection**: **Enable Learn Link** registers the connection handlers and shows Learn progress. Default: off.
- **Learn site URL**: the Learn site that supplies progress. It must use HTTPS, except that a local WordPress environment may use `http://localhost`. Default: `https://learn.wordpress.org`.
- **Client ID**: the public client identifier registered on the Learn site. Default: `wpcredits`.
- **Course IDs**: leave blank to use each student's track course, or on a test copy enter the local course IDs separated by commas. Default: blank.
- **Student cache (hours)**: how long a student's own page trusts saved progress before reading Learn again. From 1 to 48. Default: 6.

An invalid URL or course list is refused at its field, keeps the saved value and does not expose the rejected URL. Turning Learn Link off keeps the settings and stored progress, but registers no handlers and shows no Learn progress.
```

Rebuild the generated guides after the edit.

Extend `bin/test-settings.php` so all five controls make a round trip, a
partial write without `learn_enabled` preserves its saved value, and the URL
validation covers production and local environments. Its own complete lists
must change too:

1. Append the five Learn keys to `$by_design['advanced']`.
2. Append `'Learn Link' => 'learn-link'` to
   `$design_sections['advanced']`.
3. Change the missing-guide-page intro expectation from 32 to 33, including
   the check's label.
4. Change the Advanced control expectation from twelve/`12` to
   seventeen/`17`.
5. Change the Advanced number expectation from eight/`8` to nine/`9` because
   `learn_cache_hours` is a bounded number.
6. Keep the Course IDs help to the single sentence in the screen snippet
   above; the suite's one-sentence-help check then needs no exception.
7. Press the Advanced form once with an invalid Learn URL and assert that the
   saved URL stays, the typed URL comes back in an `aria-invalid` field with
   its refusal sentence, `saved-except` is queued and the ordinary `settings`
   success notice is not queued.

In the existing Advanced drawing probe, tick both switches. Without the Learn
switch in this input, `learn_enabled` stays at its default and the check that
requires every drawn value to differ from its default fails:

```php
$stored = WPCPM_Settings::save(
	array_intersect_key(
		array_merge(
			$probe,
			array(
				'institutions_on_site' => '1',
				'learn_enabled'        => '1',
			)
		),
		array_flip( $advanced )
	),
	'advanced'
);
```

In the following `press_tab( 'advanced', ... )` input, append values that
exercise every Learn rule:

```php
'learn_enabled'     => '1',
'learn_base_url'    => 'https://learn.example.test/',
'learn_client_id'   => 'Dashboard Test!',
'learn_courses'     => '301001,297853,301001',
'learn_cache_hours' => '999',
```

Append their sanitized results to that check's complete expected settings
array, after `invite_retention_days`:

```php
'learn_enabled'     => true,
'learn_base_url'    => 'https://learn.example.test',
'learn_client_id'   => 'dashboardtest',
'learn_courses'     => '301001,297853',
'learn_cache_hours' => 48,
```

Finally, add the promised field-refusal test. It uses another signed-in test
account because `WPCPM_Flash::take()` memoizes by request:

```php
$learn_url_user       = $GLOBALS['signed_in'];
$GLOBALS['signed_in'] = 72;
$learn_url_saved      = 'https://learn.example.test';
$learn_url_typed      = 'http://learn.example.test/plain/';
$learn_url_said       = 'Enter an HTTPS base URL without credentials, a query string or a fragment. HTTP is allowed only for localhost in a local environment. The URL saved before was kept.';

store_settings( array_merge( $defaults, array( 'learn_base_url' => $learn_url_saved ) ) );
press_tab( 'advanced', array( 'learn_base_url' => $learn_url_typed ) );

$learn_url_refused = WPCPM_Settings::last_refused();
$learn_url_outcome = $GLOBALS['umeta'][72][ WPCPM_Flash::META ]['settings'] ?? null;
$learn_url_tab     = next_request( static function () { return draw_settings( 'advanced' ); } );

ck( 'an invalid Learn URL keeps the saved URL, draws the refused typing as invalid with its sentence, and queues only saved-except',
	array(
		WPCPM_Settings::get()['learn_base_url'],
		$learn_url_refused,
		false !== strpos( $learn_url_tab, 'name="learn_base_url" value="' . $learn_url_typed . '"' ),
		false !== strpos( $learn_url_tab, 'aria-invalid="true" aria-describedby="wpcpm-learn_base_url-problem"' ),
		false !== strpos( $learn_url_tab, 'id="wpcpm-learn_base_url-problem">' . $learn_url_said . '</p>' ),
		$learn_url_outcome,
		false === strpos( $learn_url_tab, 'Advanced settings saved.' ),
	),
	array( $learn_url_saved, array( 'learn_base_url' => $learn_url_said ), true, true, true, 'saved-except', true )
);

$GLOBALS['signed_in'] = $learn_url_user;
store_settings( $defaults );
```

`bin/test-settings-choices.php` also loads and saves the settings. If it does
not already define the environment helper, add the same configurable stub used
by the settings suite:

```php
function wp_get_environment_type() {
	return $GLOBALS['environment_type'] ?? 'production';
}
```

### Round-trip and switch cases for `bin/test-settings.php`

Apply blocks #3 and #4 before running the settings suite. Add the environment
stub shown under the URL cases below if it is not already present. Keep the
suite's existing `ck()` function, WordPress stubs, and in-memory option store.

Add the four non-boolean fields below to the suite's existing `$probe` array,
without duplicating keys already present. Its `$bool_probe` loop automatically
includes `learn_enabled` after the boolean default is added. Also append the
five Learn keys to the expected `advanced` scope list if the suite has a
separate expected scope table. Keep its other entries unchanged.

```php
'learn_base_url'    => 'https://learn.example.test',
'learn_client_id'   => 'dashboard-test',
'learn_courses'     => '301001,297853',
'learn_cache_hours' => '12',
```

Insert the following cases after `ck()` is defined and before the final failure
summary, followed by the course list and URL cases. These exercise the real
`save()`, `patch()` and `get_value()` methods. Each group restores the test
option store, user meta and signed-in user so it does not alter later cases.
The course and URL groups also check `last_refused()` directly.

```php
$wpcpm_roundtrip_options = $GLOBALS['opts'];
$wpcpm_roundtrip_meta    = $GLOBALS['umeta'];
$wpcpm_roundtrip_user    = $GLOBALS['signed_in'] ?? null;
$GLOBALS['signed_in']   = 9100;
$wpcpm_roundtrip_defaults = array(
	'learn_enabled'     => false,
	'learn_base_url'    => 'https://learn.wordpress.org',
	'learn_client_id'   => 'wpcredits',
	'learn_courses'     => '',
	'learn_cache_hours' => 6,
);
$wpcpm_roundtrip_all_defaults = WPCPM_Settings::defaults();
$wpcpm_roundtrip_scopes       = WPCPM_Settings::scopes();

foreach ( $wpcpm_roundtrip_defaults as $wpcpm_roundtrip_key => $wpcpm_roundtrip_default ) {
	ck( 'Learn default and type: ' . $wpcpm_roundtrip_key, $wpcpm_roundtrip_all_defaults[ $wpcpm_roundtrip_key ] ?? null, $wpcpm_roundtrip_default );
	$wpcpm_roundtrip_owners = array();
	foreach ( $wpcpm_roundtrip_scopes as $wpcpm_roundtrip_scope => $wpcpm_roundtrip_keys ) {
		if ( in_array( $wpcpm_roundtrip_key, $wpcpm_roundtrip_keys, true ) ) {
			$wpcpm_roundtrip_owners[] = $wpcpm_roundtrip_scope;
		}
	}
	ck( 'Learn setting belongs only to Advanced: ' . $wpcpm_roundtrip_key, $wpcpm_roundtrip_owners, array( 'advanced' ) );
}

$wpcpm_roundtrip_input = array(
	'learn_enabled'     => '1',
	'learn_base_url'    => 'https://learn.example.test',
	'learn_client_id'   => 'dashboard-test',
	'learn_courses'     => '301001,297853',
	'learn_cache_hours' => '12',
);
$wpcpm_roundtrip_expected                      = $wpcpm_roundtrip_input;
$wpcpm_roundtrip_expected['learn_enabled']     = true;
$wpcpm_roundtrip_expected['learn_cache_hours'] = 12;
$wpcpm_roundtrip_saved = WPCPM_Settings::save( $wpcpm_roundtrip_input, 'advanced' );

foreach ( $wpcpm_roundtrip_expected as $wpcpm_roundtrip_key => $wpcpm_roundtrip_value ) {
	ck( 'Learn save returns the expected value: ' . $wpcpm_roundtrip_key, $wpcpm_roundtrip_saved[ $wpcpm_roundtrip_key ], $wpcpm_roundtrip_value );
	ck( 'Learn value can be read back: ' . $wpcpm_roundtrip_key, WPCPM_Settings::get_value( $wpcpm_roundtrip_key ), $wpcpm_roundtrip_value );
}

WPCPM_Settings::save( array( 'learn_cache_hours' => '24' ) );
ck( 'an unscoped save without the switch keeps it on', WPCPM_Settings::get_value( 'learn_enabled' ), true );
WPCPM_Settings::patch( array( 'learn_cache_hours' => 18 ) );
ck( 'a partial patch without the switch keeps it on', WPCPM_Settings::get_value( 'learn_enabled' ), true );
WPCPM_Settings::save( array( 'mail_contact' => 'programs@example.test', 'learn_enabled' => false ), 'tool:emails' );
ck( 'a different scope cannot change the Learn switch', WPCPM_Settings::get_value( 'learn_enabled' ), true );

WPCPM_Settings::save( array( 'learn_enabled' => false ), 'advanced' );
ck( 'explicit false turns the Learn switch off', WPCPM_Settings::get_value( 'learn_enabled' ), false );
WPCPM_Settings::patch( array( 'learn_enabled' => true ) );
ck( 'an explicit patch can turn the Learn switch on', WPCPM_Settings::get_value( 'learn_enabled' ), true );
WPCPM_Settings::save( array( 'learn_cache_hours' => '12' ), 'advanced' );
ck( 'an unchecked box on Advanced turns the Learn switch off', WPCPM_Settings::get_value( 'learn_enabled' ), false );
WPCPM_Settings::patch( array( 'learn_cache_hours' => 18 ) );
ck( 'a partial patch also preserves the off state', WPCPM_Settings::get_value( 'learn_enabled' ), false );

WPCPM_Settings::patch( array( 'learn_cache_hours' => 0 ) );
ck( 'U-D15 Learn cache hours have a lower bound', WPCPM_Settings::get_value( 'learn_cache_hours' ), 1 );
WPCPM_Settings::patch( array( 'learn_cache_hours' => 999 ) );
ck( 'U-D15 Learn cache hours have an upper bound', WPCPM_Settings::get_value( 'learn_cache_hours' ), 48 );
WPCPM_Settings::patch( array( 'learn_client_id' => 'WP Credits!' ) );
ck( 'Learn client ID is sanitized as a key', WPCPM_Settings::get_value( 'learn_client_id' ), 'wpcredits' );

$GLOBALS['opts']      = $wpcpm_roundtrip_options;
$GLOBALS['umeta']     = $wpcpm_roundtrip_meta;
$GLOBALS['signed_in'] = $wpcpm_roundtrip_user;
```

Run `php bin/test-settings.php` from the integrated plugin root. Replace old
Learn-specific cases that expect an invalid URL to restore defaults or a
malformed course list to be partially accepted with the regression cases below.
Do not remove unrelated tests. These snippets are additions to that suite, not
a replacement for it. The isolated `test-learn-progress.php` suite tests the
module and cannot verify the settings writer.

### Course list regression cases for `bin/test-settings.php`

Insert these cases after the existing `mail_contact` validation cases and before
the final failure summary. They use the suite's existing `ck()`, in-memory
`$GLOBALS['opts']`, and the real settings refusal path. Apply the validation
snippets above first. These cases exercise the real settings class without
changing a WordPress database.

```php
$wpcpm_learn_saved_options = $GLOBALS['opts'];
$wpcpm_learn_saved_meta    = $GLOBALS['umeta'];
$wpcpm_learn_saved_user    = $GLOBALS['signed_in'] ?? null;
$GLOBALS['signed_in']     = 9200;

$wpcpm_learn_saved = WPCPM_Settings::save(
	array( 'learn_courses' => ' 301001, 0297853,301001 ' ),
	'advanced'
);
ck( 'Learn course IDs keep their order, normalize zeros and remove duplicates', $wpcpm_learn_saved['learn_courses'], '301001,297853' );
ck( 'valid Learn course IDs are not refused', WPCPM_Settings::last_refused(), array() );

$wpcpm_learn_invalid_courses = array(
	'abc',
	'297853abc',
	'301001,abc',
	'0',
	'-297853',
	'+297853',
	'297853.5',
	'1e3',
	'297853,',
	',297853',
	'297853,,301001',
	'297 853',
	(string) PHP_INT_MAX . '0',
	array( 297853 ),
	297853,
	false,
	null,
);

foreach ( $wpcpm_learn_invalid_courses as $wpcpm_learn_case => $wpcpm_learn_input ) {
	// Keep each case independent from state a preceding write may leave behind.
	++$GLOBALS['signed_in'];
	$wpcpm_learn_saved = WPCPM_Settings::save( array( 'learn_courses' => $wpcpm_learn_input ), 'advanced' );
	ck( 'invalid Learn course list keeps the saved value: ' . $wpcpm_learn_case, $wpcpm_learn_saved['learn_courses'], '301001,297853' );
	ck(
		'invalid Learn course list is refused at its field: ' . $wpcpm_learn_case,
		WPCPM_Settings::last_refused(),
		array( 'learn_courses' => 'Enter positive whole course IDs separated by commas. The course IDs saved before were kept.' )
	);
}

++$GLOBALS['signed_in'];
$wpcpm_learn_saved = WPCPM_Settings::patch( array( 'learn_cache_hours' => 12 ) );
ck( 'omitting Learn course IDs preserves them', $wpcpm_learn_saved['learn_courses'], '301001,297853' );
ck( 'omitting Learn course IDs is not refused', WPCPM_Settings::last_refused(), array() );

foreach ( array( '', '   ' ) as $wpcpm_learn_case => $wpcpm_learn_input ) {
	++$GLOBALS['signed_in'];
	$wpcpm_learn_saved = WPCPM_Settings::save( array( 'learn_courses' => $wpcpm_learn_input ), 'advanced' );
	ck( 'blank Learn course list saves no override: ' . $wpcpm_learn_case, $wpcpm_learn_saved['learn_courses'], '' );
	ck( 'blank Learn course list is not refused: ' . $wpcpm_learn_case, WPCPM_Settings::last_refused(), array() );
}

$GLOBALS['opts']      = $wpcpm_learn_saved_options;
$GLOBALS['umeta']     = $wpcpm_learn_saved_meta;
$GLOBALS['signed_in'] = $wpcpm_learn_saved_user;
```

### URL regression cases for `bin/test-settings.php`

If absent, add this stub alongside the suite's existing WordPress function
stubs. If it already exists, use this configurable body rather than defining
the function twice:

```php
function wp_get_environment_type() {
	return $GLOBALS['environment_type'] ?? 'production';
}
```

Insert the cases below after the course list cases and before the final failure
summary. Replace any old Learn URL assertion that expects a bad URL to restore
the default: the expected result is now the previously saved URL. These tests
use the suite's in-memory options and the real settings refusal path.

```php
$wpcpm_url_saved_options = $GLOBALS['opts'];
$wpcpm_url_saved_meta    = $GLOBALS['umeta'];
$wpcpm_url_saved_user    = $GLOBALS['signed_in'] ?? null;
$wpcpm_url_saved_env     = $GLOBALS['environment_type'] ?? null;
$GLOBALS['signed_in']   = 9400;

$wpcpm_url_valid_cases = array(
	array( 'production', ' https://learn.example.test/ ', 'https://learn.example.test' ),
	array( 'production', 'https://learn.example.test/wordpress///', 'https://learn.example.test/wordpress' ),
	array( 'production', 'https://learn.example.test:8443/', 'https://learn.example.test:8443' ),
	array( 'staging', 'https://learn.example.test/', 'https://learn.example.test' ),
	array( 'local', 'https://learn.example.test/', 'https://learn.example.test' ),
	array( 'local', 'http://localhost:8881/', 'http://localhost:8881' ),
	array( 'local', 'http://localhost:8881/wordpress/', 'http://localhost:8881/wordpress' ),
);

foreach ( $wpcpm_url_valid_cases as $wpcpm_url_index => $wpcpm_url_case ) {
	++$GLOBALS['signed_in'];
	$GLOBALS['environment_type'] = $wpcpm_url_case[0];
	$wpcpm_url_saved = WPCPM_Settings::save( array( 'learn_base_url' => $wpcpm_url_case[1] ), 'advanced' );
	ck( 'valid Learn URL is normalized: ' . $wpcpm_url_index, $wpcpm_url_saved['learn_base_url'], $wpcpm_url_case[2] );
	ck( 'valid Learn URL is not refused: ' . $wpcpm_url_index, WPCPM_Settings::last_refused(), array() );
}

$wpcpm_url_invalid_cases = array(
	array( 'production', 'http://localhost:8881' ),
	array( 'staging', 'http://localhost:8881' ),
	array( 'local', 'http://learn.example.test' ),
	array( 'local', 'http://localhost.example.test' ),
	array( 'local', 'http://127.0.0.1:8881' ),
	array( 'production', 'ftp://learn.example.test' ),
	array( 'production', 'javascript:alert(1)' ),
	array( 'production', 'learn.example.test' ),
	array( 'production', '//learn.example.test' ),
	array( 'production', 'https:///wordpress' ),
	array( 'production', 'https://not a host' ),
	array( 'production', 'https://learn.example.test:99999' ),
	array( 'production', 'https://demo:example-only@learn.example.test' ),
	array( 'production', 'https://demo@learn.example.test' ),
	array( 'production', 'https://@learn.example.test' ),
	array( 'local', 'http://demo:example-only@localhost:8881' ),
	array( 'production', 'https://learn.example.test?course=1' ),
	array( 'production', 'https://learn.example.test#section' ),
	array( 'production', '' ),
	array( 'production', '   ' ),
	array( 'production', array( 'https://learn.example.test' ) ),
	array( 'production', false ),
	array( 'production', null ),
);

foreach ( $wpcpm_url_invalid_cases as $wpcpm_url_index => $wpcpm_url_case ) {
	++$GLOBALS['signed_in'];
	$GLOBALS['environment_type'] = $wpcpm_url_case[0];
	$wpcpm_url_before = WPCPM_Settings::save( array( 'learn_base_url' => 'https://saved.example.test/wordpress' ), 'advanced' );
	$wpcpm_url_saved  = WPCPM_Settings::save( array( 'learn_base_url' => $wpcpm_url_case[1] ), 'advanced' );
	ck( 'invalid Learn URL keeps the saved address: ' . $wpcpm_url_index, $wpcpm_url_saved['learn_base_url'], $wpcpm_url_before['learn_base_url'] );
	ck(
		'invalid Learn URL is refused at its field: ' . $wpcpm_url_index,
		WPCPM_Settings::last_refused(),
		array( 'learn_base_url' => 'Enter an HTTPS base URL without credentials, a query string or a fragment. HTTP is allowed only for localhost in a local environment. The URL saved before was kept.' )
	);
}

++$GLOBALS['signed_in'];
$wpcpm_url_saved = WPCPM_Settings::patch( array( 'learn_cache_hours' => 12 ) );
ck( 'omitting the Learn URL preserves it', $wpcpm_url_saved['learn_base_url'], 'https://saved.example.test/wordpress' );
ck( 'omitting the Learn URL is not refused', WPCPM_Settings::last_refused(), array() );

$GLOBALS['opts']             = $wpcpm_url_saved_options;
$GLOBALS['umeta']            = $wpcpm_url_saved_meta;
$GLOBALS['signed_in']        = $wpcpm_url_saved_user;
$GLOBALS['environment_type'] = $wpcpm_url_saved_env;
```

### Block #5: Student Report Card panel

In 1.123.107 `render_links()` still draws the course button, hours and Partners
line inside the My course section. It has no hook for a full-width panel, so the
explicit call below still applies.

In `WPCPM_Students_Dashboard::render_links()`, keep the existing two-column course content together and preserve the existing Partners output. Render the Learn panel after Partners and at full width, immediately before closing the My course section.

`WPCPM_Learn_Progress::panel()` reads the normalized progress stored in the student's Learn cache and passes it to the card renderer. It never reads a fixture or calls Learn directly. When the student views their own card with an expired cache, the panel may ask `WPCPM_Learn_Progress_Sync` to refresh once when that optional class is available. An Administrator viewing another student's card never starts that refresh. `state_for()` gives withdrawal and connection state priority, then compares the last operational error with the cache time before choosing the visible progress state.

```php
self::render_course_button( $course );
WPCPM_Student_Report_Form::render_hours( $student, $program );

echo '</div>';

echo $partners; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by this renderer from escaped values.

if ( class_exists( 'WPCPM_Learn_Progress' ) ) {
	echo WPCPM_Learn_Progress::panel( $student ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The card renderer escapes every value.
}

echo '</section>';
```

The card adds one native `<progress>` element to the six already counted by
`bin/test-progress-bars.php`. Update that suite's opening comment and check
label from six to seven, and change the exact count from `6` to `7`. Keep the
existing checks that all seven bars have `max="100"`, a value and an accessible
name.

That suite reads source with a regular expression. Keep the card's rendered
markup unchanged, but write its opening tag from one PHP string so the regex
does not stop at the first `?>` inside an attribute:

```php
echo '<progress class="wpcpm-learn__bar" aria-labelledby="' . esc_attr( $heading_id ) . '" max="100" value="' . esc_attr( $percent ) . '">';
/* translators: %d: Course completion percentage. */
echo esc_html( sprintf( __( '%1$d%% of the course', 'wpcredits-program-manager' ), $percent ) );
?></progress>
```

### Block #6: Learn progress stylesheet

In 1.123.107 `register()` still registers `student.css` and `render()` still
enqueues it before its early returns. Those remain the correct stylesheet
registration and enqueue points.

In `WPCPM_Students_Dashboard::register()`, after registering `self::STYLE`, register the Learn stylesheet with the Student Report Card stylesheet as its dependency:

```php
if ( class_exists( 'WPCPM_Learn_Progress_Card' ) && ! wp_style_is( WPCPM_Learn_Progress_Card::STYLE, 'registered' ) ) {
	wp_register_style(
		WPCPM_Learn_Progress_Card::STYLE,
		WPCPM_PLUGIN_URL . 'assets/css/learn.css',
		array( self::STYLE ),
		WPCPM_VERSION
	);
}
```

In `WPCPM_Students_Dashboard::render()`, immediately after `wp_enqueue_style( self::STYLE );`, enqueue the registered Learn stylesheet:

```php
if ( class_exists( 'WPCPM_Learn_Progress_Card' ) && class_exists( 'WPCPM_Learn_Progress' ) && WPCPM_Learn_Progress::enabled() ) {
	wp_enqueue_style( WPCPM_Learn_Progress_Card::STYLE );
}
```

`assets/css/learn.css` makes each course box scroll sideways on a narrow
screen. In that same media-query rule, position the scroll container so its
absolutely positioned descendants stay inside it:

```css
.wpcpm-learn__course {
	overflow-x: auto;
	position: relative;
}
```

In `WPCPM_Learn_Progress_Card::render_progress()` and
`WPCPM_Learn_Progress_Card::render_missing_courses()`, make every printed
course box a keyboard tab stop and a named region. The ordinary course already
has `$heading_id`; use it on both the section and heading:

```php
<section class="wpcpm-learn__course" tabindex="0" role="region" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
	<h5 id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( $title ); ?></h5>
```

For each expected-but-missing course, resolve its title once and build the same
heading ID before the markup. Use the heading as the region's accessible name:

```php
$title      = self::course_title( $ctx, $course_id );
$heading_id = 'wpcpm-learn-course-' . $course_id;
?>
<section class="wpcpm-learn__course wpcpm-learn__course--missing" tabindex="0" role="region" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
	<h5 id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( $title ); ?></h5>
```

The missing-course heading now has an `id`, so update the three complete title
matches in `bin/test-learn-card.php` (the checks for nothing started, an omitted
override and the panel's omitted override) from
`<h5>Foundation course</h5>` to:

```php
<h5 id="wpcpm-learn-course-123456">Foundation course</h5>
```

Make these same card and stylesheet edits in
`dashboard/includes/modules/class-wpcpm-learn-progress-card.php` and
`dashboard/assets/css/learn.css`, and make the same three expectation edits in
`dashboard/bin/test-learn-card.php`. Those are the source files copied into the
plugin; keeping only the post-copy integration edits would leave the repository
and integrated plugin different.

These changes make `bin/test-institution-panel.php` include the Learn course
box in its list of sideways scroll containers, find it positioned, and find
each occurrence with `tabindex="0"`, `role="region"` and a name.

Write the two corresponding expectation edits into
`bin/test-institution-panel.php`. Add `'.wpcpm-learn__course'` to the
`$sideways` expected array immediately before `'.wpcpm-usage__scroll'` (the
suite reads CSS files in filename order), and change that check's words from
six to seven.
In the following `$printed` expectation, add this entry in filename order:

```php
'class-wpcpm-learn-progress-card.php: .wpcpm-learn__course' => 1,
```

The expected `$unnamed` array remains empty; a course box without the tab
stop, region role or `aria-labelledby` must therefore fail the suite.

### Block #7: clear the nightly warmer on deactivation

In 1.123.107 `wpcpm_deactivate()` calls both
`WPCPM_Outcome_Figures::deactivate()` and `WPCPM_MCP::deactivate()`. Keep the MCP
call and insert the Learn Link cleanup between them:

```php
WPCPM_Outcome_Figures::deactivate();
WPCPM_Learn_Progress_Sync::deactivate();
WPCPM_MCP::deactivate();
```

`bin/test-sponsor-badge.php` evaluates `wpcpm_deactivate()` in isolation. Add
this no-op stand-in beside the suite's other loader dependencies before that
evaluation, so the unrelated badge suite can reach its own assertions:

```php
class WPCPM_Learn_Progress_Sync {
	public static function deactivate() {}
}
```

### Block #8: the Learn line on the Mentor Report Card

Verified against WPCredits Program Manager **1.123.107**, where `render_mentee()`
takes a fourth parameter, `$may_say`, and already finds the student's account
with `WPCPM_Students_Sync::user_for_record( $record )`. Search for the method
and for the Hours row by name, not by line number.

In `WPCPM_Mentors_Dashboard::render_mentee()`, inside the `$fields` array, add
this entry right after the Hours row, the one that ends with
`'value' => self::logged_hours( $mentee, $student, $named ),` and `) : null,`:

```php
// Learn Link: one summary line from the local cache only (decision 2 in #2). The Mentor
// Report Card never calls Learn. A row with no WordPress account reads "Learn: not connected".
class_exists( 'WPCPM_Learn_Progress_Mentor' ) && WPCPM_Learn_Progress::enabled() ? array(
	'label' => __( 'Learn', 'wpcredits-program-manager' ),
	'value' => WPCPM_Learn_Progress_Mentor::line( $student instanceof WP_User ? (int) $student->ID : 0 ),
) : null,
```

- The entry is `null` while `learn_enabled` is off, and `$fields` already goes
  through `array_filter()`, as the Hours row does, so the page then has no Learn
  row.
- `class_exists()` comes first, as the method already does for
  `WPCPM_Student_Flags`. The plugin's `bin/test-mentors-dashboard.php` has no
  Learn stand-ins and stays green without a change.
- `line()` returns plain text. `render_row()` escapes the value with
  `esc_html()`, so the line is not escaped twice.
- The value is never empty, so the row never shows as "Not set".
- The line reads only `WPCPM_Learn_Progress::state_for()` and the cached
  progress. It never calls `WPCPM_Learn_Progress_Sync::refresh()`,
  `WPCPM_Learn_Client` or `WPCPM_Learn`, and `bin/test-learn-mentor.php` fails if
  it does.

| Student | Line |
| --- | --- |
| Connected with results; also "unavailable" with an older cache | Learn: 40% of the track course, 3 of 8 lessons |
| Not connected, or no WordPress account | Learn: not connected |
| Withdrawn | Learn: connection withdrawn |
| "Unavailable" with no cache | Learn: no results yet |

The numbers are those of the first cached course, which is the track course by
contract section 1.4 and decision 4. Decision 2 limits the line to students who
have a mentor, so it appears only on the Mentor Report Card.

### Block #9: the "not connected" search on the Mentor Report Card

Verified against WPCredits Program Manager **1.123.107**. Search for
`triage_data()` by name. Three edits, all inside that method.

At the top of the method, right after
`$format   = (string) get_option( 'date_format' );`:

```php
// Learn Link (block #9): each student's Learn facet, from the local cache only.
$learn_on = class_exists( 'WPCPM_Learn_Progress_Mentor' ) && WPCPM_Learn_Progress::enabled();
```

Inside the `foreach`, right after the `$students[ $record ] = array( … );`
that ends with
`'search'      => self::search_haystack( $mentee, $institution, $team ),`:

```php
// Learn Link (block #9): `connected`, `not_connected` or `withdrawn`, and the words a
// search for "not connected" finds the student by. The search is the filter.
if ( $learn_on ) {
	$account    = WPCPM_Students_Sync::user_for_record( $record );
	$account_id = $account instanceof WP_User ? (int) $account->ID : 0;
	$words      = WPCPM_Learn_Progress_Mentor::search_words( $account_id );

	$students[ $record ]['learn'] = WPCPM_Learn_Progress_Mentor::facet( $account_id );

	if ( '' !== $words ) {
		$students[ $record ]['search'] = trim( $students[ $record ]['search'] . ' ' . $words );
	}
}
```

In the returned array, change the closing `),` of `'i18n' => array( … )`, the
line right after `'until' => __( 'until %s', … ),`, to:

```php
) + ( $learn_on ? array( 'learnFilter' => __( 'Not connected to Learn', 'wpcredits-program-manager' ) ) : array() ),
```

- `assets/js/triage.js` does not change (Maciej in #45, 17/11: the Mentor
  Report Card moves into the new dashboard frame next). Its search matches a
  lowercase piece of each student's `search`, so typing "not connected" shows
  only the students who are not connected, and the match count and the group
  counts follow. "connection withdrawn" finds the withdrawn ones.
- A connected student gets no Learn words, so "not connected" never matches
  one. `learn` and `learnFilter` are there for the new frame's filter.
- With Learn Link off, `triage_data()` is exactly as before: no `learn`, no
  `learnFilter`, the same `search`.
- `facet()` and `search_words()` read `state_for()` and the cache only, like
  `line()`, and `bin/test-learn-mentor.php` checks them with the same network
  doubles. The plugin's `bin/test-mentors-dashboard.php` and
  `bin/test-mentors-screen.php` stay green with blocks #8 and #9 applied.

### Block #10: remove Learn progress data on uninstall

In 1.123.107 `uninstall.php` still performs explicit option, user-meta, cron and
transient cleanup. It has no Learn Link data cleanup, so this block still
applies after blocks #1a and #1b make the constants available.

In `uninstall.php` (which already loads `class-wpcpm-learn-progress.php` and `class-wpcpm-learn-progress-sync.php` via blocks `#1a` and `#1b`), delete every user meta key whose constant name on `WPCPM_Learn_Progress` begins with `META_`, delete `WPCPM_Learn_Progress_Sync::RUN_OPTION` and `LOCK_OPTION`, and clear `WPCPM_Learn_Progress_Sync::HOOK`:

```php
if ( class_exists( 'WPCPM_Learn_Progress' ) ) {
	$wpcpm_learn_reflection = new ReflectionClass( 'WPCPM_Learn_Progress' );

	foreach ( $wpcpm_learn_reflection->getConstants() as $wpcpm_learn_const => $wpcpm_learn_meta_key ) {
		if ( 0 === strpos( (string) $wpcpm_learn_const, 'META_' ) && is_string( $wpcpm_learn_meta_key ) && '' !== $wpcpm_learn_meta_key ) {
			delete_metadata( 'user', 0, $wpcpm_learn_meta_key, '', true );
		}
	}
}

if ( class_exists( 'WPCPM_Learn_Progress_Sync' ) ) {
	delete_option( WPCPM_Learn_Progress_Sync::RUN_OPTION );
	delete_option( WPCPM_Learn_Progress_Sync::LOCK_OPTION );
	wp_clear_scheduled_hook( WPCPM_Learn_Progress_Sync::HOOK );
}
```

Note that `wpcpm_learn_state_*` transients created by `WPCPM_Learn_Progress::STATE_PREFIX` are already swept by the existing `_transient_wpcpm_learn_` and `_transient_timeout_wpcpm_learn_` prefix loop in `uninstall.php`.

In `bin/test-uninstall.php`:

1. Add `'wpcpm_learn_progress_run'` and `'wpcpm_learn_progress_lock'` to `$named_options`.
2. Add `'wpcpm_learn_progress_nightly'` to `$file_hooks`.
3. Seed `set_transient( 'wpcpm_learn_state_example', array( 'student_id' => 1 ), 15 * MINUTE_IN_SECONDS );` beside the other Learn transients.
4. Seed every `_wpcpm_learn_*` key on `$student` (for example `_wpcpm_learn_token`, `_wpcpm_learn_connected_at`, `_wpcpm_learn_username`, `_wpcpm_learn_cache`, `_wpcpm_learn_last_error`, `_wpcpm_learn_withdrawn_at`, `_wpcpm_learn_withdrawn_by` and `_wpcpm_learn_revoke_pending`, plus `_wpcpm_learn_profile_slug` once added).
5. Append `'WPCPM_Learn_Progress_Sync::RUN_OPTION'`, `'WPCPM_Learn_Progress_Sync::LOCK_OPTION'` and `'WPCPM_Learn_Progress_Sync::HOOK'` to `$names`, and assert that `wpcpm_learn_state_example` (including its timeout) and all `_wpcpm_learn_*` student meta keys are gone after `run_uninstall()`.

### Block #10b: start data lifecycle hooks regardless of the switch

In 1.123.107 `wpcpm_bootstrap()` still starts global lifecycle services before
`WPCPM_Modules::boot()`. This is the correct unconditional location for the
privacy and account-deletion hooks.

In `wpcredits-program-manager.php`, inside `wpcpm_bootstrap()`, register the data lifecycle hooks unconditionally so account deletion cleanup and WordPress privacy export/erase tools continue working even when `learn_enabled` is turned off:

```php
WPCPM_Outcome_Figures::init();
WPCPM_Learn_Progress_Sync::lifecycle();
```

### Block #11: configurable public Learn API root

In 1.123.107 `WPCPM_Learn::get()` is still private and concatenates
`self::API . $path` directly. `WPCPM_Learn` normally reads the public API on
`learn.wordpress.org`. Learn Link
also runs against local and staging Learn sites, whose address already lives in
the validated `learn_base_url` setting. In `WPCPM_Learn::get()`, replace the
fixed API concatenation with a filtered root while keeping the constant as the
default:

```php
/**
 * Filters the public Learn REST API root.
 *
 * @param string $api Public Learn REST API root.
 */
$api = function_exists( 'apply_filters' )
	? (string) apply_filters( 'wpcpm_learn_api_base', self::API )
	: self::API;

$response = wp_remote_get(
	rtrim( $api, '/' ) . '/' . ltrim( $path, '/' ),
	array(
		'timeout'     => 5,
		'redirection' => 3,
	)
);
```

The filter is registered by `WPCPM_Learn_Progress::init()` only after the
`learn_enabled` check. Its callback converts the configured site address to its
REST root, for example `http://localhost:8882/wp-json/`. With Learn Link off,
the filter is absent and the existing production address is unchanged. The
`function_exists()` fallback keeps the plugin's isolated `bin/test-learn.php`
suite unchanged: outside WordPress, the reader continues with `WPCPM_Learn::API`.

### Block #12: add the Learn progress section to the student guide

Verified against WPCredits Program Manager **1.123.107**. `bin/build-docs.php`
loads the guide definitions from `bin/docs-guides.php`; the section list is no
longer declared directly in the builder. After
`docs/sections/15-student-learn-progress.md` is copied into the plugin, make
these three additions in `bin/docs-guides.php`:

1. Add `'15-student-learn-progress'` immediately after
   `'14-student-program'` in the `students` guide's `parts` array.
2. Add it in the same position in the `mentors` guide's `parts` array, because
   that guide repeats what students see.
3. Add it after `'14-student-program'` in the mentor guide's `demote` array so
   its headings remain nested under "What your students read".

The resulting additions are:

```php
// Student guide parts.
'14-student-program',
'15-student-learn-progress',

// Mentor guide parts and demoted Student guide parts.
'14-student-program',
'15-student-learn-progress',
```

The section references `docs/images/learnlink-student-01.png`. Use a staging
capture with invented student data; its alternative text must end with "Names
shown are examples." The builder may render the image without a media-library
ID until the published attachment ID is known.

Then run `php bin/build-docs.php`. The generated Student and Mentor guides must
contain the new section once each, and `bin/check-standards.sh` must remain
green.

The new section must use the plugin's current role name, **Administrator**,
never the retired **Program Administrator**. In
`docs/sections/15-student-learn-progress.md`, change the four occurrences of
"program Administrator(s)" to "Administrator(s)"; this keeps
`bin/test-admin-menu.php` green.

`bin/test-build-docs.php` keeps its own complete guide-part expectations. In
the check named "the other four guides keep their parts":

1. Append `'15-student-learn-progress'` to the expected student parts, after
   `'14-student-program'`.
2. Change the expected mentor parts count from `14` to `15`.

The institution and sponsor part lists and the reference expectation do not
change.

### Block #13: register the editable withdrawal email

In 1.123.107 the mail catalog still has an Other area, but it has no
`learn-connection-withdrawn` entry; `WPCPM_Mail_Templates::AREAS` has no Other
template file, and `includes/mail/templates/other.php` does not exist. The
catalog, registry, new area file and their suites therefore still need this
block.

`WPCPM_Learn_Progress::handle_withdraw()` sends the student one message with
the context `learn-connection-withdrawn` and builds it through
`WPCPM_Mail_Templates::render()`. Decision 8 requires Administrators to be able
to change its wording without changing code.

First, add this entry to the `$list` in `WPCPM_Mail_Catalog::emails()`:

```php
'learn-connection-withdrawn' => array( __( 'Learn connection withdrawn, to the student', 'wpcredits-program-manager' ), self::MODULE_OTHER, self::TYPE_STUDENT ),
```

Then append the existing Other module to the end of
`WPCPM_Mail_Templates::AREAS`, after the Need help? area. Its position is part
of the registry order checked by the mail, student-interest and registration
suites:

```php
WPCPM_Mail_Catalog::MODULE_OTHER => 'other',
```

Create `includes/mail/templates/other.php` with the
`learn-connection-withdrawn` template. Its shipped subject must be exactly
`Your Learn connection was withdrawn`. Its body uses the required
`{student_name}`, `{administrator_name}` and `{reason}` placeholders, and says
that the student cannot reconnect alone and must contact an Administrator, who
can allow it again:

```php
<?php
/**
 * The Other area's editable emails, as the template registry ships them.
 *
 * @package WPCreditsProgramManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'learn-connection-withdrawn' => array(
		'trigger'      => __( 'When an Administrator withdraws a student\'s Learn connection.', 'wpcredits-program-manager' ),
		'subject'      => __( 'Your Learn connection was withdrawn', 'wpcredits-program-manager' ),
		'body'         => implode(
			"\n\n",
			array(
				sprintf(
					/* translators: %s: student display name. */
					__( 'Hello %s,', 'wpcredits-program-manager' ),
					'{student_name}'
				),
				sprintf(
					/* translators: %s: Administrator display name. */
					__( '%s withdrew your Learn connection from the WordPress Credits Program.', 'wpcredits-program-manager' ),
					'{administrator_name}'
				),
				__( 'Reason:', 'wpcredits-program-manager' ) . "\n{reason}",
				__( 'You cannot reconnect your Learn account yourself. Contact an Administrator, who can allow it again.', 'wpcredits-program-manager' ),
			)
		) . "\n",
		'placeholders' => array(
			'student_name'       => array(
				'means'    => __( 'The student\'s display name.', 'wpcredits-program-manager' ),
				'example'  => 'Sam Student',
				'required' => true,
			),
			'administrator_name' => array(
				'means'    => __( 'The display name of the Administrator who withdrew the connection.', 'wpcredits-program-manager' ),
				'example'  => 'Ada Administrator',
				'required' => true,
			),
			'reason'             => array(
				'means'     => __( 'The required withdrawal reason the Administrator typed. It goes in the body, never in the subject, which the mail log keeps.', 'wpcredits-program-manager' ),
				'example'   => 'The student left the program.',
				'required'  => true,
				'body_only' => true,
			),
		),
	),
);
```

In `bin/test-mail-catalog.php`, update the number of non-WordPress and
non-Two-Factor messages from `124` to `125`. Once the Learn progress module is
present in the plugin, the source scan also finds this literal context, so
update that assertion from `46` to `47`. Keep the existing assertions that
every source context is cataloged and every catalog entry is sent; they
must pass without a special-case exclusion.

Update `bin/test-mail-templates.php` with code, not only a description:

1. Append `'learn-connection-withdrawn'` to the complete expected registry,
   after `'student-question-mentor'`.
2. Append this entry to `$shape`, in the same position:

```php
'learn-connection-withdrawn' => array(
	"\n",
	array( 'student_name', 'administrator_name', 'reason' ),
	array( 'reason' ),
),
```

3. Add a focused rendering check:

```php
$learn_withdrawn = WPCPM_Mail_Templates::render(
	'learn-connection-withdrawn',
	array(
		'student_name'       => 'Sam Student',
		'administrator_name' => 'Ada Administrator',
		'reason'             => sanitize_textarea_field( '<b>The student left the program.</b>' ),
	)
);
ck(
	'the Learn withdrawal email names the Administrator, sanitizes the reason and explains that only an Administrator can allow reconnection',
	array(
		false !== strpos( $learn_withdrawn['body'], 'Ada Administrator withdrew your Learn connection' ),
		false !== strpos( $learn_withdrawn['body'], 'The student left the program.' ),
		false === strpos( $learn_withdrawn['body'], '<b>' ),
		false !== strpos( $learn_withdrawn['body'], 'You cannot reconnect your Learn account yourself.' ),
		false !== strpos( $learn_withdrawn['body'], 'Contact an Administrator' ),
	),
	array( true, true, true, true, true )
);
```

4. In the complete invented-example-name expectation, append
   `'Sam Student'` and `'Ada Administrator'` after `'Example Hosting'`.

Update `bin/test-emails-templates.php`, whose lists describe the complete
Templates tab:

1. Append `Other` to the expected area headings.
2. Append
   `'Learn connection withdrawn, to the student / Student / Shipped text / learn-connection-withdrawn'`
   to the expected rows.
3. Change both expected table and scrolling-box counts from `11` to `12`, and
   update the check's words accordingly.
4. Append `Other` to the names passed to `$area_box`.

The registry-order checks in two feature suites count from the end of the full
registry. Keep the asserted template IDs unchanged, but account for the new
final Other template:

- in `bin/test-student-interest.php`, change
  `array_slice( array_keys( $templates ), -6, 2 )` to
  `array_slice( array_keys( $templates ), -7, 2 )`;
- in `bin/test-student-registration.php`, change
  `array_slice( array_keys( $all ), -9, 3 )` to
  `array_slice( array_keys( $all ), -10, 3 )`.

These are expectation-only changes: the relative order of Student
registrations, Student interests, Quiet students and Need help? does not change.
