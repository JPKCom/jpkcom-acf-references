<?php
/**
 * Which references, customers and locations each part of the plugin shows.
 *
 * Runs the real shortcode, archive hook, redirects and abilities against a small
 * model of WordPress: posts with every status, a WP_Query that evaluates post type,
 * status, password, search and meta_query, and get_field(). So a removed or
 * weakened rule shows up as a wrong list of posts, whatever the source looks like.
 *
 * Red against 1.2.5: the abilities counted and searched password-protected
 * references, returned a relative address as it was stored and reported an archive
 * that was disabled, and an expired reference still sent visitors to its external
 * address. Up to 1.2.5 no test noticed when a status or password check was removed.
 *
 * Run with:
 *     php tests/test-visibility.php
 *
 * @package JPKCom_ACF_References
 * @since 1.3.0
 */

declare(strict_types=1);

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

$root = dirname( __DIR__ );
$pass = 0;
$fail = 0;

function chk( string $label, mixed $got, mixed $want ): void {
	global $pass, $fail;
	$ok = $got === $want;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? '  PASS  ' : '  FAIL  ' ) . $label . "\n";
	if ( ! $ok ) {
		echo '        got  ' . json_encode( $got, JSON_UNESCAPED_SLASHES ) . "\n        want " . json_encode( $want, JSON_UNESCAPED_SLASHES ) . "\n";
	}
}

// --- Posts -----------------------------------------------------------------------

class WP_Post {
	public function __construct( public int $ID, public string $post_type, public string $post_title, public string $post_status = 'publish', public string $post_password = '', public string $post_content = '' ) {}
}
class WP_Term {}
class WP_Error {
	public function __construct( public string $code = '', public string $message = '', public mixed $data = null ) {}
}

$GLOBALS['posts'] = [];
foreach ( [
	new WP_Post( 1, 'reference', 'open' ),
	new WP_Post( 2, 'reference', 'locked', 'publish', 'secret', 'needle' ),
	new WP_Post( 3, 'reference', 'draft', 'draft', '', 'needle' ),
	new WP_Post( 4, 'reference', 'private', 'private', '', 'needle' ),
	new WP_Post( 5, 'reference', 'pending', 'pending' ),
	new WP_Post( 6, 'reference', 'scheduled', 'future' ),
	new WP_Post( 7, 'reference', 'trashed', 'trash' ),
	new WP_Post( 8, 'reference', 'expired' ),
	new WP_Post( 9, 'reference', 'no featured row' ),
	new WP_Post( 10, 'reference', 'last day' ),
	new WP_Post( 11, 'reference', 'date cleared' ),
	new WP_Post( 12, 'reference', 'external' ),
	new WP_Post( 13, 'reference', 'path' ),
	new WP_Post( 14, 'reference', 'expired external' ),
	new WP_Post( 15, 'reference', 'mail' ),
	new WP_Post( 20, 'reference_customer', 'customer' ),
	new WP_Post( 21, 'reference_customer', 'draft customer', 'draft' ),
	new WP_Post( 22, 'reference_customer', 'private customer', 'private' ),
	new WP_Post( 23, 'reference_customer', 'locked customer', 'publish', 'secret' ),
	new WP_Post( 30, 'reference_location', 'location' ),
	new WP_Post( 31, 'reference_location', 'draft location', 'draft' ),
	new WP_Post( 32, 'reference_location', 'locked location', 'publish', 'secret' ),
	new WP_Post( 40, 'page', 'a page' ),
] as $post ) {
	$GLOBALS['posts'][ $post->ID ] = $post;
}

