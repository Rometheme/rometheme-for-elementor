<?php

namespace RTMKit\Core;

/**
 * Plugin
 *
 * Main plugin class for RomeThemeKit.
 *
 * @package RTMKit\Core
 */

use Exception;

if (!defined('ABSPATH'))
    exit;

class Plugin
{
    protected $modules;

    protected static $instance;

    /**
     * Get the singleton instance of the Plugin class.
     *
     * @return Plugin
     */
    public static function instance(): self
    {
        if (!isset(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init()
    {
        if (!$this->wizard_setup_check()) {
            (new \RTMKit\Modules\SetupWizard\SetupWizardModule())->init();
        }
        $this->runner();
    }

    function redirect()
    {
        if (!is_admin()) {
            return;
        }

        if (!current_user_can('manage_options')) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!isset($_GET['page'])) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $page = sanitize_key(wp_unslash($_GET['page']));

        // Only handle slugs owned by RTMKit; leave other plugins' admin pages untouched.
        $rtmkit_pages = [
            'rtmkit',
            'rtmkit-setup-wizard',
            'rtm-update',
            'romethemekit',
        ];

        if (!in_array($page, $rtmkit_pages, true)) {
            return;
        }

        if ($page === 'rtmkit-setup-wizard') {
            if ($this->wizard_setup_check() !== false) {
                wp_safe_redirect(admin_url('admin.php?page=rtmkit'));
                exit;
            }
            return;
        }

        if ($this->wizard_setup_check() === false) {
            wp_safe_redirect(admin_url('admin.php?page=rtmkit-setup-wizard'));
            exit;
        }

        if ($page === 'rtm-update' || $page === 'romethemekit') {
            wp_safe_redirect(admin_url('admin.php?page=rtmkit'));
            exit;
        }
    }

    public function before_plugin_load()
    {
        add_action('admin_page_access_denied', [$this, 'redirect']);
        add_action('upgrader_process_complete', function ($upgrader, $hook_extra) {

            if (
                empty($hook_extra['action']) ||
                empty($hook_extra['type']) ||
                $hook_extra['action'] !== 'update' ||
                $hook_extra['type'] !== 'plugin'
            ) {
                return;
            }

            if (
                empty($hook_extra['plugins']) ||
                !in_array(plugin_basename(RTM_KIT_FILE), $hook_extra['plugins'], true)
            ) {
                return;
            }

            $this->rtm_handle_install_upgrade();
        }, 10, 2);
        add_action('admin_init', function () {


            $saved = get_option('rtmkit_version');

            if ($saved !== RTM_KIT_VERSION) {
                \RTMKit\Core\Plugin::instance()->rtm_handle_install_upgrade();
            }


            if (get_option('rtmkit_redirect_wizard') === false) {
                return;
            }

            if (
                wp_doing_ajax() ||
                wp_doing_cron() ||
                defined('WP_CLI') ||
                is_network_admin() ||
                !current_user_can('manage_options')
            ) {
                return;
            }

            // Avoid redirect loop.
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if (!empty($_GET['rtmkit_redirected'])) {
                return;
            }

            // Do not redirect if already on the setup wizard.
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if (!empty($_GET['page']) && $_GET['page'] === 'rtmkit-setup-wizard' && $this->wizard_setup_check() === false) {
                return;
            }

            $url = add_query_arg(
                'rtmkit_redirected',
                '1',
                admin_url('admin.php?page=rtmkit-setup-wizard')
            );


            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if (!empty($_GET['page']) && ($_GET['page'] === 'rtm-update' || $_GET['page'] === 'rtmkit' || $_GET['page'] === 'romethemekit') && $this->wizard_setup_check() === false) {
                $url = admin_url('admin.php?page=rtmkit-setup-wizard');
                wp_safe_redirect($url);
                exit;
            }

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if (!empty($_GET['page']) && $_GET['page'] === 'rtmkit-setup-wizard' && $this->wizard_setup_check() !== false) {
                wp_safe_redirect(admin_url('admin.php?page=rtmkit'));
                exit;
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ($this->wizard_setup_check() === false) {
                wp_safe_redirect($url);
                exit;
            }
        }, 0);
    }

    public function wizard_setup_check()
    {
        $setup_complete = get_option('rtmkit_wizard_setup_complete_2.0', false);
        return $setup_complete;
    }

    public function runner()
    {
        $this->modules = [
            'menu' => \RTMKit\Modules\Menu::class,
            'plugin_api' => PluginApi::class,
            'modules' => \RTMKit\Modules\Manager::class,
            'widget_module' => \RTMKit\Modules\Widgets\WidgetModule::class,
            'extensions' => \RTMKit\Modules\Extensions\ExtensionModule::class,
            'themebuilder' => \RTMKit\Modules\Themebuilder\ThemebuilderModule::class,
            'templatekits' => \RTMKit\Modules\Templatekits\TemplatekitModule::class,
            'icons' => \RTMKit\Modules\RTMIcons\RTMIconsModule::class,
            'submission' => \RTMKit\Modules\Submission\SubmissionModule::class,
            'editor_canvas' => \RTMKit\Modules\Helper\EditorCanvas::class,
            'mcp' => \RTMKit\MCP\RtmkitMcp::class,
            'ai' => \RTMKit\AI\RtmkitAi::class,
            'dashboard' => \RTMKit\Dashboard\EntryPoint::class
        ];

        // Register WP-CLI cache commands if available
        if (defined('WP_CLI') && WP_CLI) {
            \WP_CLI::add_command('rtmkit cache', 'RTMKit\Commands\CacheCommand');
        }

        add_action('rtmkit_loaded', [$this, 'load']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_system_panel_assets']);
        add_action('wp_enqueue_scripts', function () {
            wp_register_style('rtmkit-animate-css', RTM_KIT_URL . 'assets/css/animate.min.css', [], RTM_KIT_VERSION);

            if (!is_user_logged_in() || !current_user_can('manage_options')) {
                return;
            }

            $this->enqueue_system_panel_assets();
        });
    }

    public function enqueue_system_panel_assets()
    {
        wp_enqueue_style('rtmkit-system-panel', RTM_KIT_URL . 'assets/css/panel_system.css', [], RTM_KIT_VERSION);
        wp_enqueue_script('rtmkit-system-panel', RTM_KIT_URL . 'assets/js/panel_system.js', ['jquery'], RTM_KIT_VERSION, true);
    }

    /**
     * Load plugin modules and hooks.
     *
     * @return void
     */
    public function load()
    {
        try {
            $this->loadModules();
            add_action('elementor/editor/after_enqueue_scripts', [$this, 'enqueue_panel_styles']);
            add_filter('admin_footer_text', function ($text) {
                $screen = get_current_screen();

                if (!$screen) {
                    return $text;
                }

                // Example: only hide footer text on the plugin page.
                if ($screen->id === 'toplevel_page_rtmkit') {
                    return '';
                }

                return $text;
            });

            add_filter('update_footer', function ($text) {
                $screen = get_current_screen();

                if ($screen && $screen->id === 'toplevel_page_rtmkit') {
                    return '';
                }

                return $text;
            }, 11);

            new \RTMKit\Modules\Helper\Banner();
        } catch (Exception $e) {
            if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('[RTMKit] Module initialization error: ' . $e->getMessage());
            }
        }
    }

    /**
     * Load registered plugin modules.
     *
     * @return void
     */
    protected function loadModules(): void
    {
        foreach ($this->modules as $module => $class) {
            (new $class())->init();
        }
    }

    /**
     * Check if the RomeThemeForm plugin is active.
     *
     * @return bool
     */
    public function has_rtmform(): bool
    {
        include_once(ABSPATH . 'wp-admin/includes/plugin.php');
        return is_plugin_active('romethemeform/rometheme-form.php');
    }

    public function enqueue_panel_styles()
    {
        if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
            wp_enqueue_style('rtmkit-elementor-panel', RTM_KIT_URL . 'assets/css/panel.css', [], RTM_KIT_VERSION);
        }
    }

    public function pro_is_active(): bool
    {
        return (bool) apply_filters('rtmkit_pro_is_active', false);
    }

    public function is_linked_account(): bool
    {
        return (bool) apply_filters('rtmkit_is_linked_account', false);
    }

    public function get_linked_account_info(string|null $key = null): array|string|null
    {
        return apply_filters('rtmkit_linked_account_info', null, $key);
    }

    public function rtm_handle_install_upgrade()
    {
        update_option('rtmkit_version', RTM_KIT_VERSION);
        \RTMKit\Dashboard\Services\ReviewService::ensure_timestamps();

        $wizardComplete = get_option('rtmkit_wizard_setup_complete_2.0', false);

        if (!$wizardComplete) {
            add_option('rtmkit_redirect_wizard', true);
        }

        // OPTIMIZATION: Clear all RTMKit caches on plugin update/activation
        if (class_exists('\RTMKit\Modules\Helper\CacheManager')) {
            \RTMKit\Modules\Helper\CacheManager::instance()->clear_all();
        }
    }
}
