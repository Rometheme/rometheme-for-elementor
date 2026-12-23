<?php

namespace RTMKit\Modules\Widgets;

if (!defined('ABSPATH'))
    exit;

/**
 * Manages widget metadata, options persistence, Elementor registration, and AJAX handlers.
 */
class WidgetStorage
{
    // Disabled for WordPress.org plugin compliance - no external demo URLs
    const DEMO_URL_ELEMENTS = 'https://wordpress.org/support/plugin/rometheme-for-elementor/';
    const DEMO_URL_WOO = 'https://wordpress.org/support/plugin/rometheme-for-elementor/';
    const DEMO_URL_FORM = 'https://wordpress.org/support/plugin/rometheme-for-elementor/';

    /**
     * Demo slugs available under rometheme.net/plugins/elements/.
     * Other widgets link to the main listing page.
     */
    const DEMO_SLUGS = [
        'accordion', 'advanced-button', 'advanced-cards', 'advanced-categories', 'advanced-heading',
        'advanced-hero-slider', 'advanced-tabs', 'advanced-timeline', 'advanced-toggle', 'animated-circle-button',
        'animated-heading', 'audio-player', 'back-to-top', 'background-switcher', 'bar-chart', 'blockquote',
        'breadcrumb', 'call-to-action', 'card-carousel', 'client-carousel', 'client-grid', 'countdown', 'counter',
        'dual-button', 'filterable-gallery', 'header-info', 'hero-slider', 'image-accordion', 'image-box',
        'image-comparison', 'image-gallery', 'image-hotspot', 'image-marquee', 'image-stack-info',
        'interactive-link', 'interactive-showcase', 'line-chart', 'lottie', 'media-on-hover', 'mega-menu',
        'modal-box', 'nav-menu', 'offcanvas', 'pie-chart', 'post-block', 'post-carousel', 'post-grid', 'post-list',
        'price-list', 'pricing-image-box', 'pricing-table', 'progress-bar', 'search', 'site-logo', 'social-icons',
        'social-share', 'sub-menu', 'team', 'team-carousel', 'testimonial-carousel', 'text-marquee',
        'video-button', 'woo-product-carousel', 'woo-product-grid',
    ];

    /**
     * Widgets whose display name differs from their demo page slug.
     */
    const DEMO_SLUG_ALIASES = [
        'offcanvas' => 'offcanvas',
        'pricelist' => 'price-list',
        'interactivelinks' => 'interactive-link',
        'advanced_card' => 'advanced-cards',
    ];

    /**
     * Single Post widgets that have a free version in RTMKit (Inc/Elements/SinglePost).
     * When rtm-blog is active, it re-registers the same keys as Pro.
     */
    const FREE_SINGLE_POST_KEYS = ['posttitle', 'postfeaturedimage', 'postcontent', 'postinfo', 'postcomment', 'postnavigation'];

    private static $instance;

    public static function instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init(): void
    {
        if (wp_doing_ajax()) {
            add_action('wp_ajax_rtmkit_save_widget', [$this, 'save_widget']);
            add_action('wp_ajax_rtmkit_reset_all_widgets', [$this, 'reset_all_widgets']);
        }
        add_action('elementor/widgets/register', [$this, 'register_widget']);
        // Runs after companion plugins (e.g., rtm-woo at priority 20) finish registering their widgets.
        add_action('elementor/widgets/register', [$this, 'unregister_disabled_pro_widgets'], 100);
        add_action('elementor/widgets/register', [$this, 'register_extra_widgets'], 1000);
        $this->update_widgets_options();
    }

    /**
     * Companions such as rtm-woo register all their widgets without checking
     * the Widget Switcher status, so disabled widgets would still appear in the
     * editor. Here we unregister pro widgets whose status is explicitly false.
     * Widgets without a saved status are treated as active, matching rtm-elements.
     *
     * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
     * @return void
     */
    public function unregister_disabled_pro_widgets($widgets_manager)
    {
        if (!\RTMKit\Core\Plugin::instance()->pro_is_active()) {
            return;
        }

        $options = get_option('rkit-widget-pro-options', []);

        foreach ($this->get_widget_data('pro') as $key => $widget) {
            if (empty($widget['widget_name']) || !isset($options[$key]['status']) || $options[$key]['status']) {
                continue;
            }

            // Addon is inactive: the registered widget is the locked placeholder,
            // which must stay visible as a promo even if its toggle was turned off.
            if (!$this->is_pro_with_companion_active($widget['plugin_required'] ?? null)) {
                continue;
            }

            if ($widgets_manager->get_widget_types($widget['widget_name'])) {
                $widgets_manager->unregister($widget['widget_name']);
            }
        }
    }

