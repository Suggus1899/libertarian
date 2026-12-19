<?php
/**
 * Local WordPress integration checks for the visual page editor.
 * Run with LF_WP_BOOTSTRAP pointing to a local WordPress wp-load.php file.
 */

$bootstrap = getenv( 'LF_WP_BOOTSTRAP' );
if ( ! $bootstrap || ! is_file( $bootstrap ) ) {
	fwrite( STDERR, "Set LF_WP_BOOTSTRAP to a local WordPress wp-load.php file.\n" );
	exit( 2 );
}

require $bootstrap;
if ( 'cli' !== PHP_SAPI || 'libertarian-cms.local' !== wp_parse_url( get_option( 'siteurl' ), PHP_URL_HOST ) ) {
	exit( 2 );
}

$failures = array();
$checks   = 0;
$check    = function ( bool $condition, string $message ) use ( &$failures, &$checks ) {
	++$checks;
	if ( ! $condition ) {
		$failures[] = $message;
	}
};

$check(
	WP_Block_Type_Registry::get_instance()->is_registered( 'lf/page-section' ),
	'The reusable LF page section block must be registered.'
);

$patterns     = WP_Block_Patterns_Registry::get_instance()->get_all_registered();
$pattern_names = array_values(
	array_filter(
		array_map(
			static fn( $pattern ) => is_array( $pattern ) ? (string) ( $pattern['name'] ?? '' ) : '',
			$patterns
		),
		static fn( $name ) => str_starts_with( $name, 'lf-pages/' )
	)
);
$check( 22 === count( $pattern_names ), 'All eleven page patterns must be registered in Spanish and English.' );
foreach ( $pattern_names as $name ) {
	$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $name );
	$copy = new WP_Post( (object) array( 'post_type' => 'page', 'post_content' => $pattern['content'] ) );
	$html = wp_kses_post( apply_filters( 'the_content', $copy->post_content ) );
	$check( 2 === substr_count( $html, 'wp-block-lf-page-section' ) && 1 === substr_count( $html, '<h1' ), $name . ' must render both sections with one main heading.' );
	$check( str_contains( $html, str_ends_with( $name, '-en' ) ? 'href="/en/' : 'href="/es/' ), $name . ' must link to the localized frontend.' );
}
$check( array( 7, 8 ) === lf_sanitize_page_data_value( array( '7', '8', '7' ), 'featuredIds' ), 'Selected IDs must be unique integers.' );
$check( is_wp_error( lf_sanitize_page_data_value( array( '-5' ), 'featuredIds' ) ), 'Invalid highlight IDs must fail validation.' );

$page_ids = get_posts(
	array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'meta_key'       => 'lf_page_key',
		'meta_value'     => 'donar',
		'fields'         => 'ids',
	)
);
$check( ! empty( $page_ids ), 'The local copy must include a published donation page for the editor check.' );

$admin_ids = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
$check( ! empty( $admin_ids ), 'A local administrator account is required to render the editor fields.' );

$donation_html = '';
if ( ! empty( $page_ids ) && ! empty( $admin_ids ) ) {
	wp_set_current_user( (int) $admin_ids[0] );
	$donation_page = get_post( (int) $page_ids[0] );
	ob_start();
	lf_render_page_metabox( $donation_page );
	$donation_html = (string) ob_get_clean();

	$donation_data = json_decode( (string) get_post_meta( $donation_page->ID, 'lf_page_data', true ), true );
	$methods        = $donation_data['donatePage']['methods'] ?? array();
	$check( is_array( $methods ) && ! empty( $methods ), 'The donation page must expose its saved methods as a repeatable list.' );
	$check( false !== strpos( $donation_html, 'name="lf_page_fields[donatePage][methods]"' ), 'The page editor must preserve case-sensitive contract names when submitting fields.' );
	$check( false === strpos( $donation_html, 'name="lf_page_fields[donatepage]' ), 'The page editor must not lowercase case-sensitive contract names.' );
	$check( false !== strpos( $donation_html, 'name="lf_page_fields[donatePage][methods][0][url]"' ), 'Existing donation methods must expose an editable destination field.' );
	$check( false !== strpos( $donation_html, 'name="lf_page_fields[donatePage][methods][__INDEX__][url]"' ), 'New donation methods must include an editable destination field.' );
	$check( false !== strpos( $donation_html, 'type="url" inputmode="url" name="lf_page_fields[donatePage][methods][0][url]"' ), 'Donation destinations must use a URL-specific editor control.' );
	$check( false !== strpos( $donation_html, 'data-lf-repeater-add' ), 'The donation methods editor must expose its add control.' );
	$check( false !== strpos( $donation_html, 'data-lf-repeater-duplicate' ), 'Repeatable items must expose a duplicate control.' );
	$check( false !== strpos( $donation_html, 'data-lf-repeater-up' ), 'Repeatable items must expose a move-up control.' );
	$check( false !== strpos( $donation_html, 'data-lf-repeater-remove' ), 'Repeatable items must expose a remove control.' );
	$check( false === strpos( strtolower( $donation_html ), 'textarea id="lf_page_data"' ), 'The page editor must not expose a JSON textarea.' );
	$round_trip = lf_sanitize_page_data_json( wp_json_encode( array( 'donatePage' => $donation_data['donatePage'] ) ), 'donar' );
	$check( ! is_wp_error( $round_trip ), 'Case-preserved donation fields must pass the existing page-data contract.' );
}

