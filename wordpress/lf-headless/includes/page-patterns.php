<?php
/**
 * Patrones editoriales para las páginas institucionales.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lf_register_page_patterns', 30 );
add_filter( 'allowed_block_types_all', 'lf_allowed_page_editor_blocks', 10, 2 );
add_action( 'admin_enqueue_scripts', 'lf_enqueue_page_editor_assets' );

function lf_enqueue_page_editor_assets( string $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'page' !== $screen->post_type ) {
		return;
	}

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
		)
	);
	wp_enqueue_style( 'lf-page-editor', LF_HEADLESS_URL . 'assets/page-editor.css', array(), LF_HEADLESS_VERSION );
}

function lf_allowed_page_editor_blocks( $allowed_blocks, $editor_context ) {
	if ( ! isset( $editor_context->post ) || 'page' !== get_post_type( $editor_context->post ) ) {
		return $allowed_blocks;
	}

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
		'lf/callout',
		'lf/page-section',
	);
}

function lf_pattern_block( string $name, array $attributes, string $markup ): string {
	return get_comment_delimited_block_content( $name, $attributes, $markup );
}

function lf_pattern_text_block( string $name, string $text, array $attributes = array() ): string {
	$class = sanitize_html_class( (string) ( $attributes['className'] ?? '' ) );
	$level = absint( $attributes['level'] ?? 2 );
	$tag   = 'core/heading' === $name ? 'h' . max( 1, min( 6, $level ) ) : 'p';
	$classes = 'core/heading' === $name ? 'wp-block-heading' : '';
	if ( $class ) {
		$classes .= ' ' . $class;
	}
	$markup = '<' . $tag . ( trim( $classes ) ? ' class="' . esc_attr( trim( $classes ) ) . '"' : '' ) . '>' . wp_kses_post( $text ) . '</' . $tag . '>';
	return lf_pattern_block( $name, $attributes, $markup );
}

function lf_pattern_section( string $kind, string $background, string $width, string $content ): string {
	$attributes = array(
		'kind'       => $kind,
		'background' => $background,
		'width'      => $width,
		'hidden'     => false,
	);
	$classes = array(
		'wp-block-lf-page-section',
		'lf-page-section',
		'lf-page-section--' . $background,
		'lf-page-section--' . $width,
	);
	$markup = '<section class="' . esc_attr( implode( ' ', $classes ) ) . '" data-lf-kind="' . esc_attr( $kind ) . '" data-lf-hidden="false"><div class="lf-page-section__inner">' . $content . '</div></section>';
	return lf_pattern_block( 'lf/page-section', $attributes, $markup );
}

function lf_pattern_page_definition(): array {
	return array(
		'home' => array(
			'es' => array( 'Inicio · Libertarian Forum', 'Think Tank Libertario', 'LIBERTARISMO<br></br>para una vida <em>fantástica</em><br></br>llena de significado', 'Las mejores ideas sobre libertad no deberían quedarse en los libros. Producimos investigación, análisis y estrategia para construir partidos y movimientos libertarios sólidos en todo el mundo.' ),
			'en' => array( 'Home · Libertarian Forum', 'Libertarian Think Tank', 'LIBERTARIANISM<br></br>for a <em>fantastic</em> life<br></br>full of meaning', 'The most powerful ideas about freedom deserve more than academic journals. We produce research, analysis and strategy to build strong libertarian parties and movements across the world.' ),
			'extra' => array( 'Ideas, debate y estrategia', 'Investigación, debate y asesoramiento', 'Ideas, debate and strategy', 'Research, debate and advisory work' ),
		),
		'nosotros' => array(
			'es' => array( 'Nosotros · Libertarian Forum', 'Quiénes somos', 'El think tank que lleva la libertad<br></br>al <em>debate político</em>', 'Somos un laboratorio de pensamiento dedicado a investigar, debatir y promover las ideas de la libertad individual, los mercados libres y el Estado limitado.' ),
			'en' => array( 'About · Libertarian Forum', 'Who We Are', 'The think tank that brings freedom<br></br>into the <em>political debate</em>', 'We are an ideas laboratory dedicated to researching, debating and promoting individual freedom, free markets and limited government.' ),
			'extra' => array( 'Nuestra misión y visión', 'Nuestra misión', 'Mission and vision', 'Our mission' ),
		),
		'servicios' => array(
			'es' => array( 'Servicios · Libertarian Forum', 'Lo que hacemos', 'Servicios para <em>movimientos libertarios</em>', 'Ofrecemos asesoramiento especializado en investigación, estrategia y comunicación política para partidos y organizaciones libertarias.' ),
			'en' => array( 'Services · Libertarian Forum', 'What We Do', 'Services for <em>libertarian movements</em>', 'We offer specialized advisory in research, strategy and political communication for libertarian parties and organizations.' ),
			'extra' => array( 'Áreas de trabajo', 'Investigación · Estrategia · Comunicación', 'Areas of work', 'Research · Strategy · Communication' ),
		),
		'ensayos' => array(
			'es' => array( 'Ensayos · Libertarian Forum', 'Publicaciones', 'Ensayos, <em>análisis</em><br></br>y pensamiento libertario', 'Investigación original sobre libertad individual, mercados libres, filosofía política y estrategia para el cambio institucional.' ),
			'en' => array( 'Essays · Libertarian Forum', 'Publications', 'Essays, <em>analysis</em><br></br>and libertarian thought', 'Original research on freedom, free markets, political philosophy and strategies for institutional change.' ),
			'extra' => array( 'Temas de investigación', 'Libertad · Mercados · Instituciones', 'Research topics', 'Freedom · Markets · Institutions' ),
		),
		'contacto' => array(
			'es' => array( 'Contacto · Libertarian Forum', 'Contacto', 'Hablemos sobre tu <em>proyecto</em>', 'Si estás organizando un movimiento o partido político desde los principios libertarios, trabajamos contigo.' ),
			'en' => array( 'Contact · Libertarian Forum', 'Contact', 'Let’s talk about your <em>project</em>', 'If you are organizing a movement or political party from libertarian first principles, we work with you.' ),
			'extra' => array( 'Ponte en contacto', 'Cuéntanos qué necesitas', 'Get in touch', 'Tell us what you need' ),
		),
		'equipo' => array(
			'es' => array( 'Equipo · Libertarian Forum', 'Quienes construyen', 'Conoce a nuestro <em>equipo</em>', 'Un grupo de investigadores, estrategas y activistas unidos por la misión de llevar las ideas de la libertad al centro del debate público.' ),
			'en' => array( 'Team · Libertarian Forum', 'The people', 'Meet our <em>team</em>', 'Researchers, strategists and activists united by the mission of bringing freedom to the center of public debate.' ),
			'extra' => array( 'Nuestra comunidad', 'Presenta aquí a las personas del equipo', 'Our community', 'Introduce your team members here' ),
		),
		'recursos' => array(
			'es' => array( 'Recursos · Libertarian Forum', 'Materiales', 'Descargas y <em>recursos</em>', 'Documentos, tesis programáticas y herramientas para militantes, dirigentes y académicos interesados en las ideas de la libertad.' ),
			'en' => array( 'Resources · Libertarian Forum', 'Materials', 'Downloads &amp; <em>resources</em>', 'Documents, policy platforms and tools for activists, leaders and academics interested in ideas of freedom.' ),
			'extra' => array( 'Biblioteca de recursos', 'Añade aquí una introducción a tus materiales', 'Resource library', 'Add an introduction to your materials here' ),
		),
		'suscribirse' => array(
			'es' => array( 'Suscribirse · Libertarian Forum', 'Newsletter', 'Recibí nuestros <em>ensayos y análisis</em>', 'Suscríbete para recibir publicaciones, análisis de coyuntura y novedades del think tank directamente en tu correo.' ),
			'en' => array( 'Subscribe · Libertarian Forum', 'Newsletter', 'Get our <em>essays and analyses</em>', 'Subscribe to receive publications, situational analyses and think tank updates directly in your inbox.' ),
			'extra' => array( 'Ideas en tu correo', 'Recibe novedades y publicaciones', 'Ideas in your inbox', 'Get new essays and updates' ),
		),
		'donar' => array(
			'es' => array( 'Donar · Libertarian Forum', 'Apoyá', 'Apoyá el <em>trabajo de Libertarian Forum</em>', 'Somos una organización independiente. Tu contribución nos permite producir investigación, formación y asesoramiento sin depender de partidos ni estados.' ),
			'en' => array( 'Donate · Libertarian Forum', 'Support', 'Support <em>Libertarian Forum</em>', 'We are an independent organization. Your contribution allows us to produce research, training and advisory work without depending on parties or states.' ),
			'extra' => array( 'Formas de colaborar', 'Elige los métodos y enlaces para recibir aportes', 'Ways to contribute', 'Choose the methods and links for receiving contributions' ),
		),
		'privacidad' => array(
			'es' => array( 'Privacidad · Libertarian Forum', 'Legal', 'Política de <em>privacidad</em>', 'Explica aquí cómo Libertarian Forum protege y utiliza los datos personales de sus visitantes.' ),
			'en' => array( 'Privacy · Libertarian Forum', 'Legal', 'Privacy <em>policy</em>', 'Explain how Libertarian Forum protects and uses visitors’ personal data.' ),
			'extra' => array( 'Información y derechos', 'Consulta nuestra política de privacidad', 'Information and rights', 'Read our privacy policy' ),
			'body' => array(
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
			'es' => array( 'Términos · Libertarian Forum', 'Legal', 'Términos de <em>uso</em>', 'Define aquí las condiciones de uso del sitio y los derechos sobre el contenido publicado.' ),
			'en' => array( 'Terms · Libertarian Forum', 'Legal', 'Terms of <em>use</em>', 'Define the terms for using this site and the rights to its published content.' ),
			'extra' => array( 'Condiciones del sitio', 'Consulta las condiciones de uso', 'Site conditions', 'Read the terms of use' ),
			'body' => array(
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

function lf_pattern_cta_button( string $label, string $url ): string {
	$markup = '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></div>';
	return lf_pattern_block( 'core/button', array( 'url' => $url ), $markup );
}

function lf_page_pattern_content( array $definition, string $locale ): string {
	$page = $definition[ $locale ];
	$intro = lf_pattern_text_block( 'core/paragraph', $page[3], array( 'className' => 'lf-page-intro' ) );
	$hero = lf_pattern_text_block( 'core/paragraph', $page[1], array( 'className' => 'lf-page-eyebrow' ) )
		. lf_pattern_text_block( 'core/heading', $page[2], array( 'level' => 1, 'className' => 'lf-page-title' ) )
		. $intro;
	if ( in_array( $locale, array( 'es', 'en' ), true ) ) {
		$cta_label = 'en' === $locale ? 'Learn more' : 'Conocer más';
		$is_home = 'home' === ( $definition['key'] ?? '' );
		$cta_url = 'en' === $locale ? ( $is_home ? '/en/about' : '/en/contact' ) : ( $is_home ? '/es/nosotros' : '/es/contacto' );
		$hero .= '<!-- wp:buttons --><div class="wp-block-buttons">' . lf_pattern_cta_button( $cta_label, $cta_url ) . '</div><!-- /wp:buttons -->';
	}

	$sections = lf_pattern_section( 'hero', 'dark', 'wide', $hero );
	$extra_title = $definition['extra'][ 'en' === $locale ? 2 : 0 ];
	$extra_copy  = $definition['extra'][ 'en' === $locale ? 3 : 1 ];
	$extra = lf_pattern_text_block( 'core/heading', $extra_title, array( 'level' => 2 ) )
		. lf_pattern_text_block( 'core/paragraph', $extra_copy );

	if ( 'home' === ( $definition['key'] ?? '' ) ) {
		$card_title = 'en' === $locale ? 'Add a title' : 'Añade un título';
		$card_copy  = 'en' === $locale ? 'Write a short description for this card.' : 'Escribe una descripción breve para esta tarjeta.';
		$columns = '';
		for ( $index = 0; $index < 3; $index++ ) {
			$column = lf_pattern_text_block( 'core/heading', $card_title, array( 'level' => 3 ) )
				. lf_pattern_text_block( 'core/paragraph', $card_copy );
			$columns .= lf_pattern_block( 'core/column', array(), '<div class="wp-block-column">' . $column . '</div>' );
		}
		$extra .= lf_pattern_block( 'core/columns', array(), '<div class="wp-block-columns">' . $columns . '</div>' );
	}
	if ( 'nosotros' === ( $definition['key'] ?? '' ) ) {
		$mission_title = 'en' === $locale ? 'Our mission' : 'Nuestra misión';
		$mission_copy = 'en' === $locale
			? 'Promote individual freedom, private property and limited government through rigorous research, open debate and strategic advice.'
			: 'Promover la libertad individual, la propiedad privada y el Estado limitado mediante investigación rigurosa, debate abierto y asesoramiento estratégico.';
		$vision_title = 'en' === $locale ? 'Our vision' : 'Nuestra visión';
		$vision_copy = 'en' === $locale
			? 'A world where freedom guides political and economic systems and the individual remains at the center of social organization.'
			: 'Un mundo donde la libertad oriente los sistemas políticos y económicos y el individuo esté en el centro de la organización social.';
		$mission = lf_pattern_text_block( 'core/heading', $mission_title, array( 'level' => 3 ) ) . lf_pattern_text_block( 'core/paragraph', $mission_copy );
		$vision = lf_pattern_text_block( 'core/heading', $vision_title, array( 'level' => 3 ) ) . lf_pattern_text_block( 'core/paragraph', $vision_copy );
		$columns = lf_pattern_block( 'core/column', array(), '<div class="wp-block-column">' . $mission . '</div>' )
			. lf_pattern_block( 'core/column', array(), '<div class="wp-block-column">' . $vision . '</div>' );
		$extra .= lf_pattern_block( 'core/columns', array(), '<div class="wp-block-columns">' . $columns . '</div>' );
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

	$sections .= lf_pattern_section( 'content', 'soft', 'contained', $extra );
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
					'title'       => $definition[ $locale ][0],
					'description' => 'en' === $locale
						? 'Editable page sections, with a starter layout and familiar Gutenberg blocks.'
						: 'Secciones editables con una estructura inicial y bloques conocidos de Gutenberg.',
					'categories'  => array( 'lf-pages' ),
					'postTypes'   => array( 'page' ),
					'content'     => lf_page_pattern_content( $definition, $locale ),
					'viewportWidth' => 1200,
				)
			);
		}
	}
}