    public function get_active_widgets($type = null)
    {
        $all_widgets = $this->get_widget_options();
        $active_widgets = [];

        foreach ($all_widgets as $key => $widget) {
            if (isset($widget['status']) && $widget['status']) {
                $active_widgets[$key] = $widget;
            }
        }

        if ($type) {
            $filtered = [];
            foreach ($active_widgets as $key => $widget) {
                $widgetData = $this->get_widget_data_by_key($key);
                if (isset($widgetData['type']) && $widgetData['type'] === $type) {
                    $filtered[$key] = $widget;
                }
            }
            return $filtered;
        }

        return $active_widgets;
    }

    public function register_widget($widgets_manager)
    {
        $widget_lists = get_option('rkit-widget-options');
        $active_widgets = $this->get_active_widgets();
        $widget_data = $this->get_widget_data();

        // The Elementor panel orders widgets by registration order: sort A-Z by name.
        uksort($active_widgets, function ($a, $b) use ($widget_data) {
            return strcasecmp($widget_data[$a]['name'] ?? $a, $widget_data[$b]['name'] ?? $b);
        });

        foreach ($active_widgets as $key => $widget) {

            if (!isset($widget_data[$key])) {
                continue;
            }

            // Read widget type from metadata (rtmwp.json), not from $widget in the
            // database option, which only stores ['status' => bool] and never has 'type'.
            if (isset($widget_data[$key]['type']) && $widget_data[$key]['type'] === 'pro') {
                continue;
            }

            if (isset($widget_data[$key]['type']) && $widget_data[$key]['type'] === 'form') {
                continue;
            }

            $primaryNs = ($widget_data[$key]['category'] === 'header') ? 'RTMKit\\Widgets\\' : 'RTMKit\\Elements\\';
            $fallbackNs = ($primaryNs === 'RTMKit\\Widgets\\') ? 'RTMKit\\Elements\\' : 'RTMKit\\Widgets\\';
            $className = $primaryNs . $widget_data[$key]['class_name'];

            // Some header-category widgets (e.g., BackToTop, SocialIcon) live in
            // Inc/Elements, so try the fallback namespace before skipping the widget.
            if (!class_exists($className) && class_exists($fallbackNs . $widget_data[$key]['class_name'])) {
                $className = $fallbackNs . $widget_data[$key]['class_name'];
            }

            $className = apply_filters('rtmkit_widget_class_name', $className, $key, $widget_data[$key]);

            $requiredPlugins = isset($widget_data[$key]['plugin_required']) ? $widget_data[$key]['plugin_required'] : null;

            if ($this->is_required_plugins_active($requiredPlugins) && class_exists($className)) {
                $widgets_manager->register(new $className());
            }
        }

        /**
         * Fires after RTMKit widgets are registered with Elementor.
         *
         * @since 1.0.0
         *
         * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
         */
        do_action('rtmkit_after_register_widgets', $widgets_manager);
    }

    /**
     * Hook for external addons to register additional Elementor widgets.
     *
     * @param \Elementor\Widgets_Manager $widgets_manager
     */
    public function register_extra_widgets($widgets_manager)
    {
        do_action('rtmkit_register_extra_widgets', $widgets_manager);
    }

    protected function update_widgets_options()
    {
        $this->sync_widget_option('rkit-widget-options', $this->get_widget_by_type('free'));

        if (\RTMKit\Core\Plugin::instance()->has_rtmform()) {
            $this->sync_widget_option('rform-widget-options', $this->get_widget_by_category('form'));
        }
    }

    private function sync_widget_option($option_name, array $defaults)
    {
        $current = get_option($option_name);

        if (empty($current) || !is_array($current)) {
            update_option($option_name, $defaults);
            return;
        }

        $missing = array_diff_key($defaults, $current);

        if (!empty($missing)) {
            update_option($option_name, $current + $missing);
        }
    }

