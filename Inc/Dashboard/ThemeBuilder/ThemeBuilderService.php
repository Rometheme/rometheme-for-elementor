<?php
namespace RTMKit\Dashboard\ThemeBuilder;

defined( 'ABSPATH' ) || exit;

use RTMKit\Dashboard\Services\ReviewService;
use RTMKit\Dashboard\Support\BulkActions;
use RTMKit\Dashboard\Support\Legacy;
use RTMKit\Modules\Helper\Wpml;
use WP_Error;
use WP_Post;
use WP_REST_Request;

final class ThemeBuilderService {

	const POST_TYPE = 'rometheme_template';

	const SYNCED_META = array( 'rometheme_template_type', 'rometheme_template_active', 'rometheme_template_condition' );

	private function storage() {
		if ( ! Legacy::active() || ! class_exists( '\RTMKit\Modules\Themebuilder\ThemebuilderStorage' ) ) {
			return Legacy::missing_error();
		}

		return \RTMKit\Modules\Themebuilder\ThemebuilderStorage::instance();
	}

	private function page( WP_REST_Request $request ) {
		$page = sanitize_key( (string) $request['page'] );

		return $page ? $page : 'themebuilder';
	}

	private function scope( $page ) {
		$defaults = array(
			'themebuilder' => array( 'header', 'footer', 'single_post' ),
		);
		$scope    = $defaults[ $page ] ?? array();

		if ( class_exists( '\RTMKit\Modules\Menu' ) ) {
			foreach ( (array) \RTMKit\Modules\Menu::instance()->get_menus() as $group ) {
				if ( is_array( $group ) && ! empty( $group[ $page ]['themebuilder_scope'] ) ) {
					$scope = (array) $group[ $page ]['themebuilder_scope'];
					break;
				}
			}
		}

		$scope = (array) apply_filters( 'rtmkit_themebuilder_scope', $scope, $page );

		return array_values( array_unique( array_diff( array_map( 'sanitize_key', $scope ), array( 'all', 'form' ) ) ) );
	}

	private function types( $storage, $page ) {
		$registered = array();
		foreach ( (array) $storage->get_themebuilder() as $key => $item ) {
			$registered[ $item['name'] ?? $key ] = $item['title'] ?? '';
		}

		$types = array();
		foreach ( $this->scope( $page ) as $id ) {
			if ( ! isset( $registered[ $id ] ) ) {
				continue;
			}

			$title = $registered[ $id ];

			$types[] = array(
				'id'     => $id,
				'title'  => $title ? $title : ucwords( str_replace( '_', ' ', $id ) ),
				'locked' => false,
			);
		}

		return (array) apply_filters( 'rtmkit_themebuilder_types', $types, $page, $registered );
	}

	private function item( WP_Post $post, $storage, $titles, array $languages, array $group ) {
		$type = (string) get_post_meta( $post->ID, 'rometheme_template_type', true );
		if ( 'archive' === $type ) {
			$type = 'archive_post';
		}
		$conditions = get_post_meta( $post->ID, 'rometheme_template_condition', true );
		$edit_link  = (string) get_edit_post_link( $post->ID, 'raw' );
		$meta       = array();

		foreach ( $storage->get_extra_fields_for_type( $type ) as $key => $field ) {
			$meta[ $key ] = (string) get_post_meta( $post->ID, $field['meta_key'], true );
		}

		return array(
			'id'           => $post->ID,
			'title'        => html_entity_decode( get_the_title( $post ), ENT_QUOTES ),
			'type'         => $type,
			'typeLabel'    => $titles[ $type ] ?? ucwords( str_replace( '_', ' ', $type ) ),
			'active'       => 'true' === get_post_meta( $post->ID, 'rometheme_template_active', true ),
			'status'       => $post->post_status,
			'display'      => Conditions::display( $conditions ),
			'conditions'   => is_array( $conditions ) ? $conditions : (object) array(),
			'meta'         => (object) $meta,
			'author'       => get_the_author_meta( 'display_name', $post->post_author ),
			'date'         => get_the_date( 'Y/m/d h:i a', $post ),
			'month'        => get_the_date( 'Y-m', $post ),
			'monthLabel'   => get_the_date( 'F Y', $post ),
			'editUrl'      => $edit_link,
			'elementorUrl' => $this->elementor_url( $post->ID ),
			'lang'         => Wpml::post_language( $post->ID, self::POST_TYPE ),
			'langs'        => array_values( array_intersect( wp_list_pluck( $languages, 'code' ), array_keys( $group['ids'] ) ) ),
			'group'        => $group['members'],
			'translations' => $this->translations( $post->ID, $languages, $group['ids'] ),
		);
	}

