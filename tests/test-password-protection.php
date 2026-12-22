<?php
/**
 * A password-protected reference shows nothing but its title until the password is entered.
 *
 * ACF's get_field() does not know post passwords, so every template, the shortcode
 * in its three layouts and the redirect to reference_url used all fields of a
 * protected reference, and its image was shown too. This file renders the
 * real templates against a small model of WordPress and ACF: hooks that run, a
 * password cookie, and get_field() with ACF's short-circuit filter and its
 * value store (acf-value-functions.php, acf_get_value() and acf_format_value()).
 *
 * Red against 1.2.5 in every mode but WP-CLI, where only the check of the main
 * file fails: there was no protection at all.
 *
 * One process per mode, because WP_DEBUG, WP_CLI and XMLRPC_REQUEST are constants: the plugin's
 * templates, the debug templates, a theme that overrides templates with older
 * copies, a theme with its own markup, WP-CLI and XML-RPC.
 *
 * Run with:
 *     php tests/test-password-protection.php
 *
 * @package JPKCom_ACF_References
 * @since 1.3.0
 */

declare(strict_types=1);

$mode = $argv[1] ?? '';

if ( $mode === '' ) {
	$failed = 0;
	foreach ( [ 'plugin', 'debug', 'theme', 'markup', 'cli', 'xmlrpc' ] as $child ) {
		echo "\n=== {$child} ===\n";
		passthru( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' ' . $child, $code );
		$failed += $code === 0 ? 0 : 1;
	}
	echo $failed === 0 ? "\npassword protection: all modes passed\n" : "\npassword protection: {$failed} mode(s) FAILED\n";
	exit( $failed === 0 ? 0 : 1 );
}

$root = dirname( __DIR__ );

define( 'ABSPATH', $root . '/' );
define( 'WP_DEBUG', $mode === 'debug' );

if ( $mode === 'cli' ) {
	define( 'WP_CLI', true );
}
if ( $mode === 'xmlrpc' ) {
	define( 'XMLRPC_REQUEST', true );
}
define( 'JPKCOM_ACFREFERENCES_PLUGIN_PATH', $root . '/' );
define( 'WPMU_PLUGIN_DIR', $root . '/tests/fixtures/none' );

$pass = 0;
$fail = 0;

function chk( string $label, bool $ok, string $why = '' ): void {
	global $pass, $fail;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? '  PASS  ' : '  FAIL  ' ) . $label . "\n" . ( $ok || $why === '' ? '' : "        {$why}\n" );
}

// --- Hooks -----------------------------------------------------------------

$GLOBALS['hooks'] = [];
$GLOBALS['stack'] = [];
$GLOBALS['filtered'] = [];

function add_filter( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	$GLOBALS['hooks'][ $hook ][ $priority ][] = [ $cb, $args ];
	return true;
}
function add_action( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	return add_filter( $hook, $cb, $priority, $args );
}
function apply_filters( string $hook, mixed $value, mixed ...$more ): mixed {
	$GLOBALS['stack'][]           = $hook;
	$GLOBALS['filtered'][ $hook ] = ( $GLOBALS['filtered'][ $hook ] ?? 0 ) + 1;
	$callbacks          = $GLOBALS['hooks'][ $hook ] ?? [];
	ksort( $callbacks );
	try {
		foreach ( $callbacks as $group ) {
			foreach ( $group as [ $cb, $args ] ) {
				$value = $cb( ...array_slice( [ $value, ...$more ], 0, $args ) );
			}
		}
	} finally {
		array_pop( $GLOBALS['stack'] );
	}
	return $value;
}
function do_action( string $hook ): void {
	apply_filters( $hook, '' );
}
function did_filter( string $hook ): int {
	return $GLOBALS['filtered'][ $hook ] ?? 0;
}
function doing_filter( ?string $hook = null ): bool {
	return in_array( $hook, $GLOBALS['stack'], true );
}
function doing_action( ?string $hook = null ): bool {
	return doing_filter( $hook );
}

// --- Posts, request, password ------------------------------------------------

class WP_Post {
	public string $post_status  = 'publish';
	public string $post_content = '';
	public function __construct( public int $ID, public string $post_type, public string $post_title, public string $post_password = '' ) {}
}
class WP_Term {
	public int $term_id        = 4711;
	public string $description = '';
	public function __construct( public string $name ) {}
}

