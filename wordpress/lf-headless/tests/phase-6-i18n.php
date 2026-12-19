<?php
/**
 * Pruebas unitarias y de integración en WordPress para la Fase 6 (Páginas dinámicas, redirecciones e idioma).
 */

$bootstrap = getenv( 'LF_WP_BOOTSTRAP' );
if ( ! $bootstrap || ! file_exists( $bootstrap ) ) {
	fwrite( STDERR, "Define LF_WP_BOOTSTRAP apuntando a wp-load.php\n" );
	exit( 1 );
}

require_once $bootstrap;

$failures    = 0;
$assertions  = 0;
$created_ids = array();
$created_menus = array();
$orig_redirects = get_option( LF_REDIRECTS_OPTION, null );
$orig_locations = get_nav_menu_locations();

function lf_p6_assert( bool $condition, string $label ): void {
	global $failures, $assertions;
	$assertions++;
	if ( ! $condition ) {
		$failures++;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
}

try {
	$_SERVER['HTTP_X_LF_SKIP_TRANSLATE'] = '1';
	// 1. Hierarchical child pages in ES and EN with distinct slugs & collision detection.
	$sfx       = strtolower( wp_generate_password( 5, false, false ) );
	$es_p_slug = 'campanas-qa-' . $sfx;
	$en_p_slug = 'qa-campaigns-' . $sfx;

	$collision = lf_i18n_detect_page_collision( 999999, 'nosotros', 'es' );
	lf_p6_assert( $collision instanceof WP_Error && 'reserved_route' === $collision->get_error_code(), 'Collision check blocks reserved top-level segment.' );

	$es_parent = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Campañas QA',
			'post_name'    => $es_p_slug,
			'post_content' => '<!-- wp:paragraph --><p>Padre ES {nombre}</p><!-- /wp:paragraph -->',
		)
	);
	$created_ids[] = $es_parent;
	pll_set_post_language( $es_parent, 'es' );

	$en_parent = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'QA Campaigns',
			'post_name'    => $en_p_slug,
			'post_content' => '<!-- wp:paragraph --><p>Parent EN {nombre}</p><!-- /wp:paragraph -->',
		)
	);
	$created_ids[] = $en_parent;
	pll_set_post_language( $en_parent, 'en' );
	pll_save_post_translations( array( 'es' => $es_parent, 'en' => $en_parent ) );

	$es_child = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_parent'  => $es_parent,
			'post_title'   => 'Reforma Fiscal QA',
			'post_name'    => 'reforma-fiscal',
			'post_content' => '<!-- wp:paragraph --><p>Contenido hijo <a data-lf-post-id="' . $es_parent . '" href="/old">ver padre</a> {count}</p><!-- /wp:paragraph -->',
		)
	);
	$created_ids[] = $es_child;
	pll_set_post_language( $es_child, 'es' );

	// 2. Duplicate structure without overwriting or needing MyMemory online.
	$dup = lf_create_or_update_translation( $es_child, false, 'duplicate' );
	$en_child = (int) ( $dup['target_id'] ?? 0 );
	if ( $en_child > 0 ) {
		$created_ids[] = $en_child;
	}
	lf_p6_assert( $en_child > 0 && 'en' === ( $dup['target_lang'] ?? '' ), 'Structure duplication creates linked EN draft.' );
	lf_p6_assert( 'draft' === get_post_status( $en_child ), 'Translated duplicate defaults to draft for review.' );
	lf_p6_assert( (int) get_post_field( 'post_parent', $en_child ) === $en_parent, 'Translated child page automatically links to translated EN parent.' );

	wp_update_post( array( 'ID' => $en_child, 'post_status' => 'publish', 'post_name' => 'tax-reform', 'post_title' => 'Tax Reform QA' ) );

	$res_es = lf_i18n_resolve_dynamic_page_request( 'es', '/' . $es_p_slug . '/reforma-fiscal', false );
	lf_p6_assert( 'page' === $res_es['kind'] && '/' . $es_p_slug . '/reforma-fiscal' === $res_es['path'], 'Hierarchical ES child page resolves cleanly.' );
	lf_p6_assert( ! empty( $res_es['translation'] ) && '/en/' . $en_p_slug . '/tax-reform' === $res_es['translation']['absolutePath'], 'ES child points to distinct EN hierarchical translation.' );
	lf_p6_assert( false !== strpos( $res_es['contentHtml'], 'href="/es/' . $es_p_slug . '"' ), 'Internal link by post ID rewrites dynamically to parent permalink.' );

	// 3. Appearance Menu resolves dynamic child page cleanly without PHP code changes.
	$menu_id = wp_create_nav_menu( 'LF QA Dynamic Menu ' . $sfx );
	$created_menus[] = $menu_id;
	pll_set_term_language( $menu_id, 'es' );
	wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-object-id' => $es_child,
			'menu-item-object'    => 'page',
			'menu-item-type'      => 'post_type',
			'menu-item-status'    => 'publish',
		)
	);
	$locs = get_nav_menu_locations();
	$locs['lf_primary_es'] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locs );
	$menu_items = lf_site_settings_get_menu( 'lf_primary_es', 'es' );
	lf_p6_assert( 1 === count( $menu_items ) && '/' . $es_p_slug . '/reforma-fiscal' === $menu_items[0]['href'], 'WP menu resolves published dynamic child page href.' );

	// 4. Rename generates single-hop redirect and rejects loops/chains.
	wp_update_post( array( 'ID' => $es_child, 'post_name' => 'reforma-fiscal-2026' ) );
	$old_res = lf_i18n_resolve_dynamic_page_request( 'es', '/' . $es_p_slug . '/reforma-fiscal', false );
	lf_p6_assert( 'redirect' === $old_res['kind'] && '/es/' . $es_p_slug . '/reforma-fiscal-2026' === $old_res['to'], 'Renaming published child page creates automatic single-hop 301 redirect.' );

	$loop_check = lf_redirects_save_rule( 'es', '/' . $es_p_slug . '/reforma-fiscal-2026', '/' . $es_p_slug . '/reforma-fiscal', 301 );
	lf_p6_assert( $loop_check instanceof WP_Error && 'redirect_cycle' === $loop_check->get_error_code(), 'Redirect cycle is rejected cleanly.' );

	// 5. Retiring EN translation removes translation from ES page and hides EN route (404).
	wp_update_post( array( 'ID' => $en_child, 'post_status' => 'draft' ) );
	$res_es_after_retire = lf_i18n_resolve_dynamic_page_request( 'es', '/' . $es_p_slug . '/reforma-fiscal-2026', false );
	$res_en_after_retire = lf_i18n_resolve_dynamic_page_request( 'en', '/' . $en_p_slug . '/tax-reform', false );
	lf_p6_assert( null === $res_es_after_retire['translation'], 'Retired/draft EN translation is hidden from ES translation alternates.' );
	lf_p6_assert( 'not_found' === $res_en_after_retire['kind'], 'Retired EN translation returns not_found (HTTP 404).' );

	// 6. Human translation protection + private CPT exclusion.
	unset( $_SERVER['HTTP_X_LF_SKIP_TRANSLATE'] );
	$_POST['post_ID'] = $en_child;
	do_action( 'save_post', $en_child, get_post( $en_child ), true );
	unset( $_POST['post_ID'] );
	lf_p6_assert( true === lf_translator_is_human_protected( $en_child ), 'Manually saved translation marks human protection flag.' );

	wp_update_post( array( 'ID' => $es_child, 'post_title' => 'Reforma Fiscal Editada' ) );
	$protected_run = lf_create_or_update_translation( $es_child, false, 'auto' );
	lf_p6_assert( ! empty( $protected_run['protected'] ) && '1' === get_post_meta( $en_child, '_lf_translation_outdated', true ), 'Source update never overwrites human translation and marks it outdated.' );

	$contact_id = wp_insert_post( array( 'post_type' => 'lf_contact', 'post_status' => 'publish', 'post_title' => 'Private QA' ) );
	$created_ids[] = $contact_id;
	$threw = false;
	try {
		lf_create_or_update_translation( $contact_id, false, 'auto' );
	} catch ( Exception $e ) {
		$threw = true;
	}
	lf_p6_assert( $threw, 'Private CPT lf_contact is strictly excluded from translator.' );

	// Token protection check on placeholders & Gutenberg comments + MyMemory offline graceful fail check.
	$protected_tokens = null;
	add_filter(
		'pre_http_request',
		static function () {
			return new WP_Error( 'http_request_failed', 'Offline test' );
		}
	);
	$offline_threw = false;
	try {
		lf_create_or_update_translation( $es_child, true, 'manual' );
	} catch ( Exception $e ) {
		$offline_threw = true;
	}
	remove_all_filters( 'pre_http_request' );
	lf_p6_assert( $offline_threw, 'Offline MyMemory raises caught exception without corrupting posts.' );

	// 7. Token preservation keeps blocks, links, shortcodes, URLs, and variables intact.
	add_filter(
		'pre_http_request',
		static function ( $pre, array $args, string $url ) {
			$parsed = wp_parse_url( $url, PHP_URL_QUERY );
			parse_str( (string) $parsed, $q );
			return array(
				'response' => array( 'code' => 200 ),
				'body'     => wp_json_encode(
					array(
						'responseStatus' => 200,
						'responseData'   => array( 'translatedText' => strtoupper( (string) ( $q['q'] ?? '' ) ) ),
					)
				),
			);
		},
		10,
		3
	);
	$sample_html = '<!-- wp:paragraph --><p>Hola {count} <a href="https://example.com/doc.pdf">doc</a> [lf-link id="' . $es_parent . '" label="ir"]</p><!-- /wp:paragraph -->';
	$tr_html     = lf_translate_html( $sample_html, 'es', 'en' );
	remove_all_filters( 'pre_http_request' );
	lf_p6_assert(
		false !== strpos( $tr_html, '<!-- wp:paragraph -->' ) &&
		false !== strpos( $tr_html, '{count}' ) &&
		false !== strpos( $tr_html, 'https://example.com/doc.pdf' ) &&
		false !== strpos( $tr_html, '[lf-link id="' . $es_parent . '" label="ir"]' ),
		'Assisted translation preserves Gutenberg blocks, placeholders, URLs, and internal link shortcodes.'
	);
} finally {
	remove_all_filters( 'pre_http_request' );
	unset( $_POST['post_ID'], $_SERVER['HTTP_X_LF_SKIP_TRANSLATE'] );
	set_theme_mod( 'nav_menu_locations', $orig_locations );
	foreach ( $created_menus as $mid ) {
		wp_delete_nav_menu( $mid );
	}
	foreach ( array_reverse( $created_ids ) as $cid ) {
		wp_delete_post( $cid, true );
	}
	if ( null === $orig_redirects ) {
		delete_option( LF_REDIRECTS_OPTION );
	} else {
		update_option( LF_REDIRECTS_OPTION, $orig_redirects, false );
	}
}

if ( $failures > 0 ) {
	fwrite( STDERR, "FAILED {$failures} of {$assertions} Phase 6 checks.\n" );
	exit( 1 );
}

echo "PASS {$assertions} Phase 6 WordPress checks.\n";
