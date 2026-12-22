<?php
/**
 * Expired references in sitemaps, search and neighbours, and the addresses a page links to.
 *
 * The SQL condition runs in SQLite (skipped without it) with a CAST that answers like MariaDB, so
 * a wrong comparison shows up as a wrong list of posts. The hooks are called with
 * the arguments WordPress 7.2, Rank Math 1.0.285 and Yoast SEO 28.8 pass.
 *
 * Red against 1.2.5: none of the hooks existed, and the overview link of a
 * reference pointed to the archive even when it was disabled.
 *
 * Run with:
 *     php tests/test-public-view.php
 *
 * @package JPKCom_ACF_References
 * @since 1.3.0
 */

declare(strict_types=1);

$root = dirname( __DIR__ );

define( 'ABSPATH', $root . '/' );
define( 'JPKCOM_ACFREFERENCES_PLUGIN_PATH', $root . '/' );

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

class WP_Post {
	public function __construct( public int $ID, public string $post_type ) {}
}
class WP_Query {
	public array $vars = [];
	public function __construct( private bool $main, private bool $search ) {}
	public function is_main_query(): bool {
		return $this->main;
	}
	public function is_search(): bool {
		return $this->search;
	}
	public function get( string $key ): mixed {
		return $this->vars[ $key ] ?? '';
	}
	public function set( string $key, mixed $value ): void {
		$this->vars[ $key ] = $value;
	}
}

$GLOBALS['hooks']   = [];
$GLOBALS['options'] = [];
$GLOBALS['admin']   = false;
$GLOBALS['today']   = '2026-01-15';
$GLOBALS['wpdb']    = new class() {
	public string $posts    = 'wp_posts';
	public string $postmeta = 'wp_postmeta';
	public function prepare( string $sql, string ...$args ): string {
		return vsprintf( str_replace( '%s', "'%s'", $sql ), $args );
	}
};

function add_filter( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	$GLOBALS['hooks'][ $hook ][] = [ $cb, $args ];
	return true;
}
function add_action( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	return add_filter( $hook, $cb, $priority, $args );
}
function apply_filters( string $hook, mixed $value, mixed ...$more ): mixed {
	foreach ( $GLOBALS['hooks'][ $hook ] ?? [] as [ $cb, $args ] ) {
		$value = $cb( ...array_slice( [ $value, ...$more ], 0, $args ) ) ?? $value;
	}
	return $value;
}
function is_admin(): bool {
	return $GLOBALS['admin'];
}
function current_time( string $type ): string {
	return $GLOBALS['today'];
}
function get_option( string $name, mixed $default = false ): mixed {
	return $GLOBALS['options'][ $name ] ?? $default;
}
function update_option( string $name, mixed $value, ?bool $autoload = null ): bool {
	$GLOBALS['options'][ $name ] = $value;
	return true;
}
function get_post_type_archive_link( string $type ): string {
	return 'https://site.example/references/';
}
function home_url( string $path = '' ): string {
	return 'https://site.example/' . ltrim( $path, '/' );
}
function set_url_scheme( string $url ): string {
	return preg_replace( '/^http:/', 'https:', $url );
}
function get_previous_post(): ?WP_Post {
	return null;
}
function get_next_post(): ?WP_Post {
	return null;
}
foreach ( [ '__', 'esc_html__', 'esc_attr__', 'esc_url', 'esc_html', 'esc_attr' ] as $name ) {
	eval( "function {$name}( mixed \$text, string \$domain = '' ): string { return (string) \$text; }" );
}

if ( is_file( "{$root}/includes/public-view.php" ) ) {
	require_once "{$root}/includes/public-view.php";
}

// --- Which posts the condition keeps ----------------------------------------------------

echo "\nExpired references\n";

$dates = [
	1 => null,         // Never had a date.
	2 => '',           // Date cleared.
	3 => '20260114',   // Yesterday, as ACF stores it.
	4 => '20260115',   // Today is the last day.
	5 => '2025-12-31', // Written by an import.
	6 => 'soon',       // Not a date: the page renders, too.
];

