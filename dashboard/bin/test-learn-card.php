<?php
/**
 * Learn progress card renderer.
 *
 * Run from the plugin root: php bin/test-learn-card.php
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'WPCPM_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
define( 'MINUTE_IN_SECONDS', 60 );

$GLOBALS['wpcpm_card_settings']         = array();
$GLOBALS['wpcpm_card_current_user_id']  = 0;
$GLOBALS['wpcpm_card_title_reads']      = 0;
$GLOBALS['wpcpm_card_meta']             = array();
$GLOBALS['wpcpm_card_flash']            = '';
$GLOBALS['wpcpm_card_refresh_calls']    = array();
$GLOBALS['wpcpm_card_can_manage']       = false;
$GLOBALS['wpcpm_card_structure_calls']  = array();
$GLOBALS['wpcpm_card_structures']       = array();
$GLOBALS['wpcpm_card_resolve_calls']    = array();
$GLOBALS['wpcpm_card_resolved_courses'] = array();
$GLOBALS['wpcpm_card_transients']       = array();
$GLOBALS['wpcpm_card_transient_ttls']   = array();

/**
 * Minimal WordPress user for the isolated panel test.
 */
class WP_User {
	/** @var int User ID. */
	public $ID;

	/**
	 * @param int $user_id User ID.
	 */
	public function __construct( $user_id ) {
		$this->ID = (int) $user_id;
	}
}

/**
 * Minimal WordPress error for the parser.
 */
class WP_Error {
	/** @var string Error code. */
	private $code;

	/**
	 * @param string $code Error code.
	 */
	public function __construct( $code ) {
		$this->code = $code;
	}

	/**
	 * @return string
	 */
	public function get_error_code() {
		return $this->code;
	}
}

/**
 * Whether a value is a WordPress error.
 *
 * @param mixed $value Value to inspect.
 * @return bool
 */
function is_wp_error( $value ) {
	return $value instanceof WP_Error;
}

/**
 * Minimal settings stand-in for the panel test.
 */
class WPCPM_Settings {
	/**
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Fallback value.
	 * @return mixed
	 */
	public static function get_value( $key, $fallback = null ) {
		return array_key_exists( $key, $GLOBALS['wpcpm_card_settings'] )
			? $GLOBALS['wpcpm_card_settings'][ $key ]
			: $fallback;
	}
}

class WPCPM_Roles {
	const CAP_MANAGE = 'wpcpm_manage_program';
}

class WPCPM_Flash {
	public static function set( $channel, $value ) {
		if ( WPCPM_Learn_Progress::FLASH === (string) $channel ) {
			$GLOBALS['wpcpm_card_flash'] = $value;
		}
	}

	public static function take( $channel ) {
		if ( WPCPM_Learn_Progress::FLASH !== (string) $channel ) {
			return '';
		}

		$value                       = $GLOBALS['wpcpm_card_flash'];
		$GLOBALS['wpcpm_card_flash'] = '';

		return $value;
	}
}

/**
 * Existing Learn structure helper stand-in.
 */
class WPCPM_Learn {
	public static function slug( $url ) {
		$path = (string) parse_url( (string) $url, PHP_URL_PATH );

		return 1 === preg_match( '#^/course/([^/]+)/?$#', $path, $matches ) ? $matches[1] : '';
	}

	public static function structure( $course_id ) {
		$course_id = (int) $course_id;
		$GLOBALS['wpcpm_card_structure_calls'][] = $course_id;

		return isset( $GLOBALS['wpcpm_card_structures'][ $course_id ] )
			? $GLOBALS['wpcpm_card_structures'][ $course_id ]
			: new WP_Error( 'wpcpm_learn_unreachable' );
	}

	public static function resolve( $url ) {
		$url = (string) $url;
		$GLOBALS['wpcpm_card_resolve_calls'][] = $url;

		return isset( $GLOBALS['wpcpm_card_resolved_courses'][ $url ] )
			? $GLOBALS['wpcpm_card_resolved_courses'][ $url ]
			: new WP_Error( 'wpcpm_learn_unreachable' );
	}

	/**
	 * Find a lesson title across the plain module list returned by structure().
	 *
	 * @param array $modules   Course modules.
	 * @param int   $lesson_id Learn lesson ID.
	 * @return string
	 */
	public static function lesson_title( array $modules, $lesson_id ) {
		++$GLOBALS['wpcpm_card_title_reads'];

		foreach ( $modules as $module ) {
			foreach ( isset( $module['lessons'] ) && is_array( $module['lessons'] ) ? $module['lessons'] : array() as $lesson ) {
				if ( isset( $lesson['id'] ) && (int) $lesson['id'] === (int) $lesson_id ) {
					return isset( $lesson['title'] ) ? (string) $lesson['title'] : '';
				}
			}
		}

		return '';
	}
}

class WPCPM_Program {
	public static $course_ids = array();
	public static $course_urls = array();

	public static function course_ids() {
		return self::$course_ids;
	}

	public static function course_url( $status ) {
		return isset( self::$course_urls[ (string) $status ] ) ? self::$course_urls[ (string) $status ] : '';
	}
}

/**
 * Optional progress synchronization stand-in for panel tests.
 */
class WPCPM_Learn_Progress_Sync {
	/**
	 * Record one refresh request.
	 *
	 * @param int  $student_id Student user ID.
	 * @param bool $force      Whether to ignore cache freshness.
	 * @return bool
	 */
	public static function refresh( $student_id, $force = false ) {
		$GLOBALS['wpcpm_card_refresh_calls'][] = array( (int) $student_id, (bool) $force );

		return true;
	}
}

/**
 * Return the current test user ID.
 *
 * @return int
 */
function get_current_user_id() {
	return (int) $GLOBALS['wpcpm_card_current_user_id'];
}

function current_user_can( $capability ) {
	return WPCPM_Roles::CAP_MANAGE === (string) $capability && $GLOBALS['wpcpm_card_can_manage'];
}

function get_user_meta( $user_id, $key, $single = false ) {
	unset( $single );

	return isset( $GLOBALS['wpcpm_card_meta'][ (int) $user_id ][ (string) $key ] )
		? $GLOBALS['wpcpm_card_meta'][ (int) $user_id ][ (string) $key ]
		: '';
}

function get_transient( $key ) {
	return isset( $GLOBALS['wpcpm_card_transients'][ (string) $key ] )
		? $GLOBALS['wpcpm_card_transients'][ (string) $key ]
		: false;
}

function set_transient( $key, $value, $expiration ) {
	$GLOBALS['wpcpm_card_transients'][ (string) $key ]     = $value;
	$GLOBALS['wpcpm_card_transient_ttls'][ (string) $key ] = (int) $expiration;

	return true;
}

/**
 * Minimal translation stand-in.
 *
 * @param string $text Source text.
 * @return string
 */
function __( $text ) {
	return $text;
}

/**
 * Select one singular or plural source string.
 *
 * @param string $single Singular source string.
 * @param string $plural Plural source string.
 * @param int    $number Number that controls the plural.
 * @return string
 */
function _n( $single, $plural, $number ) {
	return 1 === (int) $number ? $single : $plural;
}

/**
 * Escape text for HTML.
 *
 * @param mixed $text Source value.
 * @return string
 */
function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

/**
 * Return text unchanged for the escaping mutation check.
 *
 * @param mixed $text Source value.
 * @return string
 */
function wpcpm_card_passthrough( $text ) {
	return (string) $text;
}

/**
 * Translate and escape text for HTML.
 *
 * @param string $text Source text.
 * @return string
 */
