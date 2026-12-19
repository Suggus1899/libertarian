<?php
/**
 * Ciclo bilingüe completo y traducción asistida acotada ES <-> EN.
 * Protege bloques, enlaces, archivos, identificadores, variables y ediciones humanas.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LF_MYMEMORY_ENDPOINT', 'https://api.mymemory.translated.net/get' );
define( 'LF_TRANSLATE_CHUNK', 480 );

function lf_translator_supported_post_types(): array {
	return array( 'post', 'page', 'lf_service', 'lf_team', 'lf_resource' );
}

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

/**
 * Protege comentarios Gutenberg, etiquetas HTML, shortcodes internos,
 * variables de plantilla ({var}, %s, %1$s) y URLs antes de traducir texto.
 */
function lf_translate_html( string $html, string $source, string $target ): string {
	if ( $source === $target || '' === trim( $html ) ) {
		return $html;
	}

	$tokens   = array();
	$stripped = preg_replace_callback(
		'/<!--[\s\S]*?-->|<[^>]+>|\[lf-link[^\]]*\]|\{\{[^{}]+\}\}|\{[a-zA-Z0-9_.-]+\}|%(?:\d+\$)?[sd]|https?:\/\/\S+/i',
		function ( $m ) use ( &$tokens ) {
			$idx      = count( $tokens );
			$tokens[] = $m[0];
			return '[[' . $idx . ']]';
		},
		$html
	);

	$translated = lf_translate_chunked( (string) $stripped, $source, $target );

	return (string) preg_replace_callback(
		'/\[\[\s*(\d+)\s*\]\]|\[(\d+)\]/',
		function ( $m ) use ( $tokens ) {
			$idx = isset( $m[1] ) && '' !== $m[1] ? (int) $m[1] : (int) $m[2];
			return $tokens[ $idx ] ?? '';
		},
		$translated
	);
}

function lf_translation_content_hash( WP_Post $post ): string {
	$parts = array(
		'title'   => (string) $post->post_title,
		'excerpt' => (string) $post->post_excerpt,
		'content' => (string) $post->post_content,
		'meta'    => array(
			'custom_author'   => (string) get_post_meta( $post->ID, 'custom_author', true ),
			'service_num'     => (string) get_post_meta( $post->ID, '_lf_service_num', true ),
			'member_role'     => (string) get_post_meta( $post->ID, '_lf_member_role', true ),
			'resource_url'    => (string) get_post_meta( $post->ID, '_lf_resource_file_url', true ),
			'lf_page_data'    => (string) get_post_meta( $post->ID, 'lf_page_data', true ),
		),
	);
	return hash( 'sha256', (string) wp_json_encode( $parts ) );
}

function lf_translator_is_human_protected( int $post_id ): bool {
	return '1' === (string) get_post_meta( $post_id, '_lf_human_translated', true );
}

function lf_translator_sync_shared_metadata( WP_Post $source, int $target_id, string $target_lang ): void {
	update_post_meta( $target_id, '_lf_visible', get_post_meta( $source->ID, '_lf_visible', true ) ?: '1' );
	update_post_meta( $target_id, '_lf_source_hash', lf_translation_content_hash( $source ) );
	update_post_meta( $target_id, '_lf_translation_outdated', '0' );

	$thumb_id = get_post_thumbnail_id( $source->ID );
	if ( $thumb_id ) {
		set_post_thumbnail( $target_id, $thumb_id );
	}

	if ( 'post' === $source->post_type ) {
		$custom_auth = (string) get_post_meta( $source->ID, 'custom_author', true );
		if ( '' !== $custom_auth ) {
			update_post_meta( $target_id, 'custom_author', $custom_auth );
		}
		$types = wp_get_post_terms( $source->ID, 'article_type', array( 'fields' => 'slugs' ) );
		if ( ! is_wp_error( $types ) && ! empty( $types ) ) {
			wp_set_object_terms( $target_id, $types, 'article_type' );
		}
		$cats        = wp_get_post_terms( $source->ID, 'category', array( 'fields' => 'ids' ) );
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
			wp_set_object_terms( $target_id, $target_cats, 'category' );
		}
	} elseif ( 'page' === $source->post_type ) {
		$page_key = (string) get_post_meta( $source->ID, 'lf_page_key', true );
		if ( '' !== $page_key ) {
			update_post_meta( $target_id, 'lf_page_key', $page_key );
		}
	} elseif ( 'lf_service' === $source->post_type ) {
		update_post_meta( $target_id, '_lf_service_num', (string) get_post_meta( $source->ID, '_lf_service_num', true ) );
	} elseif ( 'lf_resource' === $source->post_type ) {
		foreach ( array( '_lf_resource_format', '_lf_resource_size', '_lf_resource_file_id', '_lf_resource_file_url' ) as $rkey ) {
			$val = (string) get_post_meta( $source->ID, $rkey, true );
			if ( '' !== $val ) {
				update_post_meta( $target_id, $rkey, $val );
			}
		}
	}
}

