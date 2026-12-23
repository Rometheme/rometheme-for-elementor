<?php
namespace RTMKit\Dashboard\Forms;

defined('ABSPATH') || exit;

use RTMKit\Dashboard\Support\BulkActions;
use WP_Error;
use WP_REST_Request;

final class FormService
{

	private function entry_counts()
	{
		global $wpdb;

		$rows = $wpdb->get_results(
			"SELECT pm.meta_value AS form_id, COUNT(*) AS total
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			WHERE pm.meta_key = 'rform-entri-form-id' AND p.post_type = 'romethemeform_entry' AND p.post_status NOT IN ('trash', 'rform_spam')
			GROUP BY pm.meta_value"
		);

		$counts = array();
		foreach ((array) $rows as $row) {
			$counts[(int) $row->form_id] = (int) $row->total;
		}

		return $counts;
	}

	private const PLACEMENTS_TRANSIENT = 'rtmkit_form_placements_v1';

	public static function clear_placements_cache()
	{
		delete_transient(self::PLACEMENTS_TRANSIENT);
	}

	private function placements()
	{
		$cached = get_transient(self::PLACEMENTS_TRANSIENT);
		if (is_array($cached)) {
			return $cached;
		}

		global $wpdb;

		$found = array();
		$add = function ($form_id, $post_id) use (&$found) {
			$found[(int) $form_id][(int) $post_id] = true;
		};

		$elementor = $wpdb->get_results(
			"SELECT pm.post_id, pm.meta_value
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			WHERE pm.meta_key = '_elementor_data' AND pm.meta_value LIKE '%form-control%'
			AND p.post_status = 'publish' AND p.post_type NOT IN ('revision', 'romethemeform_form', 'romethemeform_entry')"
		);
		foreach ((array) $elementor as $row) {
			if (preg_match_all('/"form-control"\s*:\s*"?(\d+)"?/', $row->meta_value, $m)) {
				foreach ($m[1] as $form_id) {
					$add($form_id, $row->post_id);
				}
			}
		}

		$content = $wpdb->get_results(
			"SELECT ID, post_content FROM {$wpdb->posts}
			WHERE post_content LIKE '%[rform%' AND post_status = 'publish' AND post_type NOT IN ('revision', 'romethemeform_form')"
		);
		foreach ((array) $content as $row) {
			if (preg_match_all('/\[rform[^\]]*form_id=["\']?(\d+)/', $row->post_content, $m)) {
				foreach ($m[1] as $form_id) {
					$add($form_id, $row->ID);
				}
			}
		}

		$placements = array();
		foreach ($found as $form_id => $posts) {
			foreach (array_keys($posts) as $post_id) {
				$placements[$form_id][] = array(
					'id' => $post_id,
					'title' => html_entity_decode(get_the_title($post_id), ENT_QUOTES),
					'url' => (string) get_permalink($post_id),
				);
			}
		}

		set_transient(self::PLACEMENTS_TRANSIENT, $placements, 30 * MINUTE_IN_SECONDS);

		return $placements;
	}

	private function json_meta($post_id, $key)
	{
		$raw = get_post_meta($post_id, $key, true);
		$data = is_string($raw) ? json_decode($raw, true) : $raw;

		return is_array($data) ? $data : null;
	}

	private function settings_of($post_id)
	{
		$confirm = $this->json_meta($post_id, 'rtform_email_confirmation');
		$notif = $this->json_meta($post_id, 'rtform_email_notification');

		return array(
			'entryTitle' => (string) get_post_meta($post_id, 'rtform_form_entry_title', true),
			'successMessage' => (string) get_post_meta($post_id, 'rtform_form_success_message', true),
			'requireLogin' => 'true' === (string) get_post_meta($post_id, 'rtform_form_restricted', true),
			'confirmation' => array(
				'enabled' => null !== $confirm,
				'subject' => (string) ($confirm['email_subject'] ?? ''),
				'from' => (string) ($confirm['email_from'] ?? ''),
				'replyTo' => (string) ($confirm['email_replyto'] ?? ''),
				'message' => rawurldecode((string) ($confirm['thankyou_msg'] ?? '')),
			),
			'notification' => array(
				'enabled' => null !== $notif,
				'subject' => (string) ($notif['notif_subject'] ?? ''),
				'to' => (string) ($notif['notif_email_to'] ?? ''),
				'from' => (string) ($notif['notif_email_from'] ?? ''),
				'message' => rawurldecode((string) ($notif['admin_note'] ?? '')),
			),
		);
	}

