<?php
namespace RTMKit\Dashboard\Services;

defined( 'ABSPATH' ) || exit;

use RTMKit\Dashboard\Support\Legacy;
use RTMKit\Dashboard\Support\Safe;
use WP_REST_Request;

final class ExtensionService {

	private function group( $module ) {
		if ( ! empty( $module['required'] ) && 0 === strpos( (string) $module['required'], 'woocommerce/' ) ) {
			return '';
		}

		$category = $module['category'] ?? '';

		if ( 'gsap' === $category ) {
			return 'gsap';
		}

		return in_array( $category, array( 'extension', 'other' ), true ) ? 'general' : '';
	}

	private function all() {
		if ( ! class_exists( '\RTMKit\Modules\Storage' ) ) {
			return Legacy::missing_error();
		}

		include_once ABSPATH . 'wp-admin/includes/plugin.php';

		$is_pro    = Legacy::is_pro();
		$available = class_exists( '\RTMKit\Modules\Extensions\ExtensionStorage' )
			? array_column( \RTMKit\Modules\Extensions\ExtensionStorage::instance()->get_available_extensions(), 'name' )
			: array();
		$list      = array();

		foreach ( \RTMKit\Modules\Storage::instance()->get_all_modules() as $key => $module ) {
			$group = is_array( $module ) ? $this->group( $module ) : '';

			if ( '' === $group ) {
				continue;
			}

			$key   = (string) $key;
			$addon = (string) apply_filters( 'rtmkit_extension_addon_slug', '', $key, $module );
			$lock  = '';

			if ( 'pro' === ( $module['type'] ?? '' ) && ! $is_pro ) {
				$lock = 'upgrade';
			} elseif ( '' !== $addon && ! is_plugin_active( $addon . '/' . $addon . '.php' ) ) {
				$lock = 'addon';
			} elseif ( 'extension' === ( $module['category'] ?? '' ) && ! in_array( $key, $available, true ) ) {
				$lock = 'unavailable';
			}

			$list[ $key ] = array(
				'module' => $module,
				'group'  => $group,
				'lock'   => $lock,
				'addon'  => $addon,
			);
		}

		return $list;
	}

	public function get() {
		$list = $this->all();

		if ( is_wp_error( $list ) ) {
			return $list;
		}

		$options = \RTMKit\Modules\Storage::instance()->get_module_option();
		$items   = array();

		foreach ( $list as $key => $entry ) {
			$module = $entry['module'];
			$addon  = (string) ( $entry['addon'] ?? '' );

			$items[] = array(
				'key'       => (string) $key,
				'name'      => (string) ( $module['name'] ?? $key ),
				'icon'      => (string) ( $module['icon'] ?? '' ),
				'category'  => $entry['group'],
				'addons'    => '' !== $addon ? array( $addon ) : array(),
				'isPro'     => 'pro' === ( $module['type'] ?? '' ),
				'isNew'     => ! empty( $module['is_new'] ),
				'isPopular' => ! empty( $module['is_popular'] ),
				'lock'      => $entry['lock'],
				'active'    => '' === $entry['lock'] && ! empty( $options[ $key ]['status'] ),
				'docsUrl'   => (string) ( $module['docsURL'] ?? '' ),
				'demoUrl'   => (string) ( $module['previewURL'] ?? '' ),
			);
		}

		usort(
			$items,
			function ( $a, $b ) {
				return array( $a['isPro'], strtolower( $a['name'] ) ) <=> array( $b['isPro'], strtolower( $b['name'] ) );
			}
		);

		return rest_ensure_response(
			array(
				'isPro'      => Legacy::is_pro(),
				'upgradeUrl' => Legacy::upgrade_url( 'banner.modules' ),
				'items'      => $items,
			)
		);
	}

	public function save( WP_REST_Request $request ) {
		$list = $this->all();

		if ( is_wp_error( $list ) ) {
			return $list;
		}

		$updates = array();
		$saved   = array();

		foreach ( (array) $request->get_param( 'items' ) as $key => $status ) {
			$key = sanitize_key( $key );

			if ( ! isset( $list[ $key ] ) || '' !== $list[ $key ]['lock'] ) {
				continue;
			}

			$option = 'pro' === ( $list[ $key ]['module']['type'] ?? '' ) ? 'rtm_modules_pro' : 'rtm_modules';

			$updates[ $option ][ $key ] = rest_sanitize_boolean( $status );
		}

		foreach ( $updates as $option => $statuses ) {
			$current = get_option( $option, array() );
			$current = is_array( $current ) ? $current : array();

			foreach ( $statuses as $key => $status ) {
				$current[ $key ]['status'] = $status;
				$saved[ $key ]             = $status;
			}

			update_option( $option, $current );
		}

		if ( $saved && class_exists( '\RTMKit\Modules\Helper\CacheManager' ) ) {
			\RTMKit\Modules\Helper\CacheManager::instance()->clear_all();
		}

		return rest_ensure_response( array( 'items' => (object) $saved ) );
	}
}
