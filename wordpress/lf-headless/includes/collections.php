<?php
defined( 'ABSPATH' ) || exit;

const LF_COLLECTION_TYPES = array( 'lf_team' => 'LfTeamMember', 'lf_service' => 'LfService', 'lf_resource' => 'LfResource' );
const LF_SHARE_CHANNELS = array( 'x' => 'X', 'whatsapp' => 'WhatsApp', 'copy' => 'URL' );

add_action( 'init', function () {
	foreach ( array_merge( array( 'post' ), array_keys( LF_COLLECTION_TYPES ) ) as $type ) {
		$fields = array( '_lf_related' => 'array' );
		if ( 'post' === $type ) {
			$fields['_lf_hide_toc'] = 'boolean';
			$fields['_lf_share']    = 'array';
		} else {
			$fields['_lf_hidden'] = 'boolean';
		}
		if ( 'lf_resource' === $type ) {
			$fields['_lf_pdf'] = 'integer';
		}
		foreach ( $fields as $name => $kind ) {
			register_post_meta( $type, $name, array( 'type' => $kind, 'single' => true, 'revisions_enabled' => true ) );
		}
	}
}, 20 );

function lf_share_channels( int $id ): array {
	return metadata_exists( 'post', $id, '_lf_share' ) ? (array) get_post_meta( $id, '_lf_share', true ) : array_keys( LF_SHARE_CHANNELS );
}

function lf_related_posts( int $id ): array {
	$ids = get_post_meta( $id, '_lf_related', true );
	if ( ! $ids ) {
		return array();
	}
	$lang = function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $id ) : '';
	$result = array();
	foreach ( (array) $ids as $other_id ) {
		$other = get_post( $other_id );
		if ( ! $other || $id === $other->ID || 'post' !== $other->post_type || 'publish' !== $other->post_status || '' !== $other->post_password ) {
			continue;
		}
		if ( $lang && pll_get_post_language( $other->ID ) !== $lang ) {
			continue;
		}
		$result[] = array( 'databaseId' => $other->ID, 'title' => $other->post_title, 'slug' => $other->post_name );
	}
	return $result;
}

add_action( 'graphql_register_types', function () {
	register_graphql_object_type( 'LfRelatedArticle', array( 'fields' => array(
		'databaseId' => array( 'type' => 'Int' ),
		'title'      => array( 'type' => 'String' ),
		'slug'       => array( 'type' => 'String' ),
	) ) );
	foreach ( array_merge( array( 'Post' ), array_values( LF_COLLECTION_TYPES ) ) as $type ) {
		register_graphql_field( $type, 'lfVisible', array(
			'type'    => 'Boolean',
			'resolve' => static fn( $p ) => '' === (string) get_post_field( 'post_password', $p->ID ) && ! get_post_meta( $p->ID, '_lf_hidden', true ),
		) );
		register_graphql_field( $type, 'lfRelated', array(
			'type'    => array( 'list_of' => 'LfRelatedArticle' ),
			'resolve' => static fn( $p ) => lf_related_posts( $p->ID ),
		) );
	}
	register_graphql_field( 'Post', 'lfShowToc', array(
		'type'    => 'Boolean',
		'resolve' => static fn( $p ) => ! get_post_meta( $p->ID, '_lf_hide_toc', true ),
	) );
	register_graphql_field( 'Post', 'lfShare', array(
		'type'    => array( 'list_of' => 'String' ),
		'resolve' => static fn( $p ) => lf_share_channels( $p->ID ),
	) );
	register_graphql_field( 'RootQuery', 'lfRssLimit', array(
		'type'    => 'Int',
		'resolve' => static fn() => max( 1, (int) get_option( 'posts_per_rss', 10 ) ),
	) );
} );

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'lf_publication', lf_admin_text( 'Publicación web', 'Web publishing' ), 'lf_render_publication',
		array_merge( array( 'post' ), array_keys( LF_COLLECTION_TYPES ) ), 'normal' );
} );

