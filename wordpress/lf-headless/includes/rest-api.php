<?php
/**
 * Endpoints REST protegidos (/wp-json/lf/v1/*) + puente Polylang para REST.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lf_verify_secret_header( WP_REST_Request $request ): bool {
	$expected = lf_get_setting( 'secret' );
	if ( '' === $expected ) {
		return false;
	}
	$provided = (string) $request->get_header( 'X-LF-Secret' );
	return '' !== $provided && hash_equals( $expected, $provided );
}

function lf_verify_admin_or_secret( WP_REST_Request $request ): bool {
	if ( current_user_can( 'manage_options' ) ) {
		return true;
	}
	return lf_verify_secret_header( $request );
}

function lf_migratable_post_types(): array {
	return array( 'post', 'page', 'lf_service', 'lf_team', 'lf_resource' );
}

function lf_migratable_taxonomies(): array {
	return array( 'category', 'article_type' );
}

function lf_validate_translation_map( $map, string $entity_type, string $taxonomy = '', ?WP_REST_Request $request = null ) {
	if ( ! is_array( $map ) || 2 !== count( $map ) || array_diff( array_keys( $map ), array( 'es', 'en' ) ) ) {
		return new WP_Error( 'invalid_map', 'Se requieren exactamente las traducciones es y en.', array( 'status' => 400 ) );
	}

	$clean = array();
	foreach ( array( 'es', 'en' ) as $language ) {
		$id = filter_var( $map[ $language ] ?? null, FILTER_VALIDATE_INT );
		if ( false === $id || $id < 1 ) {
			return new WP_Error( 'invalid_translation_id', 'Cada traducción requiere un identificador válido.', array( 'status' => 400 ) );
		}

		if ( 'post' === $entity_type ) {
			$post = get_post( $id );
			if ( ! $post || ! in_array( $post->post_type, lf_migratable_post_types(), true ) ) {
				return new WP_Error( 'invalid_translation_post', 'La entrada no pertenece a un tipo editorial permitido.', array( 'status' => 400 ) );
			}
			$trusted_secret = $request instanceof WP_REST_Request && lf_verify_secret_header( $request );
			if ( ! $trusted_secret && ! current_user_can( 'edit_post', $id ) ) {
				return new WP_Error( 'forbidden_translation_post', 'No tiene permiso para editar esta entrada.', array( 'status' => 403 ) );
			}
		} else {
			$term = get_term( $id, $taxonomy );
			if ( ! $term || is_wp_error( $term ) || $taxonomy !== $term->taxonomy ) {
				return new WP_Error( 'invalid_translation_term', 'El término no pertenece a la taxonomía permitida.', array( 'status' => 400 ) );
			}
			$trusted_secret = $request instanceof WP_REST_Request && lf_verify_secret_header( $request );
			if ( ! $trusted_secret && ! current_user_can( 'edit_term', $id ) ) {
				return new WP_Error( 'forbidden_translation_term', 'No tiene permiso para editar este término.', array( 'status' => 403 ) );
			}
		}

		$clean[ $language ] = (int) $id;
	}

	return $clean;
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'lf/v1',
			'/health',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					return rest_ensure_response(
						array(
							'ok'        => true,
							'version'   => LF_HEADLESS_VERSION,
							'wpgraphql' => class_exists( 'WPGraphQL' ),
							'polylang'  => function_exists( 'pll_languages_list' ),
							'languages' => function_exists( 'pll_languages_list' ) ? pll_languages_list() : array(),
							'terms'     => get_terms(
								array(
									'taxonomy'   => 'article_type',
									'hide_empty' => false,
									'fields'     => 'slugs',
								)
							),
						)
					);
				},
			)
		);

		register_rest_route(
			'lf/v1',
			'/views/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'lf_verify_secret_header',
				'callback'            => 'lf_rest_increment_views',
			)
		);

		register_rest_route(
			'lf/v1',
			'/contact',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'lf_verify_secret_header',
				'callback'            => 'lf_rest_save_contact',
			)
		);

		register_rest_route(
			'lf/v1',
			'/subscribe',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'lf_verify_secret_header',
				'callback'            => 'lf_rest_save_subscriber',
			)
		);

		register_rest_route(
			'lf/v1',
			'/polylang/link-posts',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'lf_verify_admin_or_secret',
				'callback'            => 'lf_rest_polylang_link_posts',
			)
		);

		register_rest_route(
			'lf/v1',
			'/polylang/link-terms',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'lf_verify_admin_or_secret',
				'callback'            => 'lf_rest_polylang_link_terms',
			)
		);

		register_rest_route(
			'lf/v1',
			'/migrate/find',
			array(
				'methods'             => 'GET',
				'permission_callback' => 'lf_verify_admin_or_secret',
				'callback'            => function ( WP_REST_Request $request ) {
					$post_type = sanitize_key( (string) $request->get_param( 'post_type' ) );
					$slug      = sanitize_title( (string) $request->get_param( 'slug' ) );
					if ( ! in_array( $post_type, lf_migratable_post_types(), true ) ) {
						return new WP_Error( 'invalid_post_type', 'Tipo de contenido no permitido.', array( 'status' => 400 ) );
					}
					if ( '' === $slug ) {
						return rest_ensure_response( array( 'id' => 0 ) );
					}
					$posts = get_posts(
						array(
							'post_type'   => $post_type,
							'name'        => $slug,
							'post_status' => 'any',
							'lang'        => '',
							'numberposts' => 1,
							'fields'      => 'ids',
						)
					);
					return rest_ensure_response( array( 'id' => ! empty( $posts ) ? (int) $posts[0] : 0 ) );
				},
			)
		);

		register_rest_route(
			'lf/v1',
			'/migrate/find-term',
			array(
				'methods'             => 'GET',
				'permission_callback' => 'lf_verify_admin_or_secret',
				'callback'            => function ( WP_REST_Request $request ) {
					$taxonomy = sanitize_key( (string) $request->get_param( 'taxonomy' ) );
					$slug     = sanitize_title( (string) $request->get_param( 'slug' ) );
					if ( ! in_array( $taxonomy, lf_migratable_taxonomies(), true ) || ! taxonomy_exists( $taxonomy ) ) {
						return new WP_Error( 'invalid_taxonomy', 'Taxonomía no permitida.', array( 'status' => 400 ) );
					}
					if ( '' === $slug ) {
						return rest_ensure_response( array( 'id' => 0 ) );
					}
					$terms = get_terms(
						array(
							'taxonomy'   => $taxonomy,
							'slug'       => $slug,
							'hide_empty' => false,
							'lang'       => '',
							'number'     => 1,
							'fields'     => 'ids',
						)
					);
					$id = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? (int) $terms[0] : 0;
					return rest_ensure_response( array( 'id' => $id ) );
				},
			)
		);
	}
);

function lf_rest_increment_views( WP_REST_Request $request ) {
	global $wpdb;

	$post_id = (int) $request['id'];
	$post    = get_post( $post_id );
	if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
		return new WP_Error( 'not_found', 'Artículo no encontrado.', array( 'status' => 404 ) );
	}

	// Incremento atómico en SQL; inserta fila inicial en 1 si aún no existía meta.
	$updated = $wpdb->query(
		$wpdb->prepare(
			"UPDATE {$wpdb->postmeta} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE post_id = %d AND meta_key = '_lf_views'",
			$post_id
		)
	);

	if ( 0 === (int) $updated ) {
		add_post_meta( $post_id, '_lf_views', 1, true );
	}

	wp_cache_delete( $post_id, 'post_meta' );
	$views = (int) get_post_meta( $post_id, '_lf_views', true );

	return rest_ensure_response(
		array(
			'id'    => $post_id,
			'views' => $views,
		)
	);
}

function lf_rest_save_contact( WP_REST_Request $request ) {
	$raw_params = $request->get_json_params();
	$params     = is_array( $raw_params ) ? $raw_params : array();
	$clean      = lf_forms_validate_contact_payload( $params );
	if ( is_wp_error( $clean ) ) {
		return $clean;
	}

	$existing_id = lf_forms_find_by_idempotency( 'lf_contact', $clean['idempotencyKey'] );
	if ( $existing_id > 0 ) {
		$delivery_status = (string) get_post_meta( $existing_id, '_lf_delivery_status', true ) ?: 'pending';
		return rest_ensure_response(
			array(
				'id'               => $existing_id,
				'saved'            => true,
				'duplicate'        => true,
				'formVersion'      => (int) ( get_post_meta( $existing_id, '_lf_form_version', true ) ?: $clean['formVersion'] ),
				'deliveryStatus'   => $delivery_status,
				'skipNotification' => ( 'sent' === $delivery_status ),
				'deliveryConfig'   => lf_forms_delivery_policy( 'contact' ),
			)
		);
	}

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'lf_contact',
			'post_status' => 'publish',
			'post_title'  => sprintf( '%s <%s>', $clean['name'], $clean['email'] ),
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}

	update_post_meta( $post_id, '_lf_name', $clean['name'] );
	update_post_meta( $post_id, '_lf_email', $clean['email'] );
	update_post_meta( $post_id, '_lf_org', $clean['org'] );
	update_post_meta( $post_id, '_lf_country', $clean['country'] );
	update_post_meta( $post_id, '_lf_service', $clean['service'] );
	update_post_meta( $post_id, '_lf_message', $clean['message'] );
	update_post_meta( $post_id, '_lf_locale', $clean['locale'] );
	update_post_meta( $post_id, '_lf_form_version', $clean['formVersion'] );
	update_post_meta( $post_id, '_lf_contact_status', 'new' );
	update_post_meta( $post_id, '_lf_delivery_status', 'pending' );
	update_post_meta( $post_id, '_lf_delivery_attempts', 0 );
	if ( '' !== $clean['idempotencyKey'] ) {
		update_post_meta( $post_id, '_lf_idempotency_key', $clean['idempotencyKey'] );
	}
	if ( $clean['consent'] ) {
		update_post_meta( $post_id, '_lf_consent', '1' );
		update_post_meta( $post_id, '_lf_consent_at', gmdate( 'c' ) );
	}

	return rest_ensure_response(
		array(
			'id'               => $post_id,
			'saved'            => true,
			'duplicate'        => false,
			'formVersion'      => $clean['formVersion'],
			'deliveryStatus'   => 'pending',
			'skipNotification' => false,
			'deliveryConfig'   => lf_forms_delivery_policy( 'contact' ),
		)
	);
}

function lf_rest_save_subscriber( WP_REST_Request $request ) {
	$raw_params = $request->get_json_params();
	$params     = is_array( $raw_params ) ? $raw_params : array();
	$clean      = lf_forms_validate_subscribe_payload( $params );
	if ( is_wp_error( $clean ) ) {
		return $clean;
	}

	$existing_idem = lf_forms_find_by_idempotency( 'lf_subscriber', $clean['idempotencyKey'] );
	if ( $existing_idem > 0 ) {
		$unsubscribed    = '1' === (string) get_post_meta( $existing_idem, '_lf_unsubscribed', true );
		$delivery_status = $unsubscribed ? 'blocked_unsubscribed' : ( (string) get_post_meta( $existing_idem, '_lf_delivery_status', true ) ?: 'pending' );
		return rest_ensure_response(
			array(
				'id'               => $existing_idem,
				'created'          => false,
				'duplicate'        => true,
				'saved'            => true,
				'unsubscribed'     => $unsubscribed,
				'formVersion'      => (int) ( get_post_meta( $existing_idem, '_lf_form_version', true ) ?: $clean['formVersion'] ),
				'deliveryStatus'   => $delivery_status,
				'skipNotification' => ( $unsubscribed || 'sent' === $delivery_status ),
				'deliveryConfig'   => lf_forms_delivery_policy( 'subscribe' ),
			)
		);
	}

	$existing = get_posts(
		array(
			'post_type'      => 'lf_subscriber',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_lf_email',
			'meta_value'     => $clean['email'],
		)
	);

	if ( ! empty( $existing ) ) {
		$sub_id          = (int) $existing[0];
		$is_unsubscribed = '1' === (string) get_post_meta( $sub_id, '_lf_unsubscribed', true );
		$unsub_at        = (int) get_post_meta( $sub_id, '_lf_unsubscribed_at', true );

		// Conserva la baja ante cualquier sincronización antigua o reintento repetido.
		if ( $is_unsubscribed && ( $clean['sync'] || $clean['submittedAt'] <= $unsub_at ) ) {
			update_post_meta( $sub_id, '_lf_delivery_status', 'blocked_unsubscribed' );
			return rest_ensure_response(
				array(
					'id'               => $sub_id,
					'created'          => false,
					'duplicate'        => false,
					'saved'            => true,
					'unsubscribed'     => true,
					'formVersion'      => $clean['formVersion'],
					'deliveryStatus'   => 'blocked_unsubscribed',
					'skipNotification' => true,
					'deliveryConfig'   => lf_forms_delivery_policy( 'subscribe' ),
				)
			);
		}

		update_post_meta( $sub_id, '_lf_locale', $clean['locale'] );
		update_post_meta( $sub_id, '_lf_form_version', $clean['formVersion'] );
		if ( '' !== $clean['idempotencyKey'] ) {
			update_post_meta( $sub_id, '_lf_idempotency_key', $clean['idempotencyKey'] );
		}
		if ( $is_unsubscribed ) {
			return rest_ensure_response(
				array(
					'id'               => $sub_id,
					'created'          => false,
					'duplicate'        => false,
					'saved'            => true,
					'unsubscribed'     => true,
					'formVersion'      => $clean['formVersion'],
					'deliveryStatus'   => 'blocked_unsubscribed',
					'skipNotification' => true,
					'deliveryConfig'   => lf_forms_delivery_policy( 'subscribe' ),
				)
			);
		}

		return rest_ensure_response(
			array(
				'id'               => $sub_id,
				'created'          => false,
				'duplicate'        => false,
				'saved'            => true,
				'unsubscribed'     => false,
				'formVersion'      => $clean['formVersion'],
				'deliveryStatus'   => (string) get_post_meta( $sub_id, '_lf_delivery_status', true ) ?: 'pending',
				'skipNotification' => false,
				'deliveryConfig'   => lf_forms_delivery_policy( 'subscribe' ),
			)
		);
	}

	$sub_id = wp_insert_post(
		array(
			'post_type'   => 'lf_subscriber',
			'post_status' => 'publish',
			'post_title'  => $clean['email'],
		),
		true
	);

	if ( is_wp_error( $sub_id ) ) {
		return $sub_id;
	}

	update_post_meta( $sub_id, '_lf_email', $clean['email'] );
	update_post_meta( $sub_id, '_lf_locale', $clean['locale'] );
	update_post_meta( $sub_id, '_lf_form_version', $clean['formVersion'] );
	update_post_meta( $sub_id, '_lf_unsubscribed', '0' );
	update_post_meta( $sub_id, '_lf_delivery_status', 'pending' );
	update_post_meta( $sub_id, '_lf_delivery_attempts', 0 );
	if ( '' !== $clean['idempotencyKey'] ) {
		update_post_meta( $sub_id, '_lf_idempotency_key', $clean['idempotencyKey'] );
	}
	if ( $clean['consent'] ) {
		update_post_meta( $sub_id, '_lf_consent', '1' );
		update_post_meta( $sub_id, '_lf_consent_at', gmdate( 'c' ) );
	}

	return rest_ensure_response(
		array(
			'id'               => $sub_id,
			'created'          => true,
			'duplicate'        => false,
			'saved'            => true,
			'unsubscribed'     => false,
			'formVersion'      => $clean['formVersion'],
			'deliveryStatus'   => 'pending',
			'skipNotification' => false,
			'deliveryConfig'   => lf_forms_delivery_policy( 'subscribe' ),
		)
	);
}

function lf_rest_polylang_link_posts( WP_REST_Request $request ) {
	if ( ! function_exists( 'pll_set_post_language' ) || ! function_exists( 'pll_save_post_translations' ) ) {
		return new WP_Error( 'polylang_missing', 'Polylang no está activo.', array( 'status' => 500 ) );
	}

	$params = $request->get_json_params();
	$map    = $params['translations'] ?? array();
	if ( ! is_array( $map ) || empty( $map ) ) {
		return new WP_Error( 'invalid_map', 'Mapa de traducciones vacío.', array( 'status' => 400 ) );
	}

	$clean = lf_validate_translation_map( $map, 'post', '', $request );
	if ( is_wp_error( $clean ) ) {
		return $clean;
	}

	foreach ( $clean as $lang_key => $pid ) {
		pll_set_post_language( $pid, $lang_key );
	}

	if ( count( $clean ) > 1 ) {
		pll_save_post_translations( $clean );
	}

	return rest_ensure_response( array( 'linked' => $clean ) );
}

function lf_rest_polylang_link_terms( WP_REST_Request $request ) {
	if ( ! function_exists( 'pll_set_term_language' ) || ! function_exists( 'pll_save_term_translations' ) ) {
		return new WP_Error( 'polylang_missing', 'Polylang no está activo.', array( 'status' => 500 ) );
	}

	$params   = $request->get_json_params();
	$taxonomy = sanitize_key( $params['taxonomy'] ?? 'category' );
	$map      = $params['translations'] ?? array();
	if ( ! in_array( $taxonomy, lf_migratable_taxonomies(), true ) || ! taxonomy_exists( $taxonomy ) ) {
		return new WP_Error( 'invalid_taxonomy', 'Taxonomía no permitida.', array( 'status' => 400 ) );
	}

	$clean = lf_validate_translation_map( $map, 'term', $taxonomy, $request );
	if ( is_wp_error( $clean ) ) {
		return $clean;
	}

	foreach ( $clean as $lang_key => $tid ) {
		pll_set_term_language( $tid, $lang_key );
	}

	if ( count( $clean ) > 1 ) {
		pll_save_term_translations( $clean );
	}

	return rest_ensure_response(
		array(
			'taxonomy' => $taxonomy,
			'linked'   => $clean,
		)
	);
}

/**
 * Permite asignar idioma (lf_lang) al crear/actualizar por REST API incluso usando Polylang Free.
 */
foreach ( array( 'post', 'page', 'lf_service', 'lf_team', 'lf_resource' ) as $lf_pt ) {
	add_action(
		'rest_insert_' . $lf_pt,
		function ( WP_Post $post, WP_REST_Request $request ) {
			if ( ! function_exists( 'pll_set_post_language' ) ) {
				return;
			}
			$lang = sanitize_key( (string) ( $request->get_param( 'lf_lang' ) ?? $request->get_param( 'lang' ) ?? '' ) );
			if ( in_array( $lang, array( 'es', 'en' ), true ) ) {
				pll_set_post_language( $post->ID, $lang );
			}
		},
		10,
		2
	);
}

foreach ( array( 'category', 'article_type' ) as $lf_tax ) {
	add_action(
		'rest_insert_' . $lf_tax,
		function ( WP_Term $term, WP_REST_Request $request ) {
			if ( ! function_exists( 'pll_set_term_language' ) ) {
				return;
			}
			$lang = sanitize_key( (string) ( $request->get_param( 'lf_lang' ) ?? $request->get_param( 'lang' ) ?? '' ) );
			if ( in_array( $lang, array( 'es', 'en' ), true ) ) {
				pll_set_term_language( $term->term_id, $lang );
			}
		},
		10,
		2
	);
}
