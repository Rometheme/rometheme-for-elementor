<?php

namespace RTMKit\Modules\Helper;

if (! defined('ABSPATH')) exit;

/**
 * Elementor editor and preview canvas integration, asset loading, and template AJAX handlers.
 */
class EditorCanvas
{
    private static $instance;

    /**
     * Get the singleton instance.
     *
     * @return self
     */
    public static function instance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init()
    {
        add_action('elementor/preview/enqueue_styles', [$this, 'preview_styles']);
        add_action('elementor/preview/enqueue_scripts', [$this, 'preview_scripts']);
        add_action('elementor/editor/after_enqueue_styles', [$this, 'editor_styles']);
        add_action('elementor/editor/before_enqueue_scripts', [$this, 'editor_scripts']);
        add_action('elementor/editor/footer', array($this, 'script_var'));
        add_action('elementor/frontend/after_enqueue_scripts', [$this, 'frontend_scripts']);
        if (wp_doing_ajax()) {
            add_action('wp_ajax_rtmkit_fetch_layout_lib', [$this, 'fetch_layout_lib']);
            add_action('wp_ajax_rtmkit_fetch_lib', [$this, 'fetch_lib']);
            add_action('wp_ajax_rtmkit_template_category', [$this, 'template_category']);
            add_action('wp_ajax_rtmkit_get_installed_templates', [$this, 'get_installed_templates']);
            add_action('wp_ajax_rtmkit_get_installed_template', [$this, 'get_installed_template']);
            add_action('wp_ajax_rtmkit_get_template_content', [$this, 'get_template_content']);
            add_action('wp_ajax_rtmkit_is_pro_active', [$this, 'is_pro_active']);
        }
    }

    public function is_pro_active()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');

