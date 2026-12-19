<?php
/**
 * Pruebas unitarias y de integración en WordPress para la Fase 7 (Vista previa firmada, webhook, sitemap público).
 */

$bootstrap = getenv( 'LF_WP_BOOTSTRAP' );
if ( ! $bootstrap || ! file_exists( $bootstrap ) ) {
	fwrite( STDERR, "Define LF_WP_BOOTSTRAP apuntando a wp-load.php\n" );
	exit( 1 );
}

require_once $bootstrap;

$failures    = 0;
$assertions  = 0;
$created_ids = array();
$orig_log     = get_option( LF_WEBHOOK_LOG_OPTION, null );
$orig_revoked = get_option( LF_REVOKED_PREVIEW_NONCES_OPT, null );

function lf_p7_assert( bool $condition, string $label ): void {
	global $failures, $assertions;
	$assertions++;
	if ( ! $condition ) {
		$failures++;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
}

try {
	$_SERVER['HTTP_X_LF_SKIP_TRANSLATE'] = '1';
	$secret = lf_get_setting( 'secret' );

	// 1. Signed preview tokens for posts, dynamic pages, collections, and site-settings.
	$draft_post = wp_insert_post(
		array(
			'post_type'   => 'post',
			'post_status' => 'draft',
			'post_title'  => 'Borrador QA7',
			'post_name'   => 'borrador-qa7',
		)
	);
	$created_ids[] = $draft_post;
	pll_set_post_language( $draft_post, 'es' );

	$post_preview_url = get_preview_post_link( get_post( $draft_post ) );
	lf_p7_assert( false !== strpos( $post_preview_url, 'token=' ) && false === strpos( $post_preview_url, 'secret=' ), 'Post preview link uses signed token instead of raw secret.' );

	$draft_service = wp_insert_post(
		array(
			'post_type'   => 'lf_service',
			'post_status' => 'draft',
			'post_title'  => 'Servicio Borrador QA7',
		)
	);
	$created_ids[] = $draft_service;
	pll_set_post_language( $draft_service, 'en' );
	$svc_preview_url = get_preview_post_link( get_post( $draft_service ) );
	parse_str( (string) wp_parse_url( $svc_preview_url, PHP_URL_QUERY ), $svc_qs );
	lf_p7_assert( ! empty( $svc_qs['token'] ), 'CPT service draft generates signed preview URL.' );

	$payload_parts = explode( '.', (string) $svc_qs['token'] );
	$decoded       = json_decode( (string) base64_decode( strtr( $payload_parts[0], '-_', '+/' ) ), true );
	lf_p7_assert( is_array( $decoded ) && 'lf_service' === ( $decoded['postType'] ?? '' ) && false !== strpos( (string) ( $decoded['target'] ?? '' ), '/en/services?preview_highlight=' . $draft_service ), 'CPT preview targets its localized collection listing with highlight.' );

	// Revocation check via /lf/v1/preview-verify
	$nonce = (string) ( $decoded['nonce'] ?? '' );
	lf_revoke_preview_nonce( $nonce );
	$rev_req = new WP_REST_Request( 'GET', '/lf/v1/preview-verify' );
	$rev_req->set_header( 'X-LF-Secret', $secret );
	$rev_req->set_param( 'nonce', $nonce );
	$rev_req->set_param( 'id', $draft_service );
	$rev_req->set_param( 'postType', 'lf_service' );
	$rev_res = rest_do_request( $rev_req );
	lf_p7_assert( 403 === $rev_res->get_status(), 'Revoked preview nonce returns HTTP 403.' );

	// 2. /lf/v1/public-pages strictly excludes drafts and unpublished pages.
	$draft_page = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'draft',
			'post_title'  => 'Borrador Pagina QA7',
			'post_name'   => 'borrador-pagina-qa7',
		)
	);
	$created_ids[] = $draft_page;
	pll_set_post_language( $draft_page, 'es' );

	$pub_req  = new WP_REST_Request( 'GET', '/lf/v1/public-pages' );
	$pub_res  = rest_do_request( $pub_req );
	$pub_data = $pub_res->get_data();
	$paths    = array_column( $pub_data['pages'] ?? array(), 'path' );
	lf_p7_assert( ! in_array( '/borrador-pagina-qa7', $paths, true ), 'Public sitemap endpoint strictly excludes draft pages.' );

	// 3. Failed webhook is logged and retryable cleanly.
	add_filter(
		'pre_http_request',
		static function () {
			return new WP_Error( 'http_request_failed', 'Simulated timeout' );
		}
	);
	$fail_res = lf_send_revalidate_webhook_payload( array( 'postType' => 'post', 'slug' => 'borrador-qa7', 'action' => 'publish' ), 'qa_fail' );
	remove_all_filters( 'pre_http_request' );
	lf_p7_assert( false === $fail_res['ok'] && ! empty( $fail_res['errorCode'] ), 'Failed webhook delivery returns structured non-OK outcome.' );

	$log = get_option( LF_WEBHOOK_LOG_OPTION, array() );
	lf_p7_assert( ! empty( $log ) && 'failed' === ( $log[0]['status'] ?? '' ), 'Failed webhook is logged in WP Admin log option.' );

	add_filter(
		'pre_http_request',
		static function () {
			return array(
				'response' => array( 'code' => 200 ),
				'body'     => '{"ok":true}',
			);
		}
	);
	$ok_res = lf_send_revalidate_webhook_payload( $log[0]['payload'], 'manual_retry' );
	remove_all_filters( 'pre_http_request' );
	lf_p7_assert( true === $ok_res['ok'] && 200 === (int) $ok_res['httpStatus'], 'Retrying stored failed webhook payload succeeds with HTTP 200.' );
} finally {
	remove_all_filters( 'pre_http_request' );
	unset( $_SERVER['HTTP_X_LF_SKIP_TRANSLATE'] );
	foreach ( $created_ids as $cid ) {
		wp_delete_post( $cid, true );
	}
	if ( null === $orig_log ) {
		delete_option( LF_WEBHOOK_LOG_OPTION );
	} else {
		update_option( LF_WEBHOOK_LOG_OPTION, $orig_log, false );
	}
	if ( null === $orig_revoked ) {
		delete_option( LF_REVOKED_PREVIEW_NONCES_OPT );
	} else {
		update_option( LF_REVOKED_PREVIEW_NONCES_OPT, $orig_revoked, false );
	}
}

if ( $failures > 0 ) {
	fwrite( STDERR, "FAILED {$failures} of {$assertions} Phase 7 checks.\n" );
	exit( 1 );
}

echo "PASS {$assertions} Phase 7 WordPress checks.\n";
