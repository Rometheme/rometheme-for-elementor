<?php
namespace RTMKit\Dashboard\TemplateKits;

defined( 'ABSPATH' ) || exit;

use RTMKit\Dashboard\Services\ReviewService;
use RTMKit\Dashboard\Support\Legacy;
use WP_Error;
use WP_REST_Request;

/**
 * Operasi pada template individual di dalam sebuah kit (list, import, hapus).
 */
final class KitTemplateService {

	private function key( $name ) {
		$name = str_replace( array( '–', '—', '−', '‒', '‐', '﹘', '﹣', '－' ), '-', (string) $name );
		$name = preg_replace( '/\p{Cf}+/u', '', $name );

		return strtolower( str_replace( ' ', '_', html_entity_decode( $name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	}

	private function type( $template ) {
		if ( 'global.json' === strtolower( basename( (string) ( $template['source'] ?? '' ) ) ) ) {
			return 'global-styles';
		}

		return (string) ( $template['metadata']['template_type'] ?? ( $template['type'] ?? '' ) );
	}

	private function item( $hash, $index, $template, $imported ) {
		$paths      = TemplateKitStorage::paths();
		$key        = $this->key( $template['name'] ?? '' );
		$post_id    = (int) ( $imported[ $key ] ?? 0 );
		$post_id    = $post_id && get_post( $post_id ) ? $post_id : 0;
		$screenshot = (string) ( $template['screenshot'] ?? '' );

		return array(
			'index'      => (int) $index,
			'name'       => (string) ( $template['name'] ?? '' ),
			'type'       => $this->type( $template ),
			'image'      => $screenshot ? $paths['url'] . $hash . '/' . ltrim( $screenshot, '/' ) : '',
			'previewUrl' => (string) ( $template['preview_url'] ?? '' ),
			'importedId' => $post_id,
			'editUrl'    => $post_id ? admin_url( 'post.php?post=' . $post_id . '&action=elementor' ) : '',
		);
	}

	private function strip_images( &$data ) {
		if ( ! is_array( $data ) ) {
			return;
		}

		foreach ( $data as &$value ) {
			if ( is_array( $value ) ) {
				$this->strip_images( $value );
			} elseif ( is_string( $value ) && 0 === strpos( $value, 'http' ) && preg_match( '/\.(jpe?g|png|gif|webp|svg)(\?.*)?$/i', $value ) ) {
				$value = ELEMENTOR_ASSETS_URL . 'images/placeholder.png';
			}
		}
	}

	private function sideload_masks( &$data ) {
		if ( ! is_array( $data ) ) {
			return;
		}

		foreach ( $data as &$item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			if ( ! empty( $item['_mask_image']['url'] ) ) {
				$attachment_id = media_sideload_image( $item['_mask_image']['url'], 0, null, 'id' );

				if ( ! is_wp_error( $attachment_id ) ) {
					$item['_mask_image']['id']     = $attachment_id;
					$item['_mask_image']['url']    = wp_get_attachment_url( $attachment_id );
					$item['_mask_image']['source'] = 'library';
				}
			} else {
				$this->sideload_masks( $item );
			}
		}
	}

	private function delete_post( $post_id ) {
		if ( 'kit' === get_post_meta( $post_id, '_elementor_template_type', true ) ) {
			remove_all_actions( 'before_delete_post' );
		}

		return (bool) wp_delete_post( $post_id, true );
	}

	public function get( WP_REST_Request $request ) {
		$hash     = sanitize_key( (string) $request['hash'] );
		$manifest = TemplateKitStorage::manifest( $hash );

		if ( is_wp_error( $manifest ) ) {
			return $manifest;
		}

		$imported  = TemplateKitStorage::imported( $hash );
		$templates = array();

		foreach ( array_values( $manifest['templates'] ) as $index => $template ) {
			if ( is_array( $template ) ) {
				$templates[] = $this->item( $hash, $index, $template, $imported );
			}
		}

		return rest_ensure_response(
			array(
				'hash'      => $hash,
				'name'      => (string) ( $manifest['title'] ?? $hash ),
				'templates' => $templates,
			)
		);
	}

	public function import( WP_REST_Request $request ) {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return new WP_Error( 'rtmkit_dashboard_no_elementor', __( 'Elementor is not active.', 'rometheme-for-elementor'), array( 'status' => 400 ) );
		}

		$hash     = sanitize_key( (string) $request['hash'] );
		$index    = (int) $request['index'];
		$manifest = TemplateKitStorage::manifest( $hash );

		if ( is_wp_error( $manifest ) ) {
			return $manifest;
		}

		$templates = array_values( $manifest['templates'] );
		$template  = $templates[ $index ] ?? null;
		$paths     = TemplateKitStorage::paths();
		$kit_dir   = realpath( $paths['dir'] . $hash );
		$source    = is_array( $template ) ? realpath( $paths['dir'] . $hash . '/' . ltrim( (string) ( $template['source'] ?? '' ), '/' ) ) : false;

		if ( ! $kit_dir || ! $source || 0 !== strpos( $source, $kit_dir . DIRECTORY_SEPARATOR ) || ! is_file( $source ) ) {
			return new WP_Error( 'rtmkit_dashboard_template_missing', __( 'Template file not found.', 'rometheme-for-elementor'), array( 'status' => 404 ) );
		}

		$data = json_decode( (string) file_get_contents( $source ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		if ( ! is_array( $data ) ) {
			return new WP_Error( 'rtmkit_dashboard_template_invalid', __( 'Template file is not valid JSON.', 'rometheme-for-elementor'), array( 'status' => 400 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		if ( false === $request['images'] ) {
			$this->strip_images( $data );
		}

		$this->sideload_masks( $data );

		$temp = wp_tempnam( 'rtmkit_' . $hash );
		file_put_contents( $temp, wp_json_encode( $data ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents

		$result = \Elementor\Plugin::$instance->templates_manager->get_source( 'local' )->import_template( basename( $temp ), $temp );

		if ( file_exists( $temp ) ) {
			wp_delete_file( $temp );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$post_id = (int) ( $result[0]['template_id'] ?? 0 );

		if ( ! $post_id ) {
			return new WP_Error( 'rtmkit_dashboard_import_failed', __( 'Elementor did not return the imported template.', 'rometheme-for-elementor'), array( 'status' => 500 ) );
		}

		$type = $this->type( $template );

		if ( 'global-styles' === $type ) {
			update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
			update_post_meta( $post_id, '_elementor_template_type', 'kit' );
			update_option( 'elementor_active_kit', $post_id );
			wp_update_post(
				array(
					'ID'         => $post_id,
					'post_title' => 'Kit Styles: ' . sanitize_text_field( (string) ( $manifest['title'] ?? $hash ) ),
				)
			);
		} else {
			do_action( 'rtmkit_templatekit_after_import', $post_id, $type, $request, $template, $manifest );
		}

		$imported = TemplateKitStorage::imported( $hash );
		$imported[ $this->key( $template['name'] ?? '' ) ] = $post_id;
		update_option( 'rtm_import_template_' . $hash, $imported );

		ReviewService::record_success_action( 'template-kit-imported' );

		return rest_ensure_response( $this->item( $hash, $index, $template, $imported ) );
	}

	public function delete( WP_REST_Request $request ) {
		$hash     = sanitize_key( (string) $request['hash'] );
		$id       = absint( $request['id'] );
		$imported = TemplateKitStorage::imported( $hash );
		$key      = array_search( $id, array_map( 'intval', $imported ), true );

		if ( false === $key ) {
			return new WP_Error( 'rtmkit_dashboard_not_found', __( 'Imported template not found.', 'rometheme-for-elementor'), array( 'status' => 404 ) );
		}

		if ( get_post( $id ) && ! $this->delete_post( $id ) ) {
			return new WP_Error( 'rtmkit_dashboard_delete_failed', __( 'Failed to delete the template.', 'rometheme-for-elementor'), array( 'status' => 500 ) );
		}

		unset( $imported[ $key ] );
		update_option( 'rtm_import_template_' . $hash, $imported );

		return rest_ensure_response( array( 'deleted' => $id ) );
	}
}
