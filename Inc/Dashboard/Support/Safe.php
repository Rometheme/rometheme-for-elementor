<?php
namespace RTMKit\Dashboard\Support;

defined( 'ABSPATH' ) || exit;

final class Safe {

	/**
	 * Call a method on an object if it exists; otherwise return the fallback value.
	 *
	 * @param mixed  $object   Target object.
	 * @param string $method   Method name.
	 * @param mixed  $fallback Fallback value if the method cannot be called.
	 * @param mixed  ...$args  Arguments to pass to the method.
	 * @return mixed
	 */
	public static function call( $object, $method, $fallback = null, ...$args ) {
		return is_object( $object ) && method_exists( $object, $method ) ? $object->$method( ...$args ) : $fallback;
	}
}
