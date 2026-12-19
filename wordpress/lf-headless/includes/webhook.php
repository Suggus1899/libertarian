<?php
/**
 * Vista previa firmada de corta duración, webhook integral de revalidación,
 * registro de fallos y reintento autorizado desde WP Admin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LF_WEBHOOK_LOG_OPTION           = 'lf_webhook_log';
const LF_REVOKED_PREVIEW_NONCES_OPT   = 'lf_revoked_preview_nonces';

function lf_base64url_encode( string $raw ): string {
	return rtrim( strtr( base64_encode( $raw ), '+/', '-_' ), '=' );
}

function lf_preview_watched_types(): array {
	return array( 'post', 'page', 'lf_service', 'lf_team', 'lf_resource' );
}

function lf_sign_preview_token( array $claims, int $ttl_seconds = 900 ): string {
	$secret = lf_get_setting( 'preview_secret' );
	if ( '' === $secret ) {
		return '';
	}
	$now     = time();
	$payload = array(
		'v'        => 1,
		'id'       => isset( $claims['id'] ) ? (int) $claims['id'] : 0,
		'postType' => sanitize_key( (string) ( $claims['postType'] ?? 'post' ) ),
		'locale'   => ( 'en' === ( $claims['locale'] ?? 'es' ) ) ? 'en' : 'es',
		'target'   => (string) ( $claims['target'] ?? '/es' ),
		'iat'      => $now,
		'exp'      => $now + max( 60, $ttl_seconds ),
		'nonce'    => wp_generate_password( 12, false, false ),
	);
	$encoded = lf_base64url_encode( (string) wp_json_encode( $payload ) );
	$sig     = lf_base64url_encode( hash_hmac( 'sha256', $encoded, $secret, true ) );
	return $encoded . '.' . $sig;
}

function lf_preview_destination_for_post( WP_Post $post ): array {
	$locale = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post->ID, 'slug' ) : 'es';
	$locale = 'en' === $locale ? 'en' : 'es';

	if ( 'post' === $post->post_type ) {
		$segment = 'en' === $locale ? 'essays' : 'ensayos';
		$ident   = '' !== $post->post_name ? $post->post_name : (string) $post->ID;
		return array( $locale, '/' . $locale . '/' . $segment . '/' . rawurlencode( $ident ) );
	}

	if ( 'page' === $post->post_type ) {
		$page_key = (string) get_post_meta( $post->ID, 'lf_page_key', true );
		$system   = function_exists( 'lf_i18n_system_key_routes' ) ? lf_i18n_system_key_routes() : array();
		if ( '' !== $page_key && isset( $system[ $page_key ] ) ) {
			$seg    = $system[ $page_key ][ $locale ];
			$target = '/' . $locale . ( '' === $seg ? '' : '/' . $seg );
			return array( $locale, $target );
		}
		$uri = function_exists( 'lf_i18n_page_uri_path' )
			? lf_i18n_page_uri_path( $post )
			: trim( (string) get_page_uri( $post ), '/' );
		if ( '' !== $uri ) {
			return array( $locale, '/' . $locale . '/' . $uri );
		}
		return array( $locale, '/' . $locale );
	}

	$cpt_routes = array(
		'lf_service'  => array( 'es' => '/es/servicios', 'en' => '/en/services' ),
		'lf_team'     => array( 'es' => '/es/equipo', 'en' => '/en/team' ),
		'lf_resource' => array( 'es' => '/es/recursos', 'en' => '/en/resources' ),
	);
	$base = $cpt_routes[ $post->post_type ][ $locale ] ?? ( '/' . $locale );
	return array( $locale, $base . '?preview_highlight=' . $post->ID );
}

function lf_build_signed_preview_url( array $claims, int $ttl_seconds = 900 ): string {
	$frontend = rtrim( lf_get_setting( 'frontend_url' ), '/' );
	$token    = lf_sign_preview_token( $claims, $ttl_seconds );
	if ( '' === $frontend || '' === $token ) {
		return '';
	}
	return add_query_arg( array( 'token' => $token ), $frontend . '/api/preview' );
}

function lf_revoke_preview_nonce( string $nonce ): void {
	$nonce = preg_replace( '/[^a-zA-Z0-9_-]/', '', $nonce );
	if ( ! is_string( $nonce ) || '' === $nonce ) {
		return;
	}
	$list = get_option( LF_REVOKED_PREVIEW_NONCES_OPT, array() );
	if ( ! is_array( $list ) ) {
		$list = array();
	}
	$list[ $nonce ] = time();
	// Conserva hasta 100 revocaciones recientes.
	if ( count( $list ) > 100 ) {
		asort( $list );
		$list = array_slice( $list, -100, null, true );
	}
	update_option( LF_REVOKED_PREVIEW_NONCES_OPT, $list, false );
}

add_filter(
	'preview_post_link',
	function ( string $preview_link, WP_Post $post ) {
		if ( ! in_array( $post->post_type, lf_preview_watched_types(), true ) ) {
			return $preview_link;
		}
		if ( 'post' === $post->post_type && '' === $post->post_name && $post->ID > 0 ) {
			// Mantiene ID para borradores nuevos sin slug definitivo.
		}
		list( $locale, $target ) = lf_preview_destination_for_post( $post );
		$signed = lf_build_signed_preview_url(
			array(
				'id'       => $post->ID,
				'postType' => $post->post_type,
				'locale'   => $locale,
				'target'   => $target,
			)
		);
		return '' !== $signed ? $signed : $preview_link;
	},
	10,
	2
);

function lf_webhook_append_log( array $entry ): void {
	$log = get_option( LF_WEBHOOK_LOG_OPTION, array() );
	if ( ! is_array( $log ) ) {
		$log = array();
	}
	array_unshift( $log, $entry );
	update_option( LF_WEBHOOK_LOG_OPTION, array_slice( $log, 0, 20 ), false );
}

function lf_send_revalidate_webhook_payload( array $payload, string $trigger = 'update' ): array {
	if ( ! empty( $_SERVER['HTTP_X_LF_SKIP_WEBHOOK'] ) ) {
		return array( 'ok' => true, 'skipped' => true );
	}

	$frontend = rtrim( lf_get_setting( 'frontend_url' ), '/' );
	$secret   = lf_get_setting( 'revalidate_secret' );
	if ( '' === $frontend || '' === $secret ) {
		return array( 'ok' => false, 'error' => 'missing_config' );
	}

	$body = wp_json_encode( $payload );
	$res  = wp_remote_post(
		$frontend . '/api/revalidate',
		array(
			'blocking' => true,
			'timeout'  => 4,
			'headers'  => array(
				'Content-Type'          => 'application/json',
				'X-LF-Revalidate-Token' => $secret,
			),
			'body'     => $body,
		)
	);

	$ok        = ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res );
	$http_code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	$err_code  = '';
	if ( is_wp_error( $res ) ) {
		$err_code = sanitize_key( (string) $res->get_error_code() ) ?: 'network_error';
	} elseif ( ! $ok ) {
		$err_code = 'http_' . $http_code;
	}

	$entry_id = wp_generate_uuid4();
	lf_webhook_append_log(
		array(
			'id'         => $entry_id,
			'time'       => gmdate( 'c' ),
			'trigger'    => sanitize_key( $trigger ),
			'postType'   => sanitize_key( (string) ( $payload['postType'] ?? '' ) ),
			'status'     => $ok ? 'ok' : 'failed',
			'httpStatus' => $http_code,
			'errorCode'  => $err_code,
			'payload'    => $payload,
		)
	);

	return array(
		'ok'         => $ok,
		'httpStatus' => $http_code,
		'errorCode'  => $err_code,
		'logId'      => $entry_id,
	);
}

function lf_send_revalidate_webhook( WP_Post $post, string $action = 'update', array $extra = array() ): array {
	if ( ! in_array( $post->post_type, lf_preview_watched_types(), true ) ) {
		return array( 'ok' => true, 'skipped' => true );
	}
	$locale = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post->ID, 'slug' ) : 'es';
	$locale = 'en' === $locale ? 'en' : 'es';

	$payload = array_merge(
		array(
			'id'       => $post->ID,
			'postType' => $post->post_type,
			'action'   => $action,
			'slug'     => $post->post_name,
			'locale'   => $locale,
			'pageKey'  => 'page' === $post->post_type ? (string) get_post_meta( $post->ID, 'lf_page_key', true ) : '',
			'uriPath'  => 'page' === $post->post_type && function_exists( 'lf_i18n_page_uri_path' ) ? '/' . lf_i18n_page_uri_path( $post ) : '',
		),
		$extra
	);
	return lf_send_revalidate_webhook_payload( $payload, $action );
}

add_action(
	'transition_post_status',
	function ( string $new_status, string $old_status, WP_Post $post ) {
		if ( wp_is_post_revision( $post->ID ) || wp_is_post_autosave( $post->ID ) ) {
			return;
		}
		if ( ! in_array( $post->post_type, lf_preview_watched_types(), true ) ) {
			return;
		}
		if ( 'publish' === $new_status ) {
			$prev_slug = (string) get_post_meta( $post->ID, '_lf_last_reval_slug', true );
			$extra     = array();
			if ( '' !== $prev_slug && $prev_slug !== $post->post_name ) {
				$extra['oldSlug'] = $prev_slug;
			}
			update_post_meta( $post->ID, '_lf_last_reval_slug', $post->post_name );
			lf_send_revalidate_webhook( $post, 'publish', $extra );
		} elseif ( 'publish' === $old_status && 'publish' !== $new_status ) {
			lf_send_revalidate_webhook( $post, 'unpublish' );
		}
	},
	30,
	3
);

add_action(
	'wp_trash_post',
	function ( int $post_id ) {
		$post = get_post( $post_id );
		if ( $post ) {
			lf_send_revalidate_webhook( $post, 'delete' );
		}
	}
);

add_action(
	'before_delete_post',
	function ( int $post_id ) {
		$post = get_post( $post_id );
		if ( $post && 'publish' === $post->post_status ) {
			lf_send_revalidate_webhook( $post, 'delete' );
		}
	}
);

foreach ( array( 'created_term', 'edited_terms', 'delete_term' ) as $lf_term_hook ) {
	add_action(
		$lf_term_hook,
		function ( $term_id, $tt_id = 0, $taxonomy = '' ) use ( $lf_term_hook ) {
			if ( in_array( (string) $taxonomy, array( 'category', 'article_type' ), true ) ) {
				lf_send_revalidate_webhook_payload(
					array(
						'postType' => 'term',
						'taxonomy' => $taxonomy,
						'id'       => (int) $term_id,
					),
					$lf_term_hook
				);
			}
		},
		10,
		3
	);
}

foreach ( array( 'wp_update_nav_menu', 'wp_delete_nav_menu' ) as $lf_menu_hook ) {
	add_action(
		$lf_menu_hook,
		function () use ( $lf_menu_hook ) {
			lf_send_revalidate_webhook_payload( array( 'siteSettings' => true ), $lf_menu_hook );
		}
	);
}

foreach ( array( 'add_attachment', 'edit_attachment', 'delete_attachment' ) as $lf_media_hook ) {
	add_action(
		$lf_media_hook,
		function ( int $att_id ) use ( $lf_media_hook ) {
			lf_send_revalidate_webhook_payload( array( 'media' => true, 'id' => $att_id ), $lf_media_hook );
		}
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'lf/v1',
			'/public-pages',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'callback'            => function () {
					$pages = get_posts(
						array(
							'post_type'      => 'page',
							'post_status'    => 'publish',
							'posts_per_page' => 200,
							'lang'           => '',
						)
					);
					$out = array();
					foreach ( $pages as $page ) {
						if ( ! $page instanceof WP_Post ) {
							continue;
						}
						if ( '' !== (string) get_post_meta( $page->ID, 'lf_page_key', true ) ) {
							continue;
						}
						$lang = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $page->ID, 'slug' ) : 'es';
						$lang = 'en' === $lang ? 'en' : 'es';
						$uri  = function_exists( 'lf_i18n_page_uri_path' ) ? lf_i18n_page_uri_path( $page ) : trim( (string) get_page_uri( $page ), '/' );
						if ( '' === $uri ) {
							continue;
						}
						$other_lang = 'en' === $lang ? 'es' : 'en';
						$tr_url     = function_exists( 'lf_resolve_internal_url' ) ? lf_resolve_internal_url( $page->ID, $other_lang ) : null;
						$out[]      = array(
							'id'              => $page->ID,
							'locale'          => $lang,
							'path'            => '/' . $uri,
							'modified'        => get_post_modified_time( 'c', true, $page ),
							'translationPath' => $tr_url ? $tr_url['absolutePath'] : null,
						);
					}
					return rest_ensure_response( array( 'pages' => $out ) );
				},
			)
		);

		register_rest_route(
			'lf/v1',
			'/preview-verify',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => 'lf_verify_secret_header',
				'callback'            => function ( WP_REST_Request $request ) {
					$nonce    = sanitize_text_field( (string) $request->get_param( 'nonce' ) );
					$id       = (int) $request->get_param( 'id' );
					$ptype    = sanitize_key( (string) $request->get_param( 'postType' ) );
					$revoked  = get_option( LF_REVOKED_PREVIEW_NONCES_OPT, array() );
					if ( '' !== $nonce && is_array( $revoked ) && isset( $revoked[ $nonce ] ) ) {
						return new WP_Error( 'revoked_preview', 'Enlace de vista previa revocado.', array( 'status' => 403 ) );
					}
					if ( in_array( $ptype, lf_preview_watched_types(), true ) && $id > 0 ) {
						$post = get_post( $id );
						if ( ! $post || $post->post_type !== $ptype || 'trash' === $post->post_status ) {
							return new WP_Error( 'missing_preview_object', 'El contenido previsualizado ya no existe.', array( 'status' => 404 ) );
						}
					}
					return rest_ensure_response( array( 'ok' => true ) );
				},
			)
		);
	}
);

add_action(
	'admin_post_lf_retry_webhook',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( lf_admin_text( 'No autorizado.', 'Unauthorized.' ) ), 403 );
		}
		check_admin_referer( 'lf_retry_webhook' );
		$log_id = isset( $_POST['log_id'] ) ? sanitize_text_field( wp_unslash( $_POST['log_id'] ) ) : '';
		$log    = get_option( LF_WEBHOOK_LOG_OPTION, array() );
		$target = array( 'siteSettings' => true, 'purgeAll' => true );
		if ( is_array( $log ) && '' !== $log_id ) {
			foreach ( $log as $entry ) {
				if ( ( $entry['id'] ?? '' ) === $log_id && is_array( $entry['payload'] ?? null ) ) {
					$target = $entry['payload'];
					break;
				}
			}
		}
		lf_send_revalidate_webhook_payload( $target, 'manual_retry' );
		wp_safe_redirect( admin_url( 'options-general.php?page=lf-headless&webhook_retried=1' ) );
		exit;
	}
);
