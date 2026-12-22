<?php
/**
 * Board storage and sanitising.
 *
 * Boards are kept in one option (`pourboard_boards`), a list of boards, each
 * with its drinks inside. The rules mirror packages/pourboard-core
 * (normalizeItem / normalizeBoard); test/php-parity.test.ts compares the two.
 *
 * @package PourBoard
 */

defined( 'ABSPATH' ) || exit;

const POURBOARD_OPTION          = 'pourboard_boards';
const POURBOARD_SETTINGS_OPTION = 'pourboard_settings';
const POURBOARD_MAX_ITEMS       = 500;

/**
 * Preset definitions (statuses, tags, fields), generated from pourboard-core.
 *
 * @return array<string,array<string,mixed>>
 */
function pourboard_presets(): array {
	static $presets = null;
	if ( null === $presets ) {
		$presets = require POURBOARD_DIR . 'includes/presets-data.php';
	}
	return $presets;
}

/**
 * Preset by id, falling back to the taproom preset.
 *
 * @param mixed $id Preset id.
 * @return array<string,mixed>
 */
function pourboard_preset( $id ): array {
	$presets = pourboard_presets();
	return is_string( $id ) && isset( $presets[ $id ] ) ? $presets[ $id ] : $presets['taproom'];
}

/**
 * Capability needed to edit boards. Editors and admins by default, so bar staff
 * with an Editor account can mark a keg kicked.
 */
function pourboard_capability(): string {
	return (string) apply_filters( 'pourboard_capability', 'edit_others_posts' );
}

/**
 * Board looks the site may use.
 *
 * @return string[]
 */
function pourboard_themes(): array {
	return (array) apply_filters( 'pourboard_themes', array( 'house', 'taproom' ) );
}

/**
 * Plain text: no tags, whitespace collapsed, trimmed, capped. Null when empty.
 *
 * @param mixed $v   Raw value.
 * @param int   $max Max characters.
 */
function pourboard_clean_text( $v, int $max ): ?string {
	if ( null === $v || is_array( $v ) || is_object( $v ) ) {
		return null;
	}
	if ( is_bool( $v ) ) {
		$v = $v ? 'true' : 'false';
	}
	$s = wp_strip_all_tags( (string) $v );
	$s = trim( (string) preg_replace( '/\s+/u', ' ', $s ) );
	$s = function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $max ) : substr( $s, 0, $max );
	return '' === $s ? null : $s;
}

/**
 * Number from a form, CSV or stored value, clamped and rounded to 2 decimals
 * (same rules as cleanNumber in pourboard-core). Null when blank or not a number.
 *
 * @param mixed $v   Raw value.
 * @param float $min Minimum.
 * @param float $max Maximum.
 */
function pourboard_clean_number( $v, float $min, float $max ): ?float {
	if ( null === $v || '' === $v || is_array( $v ) || is_object( $v ) || is_bool( $v ) ) {
		return null;
	}
	if ( is_int( $v ) || is_float( $v ) ) {
		$n = (float) $v;
	} else {
		// With both "," and "." the last one is the decimal point ("1,234.50", "1.234,50"); a lone "," is a decimal comma ("7,50").
		$s     = (string) preg_replace( '/[^0-9.,\-]/', '', (string) $v );
		$comma = strrpos( $s, ',' );
		$dot   = strrpos( $s, '.' );
		if ( false !== $comma && false !== $dot ) {
			$s = $comma > $dot ? (string) preg_replace( '/,/', '.', str_replace( '.', '', $s ), 1 ) : str_replace( ',', '', $s );
		} else {
			$s = (string) preg_replace( '/,/', '.', $s, 1 );
		}
		$s = str_replace( ',', '', $s );
		if ( is_numeric( $s ) ) { // Text without a number ("n/a", "market price") is no value, not 0.
			$n = (float) $s;
		} else {
			return null;
		}
	}
	if ( ! is_finite( $n ) ) {
		return null;
	}
	$n = floor( $n * 100 + 0.5 ) / 100;
	return min( $max, max( $min, $n ) );
}

/**
 * Normalises one drink for a preset.
 *
 * @param string $preset_id Preset id.
 * @param mixed  $raw       Raw item.
 * @return array<string,mixed>
 */