$service_page_ids = get_posts(
	array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'meta_key'       => 'lf_page_key',
		'meta_value'     => 'servicios',
		'fields'         => 'ids',
	)
);
$essays_page_ids = get_posts(
	array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'meta_key'       => 'lf_page_key',
		'meta_value'     => 'ensayos',
		'fields'         => 'ids',
	)
);
$check( ! empty( $service_page_ids ) && ! empty( $essays_page_ids ), 'Local service and essay pages must be available for featured-count controls.' );
if ( ! empty( $service_page_ids ) && ! empty( $essays_page_ids ) && ! empty( $admin_ids ) ) {
	wp_set_current_user( (int) $admin_ids[0] );
	ob_start();
	lf_render_page_metabox( get_post( (int) $service_page_ids[0] ) );
	$service_editor_html = (string) ob_get_clean();
	ob_start();
	lf_render_page_metabox( get_post( (int) $essays_page_ids[0] ) );
	$essays_editor_html = (string) ob_get_clean();
	$check( false !== strpos( $service_editor_html, 'type="number" min="1" max="12" step="1" name="lf_page_fields[servicesHeader][featuredCount]"' ), 'The service-feature count must have a bounded numeric control.' );
	$check( false !== strpos( $essays_editor_html, 'type="number" min="1" max="12" step="1" name="lf_page_fields[essaysSection][featuredCount]"' ), 'The essay-feature count must have a bounded numeric control.' );
}

$valid_featured_count = lf_sanitize_page_data_json( '{"servicesHeader":{"featuredCount":"5"}}', 'servicios' );
$check( ! is_wp_error( $valid_featured_count ) && 5 === (int) ( json_decode( (string) $valid_featured_count, true )['servicesHeader']['featuredCount'] ?? 0 ), 'A valid featured count must be saved as an integer.' );
$invalid_featured_count = lf_sanitize_page_data_json( '{"servicesHeader":{"featuredCount":13}}', 'servicios' );
$check( is_wp_error( $invalid_featured_count ), 'Featured counts above the supported maximum must be rejected.' );

$linked_method = lf_sanitize_page_data_json(
	wp_json_encode( array( 'donatePage' => array( 'methods' => array( array( 'name' => 'Support', 'description' => 'Contribute online', 'url' => 'https://donate.example.org/' ) ) ) ) ),
	'donar'
);
$check( ! is_wp_error( $linked_method ), 'A donation method with a secure destination must pass the page-data sanitizer.' );
if ( ! is_wp_error( $linked_method ) ) {
	$linked_data = json_decode( $linked_method, true );
	$check( 'https://donate.example.org/' === ( $linked_data['donatePage']['methods'][0]['url'] ?? '' ), 'The page-data sanitizer must preserve an allowed donation destination.' );
}
$unsafe_method = lf_sanitize_page_data_json(
	wp_json_encode( array( 'donatePage' => array( 'methods' => array( array( 'name' => 'Unsafe', 'description' => 'Invalid destination', 'url' => 'javascript:alert(1)' ) ) ) ) ),
	'donar'
);
$check( is_wp_error( $unsafe_method ), 'Unsafe donation destinations must be rejected.' );

