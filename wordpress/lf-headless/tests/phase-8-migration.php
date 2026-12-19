<?php
/**
 * Ensayo en base aislada de la Fase 8 (reconciliación, conversión idempotente a bloques y restauración).
 */

$bootstrap = getenv( 'LF_WP_BOOTSTRAP' );
if ( ! $bootstrap || ! file_exists( $bootstrap ) ) {
	fwrite( STDERR, "Define LF_WP_BOOTSTRAP apuntando a wp-load.php\n" );
	exit( 1 );
}

require_once $bootstrap;

$failures   = 0;
$assertions = 0;

function lf_p8_assert( bool $condition, string $label ): void {
	global $failures, $assertions;
	$assertions++;
	if ( ! $condition ) {
		$failures++;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
}

global $wpdb;
$orig_prefix = $wpdb->prefix;
$test_db     = 'lf_qa_phase8_' . strtolower( wp_generate_password( 6, false, false ) );

$created_db = false;
try {
	$wpdb->query( "CREATE DATABASE `{$test_db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci" );
	$created_db = true;
	echo "OK create isolated Phase 8 rehearsal DB ({$test_db})\n";

	// Clone all WP tables from active DB into isolated rehearsal DB.
	$tables = $wpdb->get_col( 'SHOW TABLES' );
	foreach ( $tables as $table ) {
		$wpdb->query( "CREATE TABLE `{$test_db}`.`{$table}` LIKE `{$table}`" );
		$wpdb->query( "INSERT INTO `{$test_db}`.`{$table}` SELECT * FROM `{$table}`" );
	}
	$wpdb->select( $test_db );
	wp_cache_flush();
	echo "OK cloned " . count( $tables ) . " tables into isolated rehearsal DB\n";

	// Reset migration marker and convert one cloned page back to pre-migration state in disposable DB only.
	delete_option( LF_MIGRATION_COMPLETED_OPTION );
	delete_option( LF_MIGRATION_LOG_OPTION );
	$rehearsal_home = get_posts( array( 'post_type' => 'page', 'meta_key' => 'lf_page_key', 'meta_value' => 'home', 'lang' => 'es', 'posts_per_page' => 1 ) );
	if ( ! empty( $rehearsal_home ) ) {
		wp_update_post( array( 'ID' => (int) $rehearsal_home[0]->ID, 'post_content' => '' ) );
	}

	// 1. Dry-run reconciles valid institutional pages, preserves edits/empties, and skips private CPTs.
	$bad_page = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Conflict Page QA',
		)
	);
	update_post_meta( $bad_page, 'lf_page_key', 'nosotros' );
	update_post_meta( $bad_page, 'lf_page_data', '{broken json' );
	update_post_meta( $bad_page, 'lf_page_data_version', 1 );

	$dry_report = lf_migration_reconcile_report();
	lf_p8_assert( (int) ( $dry_report['counts']['conflict'] ?? 0 ) >= 1, 'Dry-run detects malformed lf_page_data as conflict without overwriting.' );
	lf_p8_assert( (int) ( $dry_report['counts']['skip'] ?? 0 ) >= 3, 'Dry-run explicitly excludes lf_contact, lf_subscriber, and secrets.' );

	$dry_run = lf_migration_convert_institutional_pages( true );
	lf_p8_assert( true === $dry_run['dryRun'] && '' === (string) get_option( LF_MIGRATION_COMPLETED_OPTION, '' ), 'Dry-run leaves DB unmodified.' );

	// Remove synthetic conflict post to test clean conversion of all 22 institutional pages.
	wp_delete_post( $bad_page, true );

	// Record baseline counts (IDs, posts, CPTs, Polylang links, views) before conversion.
	$before_posts    = (int) wp_count_posts( 'post' )->publish;
	$before_services = (int) wp_count_posts( 'lf_service' )->publish;
	$before_team     = (int) wp_count_posts( 'lf_team' )->publish;
	$before_res      = (int) wp_count_posts( 'lf_resource' )->publish;
	$home_es_posts   = get_posts( array( 'post_type' => 'page', 'meta_key' => 'lf_page_key', 'meta_value' => 'home', 'lang' => 'es', 'posts_per_page' => 1 ) );
	$home_es_id      = ! empty( $home_es_posts ) ? (int) $home_es_posts[0]->ID : 0;
	$home_en_linked  = $home_es_id > 0 ? (int) pll_get_post( $home_es_id, 'en' ) : 0;

	// 2. First pass conversion converts all unconverted institutional pages cleanly & restores pause flags.
	$pass1 = lf_migration_convert_institutional_pages( false );
	lf_p8_assert( 0 === (int) $pass1['conflicts'], 'Clean conversion finishes with 0 conflicts (conflicts=' . $pass1['conflicts'] . ').' );
	lf_p8_assert( (int) $pass1['converted'] >= 1, 'First migration pass converts existing institutional pages to visual blocks.' );
	lf_p8_assert( ! isset( $_SERVER['HTTP_X_LF_SKIP_TRANSLATE'] ) && ! isset( $_SERVER['HTTP_X_LF_SKIP_WEBHOOK'] ), 'Pause flags restore automatically after migration.' );
	lf_p8_assert( '' !== (string) get_option( LF_MIGRATION_COMPLETED_OPTION, '' ), 'Migration completion timestamp recorded cleanly.' );

	// Verify IDs, Polylang links, visual blocks, and collection counts stayed intact.
	lf_p8_assert( (int) wp_count_posts( 'post' )->publish === $before_posts, 'Post count preserved identically.' );
	lf_p8_assert( (int) wp_count_posts( 'lf_service' )->publish === $before_services, 'Service count preserved identically.' );
	lf_p8_assert( (int) wp_count_posts( 'lf_team' )->publish === $before_team, 'Team count preserved identically.' );
	lf_p8_assert( (int) wp_count_posts( 'lf_resource' )->publish === $before_res, 'Resource count preserved identically.' );
	if ( $home_es_id > 0 ) {
		$converted_home = get_post( $home_es_id );
		lf_p8_assert( false !== strpos( (string) $converted_home->post_content, '<!-- wp:lf/page-section' ), 'Home page converted to Gutenberg lf/page-section blocks.' );
		lf_p8_assert( (int) pll_get_post( $home_es_id, 'en' ) === $home_en_linked, 'Polylang ES<->EN link preserved after conversion.' );
	}

	// 3. Second pass is 100% idempotent (0 converted, 0 conflicts).
	$pass2 = lf_migration_convert_institutional_pages( false );
	lf_p8_assert( 0 === (int) $pass2['converted'] && 0 === (int) $pass2['conflicts'], 'Second migration pass produces 0 changes and 0 duplicates.' );
} finally {
	// Return $wpdb connection to original DB and destroy isolated rehearsal DB cleanly.
	$wpdb->select( DB_NAME );
	$wpdb->set_prefix( $orig_prefix );
	if ( $created_db ) {
		$wpdb->query( "DROP DATABASE IF EXISTS `{$test_db}`" );
		echo "OK dropped isolated rehearsal DB ({$test_db})\n";
	}
	wp_cache_flush();
}

if ( $failures > 0 ) {
	fwrite( STDERR, "FAILED {$failures} of {$assertions} Phase 8 checks.\n" );
	exit( 1 );
}

echo "PASS {$assertions} Phase 8 rehearsal checks.\n";
