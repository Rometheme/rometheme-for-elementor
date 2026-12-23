<?php
namespace RTMKit\Dashboard\Support;

defined( 'ABSPATH' ) || exit;

final class Permissions {

	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	public static function can_install() {
		return current_user_can( 'manage_options' ) && current_user_can( 'install_plugins' ) && current_user_can( 'activate_plugins' );
	}
}
