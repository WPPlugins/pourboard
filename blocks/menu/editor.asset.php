<?php
/**
 * WordPress scripts the block's editor.js needs loaded before it.
 *
 * @package PourBoard
 */

defined( 'ABSPATH' ) || exit;

return array(
	'dependencies' => array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
	'version'      => '1.0.0',
);
