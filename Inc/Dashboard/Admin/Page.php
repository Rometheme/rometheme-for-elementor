<?php
namespace RTMKit\Dashboard\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the admin page, body class, and React root mount point.
 */
final class Page {

	public function register() {
		add_action( 'admin_menu', array( $this, 'register_page' ), 99 );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
	}

	public static function takeover() {
		return (bool) apply_filters( 'rtmkit_dashboard_takeover', true );
	}

	public static function is_page() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

		return RTMKIT_DASHBOARD_SLUG === $page || ( 'rtmkit' === $page && self::takeover() );
	}

	public function register_page() {
		global $admin_page_hooks;

		if ( isset( $admin_page_hooks['rtmkit'] ) && self::takeover() ) {
			remove_all_actions( 'toplevel_page_rtmkit' );
			add_action( 'toplevel_page_rtmkit', array( $this, 'render' ) );
			return;
		}

		if ( isset( $admin_page_hooks['rtmkit'] ) ) {
			add_submenu_page(
				'rtmkit',
				__( 'RTMKit Dashboard', 'rometheme-for-elementor'),
				__( 'Dashboard (Dev)', 'rometheme-for-elementor'),
				'manage_options',
				RTMKIT_DASHBOARD_SLUG,
				array( $this, 'render' )
			);
			return;
		}

		add_menu_page(
			__( 'RTMKit Dashboard', 'rometheme-for-elementor'),
			__( 'RTMKit Dashboard', 'rometheme-for-elementor'),
			'manage_options',
			RTMKIT_DASHBOARD_SLUG,
			array( $this, 'render' ),
			'dashicons-admin-generic',
			59
		);
	}

	public function render() {
		echo '<div class="wrap rtmkit-notices"><hr class="wp-header-end"></div>';
		echo '<div id="my-plugin-root" class="rtmkit"></div>';
	}

	public function body_class( $classes ) {
		return self::is_page() ? $classes . ' rtmkit-page' : $classes;
	}
}
