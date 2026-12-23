<?php

namespace RTMKit\Modules\Widgets;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Registers Elementor widget categories, widget assets, and saved template rendering helpers.
 */
class WidgetModule
{
    /**
     * Addon Elementor categories for locked widgets (elementor_category in rtmwp.json)
     * while the corresponding addon is inactive. All categories are always registered
     * so RTM Woo / RTM Blog widgets remain visible; categories matching the currently
     * edited RTMKit template type are promoted to the top.
     */
    const ADDON_CATEGORIES = [
        'romethemepro_archive' => ['RTM Blog Archive', ['archive', 'archive_post', 'search']],
        'romethemepro_post_product' => ['RTM Woo', ['single_product', 'product_loop_item']],
        'romethemepro_archive_product' => ['RTM Woo Archive', ['archive_product']],
        'romethemepro_cart_page' => ['RTM Woo Cart', ['cart_page']],
        'romethemepro_checkout_page' => ['RTM Woo Checkout', ['checkout_page']],
        'romethemepro_my_account' => ['RTM Woo My Account', ['my_account_page', 'my_account_login']],
        'romethemepro_thankyou' => ['RTM Woo Order', ['thankyou_page']],
        'romethemepro_product_loop' => ['RTM Woo Loop', ['product_loop_item']],
        'rtmwoo_header' => ['RTM Woo Header', null],
        // Same category used by rtm-form-pro: separate from free RTMForm fields.
        'rtm-form-pro' => ['RTM Form Pro', null],
        // Free RTMForm category, used for locked RTMForm widgets when the plugin is inactive.
        'romethemeform_form_fields' => ['RTMForm', null],
        'rtm-font' => ['RTM Font', null],
    ];

    const SINGLE_POST_CATEGORY = 'romethemekit_single_post';

    const MERGED_CATEGORIES = [
        'rtm-blog' => self::SINGLE_POST_CATEGORY,
        'romethemepro_my_account_login' => 'romethemepro_my_account',
        'rtmwoo_shop' => 'romethemepro_post_product',
    ];

    public static function category_for(string $category): string
    {
        return self::MERGED_CATEGORIES[$category] ?? $category;
    }

