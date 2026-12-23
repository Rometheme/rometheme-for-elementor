<?php
namespace RTMKit\Dashboard\Services;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;

final class ReviewService {

	const RULE_VERSION            = '3.0.3';
	const MIN_ACTIVE_DAYS         = 7;
	const SNOOZE_DAYS             = 14;
	const MIN_WIDGET_PAGES        = 2;
	const OPTION_ACTIVATED_AT     = 'rtmkit_activated_at';
	const OPTION_ACTIVATED_CHECK  = 'rtmkit_activated_at_checked';
	const OPTION_RULE_LAUNCHED_AT = 'rtmkit_review_rule_launched_at';
	const OPTION_WIDGET_PAGES     = 'rtmkit_review_widget_pages';
	const META_DISMISSED          = 'rtmkit_review_dismissed';
	const META_DISMISS_REASON     = 'rtmkit_review_dismiss_reason';
	const META_SNOOZED_UNTIL      = 'rtmkit_review_snoozed_until';
	const META_LAST_ACTION_AT     = 'rtmkit_review_last_action_at';
	const META_TRIGGERS           = 'rtmkit_review_triggers';

	const ALLOWED_TRIGGERS = array(
		'template-kit-imported',
		'theme-builder-published',
		'widget-pages-threshold',
	);

	private static function detect_existing_activation_time() {
		global $wpdb;

		$oldest = $wpdb->get_var(
			"SELECT MIN(post_date_gmt) FROM {$wpdb->posts} WHERE post_type = 'rometheme_template' AND post_date_gmt != '0000-00-00 00:00:00'"
		);

		if ( ! is_string( $oldest ) || '' === $oldest ) {
			return 0;
		}

		$ts = strtotime( $oldest . ' UTC' );
		return $ts && $ts > 0 ? (int) $ts : 0;
	}

	public static function ensure_timestamps() {
		$now         = time();
		$activated   = (int) get_option( self::OPTION_ACTIVATED_AT, 0 );
		$rule_launch = (int) get_option( self::OPTION_RULE_LAUNCHED_AT, 0 );
		$checked     = (bool) get_option( self::OPTION_ACTIVATED_CHECK, false );

		if ( ! $rule_launch ) {
			$rule_launch = $now;
			update_option( self::OPTION_RULE_LAUNCHED_AT, $rule_launch, false );
		}

		if ( ! $activated || ( ! $checked && $activated >= $rule_launch ) ) {
			$detected  = self::detect_existing_activation_time();
			$activated = $detected > 0 && $detected < $now ? $detected : ( $activated ? $activated : $now );
			update_option( self::OPTION_ACTIVATED_AT, $activated, false );
			update_option( self::OPTION_ACTIVATED_CHECK, 1, false );
		} elseif ( ! $checked ) {
			update_option( self::OPTION_ACTIVATED_CHECK, 1, false );
		}
	}

	private static function normalize_seconds( $timestamp ) {
		$value = is_numeric( $timestamp ) ? (int) $timestamp : 0;
		if ( $value <= 0 ) {
			return 0;
		}
		return $value > 100000000000 ? (int) floor( $value / 1000 ) : $value;
	}

	private static function sanitize_triggers( $triggers ) {
		if ( ! is_array( $triggers ) ) {
			return array();
		}

		$clean = array();
		foreach ( $triggers as $trigger ) {
			$item = sanitize_key( (string) $trigger );
			if ( in_array( $item, self::ALLOWED_TRIGGERS, true ) && ! in_array( $item, $clean, true ) ) {
				$clean[] = $item;
			}
		}

		return $clean;
	}

	public static function record_success_action( $trigger, $user_id = 0 ) {
		self::ensure_timestamps();

		$trigger = sanitize_key( (string) $trigger );
		if ( ! in_array( $trigger, self::ALLOWED_TRIGGERS, true ) ) {
			return;
		}

		$uid = $user_id > 0 ? (int) $user_id : get_current_user_id();
		if ( $uid <= 0 ) {
			return;
		}

		if ( get_user_meta( $uid, self::META_DISMISSED, true ) ) {
			return;
		}

		$existing = self::sanitize_triggers( get_user_meta( $uid, self::META_TRIGGERS, true ) );
		if ( ! in_array( $trigger, $existing, true ) ) {
			$existing[] = $trigger;
		}

		update_user_meta( $uid, self::META_TRIGGERS, $existing );
		update_user_meta( $uid, self::META_LAST_ACTION_AT, time() );
	}

	private static function contains_rtmkit_widget( $elements ) {
		if ( ! is_array( $elements ) ) {
			return false;
		}

		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}

			if ( isset( $element['widgetType'] ) && is_string( $element['widgetType'] ) ) {
				$type = strtolower( $element['widgetType'] );
				if (
					0 === strpos( $type, 'rkit-' ) ||
					0 === strpos( $type, 'rtm-' ) ||
					0 === strpos( $type, 'rtmkit-' ) ||
					0 === strpos( $type, 'rform' )
				) {
					return true;
				}
			}

