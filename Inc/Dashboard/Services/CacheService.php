<?php
namespace RTMKit\Dashboard\Services;

defined( 'ABSPATH' ) || exit;

use RTMKit\Dashboard\Support\Legacy;

final class CacheService {

	public function clear() {
		if ( ! class_exists( '\RTMKit\Modules\Helper\CacheDebugger' ) ) {
			return Legacy::missing_error();
		}

		try {
			return rest_ensure_response( \RTMKit\Modules\Helper\CacheDebugger::instance()->clear_all_cache() );
		} catch ( \Exception $e ) {
			return new \WP_Error( 'rtmkit_dashboard_cache_failed', $e->getMessage(), array( 'status' => 500 ) );
		}
	}
}