function pourboard_normalize_item( string $preset_id, $raw ): array {
	$raw    = is_array( $raw ) ? $raw : array();
	$preset = pourboard_preset( $preset_id );
	$id     = pourboard_clean_text( $raw['id'] ?? null, 64 );
	$tags   = array();
	foreach ( ( isset( $raw['tags'] ) && is_array( $raw['tags'] ) ) ? $raw['tags'] : array() as $t ) {
		if ( is_scalar( $t ) && in_array( (string) $t, $preset['tagIds'], true ) && ! in_array( (string) $t, $tags, true ) ) {
			$tags[] = (string) $t;
		}
	}
	$prices = array();
	foreach ( ( isset( $raw['prices'] ) && is_array( $raw['prices'] ) ) ? $raw['prices'] : array() as $p ) {
		$p      = is_array( $p ) ? $p : array();
		$label  = pourboard_clean_text( $p['label'] ?? null, 24 ) ?? '';
		$amount = pourboard_clean_number( $p['amount'] ?? null, 0, 100000 );
		if ( null !== $amount && ( '' !== $label || $amount > 0 ) ) {
			$prices[] = array(
				'label'  => $label,
				'amount' => $amount,
			);
		}
	}
	$status = isset( $raw['status'] ) && is_scalar( $raw['status'] ) && in_array( (string) $raw['status'], $preset['statusIds'], true ) ? (string) $raw['status'] : $preset['statusIds'][0];
	$item   = array(
		'id'     => null !== $id ? $id : wp_generate_uuid4(),
		'name'   => pourboard_clean_text( $raw['name'] ?? null, 80 ) ?? '',
		'tags'   => $tags,
		'prices' => array_slice( $prices, 0, 4 ),
		'status' => $status,
	);
	$limits = array(
		'slot'    => 8,
		'maker'   => 80,
		'style'   => 60,
		'origin'  => 60,
		'process' => 40,
		'notes'   => 280,
		'pairing' => 80,
	);
	foreach ( $limits as $key => $max ) {
		$v = pourboard_clean_text( $raw[ $key ] ?? null, $max );
		if ( null !== $v ) {
			$item[ $key ] = $v;
		}
	}
	$abv = pourboard_clean_number( $raw['abv'] ?? null, 0, 100 );
	if ( null !== $abv ) {
		$item['abv'] = $abv;
	}
	$ibu = pourboard_clean_number( $raw['ibu'] ?? null, 0, 200 );
	if ( null !== $ibu ) {
		$item['ibu'] = (int) floor( $ibu + 0.5 );
	}
	return $item;
}

/**
 * Normalises a board's own fields. Keys this plugin does not manage (an
 * add-on's) are copied from `$old`, so they survive saves without the add-on.
 *
 * @param mixed $raw Board from the editor.
 * @param array $old Stored board with the same id, if any.
 * @return array<string,mixed>
 */
function pourboard_normalize_board( $raw, array $old = array() ): array {
	$raw       = is_array( $raw ) ? $raw : array();
	$presets   = pourboard_presets();
	$preset_id = isset( $raw['preset'] ) && is_string( $raw['preset'] ) && isset( $presets[ $raw['preset'] ] ) ? $raw['preset'] : 'taproom';
	$id        = isset( $raw['_id'] ) && is_string( $raw['_id'] ) && preg_match( '/^[A-Za-z0-9-]{1,64}$/', $raw['_id'] ) ? $raw['_id'] : wp_generate_uuid4();
	$currency  = isset( $raw['currency'] ) && is_string( $raw['currency'] ) && preg_match( '/^[A-Z]{3}$/', $raw['currency'] ) ? $raw['currency'] : 'USD';
	$theme     = isset( $raw['theme'] ) && is_string( $raw['theme'] ) && in_array( $raw['theme'], pourboard_themes(), true ) ? $raw['theme'] : 'house';
	// A look saved by an add-on that is now off stays stored (the site shows House meanwhile), so it is back when the add-on is.
	if ( 'house' === $theme && isset( $raw['theme'], $old['theme'] ) && $raw['theme'] === $old['theme'] && is_string( $old['theme'] ) && preg_match( '/^[a-z]{1,20}$/', $old['theme'] ) ) {
		$theme = $old['theme'];
	}
	$items     = array();
	foreach ( array_slice( ( isset( $raw['items'] ) && is_array( $raw['items'] ) ) ? array_values( $raw['items'] ) : array(), 0, POURBOARD_MAX_ITEMS ) as $it ) {
		$items[] = pourboard_normalize_item( $preset_id, $it );
	}
	$board = array_merge(
		$old,
		array(
			'_id'       => $id,
			'title'     => pourboard_clean_text( $raw['title'] ?? null, 60 ) ?? $presets[ $preset_id ]['defaultTitle'],
			'preset'    => $preset_id,
			'theme'     => $theme,
			'currency'  => $currency,
			'items'     => $items,
			'position'  => isset( $raw['position'] ) && ( is_int( $raw['position'] ) || is_float( $raw['position'] ) ) && is_finite( (float) $raw['position'] ) ? $raw['position'] : 0,
			'updatedAt' => gmdate( 'c' ),
		)
	);
	/**
	 * Lets an add-on sanitise its own board fields from the raw editor data.
	 *
	 * @param array $board Sanitised board.
	 * @param array $raw   Raw board from the editor.
	 * @param array $old   Stored board.
	 */
	return (array) apply_filters( 'pourboard_sanitize_board', $board, $raw, $old );
}

/**
 * Stored boards (a list). A new site gets one sample taproom board.
 *
 * @return array<int,array<string,mixed>>
 */
