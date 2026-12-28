<?php
namespace RTMKit\Dashboard\TemplateKits;

defined( 'ABSPATH' ) || exit;

use RTMKit\Dashboard\Support\Legacy;
use RTMKit\Dashboard\Support\RemoteCache;
use WP_Error;
use WP_REST_Request;

/**
 * Katalog, install, upload, dan hapus template kit.
 */
final class TemplateKitService {

	private function api() {
		if ( ! class_exists( '\RTMKit\Modules\Templatekits\TemplatekitAPI' ) || ! class_exists( '\RTMKit\Modules\Helper\APIHandler' ) ) {
			return Legacy::missing_error();
		}

		return \RTMKit\Modules\Templatekits\TemplatekitAPI::instance();
	}

	private function catalog( $refresh = false ) {
		$catalog = RemoteCache::remember(
			'templatekit_catalog_v2',
			function () {
				$data = \RTMKit\Modules\Templatekits\TemplatekitAPI::instance()->get_templatekit_catalog();
				return is_array( $data ) ? array_values( array_filter( $data, 'is_array' ) ) : $data;
			},
			$refresh
		);

		if ( is_wp_error( $catalog ) ) {
			return $catalog;
		}

		if ( ! is_array( $catalog ) ) {
			return new WP_Error( 'rtmkit_dashboard_catalog', __( 'Template kit catalogue is not available right now.', 'rometheme-for-elementor'), array( 'status' => 502 ) );
		}

		return $catalog;
	}

	private function categories( $api, $refresh = false ) {
		$categories = RemoteCache::remember(
			'templatekit_categories',
			function () use ( $api ) {
				$data = $api->get_template_categories();
				return is_array( $data ) && $data ? array_values( $data ) : null;
			},
			$refresh
		);

		return is_array( $categories ) ? $categories : array();
	}

