<?php
/**
 * Auto-traducción ES <-> EN vía MyMemory preservando bloques Gutenberg y HTML,
 * vinculando la traducción en Polylang.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LF_MYMEMORY_ENDPOINT', 'https://api.mymemory.translated.net/get' );
define( 'LF_TRANSLATE_CHUNK', 480 );

function lf_call_mymemory( string $text, string $langpair ): string {
	$args = array(
		'q'        => $text,
		'langpair' => $langpair,
	);
	$key  = lf_get_setting( 'mymemory_key' );
	if ( '' !== $key ) {
		$args['key'] = $key;
	}

	$url = add_query_arg( $args, LF_MYMEMORY_ENDPOINT );
	$res = wp_remote_get( $url, array( 'timeout' => 15 ) );

	if ( is_wp_error( $res ) ) {
		throw new Exception( $res->get_error_message() );
	}
	if ( 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		throw new Exception( 'MyMemory HTTP ' . wp_remote_retrieve_response_code( $res ) );
	}

	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( ! isset( $body['responseStatus'] ) || 200 !== (int) $body['responseStatus'] ) {
		throw new Exception( 'MyMemory status ' . ( $body['responseStatus'] ?? 'unknown' ) );
	}

	return (string) ( $body['responseData']['translatedText'] ?? $text );
}

function lf_translate_chunked( string $text, string $source, string $target ): string {
	if ( $source === $target || '' === trim( $text ) ) {
		return $text;
	}

	$langpair = $source . '|' . $target;
	if ( mb_strlen( $text ) <= LF_TRANSLATE_CHUNK ) {
		return lf_call_mymemory( $text, $langpair );
	}

	preg_match_all( '/[^.!?\n]+[.!?\n]*/u', $text, $matches );
	$sentences = ! empty( $matches[0] ) ? $matches[0] : array( $text );

	$batches = array();
	$current = '';
	foreach ( $sentences as $sentence ) {
		if ( '' !== $current && mb_strlen( $current . $sentence ) > LF_TRANSLATE_CHUNK ) {
			$batches[] = $current;
			$current   = $sentence;
		} else {
			$current .= $sentence;
		}
	}
	if ( '' !== $current ) {
		$batches[] = $current;
	}

	$parts = array();
	foreach ( $batches as $idx => $batch ) {
		$parts[] = lf_call_mymemory( $batch, $langpair );
		if ( count( $batches ) > 1 && $idx < count( $batches ) - 1 ) {
			usleep( 200000 );
		}
	}

	return implode( ' ', $parts );
}

function lf_translate_html( string $html, string $source, string $target ): string {
	if ( $source === $target || '' === trim( $html ) ) {
		return $html;
	}

	$tokens = array();
	// Protege comentarios de bloques Gutenberg (<!-- wp:... -->) y etiquetas HTML (<...>).
	$stripped = preg_replace_callback(
		'/<!--[\s\S]*?-->|<[^>]+>/',
		function ( $m ) use ( &$tokens ) {
			$idx      = count( $tokens );
			$tokens[] = $m[0];
			return '[' . $idx . ']';
		},
		$html
	);

	$translated = lf_translate_chunked( (string) $stripped, $source, $target );

	return (string) preg_replace_callback(
		'/\[(\d+)\]/',
		function ( $m ) use ( $tokens ) {
			$idx = (int) $m[1];
			return $tokens[ $idx ] ?? '';
		},
		$translated
	);
}

/**
 * Crea o actualiza la traducción de una entrada en Polylang.
 *
 * @return array{target_id:int,target_lang:string}
 */
function lf_create_or_update_translation( int $post_id, bool $force_update = false ): array {
	static $translating = false;

	if ( $translating ) {
		return array( 'target_id' => 0, 'target_lang' => '' );
	}
	if ( ! function_exists( 'pll_get_post_language' ) || ! function_exists( 'pll_save_post_translations' ) ) {
		throw new Exception( 'Polylang no está activo.' );
	}

	$source = get_post( $post_id );
	if ( ! $source || 'post' !== $source->post_type ) {
		throw new Exception( 'Solo se traducen entradas estándar.' );
	}

	$source_lang = (string) pll_get_post_language( $post_id, 'slug' );
	if ( ! in_array( $source_lang, array( 'es', 'en' ), true ) ) {
		$source_lang = 'es';
	}
	$target_lang = 'es' === $source_lang ? 'en' : 'es';

	$existing_target = (int) pll_get_post( $post_id, $target_lang );
	if ( $existing_target > 0 && ! $force_update ) {
		return array( 'target_id' => $existing_target, 'target_lang' => $target_lang );
	}

	$title       = lf_translate_chunked( $source->post_title, $source_lang, $target_lang );
	$excerpt     = lf_translate_chunked( $source->post_excerpt, $source_lang, $target_lang );
	$content     = lf_translate_html( $source->post_content, $source_lang, $target_lang );
	$custom_auth = (string) get_post_meta( $post_id, 'custom_author', true );

	$translating = true;
	try {
		$postarr = array(
			'post_type'    => 'post',
			'post_status'  => $source->post_status,
			'post_title'   => $title,
			'post_excerpt' => $excerpt,
			'post_content' => $content,
			'post_author'  => $source->post_author,
			'post_name'    => $source->post_name,
		);

		if ( $existing_target > 0 ) {
			$postarr['ID'] = $existing_target;
			$target_id     = wp_update_post( $postarr, true );
		} else {
			$target_id = wp_insert_post( $postarr, true );
		}

		if ( is_wp_error( $target_id ) ) {
			throw new Exception( $target_id->get_error_message() );
		}

		pll_set_post_language( (int) $target_id, $target_lang );
		pll_save_post_translations(
			array(
				$source_lang => $post_id,
				$target_lang => (int) $target_id,
			)
		);

		if ( '' !== $custom_auth ) {
			update_post_meta( (int) $target_id, 'custom_author', $custom_auth );
		}

		$thumb_id = get_post_thumbnail_id( $post_id );
		if ( $thumb_id ) {
			set_post_thumbnail( (int) $target_id, $thumb_id );
		}

		// Copia article_type y categorías traducidas si existen en Polylang.
		$types = wp_get_post_terms( $post_id, 'article_type', array( 'fields' => 'slugs' ) );
		if ( ! is_wp_error( $types ) && ! empty( $types ) ) {
			wp_set_object_terms( (int) $target_id, $types, 'article_type' );
		}

		$cats        = wp_get_post_terms( $post_id, 'category', array( 'fields' => 'ids' ) );
		$target_cats = array();
		if ( ! is_wp_error( $cats ) ) {
			foreach ( $cats as $cid ) {
				$t_cid = function_exists( 'pll_get_term' ) ? (int) pll_get_term( (int) $cid, $target_lang ) : 0;
				if ( $t_cid > 0 ) {
					$target_cats[] = $t_cid;
				}
			}
		}
		if ( ! empty( $target_cats ) ) {
			wp_set_object_terms( (int) $target_id, $target_cats, 'category' );
		}

		return array(
			'target_id'   => (int) $target_id,
			'target_lang' => $target_lang,
		);
	} finally {
		$translating = false;
	}
}