function esc_html__( $text ) {
	return esc_html( __( $text ) );
}

/**
 * Escape an HTML attribute.
 *
 * @param mixed $text Source value.
 * @return string
 */
function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

/**
 * Escape text for a textarea.
 *
 * @param mixed $text Source value.
 * @return string
 */
function esc_textarea( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

/**
 * Escape a URL.
 *
 * @param mixed $url Source URL.
 * @return string
 */
function esc_url( $url ) {
	return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' );
}

/**
 * Return one test administration URL.
 *
 * @param string $path Relative administration path.
 * @return string
 */
function admin_url( $path = '' ) {
	return 'https://dashboard.test/wp-admin/' . ltrim( $path, '/' );
}

/**
 * Print a deterministic nonce field for the isolated renderer test.
 *
 * @param string $action Nonce action.
 */
function wp_nonce_field( $action ) {
	echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( 'nonce-' . $action ) . '">';
}

/**
 * Return one test option.
 *
 * @param string $key Option key.
 * @return mixed
 */
function get_option( $key ) {
	$options = array(
		'date_format' => 'F j, Y',
		'time_format' => 'H:i',
	);

	return isset( $options[ $key ] ) ? $options[ $key ] : false;
}

/**
 * Format a timestamp without depending on the machine's timezone.
 *
 * @param string $format    Date format.
 * @param int    $timestamp Unix timestamp.
 * @return string
 */
function wp_date( $format, $timestamp ) {
	return gmdate( $format, $timestamp );
}

/**
 * Return a non-negative integer.
 *
 * @param mixed $value Source value.
 * @return int
 */
function absint( $value ) {
	return abs( (int) $value );
}

require_once WPCPM_PLUGIN_DIR . 'includes/modules/class-wpcpm-learn-progress-card.php';
require_once WPCPM_PLUGIN_DIR . 'includes/modules/class-wpcpm-learn-client.php';
require_once WPCPM_PLUGIN_DIR . 'includes/modules/class-wpcpm-learn-progress.php';
require_once WPCPM_PLUGIN_DIR . 'includes/modules/class-wpcpm-learn-progress-mentor.php';

$wpcpm_card_failures = 0;
$wpcpm_card_checks   = 0;

/**
 * Compare one result with its expected value.
 *
 * @param string $label Test label.
 * @param mixed  $got   Actual value.
 * @param mixed  $want  Expected value.
 */
function wpcpm_card_check( $label, $got, $want ) {
	global $wpcpm_card_failures, $wpcpm_card_checks;

	++$wpcpm_card_checks;
	if ( $got === $want ) {
		echo "OK: {$label}\n";
		return;
	}

	++$wpcpm_card_failures;
	echo "FAIL: {$label}\n";
	echo '  got:  ' . var_export( $got, true ) . "\n";
	echo '  want: ' . var_export( $want, true ) . "\n";
}

/**
 * Parse one contract fixture and mark it as freshly cached.
 *
 * @param string $filename Fixture filename.
 * @return array
 */
function wpcpm_card_cached_fixture( $filename ) {
	$path = WPCPM_PLUGIN_DIR . 'bin/fixtures/' . (string) $filename;
	$body = json_decode( (string) file_get_contents( $path ), true );
	$data = WPCPM_Learn_Client::parse( $body );

	if ( is_wp_error( $data ) ) {
		return array();
	}

	$data['fetched_at'] = time();

	return $data;
}

/**
 * Read the normalized three-module fixture used by the renderer.
 *
 * @return array
 */
function wpcpm_card_structure_fixture() {
	$path = WPCPM_PLUGIN_DIR . 'bin/fixtures/learn-structure-3-modules.json';
	$data = json_decode( (string) file_get_contents( $path ), true );

	return is_array( $data ) ? $data : array();
}

$wpcpm_card_html = WPCPM_Learn_Progress_Card::render(
	'in_progress',
	array(),
	array(),
	array()
);

wpcpm_card_check( 'renderer returns text', is_string( $wpcpm_card_html ), true );
wpcpm_card_check( 'card wrapper', false !== strpos( $wpcpm_card_html, 'class="wpcpm-learn"' ), true );
wpcpm_card_check( 'state attribute', false !== strpos( $wpcpm_card_html, 'data-state="in_progress"' ), true );
wpcpm_card_check( 'card title', false !== strpos( $wpcpm_card_html, '>Your progress on Learn</h4>' ), true );

$wpcpm_card_notice = WPCPM_Learn_Progress_Card::render(
	'not_connected',
	array(),
	array(),
	array(
		'is_owner' => false,
		'message'  => '<script>alert(1)</script>Connection refused.',
	)
);
wpcpm_card_check( 'callback notice uses a status region', false !== strpos( $wpcpm_card_notice, 'class="wpcpm-learn__notice" role="status"' ), true );
wpcpm_card_check( 'callback notice is escaped as text', false === strpos( $wpcpm_card_notice, '<script' ), true );

$wpcpm_card_unsafe = WPCPM_Learn_Progress_Card::render(
	'"><script>alert(1)</script>',
	array(),
	array(),
	array()
);

wpcpm_card_check( 'state is escaped', false === strpos( $wpcpm_card_unsafe, '<script' ), true );

$wpcpm_card_owner = WPCPM_Learn_Progress_Card::render(
	'not_connected',
	array(),
	array(),
	array( 'is_owner' => true )
);

wpcpm_card_check( 'owner sees connection explanation', false !== strpos( $wpcpm_card_owner, 'Connect your Learn account to show your course progress here.' ), true );
wpcpm_card_check( 'owner form uses POST', false !== strpos( $wpcpm_card_owner, 'method="post"' ), true );
wpcpm_card_check( 'owner form uses admin-post', false !== strpos( $wpcpm_card_owner, 'action="https://dashboard.test/wp-admin/admin-post.php"' ), true );
wpcpm_card_check( 'owner form names the connect action', false !== strpos( $wpcpm_card_owner, 'name="action" value="wpcpm_learn_connect"' ), true );
wpcpm_card_check( 'owner form has a nonce', false !== strpos( $wpcpm_card_owner, 'value="nonce-wpcpm_learn_connect"' ), true );
wpcpm_card_check( 'U-D12 UI-01 owner sees connect button', false !== strpos( $wpcpm_card_owner, '>Connect your Learn account</button>' ), true );

$wpcpm_card_administrator = WPCPM_Learn_Progress_Card::render(
	'not_connected',
	array(),
	array(),
	array( 'is_owner' => false )
);

wpcpm_card_check( 'U-D12 UI-02 Administrator sees not connected', false !== strpos( $wpcpm_card_administrator, '>Not connected</p>' ), true );
wpcpm_card_check( 'Administrator cannot start a connection', false === strpos( $wpcpm_card_administrator, '<form' ), true );

$wpcpm_card_nothing_started = WPCPM_Learn_Progress_Card::render(
	'nothing_started',
	array(),
	array(),
	array( 'connected_at' => gmmktime( 0, 0, 0, 10, 16, 2026 ) )
);

wpcpm_card_check( 'nothing started names the connection date', false !== strpos( $wpcpm_card_nothing_started, 'Connected on October 16, 2026.' ), true );
wpcpm_card_check( 'U-D12 UI-03 nothing started has its own message', false !== strpos( $wpcpm_card_nothing_started, 'You have not started the course yet.' ), true );

$wpcpm_card_nothing_started_missing = WPCPM_Learn_Progress_Card::render(
	'nothing_started',
	array(
		'courses' => array(
			297853 => array( 'status' => 'not-started' ),
		),
	),
	array(),
	array(
		'course_titles'    => array( 123456 => 'Foundation course' ),
		'expected_courses' => array( 297853, 123456 ),
	)
);
wpcpm_card_check( 'nothing started keeps an omitted override course title', false !== strpos( $wpcpm_card_nothing_started_missing, '<h5 id="wpcpm-learn-course-123456">Foundation course</h5>' ), true );
wpcpm_card_check( 'nothing started explains an omitted override course', false !== strpos( $wpcpm_card_nothing_started_missing, 'This course is not part of your track on Learn.' ), true );

$wpcpm_card_nothing_started_dateless = WPCPM_Learn_Progress_Card::render( 'nothing_started', array(), array(), array() );
wpcpm_card_check( 'nothing started without a date uses a complete dateless sentence', false !== strpos( $wpcpm_card_nothing_started_dateless, 'You are connected, but you have not started the course yet.' ), true );
wpcpm_card_check( 'a missing connection date never prints the Unix epoch', false === strpos( $wpcpm_card_nothing_started_dateless, '1970' ), true );

$wpcpm_card_unknown = WPCPM_Learn_Progress_Card::render( 'future_state', array(), array(), array() );
wpcpm_card_check( 'an unknown state uses the safe unavailable fallback', false !== strpos( $wpcpm_card_unknown, 'Learn did not answer just now. Try again in a few minutes.' ), true );

$wpcpm_card_unavailable = WPCPM_Learn_Progress_Card::render(
	'unavailable',
	array(),
	array(),
	array()
);

wpcpm_card_check( 'U-D12 UI-08 unavailable without cache has its own message', false !== strpos( $wpcpm_card_unavailable, 'Learn did not answer just now. Try again in a few minutes.' ), true );
wpcpm_card_check( 'unavailable without cache has no percentage', 0, preg_match( '/\d+%/', $wpcpm_card_unavailable ) );

$wpcpm_card_progress_data = array(
	'generated_at' => gmmktime( 9, 12, 0, 10, 18, 2026 ),
	'courses'      => array(
		297853 => array(
			'status'       => 'in-progress',
			'enrolled_at'  => gmmktime( 0, 0, 0, 9, 1, 2026 ),
			'completed_at' => null,
			'percent'      => 50,
			'lessons'      => array(
				array( 'id' => 11, 'status' => 'complete', 'quiz' => array( 'status' => 'passed', 'grade' => 85, 'passmark' => 70 ) ),
				array( 'id' => 12, 'status' => 'complete', 'quiz' => array( 'status' => 'graded', 'grade' => 50 ) ),
				array( 'id' => 13, 'status' => 'ungraded', 'quiz' => array( 'status' => 'ungraded', 'grade' => null ) ),
				array( 'id' => 14, 'status' => 'not-started', 'quiz' => null ),
				array( 'id' => 15, 'status' => 'in-progress', 'quiz' => array( 'status' => 'not-taken', 'grade' => null ) ),
				array( 'id' => 16, 'status' => 'in-progress', 'quiz' => array( 'status' => 'failed', 'grade' => 40, 'passmark' => 70 ) ),
			),
		),
	),
);
$wpcpm_card_withdrawn     = WPCPM_Learn_Progress_Card::render(
	'withdrawn',
	$wpcpm_card_progress_data,
	array(),
	array( 'withdrawn_at' => gmmktime( 0, 0, 0, 10, 17, 2026 ) )
);

wpcpm_card_check( 'U-D12 UI-06 withdrawn has its own message', false !== strpos( $wpcpm_card_withdrawn, 'This connection was withdrawn on October 17, 2026. Contact a program Administrator if you think this is a mistake.' ), true );
wpcpm_card_check( 'withdrawn never renders cached percentage', 0, preg_match( '/\d+%/', $wpcpm_card_withdrawn ) );

$wpcpm_card_allow_context = array(
	'can_manage'   => true,
	'student_id'   => 42,
	'withdrawn_at' => gmmktime( 0, 0, 0, 10, 17, 2026 ),
);
$wpcpm_card_allow_form = WPCPM_Learn_Progress_Card::render( 'withdrawn', array(), array(), $wpcpm_card_allow_context );
wpcpm_card_check( 'Administrator allow reconnect form posts to admin-post', false !== strpos( $wpcpm_card_allow_form, 'action="https://dashboard.test/wp-admin/admin-post.php" method="post"' ), true );
wpcpm_card_check( 'allow reconnect form names the handler action', false !== strpos( $wpcpm_card_allow_form, 'name="action" value="wpcpm_learn_allow"' ), true );
wpcpm_card_check( 'allow reconnect form identifies the student', false !== strpos( $wpcpm_card_allow_form, 'name="student" value="42"' ), true );
wpcpm_card_check( 'allow reconnect form uses the student-specific nonce', false !== strpos( $wpcpm_card_allow_form, 'value="nonce-wpcpm_learn_allow_42"' ), true );
wpcpm_card_check( 'allow reconnect form has its own submit button', false !== strpos( $wpcpm_card_allow_form, '>Allow reconnecting</button>' ), true );
wpcpm_card_check( 'a viewer without CAP_MANAGE sees no allow reconnect form', false === strpos( WPCPM_Learn_Progress_Card::render( 'withdrawn', array(), array(), array( 'student_id' => 42 ) ), 'wpcpm-learn__allow' ), true );

$wpcpm_card_withdrawn_dateless = WPCPM_Learn_Progress_Card::render( 'withdrawn', $wpcpm_card_progress_data, array(), array() );
wpcpm_card_check( 'withdrawn without a date uses a complete dateless sentence', false !== strpos( $wpcpm_card_withdrawn_dateless, 'This connection was withdrawn. Contact a program Administrator if you think this is a mistake.' ), true );
wpcpm_card_check( 'a missing withdrawal date never prints the Unix epoch', false === strpos( $wpcpm_card_withdrawn_dateless, '1970' ), true );

$wpcpm_card_withdraw_context = array(
	'can_manage'     => true,
	'student_id'     => 42,
	'withdraw_reason' => '<script>alert(1)</script>Program ended.',
);
$wpcpm_card_withdraw_form = WPCPM_Learn_Progress_Card::render(
	'in_progress',
	$wpcpm_card_progress_data,
	array(),
	$wpcpm_card_withdraw_context
);

wpcpm_card_check( 'Administrator withdrawal form posts to admin-post', false !== strpos( $wpcpm_card_withdraw_form, 'action="https://dashboard.test/wp-admin/admin-post.php" method="post"' ), true );
wpcpm_card_check( 'withdrawal form names the handler action', false !== strpos( $wpcpm_card_withdraw_form, 'name="action" value="wpcpm_learn_withdraw"' ), true );
wpcpm_card_check( 'withdrawal form identifies the student', false !== strpos( $wpcpm_card_withdraw_form, 'name="student" value="42"' ), true );
wpcpm_card_check( 'withdrawal reason is required and limited to 500 characters', false !== strpos( $wpcpm_card_withdraw_form, 'name="reason" maxlength="500" required' ), true );
wpcpm_card_check( 'withdrawal form uses the student-specific nonce', false !== strpos( $wpcpm_card_withdraw_form, 'value="nonce-wpcpm_learn_withdraw_42"' ), true );
wpcpm_card_check( 'withdrawal form has its own submit button', false !== strpos( $wpcpm_card_withdraw_form, '>Withdraw Learn connection</button>' ), true );
wpcpm_card_check( 'withdrawal reason is escaped on the form', false === strpos( $wpcpm_card_withdraw_form, '<script' ), true );
wpcpm_card_check( 'a viewer without CAP_MANAGE sees no withdrawal form', false === strpos( WPCPM_Learn_Progress_Card::render( 'in_progress', $wpcpm_card_progress_data, array(), array( 'student_id' => 42 ) ), 'wpcpm-learn__withdraw' ), true );
wpcpm_card_check( 'not-connected state never shows the withdrawal form', false === strpos( WPCPM_Learn_Progress_Card::render( 'not_connected', array(), array(), $wpcpm_card_withdraw_context ), 'wpcpm-learn__withdraw' ), true );
wpcpm_card_check( 'withdrawn state never shows the withdrawal form', false === strpos( WPCPM_Learn_Progress_Card::render( 'withdrawn', array(), array(), $wpcpm_card_withdraw_context ), 'wpcpm-learn__withdraw' ), true );

$wpcpm_card_structure     = array(
	array(
		'id'      => 101,
		'title'   => 'Theme development',
		'lessons' => array(
			array( 'id' => 11, 'title' => 'Introduction' ),
			array( 'id' => 12, 'title' => 'Build a theme' ),
			array( 'id' => 13, 'title' => '<script>alert(1)</script>Review' ),
			array( 'id' => 16, 'title' => 'Final assessment' ),
		),
	),
);
$wpcpm_card_context       = array(
	'course_titles' => array(
		297853 => 'Theme development',
	),
	'is_owner'      => true,
	);
$wpcpm_card_in_progress   = WPCPM_Learn_Progress_Card::render(
	'in_progress',
	$wpcpm_card_progress_data,
	$wpcpm_card_structure,
	$wpcpm_card_context
);

wpcpm_card_check( 'U-D12 UI-04 in progress names the course with a stable heading ID', false !== strpos( $wpcpm_card_in_progress, 'id="wpcpm-learn-course-297853">Theme development</h5>' ), true );
wpcpm_card_check( 'the progress bar is labelled by the course heading', false !== strpos( $wpcpm_card_in_progress, 'aria-labelledby="wpcpm-learn-course-297853" max="100" value="50"' ), true );
wpcpm_card_check( 'the percentage is visible outside the progress fallback', false !== strpos( $wpcpm_card_in_progress, 'class="wpcpm-learn__percent">50%</p>' ), true );
wpcpm_card_check( 'in progress counts completed lessons', false !== strpos( $wpcpm_card_in_progress, '>2 of 6 lessons</p>' ), true );
wpcpm_card_check( 'in progress names the update time', false !== strpos( $wpcpm_card_in_progress, 'Last updated October 18, 2026, 09:12' ), true );
wpcpm_card_check( 'in progress explains who can withdraw the connection', false !== strpos( $wpcpm_card_in_progress, 'This connection lasts for the program. Only a program Administrator can withdraw it.' ), true );
wpcpm_card_check( 'the connection footer does not send a student to a mentor', false === strpos( $wpcpm_card_in_progress, 'mentor' ), true );
wpcpm_card_check( 'UI-11 grouped lesson tables have scoped headings', 6, substr_count( $wpcpm_card_in_progress, '<th scope="col">' ) );
wpcpm_card_check( 'lesson title comes from structure', false !== strpos( $wpcpm_card_in_progress, '>Introduction</th>' ), true );
wpcpm_card_check( 'lesson titles use the existing WPCPM_Learn helper', $GLOBALS['wpcpm_card_title_reads'] > 0, true );
wpcpm_card_check( 'missing lesson title has a fallback', false !== strpos( $wpcpm_card_in_progress, '>Lesson 14</th>' ), true );
wpcpm_card_check( 'a named module is rendered as its own group', false !== strpos( $wpcpm_card_in_progress, '<h6>Theme development</h6>' ), true );
wpcpm_card_check( 'a lesson outside the structure is grouped separately', false !== strpos( $wpcpm_card_in_progress, '<h6>Other lessons</h6>' ), true );
wpcpm_card_check( 'passed quiz shows its grade and pass mark', false !== strpos( $wpcpm_card_in_progress, '>85%, passed (pass mark 70%)</td>' ), true );
wpcpm_card_check( 'failed quiz shows its grade and pass mark', false !== strpos( $wpcpm_card_in_progress, '>40%, failed (pass mark 70%)</td>' ), true );
wpcpm_card_check( 'graded quiz shows its grade', false !== strpos( $wpcpm_card_in_progress, '>50%, graded</td>' ), true );
wpcpm_card_check( 'ungraded quiz says it is waiting', false !== strpos( $wpcpm_card_in_progress, '>Waiting to be graded</td>' ), true );
wpcpm_card_check( 'untaken quiz has its own result', false !== strpos( $wpcpm_card_in_progress, '>Not taken</td>' ), true );
wpcpm_card_check( 'U-D13 UI-09 lesson title is escaped', false === strpos( $wpcpm_card_in_progress, '<script' ), true );

$wpcpm_card_three_modules = wpcpm_card_structure_fixture();
$wpcpm_card_fixture_data  = wpcpm_card_cached_fixture( 'learn-progress-in-progress.json' );
$wpcpm_card_grouped       = WPCPM_Learn_Progress_Card::render(
	'in_progress',
	$wpcpm_card_fixture_data,
	array( 297853 => $wpcpm_card_three_modules ),
	array( 'course_titles' => array( 297853 => 'Developer Track' ) )
);
wpcpm_card_check( 'the fixture renders all three named modules', substr_count( $wpcpm_card_grouped, 'class="wpcpm-learn__module"' ), 4 );
wpcpm_card_check( 'the first module counts its completed lessons', false !== strpos( $wpcpm_card_grouped, '<h6>Orientation</h6>' ) && false !== strpos( $wpcpm_card_grouped, '>3 of 3 lessons</p>' ), true );
wpcpm_card_check( 'the project module counts only completed lessons', false !== strpos( $wpcpm_card_grouped, '<h6>Contribution project</h6>' ) && false !== strpos( $wpcpm_card_grouped, '>1 of 3 lessons</p>' ), true );
wpcpm_card_check( 'the final module title is escaped', false === strpos( $wpcpm_card_grouped, '<script' ), true );
wpcpm_card_check( 'a fixture lesson outside every module goes under Other lessons', false !== strpos( $wpcpm_card_grouped, '<h6>Other lessons</h6>' ) && false !== strpos( $wpcpm_card_grouped, '>Lesson 297908</th>' ), true );

$wpcpm_card_flat = WPCPM_Learn_Progress_Card::render( 'in_progress', $wpcpm_card_progress_data, array(), $wpcpm_card_context );
wpcpm_card_check( 'missing structure keeps the flat lesson table', false === strpos( $wpcpm_card_flat, 'wpcpm-learn__module' ) && false !== strpos( $wpcpm_card_flat, '>Lesson 11</th>' ), true );

$wpcpm_card_single_lesson_data = array(
	'generated_at' => gmmktime( 9, 12, 0, 10, 18, 2026 ),
	'courses'      => array(
		297853 => array(
			'status'       => 'in-progress',
			'enrolled_at'  => gmmktime( 0, 0, 0, 9, 1, 2026 ),
			'completed_at' => null,
			'percent'      => 100,
			'lessons'      => array(
				array( 'id' => 11, 'status' => 'complete', 'quiz' => null ),
			),
		),
	),
);
$wpcpm_card_single_lesson_structure = array(
	array(
		'id'      => 101,
		'title'   => 'One lesson module',
		'lessons' => array( array( 'id' => 11, 'title' => 'Only lesson' ) ),
	),
);
$wpcpm_card_single_lesson = WPCPM_Learn_Progress_Card::render(
	'in_progress',
	$wpcpm_card_single_lesson_data,
	$wpcpm_card_single_lesson_structure,
	$wpcpm_card_context
);
wpcpm_card_check( 'one course lesson uses the singular form', 2, substr_count( $wpcpm_card_single_lesson, '>1 of 1 lesson</p>' ) );
wpcpm_card_check( 'one course lesson never uses the plural form', false === strpos( $wpcpm_card_single_lesson, '>1 of 1 lessons</p>' ), true );
wpcpm_card_check( 'several lessons keep the plural form', false !== strpos( $wpcpm_card_in_progress, '>2 of 6 lessons</p>' ), true );

$wpcpm_card_css = (string) file_get_contents( WPCPM_PLUGIN_DIR . 'assets/css/learn.css' );
wpcpm_card_check( 'UI-11 the three Learn forms expose a focus-within outline', substr_count( $wpcpm_card_css, ':focus-within' ), 3 );
wpcpm_card_check( 'buttons and the withdrawal reason expose focus-visible outlines', substr_count( $wpcpm_card_css, ':focus-visible' ), 2 );
wpcpm_card_check( 'focus styles inherit a contrasting theme color', false !== strpos( $wpcpm_card_css, 'solid currentColor' ), true );

$wpcpm_card_missing_override = WPCPM_Learn_Progress_Card::render(
	'in_progress',
	$wpcpm_card_progress_data,
	array(),
	array(
		'course_titles'    => array( 123456 => 'Foundation course' ),
		'expected_courses' => array( 297853, 123456 ),
	)
);
wpcpm_card_check( 'an omitted override course keeps its title', false !== strpos( $wpcpm_card_missing_override, '<h5 id="wpcpm-learn-course-123456">Foundation course</h5>' ), true );
wpcpm_card_check( 'an omitted override course explains why it is absent', false !== strpos( $wpcpm_card_missing_override, 'This course is not part of your track on Learn.' ), true );

$wpcpm_card_never_enrolled_data = array(
	'generated_at' => gmmktime( 9, 12, 0, 10, 18, 2026 ),
	'courses'      => array(
		123456 => array(
			'status'       => 'not-started',
			'enrolled_at'  => null,
			'completed_at' => null,
			'percent'      => 0,
			'lessons'      => array(),
		),
	),
);
$wpcpm_card_never_enrolled_context = array(
	'course_titles' => array( 123456 => 'Foundation course' ),
);
$wpcpm_card_never_enrolled = WPCPM_Learn_Progress_Card::render(
	'in_progress',
	$wpcpm_card_never_enrolled_data,
	array(),
	$wpcpm_card_never_enrolled_context
);

wpcpm_card_check( 'a never-enrolled course explains its state', false !== strpos( $wpcpm_card_never_enrolled, esc_html( 'You haven\'t enrolled in this course yet.' ) ), true );
wpcpm_card_check( 'a never-enrolled course has no progress bar', false === strpos( $wpcpm_card_never_enrolled, '<progress' ), true );
wpcpm_card_check( 'a never-enrolled course has no lesson count', false === strpos( $wpcpm_card_never_enrolled, '0 of 0 lessons' ), true );

$wpcpm_card_complete_data                                      = $wpcpm_card_progress_data;
$wpcpm_card_complete_data['courses'][297853]['status']         = 'complete';
$wpcpm_card_complete_data['courses'][297853]['completed_at']   = gmmktime( 16, 55, 0, 10, 20, 2026 );
$wpcpm_card_complete_data['courses'][297853]['percent']        = 100;
$wpcpm_card_complete_data['courses'][297853]['lessons'][2]['status'] = 'complete';
$wpcpm_card_complete_data['courses'][297853]['lessons'][3]['status'] = 'complete';
$wpcpm_card_complete = WPCPM_Learn_Progress_Card::render(
	'complete',
	$wpcpm_card_complete_data,
	$wpcpm_card_structure,
	$wpcpm_card_context
);

wpcpm_card_check( 'U-D12 UI-05 complete names the completion date', false !== strpos( $wpcpm_card_complete, 'Completed on October 20, 2026.' ), true );
wpcpm_card_check( 'complete shows one hundred percent', false !== strpos( $wpcpm_card_complete, 'class="wpcpm-learn__percent">100%</p>' ), true );

$wpcpm_card_complete_dateless_data                                      = $wpcpm_card_complete_data;
$wpcpm_card_complete_dateless_data['courses'][297853]['completed_at']   = null;
$wpcpm_card_complete_dateless = WPCPM_Learn_Progress_Card::render( 'complete', $wpcpm_card_complete_dateless_data, $wpcpm_card_structure, $wpcpm_card_context );
wpcpm_card_check( 'complete without a date uses a complete dateless sentence', false !== strpos( $wpcpm_card_complete_dateless, 'You completed this course.' ), true );
wpcpm_card_check( 'a missing completion date never prints the Unix epoch', false === strpos( $wpcpm_card_complete_dateless, '1970' ), true );

$wpcpm_card_cached_unavailable = WPCPM_Learn_Progress_Card::render(
	'unavailable',
	$wpcpm_card_progress_data,
	$wpcpm_card_structure,
	$wpcpm_card_context
);

wpcpm_card_check( 'U-D12 UI-07 unavailable with cache keeps the progress picture', false !== strpos( $wpcpm_card_cached_unavailable, 'class="wpcpm-learn__percent">50%</p>' ), true );
wpcpm_card_check( 'unavailable with cache explains the stale picture', false !== strpos( $wpcpm_card_cached_unavailable, 'These are your results as of October 18, 2026, 09:12.' ), true );

$wpcpm_card_escaped_context                       = $wpcpm_card_context;
$wpcpm_card_escaped_context['course_titles'][297853] = '<img src=x onerror=alert(1)>';
$wpcpm_card_escaped_course                        = WPCPM_Learn_Progress_Card::render(
	'in_progress',
	$wpcpm_card_progress_data,
	$wpcpm_card_structure,
	$wpcpm_card_escaped_context
);

wpcpm_card_check( 'U-D13 UI-09 course title is escaped', false === strpos( $wpcpm_card_escaped_course, '<img' ), true );

$wpcpm_card_identity_context = array(
	'can_manage'      => true,
	'identity_notice' => array(
		'known'    => '<script>alert(1)</script>new-name',
		'verified' => '<img src=x onerror=alert(1)>verified-name',
	),
);
$wpcpm_card_identity_notice = WPCPM_Learn_Progress_Card::render( 'not_connected', array(), array(), $wpcpm_card_identity_context );
wpcpm_card_check( 'the identity notice uses a status region', false !== strpos( $wpcpm_card_identity_notice, 'wpcpm-learn__identity-notice" role="status"' ), true );
wpcpm_card_check( 'the identity notice names both accounts', false !== strpos( $wpcpm_card_identity_notice, '@&lt;script&gt;alert(1)&lt;/script&gt;new-name' ) && false !== strpos( $wpcpm_card_identity_notice, '@&lt;img src=x onerror=alert(1)&gt;verified-name' ), true );
wpcpm_card_check( 'SEC-13 identity notice values are never executable markup', false === strpos( $wpcpm_card_identity_notice, '<script' ) && false === strpos( $wpcpm_card_identity_notice, '<img' ), true );
$wpcpm_card_identity_context['can_manage'] = false;
$wpcpm_card_student_identity_notice = WPCPM_Learn_Progress_Card::render( 'not_connected', array(), array(), $wpcpm_card_identity_context );
wpcpm_card_check( 'SEC-13 a student never sees the Administrator identity notice', false === strpos( $wpcpm_card_student_identity_notice, 'no longer matches the Learn account' ), true );

// Prove the escaping assertions detect a regression by loading a temporary
// copy whose esc_html() calls deliberately pass text through unchanged.
$wpcpm_card_mutation_dir  = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wpcpm-learn-card-' . getmypid();
$wpcpm_card_mutation_file = $wpcpm_card_mutation_dir . DIRECTORY_SEPARATOR . 'class-wpcpm-learn-progress-card.php';
$wpcpm_card_source        = (string) file_get_contents( WPCPM_PLUGIN_DIR . 'includes/modules/class-wpcpm-learn-progress-card.php' );
$wpcpm_card_source        = str_replace( 'class WPCPM_Learn_Progress_Card', 'class WPCPM_Learn_Progress_Card_Mutation', $wpcpm_card_source );
$wpcpm_card_source        = str_replace( 'esc_html(', 'wpcpm_card_passthrough(', $wpcpm_card_source );

if ( ! is_dir( $wpcpm_card_mutation_dir ) ) {
	mkdir( $wpcpm_card_mutation_dir );
}

file_put_contents( $wpcpm_card_mutation_file, $wpcpm_card_source );
require_once $wpcpm_card_mutation_file;

$wpcpm_card_mutated_context                         = $wpcpm_card_context;
$wpcpm_card_mutated_context['course_titles'][297853] = '<img src=x onerror=alert(1)>';
$wpcpm_card_mutated_context['message']               = '<script>alert(1)</script>';
$wpcpm_card_mutated_context['can_manage']            = true;
$wpcpm_card_mutated_context['identity_notice']       = array(
	'known'    => '<script>identity(1)</script>',
	'verified' => 'verified-name',
);
$wpcpm_card_mutated_html                            = WPCPM_Learn_Progress_Card_Mutation::render(
	'in_progress',
	$wpcpm_card_progress_data,
	$wpcpm_card_structure,
	$wpcpm_card_mutated_context
);
$wpcpm_card_mutated_escape_checks = array(
	false === strpos( $wpcpm_card_mutated_html, '<script' ),
	false === strpos( $wpcpm_card_mutated_html, '<img' ),
	false === strpos( $wpcpm_card_mutated_html, '<script>alert(1)</script>' ),
	false === strpos( $wpcpm_card_mutated_html, '<script>identity(1)</script>' ),
);

wpcpm_card_check( 'SEC-15 U-D14 UI-09 removing esc_html makes all escaping checks fail', $wpcpm_card_mutated_escape_checks, array( false, false, false, false ) );

unlink( $wpcpm_card_mutation_file );
rmdir( $wpcpm_card_mutation_dir );

$wpcpm_card_student = new WP_User( 42 );
wpcpm_card_check( 'disabled panel renders nothing', WPCPM_Learn_Progress::panel( $wpcpm_card_student ), '' );

$GLOBALS['wpcpm_card_settings']['learn_enabled']     = true;
$GLOBALS['wpcpm_card_settings']['learn_courses']     = '297853';
$GLOBALS['wpcpm_card_settings']['learn_cache_hours'] = 6;
$GLOBALS['wpcpm_card_current_user_id']           = 42;
$GLOBALS['wpcpm_card_flash']                     = 'learn_state';
$wpcpm_card_owner_panel                          = WPCPM_Learn_Progress::panel( $wpcpm_card_student );

wpcpm_card_check( 'owner panel without a token is not connected', false !== strpos( $wpcpm_card_owner_panel, 'data-state="not_connected"' ), true );
wpcpm_card_check( 'owner panel without a token offers Connect', false !== strpos( $wpcpm_card_owner_panel, 'Connect your Learn account' ), true );
wpcpm_card_check( 'owner panel shows the callback outcome', false !== strpos( $wpcpm_card_owner_panel, 'That connection request expired. Try again.' ), true );
wpcpm_card_check( 'owner panel consumes the callback outcome', $GLOBALS['wpcpm_card_flash'], '' );

$GLOBALS['wpcpm_card_flash'] = array(
	'code'           => 'learn_identity',
	'learn_username' => '<script>alert(1)</script>',
	'known_username' => 'adaexample',
);
$wpcpm_card_identity_panel = WPCPM_Learn_Progress::panel( $wpcpm_card_student );
wpcpm_card_check( 'identity outcome names the expected account', false !== strpos( $wpcpm_card_identity_panel, 'Student Report Card is for @adaexample.' ), true );
wpcpm_card_check( 'SEC-13 identity outcome never trusts the Learn username as markup', false === strpos( $wpcpm_card_identity_panel, '<script' ), true );

$GLOBALS['wpcpm_card_current_user_id'] = 7;
$GLOBALS['wpcpm_card_can_manage']      = true;
$wpcpm_card_manager_panel              = WPCPM_Learn_Progress::panel( $wpcpm_card_student );

wpcpm_card_check( 'Administrator panel without a token says Not connected', false !== strpos( $wpcpm_card_manager_panel, '>Not connected</p>' ), true );
wpcpm_card_check( 'Administrator panel cannot connect for the student', false === strpos( $wpcpm_card_manager_panel, '<form' ), true );

$wpcpm_card_allow_messages = array(
	'learn_allow_student'       => 'Choose a valid withdrawn student.',
	'learn_allow_not_withdrawn' => "That student's Learn connection is not withdrawn.",
	'learn_allow_complete'      => 'The student can connect their Learn account again.',
);
foreach ( $wpcpm_card_allow_messages as $outcome => $message ) {
	$GLOBALS['wpcpm_card_flash'] = $outcome;
	$wpcpm_card_allow_message_panel = WPCPM_Learn_Progress::panel( $wpcpm_card_student );
	wpcpm_card_check( $outcome . ' has its required message', false !== strpos( $wpcpm_card_allow_message_panel, esc_html( $message ) ), true );
}

$GLOBALS['wpcpm_card_current_user_id'] = 42;
$GLOBALS['wpcpm_card_can_manage']      = false;
$GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_WITHDRAWN_AT ] = gmmktime( 9, 0, 0, 11, 4, 2026 );
$wpcpm_card_withdrawn_panel = WPCPM_Learn_Progress::panel( $wpcpm_card_student );