$GLOBALS['posts'] = [
	1 => new WP_Post( 1, 'reference', 'Open reference' ),
	2 => new WP_Post( 2, 'reference', 'Locked reference', 'right' ),
	3 => new WP_Post( 3, 'reference_customer', 'SECRET-customer' ),
	4 => new WP_Post( 4, 'reference_location', 'SECRET-location' ),
	5 => new WP_Post( 5, 'reference_customer', 'Locked customer', 'right' ),
	6 => new WP_Post( 6, 'page', 'Locked page', 'right' ),
	7 => new WP_Post( 7, 'reference_location', 'Locked location', 'right' ),
	8 => new WP_Post( 8, 'revision', 'Locked reference' ), // Of reference 2. Core copies no password to a revision.
	9 => new WP_Post( 9, 'revision', 'Open reference' ),   // Of reference 1.
	10 => new WP_Post( 10, 'reference_customer', 'Other customer', 'other' ),
	11 => new WP_Post( 11, 'reference_location', 'Other location', 'other' ),
];

$GLOBALS['post']    = null;
$GLOBALS['loop']    = [];
$GLOBALS['cookie']  = '';   // The password this visitor has entered.
$GLOBALS['request'] = [ 'admin' => false, 'ajax' => false, 'rest' => false, 'cron' => false, 'editor' => false, 'single' => 0 ];

function get_post( mixed $post = null ): ?WP_Post {
	if ( $post instanceof WP_Post ) {
		return $post;
	}
	return $post === null || $post === 0 ? $GLOBALS['post'] : ( $GLOBALS['posts'][ (int) $post ] ?? null );
}
function post_password_required( mixed $post = null ): bool {
	$post = get_post( $post );
	return $post !== null && $post->post_password !== '' && $post->post_password !== $GLOBALS['cookie'];
}
function wp_is_post_revision( int $post_id ): int|false {
	return [ 8 => 2, 9 => 1 ][ $post_id ] ?? false;
}
function get_the_password_form( mixed $post = 0 ): string {
	return apply_filters( 'the_password_form', '<form class="post-password-form"><input name="post_password"></form>', get_post( $post ), '' );
}
function the_post(): void {
	$GLOBALS['post'] = array_shift( $GLOBALS['loop'] );
}
function have_posts(): bool {
	return $GLOBALS['loop'] !== [];
}
function setup_postdata( mixed $post ): bool {
	return true;
}
function get_the_ID(): int|false {
	return $GLOBALS['post']->ID ?? false;
}
function the_ID(): void {
	echo get_the_ID();
}
function get_post_type( mixed $post = null ): string|false {
	return get_post( $post )->post_type ?? false;
}
// As in core: the prefix stays after the password was entered, only wp-admin has none.
function get_the_title( mixed $post = 0 ): string {
	$post = get_post( $post );
	return ( $post !== null && $post->post_password !== '' && ! is_admin() ? 'Protected: ' : '' ) . ( $post->post_title ?? '' );
}
function the_title( string $before = '', string $after = '' ): void {
	echo $before . get_the_title() . $after;
}
function the_content(): void {
	echo post_password_required() ? get_the_password_form() : 'SECRET-content';
}
// Every post has image 99. In core the template functions, REST and oEmbed all ask here.
function get_post_thumbnail_id( mixed $post = null ): int|false {
	$post = get_post( $post );
	return $post === null ? false : (int) apply_filters( 'post_thumbnail_id', 99, $post );
}
function has_post_thumbnail( mixed $post = null ): bool {
	return (bool) get_post_thumbnail_id( $post );
}
function the_post_thumbnail( mixed $size = '', mixed $attr = '' ): void {
	echo has_post_thumbnail() ? '<img src="SECRET-image.jpg">' : '';
}
function is_admin(): bool {
	return $GLOBALS['request']['admin'] || $GLOBALS['request']['ajax'];
}
function wp_doing_ajax(): bool {
	return $GLOBALS['request']['ajax'];
}
function wp_doing_cron(): bool {
	return $GLOBALS['request']['cron'];
}
function wp_is_serving_rest_request(): bool {
	return $GLOBALS['request']['rest'];
}
function current_user_can( string $capability, mixed ...$args ): bool {
	return $capability === 'edit_post' && $GLOBALS['request']['editor'];
}
function is_singular( mixed $types = '' ): bool {
	$id = $GLOBALS['request']['single'];
	return $id > 0 && ( $types === '' || in_array( get_post_type( $id ), (array) $types, true ) );
}
function is_post_type_archive( mixed $types = '' ): bool {
	return false;
}
function get_queried_object_id(): int {
	return $GLOBALS['request']['single'];
}

