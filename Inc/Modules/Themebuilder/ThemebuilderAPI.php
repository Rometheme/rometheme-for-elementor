<?php

namespace RTMKit\Modules\Themebuilder;

if (! defined('ABSPATH')) exit;

/**
 * Theme Builder AJAX handlers for listing, creating, editing, bulk actions, and requirement installation.
 */
class ThemebuilderAPI
{
    private static $instance = null;

    /**
     * Get the singleton instance.
     *
     * @return self
     */
    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init()
    {
        if (wp_doing_ajax()) {
            add_action('wp_ajax_rtmkit_get_themebuilder_table', [$this, 'get_themebuilder_table']);
            add_action('wp_ajax_rtmkit_add_themebuilder', [$this, 'add_themebuilder']);
            add_action('wp_ajax_rtmkit_edit_themebuilder', [$this, 'edit_themebuilder']);
            add_action('wp_ajax_rtmkit_install_requirements', [$this, 'install_requirements']);
            add_action('wp_ajax_rtmkit_rtm_thembuilder_bulk_action', [$this, 'rtm_thembuilder_bulk_action']);
        }
    }

    /**
     * Handle bulk actions (publish, draft, trash, restore, delete) on Theme Builder items.
     *
     * @return void
     */
    public function rtm_thembuilder_bulk_action()
    {
        // 1. Verify nonce for security
        check_ajax_referer('rtmkit_nonce', 'nonce');

        // 2. Check user capability
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Access Denied');
        }

        // 3. Collect request data
        $action = isset($_POST['bulk_action']) ? sanitize_text_field(wp_unslash($_POST['bulk_action'])) : '';
        $item_ids = isset($_POST['themebuilder_ids']) ? array_map('intval', (array) wp_unslash($_POST['themebuilder_ids'])) : array();

        // 4. Validate required input
        if (empty($action) || empty($item_ids)) {
            wp_send_json_error('Data tidak lengkap atau tidak ada baris yang dipilih.');
        }

