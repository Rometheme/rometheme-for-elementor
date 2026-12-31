<?php
/**
 * Plugin Name: RTMKit MCP
 * Description: Exposes RTMKit widgets as WordPress/MCP abilities.
 * Version: 0.1.0
 * Requires at least: 6.9
 * Requires PHP: 8.0
 */
namespace RTMKit\MCP;

if (!defined('ABSPATH')) {
    exit;
}

use RTMKit\MCP\Main\Abilities;
use RTMKit\MCP\Main\Editor;
use RTMKit\MCP\Main\GlobalKit;
use RTMKit\MCP\Main\Icons;
use RTMKit\MCP\Main\LiveSync;
use RTMKit\MCP\Main\Media;
use RTMKit\MCP\Main\Pages;
use RTMKit\MCP\Main\Settings;
use RTMKit\MCP\Main\ThemeBuilder;
use RTMKit\MCP\Main\Writer;

class RtmkitMcp
{
    private static $instance;

    public static function instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init()
    {
        \WP\MCP\Core\McpAdapter::instance();
        Settings::init();
        LiveSync::init();
        add_filter('mcp_adapter_default_server_config', [Abilities::class, 'expose_as_tools']);
        // Only register abilities when the Abilities API is available.
        if (function_exists('wp_register_ability')) {
            add_action('wp_abilities_api_categories_init', [Abilities::class, 'register_category']);
            add_action('wp_abilities_api_init', static function () {
                Abilities::register_read();
                Icons::register_read();
                GlobalKit::register_read();
                ThemeBuilder::register_read();
                Pages::register_read();
                Media::register_read();
                if (get_option(RTMKIT_OPT_WRITE)) {
                    Writer::register();
                    GlobalKit::register_write();
                    ThemeBuilder::register_write();
                    Pages::register_write();
                    Media::register_write();
                }
            });
        }

        // Editor hooks are only relevant when Elementor is active.
        if (did_action('elementor/loaded')) {
            Editor::init();
        } else {
            add_action('elementor/loaded', [Editor::class, 'init']);
        }

        // Show dependency notices only on RTMKit / MCP settings pages.
        add_action('admin_notices', static function () {
            if (!current_user_can('manage_options')) {
                return;
            }
            $screen = function_exists('get_current_screen') ? get_current_screen() : null;
            if (!$screen || empty($screen->id)) {
                return;
            }
            if (strpos($screen->id, 'rtmkit') === false && strpos($screen->id, 'mcp') === false) {
                return;
            }
            $missing = [];
            if (!function_exists('wp_register_ability')) {
                $missing[] = __('WordPress 6.9+ (Abilities API)', 'rometheme-for-elementor');
            }
            if (!did_action('elementor/loaded')) {
                $missing[] = __('Elementor', 'rometheme-for-elementor');
            }
            if (!did_action('rtmkit_loaded')) {
                $missing[] = __('RTMKit core', 'rometheme-for-elementor');
            }
            if ($missing) {
                printf(
                    '<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
                    esc_html(
                        sprintf(
                            /* translators: %s: comma-separated list of missing requirements */
                            __('RTMKit MCP requires: %s.', 'rometheme-for-elementor'),
                            implode(', ', $missing)
                        )
                    )
                );
            }
        });
    }
}