// --- ACF ---------------------------------------------------------------------

$fields = [
	'reference_short_description' => 'SECRET-summary',
	'reference_type'              => [ new WP_Term( 'SECRET-type' ) ],
	'reference_filter_1'          => [ new WP_Term( 'SECRET-filter' ) ],
	'reference_customer'          => [ $GLOBALS['posts'][3] ],
	'reference_location'          => [ $GLOBALS['posts'][4] ],
	'reference_image_gallery'     => [ [ 'ID' => 50, 'alt' => 'SECRET-gallery', 'title' => '' ] ],
	'reference_year'              => 'SECRET-year',
	'reference_featured'          => true,
	'reference_expiry_date'       => '2099-01-01',
	'reference_url'               => [ 'url' => 'https://SECRET-target.example/' ],
];
$GLOBALS['meta']  = [
	1 => $fields,
	2 => $fields,
	3 => [ 'reference_customer_url' => [ 'url' => 'https://SECRET-customer.example/' ] ],
	5 => [ 'reference_customer_url' => [ 'url' => 'https://SECRET-customer.example/' ] ],
	6 => [ 'other' => 'other plugin' ],
	7 => [ 'reference_location_street' => 'SECRET-street' ],
	8 => $fields,
	9 => $fields,
	10 => [ 'reference_customer_url' => [ 'url' => 'https://SECRET-customer.example/' ] ],
	11 => [ 'reference_location_street' => 'SECRET-street' ],
];
$GLOBALS['store'] = [];

function get_field( string $name, mixed $post_id = false, bool $format = true ): mixed {
	$post_id = $post_id === false ? get_the_ID() : $post_id;
	$field   = get_field_object( $name );

	$value = apply_filters( 'acf/pre_load_value', null, $post_id, $field );
	$value = $value ?? $GLOBALS['meta'][ acf_decode_post_id( $post_id )['id'] ][ $name ] ?? null;

	if ( ! $format ) {
		return $value;
	}

	$check = apply_filters( 'acf/pre_format_value', null, $value, $post_id, $field, false );
	if ( $check !== null ) {
		return $check;
	}
	return $GLOBALS['store'][ "{$post_id}:{$name}" ] ??= $value;
}
function acf_decode_post_id( mixed $post_id ): array {
	if ( is_numeric( $post_id ) ) {
		return [ 'type' => 'post', 'id' => $post_id ];
	}
	return preg_match( '/^(post|term)_(\d+)$/', (string) $post_id, $m ) ? [ 'type' => $m[1], 'id' => (int) $m[2] ] : [ 'type' => 'option', 'id' => $post_id ];
}
function get_fields( int $post_id ): array|false {
	$out = [];
	foreach ( array_keys( $GLOBALS['meta'][ $post_id ] ?? [] ) as $name ) {
		$out[ $name ] = get_field( $name, $post_id );
	}
	return $out ?: false;
}
function get_field_object( string $name ): array {
	$types = [
		'reference_customer'           => 'post_object',
		'reference_location'          => 'post_object',
		'reference_type'        => 'taxonomy',
		'reference_filter_1'    => 'taxonomy',
		'reference_image_gallery' => 'gallery',
		'reference_url'         => 'link',
		'reference_customer_url' => 'link',
		'reference_featured'    => 'true_false',
	];
	return [ 'name' => $name, 'label' => $name, 'type' => $types[ $name ] ?? 'text', 'key' => 'field_' . $name ];
}
function have_rows( string $name ): bool {
	return false;
}

// --- The rest of WordPress the templates touch ---------------------------------