	private function group_translations( array $posts ) {
		if ( ! Wpml::is_active() ) {
			return array_map(
				function ( $post ) {
					return array(
						'post'    => $post,
						'ids'     => array(),
						'members' => array( $post->ID ),
					);
				},
				$posts
			);
		}

		$by_id = array();
		foreach ( $posts as $post ) {
			$by_id[ $post->ID ] = $post;
		}

		$default = Wpml::default_language();
		$seen    = array();
		$groups  = array();

		foreach ( $posts as $post ) {
			if ( isset( $seen[ $post->ID ] ) ) {
				continue;
			}

			$translations = Wpml::translations( $post->ID, self::POST_TYPE );
			$ids          = array_filter(
				$translations['ids'] ?? array(),
				function ( $id ) use ( $by_id, $post ) {
					return isset( $by_id[ $id ] ) && $by_id[ $id ]->post_status === $post->post_status;
				}
			);

			$lang = Wpml::post_language( $post->ID, self::POST_TYPE );
			if ( '' !== $lang ) {
				$ids[ $lang ] = $post->ID;
			}

			$members = $ids ? array_values( array_unique( $ids ) ) : array( $post->ID );
			foreach ( $members as $member ) {
				$seen[ $member ] = true;
			}

			$representative = ( $default && isset( $ids[ $default ] ) ) ? $ids[ $default ] : $post->ID;

			$groups[] = array(
				'post'    => $by_id[ $representative ],
				'ids'     => $ids,
				'members' => $members,
			);
		}

		return $groups;
	}

	private function expand_group( array $ids ) {
		$expanded = array();

		foreach ( array_map( 'absint', $ids ) as $id ) {
			$expanded[ $id ] = $id;

			$translations = Wpml::translations( $id, self::POST_TYPE );
			foreach ( $translations['ids'] ?? array() as $translation_id ) {
				$expanded[ $translation_id ] = $translation_id;
			}
		}

		return array_values( array_filter( $expanded ) );
	}

	private function elementor_url( $post_id ) {
		$edit_link = (string) get_edit_post_link( $post_id, 'raw' );

		return $edit_link ? str_replace( 'action=edit', 'action=elementor', $edit_link ) : '';
	}

	private function translations( $post_id, array $languages, array $ids ) {
		if ( ! $languages ) {
			return array();
		}

		$list = array();

		foreach ( $languages as $language ) {
			$id = $ids[ $language['code'] ] ?? 0;

			$list[] = array(
				'lang' => $language['code'],
				'id'   => $id,
				'url'  => $id ? $this->elementor_url( $id ) : TranslationRedirect::url( $post_id, $language['code'] ),
			);
		}

		return $list;
	}

	private function extra_fields( $storage ) {
		$fields = array();

		foreach ( $storage->get_extra_fields() as $key => $field ) {
			$fields[] = array(
				'key'         => (string) $key,
				'label'       => $field['label'] ?? (string) $key,
				'type'        => ( $field['type'] ?? 'text' ) === 'url' ? 'url' : 'text',
				'placeholder' => $field['placeholder'] ?? '',
				'description' => $field['description'] ?? '',
				'types'       => array_values( (array) ( $field['types'] ?? array() ) ),
			);
		}

		return $fields;
	}

	public function get( WP_REST_Request $request ) {
		$storage = $this->storage();
		if ( is_wp_error( $storage ) ) {
			return $storage;
		}

		$types   = $this->types( $storage, $this->page( $request ) );
		$allowed = array();
		$titles  = array();

		foreach ( $types as $type ) {
			$titles[ $type['id'] ] = $type['title'];
			if ( ! $type['locked'] ) {
				$allowed[] = $type['id'];
			}
		}

		$query_types = in_array( 'archive_post', $allowed, true ) ? array_merge( $allowed, array( 'archive' ) ) : $allowed;
		$posts       = $query_types
			? get_posts(
				array(
					'post_type'      => 'rometheme_template',
					'lang'           => '',
					'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
					'posts_per_page' => -1,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'meta_query'     => array(
						array(
							'key'     => 'rometheme_template_type',
							'value'   => $query_types,
							'compare' => 'IN',
						),
					),
				)
			)
			: array();

		$languages = Wpml::languages();

		return rest_ensure_response(
			array(
				'isPro'          => Legacy::is_pro(),
				'languages'       => $languages,
				'defaultLanguage' => Wpml::default_language(),
				'upgradeUrl'     => Legacy::upgrade_url( 'banner.themebuilder' ),
				'hasWooCommerce' => class_exists( 'WooCommerce' ),
				'types'          => $types,
				'fields'         => $this->extra_fields( $storage ),
				'items'          => array_map(
					function ( $group ) use ( $storage, $titles, $languages ) {
						return $this->item( $group['post'], $storage, $titles, $languages, $group );
					},
					$this->group_translations( $posts )
				),
			)
		);
	}