$saved_page_id = 0;
$original_post  = $_POST;
try {
	$saved_page_id = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'draft',
			'post_title'  => 'LF Headless Phase 3 field-save test',
		),
		true
	);
	$check( ! is_wp_error( $saved_page_id ), 'A temporary draft can be created for a real save-handler integration check.' );
	if ( ! is_wp_error( $saved_page_id ) && ! empty( $admin_ids ) ) {
		update_post_meta( $saved_page_id, 'lf_page_key', 'donar' );
		wp_set_current_user( (int) $admin_ids[0] );
		$_POST = array(
			'lf_meta_nonce'  => wp_create_nonce( 'lf_save_meta' ),
			'lf_page_fields' => array(
				'donatePage' => array(
					'methods' => array(
						array(
							'name'        => 'Online support',
							'description' => 'Secure online contribution',
							'url'         => 'https://donate.example.org/',
						),
					),
				),
			),
		);
		do_action( 'save_post', $saved_page_id, get_post( $saved_page_id ), true );
		$saved_data = json_decode( (string) get_post_meta( $saved_page_id, 'lf_page_data', true ), true );
		$check( 'https://donate.example.org/' === ( $saved_data['donatePage']['methods'][0]['url'] ?? '' ), 'The admin save handler must persist an editor-entered donation destination.' );
		$check( 1 === (int) get_post_meta( $saved_page_id, 'lf_page_data_version', true ), 'The admin save handler must stamp the current page-data contract version.' );
		$revision_id = wp_save_post_revision( $saved_page_id );
		$check( $revision_id && ! is_wp_error( $revision_id ), 'WordPress must create a revision for the editable page data.' );
		update_post_meta( $saved_page_id, 'lf_page_data', wp_json_encode( array( 'donatePage' => array( 'methods' => array( array( 'name' => 'Changed', 'description' => 'Changed destination', 'url' => 'https://changed.example.org/' ) ) ) ) ) );
		$restored = $revision_id && ! is_wp_error( $revision_id ) ? wp_restore_post_revision( (int) $revision_id ) : false;
		$restored_data = json_decode( (string) get_post_meta( $saved_page_id, 'lf_page_data', true ), true );
		$check( $restored && 'https://donate.example.org/' === ( $restored_data['donatePage']['methods'][0]['url'] ?? '' ), 'Restoring a WordPress revision must recover the previous donation method.' );
		update_post_meta( $saved_page_id, 'lf_page_key', 'home' );
		$_POST = array(
			'lf_meta_nonce'  => wp_create_nonce( 'lf_save_meta' ),
			'lf_page_fields' => array(
				'hero' => array(
					'h1'    => 'Editable home headline',
					'stats' => array( 'ideas' => array( 'label' => '27', 'desc' => 'New reports' ) ),
				),
			),
		);
		do_action( 'save_post', $saved_page_id, get_post( $saved_page_id ), true );
		$home_data = json_decode( (string) get_post_meta( $saved_page_id, 'lf_page_data', true ), true );
		$check( 'Editable home headline' === ( $home_data['hero']['h1'] ?? '' ), 'The visual home-page field must persist a changed headline.' );
		$check( '27' === (string) ( $home_data['hero']['stats']['ideas']['label'] ?? '' ), 'The home-page field must persist an updated figure.' );
		$_POST = array();
		$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( 'lf-pages/home-es' );
		$layout = wp_update_post( wp_slash( array( 'ID' => $saved_page_id, 'post_content' => $pattern['content'] ) ), true );
		$check( ! is_wp_error( $layout ) && has_block( 'lf/page-section', $saved_page_id ), 'A draft must preserve Gutenberg sections after saving.' );
		$check( $home_data === json_decode( get_post_meta( $saved_page_id, 'lf_page_data', true ), true ), 'Applying a pattern must preserve the original structured fields.' );
		update_post_meta( $saved_page_id, 'lf_page_key', 'nosotros' );
		$order = array( 'network', 'advice', 'debate', 'research' );
		$_POST = array( 'lf_meta_nonce' => wp_create_nonce( 'lf_save_meta' ), 'lf_page_fields' => array( 'aboutPage' => array( 'valueOrder' => $order ) ) );
		do_action( 'save_post', $saved_page_id, get_post( $saved_page_id ), true );
		$about = json_decode( get_post_meta( $saved_page_id, 'lf_page_data', true ), true );
		$check( $order === ( $about['aboutPage']['valueOrder'] ?? null ), 'Values must retain their selected order.' );
		$_POST['lf_page_fields']['aboutPage']['valueOrder'] = '';
		do_action( 'save_post', $saved_page_id, get_post( $saved_page_id ), true );
		$about = json_decode( get_post_meta( $saved_page_id, 'lf_page_data', true ), true );
		$check( array() === ( $about['aboutPage']['valueOrder'] ?? null ), 'Removing the final row must persist an empty list.' );
	}
} catch ( Throwable $error ) {
	$check( false, 'The temporary admin save-handler check failed: ' . $error->getMessage() );
} finally {
	$_POST = $original_post;
	if ( $saved_page_id && ! is_wp_error( $saved_page_id ) && get_post( $saved_page_id ) ) {
		$test_revisions = get_children( array( 'post_parent' => $saved_page_id, 'post_type' => 'revision', 'post_status' => 'any', 'numberposts' => -1 ) );
		foreach ( $test_revisions as $test_revision ) {
			wp_delete_post( $test_revision->ID, true );
		}
		wp_delete_post( $saved_page_id, true );
	}
}

