<?php
/**
 * Reconciliación, conversión idempotente de páginas institucionales a bloques
 * y transición editorial exclusiva a WordPress (Fase 8).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LF_MIGRATION_COMPLETED_OPTION = 'lf_migration_phase8_completed';
const LF_MIGRATION_LOG_OPTION       = 'lf_migration_last_summary';

function lf_migration_contract_schema(): array {
	static $cached = null;
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$path = LF_HEADLESS_PATH . 'contracts/page-data-v1.json';
	if ( file_exists( $path ) ) {
		$decoded = json_decode( (string) file_get_contents( $path ), true );
		if ( is_array( $decoded ) && isset( $decoded['pages'] ) && is_array( $decoded['pages'] ) ) {
			$cached = $decoded;
			return $cached;
		}
	}
	$cached = array( 'version' => 1, 'pages' => array() );
	return $cached;
}

function lf_migration_validate_page_data( string $page_key, WP_Post $post ): array {
	$raw_json = (string) get_post_meta( $post->ID, 'lf_page_data', true );
	$version  = (int) get_post_meta( $post->ID, 'lf_page_data_version', true );
	if ( 0 === $version ) {
		$version = 1;
	}
	$schema   = lf_migration_contract_schema();
	$expected = (int) ( $schema['version'] ?? 1 );
	$allowed  = $schema['pages'][ $page_key ] ?? null;

	if ( '' === trim( $raw_json ) ) {
		return array( 'valid' => true, 'empty' => true, 'data' => array(), 'reason' => '' );
	}
	if ( $version !== $expected ) {
		return array( 'valid' => false, 'empty' => false, 'data' => array(), 'reason' => 'unsupported_version' );
	}
	$decoded = json_decode( $raw_json, true );
	if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
		return array( 'valid' => false, 'empty' => false, 'data' => array(), 'reason' => 'invalid_json' );
	}
	if ( is_array( $allowed ) ) {
		foreach ( array_keys( $decoded ) as $sec ) {
			if ( ! in_array( $sec, $allowed, true ) ) {
				return array( 'valid' => false, 'empty' => false, 'data' => array(), 'reason' => 'unknown_section:' . $sec );
			}
		}
	}
	return array( 'valid' => true, 'empty' => empty( $decoded ), 'data' => $decoded, 'reason' => '' );
}

function lf_migration_reconcile_report(): array {
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
			'posts_per_page' => -1,
			'lang'           => '',
		)
	);

	$items  = array();
	$counts = array(
		'preserve' => 0,
		'update'   => 0,
		'create'   => 0,
		'conflict' => 0,
		'skip'     => 0,
	);

	foreach ( $pages as $page ) {
		if ( ! $page instanceof WP_Post ) {
			continue;
		}
		$page_key = trim( (string) get_post_meta( $page->ID, 'lf_page_key', true ) );
		if ( '' === $page_key ) {
			continue;
		}
		$locale     = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $page->ID, 'slug' ) : 'es';
		$locale     = 'en' === $locale ? 'en' : 'es';
		$has_blocks = false !== strpos( (string) $page->post_content, '<!-- wp:lf/page-section' );
		$check      = lf_migration_validate_page_data( $page_key, $page );

		if ( ! $check['valid'] ) {
			$action = 'conflict';
			$reason = $check['reason'];
		} elseif ( $has_blocks ) {
			$action = 'preserve';
			$reason = 'already_visual_blocks';
		} elseif ( ! $check['empty'] || '' !== trim( (string) $page->post_content ) ) {
			$action = 'update';
			$reason = 'convert_page_data_to_blocks';
		} else {
			$action = 'preserve';
			$reason = 'intentional_empty';
		}

		$counts[ $action ]++;
		$items[] = array(
			'id'         => $page->ID,
			'postType'   => 'page',
			'pageKey'    => $page_key,
			'locale'     => $locale,
			'slug'       => $page->post_name,
			'status'     => $page->post_status,
			'action'     => $action,
			'reason'     => $reason,
			'hasBlocks'  => $has_blocks,
			'trLinkedId' => function_exists( 'pll_get_post' ) ? (int) pll_get_post( $page->ID, 'en' === $locale ? 'es' : 'en' ) : 0,
		);
	}

	// Clasifica explícitamente CPTs públicos, opciones globales y exclusión estricta de privacidad/secretos.
	foreach ( array( 'post', 'lf_service', 'lf_team', 'lf_resource' ) as $pub_type ) {
		$total = (int) wp_count_posts( $pub_type )->publish;
		$counts['preserve']++;
		$items[] = array(
			'postType' => $pub_type,
			'action'   => 'preserve',
			'reason'   => 'wp_editorial_authority',
			'count'    => $total,
		);
	}

	foreach ( array( 'lf_contact', 'lf_subscriber', 'lf_secrets' ) as $priv_type ) {
		$counts['skip']++;
		$items[] = array(
			'postType' => $priv_type,
			'action'   => 'skip',
			'reason'   => 'private_or_secret_excluded',
		);
	}

	return array(
		'generatedAt' => gmdate( 'c' ),
		'counts'      => $counts,
		'items'       => $items,
	);
}

function lf_migration_convert_institutional_pages( bool $dry_run = false ): array {
	$report    = lf_migration_reconcile_report();
	$converted = array();
	$preserved = array();
	$conflicts = array();

	$prev_skip_tr = $_SERVER['HTTP_X_LF_SKIP_TRANSLATE'] ?? null;
	$prev_skip_wh = $_SERVER['HTTP_X_LF_SKIP_WEBHOOK'] ?? null;
	$block_mail   = static function () {
		return false;
	};

	$_SERVER['HTTP_X_LF_SKIP_TRANSLATE'] = '1';
	$_SERVER['HTTP_X_LF_SKIP_WEBHOOK']   = '1';
	add_filter( 'wp_mail', $block_mail, 999 );

	try {
		foreach ( $report['items'] as $entry ) {
			if ( 'page' !== ( $entry['postType'] ?? '' ) ) {
				continue;
			}
			$id = (int) ( $entry['id'] ?? 0 );
			if ( 'conflict' === $entry['action'] ) {
				$conflicts[] = $entry;
				continue;
			}
			if ( 'preserve' === $entry['action'] ) {
				$preserved[] = $entry;
				continue;
			}
			if ( 'update' === $entry['action'] && $id > 0 ) {
				if ( $dry_run ) {
					$converted[] = $entry;
					continue;
				}
				if ( function_exists( 'lf_apply_page_data_conversion' ) && lf_apply_page_data_conversion( $id ) ) {
					$converted[] = $entry;
				} else {
					$conflicts[] = array_merge( $entry, array( 'action' => 'conflict', 'reason' => 'conversion_returned_false' ) );
				}
			}
		}

		$summary = array(
			'dryRun'    => $dry_run,
			'ranAt'     => gmdate( 'c' ),
			'converted' => count( $converted ),
			'preserved' => count( $preserved ),
			'conflicts' => count( $conflicts ),
			'items'     => array(
				'converted' => $converted,
				'conflicts' => $conflicts,
			),
		);

		if ( ! $dry_run && empty( $conflicts ) ) {
			update_option( LF_MIGRATION_COMPLETED_OPTION, gmdate( 'c' ), false );
			update_option( LF_MIGRATION_LOG_OPTION, $summary, false );
		}

		return $summary;
	} finally {
		remove_filter( 'wp_mail', $block_mail, 999 );
		if ( null === $prev_skip_tr ) {
			unset( $_SERVER['HTTP_X_LF_SKIP_TRANSLATE'] );
		} else {
			$_SERVER['HTTP_X_LF_SKIP_TRANSLATE'] = $prev_skip_tr;
		}
		if ( null === $prev_skip_wh ) {
			unset( $_SERVER['HTTP_X_LF_SKIP_WEBHOOK'] );
		} else {
			$_SERVER['HTTP_X_LF_SKIP_WEBHOOK'] = $prev_skip_wh;
		}
	}
}
