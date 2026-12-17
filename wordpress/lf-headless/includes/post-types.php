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
				'name'          => 'Tipos de artículo',
				'singular_name' => 'Tipo de artículo',
				'menu_name'     => 'Tipo (Ensayo/Opinión)',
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
				'name'          => 'Servicios',
				'singular_name' => 'Servicio',
				'add_new_item'  => 'Añadir servicio',
			),
			'public'              => true,
			'show_in_rest'        => true,
			'show_in_graphql'     => true,
			'graphql_single_name' => 'lfService',
			'graphql_plural_name' => 'lfServices',
			'menu_icon'           => 'dashicons-portfolio',
			'supports'            => array( 'title', 'editor', 'page-attributes', 'custom-fields' ),
		)
	);

	register_post_type(
		'lf_team',
		array(
			'labels'              => array(
				'name'          => 'Equipo',
				'singular_name' => 'Miembro',
				'add_new_item'  => 'Añadir miembro',
			),
			'public'              => true,
			'show_in_rest'        => true,
			'show_in_graphql'     => true,
			'graphql_single_name' => 'lfTeamMember',
			'graphql_plural_name' => 'lfTeamMembers',
			'menu_icon'           => 'dashicons-groups',
			'supports'            => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'custom-fields' ),
		)
	);

	register_post_type(
		'lf_resource',
		array(
			'labels'              => array(
				'name'          => 'Recursos',
				'singular_name' => 'Recurso',
				'add_new_item'  => 'Añadir recurso',
			),
			'public'              => true,
			'show_in_rest'        => true,
			'show_in_graphql'     => true,
			'graphql_single_name' => 'lfResource',
			'graphql_plural_name' => 'lfResources',
			'menu_icon'           => 'dashicons-media-document',
			'supports'            => array( 'title', 'editor', 'page-attributes', 'custom-fields' ),
		)
	);

	// 3. CPTs privados de formularios (no expuestos en público ni GraphQL)
	register_post_type(
		'lf_contact',
		array(
			'labels'          => array(
				'name'          => 'Mensajes de Contacto',
				'singular_name' => 'Mensaje',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-email-alt',
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'map_meta_cap'    => true,
		)
	);

	register_post_type(
		'lf_subscriber',
		array(
			'labels'          => array(
				'name'          => 'Suscriptores',
				'singular_name' => 'Suscriptor',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-megaphone',
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'map_meta_cap'    => true,
		)
	);

	// 4. Meta fields registrados en REST
	$edit_auth = function () {
		return current_user_can( 'edit_posts' );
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
		)
	);

	register_post_meta(
		'post',
		'_lf_views',
		array(
			'type'              => 'integer',
			'single'            => true,
			'default'           => 0,
			'show_in_rest'      => true,
			'sanitize_callback' => 'absint',
			'auth_callback'     => $edit_auth,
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
			)
		);
	}
}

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
			'Detalles Editorial (Headless)',
			'lf_render_post_metabox',
			'post',
			'side',
			'default'
		);

		add_meta_box(
			'lf_page_meta',
			'Datos Estructurados (Headless)',
			'lf_render_page_metabox',
			'page',
			'normal',
			'default'
		);

		add_meta_box(
			'lf_service_meta',
			'Número de Servicio',
			'lf_render_service_metabox',
			'lf_service',
			'side',
			'default'
		);

		add_meta_box(
			'lf_team_meta',
			'Cargo / Rol',
			'lf_render_team_metabox',
			'lf_team',
			'side',
			'default'
		);

		add_meta_box(
			'lf_resource_meta',
			'Archivo y Metadatos del Recurso',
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
		<label for="lf_custom_author"><strong>Autor visible (opcional)</strong></label><br />
		<input type="text" id="lf_custom_author" name="lf_custom_author" class="widefat" value="<?php echo esc_attr( $author ); ?>" placeholder="Ej. Dr. Alejandro Ríos" />
	</p>
	<p>
		<strong>Vistas acumuladas:</strong> <?php echo esc_html( (string) $views ); ?>
	</p>
	<?php
}

function lf_render_page_metabox( WP_Post $post ) {
	wp_nonce_field( 'lf_save_meta', 'lf_meta_nonce' );
	$key  = get_post_meta( $post->ID, 'lf_page_key', true );
	$data = get_post_meta( $post->ID, 'lf_page_data', true );
	?>
	<p>
		<label for="lf_page_key"><strong>Clave de página (<code>lf_page_key</code>):</strong></label>
		<input type="text" id="lf_page_key" name="lf_page_key" class="regular-text code" value="<?php echo esc_attr( $key ); ?>" placeholder="home | nosotros | servicios | ..." />
	</p>
	<p>
		<label for="lf_page_data"><strong>Datos estructurados JSON (<code>lf_page_data</code>):</strong></label><br />
		<textarea id="lf_page_data" name="lf_page_data" rows="10" class="large-text code"><?php echo esc_textarea( $data ?: '{}' ); ?></textarea>
	</p>
	<?php
}

function lf_render_service_metabox( WP_Post $post ) {
	wp_nonce_field( 'lf_save_meta', 'lf_meta_nonce' );
	$num = get_post_meta( $post->ID, 'lf_num', true );
	?>
	<p>
		<label for="lf_num"><strong>Número (ej. 01):</strong></label><br />
		<input type="text" id="lf_num" name="lf_num" class="widefat" value="<?php echo esc_attr( $num ); ?>" />
	</p>
	<?php
}

function lf_render_team_metabox( WP_Post $post ) {
	wp_nonce_field( 'lf_save_meta', 'lf_meta_nonce' );
	$role = get_post_meta( $post->ID, 'lf_role', true );
	?>
	<p>
		<label for="lf_role"><strong>Rol / Cargo:</strong></label><br />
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
		<label for="lf_format"><strong>Formato:</strong></label>
		<input type="text" id="lf_format" name="lf_format" value="<?php echo esc_attr( $format ?: 'PDF' ); ?>" />
		&nbsp;&nbsp;
		<label for="lf_size"><strong>Tamaño:</strong></label>
		<input type="text" id="lf_size" name="lf_size" value="<?php echo esc_attr( $size ); ?>" placeholder="2.4 MB" />
	</p>
	<p>
		<label for="lf_file_url"><strong>URL del archivo (Media Library):</strong></label><br />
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
			update_post_meta( $post_id, 'lf_page_key', sanitize_key( wp_unslash( $_POST['lf_page_key'] ) ) );
		}
		if ( isset( $_POST['lf_page_data'] ) ) {
			$raw_json = wp_unslash( $_POST['lf_page_data'] );
			$decoded  = json_decode( $raw_json, true );
			if ( null !== $decoded ) {
				update_post_meta( $post_id, 'lf_page_data', wp_json_encode( $decoded, JSON_UNESCAPED_UNICODE ) );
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
