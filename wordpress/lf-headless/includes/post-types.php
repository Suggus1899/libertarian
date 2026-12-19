<?php
/**
 * Modelos de contenido, taxonomías, meta fields, columnas de admin y exposición WPGraphQL.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lf_register_content_models', 5 );
add_action( 'init', 'lf_ensure_article_types', 20 );

function lf_register_content_models() {
	// 1. Taxonomía article_type sobre Entradas nativas (post): ensayo | opinion
	register_taxonomy(
		'article_type',
		array( 'post' ),
		array(
			'labels'            => array(
				'name'          => lf_admin_text( 'Tipos de artículo', 'Article types' ),
				'singular_name' => lf_admin_text( 'Tipo de artículo', 'Article type' ),
				'menu_name'     => lf_admin_text( 'Tipo (Ensayo/Opinión)', 'Type (Essay/Opinion)' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'show_in_graphql'   => true,
			'graphql_single_name' => 'articleType',
			'graphql_plural_name' => 'articleTypes',
			'rewrite'           => array( 'slug' => 'tipo-articulo' ),
		)
	);

	// 2. CPTs institucionales públicos (para Servicios, Equipo y Recursos PDF)
	register_post_type(
		'lf_service',
		array(
			'labels'              => array(
				'name'          => lf_admin_text( 'Servicios', 'Services' ),
				'singular_name' => lf_admin_text( 'Servicio', 'Service' ),
				'add_new_item'  => lf_admin_text( 'Añadir servicio', 'Add service' ),
			),
			'public'              => true,
			'show_in_rest'        => true,
			'show_in_graphql'     => true,
			'graphql_single_name' => 'lfService',
			'graphql_plural_name' => 'lfServices',
			'menu_icon'           => 'dashicons-portfolio',
			'supports'            => array( 'title', 'editor', 'page-attributes', 'custom-fields', 'revisions' ),
		)
	);

	register_post_type(
		'lf_team',
		array(
			'labels'              => array(
				'name'          => lf_admin_text( 'Equipo', 'Team' ),
				'singular_name' => lf_admin_text( 'Miembro', 'Team member' ),
				'add_new_item'  => lf_admin_text( 'Añadir miembro', 'Add team member' ),
			),
			'public'              => true,
			'show_in_rest'        => true,
			'show_in_graphql'     => true,
			'graphql_single_name' => 'lfTeamMember',
			'graphql_plural_name' => 'lfTeamMembers',
			'menu_icon'           => 'dashicons-groups',
			'supports'            => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'custom-fields', 'revisions' ),
		)
	);

	register_post_type(
		'lf_resource',
		array(
			'labels'              => array(
				'name'          => lf_admin_text( 'Recursos', 'Resources' ),
				'singular_name' => lf_admin_text( 'Recurso', 'Resource' ),
				'add_new_item'  => lf_admin_text( 'Añadir recurso', 'Add resource' ),
			),
			'public'              => true,
			'show_in_rest'        => true,
			'show_in_graphql'     => true,
			'graphql_single_name' => 'lfResource',
			'graphql_plural_name' => 'lfResources',
			'menu_icon'           => 'dashicons-media-document',
			'supports'            => array( 'title', 'editor', 'page-attributes', 'custom-fields', 'revisions' ),
		)
	);

	// 3. CPTs privados de formularios (no expuestos en público ni GraphQL)
	register_post_type(
		'lf_contact',
		array(
			'labels'          => array(
				'name'          => lf_admin_text( 'Mensajes de contacto', 'Contact messages' ),
				'singular_name' => lf_admin_text( 'Mensaje', 'Message' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => false,
			'show_in_graphql'     => false,
			'menu_icon'           => 'dashicons-email-alt',
			'supports'            => array( 'title' ),
			'capability_type'     => array( 'lf_contact', 'lf_contacts' ),
			'capabilities'        => array( 'read' => 'read_lf_contacts' ),
			'map_meta_cap'        => true,
		)
	);

	register_post_type(
		'lf_subscriber',
		array(
			'labels'          => array(
				'name'          => lf_admin_text( 'Suscriptores', 'Subscribers' ),
				'singular_name' => lf_admin_text( 'Suscriptor', 'Subscriber' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => false,
			'show_in_graphql'     => false,
			'menu_icon'           => 'dashicons-megaphone',
			'supports'            => array( 'title' ),
			'capability_type'     => array( 'lf_subscriber', 'lf_subscribers' ),
			'capabilities'        => array( 'read' => 'read_lf_subscribers' ),
			'map_meta_cap'        => true,
		)
	);

	// Los registros privados se limitan al rol Administrador, incluso si un Editor edita contenido.
	add_action( 'admin_init', 'lf_sync_private_record_capabilities', 1 );

	// 4. Meta fields registrados en REST
	$edit_auth = function () {
		return current_user_can( 'edit_posts' );
	};
	$admin_auth = function () {
		return current_user_can( 'manage_options' );
	};

	register_post_meta(
		'post',
		'custom_author',
		array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => $edit_auth,
			'revisions_enabled' => true,
		)
	);

	register_post_meta(
		'post',
		'_lf_views',
		array(
			'type'              => 'integer',
			'single'            => true,
			'default'           => 0,
			'show_in_rest'      => false,
			'sanitize_callback' => 'absint',
			'auth_callback'     => $admin_auth,
		)
	);

	register_post_meta(
		'page',
		'lf_page_key',
		array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_key',
			'auth_callback'     => $edit_auth,
			'revisions_enabled' => true,
		)
	);

	register_post_meta(
		'page',
		'lf_page_data',
		array(
			'type'          => 'string',
			'single'        => true,
			'default'       => '{}',
			'show_in_rest'  => true,
			'auth_callback' => $edit_auth,
			'revisions_enabled' => true,
		)
	);

	register_post_meta(
		'page',
		'lf_page_data_version',
		array(
			'type'              => 'integer',
			'single'            => true,
			'default'           => lf_page_data_contract_version(),
			'show_in_rest'      => false,
			'sanitize_callback' => 'absint',
			'auth_callback'     => $admin_auth,
			'revisions_enabled' => true,
		)
	);

	register_post_meta(
		'lf_service',
		'lf_num',
		array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '01',
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => $edit_auth,
			'revisions_enabled' => true,
		)
	);

	register_post_meta(
		'lf_team',
		'lf_role',
		array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => $edit_auth,
			'revisions_enabled' => true,
		)
	);

	foreach ( array( 'lf_format', 'lf_size', 'lf_file_url' ) as $res_meta ) {
		register_post_meta(
			'lf_resource',
			$res_meta,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'lf_file_url' === $res_meta ? 'esc_url_raw' : 'sanitize_text_field',
				'auth_callback'     => $edit_auth,
				'revisions_enabled' => true,
			)
		);
	}
}

/**
 * Concede las capacidades de lectura y gestión de los CPT privados solo a administradores.
 */
