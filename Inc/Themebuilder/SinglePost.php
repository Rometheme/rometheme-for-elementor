<?php

namespace RTMKit\Themebuilder;

if ( ! defined( 'ABSPATH' ) ) exit;

class SinglePost
{
    public static function instance()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self();
        }
        return $instance;
    }

    /**
     * Free Single Post widgets, ordered to match the article page flow.
     *
     * @var array<string, class-string>
     */
    const WIDGETS = [
        'posttitle' => \RTMKit\Elements\SinglePost\PostTitle::class,
        'postfeaturedimage' => \RTMKit\Elements\SinglePost\PostImage::class,
        'postcontent' => \RTMKit\Elements\SinglePost\PostContent::class,
        'postinfo' => \RTMKit\Elements\SinglePost\PostInfo::class,
        'postcomment' => \RTMKit\Elements\SinglePost\PostComment::class,
        'postnavigation' => \RTMKit\Elements\SinglePost\PostNavigation::class,
    ];

    public function init()
    {
        add_filter('template_include', [$this, 'single_post_template']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_template_styles'], 20);
        add_action('rmtkit/render_single_template', [$this, 'render_single_template']);
        add_action('elementor/elements/categories_registered', [$this, 'register_category']);
        // Priority 5: rtm-blog (default priority) re-registers the same widget
        // names afterward, so the Pro versions take over when rtm-blog is active.
        add_action('elementor/widgets/register', [$this, 'register_widgets'], 5);
    }

    public function register_category($elements_manager)
    {
        $elements_manager->add_category(\RTMKit\Modules\Widgets\WidgetModule::SINGLE_POST_CATEGORY, [
            'title' => esc_html__('RTM Single Post', 'rometheme-for-elementor'),
        ]);
    }

    public function register_widgets($widgets_manager)
    {
        $storage = \RTMKit\Modules\Widgets\WidgetStorage::instance();

        foreach (self::WIDGETS as $key => $class) {
            if ($storage->uses_free_single_post($key) && !$storage->is_free_single_post_enabled($key)) {
                continue;
            }
            $widgets_manager->register(new $class());
        }
    }

    public function single_post_template($template)
    {
        if (!is_single() || \RTMKit\Modules\Themebuilder\ThemebuilderModule::is_excluded_context()) {
            return $template;
        }

        if (defined('ELEMENTOR_PATH') && \Elementor\Plugin::$instance->editor->is_edit_mode()) {
            return $template;
        }

        if (!\RTMKit\Modules\Themebuilder\ThemebuilderStorage::instance()->resolve_templates('single_post')) {
            return $template;
        }

        $single_post_template_path = RTM_KIT_DIR . 'Inc/Themebuilder/templates/single-post-template.php';

        return file_exists($single_post_template_path) ? $single_post_template_path : $template;
    }

    public function enqueue_template_styles()
    {
        if (is_admin() || !is_single() || !did_action('elementor/loaded')) {
            return;
        }
        if (\RTMKit\Modules\Themebuilder\ThemebuilderModule::is_excluded_context()) {
            return;
        }

        $templates = \RTMKit\Modules\Themebuilder\ThemebuilderStorage::instance()->resolve_templates('single_post');
        if (empty($templates)) {
            return;
        }

        $resolved_id = (int) \RTMKit\Modules\Helper\Wpml::object_id((int) $templates[0], 'rometheme_template');
        if ($resolved_id <= 0) {
            return;
        }

        if (class_exists('\Elementor\Core\Files\CSS\Post')) {
            $css_file = new \Elementor\Core\Files\CSS\Post($resolved_id);
            $css_file->enqueue();
        }
        \RTMKit\Modules\Widgets\WidgetModule::instance()->enqueue_document_widget_styles($resolved_id);
    }

    public static function render_single_template()
    {
        $queried_id = get_queried_object_id();
        if ($queried_id && post_password_required($queried_id)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress core password form HTML.
            echo get_the_password_form($queried_id);
            return;
        }

        $storage   = \RTMKit\Modules\Themebuilder\ThemebuilderStorage::instance();
        $templates = $storage->resolve_templates('single_post');

        if (!$templates) {
            echo '<p>' . esc_html__('No Template Found.', 'rometheme-for-elementor') . '</p>';
            return;
        }

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered Elementor template HTML.
        echo $storage->get_themebuilder_content($templates[0]);
    }
}
