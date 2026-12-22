<?php
/**
 * The list shortcode: nested lists, the ID of a list and its filter buttons.
 *
 * Renders the real shortcode with the real templates.
 *
 * Red against 1.2.5: a cards list in the short description of a reference printed
 * the same card without end until PHP ran out of memory (here: the test gives up
 * after a few levels), the ID of a list was a new one on every request, so the
 * filter in the address bar was lost on reload, and the menu named a button ID
 * that did not exist.
 *
 * Run with:
 *     php tests/test-list-shortcode.php
 *
 * @package JPKCom_ACF_References
 * @since 1.3.0
 */

declare(strict_types=1);

$root = dirname( __DIR__ );

define( 'ABSPATH', $root . '/' );
define( 'WP_DEBUG', false );
define( 'JPKCOM_ACFREFERENCES_PLUGIN_PATH', $root . '/' );
define( 'WPMU_PLUGIN_DIR', __DIR__ . '/fixtures/none' );

$pass = 0;
$fail = 0;

function chk( string $label, mixed $got, mixed $want ): void {
	global $pass, $fail;
	$ok = $got === $want;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? '  PASS  ' : '  FAIL  ' ) . $label . "\n";
	if ( ! $ok ) {
		echo '        got  ' . json_encode( $got ) . "\n        want " . json_encode( $want ) . "\n";
	}
}

class WP_Post {
	public string $post_type     = 'reference';
	public string $post_status   = 'publish';
	public string $post_password = '';
	public function __construct( public int $ID, public string $post_title ) {}
}
class WP_Query {
	public array $posts;
	public function __construct( array $args = [] ) {
		$this->posts = [ new WP_Post( 1, 'Reference' ) ];
	}
	public function have_posts(): bool {
		return true;
	}
}
class TooDeep extends Exception {}

$GLOBALS['shortcodes']  = [];
$GLOBALS['description'] = null;
$GLOBALS['options']     = [];
$GLOBALS['depth']       = 0;

function add_action( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	$hook === 'init' && $cb();
	return true;
}
function add_filter( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	return true;
}
function apply_filters( string $hook, mixed $value, mixed ...$more ): mixed {
	return $value;
}
function add_shortcode( string $tag, callable $cb ): void {
	$GLOBALS['shortcodes'][ $tag ] = $cb;
}
function shortcode_atts( array $defaults, array $atts, string $tag = '' ): array {
	return array_merge( $defaults, array_intersect_key( $atts, $defaults ) );
}
/** ACF runs the shortcodes of a WYSIWYG field when the field is read. */
function get_field( string $name, mixed $id = false, bool $format = true ): mixed {
	return $name === 'reference_short_description' && $GLOBALS['description'] ? ( $GLOBALS['description'] )() : null;
}
function get_option( string $name, mixed $default = false ): mixed {
	return $GLOBALS['options'][ $name ] ?? $default;
}
function get_terms( array $args ): array {
	return [ (object) [ 'term_id' => 7, 'name' => 'Term' ] ];
}
function wp_unique_id( string $prefix = '' ): string {
	static $id = 0;
	return $prefix . ++$id;
}
function wp_json_encode( mixed $data ): string|false {
	return json_encode( $data );
}
function current_time( string $type ): string|int {
	return in_array( $type, [ 'timestamp', 'U' ], true ) ? 1768435200 : '2026-01-15';
}
function absint( mixed $value ): int {
	return abs( (int) $value );
}
function trailingslashit( string $path ): string {
	return rtrim( $path, '/' ) . '/';
}
function get_stylesheet_directory(): string {
	return __DIR__ . '/fixtures/none';
}
function get_template_directory(): string {
	return __DIR__ . '/fixtures/none';
}
function get_the_title( mixed $post = 0 ): string {
	return 'Reference';
}
function get_permalink( mixed $post = 0 ): string {
	return 'https://site.example/reference/1/';
}
function get_the_date( string $format = '', mixed $post = null ): string|int {
	return $format === 'U' ? 1767225600 : '2026-01-01';
}
foreach ( [ 'esc_html', 'esc_attr', 'esc_url', 'wp_kses_post', '__', 'esc_html__', 'esc_attr__', 'wp_strip_all_tags', 'sanitize_text_field' ] as $name ) {
	eval( "function {$name}( mixed \$text, string \$domain = '' ): string { return (string) \$text; }" );
}
foreach ( [ 'has_post_thumbnail', 'is_wp_error', 'post_password_required' ] as $name ) {
	eval( "function {$name}( mixed ...\$args ): bool { return false; }" );
}
foreach ( [ 'get_the_post_thumbnail', 'wp_get_attachment_image_url', 'get_the_post_thumbnail_url' ] as $name ) {
	eval( "function {$name}( mixed ...\$args ): string { return ''; }" );
}
foreach ( [ 'setup_postdata', 'wp_reset_postdata' ] as $name ) {
	eval( "function {$name}( mixed ...\$args ): void {}" );
}

foreach ( [ 'public-view', 'template-loader', 'helpers', 'shortcodes' ] as $file ) {
	// Up to 1.2.5 there was no public-view.php.
	if ( is_file( "{$root}/includes/{$file}.php" ) ) {
		require_once "{$root}/includes/{$file}.php";
	}
}