function lf_sync_private_record_capabilities() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$cap_version = '2';
	if ( $cap_version === (string) get_option( 'lf_headless_private_record_cap_version', '' ) ) {
		return;
	}

	$administrator = get_role( 'administrator' );
	if ( ! $administrator ) {
		return;
	}

	$cap_keys = array(
		'edit_post',
		'read_post',
		'delete_post',
		'read',
		'edit_posts',
		'edit_others_posts',
		'delete_posts',
		'publish_posts',
		'read_private_posts',
		'delete_private_posts',
		'delete_published_posts',
		'delete_others_posts',
		'edit_private_posts',
		'edit_published_posts',
	);

	foreach ( array( 'lf_contact', 'lf_subscriber' ) as $post_type ) {
		$post_type_object = get_post_type_object( $post_type );
		if ( ! $post_type_object ) {
			continue;
		}

		foreach ( $cap_keys as $cap_key ) {
			if ( isset( $post_type_object->cap->$cap_key ) ) {
				$administrator->add_cap( $post_type_object->cap->$cap_key );
			}
		}
	}

	update_option( 'lf_headless_private_record_cap_version', $cap_version, false );
}

function lf_page_data_sections(): array {
	$contract = lf_page_data_contract();
	return isset( $contract['pages'] ) && is_array( $contract['pages'] ) ? $contract['pages'] : array();
}

function lf_page_data_contract(): array {
	static $contract = null;
	if ( null !== $contract ) {
		return $contract;
	}

	$path  = LF_HEADLESS_PATH . 'contracts/page-data-v1.json';
	$raw   = is_readable( $path ) ? file_get_contents( $path ) : false;
	$known = false !== $raw ? json_decode( $raw, true ) : null;
	if ( ! is_array( $known ) || JSON_ERROR_NONE !== json_last_error() || empty( $known['version'] ) || ! is_array( $known['pages'] ?? null ) ) {
		$contract = array();
		return $contract;
	}

	$contract = $known;
	return $contract;
}

function lf_page_data_contract_version(): int {
	$contract = lf_page_data_contract();
	return absint( $contract['version'] ?? 0 );
}

/**
 * Los pares ES/EN comparten clave. Cada clave solo puede repetirse en otro idioma.
 */
function lf_page_key_has_conflict( string $page_key, int $post_id = 0, string $language = '' ): bool {
	$duplicates = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'posts_per_page' => 100,
			'post__not_in'   => $post_id ? array( $post_id ) : array(),
			'meta_key'       => 'lf_page_key',
			'meta_value'     => $page_key,
			'fields'         => 'ids',
		)
	);

	foreach ( $duplicates as $duplicate_id ) {
		$duplicate_language = function_exists( 'pll_get_post_language' )
			? (string) pll_get_post_language( (int) $duplicate_id )
			: '';

		if ( '' === $language || '' === $duplicate_language || $language === $duplicate_language ) {
			return true;
		}
	}

	return false;
}

function lf_sanitize_page_data_value( $value, string $field = '', string $path = '', ?array &$field_errors = null ) {
	$fail = static function ( string $code, string $message ) use ( $path, &$field_errors ) {
		if ( is_array( $field_errors ) && '' !== $path ) {
			$field_errors[ $path ] = $message;
		}
		return new WP_Error( $code, $message, array( 'status' => 400, 'field' => $path ) );
	};

	if ( 'valueOrder' === $field ) {
		if ( ! is_array( $value ) || ! array_is_list( $value ) ) {
			return $fail( 'invalid_value_order', 'Orden no válido.' );
		}
		foreach ( $value as $key ) {
			if ( ! is_string( $key ) || ! isset( lf_value_options()[ $key ] ) ) {
				return $fail( 'invalid_value_key', 'Valor no válido.' );
			}
		}
		return $value;
	}
	if ( 'featuredIds' === $field ) {
		if ( ! is_array( $value ) || ! array_is_list( $value ) ) {
			return $fail( 'invalid_featured_ids', 'Selección no válida.' );
		}
		$ids = array();
		foreach ( $value as $id ) {
			if ( ( ! is_string( $id ) && ! is_int( $id ) ) || ! preg_match( '/^[1-9][0-9]*$/', (string) $id ) ) {
				return $fail( 'invalid_featured_id', 'Identificador no válido.' );
			}
			$ids[] = (int) $id;
		}
		return array_values( array_unique( $ids ) );
	}

	if ( is_object( $value ) ) {
		$clean = new stdClass();
		foreach ( get_object_vars( $value ) as $key => $child ) {
			$child_path = '' === $path ? (string) $key : $path . '[' . lf_page_data_field_name_key( (string) $key ) . ']';
			$sanitized  = lf_sanitize_page_data_value( $child, (string) $key, $child_path, $field_errors );
			if ( is_wp_error( $sanitized ) ) {
				return $sanitized;
			}
			$clean->$key = $sanitized;
		}
		return $clean;
	}

	if ( is_array( $value ) ) {
		$clean = array();
		foreach ( $value as $key => $child ) {
			$seg        = is_string( $key ) ? lf_page_data_field_name_key( $key ) : (string) $key;
			$child_path = '' === $path ? $seg : $path . '[' . $seg . ']';
			$sanitized  = lf_sanitize_page_data_value( $child, is_string( $key ) ? $key : $field, $child_path, $field_errors );
			if ( is_wp_error( $sanitized ) ) {
				return $sanitized;
			}
			$clean[ $key ] = $sanitized;
		}
		return $clean;
	}

	if ( 'featuredCount' === $field ) {
		if ( ( ! is_int( $value ) && ! is_string( $value ) ) || ! preg_match( '/^\d+$/', (string) $value ) || (int) $value < 1 || (int) $value > 12 ) {
			return $fail( 'invalid_featured_count', 'La cantidad destacada debe estar entre 1 y 12.' );
		}
		return (int) $value;
	}

	if ( ! is_string( $value ) ) {
		return is_null( $value ) || is_bool( $value ) || is_int( $value ) || is_float( $value )
			? $value
			: $fail( 'invalid_page_data_type', 'El contenido contiene un tipo de dato no permitido.' );
	}
	if ( preg_match( '/(?:url|uri|href|src|link|image)$/i', $field ) ) {
		$trimmed = trim( $value );
		if ( '' !== $trimmed && '/' === $trimmed[0] && ( strlen( $trimmed ) === 1 || '/' !== $trimmed[1] ) && ! preg_match( '/[\s<>"]/', $trimmed ) ) {
			return $trimmed;
		}
		$sanitized = esc_url_raw( $value, array( 'http', 'https', 'mailto', 'tel' ) );
		if ( '' !== $trimmed && '' === $sanitized ) {
			return $fail( 'invalid_page_data_url', 'El contenido incluye un enlace no permitido (usa https://, http://, mailto:, tel: o ruta interna /...).' );
		}
		return $sanitized;
	}

	if ( preg_match( '/(?:html|content|body|description|copy|h1|intro|p[1-3]|mission|vision)$/i', $field ) ) {
		return wp_kses_post( $value );
	}

	return sanitize_text_field( $value );
}

