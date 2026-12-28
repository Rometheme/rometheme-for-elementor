<?php

namespace RTMKit\Modules\Templatekits;

use RTMKit\Modules\Templatekits\TemplatekitAPI;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Template Kit module manager and helper utilities.
 */
class TemplatekitModule
{
    private static ?TemplatekitModule $instance = null;

    /**
     * Get the singleton instance.
     *
     * @return TemplatekitModule
     */
    public static function instance(): TemplatekitModule
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init()
    {
        $active_templatekit = \RTMKit\Modules\Storage::instance()->get_active_modules(['key' => 'template']);
        if ($active_templatekit) {
            TemplatekitAPI::instance()->init();
            add_action('init', [$this, 'init_template_dir']);
        }
    }

    function has_installed($hashId)
    {
        $option = get_option('rtm_template_installed');
        if (!is_array($option)) {
            return false;
        } else {
            return (array_key_exists($hashId, $option));
        }
    }
    private function _get_template_item_data($id)
    {
        if (empty($id)) {
            return null;
        }
        $api_handler = \RTMKit\Modules\Helper\APIHandler::instance();
        $url = 'wp-json/public/template_lib?id=' . urlencode($id);

        $response = $api_handler->remote($url, [], null, true , true);
        if (is_wp_error($response)) {
            return null;
        }
        return $response;
    }
    public function get_template_description($id)
    {
        return $this->_get_template_description($id);
    }

    public function get_template_image_preview_url($id)
    {
        $res = $this->_get_template_item_data($id);
        return $res['preview_image_url'];
    }

    public function get_template_content()
    {
        if (!isset($_POST['wpnonce']) ||  ! check_ajax_referer('rtm_template_nonce', 'wpnonce')) {
            wp_send_json_error('Access Denied');
            wp_die();
        }

        // SECURITY FIX: Add capability check to prevent IDOR vulnerability
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Access Denied: Insufficient permissions');
            wp_die();
        }

        $id = isset($_POST['template']) ? absint(wp_unslash($_POST['template'])) : 0;

        $elementorData = get_post_meta($id, '_elementor_data', true);

        $data = ['content' => json_decode($elementorData)];

        wp_send_json_success($data);
    }

    private function _get_template_description($id)
    {
        $response = $this->_get_template_item_data($id);
        return $response['description'];
    }

    /**
     * Ensure the template kit storage directory exists in uploads.
     *
     * @return void
     */
    public function init_template_dir()
    {
        // Target directory path to create
        $upload_dir = wp_upload_dir();
        $custom_dir = $upload_dir['basedir'] . '/rometheme_template';

        // Check if the directory already exists
        if (!file_exists($custom_dir)) {
            // Create directory
            // if (wp_mkdir_p($custom_dir)) {
            //     // Set directory permissions to 0777
            //     chmod($custom_dir, 0777);
            // }

            wp_mkdir_p( $custom_dir );
        }
    }

    public function get_installed_template_id($template)
    {
        $installed_template = get_option('rtm_template_installed', []);

        foreach ($installed_template as $k => $v) {
            if ($k === $template) {
                return $v['template_id'];
            }
        }
    }

    public function missing_plugins($required)
    {
        $missing = [];

        foreach ($required as $plugin) {
            if (!is_plugin_active($plugin->file)) {
                array_push($missing, $plugin);
            }
        }
        return $missing;
    }

    /**
     * Normalize Unicode dash variants and strip invisible formatting characters from a key.
     *
     * @param string $key Raw key string.
     * @return string
     */
    public function normalize_dash_key($key)
    {
        // Convert all dash variants to ASCII "-"
        $dashes = ["–", "—", "−", "‒", "‐", "-", "﹘", "﹣", "－"];
        $key = str_replace($dashes, "-", $key);

        // Remove unusual whitespace or invisible formatting characters
        $key = preg_replace('/\p{Cf}+/u', '', $key);

        return $key;
    }

    public function get_template_name($hashId)
    {
        $upload_dir = wp_upload_dir();
        $rtmTemplateDir = $upload_dir['basedir'] . '/rometheme_template';

        $manifest = json_decode(file_get_contents($rtmTemplateDir . '/' . $hashId . '/manifest.json'));

        return $manifest->title;
    }
}