	private function persist_settings($id, $settings)
	{
		$confirm = (array) ($settings['confirmation'] ?? array());
		$notif = (array) ($settings['notification'] ?? array());

		update_post_meta($id, 'rtform_form_entry_title', sanitize_text_field($settings['entryTitle'] ?? ''));
		update_post_meta($id, 'rtform_form_success_message', sanitize_text_field($settings['successMessage'] ?? ''));
		update_post_meta($id, 'rtform_form_restricted', !empty($settings['requireLogin']) ? 'true' : '');
		if (!get_post_meta($id, 'rtform_shortcode', true)) {
			update_post_meta($id, 'rtform_shortcode', '[rform form_id=' . $id . ']');
		}

		if (!empty($confirm['enabled'])) {
			update_post_meta(
				$id,
				'rtform_email_confirmation',
				wp_json_encode(
					array(
						'email_subject' => sanitize_text_field($confirm['subject'] ?? ''),
						'email_from' => sanitize_email($confirm['from'] ?? ''),
						'email_replyto' => sanitize_email($confirm['replyTo'] ?? ''),
						'thankyou_msg' => wp_kses_post($confirm['message'] ?? ''),
					)
				)
			);
		} else {
			delete_post_meta($id, 'rtform_email_confirmation');
		}

		if (!empty($notif['enabled'])) {
			update_post_meta(
				$id,
				'rtform_email_notification',
				wp_json_encode(
					array(
						'notif_subject' => sanitize_text_field($notif['subject'] ?? ''),
						'notif_email_to' => sanitize_text_field($notif['to'] ?? ''),
						'notif_email_from' => sanitize_email($notif['from'] ?? ''),
						'admin_note' => wp_kses_post($notif['message'] ?? ''),
					)
				)
			);
		} else {
			delete_post_meta($id, 'rtform_email_notification');
		}
	}


	public function get()
	{
		global $wpdb;

		$base = FormContext::base();

		if (!$base['formReady']) {
			return rest_ensure_response(
				$base + array(
					'items' => array(),
					'language_available' => false,
					'languages' => array(),
				)
			);
		}

		$statuses = array(
			'publish',
			'draft',
			'pending',
			'private',
			'future',
			'trash',
		);

		/*
		 * IDs are read with direct SQL instead of get_posts(): Polylang/WPML
		 * filter WP queries for enabled post types, which can hide forms
		 * that have no language yet.
		 */
		$ids = array_map(
			'intval',
			$wpdb->get_col(
				$wpdb->prepare(
					"SELECT ID
                FROM {$wpdb->posts}
                WHERE post_type = %s
                AND post_status IN (
                    " . implode(
						',',
						array_fill(
							0,
							count($statuses),
							'%s'
						)
					) . "
                )
                ORDER BY post_date DESC, ID DESC",
					array_merge(
						array('romethemeform_form'),
						$statuses
					)
				)
			)
		);

		if ($ids) {
			_prime_post_caches(
				$ids,
				true,
				true
			);
		}

		$posts = array_filter(
			array_map('get_post', $ids)
		);

		$counts = $this->entry_counts();
		$placements = $this->placements();

		/*
		 * Collect language data and keep one row per translation group:
		 * the other translations are shown as flags on that row.
		 */
		$langs = null;

