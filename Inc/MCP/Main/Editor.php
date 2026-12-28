<?php
namespace RTMKit\MCP\Main;

if (!defined('ABSPATH')) {
    exit;
}

final class Editor
{

    public static function init(): void
    {
        add_action('elementor/editor/before_enqueue_scripts', [self::class, 'enqueue']);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue_frontend']);
    }

    public static function enqueue(): void
    {
        $file = plugin_dir_path(__DIR__) . 'build/angie.js';
        if (file_exists($file)) {
            wp_enqueue_script('rtmkit-mcp-angie', plugins_url('build/angie.js', __DIR__), [], filemtime($file), true);
            wp_add_inline_script('rtmkit-mcp-angie', 'window.RTMKitMCP=' . wp_json_encode([
                'root' => esc_url_raw(rest_url('wp-abilities/v1/abilities/')),
                'nonce' => wp_create_nonce('wp_rest'),
                'allowWrite' => (bool) get_option(RTMKIT_OPT_WRITE),
            ]) . ';', 'before');
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only Elementor editor post ID; capability checked on the next line.
        $post_id = isset($_GET['post']) ? absint(wp_unslash($_GET['post'])) : (int) get_the_ID();
        if ($post_id > 0 && current_user_can('edit_post', $post_id)) {
            self::enqueue_live_sync($post_id, 'editor');
        }
    }

    public static function enqueue_frontend(): void
    {
        if (is_admin() || !is_user_logged_in() || !is_singular()) {
            return;
        }
        // Do not double-inject inside Elementor's own preview iframe (the editor shell handles it).
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only Elementor preview detection flag.
        if (isset($_GET['elementor-preview'])) {
            return;
        }

        $post_id = (int) get_queried_object_id();
        if ($post_id <= 0 || !current_user_can('edit_post', $post_id)) {
            return;
        }

        if (class_exists('\Elementor\Plugin')) {
            $doc = \Elementor\Plugin::$instance->documents->get($post_id);
            if (!$doc || !$doc->is_built_with_elementor()) {
                return;
            }
        }

        self::enqueue_live_sync($post_id, 'frontend');
    }

    private static function enqueue_live_sync(int $post_id, string $mode): void
    {
        $base_dir = plugin_dir_path(__DIR__) . 'assets/';
        $base_url = plugins_url('assets/', __DIR__);

        $css = $base_dir . 'live-sync.css';
        $js = $base_dir . 'live-sync.js';

        if (file_exists($css)) {
            wp_enqueue_style('rtmkit-mcp-live-sync', $base_url . 'live-sync.css', [], filemtime($css));
        }
        if (file_exists($js)) {
            wp_enqueue_script('rtmkit-mcp-live-sync', $base_url . 'live-sync.js', [], filemtime($js), true);
            wp_add_inline_script('rtmkit-mcp-live-sync', 'window.RTMKitMCPLive=' . wp_json_encode([
                'mode' => $mode,
                'postId' => $post_id,
                'endpoint' => esc_url_raw(rest_url(LiveSync::REST_NAMESPACE . '/mcp/live-status')),
                'nonce' => wp_create_nonce('wp_rest'),
                'initialRevision' => LiveSync::get_revision($post_id),
                'allowWrite' => (bool) get_option(RTMKIT_OPT_WRITE),
            ]) . ';', 'before');
        }
    }
}
