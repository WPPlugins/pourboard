<?php
/**
 * Removes PourBoard's boards and settings when the plugin is deleted.
 *
 * @package PourBoard
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'pourboard_boards' );
delete_option( 'pourboard_settings' );
