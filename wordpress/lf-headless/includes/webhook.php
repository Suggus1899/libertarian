<?php
/**
 * Webhook de revalidación hacia Next.js cuando cambia contenido publicado.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lf_send_revalidate_webhook( WP_Post $post ) {
	$watched = array( 'post', 'page', 'lf_service', 'lf_team', 'lf_resource' );
	if ( ! in_array( $post->post_type, $watched, true ) ) {
		return;
	}
	if ( ! empty( $_SERVER['HTTP_X_LF_SKIP_WEBHOOK'] ) ) {
		return;
	}

	$frontend = rtrim( lf_get_setting( 'frontend_url' ), '/' );
	$secret   = lf_get_setting( 'revalidate_secret' );
	if ( '' === $frontend || '' === $secret ) {
		return;
	}

	$locale = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post->ID, 'slug' ) : 'es';

	wp_remote_post(
		$frontend . '/api/revalidate',
		array(
			'blocking' => false,
			'timeout'  => 3,
			'headers'  => array(
				'Content-Type'          => 'application/json',
				'X-LF-Revalidate-Token' => $secret,
			),
			'body'     => wp_json_encode(
				array(
					'id'       => $post->ID,
					'postType' => $post->post_type,
					'slug'     => $post->post_name,
					'locale'   => $locale ?: 'es',
					'pageKey'  => 'page' === $post->post_type ? (string) get_post_meta( $post->ID, 'lf_page_key', true ) : '',
				)
			),
		)
	);
}

add_action(
	'transition_post_status',
	function ( string $new_status, string $old_status, WP_Post $post ) {
		if ( wp_is_post_revision( $post->ID ) || wp_is_post_autosave( $post->ID ) ) {
			return;
		}
		if ( 'publish' === $new_status || 'publish' === $old_status ) {
			lf_send_revalidate_webhook( $post );
		}
	},
	30,
	3
);

add_action(
	'before_delete_post',
	function ( int $post_id ) {
		$post = get_post( $post_id );
		if ( $post && 'publish' === $post->post_status ) {
			lf_send_revalidate_webhook( $post );
		}
	}
);

/**
 * Redirige el botón "Vista previa" de Gutenberg hacia Next.js Draft Mode.
 */
add_filter(
	'preview_post_link',
	function ( string $preview_link, WP_Post $post ) {
		if ( 'post' !== $post->post_type ) {
			return $preview_link;
		}
		$frontend       = rtrim( lf_get_setting( 'frontend_url' ), '/' );
		$preview_secret = lf_get_setting( 'preview_secret' );
		if ( '' === $frontend || '' === $preview_secret ) {
			return $preview_link;
		}
		$locale = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post->ID, 'slug' ) : 'es';
		$args   = array(
			'secret' => $preview_secret,
			'id'     => $post->ID,
			'locale' => $locale ?: 'es',
		);
		if ( '' !== $post->post_name ) {
			$args['slug'] = $post->post_name;
		}
		return add_query_arg( $args, $frontend . '/api/preview' );
	},
	10,
	2
);
