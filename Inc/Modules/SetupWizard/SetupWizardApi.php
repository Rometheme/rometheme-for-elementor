<?php

namespace RTMKit\Modules\SetupWizard;

if (! defined('ABSPATH')) exit;

class SetupWizardApi
{
    protected static $instance;

    public static function instance(): self
    {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init()
    {
        if (wp_doing_ajax()) {
            add_action('wp_ajax_rtmkit_plugin_status_check', [$this, 'plugin_status_check']);
            add_action('wp_ajax_rtmkit_newsletter_subscribe', [$this, 'newsletter_subscribe']);
            add_action('wp_ajax_rtmkit_rtm_wizard_finish', [$this, 'rtm_wizard_finish']);
        }
    }

    public function plugin_status_check()
    {
        // $plugin_slug = $_POST['plugin_slug'];
        check_ajax_referer('rtmkit_wizard_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        $plugin_slug = '';
        if (isset($_POST['plugin_slug'])) {
            $plugin_slug = sanitize_key(wp_unslash($_POST['plugin_slug']));
        }

        $custom_status = apply_filters('rtmkit_wizard_plugin_status_check', null, $plugin_slug);
        if (is_array($custom_status)) {
            wp_send_json_success($custom_status);
        }

        if ($plugin_slug === 'rtmform') {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
            require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

            $formFile = WP_PLUGIN_DIR . '/romethemeform/rometheme-form.php';
            $formCurrentVersion = file_exists($formFile) ? (get_plugin_data($formFile)['Version'] ?? null) : null;
            $formMinVersion = '1.2.5';

            if ($formCurrentVersion) {
                $formInfo = plugins_api('plugin_information', ['slug' => 'romethemeform']);
                $formVersion = (!is_wp_error($formInfo) && isset($formInfo->version)) ? $formInfo->version : null;
                $update = version_compare($formCurrentVersion, $formMinVersion, '<');
                wp_send_json_success([
                    'form_version' => $formVersion,
                    'form_current_version' => $formCurrentVersion,
                    'form_min_version' => $formMinVersion,
                    'update_required' => $update,
                    'is_installed' => true,
                ]);
            }

            wp_send_json_success([
                'is_installed' => false,
            ]);
        }
    }

    public function newsletter_subscribe()
    {
        // Disabled: External API calls prohibited for WordPress.org plugin.
        wp_send_json_error(['message' => 'Feature disabled']);
    }

    public function rtm_wizard_finish()
    {
        check_ajax_referer('rtmkit_wizard_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        $finish = update_option('rtmkit_wizard_setup_complete_2.0', 'completed');

        $dashboard_url = admin_url('admin.php?page=rtmkit');

        if ($finish) {
            delete_option('rtmkit_redirect_wizard');
            wp_send_json_success(['redirect_url' => $dashboard_url]);
        } else {
            wp_send_json_error('failed');
        }
    }
}
