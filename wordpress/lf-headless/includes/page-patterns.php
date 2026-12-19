<?php
/**
 * Patrones editoriales, controles de edición y conversor de páginas institucionales.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lf_register_page_patterns', 30 );
add_filter( 'allowed_block_types_all', 'lf_allowed_page_editor_blocks', 10, 2 );
add_action( 'admin_enqueue_scripts', 'lf_enqueue_page_editor_assets' );

function lf_page_allowed_block_names(): array {
	return array(
		'core/heading',
		'core/paragraph',
		'core/image',
		'core/list',
		'core/list-item',
		'core/buttons',
		'core/button',
		'core/columns',
		'core/column',
		'core/group',
		'core/quote',
		'core/separator',
		'core/spacer',
		'core/file',
		'lf/callout',
		'lf/page-section',
	);
}

function lf_internal_link_targets(): array {
	$items = array();
	$posts = get_posts(
		array(
			'post_type'      => array( 'page', 'post' ),
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'post_type title',
			'order'          => 'ASC',
			'lang'           => '',
		)
	);

	foreach ( $posts as $item ) {
		if ( ! $item instanceof WP_Post ) {
			continue;
		}
		$locale = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $item->ID, 'slug' ) : 'es';
		$locale = 'en' === $locale ? 'en' : 'es';
		if ( 'post' === $item->post_type ) {
			$url = '/' . $locale . '/' . ( 'en' === $locale ? 'essays' : 'ensayos' ) . '/' . $item->post_name;
		} else {
			$key = (string) get_post_meta( $item->ID, 'lf_page_key', true );
			$map = array(
				'home'        => '',
				'nosotros'    => 'en' === $locale ? 'about' : 'nosotros',
				'servicios'   => 'en' === $locale ? 'services' : 'servicios',
				'ensayos'     => 'en' === $locale ? 'essays' : 'ensayos',
				'contacto'    => 'en' === $locale ? 'contact' : 'contacto',
				'equipo'      => 'en' === $locale ? 'team' : 'equipo',
				'recursos'    => 'en' === $locale ? 'resources' : 'recursos',
				'suscribirse' => 'en' === $locale ? 'subscribe' : 'suscribirse',
				'donar'       => 'en' === $locale ? 'donate' : 'donar',
				'privacidad'  => 'en' === $locale ? 'privacy' : 'privacidad',
				'terminos'    => 'en' === $locale ? 'terms' : 'terminos',
			);
			$segment = ( '' !== $key && isset( $map[ $key ] ) ) ? $map[ $key ] : $item->post_name;
			$url     = '' === $segment ? '/' . $locale : '/' . $locale . '/' . $segment;
		}
		$items[] = array(
			'id'     => (int) $item->ID,
			'type'   => $item->post_type,
			'locale' => $locale,
			'title'  => get_the_title( $item ),
			'url'    => $url,
		);
	}

	return $items;
}

function lf_enqueue_page_editor_assets( string $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'page' !== $screen->post_type ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_script( 'lf-page-editor', LF_HEADLESS_URL . 'assets/page-editor.js', array(), LF_HEADLESS_VERSION, true );
	wp_localize_script(
		'lf-page-editor',
		'LF_PAGE_EDITOR',
		array(
			'itemLabel'       => lf_admin_text( 'Elemento', 'Item' ),
			'addedLabel'      => lf_admin_text( 'Elemento añadido', 'Item added' ),
			'movedLabel'      => lf_admin_text( 'Elemento reordenado', 'Item reordered' ),
			'duplicatedLabel' => lf_admin_text( 'Elemento duplicado', 'Item duplicated' ),
			'removedLabel'    => lf_admin_text( 'Elemento eliminado', 'Item removed' ),
			'mediaTitle'      => lf_admin_text( 'Seleccionar archivo o imagen', 'Select file or image' ),
			'internalTargets' => lf_internal_link_targets(),
		)
	);
	wp_enqueue_style( 'lf-page-editor', LF_HEADLESS_URL . 'assets/page-editor.css', array(), LF_HEADLESS_VERSION );
}

function lf_allowed_page_editor_blocks( $allowed_blocks, $editor_context ) {
	if ( ! isset( $editor_context->post ) || 'page' !== get_post_type( $editor_context->post ) ) {
		return $allowed_blocks;
	}

	return lf_page_allowed_block_names();
}

function lf_detect_unsupported_page_blocks( string $post_content ): array {
	if ( ! function_exists( 'parse_blocks' ) ) {
		return array();
	}
	$allowed     = lf_page_allowed_block_names();
	$unsupported = array();
	$walk        = function ( array $blocks ) use ( &$walk, &$unsupported, $allowed ) {
		foreach ( $blocks as $block ) {
			$name = (string) ( $block['blockName'] ?? '' );
			if ( '' !== $name && ! in_array( $name, $allowed, true ) ) {
				$unsupported[] = $name;
			}
			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				$walk( $block['innerBlocks'] );
			}
		}
	};
	$walk( parse_blocks( $post_content ) );
	return array_values( array_unique( $unsupported ) );
}

function lf_pattern_block( string $name, array $attributes, string $markup ): string {
	return get_comment_delimited_block_content( $name, $attributes, $markup );
}

function lf_pattern_normalize_breaks( string $html ): string {
	return (string) preg_replace( '/<\/br\s*>|<br\s*\/?>\s*<\/br\s*>/i', '<br />', $html );
}

function lf_pattern_text_block( string $name, string $text, array $attributes = array() ): string {
	$class   = sanitize_html_class( (string) ( $attributes['className'] ?? '' ) );
	$level   = absint( $attributes['level'] ?? 2 );
	$tag     = 'core/heading' === $name ? 'h' . max( 1, min( 6, $level ) ) : 'p';
	$classes = 'core/heading' === $name ? 'wp-block-heading' : '';
	if ( $class ) {
		$classes .= ' ' . $class;
	}
	$clean_text = wp_kses_post( lf_pattern_normalize_breaks( $text ) );
	$markup     = '<' . $tag . ( trim( $classes ) ? ' class="' . esc_attr( trim( $classes ) ) . '"' : '' ) . '>' . $clean_text . '</' . $tag . '>';
	return lf_pattern_block( $name, $attributes, $markup );
}

function lf_pattern_section( string $kind, string $background, string $width, string $content, array $extra_attrs = array() ): string {
	$columns    = absint( $extra_attrs['columns'] ?? 1 );
	$text_align = 'center' === ( $extra_attrs['textAlign'] ?? 'left' ) ? 'center' : 'left';
	$hidden     = ! empty( $extra_attrs['hidden'] );

	$attributes = array(
		'kind'       => $kind,
		'background' => $background,
		'width'      => $width,
		'hidden'     => $hidden,
	);
	$classes = array(
		'wp-block-lf-page-section',
		'lf-page-section',
		'lf-page-section--' . $background,
		'lf-page-section--' . $width,
	);
	if ( in_array( $columns, array( 2, 3 ), true ) ) {
		$attributes['columns'] = $columns;
		$classes[]             = 'lf-page-section--cols-' . $columns;
	}
	if ( 'center' === $text_align ) {
		$attributes['textAlign'] = 'center';
		$classes[]               = 'lf-page-section--align-center';
	}
	if ( $hidden ) {
		$classes[] = 'lf-page-section--hidden';
	}

	$markup = '<section class="' . esc_attr( implode( ' ', $classes ) ) . '" data-lf-kind="' . esc_attr( $kind ) . '" data-lf-hidden="' . ( $hidden ? 'true' : 'false' ) . '"><div class="lf-page-section__inner">' . $content . '</div></section>';
	return lf_pattern_block( 'lf/page-section', $attributes, $markup );
}

function lf_pattern_cta_button( string $label, string $url ): string {
	$markup = '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></div>';
	return lf_pattern_block( 'core/button', array( 'url' => $url ), $markup );
}

function lf_pattern_columns_block( array $columns_html ): string {
	$inner = '';
	foreach ( $columns_html as $col_html ) {
		$inner .= lf_pattern_block( 'core/column', array(), '<div class="wp-block-column">' . $col_html . '</div>' );
	}
	return lf_pattern_block( 'core/columns', array(), '<div class="wp-block-columns">' . $inner . '</div>' );
}

function lf_pattern_page_definition(): array {
	return array(
		'home' => array(
			'es'    => array( 'Inicio · Libertarian Forum', 'Think Tank Libertario', 'LIBERTARISMO<br />para una vida <em>fantástica</em><br />llena de significado', 'Las mejores ideas sobre libertad no deberían quedarse en los libros. Producimos investigación, análisis y estrategia para construir partidos y movimientos libertarios sólidos en todo el mundo.' ),
			'en'    => array( 'Home · Libertarian Forum', 'Libertarian Think Tank', 'LIBERTARIANISM<br />for a <em>fantastic</em> life<br />full of meaning', 'The most powerful ideas about freedom deserve more than academic journals. We produce research, analysis and strategy to build strong libertarian parties and movements across the world.' ),
			'extra' => array( 'Ideas, debate y estrategia', 'Investigación, debate y asesoramiento', 'Ideas, debate and strategy', 'Research, debate and advisory work' ),
		),
		'nosotros' => array(
			'es'    => array( 'Nosotros · Libertarian Forum', 'Quiénes somos', 'El think tank que lleva la libertad<br />al <em>debate político</em>', 'Somos un laboratorio de pensamiento dedicado a investigar, debatir y promover las ideas de la libertad individual, los mercados libres y el Estado limitado.' ),
			'en'    => array( 'About · Libertarian Forum', 'Who We Are', 'The think tank that brings freedom<br />into the <em>political debate</em>', 'We are an ideas laboratory dedicated to researching, debating and promoting individual freedom, free markets and limited government.' ),
			'extra' => array( 'Nuestra misión y visión', 'Nuestra misión', 'Mission and vision', 'Our mission' ),
		),
		'servicios' => array(
			'es'    => array( 'Servicios · Libertarian Forum', 'Lo que hacemos', 'Servicios para <em>movimientos libertarios</em>', 'Ofrecemos asesoramiento especializado en investigación, estrategia y comunicación política para partidos y organizaciones libertarias.' ),
			'en'    => array( 'Services · Libertarian Forum', 'What We Do', 'Services for <em>libertarian movements</em>', 'We offer specialized advisory in research, strategy and political communication for libertarian parties and organizations.' ),
			'extra' => array( 'Áreas de trabajo', 'Investigación · Estrategia · Comunicación', 'Areas of work', 'Research · Strategy · Communication' ),
		),
		'ensayos' => array(
			'es'    => array( 'Ensayos · Libertarian Forum', 'Publicaciones', 'Ensayos, <em>análisis</em><br />y pensamiento libertario', 'Investigación original sobre libertad individual, mercados libres, filosofía política y estrategia para el cambio institucional.' ),
			'en'    => array( 'Essays · Libertarian Forum', 'Publications', 'Essays, <em>analysis</em><br />and libertarian thought', 'Original research on freedom, free markets, political philosophy and strategies for institutional change.' ),
			'extra' => array( 'Temas de investigación', 'Libertad · Mercados · Instituciones', 'Research topics', 'Freedom · Markets · Institutions' ),
		),
		'contacto' => array(
			'es'    => array( 'Contacto · Libertarian Forum', 'Contacto', 'Hablemos sobre tu <em>proyecto</em>', 'Si estás organizando un movimiento o partido político desde los principios libertarios, trabajamos contigo.' ),
			'en'    => array( 'Contact · Libertarian Forum', 'Contact', 'Let’s talk about your <em>project</em>', 'If you are organizing a movement or political party from libertarian first principles, we work with you.' ),
			'extra' => array( 'Ponte en contacto', 'Cuéntanos qué necesitas', 'Get in touch', 'Tell us what you need' ),
		),
		'equipo' => array(
			'es'    => array( 'Equipo · Libertarian Forum', 'Quienes construyen', 'Conoce a nuestro <em>equipo</em>', 'Un grupo de investigadores, estrategas y activistas unidos por la misión de llevar las ideas de la libertad al centro del debate público.' ),
			'en'    => array( 'Team · Libertarian Forum', 'The people', 'Meet our <em>team</em>', 'Researchers, strategists and activists united by the mission of bringing freedom to the center of public debate.' ),
			'extra' => array( 'Nuestra comunidad', 'Presenta aquí a las personas del equipo', 'Our community', 'Introduce your team members here' ),
		),
		'recursos' => array(
			'es'    => array( 'Recursos · Libertarian Forum', 'Materiales', 'Descargas y <em>recursos</em>', 'Documentos, tesis programáticas y herramientas para militantes, dirigentes y académicos interesados en las ideas de la libertad.' ),
			'en'    => array( 'Resources · Libertarian Forum', 'Materials', 'Downloads &amp; <em>resources</em>', 'Documents, policy platforms and tools for activists, leaders and academics interested in ideas of freedom.' ),
			'extra' => array( 'Biblioteca de recursos', 'Añade aquí una introducción a tus materiales', 'Resource library', 'Add an introduction to your materials here' ),
		),
		'suscribirse' => array(
			'es'    => array( 'Suscribirse · Libertarian Forum', 'Newsletter', 'Recibí nuestros <em>ensayos y análisis</em>', 'Suscríbete para recibir publicaciones, análisis de coyuntura y novedades del think tank directamente en tu correo.' ),
			'en'    => array( 'Subscribe · Libertarian Forum', 'Newsletter', 'Get our <em>essays and analyses</em>', 'Subscribe to receive publications, situational analyses and think tank updates directly in your inbox.' ),
			'extra' => array( 'Ideas en tu correo', 'Recibe novedades y publicaciones', 'Ideas in your inbox', 'Get new essays and updates' ),
		),
		'donar' => array(
			'es'    => array( 'Donar · Libertarian Forum', 'Apoyá', 'Apoyá el <em>trabajo de Libertarian Forum</em>', 'Somos una organización independiente. Tu contribución nos permite producir investigación, formación y asesoramiento sin depender de partidos ni estados.' ),
			'en'    => array( 'Donate · Libertarian Forum', 'Support', 'Support <em>Libertarian Forum</em>', 'We are an independent organization. Your contribution allows us to produce research, training and advisory work without depending on parties or states.' ),
			'extra' => array( 'Formas de colaborar', 'Elige los métodos y enlaces para recibir aportes', 'Ways to contribute', 'Choose the methods and links for receiving contributions' ),
		),
		'privacidad' => array(
			'es'    => array( 'Privacidad · Libertarian Forum', 'Legal', 'Política de <em>privacidad</em>', 'Explica aquí cómo Libertarian Forum protege y utiliza los datos personales de sus visitantes.' ),
			'en'    => array( 'Privacy · Libertarian Forum', 'Legal', 'Privacy <em>policy</em>', 'Explain how Libertarian Forum protects and uses visitors’ personal data.' ),
			'extra' => array( 'Información y derechos', 'Consulta nuestra política de privacidad', 'Information and rights', 'Read our privacy policy' ),
			'body'  => array(
				'es' => array(
					'Libertarian Forum se compromete a proteger la privacidad de quienes visitan nuestro sitio web y utilizan nuestros formularios.',
					'Solo solicitamos datos personales cuando es estrictamente necesario, como en el formulario de contacto o suscripción. La información recopilada se utiliza exclusivamente para responder consultas, enviar publicaciones y mejorar nuestros servicios.',
					'No vendemos, alquilamos ni compartimos datos personales con terceros con fines comerciales. Podemos utilizar servicios de terceros de confianza para el alojamiento del sitio y el envío de correos electrónicos.',
					'Los usuarios tienen derecho a acceder, rectificar o eliminar sus datos personales. Para ejercer estos derechos, escribinos a info@libertarianforum.org.',
				),
				'en' => array(
					'Libertarian Forum is committed to protecting the privacy of people who visit our website and use our forms.',
					'We request personal data only when strictly necessary, such as through the contact or subscription form. Information is used only to answer inquiries, send publications and improve our services.',
					'We do not sell, rent or share personal data with third parties for commercial purposes. Trusted providers may help us host the site and send email.',
					'Users may access, correct or delete their personal data. To exercise these rights, write to info@libertarianforum.org.',
				),
			),
		),
		'terminos' => array(
			'es'    => array( 'Términos · Libertarian Forum', 'Legal', 'Términos de <em>uso</em>', 'Define aquí las condiciones de uso del sitio y los derechos sobre el contenido publicado.' ),
			'en'    => array( 'Terms · Libertarian Forum', 'Legal', 'Terms of <em>use</em>', 'Define the terms for using this site and the rights to its published content.' ),
			'extra' => array( 'Condiciones del sitio', 'Consulta las condiciones de uso', 'Site conditions', 'Read the terms of use' ),
			'body'  => array(
				'es' => array(
					'El uso de este sitio web implica la aceptación de los siguientes términos y condiciones. Si no estás de acuerdo, te pedimos que no utilices el sitio.',
					'Todo el contenido publicado en Libertarian Forum, incluyendo ensayos, análisis e infografías, está protegido por derechos de autor. Se permite la reproducción parcial o total citando la fuente y sin fines comerciales, salvo autorización expresa.',
					'Los enlaces a sitios de terceros se ofrecen solo con fines informativos. No nos responsabilizamos por el contenido ni las políticas de privacidad de esos sitios.',
					'Nos reservamos el derecho de modificar estos términos en cualquier momento. Las modificaciones entrarán en vigor desde su publicación en esta página.',
				),
				'en' => array(
					'Use of this website implies acceptance of these terms and conditions. Please do not use the site if you disagree.',
					'All content published by Libertarian Forum, including essays, analyses and infographics, is protected by copyright. Partial or full reproduction is allowed with attribution and for non-commercial purposes, unless permission is granted otherwise.',
					'Links to third-party sites are provided for information only. We are not responsible for their content or privacy policies.',
					'We may change these terms at any time. Changes take effect when published on this page.',
				),
			),
		),
	);
}

function lf_page_pattern_content( array $definition, string $locale ): string {
	$page  = $definition[ $locale ];
	$intro = lf_pattern_text_block( 'core/paragraph', $page[3], array( 'className' => 'lf-page-intro' ) );
	$hero  = lf_pattern_text_block( 'core/paragraph', $page[1], array( 'className' => 'lf-page-eyebrow' ) )
		. lf_pattern_text_block( 'core/heading', $page[2], array( 'level' => 1, 'className' => 'lf-page-title' ) )
		. $intro;

	if ( in_array( $locale, array( 'es', 'en' ), true ) ) {
		$cta_label = 'en' === $locale ? 'Learn more' : 'Conocer más';
		$is_home   = 'home' === ( $definition['key'] ?? '' );
		$cta_url   = 'en' === $locale ? ( $is_home ? '/en/about' : '/en/contact' ) : ( $is_home ? '/es/nosotros' : '/es/contacto' );
		$hero     .= '<!-- wp:buttons --><div class="wp-block-buttons">' . lf_pattern_cta_button( $cta_label, $cta_url ) . '</div><!-- /wp:buttons -->';
	}

	$sections    = lf_pattern_section( 'hero', 'dark', 'wide', $hero );
	$extra_title = $definition['extra'][ 'en' === $locale ? 2 : 0 ];
	$extra_copy  = $definition['extra'][ 'en' === $locale ? 3 : 1 ];
	$extra       = lf_pattern_text_block( 'core/heading', $extra_title, array( 'level' => 2 ) )
		. lf_pattern_text_block( 'core/paragraph', $extra_copy );

	if ( 'home' === ( $definition['key'] ?? '' ) ) {
		$card_title = 'en' === $locale ? 'Add a title' : 'Añade un título';
		$card_copy  = 'en' === $locale ? 'Write a short description for this card.' : 'Escribe una descripción breve para esta tarjeta.';
		$cols       = array();
		for ( $index = 0; $index < 3; $index++ ) {
			$cols[] = lf_pattern_text_block( 'core/heading', $card_title, array( 'level' => 3 ) )
				. lf_pattern_text_block( 'core/paragraph', $card_copy );
		}
		$extra .= lf_pattern_columns_block( $cols );
	}
	if ( 'nosotros' === ( $definition['key'] ?? '' ) ) {
		$mission_title = 'en' === $locale ? 'Our mission' : 'Nuestra misión';
		$mission_copy  = 'en' === $locale
			? 'Promote individual freedom, private property and limited government through rigorous research, open debate and strategic advice.'
			: 'Promover la libertad individual, la propiedad privada y el Estado limitado mediante investigación rigurosa, debate abierto y asesoramiento estratégico.';
		$vision_title  = 'en' === $locale ? 'Our vision' : 'Nuestra visión';
		$vision_copy   = 'en' === $locale
			? 'A world where freedom guides political and economic systems and the individual remains at the center of social organization.'
			: 'Un mundo donde la libertad oriente los sistemas políticos y económicos y el individuo esté en el centro de la organización social.';
		$extra        .= lf_pattern_columns_block(
			array(
				lf_pattern_text_block( 'core/heading', $mission_title, array( 'level' => 3 ) ) . lf_pattern_text_block( 'core/paragraph', $mission_copy ),
				lf_pattern_text_block( 'core/heading', $vision_title, array( 'level' => 3 ) ) . lf_pattern_text_block( 'core/paragraph', $vision_copy ),
			)
		);
	}

	if ( 'contacto' === ( $definition['key'] ?? '' ) || 'suscribirse' === ( $definition['key'] ?? '' ) ) {
		$notice = 'en' === $locale
			? 'The secure form stays available below this editable content.'
			: 'El formulario seguro seguirá disponible debajo de este contenido editable.';
		$extra .= lf_pattern_block(
			'lf/callout',
			array( 'variant' => 'info', 'cite' => '' ),
			'<blockquote class="wp-block-lf-callout callout" data-variant="info"><p>' . esc_html( $notice ) . '</p></blockquote>'
		);
	}

	if ( isset( $definition['body'][ $locale ] ) && is_array( $definition['body'][ $locale ] ) ) {
		foreach ( $definition['body'][ $locale ] as $paragraph ) {
			$extra .= lf_pattern_text_block( 'core/paragraph', $paragraph );
		}
	}

	$second_kind = in_array( $definition['key'] ?? '', array( 'privacidad', 'terminos' ), true ) ? 'legal' : 'content';
	$sections   .= lf_pattern_section( $second_kind, 'soft', 'contained', $extra );
	return $sections;
}

function lf_register_page_patterns() {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	if ( function_exists( 'register_block_pattern_category' ) ) {
		register_block_pattern_category( 'lf-pages', array( 'label' => lf_admin_text( 'Libertarian Forum · Páginas', 'Libertarian Forum · Pages' ) ) );
	}

	$definitions = lf_pattern_page_definition();
	foreach ( $definitions as $key => $definition ) {
		$definition['key'] = $key;
		foreach ( array( 'es', 'en' ) as $locale ) {
			if ( ! isset( $definition[ $locale ] ) ) {
				continue;
			}
			register_block_pattern(
				'lf-pages/' . $key . '-' . $locale,
				array(
					'title'         => $definition[ $locale ][0],
					'description'   => 'en' === $locale
						? 'Editable page sections, with a starter layout and familiar Gutenberg blocks.'
						: 'Secciones editables con una estructura inicial y bloques conocidos de Gutenberg.',
					'categories'    => array( 'lf-pages' ),
					'postTypes'     => array( 'page' ),
					'content'       => lf_page_pattern_content( $definition, $locale ),
					'viewportWidth' => 1200,
				)
			);
		}
	}
}

/**
 * Extrae únicamente bloques contiguos que NO sean secciones lf/page-section.
 */