foreach ( [ 'esc_html', 'esc_attr', 'esc_url', 'wp_kses_post', '__', 'esc_html__', 'esc_attr__', 'do_shortcode', 'wp_strip_all_tags' ] as $name ) {
	eval( "function {$name}( mixed \$text, string \$domain = '' ): string { return (string) \$text; }" );
}
foreach ( [ 'get_header', 'get_footer', 'jpkcom_acf_references_breadcrumb', 'jpkcom_acf_references_pagination', 'wp_reset_postdata', 'the_permalink', 'post_class', 'edit_post_link' ] as $name ) {
	eval( "function {$name}( mixed ...\$args ): void {}" );
}
function esc_html_e( string $text, string $domain = '' ): void {
	echo $text;
}
function get_stylesheet_directory(): string {
	return __DIR__ . match ( $GLOBALS['mode'] ) {
		'theme'  => '/fixtures/theme',
		'markup' => '/fixtures/markup',
		default  => '/fixtures/none',
	};
}
function get_template_directory(): string {
	return __DIR__ . '/fixtures/none';
}
function trailingslashit( string $path ): string {
	return rtrim( $path, '/' ) . '/';
}
function current_time( string $type ): string {
	return in_array( $type, [ 'timestamp', 'U' ], true ) ? '1768435200' : '2026-01-15';
}
function absint( mixed $value ): int {
	return abs( (int) $value );
}
function get_previous_post(): string {
	return '';
}
function get_next_post(): string {
	return '';
}
function get_bloginfo( string $show = '' ): string {
	return 'Site';
}
function get_the_date( string $format = '', mixed $post = null ): string|int {
	return $format === 'U' ? 1767225600 : '2026-01-01';
}
function get_permalink( mixed $post = 0 ): string {
	return 'https://site.example/?p=' . ( get_post( $post )->ID ?? 0 );
}
function get_post_type_archive_link( string $type ): string {
	return 'https://site.example/references/';
}
function home_url( string $path = '' ): string {
	return 'https://site.example' . $path;
}
function get_term( mixed $id ): null {
	return null;
}
function get_term_by( string $by, mixed $value, string $taxonomy ): false {
	return false;
}
function wp_get_attachment_image_url( int $id, string $size ): string {
	return 'https://site.example/SECRET-gallery.jpg';
}
function get_the_post_thumbnail( mixed $post = null, mixed $size = '', mixed $attr = '' ): string {
	return has_post_thumbnail( $post ) ? '<img src="SECRET-image.jpg">' : '';
}
function get_option( string $name, mixed $default = false ): mixed {
	return $default;
}
function sanitize_text_field( string $text ): string {
	return $text;
}
function is_wp_error( mixed $thing ): bool {
	return false;
}
function get_the_content( mixed ...$args ): string {
	return '';
}
function wp_json_encode( mixed $data, int $flags = 0 ): string|false {
	return json_encode( $data, $flags );
}
function shortcode_atts( array $defaults, array $atts, string $tag = '' ): array {
	return array_merge( $defaults, $atts );
}
$GLOBALS['shortcodes'] = [];
function add_shortcode( string $tag, callable $cb ): void {
	$GLOBALS['shortcodes'][ $tag ] = $cb;
}
class WP_Query {
	public array $posts;
	public function __construct( array $args = [] ) {
		$this->posts = [ $GLOBALS['posts'][1], $GLOBALS['posts'][2] ];
	}
	public function have_posts(): bool {
		return true;
	}
}
class Redirected extends Exception {}
function wp_redirect( string $url, int $status = 302 ): never {
	throw new Redirected( $url );
}
function wp_safe_redirect( string $url, int $status = 302 ): never {
	throw new Redirected( $url );
}

// --- Load the plugin files ------------------------------------------------------

foreach ( [ 'password-protection', 'public-view', 'helpers', 'redirects', 'template-loader', 'references-data', 'shortcodes' ] as $file ) {
	if ( is_file( "{$root}/includes/{$file}.php" ) ) {
		require_once "{$root}/includes/{$file}.php";
	}
}
do_action( 'init' );

// --- Helpers of this file ---------------------------------------------------------

/** Start a new request: no hook counted, no value stored, no password entered. */
function request( array $flags = [], string $password = '' ): void {
	$GLOBALS['request'] = $flags + [ 'admin' => false, 'ajax' => false, 'rest' => false, 'cron' => false, 'editor' => false, 'single' => 0 ];
	$GLOBALS['filtered'] = [];
	$GLOBALS['store']   = [];
	$GLOBALS['cookie']  = $password;
	$GLOBALS['post']    = null;
}

/** Render a template the way WordPress does: redirects first, then the template. */
function page( string $template, array $ids, string $password = '', array $flags = [] ): string {
	request( $flags + [ 'single' => str_starts_with( $template, 'single' ) ? $ids[0] : 0 ], $password );
	$GLOBALS['loop'] = array_map( static fn( int $id ): WP_Post => $GLOBALS['posts'][ $id ], $ids );
	$GLOBALS['post'] = $GLOBALS['loop'][0];

	$target                                   = $GLOBALS['meta'];
	$GLOBALS['meta'][ $ids[0] ]['reference_url'] = null; // The redirect has its own checks below.
	do_action( 'template_redirect' );
	$GLOBALS['meta'] = $target;

	ob_start();
	include jpkcom_acf_references_locate_template( template_name: $template );
	do_action( 'wp_footer' );
	return (string) ob_get_clean();
}

