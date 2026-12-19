<?php
/**
 * CLI only. Exercise WPGraphQL against a disposable copy of the LocalWP database.
 * Run with LF_WP_BOOTSTRAP set to the site's wp-load.php.
 */
if ( 'cli' !== PHP_SAPI || ! is_file( getenv( 'LF_WP_BOOTSTRAP' ) ) ) {
	exit( 2 );
}
define( 'DISABLE_WP_CRON', true );
define( 'GRAPHQL_REQUEST', true );
$_SERVER['REQUEST_URI'] = '/graphql';
$_SERVER['HTTP_HOST'] = 'libertarian-cms.local';
$_SERVER['HTTP_X_LF_SKIP_WEBHOOK'] = '1';
require getenv( 'LF_WP_BOOTSTRAP' );
if ( 'local' !== wp_get_environment_type() || 'libertarian-cms.local' !== wp_parse_url( get_option( 'siteurl' ), PHP_URL_HOST )
	|| wp_using_ext_object_cache() || ! preg_match( '/^[\w-]+$/', DB_NAME ) ) {
	exit( 2 );
}

function lf_check( $ok, $label ) {
	if ( ! $ok ) {
		throw new RuntimeException( $label );
	}
	echo "OK $label\n";
}

function lf_scan( $field, $lang ) {
	$after = null;
	$ids = array();
	$order = 'posts' === $field ? 'DATE, order: DESC' : 'MENU_ORDER, order: ASC';
	$query = 'query Check($after:String){' . $field . '(first:50,after:$after,where:{status:PUBLISH,language:' . strtoupper( $lang ) .
		',orderby:{field:' . $order . '}}){pageInfo{hasNextPage endCursor} edges{cursor node{databaseId status language{slug} lfVisible}}}}';
	do {
		$result = graphql( array( 'query' => $query, 'variables' => array( 'after' => $after ) ) );
		if ( ! empty( $result['errors'] ) ) {
			throw new RuntimeException( wp_json_encode( $result['errors'] ) );
		}
		$page = $result['data'][ $field ];
		foreach ( $page['edges'] as $edge ) {
			$n = $edge['node'];
			if ( 'publish' !== $n['status'] || $lang !== $n['language']['slug'] || in_array( $n['databaseId'], $ids, true ) ) {
				throw new RuntimeException( "Duplicate or wrong language/status in $field" );
			}
			if ( $n['lfVisible'] ) {
				$ids[] = $n['databaseId'];
			}
		}
		$next = $page['pageInfo']['endCursor'];
		if ( $page['pageInfo']['hasNextPage'] && ( ! $next || $next === $after ) ) {
			throw new RuntimeException( "Stalled cursor in $field" );
		}
		$after = $next;
	} while ( $page['pageInfo']['hasNextPage'] );
	return $ids;
}

