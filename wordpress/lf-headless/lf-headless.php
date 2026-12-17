<?php
/**
 * Plugin Name: LF Headless CMS
 * Description: Backend headless para Libertarian Forum: taxonomía article_type, páginas institucionales, bloque Callout, formularios, contador de vistas, auto-traducción Polylang y webhook de revalidación para Next.js.
 * Version: 1.0.0
 * Author: Libertarian Forum
 * Text Domain: lf-headless
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LF_HEADLESS_VERSION', '1.0.0' );
define( 'LF_HEADLESS_PATH', plugin_dir_path( __FILE__ ) );
define( 'LF_HEADLESS_URL', plugin_dir_url( __FILE__ ) );

require_once LF_HEADLESS_PATH . 'includes/post-types.php';
require_once LF_HEADLESS_PATH . 'includes/rest-api.php';
require_once LF_HEADLESS_PATH . 'includes/translator.php';
require_once LF_HEADLESS_PATH . 'includes/webhook.php';

/**
 * Lee un ajuste desde constante de wp-config.php o desde wp_options.
 */
function lf_get_setting( string $key, string $default = '' ): string {
	$const_map = array(
		'secret'            => 'LF_HEADLESS_SECRET',
		'frontend_url'      => 'LF_FRONTEND_URL',
		'revalidate_secret' => 'LF_REVALIDATE_SECRET',
		'preview_secret'    => 'LF_PREVIEW_SECRET',
		'mymemory_key'      => 'LF_MYMEMORY_KEY',
		'auto_translate'    => 'LF_AUTO_TRANSLATE',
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
		register_setting( 'lf_headless_group', 'lf_headless_secret', 'sanitize_text_field' );
		register_setting( 'lf_headless_group', 'lf_headless_revalidate_secret', 'sanitize_text_field' );
		register_setting( 'lf_headless_group', 'lf_headless_preview_secret', 'sanitize_text_field' );
		register_setting( 'lf_headless_group', 'lf_headless_mymemory_key', 'sanitize_text_field' );
		register_setting(
			'lf_headless_group',
			'lf_headless_auto_translate',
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
		<h1>LF Headless CMS</h1>
		<p>Configuración de integración entre WordPress y el frontend Next.js.</p>

		<div class="notice notice-info inline" style="padding:10px 14px;margin:12px 0;">
			<strong>Estado del entorno:</strong>
			WPGraphQL: <?php echo $has_graphql ? '<span style="color:green">Activo</span>' : '<span style="color:#b91c1c">No activo</span>'; ?> ·
			Polylang: <?php echo $has_polylang ? '<span style="color:green">Activo (' . esc_html( implode( ', ', $langs ) ) . ')</span>' : '<span style="color:#b91c1c">No activo</span>'; ?> ·
			Endpoint salud: <code><?php echo esc_html( rest_url( 'lf/v1/health' ) ); ?></code>
		</div>

		<form method="post" action="options.php">
			<?php settings_fields( 'lf_headless_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="lf_frontend_url">Frontend URL (Next.js)</label></th>
					<td>
						<input name="lf_headless_frontend_url" id="lf_frontend_url" type="url" class="regular-text" value="<?php echo esc_attr( lf_get_setting( 'frontend_url', 'http://localhost:3000' ) ); ?>" />
						<p class="description">Usada para enviar el webhook de revalidación (ej. <code>http://localhost:3000</code>).</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lf_secret">API Secret (<code>X-LF-Secret</code>)</label></th>
					<td>
						<input name="lf_headless_secret" id="lf_secret" type="text" class="regular-text code" value="<?php echo esc_attr( lf_get_setting( 'secret' ) ); ?>" />
						<p class="description">Debe coincidir con <code>WP_API_SECRET</code> en el <code>.env.local</code> de Next.js.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lf_rev_secret">Revalidate Secret</label></th>
					<td>
						<input name="lf_headless_revalidate_secret" id="lf_rev_secret" type="text" class="regular-text code" value="<?php echo esc_attr( lf_get_setting( 'revalidate_secret' ) ); ?>" />
						<p class="description">Debe coincidir con <code>WP_REVALIDATE_SECRET</code> en Next.js.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lf_preview_secret">Preview Secret (Draft Mode)</label></th>
					<td>
						<input name="lf_headless_preview_secret" id="lf_preview_secret" type="text" class="regular-text code" value="<?php echo esc_attr( lf_get_setting( 'preview_secret' ) ); ?>" />
						<p class="description">Debe coincidir con <code>WP_PREVIEW_SECRET</code> en Next.js para usar Vista Previa.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Auto-traducción ES ↔ EN</th>
					<td>
						<label>
							<input name="lf_headless_auto_translate" type="checkbox" value="1" <?php checked( lf_get_setting( 'auto_translate', '1' ), '1' ); ?> />
							Traducir automáticamente entradas al publicar cuando falte su par en Polylang
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lf_mymemory_key">MyMemory API Key (opcional)</label></th>
					<td>
						<input name="lf_headless_mymemory_key" id="lf_mymemory_key" type="text" class="regular-text code" value="<?php echo esc_attr( lf_get_setting( 'mymemory_key' ) ); ?>" />
						<p class="description">Opcional: sube el límite diario gratuito de MyMemory de ~1K a 10K palabras/día.</p>
					</td>
				</tr>
			</table>
			<?php submit_button( 'Guardar configuración' ); ?>
		</form>
	</div>
	<?php
}