function pourboard_get_boards(): array {
	$boards = get_option( POURBOARD_OPTION, null );
	if ( ! is_array( $boards ) || array() === $boards ) {
		$preset = pourboard_preset( 'taproom' );
		return array(
			array(
				'_id'      => 'first',
				'title'    => $preset['defaultTitle'],
				'preset'   => 'taproom',
				'theme'    => 'taproom',
				'currency' => 'USD',
				'items'    => array(),
				'position' => 0,
			),
		);
	}
	return array_values( array_filter( $boards, 'is_array' ) );
}

/**
 * Version of the stored boards, so the editor can tell when someone else saved in between.
 */
function pourboard_boards_rev(): string {
	return md5( (string) wp_json_encode( get_option( POURBOARD_OPTION, array() ) ) );
}

/**
 * Saves boards from the editor. Only as many boards as the site may edit are
 * taken from the editor; any further stored boards are kept as they are.
 *
 * @param mixed $raw_boards Boards from the editor.
 * @return array<int,array<string,mixed>> Saved boards.
 */
function pourboard_save_boards( $raw_boards ): array {
	$max    = max( 1, (int) apply_filters( 'pourboard_max_boards', 1 ) );
	$stored = get_option( POURBOARD_OPTION, array() );
	$stored = is_array( $stored ) ? array_values( array_filter( $stored, 'is_array' ) ) : array();
	$by_id  = array();
	foreach ( $stored as $b ) {
		if ( isset( $b['_id'] ) && is_string( $b['_id'] ) ) {
			$by_id[ $b['_id'] ] = $b;
		}
	}
	$out = array();
	$ids = array();
	foreach ( array_slice( is_array( $raw_boards ) ? array_values( $raw_boards ) : array(), 0, $max ) as $raw ) {
		$old   = ( is_array( $raw ) && isset( $raw['_id'] ) && is_string( $raw['_id'] ) && isset( $by_id[ $raw['_id'] ] ) ) ? $by_id[ $raw['_id'] ] : array();
		$board = pourboard_normalize_board( $raw, $old );
		if ( in_array( $board['_id'], $ids, true ) ) {
			$board['_id'] = wp_generate_uuid4();
		}
		$ids[] = $board['_id'];
		$out[] = $board;
	}
	if ( array() === $out ) {
		$out[] = pourboard_normalize_board( array() );
	}
	foreach ( array_slice( $stored, $max ) as $b ) {
		$out[] = $b;
	}
	update_option( POURBOARD_OPTION, $out, false );
	return $out;
}

/**
 * Site settings (the menu page address used for the QR code and print).
 *
 * @return array{menu_url:string}
 */
function pourboard_settings(): array {
	$s = get_option( POURBOARD_SETTINGS_OPTION, array() );
	$s = is_array( $s ) ? $s : array();
	return array(
		'menu_url' => isset( $s['menu_url'] ) && is_string( $s['menu_url'] ) && '' !== $s['menu_url'] ? $s['menu_url'] : home_url( '/' ),
	);
}

/**
 * Saves site settings.
 *
 * @param mixed $raw Settings from the editor.
 * @return array{menu_url:string}
 */
function pourboard_save_settings( $raw ): array {
	$raw = is_array( $raw ) ? $raw : array();
	$url = isset( $raw['menu_url'] ) && is_string( $raw['menu_url'] ) ? esc_url_raw( trim( $raw['menu_url'] ), array( 'http', 'https' ) ) : '';
	update_option( POURBOARD_SETTINGS_OPTION, array( 'menu_url' => $url ), false );
	return pourboard_settings();
}

/**
 * Plan name passed to the shared engine ("free" unless an add-on says otherwise).
 */
function pourboard_plan(): string {
	return 'pro' === apply_filters( 'pourboard_plan', 'free' ) ? 'pro' : 'free';
}

/**
 * What visitors' browsers get for a board: the plugin's own fields only, plus
 * whatever an add-on adds.
 *
 * @param array $board Stored board.
 * @return array<string,mixed>
 */
function pourboard_public_board( array $board ): array {
	$public = array(
		'_id'      => (string) ( $board['_id'] ?? '' ),
		'title'    => (string) ( $board['title'] ?? '' ),
		'preset'   => (string) ( $board['preset'] ?? 'taproom' ),
		'theme'    => in_array( $board['theme'] ?? '', pourboard_themes(), true ) ? $board['theme'] : 'house',
		'currency' => (string) ( $board['currency'] ?? 'USD' ),
		'items'    => isset( $board['items'] ) && is_array( $board['items'] ) ? array_values( $board['items'] ) : array(),
		'plan'     => pourboard_plan(),
		'position' => 0,
	);
	return (array) apply_filters( 'pourboard_public_board', $public, $board );
}

/**
 * Finds a board by id; the first board when the id is empty or unknown.
 *
 * @param string $id Board id.
 * @return array<string,mixed>
 */
function pourboard_find_board( string $id ): array {
	$boards = pourboard_get_boards();
	if ( '' !== $id ) {
		foreach ( $boards as $b ) {
			if ( ( $b['_id'] ?? '' ) === $id ) {
				return $b;
			}
		}
	}
	return $boards[0];
}