function lf_sanitize_page_data_json( $value, string $page_key, ?array &$field_errors = null ) {
	if ( ! is_string( $value ) ) {
		return new WP_Error( 'invalid_page_data', 'Los datos de la página deben ser un objeto JSON.', array( 'status' => 400 ) );
	}

	$sections = lf_page_data_sections();
	if ( ! isset( $sections[ $page_key ] ) ) {
		return new WP_Error( 'invalid_page_key', 'La página requiere un identificador editorial permitido.', array( 'status' => 400 ) );
	}

	$decoded = json_decode( $value );
	if ( JSON_ERROR_NONE !== json_last_error() || ! is_object( $decoded ) ) {
		return new WP_Error( 'invalid_page_data', 'Los datos deben ser un objeto JSON válido.', array( 'status' => 400 ) );
	}

	foreach ( array_keys( get_object_vars( $decoded ) ) as $section ) {
		if ( ! in_array( $section, $sections[ $page_key ], true ) ) {
			return new WP_Error( 'unknown_page_section', 'La página contiene una sección que no pertenece a su contrato.', array( 'status' => 400 ) );
		}
	}

	$sanitized = lf_sanitize_page_data_value( $decoded, '', 'lf_page_fields', $field_errors );
	if ( is_wp_error( $sanitized ) ) {
		return $sanitized;
	}

	$encoded = wp_json_encode( $sanitized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	return false === $encoded
		? new WP_Error( 'page_data_encode_failed', 'No se pudieron serializar los datos de la página.', array( 'status' => 400 ) )
		: $encoded;
}

function lf_validate_page_rest_request( $prepared_post, WP_REST_Request $request ) {
	$meta = $request->get_param( 'meta' );
	if ( ! is_array( $meta ) ) {
		return $prepared_post;
	}

	$post_id       = absint( $request->get_param( 'id' ) );
	$existing_key  = $post_id ? (string) get_post_meta( $post_id, 'lf_page_key', true ) : '';
	$page_key      = isset( $meta['lf_page_key'] ) ? sanitize_key( (string) $meta['lf_page_key'] ) : $existing_key;
	$allowed_pages = lf_page_data_sections();

	if ( isset( $meta['lf_page_key'] ) ) {
		if ( '' !== $existing_key && $existing_key !== $page_key ) {
			return new WP_Error( 'page_key_immutable', 'El identificador de una página existente es estable y no se puede cambiar.', array( 'status' => 400 ) );
		}
		if ( ! isset( $allowed_pages[ $page_key ] ) ) {
			return new WP_Error( 'invalid_page_key', 'Seleccione un identificador editorial permitido.', array( 'status' => 400 ) );
		}
		$page_language = sanitize_key( (string) ( $request->get_param( 'lf_lang' ) ?? $request->get_param( 'lang' ) ?? '' ) );
		if ( '' === $page_language && $post_id && function_exists( 'pll_get_post_language' ) ) {
			$page_language = (string) pll_get_post_language( $post_id );
		}
		if ( lf_page_key_has_conflict( $page_key, $post_id, $page_language ) ) {
			return new WP_Error( 'duplicate_page_key', 'Ese identificador ya pertenece a otra página.', array( 'status' => 400 ) );
		}
		$meta['lf_page_key'] = $page_key;
	}

	if ( array_key_exists( 'lf_page_data', $meta ) ) {
		$sanitized = lf_sanitize_page_data_json( $meta['lf_page_data'], $page_key );
		if ( is_wp_error( $sanitized ) ) {
			return $sanitized;
		}
		$meta['lf_page_data'] = $sanitized;
	}

	$request->set_param( 'meta', $meta );
	return $prepared_post;
}

add_filter( 'rest_pre_insert_page', 'lf_validate_page_rest_request', 10, 3 );

add_action(
	'rest_after_insert_page',
	function ( WP_Post $post, WP_REST_Request $request ) {
		$meta = $request->get_param( 'meta' );
		if ( is_array( $meta ) && array_key_exists( 'lf_page_data', $meta ) ) {
			update_post_meta( $post->ID, 'lf_page_data_version', lf_page_data_contract_version() );
		}
	},
	10,
	2
);

function lf_page_meta_notice_key(): string {
	return 'lf_page_meta_error_' . get_current_user_id();
}

add_filter(
	'redirect_post_location',
	function ( $location, $post_id ) {
		$notice = get_transient( lf_page_meta_notice_key() );
		if ( is_array( $notice ) && (int) ( $notice['post_id'] ?? 0 ) === (int) $post_id ) {
			return add_query_arg( 'lf_page_meta_error', '1', $location );
		}
		return $location;
	},
	10,
	2
);

/**
 * Crea automáticamente los términos "ensayo" y "opinion" una sola vez.
 */
function lf_ensure_article_types() {
	if ( ! taxonomy_exists( 'article_type' ) ) {
		return;
	}
	$defaults = array(
		'ensayo'  => 'Ensayo',
		'opinion' => 'Artículo de opinión',
	);
	foreach ( $defaults as $slug => $label ) {
		if ( ! term_exists( $slug, 'article_type' ) ) {
			wp_insert_term( $label, 'article_type', array( 'slug' => $slug ) );
		}
	}
}

/**
 * Habilita Polylang para nuestros CPTs institucionales y taxonomía article_type.
 */
add_filter(
	'pll_get_post_types',
	function ( $post_types, $is_settings ) {
		$post_types['lf_service']  = 'lf_service';
		$post_types['lf_team']     = 'lf_team';
		$post_types['lf_resource'] = 'lf_resource';
		return $post_types;
	},
	10,
	2
);

add_filter(
	'pll_get_taxonomies',
	function ( $taxonomies, $is_settings ) {
		$taxonomies['article_type'] = 'article_type';
		return $taxonomies;
	},
	10,
	2
);

/**
 * Expone los campos en WPGraphQL.
 */
add_action(
	'graphql_register_types',
	function () {
		if ( ! function_exists( 'register_graphql_field' ) ) {
			return;
		}

		register_graphql_field(
			'Post',
			'customAuthor',
			array(
				'type'        => 'String',
				'description' => 'Autor visible del ensayo o artículo de opinión',
				'resolve'     => function ( $post ) {
					return (string) get_post_meta( $post->ID, 'custom_author', true );
				},
			)
		);

		register_graphql_field(
			'Post',
			'views',
			array(
				'type'        => 'Int',
				'description' => 'Contador de lecturas almacenado en WordPress',
				'resolve'     => function ( $post ) {
					return (int) get_post_meta( $post->ID, '_lf_views', true );
				},
			)
		);

		register_graphql_field(
			'Page',
			'lfPageKey',
			array(
				'type'        => 'String',
				'description' => 'Identificador de página institucional (home, nosotros, etc.)',
				'resolve'     => function ( $post ) {
					return (string) get_post_meta( $post->ID, 'lf_page_key', true );
				},
			)
		);

		register_graphql_field(
			'Page',
			'lfPageData',
			array(
				'type'        => 'String',
				'description' => 'Datos estructurados de la página en JSON',
				'resolve'     => function ( $post ) {
					return (string) get_post_meta( $post->ID, 'lf_page_data', true );
				},
			)
		);

		register_graphql_field(
			'Page',
			'lfPageDataVersion',
			array(
				'type'        => 'Int',
				'description' => 'Versión del contrato de datos institucionales de LF Headless',
				'resolve'     => function ( $post ) {
					$version = (int) get_post_meta( $post->ID, 'lf_page_data_version', true );
					return $version > 0 ? $version : lf_page_data_contract_version();
				},
			)
		);

		register_graphql_field(
			'Page',
			'lfPageSectionsHtml',
			array(
				'type'        => 'String',
				'description' => 'Secciones de Gutenberg renderizadas y saneadas para el frontend headless',
				'resolve'     => function ( $post ) {
					$content = apply_filters( 'the_content', (string) $post->post_content );
					return wp_kses_post( (string) $content );
				},
			)
		);

		register_graphql_field(
			'LfService',
			'serviceNum',
			array(
				'type'    => 'String',
				'resolve' => function ( $post ) {
					return (string) get_post_meta( $post->ID, 'lf_num', true );
				},
			)
		);

		register_graphql_field(
			'LfTeamMember',
			'memberRole',
			array(
				'type'    => 'String',
				'resolve' => function ( $post ) {
					return (string) get_post_meta( $post->ID, 'lf_role', true );
				},
			)
		);

		register_graphql_field(
			'LfResource',
			'resourceFormat',
			array(
				'type'    => 'String',
				'resolve' => function ( $post ) {
					return lf_resource_file( $post->ID )['lf_format'];
				},
			)
		);

		register_graphql_field(
			'LfResource',
			'resourceSize',
			array(
				'type'    => 'String',
				'resolve' => function ( $post ) {
					return lf_resource_file( $post->ID )['lf_size'];
				},
			)
		);

		register_graphql_field(
			'LfResource',
			'resourceFileUrl',
			array(
				'type'    => 'String',
				'resolve' => function ( $post ) {
					return lf_resource_file( $post->ID )['lf_file_url'];
				},
			)
		);
	}
);

/**
 * Metaboxes en WP Admin para editar fácilmente campos estructurados sin plugins pagos.
 */
add_action(
	'add_meta_boxes',
	function () {
		add_meta_box(
			'lf_post_meta',
			lf_admin_text( 'Detalles editoriales', 'Editorial details' ),
			'lf_render_post_metabox',
			'post',
			'side',
			'default'
		);

		add_meta_box(
			'lf_page_meta',
			lf_admin_text( 'Contenido de la página (transición)', 'Page content (transition)' ),
			'lf_render_page_metabox',
			'page',
			'normal',
			'default'
		);

		add_meta_box(
			'lf_service_meta',
			lf_admin_text( 'Número de servicio', 'Service number' ),
			'lf_render_service_metabox',
			'lf_service',
			'side',
			'default'
		);

		add_meta_box(
			'lf_team_meta',
			lf_admin_text( 'Cargo / rol', 'Role / title' ),
			'lf_render_team_metabox',
			'lf_team',
			'side',
			'default'
		);

		add_meta_box(
			'lf_resource_meta',
			lf_admin_text( 'Archivo y datos del recurso', 'Resource file and details' ),
			'lf_render_resource_metabox',
			'lf_resource',
			'normal',
			'default'
		);
	}
);

function lf_render_post_metabox( WP_Post $post ) {
	wp_nonce_field( 'lf_save_meta', 'lf_meta_nonce' );
	$author = get_post_meta( $post->ID, 'custom_author', true );
	$views  = (int) get_post_meta( $post->ID, '_lf_views', true );
	?>
	<p>
		<label for="lf_custom_author"><strong><?php echo esc_html( lf_admin_text( 'Autor visible (opcional)', 'Display author (optional)' ) ); ?></strong></label><br />
		<input type="text" id="lf_custom_author" name="lf_custom_author" class="widefat" value="<?php echo esc_attr( $author ); ?>" placeholder="Ej. Dr. Alejandro Ríos" />
	</p>
	<p>
		<strong><?php echo esc_html( lf_admin_text( 'Vistas acumuladas:', 'Total views:' ) ); ?></strong> <?php echo esc_html( (string) $views ); ?>
	</p>
	<?php
}

function lf_render_featured_choices( WP_Post $post, string $section, array $selected ) {
	$locale = function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $post->ID ) : '';
	$choices = get_posts( array(
		'post_type'        => 'servicesHeader' === $section ? 'lf_service' : 'post',
		'post_status'      => 'publish',
		'numberposts'      => -1,
		'lang'             => $locale,
		'suppress_filters' => false,
		'has_password'     => false,
	) );
	?>
	<fieldset>
		<legend><?php echo esc_html( lf_admin_text( 'Destacados en Inicio', 'Homepage highlights' ) ); ?></legend>
		<p><?php echo esc_html( lf_admin_text( 'Sin selección se usa el orden automático. La cantidad indicada limita la selección.', 'Leave unchecked for automatic order. The count limits the selection.' ) ); ?></p>
		<?php foreach ( $choices as $choice ) : ?>
			<label><input type="checkbox" name="lf_page_fields[<?php echo esc_attr( $section ); ?>][featuredIds][]" value="<?php echo (int) $choice->ID; ?>" <?php checked( in_array( $choice->ID, $selected, true ) ); ?> />
			<?php echo esc_html( get_the_title( $choice ) ); ?></label><br />
		<?php endforeach; ?>
	</fieldset>
	<?php
}

