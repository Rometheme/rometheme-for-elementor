<?php

namespace RTMKit\Modules;

/**
 * Collects WordPress, PHP, theme, plugin, and database environment details.
 */
class SystemInfo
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
    public static function instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Collect and return system environment information.
     *
     * @return array
     */
    public function get_system_info()
    {
        $wp_info = [
            'WordPress_version' => get_bloginfo('version'),
            'WordPress_language' => get_bloginfo('language'),
            'Site_url' => get_site_url(), // Site URL
            'Max_upload_size' => wp_max_upload_size(), // Maximum upload file size
            'Permalink_structure' => get_option('permalink_structure'), // Permalink structure
            'Time_zone' => get_option('timezone_string'), // Site timezone
            'WP_multisite' => (is_multisite()) ? 'Yes' : 'No', // Whether WordPress is running in multisite mode
            'Active_plugins' => get_option('active_plugins'),
            // Additional WordPress info if needed
        ];

        $server_software = isset( $_SERVER['SERVER_SOFTWARE']) ? sanitize_key(wp_unslash($_SERVER['SERVER_SOFTWARE'])) : '';

        $php_info = [
            'PHP_version' => phpversion(),
            'PHP_OS' => PHP_OS,
            'PHP_memory_limit' => ini_get('memory_limit'),
            'PHP_max_execution_time' => ini_get('max_execution_time'),
            'server_software' => $server_software,
            'max_input_vars' => ini_get('max_input_vars'),
            'post_max_size' =>  ini_get('post_max_size')
        ];

        include_once ABSPATH . 'wp-admin/includes/plugin.php';

        $elementorFile = WP_PLUGIN_DIR . '/elementor/elementor.php';
        $elementorExist = file_exists($elementorFile) && is_plugin_active('elementor/elementor.php');

        global $wpdb;

        $mysql_info_cached = wp_cache_get('mysql_info_cached');

        if (false === $mysql_info_cached) {
            // If not cached, query the database and store the result in cache.
            // $query = "SELECT version() as version, @@version_comment as comment";
            // $mysql_info = $wpdb->get_results($query, ARRAY_A);

            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $query = $wpdb->prepare(
                "SELECT VERSION() as version, @@version_comment as comment",
                []
            );
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $mysql_info = $wpdb->get_results($query, ARRAY_A);

            // Store result in cache.
            wp_cache_set('mysql_info_cached', $mysql_info);

            // Use the freshly fetched database result.
            $mysql_info_cached = $mysql_info;
        }

        $mysql_version = $wpdb->db_version();

        $mysql_comment_v = $mysql_info_cached[0]['comment'];

        $uploads_dir = wp_upload_dir();
        $upload_path = $uploads_dir['basedir'];
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
        $is_writable = is_writable($upload_path) ? 'Writeable' : 'Not Writeable';

        $active_theme = wp_get_theme();
        $theme_name = $active_theme->get('Name');
        $theme_version = $active_theme->get('Version');
        $theme_author = $active_theme->get('Author');
        $active_plugins = get_option('active_plugins');

        $info = [
            "wordpress" => $wp_info,
            "php" => $php_info,
            "active_plugins" => $active_plugins,
            "active_themes" => [
                'name' => $theme_name,
                'version' => $theme_version,
                'author' => $theme_author
            ],
            "database" => [
                "sql_name_server" => $mysql_comment_v,
                "sql_version" => $mysql_version
            ]
        ];

        $info['php']['write_permission'] = $is_writable;
        $info['wordpress']['memory_limit'] = WP_MEMORY_LIMIT;
        $info['elementor'] = $elementorExist;
        return $info;
    }
}