		if (
			class_exists(
				'\RTMKit\Dashboard\Forms\RTM_Form_Languages'
			)
		) {
			try {
				$langs = RTM_Form_Languages::collect($ids);

				if ($langs) {
					$hidden = RTM_Form_Languages::hidden_translation_ids(
						$langs['posts'],
						wp_list_pluck($posts, 'post_status', 'ID')
					);

					if ($hidden) {
						$posts = array_filter(
							$posts,
							function ($post) use ($hidden) {
								return !in_array($post->ID, $hidden, true);
							}
						);
					}
				}
			} catch (\Throwable $e) {
				if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
					error_log(
						'RTMKit forms languages: ' .
						$e->getMessage()
					); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				}
			}
		}

		$items = array();

		foreach ($posts as $post) {

			$shortcode = (string) get_post_meta(
				$post->ID,
				'rtform_shortcode',
				true
			);

			$edit_link = (string) get_edit_post_link(
				$post->ID,
				'raw'
			);

			$item = array(
				'id' => $post->ID,

				'title' => html_entity_decode(
					get_the_title($post),
					ENT_QUOTES
				),

				'status' => $post->post_status,

				'entries' => $counts[$post->ID] ?? 0,

				'display' => $placements[$post->ID] ?? array(),

				'shortcode' => $shortcode
					? $shortcode
					: '[rform form_id=' . $post->ID . ']',

				'author' => get_the_author_meta(
					'display_name',
					$post->post_author
				),

				'editUrl' => $edit_link,

				'elementorUrl' => $edit_link
					? str_replace(
						'action=edit',
						'action=elementor',
						$edit_link
					)
					: '',

				'settings' => $this->settings_of(
					$post->ID
				),
			) + BulkActions::post_dates($post);

			/*
			 * Add language information to each form.
			 */
			if (
				$langs &&
				isset($langs['posts'][$post->ID])
			) {
				$language_data = $langs['posts'][$post->ID];

				$item['lang'] = $language_data['lang'];

				$item['translations'] = $language_data['translations'];
			}

			$items[] = $item;
		}

		$language_available = (
			null !== $langs &&
			!empty($langs['languages'])
		);

		return rest_ensure_response(
			$base + array(
				'items' => $items,

				'language_available' => $language_available,

				'languages' => $language_available
					? $langs['languages']
					: array(),
			)
		);
	}


	public function save(WP_REST_Request $request)
	{
		$ready = FormContext::ready();
		if (is_wp_error($ready)) {
			return $ready;
		}

		$id = absint($request['id']);
		$title = sanitize_text_field($request['title']);
		$settings = (array) $request['settings'];

		if ('' === $title) {
			return new WP_Error('rtmkit_dashboard_invalid', __('Form name is required.', 'rometheme-for-elementor'), array('status' => 400));
		}

		if ($id) {
			$post = get_post($id);
			if (!$post || 'romethemeform_form' !== $post->post_type) {
				return new WP_Error('rtmkit_dashboard_not_found', __('Form not found.', 'rometheme-for-elementor'), array('status' => 404));
			}
			$result = wp_update_post(
				array(
					'ID' => $id,
					'post_title' => $title,
				),
				true
			);
		} else {
			$result = wp_insert_post(
				array(
					'post_author' => get_current_user_id(),
					'post_title' => $title,
					'post_type' => 'romethemeform_form',
					'post_status' => 'publish',
				),
				true
			);
		}

		if (is_wp_error($result)) {
			return new WP_Error('rtmkit_dashboard_save_failed', $result->get_error_message(), array('status' => 500));
		}

		$id = (int) $result;
		$this->persist_settings($id, $settings);

		$data = $this->get()->get_data();
		$data['savedId'] = $id;

		return rest_ensure_response($data);
	}

	public function bulk(WP_REST_Request $request)
	{
		$ready = FormContext::ready();
		if (is_wp_error($ready)) {
			return $ready;
		}

		if (in_array($request['action'], array('spam', 'unspam'), true)) {
			return new WP_Error('rtmkit_dashboard_invalid', __('Forms cannot be marked as spam.', 'rometheme-for-elementor'), array('status' => 400));
		}

		$processed = BulkActions::run('romethemeform_form', $request['action'], (array) $request['ids']);
		$data = $this->get()->get_data();
		$data['processed'] = $processed;

		return rest_ensure_response($data);
	}
}