function lf_value_options(): array {
	return array(
		'research' => lf_admin_text( 'Investigación', 'Research' ),
		'debate'   => lf_admin_text( 'Debate', 'Debate' ),
		'advice'   => lf_admin_text( 'Asesoramiento', 'Advisory' ),
		'network'  => lf_admin_text( 'Red global', 'Global network' ),
	);
}

function lf_render_page_metabox( WP_Post $post ) {
	wp_nonce_field( 'lf_save_meta', 'lf_meta_nonce' );
	$key   = get_post_meta( $post->ID, 'lf_page_key', true );
	$data  = json_decode( (string) get_post_meta( $post->ID, 'lf_page_data', true ), true );
	$data  = is_array( $data ) ? $data : array();
	if ( 'nosotros' === $key && is_array( $data['aboutPage'] ?? null ) ) {
		$data['aboutPage']['valueOrder'] = $data['aboutPage']['valueOrder'] ?? array_keys( lf_value_options() );
	}
	if ( 'servicios' === $key ) {
		$data['servicesHeader'] = isset( $data['servicesHeader'] ) && is_array( $data['servicesHeader'] ) ? $data['servicesHeader'] : array();
		$data['servicesHeader']['featuredCount'] = $data['servicesHeader']['featuredCount'] ?? 3;
	}
	if ( 'ensayos' === $key ) {
		$data['essaysSection'] = isset( $data['essaysSection'] ) && is_array( $data['essaysSection'] ) ? $data['essaysSection'] : array();
		$data['essaysSection']['featuredCount'] = $data['essaysSection']['featuredCount'] ?? 3;
	}
	if ( 'donar' === $key && isset( $data['donatePage']['methods'] ) && is_array( $data['donatePage']['methods'] ) ) {
		foreach ( $data['donatePage']['methods'] as &$method ) {
			if ( is_array( $method ) && ! array_key_exists( 'url', $method ) ) {
				$method['url'] = '';
			}
		}
		unset( $method );
	}
	$notice = get_transient( lf_page_meta_notice_key() );
	if ( is_array( $notice ) && (int) ( $notice['post_id'] ?? 0 ) === (int) $post->ID ) {
		delete_transient( lf_page_meta_notice_key() );
	} else {
		$notice = null;
	}
	$field_errors = is_array( $notice['field_errors'] ?? null ) ? $notice['field_errors'] : array();
	?>
	<div class="lf-meta-field">
		<label for="lf_page_key"><strong><?php echo esc_html( lf_admin_text( 'Identificador estable de página', 'Stable page identifier' ) ); ?> (<code>lf_page_key</code>)</strong></label>
		<input type="text" id="lf_page_key" name="lf_page_key" class="regular-text code" value="<?php echo esc_attr( $key ); ?>" placeholder="home | nosotros | servicios | ..." <?php disabled( '' !== $key ); ?> />
		<?php if ( '' !== $key ) : ?>
			<input type="hidden" name="lf_page_key" value="<?php echo esc_attr( $key ); ?>" />
		<?php endif; ?>
		<p class="description"><?php echo esc_html( lf_admin_text( 'Identifica esta página en español e inglés. Una vez guardado, el identificador queda bloqueado.', 'This identifies the page in Spanish and English. The identifier is locked after it is first saved.' ) ); ?></p>
		<?php if ( is_array( $notice ) && 'lf_page_key' === ( $notice['field'] ?? '' ) ) : ?>
			<div class="notice notice-error inline" role="alert"><p><?php echo esc_html( $notice['message'] ); ?></p></div>
		<?php endif; ?>
	</div>
	<div class="lf-meta-field">
		<h3><?php echo esc_html( lf_admin_text( 'Contenido editable de la página', 'Editable page content' ) ); ?></h3>
		<p class="description"><?php echo esc_html( lf_admin_text( 'Edite los textos con campos visuales. Las listas se pueden añadir, duplicar y reordenar. El contenido anterior se conserva automáticamente.', 'Edit copy with visual fields. Lists can be added, duplicated and reordered. Existing content is preserved automatically.' ) ); ?></p>
		<?php
		$migrated_done  = (bool) get_option( 'lf_migration_phase8_completed', '' );
		$has_vis_blocks = false !== strpos( (string) $post->post_content, '<!-- wp:lf/page-section' );
		$conflict_info  = ( '' !== $key && function_exists( 'lf_migration_validate_page_data' ) )
			? lf_migration_validate_page_data( $key, $post )
			: array( 'valid' => true, 'reason' => '' );
		?>
		<?php if ( ! $conflict_info['valid'] ) : ?>
			<div class="notice notice-warning inline" role="alert"><p>
				<?php echo esc_html( sprintf( lf_admin_text( 'Conflicto detectado en datos anteriores (%s). Corrige los campos abajo y guarda antes de convertir.', 'Conflict detected in previous data (%s). Fix the fields below and save before converting.' ), $conflict_info['reason'] ) ); ?>
			</p></div>
		<?php endif; ?>
		<?php if ( empty( $key ) ) : ?>
			<p><?php echo esc_html( lf_admin_text( 'Guarde primero la página para asignarle un identificador editorial.', 'Save the page first to assign its editorial identifier.' ) ); ?></p>
		<?php elseif ( empty( $data ) ) : ?>
			<p><?php echo esc_html( lf_admin_text( 'Esta página aún no tiene datos estructurados. Puede añadir contenido en el editor de bloques o restaurar los datos migrados.', 'This page has no structured data yet. Add content in the block editor or restore the migrated data.' ) ); ?></p>
		<?php else : ?>
			<?php $collapse_legacy = ( $migrated_done && $has_vis_blocks && $conflict_info['valid'] ); ?>
			<?php if ( $collapse_legacy ) : ?>
				<div class="notice notice-success inline"><p>
					<?php echo esc_html( lf_admin_text( 'Página gestionada en WordPress con bloques visuales de Gutenberg.', 'Page managed in WordPress with Gutenberg visual blocks.' ) ); ?>
				</p></div>
				<details class="lf-legacy-fields-details" style="margin-top:0.5rem;">
					<summary><?php echo esc_html( lf_admin_text( 'Campos estructurados de respaldo (solo referencia/recuperación)', 'Structured backup fields (reference/recovery only)' ) ); ?></summary>
			<?php endif; ?>
			<div class="lf-page-data-editor" data-lf-page-data-editor>
				<?php foreach ( $data as $section_key => $section_value ) : ?>
					<?php
					if ( is_array( $section_value ) && in_array( $section_key, array( 'servicesHeader', 'essaysSection' ), true ) ) {
						lf_render_featured_choices( $post, $section_key, (array) ( $section_value['featuredIds'] ?? array() ) );
						unset( $section_value['featuredIds'] );
					}
					lf_render_page_data_field( $section_value, 'lf_page_fields[' . lf_page_data_field_name_key( (string) $section_key ) . ']', (string) $section_key, 0, false, $field_errors ); ?>
				<?php endforeach; ?>
			</div>
			<p class="lf-page-control-row" style="margin-top:0.75rem;">
				<button type="submit" name="lf_convert_page_blocks" value="1" class="button">
					<?php echo esc_html( lf_admin_text( 'Convertir campos en bloques visuales (conservando datos y bloques contiguos)', 'Convert fields into visual blocks (preserving data and adjacent blocks)' ) ); ?>
				</button>
			</p>
			<?php if ( $collapse_legacy ) : ?>
				</details>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( is_array( $notice ) && 'lf_page_data' === ( $notice['field'] ?? '' ) ) : ?>
			<div class="notice notice-error inline" role="alert"><p><?php echo esc_html( $notice['message'] ); ?></p></div>
		<?php endif; ?>
	</div>
	<?php
}