function lf_extract_adjacent_page_blocks( string $post_content ): string {
	if ( '' === trim( $post_content ) ) {
		return '';
	}
	if ( ! function_exists( 'parse_blocks' ) || ! function_exists( 'serialize_blocks' ) ) {
		return '';
	}
	$blocks   = parse_blocks( $post_content );
	$adjacent = array();
	foreach ( $blocks as $block ) {
		$name = (string) ( $block['blockName'] ?? '' );
		if ( '' === $name || 'lf/page-section' === $name ) {
			continue;
		}
		$adjacent[] = $block;
	}
	return empty( $adjacent ) ? '' : trim( serialize_blocks( $adjacent ) );
}

/**
 * Convierte lf_page_data de una página en secciones visuales lf/page-section
 * conservando tanto lf_page_data como cualquier bloque contiguo existente.
 */
function lf_convert_page_data_to_blocks( WP_Post $page, bool $preserve_adjacent = true ) {
	if ( 'page' !== $page->post_type ) {
		return new WP_Error( 'invalid_post_type', 'Solo se pueden convertir páginas institucionales.' );
	}
	$page_key = sanitize_key( (string) get_post_meta( $page->ID, 'lf_page_key', true ) );
	$raw_json = (string) get_post_meta( $page->ID, 'lf_page_data', true );
	$data     = json_decode( $raw_json, true );
	if ( '' === $page_key || ! is_array( $data ) ) {
		return new WP_Error( 'missing_page_data', 'La página requiere lf_page_key y lf_page_data válidos para convertirse.' );
	}

	$locale = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $page->ID, 'slug' ) : 'es';
	$locale = 'en' === $locale ? 'en' : 'es';

	$sections = '';
	if ( 'home' === $page_key ) {
		$hero = is_array( $data['hero'] ?? null ) ? $data['hero'] : array();
		$inner_hero = '';
		if ( ! empty( $hero['eyebrow'] ) ) {
			$inner_hero .= lf_pattern_text_block( 'core/paragraph', (string) $hero['eyebrow'], array( 'className' => 'lf-page-eyebrow' ) );
		}
		$inner_hero .= lf_pattern_text_block( 'core/heading', (string) ( $hero['h1'] ?? $page->post_title ), array( 'level' => 1, 'className' => 'lf-page-title' ) );
		if ( ! empty( $hero['description'] ) ) {
			$inner_hero .= lf_pattern_text_block( 'core/paragraph', (string) $hero['description'], array( 'className' => 'lf-page-intro' ) );
		}
		$btns = '';
		if ( ! empty( $hero['ctaPrimary'] ) ) {
			$btns .= lf_pattern_cta_button( (string) $hero['ctaPrimary'], 'en' === $locale ? '/en/services' : '/es/servicios' );
		}
		if ( ! empty( $hero['ctaSecondary'] ) ) {
			$btns .= lf_pattern_cta_button( (string) $hero['ctaSecondary'], 'en' === $locale ? '/en/essays' : '/es/ensayos' );
		}
		if ( '' !== $btns ) {
			$inner_hero .= '<!-- wp:buttons --><div class="wp-block-buttons">' . $btns . '</div><!-- /wp:buttons -->';
		}
		if ( is_array( $hero['stats'] ?? null ) && ! empty( $hero['stats'] ) ) {
			$stat_cols = array();
			foreach ( $hero['stats'] as $stat ) {
				if ( is_array( $stat ) && ( ! empty( $stat['label'] ) || ! empty( $stat['desc'] ) ) ) {
					$stat_cols[] = lf_pattern_text_block( 'core/heading', (string) ( $stat['label'] ?? '' ), array( 'level' => 3 ) )
						. lf_pattern_text_block( 'core/paragraph', (string) ( $stat['desc'] ?? '' ) );
				}
			}
			if ( ! empty( $stat_cols ) ) {
				$inner_hero .= lf_pattern_columns_block( $stat_cols );
			}
		}
		$sections .= lf_pattern_section( 'hero', 'dark', 'wide', $inner_hero );

		if ( is_array( $data['features'] ?? null ) && ! empty( $data['features'] ) ) {
			$feat_cols = array();
			foreach ( $data['features'] as $feat ) {
				if ( is_array( $feat ) ) {
					$num   = ! empty( $feat['num'] ) ? $feat['num'] . ' · ' : '';
					$title = (string) ( $feat['title'] ?? '' );
					$desc  = (string) ( $feat['description'] ?? '' );
					$feat_cols[] = lf_pattern_text_block( 'core/heading', $num . $title, array( 'level' => 2 ) )
						. lf_pattern_text_block( 'core/paragraph', $desc );
				}
			}
			if ( ! empty( $feat_cols ) ) {
				$sections .= lf_pattern_section( 'cards', 'plain', 'wide', lf_pattern_columns_block( $feat_cols ) );
			}
		}

		if ( is_array( $data['about'] ?? null ) ) {
			$about       = $data['about'];
			$about_inner = '';
			if ( ! empty( $about['eyebrow'] ) ) {
				$about_inner .= lf_pattern_text_block( 'core/paragraph', (string) $about['eyebrow'], array( 'className' => 'lf-page-eyebrow' ) );
			}
			if ( ! empty( $about['h2'] ) ) {
				$about_inner .= lf_pattern_text_block( 'core/heading', (string) $about['h2'], array( 'level' => 2 ) );
			}
			foreach ( array( 'p1', 'p2', 'p3' ) as $p_key ) {
				if ( ! empty( $about[ $p_key ] ) ) {
					$about_inner .= lf_pattern_text_block( 'core/paragraph', (string) $about[ $p_key ] );
				}
			}
			if ( ! empty( $about['cta'] ) ) {
				$about_inner .= '<!-- wp:buttons --><div class="wp-block-buttons">' . lf_pattern_cta_button( (string) $about['cta'], 'en' === $locale ? '/en/about' : '/es/nosotros' ) . '</div><!-- /wp:buttons -->';
			}
			$sections .= lf_pattern_section( 'content', 'soft', 'contained', $about_inner );
		}

		if ( is_array( $data['cta'] ?? null ) ) {
			$cta       = $data['cta'];
			$cta_inner = '';
			if ( ! empty( $cta['eyebrow'] ) ) {
				$cta_inner .= lf_pattern_text_block( 'core/paragraph', (string) $cta['eyebrow'], array( 'className' => 'lf-page-eyebrow' ) );
			}
			if ( ! empty( $cta['h2'] ) ) {
				$cta_inner .= lf_pattern_text_block( 'core/heading', (string) $cta['h2'], array( 'level' => 2 ) );
			}
			if ( ! empty( $cta['description'] ) ) {
				$cta_inner .= lf_pattern_text_block( 'core/paragraph', (string) $cta['description'] );
			}
			$cta_btns = '';
			if ( ! empty( $cta['ctaPrimary'] ) ) {
				$cta_btns .= lf_pattern_cta_button( (string) $cta['ctaPrimary'], 'en' === $locale ? '/en/contact' : '/es/contacto' );
			}
			if ( ! empty( $cta['ctaSecondary'] ) ) {
				$cta_btns .= lf_pattern_cta_button( (string) $cta['ctaSecondary'], 'en' === $locale ? '/en/services' : '/es/servicios' );
			}
			if ( '' !== $cta_btns ) {
				$cta_inner .= '<!-- wp:buttons --><div class="wp-block-buttons">' . $cta_btns . '</div><!-- /wp:buttons -->';
			}
			$sections .= lf_pattern_section( 'cta', 'dark', 'contained', $cta_inner, array( 'textAlign' => 'center' ) );
		}
	} else {
		$map = array(
			'nosotros'    => 'aboutPage',
			'servicios'   => 'servicesPage',
			'ensayos'     => 'essaysPage',
			'contacto'    => 'contactPage',
			'equipo'      => 'teamPage',
			'recursos'    => 'resourcesPage',
			'suscribirse' => 'subscribePage',
			'donar'       => 'donatePage',
			'privacidad'  => 'privacyPage',
			'terminos'    => 'termsPage',
		);
		$main_key = $map[ $page_key ] ?? '';
		$main     = is_array( $data[ $main_key ] ?? null ) ? $data[ $main_key ] : array();
		$hero     = '';
		if ( ! empty( $main['eyebrow'] ) ) {
			$hero .= lf_pattern_text_block( 'core/paragraph', (string) $main['eyebrow'], array( 'className' => 'lf-page-eyebrow' ) );
		}
		$hero .= lf_pattern_text_block( 'core/heading', (string) ( $main['h1'] ?? $page->post_title ), array( 'level' => 1, 'className' => 'lf-page-title' ) );
		if ( ! empty( $main['intro'] ) ) {
			$hero .= lf_pattern_text_block( 'core/paragraph', (string) $main['intro'], array( 'className' => 'lf-page-intro' ) );
		}
		$sections .= lf_pattern_section( 'hero', 'dark', 'wide', $hero );

		if ( 'nosotros' === $page_key ) {
			$body_html = '';
			foreach ( array( 'p1', 'p2' ) as $pk ) {
				if ( ! empty( $main[ $pk ] ) ) {
					$body_html .= lf_pattern_text_block( 'core/paragraph', (string) $main[ $pk ] );
				}
			}
			if ( ! empty( $main['mission'] ) || ! empty( $main['vision'] ) ) {
				$body_html .= lf_pattern_columns_block(
					array(
						lf_pattern_text_block( 'core/heading', (string) ( $main['missionTitle'] ?? '' ), array( 'level' => 2 ) )
						. lf_pattern_text_block( 'core/paragraph', (string) ( $main['mission'] ?? '' ) ),
						lf_pattern_text_block( 'core/heading', (string) ( $main['visionTitle'] ?? '' ), array( 'level' => 2 ) )
						. lf_pattern_text_block( 'core/paragraph', (string) ( $main['vision'] ?? '' ) ),
					)
				);
			}
			if ( '' !== $body_html ) {
				$sections .= lf_pattern_section( 'content', 'plain', 'contained', $body_html );
			}
		} elseif ( in_array( $page_key, array( 'privacidad', 'terminos' ), true ) ) {
			$legal_html = '';
			if ( is_array( $main['content'] ?? null ) && ! empty( $main['content'] ) ) {
				foreach ( $main['content'] as $para ) {
					$legal_html .= lf_pattern_text_block( 'core/paragraph', (string) $para );
				}
			} else {
				$adjacent_existing = lf_extract_adjacent_page_blocks( (string) $page->post_content );
				if ( '' !== $adjacent_existing ) {
					$legal_html       .= $adjacent_existing;
					$preserve_adjacent = false;
				}
			}
			if ( '' !== $legal_html ) {
				$sections .= lf_pattern_section( 'legal', 'plain', 'contained', $legal_html );
			}
		} elseif ( 'donar' === $page_key && ! empty( $main['methodsTitle'] ) ) {
			$donate_intro = lf_pattern_text_block( 'core/heading', (string) $main['methodsTitle'], array( 'level' => 2 ) );
			if ( ! empty( $main['cta'] ) ) {
				$donate_intro .= '<!-- wp:buttons --><div class="wp-block-buttons">' . lf_pattern_cta_button( (string) $main['cta'], 'en' === $locale ? '/en/contact' : '/es/contacto' ) . '</div><!-- /wp:buttons -->';
			}
			$sections .= lf_pattern_section( 'content', 'soft', 'contained', $donate_intro, array( 'textAlign' => 'center' ) );
		}
	}

	if ( $preserve_adjacent ) {
		$adjacent = lf_extract_adjacent_page_blocks( (string) $page->post_content );
		if ( '' !== $adjacent ) {
			$sections .= "\n\n" . $adjacent;
		}
	}

	return $sections;
}

function lf_apply_page_data_conversion( int $post_id ) {
	$page = get_post( $post_id );
	if ( ! $page instanceof WP_Post ) {
		return new WP_Error( 'not_found', 'Página no encontrada.' );
	}
	$blocks = lf_convert_page_data_to_blocks( $page, true );
	if ( is_wp_error( $blocks ) ) {
		return $blocks;
	}
	if ( function_exists( 'wp_save_post_revision' ) ) {
		wp_save_post_revision( $post_id );
	}
	$updated = wp_update_post(
		wp_slash(
			array(
				'ID'           => $post_id,
				'post_content' => $blocks,
			)
		),
		true
	);
	return is_wp_error( $updated ) ? $updated : true;
}