	public function save( WP_REST_Request $request ) {
		$storage = $this->storage();
		if ( is_wp_error( $storage ) ) {
			return $storage;
		}

		$id    = absint( $request['id'] );
		$type  = sanitize_key( $request['type'] );
		$title = sanitize_text_field( $request['title'] );

		$allowed = wp_list_pluck(
			array_filter(
				$this->types( $storage, $this->page( $request ) ),
				function ( $item ) {
					return ! $item['locked'];
				}
			),
			'id'
		);

		if ( '' === $title ) {
			return new WP_Error( 'rtmkit_dashboard_invalid', __( 'Template title is required.', 'rometheme-for-elementor'), array( 'status' => 400 ) );
		}
		if ( ! in_array( $type, $allowed, true ) ) {
			return new WP_Error( 'rtmkit_dashboard_invalid', __( 'Template type is not available.', 'rometheme-for-elementor'), array( 'status' => 400 ) );
		}

		if ( $id ) {
			$post = get_post( $id );
			if ( ! $post || 'rometheme_template' !== $post->post_type ) {
				return new WP_Error( 'rtmkit_dashboard_not_found', __( 'Template not found.', 'rometheme-for-elementor'), array( 'status' => 404 ) );
			}
			$result = wp_update_post(
				array(
					'ID'         => $id,
					'post_title' => $title,
				),
				true
			);
		} else {
			$result = wp_insert_post(
				array(
					'post_author' => get_current_user_id(),
					'post_title'  => $title,
					'post_type'   => 'rometheme_template',
					'post_status' => 'publish',
				),
				true
			);
		}

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'rtmkit_dashboard_save_failed', $result->get_error_message(), array( 'status' => 500 ) );
		}

		$id         = (int) $result;
		$conditions = Conditions::sanitize( (array) $request['conditions'] );

		if ( ! absint( $request['id'] ) ) {
			Wpml::set_post_language( $id, self::POST_TYPE, sanitize_key( (string) $request['lang'] ) );
		}

		update_post_meta( $id, 'rometheme_template_type', $type );
		update_post_meta( $id, 'rometheme_template_active', $request['active'] ? 'true' : 'false' );
		update_post_meta( $id, '_elementor_template_type', 'error_404' === $type || '404' === $type ? 'error-404' : $type );

		if ( $conditions['include'] || $conditions['exclude'] ) {
			update_post_meta( $id, 'rometheme_template_condition', $conditions );
		} else {
			delete_post_meta( $id, 'rometheme_template_condition' );
		}

		$posted = (array) $request['meta'];
		foreach ( $storage->get_extra_fields_for_type( $type ) as $key => $field ) {
			$value = $storage->sanitize_extra_field( $field, $posted[ $key ] ?? '' );
			if ( '' === $value ) {
				delete_post_meta( $id, $field['meta_key'] );
			} else {
				update_post_meta( $id, $field['meta_key'], $value );
			}
		}

		Wpml::sync_meta( $id, self::POST_TYPE, self::SYNCED_META );

		if ( ! empty( $request['active'] ) ) {
			ReviewService::record_success_action( 'theme-builder-published' );
		}

		$response = $this->get( $request );

		if ( $response instanceof \WP_REST_Response ) {
			$data            = (array) $response->get_data();
			$data['savedId'] = $id;
			$response->set_data( $data );
		}

		return $response;
	}

	public function active( WP_REST_Request $request ) {
		$id   = absint( $request['id'] );
		$post = get_post( $id );

		if ( ! $post || 'rometheme_template' !== $post->post_type ) {
			return new WP_Error( 'rtmkit_dashboard_not_found', __( 'Template not found.', 'rometheme-for-elementor'), array( 'status' => 404 ) );
		}

		update_post_meta( $id, 'rometheme_template_active', $request['active'] ? 'true' : 'false' );
		Wpml::sync_meta( $id, self::POST_TYPE, array( 'rometheme_template_active' ) );

		if ( ! empty( $request['active'] ) ) {
			ReviewService::record_success_action( 'theme-builder-published' );
		}

		return rest_ensure_response(
			array(
				'id'     => $id,
				'active' => (bool) $request['active'],
			)
		);
	}

	public function bulk( WP_REST_Request $request ) {
		$processed = BulkActions::run( 'rometheme_template', $request['action'], $this->expand_group( (array) $request['ids'] ) );
		$response  = $this->get( $request );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data              = $response->get_data();
		$data['processed'] = $processed;

		return rest_ensure_response( $data );
	}

	public function lookup( WP_REST_Request $request ) {
		$kind     = sanitize_key( $request['kind'] );
		$taxonomy = 'tag' === $kind ? 'post_tag' : $kind;
		$results  = array();

		if ( 'author' === $kind ) {
			$users = get_users(
				array(
					'number'  => 100,
					'orderby' => 'display_name',
					'fields'  => array( 'ID', 'display_name' ),
				)
			);
			foreach ( $users as $user ) {
				$results[] = array(
					'value' => (string) $user->ID,
					'label' => $user->display_name,
				);
			}
		} elseif ( taxonomy_exists( $taxonomy ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'number'     => 100,
				)
			);
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				$results[] = array(
					'value' => (string) $term->term_id,
					'label' => html_entity_decode( $term->name, ENT_QUOTES ),
				);
			}
		} elseif ( post_type_exists( $kind ) ) {
			$posts = get_posts(
				array(
					'post_type'      => $kind,
					'post_status'    => 'publish',
					'posts_per_page' => 100,
					'orderby'        => 'title',
					'order'          => 'ASC',
				)
			);
			foreach ( $posts as $post ) {
				$results[] = array(
					'value' => (string) $post->ID,
					'label' => html_entity_decode( get_the_title( $post ), ENT_QUOTES ),
				);
			}
		}

		return rest_ensure_response( $results );
	}
}
