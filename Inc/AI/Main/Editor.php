<?php
namespace RTMKit\AI\Main;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enqueues the floating In-Editor AI Assistant panel inside the Elementor Editor.
 */
final class Editor
{
    public static function init(): void
    {
        add_action('elementor/editor/before_enqueue_scripts', [self::class, 'enqueue']);
    }

    public static function enqueue(): void
    {
        if (!Settings::is_enabled()) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $post_id = isset($_GET['post']) ? (int) $_GET['post'] : (int) get_the_ID();
        if ($post_id <= 0 || !current_user_can('edit_post', $post_id)) {
            return;
        }

        $build_dir = defined('RTM_KIT_DIR') ? RTM_KIT_DIR . 'build/' : dirname(__DIR__, 3) . '/build/';
        $build_url = defined('RTM_KIT_URL') ? RTM_KIT_URL . 'build/' : plugins_url('build/', dirname(__DIR__, 2));

        $css = $build_dir . 'ai-panel.css';
        $js = $build_dir . 'ai-panel.js';
        $deps = ['wp-element', 'wp-i18n', 'jquery'];

        // Fallback to legacy vanilla assets if build/ai-panel.js has not been compiled yet.
        if (!file_exists($js)) {
            $base_dir = dirname(__DIR__) . '/assets/';
            $base_url = plugins_url('assets/', __DIR__);
            $css = $base_dir . 'ai-panel.css';
            $js = $base_dir . 'ai-panel.js';
            $css_url = $base_url . 'ai-panel.css';
            $js_url = $base_url . 'ai-panel.js';
            $deps = ['jquery'];
        } else {
            $css_url = $build_url . 'ai-panel.css';
            $js_url = $build_url . 'ai-panel.js';
        }

        if (file_exists($css)) {
            wp_enqueue_style('rtmkit-ai-panel', $css_url, [], (string) filemtime($css));
        }

        if (file_exists($js)) {
            $pub = Settings::get_public();
            wp_enqueue_script('rtmkit-ai-panel', $js_url, $deps, (string) filemtime($js), true);
            wp_add_inline_script('rtmkit-ai-panel', 'window.RTMKitAI=' . wp_json_encode([
                'postId' => $post_id,
                'chatEndpoint' => esc_url_raw(rest_url(Settings::REST_NAMESPACE . '/ai/chat')),
                'nonce' => wp_create_nonce('wp_rest'),
                'hasApiKey' => (bool) $pub['hasApiKey'],
                'provider' => (string) $pub['provider'],
                'model' => (string) $pub['model'],
                'allowEdit' => (bool) $pub['allowEdit'],
                'capabilities' => $pub['capabilities'] ?? ['text' => true, 'vision' => false, 'image_generation' => false, 'files' => false],
                'settingsUrl' => esc_url_raw(admin_url('admin.php?page=rtmkit#/settings')),
            ]) . ';', 'before');
        }
    }
}
