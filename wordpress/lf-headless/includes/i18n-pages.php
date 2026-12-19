<?php
/**
 * Páginas dinámicas jerárquicas, colisiones, historial de slugs,
 * redirecciones permanentes sin bucles y resolución de enlaces internos.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LF_REDIRECTS_OPTION = 'lf_redirects';

function lf_i18n_reserved_top_segments(): array {
	return array(
		'nosotros',
		'about',
		'servicios',
		'services',
		'ensayos',
		'essays',
		'contacto',
		'contact',
		'equipo',
		'team',
		'recursos',
		'resources',
		'suscribirse',
		'subscribe',
		'donar',
		'donate',
		'privacidad',
		'privacy',
		'terminos',
		'terms',
		'api',
		'admin',
		'_next',
		'_vercel',
		'sitemap.xml',
		'robots.txt',
		'rss.xml',
		'icon',
		'manifest.webmanifest',
		'opengraph-image',
		'twitter-image',
	);
}

function lf_i18n_system_key_routes(): array {
	return array(
		'home'        => array( 'es' => '', 'en' => '' ),
		'nosotros'    => array( 'es' => 'nosotros', 'en' => 'about' ),
		'servicios'   => array( 'es' => 'servicios', 'en' => 'services' ),
		'ensayos'     => array( 'es' => 'ensayos', 'en' => 'essays' ),
		'contacto'    => array( 'es' => 'contacto', 'en' => 'contact' ),
		'equipo'      => array( 'es' => 'equipo', 'en' => 'team' ),
		'recursos'    => array( 'es' => 'recursos', 'en' => 'resources' ),
		'suscribirse' => array( 'es' => 'suscribirse', 'en' => 'subscribe' ),
		'donar'       => array( 'es' => 'donar', 'en' => 'donate' ),
		'privacidad'  => array( 'es' => 'privacidad', 'en' => 'privacy' ),
		'terminos'    => array( 'es' => 'terminos', 'en' => 'terms' ),
	);
}

function lf_redirects_normalize_path( string $path ): string {
	$clean = wp_parse_url( trim( $path ), PHP_URL_PATH );
	$clean = is_string( $clean ) ? $clean : '';
	$clean = preg_replace( '#^/(es|en)(?=/|$)#i', '', $clean );
	$segments = array_values(
		array_filter(
			explode( '/', trim( (string) $clean, '/' ) ),
			static function ( string $seg ): bool {
				return '' !== $seg && '.' !== $seg && '..' !== $seg;
			}
		)
	);
	$normalized = array();
	foreach ( $segments as $seg ) {
		$slug = sanitize_title( $seg );
		if ( '' !== $slug ) {
			$normalized[] = $slug;
		}
	}
	return empty( $normalized ) ? '/' : '/' . implode( '/', $normalized );
}

function lf_i18n_page_uri_path( WP_Post $post ): string {
	$uri = trim( (string) get_page_uri( $post ), '/' );
	if ( '' === $uri && '' !== $post->post_name ) {
		$uri = $post->post_name;
	}
	$norm = lf_redirects_normalize_path( '/' . $uri );
	return '/' === $norm ? '' : ltrim( $norm, '/' );
}

function lf_i18n_detect_page_collision( int $post_id, string $uri_path, string $locale ): ?WP_Error {
	$locale   = 'en' === $locale ? 'en' : 'es';
	$page_key = (string) get_post_meta( $post_id, 'lf_page_key', true );
	$system   = lf_i18n_system_key_routes();

	// Las 22 páginas del sistema conservan sus rutas reservadas oficiales.
	if ( '' !== $page_key && isset( $system[ $page_key ] ) ) {
		return null;
	}

	$norm = trim( $uri_path, '/' );
	if ( '' === $norm ) {
		return new WP_Error( 'reserved_route', lf_admin_text( 'La ruta raíz está reservada para la portada del sitio.', 'The root path is reserved for the homepage.' ) );
	}

	$top_segment = explode( '/', $norm )[0];
	if ( in_array( $top_segment, lf_i18n_reserved_top_segments(), true ) ) {
		return new WP_Error(
			'reserved_route',
			sprintf(
				lf_admin_text( 'La ruta "%s" colisiona con una ruta reservada del sistema.', 'Path "%s" collides with a reserved system route.' ),
				$norm
			)
		);
	}

	$existing = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'lang'           => '',
			'post__not_in'   => array( $post_id ),
		)
	);
	foreach ( $existing as $other ) {
		if ( ! $other instanceof WP_Post ) {
			continue;
		}
		$other_lang = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $other->ID, 'slug' ) : 'es';
		if ( ( $other_lang ?: 'es' ) !== $locale ) {
			continue;
		}
		if ( lf_i18n_page_uri_path( $other ) === $norm ) {
			return new WP_Error(
				'duplicate_route',
				sprintf(
					lf_admin_text( 'Otra página publicada ya usa la ruta "%s" en este idioma.', 'Another published page already uses path "%s" in this locale.' ),
					$norm
				)
			);
		}
	}

	return null;
}

add_action(
	'save_post_page',
	function ( int $post_id, WP_Post $post ) {
		static $reverting = false;
		if ( $reverting || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( 'publish' !== $post->post_status ) {
			return;
		}

		$locale   = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post_id, 'slug' ) : 'es';
		$locale   = 'en' === $locale ? 'en' : 'es';
		$uri_path = lf_i18n_page_uri_path( $post );
		$err      = lf_i18n_detect_page_collision( $post_id, $uri_path, $locale );
		if ( $err instanceof WP_Error ) {
			set_transient( 'lf_page_collision_' . $post_id, $err->get_error_message(), 120 );
			$reverting = true;
			try {
				wp_update_post(
					array(
						'ID'          => $post_id,
						'post_status' => 'draft',
					)
				);
			} finally {
				$reverting = false;
			}
		} else {
			delete_transient( 'lf_page_collision_' . $post_id );
		}
	},
	25,
	2
);

add_action(
	'admin_notices',
	function () {
		$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
		if ( $post_id <= 0 ) {
			return;
		}
		$msg = get_transient( 'lf_page_collision_' . $post_id );
		if ( is_string( $msg ) && '' !== $msg ) {
			delete_transient( 'lf_page_collision_' . $post_id );
			echo '<div class="notice notice-error"><p><strong>' . esc_html( lf_admin_text( 'Colisión de ruta:', 'Route collision:' ) ) . '</strong> ' . esc_html( $msg ) . ' ' . esc_html( lf_admin_text( 'La página se guardó como borrador.', 'Page saved as draft.' ) ) . '</p></div>';
		}
	}
);

function lf_redirects_get_all(): array {
	$raw = get_option( LF_REDIRECTS_OPTION, array() );
	return is_array( $raw ) ? array_values( $raw ) : array();
}

function lf_redirects_save_rule( string $locale, string $from_path, string $to_path, int $code = 301 ) {
	$locale = 'en' === $locale ? 'en' : 'es';
	$from   = lf_redirects_normalize_path( $from_path );
	$to     = lf_redirects_normalize_path( $to_path );
	$code   = in_array( $code, array( 301, 302, 307, 308 ), true ) ? $code : 301;

	if ( '/' === $from ) {
		return new WP_Error( 'invalid_from', lf_admin_text( 'No se puede redirigir la portada.', 'Root path cannot be redirected.' ) );
	}
	if ( $from === $to ) {
		return new WP_Error( 'redirect_self_loop', lf_admin_text( 'El origen y el destino no pueden ser iguales.', 'Source and destination cannot match.' ) );
	}

	$rules = lf_redirects_get_all();

	// Evita bucles: recorre las reglas existentes desde $to para detectar retorno a $from.
	$cursor = $to;
	$seen   = array( $to => true );
	for ( $hop = 0; $hop < 20; $hop++ ) {
		$found_next = null;
		foreach ( $rules as $rule ) {
			if ( ( $rule['locale'] ?? '' ) === $locale && ( $rule['from'] ?? '' ) === $cursor ) {
				$found_next = (string) ( $rule['to'] ?? '' );
				break;
			}
		}
		if ( null === $found_next ) {
			break;
		}
		if ( $found_next === $from || isset( $seen[ $found_next ] ) ) {
			return new WP_Error( 'redirect_cycle', lf_admin_text( 'La redirección crearía un bucle.', 'Redirect would create a loop.' ) );
		}
		$seen[ $found_next ] = true;
		$cursor              = $found_next;
	}
	$final_to = $cursor;

	$updated = array();
	foreach ( $rules as $rule ) {
		if ( ( $rule['locale'] ?? '' ) === $locale ) {
			// Aplana cadenas X -> from convirtiéndolas directamente en X -> final_to.
			if ( ( $rule['to'] ?? '' ) === $from ) {
				if ( ( $rule['from'] ?? '' ) === $final_to ) {
					continue;
				}
				$rule['to'] = $final_to;
			}
			// Reemplaza regla previa con el mismo origen.
			if ( ( $rule['from'] ?? '' ) === $from ) {
				continue;
			}
			// Si antes $to redirigía hacia otro lugar y ya está activo en la URL, limpia reglas duplicadas exactas.
		}
		$updated[] = $rule;
	}

	$new_rule = array(
		'id'     => wp_generate_uuid4(),
		'locale' => $locale,
		'from'   => $from,
		'to'     => $final_to,
		'code'   => $code,
	);
	array_unshift( $updated, $new_rule );
	update_option( LF_REDIRECTS_OPTION, array_values( $updated ), false );
	return $new_rule;
}

function lf_redirects_delete_rule( string $rule_id ): bool {
	$rules    = lf_redirects_get_all();
	$filtered = array_values(
		array_filter(
			$rules,
			static function ( array $rule ) use ( $rule_id ): bool {
				return ( $rule['id'] ?? '' ) !== $rule_id;
			}
		)
	);
	if ( count( $filtered ) === count( $rules ) ) {
		return false;
	}
	update_option( LF_REDIRECTS_OPTION, $filtered, false );
	return true;
}

function lf_redirects_remove_for_active_path( string $locale, string $active_path ): void {
	$norm  = lf_redirects_normalize_path( $active_path );
	$rules = lf_redirects_get_all();
	$clean = array_values(
		array_filter(
			$rules,
			static function ( array $rule ) use ( $locale, $norm ): bool {
				return ! ( ( $rule['locale'] ?? '' ) === $locale && ( $rule['from'] ?? '' ) === $norm );
			}
		)
	);
	if ( count( $clean ) !== count( $rules ) ) {
		update_option( LF_REDIRECTS_OPTION, $clean, false );
	}
}

function lf_i18n_track_slug_history( int $post_id, WP_Post $post ): void {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( ! in_array( $post->post_type, array( 'page', 'post' ), true ) || 'publish' !== $post->post_status ) {
		return;
	}
	$locale = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post_id, 'slug' ) : 'es';
	$locale = 'en' === $locale ? 'en' : 'es';

	if ( 'post' === $post->post_type ) {
		$prefix  = 'en' === $locale ? '/essays/' : '/ensayos/';
		$current = lf_redirects_normalize_path( $prefix . $post->post_name );
	} else {
		$uri     = lf_i18n_page_uri_path( $post );
		$current = '' === $uri ? '/' : '/' . $uri;
	}

	$previous = (string) get_post_meta( $post_id, '_lf_last_published_uri', true );
	update_post_meta( $post_id, '_lf_last_published_uri', $current );

	if ( '' !== $current && '/' !== $current ) {
		lf_redirects_remove_for_active_path( $locale, $current );
	}

	if ( '' !== $previous && '/' !== $previous && '' !== $current && $previous !== $current ) {
		$history = get_post_meta( $post_id, '_lf_slug_history', true );
		if ( ! is_array( $history ) ) {
			$history = array();
		}
		if ( ! in_array( $previous, $history, true ) ) {
			$history[] = $previous;
			update_post_meta( $post_id, '_lf_slug_history', $history );
		}
		lf_redirects_save_rule( $locale, $previous, $current, 301 );
		if ( function_exists( 'lf_send_revalidate_webhook' ) ) {
			lf_send_revalidate_webhook(
				$post,
				'rename',
				array(
					'oldPath' => $previous,
					'uriPath' => $current,
				)
			);
		}
	}
}
add_action( 'save_post', 'lf_i18n_track_slug_history', 30, 2 );

function lf_resolve_internal_url( int $post_id, string $target_locale = '' ): ?array {
	if ( $post_id <= 0 ) {
		return null;
	}
	$resolved_id = $post_id;
	if ( '' !== $target_locale && function_exists( 'pll_get_post' ) ) {
		$tr_id = (int) pll_get_post( $post_id, $target_locale );
		if ( $tr_id <= 0 ) {
			return null;
		}
		$resolved_id = $tr_id;
	}

	$post = get_post( $resolved_id );
	if ( ! $post || 'publish' !== $post->post_status ) {
		return null;
	}

	$locale = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post->ID, 'slug' ) : 'es';
	$locale = 'en' === $locale ? 'en' : 'es';

	if ( 'post' === $post->post_type ) {
		$seg  = 'en' === $locale ? 'essays' : 'ensayos';
		$href = '/' . $seg . '/' . rawurlencode( $post->post_name );
	} elseif ( 'page' === $post->post_type ) {
		$page_key = (string) get_post_meta( $post->ID, 'lf_page_key', true );
		$system   = lf_i18n_system_key_routes();
		if ( '' !== $page_key && isset( $system[ $page_key ] ) ) {
			$seg  = $system[ $page_key ][ $locale ];
			$href = '' === $seg ? '/' : '/' . $seg;
		} else {
			$uri  = lf_i18n_page_uri_path( $post );
			$href = '' === $uri ? '/' : '/' . $uri;
		}
	} elseif ( 'lf_service' === $post->post_type ) {
		$href = 'en' === $locale ? '/services' : '/servicios';
	} elseif ( 'lf_team' === $post->post_type ) {
		$href = 'en' === $locale ? '/team' : '/equipo';
	} elseif ( 'lf_resource' === $post->post_type ) {
		$href = 'en' === $locale ? '/resources' : '/recursos';
	} else {
		return null;
	}

	$absolute = '/' . $locale . ( '/' === $href ? '' : $href );
	return array(
		'id'           => $post->ID,
		'locale'       => $locale,
		'href'         => $href,
		'absolutePath' => $absolute,
	);
}

function lf_rewrite_internal_links( string $html, string $locale ): string {
	$locale = 'en' === $locale ? 'en' : 'es';
	if ( '' === $html ) {
		return $html;
	}

	$html = (string) preg_replace_callback(
		'/\[lf-link\s+id=["\']?(\d+)["\']?(?:\s+label=["\']([^"\']+)["\'])?[^\]]*\]/i',
		static function ( array $m ) use ( $locale ): string {
			$resolved = lf_resolve_internal_url( (int) $m[1], $locale );
			if ( ! $resolved ) {
				return esc_html( $m[2] ?? '' );
			}
			$post  = get_post( $resolved['id'] );
			$label = $m[2] ?? ( $post ? $post->post_title : $resolved['absolutePath'] );
			return '<a href="' . esc_url( $resolved['absolutePath'] ) . '" data-lf-post-id="' . (int) $resolved['id'] . '">' . esc_html( $label ) . '</a>';
		},
		$html
	);

	return (string) preg_replace_callback(
		'/<a\b([^>]*data-lf-post-id=["\']?(\d+)["\']?[^>]*)>/i',
		static function ( array $m ) use ( $locale ): string {
			$attrs    = $m[1];
			$resolved = lf_resolve_internal_url( (int) $m[2], $locale );
			if ( ! $resolved ) {
				return $m[0];
			}
			if ( preg_match( '/\bhref=["\'][^"\']*["\']/i', $attrs ) ) {
				$attrs = (string) preg_replace( '/\bhref=["\'][^"\']*["\']/i', 'href="' . esc_attr( $resolved['absolutePath'] ) . '"', $attrs, 1 );
			} else {
				$attrs .= ' href="' . esc_attr( $resolved['absolutePath'] ) . '"';
			}
			return '<a' . $attrs . '>';
		},
		$html
	);
}

function lf_i18n_resolve_dynamic_page_request( string $locale, string $raw_path, bool $preview = false ): array {
	$locale    = 'en' === $locale ? 'en' : 'es';
	$norm      = lf_redirects_normalize_path( $raw_path );
	$uri_clean = ltrim( $norm, '/' );

	if ( '' === $uri_clean ) {
		return array( 'kind' => 'not_found' );
	}

	$statuses = $preview ? array( 'publish', 'draft', 'pending', 'future', 'private' ) : array( 'publish' );
	$pages    = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => $statuses,
			'posts_per_page' => -1,
			'lang'           => '',
		)
	);

	$matched = null;
	foreach ( $pages as $candidate ) {
		if ( ! $candidate instanceof WP_Post ) {
			continue;
		}
		$p_lang = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $candidate->ID, 'slug' ) : 'es';
		if ( ( $p_lang ?: 'es' ) !== $locale ) {
			continue;
		}
		if ( lf_i18n_page_uri_path( $candidate ) === $uri_clean ) {
			$matched = $candidate;
			break;
		}
	}

	if ( $matched instanceof WP_Post ) {
		$breadcrumbs = array();
		$ancestors   = array_reverse( get_post_ancestors( $matched->ID ) );
		foreach ( $ancestors as $aid ) {
			$anc = get_post( (int) $aid );
			if ( $anc instanceof WP_Post && ( $preview || 'publish' === $anc->post_status ) ) {
				$anc_uri       = lf_i18n_page_uri_path( $anc );
				$breadcrumbs[] = array(
					'title' => $anc->post_title,
					'href'  => '/' . $anc_uri,
				);
			}
		}

		$other_locale = 'en' === $locale ? 'es' : 'en';
		$translation  = lf_resolve_internal_url( $matched->ID, $other_locale );
		if ( $preview && ! $translation && function_exists( 'pll_get_post' ) ) {
			$tr_id = (int) pll_get_post( $matched->ID, $other_locale );
			$tr    = $tr_id > 0 ? get_post( $tr_id ) : null;
			if ( $tr instanceof WP_Post ) {
				$translation = array(
					'id'           => $tr->ID,
					'locale'       => $other_locale,
					'href'         => '/' . lf_i18n_page_uri_path( $tr ),
					'absolutePath' => '/' . $other_locale . '/' . lf_i18n_page_uri_path( $tr ),
				);
			}
		}

		$sections_html = function_exists( 'lf_render_page_sections_html' ) ? lf_render_page_sections_html( $matched ) : '';
		$raw_html      = '' !== trim( $sections_html ) ? $sections_html : (string) apply_filters( 'the_content', $matched->post_content );
		$content_html  = wp_kses_post( lf_rewrite_internal_links( $raw_html, $locale ) );

		return array(
			'kind'        => 'page',
			'id'          => $matched->ID,
			'status'      => $matched->post_status,
			'locale'      => $locale,
			'title'       => $matched->post_title,
			'slug'        => $matched->post_name,
			'path'        => '/' . $uri_clean,
			'excerpt'     => wp_strip_all_tags( $matched->post_excerpt ),
			'contentHtml' => $content_html,
			'breadcrumbs' => $breadcrumbs,
			'translation' => $translation ? array(
				'locale'       => $translation['locale'],
				'path'         => $translation['href'],
				'absolutePath' => $translation['absolutePath'],
			) : null,
			'seo'         => array(
				'title'    => (string) get_post_meta( $matched->ID, '_yoast_wpseo_title', true ),
				'metaDesc' => (string) get_post_meta( $matched->ID, '_yoast_wpseo_metadesc', true ),
			),
		);
	}

	foreach ( lf_redirects_get_all() as $rule ) {
		if ( ( $rule['locale'] ?? '' ) === $locale && ( $rule['from'] ?? '' ) === $norm ) {
			$target_to = (string) ( $rule['to'] ?? '' );
			return array(
				'kind'   => 'redirect',
				'code'   => (int) ( $rule['code'] ?? 301 ),
				'to'     => '/' . $locale . ( '/' === $target_to ? '' : $target_to ),
			);
		}
	}

	return array( 'kind' => 'not_found' );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'lf/v1',
			'/resolve-page',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => function ( WP_REST_Request $request ) {
					return '1' !== (string) $request->get_param( 'preview' ) || lf_verify_secret_header( $request );
				},
				'callback'            => function ( WP_REST_Request $request ) {
					$locale   = sanitize_key( (string) ( $request->get_param( 'locale' ) ?: 'es' ) );
					$path     = (string) ( $request->get_param( 'path' ) ?: '' );
					$preview  = '1' === (string) $request->get_param( 'preview' );
					$result   = lf_i18n_resolve_dynamic_page_request( $locale, $path, $preview );
					$response = rest_ensure_response( $result );
					$response->header( 'Cache-Control', $preview ? 'private, no-store, max-age=0' : 'public, max-age=120' );
					return $response;
				},
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'edit.php?post_type=page',
			lf_admin_text( 'Redirecciones', 'Redirects' ),
			lf_admin_text( 'Redirecciones', 'Redirects' ),
			'manage_options',
			'lf-redirects',
			'lf_redirects_render_admin_page'
		);
	}
);

function lf_redirects_render_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html( lf_admin_text( 'No autorizado.', 'Unauthorized.' ) ), 403 );
	}
	$notice = '';
	$error  = '';
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['lf_redirects_nonce'] ) ) {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lf_redirects_nonce'] ) ), 'lf_manage_redirects' ) ) {
			wp_die( esc_html( lf_admin_text( 'Nonce inválido.', 'Invalid nonce.' ) ), 403 );
		}
		if ( isset( $_POST['lf_delete_redirect'] ) ) {
			lf_redirects_delete_rule( sanitize_text_field( wp_unslash( $_POST['lf_delete_redirect'] ) ) );
			$notice = lf_admin_text( 'Redirección eliminada.', 'Redirect deleted.' );
		} elseif ( isset( $_POST['lf_from'], $_POST['lf_to'] ) ) {
			$res = lf_redirects_save_rule(
				sanitize_key( wp_unslash( $_POST['lf_locale'] ?? 'es' ) ),
				sanitize_text_field( wp_unslash( $_POST['lf_from'] ) ),
				sanitize_text_field( wp_unslash( $_POST['lf_to'] ) ),
				(int) ( $_POST['lf_code'] ?? 301 )
			);
			if ( is_wp_error( $res ) ) {
				$error = $res->get_error_message();
			} else {
				$notice = lf_admin_text( 'Redirección guardada en un solo salto.', 'Redirect saved as single-hop rule.' );
			}
		}
	}
	$rules = lf_redirects_get_all();
	?>
	<div class="wrap">
		<h1><?php echo esc_html( lf_admin_text( 'Redirecciones permanentes (ES / EN)', 'Permanent Redirects (ES / EN)' ) ); ?></h1>
		<?php if ( '' !== $notice ) : ?><div class="notice notice-success"><p><?php echo esc_html( $notice ); ?></p></div><?php endif; ?>
		<?php if ( '' !== $error ) : ?><div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div><?php endif; ?>

		<form method="post" style="margin:16px 0;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
			<?php wp_nonce_field( 'lf_manage_redirects', 'lf_redirects_nonce' ); ?>
			<select name="lf_locale"><option value="es">ES</option><option value="en">EN</option></select>
			<input type="text" name="lf_from" placeholder="/ruta-antigua" required />
			<input type="text" name="lf_to" placeholder="/ruta-nueva" required />
			<select name="lf_code"><option value="301">301</option><option value="308">308</option></select>
			<button type="submit" class="button button-primary"><?php echo esc_html( lf_admin_text( 'Añadir redirección', 'Add redirect' ) ); ?></button>
		</form>

		<table class="widefat striped">
			<thead><tr><th>Idioma</th><th>Origen</th><th>Destino</th><th>Código</th><th>Acción</th></tr></thead>
			<tbody>
			<?php foreach ( $rules as $rule ) : ?>
				<tr>
					<td><?php echo esc_html( strtoupper( (string) ( $rule['locale'] ?? 'es' ) ) ); ?></td>
					<td><code><?php echo esc_html( (string) ( $rule['from'] ?? '' ) ); ?></code></td>
					<td><code><?php echo esc_html( (string) ( $rule['to'] ?? '' ) ); ?></code></td>
					<td><?php echo esc_html( (string) ( $rule['code'] ?? 301 ) ); ?></td>
					<td>
						<form method="post" style="display:inline;">
							<?php wp_nonce_field( 'lf_manage_redirects', 'lf_redirects_nonce' ); ?>
							<button type="submit" name="lf_delete_redirect" value="<?php echo esc_attr( (string) ( $rule['id'] ?? '' ) ); ?>" class="button-link-delete"><?php echo esc_html( lf_admin_text( 'Eliminar', 'Delete' ) ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
