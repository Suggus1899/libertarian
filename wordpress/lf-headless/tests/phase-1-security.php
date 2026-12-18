<?php
/**
 * Integration checks for the Phase 1 WordPress contract and permissions.
 * Run with LF_WP_BOOTSTRAP pointing to a local WordPress wp-load.php.
 */

$bootstrap = getenv( 'LF_WP_BOOTSTRAP' );
if ( ! $bootstrap || ! is_file( $bootstrap ) ) {
	fwrite( STDERR, "Set LF_WP_BOOTSTRAP to a local WordPress wp-load.php file.\n" );
	exit( 2 );
}

require $bootstrap;

$failures = array();
$checks   = 0;
$check    = function ( bool $condition, string $message ) use ( &$failures, &$checks ) {
	++$checks;
	if ( ! $condition ) {
		$failures[] = $message;
	}
};

$administrator_ids = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
if ( empty( $administrator_ids ) ) {
	fwrite( STDERR, "A local administrator account is required for this test.\n" );
	exit( 2 );
}

$administrator_id = (int) $administrator_ids[0];
$editor_id        = 0;
$subscriber_user_id = 0;
$contact_id       = 0;
$translation_id   = 0;

try {
	wp_set_current_user( $administrator_id );
	lf_sync_private_record_capabilities();

	$contact_type    = get_post_type_object( 'lf_contact' );
	$subscriber_type = get_post_type_object( 'lf_subscriber' );
	$check( $contact_type && false === $contact_type->show_in_rest && false === $contact_type->show_in_graphql, 'Contact records must be private from REST and GraphQL.' );
	$check( $subscriber_type && false === $subscriber_type->show_in_rest && false === $subscriber_type->show_in_graphql, 'Subscriber records must be private from REST and GraphQL.' );

	$editor_login = 'lf-phase1-' . bin2hex( random_bytes( 5 ) );
	$editor_id    = wp_insert_user(
		array(
			'user_login' => $editor_login,
			'user_pass'  => wp_generate_password( 32 ),
			'user_email' => $editor_login . '@example.invalid',
			'role'       => 'editor',
		)
	);
	if ( is_wp_error( $editor_id ) ) {
		throw new RuntimeException( $editor_id->get_error_message() );
	}
	$editor_id = (int) $editor_id;
	$subscriber_login = 'lf-phase1-viewer-' . bin2hex( random_bytes( 5 ) );
	$subscriber_user_id = wp_insert_user(
		array(
			'user_login' => $subscriber_login,
			'user_pass'  => wp_generate_password( 32 ),
			'user_email' => $subscriber_login . '@example.invalid',
			'role'       => 'subscriber',
		)
	);
	if ( is_wp_error( $subscriber_user_id ) ) {
		throw new RuntimeException( $subscriber_user_id->get_error_message() );
	}
	$subscriber_user_id = (int) $subscriber_user_id;

	$home_page = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'meta_key'       => 'lf_page_key',
			'meta_value'     => 'home',
		)
	);
	if ( ! empty( $home_page ) ) {
		update_user_meta( $editor_id, 'locale', 'es_ES' );
		wp_set_current_user( $editor_id );
		ob_start();
		lf_render_page_metabox( $home_page[0] );
		$page_metabox_es = (string) ob_get_clean();
		$check( false !== strpos( $page_metabox_es, 'Identificador estable de página' ), 'The Spanish page editor must show its stable-key label.' );

		update_user_meta( $editor_id, 'locale', 'en_US' );
		ob_start();
		lf_render_page_metabox( $home_page[0] );
		$page_metabox_en = (string) ob_get_clean();
		$check( false !== strpos( $page_metabox_en, 'Stable page identifier' ), 'The English page editor must show its stable-key label.' );
	} else {
		fwrite( STDOUT, "SKIP page editor language checks because the published home page is absent.\n" );
	}

	wp_set_current_user( $administrator_id );
	if ( ! function_exists( 'submit_button' ) ) {
		require_once ABSPATH . 'wp-admin/includes/template.php';
	}
	ob_start();
	lf_render_settings_page();
	$settings_html = (string) ob_get_clean();
	$check( false !== strpos( $settings_html, 'id="lf_secret" type="password"' ) && false !== strpos( $settings_html, 'value=""' ), 'The admin settings must render API secrets as empty password fields.' );
	$stored_secret = (string) get_option( 'lf_headless_secret', '' );
	$check( '' === $stored_secret || false === strpos( $settings_html, $stored_secret ), 'The admin settings must not render the stored API secret.' );
	$check( lf_sanitize_secret_setting( '', 'lf_headless_secret' ) === $stored_secret, 'Saving an empty secret field must preserve the stored value.' );

	$contact_id = wp_insert_post(
		array(
			'post_type'   => 'lf_contact',
			'post_status' => 'publish',
			'post_title'  => 'Phase 1 temporary record',
		),
		true
	);
	if ( is_wp_error( $contact_id ) ) {
		throw new RuntimeException( $contact_id->get_error_message() );
	}
	$contact_id = (int) $contact_id;

	$check( user_can( $administrator_id, $contact_type->cap->edit_posts ), 'Administrators must retain access to contact records.' );
	$check( user_can( $administrator_id, $contact_type->cap->read ), 'Administrators must receive the private-record read capability.' );
	$check( user_can( $administrator_id, 'read_post', $contact_id ), 'Administrators must read individual contact records.' );
	$check( ! user_can( $editor_id, $contact_type->cap->edit_posts ), 'Editors must not have the contact-record capability.' );
	$check( ! user_can( $editor_id, 'read_post', $contact_id ), 'Editors must not read individual contact records.' );
	$check( ! user_can( $editor_id, 'edit_post', $contact_id ), 'Editors must not edit individual contact records.' );
	$check( ! user_can( $subscriber_user_id, $contact_type->cap->read ), 'Users without editorial permissions must not read contact records.' );

	$registered_meta = get_registered_meta_keys( 'post', 'post' );
	$check( isset( $registered_meta['_lf_views'] ) && empty( $registered_meta['_lf_views']['show_in_rest'] ), 'The internal view counter must not be exposed in REST.' );

	$valid_data = lf_sanitize_page_data_json(
		'{"hero":{"description":"<p>Visible text</p><script>alert(1)</script>","imageUrl":"https://example.test/hero.png"}}',
		'home'
	);
	$check( ! is_wp_error( $valid_data ), 'A valid page payload should pass server validation.' );
	if ( ! is_wp_error( $valid_data ) ) {
		$decoded = json_decode( $valid_data, true );
		$check( false === strpos( $decoded['hero']['description'], '<script' ), 'Rich text must remove script tags.' );
		$check( '<p>Visible text</p>' === $decoded['hero']['description'], 'Allowed rich text should remain intact.' );
	}
	$check( is_wp_error( lf_sanitize_page_data_json( '{invalid', 'home' ) ), 'Malformed JSON must be rejected.' );
	$check( is_wp_error( lf_sanitize_page_data_json( '{"unknown":{}}', 'home' ) ), 'Unknown page sections must be rejected.' );
	$check( is_wp_error( lf_sanitize_page_data_json( '{"hero":{"imageUrl":"javascript:alert(1)"}}', 'home' ) ), 'Unsafe URL protocols must be rejected.' );

	if ( function_exists( 'pll_get_post_language' ) ) {
		$home_ids = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'any',
				'posts_per_page' => 100,
				'meta_key'       => 'lf_page_key',
				'meta_value'     => 'home',
				'fields'         => 'ids',
			)
		);
		$home_by_language = array();
		foreach ( $home_ids as $home_id ) {
			$language = (string) pll_get_post_language( (int) $home_id );
			if ( in_array( $language, array( 'es', 'en' ), true ) ) {
				$home_by_language[ $language ] = (int) $home_id;
			}
		}
		if ( isset( $home_by_language['es'] ) ) {
			$translation_id = wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'draft',
					'post_title'  => 'Phase 1 temporary English translation',
					'post_author' => $editor_id,
				),
				true
			);
			if ( is_wp_error( $translation_id ) ) {
				throw new RuntimeException( $translation_id->get_error_message() );
			}
			$translation_id = (int) $translation_id;
			$server = rest_get_server();
			if ( ! isset( $server->get_routes()['/wp/v2/pages/(?P<id>[\d]+)'] ) ) {
				do_action( 'rest_api_init', $server );
			}
			wp_set_current_user( $editor_id );
			$save_request = new WP_REST_Request( 'POST', '/wp/v2/pages/' . $translation_id );
			$save_request->set_param( 'id', $translation_id );
			$save_request->set_param( 'lf_lang', 'en' );
			$save_request->set_param( 'meta', array( 'lf_page_key' => 'home', 'lf_page_data' => '{"hero":{"h1":"English test"}}' ) );
			$save_response = rest_do_request( $save_request );
			$save_error_data = $save_response->get_data();
			$check( $save_response->get_status() < 400, 'An Editor must save an English page through WordPress REST. HTTP ' . $save_response->get_status() . ' ' . (string) ( $save_error_data['message'] ?? '' ) );
			$check( 'home' === get_post_meta( $translation_id, 'lf_page_key', true ), 'The REST page write must preserve the stable page key.' );
			$check( 'en' === pll_get_post_language( $translation_id ), 'The REST page write must preserve the requested language.' );
			$check( 1 === (int) get_post_meta( $translation_id, 'lf_page_data_version', true ), 'The REST page write must persist its contract version.' );
			$stored_page_data = (string) get_post_meta( $translation_id, 'lf_page_data', true );
			$previous_post     = $_POST;
			$_POST             = array(
				'lf_meta_nonce' => wp_create_nonce( 'lf_save_meta' ),
				'lf_page_key'   => 'home',
				'lf_page_data'  => '{"hero":{"h1":"Saved from the admin control"}}',
			);
			try {
				do_action( 'save_post', $translation_id, get_post( $translation_id ), true );
			} finally {
				$_POST = $previous_post;
			}
			$stored_page_data = (string) get_post_meta( $translation_id, 'lf_page_data', true );
			$check( false !== strpos( $stored_page_data, 'Saved from the admin control' ), 'A nonce-protected admin save must persist the English page data.' );
			$check( 1 === (int) get_post_meta( $translation_id, 'lf_page_data_version', true ), 'The admin save must preserve its contract version.' );

			$invalid_request = new WP_REST_Request( 'POST', '/wp/v2/pages/' . $translation_id );
			$invalid_request->set_param( 'id', $translation_id );
			$invalid_request->set_param( 'meta', array( 'lf_page_key' => 'home', 'lf_page_data' => '{"unknown":{}}' ) );
			$invalid_response = rest_do_request( $invalid_request );
			$check( $invalid_response->get_status() >= 400, 'The REST page write must reject an unknown section.' );
			$check( $stored_page_data === (string) get_post_meta( $translation_id, 'lf_page_data', true ), 'A rejected REST write must not replace saved page data.' );

			$key_change_request = new WP_REST_Request( 'POST', '/wp/v2/pages/' . $translation_id );
			$key_change_request->set_param( 'id', $translation_id );
			$key_change_request->set_param( 'meta', array( 'lf_page_key' => 'contacto' ) );
			$key_change_response = rest_do_request( $key_change_request );
			$check( $key_change_response->get_status() >= 400, 'The REST page write must reject changing a stable page key.' );
			$check( 'home' === get_post_meta( $translation_id, 'lf_page_key', true ), 'A rejected key change must preserve the existing page key.' );

			$check( ! lf_page_key_has_conflict( 'home', $home_by_language['es'], 'es' ), 'An English translation may share the Spanish page key.' );
			$check( ! lf_page_key_has_conflict( 'home', $translation_id, 'en' ), 'The Spanish source may share the English translation key.' );
			$check( lf_page_key_has_conflict( 'home', 0, 'es' ), 'A second page in Spanish must not reuse the page key.' );
			wp_set_current_user( $administrator_id );
		} else {
			fwrite( STDOUT, "SKIP translated page-key checks because the Spanish home page is not present.\n" );
		}
	}

	$server = rest_get_server();
	if ( ! isset( $server->get_routes()['/lf/v1/migrate/find'] ) ) {
		do_action( 'rest_api_init', $server );
	}

	wp_set_current_user( $editor_id );
	$private_route = new WP_REST_Request( 'GET', '/lf/v1/migrate/find' );
	$private_route->set_param( 'post_type', 'lf_contact' );
	$private_route->set_param( 'slug', 'phase-1-temporary-record' );
	$private_response = rest_do_request( $private_route );
	$check( $private_response->get_status() >= 400, 'Editors must not use private migration lookup routes.' );

	$rest_private_type = rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/lf_contact' ) );
	$check( 404 === $rest_private_type->get_status(), 'The private contact type must not have a public REST collection route.' );

	wp_set_current_user( $subscriber_user_id );
	$no_permission_response = rest_do_request( $private_route );
	$check( $no_permission_response->get_status() >= 400, 'Users without editorial permissions must not use private migration routes.' );

	wp_set_current_user( $administrator_id );
	$settings_request = new WP_REST_Request( 'GET', '/wp/v2/settings' );
	$settings_request->set_param( 'context', 'edit' );
	$settings_response = rest_do_request( $settings_request );
	$settings_data     = $settings_response->get_data();
	$check( is_array( $settings_data ) && ! array_key_exists( 'lf_headless_secret', $settings_data ), 'The server secret must not be exposed by the WordPress settings REST route.' );

	$graphql_query = 'query { lfContacts(first: 1) { nodes { databaseId } } lfSubscribers(first: 1) { nodes { databaseId } } lfHeadlessSecret }';
	$graphql_response = wp_remote_post(
		home_url( '/graphql' ),
		array(
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( array( 'query' => $graphql_query ) ),
			'timeout' => 10,
		)
	);
	$graphql_body = is_wp_error( $graphql_response ) ? array() : json_decode( wp_remote_retrieve_body( $graphql_response ), true );
	$graphql_errors = array_map(
		static fn( $error ) => (string) ( $error['message'] ?? '' ),
		is_array( $graphql_body['errors'] ?? null ) ? $graphql_body['errors'] : array()
	);
	$check( false === is_wp_error( $graphql_response ) && 200 === wp_remote_retrieve_response_code( $graphql_response ), 'The public GraphQL endpoint must be reachable for schema checks.' );
	$check( count( array_filter( $graphql_errors, static fn( $message ) => false !== strpos( $message, 'lfContacts' ) ) ) > 0, 'The public schema must not expose contact records.' );
	$check( count( array_filter( $graphql_errors, static fn( $message ) => false !== strpos( $message, 'lfSubscribers' ) ) ) > 0, 'The public schema must not expose subscriber records.' );
	$check( count( array_filter( $graphql_errors, static fn( $message ) => false !== strpos( $message, 'lfHeadlessSecret' ) ) ) > 0, 'The public schema must not expose server settings.' );

	$published_home_ids = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'meta_key'       => 'lf_page_key',
			'meta_value'     => 'home',
			'fields'         => 'ids',
		)
	);
	if ( ! empty( $published_home_ids ) ) {
		$page_id = (int) $published_home_ids[0];
		$page_query = sprintf( 'query { page(id: %d, idType: DATABASE_ID) { lfPageKey lfPageDataVersion } }', $page_id );
		$page_response = wp_remote_post(
			home_url( '/graphql' ),
			array(
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( array( 'query' => $page_query ) ),
				'timeout' => 10,
			)
		);
		$page_body = is_wp_error( $page_response ) ? array() : json_decode( wp_remote_retrieve_body( $page_response ), true );
		$check( ! is_wp_error( $page_response ) && 200 === wp_remote_retrieve_response_code( $page_response ), 'The public page query must remain available.' );
		$check( 'home' === ( $page_body['data']['page']['lfPageKey'] ?? null ), 'The public schema must retain the stable page key.' );
		$check( lf_page_data_contract_version() === (int) ( $page_body['data']['page']['lfPageDataVersion'] ?? 0 ), 'The public schema must expose the active page-data version.' );
	} else {
		fwrite( STDOUT, "SKIP public page GraphQL checks because the published home page is absent.\n" );
	}

	$page_contract = lf_page_data_contract();
	$check( 1 === (int) ( $page_contract['version'] ?? 0 ), 'The shared page contract must expose a positive current version.' );
} catch ( Throwable $error ) {
	$failures[] = 'Integration test aborted: ' . $error->getMessage();
} finally {
	wp_set_current_user( $administrator_id );
	if ( $contact_id ) {
		wp_delete_post( $contact_id, true );
	}
	if ( $translation_id ) {
		wp_delete_post( $translation_id, true );
	}
	if ( $editor_id ) {
		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		wp_delete_user( $editor_id );
	}
	if ( $subscriber_user_id ) {
		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		wp_delete_user( $subscriber_user_id );
	}
}

if ( ! empty( $failures ) ) {
	fwrite( STDERR, implode( "\n", array_map( static fn( $failure ) => 'FAIL ' . $failure, $failures ) ) . "\n" );
	fwrite( STDERR, sprintf( "%d checks, %d failures.\n", $checks, count( $failures ) ) );
	exit( 1 );
}

fwrite( STDOUT, sprintf( "PASS %d Phase 1 WordPress checks.\n", $checks ) );
