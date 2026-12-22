<?php
/**
 * Plugin Name:       PourBoard: Tap List & Drink Menu Board
 * Plugin URI:        https://paduaworks.com/pourboard/
 * Description:       A live tap list, wine and zero-proof list or coffee menu for your site. Staff mark a keg kicked or a coffee sold out in one tap; the menu updates on your site. QR code and printable menu included.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Padua Works LLC
 * Author URI:        https://paduaworks.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pourboard
 *
 * @package PourBoard
 */

defined( 'ABSPATH' ) || exit;

define( 'POURBOARD_VERSION', '1.0.0' );
define( 'POURBOARD_FILE', __FILE__ );
define( 'POURBOARD_DIR', plugin_dir_path( __FILE__ ) );
define( 'POURBOARD_URL', plugin_dir_url( __FILE__ ) );

require_once POURBOARD_DIR . 'includes/data.php';
require_once POURBOARD_DIR . 'includes/rest.php';
require_once POURBOARD_DIR . 'includes/frontend.php';
if ( is_admin() ) {
	require_once POURBOARD_DIR . 'includes/admin.php';
}

/**
 * Lets add-ons know PourBoard has loaded.
 */
do_action( 'pourboard_loaded' );
