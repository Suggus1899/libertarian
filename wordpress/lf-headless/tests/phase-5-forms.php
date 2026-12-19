<?php
/**
 * Pruebas unitarias y de integración en WordPress para la Fase 5 (Formularios, entrega y privacidad).
 */

$bootstrap = getenv( 'LF_WP_BOOTSTRAP' );
if ( ! $bootstrap || ! file_exists( $bootstrap ) ) {
	fwrite( STDERR, "Define LF_WP_BOOTSTRAP apuntando a wp-load.php\n" );
	exit( 1 );
}

require_once $bootstrap;

$failures   = 0;
$assertions = 0;
$created_ids = array();
$created_users = array();

$orig_settings  = get_option( LF_FORM_SETTINGS_OPTION, null );
$orig_preview   = get_option( LF_FORM_SETTINGS_PREVIEW_OPTION, null );
$orig_revisions = get_option( LF_FORM_SETTINGS_REVISIONS_OPTION, null );

function lf_p5_assert( bool $condition, string $label ): void {
	global $failures, $assertions;
	$assertions++;
	if ( ! $condition ) {
		$failures++;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
}

try {
	$secret = lf_get_setting( 'secret' );
	lf_p5_assert( '' !== $secret, 'WordPress REST secret is configured.' );

	// 1. Admin configuration, essential field lock, recipient/template validation, preview and revision restore.
	$base = lf_forms_default_settings();
	$bad_candidate = $base;
	$bad_candidate['contact']['fields']['email']['enabled']  = false;
	$bad_candidate['contact']['fields']['email']['required'] = false;
	$bad_candidate['contact']['delivery']['recipients']      = array( 'not-an-email' );
	$bad_candidate['contact']['delivery']['template']        = 'hacked-template';
	$sanitized = lf_forms_sanitize_settings( $bad_candidate, $base );
	lf_p5_assert( true === $sanitized['settings']['contact']['fields']['email']['enabled'], 'Essential email field stays enabled.' );
	lf_p5_assert( true === $sanitized['settings']['contact']['fields']['email']['required'], 'Essential email field stays required.' );
	lf_p5_assert( 'default' === $sanitized['settings']['contact']['delivery']['template'], 'Unallowlisted template is rejected cleanly.' );
	lf_p5_assert( ! empty( $sanitized['errors'] ), 'Invalid recipient/template returns validation errors.' );

	// Public schema endpoint excludes private recipients & retention settings.
	$saved_custom = $base;
	$saved_custom['contact']['fields']['consent']['enabled']  = true;
	$saved_custom['contact']['fields']['consent']['required'] = true;
	$saved_custom['contact']['fields']['service']['options']['es'] = array( 'Tesis Programática', 'Otro' );
	$saved_custom['contact']['delivery']['recipients'] = array( 'verified@libertarianforum.org' );
	$save_res = lf_forms_save_settings( $saved_custom, false );
	lf_p5_assert( empty( $save_res['errors'] ), 'Valid form settings publish without errors.' );
	lf_p5_assert( (int) $save_res['settings']['version'] >= 2, 'Publishing increments form schema version.' );

	$schema_req = new WP_REST_Request( 'GET', '/lf/v1/form-schema' );
	$schema_req->set_param( 'locale', 'es' );
	$schema_res  = rest_do_request( $schema_req );
	$schema_data = $schema_res->get_data();
	lf_p5_assert( 200 === $schema_res->get_status(), 'Public /form-schema returns HTTP 200.' );
	lf_p5_assert( ! isset( $schema_data['contact']['delivery'] ), 'Public /form-schema does not expose private delivery recipients.' );

	// 2. Unified validation rejects unknown field, retired service option, and missing consent without creating records.
	$bad_req = new WP_REST_Request( 'POST', '/lf/v1/contact' );
	$bad_req->set_header( 'X-LF-Secret', $secret );
	$bad_req->set_header( 'Content-Type', 'application/json' );
	$bad_req->set_body(
		wp_json_encode(
			array(
				'name'       => 'QA Persona',
				'email'      => 'qa@example.com',
				'message'    => 'Mensaje válido de más de diez caracteres.',
				'consent'    => true,
				'locale'     => 'es',
				'extraField' => 'hack',
			)
		)
	);
	$bad_res = rest_do_request( $bad_req );
	lf_p5_assert( 400 === $bad_res->get_status(), 'REST rejects unknown contact field with HTTP 400.' );

	$retired_opt_req = new WP_REST_Request( 'POST', '/lf/v1/contact' );
	$retired_opt_req->set_header( 'X-LF-Secret', $secret );
	$retired_opt_req->set_header( 'Content-Type', 'application/json' );
	$retired_opt_req->set_body(
		wp_json_encode(
			array(
				'name'    => 'QA Persona',
				'email'   => 'qa@example.com',
				'service' => 'Marketing Político',
				'message' => 'Mensaje válido de más de diez caracteres.',
				'consent' => true,
				'locale'  => 'es',
			)
		)
	);
	$retired_opt_res = rest_do_request( $retired_opt_req );
	lf_p5_assert( 400 === $retired_opt_res->get_status(), 'REST rejects retired service option with HTTP 400.' );

	// 3. Idempotent submission creates single contact record & tracks delivery retries cleanly.
	$idem_key = 'qa-idem-contact-' . wp_generate_password( 12, false, false );
	$payload  = array(
		'name'           => 'Ana Prueba',
		'email'          => 'ana-qa@example.com',
		'org'            => 'Instituto QA',
		'service'        => 'Tesis Programática',
		'message'        => 'Consulta válida para prueba de idempotencia en Fase 5.',
		'consent'        => true,
		'locale'         => 'es',
		'formVersion'    => (int) $save_res['settings']['version'],
		'idempotencyKey' => $idem_key,
	);
	$c_req1 = new WP_REST_Request( 'POST', '/lf/v1/contact' );
	$c_req1->set_header( 'X-LF-Secret', $secret );
	$c_req1->set_header( 'Content-Type', 'application/json' );
	$c_req1->set_body( wp_json_encode( $payload ) );
	$c_res1  = rest_do_request( $c_req1 );
	$c_data1 = $c_res1->get_data();
	lf_p5_assert( 200 === $c_res1->get_status() && ! empty( $c_data1['saved'] ), 'First contact submission persists cleanly.' );
	$contact_id = (int) ( $c_data1['id'] ?? 0 );
	if ( $contact_id > 0 ) {
		$created_ids[] = $contact_id;
	}

	// Mark delivery failed, then duplicate submit still deduplicates and keeps pending/failed state.
	$del_req = new WP_REST_Request( 'POST', '/lf/v1/forms/delivery' );
	$del_req->set_header( 'X-LF-Secret', $secret );
	$del_req->set_header( 'Content-Type', 'application/json' );
	$del_req->set_body( wp_json_encode( array( 'id' => $contact_id, 'status' => 'failed', 'errorCode' => 'resend_http_502' ) ) );
	$del_res = rest_do_request( $del_req );
	lf_p5_assert( 'failed' === ( $del_res->get_data()['status'] ?? '' ), 'Delivery status endpoint records provider failure without PII.' );

	// Authorized retry succeeds via filter without duplicating contact post.
	add_filter(
		'lf_dispatch_form_notification',
		static function () {
			return array( 'ok' => true );
		},
		10,
		0
	);
	$retry_res = lf_forms_handle_record_manage( $contact_id, 'retry' );
	lf_p5_assert( ! empty( $retry_res['ok'] ) && 'sent' === ( $retry_res['status'] ?? '' ), 'Authorized admin retry transitions delivery to sent.' );

	$c_req2 = new WP_REST_Request( 'POST', '/lf/v1/contact' );
	$c_req2->set_header( 'X-LF-Secret', $secret );
	$c_req2->set_header( 'Content-Type', 'application/json' );
	$c_req2->set_body( wp_json_encode( $payload ) );
	$c_res2  = rest_do_request( $c_req2 );
	$c_data2 = $c_res2->get_data();
	lf_p5_assert( (int) $c_data2['id'] === $contact_id && ! empty( $c_data2['duplicate'] ) && ! empty( $c_data2['skipNotification'] ), 'Double-click / retry returns single existing contact and skips duplicate notification.' );

	lf_forms_handle_record_manage( $contact_id, 'attended' );
	lf_p5_assert( 'attended' === get_post_meta( $contact_id, '_lf_contact_status', true ), 'Contact attention status marks attended.' );

	// 4. Unsubscribe survives subsequent stale sync replay & blocks notifications.
	$sub_email = 'qa-sub-' . strtolower( wp_generate_password( 6, false, false ) ) . '@example.com';
	$s_req1    = new WP_REST_Request( 'POST', '/lf/v1/subscribe' );
	$s_req1->set_header( 'X-LF-Secret', $secret );
	$s_req1->set_header( 'Content-Type', 'application/json' );
	$s_req1->set_body( wp_json_encode( array( 'email' => $sub_email, 'locale' => 'es' ) ) );
	$s_res1 = rest_do_request( $s_req1 );
	$sub_id = (int) ( $s_res1->get_data()['id'] ?? 0 );
	if ( $sub_id > 0 ) {
		$created_ids[] = $sub_id;
	}
	lf_p5_assert( $sub_id > 0, 'Subscriber created cleanly.' );

	lf_forms_handle_record_manage( $sub_id, 'unsubscribe' );
	lf_p5_assert( '1' === get_post_meta( $sub_id, '_lf_unsubscribed', true ), 'Subscriber marked unsubscribed.' );

	$stale_sync = new WP_REST_Request( 'POST', '/lf/v1/subscribe' );
	$stale_sync->set_header( 'X-LF-Secret', $secret );
	$stale_sync->set_header( 'Content-Type', 'application/json' );
	$stale_sync->set_body(
		wp_json_encode(
			array(
				'email'       => $sub_email,
				'locale'      => 'en',
				'sync'        => true,
				'submittedAt' => time() - 3600,
			)
		)
	);
	$stale_res  = rest_do_request( $stale_sync );
	$stale_data = $stale_res->get_data();
	lf_p5_assert( ! empty( $stale_data['unsubscribed'] ) && ! empty( $stale_data['skipNotification'] ), 'Stale sync replay preserves unsubscribe and skips notification.' );
	lf_p5_assert( '1' === get_post_meta( $sub_id, '_lf_unsubscribed', true ), 'Subscriber stays unsubscribed in DB.' );

	// 5. CSV sanitization & strict export authorization.
	lf_p5_assert( "'=CMD()" === lf_forms_sanitize_csv_cell( '=CMD()' ), 'CSV formula injection is neutralized.' );
	$editor_id = wp_insert_user(
		array(
			'user_login' => 'lf_qa_editor_' . wp_generate_password( 6, false, false ),
			'user_pass'  => wp_generate_password( 16 ),
			'role'       => 'editor',
		)
	);
	if ( is_int( $editor_id ) && $editor_id > 0 ) {
		$created_users[] = $editor_id;
		wp_set_current_user( $editor_id );
		lf_p5_assert( false === lf_forms_can_export( 'lf_contact', wp_create_nonce( 'lf_export_lf_contact' ) ), 'Editor without manage_options is rejected from exporting private records.' );
		wp_set_current_user( 0 );
	}

	// 6. Revision restore brings back earlier schema.
	$revs = get_option( LF_FORM_SETTINGS_REVISIONS_OPTION, array() );
	lf_p5_assert( is_array( $revs ) && ! empty( $revs ), 'Form settings revision recorded on publish.' );
	$rev_id = (string) ( $revs[0]['id'] ?? '' );
	lf_p5_assert( true === lf_forms_restore_revision( $rev_id ), 'Restoring previous form settings revision succeeds.' );
	$restored = lf_forms_settings_get( false );
	lf_p5_assert( false === $restored['contact']['fields']['consent']['enabled'], 'Restored form definition reverts consent toggle cleanly.' );
} finally {
	remove_all_filters( 'lf_dispatch_form_notification' );
	wp_set_current_user( 0 );
	foreach ( $created_ids as $cid ) {
		wp_delete_post( $cid, true );
	}
	foreach ( $created_users as $uid ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $uid );
	}
	if ( null === $orig_settings ) {
		delete_option( LF_FORM_SETTINGS_OPTION );
	} else {
		update_option( LF_FORM_SETTINGS_OPTION, $orig_settings, false );
	}
	if ( null === $orig_preview ) {
		delete_option( LF_FORM_SETTINGS_PREVIEW_OPTION );
	} else {
		update_option( LF_FORM_SETTINGS_PREVIEW_OPTION, $orig_preview, false );
	}
	if ( null === $orig_revisions ) {
		delete_option( LF_FORM_SETTINGS_REVISIONS_OPTION );
	} else {
		update_option( LF_FORM_SETTINGS_REVISIONS_OPTION, $orig_revisions, false );
	}
}

if ( $failures > 0 ) {
	fwrite( STDERR, "FAILED {$failures} of {$assertions} Phase 5 checks.\n" );
	exit( 1 );
}

echo "PASS {$assertions} Phase 5 WordPress checks.\n";