    public static function category_titles(): array
    {
        $titles = [];
        foreach (self::ADDON_CATEGORIES as $category => [$title]) {
            $titles[$category] = $title;
        }
        return $titles;
    }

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
        \RTMKit\Modules\Widgets\WidgetStorage::instance()->init();
        do_action('rtmkit_after_widgets_init');
        add_action('elementor/elements/categories_registered', [$this, 'add_elementor_widget_categories']);
        add_action('elementor/elements/categories_registered', [$this, 'add_addon_categories']);
        add_action('elementor/elements/categories_registered', [$this, 'promote_header_footer_category'], PHP_INT_MAX - 1);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_widget_style'], 1);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_current_post_widget_styles'], 20);
        add_action('elementor/editor/before_enqueue_scripts', [$this, 'pro_js']);
        new \RTMKit\Modules\Helper\SavedTemplateEditor();
    }

    public function  add_elementor_widget_categories($elements_manager)
    {
        $elements_manager->add_category(
            'romethemekit_header_footer',
            [
                'title' => esc_html__('RTM Navigation', 'rometheme-for-elementor')
            ]
        );

        $elements_manager->add_category(
            'romethemekit_widgets',
            [
                'title' => esc_html__('RTM General', 'rometheme-for-elementor')
            ]
        );

        // Uses the same title as rtm-elements when active.
        $elements_manager->add_category(
            'rtm-elements',
            [
                'title' => esc_html__('RTM Elements', 'rometheme-for-elementor')
            ]
        );
    }

    public function add_addon_categories($elements_manager)
    {
        if (!is_object($elements_manager)) {
            return;
        }

        $template_type = $this->get_editing_template_type();
        $promoted = [];

        foreach (self::ADDON_CATEGORIES as $category => [$title, $template_types]) {
            if ('romethemepro_archive' === $category && 'search' === $template_type) {
                $title = 'RTM Search Results';
            }

            // add_category() does not overwrite categories already registered by an active addon.
            $elements_manager->add_category($category, ['title' => $title]);

            if ($template_types !== null && in_array($template_type, $template_types, true)) {
                $promoted[] = $category;
            }
        }

        if ($promoted) {
            $this->promote_categories($elements_manager, $promoted);
        }
    }

    public function promote_header_footer_category($elements_manager)
    {
        if (!is_object($elements_manager)) {
            return;
        }

        $template_type = $this->get_editing_template_type();

        if (in_array($template_type, ['header', 'footer'], true)) {
            $this->promote_categories($elements_manager, ['romethemekit_header_footer']);
        } elseif ('single_post' === $template_type) {
            $this->promote_categories($elements_manager, [self::SINGLE_POST_CATEGORY]);
        }
    }

    /**
     * Move the specified categories to the top of the Elementor panel in the order of $keys.
     *
     * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager.
     * @param array                       $keys             Category slugs to promote.
     * @return void
     */
    private function promote_categories($elements_manager, array $keys)
    {

        try {
            $property = new \ReflectionProperty($elements_manager, 'categories');
        } catch (\ReflectionException $e) {
            return;
        }

        $property->setAccessible(true);
        $categories = $property->getValue($elements_manager);

        if (!is_array($categories)) {
            return;
        }

        $promoted = array_intersect_key(array_flip($keys), $categories);
        if (!$promoted) {
            return;
        }

        $property->setValue($elements_manager, array_replace($promoted, $categories));
    }

    /**
     * Get the RTMKit template type (rometheme_template_type) currently being edited, or ''.
     *
     * @return string
     */
    private function get_editing_template_type()
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        foreach (['post', 'editor_post_id', 'initial_document_id', 'post_id'] as $key) {
            if (!empty($_REQUEST[$key])) {
                $post_id = absint($_REQUEST[$key]);
                break;
            }
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        return !empty($post_id) ? (string) get_post_meta($post_id, 'rometheme_template_type', true) : '';
    }

    public function register_widget_scripts()
    {
        // OPTIMIZATION: Use cached file listings instead of scandir()
        $cache_manager = \RTMKit\Modules\Helper\CacheManager::instance();
        
        $widgets_css = $cache_manager->get_asset_manifest_cached(RTM_KIT_DIR . 'Inc/Widgets/assets/css');
        $widget_js = $cache_manager->get_asset_manifest_cached(RTM_KIT_DIR . 'Inc/Widgets/assets/js');
        
        foreach ($widgets_css as $css_file) {
            if (pathinfo($css_file, PATHINFO_EXTENSION) === 'css') {
                wp_register_style(
                    'rtmkit-widget-' . pathinfo($css_file, PATHINFO_FILENAME),
                    RTM_KIT_URL . 'Inc/Widgets/assets/css/' . $css_file,
                    [],
                    RTM_KIT_VERSION
                );
            }
        }

        foreach ($widget_js as $js_file) {
            if (pathinfo($js_file, PATHINFO_EXTENSION) === 'js') {
                wp_register_script(
                    'rtmkit-widget-' . pathinfo($js_file, PATHINFO_FILENAME),
                    RTM_KIT_URL . 'Inc/Widgets/assets/js/' . $js_file,
                    ['jquery'],
                    RTM_KIT_VERSION,
                    true
                );
            }
        }
    }

    public function enqueue_widget_style()
    {
        // OPTIMIZATION: Use cached file listings instead of multiple scandir() calls
        $cache_manager = \RTMKit\Modules\Helper\CacheManager::instance();
        
        $element_css = $cache_manager->get_asset_manifest_cached(RTM_KIT_DIR . 'Inc/Elements/assets/css');
        $element_js = $cache_manager->get_asset_manifest_cached(RTM_KIT_DIR . 'Inc/Elements/assets/js');
        $lib_js = $cache_manager->get_asset_manifest_cached(RTM_KIT_DIR . 'Inc/Elements/assets/js/lib');
        $lib_css = $cache_manager->get_asset_manifest_cached(RTM_KIT_DIR . 'Inc/Elements/assets/css/lib');

        $this->register_widget_scripts();

        foreach ($element_css as $css_file) {
            if (pathinfo($css_file, PATHINFO_EXTENSION) === 'css') {
                wp_register_style(
                    'rtmkit-element-' . pathinfo($css_file, PATHINFO_FILENAME),
                    RTM_KIT_URL . 'Inc/Elements/assets/css/' . $css_file,
                    [],
                    RTM_KIT_VERSION
                );
            }
        }

        $slider_scripts = ['card_slider', 'home_slider', 'testimonial_carousel'];

        foreach ($element_js as $js_file) {
            if (pathinfo($js_file, PATHINFO_EXTENSION) === 'js') {
                $handle_slug = pathinfo($js_file, PATHINFO_FILENAME);
                $deps = ['jquery'];
                $args = [
                    'in_footer' => true,
                    'strategy' => 'defer',
                ];

                if (in_array($handle_slug, $slider_scripts, true)) {
                    $deps[] = 'swiper';
                    $deps[] = 'elementor-frontend';
                    $args = true;
                }

                wp_register_script(
                    'rtmkit-element-' . $handle_slug,
                    RTM_KIT_URL . 'Inc/Elements/assets/js/' . $js_file,
                    $deps,
                    RTM_KIT_VERSION,
                    $args
                );
            }
        }

        foreach ($lib_js as $js_file) {
            if (pathinfo($js_file, PATHINFO_EXTENSION) === 'js') {
                wp_register_script(
                    'rtmkit-lib-' . pathinfo($js_file, PATHINFO_FILENAME),
                    RTM_KIT_URL . 'Inc/Elements/assets/js/lib/' . $js_file,
                    [],
                    RTM_KIT_VERSION,
                    [
                        'in_footer' => true,
                        'strategy' => 'defer',
                    ]
                );
            }
        }

        foreach ($lib_css as $css_file) {
            if (pathinfo($css_file, PATHINFO_EXTENSION) === 'css') {
                wp_register_style(
                    'rtmkit-lib-' . pathinfo($css_file, PATHINFO_FILENAME),
                    RTM_KIT_URL . 'Inc/Elements/assets/css/lib/' . $css_file,
                    [],
                    RTM_KIT_VERSION
                );
            }
        }
    }

    /**
     * Enqueue widget style dependencies for the current singular post in <head>
     * so above-the-fold widgets (e.g. NavMenu) do not flash unstyled while loading.
     */
    public function enqueue_current_post_widget_styles()
    {
        if (is_admin() || !is_singular()) {
            return;
        }

        $post_id = get_queried_object_id();
        if ($post_id > 0) {
            $this->enqueue_document_widget_styles($post_id, true);
        }
    }

    /**
     * Inspect an Elementor document's _elementor_data and enqueue its widgets'
     * registered style dependencies in <head> before <body> starts rendering.
     *
     * @param int  $post_id     Elementor post or template ID.
     * @param bool $rtmkit_only When true, only enqueue styles with rtmkit-* handles.
     */
    public function enqueue_document_widget_styles(int $post_id, bool $rtmkit_only = false): void
    {
        if ($post_id <= 0 || !did_action('elementor/loaded')) {
            return;
        }

        $raw = get_post_meta($post_id, '_elementor_data', true);
        if (empty($raw)) {
            return;
        }

        $elements = is_string($raw) ? json_decode($raw, true) : $raw;
        if (!is_array($elements)) {
            return;
        }

        $widget_types = [];
        $collect = static function (array $nodes) use (&$collect, &$widget_types): void {
            foreach ($nodes as $node) {
                if (!is_array($node)) {
                    continue;
                }
                if (($node['elType'] ?? '') === 'widget' && !empty($node['widgetType']) && is_string($node['widgetType'])) {
                    $widget_types[$node['widgetType']] = true;
                }
                if (!empty($node['elements']) && is_array($node['elements'])) {
                    $collect($node['elements']);
                }
            }
        };
        $collect($elements);

        if (empty($widget_types)) {
            return;
        }

        $widgets_manager = \Elementor\Plugin::$instance->widgets_manager;
        foreach (array_keys($widget_types) as $widget_type) {
            $widget = $widgets_manager->get_widget_types($widget_type);
            if (!$widget || !method_exists($widget, 'get_style_depends')) {
                continue;
            }
            foreach ((array) $widget->get_style_depends() as $handle) {
                if (!is_string($handle) || '' === $handle) {
                    continue;
                }
                if ($rtmkit_only && strpos($handle, 'rtmkit-') !== 0 && 'e-swiper' !== $handle) {
                    continue;
                }
                wp_enqueue_style($handle);
            }
        }
    }

    /**
     * Check whether a saved Elementor template ID is safe and authorized to render.
     *
     * Enforces post type (`elementor_library`), published status, password protection,
     * and `read_post` capability for authenticated users.
     */
    public function can_render_saved_template($template_id): bool
    {
        $template_id = absint($template_id);
        if ($template_id <= 0) {
            return false;
        }

        $template = get_post($template_id);
        if (!($template instanceof \WP_Post)) {
            return false;
        }

        if ('elementor_library' !== $template->post_type) {
            return false;
        }

        if ('publish' !== $template->post_status) {
            return false;
        }

        if (post_password_required($template)) {
            return false;
        }

        if (is_user_logged_in() && !current_user_can('read_post', $template_id)) {
            return false;
        }

        return true;
    }

    public function render_edit_template_button($template_id, $parent_id)
    {
        $template_id = absint($template_id);
        $parent_id   = absint($parent_id);

        if ($template_id <= 0) {
            return;
        }

        if (\Elementor\Plugin::$instance->editor->is_edit_mode() && current_user_can('edit_post', $template_id)) {
?>
            <a href="<?php echo esc_url(admin_url("post.php?post={$template_id}&action=elementor&parent_id={$parent_id}&ref=rtmkit")) ?>"
                class="rtmkit-edit-template-btn">
                Edit Saved Template <i class="eicon-edit" aria-hidden="true"></i>
            </a>
<?php
        }
    }

    function pro_js()
    {
        if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
            wp_enqueue_script('rtmkit-editor-categories', RTM_KIT_URL . 'assets/js/editor-categories.js', ['jquery'], RTM_KIT_VERSION, true);
            wp_localize_script('rtmkit-editor-categories', 'rtmkitCategories', [
                'map' => self::MERGED_CATEGORIES,
                'titles' => self::category_titles(),
            ]);
        }
    }
}
