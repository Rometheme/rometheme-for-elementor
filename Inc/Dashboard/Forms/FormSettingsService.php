<?php
namespace RTMKit\Dashboard\Forms;

defined('ABSPATH') || exit;

use WP_REST_Request;

/**
 * Pengaturan reCAPTCHA form.
 */
final class FormSettingsService
{

	public function get()
	{
		$keys = array();

		foreach (array('v2', 'v3') as $version) {
			$keys[$version] = array(
				'siteKey' => (string) get_option('rform_recaptcha_site_key_' . $version, ''),
				'secretKey' => (string) get_option('rform_recaptcha_secret_key_' . $version, ''),
			);
		}

		return rest_ensure_response(
			array(
				'keys' => $keys,
			)
		);
	}

	public function save(WP_REST_Request $request)
	{
		$keys = (array) $request['keys'];

		foreach (array('v2', 'v3') as $version) {
			if (!isset($keys[$version]) || !is_array($keys[$version])) {
				continue;
			}
			update_option('rform_recaptcha_site_key_' . $version, sanitize_text_field($keys[$version]['siteKey'] ?? ''));
			update_option('rform_recaptcha_secret_key_' . $version, sanitize_text_field($keys[$version]['secretKey'] ?? ''));
		}
		update_option('rform_recaptcha_version', $request['version']);

		return $this->get();
	}
}
