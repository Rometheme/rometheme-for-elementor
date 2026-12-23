<?php

/**
 * Plugin Name:       RTMKit Addons for Elementor
 * Description:      The best toolkit solution for Elementor. Enjoy advanced addons, theme builders, forms, icons, and ready-made templates to create stunning websites quickly and effortlessly.
 * Version:           3.0.4
 * Requires at least: 6.9
 * Requires PHP:      8.3
 * Author:            Rometheme
 * Author URI: 	  	  https://rometheme.net/
 * License: 		   GPLv2 or later
 * License URI: 		  https://www.gnu.org/licenses/gpl-2.0.html
 * Requires Plugins: elementor 
 * Elementor tested up to: 4.4.0
 * Elementor Pro tested up to: 4.4.0
 * Text Domain:      rometheme-for-elementor
 * The best toolkit solution for Elementor. Enjoy advanced addons, theme builders, forms, icons, and ready-made templates to create stunning websites quickly and effortlessly.
 */
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}
defined('RTM_KIT_VERSION') || define('RTM_KIT_VERSION', '3.0.4');
defined('RTM_KIT_DIR') || define('RTM_KIT_DIR', plugin_dir_path(__FILE__));
defined('RTM_KIT_URL') || define('RTM_KIT_URL', plugin_dir_url(__FILE__));
defined('RTM_KIT_FILE') || define('RTM_KIT_FILE', __FILE__);
defined('RTMKIT_PATH') || define('RTMKIT_PATH', __DIR__);
defined('RTMKIT_OPT_WRITE') || define('RTMKIT_OPT_WRITE', 'rtmkit_mcp_allow_write');
defined('RTMKIT_DASHBOARD_SLUG') || define('RTMKIT_DASHBOARD_SLUG', 'rtmkit-dashboard');
defined('RTMKIT_DASHBOARD_SPAM') || define('RTMKIT_DASHBOARD_SPAM', 'rform_spam');


// Load Composer autoloader
if (!file_exists(RTM_KIT_DIR . 'vendor/autoload.php')) {
    wp_die('Please run <code>composer install</code> in the plugin directory to install dependencies.');
}
require_once RTM_KIT_DIR . 'vendor/autoload.php';

add_action('plugins_loaded', function () {
    \RTMKit\MCP\Main\OAuth::init();
}, 1);

/**
 * Initialize the plugin.
 */

require_once RTM_KIT_DIR . 'Inc/Core/Plugin.php';
register_activation_hook(RTM_KIT_FILE, function () {
    \RTMKit\Core\Plugin::instance()->rtm_handle_install_upgrade();
});

if (!function_exists('rtmkit_upgrade_url')) {
    function rtmkit_upgrade_url(string $placement, string $to = 'rtmkit'): string
    {
        return (string) apply_filters('rtmkit_upgrade_url', 'https://store.rometheme.net/pricing', $placement, $to);
    }
}

if (!function_exists('rtmkit_dashboard_takeover')) {
    function rtmkit_dashboard_takeover(): bool
    {
        return (bool) apply_filters('rtmkit_dashboard_takeover', true);
    }
}

if (!function_exists('rtmkit_dashboard_upgrade_url')) {
    function rtmkit_dashboard_upgrade_url(string $placement): string
    {
        return rtmkit_upgrade_url($placement);
    }
}

if (!function_exists('rtmkit_get_setting')) {
    /**
     * Read a value from a schema-registered settings section
     * (see `rtmkit_settings_schema` filter).
     *
     * @param string      $section  Section id, e.g. `page_title`.
     * @param string|null $field    Field id. Null returns every field of the section.
     * @param mixed       $fallback Returned when the section/field is not registered.
     * @return mixed
     */
    function rtmkit_get_setting(string $section, ?string $field = null, $fallback = null)
    {
        if (null === $field) {
            return \RTMKit\Dashboard\Manager\SchemaSettingService::get_values($section);
        }
        return \RTMKit\Dashboard\Manager\SchemaSettingService::get_value($section, $field, $fallback);
    }
}

if (!function_exists('rtmkit_license_label')) {
    /**
     * License label for the "License:" row on the admin page: the product name
     * from the legacy RTMKit Pro, the linked RTMHub account plan, or "Free".
     * Also used by companion plugins, such as Form Settings in RTMForm.
     */
    function rtmkit_license_label(): string
    {
        return (string) apply_filters('rtmkit_license_label', 'Free');
    }
}
add_action('plugins_loaded', function () {
    if (!class_exists('RTMKit\Core\Plugin')) {
        add_action('admin_notices', function () {
            echo '<div class="notice notice-error"><p>' . esc_html__('RTMKit failed to load. Please reinstall the plugin.', 'rometheme-for-elementor') . '</p></div>';
        });
        return;
    }

    if (!did_action('elementor/loaded')) {
        return;
    }

    \RTMKit\Core\Plugin::instance()->init();
    do_action('rtmkit_loaded');
}, 20);