/**
 * Auto-traduce al publicar una entrada si aún no tiene traducción.
 */
add_action(
	'transition_post_status',
	function ( string $new_status, string $old_status, WP_Post $post ) {
		if ( 'publish' !== $new_status || 'post' !== $post->post_type ) {
			return;
		}
		if ( '1' !== lf_get_setting( 'auto_translate', '1' ) ) {
			return;
		}
		if ( ! empty( $_SERVER['HTTP_X_LF_SKIP_TRANSLATE'] ) ) {
			return;
		}
		if ( wp_is_post_revision( $post->ID ) || wp_is_post_autosave( $post->ID ) ) {
			return;
		}

		try {
			lf_create_or_update_translation( $post->ID, false );
		} catch ( Exception $e ) {
			error_log( '[lf-headless] Auto-translate error for post ' . $post->ID . ': ' . $e->getMessage() );
		}
	},
	25,
	3
);

/**
 * Botón manual de traducción en el editor de Entradas.
 */
add_action(
	'add_meta_boxes',
	function () {
		add_meta_box(
			'lf_translate_box',
			'Traducción Automática (ES ↔ EN)',
			'lf_render_translate_metabox',
			'post',
			'side',
			'high'
		);
	}
);

function lf_render_translate_metabox( WP_Post $post ) {
	if ( ! function_exists( 'pll_get_post_language' ) ) {
		echo '<p>Activa <strong>Polylang</strong> para habilitar traducciones ES ↔ EN.</p>';
		return;
	}
	$lang        = (string) pll_get_post_language( $post->ID, 'slug' );
	$target_lang = 'en' === $lang ? 'es' : 'en';
	$existing    = function_exists( 'pll_get_post' ) ? (int) pll_get_post( $post->ID, $target_lang ) : 0;
	$nonce       = wp_create_nonce( 'lf_manual_translate_' . $post->ID );
	?>
	<p>
		Idioma destino: <strong><?php echo esc_html( strtoupper( $target_lang ) ); ?></strong>
		<?php if ( $existing > 0 ) : ?>
			(<a href="<?php echo esc_url( get_edit_post_link( $existing ) ); ?>">Ver traducción #<?php echo esc_html( (string) $existing ); ?></a>)
		<?php endif; ?>
	</p>
	<button type="button" class="button button-secondary" id="lf-manual-translate-btn" data-post="<?php echo esc_attr( (string) $post->ID ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>">
		<?php echo $existing > 0 ? 'Re-traducir y actualizar' : 'Generar traducción ahora'; ?>
	</button>
	<p id="lf-manual-translate-msg" class="description" style="margin-top:8px;"></p>
	<script>
		(function(){
			var btn = document.getElementById('lf-manual-translate-btn');
			var msg = document.getElementById('lf-manual-translate-msg');
			if (!btn) return;
			btn.addEventListener('click', function() {
				btn.disabled = true;
				msg.textContent = 'Traduciendo con MyMemory...';
				var body = new URLSearchParams({
					action: 'lf_manual_translate',
					post_id: btn.dataset.post,
					nonce: btn.dataset.nonce
				});
				fetch(ajaxurl, { method: 'POST', body: body })
					.then(function(r){ return r.json(); })
					.then(function(res){
						msg.textContent = res.success
							? 'Listo (' + res.data.target_lang.toUpperCase() + ' #' + res.data.target_id + '). Recarga para ver enlace.'
							: 'Error: ' + (res.data || 'desconocido');
					})
					.catch(function(){ msg.textContent = 'Error de red.'; })
					.finally(function(){ btn.disabled = false; });
			});
		})();
	</script>
	<?php
}

add_action(
	'wp_ajax_lf_manual_translate',
	function () {
		$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
		$nonce   = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';

		if ( ! $post_id || ! wp_verify_nonce( $nonce, 'lf_manual_translate_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( 'No autorizado.' );
		}

		try {
			$result = lf_create_or_update_translation( $post_id, true );
			wp_send_json_success( $result );
		} catch ( Exception $e ) {
			wp_send_json_error( $e->getMessage() );
		}
	}
);