			if ( ! empty( $element['elements'] ) && self::contains_rtmkit_widget( $element['elements'] ) ) {
				return true;
			}
		}

		return false;
	}

	public static function on_elementor_save( $post_id, $editor_data = array() ) {
		$post_id = absint( $post_id );
		if ( ! $post_id || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$post = get_post( $post_id );
		if ( ! $post || 'rometheme_template' === $post->post_type || 'elementor_library' === $post->post_type ) {
			return;
		}

		if ( ! self::contains_rtmkit_widget( $editor_data ) ) {
			return;
		}

		self::ensure_timestamps();

		$pages = get_option( self::OPTION_WIDGET_PAGES, array() );
		$pages = is_array( $pages ) ? array_values( array_unique( array_map( 'absint', $pages ) ) ) : array();

		if ( ! in_array( $post_id, $pages, true ) ) {
			$pages[] = $post_id;
			update_option( self::OPTION_WIDGET_PAGES, $pages, false );
		}

		if ( count( $pages ) >= self::MIN_WIDGET_PAGES ) {
			self::record_success_action( 'widget-pages-threshold' );
		}
	}

	public static function script_data( $user_id = 0 ) {
		self::ensure_timestamps();

		$uid              = $user_id > 0 ? (int) $user_id : get_current_user_id();
		$activated_at     = (int) get_option( self::OPTION_ACTIVATED_AT, 0 );
		$rule_launched_at = (int) get_option( self::OPTION_RULE_LAUNCHED_AT, 0 );
		$pages            = get_option( self::OPTION_WIDGET_PAGES, array() );
		$widget_pages     = is_array( $pages ) ? count( $pages ) : 0;
		$dismissed        = $uid > 0 ? (bool) get_user_meta( $uid, self::META_DISMISSED, true ) : false;
		$dismiss_reason   = $uid > 0 ? sanitize_key( (string) get_user_meta( $uid, self::META_DISMISS_REASON, true ) ) : '';
		$snoozed_until    = $uid > 0 ? (int) get_user_meta( $uid, self::META_SNOOZED_UNTIL, true ) : 0;
		$last_action_at   = $uid > 0 ? (int) get_user_meta( $uid, self::META_LAST_ACTION_AT, true ) : 0;

		$data = array(
			'activatedAt'         => $activated_at,
			'ruleVersion'         => self::RULE_VERSION,
			'ruleLaunchedAt'      => $rule_launched_at,
			'minActiveDays'       => self::MIN_ACTIVE_DAYS,
			'snoozeDays'          => self::SNOOZE_DAYS,
			'minWidgetPages'      => self::MIN_WIDGET_PAGES,
			'widgetPagesCount'    => $widget_pages,
			'lastSuccessActionAt' => $last_action_at,
			'hasSuccessAction'    => $last_action_at >= $rule_launched_at && $last_action_at > 0,
			'dismissed'           => $dismissed,
			'snoozedUntil'        => $snoozed_until,
			'endpoint'            => '/rtmkit/v1/review',
		);

		if ( 'reviewed' === $dismiss_reason || 'declined' === $dismiss_reason ) {
			$data['dismissReason'] = $dismiss_reason;
		}

		return $data;
	}

	public function get() {
		return rest_ensure_response( self::script_data() );
	}

	public function save( WP_REST_Request $request ) {
		self::ensure_timestamps();

		$uid    = get_current_user_id();
		$action = sanitize_key( (string) $request['action'] );

		if ( $uid > 0 ) {
			if ( 'reviewed' === $action || 'declined' === $action ) {
				update_user_meta( $uid, self::META_DISMISSED, 1 );
				update_user_meta( $uid, self::META_DISMISS_REASON, $action );
				delete_user_meta( $uid, self::META_SNOOZED_UNTIL );
			} elseif ( 'snoozed' === $action ) {
				$snoozed = self::normalize_seconds( $request['snoozedUntil'] );
				if ( $snoozed <= time() ) {
					$snoozed = time() + self::SNOOZE_DAYS * DAY_IN_SECONDS;
				}
				update_user_meta( $uid, self::META_SNOOZED_UNTIL, $snoozed );
			} elseif ( 'triggered' === $action ) {
				$incoming = self::sanitize_triggers( $request['triggers'] );
				$existing = self::sanitize_triggers( get_user_meta( $uid, self::META_TRIGGERS, true ) );
				$merged   = array_values( array_unique( array_merge( $existing, $incoming ) ) );
				if ( ! empty( $merged ) ) {
					update_user_meta( $uid, self::META_TRIGGERS, $merged );
					update_user_meta( $uid, self::META_LAST_ACTION_AT, time() );
				}
			}
		}

		return rest_ensure_response( self::script_data( $uid ) );
	}
}