        // 5. Execute logic based on selected action
        switch ($action) {
            case 'publish':
            case 'draft':
                foreach ($item_ids as $id) {
                    wp_update_post(array(
                        'ID'          => $id,
                        'post_status' => $action
                    ));
                }
                $status_text = ($action === 'publish') ? 'published' : 'saved as draft';
                wp_send_json_success(sprintf('%d item(s) successfully %s.', count($item_ids), $status_text));
                break;

            case 'trash':
                foreach ($item_ids as $id) {
                    wp_trash_post($id);
                }
                wp_send_json_success(sprintf('%d item(s) moved to trash.', count($item_ids)));
                break;

            case 'restore':
                foreach ($item_ids as $id) {
                    wp_untrash_post($id);
                }
                wp_send_json_success(sprintf('%d item(s) successfully restored.', count($item_ids)));
                break;

            case 'delete':
                foreach ($item_ids as $id) {
                    wp_delete_post($id, true);
                }
                wp_send_json_success(sprintf('%d item(s) permanently deleted.', count($item_ids)));
                break;
        }
    }

    public function get_themebuilder_table()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die('Access Denied');
        }
        if (!file_exists(RTM_KIT_DIR . 'views/themebuilder-content.php')) {
            wp_send_json_error('Sidebar view file not found.');
            return;
        }
        ob_start();
        require_once RTM_KIT_DIR . 'views/themebuilder-content.php';
        $content = ob_get_clean();
        wp_send_json_success($content);
    }

    public function add_themebuilder()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');

        if (! current_user_can('manage_options')) {
            wp_send_json_error('access denied', 403);
        }

        $title = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
        $type = isset($_POST['type']) ? sanitize_text_field(wp_unslash($_POST['type'])) : '';
        $raw_conditions = isset($_POST['conditions']) ? sanitize_text_field(wp_unslash($_POST['conditions'])) : '';
        $active_raw = isset($_POST['active']) ? sanitize_text_field(wp_unslash($_POST['active'])) : '';

        $data = [
            'post_author' => get_current_user_id(),
            'post_title' => $title,
            'post_type' => 'rometheme_template',
            'post_status' => 'publish'
        ];

        $condition = json_decode($raw_conditions, true);
        $post_id = wp_insert_post($data);
        $active = ('' === $active_raw) ? 'false' : 'true';

        if ($post_id) {
            add_post_meta($post_id, 'rometheme_template_type', $type);
            add_post_meta($post_id, 'rometheme_template_active', $active);

            if (!empty($condition)) {
                add_post_meta($post_id, 'rometheme_template_condition', $condition);
            }

            if ($type == '404') {
                add_post_meta($post_id, '_elementor_template_type', 'error-404');
            } else {
                add_post_meta($post_id, '_elementor_template_type', $type);
            }

            $this->save_extra_fields($post_id, $type);

            // Return JSON success response after inserting the post
            wp_send_json_success('success');
        } else {
            // Return JSON error response if inserting the post failed
            wp_send_json_error('Failed Save Template');
        }
    }

    public function edit_themebuilder()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');

        if (! current_user_can('manage_options')) {
            wp_send_json_error('access denied', 403);
        }

        $post_id = isset($_POST['themebuilder_id']) ? absint(wp_unslash($_POST['themebuilder_id'])) : 0;

        $post = get_post($post_id);

        if (!$post || $post->post_type !== 'rometheme_template') {
            wp_send_json_error('invalid template', 404);
        }

        if (! current_user_can('edit_posts')) {
            wp_send_json_error('access denied', 403);
        }

        $title = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
        $type = isset($_POST['type']) ? sanitize_text_field(wp_unslash($_POST['type'])) : '';
        $raw_conditions = isset($_POST['conditions']) ? sanitize_text_field(wp_unslash($_POST['conditions'])) : '';
        $active_raw = isset($_POST['active']) ? sanitize_text_field(wp_unslash($_POST['active'])) : '';

        $data = [
            'ID' => $post_id,
            'post_title' => $title,
            'post_status' => 'publish'
        ];

        $condition = json_decode($raw_conditions, true);
        $update_post = wp_update_post($data);

        $active = ('' === $active_raw || 'null' === $active_raw) ? 'false' : 'true';

        if ($update_post) {
            update_post_meta($post_id, 'rometheme_template_type', $type);
            update_post_meta($post_id, 'rometheme_template_active', $active);

            if (!empty($condition)) {
                update_post_meta($post_id, 'rometheme_template_condition', $condition);
            } else {
                delete_post_meta($post_id, 'rometheme_template_condition');
            }

            if ($type == '404') {
                update_post_meta($post_id, '_elementor_template_type', 'error-404');
            } else {
                update_post_meta($post_id, '_elementor_template_type', $type);
            }

            $this->save_extra_fields($post_id, $type);

            // Return JSON success response after updating the post
            wp_send_json_success('success');
        } else {
            // Return JSON error response if updating the post failed
            wp_send_json_error('Failed Save Template');
        }
    }

    /**
     * Save extra fields (from the rtmkit_themebuilder_fields filter) for this template type.
     * Values are submitted as meta[key]; empty values delete the post meta.
     *
     * @param int    $post_id Template post ID.
     * @param string $type    Template type slug.
     * @return void
     */
    private function save_extra_fields($post_id, $type)
    {
        $storage = \RTMKit\Modules\Themebuilder\ThemebuilderStorage::instance();
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce is verified by callers and each value is sanitized via sanitize_extra_field().
        $posted = isset($_POST['meta']) && is_array($_POST['meta']) ? wp_unslash($_POST['meta']) : [];

        foreach ($storage->get_extra_fields_for_type($type) as $key => $field) {
            $value = $storage->sanitize_extra_field($field, $posted[$key] ?? '');

            if ($value === '') {
                delete_post_meta($post_id, $field['meta_key']);
            } else {
                update_post_meta($post_id, $field['meta_key'], $value);
            }
        }
    }

    public function install_requirements()
    {
        if (!current_user_can('manage_options')) {
            wp_die();
        }

        check_ajax_referer('rtmkit_nonce', 'nonce');

        include_once ABSPATH . 'wp-admin/includes/plugin.php';
        include_once ABSPATH . 'wp-admin/includes/file.php';
        include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

        $plugin = isset($_POST['plugin']) ? sanitize_text_field(wp_unslash($_POST['plugin'])) : '';
        if ('' === $plugin) {
            wp_send_json_error(['message' => __('Plugin is required.', 'rometheme-for-elementor')], 400);
        }
        $plugin_file = WP_PLUGIN_DIR . '/' . $plugin;
        $plugin_slug = dirname($plugin);

        if (file_exists($plugin_file)) {
            // Activate the plugin if already installed but inactive
            ob_start();
            activate_plugin($plugin);
            ob_clean();
            ob_end_clean();
            wp_send_json_success("Install and Activate Successfully");
        } else {
            ob_start();
            try {
                $plugin_download_url = "https://downloads.wordpress.org/plugin/{$plugin_slug}.latest-stable.zip";
                $skin = new \Automatic_Upgrader_Skin();
                $upgrader = new \Plugin_Upgrader($skin);
                $result = $upgrader->install($plugin_download_url);

                if (is_wp_error($result)) {
                    ob_end_clean();
                    wp_send_json_error(['message' => $result->get_error_message()]);
                }
                $activate_result = activate_plugin($plugin);
                if (is_wp_error($activate_result)) {
                    ob_end_clean();
                    wp_send_json_error('Plugin installed but failed to activate: ' . $activate_result->get_error_message());
                }

                ob_end_clean();
                wp_send_json_success('Plugin installed and activated successfully.');
            } catch (\Throwable $e) {
                if (ob_get_level() > 0) {
                    ob_end_clean();
                }
                wp_send_json_error(['message' => $e->getMessage()], 500);
            }
        }
    }
}