/** Everything in the output that a visitor without the password must not see. */
function leaks( string $html ): string {
	preg_match_all( '/SECRET-[\w]+|4711|item-featured|sticky-badge|2099-01-01/', $html, $m );
	return implode( ', ', array_unique( $m[0] ) );
}

if ( $mode === 'cli' ) {
	request();
	chk( 'WP-CLI reads the fields of a locked reference', get_field( 'reference_short_description', 2 ) === 'SECRET-summary' );
	chk(
		'the main file loads the protection without the override lookup',
		str_contains( (string) file_get_contents( "{$root}/jpkcom-acf-references.php" ), "require_once JPKCOM_ACFREFERENCES_PLUGIN_PATH . 'includes/password-protection.php';" )
	);
	printf( "\n  %d passed, %d failed\n", $pass, $fail );
	exit( $fail > 0 ? 1 : 0 );
}

if ( $mode === 'xmlrpc' ) {
	request( [ 'editor' => true ] );
	chk(
		'XML-RPC: someone who can edit the reference reads the fields and the image',
		get_field( 'reference_short_description', 2 ) === 'SECRET-summary' && get_post_thumbnail_id( 2 ) === 99,
		'A client that reads no image and saves the reference deletes the stored one.'
	);
	request();
	chk( 'XML-RPC: anyone else does not', ! get_field( 'reference_short_description', 2 ) && get_post_thumbnail_id( 2 ) === 0 );
	printf( "\n  %d passed, %d failed\n", $pass, $fail );
	exit( $fail > 0 ? 1 : 0 );
}

// --- Single page --------------------------------------------------------------------

echo "\nSingle page\n";

$html = page( 'single-reference.php', [ 2 ] );
chk( 'a locked reference shows no field, no image and no content', leaks( $html ) === '', 'shown: ' . leaks( $html ) );
chk( 'a locked reference shows the password form exactly once', substr_count( $html, 'name="post_password"' ) === 1, 'forms: ' . substr_count( $html, 'name="post_password"' ) );
$html = page( 'single-reference.php', [ 2 ] );
chk( 'the next request shows the form again', substr_count( $html, 'name="post_password"' ) === 1 );
if ( $mode !== 'theme' ) {
	chk( 'the title stays, as WordPress itself shows it', str_contains( $html, 'Locked reference' ) );
}

if ( $mode === 'theme' ) {
	chk( 'the partials leave no empty label behind', ! str_contains( $html, 'class="lead"' ) );
}

$html = page( 'single-reference.php', [ 2 ], 'wrong' );
chk( 'a wrong password shows nothing either', leaks( $html ) === '', 'shown: ' . leaks( $html ) );

$html = page( 'single-reference.php', [ 2 ], '', [ 'editor' => true ] );
chk( 'on the front end an editor needs the password too, as for post content', leaks( $html ) === '', 'shown: ' . leaks( $html ) );

$open     = page( 'single-reference.php', [ 1 ] );
$unlocked = page( 'single-reference.php', [ 2 ], 'right' );
chk( 'an open reference shows its fields and no form', str_contains( $open, 'SECRET-summary' ) && ! str_contains( $open, 'post_password' ) );
if ( $mode !== 'markup' ) { // That theme prints no image.
	chk( 'an open reference shows its image', str_contains( $open, 'SECRET-image' ) );
	chk( 'an open reference shows its content', str_contains( $open, 'SECRET-content' ) );
}
chk(
	'the right password shows exactly what an open reference shows',
	str_replace( [ 'Protected: Locked reference', 'reference-2"' ], [ 'Open reference', 'reference-1"' ], $unlocked ) === $open
);

// --- Customers and locations with a password of their own ---------------------------------

