<?php
/**
 * Local WordPress integration checks for Phase 2 site settings and menus.
 * Run with LF_WP_BOOTSTRAP pointing to a local WordPress wp-load.php file.
 */

$bootstrap = getenv( 'LF_WP_BOOTSTRAP' );
if ( ! $bootstrap || ! is_file( $bootstrap ) ) {
	fwrite( STDERR, "Set LF_WP_BOOTSTRAP to a local WordPress wp-load.php file.\n" );
	exit( 2 );
}

require $bootstrap;

$failures = array();
$checks   = 0;
$check    = function ( bool $condition, string $message ) use ( &$failures, &$checks ) {
	++$checks;
	if ( ! $condition ) {
		$failures[] = $message;
	}
};

$admin_ids = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
if ( empty( $admin_ids ) ) {
	fwrite( STDERR, "A local administrator account is required for this test.\n" );
	exit( 2 );
}

$admin_id        = (int) $admin_ids[0];
$menu_id         = 0;
$icon_attachment_id = 0;
$menu_item_ids   = array();
$option_names    = array(
	'lf_headless_site_settings',
	'lf_headless_site_settings_draft',
	'lf_headless_site_settings_revisions',
	'lf_headless_secret',
);
$option_backups  = array();
foreach ( $option_names as $option_name ) {
	$option_backups[ $option_name ] = get_option( $option_name, false );
}
$theme_mod_option = 'theme_mods_' . get_stylesheet();
$old_theme_mods   = get_option( $theme_mod_option, array() );
$old_locations    = get_nav_menu_locations();

