<?php
namespace RTMKit\Dashboard\Support;

defined( 'ABSPATH' ) || exit;

use WP_Post;

final class BulkActions {

	public static function post_dates( WP_Post $post ) {
		return array(
			'date'       => get_the_date( 'Y/m/d h:i a', $post ),
			'month'      => get_the_date( 'Y-m', $post ),
			'monthLabel' => get_the_date( 'F Y', $post ),
		);
	}

	public static function run( $post_type, $action, $ids ) {
		$ids       = array_unique( array_filter( array_map( 'absint', (array) $ids ) ) );
		$processed = 0;

		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post || $post_type !== $post->post_type ) {
				continue;
			}

			$is_trash = 'trash' === $post->post_status;
			$is_spam  = RTMKIT_DASHBOARD_SPAM === $post->post_status;

			switch ( $action ) {
				case 'spam':
				case 'unspam':
					$target = 'spam' === $action ? RTMKIT_DASHBOARD_SPAM : 'publish';
					if ( ! $is_trash && ( 'spam' === $action ) !== $is_spam && current_user_can( 'edit_post', $id ) ) {
						$processed += self::update_status( $id, $target );
					}
					break;
				case 'publish':
				case 'draft':
					if ( ! $is_trash && current_user_can( 'edit_post', $id ) ) {
						$processed += self::update_status( $id, $action );
					}
					break;
				case 'trash':
					if ( ! $is_trash && current_user_can( 'delete_post', $id ) && wp_trash_post( $id ) ) {
						++$processed;
					}
					break;
				case 'restore':
					add_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10, 3 );
					if ( $is_trash && current_user_can( 'delete_post', $id ) && wp_untrash_post( $id ) ) {
						++$processed;
					}
					remove_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10 );
					break;
				case 'delete':
					if ( $is_trash && current_user_can( 'delete_post', $id ) && wp_delete_post( $id, true ) ) {
						++$processed;
					}
					break;
			}
		}

		return $processed;
	}

	private static function update_status( $id, $status ) {
		$result = wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => $status,
			),
			true
		);

		return is_wp_error( $result ) ? 0 : 1;
	}
}
