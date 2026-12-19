<?php
/**
 * Plugin Name: LF Headless CMS
 * Description: Backend headless para Libertarian Forum: taxonomía article_type, páginas institucionales, bloque Callout, formularios, contador de vistas, auto-traducción Polylang y webhook de revalidación para Next.js.
 * Version: 1.2.0
 * Author: Libertarian Forum
 * Text Domain: lf-headless
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LF_HEADLESS_VERSION', '1.2.0' );
define( 'LF_HEADLESS_PATH', plugin_dir_path( __FILE__ ) );
define( 'LF_HEADLESS_URL', plugin_dir_url( __FILE__ ) );

/**
 * Devuelve una etiqueta según el idioma preferido del usuario del escritorio.
 */
function lf_admin_text( string $spanish, string $english ): string {
	$locale = function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale();
	return 0 === strpos( $locale, 'en_' ) ? $english : $spanish;
}

/**
 * Mantiene un secreto existente cuando el campo de contraseña se envía vacío.
 */
function lf_sanitize_secret_setting( $value, string $option_name ): string {
	if ( ! is_scalar( $value ) ) {
		return (string) get_option( $option_name, '' );
	}

	$value = sanitize_text_field( (string) $value );
	return '' === trim( $value ) ? (string) get_option( $option_name, '' ) : $value;
}

require_once LF_HEADLESS_PATH . 'includes/post-types.php';
require_once LF_HEADLESS_PATH . 'includes/collections.php';
require_once LF_HEADLESS_PATH . 'includes/page-patterns.php';
require_once LF_HEADLESS_PATH . 'includes/rest-api.php';
require_once LF_HEADLESS_PATH . 'includes/site-settings.php';
require_once LF_HEADLESS_PATH . 'includes/site-settings-admin.php';
require_once LF_HEADLESS_PATH . 'includes/forms.php';
require_once LF_HEADLESS_PATH . 'includes/i18n-pages.php';
require_once LF_HEADLESS_PATH . 'includes/translator.php';
require_once LF_HEADLESS_PATH . 'includes/webhook.php';
require_once LF_HEADLESS_PATH . 'includes/migration.php';

/**
 * Lee un ajuste desde constante de wp-config.php o desde wp_options.
 */
function lf_get_setting( string $key, string $default = '' ): string {
	$const_map = array(
		'secret'            => 'LF_HEADLESS_SECRET',
		'frontend_url'      => 'LF_FRONTEND_URL',
		'revalidate_secret' => 'LF_REVALIDATE_SECRET',
		'preview_secret'    => 'LF_PREVIEW_SECRET',
		'mymemory_key'               => 'LF_MYMEMORY_KEY',
		'auto_translate'             => 'LF_AUTO_TRANSLATE',
		'auto_publish_translations'  => 'LF_AUTO_PUBLISH_TRANSLATIONS',
	);

	if ( isset( $const_map[ $key ] ) && defined( $const_map[ $key ] ) ) {
		return (string) constant( $const_map[ $key ] );
	}

	$val = get_option( 'lf_headless_' . $key, $default );
	return is_scalar( $val ) ? (string) $val : $default;
}

/**
 * Registra el bloque Gutenberg lf/callout (sin paso de build externo).
 */
add_action(
	'init',
	function () {
		if ( file_exists( LF_HEADLESS_PATH . 'blocks/callout/block.json' ) ) {
			register_block_type( LF_HEADLESS_PATH . 'blocks/callout' );
		}
		if ( file_exists( LF_HEADLESS_PATH . 'blocks/page-section/block.json' ) ) {
			register_block_type( LF_HEADLESS_PATH . 'blocks/page-section' );
		}
	}
);

/**
 * Activación: crea secretos iniciales si no existen, siembra términos y regenera permalinks.
 */
register_activation_hook(
	__FILE__,
	function () {
		if ( ! get_option( 'lf_headless_secret' ) ) {
			update_option( 'lf_headless_secret', wp_generate_password( 48, false, false ) );
		}
		if ( ! get_option( 'lf_headless_revalidate_secret' ) ) {
			update_option( 'lf_headless_revalidate_secret', wp_generate_password( 48, false, false ) );
		}
		if ( ! get_option( 'lf_headless_frontend_url' ) ) {
			update_option( 'lf_headless_frontend_url', 'http://localhost:3000' );
		}
		if ( false === get_option( 'lf_headless_auto_translate' ) ) {
			update_option( 'lf_headless_auto_translate', '1' );
		}

		lf_register_content_models();
		lf_ensure_article_types();
		lf_sync_private_record_capabilities();
		flush_rewrite_rules();
	}
);

