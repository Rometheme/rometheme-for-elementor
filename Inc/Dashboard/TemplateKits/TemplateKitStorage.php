<?php
namespace RTMKit\Dashboard\TemplateKits;

defined( 'ABSPATH' ) || exit;

use WP_Error;

/**
 * Filesystem and option storage access for installed template kits.
 */
final class TemplateKitStorage {

	public static function paths() {
		$upload_dir = wp_upload_dir();

		return array(
			'dir' => trailingslashit( $upload_dir['basedir'] ) . 'rometheme_template/',
			'url' => trailingslashit( $upload_dir['baseurl'] ) . 'rometheme_template/',
		);
	}

	public static function installed() {
		$installed = get_option( 'rtm_template_installed', array() );

		return is_array( $installed ) ? $installed : array();
	}

	public static function imported( $hash ) {
		$imported = get_option( 'rtm_import_template_' . $hash, array() );

		return is_array( $imported ) ? $imported : array();
	}

	public static function tmp_zip( $name ) {
		$paths = self::paths();
		$tmp   = $paths['dir'] . 'tmp/';

		if ( ! file_exists( $tmp ) ) {
			wp_mkdir_p( $tmp );
		}

		return $tmp . 'upload_' . $name . '.zip';
	}

	public static function manifest( $hash ) {
		$hash      = sanitize_key( (string) $hash );
		$installed = get_option( 'rtm_template_installed', array() );
		$paths     = self::paths();
		$file      = $paths['dir'] . $hash . '/manifest.json';

		if ( '' === $hash || ! is_array( $installed ) || ! isset( $installed[ $hash ] ) || ! file_exists( $file ) ) {
			return new WP_Error( 'rtmkit_dashboard_kit_missing', __( 'Template kit is not installed.', 'rometheme-for-elementor'), array( 'status' => 404 ) );
		}

		$manifest = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		if ( ! is_array( $manifest ) || empty( $manifest['templates'] ) || ! is_array( $manifest['templates'] ) ) {
			return new WP_Error( 'rtmkit_dashboard_kit_manifest', __( 'Template kit manifest is invalid.', 'rometheme-for-elementor'), array( 'status' => 500 ) );
		}

		return $manifest;
	}
}
