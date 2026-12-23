<?php

namespace RTMKit\Dashboard\Manager;

if (!defined('ABSPATH')) {
    exit;
}



class SystemService
{

    /**
     * Retrieve complete system environment report.
     *
     * @return array
     */
    public function get_system_info()
    {
        global $wpdb;

        Helper::ensure_plugin_functions();

        $uploads = wp_upload_dir();
        $uploads_writable = wp_is_writable($uploads['basedir']);
        $db_server = $wpdb->db_server_info();
        $db_name = false !== stripos((string) $db_server, 'mariadb') ? 'MariaDB' : 'MySQL';
        $db_ver = preg_replace('/[^0-9.].*/', '', (string) $wpdb->db_version());
        $db_min = 'MariaDB' === $db_name ? '10.0.0' : '5.6.0';
        $wp_ver = get_bloginfo('version');
        $php_ver = phpversion();
        $php_mem = (string) ini_get('memory_limit');
        $max_vars = (int) ini_get('max_input_vars');
        $post_max = (string) ini_get('post_max_size');
        $upload = wp_max_upload_size();
        $theme = wp_get_theme();
        $plugins = array();

        foreach ((array) get_option('active_plugins', array()) as $file) {
            $path = WP_PLUGIN_DIR . '/' . $file;
            if (!file_exists($path)) {
                continue;
            }
            $data = get_plugin_data($path, false, true);
            $plugins[] = Helper::format_row(
                trim($data['Name'] . ' - ' . $data['Version'], ' -'),
                wp_strip_all_tags((string) $data['Author'])
            );
        }

        return array(
            'server' => array(
                Helper::format_row('Operating System', PHP_OS),
                Helper::format_row('Software', sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE'] ?? ''))),
                Helper::format_row('Write Permissions', $uploads_writable ? 'Writable' : 'Not Writable', $uploads_writable),
                Helper::format_row('Database Version', $db_name . ' v.' . $db_ver, version_compare($db_ver, $db_min, '>=')),
                Helper::format_row('PHP Version', $php_ver, version_compare($php_ver, '7.3.0', '>=')),
                Helper::format_row('PHP Memory Limit', $php_mem, '-1' === $php_mem || Helper::size_in_mb($php_mem) >= 256),
                Helper::format_row('PHP Max Input Vars', $max_vars, $max_vars >= 1000),
                Helper::format_row('PHP Max Post Size', $post_max, Helper::size_in_mb($post_max) >= 40),
                Helper::format_row('GD Installed', extension_loaded('gd') ? 'Yes' : 'No', extension_loaded('gd')),
                Helper::format_row('ZIP Installed', extension_loaded('zip') ? 'Yes' : 'No', extension_loaded('zip')),
            ),
            'wordpress' => array(
                Helper::format_row('Site URL', site_url()),
                Helper::format_row('Language', get_locale()),
                Helper::format_row('Time Zone', wp_timezone_string()),
                Helper::format_row('WP Multisite', is_multisite() ? 'Yes' : 'No'),
                Helper::format_row('WordPress Version', $wp_ver, version_compare($wp_ver, '6.0.0', '>=')),
                Helper::format_row('Memory Limit', WP_MEMORY_LIMIT, Helper::size_in_mb(WP_MEMORY_LIMIT) >= 256),
                Helper::format_row('Max Memory Limit', WP_MAX_MEMORY_LIMIT, Helper::size_in_mb(WP_MAX_MEMORY_LIMIT) >= 256),
                Helper::format_row('Max Upload Size', size_format($upload), $upload / MB_IN_BYTES >= 40),
            ),
            'theme' => array(
                Helper::format_row('Name', $theme->get('Name')),
                Helper::format_row('Version', $theme->get('Version')),
                Helper::format_row('Author', wp_strip_all_tags((string) $theme->get('Author'))),
            ),
            'plugins' => $plugins,
        );
    }
}
