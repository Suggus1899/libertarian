<?php
/**
 * Public site identity, appearance, UI copy and language-specific menus.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lf_site_settings_default_texts(): array {
	return array(
		'es' => array(
			'a11y'  => array( 'skipToContent' => 'Saltar al contenido principal' ),
			'intro' => array(
				'tagline'       => '¡Propiedad, libertad, progreso!',
				'tapToContinue' => 'Toca para continuar',
			),
			'nav'    => array(
				'brand'          => 'Libertarian Forum',
				'nosotros'       => 'Nosotros',
				'servicios'      => 'Servicios',
				'ensayos'        => 'Ensayos',
				'contacto'       => 'Contacto',
				'home'           => 'Inicio',
				'openMenu'       => 'Abrir menú',
				'closeMenu'      => 'Cerrar menú',
				'dropdown'       => array(
					'who'         => 'Quiénes Somos',
					'mission'     => 'Misión y Visión',
					'values'      => 'Valores',
					'allEssays'   => 'Todos los artículos',
					'essaysOnly'  => 'Ensayos',
					'opinionOnly' => 'Artículos de opinión',
				),
				'lang'           => array( 'es' => 'ES', 'en' => 'EN' ),
				'selectLanguage' => 'Seleccionar idioma',
			),
			'footer' => array(
				'tagline'    => 'LIBERTARISMO para una vida fantástica llena de significado.',
				'navigation' => 'Navegación',
				'explore'    => 'Explorar',
				'legal'      => 'Legal',
				'contact'    => 'Contacto',
				'copy'       => '© 2025 Libertarian Forum. Todos los derechos reservados.',
				'motto'      => 'LIBERTARISMO para una vida fantástica llena de significado.',
				'social'     => array(
					'instagram' => 'Instagram',
					'twitter'   => 'Twitter / X',
					'linkedin'  => 'LinkedIn',
				),
			),
		),
		'en' => array(
			'a11y'  => array( 'skipToContent' => 'Skip to main content' ),
			'intro' => array(
				'tagline'       => 'Property, freedom, progress!',
				'tapToContinue' => 'Tap to continue',
			),
			'nav'    => array(
				'brand'          => 'Libertarian Forum',
				'nosotros'       => 'About',
				'servicios'      => 'Services',
				'ensayos'        => 'Essays',
				'contacto'       => 'Contact',
				'home'           => 'Home',
				'openMenu'       => 'Open menu',
				'closeMenu'      => 'Close menu',
				'dropdown'       => array(
					'who'         => 'Who We Are',
					'mission'     => 'Mission & Vision',
					'values'      => 'Values',
					'allEssays'   => 'All articles',
					'essaysOnly'  => 'Essays',
					'opinionOnly' => 'Opinion articles',
				),
				'lang'           => array( 'es' => 'ES', 'en' => 'EN' ),
				'selectLanguage' => 'Select language',
			),
			'footer' => array(
				'tagline'    => 'LIBERTARIANISM for a fantastic life full of meaning.',
				'navigation' => 'Navigation',
				'explore'    => 'Explore',
				'legal'      => 'Legal',
				'contact'    => 'Contact',
				'copy'       => '© 2025 Libertarian Forum. All rights reserved.',
				'motto'      => 'LIBERTARIANISM for a fantastic life full of meaning.',
				'social'     => array(
					'instagram' => 'Instagram',
					'twitter'   => 'Twitter / X',
					'linkedin'  => 'LinkedIn',
				),
			),
		),
	);
}

function lf_site_settings_defaults(): array {
	return array(
		'identity'   => array(
			'name'        => array( 'es' => 'Libertarian Forum', 'en' => 'Libertarian Forum' ),
			'short_name'  => array( 'es' => 'Libertarian', 'en' => 'Libertarian' ),
			'tagline'     => array(
				'es' => 'LIBERTARISMO para una vida fantástica llena de significado.',
				'en' => 'LIBERTARIANISM for a fantastic life full of meaning.',
			),
			'description' => array(
				'es' => 'Laboratorio de ideas libertario. Investigación, análisis y estrategia para partidos y movimientos libertarios.',
				'en' => 'A libertarian ideas laboratory. Research, analysis and strategy for libertarian parties and movements.',
			),
			'contact_email' => 'info@libertarianforum.org',
			'logo_id'       => 0,
			'logo_alt'      => array( 'es' => '', 'en' => '' ),
			'emblem_id'     => 0,
			'icon_id'       => 0,
			'og_image_id'   => 0,
		),
		'appearance' => array(
			'accent_light' => '#806000',
			'accent_dark'  => '#e8b420',
			'font_family'  => 'brand',
			'font_scale'   => '1',
			'spacing_scale'=> '1',
			'button_style' => 'square',
		),
		'social'     => array(
			'instagram' => '',
			'twitter'   => '',
			'linkedin'  => '',
		),
		'texts'      => lf_site_settings_default_texts(),
	);
}

function lf_site_settings_normalize( $candidate ): array {
	$defaults = lf_site_settings_defaults();
	if ( ! is_array( $candidate ) ) {
		return $defaults;
	}

	$normalized = array();
	foreach ( $defaults as $key => $default ) {
		$value = $candidate[ $key ] ?? null;
		if ( is_array( $default ) ) {
			$normalized[ $key ] = lf_site_settings_normalize_branch( $default, is_array( $value ) ? $value : array() );
		} else {
			$normalized[ $key ] = is_scalar( $value ) ? $value : $default;
		}
	}
	return $normalized;
}

function lf_site_settings_normalize_branch( array $defaults, array $candidate ): array {
	$normalized = array();
	foreach ( $defaults as $key => $default ) {
		$value = $candidate[ $key ] ?? null;
		$normalized[ $key ] = is_array( $default )
			? lf_site_settings_normalize_branch( $default, is_array( $value ) ? $value : array() )
			: ( is_scalar( $value ) ? $value : $default );
	}
	return $normalized;
}

function lf_site_settings_get( bool $preview = false ): array {
	$stored = get_option( 'lf_headless_site_settings', array() );
	if ( $preview ) {
		$draft = get_option( 'lf_headless_site_settings_draft', null );
		if ( is_array( $draft ) ) {
			$stored = $draft;
		}
	}
	return lf_site_settings_normalize( $stored );
}

function lf_site_settings_register_menu_locations(): void {
	register_nav_menus(
		array(
			'lf_primary_es' => lf_admin_text( 'Principal · Español', 'Primary · Spanish' ),
			'lf_primary_en' => lf_admin_text( 'Principal · Inglés', 'Primary · English' ),
			'lf_footer_es'        => lf_admin_text( 'Pie · Navegación · Español', 'Footer · Navigation · Spanish' ),
			'lf_footer_en'        => lf_admin_text( 'Pie · Navegación · Inglés', 'Footer · Navigation · English' ),
			'lf_footer_explore_es' => lf_admin_text( 'Pie · Explorar · Español', 'Footer · Explore · Spanish' ),
			'lf_footer_explore_en' => lf_admin_text( 'Pie · Explorar · Inglés', 'Footer · Explore · English' ),
			'lf_footer_legal_es'   => lf_admin_text( 'Pie · Legal · Español', 'Footer · Legal · Spanish' ),
			'lf_footer_legal_en'   => lf_admin_text( 'Pie · Legal · Inglés', 'Footer · Legal · English' ),
		)
	);
}
add_action( 'after_setup_theme', 'lf_site_settings_register_menu_locations' );

function lf_site_settings_attachment( int $attachment_id ): ?array {
	if ( $attachment_id < 1 || ! wp_attachment_is_image( $attachment_id ) ) {
		return null;
	}
	$url = wp_get_attachment_image_url( $attachment_id, 'full' );
	if ( ! $url ) {
		return null;
	}
	return array(
		'url'  => esc_url_raw( $url ),
		'mime' => (string) get_post_mime_type( $attachment_id ),
	);
}

function lf_site_settings_page_route( string $page_key, string $locale ): ?string {
	$routes = array(
		'home'        => '/',
		'nosotros'    => '/nosotros',
		'servicios'   => '/servicios',
		'ensayos'     => '/ensayos',
		'contacto'    => '/contacto',
		'equipo'      => '/equipo',
		'recursos'    => '/recursos',
		'suscribirse' => '/suscribirse',
		'donar'       => '/donar',
		'privacidad'  => '/privacidad',
		'terminos'    => '/terminos',
	);
	return $routes[ $page_key ] ?? null;
}

function lf_site_settings_canonical_path( string $path ): ?string {
	$routes = array(
		'/'             => '/',
		'/nosotros'     => '/nosotros',
		'/about'        => '/nosotros',
		'/servicios'    => '/servicios',
		'/services'     => '/servicios',
		'/ensayos'      => '/ensayos',
		'/essays'       => '/ensayos',
		'/contacto'     => '/contacto',
		'/contact'      => '/contacto',
		'/equipo'       => '/equipo',
		'/team'         => '/equipo',
		'/recursos'     => '/recursos',
		'/resources'    => '/recursos',
		'/suscribirse'  => '/suscribirse',
		'/subscribe'    => '/suscribirse',
		'/donar'        => '/donar',
		'/donate'       => '/donar',
		'/privacidad'   => '/privacidad',
		'/privacy'      => '/privacidad',
		'/terminos'     => '/terminos',
		'/terms'        => '/terminos',
	);
	$normalized = '/' . trim( strtolower( $path ), '/' );
	if ( '/' === $normalized ) {
		$normalized = '/';
	}
	if ( isset( $routes[ $normalized ] ) ) {
		return $routes[ $normalized ];
	}
	if ( preg_match( '#^/(?:ensayos|essays)/([a-z0-9-]+)$#', $normalized, $matches ) ) {
		return '/ensayos/' . $matches[1];
	}
	return null;
}

function lf_site_settings_post_matches_locale( WP_Post $post, string $locale ): bool {
	if ( function_exists( 'pll_get_post_language' ) ) {
		$language = (string) pll_get_post_language( $post->ID, 'slug' );
		return '' === $language || $locale === $language;
	}
	return true;
}

function lf_site_settings_menu_href( WP_Post $item, string $locale ): ?array {
	if ( 'publish' !== $item->post_status ) {
		return null;
	}
	if ( 'post_type' === $item->type && $item->object_id ) {
		$target_post = get_post( (int) $item->object_id );
		if ( ! $target_post || 'publish' !== $target_post->post_status || ! lf_site_settings_post_matches_locale( $target_post, $locale ) ) {
			return null;
		}
		if ( 'post' === $target_post->post_type ) {
			return array( 'href' => '/ensayos/' . rawurlencode( $target_post->post_name ), 'external' => false );
		}
		if ( 'page' === $target_post->post_type ) {
			$page_key = (string) get_post_meta( $target_post->ID, 'lf_page_key', true );
			$route    = lf_site_settings_page_route( $page_key, $locale );
			if ( null === $route && '' === $page_key ) {
				$dyn_uri = function_exists( 'lf_i18n_page_uri_path' )
					? lf_i18n_page_uri_path( $target_post )
					: trim( (string) get_page_uri( $target_post ), '/' );
				$route   = '' !== $dyn_uri ? '/' . $dyn_uri : '/';
			}
			return null === $route ? null : array( 'href' => $route, 'external' => false );
		}
		$collections = array(
			'lf_service'  => '/servicios',
			'lf_team'     => '/equipo',
			'lf_resource' => '/recursos',
		);
		return isset( $collections[ $target_post->post_type ] )
			? array( 'href' => $collections[ $target_post->post_type ], 'external' => false )
			: null;
	}

	$url = trim( (string) $item->url );
	if ( '' === $url ) {
		return null;
	}
	if ( '#' === $url[0] ) {
		$anchor = sanitize_title( substr( $url, 1 ) );
		return '' === $anchor ? null : array( 'href' => '#' . $anchor, 'external' => false );
	}
	if ( preg_match( '/^(mailto|tel):/i', $url ) ) {
		$clean_url = esc_url_raw( $url, array( 'mailto', 'tel' ) );
		return '' === $clean_url ? null : array( 'href' => $clean_url, 'external' => true );
	}

	$parsed = wp_parse_url( $url );
	if ( false === $parsed ) {
		return null;
	}
	$scheme = strtolower( (string) ( $parsed['scheme'] ?? '' ) );
	if ( '' !== $scheme && ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
		return null;
	}
	$host      = strtolower( (string) ( $parsed['host'] ?? '' ) );
	$wp_host   = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	$front_host = strtolower( (string) wp_parse_url( lf_get_setting( 'frontend_url' ), PHP_URL_HOST ) );
	if ( '' !== $host && ! in_array( $host, array_filter( array( $wp_host, $front_host ) ), true ) ) {
		$external_url = esc_url_raw( $url, array( 'http', 'https' ) );
		return '' === $external_url ? null : array( 'href' => $external_url, 'external' => true );
	}

	$path       = (string) ( $parsed['path'] ?? '/' );
	$home_path  = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $home_path && 0 === strpos( trim( $path, '/' ), $home_path . '/' ) ) {
		$path = '/' . substr( trim( $path, '/' ), strlen( $home_path ) + 1 );
	}
	$route = lf_site_settings_canonical_path( $path );
	if ( null === $route ) {
		$page = get_page_by_path( trim( $path, '/' ), OBJECT, 'page' );
		if ( $page instanceof WP_Post && 'publish' === $page->post_status && lf_site_settings_post_matches_locale( $page, $locale ) ) {
			$page_key = (string) get_post_meta( $page->ID, 'lf_page_key', true );
			$route    = lf_site_settings_page_route( $page_key, $locale );
		}
	}
	if ( null === $route ) {
		return null;
	}
	$query    = isset( $parsed['query'] ) ? '?' . sanitize_text_field( (string) $parsed['query'] ) : '';
	$fragment = isset( $parsed['fragment'] ) ? '#' . sanitize_title( (string) $parsed['fragment'] ) : '';
	return array( 'href' => $route . $query . $fragment, 'external' => false );
}

function lf_site_settings_build_menu_items( array $items, int $parent_id, string $locale, array &$visited, int $depth = 0 ): array {
	if ( $depth > 8 ) {
		return array();
	}
	$result = array();
	foreach ( $items as $item ) {
		$item_id = (int) $item->ID;
		if ( $parent_id !== (int) $item->menu_item_parent || isset( $visited[ $item_id ] ) ) {
			continue;
		}
		$target = get_post( $item_id );
		if ( ! $target || 'publish' !== $target->post_status ) {
			continue;
		}
		$link = lf_site_settings_menu_href( $item, $locale );
		$label = html_entity_decode( sanitize_text_field( (string) $item->title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( ! $link || '' === $label ) {
			continue;
		}
		$visited[ $item_id ] = true;
		$children             = lf_site_settings_build_menu_items( $items, $item_id, $locale, $visited, $depth + 1 );
		$target_value         = '_blank' === $item->target ? '_blank' : '_self';
		$result[]             = array(
			'id'         => $item_id,
			'label'      => $label,
			'ariaLabel'  => sanitize_text_field( (string) get_post_meta( $item_id, '_lf_site_menu_aria_label', true ) ),
			'href'       => $link['href'],
			'external'   => (bool) $link['external'],
			'target'     => $target_value,
			'cta'        => '1' === (string) get_post_meta( $item_id, '_lf_site_menu_cta', true ),
			'children'   => $children,
		);
	}
	return $result;
}

function lf_site_settings_get_menu( string $location, string $locale ): array {
	$locations = get_nav_menu_locations();
	$menu_id   = isset( $locations[ $location ] ) ? (int) $locations[ $location ] : 0;
	if ( $menu_id < 1 ) {
		return array();
	}
	if ( function_exists( 'pll_get_term_language' ) ) {
		$menu_locale = (string) pll_get_term_language( $menu_id, 'slug' );
		if ( '' !== $menu_locale && $locale !== $menu_locale ) {
			return array();
		}
	}
	$items = wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'publish' ) );
	if ( ! is_array( $items ) || empty( $items ) ) {
		return array();
	}
	$visited = array();
	return lf_site_settings_build_menu_items( $items, 0, $locale, $visited );
}

function lf_site_settings_public_payload( string $locale, bool $preview = false ): array {
	$locale   = 'en' === $locale ? 'en' : 'es';
	$settings = lf_site_settings_get( $preview );
	$identity = $settings['identity'];
	$logo      = lf_site_settings_attachment( (int) $identity['logo_id'] );
	$emblem    = lf_site_settings_attachment( (int) $identity['emblem_id'] );
	$icon      = lf_site_settings_attachment( (int) $identity['icon_id'] );
	$og_image  = lf_site_settings_attachment( (int) $identity['og_image_id'] );
	$menu_locations = get_nav_menu_locations();
	$footer_menus = array();
	foreach (
		array(
			'navigation' => array( 'location' => 'lf_footer_' . $locale, 'text' => 'navigation' ),
			'explore'    => array( 'location' => 'lf_footer_explore_' . $locale, 'text' => 'explore' ),
			'legal'      => array( 'location' => 'lf_footer_legal_' . $locale, 'text' => 'legal' ),
		) as $group_id => $group
	) {
		$location = $group['location'];
		$footer_menus[] = array(
			'id'       => $group_id,
			'heading'  => (string) $settings['texts'][ $locale ]['footer'][ $group['text'] ],
			'assigned' => ! empty( $menu_locations[ $location ] ),
			'items'    => lf_site_settings_get_menu( $location, $locale ),
		);
	}

	return array(
		'identity'   => array(
			'name'        => (string) $identity['name'][ $locale ],
			'shortName'   => (string) $identity['short_name'][ $locale ],
			'tagline'     => (string) $identity['tagline'][ $locale ],
			'description' => (string) $identity['description'][ $locale ],
			'contactEmail'=> (string) $identity['contact_email'],
			'logoUrl'     => $logo ? $logo['url'] : null,
			'logoMime'    => $logo ? $logo['mime'] : null,
			'logoAlt'     => (string) $identity['logo_alt'][ $locale ],
			'emblemUrl'   => $emblem ? $emblem['url'] : null,
			'iconUrl'     => $icon ? $icon['url'] : null,
			'iconMime'    => $icon ? $icon['mime'] : null,
			'ogImageUrl'  => $og_image ? $og_image['url'] : null,
		),
		'appearance' => array(
			'accentLight' => (string) $settings['appearance']['accent_light'],
			'accentDark'  => (string) $settings['appearance']['accent_dark'],
			'fontFamily'  => (string) $settings['appearance']['font_family'],
			'fontScale'   => (float) $settings['appearance']['font_scale'],
			'spacingScale'=> (float) $settings['appearance']['spacing_scale'],
			'buttonStyle' => (string) $settings['appearance']['button_style'],
		),
		'social'     => array(
			'instagram' => (string) $settings['social']['instagram'],
			'twitter'   => (string) $settings['social']['twitter'],
			'linkedin'  => (string) $settings['social']['linkedin'],
		),
		'texts'      => $settings['texts'][ $locale ],
		'menus'      => array(
			'primary' => lf_site_settings_get_menu( 'lf_primary_' . $locale, $locale ),
			'footer'  => $footer_menus,
		),
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'lf/v1',
			'/site-settings',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => function ( WP_REST_Request $request ) {
					return '1' !== (string) $request->get_param( 'preview' ) || lf_verify_secret_header( $request );
				},
				'callback'            => function ( WP_REST_Request $request ) {
					$locale   = sanitize_key( (string) $request->get_param( 'locale' ) );
					$preview  = '1' === (string) $request->get_param( 'preview' );
					$response = rest_ensure_response( lf_site_settings_public_payload( $locale, $preview ) );
					$response->header( 'Cache-Control', $preview ? 'private, no-store, max-age=0' : 'public, max-age=300' );
					return $response;
				},
				'args'                => array(
					'locale'  => array(
						'default'           => 'es',
						'sanitize_callback' => 'sanitize_key',
						'validate_callback' => static function ( $value ) {
							return in_array( $value, array( 'es', 'en' ), true );
						},
					),
					'preview' => array(
						'default'           => '0',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}
);