/** IDs that are left when a query on posts has these conditions. */
$left = static function ( string $where, string $posts ) use ( $dates ): array {
	$db = new SQLite3( ':memory:' );
	$db->createFunction(
		'to_date',
		static fn( ?string $v ): ?string => $v === '' ? '0000-00-00' : ( preg_match( '/^(\d{4})-?(\d\d)-?(\d\d)$/', (string) $v, $m ) ? "{$m[1]}-{$m[2]}-{$m[3]}" : null )
	);
	$db->exec( 'CREATE TABLE wp_posts ( ID INTEGER, post_type TEXT ); CREATE TABLE wp_postmeta ( post_id INTEGER, meta_key TEXT, meta_value TEXT )' );
	foreach ( $dates as $id => $date ) {
		$db->exec( "INSERT INTO wp_posts VALUES ( {$id}, 'reference' )" );
		if ( $date !== null ) {
			$db->exec( "INSERT INTO wp_postmeta VALUES ( {$id}, 'reference_expiry_date', '{$date}' )" );
		}
	}
	// A post of another type with a field of the same name.
	$db->exec( "INSERT INTO wp_posts VALUES ( 7, 'post' ); INSERT INTO wp_postmeta VALUES ( 7, 'reference_expiry_date', '20250101' )" );
	$where  = preg_replace( '/CAST\(\s*(\S+) AS DATE\s*\)/', 'to_date( $1 )', $where );
	$result = $db->query( "SELECT ID FROM wp_posts" . ( $posts === 'wp_posts' ? '' : " AS {$posts}" ) . " WHERE 1=1 {$where} ORDER BY ID" );
	$ids    = [];
	while ( $row = $result->fetchArray( SQLITE3_NUM ) ) {
		$ids[] = $row[0];
	}
	return $ids;
};

$shown = [ 1, 2, 4, 6, 7 ];
$all   = [ 1, 2, 3, 4, 5, 6, 7 ];

/** What a WP_Query lists after all callbacks have seen it. */
$list = static function ( WP_Query $query ) use ( $left ): array {
	apply_filters( 'pre_get_posts', $query );
	return $left( apply_filters( 'posts_where', '', $query ), 'wp_posts' );
};

if ( class_exists( 'SQLite3' ) ) {
	chk( 'site search', $list( new WP_Query( true, true ) ), $shown );
	chk( 'other pages of the website: unchanged', $list( new WP_Query( true, false ) ), $all );
	chk( 'search of another query, for example REST: unchanged', $list( new WP_Query( false, true ) ), $all );
	$GLOBALS['admin'] = true;
	chk( 'search in wp-admin: unchanged', $list( new WP_Query( true, true ) ), $all );
	$GLOBALS['admin'] = false;

	$sitemap = static function ( string $type ) use ( $list ): array {
		$query       = new WP_Query( false, false );
		$query->vars = apply_filters( 'wp_sitemaps_posts_query_args', [ 'post_type' => $type ], $type );
		return $list( $query );
	};
	chk( 'sitemap of WordPress', $sitemap( 'reference' ), $shown );
	chk( 'its sitemap of another post type: unchanged', $sitemap( 'post' ), $all );

	foreach ( [ 'rank_math/sitemap/get_posts/where' => 'p', 'rank_math/sitemap/post_count/where' => 'p', 'rank_math/html_sitemap/get_posts/where' => 'p', 'wpseo_posts_where' => 'wp_posts', 'wpseo_typecount_where' => 'wp_posts' ] as $hook => $posts ) {
		// Both plugins start with false or an empty string.
		chk( $hook, $left( (string) apply_filters( $hook, false, 'reference' ), $posts ), $shown );
		chk( "{$hook}, another post type: unchanged", apply_filters( $hook, false, 'post' ), false );
	}
	foreach ( [ 'get_previous_post_where', 'get_next_post_where' ] as $hook ) {
		$where = static fn( string $type ): string => apply_filters( $hook, 'WHERE 1=1', false, '', 'category', new WP_Post( 1, $type ) );
		chk( $hook, $left( str_replace( 'WHERE 1=1', '', $where( 'reference' ) ), 'p' ), $shown );
		chk( "{$hook}, another post type: unchanged", $where( 'post' ), 'WHERE 1=1' );
	}
} else {
	echo "  SKIP  the PHP extension sqlite3 is missing\n";
}