function lf_page_data_field_label( string $key ): string {
	$labels = array(
		'metadata' => array( 'Metadatos y SEO', 'Metadata and SEO' ),
		'hero' => array( 'Presentación', 'Hero' ),
		'features' => array( 'Características', 'Features' ),
		'about' => array( 'Quiénes somos', 'About' ),
		'cta' => array( 'Llamada a la acción', 'Call to action' ),
		'values' => array( 'Valores', 'Values' ),
		'methods' => array( 'Métodos', 'Methods' ),
		'featuredCount' => array( 'Cantidad de destacados', 'Featured item count' ),
		'valueOrder' => array( 'Orden de valores', 'Values order' ),
		'content' => array( 'Contenido', 'Content' ),
		'eyebrow' => array( 'Texto superior', 'Eyebrow' ),
		'h1' => array( 'Título principal', 'Main heading' ),
		'h2' => array( 'Título secundario', 'Section heading' ),
		'intro' => array( 'Introducción', 'Introduction' ),
		'description' => array( 'Descripción', 'Description' ),
		'title' => array( 'Título', 'Title' ),
		'pageTitle' => array( 'Título de página y navegador', 'Page and browser title' ),
		'p1' => array( 'Párrafo 1', 'Paragraph 1' ),
		'p2' => array( 'Párrafo 2', 'Paragraph 2' ),
		'p3' => array( 'Párrafo 3', 'Paragraph 3' ),
		'mission' => array( 'Misión', 'Mission' ),
		'missionTitle' => array( 'Título de misión', 'Mission title' ),
		'vision' => array( 'Visión', 'Vision' ),
		'visionTitle' => array( 'Título de visión', 'Vision title' ),
		'ctaPrimary' => array( 'Botón principal', 'Primary button' ),
		'ctaSecondary' => array( 'Botón secundario', 'Secondary button' ),
		'cta' => array( 'Texto del botón', 'Button text' ),
		'infoTitle' => array( 'Título de información', 'Information title' ),
		'infoDescription' => array( 'Información de contacto', 'Contact information' ),
		'formTitle' => array( 'Título del formulario', 'Form title' ),
		'label' => array( 'Etiqueta', 'Label' ),
		'placeholder' => array( 'Texto de ayuda', 'Placeholder' ),
		'submit' => array( 'Botón de envío', 'Submit button' ),
		'success' => array( 'Mensaje de éxito', 'Success message' ),
		'errors' => array( 'Mensajes de error', 'Error messages' ),
		'serviceOptions' => array( 'Opciones de servicio', 'Service options' ),
		'name' => array( 'Nombre', 'Name' ),
		'role' => array( 'Cargo o función', 'Role' ),
		'bio' => array( 'Biografía', 'Biography' ),
		'format' => array( 'Formato', 'Format' ),
		'size' => array( 'Tamaño', 'Size' ),
		'fileUrl' => array( 'Archivo', 'File' ),
		'url' => array( 'Enlace', 'Link' ),
		'ideas' => array( 'Ideas', 'Ideas' ),
		'tesis' => array( 'Tesis', 'Policy platform' ),
		'strat' => array( 'Estrategia', 'Strategy' ),
		'mktg' => array( 'Marketing', 'Marketing' ),
		'network' => array( 'Red', 'Network' ),
		'research' => array( 'Investigación', 'Research' ),
		'debate' => array( 'Debate', 'Debate' ),
		'advice' => array( 'Asesoramiento', 'Advisory' ),
		'freedom' => array( 'Libertad', 'Freedom' ),
		'state' => array( 'Estado limitado', 'Limited government' ),
	);
	if ( isset( $labels[ $key ] ) ) {
		return lf_admin_text( $labels[ $key ][0], $labels[ $key ][1] );
	}
	$human = preg_replace( '/([a-z])([A-Z])/', '$1 $2', $key );
	$human = str_replace( array( '_', '-' ), ' ', (string) $human );
	return ucfirst( $human );
}