	private function global_kits() {
		$posts = get_posts(
			array(
				'post_type'      => 'elementor_library',
				'posts_per_page' => -1,
				'post_status'    => 'any',
				'meta_key'       => '_elementor_template_type',
				'meta_value'     => 'kit',
			)
		);

		return array_map(
			function ( $post ) {
				$title = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );

				return array(
					'id'    => $post->ID,
					'title' => '' !== $title ? $title : sprintf( '#%d', $post->ID ),
				);
			},
			$posts
		);
	}

	private function extract( $zip_path, $id ) {
		$api    = \RTMKit\Modules\Templatekits\TemplatekitAPI::instance();
		$result = $api->template_extract_secure( $zip_path, $id, true );

		if ( file_exists( $zip_path ) ) {
			wp_delete_file( $zip_path );
		}

		if ( ! $result ) {
			$detail = method_exists( $api, 'get_last_extract_error' ) ? $api->get_last_extract_error() : '';
			$msg    = $detail
				? sprintf(
					/* translators: %s: extraction error detail. */
					__( 'Failed to extract the template kit: %s', 'rometheme-for-elementor' ),
					$detail
				)
				: __( 'Failed to extract the template kit.', 'rometheme-for-elementor' );
			return new WP_Error( 'rtmkit_dashboard_extract', $msg, array( 'status' => 500 ) );
		}

		return wp_hash( $id );
	}

	public function get( WP_REST_Request $request ) {
		$api = $this->api();

		if ( is_wp_error( $api ) ) {
			return $api;
		}

		$catalog = $this->catalog( (bool) $request['refresh'] );

		if ( is_wp_error( $catalog ) ) {
			return $catalog;
		}

		$installed = TemplateKitStorage::installed();
		$paths     = TemplateKitStorage::paths();
		$kits      = array();
		$known     = array();

		$include_pro = (bool) apply_filters( 'rtmkit_include_pro_templatekits', false );

		foreach ( $catalog as $index => $kit ) {
			$is_pro_kit = 'pro' === ( $kit['type'] ?? '' );
			if ( $is_pro_kit && ! $include_pro ) {
				continue;
			}

			$id   = (string) ( $kit['id'] ?? '' );
			$hash = wp_hash( $id );

			$known[ $hash ] = true;

			$kits[] = array(
				'id'         => $id,
				'hash'       => $hash,
				'name'       => (string) ( $kit['name'] ?? '' ),
				'category'   => (string) ( $kit['category'] ?? '' ),
				'isPro'      => $is_pro_kit,
				'downloads'  => (int) ( $kit['downloads'] ?? 0 ),
				'image'      => (string) ( $kit['image_preview'] ?? '' ),
				'previewUrl' => (string) ( $kit['preview_url'] ?? '' ),
				'installed'  => isset( $installed[ $hash ] ),
				'uploaded'   => false,
				'order'      => $index,
			);
		}

		foreach ( $installed as $hash => $entry ) {
			if ( isset( $known[ $hash ] ) ) {
				continue;
			}

			$manifest_file = $paths['dir'] . $hash . '/manifest.json';
			$manifest      = file_exists( $manifest_file ) ? json_decode( (string) file_get_contents( $manifest_file ), true ) : array();
			$manifest      = is_array( $manifest ) ? $manifest : array();
			$screenshot    = $manifest['templates'][0]['screenshot'] ?? '';

			$kits[] = array(
				'id'         => (string) ( $entry['template_id'] ?? $hash ),
				'hash'       => (string) $hash,
				'name'       => (string) ( $manifest['title'] ?? ( $entry['template_id'] ?? $hash ) ),
				'category'   => '',
				'isPro'      => false,
				'downloads'  => 0,
				'image'      => $screenshot ? $paths['url'] . $hash . '/' . ltrim( $screenshot, '/' ) : '',
				'previewUrl' => '',
				'installed'  => true,
				'uploaded'   => true,
				'order'      => count( $kits ),
			);
		}

		$categories = array_map(
			function ( $slug ) {
				return array(
					'id'    => (string) $slug,
					'title' => ucwords( str_replace( '-', ' ', (string) $slug ) ),
				);
			},
			$this->categories( $api, (bool) $request['refresh'] )
		);

		return rest_ensure_response(
			array(
				'isPro'      => Legacy::is_pro(),
				'upgradeUrl' => Legacy::upgrade_url( 'banner.templates' ),
				'categories' => array_values( $categories ),
				'kits'       => $kits,
				'globalKits' => $this->global_kits(),
				'activeKit'  => (int) get_option( 'elementor_active_kit' ),
			)
		);
	}

	public function install( WP_REST_Request $request ) {
		$api = $this->api();

		if ( is_wp_error( $api ) ) {
			return $api;
		}

		$id      = sanitize_text_field( (string) $request->get_param( 'id' ) );
		$catalog = $this->catalog();

		if ( is_wp_error( $catalog ) ) {
			return $catalog;
		}

		$kit = null;
		foreach ( $catalog as $item ) {
			if ( (string) ( $item['id'] ?? '' ) === $id ) {
				$kit = $item;
				break;
			}
		}

		if ( ! $kit ) {
			return new WP_Error( 'rtmkit_dashboard_kit_missing', __( 'Template kit not found.', 'rometheme-for-elementor'), array( 'status' => 404 ) );
		}

		if ( 'pro' === ( $kit['type'] ?? '' ) && ! Legacy::is_pro() ) {
			return new WP_Error( 'rtmkit_dashboard_kit_pro', __( 'This template kit requires RTMKit Pro.', 'rometheme-for-elementor'), array( 'status' => 403 ) );
		}

		$zip = $api->download_templatekit_archive( $id );

		if ( is_wp_error( $zip ) ) {
			return $zip;
		}

		if ( ! is_string( $zip ) || strlen( $zip ) < 4 || substr( $zip, 0, 2 ) !== 'PK' ) {
			return new WP_Error( 'rtmkit_dashboard_kit_download', __( 'Downloaded template kit is not a valid ZIP archive.', 'rometheme-for-elementor' ), array( 'status' => 502 ) );
		}

		if ( method_exists( $api, 'validate_zip_buffer' ) ) {
			$zip_check = $api->validate_zip_buffer( $zip );
			if ( is_wp_error( $zip_check ) ) {
				return $zip_check;
			}
		}

		$upload_dir = wp_upload_dir();
		$tmp_dir    = trailingslashit( $upload_dir['basedir'] ) . 'rometheme_template/tmp/';
		if ( ! file_exists( $tmp_dir ) ) {
			wp_mkdir_p( $tmp_dir );
		}

		$zip_path = $tmp_dir . 'rtmkit_' . wp_hash( $id ) . '_' . wp_generate_password( 8, false ) . '.zip';
		$written  = file_put_contents( $zip_path, $zip ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		if ( false === $written ) {
			return new WP_Error( 'rtmkit_dashboard_kit_download', __( 'Failed to write temporary template kit file.', 'rometheme-for-elementor' ), array( 'status' => 500 ) );
		}

		$hash = $this->extract( $zip_path, $id );

		if ( file_exists( $zip_path ) ) {
			wp_delete_file( $zip_path );
		}

		if ( is_wp_error( $hash ) ) {
			return $hash;
		}

		return rest_ensure_response( array( 'hash' => $hash ) );
	}

	public function upload( WP_REST_Request $request ) {
		$api = $this->api();

		if ( is_wp_error( $api ) ) {
			return $api;
		}

		$files = $request->get_file_params();
		$file  = $files['file'] ?? null;

		if ( ! $file || ! empty( $file['error'] ) || empty( $file['tmp_name'] ) ) {
			return new WP_Error( 'rtmkit_dashboard_no_file', __( 'No file uploaded.', 'rometheme-for-elementor'), array( 'status' => 400 ) );
		}

		if ( 'zip' !== strtolower( pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) ) ) {
			return new WP_Error( 'rtmkit_dashboard_not_zip', __( 'Only ZIP files are allowed.', 'rometheme-for-elementor'), array( 'status' => 400 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';

		$uploaded = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => array( 'zip' => 'application/zip' ),
			)
		);

		if ( ! is_array( $uploaded ) || ! empty( $uploaded['error'] ) || empty( $uploaded['file'] ) ) {
			return new WP_Error(
				'rtmkit_dashboard_upload',
				! empty( $uploaded['error'] ) ? sanitize_text_field( (string) $uploaded['error'] ) : __( 'Failed to save the uploaded file.', 'rometheme-for-elementor' ),
				array( 'status' => 500 )
			);
		}

		$zip_path = $uploaded['file'];
		$hash     = $this->extract( $zip_path, sanitize_file_name( (string) $file['name'] ) );

		if ( file_exists( $zip_path ) ) {
			wp_delete_file( $zip_path );
		}

		return is_wp_error( $hash ) ? $hash : rest_ensure_response( array( 'hash' => $hash ) );
	}

	public function save_global( WP_REST_Request $request ) {
		$kit = absint( $request->get_param( 'kit' ) );

		if ( 'elementor_library' !== get_post_type( $kit ) || 'kit' !== get_post_meta( $kit, '_elementor_template_type', true ) ) {
			return new WP_Error( 'rtmkit_dashboard_kit_invalid', __( 'Invalid global kit.', 'rometheme-for-elementor'), array( 'status' => 400 ) );
		}

		update_option( 'elementor_active_kit', $kit );

		return rest_ensure_response( array( 'activeKit' => $kit ) );
	}

	public function delete( WP_REST_Request $request ) {
		$hash      = sanitize_key( (string) $request['hash'] );
		$installed = TemplateKitStorage::installed();

		if ( '' === $hash || ! isset( $installed[ $hash ] ) ) {
			return new WP_Error( 'rtmkit_dashboard_kit_missing', __( 'Template kit is not installed.', 'rometheme-for-elementor'), array( 'status' => 404 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';

		$paths = TemplateKitStorage::paths();
		$dir   = $paths['dir'] . $hash;
		$fs    = new \WP_Filesystem_Direct( false );

		if ( is_dir( $dir ) && ! $fs->rmdir( $dir, true ) ) {
			return new WP_Error( 'rtmkit_dashboard_delete_failed', __( 'Failed to delete the template kit files.', 'rometheme-for-elementor'), array( 'status' => 500 ) );
		}

		unset( $installed[ $hash ] );
		update_option( 'rtm_template_installed', $installed );
		delete_option( 'rtm_import_template_' . $hash );

		return rest_ensure_response( array( 'deleted' => $hash ) );
	}
}