// WordPress keeps one password per visitor. So a customer or location with another
// password than its reference is never shown together with the reference, and an open reference has
// no form for it. README.md tells site owners to use the same password.
// A single reference prints the names of its customers and locations only.
if ( $mode === 'plugin' || $mode === 'theme' ) { // The other two modes print no partials.
	echo "\nReference and customer or location, each with its own password\n";

	$saved = $GLOBALS['meta'];
	$cases = [
		// label => [ reference, customer, location, password entered, forms ]
		'open reference, same-password records, nothing entered'  => [ 1, 5, 7, '', 0 ],
		'locked reference, same password, nothing entered'        => [ 2, 5, 7, '', 1 ],
		'locked reference, same password, entered'                => [ 2, 5, 7, 'right', 0 ],
		"locked reference, other password, reference's entered"   => [ 2, 10, 11, 'right', 0 ],
		"locked reference, other password, customer's entered"    => [ 2, 10, 11, 'other', 1 ],
	];
	foreach ( $cases as $label => [ $reference, $customer, $location, $password, $forms ] ) {
		$GLOBALS['meta'][ $reference ]['reference_customer'] = [ $GLOBALS['posts'][ $customer ] ];
		$GLOBALS['meta'][ $reference ]['reference_location'] = [ $GLOBALS['posts'][ $location ] ];

		$html = page( 'single-reference.php', [ $reference ], $password );
		chk( "{$label}: {$forms} form(s)", substr_count( $html, 'name="post_password"' ) === $forms );
		chk( "{$label}: names only together with the reference", str_contains( $html, $GLOBALS['posts'][ $customer ]->post_title ) === ( $forms === 0 ) );

		$GLOBALS['meta'] = $saved;
	}
}

// --- Archive ---------------------------------------------------------------------------

echo "\nArchive\n";

$html = page( 'archive-reference.php', [ 2 ] );
chk( 'a locked reference is listed with its title only', leaks( $html ) === '' && str_contains( $html, 'Locked reference' ), 'shown: ' . leaks( $html ) );
chk( 'the archive shows no password form', ! str_contains( $html, 'post_password' ) );
$html = page( 'archive-reference.php', [ 2, 1 ] );
chk( 'an open reference next to it keeps its fields', str_contains( $html, 'SECRET-summary' ) );
if ( $mode === 'plugin' ) {
	chk( 'and the locked one leaves no empty paragraph', substr_count( $html, 'class="card-text"' ) === 1 );
}
$html = page( 'archive-reference.php', [ 2 ], 'right' );
chk( 'the right password shows the fields in the archive', str_contains( $html, 'SECRET-summary' ) );

// --- Shortcode ----------------------------------------------------------------------------

echo "\nShortcode\n";

$list = $GLOBALS['shortcodes']['jpkcom_acf_references_list'];

foreach ( [ 'list', 'cards', 'images' ] as $layout ) {
	foreach ( [ 'a page' => [], 'a REST response' => [ 'rest' => true ], 'an AJAX response' => [ 'ajax' => true ] ] as $where => $flags ) {
		request( $flags );
		if ( $flags === [] ) {
			do_action( 'template_redirect' );
		}
		$html = $list( [ 'layout' => $layout ] );
		$cut  = strpos( $html, 'Locked reference' );
		// The open reference stands before the locked one; the ID starts its entry.
		$start  = $mode === 'theme' ? $cut : (int) strpos( $html, 'id="post-2"' );
		$second = substr( $html, $start );
		chk( "{$layout} in {$where}: the locked reference has its title only", $cut !== false && $start > 0 && leaks( $second ) === '', 'shown: ' . leaks( $second ) );
		chk( "{$layout} in {$where}: the open reference keeps its fields", str_contains( substr( $html, 0, $start ), $layout === 'images' && $mode !== 'theme' ? 'SECRET-image' : 'SECRET-customer' ) );
	}
}

// --- Data layer, helpers -----------------------------------------------------------------

echo "\nData layer and field helper\n";

request();
chk( 'the data layer of the abilities answers nothing for a locked reference', jpkcom_acf_references_get_reference_data( post_id: 2, full: true ) === [] );

request();
$GLOBALS['post'] = $GLOBALS['posts'][2];
ob_start();
jpkcom_render_acf_fields();
chk( 'jpkcom_render_acf_fields() prints nothing for a locked reference', ob_get_clean() === '' );

// --- Redirect to reference_url -------------------------------------------------------------------------