register_deactivation_hook(
	__FILE__,
	function () {
		flush_rewrite_rules();
	}
);

/**
 * Página de ajustes en WP Admin: Ajustes -> LF Headless.
 */
add_action(
	'admin_menu',
	function () {
		add_options_page(
			'LF Headless CMS',
			'LF Headless',
			'manage_options',
			'lf-headless',
			'lf_render_settings_page'
		);
	}
);

add_action(
	'admin_init',
	function () {
		register_setting( 'lf_headless_group', 'lf_headless_frontend_url', 'esc_url_raw' );
		foreach ( array( 'lf_headless_secret', 'lf_headless_revalidate_secret', 'lf_headless_preview_secret', 'lf_headless_mymemory_key' ) as $secret_option ) {
			register_setting(
				'lf_headless_group',
				$secret_option,
				array(
					'sanitize_callback' => function ( $value ) use ( $secret_option ) {
						return lf_sanitize_secret_setting( $value, $secret_option );
					},
				)
			);
		}
		register_setting(
			'lf_headless_group',
			'lf_headless_auto_translate',
			function ( $val ) {
				return $val ? '1' : '0';
			}
		);
		register_setting(
			'lf_headless_group',
			'lf_headless_auto_publish_translations',
			function ( $val ) {
				return $val ? '1' : '0';
			}
		);
	}
);

