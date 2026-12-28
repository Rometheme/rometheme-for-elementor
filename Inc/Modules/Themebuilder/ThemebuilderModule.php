<?php

namespace RTMKit\Modules\Themebuilder;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Theme Builder module: registers the template post type, evaluates display conditions, and loads active builders.
 */
class ThemebuilderModule
{
    private static $instance = null;


    /**
     * Get the singleton instance.
     *
     * @return self
     */
    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init()
    {

        add_action('init', [$this, 'register_themebuilder_post_type'], 99);
        // add_action('admin_init', [$this, 'register_themebuilder_post_type']);
        \RTMKit\Modules\Themebuilder\ThemebuilderAPI::instance()->init();
        add_filter('single_template', array($this, 'load_canvas_template'));
        add_filter('pll_get_post_types', [$this, 'polylang_post_types'], 10, 2);
        add_filter('pll_copy_post_metas', [$this, 'polylang_copy_metas']);
        $this->load_themebuilder();
    }

    public function polylang_post_types($post_types, $is_settings)
    {
        if (!$is_settings) {
            $post_types['rometheme_template'] = 'rometheme_template';
        }

        return $post_types;
    }

    public function polylang_copy_metas($metas)
    {
        return array_values(array_unique(array_merge((array) $metas, [
            'rometheme_template_type',
            'rometheme_template_active',
            'rometheme_template_condition',
        ])));
    }

    public function register_themebuilder_post_type()
    {
        $labels = array(
            'name'               => esc_html__('Rometheme Templates', 'rometheme-for-elementor'),
            'singular_name'      => esc_html__('Templates', 'rometheme-for-elementor'),
            'menu_name'          => esc_html__('Rometheme Templates', 'rometheme-for-elementor'),
            'name_admin_bar'     => esc_html__('Rometheme Templates', 'rometheme-for-elementor'),
            'add_new'            => esc_html__('Add New', 'rometheme-for-elementor'),
            'add_new_item'       => esc_html__('Add New Template', 'rometheme-for-elementor'),
            'new_item'           => esc_html__('New Template', 'rometheme-for-elementor'),
            'edit_item'          => esc_html__('Edit Template', 'rometheme-for-elementor'),
            'view_item'          => esc_html__('View Template', 'rometheme-for-elementor'),
            'all_items'          => esc_html__('All Templates', 'rometheme-for-elementor'),
            'search_items'       => esc_html__('Search Templates', 'rometheme-for-elementor'),
            'parent_item_colon'  => esc_html__('Parent Templates:', 'rometheme-for-elementor'),
            'not_found'          => esc_html__('No Templates found.', 'rometheme-for-elementor'),
            'not_found_in_trash' => esc_html__('No Templates found in Trash.', 'rometheme-for-elementor'),
        );

        $args = array(
            'labels'              => $labels,
            'public'              => true,
            'rewrite'             => false,
            'show_ui'             => true,
            'show_in_menu'        => false,
            'show_in_nav_menus'   => false,
            'exclude_from_search' => true,
            'capability_type'     => 'page',
            'map_meta_cap' => true,
            'hierarchical'        => false,
            'show_in_rest' => true,
            'supports'            => array('title', 'thumbnail', 'elementor'),
        );
        register_post_type('rometheme_template', $args);
    }

    function render_themebuilder_table_page()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read-only view selector; nonce verified by parent AJAX handler.
        $themebuilder = isset($_POST['themebuilder']) ? sanitize_key(wp_unslash($_POST['themebuilder'])) : '';
        if ('form' === $themebuilder && !class_exists('RomeThemeForm')) {
            require_once RTM_KIT_DIR . 'views/rtmform-not-active.php';
            return;
        }
        