function render( array $atts = [] ): string {
	return $GLOBALS['shortcodes']['jpkcom_acf_references_list']( $atts );
}
/** A short description that prints another list. */
function nested( array $atts ): callable {
	return static function () use ( $atts ): string {
		if ( ++$GLOBALS['depth'] > 5 ) {
			throw new TooDeep();
		}
		return 'BEFORE ' . render( $atts ) . ' AFTER';
	};
}
function lists( string $html ): int {
	return substr_count( $html, 'jpkcom-acf-references--list' );
}

echo "\nLists in a short description\n";

$GLOBALS['description'] = nested( [ 'layout' => 'cards' ] );
$level                  = ob_get_level();
try {
	$html = render( [ 'layout' => 'cards' ] );
} catch ( TooDeep ) {
	$html = 'without end';
	while ( ob_get_level() > $level ) {
		ob_end_clean();
	}
}
chk( 'a cards list inside a card ends, the rest of the text stays', [ lists( $html ), str_contains( $html, 'BEFORE  AFTER' ) ], [ 1, true ] );

$GLOBALS['depth']       = 0;
$GLOBALS['description'] = null;
chk( 'a cards list after it is printed', lists( render( [ 'layout' => 'cards' ] ) ), 1 );

$GLOBALS['description'] = static fn(): string => throw new RuntimeException( 'broken card' );
$level                  = ob_get_level();
try {
	render( [ 'layout' => 'cards' ] );
	chk( 'the broken card is noticed', false, true );
} catch ( RuntimeException ) {
	while ( ob_get_level() > $level ) {
		ob_end_clean();
	}
}
$GLOBALS['description'] = null;
chk( 'a list after a card that failed is printed', lists( render( [ 'layout' => 'cards' ] ) ), 1 );

$GLOBALS['description'] = nested( [ 'layout' => 'list' ] );
$GLOBALS['depth']       = 0;
chk( 'a list in the text of a single reference is printed', lists( get_field( 'reference_short_description', 1 ) ), 1 );
$GLOBALS['description'] = null;

echo "\nID of a list\n";

$filters = [ 'show_filters' => 'true', 'show_filter' => '0,1', 'title' => 'IDs' ];
$id      = static fn( string $html ): string => preg_match( '/<div class="jpkcom-acf-references--list[^>]*? id="([^"]*)"/', $html, $m ) ? $m[1] : 'none';

// A second process is a second request.
if ( ( $argv[1] ?? '' ) === 'id' ) {
	ob_start();
	$out = $id( render( $filters ) );
	ob_end_clean();
	file_put_contents( 'php://stderr', $out );
	exit( 0 );
}
$other = (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' id 2>&1 >/dev/null' );

$first = render( $filters );
chk( 'the same on the next request', $id( $first ), $other );
chk( 'usable in the address bar and in a selector', preg_match( '/^[a-z][a-z0-9-]*$/', $id( $first ) ), 1 );
chk( 'spelling out a default does not change it', $id( render( $filters + [ 'layout' => 'list' ] ) ), $other . '-2' );
chk( 'a third identical list counts on', $id( render( $filters ) ), $other . '-3' );
chk( 'other attributes, another ID', str_starts_with( $id( render( [ 'title' => 'Other' ] + $filters ) ), $other ), false );

echo "\nFilter buttons\n";

$ids = static function ( string $html ): array {
	preg_match_all( '/ id="([^"]+)"/', $html, $m );
	return array_values( array_filter( $m[1], static fn( string $id ): bool => ! str_starts_with( $id, 'post-' ) ) );
};
$labelled = static function ( string $html ): array {
	preg_match_all( '/aria-labelledby="([^"]+)"/', $html, $m );
	return $m[1];
};
$twice = $first . render( $filters );
chk( 'two menus, each named by an existing button', [ count( $labelled( $first ) ), array_diff( $labelled( $first ), $ids( $first ) ) ], [ 2, [] ] );
chk( 'no ID twice with two lists on a page', count( $ids( $twice ) ), count( array_unique( $ids( $twice ) ) ) );
chk( 'a filter named twice is shown once', substr_count( render( [ 'show_filter' => '1,1' ] + $filters ), 'dropdown-toggle' ), 1 );

$label = static fn( string $html ): string => preg_match( '/data-default-label="([^"]*)"/', $html, $m ) ? $m[1] : 'none';
chk( 'filter name: default', $label( render( [ 'show_filter' => '1' ] + $filters ) ), 'Filter 1' );
$GLOBALS['options']['jpkcom_acf_ref_filter_label_1'] = 'Industry';
chk( 'filter name: from the options page', $label( render( [ 'show_filter' => '1' ] + $filters ) ), 'Industry' );
chk( 'filter name: the shortcode wins', $label( render( [ 'show_filter' => '1', 'filter_title_1' => 'Own' ] + $filters ) ), 'Own' );

printf( "\n  %d passed, %d failed\n", $pass, $fail );
exit( $fail > 0 ? 1 : 0 );
