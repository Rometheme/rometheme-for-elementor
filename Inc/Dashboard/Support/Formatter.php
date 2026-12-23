<?php
namespace RTMKit\Dashboard\Support;

defined( 'ABSPATH' ) || exit;

final class Formatter {

	public static function size( $value ) {
		$value = trim( (string) $value );

		if ( preg_match( '/^(\d+(?:\.\d+)?)\s*([KMGT])B?$/i', $value, $m ) ) {
			return $m[1] . ' ' . strtoupper( $m[2] ) . 'B';
		}

		return $value;
	}

	public static function plain_text( $html ) {
		$text = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES | ENT_HTML5, get_bloginfo( 'charset' ) );

		return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $text ) );
	}

	public static function version_label( $version ) {
		return preg_replace( '/^v\.?/i', '', trim( (string) $version ) );
	}

	public static function version_options( $versions ) {
		$options = array();

		foreach ( (array) $versions as $raw ) {
			$label = self::version_label( $raw );

			if ( '' === $label || ! preg_match( '/^\d+(\.\d+)*$/', $label ) ) {
				continue;
			}

			$options[ $label ] = array(
				'value' => (string) $raw,
				'label' => $label,
			);
		}

		uksort(
			$options,
			function ( $a, $b ) {
				return version_compare( $b, $a );
			}
		);

		return array_values( array_slice( $options, 0, 15 ) );
	}
}