    public function get_widget_data($type = null)
    {
        $widgetsFreeFileJson = RTM_KIT_DIR . '/metadata/widgets.json';
        $formWidgetsFileJson = RTM_KIT_DIR . '/metadata/form_widgets.json';
        $formWidgets = file_exists($formWidgetsFileJson) ? json_decode(file_get_contents($formWidgetsFileJson), true) : [];
        $widgetsFree = file_exists($widgetsFreeFileJson) ? json_decode(file_get_contents($widgetsFreeFileJson), true) : [];
        $widgetsPro = [];

        $allWidgetFree =  apply_filters('rtmkit_widget_data_free', $widgetsFree);
        $allWidgetPro = apply_filters('rtmkit_widget_data_pro', $widgetsPro);
        $allWidgetForm = apply_filters('rtmkit_widget_data_form', $formWidgets);

        if ($type === 'free') {
            return $allWidgetFree;
        } elseif ($type === 'pro') {
            return $allWidgetPro;
        } elseif ($type === 'form') {
            return $allWidgetForm;
        }

        $all_widgets = array_merge($allWidgetFree, $allWidgetPro ?? [], $allWidgetForm ?? []);

        return apply_filters('rtmkit_widget_data', $all_widgets, $type);
    }

    public function get_widget_data_by_key($key)
    {
        $data = $this->get_widget_data();
        return isset($data[$key]) ? $data[$key] : null;
    }

    protected function get_free_widget_metadata()
    {
        $widgetsFreeFileJson = RTM_KIT_DIR . '/metadata/widgets.json';
        $widgetsFree = file_exists($widgetsFreeFileJson) ? json_decode(file_get_contents($widgetsFreeFileJson), true) : [];
        return $widgetsFree;
    }

    public function get_widget_category()
    {
        $data = $this->get_widget_data();
        $categories = [];

        foreach ($data as $widget) {
            if (isset($widget['category'])) {
                $categories[] = $widget['category'];
            }
        }

        return array_unique($categories);
    }

    public function get_widget_by_category(string $category)
    {
        $data = $this->get_widget_data();
        $filtered = [];

        foreach ($data as $key => $widget) {
            if (isset($widget['category']) && $widget['category'] === $category) {
                $filtered[$key] = $widget;
            }
        }
        return $filtered;
    }

    public function get_widget_by_type(string $type)
    {
        $data = $this->get_widget_data();
        $filtered = [];

        foreach ($data as $key => $widget) {
            if (isset($widget['type']) && $widget['type'] === $type) {
                $filtered[$key] = $widget;
            }
        }
        return $filtered;
    }