$GLOBALS['meta'] = [];
foreach ( range( 1, 15 ) as $id ) {
	$GLOBALS['meta'][ $id ] = [
		'reference_featured'          => '0',
		'reference_short_description' => "description {$id}",
		'reference_customer'          => [ '20', '21', '22', '23' ],
		'reference_location'          => [ '30', '31', '32' ],
	];
}
unset( $GLOBALS['meta'][9]['reference_featured'] );
$GLOBALS['meta'][8]['reference_expiry_date']  = '2026-01-14';
$GLOBALS['meta'][10]['reference_expiry_date'] = '2026-01-15';
$GLOBALS['meta'][11]['reference_expiry_date'] = '';
$GLOBALS['meta'][14]['reference_expiry_date'] = '2026-01-14';
$GLOBALS['meta'][12]['reference_url']         = [ 'url' => 'https://ext.example/x' ];
$GLOBALS['meta'][13]['reference_url']         = [ 'url' => '/contact/' ];
$GLOBALS['meta'][14]['reference_url']         = [ 'url' => 'https://ext.example/x' ];
$GLOBALS['meta'][15]['reference_url']         = [ 'url' => 'mailto:a@b.example' ];

const TODAY = '2026-01-15';

// --- WP_Query --------------------------------------------------------------------

function meta_matches( int $id, array $clause ): bool {
	if ( isset( $clause['key'] ) ) {
		$row   = $GLOBALS['meta'][ $id ][ $clause['key'] ] ?? null;
		$value = is_array( $row ) ? serialize( $row ) : $row;
		return match ( $clause['compare'] ?? '=' ) {
			'EXISTS'     => $row !== null,
			'NOT EXISTS' => $row === null,
			'LIKE'       => $value !== null && str_contains( $value, $clause['value'] ),
			'>='         => $value !== null && ( $value === '' ? '0000-00-00' : $value ) >= $clause['value'],
			'='          => $value === $clause['value'],
		};
	}
	$results = [];
	foreach ( $clause as $key => $sub ) {
		if ( $key !== 'relation' ) {
			$results[] = meta_matches( $id, $sub );
		}
	}
	return ( $clause['relation'] ?? 'AND' ) === 'OR' ? in_array( true, $results, true ) : ! in_array( false, $results, true );
}

class WP_Query {
	public array $posts       = [];
	public int $found_posts   = 0;
	public int $max_num_pages = 0;
	public array $vars        = [];
	public static array $last = [];

	public function __construct( array $args = [], private array $is = [] ) {
		$this->vars = $args;
		if ( $args === [] ) {
			return;
		}
		$this->run();
	}
	public function run(): void {
		$q     = $this->vars;
		$found = array_filter(
			$GLOBALS['posts'],
			static fn( WP_Post $p ): bool => $p->post_type === $q['post_type']
				&& ( ( $q['post_status'] ?? 'publish' ) === 'any' ? $p->post_status !== 'trash' : in_array( $p->post_status, (array) ( $q['post_status'] ?? 'publish' ), true ) )
				&& ( ! isset( $q['has_password'] ) || $q['has_password'] === ( $p->post_password !== '' ) )
				&& ( empty( $q['p'] ) || $p->ID === $q['p'] )
				&& ( empty( $q['s'] ) || str_contains( $p->post_title . ' ' . $p->post_content, $q['s'] ) )
				&& ( empty( $q['meta_key'] ) || isset( $GLOBALS['meta'][ $p->ID ][ $q['meta_key'] ] ) )
				&& meta_matches( $p->ID, $q['meta_query'] ?? [] )
		);
		self::$last          = array_column( $found, 'ID' );
		$size                = (int) ( $q['posts_per_page'] ?? 10 );
		$this->found_posts   = count( $found );
		$this->max_num_pages = $size > 0 ? (int) ceil( count( $found ) / $size ) : 1;
		$this->posts         = $size > 0 ? array_slice( array_values( $found ), ( (int) ( $q['paged'] ?? 1 ) - 1 ) * $size, $size ) : array_values( $found );
	}
	public function get( string $key ): mixed {
		return $this->vars[ $key ] ?? '';
	}
	public function set( string $key, mixed $value ): void {
		$this->vars[ $key ] = $value;
	}
	public function is_main_query(): bool {
		return in_array( 'main', $this->is, true );
	}
	public function is_search(): bool {
		return in_array( 'search', $this->is, true );
	}
	public function have_posts(): bool {
		return $this->posts !== [];
	}
}

