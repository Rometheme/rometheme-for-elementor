<?php
namespace RTMKit\Dashboard\ThemeBuilder;

defined( 'ABSPATH' ) || exit;

use RTMKit\Modules\Helper\Wpml;

final class TranslationRedirect {

	const ACTION = 'rtmkit_add_translation';

	public function register() {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	public static function url( $post_id, $code ) {
		return add_query_arg(
			array(
				'action'   => self::ACTION,
				'post'     => absint( $post_id ),
				'lang'     => $code,
				'_wpnonce' => wp_create_nonce( self::ACTION . '_' . absint( $post_id ) ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	public function handle() {
		$post_id = absint( $_GET['post'] ?? 0 );
		$code    = sanitize_key( (string) ( $_GET['lang'] ?? '' ) );

		check_admin_referer( self::ACTION . '_' . $post_id );

		$post = get_post( $post_id );

		if ( ! $post || ThemeBuilderService::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'Template not found.', 'rometheme-for-elementor' ), '', array( 'response' => 404 ) );
		}

		if ( ! in_array( $code, wp_list_pluck( Wpml::languages(), 'code' ), true ) ) {
			wp_die( esc_html__( 'Language is not available.', 'rometheme-for-elementor' ), '', array( 'response' => 400 ) );
		}

		if ( '' === Wpml::post_language( $post_id, $post->post_type ) ) {
			$default = Wpml::default_language();
			Wpml::set_post_language( $post_id, $post->post_type, $default ? $default : $code );
		}

		$translations = Wpml::translations( $post_id, $post->post_type );
		$target       = $translations['ids'][ $code ] ?? 0;

		if ( $target ) {
			$edit_link = (string) get_edit_post_link( $target, 'raw' );
			wp_safe_redirect( str_replace( 'action=edit', 'action=elementor', $edit_link ) );
			exit;
		}

		wp_safe_redirect( Wpml::add_translation_url( $post_id, $post->post_type, $code ) );
		exit;
	}
}