    public function save_widget()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Access Denied.');
            wp_die();
        }

        $rawInput = file_get_contents('php://input');
        $dataJson = json_decode($rawInput, true);

        if (!is_array($dataJson)) {
            wp_send_json_error([
                'message' => 'Invalid JSON format',
                'raw' => $rawInput
            ], 400);
        }

        $plugin = isset($_GET['type']) ? sanitize_text_field(wp_unslash($_GET['type'])) : 'free';

        $update = $this->save_widget_options($plugin, $dataJson);
        if ($update) {
            \RTMKit\Modules\Helper\CacheManager::instance()->clear_all();

            $message = sprintf(
                /* translators: %s: plugin name. */
                __('Widget options for %s have been successfully updated.', 'rometheme-for-elementor'),
                $this->get_plugin_name($plugin)
            );
            wp_send_json_success(['message' => $message]);
        } else {
            $message = sprintf(
                /* translators: %s: plugin name. */
                __('No changes were saved. %s Widget options are already current.', 'rometheme-for-elementor'),
                $this->get_plugin_name($plugin)
            );
            wp_send_json_error(['message' => $message]);
        }
    }

    private function save_widget_options($plugin, $data)
    {
        // Block updates to pro options when Pro is not active at all.
        // Note: this is a generic check (not per-companion) because $data may contain
        // a mix of widgets from different companions; individual keys are also gated
        // in the UI (the switcher only shows toggles for widgets with an active companion).
        if ($plugin === 'pro' && !\RTMKit\Core\Plugin::instance()->pro_is_active()) {
            return false;
        }

        switch ($plugin) {
            case 'form':
                $optionName = 'rform-widget-options';
                break;
            case 'pro':
                $optionName = 'rkit-widget-pro-options';
                break;
            case 'free':
                $optionName = 'rkit-widget-options';
                break;
            default:
                $optionName = 'rkit-widget-options';
        }

        $currentOptions = get_option($optionName, []);

        foreach ($data as $key => $value) {
            $widgetKey = sanitize_key($key);

            // For pro widgets, only allow updates if the widget's required companion is active.
            if ($plugin === 'pro') {
                $widgetMeta = $this->get_widget_data_by_key($widgetKey);
                $companion = isset($widgetMeta['plugin_required']) ? $widgetMeta['plugin_required'] : null;

                if (!$this->is_pro_with_companion_active($companion)) {
                    continue;
                }
            }

            $currentOptions[$widgetKey]['status'] = (bool) $value;
        }

        return update_option($optionName, $currentOptions);
    }

    /**
     * Get widget active status options from the database.
     *
     * @return array
     */
    public function get_widget_options()
    {
        $widgetsFree = get_option('rkit-widget-options', []);

        // Pro widgets are still shown in the Widget Switcher (locked/crown)
        // even when their companion is inactive. Locked vs. unlocked filtering
        // is handled at widget render time (Pro_Widget_Base), not here.
        if (\RTMKit\Core\Plugin::instance()->pro_is_active()) {
            $widgetsPro = get_option('rkit-widget-pro-options', []);
            $widgetsFree = array_merge($widgetsFree, $widgetsPro);
        }

        if (class_exists('RomethemeForm')) {
            $formWidgets = get_option('rform-widget-options', []);
            $widgetsFree = array_merge($widgetsFree, $formWidgets);
        }

        /**
         * Filters the list of widget options (active status) read from the database.
         *
         * @since 1.0.0
         *
         * @param array $widgetsFree List of widgets with their active status.
         */
        return apply_filters('rtmkit_widget_options', $widgetsFree);
    }

    /**
     * Check whether Pro is active AND the associated companion plugin(s) are active.
     *
     * @param string|array|null $companion Value of the widget's plugin_required field,
     *                                     e.g. 'rtm-elements' or ['rtm-woo', 'woocommerce'] (all required).
     *                                     Pass null for a generic check (any companion active).
     * @return bool
     */
    public function is_pro_with_companion_active($companion = null)
    {
        $isProActive = \RTMKit\Core\Plugin::instance()->pro_is_active();

        if (!$isProActive) {
            return false;
        }

        if ($companion !== null) {
            return $this->is_required_plugins_active($companion);
        }

        if (!function_exists('is_plugin_active')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        return is_plugin_active('rtm-elements/rtm-elements.php')
            || is_plugin_active('rtm-blog/rtm-blog.php');
    }

    /**
     * Get the reason a widget is locked in the Widget Switcher, or null if usable.
     * Addon widgets remain listed even when their addon is inactive so users can see
     * all widgets available in RTMKit.
     *
     * @param array $widget Widget metadata.
     * @return string|null 'upgrade' (Pro widget without license), 'rtmform' (form widget
     *                     without RTMForm), or 'addon' (required addon/plugin inactive).
     */
    public function get_widget_lock(array $widget)
    {
        $type = $widget['type'] ?? 'free';

        if ($type === 'pro' && !\RTMKit\Core\Plugin::instance()->pro_is_active()) {
            return 'upgrade';
        }

        if (($widget['category'] ?? '') === 'form' && !class_exists('RomethemeForm')) {
            return 'rtmform';
        }

        if (!empty($widget['plugin_required']) && !$this->is_required_plugins_active($widget['plugin_required'])) {
            return 'addon';
        }

        return null;
    }

    /**
     * Get the demo link for a widget in the Widget Switcher: Woo and Form widgets
     * point to their plugin pages, and the rest point to rometheme.net/plugins/elements/.
     *
     * @param string $key    Widget key.
     * @param array  $widget Widget metadata.
     * @return string
     */
    public function get_demo_url(string $key, array $widget): string
    {
        $category = $widget['category'] ?? '';

        if ($category === 'woocommerce') {
            return self::DEMO_URL_WOO;
        }

        if ($category === 'form') {
            return self::DEMO_URL_FORM;
        }

        $slug = self::DEMO_SLUG_ALIASES[$key] ?? sanitize_title($widget['name'] ?? '');

        return in_array($slug, self::DEMO_SLUGS, true) ? self::DEMO_URL_ELEMENTS . $slug . '/' : self::DEMO_URL_ELEMENTS;
    }

    /**
     * Built-in RTMKit Single Post widgets stay free even when rtm-blog (which marks
     * them as Pro) is active, so they do not display a Pro badge.
     *
     * @param string $key Widget key.
     * @return bool
     */
    public function is_free_single_post(string $key): bool
    {
        return in_array($key, self::FREE_SINGLE_POST_KEYS, true) && $this->is_required_plugins_active('rtm-blog');
    }

    /**
     * Check whether a Single Post widget is currently served by RTMKit's free version
     * (not rtm-blog), so it renders without a Pro label and stores status in rkit-widget-options.
     *
     * @param string $key Widget key.
     * @return bool
     */
    public function uses_free_single_post(string $key): bool
    {
        return in_array($key, self::FREE_SINGLE_POST_KEYS, true)
            && !(\RTMKit\Core\Plugin::instance()->pro_is_active() && $this->is_required_plugins_active('rtm-blog'));
    }

    public function is_free_single_post_enabled(string $key): bool
    {
        $options = get_option('rkit-widget-options', []);

        return !is_array($options) || !isset($options[$key]['status']) || (bool) $options[$key]['status'];
    }

    private function get_plugin_name($plugin)
    {
        $plugin = sanitize_key($plugin);
        if ($plugin == 'form') {
            return 'RTMForm';
        } elseif ($plugin == 'pro') {
            return 'RTMKitPro';
        }
        return 'RTMKit';
    }

    public function reset_all_widgets()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Access Denied.');
            wp_die();
        }

        delete_option('rkit-widget-options');

        do_action('rtmkit_update_pro_widgets');

        if (\RTMKit\Core\Plugin::instance()->has_rtmform()) {
            delete_option('rform-widget-options');
        }

        $this->update_widgets_options();

        \RTMKit\Modules\Helper\CacheManager::instance()->clear_all();

        wp_send_json_success([
            'message' => __('All widgets have been reset to default settings.', 'rometheme-for-elementor')
        ]);
    }

    /**
     * Check whether all required plugin dependencies are active.
     *
     * @param string|array|null $required Required plugin slug or list of slugs.
     * @return bool
     */
    protected function is_required_plugins_active($required)
    {
        if (empty($required)) {
            return true; // No dependencies, always allowed
        }

        if (!function_exists('is_plugin_active')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $required = (array) $required; // Support both single string and array

        foreach ($required as $slug) {
            if ($slug === 'woocommerce' && class_exists('WooCommerce')) {
                continue;
            }

            $pluginFile = $this->get_plugin_file_by_slug($slug);

            // Unknown slug in mapping: treat as unmet (fail-safe)
            if ($pluginFile === null || !is_plugin_active($pluginFile)) {
                return false;
            }
        }

        return true; // All required plugins are active (AND, not OR)
    }

    /**
     * Resolve a plugin_required slug to its WordPress plugin file path.
     *
     * @param string $slug Plugin slug.
     * @return string|null
     */
    protected function get_plugin_file_by_slug($slug)
    {
        $map = [
            'woocommerce' => 'woocommerce/woocommerce.php',
            'rtm-elements' => 'rtm-elements/rtm-elements.php',
            'rtm-blog' => 'rtm-blog/rtm-blog.php',
            'rtm-woo' => 'rtm-woo/rtm-woo.php',
            'rtm-form-pro' => 'rtm-form-pro/rtm-form-pro.php',
            'rtm-mega-menu' => 'rtm-mega-menu/rtm-mega-menu.php',
            'rtm-font-showcase-pro' => 'rtm-font-showcase-pro/rtm-font-showcase-pro.php',
        ];

        /**
         * Filters the mapping of plugin_required slugs to plugin file paths.
         * Allows other plugins (new companions) to register their own slug.
         *
         * @since 1.0.0
         *
         * @param array $map Slug => plugin file path.
         */
        $map = apply_filters('rtmkit_plugin_required_map', $map);

        return isset($map[$slug]) ? $map[$slug] : null;
    }
}