<?php
namespace RTMKit\Dashboard\Services;

defined( 'ABSPATH' ) || exit;

use RTMKit\Dashboard\Support\Legacy;
use RTMKit\Dashboard\Support\Safe;
use WP_Error;
use WP_REST_Request;

final class WidgetService {

	private static $addon_map = null;

	private static function required_slugs( $required ) {
		return array_values( array_filter( array_map( 'sanitize_key', array_map( 'strval', (array) $required ) ) ) );
	}

	public static function addon_map( $widgets = null ) {
		if ( null === self::$addon_map ) {
			self::$addon_map = array();
			$file            = defined( 'RTM_KIT_DIR' ) ? RTM_KIT_DIR . 'metadata/rtmwp.json' : '';
			$bundled         = $file && file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array();

			foreach ( (array) $bundled as $key => $widget ) {
				if ( is_array( $widget ) && ! empty( $widget['plugin_required'] ) ) {
					self::$addon_map[ (string) $key ] = self::required_slugs( $widget['plugin_required'] );
				}
			}
		}

		$map = self::$addon_map;

		foreach ( (array) $widgets as $key => $widget ) {
			if ( is_array( $widget ) && ! empty( $widget['plugin_required'] ) ) {
				$map[ (string) $key ] = self::required_slugs( $widget['plugin_required'] );
			}
		}

		return $map;
	}

	private function storage() {
		if ( ! class_exists( '\RTMKit\Modules\Widgets\WidgetStorage' ) ) {
			return Legacy::missing_error();
		}

		return \RTMKit\Modules\Widgets\WidgetStorage::instance();
	}

	private function option_name( $type ) {
		if ( 'pro' === $type ) {
			return 'rkit-widget-pro-options';
		}

		if ( 'form' === $type ) {
			return 'rform-widget-options';
		}

		return 'rkit-widget-options';
	}

	private function lock( $storage, $widget ) {
		$pro  = Legacy::is_pro();
		$lock = Safe::call(
			$storage,
			'get_widget_lock',
			'pro' === ( $widget['type'] ?? '' ) && ! $pro ? 'upgrade' : '',
			$widget
		);

		if ( $lock && 'form' === ( $widget['category'] ?? '' ) && 'pro' === ( $widget['type'] ?? '' ) ) {
			return 'formpro';
		}

		return $lock ? (string) $lock : '';
	}

	public function get() {
		$storage = $this->storage();

		if ( is_wp_error( $storage ) ) {
			return $storage;
		}

		$options = $storage->get_widget_options();
		$widgets = array();
		$data    = (array) $storage->get_widget_data();
		$addons  = self::addon_map( $data );

		foreach ( $data as $key => $widget ) {
			if ( ! is_array( $widget ) ) {
				continue;
			}

			$free_post = (bool) Safe::call( $storage, 'uses_free_single_post', false, (string) $key );
			$is_pro_widget = 'pro' === ( $widget['type'] ?? '' ) && ! $free_post && ! Safe::call( $storage, 'is_free_single_post', false, (string) $key );
			$lock      = $free_post ? '' : $this->lock( $storage, $widget );

			if ( ( $is_pro_widget || 'upgrade' === $lock || 'formpro' === $lock ) && ! Legacy::is_pro() ) {
				continue;
			}

			$widgets[] = array(
				'key'       => (string) $key,
				'name'      => (string) ( $widget['name'] ?? $key ),
				'icon'      => (string) ( $widget['icon'] ?? '' ),
				'category'  => (string) ( $widget['category'] ?? '' ),
				'isPro'     => 'pro' === ( $widget['type'] ?? '' ) && ! $free_post && ! Safe::call( $storage, 'is_free_single_post', false, (string) $key ),
				'isNew'     => ! empty( $widget['is_new'] ),
				'isPopular' => ! empty( $widget['is_popular'] ),
				'lock'      => $lock,
				'active'    => $free_post ? (bool) Safe::call( $storage, 'is_free_single_post_enabled', true, (string) $key ) : ( '' === $lock && (bool) ( $options[ $key ]['status'] ?? true ) ),
				'docsUrl'   => (string) ( $widget['docsURL'] ?? '' ),
				'demoUrl'   => (string) Safe::call( $storage, 'get_demo_url', $widget['demoURL'] ?? '', (string) $key, $widget ),
				'addons'    => $addons[ (string) $key ] ?? array(),
			);
		}

		usort(
			$widgets,
			function ( $a, $b ) {
				return strcasecmp( $a['name'], $b['name'] );
			}
		);

		return rest_ensure_response(
			array(
				'isPro'      => Legacy::is_pro(),
				'upgradeUrl' => Legacy::upgrade_url( 'banner.widgets' ),
				'items'      => $widgets,
				'addonNames' => (array) apply_filters( 'rtmkit_addon_names', array() ),
			)
		);
	}

	public function save( WP_REST_Request $request ) {
		$storage = $this->storage();

		if ( is_wp_error( $storage ) ) {
			return $storage;
		}

		$input   = (array) $request->get_param( 'items' );
		$data    = $storage->get_widget_data();
		$updates = array();
		$saved   = array();

		foreach ( $input as $key => $status ) {
			$key = sanitize_key( $key );

			if ( ! isset( $data[ $key ] ) || ! is_array( $data[ $key ] ) ) {
				continue;
			}

			$free_post = (bool) Safe::call( $storage, 'uses_free_single_post', false, $key );

			if ( ! $free_post && $this->lock( $storage, $data[ $key ] ) ) {
				continue;
			}

			$option = $free_post ? 'rkit-widget-options' : $this->option_name( $data[ $key ]['type'] ?? 'free' );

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
