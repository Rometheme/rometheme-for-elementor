<?php
namespace RTMKit\Dashboard\Services;

defined( 'ABSPATH' ) || exit;

use RTMKit\Dashboard\Support\Formatter;
use RTMKit\Dashboard\Support\Legacy;

final class OverviewService {

	public function get() {
		$legacy   = Legacy::active();
		$sys_info = $legacy && class_exists( '\RTMKit\Modules\SystemInfo' ) ? \RTMKit\Modules\SystemInfo::instance()->get_system_info() : array();
		$sys_info = wp_parse_args(
			$sys_info,
			array(
				'elementor' => did_action( 'elementor/loaded' ) > 0,
				'php'       => array(
					'PHP_version' => phpversion(),
				),
				'wordpress' => array( 'memory_limit' => WP_MEMORY_LIMIT ),
			)
		);

		$php_version  = (string) ( $sys_info['php']['PHP_version'] ?? '0' );
		$wp_version   = (string) get_bloginfo( 'version' );
		$memory_limit = (string) ( $sys_info['wordpress']['memory_limit'] ?? '0' );

		return rest_ensure_response(
			array(
				'userName'     => wp_get_current_user()->display_name,
				'license'      => function_exists( 'rtmkit_license_label' ) ? rtmkit_license_label() : 'Free',
				'isPro'        => Legacy::is_pro(),
				'legacyActive' => $legacy,
				'account'      => Legacy::linked_account(),
				'upgradeUrls'  => array(
					'header' => Legacy::upgrade_url( 'dashboard.header' ),
					'card'   => Legacy::upgrade_url( 'dashboard.card' ),
					'addon'  => function_exists( 'rtmkit_upgrade_url' ) ? rtmkit_upgrade_url( 'addons.card', 'store' ) : 'https://wordpress.org/support/plugin/rometheme-for-elementor/',
				),
				'addons'       => $this->addons(),
				'systems'      => array(
					array(
						'title' => 'Plugin Required',
						'desc'  => 'Elementor',
						'ok'    => (bool) $sys_info['elementor'],
					),
					array(
						'title' => 'PHP Version',
						'desc'  => $php_version,
						'ok'    => version_compare( $php_version, '7.4.5' ) >= 0,
					),
					array(
						'title' => 'WordPress Version',
						'desc'  => $wp_version,
						'ok'    => version_compare( $wp_version, '6.0.0', '>=' ),
					),
					array(
						'title' => 'WP Memory Limit',
						'desc'  => Formatter::size( $memory_limit ),
						'ok'    => intval( $memory_limit ) >= 256,
					),
				),
			)
		);
	}

	private function addons() {
		return (array) apply_filters( 'rtmkit_overview_addons', array() );
	}
}
