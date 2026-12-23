<?php
namespace RTMKit\Dashboard\Support;

defined( 'ABSPATH' ) || exit;

/**
 * 6-hour transient cache with stale-data fallback when fetching fails.
 */
final class RemoteCache {

	public static function remember( $key, $fetch, $refresh = false ) {
		$transient = 'rtmkit_dashboard_' . $key;
		$cached    = get_transient( $transient );

		if ( ! $refresh && is_array( $cached ) ) {
			return $cached;
		}

		$data = call_user_func( $fetch );

		if ( is_wp_error( $data ) || ! is_array( $data ) ) {
			$stale = get_option( $transient . '_stale' );
			return is_array( $stale ) ? $stale : $data;
		}

		set_transient( $transient, $data, 6 * HOUR_IN_SECONDS );
		update_option( $transient . '_stale', $data, false );

		return $data;
	}
}