wpcpm_card_check( 'withdrawn student panel uses the withdrawn state', false !== strpos( $wpcpm_card_withdrawn_panel, 'data-state="withdrawn"' ), true );
wpcpm_card_check( 'withdrawn student panel never offers Connect', false === strpos( $wpcpm_card_withdrawn_panel, '<form' ), true );

$GLOBALS['wpcpm_card_current_user_id'] = 7;
$GLOBALS['wpcpm_card_can_manage']      = true;
$wpcpm_card_withdrawn_manager_panel    = WPCPM_Learn_Progress::panel( $wpcpm_card_student );
wpcpm_card_check( 'Administrator sees allow reconnect on a withdrawn card', false !== strpos( $wpcpm_card_withdrawn_manager_panel, '>Allow reconnecting</button>' ), true );
wpcpm_card_check( 'Administrator allow reconnect action carries the selected student', false !== strpos( $wpcpm_card_withdrawn_manager_panel, 'name="student" value="42"' ), true );

unset( $GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_WITHDRAWN_AT ] );
$GLOBALS['wpcpm_card_current_user_id'] = 42;
$GLOBALS['wpcpm_card_can_manage']      = false;
$GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_TOKEN ] = 'sealed-token';
$GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_USERNAME ] = 'verified-name';
$GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_PROFILE_SLUG ] = 'verified-profile';
$GLOBALS['wpcpm_card_meta'][42]['wpcpm_student_program'] = array( 'username' => 'new-known-name' );
$wpcpm_card_fresh_cache                                              = $wpcpm_card_progress_data;
$wpcpm_card_fresh_cache['fetched_at']                                = time();
$GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_CACHE ]  = $wpcpm_card_fresh_cache;
$GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_CONNECTED ] = gmmktime( 9, 0, 0, 10, 16, 2026 );
$GLOBALS['wpcpm_card_refresh_calls']                                 = array();
$GLOBALS['wpcpm_card_structures'][297853]                            = $wpcpm_card_three_modules;
$GLOBALS['wpcpm_card_resolved_courses']['https://learn.wordpress.org/course/developer-track/'] = array(
	'id'    => 297853,
	'title' => 'Developer Track',
);
WPCPM_Program::$course_ids = array( 'Developer Track' => 297853 );
WPCPM_Program::$course_urls = array( 'Developer Track' => 'https://learn.wordpress.org/course/developer-track/' );
$GLOBALS['wpcpm_card_structure_calls'] = array();
$GLOBALS['wpcpm_card_resolve_calls']   = array();
$wpcpm_card_cached_panel                                             = WPCPM_Learn_Progress::panel( $wpcpm_card_student );

