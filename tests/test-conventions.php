<?php
/**
 * Source-level regression guards.
 *
 * The two fixes in 1.0.9 are one-liners whose effect depends on WordPress's own
 * timezone and capability handling, so a behavioural unit test would mostly be
 * testing stubs. What actually protects them is making the wrong form
 * impossible to reintroduce unnoticed — that is what this file does, and it is
 * honest about being a source check rather than a behavioural one.
 *
 * Run with:
 *     php tests/test-conventions.php
 *
 * @package JPKCom_ACF_References
 * @since 1.0.9
 */

declare(strict_types=1);

$root     = dirname( __DIR__ );
$includes = $root . '/includes';

$pass = 0;
$fail = 0;

/**
 * Assert that no PHP file under a directory matches a pattern.
 *
 * @param string $label   Human-readable check name.
 * @param string $dir     Directory to scan.
 * @param string $pattern PCRE pattern that must not match.
 * @param string $why     Explanation printed on failure.
 */
function forbid( string $label, string $dir, string $pattern, string $why ): void {
	global $pass, $fail;

	$hits = [];
	$it   = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir ) );

	foreach ( $it as $file ) {
		$path = $file->getPathname();

		if ( ! str_ends_with( $path, '.php' ) ) {
			continue;
		}

		foreach ( explode( "\n", (string) file_get_contents( $path ) ) as $no => $line ) {
			// Skip comments so the explanatory notes next to each fix do not
			// trip their own guard.
			$trimmed = ltrim( $line );

			if ( str_starts_with( $trimmed, '//' ) || str_starts_with( $trimmed, '*' ) || str_starts_with( $trimmed, '/*' ) ) {
				continue;
			}

			if ( preg_match( $pattern, $line ) ) {
				$hits[] = sprintf( '%s:%d  %s', basename( $path ), $no + 1, trim( $line ) );
			}
		}
	}

	if ( empty( $hits ) ) {
		$pass++;
		echo "  PASS  {$label}\n";
		return;
	}

	$fail++;
	echo "  FAIL  {$label}\n";
	echo "        {$why}\n";

	foreach ( $hits as $hit ) {
		echo "        {$hit}\n";
	}
}

echo "\nDate handling\n";

forbid(
	'no bare date() for date-only comparisons',
	$includes,
	'/\bdate\(\s*(format:\s*)?[\'"]Y-m-d[\'"]\s*\)/',
	'WordPress sets the PHP timezone to UTC (wp-settings.php), so date( \'Y-m-d\' ) '
	. 'returns the UTC date and expiry checks lag the site timezone by the offset. '
	. 'Use current_time( \'Y-m-d\' ).'
);

echo "\nCapability checks\n";

forbid(
	'no role names passed to current_user_can()',
	$includes,
	'/current_user_can\(\s*[\'"](administrator|editor|author|contributor|subscriber)[\'"]/',
	'current_user_can() accepts a role only by accident — the role is a key in the '
	. 'capability array — which bypasses map_meta_cap and misses differently named '
	. 'roles holding the same rights. Check a capability such as manage_options.'
);

echo "\nFunction names\n";

/**
 * Assert that every global function of the plugin starts with jpkcom_.
 *
 * Other names can belong to somebody else: up to 1.2.5 this plugin defined
 * acf_get_field_label(), a name in ACF's own namespace. The updater class is
 * shared by all JPKCom plugins and has its own test.
 *
 * @since 1.3.0
 *
 * @param string $label Human-readable check name.
 * @param array  $roots Directories and single files to scan.
 */
function functions_are_prefixed( string $label, array $roots ): void {
	global $pass, $fail;

	$found = 0;
	$hits  = [];
	$files = [];

	foreach ( $roots as $root ) {
		if ( is_file( $root ) ) {
			$files[] = $root;
		} elseif ( is_dir( $root ) ) {
			foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				$files[] = $file->getPathname();
			}
		}
	}

	foreach ( $files as $path ) {
		if ( ! str_ends_with( $path, '.php' ) || basename( $path ) === 'class-plugin-updater.php' ) {
			continue;
		}

		$tokens = array_values( array_filter(
			PhpToken::tokenize( (string) file_get_contents( $path ) ),
			static fn( PhpToken $token ): bool => ! $token->isIgnorable()
		) );

		foreach ( $tokens as $i => $token ) {
			// A closure has a parenthesis here instead of a name.
			if ( $token->is( T_FUNCTION ) && $tokens[ $i + 1 ]->is( T_STRING ) ) {
				$found++;
				if ( ! str_starts_with( $tokens[ $i + 1 ]->text, 'jpkcom_' ) ) {
					$hits[] = sprintf( '%s:%d  %s()', basename( $path ), $token->line, $tokens[ $i + 1 ]->text );
				}
			}
		}
	}

	if ( $found > 0 && empty( $hits ) ) {
		$pass++;
		echo "  PASS  {$label}\n";
		return;
	}

	$fail++;
	echo "  FAIL  {$label}\n";

	foreach ( $hits as $hit ) {
		echo "        {$hit}\n";
	}
}

functions_are_prefixed(
	'every function starts with jpkcom_',
	[ $root . '/includes', $root . '/templates', $root . '/debug-templates', $root . '/jpkcom-acf-references.php' ]
);

printf( "\n  %d passed, %d failed\n", $pass, $fail );

exit( $fail > 0 ? 1 : 0 );