function lf_page_data_is_list( array $value ): bool {
	return empty( $value ) || array_keys( $value ) === range( 0, count( $value ) - 1 );
}

function lf_page_data_field_name_key( string $key ): string {
	return preg_replace( '/[^A-Za-z0-9_-]/', '', $key ) ?? '';
}

function lf_page_data_blank_like( $value ) {
	if ( is_array( $value ) ) {
		$blank = array();
		foreach ( $value as $key => $child ) {
			$blank[ $key ] = lf_page_data_blank_like( $child );
		}
		return $blank;
	}
	if ( is_bool( $value ) ) {
		return false;
	}
	if ( is_numeric( $value ) ) {
		return 0;
	}
	return '';
}

function lf_render_page_data_field( $value, string $name, string $key, int $depth = 0, bool $in_repeater = false, array $field_errors = array() ) {
	$label = lf_page_data_field_label( $key );
	$field_error = isset( $field_errors[ $name ] ) ? (string) $field_errors[ $name ] : '';
	if ( is_array( $value ) && ! lf_page_data_is_list( $value ) ) {
		?>
		<details class="lf-page-data-group" <?php echo 0 === $depth ? 'open' : ''; ?>>
			<summary><?php echo esc_html( $label ); ?></summary>
			<div class="lf-page-data-group__fields">
				<?php foreach ( $value as $child_key => $child_value ) : ?>
					<?php lf_render_page_data_field( $child_value, $name . '[' . lf_page_data_field_name_key( (string) $child_key ) . ']', (string) $child_key, $depth + 1, $in_repeater, $field_errors ); ?>
				<?php endforeach; ?>
			</div>
		</details>
		<?php
		return;
	}

	if ( is_array( $value ) ) {
		$sample = ! empty( $value ) ? reset( $value ) : ( 'methods' === $key ? array( 'name' => '', 'description' => '', 'url' => '' ) : '' );
		$rows   = $value;
		?>
		<fieldset class="lf-page-data-repeater" data-lf-page-repeater data-lf-repeater-name="<?php echo esc_attr( $name ); ?>">
			<legend><?php echo esc_html( $label ); ?></legend>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="" />
			<div class="lf-page-data-repeater__rows" data-lf-repeater-rows>
				<?php foreach ( $rows as $index => $row_value ) : ?>
					<?php lf_render_page_data_repeater_row( $row_value, $name . '[' . absint( $index ) . ']', $index, $in_repeater, $field_errors ); ?>
				<?php endforeach; ?>
			</div>
			<template data-lf-repeater-template>
				<?php lf_render_page_data_repeater_row( lf_page_data_blank_like( $sample ), $name . '[__INDEX__]', '__INDEX__', true, array() ); ?>
			</template>
			<button type="button" class="button" data-lf-repeater-add><?php echo esc_html( lf_admin_text( 'Añadir elemento', 'Add item' ) ); ?></button>
			<span class="screen-reader-text" data-lf-page-repeater-status aria-live="polite"></span>
		</fieldset>
		<?php
		return;
	}

	$id       = sanitize_html_class( 'lf-field-' . str_replace( array( '[', ']' ), '-', $name ) );
	$err_id   = $id . '-error';
	$err_attr = '' !== $field_error ? ' aria-invalid="true" aria-describedby="' . esc_attr( $err_id ) . '"' : '';
	?>
	<div class="lf-page-data-field">
		<label for="<?php echo esc_attr( $id ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label>
		<?php if ( str_contains( $name, '[valueOrder][' ) ) : ?>
			<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"<?php echo $err_attr; ?>>
				<?php foreach ( lf_value_options() as $option => $title ) : ?>
					<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>><?php echo esc_html( $title ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php elseif ( is_bool( $value ) ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0" />
			<input id="<?php echo esc_attr( $id ); ?>" type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $value ); ?><?php echo $err_attr; ?> />
		<?php elseif ( 'featuredCount' === $key && ( is_int( $value ) || is_string( $value ) ) ) : ?>
			<input id="<?php echo esc_attr( $id ); ?>" type="number" min="1" max="12" step="1" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>"<?php echo $err_attr; ?> />
		<?php elseif ( is_int( $value ) || is_float( $value ) ) : ?>
			<input id="<?php echo esc_attr( $id ); ?>" type="number" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>"<?php echo $err_attr; ?> />
		<?php elseif ( is_string( $value ) && preg_match( '/(?:url|uri|href|src|link|image)$/i', $key ) ) : ?>
			<?php
			$is_image = (bool) preg_match( '/(?:image|img|photo|logo|avatar)$/i', $key ) || (bool) preg_match( '/imageUrl/i', $key );
			$is_file  = (bool) preg_match( '/(?:fileUrl|pdf)$/i', $key );
			$targets  = ( ! $is_image && ! $is_file && function_exists( 'lf_internal_link_targets' ) ) ? lf_internal_link_targets() : array();
			?>
			<input id="<?php echo esc_attr( $id ); ?>" type="url" inputmode="url" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="https:// o /es/..."<?php echo $err_attr; ?> />
			<div class="lf-page-control-row">
				<?php if ( ! empty( $targets ) ) : ?>
					<select data-lf-internal-target aria-label="<?php echo esc_attr( lf_admin_text( 'Elegir destino interno', 'Select internal destination' ) ); ?>">
						<option value=""><?php echo esc_html( lf_admin_text( 'Elegir página o entrada interna…', 'Choose internal page or post…' ) ); ?></option>
						<?php foreach ( $targets as $target ) : ?>
							<option value="<?php echo esc_attr( $target['url'] ); ?>" <?php selected( $value, $target['url'] ); ?>>
								<?php echo esc_html( strtoupper( $target['locale'] ) . ' · ' . $target['title'] . ' (' . $target['url'] . ')' ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>
				<button type="button" class="button" data-lf-media-pick data-lf-media-kind="<?php echo esc_attr( $is_image ? 'image' : 'all' ); ?>">
					<?php echo esc_html( $is_image ? lf_admin_text( 'Elegir imagen', 'Choose image' ) : lf_admin_text( 'Elegir archivo', 'Choose file' ) ); ?>
				</button>
				<button type="button" class="button-link" data-lf-media-clear><?php echo esc_html( lf_admin_text( 'Quitar', 'Clear' ) ); ?></button>
			</div>
			<?php if ( $is_image ) : ?>
				<img class="lf-page-media-preview" data-lf-media-preview alt="" <?php echo '' !== $value ? 'src="' . esc_url( $value ) . '"' : 'hidden'; ?> />
			<?php endif; ?>
		<?php elseif ( is_string( $value ) && ! $in_repeater && preg_match( '/^(?:h1|intro|description|p[1-3]|mission|vision|content|about)$/i', $key ) ) : ?>
			<?php
			$editor_id = $id;
			wp_editor(
				$value,
				$editor_id,
				array(
					'textarea_name' => $name,
					'textarea_rows' => 4,
					'media_buttons' => false,
					'teeny'          => true,
					'quicktags'      => false,
					'tinymce'        => array( 'toolbar1' => 'bold,italic,link,unlink', 'toolbar2' => '' ),
				)
			);
			?>
		<?php elseif ( is_string( $value ) && ( strlen( $value ) > 100 || $in_repeater ) ) : ?>
			<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="3"<?php echo $err_attr; ?>><?php echo esc_textarea( $value ); ?></textarea>
		<?php else : ?>
			<input id="<?php echo esc_attr( $id ); ?>" type="text" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>"<?php echo $err_attr; ?> />
		<?php endif; ?>
		<?php if ( '' !== $field_error ) : ?>
			<p id="<?php echo esc_attr( $err_id ); ?>" class="lf-field-error" role="alert"><?php echo esc_html( $field_error ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

function lf_render_page_data_repeater_row( $value, string $name, $index, bool $in_repeater = false, array $field_errors = array() ) {
	?>
	<div class="lf-page-data-repeater__item" data-lf-repeater-item data-lf-repeater-index="<?php echo esc_attr( (string) ( is_numeric( $index ) ? $index : '__INDEX__' ) ); ?>">
		<div class="lf-page-data-repeater__actions">
			<strong data-lf-repeater-label><?php echo esc_html( sprintf( lf_admin_text( 'Elemento %s', 'Item %s' ), (string) ( is_numeric( $index ) ? ( (int) $index + 1 ) : 1 ) ) ); ?></strong>
			<button type="button" class="button-link" data-lf-repeater-up aria-label="<?php echo esc_attr( lf_admin_text( 'Subir elemento', 'Move item up' ) ); ?>">↑</button>
			<button type="button" class="button-link" data-lf-repeater-down aria-label="<?php echo esc_attr( lf_admin_text( 'Bajar elemento', 'Move item down' ) ); ?>">↓</button>
			<button type="button" class="button-link" data-lf-repeater-duplicate><?php echo esc_html( lf_admin_text( 'Duplicar', 'Duplicate' ) ); ?></button>
			<button type="button" class="button-link-delete" data-lf-repeater-remove><?php echo esc_html( lf_admin_text( 'Eliminar', 'Remove' ) ); ?></button>
		</div>
		<div class="lf-page-data-repeater__fields">
			<?php lf_render_page_data_field( $value, $name, 'item', 2, true, $field_errors ); ?>
		</div>
	</div>
	<?php
}

function lf_render_service_metabox( WP_Post $post ) {
	wp_nonce_field( 'lf_save_meta', 'lf_meta_nonce' );
	$num = get_post_meta( $post->ID, 'lf_num', true );
	?>
	<p>
		<label for="lf_num"><strong><?php echo esc_html( lf_admin_text( 'Número (por ejemplo, 01):', 'Number (for example, 01):' ) ); ?></strong></label><br />
		<input type="text" id="lf_num" name="lf_num" class="widefat" value="<?php echo esc_attr( $num ); ?>" />
	</p>
	<?php
}

function lf_render_team_metabox( WP_Post $post ) {
	wp_nonce_field( 'lf_save_meta', 'lf_meta_nonce' );
	$role = get_post_meta( $post->ID, 'lf_role', true );
	?>
	<p>
		<label for="lf_role"><strong><?php echo esc_html( lf_admin_text( 'Rol / cargo:', 'Role / title:' ) ); ?></strong></label><br />
		<input type="text" id="lf_role" name="lf_role" class="widefat" value="<?php echo esc_attr( $role ); ?>" />
	</p>
	<?php
}

function lf_render_resource_metabox( WP_Post $post ) {
	wp_nonce_field( 'lf_save_meta', 'lf_meta_nonce' );
	$format = get_post_meta( $post->ID, 'lf_format', true );
	$size   = get_post_meta( $post->ID, 'lf_size', true );
	$url    = get_post_meta( $post->ID, 'lf_file_url', true );
	lf_render_pdf_picker( $post );
	?>
	<p>
		<label for="lf_format"><strong><?php echo esc_html( lf_admin_text( 'Formato:', 'Format:' ) ); ?></strong></label>
		<input type="text" id="lf_format" name="lf_format" value="<?php echo esc_attr( $format ?: 'PDF' ); ?>" />
		&nbsp;&nbsp;
		<label for="lf_size"><strong><?php echo esc_html( lf_admin_text( 'Tamaño:', 'Size:' ) ); ?></strong></label>
		<input type="text" id="lf_size" name="lf_size" value="<?php echo esc_attr( $size ); ?>" placeholder="2.4 MB" />
	</p>
	<p>
		<label for="lf_file_url"><strong><?php echo esc_html( lf_admin_text( 'URL externa de respaldo', 'External fallback URL' ) ); ?></strong></label><br />
		<input type="url" id="lf_file_url" name="lf_file_url" class="large-text" value="<?php echo esc_attr( $url ); ?>" />
	</p>
	<?php
}

add_action(
	'save_post',
	function ( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['lf_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lf_meta_nonce'] ) ), 'lf_save_meta' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['lf_custom_author'] ) ) {
			update_post_meta( $post_id, 'custom_author', sanitize_text_field( wp_unslash( $_POST['lf_custom_author'] ) ) );
		}
		if ( isset( $_POST['lf_page_key'] ) ) {
			$submitted_key = sanitize_key( wp_unslash( $_POST['lf_page_key'] ) );
			$existing_key   = (string) get_post_meta( $post_id, 'lf_page_key', true );
			$allowed_pages  = lf_page_data_sections();
			$page_language  = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( (int) $post_id ) : '';
			if ( '' !== $existing_key && $existing_key !== $submitted_key ) {
				set_transient( lf_page_meta_notice_key(), array( 'post_id' => (int) $post_id, 'field' => 'lf_page_key', 'message' => lf_admin_text( 'El identificador de página es estable y no se puede cambiar.', 'The page identifier is stable and cannot be changed.' ) ), 60 );
			} elseif ( ! isset( $allowed_pages[ $submitted_key ] ) || lf_page_key_has_conflict( $submitted_key, (int) $post_id, $page_language ) ) {
				set_transient( lf_page_meta_notice_key(), array( 'post_id' => (int) $post_id, 'field' => 'lf_page_key', 'message' => lf_admin_text( 'Seleccione una clave permitida que no esté asignada a otra página del mismo idioma.', 'Choose an allowed key that is not assigned to another page in the same language.' ) ), 60 );
			} else {
				update_post_meta( $post_id, 'lf_page_key', $submitted_key );
			}
		}
		if ( isset( $_POST['lf_page_fields'] ) ) {
			$page_key = (string) get_post_meta( $post_id, 'lf_page_key', true );
			$fields   = wp_unslash( $_POST['lf_page_fields'] );
			if ( ! is_array( $fields ) ) {
				$fields = array();
			}
			foreach ( array( 'aboutPage' => 'valueOrder', 'donatePage' => 'methods', 'contactPage' => 'serviceOptions', 'privacyPage' => 'content', 'termsPage' => 'content' ) as $section => $list ) {
				if ( '' === ( $fields[ $section ][ $list ] ?? null ) ) {
					$fields[ $section ][ $list ] = array();
				}
			}
			$field_errors = array();
			$encoded      = wp_json_encode( $fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
			$sanitized    = false === $encoded ? new WP_Error( 'invalid_page_data', 'No se pudieron serializar los campos.' ) : lf_sanitize_page_data_json( $encoded, $page_key, $field_errors );
			if ( is_wp_error( $sanitized ) ) {
				set_transient( lf_page_meta_notice_key(), array( 'post_id' => (int) $post_id, 'field' => 'lf_page_data', 'message' => lf_admin_text( 'No se guardaron los campos. Revise los enlaces y el contenido permitido.', 'The fields were not saved. Check links and allowed content.' ), 'field_errors' => $field_errors ), 60 );
			} else {
				update_post_meta( $post_id, 'lf_page_data', $sanitized );
				update_post_meta( $post_id, 'lf_page_data_version', lf_page_data_contract_version() );
			}
		}
		if ( isset( $_POST['lf_page_data'] ) ) {
			$page_key     = (string) get_post_meta( $post_id, 'lf_page_key', true );
			$field_errors = array();
			$sanitized    = lf_sanitize_page_data_json( wp_unslash( $_POST['lf_page_data'] ), $page_key, $field_errors );
			if ( is_wp_error( $sanitized ) ) {
				set_transient( lf_page_meta_notice_key(), array( 'post_id' => (int) $post_id, 'field' => 'lf_page_data', 'message' => lf_admin_text( 'No se guardaron los datos. Compruebe la estructura JSON, las secciones y los enlaces.', 'The data was not saved. Check the JSON structure, sections, and links.' ), 'field_errors' => $field_errors ), 60 );
			} else {
				update_post_meta( $post_id, 'lf_page_data', $sanitized );
				update_post_meta( $post_id, 'lf_page_data_version', lf_page_data_contract_version() );
			}
		}
		if ( ! empty( $_POST['lf_convert_page_blocks'] ) && 'page' === get_post_type( $post_id ) && function_exists( 'lf_apply_page_data_conversion' ) ) {
			static $converting = false;
			if ( ! $converting ) {
				$converting = true;
				try {
					lf_apply_page_data_conversion( (int) $post_id );
				} finally {
					$converting = false;
				}
			}
		}
		if ( isset( $_POST['lf_num'] ) ) {
			update_post_meta( $post_id, 'lf_num', sanitize_text_field( wp_unslash( $_POST['lf_num'] ) ) );
		}
		if ( isset( $_POST['lf_role'] ) ) {
			update_post_meta( $post_id, 'lf_role', sanitize_text_field( wp_unslash( $_POST['lf_role'] ) ) );
		}
		if ( isset( $_POST['lf_format'] ) ) {
			update_post_meta( $post_id, 'lf_format', sanitize_text_field( wp_unslash( $_POST['lf_format'] ) ) );
		}
		if ( isset( $_POST['lf_size'] ) ) {
			update_post_meta( $post_id, 'lf_size', sanitize_text_field( wp_unslash( $_POST['lf_size'] ) ) );
		}
		if ( 'lf_resource' === get_post_type( $post_id ) && isset( $_POST['lf_pdf'] ) && current_user_can( 'upload_files' ) ) {
			$pdf = absint( $_POST['lf_pdf'] );
			if ( ! $pdf || ( lf_pdf_attachment( $pdf ) && current_user_can( 'read_post', $pdf ) ) ) {
				update_post_meta( $post_id, '_lf_pdf', $pdf );
			}
		}
		if ( isset( $_POST['lf_file_url'] ) ) {
			update_post_meta( $post_id, 'lf_file_url', esc_url_raw( wp_unslash( $_POST['lf_file_url'] ), array( 'https', 'http' ) ) );
		}
	}
);

/**
 * Columnas en WP Admin: Vistas en Entradas + datos en Contactos y Suscriptores.
 */
add_filter(
	'manage_post_posts_columns',
	function ( $cols ) {
		$cols['lf_views'] = 'Vistas';
		return $cols;
	}
);

add_action(
	'manage_post_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'lf_views' === $col ) {
			echo esc_html( (string) (int) get_post_meta( $post_id, '_lf_views', true ) );
		}
	},
	10,
	2
);

