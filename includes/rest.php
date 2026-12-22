<?php
/**
 * REST routes for the board editor (logged-in staff only).
 *
 * @package PourBoard
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'pourboard/v1',
			'/boards',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => 'pourboard_rest_get',
					'permission_callback' => 'pourboard_rest_can_edit',
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => 'pourboard_rest_save',
					'permission_callback' => 'pourboard_rest_can_edit',
				),
			)
		);
	}
);

/**
 * Only staff who may edit boards.
 */
function pourboard_rest_can_edit(): bool {
	return current_user_can( pourboard_capability() );
}

/**
 * Boards and settings for the editor.
 *
 * @return array<string,mixed>
 */
function pourboard_editor_payload(): array {
	$boards = array();
	foreach ( pourboard_get_boards() as $b ) {
		$b['plan'] = pourboard_plan();
		$boards[]  = $b;
	}
	return array(
		'boards'   => $boards,
		'settings' => pourboard_settings(),
		'rev'      => pourboard_boards_rev(),
	);
}

/**
 * GET /pourboard/v1/boards.
 */
function pourboard_rest_get(): WP_REST_Response {
	return new WP_REST_Response( pourboard_editor_payload() );
}

/**
 * POST /pourboard/v1/boards {boards, settings}.
 *
 * @param WP_REST_Request $request Request.
 */
function pourboard_rest_save( WP_REST_Request $request ): WP_REST_Response {
	$body = $request->get_json_params();
	$body = is_array( $body ) ? $body : array();
	// Someone else saved since this editor loaded (two staff, or a phone and a laptop): refuse
	// rather than overwrite their change. The editor shows the latest boards and asks to redo.
	if ( isset( $body['rev'] ) && is_string( $body['rev'] ) && '' !== $body['rev'] && ! hash_equals( pourboard_boards_rev(), $body['rev'] ) ) {
		return new WP_REST_Response( pourboard_editor_payload(), 409 );
	}
	if ( isset( $body['boards'] ) ) {
		pourboard_save_boards( $body['boards'] );
	}
	if ( isset( $body['settings'] ) ) {
		pourboard_save_settings( $body['settings'] );
	}
	return new WP_REST_Response( pourboard_editor_payload() );
}
