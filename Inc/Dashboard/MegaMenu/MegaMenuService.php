<?php
namespace RTMKit\Dashboard\MegaMenu;

defined( 'ABSPATH' ) || exit;

use RTMKit\Dashboard\Support\BulkActions;
use RTMKit\Dashboard\Support\Legacy;
use WP_Error;
use WP_REST_Request;

final class MegaMenuService {

	private function ready() {
		return class_exists( '\RTMMegaMenu\Cpt\MegaMenuCpt' );
	}

	private function is_pro() {
		return class_exists( '\RTMMegaMenu\License' ) && \RTMMegaMenu\License::is_pro();
	}

	private function guard() {
		if ( ! $this->ready() ) {
			return new WP_Error( 'rtmkit_dashboard_no_megamenu', __( 'RTM Mega Menu plugin is not active.', 'rometheme-for-elementor'), array( 'status' => 400 ) );
		}
		if ( ! $this->is_pro() ) {
			return new WP_Error( 'rtmkit_dashboard_locked', __( 'Mega Menu Builder requires an active Pro license.', 'rometheme-for-elementor'), array( 'status' => 403 ) );
		}

		return true;
	}

	private function usage() {
		$menus = array();
		$usage = array();

		foreach ( wp_get_nav_menus() as $menu ) {
			$menus[] = array(
				'id'   => (int) $menu->term_id,
				'name' => $menu->name,
			);
			foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $item ) {
				if ( ! empty( $item->menu_item_parent ) ) {
					continue;
				}
				$panel = absint( get_post_meta( $item->ID, '_rtm_mmb_panel_id', true ) );
				if ( ! $panel ) {
					continue;
				}
				if ( ! isset( $usage[ $panel ][ $menu->term_id ] ) ) {
					$usage[ $panel ][ $menu->term_id ] = array(
						'id'    => (int) $menu->term_id,
						'name'  => $menu->name,
						'items' => array(),
					);
				}
				$usage[ $panel ][ $menu->term_id ]['items'][] = $item->title;
			}
		}

		return array( $menus, $usage );
	}

	public function get() {
		$base = array(
			'available'  => $this->ready(),
			'isPro'      => $this->is_pro(),
			'upgradeUrl' => Legacy::upgrade_url( 'banner.mega_menu' ),
			'menus'      => array(),
			'items'      => array(),
		);

		if ( ! $base['available'] || ! $base['isPro'] ) {
			return rest_ensure_response( $base );
		}

		list( $menus, $usage ) = $this->usage();

		$posts = get_posts(
			array(
				'post_type'      => 'rtm_mega_menu',
				'post_status'    => array( 'publish', 'draft', 'trash' ),
				'posts_per_page' => -1,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$items = array();
		foreach ( $posts as $post ) {
			$items[] = array(
				'id'           => $post->ID,
				'title'        => html_entity_decode( get_the_title( $post ), ENT_QUOTES ),
				'status'       => $post->post_status,
				'menus'        => array_values( $usage[ $post->ID ] ?? array() ),
				'author'       => get_the_author_meta( 'display_name', $post->post_author ),
				'elementorUrl' => admin_url( 'post.php?post=' . $post->ID . '&action=elementor' ),
			) + BulkActions::post_dates( $post );
		}

		$base['menus'] = $menus;
		$base['items'] = $items;

		return rest_ensure_response( $base );
	}

	public function save( WP_REST_Request $request ) {
		$guard = $this->guard();
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}

		$id     = absint( $request['id'] );
		$title  = sanitize_text_field( $request['title'] );
		$status = $request['active'] ? 'publish' : 'draft';

		if ( '' === $title ) {
			return new WP_Error( 'rtmkit_dashboard_invalid', __( 'Mega menu title is required.', 'rometheme-for-elementor'), array( 'status' => 400 ) );
		}

		if ( $id ) {
			$post = get_post( $id );
			if ( ! $post || 'rtm_mega_menu' !== $post->post_type ) {
				return new WP_Error( 'rtmkit_dashboard_not_found', __( 'Mega menu not found.', 'rometheme-for-elementor'), array( 'status' => 404 ) );
			}
			$result = wp_update_post(
				array(
					'ID'          => $id,
					'post_title'  => $title,
					'post_status' => 'trash' === $post->post_status ? 'trash' : $status,
				),
				true
			);
		} else {
			$result = wp_insert_post(
				array(
					'post_type'   => 'rtm_mega_menu',
					'post_title'  => $title,
					'post_status' => $status,
				),
				true
			);
			if ( ! is_wp_error( $result ) ) {
				update_post_meta( $result, '_elementor_edit_mode', 'builder' );
			}
		}

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'rtmkit_dashboard_save_failed', $result->get_error_message(), array( 'status' => 500 ) );
		}

		$data            = $this->get()->get_data();
		$data['savedId'] = (int) $result;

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

		$processed         = BulkActions::run( 'rtm_mega_menu', $request['action'], (array) $request['ids'] );
		$data              = $this->get()->get_data();
		$data['processed'] = $processed;

		return rest_ensure_response( $data );
	}
}