if ( $mode !== 'debug' ) { // With WP_DEBUG the plugin never redirects to reference_url.
	echo "\nRedirect\n";

	$redirect = static function ( int $id, string $password = '' ): string {
		request( [ 'single' => $id ], $password );
		$GLOBALS['post'] = $GLOBALS['posts'][ $id ];
		try {
			do_action( 'template_redirect' );
		} catch ( Redirected $e ) {
			return $e->getMessage();
		}
		return '';
	};

	chk( 'a locked reference does not redirect to its external address', $redirect( 2 ) === '', $redirect( 2 ) );
	chk( 'the right password redirects', $redirect( 2, 'right' ) === 'https://SECRET-target.example/' );
	chk( 'an open reference redirects', $redirect( 1 ) === 'https://SECRET-target.example/' );

	$GLOBALS['meta'][2]['reference_expiry_date'] = '2020-01-01';
	chk( 'an expired locked reference still goes to the archive', $redirect( 2 ) === 'https://site.example/references/' );
	$GLOBALS['meta'][2]['reference_expiry_date'] = '2099-01-01';
}

// --- Reading a field directly ------------------------------------------------------------------------

echo "\nDirect field access\n";

request();
$GLOBALS['store']['2:reference_short_description'] = 'SECRET-summary';
chk( 'a value ACF stored earlier in the request does not come back', ! get_field( 'reference_short_description', 2 ) );
chk( 'the ID form "post_2" is hidden too', ! get_field( 'reference_short_description', 'post_2' ) );
chk( 'a revision of a locked reference is hidden too', ! get_field( 'reference_short_description', 8 ) );
chk( 'a revision of an open reference is not', get_field( 'reference_short_description', 9 ) === 'SECRET-summary' );
chk( 'a locked customer hides its fields', ! get_field( 'reference_customer_url', 5 ) );
chk( 'a locked location hides its fields', ! get_field( 'reference_location_street', 7 ) );
chk( 'fields of other post types are left alone', get_field( 'other', 6 ) === 'other plugin' );
chk( 'a term with the ID of a locked reference is left alone', apply_filters( 'acf/pre_format_value', null, 'x', 'term_2', [ 'name' => 'x', 'type' => 'text' ] ) === null );
chk( 'an options page is left alone', apply_filters( 'acf/pre_format_value', null, 'x', 'options', [ 'name' => 'x', 'type' => 'text' ] ) === null );
chk( 'a hidden list field is an empty list, so array functions keep working', get_field( 'reference_type', 2 ) === [] );
chk( 'a hidden text field is an empty string', get_field( 'reference_short_description', 2 ) === '' );
chk( 'a hidden switch is off', get_field( 'reference_featured', 2 ) === false );

// The stored value is what ACF reads while it saves: the old rows in add_row(),
// the other side of a two-way relation, the inputs of acf_form(). Hidden there,
// the next save would delete it.
chk(
	'the unformatted value stays readable, because ACF writes it back',
	get_field( 'reference_short_description', 2, false ) === 'SECRET-summary',
	'Hiding it loses data: add_row(), acf_form() and two-way relations save what they read.'
);

request();
chk( 'the image of a locked reference is hidden, by ID and by object', get_post_thumbnail_id( 2 ) === 0 && get_post_thumbnail_id( $GLOBALS['posts'][2] ) === 0 );
chk( 'so is the image of a locked customer', get_post_thumbnail_id( 5 ) === 0 );
chk( 'an open reference and other post types keep their image', get_post_thumbnail_id( 1 ) === 99 && get_post_thumbnail_id( 6 ) === 99 );
chk( 'a filter call without a post changes nothing', apply_filters( 'post_thumbnail_id', 99 ) === 99 && apply_filters( 'post_thumbnail_id', false, null ) === false );
request( [], 'right' );
chk( 'the right password shows the image', get_post_thumbnail_id( 2 ) === 99 );

$read = static fn(): mixed => get_field( 'reference_short_description', 2 );

foreach ( [ 'admin' => 'wp-admin', 'ajax' => 'AJAX', 'rest' => 'REST' ] as $flag => $where ) {
	request( [ $flag => true, 'editor' => true ] );
	chk( "{$where}: someone who can edit the reference reads the fields and the image", $read() === 'SECRET-summary' && get_post_thumbnail_id( 2 ) === 99 );
	request( [ $flag => true ] );
	chk( "{$where}: anyone else does not", ! $read() && get_post_thumbnail_id( 2 ) === 0 );
}
request( [ 'cron' => true ] );
chk( 'cron reads the fields', $read() === 'SECRET-summary' );

printf( "\n  %d passed, %d failed\n", $pass, $fail );
exit( $fail > 0 ? 1 : 0 );
