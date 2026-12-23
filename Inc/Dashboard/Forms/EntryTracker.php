<?php
namespace RTMKit\Dashboard\Forms;

defined('ABSPATH') || exit;

/**
 * WordPress-level hooks for form entries: spam status registration and IP logging.
 */
final class EntryTracker
{

	public function register()
	{
		add_action('init', array($this, 'register_spam_status'));
		add_action('wp_insert_post', array($this, 'capture_ip'), 10, 3);
		\RTMKit\Dashboard\Forms\RTM_Form_Duplicate_Translation::register();
	}

	public function register_spam_status()
	{
		register_post_status(
			RTMKIT_DASHBOARD_SPAM,
			array(
				'label' => _x('Spam', 'form entry status', 'rometheme-for-elementor'),
				'public' => false,
				'internal' => true,
				'exclude_from_search' => true,
				'show_in_admin_all_list' => false,
				'show_in_admin_status_list' => false,
			)
		);
	}

	public function capture_ip($post_id, $post, $update)
	{
		if ($update || 'romethemeform_entry' !== $post->post_type || !wp_doing_ajax()) {
			return;
		}

		$ip = isset($_SERVER['REMOTE_ADDR']) ? filter_var(wp_unslash($_SERVER['REMOTE_ADDR']), FILTER_VALIDATE_IP) : false;
		$ip = apply_filters('rtmkit_dashboard_entry_ip', $ip, $post_id);

		if ($ip) {
			add_post_meta($post_id, '_rtmkit_entry_ip', $ip, true);
		}
	}
}