wpcpm_card_check( 'cached panel renders the in-progress state', false !== strpos( $wpcpm_card_cached_panel, 'data-state="in_progress"' ), true );
wpcpm_card_check( 'cached panel uses stored normalized progress', false !== strpos( $wpcpm_card_cached_panel, 'class="wpcpm-learn__percent">50%</p>' ), true );
wpcpm_card_check( 'a fresh cache triggers no refresh', $GLOBALS['wpcpm_card_refresh_calls'], array() );
wpcpm_card_check( 'an owner panel reads each course structure once', $GLOBALS['wpcpm_card_structure_calls'], array( 297853 ) );
wpcpm_card_check( 'an owner panel resolves the matching course title once', $GLOBALS['wpcpm_card_resolve_calls'], array( 'https://learn.wordpress.org/course/developer-track/' ) );
wpcpm_card_check( 'an owner panel displays cached module and course titles', false !== strpos( $wpcpm_card_cached_panel, '<h5 id="wpcpm-learn-course-297853">Developer Track</h5>' ) && false !== strpos( $wpcpm_card_cached_panel, '<h6>Orientation</h6>' ), true );
wpcpm_card_check( 'the connected student does not see the identity warning', false === strpos( $wpcpm_card_cached_panel, 'no longer matches the Learn account' ), true );

