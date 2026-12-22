<?php
/**
 * Build Free and PRO archives from the single UA Multilang source.
 *
 * Usage: php build/package.php
 */
$root = dirname(__DIR__);
$source_file = $root . '/UA-Multilang.php';
$readme_file = $root . '/readme.txt';
$dist = $root . '/dist';

if ( ! is_file( $source_file ) || ! is_file( $readme_file ) ) {
	fwrite( STDERR, "Missing plugin source or readme.txt\n" );
	exit( 1 );
}
if ( ! class_exists( 'ZipArchive' ) ) {
	fwrite( STDERR, "PHP ZipArchive extension is required.\n" );
	exit( 1 );
}

$source = file_get_contents( $source_file );
$readme = file_get_contents( $readme_file );
if ( false === $source || false === $readme ) {
	fwrite( STDERR, "Unable to read plugin source files.\n" );
	exit( 1 );
}

$updater_marker = "/**\n * GitHub Releases updater. Uses the UAServer plugin-update flow.\n */";
$updater_at = strpos( $source, $updater_marker );
if ( false === $updater_at ) {
	fwrite( STDERR, "GitHub updater block was not found; refusing to build incomplete archives.\n" );
	exit( 1 );
}

$free_source = substr( $source, 0, $updater_at );
$free_source = preg_replace( '/^[ \t]*\* Update URI:.*\R/m', '', $free_source );
$free_source = str_replace(
	"if ( ! defined( 'UA_MULTILANG_EDITION' ) ) { define( 'UA_MULTILANG_EDITION', 'pro' ); }",
	"define( 'UA_MULTILANG_EDITION', 'free' );",
	$free_source
);
$free_readme = str_replace(
	array( 'GitHub Releases updater', 'UA Multilang PRO' ),
	array( 'WordPress.org automatic updates', 'UA Multilang PRO' ),
	$readme
);

$profiles = array(
	'free' => array(
		'php' => $free_source,
		'readme' => $free_readme,
		'zip' => $dist . '/ua-multilang-free.zip',
	),
	'pro' => array(
		'php' => $source,
		'readme' => $readme,
		'zip' => $dist . '/ua-multilang-pro.zip',
	),
);

if ( ! is_dir( $dist ) && ! mkdir( $dist, 0775, true ) ) {
	fwrite( STDERR, "Unable to create dist directory.\n" );
	exit( 1 );
}

foreach ( $profiles as $name => $profile ) {
	$folder = $dist . '/' . $name . '/UA-Multilang';
	if ( ! is_dir( $folder ) && ! mkdir( $folder, 0775, true ) ) {
		fwrite( STDERR, "Unable to create package folder for {$name}.\n" );
		exit( 1 );
	}
	file_put_contents( $folder . '/UA-Multilang.php', $profile['php'] );
	file_put_contents( $folder . '/readme.txt', $profile['readme'] );
	$zip = new ZipArchive();
	if ( true !== $zip->open( $profile['zip'], ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
		fwrite( STDERR, "Unable to create {$profile['zip']}.\n" );
		exit( 1 );
	}
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $folder, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::LEAVES_ONLY
	);
	foreach ( $iterator as $file ) {
		if ( $file->isFile() ) {
			$local = 'UA-Multilang/' . substr( $file->getPathname(), strlen( $folder ) + 1 );
			$zip->addFile( $file->getPathname(), $local );
		}
	}
	$zip->close();
	echo strtoupper( $name ) . " package: " . $profile['zip'] . "\n";
}

$wporg = $dist . '/wporg';
if ( ! is_dir( $wporg ) && ! mkdir( $wporg, 0775, true ) ) {
	fwrite( STDERR, "Unable to create WordPress.org deploy folder.\n" );
	exit( 1 );
}
file_put_contents( $wporg . '/UA-Multilang.php', $free_source );
file_put_contents( $wporg . '/readme.txt', $free_readme );
echo "WordPress.org deploy directory: {$wporg}\n";
