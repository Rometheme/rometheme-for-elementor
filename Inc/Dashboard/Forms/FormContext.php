<?php
namespace RTMKit\Dashboard\Forms;

defined( 'ABSPATH' ) || exit;

use RTMKit\Dashboard\Support\Legacy;
use WP_Error;

/**
 * Guard checks and shared base data used by all form services.
 */
final class FormContext {

	public static function ready() {
		if ( ! class_exists( 'RomethemeForm' ) ) {
			return new WP_Error( 'rtmkit_dashboard_no_rtmform', __( 'RTM Form plugin is not active.', 'rometheme-for-elementor'), array( 'status' => 400 ) );
		}

		return true;
	}

	public static function base() {
		return array(
			'formReady'  => class_exists( 'RomethemeForm' ),
			'isPro'      => Legacy::is_pro(),
			'upgradeUrl' => Legacy::upgrade_url( 'banner.form_builder' ),
		);
	}
}
