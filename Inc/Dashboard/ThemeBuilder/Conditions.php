<?php
namespace RTMKit\Dashboard\ThemeBuilder;

defined( 'ABSPATH' ) || exit;

/**
 * Label, tampilan, dan sanitasi kondisi tampil theme builder.
 */
final class Conditions {

	public static function labels() {
		return array(
			'entire'      => 'Entire Site',
			'all'         => 'Entire Site',
			'front_page'  => 'Front Page',
			'error_404'   => '404 Page',
			'archives'    => array(
				'all'          => 'All Archives',
				'author'       => 'Author Archive',
				'search'       => 'Search Results',
				'post_archive' => 'Post Archive',
				'categories'   => 'Categories',
				'tags'         => 'Tags',
			),
			'singular'    => array(
				'all'           => 'All Singular',
				'front_page'    => 'Front Page',
				'posts'         => 'Posts',
				'post_category' => 'Post Category',
				'post_tag'      => 'Post Tag',
				'post_author'   => 'Post Author',
				'pages'         => 'Pages',
				'page_author'   => 'Page by Author',
				'author'        => 'By Author',
			),
			'woocommerce' => array(
				'shop'               => 'Shop Page',
				'product_archive'    => 'Product Archive',
				'single_product'     => 'Single Product',
				'product_categories' => 'Product Categories',
				'product_tags'       => 'Product Tags',
				'product_author'     => 'Product by Author',
			),
		);
	}

	public static function display( $conditions ) {
		$map    = self::labels();
		$labels = array();

		if ( is_array( $conditions ) && ! empty( $conditions['include'] ) ) {
			foreach ( (array) $conditions['include'] as $rule ) {
				$page = is_array( $rule ) ? ( $rule['page'] ?? '' ) : $rule;
				if ( is_array( $rule ) && ! empty( $rule['sub'] ) && is_array( $rule['sub'] ) ) {
					foreach ( array_keys( $rule['sub'] ) as $sub ) {
						if ( ! empty( $map[ $page ][ $sub ] ) ) {
							$labels[] = $map[ $page ][ $sub ];
						}
					}
				} elseif ( isset( $map[ $page ] ) && is_string( $map[ $page ] ) ) {
					$labels[] = $map[ $page ];
				}
			}
		}

		return $labels ? array_values( array_unique( $labels ) ) : array( 'Entire Site' );
	}

	public static function sanitize( $conditions ) {
		$clean = array(
			'include' => array(),
			'exclude' => array(),
		);

		foreach ( array( 'include', 'exclude' ) as $group ) {
			if ( empty( $conditions[ $group ] ) || ! is_array( $conditions[ $group ] ) ) {
				continue;
			}
			foreach ( $conditions[ $group ] as $rule ) {
				$page = sanitize_key( is_array( $rule ) ? ( $rule['page'] ?? '' ) : $rule );
				if ( ! $page ) {
					continue;
				}
				$entry = array( 'page' => $page );
				if ( is_array( $rule ) && ! empty( $rule['sub'] ) && is_array( $rule['sub'] ) ) {
					$sub = self::sanitize_sub( $rule['sub'] );
					if ( $sub ) {
						$entry['sub'] = $sub;
					}
				}
				$clean[ $group ][] = $entry;
			}
		}

		return $clean;
	}

	private static function sanitize_sub( $rule_sub ) {
		$sub = array();

		foreach ( $rule_sub as $key => $value ) {
			$key = sanitize_key( $key );
			if ( ! $key ) {
				continue;
			}
			if ( is_array( $value ) ) {
				$sub[ $key ] = array_values( array_map( 'strval', array_filter( array_map( 'absint', $value ) ) ) );
			} elseif ( true === $value || 'true' === $value || '' === $value ) {
				$sub[ $key ] = true;
			} else {
				$sub[ $key ] = (string) absint( $value );
			}
		}

		return $sub;
	}
}