/**
 * Crea o actualiza una traducción (manual estructural o asistida con MyMemory) sin tocar registros privados.
 *
 * @return array{target_id:int,target_lang:string,protected?:bool,mode:string}
 */
function lf_create_or_update_translation( int $post_id, bool $force_update = false, string $mode = 'auto' ): array {
	static $translating = false;

	if ( $translating ) {
		return array( 'target_id' => 0, 'target_lang' => '', 'mode' => $mode );
	}
	if ( ! function_exists( 'pll_get_post_language' ) || ! function_exists( 'pll_save_post_translations' ) ) {
		throw new Exception( 'Polylang no está activo.' );
	}

	$source = get_post( $post_id );
	if ( ! $source || ! in_array( $source->post_type, lf_translator_supported_post_types(), true ) ) {
		throw new Exception( 'Solo se traducen contenidos editoriales públicos permitidos.' );
	}

	$source_lang = (string) pll_get_post_language( $post_id, 'slug' );
	if ( ! in_array( $source_lang, array( 'es', 'en' ), true ) ) {
		$source_lang = 'es';
	}
	$target_lang = 'es' === $source_lang ? 'en' : 'es';

	$existing_target = function_exists( 'pll_get_post' ) ? (int) pll_get_post( $post_id, $target_lang ) : 0;
	if ( $existing_target > 0 ) {
		if ( ! $force_update ) {
			// Nunca sobrescribir traducciones editadas por una persona.
			if ( lf_translator_is_human_protected( $existing_target ) ) {
				update_post_meta( $existing_target, '_lf_translation_outdated', '1' );
				return array( 'target_id' => $existing_target, 'target_lang' => $target_lang, 'protected' => true, 'mode' => 'skipped_human' );
			}
			return array( 'target_id' => $existing_target, 'target_lang' => $target_lang, 'mode' => $mode );
		}
		if ( lf_translator_is_human_protected( $existing_target ) && 'auto' === $mode ) {
			update_post_meta( $existing_target, '_lf_translation_outdated', '1' );
			return array( 'target_id' => $existing_target, 'target_lang' => $target_lang, 'protected' => true, 'mode' => 'skipped_human' );
		}
	}

	$use_mymemory = 'duplicate' !== $mode;
	$title        = $use_mymemory ? lf_translate_chunked( $source->post_title, $source_lang, $target_lang ) : $source->post_title;
	$excerpt      = $use_mymemory ? lf_translate_chunked( $source->post_excerpt, $source_lang, $target_lang ) : $source->post_excerpt;
	$content      = $use_mymemory ? lf_translate_html( $source->post_content, $source_lang, $target_lang ) : $source->post_content;

	$target_parent = 0;
	if ( 'page' === $source->post_type && $source->post_parent > 0 && function_exists( 'pll_get_post' ) ) {
		$tr_parent = (int) pll_get_post( (int) $source->post_parent, $target_lang );
		if ( $tr_parent > 0 ) {
			$target_parent = $tr_parent;
		}
	}

	$auto_publish  = '1' === lf_get_setting( 'auto_publish_translations', '0' );
	$target_status = $existing_target > 0
		? get_post_status( $existing_target )
		: ( ( $auto_publish && 'publish' === $source->post_status ) ? 'publish' : 'draft' );

	$translating = true;
	try {
		$postarr = array(
			'post_type'    => $source->post_type,
			'post_status'  => $target_status ?: 'draft',
			'post_title'   => $title,
			'post_excerpt' => $excerpt,
			'post_content' => $content,
			'post_author'  => $source->post_author,
			'post_parent'  => $target_parent,
			'menu_order'   => $source->menu_order,
		);

		if ( $existing_target > 0 ) {
			$postarr['ID'] = $existing_target;
			$target_id     = wp_update_post( $postarr, true );
		} else {
			$postarr['post_name'] = sanitize_title( $title ?: $source->post_name );
			$target_id            = wp_insert_post( $postarr, true );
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

		lf_translator_sync_shared_metadata( $source, (int) $target_id, $target_lang );
		if ( 'lf_team' === $source->post_type ) {
			$role = (string) get_post_meta( $source->ID, '_lf_member_role', true );
			update_post_meta( (int) $target_id, '_lf_member_role', $use_mymemory ? lf_translate_chunked( $role, $source_lang, $target_lang ) : $role );
		}

		update_post_meta( (int) $target_id, '_lf_auto_translated', $use_mymemory ? '1' : '0' );
		if ( 'duplicate' === $mode ) {
			update_post_meta( (int) $target_id, '_lf_human_translated', '1' );
		}

		return array(
			'target_id'   => (int) $target_id,
			'target_lang' => $target_lang,
			'mode'        => $mode,
		);
	} finally {
		$translating = false;
	}
}

add_action(
	'save_post',
	function ( int $post_id, WP_Post $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! in_array( $post->post_type, lf_translator_supported_post_types(), true ) ) {
			return;
		}
		if ( isset( $_POST['post_ID'] ) && (int) $_POST['post_ID'] === $post_id ) {
			update_post_meta( $post_id, '_lf_human_translated', '1' );
			update_post_meta( $post_id, '_lf_translation_outdated', '0' );
		}

		if ( function_exists( 'pll_get_post_language' ) && function_exists( 'pll_get_post' ) ) {
			$lang       = (string) pll_get_post_language( $post_id, 'slug' );
			$other_lang = 'en' === $lang ? 'es' : 'en';
			$other_id   = (int) pll_get_post( $post_id, $other_lang );
			if ( $other_id > 0 ) {
				$hash      = lf_translation_content_hash( $post );
				$prev_hash = (string) get_post_meta( $other_id, '_lf_source_hash', true );
				if ( '' !== $prev_hash && $prev_hash !== $hash ) {
					update_post_meta( $other_id, '_lf_translation_outdated', '1' );
				}
			}
		}
	},
	28,
	2
);

