<?php
namespace RTMKit\Dashboard\Admin;

defined( 'ABSPATH' ) || exit;

final class MenuLock {

	public static function plugins() {
		return array(
			'form-builder'  => 'romethemeform/rometheme-form.php',
			'woo-builder'   => 'rtm-woo/rtm-woo.php',
			'mega-menu'     => 'rtm-mega-menu/rtm-mega-menu.php',
			'popup-builder' => 'rtm-popup-builder/rtm-popup-builder.php',
		);
	}

	public static function locked() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$locked = array();
		foreach ( self::plugins() as $path => $plugin ) {
			if ( ! is_plugin_active( $plugin ) ) {
				$locked[] = $path;
			}
		}

		return $locked;
	}
}
