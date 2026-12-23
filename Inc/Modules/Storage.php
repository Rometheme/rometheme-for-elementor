<?php

namespace RTMKit\Modules;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Module storage and AJAX handlers for module options and post lookups.
 */
class Storage
{
    /**
     * Singleton instance.
     *
     * @var self|null
     */
    protected static $instance;

    /**
     * Get the singleton instance.
     *
     * @return self
     */
    public static function instance(): self
    {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init()
    {
        $this->update_options();
        if (wp_doing_ajax()) {
            add_action('wp_ajax_rtmkit_save_modules', [$this, 'save_modules']);
            add_action('wp_ajax_rtmkit_reset_modules', [$this, 'reset_modules']);
            add_action('wp_ajax_rtmkit_get_specific_posts', [$this, 'get_specific_posts']);
        }
    }

    private function update_options()
    {
        $options = get_option('rtm_modules');

        if ($options == false) {
            $dataJson = $this->get_modules_with_extension();
            update_option('rtm_modules', $dataJson);
        }
    }

    /**
     * Get module options (active status) from the database.
     *
     * @return array
     */
    public function get_module_option()
    {
        $modules = get_option('rtm_modules', []);

        if (\RTMKit\Core\Plugin::instance()->pro_is_active()) {
            $modules = array_merge($modules, get_option('rtm_modules_pro', []));
        }

        /**
         * Filters the list of module options (active status) read from the database.
         *
         * Allows other plugins to add modules and their active status to the
         * Module Switcher without persisting them to database options.
         *
         * @since 1.0.0
         *
         * @param array $modules List of modules with their active status.
         */
        return apply_filters('rtmkit_module_options', $modules);
    }

    /**
     * Get active modules filtered by optional criteria.
     *
     * @param array $args Filter arguments (type, category, key, search).
     * @return array
     */
    public function get_active_modules(array $args = [])
    {
        $module_options = $this->get_module_option(); // From database (active status)
        $modules_meta   = $this->get_modules();       // From modules.json
        $active_modules = [];

        // Default arguments
        $defaults = [
            'type'     => null,
            'category' => null,
            'key'      => null,   // Filter by module key
            'search'   => null,   // Keyword search
        ];
        $args = array_merge($defaults, $args);

        if (!is_array($modules_meta) || empty($modules_meta)) {
            return [];
        }

        foreach ($modules_meta as $key => $meta) {
            $module_option = isset($module_options[$key]) ? $module_options[$key] : [];

            // Get active status from database
            $is_active = isset($module_option['status']) && $module_option['status'];

            // Additional filters
            $in_category = $args['category'] === null || (isset($meta['category']) && $meta['category'] === $args['category']);
            $in_type     = $args['type'] === null || (isset($meta['type']) && $meta['type'] === $args['type']);
            $in_key      = $args['key'] === null || $args['key'] === $key;
            $in_search   = true;

            // If search is provided, match against all string values in metadata
            if ($args['search'] !== null) {
                $in_search = false;
                foreach ($meta as $val) {
                    if (is_string($val) && stripos($val, $args['search']) !== false) {
                        $in_search = true;
                        break;
                    }
                }
            }

            if ($is_active && $in_category && $in_type && $in_key && $in_search) {
                // Merge metadata from JSON with status from database
                $active_modules[$key] = array_merge($meta, [
                    'status' => $is_active,
                ]);
            }
        }

        return $active_modules;
    }


    public function save_modules()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        $rawInput = file_get_contents('php://input');
        $dataJson = json_decode($rawInput, true);
        
        $plugin = isset($_POST['type'])
            ? sanitize_text_field(wp_unslash($_POST['type']))
            : '';
            
        // Validate JSON format
        if (!is_array($dataJson)) {
            wp_send_json_error([
                'message' => 'Invalid JSON format',
                'raw'     => $rawInput
            ], 400);
        }

        $update = $this->save_modules_options($plugin, $dataJson);

        if ($update) {
            // OPTIMIZATION: Clear cache when modules are updated
            \RTMKit\Modules\Helper\CacheManager::instance()->clear_all();
            
            $message = sprintf(
                /* translators: %s: plugin name. */
                __('Modules options for %s have been successfully updated.', 'rometheme-for-elementor'),
                ($plugin == 'free') ? 'RTMKit' : 'RTMKit Pro'
            );
            wp_send_json_success(['message' => $message]);
        } else {
            $message = sprintf(
                /* translators: %s: plugin name. */
                __('No changes were saved. %s Modules options are already current.', 'rometheme-for-elementor'),
                ($plugin == 'free') ? 'RTMKit' : 'RTMKit Pro'
            );
            wp_send_json_error(['message' => $message]);
        }
    }