unset(
	$GLOBALS['wpcpm_card_structures'][297853],
	$GLOBALS['wpcpm_card_resolved_courses']['https://learn.wordpress.org/course/developer-track/']
);
$GLOBALS['wpcpm_card_settings']['learn_courses'] = '297853,123456';
$wpcpm_card_outage_cache                         = $wpcpm_card_fresh_cache;
$wpcpm_card_outage_cache['courses'][123456]      = $wpcpm_card_outage_cache['courses'][297853];
$GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_CACHE ] = $wpcpm_card_outage_cache;
$GLOBALS['wpcpm_card_structure_calls']                            = array();
$GLOBALS['wpcpm_card_resolve_calls']                              = array();

WPCPM_Learn_Progress::panel( $wpcpm_card_student );
WPCPM_Learn_Progress::panel( $wpcpm_card_student );

wpcpm_card_check( 'a Learn outage makes only one public read across courses and page views', $GLOBALS['wpcpm_card_structure_calls'], array( 297853 ) );
wpcpm_card_check( 'a failed structure read prevents title reads during the outage', $GLOBALS['wpcpm_card_resolve_calls'], array() );
wpcpm_card_check( 'a Learn outage starts the card backoff', $GLOBALS['wpcpm_card_transients'][ WPCPM_Learn_Progress::OUTAGE_TRANSIENT ], 1 );
wpcpm_card_check( 'the card retries after a short backoff', $GLOBALS['wpcpm_card_transient_ttls'][ WPCPM_Learn_Progress::OUTAGE_TRANSIENT ], WPCPM_Learn_Progress::OUTAGE_TTL );

