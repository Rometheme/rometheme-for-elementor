<?php
namespace RTMKit\Dashboard\Support;

defined( 'ABSPATH' ) || exit;

use WP_Error;

/**
 * Jembatan ke plugin RTMKit inti (\RTMKit\Core\Plugin).
 */
final class Legacy {

	public static function active() {
		return class_exists( '\RTMKit\Core\Plugin' );
	}

	public static function is_pro() {
		return self::active() && \RTMKit\Core\Plugin::instance()->pro_is_active();
	}

	public static function linked_account() {
		if ( ! self::active() || ! \RTMKit\Core\Plugin::instance()->is_linked_account() ) {
			return '';
		}

		$account = \RTMKit\Core\Plugin::instance()->get_linked_account_info( 'payload.connected_account' );

		return is_string( $account ) ? $account : '';
	}

	public static function upgrade_url( $placement ) {
		return function_exists( 'rtmkit_upgrade_url' ) ? rtmkit_upgrade_url( $placement ) : 'https://wordpress.org/support/plugin/rometheme-for-elementor/';
	}

	public static function missing_error() {
		return new WP_Error( 'rtmkit_dashboard_no_legacy', __( 'Plugin RTMKit tidak aktif.', 'rometheme-for-elementor'), array( 'status' => 400 ) );
	}
}