// --- The rest of WordPress and ACF ---------------------------------------------------

$GLOBALS['hooks']      = [];
$GLOBALS['shortcodes'] = [];
$GLOBALS['options']    = [];
$GLOBALS['request']    = [ 'admin' => false, 'archive' => false, 'single' => 0, 'can' => [] ];

function add_filter( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	$GLOBALS['hooks'][ $hook ][ $priority ][] = [ $cb, $args ];
	return true;
}
function add_action( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	return add_filter( $hook, $cb, $priority, $args );
}
function apply_filters( string $hook, mixed $value, mixed ...$more ): mixed {
	$callbacks = $GLOBALS['hooks'][ $hook ] ?? [];
	ksort( $callbacks );
	foreach ( $callbacks as $group ) {
		foreach ( $group as [ $cb, $args ] ) {
			$value = $cb( ...array_slice( [ $value, ...$more ], 0, $args ) ) ?? $value;
		}
	}
	return $value;
}
function add_shortcode( string $tag, callable $cb ): void {
	$GLOBALS['shortcodes'][ $tag ] = $cb;
}
function shortcode_atts( array $defaults, array $atts, string $tag = '' ): array {
	return array_merge( $defaults, array_intersect_key( $atts, $defaults ) );
}
function get_post( mixed $post = null ): ?WP_Post {
	return $post instanceof WP_Post ? $post : ( $GLOBALS['posts'][ (int) $post ] ?? null );
}
function get_posts( array $args ): array {
	return ( new WP_Query( $args ) )->posts;
}
function get_post_type( mixed $post = null ): string|false {
	return get_post( $post )->post_type ?? false;
}
function get_the_title( mixed $post = 0 ): string {
	return get_post( $post )->post_title ?? '';
}
function get_permalink( mixed $post = 0 ): string {
	return 'https://site.example/reference/' . get_post( $post )->ID . '/';
}
function get_post_time( mixed ...$args ): string {
	return '2026-01-01T00:00:00+00:00';
}
function get_field( string $name, mixed $id = false, bool $format = true ): mixed {
	return $GLOBALS['meta'][ (int) $id ][ $name ] ?? null;
}
function get_option( string $name, mixed $default = false ): mixed {
	return $GLOBALS['options'][ $name ] ?? $default;
}
function get_post_type_archive_link( string $post_type ): string {
	return 'https://site.example/references/';
}
function home_url( string $path = '' ): string {
	return 'https://site.example/' . ltrim( $path, '/' );
}
function set_url_scheme( string $url ): string {
	return preg_replace( '/^http:/', 'https:', $url );
}
function current_time( string $type ): string {
	return TODAY;
}
function absint( mixed $value ): int {
	return is_scalar( $value ) ? abs( (int) $value ) : 0;
}
function is_admin(): bool {
	return $GLOBALS['request']['admin'];
}
function is_singular( mixed $types = '' ): bool {
	return in_array( get_post_type( $GLOBALS['request']['single'] ), (array) $types, true );
}
function is_post_type_archive( mixed $types = '' ): bool {
	return $GLOBALS['request']['archive'];
}
function current_user_can( string $capability, mixed ...$args ): bool {
	return in_array( $capability, $GLOBALS['request']['can'], true );
}
class Redirected extends Exception {}
function wp_redirect( string $url, int $status = 302 ): never {
	throw new Redirected( $url );
}
function wp_safe_redirect( string $url, int $status = 302 ): never {
	throw new Redirected( $url );
}
// Only versions up to 1.2.5 call it.
function wp_count_posts( string $post_type ): object {
	return (object) array_count_values( array_column( array_filter( $GLOBALS['posts'], static fn( WP_Post $p ): bool => $p->post_type === $post_type ), 'post_status' ) );
}
function taxonomy_exists( string $taxonomy ): bool {
	return true;
}
function post_type_exists( string $post_type ): bool {
	return true;
}
function get_terms( array $args ): array {
	return [];
}
function get_the_terms( mixed ...$args ): bool {
	return false;
}
function determine_locale(): string {
	return 'en_US';
}
function wp_json_encode( mixed $data ): string|false {
	return json_encode( $data );
}
function __( string $text, string $domain = '' ): string {
	return $text;
}
function esc_url_raw( string $url ): string {
	return $url;
}
function wp_strip_all_tags( string $text ): string {
	return strip_tags( $text );
}
function sanitize_title( string $title ): string {
	return $title;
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
// The list is only queried here; tests/test-list-shortcode.php renders it.
function jpkcom_acf_references_locate_template( string $template_name ): string {
	return __DIR__ . '/fixtures/empty.php';
}

foreach ( [ 'public-view', 'references-data', 'abilities', 'archive', 'redirects', 'shortcodes' ] as $file ) {
	// Up to 1.2.5 there was no public-view.php.
	if ( is_file( "{$root}/includes/{$file}.php" ) ) {
		require_once "{$root}/includes/{$file}.php";
	}
}
apply_filters( 'init', null );

// --- What the website lists ------------------------------------------------------------

echo "\nWebsite\n";

// Protected references are listed with their title, see README.md.
$website = [ 1, 2, 10, 11, 12, 13, 15 ];

foreach ( [ 'list', 'cards', 'images' ] as $layout ) {
	$GLOBALS['shortcodes']['jpkcom_acf_references_list']( [ 'layout' => $layout ] );
	chk( "shortcode, {$layout}: published, listed and not expired", WP_Query::$last, $website );
}

$GLOBALS['shortcodes']['jpkcom_acf_references_list']( [ 'customer' => '20', 'location' => '30' ] );
chk( 'shortcode limited by customer and location: the same rule', WP_Query::$last, $website );

$GLOBALS['request']['archive'] = true;
$main                          = new WP_Query( [], [ 'main' ] );
$main->vars                    = [ 'post_type' => 'reference', 'posts_per_page' => -1 ];
apply_filters( 'pre_get_posts', $main );
$main->run();
chk( 'archive: the same references as the shortcode', array_column( $main->posts, 'ID' ), $website );
$GLOBALS['request']['archive'] = false;

// --- What the abilities answer ------------------------------------------------------------

echo "\nAbilities\n";

$abilities = [ 1, 10, 11, 12, 13, 15 ];

$query = static function ( array $input = [] ): array {
	$out = jpkcom_acf_references_ability_query_references( $input );
	return $out instanceof WP_Error ? [ $out->code ] : [ $out['total'], array_column( $out['references'], 'id' ), $out['unreadable_total'], (array) $out['unknown'] ];
};

chk( 'query-references: the listed ones without the protected one, and the numbers agree', $query(), [ 6, $abilities, 0, [] ] );
chk( 'search does not tell what a protected, draft or private reference contains', $query( [ 'search' => 'needle' ] ), [ 0, [], 0, [] ] );
chk( 'filter by a published customer', $query( [ 'customer' => [ 20 ] ] ), [ 6, $abilities, 0, [] ] );

foreach ( [ 21 => 'draft', 22 => 'private', 23 => 'protected', 1 => 'reference as', 40 => 'page as', 999 => 'missing' ] as $id => $what ) {
	chk( "a {$what} customer is as unknown as an ID that does not exist", $query( [ 'customer' => [ $id ] ] ), [ 0, [], 0, [ 'customer' => [ $id ] ] ] );
}
chk( 'a protected location too', $query( [ 'location' => [ 32 ] ] ), [ 0, [], 0, [ 'location' => [ 32 ] ] ] );

$filters = jpkcom_acf_references_ability_list_filters();
chk( 'list-filters offers the published customer and location only', [ $filters['customers'], $filters['locations'] ], [ [ [ 'id' => 20, 'title' => 'customer' ] ], [ [ 'id' => 30, 'title' => 'location' ] ] ] );
chk(
	'the visibility counts leave out protected references and add up',
	$filters['visibility'],
	[ 'published' => 9, 'listed' => 6, 'hidden_expired' => 2, 'hidden_missing_featured' => 1 ]
);

$get = static function ( int $id ): mixed {
	$out = jpkcom_acf_references_ability_get_reference( [ 'id' => $id ] );
	return $out instanceof WP_Error ? $out->code : $out;
};
foreach ( [ 2, 3, 4, 5, 6, 7, 20, 40, 999 ] as $id ) {
	chk( "get-reference {$id} (" . ( $GLOBALS['posts'][ $id ]->post_title ?? 'missing' ) . "): not found", $get( $id ), 'jpkcom_acf_references_not_found' );
}

$open = $get( 1 );
chk( 'an open reference names published customers and locations without a password only', [ $open['customers'], $open['locations'] ], [ $filters['customers'], $filters['locations'] ] );
chk( 'and has its details', $open['detail']['short_description'] ?? null, 'description 1' );
chk( 'WP_Post objects in the relation are checked too', jpkcom_acf_references_normalise_related( [ $GLOBALS['posts'][20], $GLOBALS['posts'][21], $GLOBALS['posts'][22], $GLOBALS['posts'][23] ] ), $filters['customers'] );

// --- Page and ability agree on where a reference leads ---------------------------------------

echo "\nRedirects\n";

$visit = static function ( int $id, array $can = [] ): string {
	$GLOBALS['request'] = [ 'admin' => false, 'archive' => false, 'single' => $id, 'can' => $can ];
	$GLOBALS['post']    = $GLOBALS['posts'][ $id ];
	try {
		apply_filters( 'template_redirect', null );
	} catch ( Redirected $e ) {
		return $e->getMessage();
	}
	return 'page';
};

$archive = 'https://site.example/references/';
$cases   = [
	// ID => [ page of a visitor, url, redirects, detail_omitted, listed ]
	1  => [ 'page', 'https://site.example/reference/1/', false, null, true ],
	8  => [ $archive, 'https://site.example/reference/8/', false, 'expired', false ],
	10 => [ 'page', 'https://site.example/reference/10/', false, null, true ],
	12 => [ 'https://ext.example/x', 'https://ext.example/x', true, 'redirects_externally', true ],
	13 => [ 'https://site.example/contact/', 'https://site.example/contact/', true, 'redirects_externally', true ],
	14 => [ $archive, 'https://site.example/reference/14/', false, 'expired', false ],
	15 => [ 'page', 'https://site.example/reference/15/', false, null, true ],
];
foreach ( $cases as $id => $want ) {
	$data = $get( $id );
	chk( "{$GLOBALS['posts'][ $id ]->post_title}: page and get-reference", [ $visit( $id ), $data['url'], $data['redirects'], $data['detail_omitted'] ?? null, $data['listed'] ], $want );
	chk( "{$GLOBALS['posts'][ $id ]->post_title}: details only when the page renders", isset( $data['detail'] ), $want[0] === 'page' );
}
chk( 'whoever can edit an expired reference sees its page', $visit( 8, [ 'edit_post' ] ), 'page' );

chk( 'archive_url', jpkcom_acf_references_ability_archive_url(), $archive );
$GLOBALS['options'] = [ 'jpkcom_acf_ref_disable_archive' => true, 'jpkcom_acf_ref_archive_redirect_url' => 'https://site.example/work/' ];
chk( 'archive_url is empty while the archive is disabled', jpkcom_acf_references_ability_archive_url(), '' );

printf( "\n  %d passed, %d failed\n", $pass, $fail );
exit( $fail > 0 ? 1 : 0 );