    private function save_modules_options($plugin, $data)
    {
        $options = ($plugin == 'free') ? 'rtm_modules' : 'rtm_modules_pro';

        $currentOptions = get_option($options);

        foreach ($data as $key => $value) {
            $module = sanitize_key($key);
            $currentOptions[$module]['status'] = $value;
        }

        $update = update_option($options, $currentOptions);
        return $update;
    }

    public function reset_modules()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized', 'rometheme-for-elementor')], 403);
        }

        $error_message = __('Reset failed due to an unexpected error. Please try again, or contact support if the issue persists.', 'rometheme-for-elementor');

        $success = false;

        // Reset free modules
        if (delete_option('rtm_modules')) {
            $dataJson = $this->get_modules_with_extension();
            if (update_option('rtm_modules', $dataJson)) {
                $success = true;
            }
        }

        do_action('rtmkit_reset_pro_modules');

        if ($success) {
            // OPTIMIZATION: Clear cache when modules are reset
            \RTMKit\Modules\Helper\CacheManager::instance()->clear_all();
            
            wp_send_json_success([
                'message' => __('All Modules have been reset to default settings.', 'rometheme-for-elementor')
            ]);
        }

        wp_send_json_error(['message' => $error_message]);
    }

    /**
     * Get free modules metadata.
     *
     * @return array
     */
    public function get_modules()
    {
        // Use cached version instead of direct file read
        $cache_manager = \RTMKit\Modules\Helper\CacheManager::instance();
        $modules = $cache_manager->get_modules_cached();

        /**
         * Filters the list of free modules.
         *
         * Allows other plugins to add or modify free modules
         * available in the Module Switcher.
         *
         * @since 1.0.0
         *
         * @param array $modules List of free modules from metadata/modules.json.
         */
        return apply_filters('rtmkit_modules_data', $modules);
    }

    /**
     * Get free modules merged with extensions metadata.
     *
     * @return array
     */
    public function get_modules_with_extension()
    {
        $modules = $this->get_modules();
        $extension_storage = \RTMKit\Modules\Extensions\ExtensionStorage::instance();
        $extensions = $extension_storage->get_extension();

        $modules = array_merge(
            $modules,
            array_diff_key($extensions, $modules)
        );

        /**
         * Filters the combined list of free modules and extensions.
         *
         * @since 1.0.0
         *
         * @param array $modules List of free modules and extensions.
         */
        return apply_filters('rtmkit_modules_with_extension', $modules);
    }

    /**
     * Get pro modules metadata.
     *
     * @return array
     */
    public function get_pro_modules()
    {
        // Use cached version
        $cache_manager = \RTMKit\Modules\Helper\CacheManager::instance();
        $pro_modules = $cache_manager->get_pro_modules_cached();

        /**
         * Filters the list of pro modules.
         *
         * @since 1.0.0
         *
         * @param array $pro_modules List of pro modules from metadata/pro_modules.json.
         */
        return apply_filters('rtmkit_modules_data_pro', $pro_modules);
    }

    /**
     * Get all modules (free, extensions, and pro).
     *
     * @return array
     */
    public function get_all_modules()
    {
        $modules = $this->get_modules_with_extension();
        $pro_modules = $this->get_pro_modules();

        $all_modules = array_merge($modules, $pro_modules);

        /**
         * Filters the list of all modules (free + pro).
         *
         * Allows other plugins to add new modules to the Module Switcher
         * without editing the JSON metadata files.
         *
         * @since 1.0.0
         *
         * @param array $all_modules Complete list of modules.
         */
        return apply_filters('rtmkit_modules', $all_modules);
    }

    /**
     * AJAX handler to search or fetch specific posts, authors, or taxonomy terms.
     *
     * @return void
     */
    public function get_specific_posts()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');

        $type    = isset($_POST['post_type']) ? sanitize_key($_POST['post_type']) : 'post';
        $search  = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
        $paged   = isset($_POST['page']) ? absint($_POST['page']) : 1;
        $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;

        $results = [];

        switch ($type) {
            // Post, Page, Product, CPT
            case 'post':
            case 'page':
            case 'product':
            default:

                // If post_id is provided, fetch it directly
                if ($post_id) {
                    $post = get_post($post_id);
                    if ($post && $post->post_type === $type && current_user_can('read_post', $post->ID)) {
                        $results[] = [
                            'id'   => $post->ID,
                            'text' => html_entity_decode(get_the_title($post)),
                        ];
                    }
                    wp_send_json_success($results);
                }

                // If no post_id is provided, perform a standard search query
                $query = new \WP_Query([
                    'post_type'      => $type,
                    'post_status'    => 'publish',
                    's'              => $search,
                    'posts_per_page' => 10,
                    'paged'          => $paged,
                ]);

                if ($query->have_posts()) {
                    while ($query->have_posts()) {
                        $query->the_post();
                        $results[] = [
                            'id'   => get_the_ID(),
                            'text' => html_entity_decode(get_the_title()),
                        ];
                    }
                    wp_reset_postdata();
                }
                break;

            // Author
            case 'author':
                if ($post_id) {
                    $user = get_user_by('id', $post_id);
                    if ($user) {
                        $results[] = [
                            'id'   => $user->ID,
                            'text' => $user->display_name,
                        ];
                    }
                    wp_send_json_success($results);
                }

                $args = [
                    'number'         => 10,
                    'search'         => '*' . esc_attr($search) . '*',
                    'search_columns' => ['user_login', 'user_nicename', 'display_name'],
                ];
                $users = get_users($args);
                foreach ($users as $user) {
                    $results[] = [
                        'id'   => $user->ID,
                        'text' => $user->display_name,
                    ];
                }
                break;

            // Categories / Product Categories
            case 'category':
            case 'product_cat':
                if ($post_id) {
                    $term = get_term($post_id, $type);
                    if ($term && !is_wp_error($term)) {
                        $results[] = [
                            'id'   => $term->term_id,
                            'text' => $term->name,
                        ];
                    }
                    wp_send_json_success($results);
                }

                $terms = get_terms([
                    'taxonomy'   => $type,
                    'hide_empty' => false,
                    'number'     => 10,
                    'search'     => $search,
                ]);
                if (!is_wp_error($terms)) {
                    foreach ($terms as $term) {
                        $results[] = [
                            'id'   => $term->term_id,
                            'text' => $term->name,
                        ];
                    }
                }
                break;

            // Tags / Product Tags
            case 'post_tag':
            case 'product_tag':
                if ($post_id) {
                    $term = get_term($post_id, $type);
                    if ($term && !is_wp_error($term)) {
                        $results[] = [
                            'id'   => $term->term_id,
                            'text' => $term->name,
                        ];
                    }
                    wp_send_json_success($results);
                }

                $terms = get_terms([
                    'taxonomy'   => $type,
                    'hide_empty' => false,
                    'number'     => 10,
                    'search'     => $search,
                ]);
                if (!is_wp_error($terms)) {
                    foreach ($terms as $term) {
                        $results[] = [
                            'id'   => $term->term_id,
                            'text' => $term->name,
                        ];
                    }
                }
                break;
        }

        wp_send_json_success($results);
    }
}