$check( 'donatePage' === lf_page_data_field_name_key( 'donatePage' ), 'Field-name sanitization must preserve camel-case contract keys.' );

$sanitized = lf_sanitize_page_data_json(
	'{"hero":{"h1":"Freedom <em>for everyone</em><script>alert(1)</script>"}}',
	'home'
);
$check( ! is_wp_error( $sanitized ), 'Valid rich text in page data must pass the sanitizer.' );
if ( ! is_wp_error( $sanitized ) ) {
	$clean_data = json_decode( $sanitized, true );
	$clean_h1   = (string) ( $clean_data['hero']['h1'] ?? '' );
	$check( false !== strpos( $clean_h1, '<em>for everyone</em>' ), 'Allowed rich text formatting must be preserved.' );
	$check( false === stripos( $clean_h1, '<script' ), 'Script elements must be removed from rich text.' );
}

$unsafe_html = wp_kses_post( '<section><p>Safe copy</p><script>bad()</script></section>' );
$check( false === stripos( $unsafe_html, '<script' ), 'Rendered section content must be sanitized before delivery.' );

$field_errors = array();
$bad_url      = lf_sanitize_page_data_json(
	wp_json_encode( array( 'donatePage' => array( 'methods' => array( array( 'name' => 'Bad', 'description' => 'Unsafe', 'url' => 'javascript:alert(1)' ) ) ) ) ),
	'donar',
	$field_errors
);
$check( is_wp_error( $bad_url ) && isset( $field_errors['lf_page_fields[donatePage][methods][0][url]'] ), 'Invalid nested fields must report per-field error keys.' );

$internal_url = lf_sanitize_page_data_json(
	wp_json_encode( array( 'donatePage' => array( 'methods' => array( array( 'name' => 'Internal', 'description' => 'Contact page', 'url' => '/es/contacto' ) ) ) ) ),
	'donar'
);
$check( ! is_wp_error( $internal_url ), 'Internal localized root paths must pass URL validation.' );

if ( ! empty( $page_ids ) && ! empty( $admin_ids ) ) {
	wp_set_current_user( (int) $admin_ids[0] );
	set_transient(
		lf_page_meta_notice_key(),
		array(
			'post_id'      => (int) $page_ids[0],
			'field'        => 'lf_page_data',
			'message'      => 'Field error test',
			'field_errors' => array( 'lf_page_fields[donatePage][methods][0][url]' => 'Invalid URL' ),
		),
		30
	);
	ob_start();
	lf_render_page_metabox( get_post( (int) $page_ids[0] ) );
	$err_html = (string) ob_get_clean();
	$check( false !== strpos( $err_html, 'class="lf-field-error" role="alert"' ) && false !== strpos( $err_html, 'aria-invalid="true"' ), 'Per-field validation errors must render inline next to the invalid field.' );
	$check( false !== strpos( $err_html, 'data-lf-internal-target' ) && false !== strpos( $err_html, 'data-lf-media-pick' ), 'URL fields must expose internal destination and media library controls.' );
}

$check( array( 'core/html' ) === lf_detect_unsupported_page_blocks( '<!-- wp:html --><div>x</div><!-- /wp:html -->' ), 'Unsupported blocks must be detected before publishing.' );

$conv_all_ok = true;
$all_keys    = array_keys( lf_page_data_sections() );
foreach ( $all_keys as $k ) {
	$existing = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'meta_key'       => 'lf_page_key',
			'meta_value'     => $k,
		)
	);
	if ( empty( $existing ) ) {
		continue;
	}
	$p          = clone $existing[0];
	$p->post_content = '<!-- wp:paragraph --><p>Adjacent preserved block</p><!-- /wp:paragraph -->';
	$converted  = lf_convert_page_data_to_blocks( $p, true );
	if ( is_wp_error( $converted ) || ! str_contains( (string) $converted, 'lf/page-section' ) || ! str_contains( (string) $converted, 'Adjacent preserved block' ) ) {
		$conv_all_ok = false;
	}
}
$check( $conv_all_ok, 'All 11 page keys must convert lf_page_data to lf/page-section blocks while preserving adjacent blocks.' );

if ( ! empty( $failures ) ) {
	fwrite( STDERR, 'FAIL ' . count( $failures ) . ' of ' . $checks . " Phase 3 WordPress checks\n" );
	foreach ( $failures as $failure ) {
		fwrite( STDERR, ' - ' . $failure . "\n" );
	}
	exit( 1 );
}

fwrite( STDOUT, "PASS $checks Phase 3 WordPress checks\n" );