add_action(
	'transition_post_status',
	function ( string $new_status, string $old_status, WP_Post $post ) {
		if ( 'publish' !== $new_status || ! in_array( $post->post_type, lf_translator_supported_post_types(), true ) ) {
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
			lf_create_or_update_translation( $post->ID, false, 'auto' );
		} catch ( Exception $e ) {
			error_log( '[lf-headless] Auto-translate error for post ' . (int) $post->ID );
		}
	},
	25,
	3
);

add_action(
	'add_meta_boxes',
	function () {
		add_meta_box(
			'lf_translate_box',
			lf_admin_text( 'Traducción bilingüe (ES ↔ EN)', 'Bilingual translation (ES ↔ EN)' ),
			'lf_render_translate_metabox',
			lf_translator_supported_post_types(),
			'side',
			'high'
		);
	}
);

function lf_render_translate_metabox( WP_Post $post ): void {
	if ( ! function_exists( 'pll_get_post_language' ) ) {
		echo '<p>' . esc_html( lf_admin_text( 'Activa Polylang para habilitar traducciones ES ↔ EN.', 'Activate Polylang to enable ES ↔ EN translations.' ) ) . '</p>';
		return;
	}
	$lang        = (string) pll_get_post_language( $post->ID, 'slug' );
	$target_lang = 'en' === $lang ? 'es' : 'en';
	$existing    = function_exists( 'pll_get_post' ) ? (int) pll_get_post( $post->ID, $target_lang ) : 0;
	$outdated    = '1' === (string) get_post_meta( $post->ID, '_lf_translation_outdated', true );
	$protected   = $existing > 0 && lf_translator_is_human_protected( $existing );
	$nonce       = wp_create_nonce( 'lf_manual_translate_' . $post->ID );
	?>
	<p>
		<?php echo esc_html( lf_admin_text( 'Idioma destino:', 'Target language:' ) ); ?> <strong><?php echo esc_html( strtoupper( $target_lang ) ); ?></strong>
		<?php if ( $existing > 0 ) : ?>
			(<a href="<?php echo esc_url( get_edit_post_link( $existing ) ); ?>"><?php echo esc_html( sprintf( '#%d (%s)', $existing, get_post_status( $existing ) ) ); ?></a>)
		<?php else : ?>
			<span>— <?php echo esc_html( lf_admin_text( 'Pendiente', 'Pending' ) ); ?></span>
		<?php endif; ?>
	</p>
	<?php if ( $outdated ) : ?>
		<p style="color:#92400e;font-weight:600;"><?php echo esc_html( lf_admin_text( 'Traducción desactualizada respecto al idioma original.', 'Translation outdated relative to source language.' ) ); ?></p>
	<?php endif; ?>
	<?php if ( $protected ) : ?>
		<p class="description"><?php echo esc_html( lf_admin_text( 'La traducción tiene edición humana protegida frente a sobrescritura automática.', 'Linked translation has protected human edits.' ) ); ?></p>
	<?php endif; ?>
	<div style="display:flex;flex-direction:column;gap:6px;">
		<button type="button" class="button button-secondary" id="lf-manual-translate-btn" data-mode="auto" data-post="<?php echo esc_attr( (string) $post->ID ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>">
			<?php echo $existing > 0 ? esc_html( lf_admin_text( 'Actualizar con MyMemory', 'Update with MyMemory' ) ) : esc_html( lf_admin_text( 'Generar borrador asistido', 'Generate assisted draft' ) ); ?>
		</button>
		<button type="button" class="button" id="lf-duplicate-structure-btn" data-mode="duplicate" data-post="<?php echo esc_attr( (string) $post->ID ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>">
			<?php echo esc_html( lf_admin_text( 'Duplicar estructura (manual)', 'Duplicate structure (manual)' ) ); ?>
		</button>
	</div>
	<p id="lf-manual-translate-msg" class="description" style="margin-top:8px;"></p>
	<script>
		(function(){
			var msg = document.getElementById('lf-manual-translate-msg');
			['lf-manual-translate-btn', 'lf-duplicate-structure-btn'].forEach(function(id){
				var btn = document.getElementById(id);
				if (!btn) return;
				btn.addEventListener('click', function() {
					btn.disabled = true;
					msg.textContent = btn.dataset.mode === 'duplicate' ? 'Duplicando estructura...' : 'Traduciendo con MyMemory...';
					var body = new URLSearchParams({
						action: 'lf_manual_translate',
						post_id: btn.dataset.post,
						mode: btn.dataset.mode,
						nonce: btn.dataset.nonce
					});
					fetch(ajaxurl, { method: 'POST', body: body })
						.then(function(r){ return r.json(); })
						.then(function(res){
							msg.textContent = res.success
								? 'Listo (' + res.data.target_lang.toUpperCase() + ' #' + res.data.target_id + ').'
								: 'No disponible automáticamente (' + (res.data || 'error') + '). Usa "Duplicar estructura (manual)".';
						})
						.catch(function(){ msg.textContent = 'Sin conexión con MyMemory. Usa "Duplicar estructura (manual)".'; })
						.finally(function(){ btn.disabled = false; });
				});
			});
		})();
	</script>
	<?php
}

