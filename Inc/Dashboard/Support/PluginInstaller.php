<?php
namespace RTMKit\Dashboard\Support;

defined( 'ABSPATH' ) || exit;

use WP_Error;

final class PluginInstaller {

	/**
	 * Install a plugin from a ZIP package or URL and activate it.
	 * If the plugin is currently active, it is deactivated first and re-activated if installation fails.
	 *
	 * @param string $package     ZIP file path or download URL.
	 * @param string $plugin_file Plugin basename path relative to the plugins directory.
	 * @return true|WP_Error
	 */
	public static function install( $package, $plugin_file ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

		WP_Filesystem();

		$was_active = is_plugin_active( $plugin_file );

		if ( $was_active ) {
			deactivate_plugins( $plugin_file, true );
		}

		$skin     = new \Automatic_Upgrader_Skin();
		$upgrader = new \Plugin_Upgrader( $skin );
		$result   = $upgrader->install( $package, array( 'overwrite_package' => true ) );

		if ( ( is_wp_error( $result ) || ! $result ) && $was_active && file_exists( WP_PLUGIN_DIR . '/' . $plugin_file ) ) {
			activate_plugin( $plugin_file );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! $result ) {
			return new WP_Error( 'rtmkit_dashboard_install', implode( ' ', (array) $skin->get_upgrade_messages() ), array( 'status' => 500 ) );
		}

		wp_clean_plugins_cache();

		$activate = activate_plugin( $plugin_file );

		return is_wp_error( $activate ) ? $activate : true;
	}
}