function lf_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$has_graphql  = class_exists( 'WPGraphQL' );
	$has_polylang = function_exists( 'pll_languages_list' );
	$langs        = $has_polylang ? pll_languages_list() : array();
	?>
	<div class="wrap">
		<h1><?php echo esc_html( lf_admin_text( 'LF Headless CMS', 'LF Headless CMS' ) ); ?></h1>
		<p><?php echo esc_html( lf_admin_text( 'Configuración de integración entre WordPress y el frontend Next.js.', 'Integration settings between WordPress and the Next.js frontend.' ) ); ?></p>

		<div class="notice notice-info inline" style="padding:10px 14px;margin:12px 0;">
			<strong><?php echo esc_html( lf_admin_text( 'Estado del entorno:', 'Environment status:' ) ); ?></strong>
			WPGraphQL: <?php echo $has_graphql ? '<span style="color:green">' . esc_html( lf_admin_text( 'Activo', 'Active' ) ) . '</span>' : '<span style="color:#b91c1c">' . esc_html( lf_admin_text( 'No activo', 'Inactive' ) ) . '</span>'; ?> ·
			Polylang: <?php echo $has_polylang ? '<span style="color:green">' . esc_html( lf_admin_text( 'Activo', 'Active' ) ) . ' (' . esc_html( implode( ', ', $langs ) ) . ')</span>' : '<span style="color:#b91c1c">' . esc_html( lf_admin_text( 'No activo', 'Inactive' ) ) . '</span>'; ?> ·
			<?php echo esc_html( lf_admin_text( 'Endpoint de salud:', 'Health endpoint:' ) ); ?> <code><?php echo esc_html( rest_url( 'lf/v1/health' ) ); ?></code>
		</div>

		<form method="post" action="options.php">
			<?php settings_fields( 'lf_headless_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="lf_frontend_url">Frontend URL (Next.js)</label></th>
					<td>
						<input name="lf_headless_frontend_url" id="lf_frontend_url" type="url" class="regular-text" value="<?php echo esc_attr( lf_get_setting( 'frontend_url', 'http://localhost:3000' ) ); ?>" />
						<p class="description"><?php echo esc_html( lf_admin_text( 'Se usa para enviar el webhook de revalidación.', 'Used to send the revalidation webhook.' ) ); ?> (ej. <code>http://localhost:3000</code>).</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lf_secret">API Secret (<code>X-LF-Secret</code>)</label></th>
					<td>
						<input name="lf_headless_secret" id="lf_secret" type="password" class="regular-text code" value="" autocomplete="new-password" />
						<p class="description"><?php echo esc_html( lf_admin_text( 'Debe coincidir con WP_API_SECRET en el entorno de Next.js. Déjelo vacío para conservar el secreto actual.', 'Must match WP_API_SECRET in the Next.js environment. Leave blank to keep the current secret.' ) ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lf_rev_secret">Revalidate Secret</label></th>
					<td>
						<input name="lf_headless_revalidate_secret" id="lf_rev_secret" type="password" class="regular-text code" value="" autocomplete="new-password" />
						<p class="description"><?php echo esc_html( lf_admin_text( 'Debe coincidir con WP_REVALIDATE_SECRET en Next.js. Déjelo vacío para conservar el secreto actual.', 'Must match WP_REVALIDATE_SECRET in Next.js. Leave blank to keep the current secret.' ) ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lf_preview_secret">Preview Secret (Draft Mode)</label></th>
					<td>
						<input name="lf_headless_preview_secret" id="lf_preview_secret" type="password" class="regular-text code" value="" autocomplete="new-password" />
						<p class="description"><?php echo esc_html( lf_admin_text( 'Debe coincidir con WP_PREVIEW_SECRET en Next.js. Déjelo vacío para conservar el secreto actual.', 'Must match WP_PREVIEW_SECRET in Next.js. Leave blank to keep the current secret.' ) ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">Auto-traducción ES ↔ EN</th>
					<td>
						<label>
							<input name="lf_headless_auto_translate" type="checkbox" value="1" <?php checked( lf_get_setting( 'auto_translate', '1' ), '1' ); ?> />
							<?php echo esc_html( lf_admin_text( 'Traducir automáticamente al publicar cuando falte su equivalente en Polylang.', 'Automatically translate on publish when the Polylang counterpart is missing.' ) ); ?>
						</label>
						<br />
						<label style="display:inline-block;margin-top:6px;">
							<input name="lf_headless_auto_publish_translations" type="checkbox" value="1" <?php checked( lf_get_setting( 'auto_publish_translations', '0' ), '1' ); ?> />
							<?php echo esc_html( lf_admin_text( 'Publicar automáticamente la traducción generada (por defecto se crea como borrador para revisión).', 'Automatically publish generated translations (created as draft for review by default).' ) ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lf_mymemory_key">MyMemory API Key (opcional)</label></th>
					<td>
						<input name="lf_headless_mymemory_key" id="lf_mymemory_key" type="password" class="regular-text code" value="" autocomplete="new-password" />
						<p class="description"><?php echo esc_html( lf_admin_text( 'Opcional. Déjelo vacío para conservar la clave guardada.', 'Optional. Leave blank to keep the saved key.' ) ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( lf_admin_text( 'Guardar configuración', 'Save settings' ) ); ?>
		</form>

		<hr />
		<h2><?php echo esc_html( lf_admin_text( 'Webhooks de caché y reintento manual', 'Cache webhooks and manual retry' ) ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:12px;">
			<input type="hidden" name="action" value="lf_retry_webhook" />
			<?php wp_nonce_field( 'lf_retry_webhook' ); ?>
			<button type="submit" class="button"><?php echo esc_html( lf_admin_text( 'Revalidar todo el frontend', 'Revalidate entire frontend' ) ); ?></button>
		</form>
		<?php
		$wh_log = defined( 'LF_WEBHOOK_LOG_OPTION' ) ? get_option( LF_WEBHOOK_LOG_OPTION, array() ) : array();
		if ( is_array( $wh_log ) && ! empty( $wh_log ) ) :
			?>
			<table class="widefat striped">
				<thead><tr><th>Fecha</th><th>Disparador</th><th>Tipo</th><th>Estado</th><th>Acción</th></tr></thead>
				<tbody>
				<?php foreach ( array_slice( $wh_log, 0, 10 ) as $wh ) : ?>
					<tr>
						<td><?php echo esc_html( (string) ( $wh['time'] ?? '' ) ); ?></td>
						<td><?php echo esc_html( (string) ( $wh['trigger'] ?? '' ) ); ?></td>
						<td><?php echo esc_html( (string) ( $wh['postType'] ?? 'siteSettings' ) ); ?></td>
						<td><?php echo esc_html( (string) ( $wh['status'] ?? '' ) . ( ! empty( $wh['errorCode'] ) ? ' (' . $wh['errorCode'] . ')' : '' ) ); ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="lf_retry_webhook" />
								<input type="hidden" name="log_id" value="<?php echo esc_attr( (string) ( $wh['id'] ?? '' ) ); ?>" />
								<?php wp_nonce_field( 'lf_retry_webhook' ); ?>
								<button type="submit" class="button button-small"><?php echo esc_html( lf_admin_text( 'Reintentar', 'Retry' ) ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}
