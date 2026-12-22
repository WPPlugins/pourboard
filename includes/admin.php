<?php
/**
 * Dashboard page where staff edit the board (assets/admin.js, built from pourboard-core).
 *
 * @package PourBoard
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		$hook = add_menu_page(
			__( 'PourBoard', 'pourboard' ),
			__( 'PourBoard', 'pourboard' ),
			pourboard_capability(),
			'pourboard',
			'pourboard_admin_page',
			'dashicons-list-view',
			26
		);
		add_action( 'load-' . $hook, 'pourboard_admin_assets_hook' );
	}
);

/**
 * Hooks asset loading for our page only.
 */
function pourboard_admin_assets_hook(): void {
	add_action( 'admin_enqueue_scripts', 'pourboard_admin_assets' );
}

/**
 * Scripts and styles for the board editor.
 */
function pourboard_admin_assets(): void {
	wp_enqueue_style( 'pourboard' );
	wp_enqueue_style( 'pourboard-admin', POURBOARD_URL . 'assets/admin.css', array(), POURBOARD_VERSION );
	wp_enqueue_script( 'pourboard-admin', POURBOARD_URL . 'assets/admin.js', array(), POURBOARD_VERSION, true );
	wp_add_inline_script(
		'pourboard-admin',
		'window.PourBoardAdminData=' . wp_json_encode(
			array(
				'rest'      => esc_url_raw( rest_url( 'pourboard/v1/boards' ) ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'initial'   => pourboard_editor_payload(),
				'proUrl'    => 'https://paduaworks.com/pourboard/',
				'hasAddon'  => (bool) apply_filters( 'pourboard_has_addon', false ),
				'blockHelp' => __( 'Add the "PourBoard menu" block to any page, or paste the shortcode [pourboard].', 'pourboard' ),
			)
		) . ';',
		'before'
	);
	/**
	 * Fires after the board editor's assets are queued.
	 */
	do_action( 'pourboard_admin_assets' );
}

/**
 * Page shell; the editor is drawn by assets/admin.js.
 */
function pourboard_admin_page(): void {
	echo '<div class="wrap pourboard-wrap"><h1>' . esc_html__( 'PourBoard', 'pourboard' ) . '</h1>';
	echo '<div id="pourboard-admin"><p>' . esc_html__( 'Loading…', 'pourboard' ) . '</p></div>';
	echo '<noscript><p>' . esc_html__( 'The board editor needs JavaScript.', 'pourboard' ) . '</p></noscript></div>';
}

add_filter(
	'plugin_action_links_' . plugin_basename( POURBOARD_FILE ),
	static function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=pourboard' ) ) . '">' . esc_html__( 'Edit menu', 'pourboard' ) . '</a>' );
		return $links;
	}
);