global $wpdb;
$copy = 'lf_phase4_' . bin2hex( random_bytes( 6 ) );
lf_check( false !== $wpdb->query( "CREATE DATABASE `$copy`" ), 'create isolated database' );
try {
	$source = DB_NAME;
	foreach ( $wpdb->get_col( 'SHOW TABLES' ) as $table ) {
		if ( ! preg_match( '/^\w+$/', $table ) || ! str_starts_with( $table, $wpdb->prefix ) ) {
			continue;
		}
		if ( false === $wpdb->query( "CREATE TABLE `$copy`.`$table` LIKE `$source`.`$table`" ) ||
			false === $wpdb->query( "INSERT INTO `$copy`.`$table` SELECT * FROM `$source`.`$table`" ) ) {
			throw new RuntimeException( 'Copy failed' );
		}
	}
	$wpdb->select( $copy );
	lf_check( $copy === $wpdb->get_var( 'SELECT DATABASE()' ), 'selected disposable copy' );
	add_filter( 'pre_http_request', static fn() => new WP_Error( 'offline' ) );
	add_filter( 'pre_wp_mail', '__return_false' );
	$wpdb->query( "UPDATE $wpdb->posts SET post_status='draft' WHERE post_type IN ('post','lf_team','lf_resource','lf_service')" );
	wp_cache_flush();
	$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0];
	wp_set_current_user( $admin->ID );
	wp_defer_term_counting( true );
	$fixtures = array();
	foreach ( array( 'es', 'en' ) as $lang ) {
		foreach ( array( 'post' => 101, 'lf_team' => 51, 'lf_service' => 51, 'lf_resource' => 51 ) as $type => $count ) {
			for ( $i = 1; $i <= $count; $i++ ) {
				$id = wp_insert_post( array(
					'post_type' => $type, 'post_status' => 'publish', 'post_title' => "QA $type $lang $i",
					'post_date' => '2024-06-01 12:00:00', 'menu_order' => intdiv( $i, 3 ),
				), true, false );
				if ( is_wp_error( $id ) ) {
					throw new RuntimeException( $id->get_error_message() );
				}
				pll_set_post_language( $id, $lang );
				$fixtures[ $lang ][ $type ][] = $id;
			}
			echo "$type $lang $count\n";
		}
	}
	wp_defer_term_counting( false );
	$post = $fixtures['es']['post'][0];
	$other = $fixtures['es']['post'][1];
	$_POST = array(
		'lf_meta_nonce' => wp_create_nonce( 'lf_save_meta' ), 'lf_custom_author' => 'Autor QA',
		'lf_publication_nonce' => wp_create_nonce( 'lf_publication_' . $post ),
		'lf_related' => array( $post, $other, $fixtures['en']['post'][0] ),
		'lf_hide_toc' => '1', 'lf_share' => array( 'copy', 'unknown' ),
	);
	do_action( 'save_post', $post, get_post( $post ), true );
	lf_check( 'Autor QA' === get_post_meta( $post, 'custom_author', true ), 'change author' );
	lf_check( array( $other ) === array_column( lf_related_posts( $post ), 'databaseId' ), 'only same-language relations' );
	lf_check( get_post_meta( $post, '_lf_hide_toc', true ) && array( 'copy' ) === lf_share_channels( $post ), 'index and networks' );
	$resource = $fixtures['es']['lf_resource'][50];
	$external = 'https://example.org/document.pdf';
	update_post_meta( $resource, 'lf_file_url', $external );
	$_POST = array( 'lf_meta_nonce' => wp_create_nonce( 'lf_save_meta' ) );
	foreach ( array( 1, 2 ) as $i ) {
		$file = wp_insert_attachment( array( 'post_title' => "PDF $i", 'post_mime_type' => 'application/pdf', 'post_status' => 'inherit' ) );
		update_post_meta( $file, '_wp_attached_file', "qa-$i.pdf" );
		update_post_meta( $file, '_wp_attachment_metadata', array( 'filesize' => $i * 1024 ) );
		$_POST['lf_pdf'] = $file;
		do_action( 'save_post', $resource, get_post( $resource ), true );
		$info = lf_resource_file( $resource );
		lf_check( str_ends_with( $info['lf_file_url'], "qa-$i.pdf" ) && 'PDF' === $info['lf_format'] && size_format( $i * 1024, 1 ) === $info['lf_size'], "select PDF $i" );
	}
	$_POST['lf_pdf'] = '0';
	do_action( 'save_post', $resource, get_post( $resource ), true );
	lf_check( $external === lf_resource_file( $resource )['lf_file_url'] && get_post( $file ), 'restore external link without deleting media' );
	require_once ABSPATH . 'wp-admin/includes/post.php';
	$_POST = array(
		'post_ID' => $resource, 'menu_order' => '-1',
		'lf_publication_nonce' => wp_create_nonce( 'lf_publication_' . $resource ),
		'lf_related' => array( $other ), 'lf_hidden' => 1,
	);
	edit_post();
	lf_check( -1 === get_post( $resource )->menu_order && get_post_meta( $resource, '_lf_hidden', true )
		&& array( $other ) === array_column( lf_related_posts( $resource ), 'databaseId' ), 'save native order, visibility and relations' );
	unset( $_POST['lf_hidden'] );
	edit_post();
	$_POST = array();
	wp_set_current_user( 0 );
	foreach ( $fixtures as $lang => $types ) {
		foreach ( array( 'post' => 'posts', 'lf_team' => 'lfTeamMembers', 'lf_resource' => 'lfResources', 'lf_service' => 'lfServices' ) as $type => $field ) {
			$found = lf_scan( $field, $lang );
			if ( 'lf_resource' === $type && 'es' === $lang ) {
				lf_check( $resource === $found[0], 'native order reflected in WPGraphQL' );
			}
			lf_check( count( $found ) === count( $types[ $type ] ) && ! array_diff( $types[ $type ], $found ), "$lang $field " . count( $found ) . ' public records' );
		}
	}
	foreach ( $fixtures['es']['lf_team'] as $id ) {
		update_post_meta( $id, '_lf_hidden', true );
	}
	lf_check( ! lf_scan( 'lfTeamMembers', 'es' ) && 51 === count( lf_scan( 'lfTeamMembers', 'en' ) ), 'empty team only in Spanish' );
} finally {
	wp_cache_flush();
	lf_check( false !== $wpdb->query( "DROP DATABASE `$copy`" ), 'removed disposable copy' );
}