        $themebuilderTable = new Themebuilder_List_Table();
        $themebuilderTable->prepare_items();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin menu page slug for form hidden field.
        $current_page = isset($_REQUEST['page']) ? sanitize_key(wp_unslash($_REQUEST['page'])) : '';
?>
        <div class="card rounded-4">
            <div id="rtmtable">
                <form method="post">
                    <input type="hidden" name="page" value="<?php echo esc_attr($current_page); ?>" />
                    <div class="d-flex flex-row justify-content-between mb-3">
                        <?php
                        $themebuilderTable->views();
                        $themebuilderTable->render_custom_pagination();
                        ?>
                    </div>
                    <?php
                    $themebuilderTable->display();
                    ?>
                </form>
            </div>
            <div class="mt-4">
                <span>Explore our <a href="https://support.rometheme.net/docs/romethemekit/" target="_blank">documentation</a> or <a href="https://www.youtube.com/@Rometheme_Studio" target="_blank">playlist</a> for full video tutorials.</span>
            </div>
        </div>
<?php
    }

    function load_canvas_template($single_template)
    {

        global $post;

        if ('rometheme_template' == $post->post_type) {

            $elementor_2_0_canvas = ELEMENTOR_PATH . '/modules/page-templates/templates/canvas.php';

            if (file_exists($elementor_2_0_canvas)) {
                return $elementor_2_0_canvas;
            } else {
                return ELEMENTOR_PATH . '/includes/page-templates/canvas.php';
            }
        }

        return $single_template;
    }

    public static function excluded_post_types()
    {
        return (array) apply_filters('rtmkit/themebuilder/excluded_post_types', [
            'elementor_library',
            'rometheme_template',
            'romethemeform_form',
            'rtm_popup',
            'rtm_mega_menu',
        ]);
    }

    public static function is_excluded_context()
    {
        $excluded = self::excluded_post_types();

        return !empty($excluded) && is_singular($excluded);
    }

    public function check_condition($conditions = [], &$specificity = null)
    {
        $specificity = 0;

        if (self::is_excluded_context()) {
            return false;
        }

        if (empty($conditions) || !is_array($conditions)) {
            return true;
        }

        $includes = isset($conditions['include']) ? (array) $conditions['include'] : [];
        $excludes = isset($conditions['exclude']) ? (array) $conditions['exclude'] : [];

        $get_specificity = function ($cond) {
            $page = $cond['page'] ?? '';
            if ($page === 'entire') {
                return 0;
            }

            $sub = isset($cond['sub']) && is_array($cond['sub']) ? $cond['sub'] : [];
            foreach ($sub as $value) {
                foreach (is_array($value) ? $value : [$value] as $selected) {
                    if ($selected !== true && $selected !== null && $selected !== '' && is_numeric($selected)) {
                        return 2;
                    }
                }
            }

            return 1;
        };

        $match_condition = function ($cond) {

            if (empty($cond['page'])) {
                return false;
            }

            $page = $cond['page'];
            $sub  = isset($cond['sub']) ? $cond['sub'] : [];
            $queried_post_id = get_queried_object_id();

            $normalize = function ($val) {
                if ($val === true || $val === null || $val === '') {
                    return [true];
                }
                return is_array($val) ? $val : [$val];
            };

            $localize = function ($val, $type) use ($normalize) {
                return array_map(function ($v) use ($type) {
                    return is_numeric($v) ? \RTMKit\Modules\Helper\Wpml::object_id($v, $type) : $v;
                }, $normalize($val));
            };

            // ===== ENTIRE =====
            if ($page === 'entire') {
                return true;
            }

            // ===== ARCHIVES =====
            if ($page === 'archives' && (is_archive() || is_home())) {

                if (empty($sub)) return true;

                foreach ($sub as $key => $val) {

                    switch ($key) {

                        case 'all':
                            return true;

                        case 'author':
                            foreach ($normalize($val) as $v) {
                                if (is_author($v)) return true;
                            }
                            break;

                        case 'search':
                            if (is_search()) return true;
                            break;

                        case 'post_archive':
                            if (is_home()) return true;
                            break;

                        case 'categories':
                            foreach ($localize($val, 'category') as $v) {
                                if (is_category($v)) return true;
                            }
                            break;

                        case 'tags':
                            foreach ($localize($val, 'post_tag') as $v) {
                                if (is_tag($v)) return true;
                            }
                            break;
                    }
                }

                return false;
            }

            // ===== SINGULAR =====
            if ($page === 'singular' && is_singular()) {

                if (empty($sub)) return true;

                foreach ($sub as $key => $val) {

                    switch ($key) {

                        case 'all':
                            return true;

                        case 'front_page':
                            if (is_front_page() || (is_home() && !is_paged())) return true;
                            break;

                        case 'posts':
                            if (get_post_type($queried_post_id) === 'post') {
                                foreach ($localize($val, 'post') as $v) {
                                    if ($v === true || $queried_post_id == $v) return true;
                                }
                            }
                            break;

                        case 'pages':
                            if (get_post_type($queried_post_id) === 'page') {
                                foreach ($localize($val, 'page') as $v) {
                                    if ($v === true || $queried_post_id == $v) return true;
                                }
                            }
                            break;

                        case 'post_category':
                            if (is_single()) {
                                foreach ($localize($val, 'category') as $v) {
                                    if (has_category($v, $queried_post_id)) return true;
                                }
                            }
                            break;

                        case 'post_tag':
                            if (is_single()) {
                                foreach ($localize($val, 'post_tag') as $v) {
                                    if (has_tag($v, $queried_post_id)) return true;
                                }
                            }
                            break;

                        case 'post_author':
                            if (is_single()) {
                                foreach ($normalize($val) as $v) {
                                    if (get_post_field('post_author', $queried_post_id) == $v) return true;
                                }
                            }
                            break;

                        case 'page_author':
                            if (is_page()) {
                                foreach ($normalize($val) as $v) {
                                    if (get_post_field('post_author', $queried_post_id) == $v) return true;
                                }
                            }
                            break;
                    }
                }

                return false;
            }

            // ===== WOOCOMMERCE =====
            if ($page === 'woocommerce' && function_exists('is_woocommerce')) {

                if (empty($sub)) return is_woocommerce();

                foreach ($sub as $key => $val) {

                    switch ($key) {

                        case 'shop':
                            if (is_shop()) return true;
                            break;

                        case 'product_archive':
                            if (is_post_type_archive('product')) return true;
                            break;

                        case 'single_product':
                            if (is_product()) {
                                foreach ($localize($val, 'product') as $v) {
                                    if ($v === true || $queried_post_id == $v) return true;
                                }
                            }
                            break;

                        case 'product_categories':
                            foreach ($localize($val, 'product_cat') as $v) {
                                if (is_product_category($v)) return true;
                            }
                            break;

                        case 'product_tags':
                            foreach ($localize($val, 'product_tag') as $v) {
                                if (is_product_tag($v)) return true;
                            }
                            break;

                        case 'product_author':
                            if (is_singular('product')) {
                                foreach ($normalize($val) as $v) {
                                    if (get_post_field('post_author', get_the_ID()) == $v) return true;
                                }
                            }
                            break;
                    }
                }

                return false;
            }

            // ===== 404 =====
            if ($page === 'error_404' && is_404()) {
                return true;
            }

            return false;
        };

        // ===== INCLUDE FIRST =====
        if (!empty($includes)) {

            $includeMatched = false;

            foreach ($includes as $cond) {
                if ($match_condition($cond)) {
                    $includeMatched = true;
                    $specificity = max($specificity, $get_specificity($cond));
                }
            }

            if (!$includeMatched) {
                return false;
            }

            // If an include rule matched, check exclude rules
            foreach ($excludes as $cond) {
                if ($match_condition($cond)) {
                    return false;
                }
            }

            return true;
        }

        // ===== ONLY EXCLUDE =====
        foreach ($excludes as $cond) {
            if ($match_condition($cond)) {
                return false;
            }
        }

        return true;
    }
    
    public function load_themebuilder()
    {
        $active_themebuilder = \RTMKit\Modules\Themebuilder\ThemebuilderStorage::instance()->get_active_themebuilder();

        if (empty($active_themebuilder)) {
            return;
        }

        foreach ($active_themebuilder as $themebuilder) {
            if ($themebuilder['type'] === 'pro') {
                continue;
            } else {
                $class = $themebuilder['class'];
                if (class_exists($class)) {
                    $instance = $class::instance();
                    if (method_exists($instance, 'init')) {
                        $instance->init();
                    }
                }
            }
        }
    }
}