unset( $GLOBALS['wpcpm_card_transients'][ WPCPM_Learn_Progress::OUTAGE_TRANSIENT ] );
$GLOBALS['wpcpm_card_settings']['learn_courses'] = '297853';
$GLOBALS['wpcpm_card_structures'][297853] = $wpcpm_card_three_modules;
$GLOBALS['wpcpm_card_resolved_courses']['https://learn.wordpress.org/course/developer-track/'] = array(
	'id'    => 297853,
	'title' => 'Developer Track',
);
$GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_CACHE ] = $wpcpm_card_fresh_cache;

$wpcpm_card_cached_examples = array(
	'learn-progress-not-started.json' => 'nothing_started',
	'learn-progress-in-progress.json' => 'in_progress',
	'learn-progress-complete.json'    => 'complete',
);

foreach ( $wpcpm_card_cached_examples as $wpcpm_card_fixture => $wpcpm_card_expected_state ) {
	$GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_CACHE ] = wpcpm_card_cached_fixture( $wpcpm_card_fixture );
	$GLOBALS['wpcpm_card_refresh_calls']                                = array();
	$wpcpm_card_example_panel                                           = WPCPM_Learn_Progress::panel( $wpcpm_card_student );

	wpcpm_card_check(
		$wpcpm_card_fixture . ' maps cached progress to ' . $wpcpm_card_expected_state,
		false !== strpos( $wpcpm_card_example_panel, 'data-state="' . $wpcpm_card_expected_state . '"' ),
		true
	);
	wpcpm_card_check(
		$wpcpm_card_fixture . ' stays local while its cache is fresh',
		$GLOBALS['wpcpm_card_refresh_calls'],
		array()
	);
}

