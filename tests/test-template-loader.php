<?php
/**
 * Which template file a page of the plugin gets.
 *
 * One process per mode, because WP_DEBUG is a constant. Red against 1.2.5: with
 * WP_DEBUG every partial and shortcode template is missing, the embed view gets
 * the full single template, and the *_final_template filter is skipped wherever
 * the plugin has a template of its own. Without ACF, 1.2.5 ended every page of the
 * plugin with a fatal error.
 *
 * Run with:
 *     php tests/test-template-loader.php
 *
 * @package JPKCom_ACF_References
 * @since 1.3.0
 */

declare(strict_types=1);

$mode = $argv[1] ?? '';

if ( $mode === '' ) {
	$failed = 0;
	foreach ( [ 'live', 'debug', 'without-acf' ] as $child ) {
		echo "\n=== {$child} ===\n";
		passthru( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' ' . $child, $code );
		$failed += $code === 0 ? 0 : 1;
	}
	echo $failed === 0 ? "\ntemplate loader: all modes passed\n" : "\ntemplate loader: {$failed} mode(s) FAILED\n";
	exit( $failed === 0 ? 0 : 1 );
}

$root = dirname( __DIR__ );

define( 'ABSPATH', $root . '/' );
define( 'WP_DEBUG', $mode === 'debug' );
define( 'JPKCOM_ACFREFERENCES_PLUGIN_PATH', $root . '/' );
define( 'WPMU_PLUGIN_DIR', __DIR__ . '/fixtures/none' );

$pass = 0;
$fail = 0;

function chk( string $label, bool $ok, string $why = '' ): void {
	global $pass, $fail;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? '  PASS  ' : '  FAIL  ' ) . $label . "\n" . ( $ok || $why === '' ? '' : "        {$why}\n" );
}

$GLOBALS['hooks'] = [];
$GLOBALS['page']  = [];
$GLOBALS['final'] = null;

function add_filter( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	$GLOBALS['hooks'][ $hook ][] = $cb;
	return true;
}
function add_action( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	return add_filter( $hook, $cb );
}
function apply_filters( string $hook, mixed $value, mixed ...$more ): mixed {
	return str_ends_with( $hook, '_final_template' ) && $GLOBALS['final'] !== null ? ( $GLOBALS['final'] )( $value ) : $value;
}
function is_embed(): bool {
	return $GLOBALS['page']['embed'] ?? false;
}
function is_singular( mixed $types = '' ): bool {
	return in_array( $GLOBALS['page']['single'] ?? '', (array) $types, true );
}
function is_post_type_archive( mixed $types = '' ): bool {
	return in_array( $GLOBALS['page']['archive'] ?? '', (array) $types, true );
}
function get_post_type( mixed $post = null ): string|false {
	return $GLOBALS['page']['single'] ?? false;
}
function get_post( mixed $post = null ): ?object {
	return isset( $GLOBALS['page']['single'] ) ? (object) [ 'ID' => 1, 'post_type' => $GLOBALS['page']['single'] ] : null;
}
function get_queried_object(): ?object {
	return get_post();
}
function get_stylesheet_directory(): string {
	return __DIR__ . '/fixtures/none';
}
function get_template_directory(): string {
	return __DIR__ . '/fixtures/none';
}
function trailingslashit( string $path ): string {
	return rtrim( $path, '/' ) . '/';
}

// The templates call ACF throughout.
if ( $mode !== 'without-acf' ) {
	function get_field( string $name, mixed $id = false ): mixed {
		return null;
	}
}

require_once "{$root}/includes/template-loader.php";

/** The template of a page, relative to the plugin. */
function template( array $page, ?callable $final = null ): string {
	$GLOBALS['page']  = $page;
	$GLOBALS['final'] = $final;
	$file             = jpkcom_acf_references_template_include( template: 'theme/index.php' );
	return str_replace( [ $GLOBALS['root'] . '/', '//' ], [ '', '/' ], $file );
}

if ( $mode === 'without-acf' ) {
	foreach ( [ 'reference', 'reference_customer', 'reference_location' ] as $type ) {
		chk( "single {$type}: the theme's template", template( [ 'single' => $type ] ) === 'theme/index.php', template( [ 'single' => $type ] ) );
	}
	chk( "archive: the theme's template", template( [ 'archive' => 'reference' ] ) === 'theme/index.php' );
	printf( "\n  %d passed, %d failed\n", $pass, $fail );
	exit( $fail > 0 ? 1 : 0 );
}

$folder = $mode === 'debug' ? 'debug-templates' : 'templates';

foreach ( [ 'reference', 'reference_customer', 'reference_location' ] as $type ) {
	chk( "single {$type}: {$folder}/", template( [ 'single' => $type ] ) === "{$folder}/single-{$type}.php", template( [ 'single' => $type ] ) );
}
chk( "archive: {$folder}/", template( [ 'archive' => 'reference' ] ) === "{$folder}/archive-reference.php" );
chk( 'other pages keep the theme template', template( [ 'single' => 'post' ] ) === 'theme/index.php' );

foreach ( [ 'reference', 'reference_customer', 'reference_location' ] as $type ) {
	chk( "embed view of a {$type}: left to WordPress", template( [ 'single' => $type, 'embed' => true ] ) === 'theme/index.php' );
}

$own = static fn( string $template ): string => 'own.php';
chk( 'the final filter runs for a single view', template( [ 'single' => 'reference' ], $own ) === 'own.php' );
chk( 'for the archive', template( [ 'archive' => 'reference' ], $own ) === 'own.php' );
chk( 'and for other pages', template( [ 'single' => 'post' ], $own ) === 'own.php' );
$seen = '';
template( [ 'single' => 'reference' ], static function ( string $template ) use ( &$seen ): string {
	return $seen = $template;
} );
chk( 'the final filter gets the template that would be used', str_ends_with( $seen, "{$folder}/single-reference.php" ), $seen );

$missing = [];
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "{$root}/templates", FilesystemIterator::SKIP_DOTS ) ) as $file ) {
	$name = substr( $file->getPathname(), strlen( "{$root}/templates/" ) );
	if ( str_ends_with( $name, '.php' ) && ! is_file( (string) jpkcom_acf_references_locate_template( template_name: $name ) ) ) {
		$missing[] = $name;
	}
}
chk( 'every file in templates/ is found', $missing === [], implode( ', ', $missing ) );
chk( 'an unknown template is not', jpkcom_acf_references_locate_template( template_name: 'nothing.php' ) === false );
chk( 'no callback on locate_template, a hook WordPress does not have', ! isset( $GLOBALS['hooks']['locate_template'] ) );

printf( "\n  %d passed, %d failed\n", $pass, $fail );
exit( $fail > 0 ? 1 : 0 );
