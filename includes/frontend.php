<?php
/**
 * The menu on the site: the "PourBoard menu" block and the [pourboard] shortcode.
 *
 * The page gets an empty container plus the board's data; assets/frontend.js
 * (built from pourboard-core) draws the menu in the visitor's browser.
 * Nothing is loaded from other sites.
 *
 * @package PourBoard
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		wp_register_style( 'pourboard', POURBOARD_URL . 'assets/pourboard.css', array(), POURBOARD_VERSION );
		wp_register_script(
			'pourboard-frontend',
			POURBOARD_URL . 'assets/frontend.js',
			array(),
			POURBOARD_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		register_block_type(
			POURBOARD_DIR . 'blocks/menu',
			array( 'render_callback' => 'pourboard_render_block' )
		);
		add_shortcode( 'pourboard', 'pourboard_shortcode' );
	}
);

/**
 * Display modes the site may use ("menu"; add-ons may add more).
 *
 * @return string[]
 */
function pourboard_modes(): array {
	return (array) apply_filters( 'pourboard_modes', array( 'menu' ) );
}

/**
 * HTML container for a board, with its data handed to the menu script.
 *
 * @param array $args board (id), layout (cards|compact), mode (menu, ...).
 */
function pourboard_render( array $args ): string {
	$board  = pourboard_find_board( isset( $args['board'] ) ? sanitize_text_field( (string) $args['board'] ) : '' );
	$public = pourboard_public_board( $board );
	$layout = isset( $args['layout'] ) && 'compact' === $args['layout'] ? 'compact' : 'cards';
	$mode   = isset( $args['mode'] ) && in_array( $args['mode'], pourboard_modes(), true ) ? (string) $args['mode'] : 'menu';
	$id     = $public['_id'];

	wp_enqueue_style( 'pourboard' );
	wp_enqueue_script( 'pourboard-frontend' );
	wp_add_inline_script(
		'pourboard-frontend',
		'window.PourBoardData=window.PourBoardData||{boards:{}};window.PourBoardData.boards[' . wp_json_encode( $id ) . ']=' . wp_json_encode( $public ) . ';',
		'before'
	);
	/**
	 * Fires when a board is put on a page, so add-ons can load their scripts.
	 *
	 * @param string $mode Display mode.
	 */
	do_action( 'pourboard_enqueue_frontend', $mode );

	return sprintf(
		'<div class="pourboard" data-pourboard="%1$s" data-layout="%2$s" data-mode="%3$s"><noscript>%4$s</noscript></div>',
		esc_attr( $id ),
		esc_attr( $layout ),
		esc_attr( $mode ),
		esc_html( $public['title'] )
	);
}

/**
 * Block render callback.
 *
 * @param array $attributes Block attributes.
 */
function pourboard_render_block( $attributes ): string {
	$attributes = is_array( $attributes ) ? $attributes : array();
	$html       = pourboard_render( $attributes );
	$wrapper    = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes() : '';
	return '<div ' . $wrapper . '>' . $html . '</div>';
}

/**
 * [pourboard board="" layout="cards|compact" mode="menu"].
 *
 * @param array|string $atts Shortcode attributes.
 */
function pourboard_shortcode( $atts ): string {
	$atts = shortcode_atts(
		array(
			'board'  => '',
			'layout' => 'cards',
			'mode'   => 'menu',
		),
		is_array( $atts ) ? $atts : array(),
		'pourboard'
	);
	return pourboard_render( $atts );
}

add_action(
	'enqueue_block_editor_assets',
	static function () {
		$boards = array();
		foreach ( pourboard_get_boards() as $b ) {
			$boards[] = array(
				'id'    => (string) ( $b['_id'] ?? '' ),
				'title' => (string) ( $b['title'] ?? '' ),
				'count' => isset( $b['items'] ) && is_array( $b['items'] ) ? count( $b['items'] ) : 0,
			);
		}
		wp_add_inline_script(
			'pourboard-menu-editor-script',
			'window.PourBoardEditor=' . wp_json_encode(
				array(
					'boards'   => $boards,
					'modes'    => pourboard_modes(),
					'adminUrl' => admin_url( 'admin.php?page=pourboard' ),
				)
			) . ';',
			'before'
		);
	}
);
