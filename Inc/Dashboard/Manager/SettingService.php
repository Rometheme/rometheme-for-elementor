<?php

namespace RTMKit\Dashboard\Manager;
use RTMKit\Dashboard\EntryPoint;
use WP_Error;


if (!defined('ABSPATH')) {
    exit;
}

class SettingService
{
    /**
     * Retrieve all settings data.
     *
     * @return array
     */
    public function get_settings()
    {
        $settings = array(
            'recaptcha' => array(
                'available' => Helper::is_plugin_active('romethemeform/rometheme-form.php'),
                'version' => (string) get_option('rform_recaptcha_version', 'v2'),
                ...EntryPoint::instance()->formSettings()->data
            ),
        );

        return apply_filters('rtmkit_dashboard_settings', $settings);
    }

    /**
     * Save reCAPTCHA key and validate secret if provided.
     *
     * @param string $field Field name ('siteKey' or 'secretKey').
     * @param string $value Key value.
     * @return array|WP_Error
     */

    public function save_recaptcha($field, $value)
    {
        $version = get_option('rform_recaptcha_version', 'v3');

        if ('version' === $field) {
            if (!in_array($value, array('v2', 'v3'), true)) {
                return new WP_Error(
                    'rtmkit_manager_invalid_version',
                    __('Invalid reCAPTCHA version.', 'rometheme-for-elementor'),
                    array('status' => 400)
                );
            }

            update_option('rform_recaptcha_version', $value);

            return array(
                'field' => $field,
                'value' => $value,
                'valid' => null,
            );
        }

        if (!in_array($field, array('siteKey', 'secretKey'), true)) {
            return new WP_Error(
                'rtmkit_manager_invalid_field',
                __('Invalid reCAPTCHA field.', 'rometheme-for-elementor'),
                array('status' => 400)
            );
        }

        $option = sprintf(
            'rform_recaptcha_%s_key_%s',
            'siteKey' === $field ? 'site' : 'secret',
            $version
        );

        $valid = null;

        if ('secretKey' === $field && '' !== $value) {
            $valid = Helper::verify_recaptcha_secret($value);

            if (false === $valid) {
                return new WP_Error(
                    'rtmkit_manager_invalid_secret',
                    __('Google rejected this secret key.', 'rometheme-for-elementor'),
                    array('status' => 400)
                );
            }
        }

        update_option($option, $value);

        return array(
            'field' => $field,
            'value' => $value,
            'version' => $version,
            'valid' => $valid,
        );
    }
}
