<?php
/**
 * WordPress admin controls for site identity, UI copy and appearance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lf_site_settings_admin_url(): string {
	return admin_url( 'edit.php?post_type=page&page=lf-site-settings' );
}

function lf_site_settings_text_labels(): array {
	return array(
		'a11y'  => array(
			'skipToContent' => array( 'es' => 'Etiqueta del enlace para saltar al contenido', 'en' => 'Skip-to-content link label' ),
		),
		'intro' => array(
			'tagline'       => array( 'es' => 'Frase de introducción', 'en' => 'Intro tagline' ),
			'tapToContinue' => array( 'es' => 'Ayuda para continuar', 'en' => 'Continue hint' ),
		),
		'nav'    => array(
			'brand'          => array( 'es' => 'Nombre alternativo de marca', 'en' => 'Alternative brand name' ),
			'nosotros'       => array( 'es' => 'Nosotros', 'en' => 'About' ),
			'servicios'      => array( 'es' => 'Servicios', 'en' => 'Services' ),
			'ensayos'        => array( 'es' => 'Ensayos', 'en' => 'Essays' ),
			'contacto'       => array( 'es' => 'Contacto', 'en' => 'Contact' ),
			'home'           => array( 'es' => 'Inicio', 'en' => 'Home' ),
			'openMenu'       => array( 'es' => 'Etiqueta del botón para abrir el menú', 'en' => 'Open-menu button label' ),
			'closeMenu'      => array( 'es' => 'Etiqueta del botón para cerrar el menú', 'en' => 'Close-menu button label' ),
			'dropdown.who'         => array( 'es' => 'Menú: quiénes somos', 'en' => 'Menu: who we are' ),
			'dropdown.mission'     => array( 'es' => 'Menú: misión y visión', 'en' => 'Menu: mission and vision' ),
			'dropdown.values'      => array( 'es' => 'Menú: valores', 'en' => 'Menu: values' ),
			'dropdown.allEssays'   => array( 'es' => 'Menú: todos los artículos', 'en' => 'Menu: all articles' ),
			'dropdown.essaysOnly'  => array( 'es' => 'Menú: ensayos', 'en' => 'Menu: essays' ),
			'dropdown.opinionOnly' => array( 'es' => 'Menú: artículos de opinión', 'en' => 'Menu: opinion articles' ),
			'lang.es'        => array( 'es' => 'Selector de idioma: español', 'en' => 'Language switcher: Spanish' ),
			'lang.en'        => array( 'es' => 'Selector de idioma: inglés', 'en' => 'Language switcher: English' ),
			'selectLanguage' => array( 'es' => 'Etiqueta del selector de idioma', 'en' => 'Language selector label' ),
		),
		'footer' => array(
			'tagline'          => array( 'es' => 'Descripción del pie', 'en' => 'Footer description' ),
			'navigation'       => array( 'es' => 'Título de navegación', 'en' => 'Navigation heading' ),
			'explore'          => array( 'es' => 'Título de explorar', 'en' => 'Explore heading' ),
			'legal'            => array( 'es' => 'Título de enlaces legales', 'en' => 'Legal links heading' ),
			'contact'          => array( 'es' => 'Título de contacto', 'en' => 'Contact heading' ),
			'copy'             => array( 'es' => 'Aviso de derechos de autor', 'en' => 'Copyright notice' ),
			'motto'            => array( 'es' => 'Lema del pie', 'en' => 'Footer motto' ),
			'social.instagram' => array( 'es' => 'Etiqueta de Instagram', 'en' => 'Instagram label' ),
			'social.twitter'   => array( 'es' => 'Etiqueta de X / Twitter', 'en' => 'X / Twitter label' ),
			'social.linkedin'  => array( 'es' => 'Etiqueta de LinkedIn', 'en' => 'LinkedIn label' ),
		),
	);
}

function lf_site_settings_field_label( string $section, string $path, string $locale ): string {
	$labels = lf_site_settings_text_labels();
	return isset( $labels[ $section ][ $path ][ $locale ] )
		? $labels[ $section ][ $path ][ $locale ]
		: ucfirst( str_replace( array( '.', '_' ), ' ', $path ) );
}

function lf_site_settings_text_field_name( string $locale, string $section, string $path ): string {
	$parts = explode( '.', $path );
	return 'lf_site_settings[texts][' . $locale . '][' . $section . '][' . implode( '][', $parts ) . ']';
}

function lf_site_settings_render_text_fields( string $locale, string $section, array $values, string $prefix = '' ): void {
	foreach ( $values as $key => $value ) {
		$path = '' === $prefix ? (string) $key : $prefix . '.' . $key;
		if ( is_array( $value ) ) {
			lf_site_settings_render_text_fields( $locale, $section, $value, $path );
			continue;
		}
		$name  = lf_site_settings_text_field_name( $locale, $section, $path );
		$id    = 'lf_text_' . sanitize_html_class( $locale . '_' . $section . '_' . str_replace( '.', '_', $path ) );
		$label = lf_site_settings_field_label( $section, $path, $locale );
		$long  = is_string( $value ) && strlen( $value ) > 65;
		?>
		<p>
			<label for="<?php echo esc_attr( $id ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label><br />
			<?php if ( $long ) : ?>
				<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="3" class="large-text"><?php echo esc_textarea( (string) $value ); ?></textarea>
			<?php else : ?>
				<input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" type="text" class="regular-text" value="<?php echo esc_attr( (string) $value ); ?>" />
			<?php endif; ?>
		</p>
		<?php
	}
}

function lf_site_settings_render_media_field( string $key, string $label, int $attachment_id, string $description = '' ): void {
	$attachment = lf_site_settings_attachment( $attachment_id );
	$id         = 'lf_media_' . sanitize_html_class( $key );
	$label_id   = $id . '_label';
	?>
	<tr>
		<th scope="row"><span id="<?php echo esc_attr( $label_id ); ?>"><?php echo esc_html( $label ); ?></span></th>
		<td>
			<div class="lf-site-media" data-lf-media-control role="group" aria-labelledby="<?php echo esc_attr( $label_id ); ?>">
				<input id="<?php echo esc_attr( $id ); ?>" type="hidden" name="lf_site_settings[identity][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( (string) $attachment_id ); ?>" data-lf-media-id />
				<button type="button" class="button" data-lf-media-select><?php echo esc_html( lf_admin_text( 'Elegir imagen', 'Choose image' ) ); ?></button>
				<button type="button" class="button-link-delete" data-lf-media-clear><?php echo esc_html( lf_admin_text( 'Quitar', 'Remove' ) ); ?></button>
				<div class="lf-site-media-preview" data-lf-media-preview>
					<?php if ( $attachment ) : ?>
						<img src="<?php echo esc_url( $attachment['url'] ); ?>" alt="" style="max-width:240px;max-height:100px;object-fit:contain" />
					<?php endif; ?>
				</div>
			</div>
			<?php if ( '' !== $description ) : ?><p class="description"><?php echo esc_html( $description ); ?></p><?php endif; ?>
		</td>
	</tr>
	<?php
}

function lf_site_settings_enqueue_admin_assets( string $hook_suffix ): void {
	if ( false === strpos( $hook_suffix, 'lf-site-settings' ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'lf-site-settings', LF_HEADLESS_URL . 'assets/site-settings.js', array(), LF_HEADLESS_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'lf_site_settings_enqueue_admin_assets' );

add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'edit.php?post_type=page',
			lf_admin_text( 'Identidad y navegación', 'Identity and navigation' ),
			lf_admin_text( 'Identidad y navegación', 'Identity and navigation' ),
			'edit_pages',
			'lf-site-settings',
			'lf_site_settings_render_admin_page'
		);
	}
);

function lf_site_settings_sanitize_string( $value, string $fallback, int $max_length = 1000, bool $multiline = false ): string {
	if ( ! is_scalar( $value ) ) {
		return $fallback;
	}
	$clean = $multiline ? sanitize_textarea_field( (string) $value ) : sanitize_text_field( (string) $value );
	$clean = trim( $clean );
	if ( function_exists( 'mb_substr' ) ) {
		return mb_substr( $clean, 0, $max_length );
	}
	return substr( $clean, 0, $max_length );
}

function lf_site_settings_sanitize_text_tree( array $defaults, array $candidate, array $previous, string $path, array &$errors ): array {
	$clean = array();
	foreach ( $defaults as $key => $default ) {
		if ( is_array( $default ) ) {
			$clean[ $key ] = lf_site_settings_sanitize_text_tree(
				$default,
				is_array( $candidate[ $key ] ?? null ) ? $candidate[ $key ] : array(),
				is_array( $previous[ $key ] ?? null ) ? $previous[ $key ] : array(),
				$path . '.' . $key,
				$errors
			);
			continue;
		}
		$value = array_key_exists( $key, $candidate )
			? lf_site_settings_sanitize_string( $candidate[ $key ], (string) ( $previous[ $key ] ?? $default ), 500, true )
			: (string) ( $previous[ $key ] ?? $default );
		if ( false !== strpos( $value, '{' ) || false !== strpos( $value, '}' ) ) {
			$errors[] = lf_admin_text( 'Los textos globales son frases simples y no admiten variables ni reglas plurales.', 'Global UI text uses plain phrases and does not accept variables or plural rules.' );
			$value    = (string) ( $previous[ $key ] ?? $default );
		}
		$clean[ $key ] = $value;
	}
	return $clean;
}

function lf_site_settings_luminance( string $hex ): float {
	$hex = ltrim( $hex, '#' );
	$rgb = array(
		hexdec( substr( $hex, 0, 2 ) ) / 255,
		hexdec( substr( $hex, 2, 2 ) ) / 255,
		hexdec( substr( $hex, 4, 2 ) ) / 255,
	);
	$linear = array_map(
		static function ( float $channel ): float {
			return $channel <= 0.04045 ? $channel / 12.92 : pow( ( $channel + 0.055 ) / 1.055, 2.4 );
		},
		$rgb
	);
	return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
}

function lf_site_settings_contrast_ratio( string $foreground, string $background ): float {
	$first  = lf_site_settings_luminance( $foreground );
	$second = lf_site_settings_luminance( $background );
	$light  = max( $first, $second );
	$dark   = min( $first, $second );
	return ( $light + 0.05 ) / ( $dark + 0.05 );
}

function lf_site_settings_sanitize( $candidate, array $previous, array &$errors ): array {
	$defaults = lf_site_settings_defaults();
	$previous = lf_site_settings_normalize( $previous );
	$candidate = is_array( $candidate ) ? $candidate : array();
	$clean     = $previous;
	$identity  = is_array( $candidate['identity'] ?? null ) ? $candidate['identity'] : array();
	$appearance = is_array( $candidate['appearance'] ?? null ) ? $candidate['appearance'] : array();
	$social    = is_array( $candidate['social'] ?? null ) ? $candidate['social'] : array();

	foreach ( array( 'es', 'en' ) as $locale ) {
		foreach ( array( 'name', 'short_name', 'tagline', 'description', 'logo_alt' ) as $field ) {
			$multiline = in_array( $field, array( 'tagline', 'description' ), true );
			$field_values = is_array( $identity[ $field ] ?? null ) ? $identity[ $field ] : array();
			$value        = $field_values[ $locale ] ?? $previous['identity'][ $field ][ $locale ];
			$clean['identity'][ $field ][ $locale ] = lf_site_settings_sanitize_string( $value, (string) $previous['identity'][ $field ][ $locale ], 'description' === $field ? 1000 : 300, $multiline );
			if ( in_array( $field, array( 'name', 'short_name' ), true ) && '' === $clean['identity'][ $field ][ $locale ] ) {
				$errors[] = lf_admin_text( 'El nombre del sitio y el nombre corto no pueden quedar vacíos.', 'Site name and short name cannot be empty.' );
				$clean['identity'][ $field ][ $locale ] = (string) $previous['identity'][ $field ][ $locale ];
			}
		}
	}

	$email_value = $identity['contact_email'] ?? $previous['identity']['contact_email'];
	$email       = is_scalar( $email_value ) ? sanitize_email( (string) $email_value ) : '';
	if ( '' === $email || ! is_email( $email ) ) {
		$errors[] = lf_admin_text( 'El correo de contacto debe ser válido.', 'The contact email must be valid.' );
	} else {
		$clean['identity']['contact_email'] = $email;
	}

	foreach ( array( 'logo_id', 'emblem_id', 'icon_id', 'og_image_id' ) as $field ) {
		$attachment_value = $identity[ $field ] ?? $previous['identity'][ $field ];
		$attachment_id    = is_scalar( $attachment_value ) ? absint( $attachment_value ) : 0;
		if ( $attachment_id && ! wp_attachment_is_image( $attachment_id ) ) {
			$errors[] = lf_admin_text( 'Seleccione un archivo de imagen válido desde la biblioteca de medios.', 'Choose a valid image file from the media library.' );
			continue;
		}
		$clean['identity'][ $field ] = $attachment_id;
	}

	foreach ( array( 'accent_light', 'accent_dark' ) as $field ) {
		$value = strtoupper( lf_site_settings_sanitize_string( $appearance[ $field ] ?? $previous['appearance'][ $field ], (string) $previous['appearance'][ $field ], 7 ) );
		if ( ! preg_match( '/^#[0-9A-F]{6}$/', $value ) ) {
			$errors[] = lf_admin_text( 'Use un color hexadecimal de seis dígitos.', 'Use a six-digit hexadecimal color.' );
			continue;
		}
		$background = 'accent_light' === $field ? '#FFFFFF' : '#0D0D0D';
		if ( lf_site_settings_contrast_ratio( $value, $background ) < 4.5 ) {
			$errors[] = 'accent_light' === $field
				? lf_admin_text( 'El color para fondos claros necesita contraste 4.5:1 con blanco.', 'The light-theme accent needs 4.5:1 contrast against white.' )
				: lf_admin_text( 'El color para fondos oscuros necesita contraste 4.5:1 con negro.', 'The dark-theme accent needs 4.5:1 contrast against black.' );
			continue;
		}
		$clean['appearance'][ $field ] = $value;
	}

	$allowed = array(
		'font_family'   => array( 'brand', 'system', 'serif' ),
		'font_scale'    => array( '1', '1.1', '1.2' ),
		'spacing_scale' => array( '0.9', '1', '1.1' ),
		'button_style'  => array( 'square', 'rounded', 'pill' ),
	);
	foreach ( $allowed as $field => $values ) {
		$appearance_value = $appearance[ $field ] ?? $previous['appearance'][ $field ];
		$value            = is_scalar( $appearance_value ) ? sanitize_key( (string) $appearance_value ) : (string) $previous['appearance'][ $field ];
		if ( in_array( $value, $values, true ) ) {
			$clean['appearance'][ $field ] = $value;
		} else {
			$errors[] = lf_admin_text( 'Una opción de apariencia no es válida.', 'An appearance option is invalid.' );
		}
	}

	foreach ( array( 'instagram', 'twitter', 'linkedin' ) as $network ) {
		$social_value = $social[ $network ] ?? $previous['social'][ $network ];
		$value        = is_scalar( $social_value ) ? trim( (string) $social_value ) : (string) $previous['social'][ $network ];
		if ( '' === $value ) {
			$clean['social'][ $network ] = '';
			continue;
		}
		$url    = esc_url_raw( $value, array( 'http', 'https' ) );
		$parsed = wp_parse_url( $url );
		if ( ! $url || empty( $parsed['host'] ) || ! in_array( strtolower( (string) ( $parsed['scheme'] ?? '' ) ), array( 'http', 'https' ), true ) ) {
			$errors[] = lf_admin_text( 'Cada red social debe usar una dirección http o https válida.', 'Each social profile must use a valid http or https URL.' );
			continue;
		}
		$clean['social'][ $network ] = $url;
	}

	$defaults_texts = lf_site_settings_default_texts();
	$texts_candidate = is_array( $candidate['texts'] ?? null ) ? $candidate['texts'] : array();
	foreach ( array( 'es', 'en' ) as $locale ) {
		$clean['texts'][ $locale ] = lf_site_settings_sanitize_text_tree(
			$defaults_texts[ $locale ],
			is_array( $texts_candidate[ $locale ] ?? null ) ? $texts_candidate[ $locale ] : array(),
			$previous['texts'][ $locale ],
			$locale,
			$errors
		);
	}

	return $clean;
}

function lf_site_settings_menu_locations(): array {
	$locations = get_theme_mod( 'nav_menu_locations', array() );
	if ( ! is_array( $locations ) ) {
		return array();
	}
	$clean = array();
	foreach ( $locations as $location => $menu_id ) {
		$clean[ sanitize_key( (string) $location ) ] = absint( $menu_id );
	}
	ksort( $clean );
	return $clean;
}

function lf_site_settings_record_revision( string $reason, array $settings, array $menu_locations ): void {
	$revisions   = get_option( 'lf_headless_site_settings_revisions', array() );
	$revisions   = is_array( $revisions ) ? $revisions : array();
	$revisions[] = array(
		'id'             => wp_generate_uuid4(),
		'created_at'     => current_time( 'mysql', true ),
		'author_id'      => get_current_user_id(),
		'reason'         => sanitize_key( $reason ),
		'settings'       => lf_site_settings_normalize( $settings ),
		'menu_locations' => $menu_locations,
	);
	$revisions = array_slice( $revisions, -20 );
	update_option( 'lf_headless_site_settings_revisions', $revisions, false );
}

function lf_site_settings_before_menu_location_change( $new_value, $old_value, string $option_name ) {
	$new_mods      = is_array( $new_value ) ? $new_value : array();
	$old_mods      = is_array( $old_value ) ? $old_value : array();
	$new_locations = is_array( $new_mods['nav_menu_locations'] ?? null ) ? $new_mods['nav_menu_locations'] : array();
	$old_locations = is_array( $old_mods['nav_menu_locations'] ?? null ) ? $old_mods['nav_menu_locations'] : array();
	$normalize = static function ( array $locations ): array {
		$clean = array();
		foreach ( $locations as $key => $menu_id ) {
			$clean[ sanitize_key( (string) $key ) ] = absint( $menu_id );
		}
		ksort( $clean );
		return $clean;
	};
	if ( $normalize( $new_locations ) !== $normalize( $old_locations ) ) {
		lf_site_settings_record_revision( 'menu_assignment', lf_site_settings_get(), $normalize( $old_locations ) );
		lf_site_settings_revalidate();
	}
	return $new_value;
}
$lf_site_theme_mod_option = 'theme_mods_' . get_stylesheet();
add_filter( 'pre_update_option_' . $lf_site_theme_mod_option, 'lf_site_settings_before_menu_location_change', 10, 3 );

function lf_site_settings_revalidate( $menu_id = null, $menu_data = null ): void {
	$frontend = rtrim( lf_get_setting( 'frontend_url' ), '/' );
	$secret   = lf_get_setting( 'revalidate_secret' );
	if ( '' === $frontend || '' === $secret ) {
		return;
	}
	wp_remote_post(
		$frontend . '/api/revalidate',
		array(
			'blocking' => false,
			'timeout'  => 3,
			'headers'  => array(
				'Content-Type'          => 'application/json',
				'X-LF-Revalidate-Token' => $secret,
			),
			'body'     => wp_json_encode( array( 'siteSettings' => true ) ),
		)
	);
}

add_action( 'wp_update_nav_menu', 'lf_site_settings_revalidate', 20 );

function lf_site_settings_save_menu_item_fields( int $menu_id, int $menu_item_id ): void {
	if ( ! is_admin() || ! current_user_can( 'edit_theme_options' ) || empty( $_POST['update-nav-menu-nonce'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['update-nav-menu-nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'update-nav_menu' ) ) {
		return;
	}
	$labels = isset( $_POST['lf_site_menu_aria_label'] ) && is_array( $_POST['lf_site_menu_aria_label'] )
		? wp_unslash( $_POST['lf_site_menu_aria_label'] )
		: array();
	$label  = lf_site_settings_sanitize_string( $labels[ $menu_item_id ] ?? '', '', 160 );
	if ( '' === $label ) {
		delete_post_meta( $menu_item_id, '_lf_site_menu_aria_label' );
	} else {
		update_post_meta( $menu_item_id, '_lf_site_menu_aria_label', $label );
	}
	$cta_items = isset( $_POST['lf_site_menu_cta'] ) && is_array( $_POST['lf_site_menu_cta'] )
		? wp_unslash( $_POST['lf_site_menu_cta'] )
		: array();
	if ( isset( $cta_items[ $menu_item_id ] ) ) {
		update_post_meta( $menu_item_id, '_lf_site_menu_cta', '1' );
	} else {
		delete_post_meta( $menu_item_id, '_lf_site_menu_cta' );
	}
}
add_action( 'wp_update_nav_menu_item', 'lf_site_settings_save_menu_item_fields', 10, 2 );

add_action(
	'wp_nav_menu_item_custom_fields',
	function ( int $item_id ) {
		$aria_label = (string) get_post_meta( $item_id, '_lf_site_menu_aria_label', true );
		$is_cta     = '1' === (string) get_post_meta( $item_id, '_lf_site_menu_cta', true );
		?>
		<p class="description description-wide">
			<label for="edit-menu-item-lf-aria-<?php echo esc_attr( (string) $item_id ); ?>">
				<?php echo esc_html( lf_admin_text( 'Etiqueta accesible (opcional)', 'Accessible label (optional)' ) ); ?><br />
				<input id="edit-menu-item-lf-aria-<?php echo esc_attr( (string) $item_id ); ?>" type="text" class="widefat" name="lf_site_menu_aria_label[<?php echo esc_attr( (string) $item_id ); ?>]" value="<?php echo esc_attr( $aria_label ); ?>" maxlength="160" />
			</label>
		</p>
		<p class="description description-wide">
			<label for="edit-menu-item-lf-cta-<?php echo esc_attr( (string) $item_id ); ?>">
				<input id="edit-menu-item-lf-cta-<?php echo esc_attr( (string) $item_id ); ?>" type="checkbox" name="lf_site_menu_cta[<?php echo esc_attr( (string) $item_id ); ?>]" value="1" <?php checked( $is_cta ); ?> />
				<?php echo esc_html( lf_admin_text( 'Mostrar como llamada a la acción', 'Display as a call to action' ) ); ?>
			</label>
		</p>
		<?php
	},
	10,
	1
);

function lf_site_settings_admin_menu_warnings(): array {
	$warnings  = array();
	$locations = get_nav_menu_locations();
	$menu_areas = array(
		'primary'        => array( 'Principal', 'Primary' ),
		'footer'         => array( 'Pie · navegación', 'Footer · navigation' ),
		'footer_explore' => array( 'Pie · explorar', 'Footer · explore' ),
		'footer_legal'   => array( 'Pie · legal', 'Footer · legal' ),
	);
	foreach ( array( 'es', 'en' ) as $locale ) {
		foreach ( $menu_areas as $area => $area_labels ) {
			$location = 'lf_' . $area . '_' . $locale;
			$menu_id  = absint( $locations[ $location ] ?? 0 );
			if ( ! $menu_id ) {
				continue;
			}
			$items = wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'any' ) );
			if ( ! is_array( $items ) ) {
				continue;
			}
			foreach ( $items as $item ) {
				if ( ! lf_site_settings_menu_href( $item, $locale ) ) {
					$warnings[] = array(
						'locale' => strtoupper( $locale ),
						'area'   => lf_admin_text( $area_labels[0], $area_labels[1] ),
						'label'  => sanitize_text_field( (string) $item->title ),
					);
				}
			}
		}
	}
	return $warnings;
}

function lf_site_settings_admin_notices(): void {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ( false === strpos( $screen->id, 'lf-site-settings' ) && 'nav-menus' !== $screen->id ) ) {
		return;
	}
	$notice = get_transient( 'lf_site_settings_notice_' . get_current_user_id() );
	if ( is_array( $notice ) && ! empty( $notice['message'] ) ) {
		delete_transient( 'lf_site_settings_notice_' . get_current_user_id() );
		$class = ! empty( $notice['error'] ) ? 'notice-error' : 'notice-success';
		echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( (string) $notice['message'] ) . '</p></div>';
	}
	foreach ( lf_site_settings_admin_menu_warnings() as $warning ) {
		$message = sprintf(
			lf_admin_text( 'El enlace «%1$s» del menú %2$s (%3$s) no apunta a una página publicada conocida y se oculta en el sitio.', 'The “%1$s” item in the %2$s menu (%3$s) does not target a known published page and is hidden from the site.' ),
			$warning['label'],
			$warning['area'],
			$warning['locale']
		);
		echo '<div class="notice notice-warning"><p>' . esc_html( $message ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'lf_site_settings_admin_notices' );

function lf_site_settings_handle_save(): void {
	if ( ! current_user_can( 'edit_pages' ) ) {
		wp_die( esc_html( lf_admin_text( 'No tiene permisos para editar la identidad del sitio.', 'You are not allowed to edit site identity.' ) ), 403 );
	}
	check_admin_referer( 'lf_site_settings_save' );
	$mode     = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'draft';
	$previous = lf_site_settings_get( true );
	$errors   = array();
	$clean    = lf_site_settings_sanitize( $_POST['lf_site_settings'] ?? array(), $previous, $errors );
	if ( ! empty( $errors ) ) {
		set_transient(
			'lf_site_settings_notice_' . get_current_user_id(),
			array( 'error' => true, 'message' => implode( ' ', array_unique( $errors ) ) ),
			60
		);
		wp_safe_redirect( lf_site_settings_admin_url() );
		exit;
	}

	if ( 'publish' === $mode ) {
		$current = lf_site_settings_get();
		lf_site_settings_record_revision( 'publish', $current, lf_site_settings_menu_locations() );
		update_option( 'lf_headless_site_settings', $clean, false );
		delete_option( 'lf_headless_site_settings_draft' );
		lf_site_settings_revalidate();
		$message = lf_admin_text( 'La identidad y los textos del sitio se publicaron.', 'Site identity and copy have been published.' );
	} else {
		update_option( 'lf_headless_site_settings_draft', $clean, false );
		$message = lf_admin_text( 'El borrador se guardó. Use la vista previa para revisar los cambios.', 'The draft was saved. Use preview to review the changes.' );
	}
	set_transient( 'lf_site_settings_notice_' . get_current_user_id(), array( 'message' => $message ), 60 );
	wp_safe_redirect( add_query_arg( 'updated', '1', lf_site_settings_admin_url() ) );
	exit;
}
add_action( 'admin_post_lf_site_settings_save', 'lf_site_settings_handle_save' );

function lf_site_settings_handle_restore(): void {
	if ( ! current_user_can( 'edit_pages' ) ) {
		wp_die( esc_html( lf_admin_text( 'No tiene permisos para restaurar esta versión.', 'You are not allowed to restore this version.' ) ), 403 );
	}
	check_admin_referer( 'lf_site_settings_restore' );
	$revision_id = isset( $_POST['revision_id'] ) ? sanitize_text_field( wp_unslash( $_POST['revision_id'] ) ) : '';
	$revisions   = get_option( 'lf_headless_site_settings_revisions', array() );
	$revisions   = is_array( $revisions ) ? $revisions : array();
	$revision    = null;
	foreach ( $revisions as $candidate ) {
		if ( is_array( $candidate ) && hash_equals( (string) ( $candidate['id'] ?? '' ), $revision_id ) ) {
			$revision = $candidate;
			break;
		}
	}
	if ( ! is_array( $revision ) || ! is_array( $revision['settings'] ?? null ) ) {
		wp_die( esc_html( lf_admin_text( 'No se encontró la versión solicitada.', 'The requested version could not be found.' ) ), 404 );
	}
	if ( ! lf_site_settings_restore_revision_snapshot( $revision ) ) {
		wp_die( esc_html( lf_admin_text( 'No se pudo restaurar la versión solicitada.', 'The requested version could not be restored.' ) ), 400 );
	}
	set_transient(
		'lf_site_settings_notice_' . get_current_user_id(),
		array( 'message' => lf_admin_text( 'Se restauró la versión seleccionada, incluidos los menús asignados.', 'The selected version and its menu assignments have been restored.' ) ),
		60
	);
	wp_safe_redirect( add_query_arg( 'updated', '1', lf_site_settings_admin_url() ) );
	exit;
}

function lf_site_settings_restore_revision_snapshot( array $revision ): bool {
	if ( ! is_array( $revision['settings'] ?? null ) ) {
		return false;
	}
	lf_site_settings_record_revision( 'restore', lf_site_settings_get(), lf_site_settings_menu_locations() );
	update_option( 'lf_headless_site_settings', lf_site_settings_normalize( $revision['settings'] ), false );
	delete_option( 'lf_headless_site_settings_draft' );
	$locations = is_array( $revision['menu_locations'] ?? null ) ? $revision['menu_locations'] : array();
	set_theme_mod( 'nav_menu_locations', $locations );
	lf_site_settings_revalidate();
	return true;
}
add_action( 'admin_post_lf_site_settings_restore', 'lf_site_settings_handle_restore' );

function lf_site_settings_preview_url( string $locale ): string {
	$frontend = rtrim( lf_get_setting( 'frontend_url' ), '/' );
	$secret   = lf_get_setting( 'preview_secret' );
	if ( '' === $frontend || '' === $secret ) {
		return '';
	}
	if ( function_exists( 'lf_build_signed_preview_url' ) ) {
		$signed = lf_build_signed_preview_url(
			array(
				'id'       => 0,
				'postType' => 'site-settings',
				'locale'   => $locale,
				'target'   => '/' . ( 'en' === $locale ? 'en' : 'es' ),
			)
		);
		if ( '' !== $signed ) {
			return $signed;
		}
	}
	return add_query_arg(
		array(
			'secret' => $secret,
			'type'   => 'site-settings',
			'locale' => $locale,
		),
		$frontend . '/api/preview'
	);
}

function lf_site_settings_render_admin_page(): void {
	if ( ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	$has_draft = is_array( get_option( 'lf_headless_site_settings_draft', null ) );
	$settings  = lf_site_settings_get( true );
	$revisions = get_option( 'lf_headless_site_settings_revisions', array() );
	$revisions = is_array( $revisions ) ? array_reverse( $revisions ) : array();
	$defaults  = lf_site_settings_default_texts();
	?>
	<div class="wrap">
		<h1><?php echo esc_html( lf_admin_text( 'Identidad y navegación', 'Identity and navigation' ) ); ?></h1>
		<p><?php echo esc_html( lf_admin_text( 'Administre la marca, textos globales, accesibilidad, menús y estilo visual del sitio headless.', 'Manage the headless site brand, global copy, accessibility, menus and visual style.' ) ); ?></p>
		<?php if ( $has_draft ) : ?>
			<div class="notice notice-info inline"><p><?php echo esc_html( lf_admin_text( 'Está editando un borrador. El sitio público conserva la versión publicada.', 'You are editing a draft. The public site keeps the published version.' ) ); ?></p></div>
		<?php endif; ?>
		<?php if ( current_user_can( 'edit_theme_options' ) ) : ?>
			<p><?php echo esc_html( lf_admin_text( 'Configure los menús nativos por idioma desde Apariencia → Menús. Cree un menú distinto para cada idioma y asígnelo a su ubicación.', 'Configure native language menus in Appearance → Menus. Create a separate menu for each language and assign it to the matching location.' ) ); ?> <a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>"><?php echo esc_html( lf_admin_text( 'Abrir menús', 'Open menus' ) ); ?></a></p>
		<?php else : ?>
			<p><?php echo esc_html( lf_admin_text( 'Un administrador puede asignar los menús nativos de cada idioma desde Apariencia → Menús.', 'An administrator can assign each language menu in Appearance → Menus.' ) ); ?></p>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="lf_site_settings_save" />
			<?php wp_nonce_field( 'lf_site_settings_save' ); ?>

			<h2><?php echo esc_html( lf_admin_text( 'Identidad del sitio', 'Site identity' ) ); ?></h2>
			<table class="form-table" role="presentation">
				<?php foreach ( array( 'es' => 'Español', 'en' => 'English' ) as $locale => $language ) : ?>
					<tr><th scope="row" colspan="2"><h3><?php echo esc_html( $language ); ?></h3></th></tr>
					<?php foreach ( array( 'name' => array( 'Nombre del sitio', 'Site name' ), 'short_name' => array( 'Nombre corto', 'Short name' ), 'tagline' => array( 'Lema', 'Tagline' ), 'description' => array( 'Descripción SEO', 'SEO description' ) ) as $field => $labels ) : ?>
						<tr>
							<th scope="row"><label for="lf_identity_<?php echo esc_attr( $field . '_' . $locale ); ?>"><?php echo esc_html( lf_admin_text( $labels[0], $labels[1] ) ); ?></label></th>
							<td>
								<?php if ( in_array( $field, array( 'tagline', 'description' ), true ) ) : ?>
									<textarea class="large-text" rows="3" id="lf_identity_<?php echo esc_attr( $field . '_' . $locale ); ?>" name="lf_site_settings[identity][<?php echo esc_attr( $field ); ?>][<?php echo esc_attr( $locale ); ?>]"><?php echo esc_textarea( (string) $settings['identity'][ $field ][ $locale ] ); ?></textarea>
								<?php else : ?>
									<input class="regular-text" type="text" id="lf_identity_<?php echo esc_attr( $field . '_' . $locale ); ?>" name="lf_site_settings[identity][<?php echo esc_attr( $field ); ?>][<?php echo esc_attr( $locale ); ?>]" value="<?php echo esc_attr( (string) $settings['identity'][ $field ][ $locale ] ); ?>" />
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endforeach; ?>
				<tr>
					<th scope="row"><label for="lf_contact_email"><?php echo esc_html( lf_admin_text( 'Correo de contacto compartido', 'Shared contact email' ) ); ?></label></th>
					<td><input class="regular-text" type="email" id="lf_contact_email" name="lf_site_settings[identity][contact_email]" value="<?php echo esc_attr( (string) $settings['identity']['contact_email'] ); ?>" autocomplete="email" /></td>
				</tr>
				<?php
				lf_site_settings_render_media_field( 'logo_id', lf_admin_text( 'Logotipo', 'Site logo' ), (int) $settings['identity']['logo_id'] );
				lf_site_settings_render_media_field( 'emblem_id', lf_admin_text( 'Emblema de introducción', 'Intro emblem' ), (int) $settings['identity']['emblem_id'] );
				lf_site_settings_render_media_field( 'icon_id', lf_admin_text( 'Icono del sitio y manifest', 'Site icon and manifest' ), (int) $settings['identity']['icon_id'] );
				lf_site_settings_render_media_field( 'og_image_id', lf_admin_text( 'Imagen para redes sociales', 'Social sharing image' ), (int) $settings['identity']['og_image_id'] );
				foreach ( array( 'es' => 'Español', 'en' => 'English' ) as $locale => $language ) : ?>
					<tr>
						<th scope="row"><label for="lf_logo_alt_<?php echo esc_attr( $locale ); ?>"><?php echo esc_html( sprintf( lf_admin_text( 'Texto alternativo del logotipo (%s)', 'Logo alternative text (%s)' ), $language ) ); ?></label></th>
						<td><input class="regular-text" type="text" id="lf_logo_alt_<?php echo esc_attr( $locale ); ?>" name="lf_site_settings[identity][logo_alt][<?php echo esc_attr( $locale ); ?>]" value="<?php echo esc_attr( (string) $settings['identity']['logo_alt'][ $locale ] ); ?>" /></td>
					</tr>
				<?php endforeach; ?>
			</table>

			<h2><?php echo esc_html( lf_admin_text( 'Redes sociales', 'Social profiles' ) ); ?></h2>
			<table class="form-table" role="presentation">
				<?php foreach ( array( 'instagram' => 'Instagram', 'twitter' => 'X / Twitter', 'linkedin' => 'LinkedIn' ) as $network => $label ) : ?>
					<tr><th scope="row"><label for="lf_social_<?php echo esc_attr( $network ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input class="regular-text code" type="url" id="lf_social_<?php echo esc_attr( $network ); ?>" name="lf_site_settings[social][<?php echo esc_attr( $network ); ?>]" value="<?php echo esc_attr( (string) $settings['social'][ $network ] ); ?>" placeholder="https://" /></td></tr>
				<?php endforeach; ?>
			</table>

			<h2><?php echo esc_html( lf_admin_text( 'Apariencia y accesibilidad', 'Appearance and accessibility' ) ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="lf_accent_light"><?php echo esc_html( lf_admin_text( 'Acento sobre fondos claros', 'Accent on light backgrounds' ) ); ?></label></th>
					<td><input type="color" id="lf_accent_light" name="lf_site_settings[appearance][accent_light]" value="<?php echo esc_attr( (string) $settings['appearance']['accent_light'] ); ?>" /> <span class="description"><?php echo esc_html( lf_admin_text( 'Debe alcanzar contraste 4.5:1 con blanco.', 'Must reach 4.5:1 contrast against white.' ) ); ?></span></td>
				</tr>
				<tr>
					<th scope="row"><label for="lf_accent_dark"><?php echo esc_html( lf_admin_text( 'Acento sobre fondos oscuros', 'Accent on dark backgrounds' ) ); ?></label></th>
					<td><input type="color" id="lf_accent_dark" name="lf_site_settings[appearance][accent_dark]" value="<?php echo esc_attr( (string) $settings['appearance']['accent_dark'] ); ?>" /> <span class="description"><?php echo esc_html( lf_admin_text( 'Debe alcanzar contraste 4.5:1 con negro.', 'Must reach 4.5:1 contrast against black.' ) ); ?></span></td>
				</tr>
				<?php
				$selects = array(
					'font_family'   => array( 'brand' => array( 'Tipografía de marca', 'Brand font' ), 'system' => array( 'Sistema', 'System' ), 'serif' => array( 'Serif', 'Serif' ) ),
					'font_scale'    => array( '1' => array( '100%', '100%' ), '1.1' => array( '110%', '110%' ), '1.2' => array( '120%', '120%' ) ),
					'spacing_scale' => array( '0.9' => array( 'Compacto', 'Compact' ), '1' => array( 'Normal', 'Default' ), '1.1' => array( 'Amplio', 'Spacious' ) ),
					'button_style'  => array( 'square' => array( 'Recto', 'Square' ), 'rounded' => array( 'Redondeado', 'Rounded' ), 'pill' => array( 'Píldora', 'Pill' ) ),
				);
				foreach ( $selects as $field => $options ) : ?>
					<tr>
						<th scope="row"><label for="lf_appearance_<?php echo esc_attr( $field ); ?>"><?php echo esc_html( ucfirst( str_replace( '_', ' ', $field ) ) ); ?></label></th>
						<td><select id="lf_appearance_<?php echo esc_attr( $field ); ?>" name="lf_site_settings[appearance][<?php echo esc_attr( $field ); ?>]">
							<?php foreach ( $options as $value => $labels ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( (string) $settings['appearance'][ $field ], (string) $value ); ?>><?php echo esc_html( lf_admin_text( $labels[0], $labels[1] ) ); ?></option><?php endforeach; ?>
						</select></td>
					</tr>
				<?php endforeach; ?>
			</table>

		<h2><?php echo esc_html( lf_admin_text( 'Textos globales por pantalla', 'Global text by screen' ) ); ?></h2>
		<p><?php echo esc_html( lf_admin_text( 'Edite cada etiqueta, ayuda y texto del menú o pie. Estos campos son frases simples, sin variables ni reglas plurales.', 'Edit each menu or footer label, hint and message. These fields use plain phrases without variables or plural rules.' ) ); ?></p>
		<?php foreach ( array( 'a11y' => array( 'Accesibilidad', 'Accessibility' ), 'intro' => array( 'Introducción', 'Intro' ), 'nav' => array( 'Navegación', 'Navigation' ), 'footer' => array( 'Pie del sitio', 'Site footer' ) ) as $section => $section_labels ) : ?>
			<details class="postbox" style="padding:12px 16px;margin:12px 0" open>
				<summary><strong><?php echo esc_html( lf_admin_text( $section_labels[0], $section_labels[1] ) ); ?></strong></summary>
				<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:0 24px">
					<?php foreach ( array( 'es' => 'Español', 'en' => 'English' ) as $locale => $language ) : ?>
						<fieldset><legend><strong><?php echo esc_html( $language ); ?></strong></legend><?php lf_site_settings_render_text_fields( $locale, $section, $settings['texts'][ $locale ][ $section ] ); ?></fieldset>
					<?php endforeach; ?>
				</div>
			</details>
		<?php endforeach; ?>

		<?php if ( $has_draft ) : ?>
			<p><strong><?php echo esc_html( lf_admin_text( 'Vista previa del borrador', 'Draft preview' ) ); ?></strong></p>
			<?php foreach ( array( 'es' => 'Español', 'en' => 'English' ) as $locale => $language ) : $preview_url = lf_site_settings_preview_url( $locale ); ?>
				<?php if ( $preview_url ) : ?><a class="button" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( $preview_url ); ?>"><?php echo esc_html( sprintf( lf_admin_text( 'Vista previa %s', 'Preview %s' ), $language ) ); ?></a> <?php endif; ?>
			<?php endforeach; ?>
			<?php if ( ! lf_site_settings_preview_url( 'es' ) ) : ?><p class="description"><?php echo esc_html( lf_admin_text( 'Configure el secreto de vista previa de WordPress para abrir el borrador en el frontend.', 'Configure the WordPress preview secret to open this draft in the frontend.' ) ); ?></p><?php endif; ?>
		<?php endif; ?>

		<?php submit_button( lf_admin_text( 'Guardar borrador', 'Save draft' ), 'secondary', 'mode', false, array( 'value' => 'draft' ) ); ?>
		<?php submit_button( lf_admin_text( 'Publicar cambios', 'Publish changes' ), 'primary', 'mode', false, array( 'value' => 'publish' ) ); ?>
		</form>

		<h2><?php echo esc_html( lf_admin_text( 'Historial y restauración', 'History and restore' ) ); ?></h2>
		<?php if ( empty( $revisions ) ) : ?>
			<p><?php echo esc_html( lf_admin_text( 'Aún no hay versiones guardadas. Se crea una copia al publicar cambios o reasignar menús.', 'No saved versions yet. A snapshot is created when publishing changes or reassigning menus.' ) ); ?></p>
		<?php else : ?>
			<table class="widefat striped"><thead><tr><th><?php echo esc_html( lf_admin_text( 'Fecha UTC', 'UTC date' ) ); ?></th><th><?php echo esc_html( lf_admin_text( 'Autor', 'Author' ) ); ?></th><th><?php echo esc_html( lf_admin_text( 'Cambio', 'Change' ) ); ?></th><th><?php echo esc_html( lf_admin_text( 'Acción', 'Action' ) ); ?></th></tr></thead><tbody>
				<?php foreach ( array_slice( $revisions, 0, 20 ) as $revision ) : $author = get_userdata( absint( $revision['author_id'] ?? 0 ) ); ?>
					<tr>
						<td><?php echo esc_html( (string) ( $revision['created_at'] ?? '' ) ); ?></td>
						<td><?php echo esc_html( $author ? $author->display_name : lf_admin_text( 'Sistema', 'System' ) ); ?></td>
						<td><?php echo esc_html( ucfirst( str_replace( '_', ' ', (string) ( $revision['reason'] ?? '' ) ) ) ); ?></td>
						<td><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="lf_site_settings_restore" /><input type="hidden" name="revision_id" value="<?php echo esc_attr( (string) ( $revision['id'] ?? '' ) ); ?>" /><?php wp_nonce_field( 'lf_site_settings_restore' ); ?><button type="submit" class="button"><?php echo esc_html( lf_admin_text( 'Restaurar', 'Restore' ) ); ?></button></form></td>
					</tr>
				<?php endforeach; ?>
			</tbody></table>
		<?php endif; ?>
	</div>
	<?php
}