// The fixture scenarios share one PHP process, unlike separate page views in WordPress.
unset( $GLOBALS['wpcpm_card_transients'][ WPCPM_Learn_Progress::OUTAGE_TRANSIENT ] );

$GLOBALS['wpcpm_card_settings']['learn_courses'] = '297853,123456';
WPCPM_Program::$course_ids['Foundation course']  = 123456;
WPCPM_Program::$course_urls['Foundation course'] = 'https://learn.wordpress.org/course/foundation-course/';
$GLOBALS['wpcpm_card_resolved_courses']['https://learn.wordpress.org/course/foundation-course/'] = array(
	'id'    => 123456,
	'title' => 'Foundation course',
);
$wpcpm_card_missing_course_cache = wpcpm_card_cached_fixture( 'learn-progress-not-started.json' );
unset( $wpcpm_card_missing_course_cache['courses'][123456] );
$GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_CACHE ] = $wpcpm_card_missing_course_cache;
$GLOBALS['wpcpm_card_structure_calls']                              = array();
$GLOBALS['wpcpm_card_resolve_calls']                                = array();
$wpcpm_card_nothing_started_panel                                   = WPCPM_Learn_Progress::panel( $wpcpm_card_student );

wpcpm_card_check( 'nothing-started panel explains an omitted override course', false !== strpos( $wpcpm_card_nothing_started_panel, 'This course is not part of your track on Learn.' ), true );
wpcpm_card_check( 'nothing-started panel resolves the omitted override course title', false !== strpos( $wpcpm_card_nothing_started_panel, '<h5 id="wpcpm-learn-course-123456">Foundation course</h5>' ), true );
wpcpm_card_check( 'nothing-started panel reads structure only for a returned course', $GLOBALS['wpcpm_card_structure_calls'], array( 297853 ) );
wpcpm_card_check(
	'nothing-started panel resolves returned and omitted course titles',
	$GLOBALS['wpcpm_card_resolve_calls'],
	array(
		'https://learn.wordpress.org/course/developer-track/',
		'https://learn.wordpress.org/course/foundation-course/',
	)
);

