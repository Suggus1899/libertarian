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

function lf_sanitize_page_data_value( $value, string $field = '' ) {
	if ( is_object( $value ) ) {
		$clean = new stdClass();
		foreach ( get_object_vars( $value ) as $key => $child ) {
			$sanitized = lf_sanitize_page_data_value( $child, (string) $key );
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
			$sanitized = lf_sanitize_page_data_value( $child, is_string( $key ) ? $key : $field );
			if ( is_wp_error( $sanitized ) ) {
				return $sanitized;
			}
			$clean[ $key ] = $sanitized;
		}
		return $clean;
	}

	if ( ! is_string( $value ) ) {
		return is_null( $value ) || is_bool( $value ) || is_int( $value ) || is_float( $value )
			? $value
			: new WP_Error( 'invalid_page_data_type', 'El contenido contiene un tipo de dato no permitido.', array( 'status' => 400 ) );
	}

	if ( preg_match( '/(?:url|uri|href|src|link|image)$/i', $field ) ) {
		$sanitized = esc_url_raw( $value, array( 'http', 'https', 'mailto', 'tel' ) );
		if ( '' !== trim( $value ) && '' === $sanitized ) {
			return new WP_Error( 'invalid_page_data_url', 'El contenido incluye un enlace no permitido.', array( 'status' => 400 ) );
		}
		return $sanitized;
	}

	if ( preg_match( '/(?:html|content|body|description|copy)$/i', $field ) ) {
		return wp_kses_post( $value );
	}

	return sanitize_text_field( $value );
}

function lf_sanitize_page_data_json( $value, string $page_key ) {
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

	$sanitized = lf_sanitize_page_data_value( $decoded );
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
					return (string) get_post_meta( $post->ID, 'lf_format', true );
				},
			)
		);

		register_graphql_field(
			'LfResource',
			'resourceSize',
			array(
				'type'    => 'String',
				'resolve' => function ( $post ) {
					return (string) get_post_meta( $post->ID, 'lf_size', true );
				},
			)
		);

		register_graphql_field(
			'LfResource',
			'resourceFileUrl',
			array(
				'type'    => 'String',
				'resolve' => function ( $post ) {
					return (string) get_post_meta( $post->ID, 'lf_file_url', true );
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

function lf_render_page_metabox( WP_Post $post ) {
	wp_nonce_field( 'lf_save_meta', 'lf_meta_nonce' );
	$key  = get_post_meta( $post->ID, 'lf_page_key', true );
	$data = get_post_meta( $post->ID, 'lf_page_data', true );
	$notice = get_transient( lf_page_meta_notice_key() );
	if ( isset( $_GET['lf_page_meta_error'] ) && is_array( $notice ) && (int) ( $notice['post_id'] ?? 0 ) === (int) $post->ID ) {
		delete_transient( lf_page_meta_notice_key() );
	} else {
		$notice = null;
	}
	?>
	<div class="lf-meta-field">
		<label for="lf_page_key"><strong><?php echo esc_html( lf_admin_text( 'Identificador estable de página', 'Stable page identifier' ) ); ?> (<code>lf_page_key</code>)</strong></label>
		<input type="text" id="lf_page_key" name="lf_page_key" class="regular-text code" value="<?php echo esc_attr( $key ); ?>" placeholder="home | nosotros | servicios | ..." />
		<p class="description"><?php echo esc_html( lf_admin_text( 'No lo cambie durante la migración. Identifica la misma página en español e inglés.', 'Keep this unchanged during migration. It identifies the same page in Spanish and English.' ) ); ?></p>
		<?php if ( is_array( $notice ) && 'lf_page_key' === ( $notice['field'] ?? '' ) ) : ?>
			<div class="notice notice-error inline" role="alert"><p><?php echo esc_html( $notice['message'] ); ?></p></div>
		<?php endif; ?>
	</div>
	<div class="lf-meta-field">
		<label for="lf_page_data"><strong><?php echo esc_html( lf_admin_text( 'Datos estructurados heredados (lf_page_data)', 'Legacy structured data (lf_page_data)' ) ); ?></strong></label><br />
		<textarea id="lf_page_data" name="lf_page_data" rows="10" class="large-text code"><?php echo esc_textarea( $data ?: '{}' ); ?></textarea>
		<p class="description"><?php echo esc_html( lf_admin_text( 'Este campo se conserva durante la transición. La edición por bloques reemplazará este control en una fase posterior.', 'This field remains during the transition. Block editing will replace this control in a later phase.' ) ); ?></p>
		<?php if ( is_array( $notice ) && 'lf_page_data' === ( $notice['field'] ?? '' ) ) : ?>
			<div class="notice notice-error inline" role="alert"><p><?php echo esc_html( $notice['message'] ); ?></p></div>
		<?php endif; ?>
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
	?>
	<p>
		<label for="lf_format"><strong><?php echo esc_html( lf_admin_text( 'Formato:', 'Format:' ) ); ?></strong></label>
		<input type="text" id="lf_format" name="lf_format" value="<?php echo esc_attr( $format ?: 'PDF' ); ?>" />
		&nbsp;&nbsp;
		<label for="lf_size"><strong><?php echo esc_html( lf_admin_text( 'Tamaño:', 'Size:' ) ); ?></strong></label>
		<input type="text" id="lf_size" name="lf_size" value="<?php echo esc_attr( $size ); ?>" placeholder="2.4 MB" />
	</p>
	<p>
		<label for="lf_file_url"><strong><?php echo esc_html( lf_admin_text( 'URL del archivo (biblioteca de medios):', 'File URL (Media Library):' ) ); ?></strong></label><br />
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
		if ( isset( $_POST['lf_page_data'] ) ) {
			$page_key  = (string) get_post_meta( $post_id, 'lf_page_key', true );
			$sanitized = lf_sanitize_page_data_json( wp_unslash( $_POST['lf_page_data'] ), $page_key );
			if ( is_wp_error( $sanitized ) ) {
				set_transient( lf_page_meta_notice_key(), array( 'post_id' => (int) $post_id, 'field' => 'lf_page_data', 'message' => lf_admin_text( 'No se guardaron los datos. Compruebe la estructura JSON, las secciones y los enlaces.', 'The data was not saved. Check the JSON structure, sections, and links.' ) ), 60 );
			} else {
				update_post_meta( $post_id, 'lf_page_data', $sanitized );
				update_post_meta( $post_id, 'lf_page_data_version', lf_page_data_contract_version() );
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
		if ( isset( $_POST['lf_file_url'] ) ) {
			update_post_meta( $post_id, 'lf_file_url', esc_url_raw( wp_unslash( $_POST['lf_file_url'] ) ) );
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
			'cb'         => '<input type="checkbox" />',
			'title'      => 'Remitente',
			'lf_email'   => 'Email',
			'lf_org'     => 'Organización',
			'lf_service' => 'Servicio',
			'lf_message' => 'Mensaje',
			'date'       => 'Fecha',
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
		}
	},
	10,
	2
);

add_filter(
	'manage_lf_subscriber_posts_columns',
	function () {
		return array(
			'cb'        => '<input type="checkbox" />',
			'title'     => 'Email',
			'lf_locale' => 'Idioma',
			'date'      => 'Suscrito',
		);
	}
);

add_action(
	'manage_lf_subscriber_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'lf_locale' === $col ) {
			echo esc_html( strtoupper( (string) get_post_meta( $post_id, '_lf_locale', true ) ) );
		}
	},
	10,
	2
);