        wp_send_json_success(\RTMKit\Core\Plugin::instance()->pro_is_active());
    }

    public function template_category()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Access Denied.');
            wp_die();
        }
        wp_send_json_success(\RTMKit\Modules\Templatekits\TemplatekitAPI::instance()->get_template_categories());
    }

    public function fetch_lib()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Access Denied.');
            wp_die();
        }
        wp_send_json_success(\RTMKit\Modules\Templatekits\TemplatekitAPI::instance()->_get_template_data('templatekits'));
    }

    public function get_installed_templates()
    {
        check_ajax_referer('rtm_template_nonce', 'wpnonce');

        // SECURITY FIX: Add capability check to prevent IDOR vulnerability
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Access Denied: Insufficient permissions', 403);
            wp_die();
        }

        $templates = get_option('rtm_template_installed', []);
        $upload_dir = wp_upload_dir();
        $rtmTemplateDir = $upload_dir['basedir'] . '/rometheme_template';
        $base_real = realpath($rtmTemplateDir);
        $data = [];

        if (false === $base_real || !is_array($templates)) {
            wp_send_json_success($data);
        }

        foreach ($templates as $template => $v) {
            if (!is_string($template) || !preg_match('/\A[A-Za-z0-9_-]+\z/', $template)) {
                continue;
            }

            $manifest_path = realpath($rtmTemplateDir . '/' . $template . '/manifest.json');
            if (false === $manifest_path || 0 !== strpos($manifest_path, $base_real . DIRECTORY_SEPARATOR) || !is_file($manifest_path)) {
                continue;
            }

            $id = $v['template_id'] ?? '';
            $manifest = json_decode(file_get_contents($manifest_path));
            if (!$manifest || empty($manifest->templates) || !is_array($manifest->templates)) {
                continue;
            }

            $preview = '';
            foreach ($manifest->templates as $item) {
                if (isset($item->name) && stripos($item->name, 'home') !== false) {
                    $preview = $item->preview_url ?? '';
                }
            }
            $data[$template] = [
                'id' => $id,
                'name' => $manifest->title ?? '',
                'image_preview_url' =>  \RTMKit\Modules\Templatekits\TemplatekitModule::instance()->get_template_image_preview_url($id),
                'preview_url' => $preview
            ];
        }

        wp_send_json_success($data);
    }

    public function get_installed_template()
    {
        check_ajax_referer('rtm_template_nonce', 'wpnonce');

        // SECURITY FIX: Add capability check to prevent IDOR vulnerability
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Access Denied: Insufficient permissions', 403);
            wp_die();
        }

        $hashId = isset($_POST['template'])
            ? sanitize_text_field(wp_unslash($_POST['template']))
            : '';

        if ('' === $hashId || !preg_match('/\A[A-Za-z0-9_-]+\z/', $hashId)) {
            wp_send_json_error('Invalid template identifier.', 400);
        }

        $upload_dir = wp_upload_dir();
        $rtmTemplateDir = $upload_dir['basedir'] . '/rometheme_template';
        $base_real = realpath($rtmTemplateDir);
        $manifest_path = realpath($rtmTemplateDir . '/' . $hashId . '/manifest.json');

        if (false === $base_real || false === $manifest_path || 0 !== strpos($manifest_path, $base_real . DIRECTORY_SEPARATOR) || !is_file($manifest_path)) {
            wp_send_json_error('Template manifest not found.', 404);
        }

        $imported = get_option('rtm_import_template_' . $hashId, []);
        $manifest = json_decode(file_get_contents($manifest_path), true);
        $rtmTemplateUrl = $upload_dir['baseurl'] . '/rometheme_template/' . $hashId;
        if (is_array($manifest)) {
            $manifest['path_url'] = $rtmTemplateUrl;
        }

        $data = [
            "imported" => $imported,
            "manifest" => $manifest,
            "description" => \RTMKit\Modules\Templatekits\TemplatekitModule::instance()->get_template_description(\RTMKit\Modules\Templatekits\TemplatekitModule::instance()->get_installed_template_id($hashId))
        ];
        wp_send_json_success($data);
    }
    public function preview_styles()
    {
        wp_enqueue_style('rkit-preview-style', RTM_KIT_URL . 'assets/css/preview.css');

        // Enqueue Elementor's built-in Swiper CSS and slider widget styles for live preview mode
        wp_enqueue_style('e-swiper');
        wp_enqueue_style('rtmkit-element-home_slider');
        wp_enqueue_style('rtmkit-element-card_slider');
        wp_enqueue_style('rtmkit-element-testimonial_carousel');
    }

    public function preview_scripts()
    {
        // Enqueue element scripts for preview mode to ensure Swiper and other widgets work in live preview
        wp_enqueue_script('rkit-js', RTM_KIT_URL . 'assets/js/rkit.js', [], RTM_KIT_VERSION, true);
        wp_enqueue_script('rkit-library-script', RTM_KIT_URL . 'assets/js/script.js', ['jquery'], RTM_KIT_VERSION);

        // Enqueue Elementor's built-in Swiper and slider widget scripts for live preview mode
        // Elementor's swiper is registered by Elementor's Frontend class
        wp_enqueue_script('swiper');

        wp_enqueue_script('rtmkit-element-home_slider');
        wp_enqueue_script('rtmkit-element-card_slider');
        wp_enqueue_script('rtmkit-element-testimonial_carousel');
    }

    public function frontend_scripts()
    {
        // Elementor's built-in Swiper is already available globally, no inline script needed
    }

    public function editor_styles()
    {
        wp_enqueue_style('rkit-library-style', RTM_KIT_URL . 'assets/css/style.css');
    }

    public function editor_scripts()
    {
        $template_nonce =  wp_create_nonce('rtm_template_nonce');
        wp_enqueue_script('rkit-js', RTM_KIT_URL . 'assets/js/rkit.js', [], RTM_KIT_VERSION, true);
        wp_enqueue_script('rkit-library-script', RTM_KIT_URL . 'assets/js/script.js', ['jquery'], RTM_KIT_VERSION);
        wp_localize_script('rkit-library-script', 'rkit_libs', [
            'logo_url' => RTM_KIT_URL . '/assets/images/romethemekit.svg',
            'ajax_url' => admin_url('admin-ajax.php'),
            'template_nonce' => $template_nonce,
            'rtmkit_nonce' => wp_create_nonce('rtmkit_nonce'),
            'upgrade_url' => [
                'go_pro'             => rtmkit_upgrade_url('editor.go_pro', 'main'),
                'templatekit_locked' => rtmkit_upgrade_url('templatekit.locked'),
            ]
        ]);

        $this->enqueue_quickstart($template_nonce);
    }

    private function enqueue_quickstart(string $template_nonce)
    {
        $dir = RTM_KIT_DIR . 'build/';
        $url = RTM_KIT_URL . 'build/';

        if (!current_user_can('manage_options') || !file_exists($dir . 'editor.js')) {
            return;
        }

        wp_enqueue_style('rtmkit-bricolage-grotesque', RTM_KIT_URL . 'assets/css/bricolage-grotesque.css', [], RTM_KIT_VERSION);
        wp_enqueue_style('rtmkit-quickstart', $url . 'editor.css', ['rtmkit-bricolage-grotesque'], RTM_KIT_VERSION);
        wp_enqueue_script(
            'rtmkit-quickstart',
            $url . 'editor.js',
            ['react', 'react-dom', 'wp-element', 'wp-components', 'wp-data', 'wp-api-fetch', 'wp-i18n', 'wp-hooks'],
            RTM_KIT_VERSION,
            true
        );
        wp_set_script_translations('rtmkit-quickstart', 'rometheme-for-elementor', RTM_KIT_DIR . 'languages');

        $post_id = $this->editor_post_id();
        $target = $this->quickstart_target($post_id);

        $globals = [
            'pluginUrl' => RTM_KIT_URL,
            'adminUrl'  => admin_url(),
            'ajaxUrl'   => admin_url('admin-ajax.php'),
        ];

        $config = [
            'ajaxUrl'       => admin_url('admin-ajax.php'),
            'templateNonce' => $template_nonce,
            'isPro'         => \RTMKit\Core\Plugin::instance()->pro_is_active(),
            'upgradeUrl'    => rtmkit_upgrade_url('editor.quickstart'),
            'target'        => $target,
            'autoOpen'      => null !== $target && !$this->has_elementor_content($post_id),
        ];

        wp_add_inline_script(
            'rtmkit-quickstart',
            'window.RTMKIT_DASHBOARD = Object.assign({}, ' . wp_json_encode($globals) . ', window.RTMKIT_DASHBOARD || {});'
                . 'window.MY_PLUGIN = Object.assign({}, window.RTMKIT_DASHBOARD, window.MY_PLUGIN || {});'
                . 'window.RTMKIT_QUICKSTART = ' . wp_json_encode($config) . ';',
            'before'
        );

        do_action('rtmkit_editor_enqueue_assets');
    }

    private function editor_post_id(): int
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return isset($_GET['post']) ? absint(wp_unslash($_GET['post'])) : 0;
    }

    private function has_elementor_content(int $post_id): bool
    {
        if (!$post_id) {
            return false;
        }

        $data = get_post_meta($post_id, '_elementor_data', true);

        if (is_string($data)) {
            $data = json_decode($data, true);
        }

        return is_array($data) && !empty($data);
    }

    private function quickstart_target(int $post_id): ?array
    {
        $post_type = $post_id ? get_post_type($post_id) : '';

        $by_post_type = [
            'romethemeform_form' => ['tab' => 'form', 'category' => 'all'],
            'rtm_mega_menu'      => ['tab' => 'mega-menu', 'category' => 'all'],
            'rtm_popup'          => ['tab' => 'popup', 'category' => 'all'],
        ];

        if (isset($by_post_type[$post_type])) {
            $target = $by_post_type[$post_type];
        } elseif ('rometheme_template' === $post_type) {
            $categories = [
                'header'       => 'header',
                'footer'       => 'footer',
                'single_post'  => 'single',
                'single'       => 'single',
                'archive_post' => 'archive',
                'archive'      => 'archive',
                'error_404'    => '404-pages',
                '404'          => '404-pages',
            ];
            $type = (string) get_post_meta($post_id, 'rometheme_template_type', true);
            $target = isset($categories[$type]) ? ['tab' => 'template', 'category' => $categories[$type]] : null;
        } else {
            $target = null;
        }

        return apply_filters('rtmkit/quickstart/target', $target, $post_id, $post_type);
    }

    public function script_var()
    {
?>

        <script type="text/javascript">
            var rkitLO = {
                "btnIcon": "<?php echo esc_url(RTM_KIT_URL . '/assets/images/romethemekit.svg'); ?>",
                "api_url": "<?php echo esc_url('https://api.rtmwp.com/'); ?>",
                "default_tab": "template"
            };
        </script>

<?php
    }

    public function fetch_layout_lib()
    {
        if (
            ! isset($_GET['wpnonce']) ||
            ! wp_verify_nonce(
                sanitize_text_field(wp_unslash($_GET['wpnonce'])),
                'rtm_template_nonce'
            )
        ) {
            wp_send_json_error('Access Denied');
        }

        if (! current_user_can('manage_options')) {
            wp_send_json_error('Access Denied');
        }

        $url = 'https://api.rtmwp.com/wp-json/public/get_layout_api/';

        $id = sanitize_text_field(
            wp_unslash($_GET['id'] ?? '')
        );

        if (! empty($id)) {
            $url = add_query_arg(
                'id',
                $id,
                $url
            );
        }

        $response = wp_remote_get(
            $url,
            [
                'timeout' => 30,
                'headers' => [
                    'Accept' => 'application/json',
                ],
            ]
        );

        if (is_wp_error($response)) {
            wp_send_json_error(
                $response->get_error_message()
            );
        }

        $body = wp_remote_retrieve_body($response);

        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            wp_send_json_error('Invalid API response');
        }

        $include_pro = (bool) apply_filters('rtmkit_include_pro_templatekits', false);

        if (!$include_pro && is_array($data)) {
            $is_pro_entry = static function ($item): bool {
                if (!is_array($item)) {
                    return false;
                }
                $type = strtolower((string) ($item['template_type'] ?? ($item['type'] ?? '')));
                $plan = strtolower((string) ($item['plan'] ?? ''));
                return $type === 'pro' || $plan === 'pro' || !empty($item['is_pro']);
            };

            if (!empty($id)) {
                if ($is_pro_entry($data)) {
                    wp_send_json_error('This template requires RTMKit Pro.', 403);
                }
                if (isset($data['template']) && is_array($data['template'])) {
                    if ($is_pro_entry($data['template'])) {
                        wp_send_json_error('This template requires RTMKit Pro.', 403);
                    }
                    if (array_is_list($data['template'])) {
                        $filtered = array_values(array_filter($data['template'], static fn ($item) => !$is_pro_entry($item)));
                        if (empty($filtered) && !empty($data['template'])) {
                            wp_send_json_error('This template requires RTMKit Pro.', 403);
                        }
                        $data['template'] = $filtered;
                    }
                }
            } elseif (isset($data['template']) && is_array($data['template'])) {
                $data['template'] = array_values(array_filter($data['template'], static fn ($item) => !$is_pro_entry($item)));
            } elseif (array_is_list($data)) {
                $data = array_values(array_filter($data, static fn ($item) => !$is_pro_entry($item)));
            }
        }

        wp_send_json($data);
    }

    public function get_template_content()
    {
        if (!isset($_POST['wpnonce']) ||  ! check_ajax_referer('rtm_template_nonce', 'wpnonce')) {
            wp_send_json_error('Access Denied');
            wp_die();
        }

        // SECURITY FIX: Add capability check to prevent IDOR vulnerability
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Access Denied: Insufficient permissions');
            wp_die();
        }

        $id = isset($_POST['template'])
            ? absint(wp_unslash($_POST['template']))
            : 0;

        $elementorData = get_post_meta($id, '_elementor_data', true);

        $data = ['content' => json_decode($elementorData)];

        wp_send_json_success($data);
    }
}
