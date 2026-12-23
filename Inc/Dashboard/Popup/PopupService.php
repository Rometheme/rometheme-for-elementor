<?php
namespace RTMKit\Dashboard\Popup;

defined( 'ABSPATH' ) || exit;

use RTMKit\Dashboard\Support\BulkActions;
use RTMKit\Dashboard\Support\Legacy;
use WP_Error;
use WP_REST_Request;

final class PopupService {

	private function ready() {
		return class_exists( '\RTMPopupBuilder\Cpt\PopupCpt' ) && class_exists( '\RTMPopupBuilder\Admin\Ajax' );
	}

	private function is_pro() {
		return class_exists( '\RTMPopupBuilder\License' ) && \RTMPopupBuilder\License::is_pro();
	}

	private function guard() {
		if ( ! $this->ready() ) {
			return new WP_Error( 'rtmkit_dashboard_no_popup', __( 'RTM Popup Builder plugin is not active.', 'rometheme-for-elementor'), array( 'status' => 400 ) );
		}
		if ( ! $this->is_pro() ) {
			return new WP_Error( 'rtmkit_dashboard_locked', __( 'Popup Builder requires an active Pro license.', 'rometheme-for-elementor'), array( 'status' => 403 ) );
		}

		return true;
	}

	public function get() {
		$base = array(
			'available'  => $this->ready(),
			'isPro'      => $this->is_pro(),
			'upgradeUrl' => Legacy::upgrade_url( 'banner.popup_builder' ),
			'newUrl'     => '',
			'items'      => array(),
		);

		if ( ! $base['available'] || ! $base['isPro'] ) {
			return rest_ensure_response( $base );
		}

		$posts = get_posts(
			array(
				'post_type'      => \RTMPopupBuilder\Cpt\PopupCpt::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'trash' ),
				'posts_per_page' => -1,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$has_canvas    = method_exists( '\RTMPopupBuilder\Cpt\PopupCpt', 'canvas_url' );
		$has_triggers  = class_exists( '\RTMPopupBuilder\Triggers' );
		$has_shortcode = class_exists( '\RTMPopupBuilder\Frontend\Shortcode' );

		$items = array();
		foreach ( $posts as $post ) {
			$id   = (int) $post->ID;
			$data = \RTMPopupBuilder\Cpt\PopupCpt::get_data( $id );

			$items[] = array(
				'id'           => $id,
				'title'        => html_entity_decode( get_the_title( $post ), ENT_QUOTES ),
				'status'       => $post->post_status,
				'layout'       => (string) ( $data['position']['type'] ?? 'center' ),
				'conditions'   => array_values( (array) ( $data['conditions'] ?? array() ) ),
				'instances'    => $has_triggers ? \RTMPopupBuilder\Triggers::summary( (array) ( $data['trigger'] ?? array() ) ) : '',
				'author'       => get_the_author_meta( 'display_name', $post->post_author ),
				'shortcode'    => $has_shortcode ? \RTMPopupBuilder\Frontend\Shortcode::tag_for( $id ) : sprintf( '[rtm_popup id="%d"]', $id ),
				'elementorUrl' => \RTMPopupBuilder\Cpt\PopupCpt::editor_url( $id ),
				'canvasUrl'    => $has_canvas ? \RTMPopupBuilder\Cpt\PopupCpt::canvas_url( $id ) : '',
				'previewUrl'   => add_query_arg( 'rtm_pb_preview', $id, home_url( '/' ) ),
				'duplicateUrl' => \RTMPopupBuilder\Admin\Ajax::action_url( 'duplicate', $id ),
				'exportUrl'    => \RTMPopupBuilder\Admin\Ajax::action_url( 'export', $id ),
			) + BulkActions::post_dates( $post );
		}

		$base['newUrl'] = \RTMPopupBuilder\Admin\Ajax::action_url( 'new' );
		$base['items']  = $items;

		return rest_ensure_response( $base );
	}

	public function save( WP_REST_Request $request ) {
		$guard = $this->guard();
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}

		$id    = absint( $request['id'] );
		$title = sanitize_text_field( $request['title'] );
		$post  = get_post( $id );

		if ( '' === $title ) {
			return new WP_Error( 'rtmkit_dashboard_invalid', __( 'Popup title is required.', 'rometheme-for-elementor'), array( 'status' => 400 ) );
		}
		if ( ! $post || \RTMPopupBuilder\Cpt\PopupCpt::POST_TYPE !== $post->post_type ) {
			return new WP_Error( 'rtmkit_dashboard_not_found', __( 'Popup not found.', 'rometheme-for-elementor'), array( 'status' => 404 ) );
		}
		if ( ! current_user_can( 'edit_post', $id ) ) {
			return new WP_Error( 'rtmkit_dashboard_forbidden', __( 'You are not allowed to edit this popup.', 'rometheme-for-elementor'), array( 'status' => 403 ) );
		}

		$result = wp_update_post(
			array(
				'ID'          => $id,
				'post_title'  => $title,
				'post_status' => 'trash' === $post->post_status ? 'trash' : ( $request['active'] ? 'publish' : 'draft' ),
			),
			true
		);

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'rtmkit_dashboard_save_failed', $result->get_error_message(), array( 'status' => 500 ) );
		}

		$data            = $this->get()->get_data();
		$data['savedId'] = $id;

		return rest_ensure_response( $data );
	}

	public function bulk( WP_REST_Request $request ) {
		$guard = $this->guard();
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}
		if ( in_array( $request['action'], array( 'spam', 'unspam' ), true ) ) {
			return new WP_Error( 'rtmkit_dashboard_invalid', __( 'Unsupported action.', 'rometheme-for-elementor'), array( 'status' => 400 ) );
		}

		$processed         = BulkActions::run( \RTMPopupBuilder\Cpt\PopupCpt::POST_TYPE, $request['action'], (array) $request['ids'] );
		$data              = $this->get()->get_data();
		$data['processed'] = $processed;

		return rest_ensure_response( $data );
	}
}