try {
	wp_set_current_user( $admin_id );
	$defaults = lf_site_settings_defaults();
	$registered_menus = get_registered_nav_menus();
	$check( isset( $registered_menus['lf_primary_en'], $registered_menus['lf_footer_en'], $registered_menus['lf_footer_explore_en'], $registered_menus['lf_footer_legal_en'] ), 'English primary navigation and all three footer menu locations must be registered.' );
	$check( lf_site_settings_contrast_ratio( $defaults['appearance']['accent_light'], '#FFFFFF' ) >= 4.5, 'The default light accent must meet 4.5:1 contrast on white.' );
	$check( lf_site_settings_contrast_ratio( $defaults['appearance']['accent_dark'], '#0D0D0D' ) >= 4.5, 'The default dark accent must meet 4.5:1 contrast on black.' );

	$valid = $defaults;
	$valid['identity']['name']['en']       = 'Example Forum';
	$valid['identity']['contact_email']    = 'editor@example.org';
	$valid['texts']['en']['nav']['contacto'] = 'Reach us';
	$valid['appearance']['accent_light']   = '#765700';
	$errors = array();
	$clean  = lf_site_settings_sanitize( $valid, $defaults, $errors );
	$check( empty( $errors ), 'Valid identity and accessible color values should save without errors.' );
	$check( 'Example Forum' === $clean['identity']['name']['en'], 'The English site name should be saved from its individual field.' );
	$check( 'Reach us' === $clean['texts']['en']['nav']['contacto'], 'Global text overrides should be stored by locale and screen.' );
	$check( false === array_key_exists( 'private_key', $clean ), 'Unknown settings must be discarded.' );

	$invalid          = $valid;
	$invalid['appearance']['accent_light'] = '#D4A017';
	$invalid['texts']['en']['nav']['contacto'] = 'Reach {count} people';
	$errors = array();
	lf_site_settings_sanitize( $invalid, $defaults, $errors );
	$check( count( $errors ) >= 2, 'Low-contrast colors and unsupported placeholders must be rejected.' );

	if ( ! function_exists( 'submit_button' ) ) {
		require_once ABSPATH . 'wp-admin/includes/template.php';
	}
	$settings_html = '';
	ob_start();
	lf_site_settings_render_admin_page();
	$settings_html = (string) ob_get_clean();
	$check( false !== strpos( $settings_html, 'lf_site_settings[identity][contact_email]' ), 'The admin form must expose the shared email as a field.' );
	$check( false !== strpos( $settings_html, 'lf_site_settings[identity][icon_id]' ), 'The admin form must expose the site icon media field.' );
	$check( false !== strpos( $settings_html, 'role="group" aria-labelledby="lf_media_icon_id_label"' ), 'The media picker must expose its visible field name to assistive technology.' );
	$check( false === strpos( $settings_html, '<label for="lf_media_icon_id">' ), 'A hidden media ID must not be associated with an invalid label element.' );
	$check( false !== strpos( $settings_html, 'lf_site_settings[appearance][accent_light]' ), 'The admin form must expose the accessible light accent color field.' );
	$check( false !== strpos( $settings_html, 'lf_site_settings[identity][logo_alt][en]' ), 'The admin form must expose localized accessible logo text.' );
	$check( false !== strpos( $settings_html, 'lf_site_settings[texts][en][nav][contacto]' ), 'The admin form must expose the English navigation label as a field.' );
	$check( false === strpos( strtolower( $settings_html ), 'textarea id="lf_page_data"' ), 'The identity screen must not require editing page-data JSON.' );

	$menu = wp_create_nav_menu( 'LF Phase 2 EN ' . wp_generate_password( 6, false, false ) );
	if ( is_wp_error( $menu ) ) {
		throw new RuntimeException( $menu->get_error_message() );
	}
	$menu_id = (int) $menu;
	if ( function_exists( 'pll_set_term_language' ) ) {
		pll_set_term_language( $menu_id, 'en' );
	}
	$parent_id = wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'  => 'English & section',
			'menu-item-url'    => '/about',
			'menu-item-status' => 'publish',
			'menu-item-type'   => 'custom',
		)
	);
	if ( is_wp_error( $parent_id ) ) {
		throw new RuntimeException( $parent_id->get_error_message() );
	}
	$menu_item_ids[] = (int) $parent_id;
	ob_start();
	do_action( 'wp_nav_menu_item_custom_fields', (int) $parent_id );
	$menu_item_fields = (string) ob_get_clean();
	$check( false !== strpos( $menu_item_fields, 'lf_site_menu_aria_label[' . (string) $parent_id . ']' ), 'Menu items must expose an optional accessible label field.' );
	$check( false !== strpos( $menu_item_fields, 'lf_site_menu_cta[' . (string) $parent_id . ']' ), 'Menu items must expose a call-to-action toggle.' );
	update_post_meta( (int) $parent_id, '_lf_site_menu_aria_label', 'Explore our mission' );
	update_post_meta( (int) $parent_id, '_lf_site_menu_cta', '1' );
	$child_id = wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'     => 'Mission anchor',
			'menu-item-url'       => '/about#mission',
			'menu-item-parent-id' => (int) $parent_id,
			'menu-item-status'    => 'publish',
			'menu-item-type'      => 'custom',
		)
	);
	if ( is_wp_error( $child_id ) ) {
		throw new RuntimeException( $child_id->get_error_message() );
	}
	$menu_item_ids[] = (int) $child_id;
	$locations = is_array( $old_locations ) ? $old_locations : array();
	$locations['lf_primary_en'] = $menu_id;
	$locations['lf_footer_en'] = $menu_id;
	$locations['lf_footer_explore_en'] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );

	$menu_tree = lf_site_settings_get_menu( 'lf_primary_en', 'en' );
	$check( 1 === count( $menu_tree ), 'The English menu must return its published root item.' );
	$check( 'English & section' === ( $menu_tree[0]['label'] ?? '' ), 'The public menu contract must return labels as plain text for React rendering.' );
	$check( isset( $menu_tree[0]['children'][0] ), 'The English menu must preserve its nested item.' );
	$check( '/nosotros#mission' === ( $menu_tree[0]['children'][0]['href'] ?? '' ), 'Internal menu links and anchors must map to the localized frontend route.' );
	$check( 'Explore our mission' === ( $menu_tree[0]['ariaLabel'] ?? '' ), 'The public menu model must preserve an editor-provided accessible label.' );
	$check( true === ( $menu_tree[0]['cta'] ?? false ), 'The public menu model must preserve the editor-provided call-to-action setting.' );
	if ( function_exists( 'pll_get_term_language' ) ) {
		$locations['lf_primary_es'] = $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
		$check( array() === lf_site_settings_get_menu( 'lf_primary_es', 'es' ), 'An English menu must not be served as the Spanish menu.' );
	}

	$icon_source = dirname( __DIR__, 3 ) . '/public/images/logo-icon.png';
	$icon_bytes  = is_file( $icon_source ) ? file_get_contents( $icon_source ) : false;
	if ( false === $icon_bytes ) {
		throw new RuntimeException( 'The local icon fixture could not be read.' );
	}
	$icon_upload = wp_upload_bits( 'lf-phase-2-icon-' . wp_generate_password( 6, false, false ) . '.png', null, $icon_bytes );
	if ( ! empty( $icon_upload['error'] ) ) {
		throw new RuntimeException( (string) $icon_upload['error'] );
	}
	$icon_attachment_id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/png',
			'post_title'     => 'Temporary Phase 2 icon',
			'post_status'    => 'inherit',
		),
		$icon_upload['file']
	);
	if ( is_wp_error( $icon_attachment_id ) || ! $icon_attachment_id ) {
		throw new RuntimeException( 'The temporary icon attachment could not be created.' );
	}
	$icon_attachment_id = (int) $icon_attachment_id;
	$icon_settings      = lf_site_settings_get();
	$icon_settings['identity']['icon_id'] = $icon_attachment_id;
	update_option( 'lf_headless_site_settings', $icon_settings, false );

	$server = rest_get_server();
	if ( ! isset( $server->get_routes()['/lf/v1/site-settings'] ) ) {
		do_action( 'rest_api_init', $server );
	}
	$secret = lf_get_setting( 'secret' );
	if ( '' === $secret ) {
		$secret = 'phase-2-secret-' . wp_generate_password( 20, false, false );
		update_option( 'lf_headless_secret', $secret );
	}

	$public_request = new WP_REST_Request( 'GET', '/lf/v1/site-settings' );
	$public_request->set_param( 'locale', 'en' );
	$public_response = rest_do_request( $public_request );
	$public_data     = $public_response->get_data();
	$public_json     = wp_json_encode( $public_data );
	$check( 200 === $public_response->get_status(), 'The public site-settings route must be available.' );
	$check( ! is_array( $public_data ) || ! isset( $public_data['secret'], $public_data['preview_secret'], $public_data['revalidate_secret'] ), 'The public payload must not expose integration secrets.' );
	$check( false === strpos( (string) $public_json, (string) $secret ), 'The public response must not contain the integration secret value.' );
	$check( isset( $public_data['menus']['primary'][0]['children'][0] ), 'The public response must include the selected English menu tree.' );
	$footer_menus = $public_data['menus']['footer'] ?? array();
	$check( array( 'navigation', 'explore', 'legal' ) === array_column( $footer_menus, 'id' ), 'The public footer contract must preserve the three visual menu groups.' );
	$check( true === ( $footer_menus[0]['assigned'] ?? false ) && true === ( $footer_menus[1]['assigned'] ?? false ), 'Each assigned WordPress footer menu must be marked as managed.' );
	$check( 'Navigation' === ( $footer_menus[0]['heading'] ?? '' ) && 'Explore' === ( $footer_menus[1]['heading'] ?? '' ), 'Footer headings must use their localized WordPress text fields.' );
	$check( 'English & section' === ( $footer_menus[0]['items'][0]['label'] ?? '' ), 'The primary footer group must return its assigned menu tree as plain text.' );
	$check( is_string( $public_data['identity']['iconUrl'] ?? null ) && '' !== $public_data['identity']['iconUrl'], 'A WordPress media icon must be exposed to the public frontend contract.' );
	$check( 'image/png' === ( $public_data['identity']['iconMime'] ?? '' ), 'The public frontend contract must preserve the uploaded icon MIME type.' );

	$draft = $defaults;
	$draft['identity']['name']['en'] = 'Draft Brand';
	update_option( 'lf_headless_site_settings_draft', $draft, false );
	$private_request = new WP_REST_Request( 'GET', '/lf/v1/site-settings' );
	$private_request->set_param( 'locale', 'en' );
	$private_request->set_param( 'preview', '1' );
	$private_response = rest_do_request( $private_request );
	$check( $private_response->get_status() >= 400, 'Draft settings must require the server secret.' );
	$private_request->set_header( 'X-LF-Secret', $secret );
	$preview_response = rest_do_request( $private_request );
	$preview_data     = $preview_response->get_data();
	$check( 200 === $preview_response->get_status(), 'The authenticated preview route should expose draft settings.' );
	$check( 'Draft Brand' === ( $preview_data['identity']['name'] ?? '' ), 'The authenticated preview should return the saved draft.' );

	$revisions       = get_option( 'lf_headless_site_settings_revisions', array() );
	$menu_revisions  = array_values( array_filter( is_array( $revisions ) ? $revisions : array(), static fn( $revision ) => is_array( $revision ) && 'menu_assignment' === ( $revision['reason'] ?? '' ) ) );
	$has_previous_menu_snapshot = false;
	foreach ( $menu_revisions as $menu_revision ) {
		if ( ( $menu_revision['menu_locations'] ?? null ) == ( is_array( $old_locations ) ? $old_locations : array() ) ) {
			$has_previous_menu_snapshot = true;
			break;
		}
	}
	$check( ! empty( $menu_revisions ), 'Changing a menu location must record a reversible revision.' );
	$check( $has_previous_menu_snapshot, 'A menu revision must snapshot the previous location assignment.' );

	$restore_settings = $defaults;
	$restore_settings['identity']['contact_email']       = 'restored@example.org';
	$restore_settings['appearance']['accent_light']      = '#765700';
	$restore_settings['texts']['en']['nav']['contacto'] = 'Restored contact';
	$restored = lf_site_settings_restore_revision_snapshot(
		array(
			'settings'       => $restore_settings,
			'menu_locations' => is_array( $old_locations ) ? $old_locations : array(),
		)
	);
	$check( $restored, 'Restoring a revision snapshot must complete successfully.' );
	$restored_settings = lf_site_settings_get();
	$check( 'restored@example.org' === $restored_settings['identity']['contact_email'], 'Restoring a revision must recover the shared contact email.' );
	$check( '#765700' === $restored_settings['appearance']['accent_light'], 'Restoring a revision must recover the saved theme color.' );
	$check( 'Restored contact' === $restored_settings['texts']['en']['nav']['contacto'], 'Restoring a revision must recover localized global copy.' );
	$restored_locations = get_nav_menu_locations();
	$check( (int) ( $old_locations['lf_primary_en'] ?? 0 ) === (int) ( $restored_locations['lf_primary_en'] ?? 0 ), 'Restoring a revision must recover the previous English menu assignment.' );
	$check( (int) ( $old_locations['lf_footer_explore_en'] ?? 0 ) === (int) ( $restored_locations['lf_footer_explore_en'] ?? 0 ), 'Restoring a revision must recover the previous footer group assignment.' );

	fwrite( STDOUT, "PASS $checks Phase 2 WordPress checks\n" );
} catch ( Throwable $error ) {
	$failures[] = 'Unexpected test error: ' . $error->getMessage();
} finally {
	$restore_mods = is_array( $old_theme_mods ) ? $old_theme_mods : array();
	update_option( $theme_mod_option, $restore_mods, false );
	foreach ( $option_backups as $option_name => $value ) {
		if ( false === $value ) {
			delete_option( $option_name );
		} else {
			update_option( $option_name, $value, false );
		}
	}
	if ( $menu_id ) {
		wp_delete_nav_menu( $menu_id );
	}
	if ( $icon_attachment_id ) {
		wp_delete_attachment( $icon_attachment_id, true );
	}
	wp_set_current_user( $admin_id );
}

if ( ! empty( $failures ) ) {
	fwrite( STDERR, "FAIL " . count( $failures ) . " of $checks Phase 2 WordPress checks\n" );
	foreach ( $failures as $failure ) {
		fwrite( STDERR, " - $failure\n" );
	}
	exit( 1 );
}