function lf_render_publication( WP_Post $post ) {
	wp_nonce_field( 'lf_publication_' . $post->ID, 'lf_publication_nonce' );
	$selected = (array) get_post_meta( $post->ID, '_lf_related', true );
	$choices  = get_posts( array(
		'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'has_password' => false,
		'suppress_filters' => false, 'post__not_in' => array( $post->ID ),
		'lang' => function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $post->ID ) : '',
	) );
	?>
	<?php if ( 'post' === $post->post_type ) : ?>
		<label><input type="checkbox" name="lf_hide_toc" value="1" <?php checked( get_post_meta( $post->ID, '_lf_hide_toc', true ) ); ?> />
			<?php echo esc_html( lf_admin_text( 'Ocultar índice', 'Hide table of contents' ) ); ?></label>
		<fieldset><legend><?php echo esc_html( lf_admin_text( 'Compartir', 'Share' ) ); ?></legend>
		<?php foreach ( LF_SHARE_CHANNELS as $key => $label ) : ?>
			<label><input type="checkbox" name="lf_share[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, lf_share_channels( $post->ID ), true ) ); ?> />
				<?php echo esc_html( $label ); ?></label>
		<?php endforeach; ?>
		</fieldset>
	<?php else : ?>
		<label><input type="checkbox" name="lf_hidden" value="1" <?php checked( get_post_meta( $post->ID, '_lf_hidden', true ) ); ?> />
			<?php echo esc_html( lf_admin_text( 'Ocultar en la web', 'Hide on website' ) ); ?></label>
		<p><label for="lf_menu_order"><?php echo esc_html( lf_admin_text( 'Orden (menor primero)', 'Order (lowest first)' ) ); ?></label>
			<input type="number" step="1" name="menu_order" id="lf_menu_order" value="<?php echo (int) $post->menu_order; ?>" /></p>
	<?php endif; ?>
	<fieldset><legend><?php echo esc_html( lf_admin_text( 'Artículos relacionados (máximo 3)', 'Related articles (up to 3)' ) ); ?></legend>
	<div style="max-height:12rem;overflow:auto">
	<?php foreach ( $choices as $choice ) : ?>
		<label><input type="checkbox" name="lf_related[]" value="<?php echo (int) $choice->ID; ?>" <?php checked( in_array( $choice->ID, $selected, true ) ); ?> />
			<?php echo esc_html( $choice->post_title ); ?></label><br />
	<?php endforeach; ?>
	</div></fieldset>
	<?php
}

add_action( 'save_post', 'lf_save_publication', 10, 2 );
function lf_save_publication( int $id, WP_Post $post ) {
	if ( ! isset( $_POST['lf_publication_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lf_publication_nonce'] ) ), 'lf_publication_' . $id )
		|| wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	if ( 'post' === $post->post_type ) {
		update_post_meta( $id, '_lf_hide_toc', isset( $_POST['lf_hide_toc'] ) );
		$share = array_filter( (array) ( $_POST['lf_share'] ?? array() ), 'is_string' );
		update_post_meta( $id, '_lf_share', array_values( array_intersect( array_keys( LF_SHARE_CHANNELS ), $share ) ) );
	} elseif ( isset( LF_COLLECTION_TYPES[ $post->post_type ] ) ) {
		update_post_meta( $id, '_lf_hidden', isset( $_POST['lf_hidden'] ) );
	} else {
		return;
	}
	$ids = wp_parse_id_list( (array) ( $_POST['lf_related'] ?? array() ) );
	update_post_meta( $id, '_lf_related', array_slice( array_values( array_diff( $ids, array( 0, $id ) ) ), 0, 3 ) );
}

function lf_pdf_attachment( int $id ): bool {
	return $id && 'attachment' === get_post_type( $id ) && 'application/pdf' === get_post_mime_type( $id ) && 'trash' !== get_post_status( $id );
}

function lf_resource_file( int $id ): array {
	$pdf = (int) get_post_meta( $id, '_lf_pdf', true );
	if ( lf_pdf_attachment( $pdf ) && wp_get_attachment_url( $pdf ) ) {
		$meta = wp_get_attachment_metadata( $pdf );
		$size = $meta['filesize'] ?? wp_filesize( get_attached_file( $pdf ) );
		return array( 'lf_file_url' => wp_get_attachment_url( $pdf ), 'lf_format' => 'PDF', 'lf_size' => $size ? size_format( $size, 1 ) : '' );
	}
	return array(
		'lf_file_url' => esc_url_raw( get_post_meta( $id, 'lf_file_url', true ), array( 'https', 'http' ) ),
		'lf_format'   => (string) get_post_meta( $id, 'lf_format', true ),
		'lf_size'     => (string) get_post_meta( $id, 'lf_size', true ),
	);
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'lf_resource' === get_current_screen()->post_type ) {
		wp_enqueue_media();
		wp_enqueue_script( 'lf-pdf', LF_HEADLESS_URL . 'assets/pdf.js', array( 'media-editor' ), LF_HEADLESS_VERSION, true );
	}
} );

function lf_render_pdf_picker( WP_Post $post ) {
	$pdf = (int) get_post_meta( $post->ID, '_lf_pdf', true );
	?>
	<input type="hidden" name="lf_pdf" id="lf_pdf" value="<?php echo (int) $pdf; ?>" />
	<button type="button" class="button" id="lf_choose_pdf"><?php echo esc_html( lf_admin_text( 'Elegir o reemplazar PDF', 'Choose or replace PDF' ) ); ?></button>
	<button type="button" class="button" id="lf_remove_pdf"><?php echo esc_html( lf_admin_text( 'Usar enlace externo', 'Use external link' ) ); ?></button>
	<p role="status" id="lf_pdf_name"><?php echo esc_html( $pdf ? wp_basename( (string) wp_get_attachment_url( $pdf ) ) . ' ' . lf_resource_file( $post->ID )['lf_size'] : '' ); ?></p>
	<p><?php echo esc_html( lf_admin_text( 'El PDF calcula el formato y peso automáticamente. Los campos siguientes se conservan para enlaces externos.', 'The PDF supplies its format and size. The following fields apply to external links.' ) ); ?></p>
	<?php
}