$GLOBALS['wpcpm_card_current_user_id'] = 7;
$GLOBALS['wpcpm_card_can_manage']      = true;
$GLOBALS['wpcpm_card_structure_calls'] = array();
$GLOBALS['wpcpm_card_resolve_calls']   = array();
$wpcpm_card_nothing_started_manager    = WPCPM_Learn_Progress::panel( $wpcpm_card_student );

wpcpm_card_check( 'Administrator sees an omitted course while nothing is started', false !== strpos( $wpcpm_card_nothing_started_manager, 'This course is not part of your track on Learn.' ), true );
wpcpm_card_check( 'Administrator nothing-started view makes no structure read', $GLOBALS['wpcpm_card_structure_calls'], array() );
wpcpm_card_check( 'Administrator nothing-started view makes no title read', $GLOBALS['wpcpm_card_resolve_calls'], array() );

$GLOBALS['wpcpm_card_settings']['learn_courses'] = '297853';
$GLOBALS['wpcpm_card_current_user_id']           = 42;
$GLOBALS['wpcpm_card_can_manage']                = false;
unset( WPCPM_Program::$course_ids['Foundation course'], WPCPM_Program::$course_urls['Foundation course'] );

$wpcpm_card_stale_cache                                               = $wpcpm_card_fresh_cache;
$wpcpm_card_stale_cache['fetched_at']                                 = time() - ( 7 * 3600 );
$GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_CACHE ]   = $wpcpm_card_stale_cache;
$GLOBALS['wpcpm_card_refresh_calls']                                  = array();
$wpcpm_card_stale_owner_panel                                         = WPCPM_Learn_Progress::panel( $wpcpm_card_student );

wpcpm_card_check( 'a stale owner cache refreshes exactly once', $GLOBALS['wpcpm_card_refresh_calls'], array( array( 42, false ) ) );
wpcpm_card_check( 'a stale owner cache still renders stored progress', false !== strpos( $wpcpm_card_stale_owner_panel, 'class="wpcpm-learn__percent">50%</p>' ), true );

$GLOBALS['wpcpm_card_current_user_id'] = 7;
$GLOBALS['wpcpm_card_can_manage']      = true;
$GLOBALS['wpcpm_card_refresh_calls']   = array();
$GLOBALS['wpcpm_card_structure_calls'] = array();
$GLOBALS['wpcpm_card_resolve_calls']   = array();
$GLOBALS['wpcpm_card_transients']['wpcpm_learn_structure_297853'] = $wpcpm_card_three_modules;
$GLOBALS['wpcpm_card_transients']['wpcpm_learn_course_developer-track'] = array(
	'id'    => 297853,
	'title' => 'Developer Track',
);
$wpcpm_card_stale_manager_panel        = WPCPM_Learn_Progress::panel( $wpcpm_card_student );

wpcpm_card_check( 'an Administrator viewing stale progress triggers no refresh', $GLOBALS['wpcpm_card_refresh_calls'], array() );
wpcpm_card_check( 'an Administrator viewing another student triggers no structure read', $GLOBALS['wpcpm_card_structure_calls'], array() );
wpcpm_card_check( 'an Administrator viewing another student triggers no title read', $GLOBALS['wpcpm_card_resolve_calls'], array() );
wpcpm_card_check( 'an Administrator sees module and course titles already in the daily cache', false !== strpos( $wpcpm_card_stale_manager_panel, '<h5 id="wpcpm-learn-course-297853">Developer Track</h5>' ) && false !== strpos( $wpcpm_card_stale_manager_panel, '<h6>Orientation</h6>' ), true );
wpcpm_card_check( 'an Administrator sees the changed known username warning', false !== strpos( $wpcpm_card_stale_manager_panel, esc_html( "This Student Report Card's username (@new-known-name) no longer matches the Learn account it was connected with (@verified-name). The connection is kept." ) ), true );
wpcpm_card_check( 'the identity warning keeps the token unchanged', $GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_TOKEN ], 'sealed-token' );
wpcpm_card_check( 'the identity warning keeps the cache unchanged', $GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_CACHE ], $wpcpm_card_stale_cache );
wpcpm_card_check( 'the identity warning keeps the panel state', false !== strpos( $wpcpm_card_stale_manager_panel, 'data-state="in_progress"' ), true );
wpcpm_card_check( 'an Administrator may see the stored progress picture', false !== strpos( $wpcpm_card_stale_manager_panel, 'class="wpcpm-learn__percent">50%</p>' ), true );
wpcpm_card_check( 'an Administrator viewing connected progress sees withdrawal controls', false !== strpos( $wpcpm_card_stale_manager_panel, 'wpcpm-learn__withdraw' ), true );

$GLOBALS['wpcpm_card_current_user_id'] = 42;
$GLOBALS['wpcpm_card_can_manage']      = false;
unset( $GLOBALS['wpcpm_card_meta'][42][ WPCPM_Learn_Progress::META_CACHE ] );
$GLOBALS['wpcpm_card_refresh_calls'] = array();
$wpcpm_card_missing_cache_panel      = WPCPM_Learn_Progress::panel( $wpcpm_card_student );

wpcpm_card_check( 'an owner without cache requests one refresh', $GLOBALS['wpcpm_card_refresh_calls'], array( array( 42, false ) ) );
wpcpm_card_check( 'an unavailable panel without cache has no percentage', 0, preg_match( '/\d+%/', $wpcpm_card_missing_cache_panel ) );

$wpcpm_card_mentor_cache = wpcpm_card_cached_fixture( 'learn-progress-in-progress.json' );
$GLOBALS['wpcpm_card_meta'][51] = array(
	WPCPM_Learn_Progress::META_TOKEN => 'sealed-token',
	WPCPM_Learn_Progress::META_CACHE => $wpcpm_card_mentor_cache,
);
$GLOBALS['wpcpm_card_meta'][52] = array();
$GLOBALS['wpcpm_card_meta'][53] = array(
	WPCPM_Learn_Progress::META_WITHDRAWN_AT => gmmktime( 9, 0, 0, 11, 4, 2026 ),
);
$GLOBALS['wpcpm_card_meta'][54] = array(
	WPCPM_Learn_Progress::META_TOKEN => 'sealed-token',
);

wpcpm_card_check( 'U-D11 UI-10 mentor line summarizes connected progress', WPCPM_Learn_Progress_Mentor::line( 51 ), 'Learn: 50% of the track course, 4 of 8 lessons' );
wpcpm_card_check( 'U-D11 UI-10 mentor line names a missing connection', WPCPM_Learn_Progress_Mentor::line( 52 ), 'Learn: not connected' );
wpcpm_card_check( 'U-D11 UI-10 mentor line names a withdrawn connection', WPCPM_Learn_Progress_Mentor::line( 53 ), 'Learn: connection withdrawn' );
wpcpm_card_check( 'U-D11 UI-10 mentor line names unavailable results', WPCPM_Learn_Progress_Mentor::line( 54 ), 'Learn: no results yet' );

if ( 0 !== $wpcpm_card_failures ) {
	echo "\n{$wpcpm_card_failures} FAILED ({$wpcpm_card_checks} checks)\n";
	exit( 1 );
}

echo "\nALL PASS ({$wpcpm_card_checks} checks)\n";