add_action(
	'wp_ajax_lf_manual_translate',
	function () {
		$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
		$mode    = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'auto';
		$nonce   = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';

		if ( ! $post_id || ! wp_verify_nonce( $nonce, 'lf_manual_translate_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( 'No autorizado.' );
		}

		try {
			$result = lf_create_or_update_translation( $post_id, 'duplicate' !== $mode, 'duplicate' === $mode ? 'duplicate' : 'manual' );
			wp_send_json_success( $result );
		} catch ( Exception $e ) {
			wp_send_json_error( $e->getMessage() );
		}
	}
);

foreach ( lf_translator_supported_post_types() as $lf_tr_pt ) {
	add_filter(
		'manage_' . $lf_tr_pt . '_posts_columns',
		static function ( array $cols ): array {
			$cols['lf_translation_state'] = 'ES ↔ EN';
			return $cols;
		},
		20
	);
	add_action(
		'manage_' . $lf_tr_pt . '_posts_custom_column',
		static function ( string $col, int $post_id ): void {
			if ( 'lf_translation_state' !== $col || ! function_exists( 'pll_get_post_language' ) || ! function_exists( 'pll_get_post' ) ) {
				return;
			}
			$lang  = (string) pll_get_post_language( $post_id, 'slug' );
			$other = 'en' === $lang ? 'es' : 'en';
			$tr_id = (int) pll_get_post( $post_id, $other );
			if ( $tr_id <= 0 ) {
				echo '<span>' . esc_html( lf_admin_text( 'Falta ', 'Missing ' ) . strtoupper( $other ) ) . '</span>';
				return;
			}
			$outdated = '1' === (string) get_post_meta( $post_id, '_lf_translation_outdated', true ) || '1' === (string) get_post_meta( $tr_id, '_lf_translation_outdated', true );
			echo esc_html( strtoupper( $other ) . ' #' . $tr_id . ( $outdated ? ' · ' . lf_admin_text( 'Desactualizada', 'Outdated' ) : '' ) );
		},
		20,
		2
	);
}