add_filter(
	'manage_edit-post_sortable_columns',
	function ( $cols ) {
		$cols['lf_views'] = 'lf_views';
		return $cols;
	}
);

add_action(
	'pre_get_posts',
	function ( WP_Query $query ) {
		if ( is_admin() && $query->is_main_query() && 'lf_views' === $query->get( 'orderby' ) ) {
			$query->set( 'meta_key', '_lf_views' );
			$query->set( 'orderby', 'meta_value_num' );
		}
	}
);

add_filter(
	'manage_lf_contact_posts_columns',
	function () {
		return array(
			'cb'                 => '<input type="checkbox" />',
			'title'              => 'Remitente',
			'lf_email'           => 'Email',
			'lf_org'             => 'Organización',
			'lf_service'         => 'Servicio',
			'lf_message'         => 'Mensaje',
			'lf_contact_status'  => 'Estado',
			'lf_delivery_status' => 'Entrega',
			'lf_locale'          => 'Idioma',
			'date'               => 'Fecha',
		);
	}
);

add_action(
	'manage_lf_contact_posts_custom_column',
	function ( $col, $post_id ) {
		$map = array(
			'lf_email'   => '_lf_email',
			'lf_org'     => '_lf_org',
			'lf_service' => '_lf_service',
			'lf_message' => '_lf_message',
		);
		if ( isset( $map[ $col ] ) ) {
			$val = (string) get_post_meta( $post_id, $map[ $col ], true );
			echo esc_html( 'lf_message' === $col ? wp_trim_words( $val, 18 ) : $val );
			return;
		}
		if ( 'lf_contact_status' === $col ) {
			echo esc_html( (string) get_post_meta( $post_id, '_lf_contact_status', true ) ?: 'new' );
		} elseif ( 'lf_delivery_status' === $col ) {
			echo esc_html( (string) get_post_meta( $post_id, '_lf_delivery_status', true ) ?: 'pending' );
		} elseif ( 'lf_locale' === $col ) {
			echo esc_html( strtoupper( (string) get_post_meta( $post_id, '_lf_locale', true ) ) );
		}
	},
	10,
	2
);

add_filter(
	'manage_lf_subscriber_posts_columns',
	function () {
		return array(
			'cb'                 => '<input type="checkbox" />',
			'title'              => 'Email',
			'lf_sub_status'      => 'Estado',
			'lf_delivery_status' => 'Entrega',
			'lf_locale'          => 'Idioma',
			'date'               => 'Suscrito',
		);
	}
);

add_action(
	'manage_lf_subscriber_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'lf_locale' === $col ) {
			echo esc_html( strtoupper( (string) get_post_meta( $post_id, '_lf_locale', true ) ) );
		} elseif ( 'lf_sub_status' === $col ) {
			echo esc_html( '1' === (string) get_post_meta( $post_id, '_lf_unsubscribed', true ) ? 'unsubscribed' : 'active' );
		} elseif ( 'lf_delivery_status' === $col ) {
			echo esc_html( (string) get_post_meta( $post_id, '_lf_delivery_status', true ) ?: 'pending' );
		}
	},
	10,
	2
);