// --- Rank Math's stored sitemap ------------------------------------------------------------

eval( 'namespace RankMath\Sitemap; class Cache { public static array $calls = []; public static function invalidate_storage( ?string $type = null ): void { self::$calls[] = $type; } }' );
$calls = static function (): array {
	$calls                           = RankMath\Sitemap\Cache::$calls;
	RankMath\Sitemap\Cache::$calls = [];
	return $calls;
};
apply_filters( 'rank_math/sitemap/enable_caching', false );
chk( 'Rank Math stores nothing: nothing to renew', $calls(), [] );
chk( 'Rank Math keeps its setting', apply_filters( 'rank_math/sitemap/enable_caching', true ), true );
apply_filters( 'rank_math/sitemap/enable_caching', true );
chk( 'the stored sitemap of the references is renewed once a day', $calls(), [ 'reference' ] );
$GLOBALS['today'] = '2026-01-16';
apply_filters( 'rank_math/sitemap/enable_caching', true );
chk( 'and again the next day', $calls(), [ 'reference' ] );

// --- Addresses ------------------------------------------------------------------------------

echo "\nAddresses\n";

foreach ( [
	'https://ext.example/a?b=c://d' => 'https://ext.example/a?b=c://d',
	' https://ext.example/ '        => 'https://ext.example/',
	'HTTP://ext.example/'           => 'HTTP://ext.example/',
	'//ext.example/a'               => 'https://ext.example/a',
	'/contact/'                     => 'https://site.example/contact/',
	'contact/?next=https://x.example' => 'https://site.example/contact/?next=https://x.example',
	'#top'                          => 'https://site.example/#top',
	'mailto:a@b.example'            => '',
	'tel:+49123'                    => '',
	'javascript:alert(1)'           => '',
	''                              => '',
	'  '                            => '',
] as $url => $want ) {
	chk( "reference_url \"{$url}\"", function_exists( 'jpkcom_acf_references_external_url' ) ? jpkcom_acf_references_external_url( [ 'url' => $url ] ) : null, $want );
}
foreach ( [ null, false, '', 'https://ext.example/', [], [ 'title' => 'x' ] ] as $value ) {
	chk( 'reference_url ' . json_encode( $value ) . ': no link field value', function_exists( 'jpkcom_acf_references_external_url' ) ? jpkcom_acf_references_external_url( $value ) : null, '' );
}

/** The links the partial below a reference prints. */
$overview = static function () use ( $root ): array {
	ob_start();
	include "{$root}/templates/partials/layout/pagination-page.php";
	preg_match_all( '/href="([^"]*)"/', (string) ob_get_clean(), $m );
	return $m[1];
};
chk( 'overview link: the archive', $overview(), [ 'https://site.example/references/' ] );
$GLOBALS['options']['jpkcom_acf_ref_archive_redirect_url'] = 'https://site.example/work/';
chk( 'an address entered while the archive is enabled does not count', $overview(), [ 'https://site.example/references/' ] );
$GLOBALS['options']['jpkcom_acf_ref_disable_archive'] = true;
chk( 'archive disabled: the address the site owner has entered', $overview(), [ 'https://site.example/work/' ] );
unset( $GLOBALS['options']['jpkcom_acf_ref_archive_redirect_url'] );
chk( 'archive disabled without an address: no link', $overview(), [] );

printf( "\n  %d passed, %d failed\n", $pass, $fail );
exit( $fail > 0 ? 1 : 0 );
