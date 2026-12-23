<?php
namespace RTMKit\Dashboard\Admin;

defined( 'ABSPATH' ) || exit;

use RTMKit\Dashboard\Services\ReviewService;
use RTMKit\Dashboard\Support\Legacy;

final class Assets {

	public function register() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	public function enqueue() {
		if ( ! Page::is_page() ) {
			return;
		}

		$url = RTM_KIT_URL . 'build/';
		$dir = RTM_KIT_DIR . 'build/';

		$base_ver = defined( 'RTM_KIT_VERSION' ) ? RTM_KIT_VERSION : '1.0.0';
		$js_ver   = file_exists( $dir . 'app.js' ) ? $base_ver . '.' . filemtime( $dir . 'app.js' ) : $base_ver;
		$css_ver  = file_exists( $dir . 'app.css' ) ? $base_ver . '.' . filemtime( $dir . 'app.css' ) : $base_ver;

		wp_enqueue_script(
			'rtmkit-dashboard-app',
			$url . 'app.js',
			array( 'react', 'wp-element', 'wp-components', 'wp-data', 'wp-api-fetch', 'wp-i18n', 'wp-hooks' ),
			$js_ver,
			true
		);

		do_action( 'rtmkit_dashboard_enqueue_assets' );

		wp_enqueue_style(
			'rtmkit-bricolage-grotesque',
			RTM_KIT_URL . 'assets/css/bricolage-grotesque.css',
			array(),
			$base_ver
		);

		wp_enqueue_style(
			'rtmkit-dashboard-app',
			$url . 'app.css',
			array( 'wp-components', 'rtmkit-bricolage-grotesque' ),
			$css_ver
		);

		$this->enqueue_icon_styles();

		wp_set_script_translations( 'rtmkit-dashboard-app', 'rometheme-for-elementor', RTM_KIT_DIR . 'languages' );

		wp_add_inline_script(
			'rtmkit-dashboard-app',
			'window.RTMKIT_DASHBOARD = ' . wp_json_encode( $this->script_data() ) . '; window.MY_PLUGIN = window.RTMKIT_DASHBOARD;',
			'before'
		);
	}

	private function enqueue_icon_styles() {
		if ( defined( 'RTM_KIT_URL' ) && defined( 'RTM_KIT_DIR' ) ) {
			foreach ( array( 'rtmicons', 'rtm-icon-woo' ) as $icon_css ) {
				if ( file_exists( trailingslashit( RTM_KIT_DIR ) . 'assets/css/' . $icon_css . '.css' ) ) {
					wp_enqueue_style(
						'rtmkit-dashboard-' . $icon_css,
						trailingslashit( RTM_KIT_URL ) . 'assets/css/' . $icon_css . '.css',
						array(),
						defined( 'RTM_KIT_VERSION' ) ? RTM_KIT_VERSION : null
					);
				}
			}
		}

		if ( defined( 'ELEMENTOR_ASSETS_URL' ) ) {
			wp_enqueue_style(
				'rtmkit-dashboard-eicons',
				ELEMENTOR_ASSETS_URL . 'lib/eicons/css/elementor-icons.min.css',
				array(),
				defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : null
			);
		}
	}

	private function script_data() {
		return array(
			'restUrl'     => esc_url_raw( rest_url() ),
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			'adminUrl'    => admin_url(),
			'pluginUrl'   => RTM_KIT_URL,
			'version'     => defined( 'RTM_KIT_VERSION' ) ? RTM_KIT_VERSION : '',
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'legacyNonce' => Legacy::active() ? wp_create_nonce( 'rtmkit_nonce' ) : '',
			'lockedMenus' => MenuLock::locked(),
			'language'    => \RTMKit\Modules\Helper\Wpml::current_language(),
			'review'      => ReviewService::script_data(),
		);
	}
}
